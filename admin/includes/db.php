<?php
/**
 * ─────────────────────────────────────────────
 * db.php — Подключение к базе данных MySQL
 * ─────────────────────────────────────────────
 * Создаёт объект $pdo, который используется
 * во всех остальных файлах через require.
 *
 * Все запросы выполняются через PDO (PHP Data Objects)
 * с prepared statements — защита от SQL-инъекций.
 * ─────────────────────────────────────────────
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'siteadmin');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    // Возвращаем JSON-ошибку (удобно для AJAX запросов)
    die(json_encode(['error' => 'DB connection failed: ' . $e->getMessage()]));
}
