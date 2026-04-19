<?php
/**
 * ─────────────────────────────────────────────
 * migrations.php — Миграции базы данных
 * ─────────────────────────────────────────────
 * Запускается при каждом обращении к admin/index.php.
 * Безопасно — CREATE TABLE IF NOT EXISTS не ломает
 * существующие таблицы. ALTER TABLE тоже проверяет
 * наличие колонки перед добавлением.
 * ─────────────────────────────────────────────
 */
try {
    // ── Таблица статей (полная схема) ───────────────────
    $pdo->exec("CREATE TABLE IF NOT EXISTS articles (
        id              INT AUTO_INCREMENT PRIMARY KEY,
        title           VARCHAR(500)  NOT NULL,
        slug            VARCHAR(600)  DEFAULT NULL,      -- человекочитаемый URL: /articles/moy-post
        status          ENUM('draft','published') DEFAULT 'draft',
        body            LONGTEXT,
        tags            VARCHAR(500)  DEFAULT '',
        image           VARCHAR(300)  DEFAULT NULL,      -- filename в папке uploads/
        seo_title       VARCHAR(255)  DEFAULT NULL,      -- <title> для поисковиков (если пусто — берётся title)
        seo_description VARCHAR(500)  DEFAULT NULL,      -- <meta description> (если пусто — берётся начало body)
        created_at      DATETIME DEFAULT NOW(),
        updated_at      DATETIME DEFAULT NOW()
    ) CHARACTER SET utf8mb4");

    // ── Миграции для существующих БД ────────────────────
    // Добавляем колонки которых может не быть в старых установках
    $migrate = [
        'tags'            => "ALTER TABLE articles ADD COLUMN tags VARCHAR(500) DEFAULT '' AFTER body",
        'image'           => "ALTER TABLE articles ADD COLUMN image VARCHAR(300) DEFAULT NULL AFTER tags",
        'slug'            => "ALTER TABLE articles ADD COLUMN slug VARCHAR(600) DEFAULT NULL AFTER title",
        'seo_title'       => "ALTER TABLE articles ADD COLUMN seo_title VARCHAR(255) DEFAULT NULL AFTER image",
        'seo_description' => "ALTER TABLE articles ADD COLUMN seo_description VARCHAR(500) DEFAULT NULL AFTER seo_title",
    ];
    foreach ($migrate as $col => $sql) {
        if (empty($pdo->query("SHOW COLUMNS FROM articles LIKE '$col'")->fetchAll()))
            $pdo->exec($sql);
    }

    // ── Таблица медиафайлов ──────────────────────────────
    $pdo->exec("CREATE TABLE IF NOT EXISTS media (
        id            INT AUTO_INCREMENT PRIMARY KEY,
        filename      VARCHAR(300) NOT NULL,
        original_name VARCHAR(300) NOT NULL,
        created_at    DATETIME DEFAULT NOW()
    ) CHARACTER SET utf8mb4");

    // ── Таблица настроек (key→value) ─────────────────────
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        `key`   VARCHAR(100) PRIMARY KEY,
        `value` TEXT
    ) CHARACTER SET utf8mb4");

} catch (Exception $e) {
    error_log('Migration error: ' . $e->getMessage());
}
