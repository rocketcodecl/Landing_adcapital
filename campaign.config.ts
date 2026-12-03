/**
 * Archivo único de configuración de campañas y seguimiento — AD Capital
 *
 * Complete estos valores por cada instalación/subdominio sin modificar el resto del código.
 * Los campos vacíos ('') actúan como placeholders seguros y no cargan scripts rotos.
 */

export interface CampaignConfig {
  /** Identificador único del edificio / oficina (ej. 'burgos-80-1101', 'torre-centenario', 'torre-el-bosque', 'edificio-capitales') */
  oficinaId: string;
  /** ID del Pixel de Meta (ej. '123456789012345') */
  metaPixelId: string;
  /** Partner ID del Insight Tag de LinkedIn (ej. '1234567') */
  linkedinPartnerId: string;
  /** ID de la etiqueta de Google: GA4 ('G-XXXXXXXXXX'), Google Ads ('AW-XXXXXXXXXX') o GTM ('GTM-XXXXXXXX') */
  googleTagId: string;
  /** URL HTTPS del webhook para enviar cada lead en formato JSON (POST). Por ahora vacía. */
  webhookUrl: string;
}

export const CAMPAIGN_CONFIG: CampaignConfig = {
  oficinaId: 'burgos-80-1101',
  metaPixelId: '',
  linkedinPartnerId: '',
  googleTagId: '',
  webhookUrl: '',
};
