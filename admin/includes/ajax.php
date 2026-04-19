<?php
/**
 * ─────────────────────────────────────────────
 * ajax.php — Все AJAX POST-обработчики
 * ─────────────────────────────────────────────
 * Каждый case = одно действие от JS-фронтенда.
 * Всегда возвращает JSON. Требует: $pdo
 * ─────────────────────────────────────────────
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['action'])) return;

header('Content-Type: application/json');

// ── Хелпер: транслитерация строки в slug ─────────────────
// Пример: "Моя первая статья!" → "moya-pervaya-statya"
function makeSlug(string $str): string {
    $ru = ['а','б','в','г','д','е','ё','ж','з','и','й','к','л','м','н','о','п',
           'р','с','т','у','ф','х','ц','ч','ш','щ','ъ','ы','ь','э','ю','я',
           'А','Б','В','Г','Д','Е','Ё','Ж','З','И','Й','К','Л','М','Н','О','П',
           'Р','С','Т','У','Ф','Х','Ц','Ч','Ш','Щ','Ъ','Ы','Ь','Э','Ю','Я'];
    $en = ['a','b','v','g','d','e','yo','zh','z','i','y','k','l','m','n','o','p',
           'r','s','t','u','f','h','ts','ch','sh','sch','','y','','e','yu','ya',
           'a','b','v','g','d','e','yo','zh','z','i','y','k','l','m','n','o','p',
           'r','s','t','u','f','h','ts','ch','sh','sch','','y','','e','yu','ya'];
    $str = str_replace($ru, $en, $str);
    $str = strtolower($str);
    $str = preg_replace('/[^a-z0-9\-]/', '-', $str);
    $str = preg_replace('/-+/', '-', $str);
    return trim($str, '-');
}

// ── Хелпер: уникальный slug (добавляет -2, -3 если занят) ─
function uniqueSlug(string $base, PDO $pdo, ?int $excludeId = null): string {
    $slug = $base;
    $i    = 2;
    while (true) {
        $q = $pdo->prepare("SELECT id FROM articles WHERE slug=?" . ($excludeId ? " AND id!=?" : ""));
        $params = [$slug];
        if ($excludeId) $params[] = $excludeId;
        $q->execute($params);
        if (!$q->fetch()) break; // slug свободен
        $slug = $base . '-' . $i++;
    }
    return $slug;
}

switch ($_POST['action']) {

    // ── Получить статью для редактирования ───────────────
    case 'get_article':
        $id  = intval($_POST['id'] ?? 0);
        $row = $pdo->prepare(
            "SELECT id, title, slug, status, body, tags, image, seo_title, seo_description
             FROM articles WHERE id=?"
        );
        $row->execute([$id]);
        $art = $row->fetch(PDO::FETCH_ASSOC);
        echo json_encode($art ?: ['error' => 'not found']);
        exit;

    // ── Сохранить / создать статью ───────────────────────
    case 'save_article':
        $id              = $_POST['id'] ?? null;
        $title           = trim($_POST['title'] ?? '');
        $status          = $_POST['status'] ?? 'draft';
        $body            = trim($_POST['body'] ?? '');
        $tags            = implode(',', array_filter(array_map('trim', explode(',', trim($_POST['tags'] ?? '')))));
        $image           = trim($_POST['image'] ?? '');
        $seoTitle        = trim($_POST['seo_title'] ?? '');
        $seoDescription  = trim($_POST['seo_description'] ?? '');

        // Slug: берём из поля или генерируем из заголовка
        $slugInput = trim($_POST['slug'] ?? '');
        $slugBase  = $slugInput ? makeSlug($slugInput) : makeSlug($title);
        $slug      = uniqueSlug($slugBase ?: ('article-' . time()), $pdo, $id ? intval($id) : null);

        if ($id) {
            $pdo->prepare(
                "UPDATE articles
                 SET title=?, slug=?, status=?, body=?, tags=?, image=?,
                     seo_title=?, seo_description=?, updated_at=NOW()
                 WHERE id=?"
            )->execute([$title, $slug, $status, $body, $tags,
                        $image ?: null, $seoTitle ?: null, $seoDescription ?: null, $id]);
        } else {
            $pdo->prepare(
                "INSERT INTO articles
                 (title, slug, status, body, tags, image, seo_title, seo_description, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())"
            )->execute([$title, $slug, $status, $body, $tags,
                        $image ?: null, $seoTitle ?: null, $seoDescription ?: null]);
        }
        echo json_encode(['ok' => true, 'slug' => $slug]);
        exit;

    // ── Быстрая публикация черновика ─────────────────────
    case 'publish_article':
        $id = intval($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE articles SET status='published', updated_at=NOW() WHERE id=?")
            ->execute([$id]);
        echo json_encode(['ok' => true]);
        exit;

    // ── Удалить статью ───────────────────────────────────
    case 'delete_article':
        $id = intval($_POST['id'] ?? 0);
        // Удаляем прикреплённое фото
        $row = $pdo->prepare("SELECT image FROM articles WHERE id=?");
        $row->execute([$id]);
        $art = $row->fetch();
        if ($art && $art['image']) {
            @unlink(__DIR__ . '/../../uploads/' . $art['image']);
        }
        $pdo->prepare("DELETE FROM articles WHERE id=?")->execute([$id]);
        echo json_encode(['ok' => true]);
        exit;

    // ── Загрузить фото статьи ────────────────────────────
    case 'upload_article_image':
        if (!isset($_FILES['file'])) { echo json_encode(['error' => 'No file']); exit; }
        $uploadDir = __DIR__ . '/../../uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $ext     = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
        if (!in_array($ext, $allowed)) { echo json_encode(['error' => 'Invalid type']); exit; }
        $filename = 'article_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['file']['tmp_name'], $uploadDir . $filename);
        echo json_encode(['ok' => true, 'filename' => $filename, 'url' => '/uploads/' . $filename]);
        exit;

    // ── Загрузить медиафайл в библиотеку ─────────────────
    case 'upload_media':
        if (!isset($_FILES['file'])) { echo json_encode(['error' => 'No file']); exit; }
        $uploadDir = __DIR__ . '/../../uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $ext     = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
        if (!in_array($ext, $allowed)) { echo json_encode(['error' => 'Invalid type']); exit; }
        $filename = uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['file']['tmp_name'], $uploadDir . $filename);
        $pdo->prepare("INSERT INTO media (filename, original_name, created_at) VALUES (?, ?, NOW())")
            ->execute([$filename, $_FILES['file']['name']]);
        echo json_encode(['ok' => true, 'filename' => $filename]);
        exit;

    // ── Удалить медиафайл ────────────────────────────────
    case 'delete_media':
        $id  = intval($_POST['id'] ?? 0);
        $row = $pdo->prepare("SELECT filename FROM media WHERE id=?");
        $row->execute([$id]);
        $file = $row->fetch();
        if ($file) {
            @unlink(__DIR__ . '/../../uploads/' . $file['filename']);
            $pdo->prepare("DELETE FROM media WHERE id=?")->execute([$id]);
        }
        echo json_encode(['ok' => true]);
        exit;

    // ── Сохранить настройки ──────────────────────────────
    case 'save_settings':
        foreach (['tg_token', 'tg_chat_id', 'tg_notify_new_article', 'tg_notify_callback'] as $k) {
            $pdo->prepare(
                "INSERT INTO settings (`key`,`value`) VALUES (?,?)
                 ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)"
            )->execute([$k, trim($_POST[$k] ?? '')]);
        }
        echo json_encode(['ok' => true]);
        exit;
}
