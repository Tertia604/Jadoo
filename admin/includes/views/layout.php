<?php
/**
 * ─────────────────────────────────────────────
 * views/layout.php — Основной HTML-шаблон
 * ─────────────────────────────────────────────
 * Выводит полный HTML: <head>, сайдбар, топбар,
 * контентную область с нужной страницей,
 * модальные окна, весь CSS и JS.
 *
 * Подключается из index.php одним вызовом.
 * Через include получает нужную страницу внутрь.
 *
 * Использует переменные из data.php (все).
 * ─────────────────────────────────────────────
 */

// Определяем заголовок и подзаголовок страницы для топбара
$pageMeta = [
  'dashboard' => ['title' => 'Дашборд',      'sub' => 'Обзор вашего контента'],
  'articles'  => ['title' => 'Статьи',        'sub' => 'Управление контентом'],
  // Медиа удалён
  'settings'  => ['title' => 'Настройки',     'sub' => 'Параметры сайта'],
];
$currentMeta = $pageMeta[$currentPage] ?? $pageMeta['dashboard'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>CMS Admin — <?= $currentMeta['title'] ?></title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<!--
  TinyMCE — визуальный редактор (WYSIWYG).
  no-api-key: работает бесплатно с уведомлением. Ключ: https://www.tiny.cloud/
-->
<script src="https://cdn.tiny.cloud/1/iyjc4hc0js9ngu44j5w971rtlwxur58z12svnq60db9qzmrt/tinymce/7/tinymce.min.js" referrerpolicy="origin"></script>
<style>
/* ═══════════════════════════════════════════════════════════
   CSS переменные и сброс
   ═══════════════════════════════════════════════════════════ */
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#f2f2f7;
  --surface:#fff;
  --surface2:#f7f7fa;
  --border:#e4e4eb;
  --text:#16162a;
  --muted:#9090a8;
  --accent:#6c3bff;
  --success:#10b981;
  --warning:#f59e0b;
  --danger:#ef4444;
  --sb:240px;          /* ширина сайдбара */
  --sb-collapsed:56px; /* ширина свёрнутого сайдбара */
  --radius:14px;
  --shadow:0 1px 3px rgba(0,0,0,.05),0 4px 12px rgba(0,0,0,.04);
}
body{font-family:'Inter',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;font-size:14px;overflow-x:hidden}
a{text-decoration:none;color:inherit}

/* ═══════════════════════════════════════════════════════════
   Сайдбар — сворачивается по кнопке на десктопе,
   на мобайле выезжает поверх контента
   ═══════════════════════════════════════════════════════════ */
.sb-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.35);z-index:199;backdrop-filter:blur(2px)}
.sidebar{
  width:var(--sb);min-height:100vh;
  background:var(--surface);border-right:1.5px solid var(--border);
  display:flex;flex-direction:column;
  position:fixed;top:0;left:0;z-index:200;
  transition:width .22s cubic-bezier(.4,0,.2,1),transform .25s cubic-bezier(.4,0,.2,1);
  overflow:hidden;
}
.sidebar.collapsed{width:var(--sb-collapsed)}

/* Шапка сайдбара */
.sidebar__logo{padding:14px 12px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;min-height:54px;gap:8px}
.sidebar__logo-text{font-family:'Syne',sans-serif;font-size:15px;font-weight:800;white-space:nowrap;overflow:hidden;transition:opacity .15s,max-width .22s;max-width:160px}
.sidebar__logo-text span{color:var(--accent)}
.sidebar.collapsed .sidebar__logo-text{opacity:0;max-width:0}

/* Кнопка сворачивания (только десктоп) */
.sb-toggle{background:none;border:1.5px solid var(--border);cursor:pointer;color:var(--muted);padding:5px;border-radius:7px;flex-shrink:0;display:flex;align-items:center;justify-content:center;transition:.12s;width:28px;height:28px}
.sb-toggle:hover{background:var(--surface2);color:var(--text);border-color:var(--accent)}

/* Кнопка закрытия (только мобайл) */
.sb-close{display:none;background:none;border:none;cursor:pointer;color:var(--muted);padding:4px;flex-shrink:0}

.sidebar__label{padding:16px 14px 5px;font-size:10px;font-weight:600;letter-spacing:.12em;text-transform:uppercase;color:var(--muted);white-space:nowrap;overflow:hidden;transition:opacity .15s}
.sidebar.collapsed .sidebar__label{opacity:0}
.sidebar__nav{flex:1;padding:0 6px}

/* Пункты навигации */
.nav-item{display:flex;align-items:center;gap:9px;padding:9px 10px;border-radius:9px;color:var(--muted);font-size:13px;font-weight:500;transition:.12s;margin-bottom:1px;cursor:pointer;border:none;background:none;width:100%;text-align:left;white-space:nowrap;overflow:hidden}
.nav-item:hover{background:var(--surface2);color:var(--text)}
.nav-item.active{background:rgba(108,59,255,.1);color:var(--accent)}
.nav-item svg{flex-shrink:0;width:16px;height:16px;min-width:16px}
.nav-label{transition:opacity .15s,max-width .22s;max-width:200px;overflow:hidden;display:inline-block}
.sidebar.collapsed .nav-label{opacity:0;max-width:0}

/* Низ сайдбара */
.sidebar__bottom{padding:10px 6px;border-top:1px solid var(--border)}
.logout-btn{display:flex;align-items:center;gap:9px;padding:9px 10px;border-radius:9px;color:var(--muted);font-size:13px;transition:.12s;white-space:nowrap;overflow:hidden}
.logout-btn:hover{color:var(--danger);background:#fff5f5}
.logout-label{display:inline-block;transition:opacity .15s,max-width .22s;max-width:200px;overflow:hidden}
.sidebar.collapsed .logout-label{opacity:0;max-width:0}

/* ═══════════════════════════════════════════════════════════
   Основной контент
   ═══════════════════════════════════════════════════════════ */
.main{margin-left:var(--sb);min-height:100vh;display:flex;flex-direction:column;transition:margin-left .22s cubic-bezier(.4,0,.2,1)}
.main.sb-collapsed{margin-left:var(--sb-collapsed)}

/* Верхняя панель */
.topbar{padding:13px 22px;border-bottom:1.5px solid var(--border);display:flex;align-items:center;gap:12px;background:var(--surface);position:sticky;top:0;z-index:50}
.topbar__hamburger{display:none;background:none;border:none;cursor:pointer;color:var(--text);padding:4px;border-radius:6px}
.topbar__hamburger:hover{background:var(--surface2)}
.topbar__title{font-family:'Syne',sans-serif;font-size:18px;font-weight:700}
.topbar__sub{font-size:12px;color:var(--muted);margin-top:1px}
.content{padding:24px;flex:1}

/* ═══════════════════════════════════════════════════════════
   Дашборд — стат-карточки и сетка
   ═══════════════════════════════════════════════════════════ */
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px}
.stat-card{background:var(--surface);border:1.5px solid var(--border);border-radius:var(--radius);padding:16px 18px;transition:.15s;box-shadow:var(--shadow)}
.stat-card:hover{border-color:rgba(108,59,255,.2)}
.stat-card__icon{width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;margin-bottom:12px}
.stat-card__val{font-family:'Syne',sans-serif;font-size:28px;font-weight:800;line-height:1}
.stat-card__label{font-size:12px;color:var(--muted);margin-top:3px;font-weight:500}
.dash-row{display:grid;grid-template-columns:1fr 320px;gap:18px}

/* ── Графики ── */
.chart-card{background:var(--surface);border:1.5px solid var(--border);border-radius:var(--radius);padding:18px;box-shadow:var(--shadow);margin-bottom:18px}
.chart-card__title{font-family:'Syne',sans-serif;font-size:13px;font-weight:700;margin-bottom:14px;color:var(--text)}
.chart-wrap{position:relative;height:170px}

/* ── Мини-календарь ── */
.cal-card{background:var(--surface);border:1.5px solid var(--border);border-radius:var(--radius);overflow:hidden;box-shadow:var(--shadow)}
.cal-header{padding:14px 16px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid var(--border)}
.cal-title{font-family:'Syne',sans-serif;font-size:13px;font-weight:700}
.cal-nav{display:flex;gap:4px}
.cal-nav a{width:26px;height:26px;border-radius:6px;display:flex;align-items:center;justify-content:center;color:var(--muted);font-size:13px;transition:.1s;border:1.5px solid var(--border)}
.cal-nav a:hover{background:var(--surface2);color:var(--text)}
.cal-grid{display:grid;grid-template-columns:repeat(7,1fr)}
.cal-dow{font-size:10px;font-weight:600;color:var(--muted);text-align:center;padding:8px 2px 6px;letter-spacing:.04em}
.cal-day{min-height:36px;padding:4px;border-top:1px solid var(--border);border-right:1px solid var(--border)}
.cal-day:nth-child(7n){border-right:none}
.cal-day.empty{background:var(--surface2)}
.cal-day.today .cal-day-num{background:var(--accent);color:#fff;border-radius:50%;width:22px;height:22px;display:flex;align-items:center;justify-content:center;font-weight:700}
.cal-day-num{font-size:11px;font-weight:500;color:var(--muted);width:22px;height:22px;display:flex;align-items:center;justify-content:center}
.cal-day.has-articles .cal-day-num{color:var(--accent);font-weight:700}
.cal-dot{width:5px;height:5px;border-radius:50%;background:var(--accent);margin:0 auto;margin-top:2px}

/* ── Лента публикаций ── */
.aside-feed{background:var(--surface);border:1.5px solid var(--border);border-radius:var(--radius);overflow:hidden;box-shadow:var(--shadow)}
.aside-header{padding:14px 16px;border-bottom:1px solid var(--border)}
.aside-title{font-family:'Syne',sans-serif;font-size:13px;font-weight:700}
.aside-date-group{padding:8px 16px 4px;font-size:10px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--muted)}
.aside-item{display:flex;align-items:flex-start;gap:10px;padding:9px 16px;border-bottom:1px solid rgba(0,0,0,.04);position:relative}
.aside-item:last-child{border-bottom:none}
.aside-time{font-size:10px;color:var(--muted);white-space:nowrap;min-width:36px;padding-top:1px}
.aside-name{font-size:12px;font-weight:500;line-height:1.3;color:var(--text)}
.aside-status{font-size:10px;margin-top:2px}
.aside-status.published{color:var(--success)}
.aside-status.draft{color:var(--muted)}
.aside-left-bar{position:absolute;left:0;top:0;bottom:0;width:3px;border-radius:0 2px 2px 0}
.aside-left-bar.published{background:var(--success)}
.aside-left-bar.draft{background:#ddd}
.aside-empty{padding:24px;text-align:center;color:var(--muted);font-size:12px}

/* ═══════════════════════════════════════════════════════════
   Общие элементы страниц
   ═══════════════════════════════════════════════════════════ */
.section-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px}
.section-title{font-family:'Syne',sans-serif;font-size:15px;font-weight:700}
.section-sub{font-size:12px;color:var(--muted);margin-top:1px}

/* ── Кнопки ── */
.btn{display:inline-flex;align-items:center;gap:5px;padding:7px 14px;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;border:none;transition:.12s;font-family:'Inter',sans-serif}
.btn-primary{background:var(--accent);color:#fff}.btn-primary:hover{background:#7c4fff}
.btn-ghost{background:var(--surface2);color:var(--text);border:1.5px solid var(--border)}.btn-ghost:hover{background:var(--border)}
.btn-danger{background:#fff5f5;color:var(--danger);border:1.5px solid #fecaca}.btn-danger:hover{background:#fee2e2}
.btn-sm{padding:5px 11px;font-size:12px}
/* Кнопка быстрой публикации в строке таблицы */
.btn-publish{display:inline-flex;align-items:center;gap:4px;padding:4px 10px;border-radius:7px;font-size:11px;font-weight:600;cursor:pointer;border:1.5px solid rgba(16,185,129,.35);background:rgba(16,185,129,.08);color:#059669;font-family:'Inter',sans-serif;transition:.12s;white-space:nowrap}
.btn-publish:hover{background:rgba(16,185,129,.18);border-color:#10b981}
/* Прямые кнопки действий в строке таблицы статей */
.row-actions{display:flex;align-items:center;gap:5px;flex-wrap:nowrap}
.row-btn{display:inline-flex;align-items:center;gap:4px;padding:5px 10px;border-radius:7px;font-size:11px;font-weight:600;cursor:pointer;border:1.5px solid transparent;font-family:'Inter',sans-serif;transition:.12s;white-space:nowrap;line-height:1}
.row-btn--edit{background:rgba(108,59,255,.07);border-color:rgba(108,59,255,.2);color:var(--accent)}
.row-btn--edit:hover{background:rgba(108,59,255,.16);border-color:var(--accent)}
.row-btn--publish{background:rgba(16,185,129,.07);border-color:rgba(16,185,129,.2);color:#059669}
.row-btn--publish:hover{background:rgba(16,185,129,.16);border-color:#10b981}
.row-btn--delete{background:rgba(239,68,68,.06);border-color:rgba(239,68,68,.18);color:var(--danger)}
.row-btn--delete:hover{background:rgba(239,68,68,.14);border-color:var(--danger)}

/* ═══════════════════════════════════════════════════════════
   Таблица статей
   ═══════════════════════════════════════════════════════════ */
.table-wrap{background:var(--surface);border:1.5px solid var(--border);border-radius:var(--radius);overflow:visible;box-shadow:var(--shadow)}
.table-filters{padding:12px 16px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px}
.search-input{flex:1;min-width:140px;background:var(--surface2);border:1.5px solid var(--border);border-radius:8px;padding:7px 12px;font-size:13px;color:var(--text);outline:none;font-family:'Inter',sans-serif;transition:border-color .12s}
.search-input:focus{border-color:var(--accent)}

/* Dropdown фильтр по тегам */
.tag-dropdown{position:relative}
.tag-dropdown-btn{display:flex;align-items:center;gap:6px;padding:7px 12px;border-radius:8px;font-size:13px;font-weight:500;cursor:pointer;border:1.5px solid var(--border);background:var(--surface2);color:var(--text);white-space:nowrap;transition:.12s}
.tag-dropdown-btn:hover{background:var(--border)}
.tag-dropdown-btn.has-filter{border-color:var(--accent);color:var(--accent);background:rgba(108,59,255,.06)}
.tag-dropdown-menu{position:absolute;right:0;top:calc(100% + 5px);background:var(--surface);border:1.5px solid var(--border);border-radius:10px;min-width:180px;max-height:260px;overflow-y:auto;box-shadow:0 8px 28px rgba(0,0,0,.12);z-index:9999;display:none;padding:6px}
.tag-dropdown-menu.open{display:block}
.tag-dropdown-item{display:flex;align-items:center;justify-content:space-between;padding:7px 10px;border-radius:7px;font-size:12px;cursor:pointer;transition:.1s;color:var(--text)}
.tag-dropdown-item:hover{background:var(--surface2)}
.tag-dropdown-item.active{color:var(--accent);font-weight:600}
.tag-count{font-size:10px;color:var(--muted);background:var(--surface2);padding:1px 6px;border-radius:10px}
.tag-dropdown-item.active .tag-count{background:rgba(108,59,255,.1);color:var(--accent)}

table{width:100%;border-collapse:collapse}
th{padding:9px 14px;text-align:left;font-size:10px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);border-bottom:1.5px solid var(--border)}
td{padding:12px 14px;border-bottom:1px solid rgba(0,0,0,.04);font-size:13px;vertical-align:middle}
tr:last-child td{border-bottom:none}
tr:hover td{background:rgba(108,59,255,.015)}
.badge{display:inline-flex;align-items:center;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:600}
.badge-published{background:rgba(16,185,129,.1);color:#059669;border:1px solid rgba(16,185,129,.2)}
.badge-draft{background:var(--surface2);color:var(--muted);border:1px solid var(--border)}
.article-title{font-weight:500;max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.tags-list{display:flex;gap:3px;flex-wrap:wrap;max-width:180px}
.tag-pill{padding:2px 7px;border-radius:9px;font-size:10px;font-weight:600;background:rgba(108,59,255,.09);color:var(--accent)}

/* Dropdown действий (···) */
.dropdown{position:relative;display:inline-block}
.dropdown-toggle{background:var(--surface2);border:1.5px solid var(--border);border-radius:6px;padding:3px 9px;cursor:pointer;color:var(--muted);font-size:16px;line-height:1;font-family:monospace;transition:.1s}
.dropdown-toggle:hover{background:var(--border);color:var(--text)}
.dropdown-menu{position:absolute;right:0;top:calc(100% + 4px);background:var(--surface);border:1.5px solid var(--border);border-radius:10px;min-width:145px;box-shadow:0 8px 28px rgba(0,0,0,.12);z-index:9999;display:none;padding:4px}
.dropdown-menu.open{display:block}
.dropdown-item{display:block;padding:8px 12px;font-size:13px;color:var(--text);cursor:pointer;transition:.1s;border:none;background:none;width:100%;text-align:left;font-family:'Inter',sans-serif;border-radius:7px}
.dropdown-item:hover{background:var(--surface2)}
.dropdown-item.danger{color:var(--danger)}.dropdown-item.danger:hover{background:#fff5f5}

/* Пагинация */
.pagination{display:flex;align-items:center;gap:4px;padding:12px 14px;border-top:1px solid var(--border)}
.page-btn{min-width:28px;height:28px;display:flex;align-items:center;justify-content:center;border-radius:6px;font-size:12px;cursor:pointer;border:1.5px solid var(--border);background:none;color:var(--muted);transition:.1s}
.page-btn:hover{background:var(--surface2);color:var(--text)}
.page-btn.active{background:var(--accent);border-color:var(--accent);color:#fff}
.page-info{font-size:11px;color:var(--muted);margin-left:auto}

/* ═══════════════════════════════════════════════════════════
   Медиабиблиотека
   ═══════════════════════════════════════════════════════════ */
.media-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:10px}
.media-card{background:var(--surface);border:1.5px solid var(--border);border-radius:10px;overflow:hidden;position:relative;box-shadow:var(--shadow)}
.media-card img{width:100%;height:100px;object-fit:cover;display:block}
.media-card__info{padding:6px 8px}
.media-card__name{font-size:10px;color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.media-card__del{position:absolute;top:5px;right:5px;background:rgba(0,0,0,.5);border:none;border-radius:5px;width:22px;height:22px;display:flex;align-items:center;justify-content:center;cursor:pointer;opacity:0;transition:.12s;color:#fff;font-size:11px}
.media-card:hover .media-card__del{opacity:1}
.upload-zone{border:2px dashed var(--border);border-radius:var(--radius);padding:32px;text-align:center;cursor:pointer;transition:.15s;margin-bottom:18px;background:var(--surface)}
.upload-zone:hover,.upload-zone.drag{border-color:var(--accent);background:rgba(108,59,255,.03)}
.upload-zone p{color:var(--muted);font-size:12px;margin-top:6px}
#fileInput{display:none}

/* ═══════════════════════════════════════════════════════════
   Настройки
   ═══════════════════════════════════════════════════════════ */
.settings-card{background:var(--surface);border:1.5px solid var(--border);border-radius:var(--radius);padding:22px;margin-bottom:16px;box-shadow:var(--shadow)}
.settings-card h3{font-family:'Syne',sans-serif;font-size:15px;font-weight:700;margin-bottom:3px}
.settings-card .desc{font-size:12px;color:var(--muted);margin-bottom:18px}
.field{margin-bottom:13px}
.field label{display:block;font-size:11px;font-weight:500;color:var(--muted);margin-bottom:4px;letter-spacing:.03em}
.field input,.field select,.field textarea{width:100%;background:var(--surface2);border:1.5px solid var(--border);border-radius:8px;padding:8px 12px;font-size:13px;color:var(--text);outline:none;font-family:'Inter',sans-serif;transition:border-color .12s}
.field textarea{resize:vertical;min-height:72px;overflow:auto}
.field input:focus,.field select:focus,.field textarea:focus{border-color:var(--accent);background:#fff}
.toggle-row{display:flex;align-items:center;justify-content:space-between;padding:10px 0}
.toggle-row span{font-size:13px;font-weight:500}
.toggle-row small{font-size:11px;color:var(--muted);display:block}
.toggle{width:38px;height:22px;background:#ddd;border-radius:11px;position:relative;cursor:pointer;flex-shrink:0;transition:.2s}
.toggle.on{background:var(--accent)}
.toggle::after{content:'';position:absolute;top:3px;left:3px;width:16px;height:16px;background:#fff;border-radius:50%;transition:.2s;box-shadow:0 1px 3px rgba(0,0,0,.2)}
.toggle.on::after{transform:translateX(16px)}

/* ═══════════════════════════════════════════════════════════
   Модальные окна
   ═══════════════════════════════════════════════════════════ */
.modal{display:none;position:fixed;inset:0;z-index:500;align-items:center;justify-content:center;padding:16px}
.modal.open{display:flex}
.modal-overlay{position:absolute;inset:0;background:rgba(0,0,0,.3);backdrop-filter:blur(3px)}
.modal-box{position:relative;z-index:1;background:var(--surface);border:1.5px solid var(--border);border-radius:16px;padding:26px;width:100%;max-width:520px;max-height:92vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,.13)}
.modal-title{font-family:'Syne',sans-serif;font-size:16px;font-weight:700;margin-bottom:18px;display:flex;align-items:center;gap:10px}
.modal-actions{display:flex;gap:8px;justify-content:flex-end;margin-top:18px;padding-top:16px;border-top:1.5px solid var(--border)}

/* Ввод тегов */
.tags-simple-wrap{display:flex;flex-wrap:wrap;gap:5px;align-items:center;min-height:36px;margin-bottom:5px}
.tag-chip{display:inline-flex;align-items:center;gap:3px;padding:3px 9px;background:rgba(108,59,255,.1);border:1px solid rgba(108,59,255,.18);border-radius:20px;font-size:12px;font-weight:600;color:var(--accent)}
.tag-chip__del{cursor:pointer;font-size:12px;line-height:1;opacity:.55;transition:.1s}
.tag-chip__del:hover{opacity:1}
.tags-raw-input{border:1.5px solid var(--border);border-radius:8px;padding:7px 11px;font-size:13px;color:var(--text);font-family:'Inter',sans-serif;outline:none;background:var(--surface2);width:100%;transition:border-color .12s}
.tags-raw-input:focus{border-color:var(--accent);background:#fff}
/* Зона загрузки фото в модалке */
.image-upload-zone{border:2px dashed var(--border);border-radius:9px;padding:16px 12px;display:flex;flex-direction:column;align-items:center;gap:5px;cursor:pointer;transition:.15s;font-size:12px;color:var(--muted);text-align:center}
.image-upload-zone:hover{border-color:var(--accent);background:rgba(108,59,255,.03)}

/* ── Панель предпросмотра ── */
.preview-panel{
  position:fixed;top:0;right:0;bottom:0;width:min(600px,90vw);
  background:var(--surface);border-left:1.5px solid var(--border);
  z-index:600;display:flex;flex-direction:column;
  transform:translateX(100%);transition:transform .28s cubic-bezier(.4,0,.2,1);
  box-shadow:-8px 0 32px rgba(0,0,0,.1);
}
.preview-panel.open{transform:translateX(0)}
.preview-panel__header{
  padding:16px 20px;border-bottom:1.5px solid var(--border);
  display:flex;align-items:center;justify-content:space-between;gap:12px;flex-shrink:0;
}
.preview-panel__title{font-family:'Syne',sans-serif;font-size:15px;font-weight:700}
.preview-panel__hint{font-size:11px;color:var(--muted)}
.preview-panel__close{
  background:none;border:none;cursor:pointer;font-size:16px;
  color:var(--muted);padding:4px 6px;border-radius:5px;
}
.preview-panel__close:hover{background:var(--surface2);color:var(--text)}
.preview-panel__body{
  flex:1;overflow-y:auto;padding:28px 32px;
  font-size:14px;line-height:1.75;color:var(--text);
}
/* Стили контента в предпросмотре */
.preview-panel__body h1{font-size:24px;font-weight:700;margin-bottom:12px;line-height:1.25}
.preview-panel__body h2{font-size:20px;font-weight:700;margin:20px 0 10px}
.preview-panel__body h3{font-size:17px;font-weight:600;margin:16px 0 8px}
.preview-panel__body p{margin-bottom:12px}
.preview-panel__body ul,.preview-panel__body ol{padding-left:1.8em;margin-bottom:12px}
.preview-panel__body li{margin-bottom:3px}
.preview-panel__body a{color:var(--accent);text-decoration:underline}
.preview-panel__body img{max-width:100%;border-radius:8px;margin:8px 0}
.preview-panel__body strong{font-weight:700}
.preview-panel__body em{font-style:italic}
.preview-panel__cover{width:100%;aspect-ratio:16/7;object-fit:cover;border-radius:10px;margin-bottom:20px;display:block}
.preview-panel__tags{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px}
.preview-panel__tag{padding:2px 10px;border-radius:99px;font-size:11px;font-weight:600;background:rgba(108,59,255,.1);color:var(--accent)}
.preview-panel__meta{font-size:12px;color:var(--muted);margin-bottom:20px;padding-bottom:16px;border-bottom:1.5px solid var(--border)}
.preview-overlay{
  display:none;position:fixed;inset:0;background:rgba(0,0,0,.25);z-index:599;
  backdrop-filter:blur(2px);
}
.preview-overlay.open{display:block}
/* Toast-уведомление */
.toast{position:fixed;bottom:20px;right:20px;background:var(--surface);border:1.5px solid var(--border);border-radius:10px;padding:10px 16px;font-size:13px;box-shadow:0 6px 24px rgba(0,0,0,.1);z-index:1000;transform:translateY(12px);opacity:0;transition:.22s;pointer-events:none}
.toast.show{transform:translateY(0);opacity:1}
.toast.success{border-color:rgba(16,185,129,.35);color:#059669}
.toast.error{border-color:rgba(239,68,68,.3);color:var(--danger)}

/* ═══════════════════════════════════════════════════════════
   Адаптив
   ═══════════════════════════════════════════════════════════ */
@media(max-width:1100px){
  .stats-grid{grid-template-columns:repeat(2,1fr)}
  .dash-row{grid-template-columns:1fr}
}
@media(max-width:768px){
  /* На мобайле сайдбар скрыт и выезжает по кнопке */
  .sidebar{transform:translateX(-100%);width:var(--sb) !important}
  .sidebar.open{transform:translateX(0)}
  .sidebar.collapsed{width:var(--sb) !important}
  .sidebar.collapsed .sidebar__logo-text,.sidebar.collapsed .sidebar__label,.sidebar.collapsed .nav-label,.sidebar.collapsed .logout-label{opacity:1;max-width:200px}
  .sb-overlay.open{display:block}
  .sb-close{display:flex !important}
  .sb-toggle{display:none !important}
  .main{margin-left:0 !important}
  .topbar__hamburger{display:flex}
  .content{padding:14px}
  .stats-grid{gap:10px}
  .table-filters{flex-wrap:wrap}
  table th:nth-child(2),table td:nth-child(2){display:none}
  .modal-box{padding:18px}
}
@media(max-width:480px){
  .stats-grid{grid-template-columns:1fr 1fr}
  .stat-card__val{font-size:22px}
  table th:nth-child(3),table td:nth-child(3){display:none}
}
</style>
</head>
<body>

<!-- ── Оверлей для мобильного сайдбара ── -->
<div class="sb-overlay" id="sbOverlay" onclick="closeSidebar()"></div>

<!-- ══════════════════════════════════════════════════════════
     САЙДБАР
     ══════════════════════════════════════════════════════════ -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar__logo">
    <div class="sidebar__logo-text">CMS <span>Admin</span></div>
    <!-- Кнопка collapse на десктопе -->
    <button class="sb-toggle" id="sbToggle" onclick="toggleSidebarDesktop()" title="Свернуть/развернуть">
      <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
        <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
      </svg>
    </button>
    <!-- Кнопка закрытия на мобайле -->
    <button class="sb-close" id="sbClose" onclick="closeSidebar()">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
      </svg>
    </button>
  </div>

  <div class="sidebar__label">Навигация</div>
  <nav class="sidebar__nav">
    <?php
    // Массив пунктов меню: [id, svg-иконка, название]
    $navItems = [
      ['dashboard', '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',  'Дашборд'],
      ['articles',  '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>', 'Статьи'],

      ['settings',  '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>', 'Настройки'],
    ];
    foreach ($navItems as [$id, $svg, $label]):
    ?>
    <button
      class="nav-item <?= $currentPage === $id ? 'active' : '' ?>"
      onclick="goTo('<?= $id ?>')"
      title="<?= $label ?>">
      <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" width="16" height="16" style="flex-shrink:0;min-width:16px">
        <?= $svg ?>
      </svg>
      <span class="nav-label"><?= $label ?></span>
    </button>
    <?php endforeach; ?>
  </nav>

  <div class="sidebar__bottom">
    <a href="?logout=1" class="logout-btn" title="Выйти">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
        <polyline points="16 17 21 12 16 7"/>
        <line x1="21" y1="12" x2="9" y2="12"/>
      </svg>
      <span class="logout-label">Выйти</span>
    </a>
  </div>
</aside>

<!-- ══════════════════════════════════════════════════════════
     ОСНОВНОЙ КОНТЕНТ
     ══════════════════════════════════════════════════════════ -->
<main class="main" id="mainEl">
  <!-- Топбар -->
  <div class="topbar">
    <button class="topbar__hamburger" onclick="openSidebar()">
      <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
      </svg>
    </button>
    <div>
      <div class="topbar__title"><?= $currentMeta['title'] ?></div>
      <div class="topbar__sub"><?= $currentMeta['sub'] ?></div>
    </div>
  </div>

  <!-- Контент текущей страницы -->
  <div class="content" id="pageContent">
    <?php include __DIR__ . '/../../pages/' . $currentPage . '.php'; ?>
  </div>
</main>

<!-- ══════════════════════════════════════════════════════════
     МОДАЛЬНОЕ ОКНО: Создание / редактирование статьи
     ══════════════════════════════════════════════════════════ -->
<div class="modal" id="articleModal">
  <div class="modal-overlay" onclick="closeModal()"></div>
  <div class="modal-box">
    <div class="modal-title" id="modalTitle">Новая статья</div>
    <input type="hidden" id="articleId" value="">

    <div class="field">
      <label>Заголовок</label>
      <input type="text" id="articleTitle" placeholder="Введите заголовок...">
    </div>
    <div class="field">
      <label>Статус</label>
      <select id="articleStatus">
        <option value="draft">Черновик</option>
        <option value="published">Опубликовано</option>
      </select>
    </div>
    <div class="field">
      <label>Теги</label>
      <!-- Чипы тегов рендерятся сюда через JS -->
      <div class="tags-simple-wrap" id="tagsChipWrap"></div>
      <!-- Обычный input без обёртки-бордера -->
      <input class="tags-raw-input" id="tagsRawInput" placeholder="Введите тег и нажмите Enter...">
      <input type="hidden" id="articleTags" value="">
    </div>
    <!-- Slug — URL статьи на сайте. Генерируется автоматически из заголовка,
         но можно задать вручную. Итоговый URL: /articles/ваш-slug -->
    <div class="field">
      <label>URL (slug) <span style="font-weight:400;color:var(--muted)">— генерируется автоматически</span></label>
      <div style="display:flex;align-items:center;gap:8px">
        <span style="font-size:12px;color:var(--muted);white-space:nowrap">/articles/</span>
        <input type="text" id="articleSlug" placeholder="moya-statya" style="flex:1">
      </div>
    </div>

    <!-- SEO-настройки — раскрывающийся блок чтобы не загромождать форму -->
    <details class="seo-details">
      <summary>SEO-настройки <span style="font-size:11px;font-weight:400;color:var(--muted)">(необязательно)</span></summary>
      <div class="seo-details__body">
        <div class="field">
          <label>SEO Title <span style="font-weight:400;color:var(--muted)">— если пусто, используется заголовок</span></label>
          <input type="text" id="articleSeoTitle" placeholder="Заголовок для поисковиков (50-60 символов)">
          <div class="seo-counter" id="seoTitleCounter">0 / 60</div>
        </div>
        <div class="field">
          <label>Meta Description <span style="font-weight:400;color:var(--muted)">— если пусто, берётся начало текста</span></label>
          <textarea id="articleSeoDesc" rows="2" placeholder="Описание для поисковиков (120-160 символов)" style="resize:none"></textarea>
          <div class="seo-counter" id="seoDescCounter">0 / 160</div>
        </div>
      </div>
    </details>

    <div class="field">
      <label>Фото статьи</label>
      <!-- Превью текущего фото -->
      <div id="articleImagePreview" style="display:none;margin-bottom:8px;position:relative">
        <img id="articleImagePreviewImg" src="" alt=""
          style="width:100%;max-height:160px;object-fit:cover;border-radius:8px;border:1.5px solid var(--border)">
        <button type="button" onclick="removeArticleImage()"
          style="position:absolute;top:6px;right:6px;background:rgba(0,0,0,.55);border:none;border-radius:5px;color:#fff;width:24px;height:24px;cursor:pointer;font-size:13px;display:flex;align-items:center;justify-content:center">✕</button>
      </div>
      <!-- Зона загрузки -->
      <div id="articleImageUploadZone" class="image-upload-zone" onclick="document.getElementById('articleImageFile').click()">
        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" style="color:var(--muted)"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
        <span>Нажмите чтобы загрузить фото</span>
        <span style="font-size:10px;color:var(--muted)">JPG, PNG, WebP · до 5 МБ</span>
      </div>
      <input type="file" id="articleImageFile" accept="image/*" style="display:none">
      <input type="hidden" id="articleImageFilename" value="">
    </div>
    <div class="field">
      <label>Содержание</label>
      <textarea id="articleBody" rows="7" placeholder="Текст статьи..."></textarea>
    </div>

    <div class="modal-actions">
      <button class="btn btn-ghost" onclick="closeModal()">Отмена</button>
      <button class="btn btn-primary" onclick="saveArticle()">Сохранить</button>
    </div>
  </div>
</div>

<!-- ══════════════════════════════════════════════════════════
     МОДАЛЬНОЕ ОКНО: Подтверждение удаления
     ══════════════════════════════════════════════════════════ -->
<div class="modal" id="confirmModal">
  <div class="modal-overlay" onclick="closeConfirm()"></div>
  <div class="modal-box" style="max-width:400px">
    <div class="modal-title">
      <span style="width:34px;height:34px;background:#fff5f5;border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0">
        <svg width="16" height="16" fill="none" stroke="#ef4444" stroke-width="2.2" viewBox="0 0 24 24">
          <polyline points="3 6 5 6 21 6"/>
          <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
          <path d="M10 11v6"/><path d="M14 11v6"/>
          <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
        </svg>
      </span>
      Удалить статью?
    </div>
    <p style="font-size:13px;color:var(--muted);margin-bottom:6px">Вы собираетесь удалить:</p>
    <p id="confirmDeleteTitle" style="font-size:13px;font-weight:600;color:var(--text);padding:10px 12px;background:var(--surface2);border-radius:8px;border:1.5px solid var(--border)"></p>
    <p style="font-size:12px;color:var(--muted);margin-top:10px">Это действие необратимо.</p>
    <div class="modal-actions">
      <button class="btn btn-ghost" onclick="closeConfirm()">Отмена</button>
      <button class="btn btn-danger" onclick="doDelete()">Удалить</button>
    </div>
  </div>
</div>

<!-- Toast-уведомление -->
<div class="toast" id="toast"></div>

<!-- ══════════════════════════════════════════════════════════
     JAVASCRIPT
     ══════════════════════════════════════════════════════════ -->
<script>
// Данные для чартов (передаём из PHP)
const activityData = <?= json_encode($activityData) ?>;
const tagStats     = <?= json_encode($tagStats) ?>;

// Мета страниц для переключения без перезагрузки
const PAGE_META = {
  dashboard: { title:'Дашборд',     sub:'Обзор вашего контента' },
  articles:  { title:'Статьи',      sub:'Управление контентом' },
  // Медиа удалён из навигации
  settings:  { title:'Настройки',   sub:'Параметры сайта' },
};

// ── Сайдбар: десктоп collapse ────────────────────────────
let sbCollapsed = localStorage.getItem('sb_collapsed') === '1';

function applySidebarState() {
  const sb   = document.getElementById('sidebar');
  const main = document.getElementById('mainEl');
  sb.classList.toggle('collapsed', sbCollapsed);
  main.classList.toggle('sb-collapsed', sbCollapsed);
}

function toggleSidebarDesktop() {
  sbCollapsed = !sbCollapsed;
  localStorage.setItem('sb_collapsed', sbCollapsed ? '1' : '0');
  applySidebarState();
}

// ── Сайдбар: мобайл overlay ──────────────────────────────
function openSidebar() {
  document.getElementById('sidebar').classList.add('open');
  document.getElementById('sbOverlay').classList.add('open');
}
function closeSidebar() {
  document.getElementById('sidebar').classList.remove('open');
  document.getElementById('sbOverlay').classList.remove('open');
}

// ── Навигация между страницами (без перезагрузки) ────────
function goTo(name) {
  // Меняем URL без перезагрузки
  history.pushState({}, '', name === 'dashboard' ? '/admin/' : '?page=' + name);
  // Перезагружаем страницу — PHP отрендерит нужный page
  location.href = name === 'dashboard' ? '/admin/' : '?page=' + name;
}

// ── Dropdown меню (···) ──────────────────────────────────
function toggleDropdown(e, btn) {
  e.stopPropagation();
  const menu   = btn.nextElementSibling;
  const isOpen = menu.classList.contains('open');
  document.querySelectorAll('.dropdown-menu.open').forEach(m => m.classList.remove('open'));
  if (!isOpen) menu.classList.add('open');
}

// ── Dropdown фильтр по тегам ─────────────────────────────
function toggleTagDropdown(e) {
  e.stopPropagation();
  document.getElementById('tagDropdownMenu').classList.toggle('open');
}
function filterByTag(tag) {
  const q   = document.querySelector('.search-input')?.value || '';
  const url = '?page=articles'
    + (q   ? '&q='   + encodeURIComponent(q)   : '')
    + (tag ? '&tag=' + encodeURIComponent(tag) : '');
  location.href = url;
}

// Закрываем все открытые dropdown при клике снаружи
document.addEventListener('click', () => {
  document.querySelectorAll('.dropdown-menu.open, .tag-dropdown-menu.open')
    .forEach(m => m.classList.remove('open'));
});

// ── Графики (Chart.js) ───────────────────────────────────
let chartsInited = false;
function initCharts() {
  if (chartsInited) return;
  chartsInited = true;

  // Бар-чарт: активность по дням
  const actCtx = document.getElementById('activityChart');
  if (actCtx) {
    new Chart(actCtx, {
      type: 'bar',
      data: {
        labels: activityData.map(d => {
          const dt = new Date(d.date);
          return dt.toLocaleDateString('ru-RU', { day:'numeric', month:'short' });
        }),
        datasets: [{
          data: activityData.map(d => d.count),
          backgroundColor: 'rgba(108,59,255,.14)',
          borderColor: '#6c3bff',
          borderWidth: 2,
          borderRadius: 6,
          borderSkipped: false,
        }]
      },
      options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          x: { grid: { display:false }, ticks: { color:'#9090a8', font:{ size:10, family:'Inter' } } },
          y: { grid: { color:'rgba(0,0,0,.04)' }, ticks: { color:'#9090a8', font:{ size:10, family:'Inter' }, stepSize:1 }, beginAtZero: true }
        }
      }
    });
  }

  // Donut-чарт: статьи по тегам
  const tagCtx = document.getElementById('tagChart');
  if (tagCtx && Object.keys(tagStats).length) {
    const colors = ['#6c3bff','#3b82f6','#10b981','#f59e0b','#ef4444','#8b5cf6','#06b6d4','#84cc16'];
    new Chart(tagCtx, {
      type: 'doughnut',
      data: {
        labels: Object.keys(tagStats),
        datasets: [{
          data: Object.values(tagStats),
          backgroundColor: colors.slice(0, Object.keys(tagStats).length),
          borderWidth: 2,
          borderColor: '#fff'
        }]
      },
      options: {
        responsive: true, maintainAspectRatio: false, cutout: '60%',
        plugins: {
          legend: {
            position: 'right',
            labels: { color:'#16162a', font:{ size:11, family:'Inter' }, boxWidth:11, padding:10 }
          }
        }
      }
    });
  }
}

// ── Модалка: создание статьи ─────────────────────────────
function openNewArticle() {
  document.getElementById('modalTitle').textContent   = 'Новая статья';
  document.getElementById('articleId').value          = '';
  document.getElementById('articleTitle').value       = '';
  document.getElementById('articleSlug').value        = '';
  document.getElementById('articleStatus').value      = 'draft';
  document.getElementById('articleBody').value        = '';
  document.getElementById('articleTags').value        = '';
  document.getElementById('articleSeoTitle').value    = '';
  document.getElementById('articleSeoDesc').value     = '';
  document.getElementById('tagsChipWrap').innerHTML   = '';
  updateSeoCounters();
  setArticleImage('', '');
  document.getElementById('articleModal').classList.add('open');
  // Инициализируем TinyMCE после открытия модалки (элемент должен быть видим)
  setTimeout(() => {
    initTinyMCE();
    // Очищаем содержимое редактора
    if (typeof tinymce !== 'undefined' && tinymce.get('articleBody')) {
      tinymce.get('articleBody').setContent('');
    }
  }, 100);
}

// ── Модалка: редактирование (загружает body через AJAX) ──
function editArticleFromBtn(btn) {
  editArticle(btn.dataset.id, btn.dataset.title, btn.dataset.status, btn.dataset.tags, btn.dataset.image || '');
}

async function editArticle(id, title, status, tags, image) {
  document.getElementById('modalTitle').textContent  = 'Редактировать статью';
  document.getElementById('articleId').value         = id;
  document.getElementById('articleTitle').value      = title;
  document.getElementById('articleStatus').value     = status;
  document.getElementById('articleBody').value       = '…';
  document.getElementById('tagsChipWrap').innerHTML  = '';
  document.getElementById('articleTags').value       = '';
  if (tags) tags.split(',').map(t => t.trim()).filter(Boolean).forEach(addTagChip);
  setArticleImage(image || '', image ? '/uploads/' + image : '');
  document.getElementById('articleModal').classList.add('open');
  setTimeout(() => initTinyMCE(), 100);

  // Загружаем тело статьи (body может быть длинным — не кладём в data-атрибут)
  try {
    const fd = new FormData();
    fd.append('action', 'get_article');
    fd.append('id', id);
    const r = await fetch('', { method:'POST', body:fd });
    const d = await r.json();
    const bodyContent = (d && !d.error) ? (d.body || '') : '';
    document.getElementById('articleBody').value = bodyContent;
    // Если TinyMCE уже инициализирован — обновляем его содержимое
    if (typeof tinymce !== 'undefined' && tinymce.get('articleBody')) {
      tinymce.get('articleBody').setContent(bodyContent);
    }
    // Обновляем фото из ответа сервера (актуальнее чем data-атрибут)
    if (d && d.image) setArticleImage(d.image, '/uploads/' + d.image);
    // Заполняем slug и SEO-поля из ответа сервера
    document.getElementById('articleSlug').value     = d.slug            || '';
    document.getElementById('articleSeoTitle').value = d.seo_title       || '';
    document.getElementById('articleSeoDesc').value  = d.seo_description || '';
    updateSeoCounters();
  } catch(e) {
    document.getElementById('articleBody').value = '';
  }
}

function closeModal() {
  // Синхронизируем TinyMCE → textarea перед закрытием
  if (typeof tinymce !== 'undefined' && tinymce.get('articleBody')) {
    tinymce.get('articleBody').save();
  }
  document.getElementById('articleModal').classList.remove('open');
  // Небольшая задержка чтобы анимация закрытия успела отработать
  setTimeout(destroyTinyMCE, 300);
}

// ── Теги: ввод с Enter и чипы ────────────────────────────
function getTagsArr() {
  return Array.from(document.querySelectorAll('#tagsChipWrap .tag-chip'))
              .map(c => c.dataset.tag);
}
function addTagChip(tag) {
  tag = tag.trim();
  if (!tag || getTagsArr().includes(tag)) return;
  const chip = document.createElement('div');
  chip.className   = 'tag-chip';
  chip.dataset.tag = tag;
  chip.innerHTML   = `${tag}<span class="tag-chip__del" onclick="this.parentNode.remove();updateTagsHidden()">×</span>`;
  document.getElementById('tagsChipWrap').appendChild(chip);
  updateTagsHidden();
}
function updateTagsHidden() {
  document.getElementById('articleTags').value = getTagsArr().join(',');
}

document.addEventListener('DOMContentLoaded', () => {
  // Инициализируем состояние сайдбара
  applySidebarState();

  // Показываем чарты если открыт дашборд
  if (document.getElementById('activityChart')) initCharts();

  const inp = document.getElementById('tagsRawInput');
  if (!inp) return;
  inp.addEventListener('keydown', e => {
    if (e.key === 'Enter' || e.key === ',') {
      e.preventDefault();
      addTagChip(inp.value.replace(',', ''));
      inp.value = '';
    } else if (e.key === 'Backspace' && !inp.value) {
      const chips = document.querySelectorAll('#tagsChipWrap .tag-chip');
      if (chips.length) { chips[chips.length - 1].remove(); updateTagsHidden(); }
    }
  });
  inp.addEventListener('blur', () => {
    if (inp.value.trim()) { addTagChip(inp.value); inp.value = ''; }
  });
});

// ── Сохранение статьи ────────────────────────────────────
async function saveArticle() {
  const id    = document.getElementById('articleId').value;
  const title = document.getElementById('articleTitle').value.trim();
  if (!title) { showToast('Введите заголовок', 'error'); return; }

  const fd = new FormData();
  fd.append('action',  'save_article');
  if (id) fd.append('id', id);
  fd.append('title',  title);
  fd.append('status', document.getElementById('articleStatus').value);
  // Берём содержимое из TinyMCE если он инициализирован, иначе из textarea
  const bodyVal = (typeof tinymce !== 'undefined' && tinymce.get('articleBody'))
    ? tinymce.get('articleBody').getContent()
    : document.getElementById('articleBody').value;
  fd.append('body', bodyVal);
  fd.append('tags',   document.getElementById('articleTags').value);
  fd.append('image',           document.getElementById('articleImageFilename').value);
  fd.append('slug',            document.getElementById('articleSlug').value.trim());
  fd.append('seo_title',       document.getElementById('articleSeoTitle').value.trim());
  fd.append('seo_description', document.getElementById('articleSeoDesc').value.trim());

  const r = await fetch('', { method:'POST', body:fd });
  const d = await r.json();
  if (d.ok) { showToast('Сохранено!'); closeModal(); setTimeout(() => location.reload(), 700); }
}

// ── Управление фото статьи ───────────────────────────────
function setArticleImage(filename, url) {
  const preview = document.getElementById('articleImagePreview');
  const img     = document.getElementById('articleImagePreviewImg');
  const zone    = document.getElementById('articleImageUploadZone');
  const hidden  = document.getElementById('articleImageFilename');
  hidden.value  = filename || '';
  if (filename && url) {
    img.src          = url;
    preview.style.display = 'block';
    zone.style.display    = 'none';
  } else {
    preview.style.display = 'none';
    zone.style.display    = 'flex';
  }
}
function removeArticleImage() {
  setArticleImage('', '');
  document.getElementById('articleImageFile').value = '';
}

// Загрузка фото на сервер сразу при выборе файла
document.addEventListener('DOMContentLoaded', () => {
  const fileInp = document.getElementById('articleImageFile');
  if (!fileInp) return;
  fileInp.addEventListener('change', async () => {
    if (!fileInp.files[0]) return;
    const fd = new FormData();
    fd.append('action', 'upload_article_image');
    fd.append('file',   fileInp.files[0]);
    const r = await fetch('', { method:'POST', body:fd });
    const d = await r.json();
    if (d.ok) {
      setArticleImage(d.filename, d.url);
      showToast('Фото загружено!');
    } else {
      showToast('Ошибка загрузки фото', 'error');
    }
  });
});

// ── Быстрая публикация черновика ─────────────────────────
async function publishArticle(btn) {
  const id = btn.dataset.id;
  const fd = new FormData();
  fd.append('action', 'publish_article');
  fd.append('id', id);
  const r = await fetch('', { method:'POST', body:fd });
  const d = await r.json();
  if (d.ok) { showToast('Опубликовано!'); setTimeout(() => location.reload(), 600); }
}

// ── Удаление статьи (через модалку-подтверждение) ────────
let _deleteId = null;
function confirmDelete(btn) {
  _deleteId = btn.dataset.id;
  document.getElementById('confirmDeleteTitle').textContent = btn.dataset.title;
  document.getElementById('confirmModal').classList.add('open');
}
function closeConfirm() {
  _deleteId = null;
  document.getElementById('confirmModal').classList.remove('open');
}
async function doDelete() {
  if (!_deleteId) return;
  const fd = new FormData();
  fd.append('action', 'delete_article');
  fd.append('id', _deleteId);
  const r = await fetch('', { method:'POST', body:fd });
  const d = await r.json();
  closeConfirm();
  if (d.ok) { showToast('Удалено!'); setTimeout(() => location.reload(), 700); }
}

// ── TinyMCE — визуальный редактор ───────────────────────────────────────
// Инициализируется при открытии модалки (элемент должен быть видим).
// Уничтожается при закрытии чтобы не конфликтовал при повторном открытии.
function initTinyMCE() {
  if (typeof tinymce === 'undefined') return;
  if (tinymce.get('articleBody')) return; // уже инициализирован

  tinymce.init({
    selector:     '#articleBody',
    language:     'ru',
    language_url: 'https://cdn.jsdelivr.net/npm/tinymce-i18n@23.10.9/langs6/ru.js',
    height:       300,
    menubar:      false,
    branding:     false,
    resize:       true,
    skin:         'oxide',
    plugins: ['lists','link','image','code','table','wordcount','autolink'],
    toolbar:
      'undo redo | bold italic underline | bullist numlist | ' +
      'link image | table | code | removeformat',
    // Синхронизируем редактор с textarea при каждом изменении
    setup(editor) {
      editor.on('change input', () => editor.save());
    },
    // Загрузка картинок прямо в редактор через наш upload endpoint
    images_upload_handler: async (blobInfo) => {
      const fd = new FormData();
      fd.append('action', 'upload_article_image');
      fd.append('file', blobInfo.blob(), blobInfo.filename());
      const r = await fetch('', { method: 'POST', body: fd });
      const d = await r.json();
      if (d.ok) return d.url;
      throw new Error('Upload failed');
    },
    file_picker_types: 'image',
  });
}

function destroyTinyMCE() {
  if (typeof tinymce !== 'undefined' && tinymce.get('articleBody')) {
    tinymce.get('articleBody').remove();
  }
}


// ── Загрузка медиафайлов ─────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  const fi = document.getElementById('fileInput');
  if (!fi) return;
  const uz = document.getElementById('uploadZone');
  fi.addEventListener('change', () => uploadFiles(fi.files));
  uz.addEventListener('dragover',  e => { e.preventDefault(); uz.classList.add('drag'); });
  uz.addEventListener('dragleave', ()  => uz.classList.remove('drag'));
  uz.addEventListener('drop',      e  => { e.preventDefault(); uz.classList.remove('drag'); uploadFiles(e.dataTransfer.files); });
});

async function uploadFiles(files) {
  for (const file of files) {
    const fd = new FormData();
    fd.append('action', 'upload_media');
    fd.append('file', file);
    const r = await fetch('', { method:'POST', body:fd });
    const d = await r.json();
    if (d.ok) { showToast('Загружено!'); setTimeout(() => location.reload(), 700); }
  }
}

async function deleteMedia(id) {
  const fd = new FormData();
  fd.append('action', 'delete_media');
  fd.append('id', id);
  const r = await fetch('', { method:'POST', body:fd });
  const d = await r.json();
  if (d.ok) { document.getElementById('media-' + id)?.remove(); showToast('Удалено!'); }
}

// ── Настройки: TG-бот ────────────────────────────────────
const _toggleStates = {
  tg_notify_new_article: '<?= $settingsData['tg_notify_new_article'] ?? '0' ?>',
  tg_notify_callback:    '<?= $settingsData['tg_notify_callback']    ?? '0' ?>',
};
function toggleSetting(el, key) {
  _toggleStates[key] = el.classList.toggle('on') ? '1' : '0';
}
// ── Очистить кэш ─────────────────────────────────────────
// В Astro SSR кэша на сервере нет (каждый запрос рендерится свежо).
// Эта кнопка очищает кэш браузера (service worker + bfcache) —
// актуально после деплоя новой версии или при проблемах с отображением.
async function clearCache() {
  const btn = document.getElementById('clearCacheBtn');
  if (btn) { btn.textContent = 'Очищаю...'; btn.disabled = true; }

  try {
    let cleared = 0;
    // Очищаем все Service Worker кэши
    if ('caches' in window) {
      const keys = await caches.keys();
      await Promise.all(keys.map(k => caches.delete(k)));
      cleared += keys.length;
    }
    // Очищаем sessionStorage
    sessionStorage.clear();

    // Показываем что именно очистилось
    if (cleared > 0) {
      showToast('✓ Кэш очищен (' + cleared + ' кэш' + (cleared > 1 ? 'а' : '') + ')');
    } else {
      showToast('✓ Кэш уже был пуст — всё чисто');
    }
  } catch(e) {
    showToast('Не удалось очистить кэш: ' + (e.message || e), 'error');
  } finally {
    if (btn) { btn.textContent = '🗑 Очистить кэш браузера'; btn.disabled = false; }
  }
}

async function saveSettings() {
  const fd = new FormData();
  fd.append('action',   'save_settings');
  fd.append('tg_token',              document.getElementById('tg_token').value.trim());
  fd.append('tg_chat_id',            document.getElementById('tg_chat_id').value.trim());
  fd.append('tg_notify_new_article', _toggleStates['tg_notify_new_article']);
  fd.append('tg_notify_callback',    _toggleStates['tg_notify_callback']);
  const r = await fetch('', { method:'POST', body:fd });
  const d = await r.json();
  if (d.ok) showToast('Настройки сохранены!');
}
async function testTgBot() {
  const token  = document.getElementById('tg_token').value.trim();
  const chatId = document.getElementById('tg_chat_id').value.trim();
  if (!token || !chatId) { showToast('Заполните токен и Chat ID', 'error'); return; }
  try {
    const r = await fetch(`https://api.telegram.org/bot${token}/sendMessage`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ chat_id: chatId, text: '✅ CMS Admin: соединение установлено!' })
    });
    const d = await r.json();
    d.ok ? showToast('Тест прошёл! Проверьте бот.') : showToast('Ошибка: ' + d.description, 'error');
  } catch(e) {
    showToast('Сетевая ошибка', 'error');
  }
}

// ── SEO счётчики символов ────────────────────────────────
function updateSeoCounters() {
  const titleEl = document.getElementById('articleSeoTitle');
  const descEl  = document.getElementById('articleSeoDesc');
  if (!titleEl) return;

  const updateCounter = (input, counterId, max) => {
    const len = input.value.length;
    const el  = document.getElementById(counterId);
    if (!el) return;
    el.textContent = len + ' / ' + max;
    el.className = 'seo-counter' + (len > max ? ' over' : len > max * 0.9 ? ' warn' : '');
  };

  updateCounter(titleEl, 'seoTitleCounter', 60);
  updateCounter(descEl,  'seoDescCounter',  160);
}

document.addEventListener('DOMContentLoaded', () => {
  const titleEl = document.getElementById('articleSeoTitle');
  const descEl  = document.getElementById('articleSeoDesc');
  if (titleEl) titleEl.addEventListener('input', updateSeoCounters);
  if (descEl)  descEl.addEventListener('input', updateSeoCounters);
});

// ── Предпросмотр статьи ──────────────────────────────────
function togglePreview() {
  const panel   = document.getElementById('previewPanel');
  const overlay = document.getElementById('previewOverlay');
  const isOpen  = panel.classList.contains('open');

  if (isOpen) {
    panel.classList.remove('open');
    overlay.classList.remove('open');
    return;
  }

  // Собираем данные из формы
  const title = document.getElementById('articleTitle').value || '(без заголовка)';
  const tags  = document.getElementById('articleTags').value;
  const img   = document.getElementById('articleImageFilename').value;

  // Берём HTML из TinyMCE или textarea
  const body = (typeof tinymce !== 'undefined' && tinymce.get('articleBody'))
    ? tinymce.get('articleBody').getContent()
    : document.getElementById('articleBody').value.replace(/\n/g, '<br>');

  // Теги
  const tagsHtml = tags
    ? tags.split(',').map(t => t.trim()).filter(Boolean)
        .map(t => `<span class="preview-panel__tag">${t}</span>`).join('')
    : '';

  // Обложка
  const coverHtml = img
    ? `<img class="preview-panel__cover" src="/uploads/${img}" alt="">`
    : '';

  // Дата
  const dateStr = new Date().toLocaleDateString('ru-RU', { day:'numeric', month:'long', year:'numeric' });

  document.getElementById('previewBody').innerHTML = `
    ${tagsHtml ? `<div class="preview-panel__tags">${tagsHtml}</div>` : ''}
    ${coverHtml}
    <h1>${title}</h1>
    <div class="preview-panel__meta">${dateStr}</div>
    <div>${body || '<p style="color:var(--muted)">Текст статьи пока не добавлен</p>'}</div>
  `;

  panel.classList.add('open');
  overlay.classList.add('open');
}

// ── Toast-уведомления ────────────────────────────────────
function showToast(msg, type = 'success') {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.className   = 'toast show ' + type;
  setTimeout(() => t.className = 'toast', 2600);
}
</script>
</body>
</html>
