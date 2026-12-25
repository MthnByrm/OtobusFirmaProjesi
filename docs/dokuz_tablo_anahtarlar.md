# Dokuz tablonun anahtarları ve ilişkileri

**Otobüs Bilet Sistemi / Aşama 3**

| Tablo | PK | FK → bağlı tablo (N → 1) | UNIQUE | CHECK |
| --- | --- | --- | --- | --- |
| **guzergahlar** | `id` | — | — | — |
| **duraklar** | `(guzergah_id, sira)` | `guzergah_id` → `guzergahlar.id` | — | — |
| **otobusler** | `id` | — | `plaka` | `sira BETWEEN 1 AND 20` |
| **seferler** | `id` | `guzergah_id` → `guzergahlar.id`<br>`otobus_id` → `otobusler.id` | `(otobus_id, kalkis)` | — |
| **kullanicilar** | `id` | — | `eposta` | — |
| **siparisler** | `id` | `kullanici_id` → `kullanicilar.id` | — | — |
| **yolcular** | `id` | — | — | — |
| **biletler** | `id` | `siparis_id` → `siparisler.id`<br>`yolcu_id` → `yolcular.id`<br>`sefer_id` → `seferler.id` | `pnr` | `binis < inis`<br>`iade <= ucret` |
| **kilitler** | `id` | `sefer_id` → `seferler.id`<br>`kullanici_id` → `kullanicilar.id` | — | `binis < inis` |

**Örnek ilişkiler**

- **1 → N:** siparisler → biletler
- **N → 1:** biletler → seferler
- **N ↔ N:** otobusler ↔ seferler ↔ guzergahlar

## Anahtarları ve ilişkileri nasıl okuruz?

| Kavram | Anlamı | Örnek |
| --- | --- | --- |
| **PK** • Birincil anahtar | Her satırı benzersiz tanımlar. | `biletler.id` tek bir bileti gösterir. |
| **Birleşik PK** | İki alan birlikte bir satırı tanımlar. | Aynı durak sırası farklı güzergâhlarda kullanılabilir. Bir güzergâhta aynı sıra iki kez kullanılamaz. |
| **FK** • Yabancı anahtar | Başka bir tablodaki kayda bağlanır. | `biletler.sefer_id` değeri 1 ise bilet, `seferler` tablosunda `id` değeri 1 olan sefere bağlıdır. |
| **UNIQUE** • Benzersizlik | Bir değerin veya alan grubunun tekrarını engeller. | İki bilet aynı PNR kodunu taşıyamaz. Aynı otobüse aynı kalkış saatinde iki sefer atanamaz. |
| **CHECK** • Koşul | Kaydın belirtilen kurala uymasını sağlar. | Biniş sırası inişten önce olmalıdır. İade tutarı bilet ücretini aşamaz. |
| **1 → N** • Birden çoğa | Bir kayda birden çok kayıt bağlanabilir. | Bir sipariş birden fazla bilet içerebilir. |
| **N → 1** • Çoktan bire | Aynı ilişkiyi ters yönden okuruz. | Birden fazla bilet aynı siparişe bağlı olabilir. Her bilet tek bir siparişe bağlıdır. |
| **N ↔ N** • Çoktan çoğa | İki tabloyu ara tablo üzerinden bağlarız. | Bir otobüs farklı güzergâhlarda çalışabilir. Aynı güzergâhta farklı otobüsler çalışabilir. Bağlantıyı `seferler` kurar. |
| **1 ↔ 1** • Bire bir | Her iki tarafta birer kayıt eşleşir. | Bu projede doğrudan bire bir ilişki yoktur. |
