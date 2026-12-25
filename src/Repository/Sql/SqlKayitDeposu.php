<?php

declare(strict_types=1);

namespace App\Repository\Sql;

use App\Repository\KayitDeposuInterface;
use PDO;

final class SqlKayitDeposu implements KayitDeposuInterface
{
    private const ALAN = [
        'kullanicilar' => 'ad eposta parola rol',
        'guzergahlar' => 'ad duraklar',
        'otobusler' => 'plaka duzen sira',
        'seferler' => 'guzergah_id otobus_id kalkis',
        'yolcular' => 'ad tc_ozeti tc_son cinsiyet',
        'siparisler' => 'kullanici_id zaman',
        'biletler' => 'pnr siparis_id yolcu_id sefer_id binis inis koltuk cinsiyet ucret durum iade',
        'kilitler' => 'sefer_id kullanici_id koltuk binis inis cinsiyet bitis',
    ];

    private array $onbellek = [];

    public function __construct(private PDO $db)
    {
    }

    private function kontrol(string $tablo, array $veri = []): void
    {
        if (!isset(self::ALAN[$tablo]) || array_diff(array_keys($veri), explode(' ', self::ALAN[$tablo]))) {
            throw new \LogicException('Geçersiz tablo veya alan.');
        }
    }

    public function tumu(string $tablo): array
    {
        $this->kontrol($tablo);
        if (!isset($this->onbellek[$tablo])) {
            $liste = $this->db->query("SELECT * FROM $tablo ORDER BY id")->fetchAll();
            if ($tablo === 'guzergahlar') {
                $duraklar = [];
                foreach ($this->db->query('SELECT * FROM duraklar ORDER BY guzergah_id, sira') as $d) {
                    $id = $d['guzergah_id'];
                    unset($d['guzergah_id'], $d['sira']);
                    $duraklar[$id][] = $d;
                }
                foreach ($liste as &$satir) {
                    $satir['duraklar'] = $duraklar[$satir['id']] ?? [];
                }
                unset($satir);
            }
            $this->onbellek[$tablo] = array_column($liste, null, 'id');
        }
        return array_values($this->onbellek[$tablo]);
    }

    public function bul(string $tablo, int $id): ?array
    {
        if (!isset($this->onbellek[$tablo])) {
            $this->tumu($tablo);
        }
        return $this->onbellek[$tablo][$id] ?? null;
    }

    public function ekle(string $tablo, array $kayit): int
    {
        $this->kontrol($tablo, $kayit);
        $duraklar = $kayit['duraklar'] ?? null;
        unset($kayit['duraklar'], $this->onbellek[$tablo]);
        $alanlar = implode(',', array_keys($kayit));
        $yerler = implode(',', array_fill(0, count($kayit), '?'));
        $this->db->prepare("INSERT INTO $tablo ($alanlar) VALUES ($yerler)")->execute(array_values($kayit));
        $id = (int) $this->db->lastInsertId();
        if ($duraklar !== null) {
            $this->durakYaz($id, $duraklar);
        }
        return $id;
    }

    private function durakYaz(int $id, array $duraklar): void
    {
        $sql = 'INSERT INTO duraklar (guzergah_id,sira,sehir,dakika,ucret) VALUES (?,?,?,?,?)';
        $sorgu = $this->db->prepare($sql);
        foreach ($duraklar as $sira => $d) {
            $sorgu->execute([$id, $sira, $d['sehir'], $d['dakika'], $d['ucret']]);
        }
    }

    public function guncelle(string $tablo, int $id, array $alanlar): void
    {
        $this->kontrol($tablo, $alanlar);
        $duraklar = $alanlar['duraklar'] ?? null;
        unset($alanlar['duraklar'], $this->onbellek[$tablo]);
        if ($alanlar) {
            $atama = implode('=?,', array_keys($alanlar)) . '=?';
            $this->db->prepare("UPDATE $tablo SET $atama WHERE id=?")->execute([...array_values($alanlar), $id]);
        }
        if ($duraklar !== null) {
            $this->db->prepare('DELETE FROM duraklar WHERE guzergah_id=?')->execute([$id]);
            $this->durakYaz($id, $duraklar);
        }
    }

    public function sil(string $tablo, int $id): void
    {
        $this->kontrol($tablo);
        unset($this->onbellek[$tablo]);
        $this->db->prepare("DELETE FROM $tablo WHERE id=?")->execute([$id]);
    }
}
