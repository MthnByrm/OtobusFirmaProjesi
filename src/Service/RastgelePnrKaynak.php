<?php

declare(strict_types=1);

namespace App\Service;

final class RastgelePnrKaynak implements PnrKaynakInterface
{
    public function aday(): string
    {
        return strtoupper(bin2hex(random_bytes(5)));
    }
}
