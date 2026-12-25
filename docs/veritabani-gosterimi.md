# Sınıfta bir satışın izini sürmek
3. konuşmacı • Slayt 16–23 • Yaklaşık 5 dakika

## Dersten önce
ZIP’i tamamen çıkar. XAMPP’ta MySQL ve Apache’yi başlat. WAMP’ta Apache ile seçtiğin MySQL veya MariaDB hizmetini çalıştır. phpMyAdmin için Apache gerekiyor. Uygulama kendi PHP sunucusunu kullanıyor.

İlk kez kuruyorsan kurulum.bat, ardından baslat.bat dosyasını aç. Siyah pencereyi açık tut. Önceden kurduysan doğrudan baslat.bat yeterli. Tarayıcıda başka bir yerel proje açıksa 8030 portunu kullan.

Aynı veritabanında önceden satış yaptıysan rakamlar değişir. Sunumla aynı başlangıç verisi için config/database.example.php dosyasını config/database.php olarak kopyala. Zaten varsa yerel dosyanı koruyarak düzenle. database değerine daha önce kullanılmamış otobus_sinif17 gibi bir ad yaz. Servis 3307 kullanıyorsa port değerini 3307 yap. Kurulumu çalıştırıp uygulamayı yeniden başlat. phpMyAdmin’de yeni adı seç. Eski veritabanını silme.

## Üç pencereyi hazırla
1. Normal sekmede http://localhost/phpmyadmin/ adresini aç. Gerekirse WAMP menüsünden phpMyAdmin’i seç. Uygulamadaki sunucuyu seç. Yerel demo ayarında kullanıcı root ve parola boş. Soldan otobus_asama3 veya kurduğun yeni adı seç.

2. İkinci sekmede http://127.0.0.1:8030/ adresine gir. Giriş yap → admin@otobusbilet.test / Yonetim2026! → Yönetim → Doluluk ve gelir.

3. Ctrl+Shift+N ile gizli pencere aç. Aynı uygulamaya yolcu@otobusbilet.test / Yolcu2026! ile gir. İki oturumun birbirinden ayrı kalması için bu pencereyi kullan.

## 16–18 • Bağlantıyı ve tabloları göster
phpMyAdmin → Yapı sekmesinde dokuz tabloyu göster. biletler → Gözat bölümünden bir kaydın sefer_id ve siparis_id sütunlarını işaret et. Parola ve kişisel bilgi sütunlarını yansıtma.

“İkinci aşamada kayıtları JSON dosyasında tutuyorduk. Şimdi PHP, PDO ile MySQL veya MariaDB’ye bağlanıyor. 8030 web uygulamasının portu. Veritabanına bizim varsayılan ayarımızda 3306 üzerinden ulaşıyoruz. Bir biletin hangi sefere ve siparişe ait olduğunu bu iki alanla takip edebiliyoruz.”

“İki ayrı PHP süreci aynı koltuğu aynı etapta satın almaya çalıştı. İlk işlem ortak satırı kilitledi. Bekleyen işlem güncel kaydı görünce çakışma nedeniyle 409 döndürdü. Toplam bilet kaydı 12’den 13’e çıktı.” Bu ayrı bir yarış testidir. Yönetici ve yolcu pencereleri tek başına eşzamanlılık testi sayılmaz.

## 19 • İlk sefer hangi otobüsle yapılıyor?
Veritabanı adına tıkla → SQL sekmesini aç → kutuyu temizle → yalnızca aşağıdaki sorguyu yapıştır → Git veya Çalıştır. Sonraki sorgularda aynı işlemi tekrarla.

~~~sql
SELECT s.id, g.ad, o.plaka, o.duzen
FROM seferler AS s
JOIN guzergahlar AS g ON g.id = s.guzergah_id
JOIN otobusler AS o ON o.id = s.otobus_id
WHERE s.id = 1;
~~~

“JOIN ile seferdeki numaraları güzergâh ve otobüs kayıtlarına bağladık. 1 numaralı sefer İstanbul–Sivas hattında. Araç 34 OB 101, koltuk düzeni 2+1.”

## 20–21 • Satış öncesi geliri ölç
~~~sql
SELECT SUM(durum = 'aktif') AS aktif,
  SUM(ucret) / 100 AS brut,
  SUM(iade) / 100 AS iade_tl,
  SUM(ucret - iade) / 100 AS net
FROM biletler;
~~~

“Ücretleri tam sayı kuruş olarak sakladık. TL’ye çevirmek için 100’e bölüyoruz. Örnek veride 10 aktif bilet var. 10.480 TL brüt tutardan 905 TL iadeyi çıkarınca 9.575 TL kalıyor.”

Yönetici paneliyle sonucu karşılaştır. Canlı tutarı ve aktif bilet sayısını not et. Önceden işlem yapıldıysa değişimi bu değerlerden hesapla.

## 22 • Satışı yap ve tekrar ölç
Yolcu penceresinde İstanbul → Ankara ara. Tarih ilk kurulumdan bir gün sonrası. İstanbul–Sivas hattının 08.30 aracında yalnızca Ankara’ya kadar yolculuk seç. 10 numara boşsa seç, demo yolcu bilgilerini doldur. Örnek TC 12345678950. Tutarı göster, demo ödemeyi onayla. Bilet ve PNR oluşunca yönetici panelini yenile ve ikinci sorguyu yeniden çalıştır.

“690 TL’lik satışla aktif bilet sayısı 11’e, brüt tutar 11.170 TL’ye çıktı. İade değişmedi. Yeni net gelir 10.265 TL. Uygulama ve SQL aynı artışı gösteriyor.”

Koltuk doluysa başka bir boş koltuk seç. Sefer geçmişse gelecek tarihli bir sefer seçip fiyatı ve sefer numarasını not et. Aynı örneği tekrarlamak için dersten önce yeni isimle kurulum yapabilirsin.

## 23 • Artış hangi seferden geldi?
~~~sql
SELECT sefer_id, COUNT(*) AS kayit,
  SUM(ucret - iade) / 100 AS net_tl
FROM biletler
GROUP BY sefer_id
ORDER BY sefer_id;
~~~

“GROUP BY ile biletleri sefere göre grupladık. İlk seferde net gelir 2.725 TL’den 3.415 TL’ye çıktı. Beş kaydın dördü aktif. İptal edilen bileti de sakladığımız için COUNT tüm kayıtları sayıyor. Böylece tek satışın hangi seferin gelirini artırdığını gösterdik.”

## Bir şey açılmazsa
phpMyAdmin açılmıyorsa Apache hizmetini ve HTTP portunu kontrol et. Uygulama açılmıyorsa baslat.bat penceresindeki adresi kontrol et. Veriler farklıysa config/database.php ile phpMyAdmin’deki sunucu, port ve veritabanı adını karşılaştır. 8030 doluysa README’deki alternatif web komutunu kullan.

Canlı gösterim aksarsa sunum paketindeki Yedek_Goruntuler klasörünü aç. Bunların önceki yerel denemenin çıktıları olduğunu söyle. Sunum bitince baslat.bat penceresinde Ctrl+C ve sorulursa Y ile kapat.
