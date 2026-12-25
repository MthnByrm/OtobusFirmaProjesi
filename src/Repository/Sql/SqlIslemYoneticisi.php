<?php

declare(strict_types=1);

namespace App\Repository\Sql;

use App\Repository\IslemYoneticisiInterface;
use PDO;

final class SqlIslemYoneticisi implements IslemYoneticisiInterface
{
    public function __construct(private PDO $db)
    {
    }

    public function oku(callable $islem): mixed
    {
        return $this->uygula($islem, false);
    }

    public function calistir(callable $islem): mixed
    {
        return $this->uygula($islem, true);
    }

    private function uygula(callable $islem, bool $yaz): mixed
    {
        $this->db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $this->db->beginTransaction();
        try {
            if ($yaz) {
                // İlk tutarlı okumadan önce sabit yönetici satırı üzerinden yazanları sırala.
                $kilit = $this->db->query('SELECT id FROM kullanicilar WHERE id = 1 FOR UPDATE');
                if (!$kilit->fetchColumn()) {
                    throw new \RuntimeException('Örnek yönetici kaydı eksik.');
                }
            }
            $sonuc = $islem(new SqlKayitDeposu($this->db));
            $this->db->commit();
            return $sonuc;
        } catch (\Throwable $hata) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $hata;
        }
    }
}
