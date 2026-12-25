# Aşama 3 tasarımı

![Dokuz tablonun ilişkileri](er.svg)

## İstek ve kayıt akışı

Tarayıcı → public/index.php → Router → Controller → Service → IslemYoneticisiInterface → SqlKayitDeposu → InnoDB. bootstrap.php gerçek PDO bağlantısını kurar. Controller girdiyi alır ve HTML, JSON veya 303 yönlendirme döndürür. Service karar verir. Veri deposu yalnızca izin verilen tablo ve kolonları kullanır. Her işlem kendi kayıt önbelleğini oluşturur. Bir yazım ilgili listeyi geçersiz kılar.

Güzergâhın durakları ayrı satırlardır. Birleşik anahtar (guzergah_id, sira) sıralamayı korur. Süre ve kuruş cinsinden ücret, iki durağın birikimli değerlerinin farkıdır. Kalkış Unix saniyesidir. Sipariş kullanıcıyı, bilet ise sipariş, sefer ve yolcuyu bağlar. Biniş ve iniş aynı güzergâhtaki sıra numaralarıdır. Geçerli indeksleri servis denetler. SQL, yabancı anahtarları ve PNR, e-posta, plaka benzersizliğini korur.

## Aynı koltuk için iki istek

Seçim ve ödeme ayrı işlemlerdir. Her yazan önce transaction açar ve kullanicilar tablosundaki sabit yönetici satırını (id=1) SELECT FOR UPDATE ile kilitler. İlk tutarlı okuma bekleme bittikten sonra yapılır. Böylece ikinci işlem ilk işlemin kalıcı sonucunu görür. Yönetici satırı silinmemelidir. Tüm yazmalar sıraya girdiği için bu çözüm küçük sınıf demosuna uygundur. Doğrudan SQL ile kuralları atlayan dış yazmaları kapsamaz.

Etaplar [biniş, iniş) biçimindedir. a.biniş < b.iniş ve b.biniş < a.iniş birlikte doğruysa çakışma vardır. (sefer, koltuk) için tekil indeks, bitişik etaplarda yeniden satışı önleyeceği için kullanılmadı. Ödeme öncesi canlı kilit, seçim sahibi ve kalkış yeniden denetlenir. Sipariş, yolcu, bilet ve kilit silme birlikte commit edilir. Her istisnada rollback yapılır. Yolcunun 600 saniyelik rezervasyonu ile SQL’in kısa işlem kilidi farklıdır.

## İade ve rapor

IadeHesaplayici kalan süreye uygun politikayı seçer. Tutar intdiv(ücret × oran + 50, 100) ile kuruşa yuvarlanır. RaporService sefer başına aktif biletleri etaplara dağıtır. En yoğun etaptaki sayı kapasiteye bölünür. Net tutar brüt eksi iadedir. Rapor hesapları PHP’de tutarlı bir SQL okuması üzerinden yapılır.
