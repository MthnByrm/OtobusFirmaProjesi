# Gereksinim ve test bağlantıları

HTTP numaraları tests/http_smoke.py çıktı sırasıdır. SQL, tests/sql.php dosyasıdır. test ile başlayan metotlar tests/CekirdekTest.php içindedir.

| Kod | İşlev | Bileşen | Kanıt |
|---|---|---|---|
FR01 | Oturum | KimlikService | HTTP 10–13,16. Kayıt formunda hatalı girdi 11
FR02 | Güzergâh | YonetimService | SQL durak güncelleme, HTTP 17, kullanılan rota silme testi
FR03 | Otobüs | YonetimService | SQL araç değişimi, HTTP 18,21,22
FR04 | Sefer | YonetimService | SQL sefer CRUD, HTTP 19,23
FR05 | Arama | SeferAramaService | testAramaAraDuraktakiGercekKalkisaBakar
FR06 | Harita | KoltukKilitService | HTTP 14, AJAX 1–5
FR07 | Kilit | KoltukKilitService | testKilitTamOnDakikaDoluncaKalkar, SQL yarış
FR08 | Etap | Etap | testBitisikEtaplarCakismazAmaKesisenlerCakisir
FR09 | Komşuluk | KoltukPlani | testKarsiCinsiyetKomsuKoltuktaEngellenir
FR10 | Yolcu | SatinAlmaService | testBirIslemdeAltinciKoltukReddedilir, testHataliTcSatisYapmaz
FR11 | Satış | PnrUretici ve SatinAlmaService | PnrTest, SQL yarış ve FK geri alma
FR12 | Bilet | views/bilet.php | HTTP 15. Yazdırma elle kontrol edilir
FR13 | Sorgu | BiletService | HTTP 8,15
FR14 | İade | IadeHesaplayici | testIadeSaatSinirlari, testYarimKurusYukariYuvarlanir, SQL iptal
FR15 | Rapor | RaporService | HTTP 16, SQL net gelir ve iptal
FR16 | Yetki | Router ve Oturum | HTTP 2–9,11,13

NFR02 ve NFR05 için SQL yarış ve geri alma deneyi, NFR03 için HTTP 2–15, NFR04 için AJAX ve form testleri, NFR06–07 için ortak arayüz ve sahte bağımlılıklar, NFR08 için temiz MariaDB kurulumu esas alınır. NFR01 için yük testi yoktur.
