<?php
/**
 * ─────────────────────────────────────────────
 * pages/dashboard.php — Дашборд
 * ─────────────────────────────────────────────
 * Показывает: статистику, графики активности и
 * по тегам, ленту последних публикаций, календарь.
 *
 * Использует переменные из data.php:
 *   $stats, $activityData, $tagStats,
 *   $recentArticles, $calArticles,
 *   $calMonth, $calYear, $calDays, $calFirstDow,
 *   $monthNames, $dowNames, $prevMonth/$Year, $nextMonth/$Year
 * ─────────────────────────────────────────────
 */
?>

<!-- ── Карточки со статистикой ── -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-card__icon" style="background:rgba(108,59,255,.1)">
      <svg width="16" height="16" fill="none" stroke="#6c3bff" stroke-width="2" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
    </div>
    <div class="stat-card__val"><?= $stats['articles'] ?></div>
    <div class="stat-card__label">Всего статей</div>
  </div>
  <div class="stat-card">
    <div class="stat-card__icon" style="background:rgba(16,185,129,.1)">
      <svg width="16" height="16" fill="none" stroke="#10b981" stroke-width="2" viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
    </div>
    <div class="stat-card__val"><?= $stats['published'] ?></div>
    <div class="stat-card__label">Опубликовано</div>
  </div>
  <div class="stat-card">
    <div class="stat-card__icon" style="background:rgba(245,158,11,.1)">
      <svg width="16" height="16" fill="none" stroke="#f59e0b" stroke-width="2" viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
    </div>
    <div class="stat-card__val"><?= $stats['drafts'] ?></div>
    <div class="stat-card__label">Черновики</div>
  </div>
  <div class="stat-card">
    <div class="stat-card__icon" style="background:rgba(59,130,246,.1)">
      <svg width="16" height="16" fill="none" stroke="#3b82f6" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
    </div>
    <div class="stat-card__val"><?= $stats['media'] ?></div>
    <div class="stat-card__label">Медиафайлов</div>
  </div>
</div>

<!-- ── Основная сетка: графики слева, лента + календарь справа ── -->
<div class="dash-row">

  <!-- Левая колонка: графики -->
  <div>
    <!-- Бар-чарт активности -->
    <div class="chart-card">
      <div class="chart-card__title">Активность за 7 дней</div>
      <div class="chart-wrap"><canvas id="activityChart"></canvas></div>
    </div>

    <!-- Donut-чарт по тегам (показываем только если есть теги) -->
    <?php if (!empty($tagStats)): ?>
    <div class="chart-card">
      <div class="chart-card__title">Статьи по тегам</div>
      <div class="chart-wrap" style="height:190px"><canvas id="tagChart"></canvas></div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Правая колонка: лента + календарь -->
  <div style="display:flex;flex-direction:column;gap:18px">

    <!-- Лента последних публикаций -->
    <div class="aside-feed">
      <div class="aside-header"><div class="aside-title">Последние публикации</div></div>

      <?php if (empty($recentArticles)): ?>
        <div class="aside-empty">Статей пока нет</div>
      <?php else:
        $prevDay = '';
        foreach ($recentArticles as $a):
          $dt   = new DateTime($a['created_at']);
          $now  = new DateTime();
          $diff = $now->diff($dt);
          if ($diff->days == 0)     $dayLabel = 'Сегодня';
          elseif ($diff->days == 1) $dayLabel = 'Вчера';
          else                       $dayLabel = $dt->format('d M Y');
          $timeStr = $dt->format('H:i');

          if ($dayLabel !== $prevDay):
            $prevDay = $dayLabel;
      ?>
          <div class="aside-date-group"><?= $dayLabel ?></div>
      <?php endif; ?>
          <div class="aside-item">
            <div class="aside-left-bar <?= $a['status'] ?>"></div>
            <div class="aside-time"><?= $timeStr ?></div>
            <div class="aside-info">
              <div class="aside-name"><?= htmlspecialchars(mb_substr($a['title'], 0, 40)) ?><?= mb_strlen($a['title']) > 40 ? '…' : '' ?></div>
              <div class="aside-status <?= $a['status'] ?>"><?= $a['status'] === 'published' ? 'Опубликовано' : 'Черновик' ?></div>
            </div>
          </div>
      <?php endforeach; endif; ?>
    </div>

    <!-- Мини-календарь -->
    <div class="cal-card">
      <div class="cal-header">
        <div class="cal-title"><?= $monthNames[$calMonth] ?> <?= $calYear ?></div>
        <div class="cal-nav">
          <a href="?page=dashboard&cm=<?= $prevMonth ?>&cy=<?= $prevYear ?>">‹</a>
          <a href="?page=dashboard&cm=<?= $nextMonth ?>&cy=<?= $nextYear ?>">›</a>
        </div>
      </div>
      <div class="cal-grid">
        <?php foreach ($dowNames as $d): ?>
          <div class="cal-dow"><?= $d ?></div>
        <?php endforeach; ?>

        <?php
          // Пустые ячейки в начале (до первого дня месяца)
          for ($e = 1; $e < $calFirstDow; $e++) echo '<div class="cal-day empty"></div>';

          $today = date('Y-m-d');
          for ($day = 1; $day <= $calDays; $day++):
            $dateStr = sprintf('%04d-%02d-%02d', $calYear, $calMonth, $day);
            $isToday = ($dateStr === $today);
            $hasArts = isset($calArticles[$dateStr]);
            $cls     = 'cal-day' . ($isToday ? ' today' : '') . ($hasArts ? ' has-articles' : '');
            $count   = $hasArts ? count($calArticles[$dateStr]) . ' стат.' : '';
        ?>
          <div class="<?= $cls ?>" title="<?= $count ?>">
            <div class="cal-day-num"><?= $day ?></div>
            <?php if ($hasArts): ?><div class="cal-dot"></div><?php endif; ?>
          </div>
        <?php endfor; ?>

        <?php
          // Пустые ячейки в конце (до полной строки)
          $total = $calFirstDow - 1 + $calDays;
          $trail = (7 - ($total % 7)) % 7;
          for ($e = 0; $e < $trail; $e++) echo '<div class="cal-day empty"></div>';
        ?>
      </div>
    </div>

  </div>
</div>
