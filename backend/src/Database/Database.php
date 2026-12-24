<?php

declare(strict_types=1);

namespace Zimikart\Database;

use PDO;
use PDOException;
use RuntimeException;
use Zimikart\Config\Env;

final class Database
{
    private static ?PDO $connection = null;

    public static function connect(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host = Env::get('DB_HOST');
        $port = Env::get('DB_PORT');
        $database = Env::get('DB_DATABASE');
        $username = Env::get('DB_USERNAME');
        $password = Env::get('DB_PASSWORD');

        if (
            $host === null || $host === '' ||
            $port === null || !ctype_digit($port) ||
            (int) $port < 1 || (int) $port > 65535 ||
            $database === null || !preg_match('/^[a-zA-Z0-9_]+$/', $database) ||
            $username === null || $username === '' ||
            $password === null
        ) {
            throw new RuntimeException('Database configuration is invalid.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $host,
            $port,
            $database
        );

        try {
            self::$connection = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 5,
            ]);

            return self::$connection;
        } catch (PDOException $exception) {
            throw new RuntimeException('Database connection failed.');
        }
    }
}
