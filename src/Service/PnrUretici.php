<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\KayitDeposuInterface;

final class PnrUretici
{
    public function __construct(private PnrKaynakInterface $kaynak = new RastgelePnrKaynak())
    {
    }
    public function uret(KayitDeposuInterface $depo): string
    {
        $pnrler = array_column($depo->tumu('biletler'), 'pnr');
        for ($deneme = 0; $deneme < 100; $deneme++) {
            $pnr = $this->kaynak->aday();
            if (!preg_match('/^[A-F0-9]{10}$/D', $pnr)) {
                throw new \LogicException('PNR kaynağı geçersiz aday üretti.');
            }
            if (!in_array($pnr, $pnrler, true)) {
                return $pnr;
            }
        }
        throw new \RuntimeException('Benzersiz PNR üretilemedi.');
    }
}
