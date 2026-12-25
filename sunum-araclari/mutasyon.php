<?php

declare(strict_types=1);

// Üretim dosyasını değiştirmez. Bozuk Etap sınıfını ayrı PHP sürecine yükler.
$kok = dirname(__DIR__);
$phpunit = $kok . '/vendor/bin/phpunit';
$filtre = 'testBitisikEtaplarCakismazAmaKesisenlerCakisir';
$calistir = static function (array $komut) use ($kok): array {
    $surec = proc_open($komut, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $borular, $kok);
    if (!is_resource($surec)) {
        throw new RuntimeException('PHP test süreci başlatılamadı.');
    }
    $cikti = stream_get_contents($borular[1]) . stream_get_contents($borular[2]);
    fclose($borular[1]);
    fclose($borular[2]);
    return [proc_close($surec), $cikti];
};
$gecici = tempnam(sys_get_temp_dir(), 'otobus-mutasyon-');
if ($gecici === false) {
    throw new RuntimeException('Geçici dosya oluşturulamadı.');
}
try {
    [$once, $cikti] = $calistir([PHP_BINARY, $phpunit, '--filter', $filtre, '--colors=never']);
    echo "1. Doğru kural\n", $cikti;
    if ($once !== 0) {
        throw new RuntimeException('Başlangıç testi geçmedi.');
    }
    $kaynak = file_get_contents($kok . '/src/Model/Etap.php');
    // < yerine <= kullanmak bitişik etapları yanlışlıkla çakıştırır.
    $bozuk = str_replace(' < $', ' <= $', $kaynak, $adet);
    if ($adet !== 2 || file_put_contents($gecici, $bozuk) === false) {
        throw new RuntimeException('Mutasyon hazırlanamadı.');
    }
    [$kod, $cikti] = $calistir([
        PHP_BINARY, '-d', 'auto_prepend_file="' . str_replace('\\', '/', $gecici) . '"',
        $phpunit, '--filter', $filtre, '--colors=never',
    ]);
    echo "\n2. Geçici bozuk kural\n", $cikti;
    if ($kod !== 1 || !str_contains($cikti, 'FAILURES!') || !str_contains($cikti, 'Failed asserting')) {
        throw new RuntimeException('Test mutasyonu beklenen assertion hatasıyla yakalamadı.');
    }
    [$son, $cikti] = $calistir([PHP_BINARY, $phpunit, '--filter', $filtre, '--colors=never']);
    echo "\n3. Asıl kural tekrar\n", $cikti;
    if ($son !== 0) {
        throw new RuntimeException('Son kontrol geçmedi.');
    }
    echo "\nMUTASYON YAKALANDI. Asıl kaynak dosyası değiştirilmedi.\n";
} finally {
    unlink($gecici);
}
