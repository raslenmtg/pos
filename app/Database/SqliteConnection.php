<?php

namespace App\Database;

use Illuminate\Database\SQLiteConnection as BaseSQLiteConnection;
use PDO;

class SqliteConnection extends BaseSQLiteConnection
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
