CREATE INDEX ix_bilet_etap ON biletler(sefer_id,koltuk,binis,inis);
CREATE INDEX ix_kilit_etap ON kilitler(sefer_id,koltuk,bitis);
