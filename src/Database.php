<?php
declare(strict_types=1);

/**
 * Koneksi PDO ke database MariaDB/MySQL Laragon.
 *
 * Default mengikuti bawaan Laragon: host 127.0.0.1, port 3306,
 * user root tanpa password, database adil_listrik_kos.
 * Bisa diubah lewat environment variable DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $host = getenv('DB_HOST') ?: '127.0.0.1';
            $port = getenv('DB_PORT') ?: '3306';
            $name = getenv('DB_NAME') ?: 'adil_listrik_kos';
            $user = getenv('DB_USER') ?: 'root';
            $pass = getenv('DB_PASS') ?: '';

            self::$pdo = new PDO(
                "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        }
        return self::$pdo;
    }
}
