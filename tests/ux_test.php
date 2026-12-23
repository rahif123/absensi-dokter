<?php
if (PHP_SAPI !== 'cli') exit;

function markupFormUji(bool $edit) {
    ob_start();
    mulaiForm('dokter.php', 'Dokter <Uji>', 'simpan', true, $edit);
    akhirForm('Simpan', !$edit);
    $doc = new DOMDocument();
    $doc->loadHTML(ob_get_clean(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
    return new DOMXPath($doc);
}

$tambah = markupFormUji(false);
$edit = markupFormUji(true);
cek($tambah->evaluate('count(//details[@open])') == 0, 'Tambah tertutup saat masuk');
cek($edit->evaluate('count(//details[@open])') == 1, 'Editor tautan langsung');
cek($tambah->evaluate('count(//form[@method="post" and @action="dokter.php"])') == 1, 'Form POST');
cek($tambah->evaluate('string(//form/input[@name="csrf"]/@value)') === tokenCsrf(), 'CSRF formulir modal');
cek($tambah->evaluate('string(//form/input[@name="aksi"]/@value)') === 'simpan', 'Aksi simpan');
cek($tambah->evaluate('count(//button[@name="lagi"])') == 1, 'Tambah berulang');
cek($edit->evaluate('count(//button[@name="lagi"])') == 0, 'Edit tidak menambah data');
cek($edit->evaluate('string(//h2)') === 'Dokter <Uji>', 'Judul formulir aman');
cek(strip_tags(statusAktif(1)) === 'Aktif' && strip_tags(statusAktif(0)) === 'Nonaktif', 'Status');
