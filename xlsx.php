<?php
// Pembuat file .xlsx sederhana. Tidak memerlukan ekstensi zip atau pustaka lain.

// Nilai sel: teks, angka, null, atau [nilai, gaya]. Gaya: lihat GAYA_XLSX.
const GAYA_XLSX = ['biasa' => 0, 'kepala' => 1, 'judul' => 2, 'tanggal' => 3, 'jam' => 4, 'lama' => 5, 'total' => 6, 'total_lama' => 7];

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
    return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s), ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
}

// $lembar: ['nama', 'judul', 'kepala' => [], 'baris' => [[]], 'total' => [] (opsional), 'lebar' => []]
function lembarXlsx(array $l) {
    $semua = [[[$l['judul'], 'judul']], [], array_map(fn($k) => [$k, 'kepala'], $l['kepala']), ...$l['baris']];
    if (!empty($l['total'])) $semua[] = $l['total'];
    $x = '';
    foreach ($semua as $r => $sel) {
        $x .= '<row r="' . ($r + 1) . '">';
        foreach (array_values($sel) as $c => $v) {
            [$v, $g] = is_array($v) ? $v : [$v, 'biasa'];
            $a = ' r="' . kolomXlsx($c) . ($r + 1) . '" s="' . GAYA_XLSX[$g] . '"';
            if ($v === null || $v === '')           $x .= "<c$a/>";
            elseif (is_int($v) || is_float($v))     $x .= "<c$a><v>" . json_encode($v) . '</v></c>';
            else                                    $x .= "<c$a t=\"inlineStr\"><is><t xml:space=\"preserve\">" . teksXml($v) . '</t></is></c>'; // selalu teks, tidak pernah rumus
        }
        $x .= '</row>';
    }
    $kolom = '';
    foreach ($l['lebar'] as $i => $w) $kolom .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
    $akhir = kolomXlsx(count($l['kepala']) - 1) . (3 + count($l['baris']));
    return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
        . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="3" topLeftCell="A4" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
        . "<cols>$kolom</cols><sheetData>$x</sheetData><autoFilter ref=\"A3:$akhir\"/>"
        . '<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/></worksheet>';
}

// Zip tanpa kompresi: cukup untuk xlsx dan tidak butuh ekstensi zip.
function zipXlsx(array $berkas) {
    $isi = $daftar = '';
    foreach ($berkas as $nama => $data) {
        $umum = pack('vvvvvVVVvv', 20, 0, 0, 0, 33, crc32($data), strlen($data), strlen($data), strlen($nama), 0);
        $daftar .= "PK\x01\x02" . pack('v', 20) . $umum . pack('vvvVV', 0, 0, 0, 0, strlen($isi)) . $nama;
        $isi    .= "PK\x03\x04" . $umum . $nama . $data;
    }
    $n = count($berkas);
    return $isi . $daftar . "PK\x05\x06" . pack('vvvvVVv', 0, 0, $n, $n, strlen($daftar), strlen($isi), 0);
}

function buatXlsx(array $lembar) {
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
            . '<numFmts count="3"><numFmt numFmtId="164" formatCode="dd/mm/yyyy"/><numFmt numFmtId="165" formatCode="hh:mm"/><numFmt numFmtId="166" formatCode="[h]:mm"/></numFmts>'
            . '<fonts count="4"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="14"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF11704A"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE6F2EC"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="8">' . $f(0, 0, 0) . $f(1, 2, 0) . $f(2, 0, 0) . $f(0, 0, 164) . $f(0, 0, 165) . $f(0, 0, 166) . $f(3, 3, 0) . $f(3, 3, 166) . '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
    ] + $berkas);
}
