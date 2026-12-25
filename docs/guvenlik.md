# Yerel demo güvenlik kontrolü

- [x] PDO gerçek hazırlanan ifadeleri kullanır. Tablo ve sütun adları beyaz listeden gelir.
- [x] Parola ve demo TC password_hash ile özetlenir. Sorguda password_verify, gösterimde yalnızca son iki hane kullanılır.
- [x] Oturum kimliği girişte yenilenir. HttpOnly ve SameSite=Lax uygulanır. Secure seçeneği HTTPS’e bağlıdır.
- [x] Veri değiştiren rotalar POST ve CSRF denetiminden geçer. Yetkisiz yönetim erişimi 403, izinsiz bilet erişimi 404 döndürür.
- [x] Form geri çiziminde HTML kaçışı, CSP, no-store ve kaynak dizininin HTTP üzerinden erişilememesi sınandı.
- [x] Satış ve iade transaction içindedir. Yabancı anahtar ihlalinde önceki yazım da geri alınır.
- [x] ZIP’te özel bağlantı ayarı, canlı oturum veya çalışma parolası bulunmaz. Demo hesapları README’de verilmiştir.
- [ ] Yerel root ve boş parola yalnızca sınıf kurulumu içindir. Üretim için sınırlı kullanıcı, HTTPS, hız sınırı ve yedekleme gerekir. Bağımsız güvenlik denetimi yapılmadı.
