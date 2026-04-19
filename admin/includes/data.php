<?php
/**
 * ─────────────────────────────────────────────
 * data.php — Загрузка данных для страниц
 * ─────────────────────────────────────────────
 * Делает все SELECT-запросы и готовит переменные,
 * которые потом используют view-файлы.
 *
 * Требует: $pdo (из db.php)
 * ─────────────────────────────────────────────
 */

// ── Общая статистика (карточки на дашборде) ──────────────
$stats = ['articles' => 0, 'media' => 0, 'published' => 0, 'drafts' => 0];
try {
    $stats['articles']  = $pdo->query("SELECT COUNT(*) FROM articles")->fetchColumn();
    $stats['media']     = $pdo->query("SELECT COUNT(*) FROM media")->fetchColumn();
    $stats['published'] = $pdo->query("SELECT COUNT(*) FROM articles WHERE status='published'")->fetchColumn();
    $stats['drafts']    = $pdo->query("SELECT COUNT(*) FROM articles WHERE status='draft'")->fetchColumn();
} catch (Exception $e) {}

// ── Активность за последние 7 дней (для бар-чарта) ───────
$activityData = [];
try {
    $rows = $pdo->query("
        SELECT DATE(created_at) as d, COUNT(*) as cnt
        FROM articles
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
        GROUP BY DATE(created_at)
    ")->fetchAll(PDO::FETCH_ASSOC);

    $map = [];
    foreach ($rows as $r) $map[$r['d']] = (int)$r['cnt'];

    // Заполняем все 7 дней (включая дни без статей)
    for ($i = 6; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i days"));
        $activityData[] = ['date' => $d, 'count' => $map[$d] ?? 0];
    }
} catch (Exception $e) {}

// ── Статистика по тегам (для doughnut-чарта) ─────────────
$tagStats = [];
try {
    $allTags = $pdo->query("SELECT tags FROM articles WHERE tags != '' AND tags IS NOT NULL")
                   ->fetchAll(PDO::FETCH_COLUMN);
    $tc = [];
    foreach ($allTags as $ts) {
        foreach (explode(',', $ts) as $t) {
            $t = trim($t);
            if ($t) $tc[$t] = ($tc[$t] ?? 0) + 1;
        }
    }
    arsort($tc);
    $tagStats = $tc;
} catch (Exception $e) {}

// ── Последние 6 статей (лента на дашборде) ───────────────
$recentArticles = [];
try {
    $recentArticles = $pdo->query("SELECT id, title, slug, status, tags, image, created_at FROM articles ORDER BY created_at DESC LIMIT 6")
                          ->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// ── Статьи по месяцу (для мини-календаря) ────────────────
$calMonth    = intval($_GET['cm'] ?? date('n'));
$calYear     = intval($_GET['cy'] ?? date('Y'));
$calArticles = []; // [ '2026-03-15' => [ ...статьи ] ]
try {
    $rows = $pdo->query("
        SELECT id, title, status, DATE(created_at) as day
        FROM articles
        WHERE MONTH(created_at) = $calMonth AND YEAR(created_at) = $calYear
        ORDER BY created_at
    ")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) $calArticles[$r['day']][] = $r;
} catch (Exception $e) {}

// ── Список статей с поиском, фильтром по тегу, пагинацией ─
$articlesPage  = intval($_GET['p'] ?? 1);
$perPage       = 10;
$offset        = ($articlesPage - 1) * $perPage;
$search        = trim($_GET['q'] ?? '');
$filterTag     = trim($_GET['tag'] ?? '');
$articles      = [];
$totalArticles = 0;

try {
    $where  = [];
    $params = [];

    if ($search) {
        $where[]  = "title LIKE ?";
        $params[] = "%$search%";
    }
    if ($filterTag) {
        // Ищем тег в начале строки, середине и конце
        $where[]  = "(tags = ? OR tags LIKE ? OR tags LIKE ? OR tags LIKE ?)";
        $params[] = $filterTag;
        $params[] = "$filterTag,%";
        $params[] = "%,$filterTag,%";
        $params[] = "%,$filterTag";
    }

    $whereSql = $where ? "WHERE " . implode(" AND ", $where) : "";

    $sc = $pdo->prepare("SELECT COUNT(*) FROM articles $whereSql");
    $sc->execute($params);
    $totalArticles = $sc->fetchColumn();

    $s2 = $pdo->prepare("SELECT id, title, slug, status, tags, image, seo_title, seo_description, created_at FROM articles $whereSql ORDER BY created_at DESC LIMIT $perPage OFFSET $offset");
    $s2->execute($params);
    $articles = $s2->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {}

$totalPages  = max(1, ceil($totalArticles / $perPage));
$allTagsList = array_keys($tagStats); // Для кнопок фильтрации

// ── Медиафайлы ───────────────────────────────────────────
$mediaFiles = [];
try {
    $mediaFiles = $pdo->query("SELECT * FROM media ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// ── Настройки (TG-бот и др.) ─────────────────────────────
$settingsData = [];
try {
    $rows = $pdo->query("SELECT `key`, `value` FROM settings")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) $settingsData[$r['key']] = $r['value'];
} catch (Exception $e) {}

// ── Переменные для рендера календаря ─────────────────────
$calDays     = cal_days_in_month(CAL_GREGORIAN, $calMonth, $calYear);
$calFirstDow = (int)date('N', mktime(0, 0, 0, $calMonth, 1, $calYear)); // 1=Пн, 7=Вс
$monthNames  = ['','Январь','Февраль','Март','Апрель','Май','Июнь',
                 'Июль','Август','Сентябрь','Октябрь','Ноябрь','Декабрь'];
$dowNames    = ['Пн','Вт','Ср','Чт','Пт','Сб','Вс'];
$prevMonth   = $calMonth == 1 ? 12 : $calMonth - 1;
$prevYear    = $calMonth == 1 ? $calYear - 1 : $calYear;
$nextMonth   = $calMonth == 12 ? 1 : $calMonth + 1;
$nextYear    = $calMonth == 12 ? $calYear + 1 : $calYear;
