# Test raporu | 14 Aralık 2026

Windows, XAMPP PHP 8.5.12, MariaDB 10.11.16 InnoDB, yerel root ve boş parola. İzole test sunucusunda veritabanı portu 3388 olarak ayarlandı. Komutlar README’de, ham sonuçlar [kontrol kaydında](sonuclar.txt) bulunur.

| Deney | Uygulama ve beklenen | Gözlenen |
|---|---|---|
| Kurulum | Yeni veritabanına şema, indeks, örnekler. İkinci çağrı çoğaltmamalı | 9 tablo, her birinde en az 2 satır. İkinci kurulum korudu |
| Katalog | Güzergâh 9 fiyatını 200,50 TL, aracı 2+2 yap. Sefer ekle, değiştir, sil | 20050 kuruş, 2+2 ve güncel sefer doğrulandı. Silme başarılı |
| Geri alma | Geçerli siparişin ardından olmayan kullanıcıyla sipariş ekle. İlkini de geri al | SQLSTATE 23000, 12 sipariş korundu |
| Yarış | İki PHP sürecini hazır işaretinde buluştur. Aynı sefer 1, etap 0–2, koltuk 10 için tek satış bekle | SATILDI ve 409. Bilet 12’den 13’e çıktı |
| Rapor | Satışın neti 690 TL artırmasını ve iptalin aktif sayıyı geri getirmesini bekle | Her ikisi de doğrulandı |
| PHP | 599/600 saniye, etap, PNR, ret, iade, sahiplik ve eski adaptör testleri | 38 test, 69 doğrulama geçti |
| HTTP | Gerçek sunucuda yetki, form, maskeli sorgu, AJAX, panel, araç ekleme/silme ve korunan sefer | 23 kontrol geçti |
| JavaScript | Bozuk yanıt, ağ, iş kuralı, boş hata ve iptal | 5 senaryo geçti |

## Bulgu ve düzeltme

Kod karşılaştırmasında yönetim servisinin SQL yazımına id gönderdiği görüldü. Otomatik artan anahtarın yazıma girmemesi için çakışma kontrolü sonrası çıkarıldı. SQL katalog testi bu davranışı koruyor. Satır sonu ve biçim uyarıları kod standardı aracıyla düzeltildi.

## Sınırlar

Diğer gruptan doğrulanmış çapraz test sonucu bulunmuyor. Yerel kontroller bu incelemeden ayrıdır. MySQL 8 üzerinde ayrı koşum, yüksek yük, tüm tarayıcılar ve fiziksel yazdırma denenmedi. Yazmalar ortak satırda sıralanır. Test tek bir yarış senaryosunu sınar. Süreli kilitler kalıcı örnek sayısı olarak yorumlanmamalıdır.

## Taşınabilirlik revizyonu

Önceki rapordaki XAMPP ifadesi gerçek test ortamını tanımlar. Bu revizyonda Windows üzerinde XAMPP PHP 8.5.12 CLI ve MariaDB 10.11.16 kullanıldı. Test sunucusu yerel 3388 portundaydı. Teslim ayarı 3306’dır.

| Deneme | Beklenen | Gözlem |
|---|---|---|
| kurulum.bat iki kez | İkinci kurulum veriyi çoğaltmamalı | İlk yükleme ve veriyi koruma mesajları alındı. |
| yaris-testi.bat | Geçici veritabanında tek satış | 409 ve SATILDI, toplam 13 bilet, net +690 TL. |
| HTTP ve JavaScript | Yetki, rapor, form ve hata örnekleri geçmeli | 23 HTTP kontrolü ile 5 AJAX denemesi geçti. |
| Sürümlü, boşluklu WAMP_ROOT klasörü | PATH’e ihtiyaç duymadan php.exe seçilmeli | XAMPP PHP kopyası php8.5.12 altından bulundu. PHPUnit 38 test, 69 doğrulama geçti. |
| Geçersiz OTOBUS_PHP | Açık hata ile durmalı | PHP bulunamadığı bildirildi. |

İlk PHPUnit çağrısında Windows dosya erişim kontrolü autoload.php dosyasını okunamaz bildirdi. Composer’ın zaten yüklediği sınıflar için ikinci yükleme kaldırıldı ve test saat dilimi phpunit.xml içinde tanımlandı. Gerçek Wampserver ve MySQL 8 kurulumu bu denemeye dahil değildir. Bağımsız grup testi yerine geçmez.


Mutasyon denemesinde Windows geçici klasöründeki özel işaretler PHP ayarının okunmasını engelledi. Geçici kaynak yolunu tırnak içine aldıktan sonra doğru kural geçti, bozuk kopya beklenen doğrulamada kaldı ve asıl kural yeniden geçti.
