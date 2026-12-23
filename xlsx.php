<?php
// Pembuat file .xlsx sederhana. Tidak memerlukan ekstensi zip atau pustaka lain.

// Nilai sel: teks, angka, null, atau [nilai, gaya]. Gaya: lihat GAYA_XLSX.
const GAYA_XLSX = ['biasa' => 0, 'kepala' => 1, 'judul' => 2, 'tanggal' => 3, 'jam' => 4, 'lama' => 5, 'total' => 6, 'total_lama' => 7, 'waktu' => 8];

// Tanggal/jam menjadi angka serial Excel, supaya bisa diurutkan dan dihitung.
function serialXlsx($waktu) {
    if (!$waktu) return null;
    $t = $waktu instanceof DateTimeInterface ? $waktu : new DateTimeImmutable($waktu);
    return ($t->getTimestamp() + $t->getOffset()) / 86400 + 25569;
}

function kolomXlsx($n) { // 0 => A, 26 => AA
    for ($s = '', $n++; $n > 0; $n = intdiv($n - 1, 26)) $s = chr(65 + ($n - 1) % 26) . $s;
    return $s;
}

function teksXml($s) {
    $s = mb_scrub((string)$s, 'UTF-8');
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x{FFFE}\x{FFFF}]/u', '', $s);
    if (strlen($s) > 32767 && strlen(mb_convert_encoding($s, 'UTF-16LE', 'UTF-8')) > 65534) {
        throw new LengthException('Teks melebihi batas Excel.');
    }
    return htmlspecialchars($s, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
}

function tulisXlsx($fp, string $isi) {
    if (fwrite($fp, $isi) !== strlen($isi)) throw new RuntimeException('Gagal menulis file Excel sementara.');
}

function barisXlsx($l): Generator {
    yield [[$l['judul'], 'judul']];
    yield [];
    yield array_map(fn($k) => [$k, 'kepala'], $l['kepala']);
    foreach ($l['baris'] as $row) yield $row;
    if (!empty($l['total'])) yield $l['total'];
}

function lembarXlsx(array $l) {
    $fp = tmpfile();
    if (!$fp) throw new RuntimeException('Folder sementara tidak tersedia.');
    $kolom = '';
    foreach ($l['lebar'] as $i=>$w) {
        $n = $i + 1;
        $kolom .= "<col min=\"$n\" max=\"$n\" width=\"$w\" customWidth=\"1\"/>";
    }
    tulisXlsx($fp, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
        . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="3" topLeftCell="A4" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
        . "<cols>$kolom</cols><sheetData>");
    $r = 0;
    foreach (barisXlsx($l) as $sel) {
        if (count($sel) > 16384) throw new LengthException('Batas kolom Excel terlampaui.');
        if (++$r > 1048576) throw new LengthException("Batas baris Excel terlampaui.");
        $x = '<row r="' . $r . '">';
        foreach (array_values($sel) as $c => $v) {
            [$v, $g] = is_array($v) ? $v : [$v, 'biasa'];
            $a = ' r="' . kolomXlsx($c) . $r . '" s="' . GAYA_XLSX[$g] . '"';
            if ($v === null || $v === '')           $x .= "<c$a/>";
            elseif (is_int($v) || is_float($v))     $x .= "<c$a><v>" . json_encode($v, JSON_THROW_ON_ERROR) . '</v></c>';
            else                                    $x .= "<c$a t=\"inlineStr\"><is><t xml:space=\"preserve\">" . teksXml($v) . '</t></is></c>'; // selalu teks, tidak pernah rumus
        }
        $x .= '</row>';
        tulisXlsx($fp, $x);
    }
    $akhir = kolomXlsx(count($l['kepala']) - 1) . ($r - (int)!empty($l['total']));
    tulisXlsx($fp, "</sheetData><autoFilter ref=\"A3:$akhir\"/>"
        . '<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/></worksheet>');
    return $fp;
}

// ZIP32 tanpa kompresi. Semua I/O selesai sebelum header unduhan dikirim.
function zipXlsx(array $berkas) {
    $fp = tmpfile();
    if (!$fp) throw new RuntimeException('Gagal membuat arsip sementara.');
    $daftar = '';
    foreach ($berkas as $nama => $data) {
        $pos = ftell($fp);
        if (is_resource($data)) {
            $panjang = ftell($data);
            $hash = hash_init('crc32b');
            if (!rewind($data) || hash_update_stream($hash, $data) !== $panjang || !rewind($data)) {
                throw new RuntimeException('Gagal membaca lembar Excel.');
            }
            $crc = hexdec(hash_final($hash));
        } else {
            $panjang = strlen($data);
            $crc = crc32($data);
        }
        if ($pos + $panjang + strlen($nama) + 30 >= 0xffffffff) throw new LengthException('Batas ZIP32 terlampaui.');
        $umum = pack('vvvvvVVVvv', 20, 0, 0, 0, 33, $crc, $panjang, $panjang, strlen($nama), 0);
        $daftar .= "PK\x01\x02" . pack('v', 20) . $umum . pack('vvvVV', 0, 0, 0, 0, $pos) . $nama;
        tulisXlsx($fp, "PK\x03\x04" . $umum . $nama);
        if (is_resource($data)) {
            if (stream_copy_to_stream($data, $fp) !== $panjang) throw new RuntimeException('Gagal menyalin lembar.');
        } else {
            tulisXlsx($fp, $data);
        }
    }
    $n = count($berkas);
    if (ftell($fp) + strlen($daftar) + 22 >= 0xffffffff || $n >= 65535) throw new LengthException('Batas ZIP32 terlampaui.');
    tulisXlsx($fp, $daftar . "PK\x05\x06" . pack('vvvvVVv', 0, 0, $n, $n, strlen($daftar), ftell($fp), 0));
    if (!fflush($fp) || !rewind($fp)) throw new RuntimeException('Gagal menutup arsip.');
    return $fp;
}

function streamXlsx(array $lembar) {
    $ns   = 'http://schemas.openxmlformats.org/';
    $kop  = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $jenis = $sheet = $rel = '';
    $berkas = [];
    foreach ($lembar as $i => $l) {
        $n = $i + 1;
        $jenis .= "<Override PartName=\"/xl/worksheets/sheet$n.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
        $sheet .= '<sheet name="' . teksXml($l['nama']) . "\" sheetId=\"$n\" r:id=\"rId$n\"/>";
        $rel   .= "<Relationship Id=\"rId$n\" Type=\"{$ns}officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet$n.xml\"/>";
        $berkas["xl/worksheets/sheet$n.xml"] = lembarXlsx($l);
    }
    $n = count($lembar) + 1;
    $f = fn($font, $fill, $num) => "<xf numFmtId=\"$num\" fontId=\"$font\" fillId=\"$fill\" borderId=\"0\" xfId=\"0\" applyFont=\"1\" applyFill=\"1\" applyNumberFormat=\"1\"/>";
    return zipXlsx([
        '[Content_Types].xml' => $kop . "<Types xmlns=\"{$ns}package/2006/content-types\"><Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/><Default Extension=\"xml\" ContentType=\"application/xml\"/><Override PartName=\"/xl/workbook.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml\"/><Override PartName=\"/xl/styles.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml\"/>$jenis</Types>",
        '_rels/.rels' => $kop . "<Relationships xmlns=\"{$ns}package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"{$ns}officeDocument/2006/relationships/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>",
        'xl/workbook.xml' => $kop . "<workbook xmlns=\"{$ns}spreadsheetml/2006/main\" xmlns:r=\"{$ns}officeDocument/2006/relationships\"><sheets>$sheet</sheets></workbook>",
        'xl/_rels/workbook.xml.rels' => $kop . "<Relationships xmlns=\"{$ns}package/2006/relationships\">$rel<Relationship Id=\"rId$n\" Type=\"{$ns}officeDocument/2006/relationships/styles\" Target=\"styles.xml\"/></Relationships>",
        'xl/styles.xml' => $kop . "<styleSheet xmlns=\"{$ns}spreadsheetml/2006/main\">"
            . '<numFmts count="4"><numFmt numFmtId="164" formatCode="dd/mm/yyyy"/><numFmt numFmtId="165" formatCode="hh:mm"/><numFmt numFmtId="166" formatCode="[h]:mm"/><numFmt numFmtId="167" formatCode="dd/mm/yyyy hh:mm"/></numFmts>'
            . '<fonts count="4"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="14"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF11704A"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE6F2EC"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="9">' . $f(0, 0, 0) . $f(1, 2, 0) . $f(2, 0, 0) . $f(0, 0, 164) . $f(0, 0, 165) . $f(0, 0, 166) . $f(3, 3, 0) . $f(3, 3, 166) . $f(0, 0, 167) . '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
    ] + $berkas);
}

function buatXlsx(array $lembar) {
    $fp = streamXlsx($lembar);
    return stream_get_contents($fp);
}
