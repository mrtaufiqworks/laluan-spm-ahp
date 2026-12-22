<?php
/*
 * inc/db.php
 * Membuka sambungan ke pangkalan data menggunakan PDO.
 * PDO dipilih kerana menyokong "prepared statement" yang menghalang
 * serangan suntikan SQL (SQL injection), selaras dengan B02.
 */
require_once __DIR__ . '/../config.php';

function db(): PDO
{
    static $pdo = null;          // sambungan dibuka sekali sahaja bagi setiap permintaan
    if ($pdo === null) {
        $pdo = new PDO(DB_DSN, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // ralat SQL menjadi exception
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // hasil dalam bentuk tatasusunan bernama
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        // Hanya untuk ujian tempatan dengan SQLite: hidupkan semakan kunci asing.
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $pdo->exec('PRAGMA foreign_keys = ON');
        }
    }
    return $pdo;
}

/* Fungsi ringkas: jalankan SQL dengan parameter dan pulangkan statement. */
function q(string $sql, array $param = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($param);
    return $st;
}
