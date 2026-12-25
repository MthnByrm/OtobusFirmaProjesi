<?php

declare(strict_types=1);

use App\Repository\Sql\{Baglanti, SqlIslemYoneticisi};
use App\Service\{RaporService, YonetimService};
use App\Service\Iade\{IadeHesaplayici, TamIadePolitikasi, YarimIadePolitikasi, IadeYokPolitikasi};

require dirname(__DIR__) . '/autoload.php';

$dogrula = static function (bool $ok, string $mesaj): void {
    if (!$ok) {
        throw new RuntimeException($mesaj);
    }
    echo "OK $mesaj\n";
};

$ad = 'otobus_test_' . bin2hex(random_bytes(10));
putenv("OTOBUS_DB=$ad");
$dir = sys_get_temp_dir() . '/' . $ad;
mkdir($dir, 0700);
$db = Baglanti::ac(true);
try {
    $kur = proc_open([PHP_BINARY, dirname(__DIR__) . '/bin/kur.php'], [], $pipes);
    $dogrula(proc_close($kur) === 0, 'Temiz kurulum');
    foreach ($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $tablo) {
        $adet = $db->query("SELECT COUNT(*) FROM $tablo")->fetchColumn();
        $dogrula($adet > 1, "$tablo = $adet");
    }
    $islem = new SqlIslemYoneticisi($db);
    $saat = new App\Support\SistemSaati();
    $yonet = new YonetimService($islem, $saat);
    $yonet->guzergah(9, 'Ankara - Bolu', "Ankara | 0 | 0\nBolu | 140 | 200,50");
    $dogrula($yonet->katalog()['guzergahlar'][9]['duraklar'][1]['ucret'] === 20050, 'Durak ve kurus duzenleme');
    $yonet->otobus(9, '29 DEM 201', '2+2', 12);
    $dogrula($yonet->katalog()['otobusler'][9]['duzen'] === '2+2', 'Otobus duzenleme');
    $yonet->sefer(0, 9, 9, new DateTimeImmutable('+15 days'));
    $id = (int) $db->query('SELECT MAX(id) FROM seferler')->fetchColumn();
    $yonet->sefer($id, 10, 10, new DateTimeImmutable('+16 days'));
    $dogrula($db->query("SELECT otobus_id FROM seferler WHERE id=$id")->fetchColumn() === 10, 'Sefer ekle ve degistir');
    $yonet->sil('seferler', $id);
    $dogrula(!$db->query("SELECT id FROM seferler WHERE id=$id")->fetchColumn(), 'Sefer sil');
    try {
        $islem->calistir(function ($depo) {
            $depo->ekle('siparisler', ['kullanici_id' => 2, 'zaman' => time()]);
            $depo->ekle('siparisler', ['kullanici_id' => 99999, 'zaman' => time()]);
        });
        throw new RuntimeException('FK kontrolu eksik');
    } catch (PDOException $e) {
        $dogrula(
            $e->getCode() === '23000' && $db->query('SELECT COUNT(*) FROM siparisler')->fetchColumn() === 12,
            'FK hatasinda iki yazim da geri alindi'
        );
    }
    $rapor = new RaporService($islem);
    $once = $rapor->rapor()['toplam'];
    $surecler = [];
    foreach ([2, 3] as $k) {
        $komut = [PHP_BINARY, __DIR__ . '/fixtures/sql-yaris.php', $dir, (string) $k, (string) time()];
        $surecler[$k] = proc_open($komut, [1 => ['pipe','w'], 2 => ['pipe','w']], $borular[$k]);
    }
    $son = microtime(true) + 8;
    while (count(glob($dir . '/hazir-*')) < 2 && microtime(true) < $son) {
        usleep(10000);
    }
    $dogrula(count(glob($dir . '/hazir-*')) === 2, 'Iki bagimsiz SQL baglantisi hazir');
    touch($dir . '/basla');
    foreach ($surecler as $k => $proc) {
        $sonuclar[] = trim(stream_get_contents($borular[$k][1]));
        $hata = stream_get_contents($borular[$k][2]);
        fclose($borular[$k][1]);
        fclose($borular[$k][2]);
        if (proc_close($proc) || $hata) {
            throw new RuntimeException($hata);
        }
    }
    sort($sonuclar);
    $dogrula($sonuclar === ['409','SATILDI'], 'Koltuk 10: 409 + SATILDI');
    $dogrula($db->query('SELECT COUNT(*) FROM biletler')->fetchColumn() === 13, '12 -> 13 bilet');
    $sonra = $rapor->rapor()['toplam'];
    $dogrula($sonra['net'] === $once['net'] + 69000, 'Net gelir +690 TL');
    $iade = new IadeHesaplayici([new TamIadePolitikasi(), new YarimIadePolitikasi(), new IadeYokPolitikasi()]);
    $bilet = new App\Service\BiletService($islem, $saat, $iade);
    $sahip = $db->query('SELECT kullanici_id FROM siparisler ORDER BY id DESC LIMIT 1')->fetchColumn();
    $bilet->iptalEt(13, $sahip, false);
    $dogrula($rapor->rapor()['toplam']['bilet'] === $once['bilet'], 'Iptal ve aktif bilet raporu');
} finally {
    $db->exec("DROP DATABASE $ad");
    foreach (glob($dir . '/*') as $dosya) {
        unlink($dosya);
    }
    rmdir($dir);
}
