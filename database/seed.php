<?php

declare(strict_types=1);

// Statik örnek kümesi yalnızca kurulumda okunur. Kimlikler ve ilişkiler korunur.
$ornek = json_decode(file_get_contents(__DIR__ . '/ornek.json'), true, 512, JSON_THROW_ON_ERROR);
$ornek['kullanicilar'][] = [
    'id' => 3, 'ad' => 'İkinci Yolcu', 'eposta' => 'yolcu2@otobusbilet.test',
    'parola' => password_hash('Yolcu2026!', PASSWORD_DEFAULT), 'rol' => 'yolcu',
];
$bugun = new DateTimeImmutable('today');
foreach ($ornek['seferler'] as &$sefer) {
    $zaman = $bugun->modify('+' . $sefer['gun'] . ' days ' . $sefer['saat']);
    $sefer['kalkis'] = $zaman->getTimestamp();
    unset($sefer['saat'], $sefer['gun']);
}
unset($sefer);
foreach ($ornek['siparisler'] as &$siparis) {
    $siparis['zaman'] = time();
}
unset($siparis);
foreach (['kullanicilar','guzergahlar','otobusler','seferler','yolcular','siparisler','biletler'] as $tablo) {
    foreach ($ornek[$tablo] as $satir) {
        $id = $satir['id'];
        unset($satir['id']);
        if ($depo->ekle($tablo, $satir) !== $id) {
            throw new RuntimeException('Örnek veri için boş ve yeni bir veritabanı seçin.');
        }
    }
}
foreach (['Bolu','Yozgat'] as $i => $sehir) {
    $depo->ekle('guzergahlar', ['ad' => "Ankara - $sehir (örnek)", 'duraklar' => [
        ['sehir'=>'Ankara','dakika'=>0,'ucret'=>0], ['sehir'=>$sehir,'dakika'=>150,'ucret'=>30000],
    ]]);
    $depo->ekle('otobusler', ['plaka'=>'29 DEM '.(101+$i),'duzen'=>'2+1','sira'=>10]);
    $depo->ekle('kilitler', ['sefer_id'=>2,'kullanici_id'=>2+$i,'koltuk'=>15+$i,
        'binis'=>0,'inis'=>3,'cinsiyet'=>'K','bitis'=>time()+600]);
}
