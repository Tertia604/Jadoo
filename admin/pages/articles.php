<?php
/**
 * pages/articles.php — Список статей
 * Таблица с поиском, фильтром по тегу и пагинацией.
 */
?>

<div class="section-header">
  <div>
    <div class="section-title">Статьи</div>
    <div class="section-sub">
      <?= $totalArticles ?> <?= $totalArticles == 1 ? 'статья' : ($totalArticles < 5 ? 'статьи' : 'статей') ?>
    </div>
  </div>
  <button class="btn btn-primary btn-sm" onclick="openNewArticle()">+ Новая статья</button>
</div>

<div class="table-wrap">

  <div class="table-filters">
    <form method="GET" style="display:contents">
      <input type="hidden" name="page" value="articles">
      <input class="search-input" type="text" name="q" placeholder="Поиск..." value="<?= htmlspecialchars($search) ?>">
    </form>

    <?php if (!empty($allTagsList)): ?>
    <div class="tag-dropdown" id="tagDropdownWrap">
      <button class="tag-dropdown-btn <?= $filterTag ? 'has-filter' : '' ?>" onclick="toggleTagDropdown(event)" type="button">
        <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
        <?= $filterTag ? '#' . htmlspecialchars($filterTag) : 'Теги' ?>
        <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
      </button>
      <div class="tag-dropdown-menu" id="tagDropdownMenu">
        <div class="tag-dropdown-item <?= !$filterTag ? 'active' : '' ?>" onclick="filterByTag('')">Все статьи</div>
        <?php foreach ($allTagsList as $t): ?>
        <div class="tag-dropdown-item <?= $filterTag === $t ? 'active' : '' ?>" onclick="filterByTag('<?= htmlspecialchars(addslashes($t)) ?>')">
          #<?= htmlspecialchars($t) ?><span class="tag-count"><?= $tagStats[$t] ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <table>
    <thead>
      <tr>
        <th style="width:48px"></th><!-- фото -->
        <th>Заголовок</th>
        <th>Теги</th>
        <th>Статус</th>
        <th>Дата</th>
        <th style="width:130px"></th><!-- действия -->
      </tr>
    </thead>
    <tbody>
    <?php if (empty($articles)): ?>
      <tr><td colspan="6" style="text-align:center;padding:36px;color:var(--muted)">Статей не найдено</td></tr>
    <?php else: foreach ($articles as $a):
      $tagsArr = $a['tags'] ? array_filter(array_map('trim', explode(',', $a['tags']))) : [];
    ?>
      <tr>
        <!-- Миниатюра фото -->
        <td>
          <?php if (!empty($a['image'])): ?>
            <img src="/uploads/<?= htmlspecialchars($a['image']) ?>"
                 style="width:40px;height:40px;object-fit:cover;border-radius:6px;border:1px solid var(--border)">
          <?php else: ?>
            <div style="width:40px;height:40px;border-radius:6px;background:var(--surface2);border:1px solid var(--border);display:flex;align-items:center;justify-content:center">
              <svg width="14" height="14" fill="none" stroke="var(--muted)" stroke-width="1.5" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
            </div>
          <?php endif; ?>
        </td>
        <td><div class="article-title"><?= htmlspecialchars($a['title']) ?></div></td>
        <td>
          <?php if ($tagsArr): ?>
            <div class="tags-list">
              <?php foreach (array_slice($tagsArr, 0, 3) as $tg): ?><span class="tag-pill"><?= htmlspecialchars($tg) ?></span><?php endforeach; ?>
              <?php if (count($tagsArr) > 3): ?><span class="tag-pill">+<?= count($tagsArr) - 3 ?></span><?php endif; ?>
            </div>
          <?php else: ?><span style="color:var(--muted);font-size:11px">—</span><?php endif; ?>
        </td>
        <td>
          <span class="badge <?= $a['status'] === 'published' ? 'badge-published' : 'badge-draft' ?>">
            <?= $a['status'] === 'published' ? 'Опубликовано' : 'Черновик' ?>
          </span>
        </td>
        <td style="color:var(--muted)"><?= date('d.m.Y', strtotime($a['created_at'])) ?></td>
        <td>
          <!-- Прямые кнопки вместо dropdown -->
          <div class="row-actions">
            <button class="row-btn row-btn--edit"
              data-id="<?= $a['id'] ?>"
              data-title="<?= htmlspecialchars($a['title'], ENT_QUOTES) ?>"
              data-status="<?= $a['status'] ?>"
              data-tags="<?= htmlspecialchars($a['tags'] ?? '', ENT_QUOTES) ?>"
              data-image="<?= htmlspecialchars($a['image'] ?? '', ENT_QUOTES) ?>"
              onclick="editArticleFromBtn(this)">
              <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
              Редактировать
            </button>
            <?php if ($a['status'] === 'draft'): ?>
            <button class="row-btn row-btn--publish"
              data-id="<?= $a['id'] ?>"
              onclick="publishArticle(this)">
              <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
              Опубликовать
            </button>
            <?php endif; ?>
            <button class="row-btn row-btn--delete"
              data-id="<?= $a['id'] ?>"
              data-title="<?= htmlspecialchars($a['title'], ENT_QUOTES) ?>"
              onclick="confirmDelete(this)">
              <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
              Удалить
            </button>
          </div>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>

  <?php if ($totalPages > 1): ?>
  <div class="pagination">
    <?php $q = $search ? '&q=' . urlencode($search) : ''; $t = $filterTag ? '&tag=' . urlencode($filterTag) : ''; ?>
    <?php if ($articlesPage > 1): ?><a href="?page=articles&p=<?= $articlesPage-1 ?><?= $q.$t ?>" class="page-btn">‹</a><?php endif; ?>
    <?php for ($i=1;$i<=$totalPages;$i++): ?><a href="?page=articles&p=<?= $i ?><?= $q.$t ?>" class="page-btn <?= $i==$articlesPage?'active':'' ?>"><?= $i ?></a><?php endfor; ?>
    <?php if ($articlesPage < $totalPages): ?><a href="?page=articles&p=<?= $articlesPage+1 ?><?= $q.$t ?>" class="page-btn">›</a><?php endif; ?>
    <span class="page-info"><?= $totalArticles ?> ст. · <?= $articlesPage ?>/<?= $totalPages ?></span>
  </div>
  <?php endif; ?>

</div>
