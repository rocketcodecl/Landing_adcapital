export interface PublicTrackingConfig {
  oficinaId: string;
  metaPixelId: string;
  linkedinPartnerId: string;
  googleTagId: string;
}

export interface AttributionData {
  utm_source: string;
  utm_medium: string;
  utm_campaign: string;
  utm_content: string;
  utm_term: string;
  gclid: string;
  fbclid: string;
  li_fat_id: string;
  fbc: string;
  fbp: string;
  page_url: string;
  referrer: string;
  saved_at: string;
}

const ATTRIBUTION_COOKIE_NAME = 'adcapital_attribution';
const NINETY_DAYS_SECONDS = 90 * 24 * 60 * 60;

const TRACKED_URL_KEYS = [
  'utm_source',
  'utm_medium',
  'utm_campaign',
  'utm_content',
  'utm_term',
  'gclid',
  'fbclid',
  'li_fat_id',
] as const;

declare global {
  interface Window {
    dataLayer?: Array<Record<string, unknown> | unknown[]>;
    gtag?: (...args: unknown[]) => void;
    fbq?: ((...args: unknown[]) => void) & {
      queue?: unknown[][];
      callMethod?: (...args: unknown[]) => void;
      loaded?: boolean;
      version?: string;
      push?: (...args: unknown[]) => void;
    };
    _fbq?: unknown;
    _linkedin_data_partner_ids?: string[];
    lintrk?: ((a: string, b?: Record<string, unknown>) => void) & {
      q?: unknown[][];
    };
  }
}

export function getCookie(name: string): string {
  if (typeof document === 'undefined') return '';
  const pairs = document.cookie ? document.cookie.split(';') : [];
  for (const pair of pairs) {
    const eqIndex = pair.indexOf('=');
    if (eqIndex === -1) continue;
    const cookieName = pair.slice(0, eqIndex).trim();
    if (cookieName === name) {
      const rawValue = pair.slice(eqIndex + 1).trim();
      try {
        return decodeURIComponent(rawValue);
      } catch {
        return rawValue;
      }
    }
  }
  return '';
}

function set90DayCookie(name: string, value: string): void {
  if (typeof document === 'undefined' || typeof window === 'undefined') return;
  const host = window.location.hostname;
  const isAdCapitalDomain =
    host === 'adcapital.cl' || host.endsWith('.adcapital.cl');
  const domainPart = isAdCapitalDomain ? '; domain=.adcapital.cl' : '';
  const securePart =
    window.location.protocol === 'https:' ? '; Secure' : '';

  document.cookie = `${name}=${encodeURIComponent(value)}; path=/; max-age=${NINETY_DAYS_SECONDS}${domainPart}; SameSite=Lax${securePart}`;
}

export function readStoredAttribution(): Partial<AttributionData> {
  const raw = getCookie(ATTRIBUTION_COOKIE_NAME);
  if (!raw) return {};
  try {
    const parsed = JSON.parse(raw) as Record<string, unknown>;
    if (!parsed || typeof parsed !== 'object') return {};
    const out: Partial<AttributionData> = {};
    for (const key of TRACKED_URL_KEYS) {
      if (typeof parsed[key] === 'string') {
        out[key] = parsed[key];
      }
    }
    if (typeof parsed.referrer === 'string') out.referrer = parsed.referrer;
    if (typeof parsed.saved_at === 'string') out.saved_at = parsed.saved_at;
    return out;
  } catch {
    return {};
  }
}

export function captureAndPersistAttribution(): AttributionData {
  if (typeof window === 'undefined') {
    return {
      utm_source: '',
      utm_medium: '',
      utm_campaign: '',
      utm_content: '',
      utm_term: '',
      gclid: '',
      fbclid: '',
      li_fat_id: '',
      fbc: '',
      fbp: '',
      page_url: '',
      referrer: 'Acceso directo',
      saved_at: '',
    };
  }

  const stored = readStoredAttribution();
  const params = new URLSearchParams(window.location.search);
  let hasNewParam = false;

  const merged: AttributionData = {
    utm_source: '',
    utm_medium: '',
    utm_campaign: '',
    utm_content: '',
    utm_term: '',
    gclid: '',
    fbclid: '',
    li_fat_id: '',
    fbc: getCookie('_fbc'),
    fbp: getCookie('_fbp'),
    page_url: window.location.href,
    referrer: document.referrer || stored.referrer || 'Acceso directo',
    saved_at: stored.saved_at || new Date().toISOString(),
  };

  for (const key of TRACKED_URL_KEYS) {
    const fromUrl = params.get(key)?.trim() ?? '';
    if (fromUrl) {
      merged[key] = fromUrl;
      hasNewParam = true;
    } else {
      merged[key] = stored[key] ?? '';
    }
  }

  const cookieMissing = !getCookie(ATTRIBUTION_COOKIE_NAME);
  if (hasNewParam || cookieMissing) {
    merged.saved_at = new Date().toISOString();
    set90DayCookie(
      ATTRIBUTION_COOKIE_NAME,
      JSON.stringify({
        utm_source: merged.utm_source,
        utm_medium: merged.utm_medium,
        utm_campaign: merged.utm_campaign,
        utm_content: merged.utm_content,
        utm_term: merged.utm_term,
        gclid: merged.gclid,
        fbclid: merged.fbclid,
        li_fat_id: merged.li_fat_id,
        referrer: merged.referrer,
        saved_at: merged.saved_at,
      })
    );
  }

  return merged;
}

export function isConfiguredTagId(value: string | undefined): boolean {
  if (!value) return false;
  const trimmed = value.trim();
  if (!trimmed) return false;
  const upper = trimmed.toUpperCase();
  if (
    upper.includes('XXXX') ||
    upper.startsWith('TU_') ||
    upper.includes('PLACEHOLDER')
  ) {
    return false;
  }
  return true;
}

const loadedState = {
  meta: '',
  linkedin: '',
  google: '',
};

export function loadTrackingTags(config: PublicTrackingConfig): void {
  if (typeof window === 'undefined' || typeof document === 'undefined') return;
  window.dataLayer = window.dataLayer || [];

  // 1. Meta Pixel
  if (
    isConfiguredTagId(config.metaPixelId) &&
    loadedState.meta !== config.metaPixelId
  ) {
    loadedState.meta = config.metaPixelId;
    if (!window.fbq) {
      const fbqFn = function (...args: unknown[]) {
        if (fbqFn.callMethod) {
          fbqFn.callMethod(...args);
        } else {
          fbqFn.queue?.push(args);
        }
      } as NonNullable<Window['fbq']>;
      fbqFn.queue = [];
      fbqFn.loaded = true;
      fbqFn.version = '2.0';
      fbqFn.push = fbqFn;
      window.fbq = fbqFn;
      window._fbq = fbqFn;

      const script = document.createElement('script');
      script.async = true;
      script.src = 'https://connect.facebook.net/en_US/fbevents.js';
      document.head.appendChild(script);
    }
    window.fbq('init', config.metaPixelId);
    window.fbq('track', 'PageView');
  }

  // 2. LinkedIn Insight Tag
  if (
    isConfiguredTagId(config.linkedinPartnerId) &&
    loadedState.linkedin !== config.linkedinPartnerId
  ) {
    loadedState.linkedin = config.linkedinPartnerId;
    window._linkedin_data_partner_ids =
      window._linkedin_data_partner_ids || [];
    if (!window._linkedin_data_partner_ids.includes(config.linkedinPartnerId)) {
      window._linkedin_data_partner_ids.push(config.linkedinPartnerId);
    }
    if (!window.lintrk) {
      const lintrkFn = function (a: string, b?: Record<string, unknown>) {
        lintrkFn.q?.push([a, b]);
      } as NonNullable<Window['lintrk']>;
      lintrkFn.q = [];
      window.lintrk = lintrkFn;

      const script = document.createElement('script');
      script.async = true;
      script.src = 'https://snap.licdn.com/li.lms-analytics/insight.min.js';
      document.head.appendChild(script);
    }
  }

  // 3. Google Tag (GA4 / Google Ads / GTM)
  if (
    isConfiguredTagId(config.googleTagId) &&
    loadedState.google !== config.googleTagId
  ) {
    loadedState.google = config.googleTagId;
    if (config.googleTagId.toUpperCase().startsWith('GTM-')) {
      window.dataLayer.push({
        'gtm.start': new Date().getTime(),
        event: 'gtm.js',
      });
      const script = document.createElement('script');
      script.async = true;
      script.src = `https://www.googletagmanager.com/gtm.js?id=${encodeURIComponent(config.googleTagId)}`;
      document.head.appendChild(script);
    } else {
      if (!window.gtag) {
        window.gtag = function (...args: unknown[]) {
          window.dataLayer?.push(args);
        };
      }
      const script = document.createElement('script');
      script.async = true;
      script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(config.googleTagId)}`;
      document.head.appendChild(script);
      window.gtag('js', new Date());
      window.gtag('config', config.googleTagId);
    }
  }
}

export function trackLeadConversion(
  leadId: string,
  config: PublicTrackingConfig,
  extra?: { plazo_mudanza?: string }
): void {
  if (typeof window === 'undefined') return;
  window.dataLayer = window.dataLayer || [];

  // DataLayer push (works for GTM and inspection)
  window.dataLayer.push({
    event: 'Lead',
    event_id: leadId,
    oficina: config.oficinaId,
    plazo_mudanza: extra?.plazo_mudanza ?? '',
  });

  // Google Tag (GA4 / Google Ads)
  if (isConfiguredTagId(config.googleTagId) && typeof window.gtag === 'function') {
    window.gtag('event', 'Lead', {
      event_id: leadId,
      transaction_id: leadId,
      oficina: config.oficinaId,
      plazo_mudanza: extra?.plazo_mudanza ?? '',
    });
  }

  // Meta Pixel
  if (isConfiguredTagId(config.metaPixelId) && typeof window.fbq === 'function') {
    window.fbq(
      'track',
      'Lead',
      {
        content_name: config.oficinaId,
        content_category: 'oficina_corporativa',
      },
      {
        eventID: leadId,
      }
    );
  }

  // LinkedIn Insight Tag
  if (
    isConfiguredTagId(config.linkedinPartnerId) &&
    typeof window.lintrk === 'function'
  ) {
    window.lintrk('track', {
      event: 'Lead',
      event_id: leadId,
    });
  }
}
