import { defineConfig } from "astro/config";
import icon from "astro-icon";
import node from "@astrojs/node";
import sitemap from "@astrojs/sitemap";
import path from "path";
import fs from "fs";
import { fileURLToPath } from "url";

const __dirname = path.dirname(fileURLToPath(import.meta.url));

// Ищем папку uploads рядом с проектом (../uploads) или внутри (./uploads)
const uploadsDir = fs.existsSync(path.resolve(__dirname, "../uploads"))
  ? path.resolve(__dirname, "../uploads")
  : path.resolve(__dirname, "uploads");

// MIME-типы — обычный JS-объект без TypeScript-аннотации
const MIME_TYPES = {
  ".jpg": "image/jpeg",
  ".jpeg": "image/jpeg",
  ".png": "image/png",
  ".gif": "image/gif",
  ".webp": "image/webp",
  ".svg": "image/svg+xml",
};

export default defineConfig({
  output: "server",
  adapter: node({ mode: "standalone" }),
  site: "https://твой-домен.ru",
  integrations: [icon(), sitemap()],
  // Настройки обработки изображений
  // Sharp используется для оптимизации — quality:90 даёт хорошее качество без шакалинга
  image: {
    service: {
      entrypoint: "astro/assets/services/sharp",
    },
    // Разрешаем загружать изображения из uploads/
    remotePatterns: [],
  },
  vite: {
    css: {
      preprocessorOptions: {
        scss: {
          silenceDeprecations: ["import", "legacy-js-api"],
        },
      },
    },
    plugins: [
      {
        // Раздаёт /uploads/* в dev-режиме (npm run dev).
        // В продакшене nginx отдаёт /uploads/ напрямую с диска.
        name: "serve-uploads-dev",
        configureServer(server) {
          server.middlewares.use((req, res, next) => {
            if (!req.url || !req.url.startsWith("/uploads/")) return next();

            const filename = decodeURIComponent(
              req.url.replace("/uploads/", "").split("?")[0],
            );
            const filePath = path.join(uploadsDir, filename);

            if (!fs.existsSync(filePath)) {
              res.statusCode = 404;
              res.end("Not found");
              return;
            }

            const ext = path.extname(filePath).toLowerCase();
            const contentType = MIME_TYPES[ext] || "application/octet-stream";

            res.setHeader("Content-Type", contentType);
            res.setHeader("Cache-Control", "public, max-age=86400");
            fs.createReadStream(filePath).pipe(res);
          });
        },
      },
    ],
  },
});
