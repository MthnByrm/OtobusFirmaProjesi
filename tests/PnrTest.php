<?php

declare(strict_types=1);

namespace Tests;

use App\Service\PnrUretici;
use PHPUnit\Framework\TestCase;

final class PnrTest extends TestCase
{
    public function testCakisanPnrAtlanir(): void
    {
        $depo = new SahteKayitDeposu(['biletler' => [['id' => 1, 'pnr' => 'AAAAAAAAAA']]]);
        $uretici = new PnrUretici(new SiraliPnrKaynak(['AAAAAAAAAA', 'BBBBBBBBBB']));
        self::assertSame('BBBBBBBBBB', $uretici->uret($depo));
    }
    public function testGecersizPnrKaynagiReddedilir(): void
    {
        $this->expectException(\LogicException::class);
        (new PnrUretici(new SiraliPnrKaynak(['bozuk'])))->uret(new SahteKayitDeposu(['biletler' => []]));
    }
    public function testPnrTekrariSonsuzDonguyeGirmez(): void
    {
        $this->expectException(\RuntimeException::class);
        $depo = new SahteKayitDeposu(['biletler' => [['id' => 1, 'pnr' => 'AAAAAAAAAA']]]);
        (new PnrUretici(new SiraliPnrKaynak(array_fill(0, 100, 'AAAAAAAAAA'))))->uret($depo);
    }
}
