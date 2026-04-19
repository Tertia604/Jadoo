/**
 * ─────────────────────────────────────────────────────────
 * src/pages/sitemap.xml.ts — Динамический Sitemap
 * ─────────────────────────────────────────────────────────
 *
 * URL: /sitemap.xml
 *
 * Генерирует XML-карту сайта для поисковиков.
 * Включает:
 *  - Статические страницы (главная, блог, о нас)
 *  - Все опубликованные статьи из БД (по slug)
 *
 * Google и Яндекс читают этот файл и знают какие
 * страницы существуют и когда обновлялись.
 *
 * Не забудьте указать в robots.txt:
 *   Sitemap: https://ваш-домен.ru/sitemap.xml
 * ─────────────────────────────────────────────────────────
 */

import type { APIRoute } from "astro";

export const GET: APIRoute = async ({ site }) => {
  // Базовый URL берётся из astro.config.mjs → site: "https://..."
  const base = (site?.toString() || "https://твой-домен.ru").replace(/\/$/, "");

  // ── Статические страницы ─────────────────────────────────
  const staticPages = [
    { url: "/",        changefreq: "weekly",  priority: "1.0" },
    { url: "/articles", changefreq: "daily",  priority: "0.9" },
    { url: "/about",   changefreq: "monthly", priority: "0.6" },
  ];

  // ── Статьи из БД ─────────────────────────────────────────
  let articles: { slug: string; updated_at: string }[] = [];
  try {
    const mysql = await import("mysql2/promise");
    const conn  = await mysql.createConnection({
      host:     import.meta.env.DB_HOST || "localhost",
      database: import.meta.env.DB_NAME || "siteadmin",
      user:     import.meta.env.DB_USER || "root",
      password: import.meta.env.DB_PASS || "",
      charset:  "utf8mb4",
    });

    const [rows] = await conn.execute(
      "SELECT slug, updated_at FROM articles WHERE status='published' AND slug IS NOT NULL ORDER BY updated_at DESC"
    );
    articles = rows as { slug: string; updated_at: string }[];
    await conn.end();
  } catch (e) {
    console.error("[sitemap] Ошибка загрузки статей:", e);
    // Продолжаем без статей — sitemap со статическими страницами лучше чем ничего
  }

  // ── Формируем XML ────────────────────────────────────────
  const staticUrls = staticPages
    .map(
      (p) => `
  <url>
    <loc>${base}${p.url}</loc>
    <changefreq>${p.changefreq}</changefreq>
    <priority>${p.priority}</priority>
  </url>`
    )
    .join("");

  const articleUrls = articles
    .map(
      (a) => `
  <url>
    <loc>${base}/articles/${a.slug}</loc>
    <lastmod>${new Date(a.updated_at).toISOString().split("T")[0]}</lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.8</priority>
  </url>`
    )
    .join("");

  const xml = `<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
${staticUrls}
${articleUrls}
</urlset>`;

  return new Response(xml, {
    headers: {
      "Content-Type": "application/xml; charset=utf-8",
      // Кешируем на 1 час — не слишком часто, но Google получит свежие данные
      "Cache-Control": "public, max-age=3600",
    },
  });
};
