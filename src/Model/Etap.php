<?php

declare(strict_types=1);

namespace App\Model;

final readonly class Etap
{
    public function __construct(public int $binis, public int $inis)
    {
        if ($binis < 0 || $inis <= $binis) {
            throw new \InvalidArgumentException('Etap başlangıcı bitişinden önce olmalıdır.');
        }
    }

    public function cakisiyor(self $diger): bool
    {
        return $this->binis < $diger->inis && $diger->binis < $this->inis;
    }
}
