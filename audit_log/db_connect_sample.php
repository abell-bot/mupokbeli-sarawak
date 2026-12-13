<?php
/**
 * MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
 * File: db_connect_sample.php
 * Note: Once Member 1 pushes the main `db.php` connection file to Git,
 *       you can point `require_once` to Member 1's file instead.
 */

declare(strict_types=1);

function getMupokBeliPDO(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '3306';
    $db   = getenv('DB_NAME') ?: 'mupokbeli_db';
    $user = getenv('DB_USER') ?: 'root';
    $pass = getenv('DB_PASS') ?: '';

    $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            // Throw exceptions safely so we catch them without leaking SQL details to screen
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Return associative arrays (column_name => value)
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Use real MySQL prepared statements (prevents SQL Injection!)
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        // Log technical details privately on server; never echo database passwords/errors to public!
        error_log('Database connection failed: ' . $e->getMessage());
        http_response_code(500);
        exit('Unable to connect to the MupokBeli database right now. Please try again shortly.');
    }

    return $pdo;
}
