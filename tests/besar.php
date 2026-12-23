<?php
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../xlsx.php';
$rows = (function () {
    for ($i=0; $i<50000; $i++) yield [$i, 'Tes & karakter <', [1.5,'lama']];
})();
$fp = streamXlsx([['nama'=>'Tes','judul'=>'Dataset','kepala'=>['No','Teks','Jam'],'lebar'=>[8,32,16],'baris'=>$rows]]);
echo fstat($fp)['size'] . " bytes, puncak PHP " . memory_get_peak_usage(true) . " bytes\n";
