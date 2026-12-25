# Otobüs Firması Bilet Satış Sistemi

| Ekip üyesi | Öğrenci numarası |
| --- | --- |
| Metehan Bayram | 2407231006 |
| Mustafa Efe Kaya | 2407231029 |
| Mert Özdemir | 2107231018 |

## Windows’ta kurulum

1. ZIP’i kısa ve yazılabilir bir klasöre tamamen çıkarın. Örneğin C:\Otobus3. Projeyi htdocs veya www içine taşımanız gerekmez.
2. XAMPP panelinde MySQL’i başlatın veya Wampserver’da MySQL ya da MariaDB hizmetini çalıştırın. Uygulama için PHP’nin kendi sunucusu yeterlidir. phpMyAdmin göstermek isterseniz Apache’yi de açın.
3. Seçtiğiniz veritabanı hizmetinin portunu kontrol edin. Varsayılan ayarlar 127.0.0.1, 3306, root, boş parola ve otobus_asama3. Farklıysa önce aşağıdaki yerel ayarı yapın.
4. İlk kullanımda kurulum.bat çalıştırın. Başarı mesajı olmadan sonraki adıma geçmeyin. Yeniden çalıştırmak mevcut örnek kayıtları çoğaltmaz.
5. baslat.bat çalışırken [uygulamayı açın](http://127.0.0.1:8030/). Ctrl+C ve gerekirse Y ile durdurun. Daha sonra yalnızca veritabanı hizmeti ile baslat.bat gerekir.

## WAMP, XAMPP ve özel PHP yolu

bin/php-bul.bat önce açıkça verilmiş OTOBUS_PHP yolunu kullanır. Bu değişken yoksa WAMP_ROOT, C ve D üzerinde wamp64 ve wamp altındaki bin\php\php* klasörlerini, ardından xampp\php ve PATH’i kontrol eder. İlk uygun PHP 8.2+ CLI seçilir. Seçilen dosya ekranda görünür. Birden çok sürüm varsa Komut İstemi’nde proje klasöründe aynı pencere içinde çalıştırın. Aşağıdaki sürüm örnektir.

~~~bat
set "OTOBUS_PHP=C:\wamp64\bin\php\php8.3.14\php.exe"
kurulum.bat
baslat.bat
~~~

## Yerel veritabanı ayarı

WAMP’ta birden çok hizmet bulunabilir. Tek bir sunucu seçip uygulama ve phpMyAdmin için aynı portu kullanın. Örneğin MariaDB 3307’deyse config/database.example.php dosyasını config/database.php adıyla kopyalayıp port değerini 3307 yapın. Mevcut yerel ayarınız varsa onu düzenleyin.

~~~php
<?php
return [
    'host' => '127.0.0.1',
    'port' => 3307,
    'database' => 'otobus_asama3',
    'user' => 'root',
    'password' => '',
];
~~~

Bu ayar sunucunun parolasını değiştirmez. Yerel parolanız varsa yalnızca özel kopyaya girin. Özel dosyayı paylaşmayın. Bağlantı reddedilirse hizmeti ve portu kontrol edin. “Access denied” durumunda kullanıcı, parola ve izinleri denetleyin. “could not find driver” durumunda seçilen PHP’nin php.ini dosyasında pdo_mysql etkin olmalıdır. Seçilen php.exe dosyasını --ini ve -m seçenekleriyle denetleyin.

## Demo hesapları

| Rol | E-posta | Demo parola |
|---|---|---|
| Yönetici | admin@otobusbilet.test | Yonetim2026! |
| Yolcu | yolcu@otobusbilet.test | Yolcu2026! |
| İkinci yolcu | yolcu2@otobusbilet.test | Yolcu2026! |

## Deneme sırası

- Kurulumdan sonraki günün tarihini seçin. İstanbul → Sivas 08.30 seferinde 1 ve 3 doludur. 10 numarayı seçerek demo ödeme yapın. Geçerli demo TC 12345678950, hatalı örnek 12345678951. İlk bileti DEMO01 ve geçerli demo TC ile sorgulayabilirsiniz.
- İkinci yolcuyu gizli pencerede açın. Aynı sefer ve etapta 10 numaranın kilitli göründüğünü, seçim bırakılınca açıldığını gözleyin. Gerçek paralel işlem testi aşağıdadır.
- Yönetici hesabında Doluluk ve gelir bölümünü inceleyin. 29 DEM 101 ve 29 DEM 102 ile 9 ve 10 numaralı güzergâhlar başlangıçta sefere bağlı değildir. Düzenleyebilir, yeni sefer atayabilir veya kullanılmayan kayıtları silebilirsiniz. Bağlı kayıtların korunması beklenen davranıştır.
- İlk yüklemede 3 kullanıcı, 10 güzergâh, 39 durak, 10 araç, 90 sefer, 12 sipariş, 12 yolcu, 12 bilet ve 2 süreli kilit vardır. Kilitler 10 dakika sonra geçersiz olur ve ilgili işlemlerde temizlenir. İlk 10 günlük takvim geçince panelden sefer ekleyin veya yeni bir veritabanına kurun.

## Ortam ve bağımlılıklar

PHP 8.2+ (CLI), pdo_mysql, session, json, filter, dom, xml, xmlwriter, mbstring ve tokenizer gerekir. MariaDB 10.11 veya MySQL 8.0.16+ ve InnoDB hedeflenir. Denenen ortam MariaDB 10.11.16, PHP 8.5.12 ve Windows. Komut satırı örneklerinde php komutu PATH üzerinde olmalıdır. Alternatif olarak seçilen php.exe yolunu kullanın. ZIP’te vendor dahildir. Kaynaktan kurulumda Composer 2 ile proje kökünde aşağıdaki sırayı kullanın.

~~~powershell
composer install
php bin/kur.php
php -S 127.0.0.1:8030 -t public
~~~

Port doluysa web komutunda 8030 yerine 8032 yazın ve tarayıcıda aynı portu kullanın. Web kökü yalnızca public olmalıdır. Bağlantı farklıysa config/database.example.php dosyasını config/database.php olarak kopyalayın ve yerel değerleri girin. Özel dosyayı paylaşmayın. Boş parola yalnızca öğretmenin istediği yerel demo ayarıdır. Sunucuya uzaktan erişim açmayın.

## Şema ve veri sırası

bin/kur.php önce veritabanını seçer veya oluşturur. Ardından database/schema.sql, database/migrations/001_etap.sql ve database/seed.php sırasıyla uygulanır. Migration mevcut indeksleri denetler. Seed, database/ornek.json sabit örneklerini ve ek deneme kayıtlarını tek işlemde ilişkisel tablolara aktarır. Çalışan uygulama veriyi PDO ile SQL’den okur ve SQL’e yazar. Tarihler İstanbul saatine göre kurulum gününden itibaren +1 ile +10 gün arasında üretilir. Eski kişisel çalışma verileri otomatik aktarılmaz.

Temiz tekrarda config/database.php içinde database adını örneğin otobus_sinif2 yapıp kurulumu tekrarlayın. Ad otobus_ ile başlamalı, küçük ASCII harf, rakam ve alt çizgi içermelidir. Farklı şemaya sahip eski bir veritabanını kullanmayın. Kurulum CREATE, ALTER/INDEX ve veri işlem izinleri gerektirir. OTOBUS_PORT ve OTOBUS_DB ortam değişkenleri ayarları geçersiz kılabilir.

## Kontroller

- test.bat (MySQL veya MariaDB gerektirmez) veya php vendor/bin/phpunit ile 38 test çalışır. Bu grubun üç testi eski JSON adaptörünün regresyon kontrolleridir. Canlı SQL deneyi ayrıca çalışır.
- **yaris-testi.bat** veya php tests/sql.php ile rastgele isimli geçici veritabanında kurulum, düzenleme, geri alma, iki süreçte satış, rapor ve iptal denenir. proc_open ve geçici veritabanı oluşturma/silme yetkisi gerekir. Test sonunda yalnızca kendi test veritabanını kaldırır.
- Uygulama çalışırken temiz demo üzerinde Python 3 ile python tests/http_smoke.py çalıştırın. Test geçici bir otobüs ekleyip siler. Farklı adres için OTOBUS_TEST_URL kullanın. Node.js 18+ ile node tests/ajax_hata_test.mjs çalıştırın.
- php vendor/bin/phpstan analyse --memory-limit=512M ve php vendor/bin/phpcs ile statik analiz ve biçim kontrolü yapın. php sunum-araclari/mutasyon.php geçici kopyada etap kuralını bozar ve testin hatayı yakaladığını gösterir.

## Proje haritası

public/index.php giriş noktası, bootstrap.php bağımlılıklar ve rotalar, src/Controller HTTP işlemleri, src/Service iş kuralları, src/Repository/Sql PDO erişimi, views şablonlar, public/assets CSS ve JavaScript, storage/oturumlar oturum verileri içindir. Eski Json adaptörü yalnızca regresyon testlerinde kullanılır. [Gereksinimler](docs/srs.md) · [Tasarım](docs/tasarim.md) · [ER](docs/er.svg) · [Eşleme](docs/izlenebilirlik.md) · [Testler](docs/test-raporu.md) · [Güvenlik](docs/guvenlik.md) · [AI günlüğü](docs/ai-gunlugu.md) · [Süreç](docs/surec-raporu.md)


[Sunum ve veritabanı gösterimi](docs/veritabani-gosterimi.md) · [Özgün SRS ve yerel görseller](docs/arsiv/srs-cevrimdisi.md)
