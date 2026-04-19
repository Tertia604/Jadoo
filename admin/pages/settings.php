<?php
/**
 * pages/settings.php — Настройки
 * Разделы: Telegram-бот + очистка кэша.
 */
$tgToken          = $settingsData['tg_token']              ?? '';
$tgChatId         = $settingsData['tg_chat_id']            ?? '';
$tgNotifyCallback = $settingsData['tg_notify_callback']    ?? '0';
?>

<!-- ── Telegram-бот ── -->
<div class="settings-card">
  <h3>🤖 Telegram-бот</h3>
  <p class="desc">Заявки с виджета на сайте отправляются в этот бот</p>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
    <div class="field">
      <label>Bot Token</label>
      <input type="text" id="tg_token"
        placeholder="123456789:AAF..."
        value="<?= htmlspecialchars($tgToken) ?>">
    </div>
    <div class="field">
      <label>Chat ID</label>
      <input type="text" id="tg_chat_id"
        placeholder="-100123456789"
        value="<?= htmlspecialchars($tgChatId) ?>">
    </div>
  </div>

  <div class="toggle-row" style="margin-top:12px">
    <div>
      <span>Заявки с сайта → бот</span>
      <small>Каждое сообщение из виджета придёт в Telegram</small>
    </div>
    <div class="toggle <?= $tgNotifyCallback === '1' ? 'on' : '' ?>"
         id="tog_notify_callback"
         onclick="toggleSetting(this,'tg_notify_callback')"></div>
  </div>

  <?php if (!empty($tgToken)): ?>
  <div style="margin-top:14px;padding:10px 13px;background:rgba(16,185,129,.06);border:1px solid rgba(16,185,129,.2);border-radius:9px;font-size:12px;color:#059669">
    ✓ Токен сохранён: <?= htmlspecialchars(substr($tgToken, 0, 24)) ?>…
  </div>
  <?php endif; ?>

  <div style="margin-top:16px;display:flex;gap:8px;flex-wrap:wrap">
    <button class="btn btn-primary" onclick="saveSettings()">Сохранить</button>
    <button class="btn btn-ghost" onclick="testTgBot()">Тест подключения</button>
  </div>

  <div style="margin-top:14px;padding:12px 14px;background:var(--surface2);border-radius:9px;font-size:12px;color:var(--muted);line-height:1.7">
    <strong style="color:var(--text)">Как подключить:</strong><br>
    1. Создайте бота у <a href="https://t.me/BotFather" target="_blank" style="color:var(--accent)">@BotFather</a> — скопируйте токен<br>
    2. Добавьте бота в чат, получите Chat ID через
       <a href="https://api.telegram.org" target="_blank" style="color:var(--accent)">getUpdates</a><br>
    3. Сохраните → нажмите «Тест»
  </div>
</div>

<!-- ── Кэш браузера ── -->
<div class="settings-card">
  <h3>🗑 Кэш браузера</h3>
  <p class="desc">
    Astro SSR рендерит каждый запрос «живьём» — серверного кэша нет.<br>
    Кнопка очищает кэш <strong>браузера</strong>: service worker, prefetch.<br>
    Используйте после деплоя если посетители видят старую версию.
  </p>
  <button id="clearCacheBtn" class="btn btn-ghost" onclick="clearCache()">
    🗑 Очистить кэш браузера
  </button>
</div>
