<?php
declare(strict_types=1);

/**
 * Membuat database 'adil_listrik_kos' beserta tabelnya di MariaDB/MySQL Laragon.
 * Jalankan sekali: php database/setup.php
 * Aman dijalankan ulang (CREATE ... IF NOT EXISTS).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Jalankan lewat terminal: php database/setup.php\n");
}

require __DIR__ . '/../src/Database.php';

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';
$name = getenv('DB_NAME') ?: 'adil_listrik_kos';

try {
    // Koneksi tanpa nama database, karena database belum tentu ada.
    $pdo = new PDO(
        "mysql:host={$host};port={$port};charset=utf8mb4",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $sql = (string) file_get_contents(__DIR__ . '/schema.sql');
    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;

    foreach (preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [] as $stmt) {
        $stmt = trim($stmt);
        if ($stmt !== '') {
            $pdo->exec($stmt);
        }
    }

    // Verifikasi tabel benar-benar ada.
    $pdo->exec("USE `{$name}`");
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    echo "Database '{$name}' siap. Tabel: " . implode(', ', $tables) . "\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Gagal menyiapkan database: " . $e->getMessage() . "\n");
    exit(1);
}
