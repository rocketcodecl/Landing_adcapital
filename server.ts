import crypto from 'node:crypto';
import fs from 'node:fs';
import net from 'node:net';
import path from 'node:path';
import { DatabaseSync } from 'node:sqlite';
import dotenv from 'dotenv';
import express from 'express';
import { CAMPAIGN_CONFIG } from './campaign.config.ts';

dotenv.config();

const PORT = Number(process.env.PORT) || 3000;
const IS_PROD = process.env.NODE_ENV === 'production';

// Ensure local storage directory exists for SQLite database
const storageDir = path.resolve(process.cwd(), 'storage');
if (!fs.existsSync(storageDir)) {
  fs.mkdirSync(storageDir, { recursive: true });
}

const dbPath = path.join(storageDir, 'adcapital.sqlite');
const db = new DatabaseSync(dbPath);
db.exec('PRAGMA journal_mode = WAL;');

db.exec(`
  CREATE TABLE IF NOT EXISTS leads (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    lead_id TEXT NOT NULL UNIQUE,
    oficina TEXT NOT NULL,
    estado TEXT NOT NULL DEFAULT 'nuevo' CHECK (estado IN ('nuevo', 'contactado', 'visita', 'propuesta', 'arrendado')),
    nombre TEXT NOT NULL,
    email TEXT NOT NULL,
    telefono TEXT NOT NULL,
    empresa TEXT NOT NULL,
    cargo TEXT NOT NULL,
    necesidad_espacio TEXT NOT NULL,
    plazo_mudanza TEXT NOT NULL,
    perfil TEXT NOT NULL DEFAULT '',
    motivo TEXT NOT NULL DEFAULT '',
    mensaje TEXT NOT NULL DEFAULT '',
    consentimiento INTEGER NOT NULL DEFAULT 1,
    utm_source TEXT NOT NULL DEFAULT '',
    utm_medium TEXT NOT NULL DEFAULT '',
    utm_campaign TEXT NOT NULL DEFAULT '',
    utm_content TEXT NOT NULL DEFAULT '',
    utm_term TEXT NOT NULL DEFAULT '',
    gclid TEXT NOT NULL DEFAULT '',
    fbclid TEXT NOT NULL DEFAULT '',
    li_fat_id TEXT NOT NULL DEFAULT '',
    fbc TEXT NOT NULL DEFAULT '',
    fbp TEXT NOT NULL DEFAULT '',
    page_url TEXT NOT NULL DEFAULT '',
    referrer TEXT NOT NULL DEFAULT '',
    fecha_hora TEXT NOT NULL,
    webhook_status TEXT NOT NULL DEFAULT 'skipped',
    webhook_attempts INTEGER NOT NULL DEFAULT 0,
    webhook_last_response TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
  );
`);

const ALLOWED_TIMELINES = new Set([
  'Menos de 3 meses',
  '3-6 meses',
  'Más de 6 meses',
]);

function cleanString(value: unknown, maxLength: number): string {
  if (typeof value !== 'string') return '';
  return value.trim().slice(0, maxLength);
}

function parseCookieValue(cookieHeader: string | undefined, name: string): string {
  if (!cookieHeader) return '';
  const parts = cookieHeader.split(';');
  for (const part of parts) {
    const idx = part.indexOf('=');
    if (idx === -1) continue;
    const key = part.slice(0, idx).trim();
    if (key === name) {
      try {
        return decodeURIComponent(part.slice(idx + 1).trim()).slice(0, 255);
      } catch {
        return part.slice(idx + 1).trim().slice(0, 255);
      }
    }
  }
  return '';
}

function isPrivateOrLoopbackHost(hostname: string): boolean {
  const lower = hostname.toLowerCase();
  if (
    lower === 'localhost' ||
    lower === '::1' ||
    lower === '[::1]' ||
    lower.endsWith('.local') ||
    lower.endsWith('.internal')
  ) {
    return true;
  }

  const ipVersion = net.isIP(lower);
  if (ipVersion === 4) {
    const parts = lower.split('.').map(Number);
    const [a, b] = parts;
    if (
      a === 10 ||
      a === 127 ||
      a === 0 ||
      (a === 169 && b === 254) ||
      (a === 172 && b >= 16 && b <= 31) ||
      (a === 192 && b === 168)
    ) {
      return true;
    }
  } else if (ipVersion === 6) {
    if (
      lower === '::1' ||
      lower.startsWith('fe80:') ||
      lower.startsWith('fc') ||
      lower.startsWith('fd')
    ) {
      return true;
    }
  }

  return false;
}

function isSafeWebhookUrl(rawUrl: string): URL | null {
  const trimmed = rawUrl.trim();
  if (!trimmed) return null;
  try {
    const parsed = new URL(trimmed);
    if (parsed.protocol !== 'https:' && parsed.protocol !== 'http:') {
      return null;
    }
    if (isPrivateOrLoopbackHost(parsed.hostname)) {
      return null;
    }
    return parsed;
  } catch {
    return null;
  }
}

async function dispatchWebhook(leadRecord: Record<string, unknown>, leadId: string): Promise<{
  status: 'skipped' | 'delivered' | 'failed';
  detail: string;
}> {
  const safeUrl = isSafeWebhookUrl(CAMPAIGN_CONFIG.webhookUrl);
  if (!safeUrl) {
    return {
      status: 'skipped',
      detail: CAMPAIGN_CONFIG.webhookUrl.trim()
        ? 'URL de webhook rechazada por validación de seguridad'
        : 'Webhook no configurado',
    };
  }

  const updateStmt = db.prepare(`
    UPDATE leads
    SET webhook_status = ?,
        webhook_attempts = webhook_attempts + 1,
        webhook_last_response = ?,
        updated_at = ?
    WHERE lead_id = ?
  `);

  try {
    const response = await fetch(safeUrl.toString(), {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-Idempotency-Key': leadId,
      },
      body: JSON.stringify(leadRecord),
      signal: AbortSignal.timeout(8000),
    });

    const responseText = (await response.text()).slice(0, 500);
    const status: 'delivered' | 'failed' = response.ok ? 'delivered' : 'failed';
    const detail = `HTTP ${response.status}${responseText ? `: ${responseText}` : ''}`;

    updateStmt.run(status, detail, new Date().toISOString(), leadId);
    return { status, detail };
  } catch (err) {
    const message = err instanceof Error ? err.message.slice(0, 500) : 'Error de red';
    updateStmt.run('failed', message, new Date().toISOString(), leadId);
    return { status: 'failed', detail: message };
  }
}

async function startServer() {
  const app = express();
  app.disable('x-powered-by');
  app.use(express.json({ limit: '64kb' }));

  // Public campaign & tag configuration (excludes server-only webhookUrl)
  app.get('/api/tracking-config', (_req, res) => {
    res.json({
      oficinaId: CAMPAIGN_CONFIG.oficinaId,
      metaPixelId: CAMPAIGN_CONFIG.metaPixelId,
      linkedinPartnerId: CAMPAIGN_CONFIG.linkedinPartnerId,
      googleTagId: CAMPAIGN_CONFIG.googleTagId,
    });
  });

  // Lead submission endpoint
  app.post('/api/lead', async (req, res) => {
    const body = (req.body && typeof req.body === 'object' ? req.body : {}) as Record<string, unknown>;

    // Antispam honeypot check
    const honeypot = cleanString(body.company_fax, 100);
    if (honeypot.length > 0) {
      res.status(400).json({ ok: false, error: 'No fue posible procesar la solicitud.' });
      return;
    }

    const nombre = cleanString(body.nombre, 160);
    const empresa = cleanString(body.empresa, 160);
    const cargo = cleanString(body.cargo, 120);
    const email = cleanString(body.email, 190).toLowerCase();
    const telefono = cleanString(body.telefono, 30);
    const necesidadEspacio = cleanString(body.necesidad_espacio, 120);
    const plazoMudanza = cleanString(body.plazo_mudanza, 60);
    const perfil = cleanString(body.perfil, 80);
    const motivo = cleanString(body.motivo, 120);
    const mensaje = cleanString(body.mensaje, 1500);
    const consentimiento = body.consentimiento === true || body.consentimiento === '1' || body.consentimiento === 'true';

    if (nombre.length < 3) {
      res.status(422).json({ ok: false, error: 'Ingrese su nombre y apellido.' });
      return;
    }
    if (empresa.length < 2) {
      res.status(422).json({ ok: false, error: 'Indique el nombre de su empresa o corredora.' });
      return;
    }
    if (cargo.length < 2) {
      res.status(422).json({ ok: false, error: 'Indique su cargo.' });
      return;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      res.status(422).json({ ok: false, error: 'Ingrese un correo electrónico corporativo válido.' });
      return;
    }
    if (!/^[+\d\s()-]{8,25}$/.test(telefono)) {
      res.status(422).json({ ok: false, error: 'Ingrese un teléfono o WhatsApp de contacto válido.' });
      return;
    }
    if (necesidadEspacio.length < 1) {
      res.status(422).json({ ok: false, error: 'Indique los m² o número de personas requeridas.' });
      return;
    }
    if (!ALLOWED_TIMELINES.has(plazoMudanza)) {
      res.status(422).json({ ok: false, error: 'Seleccione un plazo de mudanza válido.' });
      return;
    }
    if (!consentimiento) {
      res.status(422).json({ ok: false, error: 'Debe autorizar el tratamiento de datos para enviar la consulta.' });
      return;
    }

    const leadId = crypto.randomUUID();
    const nowIso = new Date().toISOString();
    const oficina = CAMPAIGN_CONFIG.oficinaId || 'burgos-80-1101';
    const estado = 'nuevo';

    const utmSource = cleanString(body.utm_source, 120);
    const utmMedium = cleanString(body.utm_medium, 120);
    const utmCampaign = cleanString(body.utm_campaign, 120);
    const utmContent = cleanString(body.utm_content, 120);
    const utmTerm = cleanString(body.utm_term, 120);
    const gclid = cleanString(body.gclid, 180);
    const fbclid = cleanString(body.fbclid, 180);
    const liFatId = cleanString(body.li_fat_id, 180);
    const fbc = cleanString(body.fbc, 255) || parseCookieValue(req.headers.cookie, '_fbc');
    const fbp = cleanString(body.fbp, 255) || parseCookieValue(req.headers.cookie, '_fbp');
    const pageUrl = cleanString(body.page_url, 500);
    const referrer = cleanString(body.referrer, 500) || 'Acceso directo';

    const insertStmt = db.prepare(`
      INSERT INTO leads (
        lead_id, oficina, estado, nombre, email, telefono, empresa, cargo,
        necesidad_espacio, plazo_mudanza, perfil, motivo, mensaje, consentimiento,
        utm_source, utm_medium, utm_campaign, utm_content, utm_term,
        gclid, fbclid, li_fat_id, fbc, fbp, page_url, referrer,
        fecha_hora, webhook_status, webhook_attempts, webhook_last_response,
        created_at, updated_at
      ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?,
        ?, ?, ?, ?, ?, ?,
        ?, ?, ?, ?, ?,
        ?, ?, ?, ?, ?, ?, ?,
        ?, 'skipped', 0, '',
        ?, ?
      )
    `);

    insertStmt.run(
      leadId,
      oficina,
      estado,
      nombre,
      email,
      telefono,
      empresa,
      cargo,
      necesidadEspacio,
      plazoMudanza,
      perfil,
      motivo,
      mensaje,
      1,
      utmSource,
      utmMedium,
      utmCampaign,
      utmContent,
      utmTerm,
      gclid,
      fbclid,
      liFatId,
      fbc,
      fbp,
      pageUrl,
      referrer,
      nowIso,
      nowIso,
      nowIso
    );

    const webhookPayload = {
      lead_id: leadId,
      oficina,
      estado,
      nombre,
      email,
      telefono,
      empresa,
      cargo,
      necesidad_espacio: necesidadEspacio,
      plazo_mudanza: plazoMudanza,
      perfil,
      motivo,
      mensaje,
      consentimiento: true,
      utm_source: utmSource,
      utm_medium: utmMedium,
      utm_campaign: utmCampaign,
      utm_content: utmContent,
      utm_term: utmTerm,
      gclid,
      fbclid,
      li_fat_id: liFatId,
      fbc,
      fbp,
      page_url: pageUrl,
      referrer,
      fecha_hora: nowIso,
    };

    const webhookResult = await dispatchWebhook(webhookPayload, leadId);

    res.status(201).json({
      ok: true,
      lead_id: leadId,
      oficina,
      estado,
      fecha_hora: nowIso,
      webhook_status: webhookResult.status,
    });
  });

  if (!IS_PROD) {
    const { createServer: createViteServer } = await import('vite');
    const vite = await createViteServer({
      server: { middlewareMode: true },
      appType: 'spa',
    });
    app.use(vite.middlewares);
  } else {
    const distDir = path.resolve(process.cwd(), 'dist');
    app.use(express.static(distDir));
    app.get('*', (_req, res) => {
      res.sendFile(path.join(distDir, 'index.html'));
    });
  }

  app.listen(PORT, '0.0.0.0', () => {
    console.log(`AD Capital server listening on http://0.0.0.0:${PORT}`);
  });
}

void startServer();
