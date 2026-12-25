<?php

declare(strict_types=1);

namespace App\Model;

enum BiletDurumu: string
{
    case Aktif = 'aktif';
    case Iptal = 'iptal';
}
