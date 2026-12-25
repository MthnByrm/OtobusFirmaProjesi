# Yapay zekâ kullanım günlüğü

**PHP Programlama / Otobüs Bileti Satış Sistemi**

Kod, test ve belge hazırlarken Codex kullandık. Önerileri uygulamanın kurallarıyla karşılaştırdık. Aşağıdaki kayıtlar hangi kararları neden aldığımızı gösteriyor.

## Aşama 1 ve Aşama 2

### Aşama 1 / Gereksinimler

**Karar:** KAYIT SINIRI

İlk SRS belgesinde katmanlar, kullanıcı işlemleri ve veri modeli yer alıyor. Bu aşamaya ait ayrı bir yapay zekâ günlüğü bulunmadığı için ilk tasarım kararlarını Codex’e atfetmiyoruz.

### 11 Kasım / PHP sınıflarını yükleme

**Karar:** KABUL EDİLDİ

Sınıfları Composer üzerinden PSR-4 düzeniyle yükleme önerisini kabul ettik. Böylece iki ayrı yükleme yöntemi kullanmaya gerek kalmadı. Özel yedek yükleyiciyi kaldırıp uygulamanın açılışını ve testleri kontrol ettik.

### 11 Kasım / Testte geçersiz plaka

**Karar:** DEĞİŞTİRİLDİ

Codex araç ekleme testi için dört harfli bir plaka önerdi. Uygulamanın kuralı en fazla üç harfe izin veriyordu. Örnek plakayı üç harfli bir değerle değiştirdik. Test geçti.

### 11–17 Kasım / Yarım kuruşluk iade

**Karar:** DEĞİŞTİRİLDİ

Codex’in hazırladığı açıklamada yarım kuruşun aşağı yuvarlandığı yazıyordu. Kod yukarı yuvarlıyordu. Örneğin 10.001 kuruşun yarısı 5.000,5 kuruştur ve sistem 5.001 kuruş iade eder. Açıklamayı düzelttik ve bu örnek için bir sınır testi ekledik.

### 17 Kasım / PNR ve koltuk testleri

**Karar:** KABUL EDİLDİ

Testlerde bellekte çalışan bir depo ve sırayla PNR üreten bir kaynak kullandık. Böylece önceden kullanılmış bir kodu verip sistemin sonraki adayı seçtiğini sınayabildik. JSON dosya kilidi için iki PHP sürecini çalıştıran ayrı testi koruduk.

### 17 Kasım / AJAX hata mesajları

**Karar:** DEĞİŞTİRİLDİ

Tarayıcının iptal ettiği eski bir istek kullanıcıya hata olarak görünebiliyordu. AbortError durumunda mesaj göstermedik. Sunucudan boş hata yanıtı geldiğinde ise anlaşılır bir mesaj ekledik. İki durumu da JavaScript testlerine aldık.

### Aşama 2 / JSON ile çalışan sürüm

**Karar:** REDDEDİLDİ

Bu sürümde veriler JSON dosyasında tutuluyordu. MySQL kurulumu ve veritabanı işlemlerini bu aşamada tamamlanmış gibi gösteren açıklamayı kullanmadık.

*Kayıtlar: srs githubdaki (1).md / docs/arsiv/asama2-ai.md*

## Aşama 3 kararları ve test sonuçları

14 Aralık 2026 tarihli günlük ve son inceleme kapsamında veritabanı, eşzamanlı satış ve farklı bilgisayarlarda kurulum önerilerini değerlendirdik.

### JSON’dan MariaDB’ye geçiş

**Karar:** KABUL EDİLDİ

Mevcut servislerin kullandığı arayüzlere uygun bir PDO deposu ekledik. Etap ve iade kurallarını koruduk. Test raporunda 38 PHP testi ve 69 doğrulama, 23 HTTP kontrolü ve 5 JavaScript senaryosu başarılı olarak kayıtlı.

### Yeni seferin kimlik alanı

**Karar:** DEĞİŞTİRİLDİ

İlk öneri, çakışma kontrolünde kullanılan `id` alanını SQL kaydına da taşıyordu. Yeni kaydın kimliğini veritabanı ürettiği için kontrolün ardından bu alanı çıkardık. Sefer ekleme, düzenleme ve silme işlemlerini sınadık.

### Aynı koltuğu farklı etaplarda satma

**Karar:** REDDEDİLDİ

Sefer ve koltuk numarasını birlikte benzersiz yapmak, bitişik etaplarda ikinci satışı da engellerdi. İlk yolcu 2. durakta indiğinde diğer yolcu aynı durakta binebilir. Bu yüzden satış sırasında yolculuk aralıklarının kesişip kesişmediğini kontrol ettik.

### Aynı koltuk için iki satış isteği

**Karar:** DEĞİŞTİRİLDİ

Tarayıcıdaki gösterimi iki bağımsız PHP süreci ve iki PDO bağlantısıyla destekledik. İki süreç aynı seferde 10 numaralı koltuğu aynı etap için almaya çalıştı. Bir satış gerçekleşti, diğer istek 409 aldı. Bilet sayısı 12’den 13’e çıktı.

### Kurulumu yeniden çalıştırma

**Karar:** REDDEDİLDİ

Kurulumda verileri sıfırlamak, öğretmenin yaptığı değişiklikleri silerdi. Kullanıcı kayıtları varsa örnek veriyi yeniden yüklemiyoruz. İkinci kurulumda mevcut kayıtların korunduğunu doğruladık.

### WAMP ve XAMPP ayarları

**Karar:** DEĞİŞTİRİLDİ

Dört dosyada PHP yolunu elle değiştirmek yerine sürüm klasörlerini arayan ortak bir betik kullandık. Varsayılan portu 3306 bıraktık. Gerektiğinde 3307 seçilebiliyor. Klasör yapısını taklit ederek yaptığımız denemeyi gerçek WAMP testi olarak raporlamadık.

### Gereksinimlerin sürüm takibi

**Karar:** KABUL EDİLDİ

İlk SRS belgesini arşivleyip güncel tasarımla ilişkilendirdik. Böylece ilk diyagramlarla son sürümdeki sınıfları, tabloları ve kabul koşullarını karşılaştırabiliyoruz.

*Kayıtlar: docs/ai-gunlugu.md / docs/test-raporu.md*
