# Aşama 3 testleri ve logları

**OtobüsBilet / Aşama 3 · PHP Programlama · 24 Aralık 2026 · Yerel test**

## İçindekiler

1. [Sonuçlar](#sonuçlar)
2. [SQL kontrolleri (01–20)](#sql-kontrolleri-0120)
3. [Kanıt: MariaDB ve web sunucusu logları](#kanıt-mariadb-ve-web-sunucusu-logları)
4. [PHPUnit testleri (P01–P38)](#phpunit-testleri-p01p38)
5. [Mutasyon deneyi](#mutasyon-deneyi)
6. [HTTP kontrolleri (H01–H23)](#http-kontrolleri-h01h23)
7. [AJAX senaryoları (A01–A05)](#ajax-senaryoları-a01a05)
8. [Testleri tekrarlama](#testleri-tekrarlama)

## Sonuçlar

**Bir koltuk için iki istek, tek satış**

Yerel test koşusu: PHP 8.5.12 • MariaDB 10.11.16 • PHPUnit 11.5.57

| Kontrol | Kapsam | Açıklama |
| --- | --- | --- |
| **38 PHPUnit testi** | 69 doğrulama | 32 çekirdek testi, 3 JSON regresyon testi ve 3 PNR testi geçti. Bir test birden çok koşulu denetleyebiliyor. |
| **20 SQL kontrolü** | 1 bütünleşik senaryo | Kurulum için 1, örnek veriler için 9, yönetim için 4, geri alma için 1, iki bağlantı ve satış için 3, gelir ile iptal için 2 kontrol geçti. |
| **23 HTTP kontrolü** | 35 sunucu isteği | Oturum, yetki, formlar, bilet ve yönetim işlemlerini denedik. Hazırlık ve yönlendirmeler de istek oluşturdu. |
| **5 AJAX senaryosu** | 5 doğru ekran mesajı | JavaScript koduna sahte ağ yanıtları verdik. İptal edilen istekte hata alanının boş kaldığını da doğruladık. |
| **1 mutasyon deneyi** | 3 çalıştırma | Doğru kural geçti, geçici hatalı sürümde test beklediğimiz gibi kaldı. Asıl kod tekrar geçti. Bu deney var olan bir testi kullanıyor. |

### Kontrolleri nasıl okumalı?

Farklı ölçüleri tek bir test sayısı olarak toplamadık. Önce SQL ve loglar, ardından kod örnekleri geliyor. Kod alanlarında gerçek dosya satırları var. Satır numaraları atlıyorsa yalnızca ilgili bölümler seçildi.

## SQL kontrolleri (01–20)

### Kurulum ve dokuz tablonun kontrolü

`yaris-testi.bat` • Test, rastgele ad verdiği ayrı bir veritabanında çalıştı.

#### 01 · Temiz kurulum

PHP süreci kurulum betiğini çalıştırdı. Çıkış kodu sıfırdı. Ayrıca aynı demo kurulumunu iki kez çalıştırınca ikinci seferde mevcut veriler korundu.

`tests/sql.php`

```php
18 | $ad = 'otobus_test_' . bin2hex(random_bytes(10));
19 | putenv("OTOBUS_DB=$ad");
22 | $db = Baglanti::ac(true);
24 |     $kur = proc_open([PHP_BINARY, dirname(__DIR__) . '/bin/kur.php'], [], $pipes);
25 |     $dogrula(proc_close($kur) === 0, 'Temiz kurulum');
```

#### 02–10 · Her tabloda birden fazla kayıt

`SHOW TABLES` ile tabloları aldık. `COUNT(*)` her tablonun satırlarını saydı. Dokuz tablonun her birinde sonuç birden büyüktü.

`tests/sql.php`

```php
26 | foreach ($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $tablo) {
27 |     $adet = $db->query("SELECT COUNT(*) FROM $tablo")->fetchColumn();
28 |     $dogrula($adet > 1, "$tablo = $adet");
29 | }
```

#### Sonuç · Başlangıç verisi

12 bilet, 39 durak, 10 güzergâh, 2 kilit, 3 kullanıcı, 10 otobüs, 90 sefer, 12 sipariş ve 12 yolcu bulundu. Test sonunda betik kendi geçici veritabanını kaldırdı.

`tests/sql.php`

```php
87 | } finally {
88 |     $db->exec("DROP DATABASE $ad");
89 |     foreach (glob($dir . '/*') as $dosya) {
90 |         unlink($dosya);
91 |     }
92 |     rmdir($dir);
```

### Yönetici değişiklikleri kalıcı mı?

Düzenleme sonrasında uygulamadan veya SQL sorgusundan geri okuduğumuz değerleri karşılaştırdık.

#### 11 · Durak ücreti

Bolu durağına 200,50 TL yazdık. Yeniden okuduğumuz değer 20.050 kuruştu.

`tests/sql.php`

```php
33 | $yonet->guzergah(9, 'Ankara - Bolu', "Ankara | 0 | 0\nBolu | 140 | 200,50");
34 | $dogrula($yonet->katalog()['guzergahlar'][9]['duraklar'][1]['ucret'] === 20050, 'Durak ve kurus duzenleme');
```

#### 12 · Otobüs düzeni

9 numaralı otobüsün düzenini değiştirdik. Katalogda 2+2 görünmesini doğruladık.

`tests/sql.php`

```php
35 | $yonet->otobus(9, '29 DEM 201', '2+2', 12);
36 | $dogrula($yonet->katalog()['otobusler'][9]['duzen'] === '2+2', 'Otobus duzenleme');
```

#### 13 · Sefer ekleme ve güncelleme

Yeni sefer ekledik. Kimliğini alıp farklı bir araca bağladık. SQL sorgusu 10 numaralı aracı döndürdü.

`tests/sql.php`

```php
37 | $yonet->sefer(0, 9, 9, new DateTimeImmutable('+15 days'));
38 | $id = (int) $db->query('SELECT MAX(id) FROM seferler')->fetchColumn();
39 | $yonet->sefer($id, 10, 10, new DateTimeImmutable('+16 days'));
40 | $dogrula($db->query("SELECT otobus_id FROM seferler WHERE id=$id")->fetchColumn() === 10, 'Sefer ekle ve degistir');
```

#### 14 · Seferi silme

Deneme seferini sildik. Aynı kimlikle tekrar aradığımızda kayıt dönmedi.

`tests/sql.php`

```php
41 | $yonet->sil('seferler', $id);
42 | $dogrula(!$db->query("SELECT id FROM seferler WHERE id=$id")->fetchColumn(), 'Sefer sil');
```

### Hata anında ve eşzamanlı satışta ne oldu?

Kayıt bütünlüğü ve yarış durumu farklı adımlarda sınandı.

#### 15 · Yabancı anahtar ve geri alma

Aynı işlemde önce geçerli kullanıcıya, sonra bulunmayan 99999 numaralı kullanıcıya sipariş ekledik. SQLSTATE 23000 geldi. Sipariş sayısı 12 kaldı. İlk yazma da geri alındı.

`tests/sql.php`

```php
44 |     $islem->calistir(function ($depo) {
45 |         $depo->ekle('siparisler', ['kullanici_id' => 2, 'zaman' => time()]);
46 |         $depo->ekle('siparisler', ['kullanici_id' => 99999, 'zaman' => time()]);
49 | } catch (PDOException $e) {
51 |         $e->getCode() === '23000' && $db->query('SELECT COUNT(*) FROM siparisler')->fetchColumn() === 12,
52 |         'FK hatasinda iki yazim da geri alindi'
```

#### 16 · İki bağlantı aynı anda hazır

2 ve 3 numaralı kullanıcılar için iki bağımsız PHP süreci açtık. İki hazır dosyasını gördükten sonra ortak başlama işareti verdik.

`tests/sql.php`

```php
58 | foreach ([2, 3] as $k) {
59 |     $komut = [PHP_BINARY, __DIR__ . '/fixtures/sql-yaris.php', $dir, (string) $k, (string) time()];
60 |     $surecler[$k] = proc_open($komut, [1 => ['pipe','w'], 2 => ['pipe','w']], $borular[$k]);
66 | $dogrula(count(glob($dir . '/hazir-*')) === 2, 'Iki bagimsiz SQL baglantisi hazir');
67 | touch($dir . '/basla');
```

#### 17 · 10 numaralı koltuk

İki süreç aynı seferde 0–2 etabını hedefledi. Birinden `SATILDI`, diğerinden `409` döndü. Bu sayılar alt süreçlerin çıktısıdır.

`tests/sql.php`

```php
76 | }
77 | sort($sonuclar);
78 | $dogrula($sonuclar === ['409','SATILDI'], 'Koltuk 10: 409 + SATILDI');
```

### Satış, gelir ve iptal birbirini tutuyor mu?

Başlangıç değerlerini sakladık ve her işlemden sonra yeniden okuduk.

#### 18 · Bir yeni bilet

Başlangıçta iptallerle birlikte 12 bilet vardı. İki istekten sonra 13 kayıt saydık. İki satış olsaydı sonuç 14 olurdu.

`tests/sql.php`

```php
79 | $dogrula($db->query('SELECT COUNT(*) FROM biletler')->fetchColumn() === 13, '12 -> 13 bilet');
```

#### 19 · Gelir farkı

Satış öncesi ve sonrası raporu karşılaştırdık. Net artış 69.000 kuruş, yani 690 TL oldu. Gelir yalnızca bir kez arttı.

`tests/sql.php`

```php
56 | $once = $rapor->rapor()['toplam'];
80 | $sonra = $rapor->rapor()['toplam'];
81 | $dogrula($sonra['net'] === $once['net'] + 69000, 'Net gelir +690 TL');
```

#### 20 · Aktif bilet sayısı

Son siparişin sahibini bulup 13 numaralı bileti iptal ettik. Aktif bilet sayısı ilk değerine döndü. Bu kontrol iptal sonrası net geliri ayrıca ölçmüyor.

`tests/sql.php`

```php
82 | $iade = new IadeHesaplayici([new TamIadePolitikasi(), new YarimIadePolitikasi(), new IadeYokPolitikasi()]);
83 | $bilet = new App\Service\BiletService($islem, $saat, $iade);
84 | $sahip = $db->query('SELECT kullanici_id FROM siparisler ORDER BY id DESC LIMIT 1')->fetchColumn();
85 | $bilet->iptalEt(13, $sahip, false);
86 | $dogrula($rapor->rapor()['toplam']['bilet'] === $once['bilet'], 'Iptal ve aktif bilet raporu');
```

## Kanıt: MariaDB ve web sunucusu logları

### Genel sorgu kaydında iki bağlantı

MariaDB General Query Log • Test portu 3397 • Bağlantı numaraları 8 ve 9

İki süreç ortak satırı kilitlemek için aynı SQL sorgusunu gönderdi. Aşağıdaki satırlar kayıt sırasındadır. Okunabilirlik için boşlukları düzenledik ve diğer sorguları çıkardık.

```text
1 | 9 Query START TRANSACTION
2 | 8 Query START TRANSACTION
3 | 9 Execute SELECT id FROM kullanicilar WHERE id = 1 FOR UPDATE
4 | 8 Execute SELECT id FROM kullanicilar WHERE id = 1 FOR UPDATE
5 | 8 Query COMMIT
6 | 9 Query ROLLBACK
7 | 8 Query START TRANSACTION
8 | 8 Execute SELECT id FROM kullanicilar WHERE id = 1 FOR UPDATE
9 | 8 Query COMMIT
```

#### 8 ve 9 neyi ifade ediyor?

Bunlar MariaDB bağlantı numaralarıdır. 8 numaralı bağlantı seçimi kaydetti, 9 numara işlemi geri aldı. Ardından 8 numaralı bağlantı satış için yeni işlem açıp kaydetti.

#### Testin sonuçları

```text
OK FK hatasinda iki yazim da geri alindi
OK Iki bagimsiz SQL baglantisi hazir
OK Koltuk 10: 409 + SATILDI
OK 12 -> 13 bilet
OK Net gelir +690 TL
OK Iptal ve aktif bilet raporu
```

Genel log sunucuya gelen komutları gösterir. Satışın sonucu ve gelir farkı için yukarıdaki test çıktısını kullandık. Log satırlarının sırası tek başına kilidi önce kimin aldığını kanıtlamaz.

*Ek dosyalar: `mariadb-general.log` ve `sql.txt`. Genel kayıt yalnızca yalıtılmış test sunucusunda açıldı. Kullanıcı verisi içerebilecek sorgular paylaşılmadı.*

### Her hata kodu başarısız test mi?

PHP geliştirme sunucusu • 127.0.0.1:18037 • Deneme sırasında 35 istek

Misafir yönetim ekranını açmaya çalıştığında beklediğimiz yanıt 403’tü. Aşağıdaki kayıtta bu yanıtı görmek erişim kontrolünün bu denemede çalıştığını gösteriyor.

```text
 1 | [Thu Dec 24 04:10:36 2026] 127.0.0.1:62251 [200]: GET /
 2 | [Thu Dec 24 04:10:36 2026] 127.0.0.1:62254 [404]: GET /database/ornek.json
 3 | [Thu Dec 24 04:10:36 2026] 127.0.0.1:62256 [403]: GET /?sayfa=yonetim
 4 | [Thu Dec 24 04:10:36 2026] 127.0.0.1:62258 [401]: GET /?sayfa=odeme
 5 | [Thu Dec 24 04:10:36 2026] 127.0.0.1:62260 [403]: POST /?sayfa=giris-yap
 6 | [Thu Dec 24 04:10:36 2026] 127.0.0.1:62262 [405]: GET /?sayfa=yonetim-sil
12 | [Thu Dec 24 04:10:36 2026] 127.0.0.1:62274 [422]: POST /?sayfa=kayit-ol
14 | [Thu Dec 24 04:10:36 2026] 127.0.0.1:62278 [303]: POST /?sayfa=giris-yap
17 | [Thu Dec 24 04:10:36 2026] 127.0.0.1:62284 [200]: GET /?sayfa=koltuk-durum&sefer=1&binis=0&inis=2
23 | [Thu Dec 24 04:10:37 2026] 127.0.0.1:62299 [200]: GET /?sayfa=yonetim
28 | [Thu Dec 24 04:10:37 2026] 127.0.0.1:62309 [422]: POST /?sayfa=yonetim-kaydet
35 | [Thu Dec 24 04:10:37 2026] 127.0.0.1:62323 [409]: POST /?sayfa=yonetim-sil
```

- **200 ve 303:** 200 başarılı yanıtı, 303 ise yönlendirmeyi gösterir. Girişten sonraki sayfa ayrıca istek oluşturur.
- **401, 403, 404 ve 405:** Oturum gereksinimi, erişim engeli, bulunamayan sayfa ve izin verilmeyen istek yöntemi için farklı yanıtlar bekledik.
- **422 ve 409:** 422 hatalı form içindir. En alttaki 409 biletli seferi silme denemesidir. Eşzamanlı satışın 409 sonucu ayrı SQL testinin çıktısında yer alır.
- **Kayıtların kapsamı:** `web.log` bütün deneme trafiğini içerir. Soldaki numara istek sırasıdır. Bunlar uygulamanın kalıcı kullanıcı işlem geçmişi değildir.

## PHPUnit testleri (P01–P38)

**Çekirdek (P01–P32)** • 32 test, 57 doğrulama • Sahte saat ve bellek deposuyla iş kurallarını sınadık.

### Etap ve koltuk komşuluğu

#### P01 · Etapların kesişmesi

0–2 ve 2–4 yalnızca durakta buluşur. 0–3 ile 2–4 ortak yol kullanır. İlkinde `false`, diğerinde `true` bekledik.

`tests/CekirdekTest.php`

```php
66 | self::assertFalse(EtapCakisma::varMi(0, 2, 2, 4));
67 | self::assertTrue(EtapCakisma::varMi(0, 3, 2, 4));
68 | self::assertTrue(EtapCakisma::varMi(1, 2, 0, 4));
```

#### P02 · Koltuk komşuluğu

2+1 ve 2+2 düzenlerinde yan koltuğu bulduk. Koridorun karşısındaki koltuğu komşu saymadık.

`tests/CekirdekTest.php`

```php
73 | self::assertSame(2, KoltukPlani::komsu('2+1', 1));
74 | self::assertNull(KoltukPlani::komsu('2+1', 3));
75 | self::assertSame(4, KoltukPlani::komsu('2+2', 3));
76 | self::assertSame(1, KoltukPlani::komsu('2+2', 2));
```

#### P03 · İkinci kişinin aynı seçimi

Bir yolcu 10 numarayı ayırdı. Aynı etapta diğer yolcu koltuğu kilitli gördü ve seçiminde 409 aldı.

`tests/CekirdekTest.php`

```php
81 | $this->koltuklar->kilitle(2, 1, 0, 2, 10, 'K');
82 | self::assertSame('kilitli', $this->koltuklar->durum(3, 1, 0, 2)['harita'][10]);
83 | $this->expectExceptionCode(409);
84 | $this->koltuklar->kilitle(3, 1, 0, 2, 10, 'K');
```

### Koltuk seçiminin sınırları

#### P04 · Bitişik etapta yeniden seçim

İlk yolcunun indiği noktadan başlayan yolculuk için aynı koltuk ikinci yolcuya açıldı.

`tests/CekirdekTest.php`

```php
89 | $this->koltuklar->kilitle(2, 1, 0, 2, 10, 'K');
90 | $this->koltuklar->kilitle(3, 1, 2, 4, 10, 'E');
91 | self::assertSame('secili', $this->koltuklar->durum(3, 1, 2, 4)['harita'][10]);
```

#### P05 · On dakikalık sürenin sınırı

Sahte saati 599 saniye ilerlettik. Kilit sürdü. Bir saniye daha ekleyince kilit kalktı ve başka bir yolcu seçebildi.

`tests/CekirdekTest.php`

```php
 96 | $this->koltuklar->kilitle(2, 1, 0, 2, 10, 'K');
 97 | $this->saat->zaman += 599;
 98 | self::assertSame('kilitli', $this->koltuklar->durum(3, 1, 0, 2)['harita'][10]);
 99 | $this->saat->zaman++;
100 | self::assertArrayNotHasKey(10, $this->koltuklar->durum(3, 1, 0, 2)['harita']);
102 | self::assertSame('secili', $this->koltuklar->durum(3, 1, 0, 2)['harita'][10]);
```

#### P06 · Yan koltuk kuralı

Projenin komşu koltuk kuralına aykırı bir seçim yaptık. Servis 409 ile reddetti.

`tests/CekirdekTest.php`

```php
107 | $this->expectExceptionCode(409);
108 | $this->koltuklar->kilitle(3, 1, 0, 2, 2, 'E');
```

### Seçimden ödemeye

#### P07 · Altıncı koltuk

Bir işlemde beş koltuk seçtik. Altıncı denemede en fazla beş koltuk seçilebileceği uyarısını aldık.

`tests/CekirdekTest.php`

```php
113 | foreach ([7, 8, 9, 10, 11] as $koltuk) {
114 |     $this->koltuklar->kilitle(2, 1, 0, 2, $koltuk, 'K');
116 | $this->expectExceptionMessage('en fazla 5');
117 | $this->koltuklar->kilitle(2, 1, 0, 2, 12, 'K');
```

#### P08 · Süresi biten seçim

Saati tam 600 saniye ileri aldık. Süresi dolmuş koltukla ödeme denemesi 409 ile reddedildi.

`tests/CekirdekTest.php`

```php
122 | $this->koltuklar->kilitle(2, 1, 0, 2, 10, 'K');
123 | $this->saat->zaman += 600;
124 | $this->expectExceptionCode(409);
125 | $this->satis->satinAl(2, 1, 0, 2, [10 => ['ad' => 'Demo Test', 'tc' => '12345678950']], 'onay');
```

#### P09 · Ödeme reddi ve tekrar deneme

Ödeme reddedilince seçim korundu. Tekrar onay verdiğimizde koltuk doldu, PNR ile bilet bulundu ve kimlik maskelendi.

`tests/CekirdekTest.php`

```php
133 |     $this->satis->satinAl(2, 1, 0, 2, $yolcular, 'ret');
138 | self::assertSame('secili', $this->koltuklar->durum(2, 1, 0, 2)['harita'][10]);
139 | self::assertCount(12, $this->biletler->biletlerim(2));
140 | $siparis = $this->satis->satinAl(2, 1, 0, 2, $yolcular, 'onay');
144 | self::assertSame($bilet['id'], $this->biletler->sorgula($bilet['pnr'], '12345678950'));
145 | self::assertSame('*********50', $bilet['maskeli_tc']);
```

### Hata, iptal ve bilet yetkisi

#### P10 · Bellekte yarım işlem

Kopya depoya kayıt eklerken bilerek hata ürettik. İlk durum korundu. Bu deney bellekteki davranışı ölçer.

`tests/CekirdekTest.php`

```php
152 |         $depo->ekle('siparisler', ['kullanici_id' => 2, 'zaman' => 0]);
153 |         throw new RuntimeException('deneme');
158 | }
159 | self::assertCount(
160 |     12,
```

#### P11 · İptal, harita ve gelir

Bilet iptalinde net gelir 690 TL, aktif sayı bir azaldı. Başka etapta satılmış bölüm dolu kaldı.

`tests/CekirdekTest.php`

```php
169 | $this->biletler->iptalEt(1, 2, false);
170 | $this->biletler->iptalEt(1, 2, false);
172 | self::assertSame($once['net'] - 69000, $sonra['net']);
173 | self::assertSame($once['bilet'] - 1, $sonra['bilet']);
174 | self::assertArrayNotHasKey(1, $this->koltuklar->durum(2, 1, 0, 2)['harita']);
175 | self::assertSame('dolu', $this->koltuklar->durum(2, 1, 2, 4)['harita'][1]);
```

#### P12 · Başkasının bileti

Yetkisi olmayan kullanıcı bilet ayrıntısını istedi. Sistem kaydın içeriğini göstermeden 404 döndürdü.

`tests/CekirdekTest.php`

```php
180 | $this->expectExceptionCode(404);
181 | $this->biletler->bilet(1, 3, false);
```

### Sefer saati, araç ve yolcu bilgileri

#### P13 · Ara duraktan biniş

Gece başlayan seferi sonraki günün ara durağında aradık. Doğru kalkış 04.25 ve ücret 400 TL çıktı.

`tests/CekirdekTest.php`

```php
186 | $arama = new SeferAramaService($this->islemler, $this->saat);
187 | $seferler = $arama->ara('Ankara', 'Sivas', new DateTimeImmutable('2026-11-12'));
188 | $gecedenGelen = array_column($seferler, null, 'sefer_id')[81];
189 | self::assertSame(2, $gecedenGelen['binis']);
190 | self::assertSame('04:25', date('H:i', $gecedenGelen['kalkis']));
191 | self::assertSame(40000, $gecedenGelen['ucret']);
```

#### P14 · Çakışan araç ataması

Aynı aracı çakışan saatlerde başka sefere atamayı denedik. Sistem 409 ile işlemi durdurdu.

`tests/CekirdekTest.php`

```php
196 | $yonetim = new YonetimService($this->islemler, $this->saat);
197 | $this->expectExceptionCode(409);
198 | $yonetim->sefer(0, 2, 1, new DateTimeImmutable('2026-11-11 09:00'));
```

#### P15 · Kimlik numarası kontrolü

Geçerli örnek kabul edildi. Son hanesi değiştirilmiş örnek ile tamamı sıfır olan girdi reddedildi.

`tests/CekirdekTest.php`

```php
203 | self::assertTrue(TcKimlikDogrulayici::gecerli('12345678950'));
204 | self::assertFalse(TcKimlikDogrulayici::gecerli('12345678951'));
205 | self::assertFalse(TcKimlikDogrulayici::gecerli('00000000000'));
```

### İade oranı ve kuruş hesabı

#### P16–19 · İadenin dört zaman sınırı

Dört ayrı denemede 24 saat 1 dakika kala %100, tam 24 ve tam 6 saat kala %50, 5 saat 59 dakika kala %0 iade doğrulandı.

`tests/CekirdekTest.php`

```php
211 | self::assertSame($oran, $this->iadeler->hesapla(10000, $saniye)['oran']);
217 |     '24 saat 1 dakika' => [86460, 100],
218 |     '24 saat' => [86400, 50],
219 |     '6 saat' => [21600, 50],
220 |     '5 saat 59 dakika' => [21540, 0],
```

#### P20 · Geçmiş kalkış

Kalkış geçtikten sonra iade hesaplaması istedik. İşlem 409 ile reddedildi.

`tests/CekirdekTest.php`

```php
226 | $this->expectExceptionCode(409);
227 | $this->iadeler->hesapla(10000, -1);
```

#### P21 · Yarım kuruş

10.001 kuruşun yarısı 5.000,5 kuruştur. Beklenen ve gerçekleşen tutar 5.001 kuruş, yani 50,01 TL oldu.

`tests/CekirdekTest.php`

```php
232 | self::assertSame(5001, $this->iadeler->hesapla(10001, 21600)['tutar']);
```

### PNR hatası ve kilit süresi

#### P22 · PNR üretim hatası

Geçersiz PNR kaynağı verdik. Sipariş ve bilet sayısı 12’de kaldı. Yolcunun koltuk seçimi korundu.

`tests/CekirdekTest.php`

```php
242 | new \App\Service\PnrUretici(new SiraliPnrKaynak(['bozuk']))
248 | self::assertCount(12, $this->biletler->biletlerim(2));
249 | self::assertCount(12, $this->islemler->oku(fn (KayitDeposuInterface $d): array => $d->tumu('siparisler')));
250 | self::assertSame('secili', $this->koltuklar->durum(2, 1, 0, 2)['harita'][10]);
```

#### P23 · Satılan koltuğu tekrar ayırma

Satışı tamamladıktan sonra aynı etap ve koltuk için yeniden kilit istedik. İstek 409 aldı.

`tests/CekirdekTest.php`

```php
256 | $this->koltuklar->kilitle(2, 1, 0, 2, 10, 'K');
257 | $this->satis->satinAl(2, 1, 0, 2, [10 => ['ad' => 'Demo Test', 'tc' => '12345678950']], 'onay');
258 | $this->expectExceptionCode(409);
259 | $this->koltuklar->kilitle(3, 1, 0, 2, 10, 'K');
```

#### P24 · Tekrar seçim süreyi uzatır mı?

Aynı kilidi tekrar isteyip ilk ve son bitiş zamanını karşılaştırdık. Bitiş değişmedi.

`tests/CekirdekTest.php`

```php
264 | $this->koltuklar->kilitle(2, 1, 0, 2, 10, 'K');
265 | $once = $this->koltuklar->durum(2, 1, 0, 2)['secimler'][0]['bitis'];
266 | $this->saat->zaman += 200;
267 | $this->koltuklar->kilitle(2, 1, 0, 2, 10, 'K');
268 | self::assertSame($once, $this->koltuklar->durum(2, 1, 0, 2)['secimler'][0]['bitis']);
```

### Yetki ve silme kuralları

#### P25 · Başkasının seçimini bırakma

Diğer kullanıcı kilidi kaldırmayı denedi. İlk kişinin koltuğu seçili kalmaya devam etti.

`tests/CekirdekTest.php`

```php
273 | $this->koltuklar->kilitle(2, 1, 0, 2, 10, 'K');
274 | $this->koltuklar->birak(3, 1, 0, 2, 10);
275 | self::assertSame('secili', $this->koltuklar->durum(2, 1, 0, 2)['harita'][10]);
```

#### P26 · Başkasının seçimiyle ödeme

Bir yolcunun ayırdığı koltuğu farklı bir hesap satın almaya çalıştı. Satış 409 ile engellendi.

`tests/CekirdekTest.php`

```php
280 | $this->koltuklar->kilitle(2, 1, 0, 2, 10, 'K');
281 | $this->expectExceptionCode(409);
282 | $this->satis->satinAl(3, 1, 0, 2, [10 => ['ad' => 'Demo Test', 'tc' => '12345678950']], 'onay');
```

#### P27 · Biletli seferi silme

Üzerinde bilet bulunan seferi silmek istedik. Servis 409 ile kayıtları korudu.

`tests/CekirdekTest.php`

```php
287 | $this->expectExceptionCode(409);
288 | (new YonetimService($this->islemler, $this->saat))->sil('seferler', 1);
```

### Yönetim kayıtları

#### P28 · Kullanılan güzergâh

Bir seferin kullandığı güzergâhı silmek istedik. Bağlı kayıtlar nedeniyle 409 aldık.

`tests/CekirdekTest.php`

```php
293 | $this->expectExceptionCode(409);
294 | (new YonetimService($this->islemler, $this->saat))->sil('guzergahlar', 1);
```

#### P29 · Boş otobüsün yaşam döngüsü

Araç ekledik, düzenini 2+2 yaptık ve sildik. Değişiklikten sonra düzeni, silmeden sonra listeden kalktığını kontrol ettik.

`tests/CekirdekTest.php`

```php
299 | $yonetim = new YonetimService($this->islemler, $this->saat);
300 | $yonetim->otobus(0, '29 TST 123', '2+1', 10);
302 | $yonetim->otobus($id, '29 TST 124', '2+2', 12);
303 | self::assertSame('2+2', $yonetim->katalog()['otobusler'][$id]['duzen']);
304 | $yonetim->sil('otobusler', $id);
305 | self::assertArrayNotHasKey($id, $yonetim->katalog()['otobusler']);
```

#### P30 · Kullanılmayan güzergâh

Yeni bir güzergâh ekleyip sildik. Bağlı sefer bulunmayınca silme işlemi tamamlandı.

`tests/CekirdekTest.php`

```php
310 | $yonetim = new YonetimService($this->islemler, $this->saat);
311 | $yonetim->guzergah(0, 'Test Rota', "Ankara | 0 | 0\nBolu | 120 | 200");
312 | $kayitlar = $yonetim->katalog()['guzergahlar'];
313 | $id = max(array_keys($kayitlar));
314 | $yonetim->sil('guzergahlar', $id);
315 | self::assertArrayNotHasKey($id, $yonetim->katalog()['guzergahlar']);
```

### İptal ve geçersiz yolcu

#### P31 · İptal edilen koltuğu ayırma

İptal edilen etaptaki koltuğu ikinci yolcu seçti. Haritada yeni kullanıcı için seçili durumu göründü.

`tests/CekirdekTest.php`

```php
320 | $this->biletler->iptalEt(1, 2, false);
321 | $this->koltuklar->kilitle(3, 1, 0, 2, 1, 'K');
322 | self::assertSame('secili', $this->koltuklar->durum(3, 1, 0, 2)['harita'][1]);
```

#### P32 · Hatalı kimlikle satış

Geçersiz yolcu bilgisiyle ödeme denedik. Sistem 422 ile satış isteğini reddetti.

`tests/CekirdekTest.php`

```php
327 | $this->koltuklar->kilitle(2, 1, 0, 2, 10, 'K');
328 | $this->expectExceptionCode(422);
329 | $this->satis->satinAl(2, 1, 0, 2, [10 => ['ad' => 'Demo Test', 'tc' => '12345678951']], 'onay');
```

### Eski JSON katmanının üç testi

**JSON (P33–P35)** • 3 test, 9 doğrulama • Gerçek geçici dosya kullandık.

#### P33 · JSON dosyasında iki süreç

İki PHP süreci aynı geçici dosyada yarıştı. Biri sattı, diğeri 409 aldı. Kayıt sayısı 13 oldu. Bu eski veri katmanının deneyidir.

`tests/JsonDepoTest.php`

```php
55 |     $surecler[] = proc_open(
63 | file_put_contents($this->klasor . '/basla', '1');
74 | self::assertSame(['409', 'SATILDI'], $sonuclar);
76 | self::assertCount(13, $biletler);
```

#### P34 · Bozuk dosyanın korunması

Eksik JSON yazıp okumayı denedik. Ayrıştırma hatası oluştu ve bozuk içerik üzerine yeni veri yazılmadı.

`tests/JsonDepoTest.php`

```php
80 | file_put_contents($this->klasor . '/veri.json', '{bozuk');
82 |     $this->islemler->oku(fn (KayitDeposuInterface $depo): array => $depo->tumu('biletler'));
83 |     self::fail('Bozuk JSON reddedilmeliydi.');
84 | } catch (\JsonException) {
85 |     self::assertSame('{bozuk', file_get_contents($this->klasor . '/veri.json'));
```

#### P35 · JSON işleminde geri alma

Sipariş eklerken hata oluşturduk. Önceki listeyle son liste aynı kaldı ve geçici yazma dosyası kalmadı.

`tests/JsonDepoTest.php`

```php
 90 | $once = $this->islemler->oku(fn (KayitDeposuInterface $d): array => $d->tumu('siparisler'));
 92 |     $this->islemler->calistir(function (KayitDeposuInterface $d): void {
 96 | } catch (RuntimeException) {
 97 |     $sonra = $this->islemler->oku(fn (KayitDeposuInterface $d): array => $d->tumu('siparisler'));
 98 |     self::assertSame($once, $sonra);
100 | self::assertSame([], glob($this->klasor . '/yaz-*'));
```

### PNR üretiminin üç sınırı

**PNR (P36–P38)** • 3 test, 3 doğrulama • Rastgelelik yerine önceden belirlediğimiz kodları verdik.

#### P36 · Çakışan PNR

İlk kod depoda zaten vardı. Sıralı kaynak ikinci bir kod verdi. Üretici kullanılmayan kodu döndürdü.

`tests/PnrTest.php`

```php
14 | $depo = new SahteKayitDeposu(['biletler' => [['id' => 1, 'pnr' => 'AAAAAAAAAA']]]);
15 | $uretici = new PnrUretici(new SiraliPnrKaynak(['AAAAAAAAAA', 'BBBBBBBBBB']));
16 | self::assertSame('BBBBBBBBBB', $uretici->uret($depo));
```

#### P37 · Biçimi geçersiz PNR

Kaynağın biçimi yanlış bir kod vermesini sağladık. Üretici `LogicException` ile durdu.

`tests/PnrTest.php`

```php
20 | $this->expectException(\LogicException::class);
21 | (new PnrUretici(new SiraliPnrKaynak(['bozuk'])))->uret(new SahteKayitDeposu(['biletler' => []]));
```

#### P38 · Yüz tekrarın sınırı

Aynı dolu kodu 100 kez verdik. Üretici sonsuz döngüye girmeden `RuntimeException` ile durdu.

`tests/PnrTest.php`

```php
25 | $this->expectException(\RuntimeException::class);
26 | $depo = new SahteKayitDeposu(['biletler' => [['id' => 1, 'pnr' => 'AAAAAAAAAA']]]);
27 | (new PnrUretici(new SiraliPnrKaynak(array_fill(0, 100, 'AAAAAAAAAA'))))->uret($depo);
```

## Mutasyon deneyi

**Test, bozuk kuralı yakaladı mı?**

`sunum-araclari/mutasyon.php` • Mevcut etap testini üç kez çalıştırdık.

Birinci yolcu 2. durakta iniyor, diğeri orada biniyor. Aynı koltuğu kullanabilirler. Bu yüzden `assertFalse` çakışma kontrolünden `false` bekler.

`tests/CekirdekTest.php`

```php
66 | self::assertFalse(EtapCakisma::varMi(0, 2, 2, 4));
67 | self::assertTrue(EtapCakisma::varMi(0, 3, 2, 4));
68 | self::assertTrue(EtapCakisma::varMi(1, 2, 0, 4));
```

### Geçici kopyada `<` işaretini `<=` yaptık

`2 < 2` yanlışken `2 <= 2` doğrudur. Eşitliği de çakışma saydığımızda ortak durağı olan iki yolcu yanlışlıkla engellenir. Kaynak dosyaya dokunmadan değişikliği ayrı bir PHP sürecine yükledik.

`sunum-araclari/mutasyon.php`

```php
24 | [$once, $cikti] = $calistir([PHP_BINARY, $phpunit, '--filter', $filtre, '--colors=never']);
31 | $bozuk = str_replace(' < $', ' <= $', $kaynak, $adet);
36 |     PHP_BINARY, '-d', 'auto_prepend_file="' . str_replace('\\', '/', $gecici) . '"',
43 | [$son, $cikti] = $calistir([PHP_BINARY, $phpunit, '--filter', $filtre, '--colors=never']);
```

### Gerçek terminal çıktısından seçilen satırlar

```text
OK (1 test, 3 assertions)
Failed asserting that true is false.
FAILURES!
OK (1 test, 3 assertions)
MUTASYON YAKALANDI. Asıl kaynak dosyası değiştirilmedi.
```

Ortadaki başarısızlık beklenen sonuçtu. Test bu yanlış kuralı yakaladı. Geçici kopya kalkınca aynı test yeniden geçti. Bu deney yalnızca denediğimiz hataya ilişkin kanıt sağlar.

## HTTP kontrolleri (H01–H23)

Python istemcisi gerçek web sunucusuna istek gönderdi. Sayfayı, yanıt kodunu veya başlıkları denetledik.

### Ana sayfa ve misafir erişimi

#### H01 · Ana sayfa

Misafir ana sayfayı açtı. Sunucu 200 döndürdü.

`tests/http_smoke.py`

```python
15 | check('Ana sayfa 200',status==200)
```

#### H02 · Yanıt başlıkları

Sayfanın içerik politikası başlığında `default-src`, önbellek başlığında `no-store` bulundu.

`tests/http_smoke.py`

```python
16 | check('CSP ve no-store', 'default-src' in h['Content-Security-Policy'] and 'no-store' in h['Cache-Control'])
```

#### H03 · Örnek dosya

Web üzerinden örnek JSON istendi. Sunucunun 404 döndürmesi bekleniyordu.

`tests/http_smoke.py`

```python
17 | check('Kaynak JSON HTTP ile acilamaz',request(guest,'database/ornek.json')[0]==404)
```

#### H04 · Misafir yetkisi

Oturum açmadan yönetim ekranına erişim 403 ile reddedildi.

`tests/http_smoke.py`

```python
18 | check('Yonetici erisimi misafire kapali',request(guest,'?sayfa=yonetim')[0]==403)
```

### Oturum ve istek yöntemi

#### H05 · Ödeme oturumu

Giriş yapmadan ödemeye gidildi. Sunucu 401 döndürdü.

`tests/http_smoke.py`

```python
19 | check('Satin alma oturum gerektirir',request(guest,'?sayfa=odeme')[0]==401)
```

#### H06 · Eksik CSRF belirteci

Formun doğrulama belirteci gönderilmedi. Sunucu POST isteğini 403 ile durdurdu.

`tests/http_smoke.py`

```python
20 | check('CSRF olmadan POST reddedilir',request(guest,'?sayfa=giris-yap',{'eposta':'x'})[0]==403)
```

#### H07 · Yanlış yöntem

Silme adresi GET ile çağrıldı. İzin verilmeyen yöntem için 405 alındı.

`tests/http_smoke.py`

```python
21 | check('GET ile mutasyon reddedilir',request(guest,'?sayfa=yonetim-sil')[0]==405)
```

#### H08 · Yetkisiz bilet

Misafir yalnızca bilet numarasıyla kayıt istedi. 404 yanıtında bilet açılmadı.

`tests/http_smoke.py`

```python
22 | check('Baska bilet ID erisimi reddedilir',request(guest,'?sayfa=bilet&id=1')[0]==404)
```

### Hatalı giriş ve güvenli çıktı

#### H09 · Bilinmeyen sayfa

Tanımsız rota çağrıldığında 404 alındı.

`tests/http_smoke.py`

```python
23 | check('Bilinmeyen rota 404',request(guest,'?sayfa=olmayan')[0]==404)
```

#### H10 · Hatalı giriş

Yanlış parola 401 üretti. Kullanıcının yazdığı e-posta formda kaldı.

`tests/http_smoke.py`

```python
26 | check('Hatali giriste eposta korunur',status==401 and 'value="korunan@example.test"' in body)
```

#### H11 · Formda güvenli gösterim

Geçersiz kayıt 422 aldı. Özel karakterler çıktıda kodlandı. Ham betik etiketi görülmedi.

`tests/http_smoke.py`

```python
29 | check('Form geri ciziminde XSS kacisi',status==422 and '&lt;script&gt;' in body and '<script>alert' not in body)
```

#### H12 · Yolcu girişi

Demo hesabı giriş yaptı. Yönlendirme sonrasında 200 ve Biletlerim metni bulundu.

`tests/http_smoke.py`

```python
32 | check('Yolcu girisi',status==200 and 'Biletlerim' in body)
```

### Yolcu ve yönetici oturumları

#### H13 · Yolcu ve yönetim

Giriş yapmış yolcu yönetici sayfasına ulaşmayı denedi. Sunucu 403 döndürdü.

`tests/http_smoke.py`

```python
33 | check('Yolcu yonetim yetkisi alamaz',request(guest,'?sayfa=yonetim')[0]==403)
```

#### H14 · Koltuk haritası

JSON içinde harita vardı. Parola ve kimlik özeti alanları yanıtta bulunmadı.

`tests/http_smoke.py`

```python
34 | status,body,_=request(guest,'?sayfa=koltuk-durum&sefer=1&binis=0&inis=2')
35 | check('AJAX JSON ve kisisel veri sizintisi yok',status==200 and 'harita' in json.loads(body) and 'tc_ozeti' not in body and 'parola' not in body)
```

#### H15 · PNR ile sorgulama

Demo bilet sorgulandı. PNR ekranda göründü, kimliğin yalnızca son iki hanesi açıktı.

`tests/http_smoke.py`

```python
38 | check('PNR TC sorgusu ve maskeli bilet',status==200 and '*********50' in body and 'DEMO01' in body)
```

#### H16 · Yönetici raporu

Ayrı oturumda yönetici girişi yapıldı. Yanıtta Net gelir ifadesi bulundu.

`tests/http_smoke.py`

```python
41 | check('Yonetici raporu',status==200 and 'Net gelir' in body)
```

### Yönetim ekranları ve form kontrolü

#### H17–19 · Üç yönetim ekranı

17\. güzergâhlar, 18. otobüsler ve 19. seferler için aynı döngü çalıştı. Her sayfa 200 verdi ve silme bağlantısı içerdi.

`tests/http_smoke.py`

```python
42 | for part in ['guzergahlar','otobusler','seferler']:
43 |  status,body,_=request(admin,'?sayfa=yonetim&bolum='+part)
44 |  check(part+' CRUD ekrani',status==200 and 'yonetim-sil' in body)
```

#### H20 · Hatalı yönetim formu

99 sıralı otobüs reddedildi. 422 yanıtında yazılan plaka korundu.

`tests/http_smoke.py`

```python
47 | check('Yonetim hatasinda alanlar korunur',status==422 and 'value="29 TST 8765"' in body)
```

#### H21 · Otobüs ekleme

Geçerli 10 sıralı örnek araç kaydedildi. Yönlendirme sonrasında plaka listede bulundu.

`tests/http_smoke.py`

```python
50 | check('HTTP otobus ekleme',status==200 and '29 TST 8765' in body)
```

### Kayıt silme ve bağlantılı veriler

#### H22 · Otobüs silme

Deneme aracı silindi. Yönetim sayfası açıldığında plakası artık listede görünmedi.

`tests/http_smoke.py`

```python
52 | status,body,_=request(admin,'?sayfa=yonetim-sil',{'csrf':csrf(body),'bolum':'otobusler','id':newid})
53 | check('HTTP otobus silme',status==200 and '29 TST 8765' not in body)
```

#### H23 · Biletli seferi koruma

Yönetici biletli ilk seferi silmeyi denedi. Web katmanı 409 döndürdü. Bu kayıt satış yarışıyla karıştırılmamalı.

`tests/http_smoke.py`

```python
55 | status,body,_=request(admin,'?sayfa=yonetim-sil',{'csrf':csrf(body),'bolum':'seferler','id':'1'})
56 | check('Biletli sefer silme HTTP 409',status==409)
```

## AJAX senaryoları (A01–A05)

Gerçek istek fonksiyonunu Node.js içinde sahte ağ ve ekran nesneleriyle çalıştırdık.

### Koltuk haritası hata verdiğinde

#### A01 · Geçersiz JSON

Yanıt okunamadığında kullanıcıdan tekrar denemesi istendi.

`tests/ajax_hata_test.mjs`

```javascript
9 | ['JSON olmayan cevap', async () => ({ json: async () => { throw new SyntaxError('Unexpected token'); } }), 'Sunucudan beklenen yanıt alınamadı. Lütfen tekrar deneyin.'],
```

#### A02 · Ağ bağlantısı

Sahte ağ isteği başarısız oldu. Bağlantının kontrol edilmesi istendi.

`tests/ajax_hata_test.mjs`

```javascript
10 | ['Ağ hatası', async () => { throw new TypeError('Failed to fetch'); }, 'Sunucuya ulaşılamadı. Bağlantınızı kontrol edip tekrar deneyin.'],
```

#### A03 · İş kuralı

Servisten gelen “Koltuk artık dolu.” mesajı korundu.

`tests/ajax_hata_test.mjs`

```javascript
11 | ['İş kuralı hatası', async () => ({ ok: false, json: async () => ({ hata: 'Koltuk artık dolu.' }) }), 'Koltuk artık dolu.'],
```

### Boş yanıt ve eski isteğin iptali

#### A04 · Boş hata yanıtı

Sunucudan `null` gelince “Koltuk bilgisi alınamadı.” mesajı gösterildi.

`tests/ajax_hata_test.mjs`

```javascript
12 | ['Boş JSON hata cevabı', async () => ({ ok: false, json: async () => null }), 'Koltuk bilgisi alınamadı.'],
```

#### A05 · İptal edilmiş istek

Eski istek iptal edildiğinde ekrana yeni bir hata mesajı yazılmadı.

`tests/ajax_hata_test.mjs`

```javascript
13 | ['İptal edilen yanıt', async () => ({ json: async () => { const e = new Error('Cancelled'); e.name = 'AbortError'; throw e; } }), ''],
```

#### Yöntem · Mesajı nasıl doğruladık?

Her senaryoda ekrandaki metni beklenen değerle karşılaştırdık. Bu son kod beş senaryonun ortak kontrolüdür.

`tests/ajax_hata_test.mjs`

```javascript
19 | vm.runInContext(source, context);
20 | await context.testIstek('/test', { method: 'POST' });
21 | assert.equal(error.textContent, expected);
22 | console.log('PASS: ' + name);
```

## Testleri tekrarlama

**Sınıfta hangi dosyayı açalım?**

Projeyi ZIP’ten çıkarın. Komutları proje klasöründe, deneme verileriyle çalıştırın.

1. **`test.bat`**: PHPUnit için veritabanı hizmeti gerekmez. Son satırda 38 test ve 69 doğrulama görünür. Tek tek sonuçlar için `unit.xml` dosyasına bakın.
2. **`yaris-testi.bat`**: MySQL veya MariaDB’yi başlatın. Betik ayrı bir veritabanı oluşturup siler. Geçici veritabanı yetkisi ve `proc_open` gerekir. Çıktıyı `sql.txt` ile karşılaştırın.
3. **`php sunum-araclari/mutasyon.php`**: Beklenen sıra başarılı, başarısız, başarılı. PHP komutu bulunamazsa XAMPP’ta `php` yerine `C:\xampp\php\php.exe` kullanın.
4. **`python tests/http_smoke.py`**: Önce ayrı ve temiz bir demo kurun, `baslat.bat` ile çalıştırın. Test araç ekler ve siler. Kişisel veri bulunan bir kurulum kullanmayın. Standart adres `127.0.0.1:8030`.
5. **`node tests/ajax_hata_test.mjs`**: Node.js ile beş PASS satırını gösterin. Burada bağlantıyı gerçekten kesmek gerekmez. Test dosyası yanıtları kendisi oluşturur.
6. **Kod kalitesi ve kapsam**: PHPCS geçti. PHPStan yapılandırma dosyasını okuyamadığı için `src` üzerinde seviye 5 ile doğrudan çalıştırdık ve hata bulmadı. Gerçek WAMP, yüksek yük ve başka grubun çapraz testi bu koşuya dahil değil.
