<?php
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../xlsx.php';
cek(teksXml("A&B<>\"'") === 'A&amp;B&lt;&gt;&quot;&apos;', 'escape XML');
cek(teksXml("\0A\x01\u{FFFF}") === 'A', 'XML terlarang');
cek(teksXml("\xff") !== '', 'UTF8 XLSX');
cek(kolomXlsx(26)==='AA' && kolomXlsx(16383)==='XFD','kolom');
cek(serialXlsx('1970-01-01 12:00')==25569.5, 'tanggal');
cek(serialXlsx(null)===null, 'kosong');
$l = ['judul'=>'Tes','nama'=>'Tes','kepala'=>['Teks','Durasi'],'lebar'=>[20,12],
    'baris'=>[['=1+2 & <', [1.25,'lama']],['é😊',null]]];
$zip=buatXlsx([$l]);
$offset=0;
$xml=[];
while (substr($zip,$offset,4)==="PK\x03\x04") {
    $h=unpack('Vcrc/Vsize/Voriginal/vname/vextra', substr($zip,$offset+14,16));
    $key=substr($zip,$offset+30,$h['name']);
    $offset+=30+$h['name']+$h['extra'];
    $body=$xml[$key]=substr($zip,$offset,$h['size']);
    $offset+=$h['size'];
    cek(crc32($body)===$h['crc'], "CRC $key");
    cek((new DOMDocument())->loadXML($body,LIBXML_NONET), "XML $key");
}
cek(count($xml)===6 && substr($zip,-22,4)==="PK\x05\x06",'struktur ZIP');
cek(str_contains($xml['xl/worksheets/sheet1.xml'],'=1+2 &amp; &lt;'),'teks literal');
cek(str_contains($xml['xl/styles.xml'],'[h]:mm'),'durasi panjang');
