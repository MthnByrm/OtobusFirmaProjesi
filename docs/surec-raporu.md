# Aşama 3 süreç raporu | 14 Aralık 2026

## Kapsam ve geçiş

Önceki aşamanın PHP sayfaları ve iş kuralları temel alındı. Çalışma verisi ilişkisel dokuz tabloya ayrıldı. Örnek veri içindeki durak dizileri sıralı satırlara aktarıldı. Eski dosya deposunun yerini PDO deposu aldı. Uygulama başlatılırken SQL bağlantısı seçiliyor. Örnek veri yalnızca kurulumda okunuyor. Önceki JSON testleri ayrı regresyon grubu olarak tutuldu.

## Kararlar ve karşılaşılan sorunlar

- Öğretmenin bilgisayarında kurulum için vendor bağımlılıkları ve Windows başlatıcıları pakete eklendi. Test örneği 3388 portunda ayrı çalıştırıldı. Teslim varsayılanı 3306, root ve boş paroladır.
- Etap kesişimini tekil koltuk indeksine bırakmak yerine mevcut servis kuralı transaction içine alındı. Yönetici satırı tüm yazanlar için ortak kilit noktasıdır. Bu karar eşzamanlı yazma kapasitesini sınırlar.
- İlk bağlantı denemesi zaman aşımına uğradı. PHP ve MariaDB aynı yerel ortamda çalıştırılarak kurulum doğrulandı. Sefer kaydı içindeki id alanı SQL izin listesiyle uyuşmuyordu. Çakışma denetiminden sonra çıkarıldı. Ekleme, düzenleme ve silme testi geçti.
- Düzenleme demosu için iki boş araç ve iki bağımsız güzergâh eklendi. İkinci yolcu ile yarış testi ve iptal sonrası rapor kontrolü hazırlandı.

## Ekip katkıları ve çapraz test

Önceki proje kaydındaki üyeler Metehan Bayram, Mustafa Efe Kaya, Osman Nuri Gönültaş ve Mert Özdemir’dir. Aşama 3 için kişisel iş dağılımı, commit ve inceleme bağlantıları henüz doğrulanmadı. Kod, kurulum ve rapor hazırlığında yapay zekâ desteği kullanıldı. Bağımsız bir grubun çapraz test tutanağı sağlanmadı. Yerel teknik kontroller [test raporunda](test-raporu.md) kayıtlıdır.

## Üç aşamada edinilen deneyimler

İlk aşamada SRS ve sayfa haritasıyla geçerli bir biletin koşullarını tanımladık. İkinci aşamada PHP ve JSON sürümünde komşu etapları, kilit süresini ve iadeyi sınadık. Yarım kuruşun yönü belgede hatalıydı. Formülü değiştirmeden açıklamayı düzelttik ve sınır testi ekledik. Üçüncü aşamada aynı satış kurallarını ilişkisel kayıtlara taşıdık. SQL işlemlerinde geri alma ve aynı koltuğa iki talep için test yaptık.

Taşınabilirlik incelemesinde dört BAT dosyasında sabit XAMPP yolu, ilgisiz uyarılar ve kurulumda bozuk Türkçe tespit ettik. Ortak PHP seçici, hizmete göre mesajlar ve açık port ayarı ekledik. Yerel sunucu ile web portunun ayrı olduğunu kurulum belgesinde açıkladık. İlk SRS’nin özgün sürümünü arşivleyip uygulamadaki son adları güncel gereksinimlerle eşleştirdik. Bundan sonraki öncelik gerçek WAMP ortamında ve farklı bilgisayarlarda kurulum denemesidir.
