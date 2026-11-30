<?php
// O que o PHP deste ambiente sabe fazer com imagens (passo 25; vale para o passo 32).
// Uso: scripts/dc.sh php ../scripts/conferir-imagens.php

foreach (['gd', 'imagick', 'exif', 'fileinfo'] as $extensao) {
    echo str_pad($extensao, 10), extension_loaded($extensao) ? 'sim' : 'não', PHP_EOL;
}

if (extension_loaded('gd')) {
    $gd = gd_info();
    foreach (['JPEG Support', 'PNG Support', 'WebP Support', 'AVIF Support'] as $formato) {
        echo "GD {$formato}: ", ! empty($gd[$formato]) ? 'sim' : 'não', PHP_EOL;
    }
    echo 'GD HEIC: ', function_exists('imagecreatefromheic') ? 'sim' : 'não', PHP_EOL;
}

if (extension_loaded('imagick')) {
    echo 'Imagick HEIC: ', Imagick::queryFormats('HEI*') ? 'sim' : 'não', PHP_EOL;
}

foreach (['upload_max_filesize', 'post_max_size', 'memory_limit', 'max_file_uploads'] as $limite) {
    echo "{$limite}: ", ini_get($limite), PHP_EOL;
}
