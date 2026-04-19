<?php
/**
 * ═══════════════════════════════════════════════════════════
 * admin/index.php — Точка входа в CMS Admin
 * ═══════════════════════════════════════════════════════════
 *
 * Порядок подключения файлов:
 *
 *  1. db.php          — соединение с БД ($pdo)
 *  2. migrations.php  — создание таблиц при первом запуске
 *  3. auth.php        — проверка сессии / логин / выход
 *  4. ajax.php        — если это POST-запрос от JS, обрабатываем и exit
 *  5. data.php        — загружаем все данные для страниц
 *  6. layout.php      — рендерим HTML (он внутри include нужный page)
 *
 * ═══════════════════════════════════════════════════════════
 */

// 1. База данных
require __DIR__ . '/includes/db.php';

// 2. Таблицы (создаёт при первом запуске, безопасно при повторных)
require __DIR__ . '/includes/migrations.php';

// 3. Авторизация (если не авторизован — показывает логин и exit)
require __DIR__ . '/includes/auth.php';

// 4. AJAX-обработчики (если POST с action — отвечают JSON и exit)
require __DIR__ . '/includes/ajax.php';

// 5. Определяем текущую страницу (dashboard / articles / media / settings)
$currentPage = $_GET['page'] ?? 'dashboard';
$allowedPages = ['dashboard', 'articles', 'media', 'settings'];
if (!in_array($currentPage, $allowedPages)) {
    $currentPage = 'dashboard';
}

// 6. Загружаем все данные (статистика, статьи, теги, календарь и т.д.)
require __DIR__ . '/includes/data.php';

// 7. Рендерим HTML-шаблон (он внутри подключит нужный pages/*.php)
require __DIR__ . '/includes/views/layout.php';
