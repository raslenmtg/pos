<?php

namespace App\\Database;

use Illuminate\\Database\\SQLiteConnection;
use PDO;

class SqliteConnection extends SQLiteConnection
{
    public function getPdo()
    {
        $pdo = parent::getPdo();

        if ($pdo instanceof PDO) {
            SqliteCompatibility::register($pdo);
        }

        return $pdo;
    }

    public function getRawPdo()
    {
        $pdo = parent::getRawPdo();

        if ($pdo instanceof PDO) {
            SqliteCompatibility::register($pdo);
        }

        return $pdo;
    }
}
