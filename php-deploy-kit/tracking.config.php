<?php
declare(strict_types=1);

/**
 * Archivo único de configuración de campañas, oficina y webhook — AD Capital
 *
 * Complete estos valores por cada subdominio sin modificar el resto del código.
 * Los campos vacíos ('') actúan como placeholders seguros y no cargan scripts rotos.
 */

return [
    // ID del edificio / oficina (ej. 'burgos-80-1101', 'torre-centenario', 'torre-el-bosque', 'edificio-capitales')
    'oficina_id'          => 'burgos-80-1101',

    // ID del Pixel de Meta (ej. '123456789012345')
    'meta_pixel_id'       => '',

    // Partner ID del Insight Tag de LinkedIn (ej. '1234567')
    'linkedin_partner_id' => '',

    // ID de la etiqueta de Google: GA4 ('G-XXXXXXXXXX'), Google Ads ('AW-XXXXXXXXXX') o GTM ('GTM-XXXXXXXX')
    'google_tag_id'       => '',

    // URL HTTPS del webhook para enviar cada lead como JSON (POST). Por ahora vacía.
    'webhook_url'         => '',
];
