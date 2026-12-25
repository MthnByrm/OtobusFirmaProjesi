<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/autoload.php';
$saat = new Tests\SahteSaat((int) $argv[3]);
$islemler = new App\Repository\Sql\SqlIslemYoneticisi(App\Repository\Sql\Baglanti::ac());
$koltuk = new App\Service\KoltukKilitService($islemler, $saat);
$satis = new App\Service\SatinAlmaService($islemler, $saat, new App\Service\OdemeService());
$sinir = microtime(true) + 10;
touch($argv[1] . '/hazir-' . $argv[2]);
while (!is_file($argv[1] . '/basla')) {
    if (microtime(true) > $sinir) {
        exit(2);
    }
    usleep(1000);
    clearstatcache();
}
try {
    $koltuk->kilitle((int) $argv[2], 1, 0, 2, 10, 'K');
    $satis->satinAl((int) $argv[2], 1, 0, 2, [10 => ['ad' => 'Yaris Test', 'tc' => '12345678950']], 'onay');
    echo 'SATILDI';
} catch (App\Support\UygulamaHatasi $hata) {
    echo $hata->getCode();
}
