<?php

declare(strict_types=1);

namespace Tests;

use App\Service\PnrKaynakInterface;

final class SiraliPnrKaynak implements PnrKaynakInterface
{
    private int $sira = 0;
    public function __construct(private array $adaylar = [])
    {
    }
    public function aday(): string
    {
        $sira = $this->sira++;
        return $this->adaylar[$sira] ?? strtoupper(str_pad(dechex($sira + 1), 10, '0', STR_PAD_LEFT));
    }
}
