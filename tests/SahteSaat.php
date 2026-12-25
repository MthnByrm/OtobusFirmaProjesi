<?php

declare(strict_types=1);

namespace Tests;

use App\Support\SaatInterface;

final class SahteSaat implements SaatInterface
{
    public function __construct(public int $zaman)
    {
    }

    public function simdi(): int
    {
        return $this->zaman;
    }
}
