<?php

declare(strict_types=1);

namespace Tests;

use App\Repository\KayitDeposuInterface;

final class SahteKayitDeposu implements KayitDeposuInterface
{
    public function __construct(private array $veri)
    {
    }
    public function tumu(string $tablo): array
    {
        return array_values($this->veri[$tablo] ?? []);
    }
    public function bul(string $tablo, int $id): ?array
    {
        foreach ($this->tumu($tablo) as $kayit) {
            if ($kayit['id'] === $id) {
                return $kayit;
            }
        }
        return null;
    }
    public function ekle(string $tablo, array $kayit): int
    {
        $id = ($this->veri['son_id'][$tablo] ?? 0) + 1;
        $this->veri['son_id'][$tablo] = $id;
        $this->veri[$tablo][] = ['id' => $id] + $kayit;
        return $id;
    }
    public function guncelle(string $tablo, int $id, array $alanlar): void
    {
        foreach ($this->tumu($tablo) as $i => $kayit) {
            if ($kayit['id'] === $id) {
                $this->veri[$tablo][$i] = ['id' => $id] + $alanlar + $kayit;
                return;
            }
        }
        throw new \LogicException('Kayıt bulunamadı.');
    }
    public function sil(string $tablo, int $id): void
    {
        $this->veri[$tablo] = array_values(array_filter(
            $this->tumu($tablo),
            fn (array $kayit): bool => $kayit['id'] !== $id
        ));
    }
}
