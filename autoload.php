<?php

declare(strict_types=1);

date_default_timezone_set('Europe/Istanbul');
if (!is_file(__DIR__ . '/vendor/autoload.php')) {
    throw new RuntimeException('Composer dosyaları eksik. Proje klasöründe composer install çalıştırın.');
}
require __DIR__ . '/vendor/autoload.php';
