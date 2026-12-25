<?php

declare(strict_types=1);

use App\Repository\Sql\{Baglanti, SqlKayitDeposu};

require dirname(__DIR__) . '/autoload.php';

try {
    $db = Baglanti::ac(true);
    $klasor = dirname(__DIR__) . '/database/';
    $db->exec(file_get_contents($klasor . 'schema.sql'));
    $migration = file_get_contents($klasor . 'migrations/001_etap.sql');
    foreach (explode(';', trim($migration, " \n\r;")) as $sql) {
        if (!preg_match('/CREATE INDEX (\w+) ON (\w+)/', $sql, $es)) {
            throw new RuntimeException('Migration biçimi geçersiz.');
        }
        $s = $db->prepare('SELECT COUNT(*) FROM information_schema.statistics
            WHERE table_schema=DATABASE() AND table_name=? AND index_name=?');
        $s->execute([$es[2], $es[1]]);
        if (!$s->fetchColumn()) {
            $db->exec($sql);
        }
    }
    if ($db->query('SELECT COUNT(*) FROM kullanicilar')->fetchColumn()) {
        if (!$db->query('SELECT id FROM kullanicilar WHERE id=1')->fetchColumn()) {
            throw new RuntimeException('Yonetici yok. Yeni, bos bir veritabani adi secin.');
        }
        echo "Mevcut veriler korundu. Tekrar seed uygulanmadi.\n";
        exit(0);
    }
    $db->beginTransaction();
    $depo = new SqlKayitDeposu($db);
    require $klasor . 'seed.php';
    $db->commit();
    echo "Kurulum tamamlandi. 9 tablo ve ornek veriler hazir.\n";
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, "MySQL/MariaDB hizmetini, portu ve config ayarlarini kontrol edin. " . $e->getMessage() . PHP_EOL);
    exit(1);
}
