# Yapay zekâ kullanım günlüğü

Bu günlük yardım oturumlarını kaydeder. AI incelemesi öğrencinin bağımsız incelemesi veya kişisel GitHub katkısı olarak sunulmaz.

## 11 Kasım 2026 — Kapsam ve Composer
İş: Öğretmen belgeleriyle mevcut JSON prototipini karşılaştırma.
Öneri: Composer PSR-4 zorunluluğu, güvenli silme ve form koruma.
Kontrol: Çalışan uygulama, PHPUnit, PHPStan, PSR-12 ve HTTP.
Kabul: Composer yükleyicisi zorunlu oldu, özel autoload yedeği kaldırıldı.
Reddedilen iddia: Aşama 2 JSON çözümünü MySQL migration/transaction tamamlanmış gibi anlatmak.

## 11 Kasım 2026 — Hatalı test verisi
İş: Yönetim CRUD testi hazırlama.
AI hatası: Dört harfli plaka örneği üç harfli doğrulama kuralına uymuyordu.
Fark etme: Test verisi ile uygulama kuralı karşılaştırıldı.
Düzeltme: Geçerli üç harfli örnek kullanıldı ve test başarılı oldu.
Grup bu örneği kendisi inceleyip savunmalıdır.

## 11–16 Kasım 2026 — İade açıklamasındaki hata
Hatalı öneri: Tasarım metni yarım kuruşun aşağı yuvarlandığını söylüyordu.
Fark etme: Kodun intdiv($ucret * $oran + 50, 100) formülüyle metin karşılaştırıldı.
Düzeltme: Güncel belge yarımda yukarı yuvarlamayı belirtir. 10001 kuruşun %50'si 5001 kuruştur.
Uygulama davranışı değiştirilmedi. 16 Kasımda yalnızca belge düzeltilmişti; 17 Kasım yeni sürümüne testYarimKurusYukariYuvarlanir sınır testi de eklendi.
Grup sunumdan önce örneği hesaplayıp kodu okumalıdır.


## 17 Kasım 2026 - Üç teknik açığın tamamlanması
Kullanıcı, önceki sürümde belirtilen eksikleri düzeltmeyi onayladı.
İş kuralları için bellek repository, enjekte edilen PNR kaynağı ve sade AJAX hataları eklendi.
İncelemede iptal edilmiş JSON okumasının genel hata mesajına dönüşebildiği görüldü; AbortError korunarak düzeltildi.
Boş JSON hata cevabı için kullanıcı mesajı eklendi. Bu iki durum JavaScript testlerine katıldı.
Kontrol: 38 PHPUnit testi / 69 assertion, 23 HTTP kontrolü, 5 JavaScript senaryosu, PHPStan ve PSR-12 başarılı.
Bellekte testlerin geçmesi dosya kilidini kanıtlamaz; gerçek iki süreçli JSON testi ayrıca korundu.
AI tarafından yapılan çalışma kişisel öğrenci katkısı gibi gösterilmez; ekip kodu okuyup gerçek katkı kayıtlarını eklemelidir.
