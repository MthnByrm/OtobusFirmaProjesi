<?php

declare(strict_types=1);

namespace App\Repository\Sql;

use PDO;

final class Baglanti
{
    public static function ac(bool $kur = false): PDO
    {
        $dizin = dirname(__DIR__, 3) . '/config/';
        $ayar = require $dizin . (is_file($dizin . 'database.php') ? 'database.php' : 'database.example.php');
        $ad = getenv('OTOBUS_DB') ?: $ayar['database'];
        $port = (int) (getenv('OTOBUS_PORT') ?: $ayar['port']);
        if (!preg_match('/^otobus_[a-z0-9_]+$/D', $ad)) {
            throw new \InvalidArgumentException('Veritabanı adı otobus_ ile başlamalıdır.');
        }
        $dsn = "mysql:host={$ayar['host']};port=$port;charset=utf8mb4";
        $db = new PDO($dsn, $ayar['user'], $ayar['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);
        if ($kur) {
            $db->exec("CREATE DATABASE IF NOT EXISTS $ad CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        }
        $db->exec("USE $ad");
        return $db;
    }
}
