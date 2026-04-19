import type { APIRoute } from "astro";
import nodemailer from "nodemailer";

export const POST: APIRoute = async ({ request }) => {
  try {
    const data = await request.formData();

    const name = String(data.get("name") ?? "").trim();
    const phone = String(data.get("phone") ?? "").trim();
    const message = String(data.get("message") ?? "").trim();

    // Базовая серверная валидация
    if (!name || !phone || !message) {
      return new Response(
        JSON.stringify({ error: "All fields are required" }),
        {
          status: 400,
          headers: { "Content-Type": "application/json" },
        },
      );
    }

    const transporter = nodemailer.createTransport({
      host: import.meta.env.SMTP_HOST,
      port: Number(import.meta.env.SMTP_PORT ?? 465),
      secure: true,
      auth: {
        user: import.meta.env.SMTP_USER,
        pass: import.meta.env.SMTP_PASS,
      },
    });

    await transporter.sendMail({
      from: `"Jadoo Contact" <${import.meta.env.SMTP_USER}>`,
      to: import.meta.env.SMTP_TO,
      subject: `New message from ${name}`,
      html: `
        <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
          <h2 style="color: #14183e; border-bottom: 2px solid #f1a501; padding-bottom: 1rem;">
            New Contact Request
          </h2>
          <table style="width: 100%; border-collapse: collapse;">
            <tr>
              <td style="padding: 1rem 0; color: #5e6282; font-weight: bold; width: 120px;">Name:</td>
              <td style="padding: 1rem 0; color: #14183e;">${name}</td>
            </tr>
            <tr>
              <td style="padding: 1rem 0; color: #5e6282; font-weight: bold;">Phone:</td>
              <td style="padding: 1rem 0; color: #14183e;">${phone}</td>
            </tr>
            <tr>
              <td style="padding: 1rem 0; color: #5e6282; font-weight: bold; vertical-align: top;">Message:</td>
              <td style="padding: 1rem 0; color: #14183e; line-height: 1.6;">${message.replace(/\n/g, "<br>")}</td>
            </tr>
          </table>
        </div>
      `,
    });

    return new Response(JSON.stringify({ ok: true }), {
      status: 200,
      headers: { "Content-Type": "application/json" },
    });
  } catch (err) {
    console.error("Mail error:", err);
    return new Response(JSON.stringify({ error: "Failed to send email" }), {
      status: 500,
      headers: { "Content-Type": "application/json" },
    });
  }
};
