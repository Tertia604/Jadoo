<?php
/**
 * views/login.php — Страница входа
 * Добавлен глазик для показа/скрытия пароля.
 */
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Вход — CMS</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=Inter:wght@400;500&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#f4f4f8;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.card{background:#fff;border:1px solid #e5e5ea;border-radius:20px;padding:48px 40px;width:100%;max-width:400px;box-shadow:0 4px 24px rgba(0,0,0,.06)}
.logo{font-family:'Syne',sans-serif;font-size:12px;font-weight:700;letter-spacing:.15em;text-transform:uppercase;color:#bbb;margin-bottom:36px}
.logo span{color:#6c3bff}
h1{font-family:'Syne',sans-serif;font-size:26px;font-weight:800;color:#111;margin-bottom:6px}
.sub{font-size:13px;color:#999;margin-bottom:32px}
label{display:block;font-size:11px;font-weight:500;letter-spacing:.05em;text-transform:uppercase;color:#999;margin-bottom:6px}

/* Обёртка для инпута с глазиком */
.pass-wrap{position:relative}
.pass-wrap input{
  width:100%;background:#f7f7f9;border:1.5px solid #e5e5ea;
  border-radius:10px;padding:11px 42px 11px 14px;
  font-size:14px;color:#111;outline:none;
  transition:border-color .15s;font-family:'Inter',sans-serif
}
.pass-wrap input:focus{border-color:#6c3bff;background:#fff}

/* Кнопка-глазик */
.pass-toggle{
  position:absolute;right:12px;top:50%;transform:translateY(-50%);
  background:none;border:none;cursor:pointer;
  color:#aaa;padding:4px;display:flex;
  transition:color .15s;width:auto;margin:0
}
.pass-toggle:hover{color:#6c3bff}

button[type=submit]{width:100%;margin-top:16px;padding:13px;background:#6c3bff;border:none;border-radius:10px;font-family:'Syne',sans-serif;font-size:14px;font-weight:700;color:#fff;cursor:pointer;transition:.15s}
button[type=submit]:hover{background:#7c4fff}
.error{background:#fff0f0;border:1px solid #fca5a5;border-radius:8px;padding:10px 14px;color:#dc2626;font-size:13px;margin-bottom:18px}
</style>
</head>
<body>
<div class="card">
  <div class="logo">CMS <span>Admin</span></div>
  <h1>Добро пожаловать</h1>
  <p class="sub">Введите пароль для входа</p>

  <?php if (!empty($loginError)): ?>
    <div class="error"><?= htmlspecialchars($loginError) ?></div>
  <?php endif; ?>

  <form method="POST">
    <div style="margin-bottom:18px">
      <label>Пароль</label>
      <!-- Обёртка с глазиком -->
      <div class="pass-wrap">
        <input type="password" id="passwordInput" name="password" autofocus required>
        <button type="button" class="pass-toggle" id="passToggle"
          aria-label="Показать/скрыть пароль" title="Показать пароль">
          <!-- Иконка глаза (закрытый — по умолчанию) -->
          <svg id="eyeIcon" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
            <circle cx="12" cy="12" r="3"/>
          </svg>
          <!-- Иконка глаза с линией (скрыт) -->
          <svg id="eyeOffIcon" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="display:none">
            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
            <line x1="1" y1="1" x2="23" y2="23"/>
          </svg>
        </button>
      </div>
    </div>
    <button type="submit">Войти →</button>
  </form>
</div>

<script>
  const input    = document.getElementById('passwordInput');
  const toggle   = document.getElementById('passToggle');
  const eyeOn    = document.getElementById('eyeIcon');
  const eyeOff   = document.getElementById('eyeOffIcon');

  toggle.addEventListener('click', function () {
    const isPassword = input.type === 'password';
    input.type       = isPassword ? 'text' : 'password';
    eyeOn.style.display  = isPassword ? 'none'  : '';
    eyeOff.style.display = isPassword ? ''      : 'none';
    toggle.title         = isPassword ? 'Скрыть пароль' : 'Показать пароль';
    // Возвращаем фокус в поле после клика
    input.focus();
  });
</script>
</body>
</html>
