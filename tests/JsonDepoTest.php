<?php

declare(strict_types=1);

namespace Tests;

use DateTimeImmutable;
use RuntimeException;
use App\Repository\Json\JsonIslemYoneticisi;
use App\Repository\KayitDeposuInterface;
use App\Service\BiletService;
use App\Service\EtapCakisma;
use App\Service\Iade\{IadeHesaplayici, IadeYokPolitikasi, TamIadePolitikasi, YarimIadePolitikasi};
use App\Service\KoltukKilitService;
use App\Service\KoltukPlani;
use App\Service\OdemeService;
use App\Service\RaporService;
use App\Service\SatinAlmaService;
use App\Service\SeferAramaService;
use App\Service\TcKimlikDogrulayici;
use App\Service\YonetimService;
use App\Support\SaatInterface;
use App\Support\UygulamaHatasi;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class JsonDepoTest extends TestCase
{
    private string $klasor;
    private SahteSaat $saat;
    private JsonIslemYoneticisi $islemler;
    protected function setUp(): void
    {
        $this->klasor = sys_get_temp_dir() . '/otobusbilet-test-' . bin2hex(random_bytes(8));
        mkdir($this->klasor, 0700);
        copy(dirname(__DIR__) . '/database/ornek.json', $this->klasor . '/ornek-veriler.json');
        $this->saat = new SahteSaat((new DateTimeImmutable('2026-11-10 08:00'))->getTimestamp());
        $this->islemler = new JsonIslemYoneticisi($this->klasor, $this->saat);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->klasor . '/*') ?: [] as $dosya) {
            unlink($dosya);
        }
        rmdir($this->klasor);
    }

    public function testIkiGercekSurecAyniKoltuguSatamaz(): void
    {
        $this->islemler->oku(fn (KayitDeposuInterface $depo): array => $depo->tumu('biletler'));
        $surecler = [];
        $borular = [];
        foreach ([2, 3] as $kullanici) {
            $surecler[] = proc_open(
                [PHP_BINARY, __DIR__ . '/fixtures/yaris.php', $this->klasor, (string) $kullanici,
                    (string) $this->saat->zaman],
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $boru
            );
            $borular[] = $boru;
        }
        file_put_contents($this->klasor . '/basla', '1');
        $sonuclar = [];
        foreach ($surecler as $i => $surec) {
            fclose($borular[$i][0]);
            $sonuclar[] = trim(stream_get_contents($borular[$i][1]));
            self::assertSame('', stream_get_contents($borular[$i][2]));
            fclose($borular[$i][1]);
            fclose($borular[$i][2]);
            self::assertSame(0, proc_close($surec));
        }
        sort($sonuclar);
        self::assertSame(['409', 'SATILDI'], $sonuclar);
        $biletler = $this->islemler->oku(fn (KayitDeposuInterface $depo): array => $depo->tumu('biletler'));
        self::assertCount(13, $biletler);
    }
    public function testBozukJsonReddedilirVeUzerineYazilmaz(): void
    {
        file_put_contents($this->klasor . '/veri.json', '{bozuk');
        try {
            $this->islemler->oku(fn (KayitDeposuInterface $depo): array => $depo->tumu('biletler'));
            self::fail('Bozuk JSON reddedilmeliydi.');
        } catch (\JsonException) {
            self::assertSame('{bozuk', file_get_contents($this->klasor . '/veri.json'));
        }
    }
    public function testJsonIslemHatasindaKayitGeriAlinir(): void
    {
        $once = $this->islemler->oku(fn (KayitDeposuInterface $d): array => $d->tumu('siparisler'));
        try {
            $this->islemler->calistir(function (KayitDeposuInterface $d): void {
                $d->ekle('siparisler', ['kullanici_id' => 2]);
                throw new RuntimeException('Test geri alma');
            });
        } catch (RuntimeException) {
            $sonra = $this->islemler->oku(fn (KayitDeposuInterface $d): array => $d->tumu('siparisler'));
            self::assertSame($once, $sonra);
        }
        self::assertSame([], glob($this->klasor . '/yaz-*'));
    }
}
