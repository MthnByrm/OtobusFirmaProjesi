# OtobüsBilet • Yazılım gereksinimleri

PHP Programlama, Aşama 3. Proje ekibi Metehan Bayram, Mustafa Efe Kaya, Osman Nuri Gönültaş ve Mert Özdemir.

[GitHub belgesinin çevrimdışı sürümü](arsiv/srs-cevrimdisi.md) ve [özgün dosya](arsiv/srs-github-orijinal.md) ilk planı gösterir. Bu sürüm aynı bölüm sırasını izler. Güncel sınıflar, testler ve tablolar için aşağıdaki açıklamalar geçerlidir.

## 1. Giriş

### 1.1 Amaç

Bir yolcu istediği duraklar arasında bilet alabilmeli. Aynı seferin ortak yol kesiminde başka bir yolcuya aynı koltuk satılmamalı. Yönetici satış ve iade sonuçlarını sefer bazında izleyebilmeli.

### 1.2 Kapsam

Tek firmanın araçları, güzergâhları ve şehirlerarası seferleri kapsam içindedir. Ödeme simülasyonu gerçek para çekmez. Kimlik kontrolü algoritmiktir. Resmî kimlik hizmeti ve üretim ortamı kapsam dışındadır.

## 2. UML ve tasarım

### 2.1 Mimari ve katmanlar

```mermaid
flowchart LR
  A[Tarayıcı] --> B[public/index.php]
  B --> C[Router]
  C --> D[Controller]
  D --> E[Service]
  E --> F[SqlIslemYoneticisi]
  F --> G[SqlKayitDeposu]
  G --> H[(InnoDB)]
  D --> V[views veya JSON yanıtı]
```

bootstrap.php bağımlılıkları kurar. Çalışma verisi SQL tablolarındadır. Kurulumdaki ornek.json ilk veriyi sağlar. AJAX, JSON biçiminde yanıt alabilir. Eski JSON deposu yalnızca regresyon testlerine hizmet eder.

### 2.2 Kullanım senaryoları

![İlk kullanım senaryosu çizimi](arsiv/usecase.png)

Güncel yetkiler aşağıdaki gibidir. İlk çizimdeki numaralar yerine bölüm 3’teki kodları kullanın.

| Aktör | İşlem ve sınır |
|---|---|
| Ziyaretçi | Sefer arar, üye olur, PNR ve kimlik eşleşmesiyle yalnız ilgili bileti görür. |
| Yolcu | Oturum açar, koltuk seçer, ödeme simülasyonuna geçer, biletlerini görüntüler ve koşulları sağlayan bileti iptal eder. |
| Yönetici | Aynı giriş sayfasından rol denetimiyle panele ulaşır. Güzergâh, otobüs, sefer ve raporları yönetir. |

### 2.3 Sınıf ilişkileri

```mermaid
classDiagram
  YonetimController --> YonetimService
  YonetimController --> RaporService
  SatinAlmaController --> KoltukKilitService
  SatinAlmaController --> SatinAlmaService
  BiletController --> BiletService
  BiletService --> IadeHesaplayici
  SatinAlmaService --> PnrUretici
  SatinAlmaService --> IslemYoneticisiInterface
  YonetimService --> IslemYoneticisiInterface
  RaporService --> IslemYoneticisiInterface
  IslemYoneticisiInterface <|.. SqlIslemYoneticisi
  SqlIslemYoneticisi --> SqlKayitDeposu
  KayitDeposuInterface <|.. SqlKayitDeposu
```

İlk plandaki ayrı yönetim denetleyicilerini YonetimController ve YonetimService içinde topladık. Bilet ayrıntısının yolu views/bilet.php. Kimlik ve arama işlemlerini KimlikService ve SeferAramaService yürütür.

### 2.4 ER diyagramı

![Dokuz tablo ve yabancı anahtar ilişkileri](er.svg)

[SQL şeması](../database/schema.sql) ilişkileri tanımlar. Bir güzergâhın çok sayıda durağı vardır. Sefer, güzergâh ve otobüsü bağlar. Bilet, siparişe, yolcuya ve sefere bağlıdır. Kilit kullanıcı ve sefere bağlanır.

### 2.5 Tasarım desenleri

Repository veri erişimini soyutlar. İşlem yöneticisi yazmaları birlikte tamamlar veya geri alır. İade politikaları kalan süreye göre değişir. Saat ve PNR kaynaklarını dışarıdan vererek tekrarlanabilir testler kurarız. [Tasarım kararları](tasarim.md).

### 2.6 Satış sırası

```mermaid
sequenceDiagram
  participant Y as Yolcu
  participant H as KoltukController
  participant C as SatinAlmaController
  participant K as KoltukKilitService
  participant S as SatinAlmaService
  participant D as SQL işlem yöneticisi
  Y->>H: Koltuğu seç
  H->>K: Etabı ve uygunluğu denetle
  K->>D: Süreli kilidi ayrı işlemde kaydet
  Y->>C: Yolcu bilgileri ve demo onayı
  C->>S: Satın al
  S->>D: İşlemi aç ve ortak satırı kilitle
  S->>S: Sahiplik, süre ve satış kurallarını doğrula
  alt Onay ve geçerli seçim
    S->>D: Sipariş, yolcu ve bilet ekle, kilidi kaldır
    D-->>S: COMMIT
    S-->>C: Sipariş kimliği
  else İşlem içinde hata
    D-->>S: ROLLBACK
    S-->>C: Uygulama hatası
  end
```

## 3. Gereksinimler

### 3.1 İşlevsel gereksinimler

| Kod | İşlev | Kabul koşulu |
|---|---|---|
| FR-01 | Oturum | Yolcu kayıt olur, giriş ve çıkış yapar. Yönetici aynı girişten rolüne göre panele gider.
| FR-02 | Güzergâh | Yönetici sıralı durakları, artan dakikaları ve birikimli ücretleri yönetir.
| FR-03 | Otobüs | Plaka, 2+1 veya 2+2 düzen ve 1–20 sıra tanımlanır.
| FR-04 | Sefer | Çakışan araç ataması ve biletli sefer silme engellenir.
| FR-05 | Arama | Ara duraktaki kalkış tarihi ve etap ücreti esas alınır.
| FR-06 | Harita | Boş, dolu, seçili ve kilitli koltuklar AJAX ile güncellenir.
| FR-07 | Kilit | Seçim en fazla 600 saniye veya kalkışa kadar geçerlidir. Tekrar süreyi uzatmaz.
| FR-08 | Etap | Bitişik aralıklarda yeniden satış mümkündür. Kesişenler engellenir.
| FR-09 | Komşuluk | Koridor aşılmaz. Komşu koltuk cinsiyet kuralı uygulanır.
| FR-10 | Yolcu | Bir işlemde 1–5 yolcu ve farklı, algoritmik olarak geçerli demo TC gerekir.
| FR-11 | Satış | Demo onayı ve geçerli kilitle benzersiz PNR üretilir. Hatalı işlem kalıcılaşmaz.
| FR-12 | Bilet | Maske ve tarayıcıdan yazdırma sunulur.
| FR-13 | Sorgu | PNR ve TC ile eşleşen bilete oturum izni verilir.
| FR-14 | İade | 24 saatten fazla %100, tam 6–24 saat %50, 6 saatten az %0. Geçmiş sefer reddedilir.
| FR-15 | Rapor | Etap doluluğu, aktif bilet, brüt, iade ve net gelir gösterilir.
| FR-16 | Yetki | Oturum, rol, sahiplik, CSRF ve çıktı kaçışı denetlenir.

### 3.2 İşlevsel olmayan gereksinimler

| Kod | Hedef | Doğrulama ve sınır |
|---|---|---|
| NFR-01 | Arama ve koltuk haritası sunucuda 2 saniyeden kısa sürmeli. | Yük altında süre ölçümü yok. |
| NFR-02 | Ortak etap ve koltuk için en fazla bir satış. | İki PDO bağlantısının yarış deneyi. |
| NFR-03 | Parola özeti, kimlik maskeleme, rol kontrolü, CSRF, HTML kaçışı ve parametreli sorgu. | [Güvenlik listesi](guvenlik.md). |
| NFR-04 | Kısmi ekran yenileme, Türkçe hata ve mobil uyum. | HTTP ve AJAX denemeleri var. Tüm cihazlar denenmedi. |
| NFR-05 | Başarısız satış kalıcı kısmi kayıt bırakmamalı. | InnoDB işlemi ve yabancı anahtar ihlali deneyi. |
| NFR-06 | Veri kaynağı değişimi servis kurallarından ayrılmalı. | Aynı arayüzlerle bellek, JSON ve SQL depoları. |
| NFR-07 | Zaman ve PNR denemeleri tekrarlanabilmeli. | SahteSaat ve SiraliPnrKaynak. |
| NFR-08 | PHP 8.2+, MySQL 8 veya MariaDB, modern tarayıcı ve İstanbul saati. | PHP Europe/Istanbul kullanır, SQL zamanları Unix saniyesidir. MariaDB 10.11.16 üzerinde denendi. MySQL 8 ve tüm tarayıcılar ayrıca doğrulanmadı. |

## 4. Arayüz sayfa haritası

![Kullanıcı akışları](arsiv/arayuz_sayfa_haritasi.png)

Yolcu arama, seçim, yolcu bilgileri, ödeme ve bilet ekranlarını izler. Yönetici panelinin rapor bölümü aktif biletleri, en yoğun etap doluluğunu, brüt satışı, iadeyi ve net geliri gösterir.

## 5. Risk analizi ve planı

![İlk risk planı](arsiv/risk_analizi.png)

Ortak etapta çift satışı önlemek için uygulama yazmalarını sabit yönetici satırında sıralar. Bu satır korunmalıdır. Bu tercih farklı seferleri bekletebilir. İki istekli deney yüksek yük ölçümü değildir. Bir kaydın yanlış silinmesini önlemek için biletli seferi silme testi yapılır. Yerel yapılandırma ve oturum dosyaları paylaşılmaz.

## 6. İzlenebilirlik

[Güncel gereksinim, kod ve test matrisi](izlenebilirlik.md) ve [test raporu](test-raporu.md). Örneğin FR-08 matriste FR08 olarak yazılır. Eski sınıf adlarını içeren plan matrisi arşivdedir.

## 7. Gereksinim önceliklendirme

![İlk Wiegers değerlendirmesi](arsiv/gereksinim_onceliklendirme.png)

İlk değerlendirmede arama öne çıktı. Satış sonrasında aynı koltuğun gerçek doluluğunun korunması için etap ve eşzamanlılık denemeleri de teslim kontrolüne alındı.

## 8. AHP önceliklendirme

![İlk AHP değerlendirmesi](arsiv/ahp.png)

İlk AHP çalışması kullanıcı değeri, geliştirme kolaylığı, güvenlik ve maliyet ölçütleriyle satış ve bilet üretimini öne çıkardı. Görseldeki öncelikler planlama dönemine aittir. Güncel test sonuçları [kontrol kaydında](sonuclar.txt) yer alır.
