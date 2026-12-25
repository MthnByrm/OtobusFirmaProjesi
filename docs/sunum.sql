-- phpMyAdmin içinde otobus_asama3 veritabanını seçin. Her SELECT ifadesini ayrı çalıştırın.
-- İlk seferi kullanmıyorsanız 1. sorgunun sonundaki sefer numarasını değiştirin.

-- 1. Güzergâh ve otobüs
SELECT s.id, g.ad, o.plaka, o.duzen
FROM seferler AS s
JOIN guzergahlar AS g ON g.id = s.guzergah_id
JOIN otobusler AS o ON o.id = s.otobus_id
WHERE s.id = 1;

-- 2. Aktif bilet ve gelir. Satıştan önce ve sonra çalıştırın.
SELECT SUM(durum = 'aktif') AS aktif,
  SUM(ucret) / 100 AS brut,
  SUM(iade) / 100 AS iade_tl,
  SUM(ucret - iade) / 100 AS net
FROM biletler;

-- 3. Her sefer için toplam bilet kaydı ve net gelir. İptaller kayıt sayısına dahildir.
SELECT sefer_id, COUNT(*) AS kayit,
  SUM(ucret - iade) / 100 AS net_tl
FROM biletler
GROUP BY sefer_id
ORDER BY sefer_id ;
