<?php

declare(strict_types=1);

namespace Tests;

use App\Repository\IslemYoneticisiInterface;

final class BellekIslemYoneticisi implements IslemYoneticisiInterface
{
    public function __construct(private SahteKayitDeposu $depo)
    {
    }
    public function oku(callable $islem): mixed
    {
        return $islem(clone $this->depo);
    }
    public function calistir(callable $islem): mixed
    {
        $calisma = clone $this->depo;
        $sonuc = $islem($calisma);
        $this->depo = $calisma;
        return $sonuc;
    }
}
