/**
 * src/pages/api/tg-message.ts — Отправка сообщений в Telegram
 *
 * Токен и chat_id читаются из MySQL (PHP-админка → Настройки).
 * Fallback: переменные окружения TG_BOT_TOKEN / TG_CHAT_ID.
 * Телефон — обязательное поле, валидируется на сервере.
 */

import type { APIRoute } from "astro";

export const POST: APIRoute = async ({ request }) => {
  let body: { name?: string; phone?: string; message?: string };
  try {
    body = await request.json();
  } catch {
    return json({ ok: false, error: "Неверный формат запроса" }, 400);
  }

  const { name, phone, message } = body;

  // Телефон обязателен: минимум 7 цифр
  if (!phone || phone.replace(/\D/g, "").length < 7) {
    return json({ ok: false, error: "Укажите корректный номер телефона" }, 400);
  }

  // Читаем настройки из MySQL. Fallback на .env.
  let token = import.meta.env.TG_BOT_TOKEN || "";
  let chatId = import.meta.env.TG_CHAT_ID || "";

  try {
    const mysql = await import("mysql2/promise");
    const conn = await mysql.createConnection({
      host: import.meta.env.DB_HOST || "localhost",
      database: import.meta.env.DB_NAME || "siteadmin",
      user: import.meta.env.DB_USER || "root",
      password: import.meta.env.DB_PASS || "",
      charset: "utf8mb4",
    });
    const [rows] = await conn.execute(
      "SELECT `key`, `value` FROM settings WHERE `key` IN ('tg_token','tg_chat_id')",
    );
    await conn.end();
    for (const row of rows as { key: string; value: string }[]) {
      if (row.key === "tg_token" && row.value) token = row.value;
      if (row.key === "tg_chat_id" && row.value) chatId = row.value;
    }
  } catch (e) {
    console.warn("[tg-message] DB unavailable, using .env:", e);
  }

  if (!token || !chatId) {
    return json(
      {
        ok: false,
        error:
          "Telegram не настроен. Укажите токен и Chat ID в настройках админки.",
      },
      500,
    );
  }

  const esc = (s: string) =>
    s.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
  const ref = request.headers.get("referer") || "";
  const text = [
    "📩 <b>Новая заявка с сайта</b>",
    "",
    name?.trim() ? `<b>Имя:</b> ${esc(name.trim())}` : null,
    `<b>Телефон:</b> ${esc(phone.trim())}`,
    message?.trim() ? `\n<b>Сообщение:</b>\n${esc(message.trim())}` : null,
  ]
    .filter(Boolean)
    .join("\n");

  try {
    const tgRes = await fetch(
      `https://api.telegram.org/bot${token}/sendMessage`,
      {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ chat_id: chatId, text, parse_mode: "HTML" }),
      },
    );
    const tgData = await tgRes.json();
    if (!tgData.ok) {
      return json(
        { ok: false, error: "Ошибка Telegram: " + tgData.description },
        500,
      );
    }
    return json({ ok: true });
  } catch (e) {
    return json({ ok: false, error: "Сетевая ошибка" }, 500);
  }
};

function json(data: object, status = 200): Response {
  return new Response(JSON.stringify(data), {
    status,
    headers: { "Content-Type": "application/json" },
  });
}
