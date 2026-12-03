require('dotenv').config();
const http = require('http');
const nodemailer = require('nodemailer');

const HOST = process.env.HOST || '127.0.0.1';
const PORT = Number(process.env.PORT || 3030);
const SECRET = process.env.ARK_OTP_SECRET || '';
const SMTP_USER = process.env.SMTP_USER || '';
const SMTP_PASS = process.env.SMTP_PASS || '';
const SMTP_FROM = process.env.SMTP_FROM || SMTP_USER;

const transporter = nodemailer.createTransport({
  host: process.env.SMTP_HOST || 'smtp.gmail.com',
  port: Number(process.env.SMTP_PORT || 587),
  secure: String(process.env.SMTP_SECURE || 'false').toLowerCase() === 'true',
  auth: { user: SMTP_USER, pass: SMTP_PASS },
  connectionTimeout: 10000,
  greetingTimeout: 10000,
  socketTimeout: 15000
});

function sendJson(res, status, body) {
  res.writeHead(status, { 'Content-Type': 'application/json; charset=utf-8', 'Cache-Control': 'no-store' });
  res.end(JSON.stringify(body));
}

const server = http.createServer(async (req, res) => {
  if (req.method === 'GET' && req.url === '/health') return sendJson(res, 200, { success: true, service: 'ARK OTP mailer' });
  if (req.method !== 'POST' || req.url !== '/send-otp') return sendJson(res, 404, { success: false, message: 'Not found' });
  if (!SECRET || req.headers['x-ark-otp-secret'] !== SECRET) return sendJson(res, 401, { success: false, message: 'Unauthorized' });
  if (!SMTP_USER || !SMTP_PASS || !SMTP_FROM) return sendJson(res, 503, { success: false, message: 'SMTP is not configured' });

  let raw = '';
  req.on('data', chunk => {
    raw += chunk;
    if (raw.length > 8192) req.destroy();
  });
  req.on('end', async () => {
    try {
      const body = JSON.parse(raw || '{}');
      const to = String(body.to || '').trim().toLowerCase();
      const otp = String(body.otp || '').trim();
      const name = String(body.name || 'Customer').slice(0, 100);
      const purpose = body.purpose === 'password_reset' ? 'password_reset' : 'verification';
      const isPasswordReset = purpose === 'password_reset';
      const expiryMinutes = isPasswordReset ? 5 : 2;
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(to) || !/^\d{6}$/.test(otp)) {
        return sendJson(res, 400, { success: false, message: 'Invalid email or OTP format' });
      }
      const heading = isPasswordReset ? 'Reset your password' : 'Verify your email';
      const instruction = isPasswordReset ? 'Use this one-time code to verify your identity and choose a new password:' : 'Use this one-time verification code to continue:';
      const subject = isPasswordReset ? 'Your ARK Form Center password reset code' : 'Your ARK Form Center verification code';
      await transporter.sendMail({
        from: `ARK Form Center <${SMTP_FROM}>`,
        to,
        subject,
        text: `Hello ${name}, your ARK Form Center ${isPasswordReset ? 'password reset' : 'verification'} code is ${otp}. It expires in ${expiryMinutes} minutes. If you did not request this code or any detail looks incorrect or irrelevant, please disregard this email. Never share this code.`,
        html: `<div style="font-family:Arial,sans-serif;max-width:520px;margin:24px auto;padding:30px;border:1px solid #e4eaf4;border-radius:18px;color:#17233f"><div style="font-size:12px;letter-spacing:2px;font-weight:bold;color:#d85b16">ARK FORM CENTER</div><h2 style="color:#102b61;margin:12px 0">${heading}</h2><p>Hello ${escapeHtml(name)},</p><p>${instruction}</p><div style="font-size:34px;letter-spacing:9px;font-weight:800;background:#f1f5fc;color:#102b61;padding:18px;text-align:center;border-radius:12px">${otp}</div><p style="margin-top:20px">This code expires in <b>${expiryMinutes} minutes</b>. Never share it with anyone.</p><p style="font-size:12px;color:#718096">If you did not request this code, or this email was not intended for you, please disregard it. If any detail looks incorrect or irrelevant, please disregard this email. Never share this code with anyone.</p></div>`
      });
      return sendJson(res, 200, { success: true });
    } catch (err) {
      console.error('OTP email delivery failed:', err.message);
      return sendJson(res, 502, { success: false, message: 'Email delivery failed' });
    }
  });
});

function escapeHtml(value) {
  return value.replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
}

server.listen(PORT, HOST, () => console.log(`ARK OTP mailer listening on http://${HOST}:${PORT}`));
