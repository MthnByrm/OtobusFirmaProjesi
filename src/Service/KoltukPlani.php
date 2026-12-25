<?php

declare(strict_types=1);

namespace App\Service;

final class KoltukPlani
{
    public static function siradakiKoltuk(string $duzen): int
    {
        return match ($duzen) {
            '2+1' => 3,
            '2+2' => 4,
            default => throw new \InvalidArgumentException('Geçersiz koltuk düzeni.'),
        };
    }

    public static function komsu(string $duzen, int $koltuk): ?int
    {
        if ($koltuk < 1) {
            throw new \InvalidArgumentException('Koltuk numarası pozitif olmalıdır.');
        }
        return match (($koltuk - 1) % self::siradakiKoltuk($duzen)) {
            0 => $koltuk + 1,
            1, 3 => $koltuk - 1,
            2 => $duzen === '2+1' ? null : $koltuk + 1,
            default => throw new \LogicException('Koltuk sırası hesaplanamadı.'),
        };
    }
}
