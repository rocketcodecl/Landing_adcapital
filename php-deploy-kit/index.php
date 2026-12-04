<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/bootstrap.php';

if (!ad_is_installed()) {
    header('Location: install.php');
    exit;
}

$isPreview = isset($_GET['preview']) && $_GET['preview'] === '1' && !empty($_SESSION['admin_logged_in']);
$s = ad_get_all_settings($isPreview);
$pdo = ad_pdo();

$gallery = $pdo->query('SELECT * FROM gallery_items ORDER BY is_primary DESC, sort_order ASC, id ASC')->fetchAll();
$plans = $pdo->query('SELECT * FROM floor_plans ORDER BY sort_order ASC, id ASC')->fetchAll();
$docs = $pdo->query('SELECT * FROM documents ORDER BY id DESC')->fetchAll();

$programItems = json_decode((string) ($s['program_items_json'] ?? '[]'), true) ?: [];
$confirmedSpecs = json_decode((string) ($s['confirmed_specs_json'] ?? '[]'), true) ?: [];
$commercialConditions = json_decode((string) ($s['commercial_conditions_json'] ?? '[]'), true) ?: [];
$connectivity = json_decode((string) ($s['connectivity_queries_json'] ?? '[]'), true) ?: [];
$accentColor = $s['accent_color'] ?? '#1E3A2F';
$canvasColor = $s['canvas_color'] ?? '#F5F4F0';
$mapsKey = trim((string) ($s['google_maps_api_key'] ?? ''));

$tc = ad_tracking_config();
$oficinaId = (string) ($tc['oficina_id'] ?? 'burgos-80-1101');
$metaPixelId = (string) ($tc['meta_pixel_id'] ?? '');
$linkedinPartnerId = (string) ($tc['linkedin_partner_id'] ?? '');
$googleTagIds = is_array($tc['google_tag_ids'] ?? null) ? array_values($tc['google_tag_ids']) : [];
$csrf = csrf_token();

$presentationImage = trim((string) ($s['presentation_image'] ?? ''));
if ($presentationImage === '' && !empty($gallery[0]['image_url'])) {
    $presentationImage = (string) $gallery[0]['image_url'];
}

$primaryPlan = $plans[0] ?? null;
$primaryZones = [];
if ($primaryPlan && !empty($primaryPlan['zones_json'])) {
    $decodedZones = json_decode((string) $primaryPlan['zones_json'], true);
    if (is_array($decodedZones)) {
        $primaryZones = $decodedZones;
    }
}

$st = static function (string $key, string $default = '') use ($s): string {
    $val = trim((string) ($s[$key] ?? ''));
    return $val !== '' ? $val : $default;
};

$unitNumberDisplay = str_ireplace('Piso 11 · ', '', (string) ($s['unit_label'] ?? 'Oficina 1101'));
$propNameSafe = preg_replace('/[^A-Za-z0-9_-]/', '', str_replace(' ', '', (string) ($s['property_name'] ?? 'Burgos80'))) ?: 'Inmueble';
$unitNameSafe = preg_replace('/[^A-Za-z0-9_-]/', '', str_replace(' ', '', $unitNumberDisplay ?: 'Oficina1101')) ?: 'Unidad';

$surfaceRaw = (string) ($s['surface_sqm'] ?? '228');
$floorRaw = (string) ($s['floor_number'] ?? '11');
$parkingRaw = (string) ($s['parking_spaces'] ?? '6');
$storageRaw = (string) ($s['storage_units'] ?? '1');

$surfacePad = is_numeric($surfaceRaw) ? str_pad($surfaceRaw, 2, '0', STR_PAD_LEFT) : $surfaceRaw;
$floorPad = is_numeric($floorRaw) ? str_pad($floorRaw, 2, '0', STR_PAD_LEFT) : $floorRaw;
$parkingPad = is_numeric($parkingRaw) ? str_pad($parkingRaw, 2, '0', STR_PAD_LEFT) : $parkingRaw;
$storagePad = is_numeric($storageRaw) ? str_pad($storageRaw, 2, '0', STR_PAD_LEFT) : $storageRaw;

$bpAspectW = 4096;
$bpAspectH = 1384;
$bpViewBoxH = 338;
if ($primaryPlan && ($primaryPlan['file_type'] ?? 'image') !== 'pdf' && !empty($primaryPlan['file_url'])) {
    $bpLocal = __DIR__ . '/' . ltrim((string) $primaryPlan['file_url'], '/');
    if (is_file($bpLocal)) {
        $dim = @getimagesize($bpLocal);
        if (is_array($dim) && !empty($dim[0]) && !empty($dim[1])) {
            $bpAspectW = (int) $dim[0];
            $bpAspectH = (int) $dim[1];
            $bpViewBoxH = max(120, (int) round(1000 * ($bpAspectH / $bpAspectW)));
        }
    }
}

$defaultBrokerCards = [
    [
        'title' => 'Documentación técnica disponible',
        'description' => 'Ficha de superficie (' . ($s['surface_sqm'] ?? '228') . ' m²), detalle de programa interior habilitado, dotación de ' . ($s['parking_spaces'] ?? '6') . ' estacionamientos y ' . ($s['storage_units'] ?? '1') . ' bodega.',
    ],
    [
        'title' => 'Coordinación de visitas guiadas',
        'description' => 'Agendamiento directo para corredores con clientes finales, gerencias generales, finanzas o equipos de facilities.',
    ],
    [
        'title' => 'Condiciones comerciales y de intermediación',
        'description' => 'Los términos económicos, disponibilidad vigente y coordinación entre partes se entregan exclusivamente de forma directa por ' . ($s['brand_name'] ?? 'AD Capital') . '.',
    ],
];
$decodedBrokerCards = json_decode((string) ($s['broker_cards_json'] ?? ''), true);
$brokerCards = (is_array($decodedBrokerCards) && count($decodedBrokerCards) > 0) ? $decodedBrokerCards : $defaultBrokerCards;
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($s['property_name'] ?? 'Burgos 80') ?> — <?= e($unitNumberDisplay ?: 'Oficina 1101') ?> | <?= e($s['brand_name'] ?? 'AD Capital') ?></title>
  <meta name="description" content="Oficina corporativa habilitada de <?= e($s['surface_sqm'] ?? '228') ?> m² en Piso <?= e($s['floor_number'] ?? '11') ?>, <?= e($s['address'] ?? 'Calle Burgos 80, Las Condes, Santiago') ?>. <?= e($s['parking_spaces'] ?? '6') ?> estacionamientos y <?= e($s['storage_units'] ?? '1') ?> bodega. Comercialización <?= e($s['brand_name'] ?? 'AD Capital') ?>." />
  <meta property="og:title" content="<?= e($s['property_name'] ?? 'Burgos 80') ?> — <?= e($unitNumberDisplay ?: 'Oficina 1101') ?> | <?= e($s['brand_name'] ?? 'AD Capital') ?>" />
  <meta property="og:description" content="<?= e($s['hero_subheadline'] ?? '') ?>" />
  <meta property="og:type" content="website" />
  <meta name="twitter:card" content="summary_large_image" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,500;12..96,600&family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,400&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/styles.css" />
  <style>
    :root { --color-accent: <?= e($accentColor) ?>; --accent: <?= e($accentColor) ?>; --color-canvas: <?= e($canvasColor) ?>; }
  </style>
</head>
<body class="bg-[#F5F4F0] text-[#111210] antialiased selection:bg-[#1E3A2F] selection:text-[#F5F4F0]">
<?php if ($isPreview): ?>
  <div class="bg-[#1E3A2F] text-[#F5F4F0] px-6 py-2 text-xs flex justify-between items-center">
    <span>Modo Vista Previa (borrador no publicado)</span>
    <a href="admin/" class="underline">Volver a /admin</a>
  </div>
<?php endif; ?>

<div class="min-h-screen bg-[#F5F4F0] text-[#111210]">
  <!-- Navbar -->
  <header class="sticky top-0 z-40 border-b border-[#111210]/10 bg-[#F5F4F0]/95 backdrop-blur-sm">
    <div class="mx-auto flex h-16 max-w-[1440px] items-center justify-between gap-8 px-6 lg:px-12">
      <a
        href="#portada"
        class="font-display text-lg font-semibold tracking-tight text-[#111210] whitespace-nowrap shrink-0 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#1E3A2F]"
      >
        <?= e(strtoupper($s['brand_name'] ?? 'AD CAPITAL')) ?>
      </a>

      <nav aria-label="Navegación principal" class="hidden items-center gap-7 md:flex">
        <?php if (($s['show_presentation'] ?? '1') === '1'): ?><a href="#inmueble" class="text-sm font-medium text-[#565651] transition-colors duration-150 hover:text-[#111210] hover:underline hover:underline-offset-4 whitespace-nowrap shrink-0 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#1E3A2F]">El Inmueble</a><?php endif; ?>
        <?php if (($s['show_specs'] ?? '1') === '1'): ?><a href="#superficies" class="text-sm font-medium text-[#565651] transition-colors duration-150 hover:text-[#111210] hover:underline hover:underline-offset-4 whitespace-nowrap shrink-0 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#1E3A2F]">Superficies</a><?php endif; ?>
        <?php if (($s['show_gallery'] ?? '1') === '1'): ?><a href="#interiores" class="text-sm font-medium text-[#565651] transition-colors duration-150 hover:text-[#111210] hover:underline hover:underline-offset-4 whitespace-nowrap shrink-0 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#1E3A2F]">Interiores</a><?php endif; ?>
        <?php if (($s['show_floorplan'] ?? '1') === '1'): ?><a href="#planos" class="text-sm font-medium text-[#565651] transition-colors duration-150 hover:text-[#111210] hover:underline hover:underline-offset-4 whitespace-nowrap shrink-0 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#1E3A2F]">Planos</a><?php endif; ?>
        <?php if (($s['show_location'] ?? '1') === '1'): ?><a href="#ubicacion" class="text-sm font-medium text-[#565651] transition-colors duration-150 hover:text-[#111210] hover:underline hover:underline-offset-4 whitespace-nowrap shrink-0 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#1E3A2F]">Ubicación</a><?php endif; ?>
      </nav>

      <div class="flex items-center gap-3 shrink-0">
        <a
          href="#contacto"
          class="hidden sm:inline-flex items-center justify-center bg-[#111210] px-4 py-2 text-xs font-medium text-[#F5F4F0] transition-colors duration-150 hover:bg-[#1E3A2F] whitespace-nowrap shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1E3A2F]"
        >
          Contacto Comercial
        </a>

        <button
          type="button"
          id="mobileMenuToggle"
          aria-expanded="false"
          aria-label="Abrir menú"
          class="inline-flex h-11 w-11 items-center justify-center text-[#111210] md:hidden focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1E3A2F]"
        >
          <svg id="mobileMenuIconOpen" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
          <svg id="mobileMenuIconClose" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="hidden h-5 w-5"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        </button>
      </div>
    </div>

    <!-- Mobile Navigation Drawer -->
    <div id="mobileNavDrawer" class="hidden border-t border-[#111210]/10 bg-[#F5F4F0] px-6 py-5 md:hidden">
      <nav aria-label="Navegación móvil" class="flex flex-col gap-1">
        <?php if (($s['show_presentation'] ?? '1') === '1'): ?><a href="#inmueble" class="mobile-nav-link flex min-h-[44px] items-center border-b border-[#111210]/8 text-base font-medium text-[#111210]">El Inmueble</a><?php endif; ?>
        <?php if (($s['show_specs'] ?? '1') === '1'): ?><a href="#superficies" class="mobile-nav-link flex min-h-[44px] items-center border-b border-[#111210]/8 text-base font-medium text-[#111210]">Superficies</a><?php endif; ?>
        <?php if (($s['show_gallery'] ?? '1') === '1'): ?><a href="#interiores" class="mobile-nav-link flex min-h-[44px] items-center border-b border-[#111210]/8 text-base font-medium text-[#111210]">Interiores</a><?php endif; ?>
        <?php if (($s['show_floorplan'] ?? '1') === '1'): ?><a href="#planos" class="mobile-nav-link flex min-h-[44px] items-center border-b border-[#111210]/8 text-base font-medium text-[#111210]">Planos</a><?php endif; ?>
        <?php if (($s['show_location'] ?? '1') === '1'): ?><a href="#ubicacion" class="mobile-nav-link flex min-h-[44px] items-center border-b border-[#111210]/8 text-base font-medium text-[#111210]">Ubicación</a><?php endif; ?>
        <a href="#contacto" class="mobile-nav-link mt-4 inline-flex min-h-[44px] items-center justify-center bg-[#111210] px-5 py-3 text-sm font-medium text-[#F5F4F0]">
          Contacto Comercial
        </a>
      </nav>
    </div>
  </header>

  <main>
    <!-- Hero Video -->
    <?php if (($s['show_hero'] ?? '1') === '1'): ?>
    <section
      id="portada"
      class="relative flex min-h-[calc(100svh-4rem)] w-full flex-col justify-between overflow-hidden bg-[#111210] text-[#F5F4F0]"
    >
      <div class="absolute inset-0">
        <?php if (!empty($s['hero_video_mp4']) || !empty($s['hero_video_webm'])): ?>
          <video
            id="heroVideo"
            class="h-full w-full object-cover object-center"
            autoplay
            muted
            loop
            playsinline
            preload="auto"
            poster="<?= e($s['hero_poster'] ?? '') ?>"
          >
            <?php if (!empty($s['hero_video_webm'])): ?><source src="<?= e($s['hero_video_webm']) ?>" type="video/webm" /><?php endif; ?>
            <?php if (!empty($s['hero_video_mp4'])): ?><source src="<?= e($s['hero_video_mp4']) ?>" type="video/mp4" /><?php endif; ?>
          </video>
          <img
            id="heroFallbackImg"
            src="<?= e($s['hero_poster'] ?? '') ?>"
            alt="Vista interior de oficinas habilitadas en <?= e($s['property_name'] ?? 'Burgos 80') ?>"
            class="hidden h-full w-full object-cover object-center"
          />
        <?php elseif (!empty($s['hero_poster'])): ?>
          <img
            id="heroFallbackImg"
            src="<?= e($s['hero_poster']) ?>"
            alt="Vista interior de oficinas habilitadas en <?= e($s['property_name'] ?? 'Burgos 80') ?>"
            class="h-full w-full object-cover object-center"
          />
        <?php endif; ?>

        <div
          aria-hidden="true"
          class="absolute inset-0 bg-gradient-to-t from-[#111210]/90 via-[#111210]/45 to-[#111210]/50"
        ></div>
      </div>

      <!-- Top Editorial Coordinate Strip -->
      <div class="relative z-10 mx-auto flex w-full max-w-[1440px] flex-wrap items-center justify-between gap-4 border-b border-[#F5F4F0]/15 px-6 py-5 lg:px-12">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs tracking-wide text-[#F5F4F0]/85">
          <span><?= e($s['operation_type'] ?? 'Arriendo Corporativo') ?></span>
          <span aria-hidden="true">·</span>
          <span><?= e($s['address'] ?? '') ?></span>
          <span aria-hidden="true">·</span>
          <span class="font-mono"><?= e($s['unit_label'] ?? '') ?></span>
        </div>

        <span class="text-xs text-[#F5F4F0]/75">
          <?= e($s['hero_video_note'] ?? '') ?>
        </span>
      </div>

      <!-- Main Architectural Typography -->
      <div class="relative z-10 mx-auto w-full max-w-[1440px] px-6 pb-10 pt-20 lg:px-12 lg:pb-14">
        <div class="grid grid-cols-1 items-end gap-10 lg:grid-cols-12">
          <div class="lg:col-span-8">
            <p class="mb-3 font-mono text-xs tracking-wider text-[#F5F4F0]/80">
              <?= e(str_replace('·', '—', strtoupper($s['unit_label'] ?? 'PISO 11 — OFICINA 1101'))) ?>
            </p>
            <h1 class="font-display text-5xl leading-[0.95] font-medium tracking-tight text-[#F5F4F0] sm:text-7xl lg:text-[6.25rem] [text-wrap:balance]">
              <?= e($s['hero_headline'] ?? $s['property_name'] ?? 'Burgos 80') ?>
            </h1>
            <p class="mt-5 max-w-xl text-base leading-relaxed text-[#F5F4F0]/90 sm:text-lg">
              <?= e($s['hero_subheadline'] ?? '') ?>
            </p>
          </div>

          <div class="flex flex-col items-start justify-end border-t border-[#F5F4F0]/20 pt-6 lg:col-span-4 lg:items-end lg:border-t-0 lg:pt-0 lg:text-right">
            <span class="text-xs tracking-wide text-[#F5F4F0]/75">
              <?= e($st('hero_surface_kicker', 'Superficie habilitada')) ?>
            </span>
            <p class="mt-1 font-display text-5xl font-medium tracking-tight text-[#F5F4F0] tabular-nums sm:text-6xl">
              <?= e($s['surface_sqm'] ?? '228') ?> m²
            </p>
            <p class="mt-1 font-mono text-xs text-[#F5F4F0]/80 tabular-nums">
              <?= e($s['parking_spaces'] ?? '6') ?> estacionamientos · <?= e($s['storage_units'] ?? '1') ?> bodega
            </p>
          </div>
        </div>

        <!-- Bottom Controls Strip -->
        <div class="mt-10 flex flex-wrap items-center justify-between gap-4 border-t border-[#F5F4F0]/20 pt-6">
          <div class="flex items-center gap-4">
            <button
              type="button"
              id="heroToggleBtn"
              aria-label="Pausar video de portada"
              class="inline-flex min-h-[44px] items-center gap-2.5 border border-[#F5F4F0]/30 bg-[#111210]/50 px-4 py-2 text-xs font-medium text-[#F5F4F0] transition-colors duration-150 hover:border-[#F5F4F0] hover:bg-[#111210]/80 disabled:opacity-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F5F4F0]"
            >
              <svg id="heroIconPause" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5"><rect x="14" y="4" width="4" height="16" rx="1"/><rect x="6" y="4" width="4" height="16" rx="1"/></svg>
              <svg id="heroIconPlay" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="hidden h-3.5 w-3.5"><polygon points="6 3 20 12 6 21 6 3"/></svg>
              <span id="heroToggleLabel">Pausar video</span>
            </button>
            <span id="heroStatusText" class="hidden text-xs text-[#F5F4F0]/70 sm:inline">
              Reproducción automática activa
            </span>
          </div>

          <div class="flex flex-wrap items-center gap-6">
            <a
              href="#planos"
              class="inline-flex min-h-[44px] items-center text-xs font-medium text-[#F5F4F0]/85 transition-colors hover:text-[#F5F4F0] hover:underline hover:underline-offset-4"
            >
              <?= e($st('hero_plan_link_label', 'Revisar planta Piso ' . ($s['floor_number'] ?? '11'))) ?>
            </a>
            <a
              href="#contacto"
              class="inline-flex min-h-[44px] items-center gap-2 bg-[#F5F4F0] px-5 py-2.5 text-xs font-medium text-[#111210] transition-colors duration-150 hover:bg-[#ECEAE3] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F5F4F0]"
            >
              <span><?= e($st('hero_cta_label', 'Solicitar antecedentes y visita')) ?></span>
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="m7 7 10 10"/><path d="M17 7v10H7"/></svg>
            </a>
          </div>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <!-- 01. Presentación del Inmueble -->
    <?php if (($s['show_presentation'] ?? '1') === '1'): ?>
    <section
      id="inmueble"
      class="border-b border-[#111210]/12 bg-[#F5F4F0] py-12 lg:py-16"
    >
      <div class="mx-auto max-w-[1440px] px-6 lg:px-12">
        <div class="mb-8 flex items-baseline justify-between border-b border-[#111210]/12 pb-3">
          <span class="font-mono text-xs text-[#565651]">
            01. Presentación del Inmueble
          </span>
          <span class="text-xs text-[#565651]">
            <?= e($st('section_01_badge', 'Las Condes · Eje Apoquindo')) ?>
          </span>
        </div>

        <div class="grid grid-cols-1 items-stretch gap-10 lg:grid-cols-12 lg:gap-14">
          <div class="flex flex-col justify-between lg:col-span-6">
            <div>
              <h2 class="font-display text-3xl leading-[1.12] font-medium tracking-tight text-[#111210] sm:text-4xl lg:text-[2.75rem] [text-wrap:balance]">
                <?= e($s['presentation_title'] ?? '') ?>
              </h2>

              <p class="mt-6 max-w-prose text-[17px] leading-relaxed text-[#111210]/90 sm:text-lg">
                <?= nl2br(e($s['presentation_body'] ?? '')) ?>
              </p>

              <?php if (!empty($s['presentation_secondary_body'])): ?>
              <p class="mt-4 max-w-prose text-base leading-relaxed text-[#565651] sm:text-[17px]">
                <?= nl2br(e($s['presentation_secondary_body'])) ?>
              </p>
              <?php endif; ?>
            </div>

            <div class="mt-8 border-t border-[#111210]/12 pt-6">
              <p class="text-sm font-medium tracking-wide text-[#565651]">
                <?= e($st('presentation_program_title', 'Programa interior confirmado')) ?>
              </p>
              <div class="mt-4 grid grid-cols-1 gap-x-8 gap-y-2.5 sm:grid-cols-2">
                <?php foreach ($programItems as $idx => $item): ?>
                  <div class="flex items-baseline gap-3 border-b border-[#111210]/8 pb-2 text-[15px] text-[#111210]">
                    <span class="font-mono text-xs text-[#8A6D46] tabular-nums">
                      0<?= $idx + 1 ?>
                    </span>
                    <span><?= e((string) $item) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <div class="lg:col-span-6">
            <figure class="flex h-full flex-col justify-between">
              <div class="relative h-full min-h-[320px] overflow-hidden bg-[#ECEAE3] lg:min-h-[460px]">
                <?php if ($presentationImage !== ''): ?>
                  <img
                    src="<?= e($presentationImage) ?>"
                    alt="Recepción y sala de espera de la <?= e($unitNumberDisplay ?: 'Oficina 1101') ?> en <?= e($s['property_name'] ?? 'Burgos 80') ?>"
                    class="h-full w-full object-cover object-center lg:h-full"
                  />
                <?php endif; ?>
              </div>
              <figcaption class="mt-3 flex items-center justify-between text-xs text-[#565651]">
                <span><?= e($st('presentation_image_caption', 'Fig. 01 — Recepción y acceso principal, ' . ($unitNumberDisplay ?: 'Oficina 1101'))) ?></span>
                <span class="font-mono">Piso <?= e($s['floor_number'] ?? '11') ?></span>
              </figcaption>
            </figure>
          </div>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <!-- 02. Superficies y Antecedentes Técnicos -->
    <?php if (($s['show_specs'] ?? '1') === '1'): ?>
    <section
      id="superficies"
      class="border-b border-[#111210]/12 bg-[#FFFFFF] py-12 lg:py-16"
    >
      <div class="mx-auto max-w-[1440px] px-6 lg:px-12">
        <div class="mb-8 flex items-baseline justify-between border-b border-[#111210]/12 pb-3">
          <span class="font-mono text-xs text-[#565651]">
            02. Superficies y Antecedentes Técnicos
          </span>
          <span class="text-xs text-[#565651]">
            <?= e($st('section_02_badge', 'Ficha técnica documentada')) ?>
          </span>
        </div>

        <!-- Graphic Surface Numerals -->
        <div class="grid grid-cols-2 border-b border-[#111210]/12 pb-10 md:grid-cols-4">
          <div class="py-3 pr-6">
            <div class="flex items-baseline gap-2">
              <span class="font-display text-5xl font-medium tracking-tight text-[#111210] tabular-nums sm:text-6xl lg:text-7xl">
                <?= e($surfacePad) ?>
              </span>
              <span class="font-mono text-sm text-[#8A6D46]">m²</span>
            </div>
            <p class="mt-2.5 text-[15px] font-medium text-[#111210]">Superficie útil</p>
            <p class="mt-0.5 text-sm text-[#565651]"><?= e($st('spec_surface_detail', 'Planta continua habilitada')) ?></p>
          </div>

          <div class="py-3 md:border-l md:border-[#111210]/12 md:pl-8 border-l border-[#111210]/12 pl-6">
            <div class="flex items-baseline gap-2">
              <span class="font-display text-5xl font-medium tracking-tight text-[#111210] tabular-nums sm:text-6xl lg:text-7xl">
                <?= e($floorPad) ?>
              </span>
              <span class="font-mono text-sm text-[#8A6D46]">Piso</span>
            </div>
            <p class="mt-2.5 text-[15px] font-medium text-[#111210]"><?= e($unitNumberDisplay ?: 'Oficina 1101') ?></p>
            <p class="mt-0.5 text-sm text-[#565651]"><?= e($st('spec_floor_detail', 'Altura corporativa con luz natural')) ?></p>
          </div>

          <div class="py-3 md:border-l md:border-[#111210]/12 md:pl-8 pr-6">
            <div class="flex items-baseline gap-2">
              <span class="font-display text-5xl font-medium tracking-tight text-[#111210] tabular-nums sm:text-6xl lg:text-7xl">
                <?= e($parkingPad) ?>
              </span>
              <span class="font-mono text-sm text-[#8A6D46]">Unidades</span>
            </div>
            <p class="mt-2.5 text-[15px] font-medium text-[#111210]">Estacionamientos</p>
            <p class="mt-0.5 text-sm text-[#565651]"><?= e($st('spec_parking_detail', 'Dotación asignada al inmueble')) ?></p>
          </div>

          <div class="py-3 md:border-l md:border-[#111210]/12 md:pl-8 border-l border-[#111210]/12 pl-6">
            <div class="flex items-baseline gap-2">
              <span class="font-display text-5xl font-medium tracking-tight text-[#111210] tabular-nums sm:text-6xl lg:text-7xl">
                <?= e($storagePad) ?>
              </span>
              <span class="font-mono text-sm text-[#8A6D46]">Unidad</span>
            </div>
            <p class="mt-2.5 text-[15px] font-medium text-[#111210]">Bodega</p>
            <p class="mt-0.5 text-sm text-[#565651]"><?= e($st('spec_storage_detail', 'Almacenamiento complementario')) ?></p>
          </div>
        </div>

        <!-- Technical & Commercial Ledgers -->
        <div class="mt-10 grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-14">
          <div class="lg:col-span-6">
            <h3 class="font-display text-xl font-medium text-[#111210]">
              <?= e($st('specs_left_title', 'Antecedentes confirmados del inmueble')) ?>
            </h3>
            <p class="mt-2 text-[15px] text-[#565651]">
              <?= e($st('specs_left_subtitle', 'Especificaciones verificadas según ficha inmobiliaria original de ' . ($s['property_name'] ?? 'Burgos 80') . '.')) ?>
            </p>
            <dl class="mt-5 divide-y divide-[#111210]/10 border-y border-[#111210]/12">
              <?php foreach ($confirmedSpecs as $spec): ?>
                <div class="grid grid-cols-1 gap-1 py-3.5 sm:grid-cols-12 sm:gap-4">
                  <dt class="text-sm font-medium text-[#565651] sm:col-span-5">
                    <?= e((string) ($spec['label'] ?? '')) ?>
                  </dt>
                  <dd class="text-[15px] font-medium text-[#111210] tabular-nums sm:col-span-7">
                    <?= e((string) ($spec['value'] ?? '')) ?>
                  </dd>
                </div>
              <?php endforeach; ?>
            </dl>
          </div>

          <div class="lg:col-span-6">
            <h3 class="font-display text-xl font-medium text-[#111210]">
              <?= e($st('specs_right_title', 'Condiciones comerciales y disponibilidad')) ?>
            </h3>
            <p class="mt-2 text-[15px] text-[#565651]">
              <?= e($st('specs_right_subtitle', 'Los valores económicos y plazos contractuales se informan directamente en proceso de evaluación comercial, sin estimaciones publicadas.')) ?>
            </p>
            <dl class="mt-5 divide-y divide-[#111210]/10 border-y border-[#111210]/12">
              <?php foreach ($commercialConditions as $cond): ?>
                <div class="grid grid-cols-1 gap-1 py-3.5 sm:grid-cols-12 sm:gap-4">
                  <dt class="text-sm font-medium text-[#565651] sm:col-span-5">
                    <?= e((string) ($cond['label'] ?? '')) ?>
                  </dt>
                  <dd class="text-[15px] text-[#565651] sm:col-span-7">
                    <?= e((string) ($cond['value'] ?? '')) ?>
                  </dd>
                </div>
              <?php endforeach; ?>
            </dl>
            <div class="mt-6 flex flex-wrap items-center justify-between gap-4 bg-[#F5F4F0] p-5">
              <p class="max-w-sm text-sm leading-relaxed text-[#565651]">
                <?= e($st('specs_cta_text', '¿Evalúa este activo para un cliente corporativo o requerimiento directo? Solicite condiciones vigentes y respaldo técnico.')) ?>
              </p>
              <a
                href="#contacto"
                class="inline-flex min-h-[44px] items-center justify-center bg-[#1E3A2F] px-5 py-2.5 text-sm font-medium text-[#F5F4F0] transition-colors duration-150 hover:bg-[#142820] whitespace-nowrap shrink-0"
              >
                <?= e($st('specs_cta_button', 'Consultar condiciones')) ?>
              </a>
            </div>
          </div>
        </div>

        <?php if (!empty($docs)): ?>
        <div class="mt-10 border-t border-[#111210]/12 pt-8">
          <h3 class="font-display text-xl font-medium text-[#111210]">Documentos descargables</h3>
          <div class="mt-4 divide-y divide-[#111210]/10 border-y border-[#111210]/12">
            <?php foreach ($docs as $doc): ?>
              <a href="<?= e($doc['file_url']) ?>" download class="flex justify-between py-3.5 text-[15px] hover:underline">
                <span><?= e($doc['title']) ?></span><span class="font-mono text-xs text-[#8A6D46]">Descargar</span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </section>
    <?php endif; ?>

    <!-- 03. Espacios Interiores -->
    <?php if (($s['show_gallery'] ?? '1') === '1' && !empty($gallery)): ?>
    <section
      id="interiores"
      class="border-b border-[#111210]/12 bg-[#F5F4F0] py-12 lg:py-16"
    >
      <div class="mx-auto max-w-[1440px] px-6 lg:px-12">
        <div class="mb-8 flex items-baseline justify-between border-b border-[#111210]/12 pb-3">
          <span class="font-mono text-xs text-[#565651]">
            03. Espacios Interiores
          </span>
          <span class="text-xs text-[#565651]">
            <?= e($st('section_03_badge', 'Fotografía de recinto · Vista ampliable')) ?>
          </span>
        </div>

        <div class="mb-8 grid grid-cols-1 items-end gap-6 lg:grid-cols-12">
          <div class="lg:col-span-7">
            <h2 class="font-display text-3xl font-medium tracking-tight text-[#111210] sm:text-4xl [text-wrap:balance]">
              <?= e($st('gallery_title', 'Recintos habilitados con secuencia espacial funcional.')) ?>
            </h2>
          </div>
          <div class="lg:col-span-5 lg:text-right">
            <p class="text-[15px] leading-relaxed text-[#565651]">
              <?= e($st('gallery_subtitle', 'Seleccione cualquier fotografía para inspeccionarla a pantalla completa. Las imágenes se administran dinámicamente desde el módulo privado.')) ?>
            </p>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-3 lg:gap-8">
          <?php foreach ($gallery as $i => $g):
            $idxStr = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
          ?>
            <article class="group flex flex-col">
              <button
                type="button"
                class="gallery-open-btn relative block w-full overflow-hidden bg-[#ECEAE3] text-left focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#1E3A2F]"
                data-gallery-index="<?= $i ?>"
                aria-label="Ampliar imagen: <?= e($g['title']) ?>"
              >
                <div class="relative aspect-[4/3] w-full overflow-hidden">
                  <img
                    src="<?= e($g['image_url']) ?>"
                    alt="<?= e($g['title']) ?>"
                    class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.02]"
                  />
                  <div class="absolute right-3 bottom-3 flex h-9 w-9 items-center justify-center bg-[#111210]/80 text-[#F5F4F0] opacity-0 transition-opacity duration-200 group-hover:opacity-100">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" x2="14" y1="3" y2="10"/><line x1="3" x2="10" y1="21" y2="14"/></svg>
                  </div>
                </div>
              </button>

              <div class="mt-3.5 flex flex-1 flex-col border-t border-[#111210]/12 pt-3">
                <div class="flex items-baseline justify-between gap-2">
                  <div class="flex items-baseline gap-2.5">
                    <span class="font-mono text-xs text-[#8A6D46]">
                      <?= $idxStr ?>
                    </span>
                    <h3 class="font-display text-lg font-medium text-[#111210]">
                      <?= e($g['title']) ?>
                    </h3>
                  </div>
                </div>
                <p class="mt-1 text-xs font-mono text-[#565651]">
                  <?= e($g['program']) ?>
                </p>
                <p class="mt-2 text-[15px] leading-relaxed text-[#565651]">
                  <?= e($g['description']) ?>
                </p>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Fullscreen Architectural Lightbox -->
      <div
        id="galleryLightbox"
        role="dialog"
        aria-modal="true"
        aria-label="Galería ampliada"
        class="hidden fixed inset-0 z-50 flex flex-col justify-between bg-[#111210]/96 p-4 text-[#F5F4F0] sm:p-8"
      >
        <div class="flex items-center justify-between border-b border-[#F5F4F0]/15 pb-4">
          <div class="flex items-center gap-3 text-sm">
            <span id="lightboxCounter" class="font-mono text-[#8A6D46] tabular-nums">01 / 0<?= count($gallery) ?></span>
            <span aria-hidden="true">·</span>
            <span id="lightboxTitle"></span>
          </div>

          <button
            type="button"
            id="lightboxCloseBtn"
            aria-label="Cerrar vista ampliada"
            class="inline-flex h-11 w-11 items-center justify-center border border-[#F5F4F0]/20 text-[#F5F4F0] transition-colors hover:border-[#F5F4F0]"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
          </button>
        </div>

        <div class="relative my-4 flex flex-1 items-center justify-center overflow-hidden">
          <img
            id="lightboxImg"
            src=""
            alt=""
            class="max-h-[72vh] w-auto max-w-full object-contain"
          />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-[#F5F4F0]/15 pt-4">
          <p id="lightboxDesc" class="max-w-2xl text-[15px] text-[#F5F4F0]/85"></p>
          <div class="flex items-center gap-2">
            <button
              type="button"
              id="lightboxPrevBtn"
              aria-label="Fotografía anterior"
              class="inline-flex min-h-[44px] items-center gap-2 border border-[#F5F4F0]/25 px-4 py-2 text-xs font-medium text-[#F5F4F0] transition-colors hover:border-[#F5F4F0]"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
              <span>Anterior</span>
            </button>
            <button
              type="button"
              id="lightboxNextBtn"
              aria-label="Fotografía siguiente"
              class="inline-flex min-h-[44px] items-center gap-2 border border-[#F5F4F0]/25 px-4 py-2 text-xs font-medium text-[#F5F4F0] transition-colors hover:border-[#F5F4F0]"
            >
              <span>Siguiente</span>
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
            </button>
          </div>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <!-- 04. Planos y Distribución -->
    <?php if (($s['show_floorplan'] ?? '1') === '1' && $primaryPlan): ?>
    <section
      id="planos"
      class="border-b border-[#111210]/12 bg-[#FFFFFF] py-12 lg:py-16"
    >
      <div class="mx-auto max-w-[1440px] px-6 lg:px-12">
        <div class="mb-8 flex items-baseline justify-between border-b border-[#111210]/12 pb-3">
          <span class="font-mono text-xs text-[#565651]">
            04. Planos y Distribución
          </span>
          <span class="text-xs text-[#565651]">
            <?= e($st('floorplan_badge', 'Plano original · ' . ($s['unit_label'] ?? 'Piso 11 · Oficina 1101') . ' · ' . ($s['surface_sqm'] ?? '228') . ' m²')) ?>
          </span>
        </div>

        <div class="mb-8 flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
          <div>
            <h2 class="font-display text-3xl font-medium tracking-tight text-[#111210] sm:text-4xl [text-wrap:balance]">
              <?= e($primaryPlan['title'] ?: 'Planta arquitectónica original — Oficina 1101') ?>
            </h2>
            <p class="mt-3 max-w-2xl text-[15px] leading-relaxed text-[#565651] sm:text-base">
              <?= e($st('floorplan_intro', 'Explore cada recinto directamente sobre el plano original de ' . ($s['property_name'] ?? 'Burgos 80') . '. Haga clic sobre cualquier área o código del listado para inspeccionar su programa.')) ?>
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-3">
            <?php if ($primaryPlan['file_type'] !== 'pdf'): ?>
            <button
              type="button"
              id="blueprintZoomBtn"
              class="inline-flex min-h-[44px] items-center gap-2 border border-[#111210]/25 bg-[#FFFFFF] px-4 py-2 text-xs font-medium text-[#111210] transition-colors hover:border-[#111210] whitespace-nowrap shrink-0"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" x2="14" y1="3" y2="10"/><line x1="3" x2="10" y1="21" y2="14"/></svg>
              <span>Ampliar plano</span>
            </button>
            <?php endif; ?>
            <a
              href="<?= e($primaryPlan['file_url']) ?>"
              download="Plano_Original_<?= e($propNameSafe) ?>_<?= e($unitNameSafe) ?>.png"
              class="inline-flex min-h-[44px] items-center gap-2 border border-[#111210]/25 bg-[#F5F4F0] px-4 py-2 text-xs font-medium text-[#111210] transition-colors hover:border-[#111210] whitespace-nowrap shrink-0"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
              <span>Descargar plano PNG</span>
            </a>
            <button
              type="button"
              id="downloadSheetBtn"
              class="inline-flex min-h-[44px] items-center gap-2 bg-[#111210] px-4 py-2 text-xs font-medium text-[#F5F4F0] transition-colors hover:bg-[#1E3A2F] whitespace-nowrap shrink-0"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
              <span>Descargar ficha técnica</span>
            </button>
          </div>
        </div>

        <!-- Full-Width Interactive Original Blueprint -->
        <div class="border border-[#111210]/15 bg-[#FFFFFF] p-4 sm:p-8">
          <?php if ($primaryPlan['file_type'] === 'pdf'): ?>
            <iframe src="<?= e($primaryPlan['file_url']) ?>" class="h-[540px] w-full border-0" title="<?= e($primaryPlan['title']) ?>"></iframe>
          <?php else: ?>
            <div class="relative w-full overflow-hidden bg-[#FFFFFF]">
              <div class="relative w-full" style="aspect-ratio: <?= $bpAspectW ?> / <?= $bpAspectH ?>;">
                <img
                  src="<?= e($primaryPlan['file_url']) ?>"
                  alt="Plano arquitectónico original de <?= e($s['property_name'] ?? 'Burgos 80') ?> — <?= e($s['unit_label'] ?? 'Piso 11, Oficina 1101') ?>"
                  class="h-full w-full object-contain select-none"
                />
                <?php if (!empty($primaryZones)): ?>
                <svg
                  id="blueprintSvgInline"
                  viewBox="0 0 1000 <?= $bpViewBoxH ?>"
                  class="absolute inset-0 h-full w-full select-none"
                  role="group"
                  aria-label="Zonas interactivas sobre el plano original de <?= e($unitNumberDisplay ?: 'Oficina 1101') ?>"
                ></svg>
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>
          <div class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-[#111210]/10 pt-3 text-xs text-[#565651]">
            <span>
              Plano original <?= e($unitNumberDisplay ?: 'Oficina 1101') ?> · Haga clic en cualquier recinto o código<?= !empty($primaryZones) ? ' (' . e((string) ($primaryZones[0]['code'] ?? 'Z-01')) . ' a ' . e((string) ($primaryZones[count($primaryZones) - 1]['code'] ?? 'Z-09')) . ')' : '' ?>
            </span>
            <span class="font-mono tabular-nums">
              Superficie útil total: <?= e($s['surface_sqm'] ?? '228') ?> m²
            </span>
          </div>
        </div>

        <?php if (!empty($primaryZones)): $firstZone = $primaryZones[0]; ?>
        <!-- Selected Zone Detail + Clean Program Selector Strip -->
        <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12">
          <div class="bg-[#F5F4F0] p-6 sm:p-7 lg:col-span-5">
            <span id="zoneDetailMeta" class="font-mono text-xs text-[#8A6D46]">
              <?= e((string) $firstZone['code']) ?> · <?= e((string) $firstZone['category']) ?>
            </span>
            <h3 id="zoneDetailName" class="mt-2 font-display text-2xl font-medium text-[#111210]">
              <?= e((string) $firstZone['name']) ?>
            </h3>
            <p id="zoneDetailDesc" class="mt-3 text-[15px] leading-relaxed text-[#565651]">
              <?= e((string) $firstZone['description']) ?>
            </p>
          </div>

          <div class="lg:col-span-7">
            <p class="mb-3 text-sm font-medium text-[#565651]">
              Distribución de recintos en planta (<?= e($unitNumberDisplay ?: 'Oficina 1101') ?>)
            </p>
            <div id="zoneButtonsGrid" class="grid grid-cols-1 gap-2 sm:grid-cols-3">
              <?php foreach ($primaryZones as $zi => $zone):
                $active = $zi === 0;
              ?>
                <button
                  type="button"
                  data-zone-id="<?= e((string) $zone['id']) ?>"
                  class="zone-btn flex min-h-[48px] items-center justify-between border px-3.5 py-2.5 text-left text-sm font-medium transition-colors <?= $active ? 'border-[#1E3A2F] bg-[#1E3A2F] text-[#F5F4F0]' : 'border-[#111210]/15 bg-[#FFFFFF] text-[#111210] hover:border-[#111210]/50' ?>"
                >
                  <span class="truncate pr-2"><?= e((string) $zone['name']) ?></span>
                  <span class="zone-code font-mono shrink-0 <?= $active ? 'text-[#ECEAE3]' : 'text-[#8A6D46]' ?>">
                    <?= e((string) $zone['code']) ?>
                  </span>
                </button>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        <?php endif; ?>

        <?php if (count($plans) > 1): ?>
        <div class="mt-10 space-y-6">
          <?php foreach (array_slice($plans, 1) as $extraPlan): ?>
            <div class="border border-[#111210]/15 p-6">
              <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
                <h3 class="font-display text-2xl font-medium"><?= e($extraPlan['title']) ?></h3>
                <a href="<?= e($extraPlan['file_url']) ?>" download class="bg-[#111210] px-4 py-2 text-xs font-medium text-[#F5F4F0]">Descargar plano</a>
              </div>
              <?php if ($extraPlan['file_type'] === 'pdf'): ?>
                <iframe src="<?= e($extraPlan['file_url']) ?>" class="h-[540px] w-full border-0" title="<?= e($extraPlan['title']) ?>"></iframe>
              <?php else: ?>
                <img src="<?= e($extraPlan['file_url']) ?>" alt="<?= e($extraPlan['title']) ?>" class="w-full h-auto" />
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

      <!-- Fullscreen Blueprint Modal -->
      <?php if ($primaryPlan['file_type'] !== 'pdf'): ?>
      <div
        id="blueprintModal"
        role="dialog"
        aria-modal="true"
        aria-label="Vista ampliada de plano original Piso <?= e($s['floor_number'] ?? '11') ?>"
        class="hidden fixed inset-0 z-50 flex flex-col justify-between bg-[#111210]/96 p-4 text-[#F5F4F0] sm:p-8"
      >
        <div class="flex items-center justify-between border-b border-[#F5F4F0]/15 pb-4">
          <span class="font-mono text-xs">
            Plano Original · <?= e($s['property_name'] ?? 'Burgos 80') ?> · <?= e(str_replace('·', '—', (string) ($s['unit_label'] ?? 'Piso 11 — Oficina 1101'))) ?> · <?= e($s['surface_sqm'] ?? '228') ?> m²
          </span>
          <button
            type="button"
            id="blueprintModalCloseBtn"
            aria-label="Cerrar plano ampliado"
            class="inline-flex h-11 w-11 items-center justify-center border border-[#F5F4F0]/20 text-[#F5F4F0] hover:border-[#F5F4F0]"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
          </button>
        </div>
        <div class="my-4 flex flex-1 items-center justify-center bg-[#FFFFFF] p-4 sm:p-8">
          <div class="relative w-full max-w-[1320px] overflow-hidden bg-[#FFFFFF]">
            <div class="relative w-full" style="aspect-ratio: <?= $bpAspectW ?> / <?= $bpAspectH ?>;">
              <img
                src="<?= e($primaryPlan['file_url']) ?>"
                alt="Plano arquitectónico original ampliado"
                class="h-full w-full object-contain select-none"
              />
              <?php if (!empty($primaryZones)): ?>
              <svg
                id="blueprintSvgModal"
                viewBox="0 0 1000 <?= $bpViewBoxH ?>"
                class="absolute inset-0 h-full w-full select-none"
                role="group"
                aria-label="Zonas interactivas sobre el plano ampliado"
              ></svg>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-[#F5F4F0]/15 pt-4 text-xs text-[#F5F4F0]/80">
          <span id="blueprintModalSelectedLabel">
            <?php if (!empty($primaryZones)): ?>Recinto seleccionado: <?= e((string) $primaryZones[0]['code']) ?> — <?= e((string) $primaryZones[0]['name']) ?><?php endif; ?>
          </span>
          <div class="flex items-center gap-3">
            <a
              href="<?= e($primaryPlan['file_url']) ?>"
              download="Plano_Original_<?= e($propNameSafe) ?>_<?= e($unitNameSafe) ?>.png"
              class="inline-flex min-h-[44px] items-center gap-2 border border-[#F5F4F0]/30 px-4 py-2 text-xs font-medium text-[#F5F4F0]"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
              <span>Descargar PNG</span>
            </a>
            <button
              type="button"
              id="downloadSheetModalBtn"
              class="inline-flex min-h-[44px] items-center gap-2 bg-[#F5F4F0] px-4 py-2 text-xs font-medium text-[#111210]"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
              <span>Descargar ficha técnica</span>
            </button>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <!-- 05. Ubicación y Conectividad -->
    <?php if (($s['show_location'] ?? '1') === '1'): ?>
    <section
      id="ubicacion"
      class="border-b border-[#111210]/12 bg-[#F5F4F0] py-12 lg:py-16"
    >
      <div class="mx-auto max-w-[1440px] px-6 lg:px-12">
        <div class="mb-8 flex items-baseline justify-between border-b border-[#111210]/12 pb-3">
          <span class="font-mono text-xs text-[#565651]">
            05. Ubicación y Conectividad
          </span>
          <span class="text-xs text-[#565651]">
            <?= e($st('section_05_badge', 'Calle Burgos 80, Las Condes')) ?>
          </span>
        </div>

        <div class="grid grid-cols-1 items-stretch gap-10 lg:grid-cols-12">
          <!-- Interactive Google Map Container -->
          <div class="lg:col-span-7">
            <div class="border border-[#111210]/15 bg-[#FFFFFF] p-3 sm:p-4">
              <div id="gmapWrapper" class="h-[400px] w-full overflow-hidden bg-[#ECEAE3] lg:h-[500px]">
                <?php if ($mapsKey !== ''): ?>
                  <div id="gmap" class="h-full w-full"></div>
                <?php else: ?>
                  <div class="flex h-full w-full flex-col items-center justify-center p-6 text-center">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6 text-[#565651]" aria-hidden="true"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/></svg>
                    <p class="mt-3 text-sm font-medium text-[#111210]">
                      Google Maps pendiente de clave API
                    </p>
                    <p class="mt-1 max-w-sm text-xs text-[#565651]">
                      Configure la API Key de Google Maps en /admin para visualizar el mapa interactivo de <?= e($s['address'] ?? 'Calle Burgos 80') ?>.
                    </p>
                  </div>
                <?php endif; ?>
              </div>

              <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-[#565651]">
                <span id="mapSelectedSummary">
                  Entorno corporativo · <?= e($s['address'] ?? 'Las Condes, Santiago') ?>
                </span>
                <a
                  id="mapExternalLink"
                  href="#"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="hidden inline-flex items-center gap-1 font-medium text-[#1E3A2F] hover:underline"
                >
                  <span>Abrir en Google Maps</span>
                  <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3" aria-hidden="true"><path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>
                </a>
              </div>
              <p id="mapResolveError" class="hidden mt-2 text-xs text-[#9A3412]"></p>
            </div>
          </div>

          <!-- Connectivity & Surroundings Detail -->
          <div class="flex flex-col justify-between lg:col-span-5">
            <div>
              <h2 class="font-display text-3xl font-medium tracking-tight text-[#111210] sm:text-4xl [text-wrap:balance]">
                <?= e($st('location_title', 'Conectividad directa en el corredor Apoquindo.')) ?>
              </h2>
              <p class="mt-4 text-[17px] leading-relaxed text-[#565651]">
                <?= nl2br(e($st('location_body', 'Ubicado en Calle Burgos 80, comuna de Las Condes, con acceso inmediato a Avenida Apoquindo y conectividad mediante Línea 1 de Metro a través de las estaciones Alcántara y Escuela Militar.'))) ?>
              </p>

              <div id="connectivityList" class="mt-6 divide-y divide-[#111210]/10 border-y border-[#111210]/12">
                <?php foreach ($connectivity as $ci => $pt):
                  $ptId = (string) ($pt['id'] ?? ('pt-' . $ci));
                  $isFirst = $ci === 0;
                ?>
                  <button
                    type="button"
                    data-conn-id="<?= e($ptId) ?>"
                    class="connectivity-btn flex min-h-[60px] w-full items-start justify-between gap-4 px-4 py-3.5 text-left transition-colors <?= $isFirst ? 'bg-[#FFFFFF]' : 'hover:bg-[#FFFFFF]/60' ?>"
                  >
                    <div>
                      <p class="conn-title text-[15px] font-medium text-[#111210]">
                        <?= e((string) ($pt['label'] ?? '')) ?>
                      </p>
                      <p class="conn-addr mt-1 text-sm text-[#565651]">
                        <?= e((string) ($pt['contextNote'] ?? $pt['query'] ?? '')) ?>
                      </p>
                    </div>
                    <span class="font-mono text-xs text-[#8A6D46] whitespace-nowrap shrink-0">
                      <?= e((string) ($pt['category'] ?? '')) ?>
                    </span>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>

            <p class="mt-5 text-sm text-[#565651]">
              <?= e($st('location_hint', 'Seleccione cualquier punto de conectividad para centrar el mapa de Google y consultar su dirección verificada.')) ?>
            </p>
          </div>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <!-- 06. Información para Brokers y Contacto Comercial -->
    <?php if (($s['show_broker'] ?? '1') === '1'): ?>
    <section id="contacto" class="border-b border-[#111210]/12 bg-[#FFFFFF] py-12 lg:py-16">
      <div class="mx-auto max-w-[1440px] px-6 lg:px-12">
        <div class="mb-8 flex items-baseline justify-between border-b border-[#111210]/12 pb-3">
          <span class="font-mono text-xs text-[#565651]">
            06. Información para Brokers y Contacto Comercial
          </span>
          <span class="text-xs text-[#565651]">
            <?= e($st('section_06_badge', 'Atención directa · ' . ($s['brand_name'] ?? 'AD Capital'))) ?>
          </span>
        </div>

        <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-14">
          <!-- Broker Briefing Column -->
          <div class="flex flex-col justify-between lg:col-span-5">
            <div>
              <h2 class="font-display text-3xl font-medium tracking-tight text-[#111210] sm:text-4xl [text-wrap:balance]">
                <?= e($st('broker_title', 'Antecedentes técnicos y coordinación para brokers y empresas.')) ?>
              </h2>

              <p class="mt-4 text-[17px] leading-relaxed text-[#565651]">
                <?php if (trim((string) ($s['broker_body'] ?? '')) !== ''): ?>
                  <?= nl2br(e((string) $s['broker_body'])) ?>
                <?php else: ?>
                  Esta ficha digital reúne los antecedentes verificados de
                  <strong class="font-medium text-[#111210]">
                    <?= e($s['property_name'] ?? 'Burgos 80') ?>, Piso <?= e($s['floor_number'] ?? '11') ?>, <?= e($unitNumberDisplay ?: 'Oficina 1101') ?> (<?= e($s['surface_sqm'] ?? '228') ?> m²)
                  </strong>
                  para facilitar su evaluación preliminar y presentación ante comités ejecutivos o mandantes.
                <?php endif; ?>
              </p>

              <div class="mt-6 divide-y divide-[#111210]/10 border-y border-[#111210]/12">
                <?php foreach ($brokerCards as $card): ?>
                <div class="py-3.5">
                  <p class="text-[15px] font-medium text-[#111210]">
                    <?= e((string) ($card['title'] ?? '')) ?>
                  </p>
                  <p class="mt-1 text-sm leading-relaxed text-[#565651]">
                    <?= e((string) ($card['description'] ?? '')) ?>
                  </p>
                </div>
                <?php endforeach; ?>
              </div>

              <div class="mt-8 flex flex-wrap gap-3">
                <button
                  type="button"
                  data-quick-reason="Consultar condiciones comerciales"
                  class="quick-reason-btn inline-flex min-h-[44px] items-center gap-2 border border-[#111210]/25 bg-[#F5F4F0] px-4 py-2 text-xs font-medium text-[#111210] transition-colors hover:border-[#111210]"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>
                  <span><?= e($st('broker_cta_1_label', 'Solicitar condiciones')) ?></span>
                </button>
                <button
                  type="button"
                  data-quick-reason="Coordinar visita"
                  class="quick-reason-btn inline-flex min-h-[44px] items-center border border-[#111210]/25 bg-[#FFFFFF] px-4 py-2 text-xs font-medium text-[#111210] transition-colors hover:border-[#111210]"
                >
                  <?= e($st('broker_cta_2_label', 'Agendar visita al Piso ' . ($s['floor_number'] ?? '11'))) ?>
                </button>
              </div>
            </div>

            <div class="mt-8 border-t border-[#111210]/12 pt-5 text-sm text-[#565651]">
              <p class="font-medium text-[#111210]">
                Inmueble en consulta
              </p>
              <p class="mt-1">
                <?= e($s['address'] ?? '') ?> · <?= e($s['unit_label'] ?? '') ?> · <?= e($s['surface_sqm'] ?? '') ?> m²
              </p>
            </div>
          </div>

          <!-- Lead Capture Form Column -->
          <div id="formulario-contacto" class="lg:col-span-7">
            <div class="border border-[#111210]/15 bg-[#F5F4F0] p-6 sm:p-8">
              <!-- Post-Submit Confirmation Card (matches React) -->
              <div id="leadConfirmationCard" class="hidden space-y-6" data-testid="lead-confirmation">
                <div class="flex items-start gap-4 border-b border-[#111210]/12 pb-6">
                  <div class="flex h-10 w-10 shrink-0 items-center justify-center bg-[#1E3A2F] text-[#F5F4F0]">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                  </div>
                  <div>
                    <p class="font-mono text-xs text-[#8A6D46]">
                      Solicitud registrada · <span id="confOficina"><?= e($oficinaId) ?></span>
                    </p>
                    <h3 class="mt-1 font-display text-2xl font-medium text-[#111210]">
                      Antecedentes enviados correctamente
                    </h3>
                    <p class="mt-2 text-sm leading-relaxed text-[#565651]">
                      Su solicitud quedó registrada con éxito. Nuestro equipo comercial tomará contacto a la brevedad para enviar la ficha y coordinar su requerimiento.
                    </p>
                  </div>
                </div>

                <dl class="divide-y divide-[#111210]/10 border-b border-[#111210]/12 text-xs">
                  <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                    <dt class="text-[#565651]">Identificador (lead_id)</dt>
                    <dd id="confLeadId" class="font-mono text-[#111210] sm:col-span-2"></dd>
                  </div>
                  <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                    <dt class="text-[#565651]">Inmueble consultado</dt>
                    <dd id="confProperty" class="font-medium text-[#111210] sm:col-span-2"></dd>
                  </div>
                  <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                    <dt class="text-[#565651]">Contacto y cargo</dt>
                    <dd id="confContact" class="text-[#111210] sm:col-span-2"></dd>
                  </div>
                  <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                    <dt class="text-[#565651]">Superficie / plazo</dt>
                    <dd id="confSpace" class="text-[#111210] sm:col-span-2"></dd>
                  </div>
                  <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                    <dt class="text-[#565651]">Motivo</dt>
                    <dd id="confReason" class="text-[#111210] sm:col-span-2"></dd>
                  </div>
                  <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                    <dt class="text-[#565651]">Fecha y origen</dt>
                    <dd id="confMeta" class="font-mono text-[#111210] sm:col-span-2"></dd>
                  </div>
                </dl>

                <button
                  type="button"
                  id="leadResetViewBtn"
                  class="inline-flex min-h-[44px] items-center border border-[#111210]/25 bg-[#FFFFFF] px-5 py-2.5 text-xs font-medium text-[#111210] transition-colors hover:border-[#111210]"
                >
                  Enviar otra consulta
                </button>
              </div>

              <form id="leadForm" class="space-y-6">
                <div>
                  <h3 class="font-display text-2xl font-medium text-[#111210]">
                    <?= e($st('form_title', 'Solicitud de información comercial')) ?>
                  </h3>
                  <p class="mt-1 text-xs text-[#565651]">
                    <?= e($st('form_subtitle', 'Complete los datos para recibir ficha comercial o coordinar visita a ' . ($unitNumberDisplay ?: 'Oficina 1101') . '.')) ?>
                  </p>
                </div>

                <!-- Hidden Attribution & Tracking Fields -->
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
                <input type="hidden" name="utm_source" id="hf_utm_source" value="" />
                <input type="hidden" name="utm_medium" id="hf_utm_medium" value="" />
                <input type="hidden" name="utm_campaign" id="hf_utm_campaign" value="" />
                <input type="hidden" name="utm_content" id="hf_utm_content" value="" />
                <input type="hidden" name="utm_term" id="hf_utm_term" value="" />
                <input type="hidden" name="gclid" id="hf_gclid" value="" />
                <input type="hidden" name="fbclid" id="hf_fbclid" value="" />
                <input type="hidden" name="li_fat_id" id="hf_li_fat_id" value="" />
                <input type="hidden" name="_fbc" id="hf_fbc" value="" />
                <input type="hidden" name="_fbp" id="hf_fbp" value="" />
                <input type="hidden" name="oficina" id="hf_oficina" value="<?= e($oficinaId) ?>" />
                <input type="hidden" name="page_url" id="hf_page_url" value="" />
                <input type="hidden" name="referrer" id="hf_referrer" value="" />
                <input type="hidden" name="fecha_hora" id="hf_fecha_hora" value="" />
                <input type="hidden" name="lead_id" id="hf_lead_id" value="" />
                <input type="hidden" name="perfil" id="hf_perfil" value="Broker inmobiliario" />
                <input type="hidden" name="motivo" id="hf_motivo" value="Solicitar información" />
                <input type="hidden" name="plazo_mudanza" id="hf_plazo_mudanza" value="Menos de 3 meses" />
                <div class="hidden" aria-hidden="true">
                  <label for="company_fax">Fax</label>
                  <input id="company_fax" type="text" name="company_fax" tabindex="-1" autocomplete="off" />
                </div>

                <!-- Profile Segmented Selector -->
                <div>
                  <span class="block text-xs font-medium text-[#111210]">
                    Perfil del solicitante
                  </span>
                  <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <button
                      type="button"
                      data-seg-group="perfil"
                      data-seg-value="Broker inmobiliario"
                      aria-pressed="true"
                      class="seg-btn min-h-[44px] border border-[#1E3A2F] bg-[#1E3A2F] px-4 py-2.5 text-left text-xs font-medium text-[#F5F4F0] transition-colors"
                    >
                      Broker inmobiliario
                    </button>
                    <button
                      type="button"
                      data-seg-group="perfil"
                      data-seg-value="Empresa interesada"
                      aria-pressed="false"
                      class="seg-btn min-h-[44px] border border-[#111210]/20 bg-[#FFFFFF] px-4 py-2.5 text-left text-xs font-medium text-[#111210] transition-colors hover:border-[#111210]/50"
                    >
                      Empresa interesada
                    </button>
                  </div>
                </div>

                <!-- Reason Segmented Selector -->
                <div>
                  <span class="block text-xs font-medium text-[#111210]">
                    Motivo de la consulta
                  </span>
                  <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-3">
                    <button
                      type="button"
                      data-seg-group="motivo"
                      data-seg-value="Solicitar información"
                      aria-pressed="true"
                      class="seg-btn min-h-[44px] border border-[#111210] bg-[#111210] px-3 py-2 text-left text-xs font-medium text-[#F5F4F0] transition-colors"
                    >
                      Solicitar información
                    </button>
                    <button
                      type="button"
                      data-seg-group="motivo"
                      data-seg-value="Consultar condiciones comerciales"
                      aria-pressed="false"
                      class="seg-btn min-h-[44px] border border-[#111210]/20 bg-[#FFFFFF] px-3 py-2 text-left text-xs font-medium text-[#111210] transition-colors hover:border-[#111210]/50"
                    >
                      Consultar condiciones comerciales
                    </button>
                    <button
                      type="button"
                      data-seg-group="motivo"
                      data-seg-value="Coordinar visita"
                      aria-pressed="false"
                      class="seg-btn min-h-[44px] border border-[#111210]/20 bg-[#FFFFFF] px-3 py-2 text-left text-xs font-medium text-[#111210] transition-colors hover:border-[#111210]/50"
                    >
                      Coordinar visita
                    </button>
                  </div>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                  <div>
                    <label for="fullName" class="block text-xs font-medium text-[#111210]">
                      Nombre y apellido
                    </label>
                    <input
                      id="fullName"
                      name="nombre"
                      type="text"
                      required
                      autocomplete="name"
                      placeholder="Ej. Carolina Valdivia"
                      class="mt-1.5 min-h-[44px] w-full border border-[#111210]/20 bg-[#FFFFFF] px-3.5 py-2.5 text-sm text-[#111210] placeholder:text-[#565651]/60 focus:border-[#1E3A2F] focus:outline-none"
                    />
                  </div>
                  <div>
                    <label for="email" class="block text-xs font-medium text-[#111210]">
                      Email corporativo
                    </label>
                    <input
                      id="email"
                      name="email"
                      type="email"
                      required
                      autocomplete="email"
                      placeholder="nombre@empresa.cl"
                      class="mt-1.5 min-h-[44px] w-full border border-[#111210]/20 bg-[#FFFFFF] px-3.5 py-2.5 text-sm text-[#111210] placeholder:text-[#565651]/60 focus:border-[#1E3A2F] focus:outline-none"
                    />
                  </div>
                  <div>
                    <label for="phone" class="block text-xs font-medium text-[#111210]">
                      Teléfono / WhatsApp
                    </label>
                    <input
                      id="phone"
                      name="telefono"
                      type="tel"
                      required
                      autocomplete="tel"
                      placeholder="+56 9 0000 0000"
                      class="mt-1.5 min-h-[44px] w-full border border-[#111210]/20 bg-[#FFFFFF] px-3.5 py-2.5 text-sm text-[#111210] placeholder:text-[#565651]/60 focus:border-[#1E3A2F] focus:outline-none"
                    />
                  </div>
                  <div>
                    <label for="organization" class="block text-xs font-medium text-[#111210]">
                      Empresa o corredora
                    </label>
                    <input
                      id="organization"
                      name="empresa"
                      type="text"
                      required
                      autocomplete="organization"
                      placeholder="Ej. Consultora / Empresa"
                      class="mt-1.5 min-h-[44px] w-full border border-[#111210]/20 bg-[#FFFFFF] px-3.5 py-2.5 text-sm text-[#111210] placeholder:text-[#565651]/60 focus:border-[#1E3A2F] focus:outline-none"
                    />
                  </div>
                  <div>
                    <label for="jobTitle" class="block text-xs font-medium text-[#111210]">
                      Cargo
                    </label>
                    <input
                      id="jobTitle"
                      name="cargo"
                      type="text"
                      required
                      autocomplete="organization-title"
                      placeholder="Ej. Gerente de Administración / Broker"
                      class="mt-1.5 min-h-[44px] w-full border border-[#111210]/20 bg-[#FFFFFF] px-3.5 py-2.5 text-sm text-[#111210] placeholder:text-[#565651]/60 focus:border-[#1E3A2F] focus:outline-none"
                    />
                  </div>
                  <div>
                    <label for="spaceNeed" class="block text-xs font-medium text-[#111210]">
                      m² o N° de personas que necesitan
                    </label>
                    <input
                      id="spaceNeed"
                      name="necesidad_espacio"
                      type="text"
                      required
                      placeholder="Ej. 220 m² o 18 personas"
                      class="mt-1.5 min-h-[44px] w-full border border-[#111210]/20 bg-[#FFFFFF] px-3.5 py-2.5 text-sm text-[#111210] placeholder:text-[#565651]/60 focus:border-[#1E3A2F] focus:outline-none"
                    />
                  </div>
                </div>

                <!-- Move Timeline Segmented Selector -->
                <div>
                  <span class="block text-xs font-medium text-[#111210]">
                    Plazo de mudanza
                  </span>
                  <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-3">
                    <button
                      type="button"
                      data-seg-group="plazo_mudanza"
                      data-seg-value="Menos de 3 meses"
                      aria-pressed="true"
                      class="seg-btn min-h-[44px] border border-[#1E3A2F] bg-[#1E3A2F] px-3 py-2 text-left text-xs font-medium text-[#F5F4F0] transition-colors"
                    >
                      Menos de 3 meses
                    </button>
                    <button
                      type="button"
                      data-seg-group="plazo_mudanza"
                      data-seg-value="3-6 meses"
                      aria-pressed="false"
                      class="seg-btn min-h-[44px] border border-[#111210]/20 bg-[#FFFFFF] px-3 py-2 text-left text-xs font-medium text-[#111210] transition-colors hover:border-[#111210]/50"
                    >
                      3-6 meses
                    </button>
                    <button
                      type="button"
                      data-seg-group="plazo_mudanza"
                      data-seg-value="Más de 6 meses"
                      aria-pressed="false"
                      class="seg-btn min-h-[44px] border border-[#111210]/20 bg-[#FFFFFF] px-3 py-2 text-left text-xs font-medium text-[#111210] transition-colors hover:border-[#111210]/50"
                    >
                      Más de 6 meses
                    </button>
                  </div>
                </div>

                <div>
                  <label for="message" class="block text-xs font-medium text-[#111210]">
                    Mensaje opcional
                  </label>
                  <textarea
                    id="message"
                    name="mensaje"
                    rows="3"
                    placeholder="Indique disponibilidad horaria sugerida o requerimientos técnicos específicos de su cliente."
                    class="mt-1.5 w-full border border-[#111210]/20 bg-[#FFFFFF] px-3.5 py-2.5 text-sm text-[#111210] placeholder:text-[#565651]/60 focus:border-[#1E3A2F] focus:outline-none"
                  ></textarea>
                </div>

                <div class="flex items-start gap-3">
                  <input
                    id="consent"
                    name="consentimiento"
                    type="checkbox"
                    value="1"
                    required
                    class="mt-1 h-4 w-4 accent-[#1E3A2F]"
                  />
                  <label for="consent" class="text-sm leading-relaxed text-[#565651]">
                    <?= e($st('form_consent_text', 'Autorizo el tratamiento de mis datos de contacto por parte de ' . ($s['brand_name'] ?? 'AD Capital') . ' exclusivamente para gestionar esta consulta comercial sobre ' . ($s['property_name'] ?? 'Burgos 80') . '.')) ?>
                  </label>
                </div>

                <div id="leadFeedback" role="alert" class="hidden border border-[#9A3412]/40 bg-[#9A3412]/8 px-4 py-3 text-xs font-medium text-[#9A3412]"></div>

                <div class="flex flex-wrap items-center justify-between gap-4 border-t border-[#111210]/12 pt-5">
                  <span class="font-mono text-[11px] text-[#565651]">
                    <?= e($s['property_name'] ?? 'Burgos 80') ?> · <?= e(str_replace(' · ', ', ', (string) ($s['unit_label'] ?? 'Piso 11, Oficina 1101'))) ?>
                  </span>
                  <button
                    type="submit"
                    id="leadSubmitBtn"
                    class="inline-flex min-h-[44px] items-center justify-center bg-[#111210] px-6 py-3 text-xs font-medium text-[#F5F4F0] transition-colors duration-150 hover:bg-[#1E3A2F] disabled:opacity-60 whitespace-nowrap shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1E3A2F]"
                  >
                    Enviar solicitud comercial
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </section>
    <?php endif; ?>
  </main>

  <!-- Footer -->
  <footer class="bg-[#111210] py-12 text-[#F5F4F0]">
    <div class="mx-auto max-w-[1440px] px-6 lg:px-12">
      <div class="grid grid-cols-1 gap-8 border-b border-[#F5F4F0]/15 pb-8 md:grid-cols-12">
        <div class="md:col-span-5">
          <p class="font-display text-xl font-semibold tracking-tight">
            <?= e(strtoupper($s['brand_name'] ?? 'AD CAPITAL')) ?>
          </p>
          <p class="mt-3 max-w-sm text-[15px] leading-relaxed text-[#F5F4F0]/80">
            <?= e($st('footer_description', 'Comercialización de activos de oficinas corporativas en Santiago de Chile.')) ?>
          </p>
        </div>

        <div class="md:col-span-4">
          <p class="text-xs font-medium text-[#F5F4F0]/60">Inmueble</p>
          <p class="mt-2 text-sm text-[#F5F4F0]">
            <?= e($s['property_name'] ?? 'Burgos 80') ?> — <?= e($s['unit_label'] ?? '') ?>
          </p>
          <p class="mt-1 text-xs text-[#F5F4F0]/70">
            <?= e($s['address'] ?? '') ?>
          </p>
        </div>

        <div class="md:col-span-3">
          <p class="text-xs font-medium text-[#F5F4F0]/60">Navegación</p>
          <ul class="mt-2 space-y-2 text-xs text-[#F5F4F0]/80">
            <li><a href="#inmueble" class="hover:text-[#FFFFFF]">El Inmueble</a></li>
            <li><a href="#superficies" class="hover:text-[#FFFFFF]">Superficies y Especificaciones</a></li>
            <li><a href="#interiores" class="hover:text-[#FFFFFF]">Espacios Interiores</a></li>
            <li><a href="#planos" class="hover:text-[#FFFFFF]">Planos Piso <?= e($s['floor_number'] ?? '11') ?></a></li>
            <li><a href="#contacto" class="hover:text-[#FFFFFF]">Contacto Comercial</a></li>
          </ul>
        </div>
      </div>

      <div class="mt-8 flex flex-wrap items-center justify-between gap-4 text-xs text-[#F5F4F0]/60">
        <p>© <?= date('Y') ?> <?= e($s['brand_name'] ?? 'AD Capital') ?>. Todos los derechos reservados.</p>
        <div class="flex items-center gap-6">
          <button
            type="button"
            id="privacyOpenBtn"
            class="underline underline-offset-4 hover:text-[#F5F4F0]"
          >
            <?= e($st('privacy_modal_title', 'Privacidad y tratamiento de datos')) ?>
          </button>
        </div>
      </div>
    </div>

    <!-- Privacy Dialog Modal -->
    <div
      id="privacyModal"
      role="dialog"
      aria-modal="true"
      aria-label="Política de privacidad y tratamiento de datos"
      class="hidden fixed inset-0 z-50 flex items-center justify-center bg-[#111210]/85 p-4"
    >
      <div class="w-full max-w-lg border border-[#111210]/20 bg-[#F5F4F0] p-6 text-[#111210] sm:p-8">
        <div class="flex items-start justify-between gap-4 border-b border-[#111210]/12 pb-4">
          <h3 class="font-display text-xl font-medium">
            <?= e($st('privacy_modal_title', 'Privacidad y tratamiento de datos')) ?>
          </h3>
          <button
            type="button"
            id="privacyCloseIconBtn"
            aria-label="Cerrar aviso legal"
            class="inline-flex h-10 w-10 items-center justify-center text-[#111210]"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
          </button>
        </div>
        <div class="mt-4 space-y-3 text-sm leading-relaxed text-[#565651]">
          <p>
            <?= nl2br(e($st('privacy_modal_p1', 'Los antecedentes proporcionados a través del formulario comercial de ' . ($s['property_name'] ?? 'Burgos 80') . ' son utilizados exclusivamente por ' . ($s['brand_name'] ?? 'AD Capital') . ' para atender consultas de arriendo corporativo, entregar fichas técnicas y coordinar visitas.'))) ?>
          </p>
          <p>
            <?= nl2br(e($st('privacy_modal_p2', 'En la implementación productiva definitiva, los scripts de medición y consentimiento se activarán conforme a las preferencias de privacidad configuradas en el administrador del sitio.'))) ?>
          </p>
        </div>
        <div class="mt-6 flex justify-end">
          <button
            type="button"
            id="privacyCloseBtn"
            class="min-h-[44px] bg-[#111210] px-5 py-2.5 text-xs font-medium text-[#F5F4F0]"
          >
            Entendido
          </button>
        </div>
      </div>
    </div>
  </footer>
</div>

<!-- Tracking & Lead Form Script (Preserved) -->
<script>
const TRACKING_CFG = {
  oficinaId: <?= json_encode($oficinaId) ?>,
  metaPixelId: <?= json_encode($metaPixelId) ?>,
  linkedinPartnerId: <?= json_encode($linkedinPartnerId) ?>,
  googleTagIds: <?= json_encode($googleTagIds, JSON_UNESCAPED_UNICODE) ?>
};
const ATTR_KEYS = ['utm_source','utm_medium','utm_campaign','utm_content','utm_term','gclid','fbclid','li_fat_id'];
const ATTR_COOKIE = 'adcapital_attribution';

function readCookie(name) {
  const parts = document.cookie ? document.cookie.split(';') : [];
  for (const p of parts) {
    const idx = p.indexOf('=');
    if (idx === -1) continue;
    if (p.slice(0, idx).trim() === name) {
      try { return decodeURIComponent(p.slice(idx + 1).trim()); } catch { return p.slice(idx + 1).trim(); }
    }
  }
  return '';
}

function write90DayCookie(name, value) {
  const host = window.location.hostname;
  const domainPart = (host === 'adcapital.cl' || host.endsWith('.adcapital.cl')) ? '; domain=.adcapital.cl' : '';
  const securePart = window.location.protocol === 'https:' ? '; Secure' : '';
  document.cookie = `${name}=${encodeURIComponent(value)}; path=/; max-age=7776000${domainPart}; SameSite=Lax${securePart}`;
}

function captureAttribution() {
  let saved = {};
  try { saved = JSON.parse(readCookie(ATTR_COOKIE) || '{}') || {}; } catch { saved = {}; }
  const params = new URLSearchParams(window.location.search);
  let changed = false;
  const data = { referrer: document.referrer || saved.referrer || 'Acceso directo' };
  ATTR_KEYS.forEach(k => {
    const v = (params.get(k) || '').trim();
    if (v) { data[k] = v; changed = true; }
    else { data[k] = saved[k] || ''; }
  });
  if (changed || !readCookie(ATTR_COOKIE)) {
    write90DayCookie(ATTR_COOKIE, JSON.stringify(data));
  }
  data.fbc = readCookie('_fbc');
  data.fbp = readCookie('_fbp');
  data.page_url = window.location.href;
  data.fecha_hora = new Date().toISOString();
  return data;
}

function syncHiddenFields(attr) {
  ATTR_KEYS.forEach(k => {
    const el = document.getElementById('hf_' + k);
    if (el) el.value = attr[k] || '';
  });
  const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val || ''; };
  setVal('hf_fbc', attr.fbc);
  setVal('hf_fbp', attr.fbp);
  setVal('hf_oficina', TRACKING_CFG.oficinaId);
  setVal('hf_page_url', attr.page_url);
  setVal('hf_referrer', attr.referrer);
  setVal('hf_fecha_hora', attr.fecha_hora);
}

function isRealTagId(v) {
  if (!v) return false;
  const u = String(v).trim().toUpperCase();
  return u !== '' && !u.includes('XXXX') && !u.startsWith('TU_') && !u.includes('PLACEHOLDER');
}

function getValidGoogleTagIds() {
  const list = Array.isArray(TRACKING_CFG.googleTagIds) ? TRACKING_CFG.googleTagIds : [];
  return list.filter(isRealTagId).map(v => String(v).trim());
}

function initTags() {
  window.dataLayer = window.dataLayer || [];
  if (isRealTagId(TRACKING_CFG.metaPixelId) && !window.fbq) {
    const fbq = function(){ fbq.callMethod ? fbq.callMethod.apply(fbq, arguments) : fbq.queue.push(arguments); };
    fbq.queue = []; fbq.loaded = true; fbq.version = '2.0'; fbq.push = fbq;
    window.fbq = fbq; window._fbq = fbq;
    const s = document.createElement('script'); s.async = true; s.src = 'https://connect.facebook.net/en_US/fbevents.js';
    document.head.appendChild(s);
    window.fbq('init', TRACKING_CFG.metaPixelId);
    window.fbq('track', 'PageView');
  }
  if (isRealTagId(TRACKING_CFG.linkedinPartnerId) && !window.lintrk) {
    window._linkedin_data_partner_ids = window._linkedin_data_partner_ids || [];
    window._linkedin_data_partner_ids.push(TRACKING_CFG.linkedinPartnerId);
    window.lintrk = function(a, b){ window.lintrk.q.push([a, b]); };
    window.lintrk.q = [];
    const s = document.createElement('script'); s.async = true; s.src = 'https://snap.licdn.com/li.lms-analytics/insight.min.js';
    document.head.appendChild(s);
  }
  const validGoogleIds = getValidGoogleTagIds();
  if (validGoogleIds.length > 0) {
    const gtmId = validGoogleIds.find(id => id.toUpperCase().startsWith('GTM-'));
    if (gtmId) {
      window.dataLayer.push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
      const s = document.createElement('script'); s.async = true; s.src = 'https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(gtmId);
      document.head.appendChild(s);
    } else {
      window.gtag = window.gtag || function(){ window.dataLayer.push(arguments); };
      const s = document.createElement('script'); s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(validGoogleIds[0]);
      document.head.appendChild(s);
      window.gtag('js', new Date());
      validGoogleIds.forEach((gid) => window.gtag('config', gid));
    }
  }
}

function fireLeadEvent(leadId, plazo) {
  window.dataLayer = window.dataLayer || [];
  window.dataLayer.push({ event: 'Lead', event_id: leadId, oficina: TRACKING_CFG.oficinaId, plazo_mudanza: plazo });
  if (getValidGoogleTagIds().length > 0 && typeof window.gtag === 'function') {
    window.gtag('event', 'Lead', { event_id: leadId, transaction_id: leadId, oficina: TRACKING_CFG.oficinaId, plazo_mudanza: plazo });
  }
  if (isRealTagId(TRACKING_CFG.metaPixelId) && typeof window.fbq === 'function') {
    window.fbq('track', 'Lead', { content_name: TRACKING_CFG.oficinaId, content_category: 'oficina_corporativa' }, { eventID: leadId });
  }
  if (isRealTagId(TRACKING_CFG.linkedinPartnerId) && typeof window.lintrk === 'function') {
    window.lintrk('track', { event: 'Lead', event_id: leadId });
  }
}

syncHiddenFields(captureAttribution());
initTags();

const DEFAULT_SEG_VALUES = {
  perfil: 'Broker inmobiliario',
  motivo: 'Solicitar información',
  plazo_mudanza: 'Menos de 3 meses'
};

function setSegmentedValue(group, value) {
  const hidden = document.getElementById('hf_' + group);
  if (hidden) hidden.value = value;
  document.querySelectorAll(`.seg-btn[data-seg-group="${CSS.escape(group)}"]`).forEach((btn) => {
    const isAct = btn.getAttribute('data-seg-value') === value;
    btn.setAttribute('aria-pressed', isAct ? 'true' : 'false');
    if (group === 'motivo') {
      btn.className = `seg-btn min-h-[44px] border px-3 py-2 text-left text-xs font-medium transition-colors ${
        isAct
          ? 'border-[#111210] bg-[#111210] text-[#F5F4F0]'
          : 'border-[#111210]/20 bg-[#FFFFFF] text-[#111210] hover:border-[#111210]/50'
      }`;
    } else if (group === 'plazo_mudanza') {
      btn.className = `seg-btn min-h-[44px] border px-3 py-2 text-left text-xs font-medium transition-colors ${
        isAct
          ? 'border-[#1E3A2F] bg-[#1E3A2F] text-[#F5F4F0]'
          : 'border-[#111210]/20 bg-[#FFFFFF] text-[#111210] hover:border-[#111210]/50'
      }`;
    } else {
      btn.className = `seg-btn min-h-[44px] border px-4 py-2.5 text-left text-xs font-medium transition-colors ${
        isAct
          ? 'border-[#1E3A2F] bg-[#1E3A2F] text-[#F5F4F0]'
          : 'border-[#111210]/20 bg-[#FFFFFF] text-[#111210] hover:border-[#111210]/50'
      }`;
    }
  });
}

document.querySelectorAll('.seg-btn').forEach((btn) => {
  btn.addEventListener('click', () => {
    const grp = btn.getAttribute('data-seg-group');
    const val = btn.getAttribute('data-seg-value');
    if (grp && val !== null) setSegmentedValue(grp, val);
  });
});

const leadFormEl = document.getElementById('leadForm');
const leadConfEl = document.getElementById('leadConfirmationCard');
const leadFbEl = document.getElementById('leadFeedback');
const leadSubmitBtn = document.getElementById('leadSubmitBtn');

document.getElementById('leadResetViewBtn')?.addEventListener('click', () => {
  leadConfEl?.classList.add('hidden');
  leadFormEl?.classList.remove('hidden');
  leadFbEl?.classList.add('hidden');
  setSegmentedValue('perfil', DEFAULT_SEG_VALUES.perfil);
  setSegmentedValue('motivo', DEFAULT_SEG_VALUES.motivo);
  setSegmentedValue('plazo_mudanza', DEFAULT_SEG_VALUES.plazo_mudanza);
  syncHiddenFields(captureAttribution());
});

leadFormEl?.addEventListener('submit', async (ev) => {
  ev.preventDefault();
  if (leadSubmitBtn?.disabled) return;
  const attr = captureAttribution();
  syncHiddenFields(attr);
  const fd = new FormData(ev.target);
  const payload = Object.fromEntries(fd.entries());
  payload.consentimiento = fd.get('consentimiento') === '1';

  leadFbEl?.classList.add('hidden');
  if (leadSubmitBtn) {
    leadSubmitBtn.disabled = true;
    leadSubmitBtn.textContent = 'Enviando solicitud...';
  }

  try {
    const res = await fetch('api/lead.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (res.ok && data.ok && data.lead_id) {
      const hfLead = document.getElementById('hf_lead_id');
      if (hfLead) hfLead.value = data.lead_id;
      fireLeadEvent(data.lead_id, payload.plazo_mudanza || '');

      const setText = (id, text) => { const el = document.getElementById(id); if (el) el.textContent = text; };
      setText('confOficina', data.oficina || TRACKING_CFG.oficinaId);
      setText('confLeadId', data.lead_id);
      setText('confProperty', data.property || <?= json_encode(($s['property_name'] ?? 'Burgos 80') . ' — ' . ($s['unit_label'] ?? 'Piso 11 · Oficina 1101'), JSON_UNESCAPED_UNICODE) ?>);
      setText('confContact', `${payload.nombre || ''} · ${payload.cargo || ''} en ${payload.empresa || ''} (${payload.perfil || ''})`);
      setText('confSpace', `${payload.necesidad_espacio || ''} · Plazo: ${payload.plazo_mudanza || ''}`);
      setText('confReason', payload.motivo || '');
      setText('confMeta', `${data.fecha_hora || payload.fecha_hora || ''} · ${payload.referrer || 'Acceso directo'}`);

      ev.target.reset();
      setSegmentedValue('perfil', DEFAULT_SEG_VALUES.perfil);
      setSegmentedValue('motivo', DEFAULT_SEG_VALUES.motivo);
      setSegmentedValue('plazo_mudanza', DEFAULT_SEG_VALUES.plazo_mudanza);
      syncHiddenFields(captureAttribution());

      leadFormEl.classList.add('hidden');
      leadConfEl?.classList.remove('hidden');
    } else {
      if (leadFbEl) {
        leadFbEl.classList.remove('hidden');
        leadFbEl.textContent = data.error || 'Error al enviar la solicitud.';
      }
    }
  } catch {
    if (leadFbEl) {
      leadFbEl.classList.remove('hidden');
      leadFbEl.textContent = 'No pudimos enviar la solicitud. Revise su conexión e intente nuevamente.';
    }
  } finally {
    if (leadSubmitBtn) {
      leadSubmitBtn.disabled = false;
      leadSubmitBtn.textContent = 'Enviar solicitud comercial';
    }
  }
});
</script>

<!-- UI Interactions Script (Navbar Drawer, Hero Video, Gallery Lightbox, Interactive Blueprint, Quick Reason, Privacy Modal) -->
<script>
(() => {
  // Mobile menu toggle
  const menuBtn = document.getElementById('mobileMenuToggle');
  const drawer = document.getElementById('mobileNavDrawer');
  const iconOpen = document.getElementById('mobileMenuIconOpen');
  const iconClose = document.getElementById('mobileMenuIconClose');
  if (menuBtn && drawer) {
    const setMenu = (open) => {
      drawer.classList.toggle('hidden', !open);
      menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      menuBtn.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
      iconOpen?.classList.toggle('hidden', open);
      iconClose?.classList.toggle('hidden', !open);
    };
    menuBtn.addEventListener('click', () => setMenu(drawer.classList.contains('hidden')));
    document.querySelectorAll('.mobile-nav-link').forEach((link) => {
      link.addEventListener('click', () => setMenu(false));
    });
  }

  // Hero video controller
  const heroVideo = document.getElementById('heroVideo');
  const heroFallback = document.getElementById('heroFallbackImg');
  const heroToggle = document.getElementById('heroToggleBtn');
  const heroPauseIcon = document.getElementById('heroIconPause');
  const heroPlayIcon = document.getElementById('heroIconPlay');
  const heroLabel = document.getElementById('heroToggleLabel');
  const heroStatus = document.getElementById('heroStatusText');
  let heroFailed = false;

  const updateHeroUI = (playing) => {
    if (heroToggle) {
      heroToggle.setAttribute('aria-label', playing ? 'Pausar video de portada' : 'Reproducir video de portada');
    }
    heroPauseIcon?.classList.toggle('hidden', !playing);
    heroPlayIcon?.classList.toggle('hidden', playing);
    if (heroLabel) heroLabel.textContent = playing ? 'Pausar video' : 'Reproducir video';
    if (heroStatus) {
      heroStatus.textContent = heroFailed
        ? 'Mostrando imagen de respaldo'
        : playing
          ? 'Reproducción automática activa'
          : 'Reproducción pausada';
    }
  };

  if (heroVideo) {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduced) {
      heroVideo.pause();
      updateHeroUI(false);
    } else {
      heroVideo.muted = true;
      const p = heroVideo.play();
      if (p && typeof p.then === 'function') {
        p.then(() => updateHeroUI(true)).catch(() => updateHeroUI(false));
      }
    }
    heroVideo.addEventListener('play', () => updateHeroUI(true));
    heroVideo.addEventListener('pause', () => updateHeroUI(false));
    heroVideo.addEventListener('error', () => {
      heroFailed = true;
      heroVideo.classList.add('hidden');
      heroFallback?.classList.remove('hidden');
      if (heroToggle) heroToggle.disabled = true;
      updateHeroUI(false);
    });
    heroToggle?.addEventListener('click', () => {
      if (heroFailed) return;
      if (heroVideo.paused) {
        heroVideo.play().then(() => updateHeroUI(true)).catch(() => updateHeroUI(false));
      } else {
        heroVideo.pause();
        updateHeroUI(false);
      }
    });
  }

  // Gallery Lightbox
  const galleryItems = <?= json_encode(array_values(array_map(static function ($item, $i) {
      return [
          'index' => str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
          'title' => (string) $item['title'],
          'description' => (string) $item['description'],
          'image' => (string) $item['image_url'],
      ];
  }, $gallery, array_keys($gallery))), JSON_UNESCAPED_UNICODE) ?>;

  const lightbox = document.getElementById('galleryLightbox');
  const lbCounter = document.getElementById('lightboxCounter');
  const lbTitle = document.getElementById('lightboxTitle');
  const lbImg = document.getElementById('lightboxImg');
  const lbDesc = document.getElementById('lightboxDesc');
  let activeGalleryIdx = null;

  const renderLightbox = () => {
    if (activeGalleryIdx === null || !galleryItems[activeGalleryIdx] || !lightbox) return;
    const item = galleryItems[activeGalleryIdx];
    const total = String(galleryItems.length).padStart(2, '0');
    if (lbCounter) lbCounter.textContent = `${item.index} / ${total}`;
    if (lbTitle) lbTitle.textContent = item.title;
    if (lbImg) { lbImg.src = item.image; lbImg.alt = item.title; }
    if (lbDesc) lbDesc.textContent = item.description;
    lightbox.setAttribute('aria-label', `Galería ampliada: ${item.title}`);
    lightbox.classList.remove('hidden');
  };

  const closeLightbox = () => {
    activeGalleryIdx = null;
    lightbox?.classList.add('hidden');
  };

  document.querySelectorAll('.gallery-open-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      activeGalleryIdx = Number(btn.getAttribute('data-gallery-index') || 0);
      renderLightbox();
    });
  });
  document.getElementById('lightboxCloseBtn')?.addEventListener('click', closeLightbox);
  document.getElementById('lightboxPrevBtn')?.addEventListener('click', () => {
    if (activeGalleryIdx === null || galleryItems.length === 0) return;
    activeGalleryIdx = (activeGalleryIdx - 1 + galleryItems.length) % galleryItems.length;
    renderLightbox();
  });
  document.getElementById('lightboxNextBtn')?.addEventListener('click', () => {
    if (activeGalleryIdx === null || galleryItems.length === 0) return;
    activeGalleryIdx = (activeGalleryIdx + 1) % galleryItems.length;
    renderLightbox();
  });

  // Interactive Floor Plan Explorer
  const zones = <?= json_encode($primaryZones, JSON_UNESCAPED_UNICODE) ?>;
  let selectedZoneId = zones[0]?.id || null;
  let hoveredZoneId = null;

  const svgInline = document.getElementById('blueprintSvgInline');
  const svgModal = document.getElementById('blueprintSvgModal');
  const blueprintModal = document.getElementById('blueprintModal');

  const renderSvgZones = (svgEl) => {
    if (!svgEl || zones.length === 0) return;
    while (svgEl.firstChild) svgEl.removeChild(svgEl.firstChild);
    const ns = 'http://www.w3.org/2000/svg';

    zones.forEach((zone) => {
      const isSelected = selectedZoneId === zone.id;
      const isHovered = hoveredZoneId === zone.id;
      const fillColor = isSelected
        ? 'rgba(30, 58, 47, 0.24)'
        : isHovered
          ? 'rgba(138, 109, 70, 0.16)'
          : 'rgba(255, 255, 255, 0.01)';
      const strokeColor = isSelected
        ? '#1E3A2F'
        : isHovered
          ? '#8A6D46'
          : 'transparent';

      const g = document.createElementNS(ns, 'g');
      g.setAttribute('class', 'cursor-pointer');
      g.setAttribute('role', 'button');
      g.setAttribute('tabindex', '0');
      g.setAttribute('aria-label', `Seleccionar recinto ${zone.name}`);

      (zone.shapes || []).forEach((shape) => {
        const el = document.createElementNS(ns, shape.kind === 'polygon' ? 'polygon' : 'rect');
        if (shape.kind === 'polygon') {
          el.setAttribute('points', String(shape.points || ''));
        } else {
          el.setAttribute('x', String(shape.x ?? 0));
          el.setAttribute('y', String(shape.y ?? 0));
          el.setAttribute('width', String(shape.width ?? 0));
          el.setAttribute('height', String(shape.height ?? 0));
        }
        el.setAttribute('fill', fillColor);
        el.setAttribute('stroke', strokeColor);
        el.setAttribute('stroke-width', isSelected ? '2.5' : '1.5');
        el.setAttribute('class', 'transition-all duration-150');
        g.appendChild(el);
      });

      const tagGroup = document.createElementNS(ns, 'g');
      tagGroup.setAttribute('transform', `translate(${zone.labelPoint?.x ?? 0}, ${zone.labelPoint?.y ?? 0})`);

      const tagBg = document.createElementNS(ns, 'rect');
      tagBg.setAttribute('x', '-17');
      tagBg.setAttribute('y', '-10');
      tagBg.setAttribute('width', '34');
      tagBg.setAttribute('height', '18');
      tagBg.setAttribute('fill', isSelected ? '#1E3A2F' : '#111210');
      tagBg.setAttribute('fill-opacity', isSelected || isHovered ? '0.94' : '0.72');

      const tagText = document.createElementNS(ns, 'text');
      tagText.setAttribute('x', '0');
      tagText.setAttribute('y', '2.5');
      tagText.setAttribute('text-anchor', 'middle');
      tagText.setAttribute('fill', '#F5F4F0');
      tagText.setAttribute('font-size', '8.5');
      tagText.setAttribute('font-weight', '500');
      tagText.setAttribute('font-family', 'IBM Plex Mono, monospace');
      tagText.textContent = String(zone.code || '');

      tagGroup.appendChild(tagBg);
      tagGroup.appendChild(tagText);
      g.appendChild(tagGroup);

      g.addEventListener('click', () => selectZone(zone.id));
      g.addEventListener('mouseenter', () => { hoveredZoneId = zone.id; syncFloorPlanUI(); });
      g.addEventListener('mouseleave', () => { hoveredZoneId = null; syncFloorPlanUI(); });
      g.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          selectZone(zone.id);
        }
      });

      svgEl.appendChild(g);
    });
  };

  const syncFloorPlanUI = () => {
    renderSvgZones(svgInline);
    renderSvgZones(svgModal);

    const activeZone = zones.find((z) => z.id === selectedZoneId);
    if (activeZone) {
      const metaEl = document.getElementById('zoneDetailMeta');
      const nameEl = document.getElementById('zoneDetailName');
      const descEl = document.getElementById('zoneDetailDesc');
      const modalLabel = document.getElementById('blueprintModalSelectedLabel');
      if (metaEl) metaEl.textContent = `${activeZone.code} · ${activeZone.category}`;
      if (nameEl) nameEl.textContent = activeZone.name;
      if (descEl) descEl.textContent = activeZone.description;
      if (modalLabel) modalLabel.textContent = `Recinto seleccionado: ${activeZone.code} — ${activeZone.name}`;
    }

    document.querySelectorAll('.zone-btn').forEach((btn) => {
      const isAct = btn.getAttribute('data-zone-id') === selectedZoneId;
      btn.className = `zone-btn flex min-h-[48px] items-center justify-between border px-3.5 py-2.5 text-left text-sm font-medium transition-colors ${
        isAct
          ? 'border-[#1E3A2F] bg-[#1E3A2F] text-[#F5F4F0]'
          : 'border-[#111210]/15 bg-[#FFFFFF] text-[#111210] hover:border-[#111210]/50'
      }`;
      const codeSpan = btn.querySelector('.zone-code');
      if (codeSpan) {
        codeSpan.className = `zone-code font-mono shrink-0 ${isAct ? 'text-[#ECEAE3]' : 'text-[#8A6D46]'}`;
      }
    });
  };

  const selectZone = (id) => {
    selectedZoneId = id;
    syncFloorPlanUI();
  };

  document.querySelectorAll('.zone-btn').forEach((btn) => {
    btn.addEventListener('click', () => selectZone(btn.getAttribute('data-zone-id')));
  });

  if (zones.length > 0) {
    syncFloorPlanUI();
  }

  document.getElementById('blueprintZoomBtn')?.addEventListener('click', () => {
    blueprintModal?.classList.remove('hidden');
  });
  document.getElementById('blueprintModalCloseBtn')?.addEventListener('click', () => {
    blueprintModal?.classList.add('hidden');
  });

  // Download technical sheet HTML Blob
  const downloadSheet = () => {
    const progHtml = <?= json_encode(implode('', array_map(static fn ($it) => '<li>' . htmlspecialchars((string) $it, ENT_QUOTES, 'UTF-8') . '</li>', $programItems))) ?>;
    const htmlContent = `<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <title>Ficha Técnica — <?= e($s['property_name'] ?? 'Burgos 80') ?>, <?= e($unitNumberDisplay ?: 'Oficina 1101') ?> | <?= e($s['brand_name'] ?? 'AD Capital') ?></title>
  <style>
    body { font-family: system-ui, -apple-system, sans-serif; color: #111210; max-width: 820px; margin: 48px auto; padding: 0 24px; line-height: 1.5; }
    header { border-bottom: 2px solid #111210; padding-bottom: 16px; margin-bottom: 32px; display: flex; justify-content: space-between; align-items: baseline; }
    h1 { font-size: 28px; margin: 0; }
    .meta { font-size: 13px; color: #565651; }
    table { width: 100%; border-collapse: collapse; margin: 24px 0; }
    th, td { text-align: left; padding: 10px 0; border-bottom: 1px solid #d9d7d0; font-size: 14px; }
    th { width: 42%; color: #565651; font-weight: 500; }
    ul { padding-left: 18px; font-size: 14px; }
    .note { margin-top: 32px; padding: 16px; background: #f5f4f0; font-size: 12px; color: #565651; }
  </style>
</head>
<body>
  <header>
    <div>
      <div class="meta">AD CAPITAL · FICHA TÉCNICA COMERCIAL</div>
      <h1><?= e($s['property_name'] ?? 'Burgos 80') ?> — <?= e(str_replace('·', ',', (string) ($s['unit_label'] ?? 'Piso 11 · Oficina 1101'))) ?></h1>
    </div>
    <div class="meta"><?= e($s['surface_sqm'] ?? '228') ?> m²</div>
  </header>
  <table>
    <tr><th>Dirección</th><td><?= e($s['address'] ?? 'Calle Burgos 80, Las Condes, Santiago') ?></td></tr>
    <tr><th>Ubicación</th><td><?= e($s['unit_label'] ?? 'Piso 11 · Oficina 1101') ?></td></tr>
    <tr><th>Superficie útil</th><td><?= e($s['surface_sqm'] ?? '228') ?> m²</td></tr>
    <tr><th>Estacionamientos</th><td><?= e($s['parking_spaces'] ?? '6') ?> unidades</td></tr>
    <tr><th>Bodega</th><td><?= e($s['storage_units'] ?? '1') ?> unidad</td></tr>
    <tr><th>Estado</th><td>Oficina habilitada con terminaciones de primer nivel</td></tr>
    <tr><th>Conectividad</th><td>Cercanía a Avenida Apoquindo, Metro Alcántara y Metro Escuela Militar</td></tr>
  </table>
  <h2>Programa interior confirmado</h2>
  <ul>${progHtml}</ul>
  <div class="note">
    Documento de antecedentes preliminares. Condiciones comerciales, canon de arriendo, gastos comunes y disponibilidad vigente se confirman directamente con AD Capital.
  </div>
</body>
</html>`;
    const blob = new Blob([htmlContent], { type: 'text/html;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = 'Ficha_Tecnica_<?= e($propNameSafe) ?>_<?= e($unitNameSafe) ?>.html';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
  };
  document.getElementById('downloadSheetBtn')?.addEventListener('click', downloadSheet);
  document.getElementById('downloadSheetModalBtn')?.addEventListener('click', downloadSheet);

  // Quick Reason Buttons in Section 06
  document.querySelectorAll('.quick-reason-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetReason = btn.getAttribute('data-quick-reason');
      if (typeof setSegmentedValue === 'function' && targetReason) {
        setSegmentedValue('motivo', targetReason);
      }
      document.getElementById('leadConfirmationCard')?.classList.add('hidden');
      document.getElementById('leadForm')?.classList.remove('hidden');
      document.getElementById('formulario-contacto')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });
  });

  // Privacy Modal
  const privacyModal = document.getElementById('privacyModal');
  document.getElementById('privacyOpenBtn')?.addEventListener('click', () => privacyModal?.classList.remove('hidden'));
  document.getElementById('privacyCloseBtn')?.addEventListener('click', () => privacyModal?.classList.add('hidden'));
  document.getElementById('privacyCloseIconBtn')?.addEventListener('click', () => privacyModal?.classList.add('hidden'));

  // Global Keyboard Navigation (Escape + Gallery Arrows)
  window.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeLightbox();
      blueprintModal?.classList.add('hidden');
      privacyModal?.classList.add('hidden');
    } else if (activeGalleryIdx !== null) {
      if (e.key === 'ArrowRight') {
        activeGalleryIdx = (activeGalleryIdx + 1) % galleryItems.length;
        renderLightbox();
      } else if (e.key === 'ArrowLeft') {
        activeGalleryIdx = (activeGalleryIdx - 1 + galleryItems.length) % galleryItems.length;
        renderLightbox();
      }
    }
  });
})();
</script>

<?php if ($mapsKey !== ''): ?>
<script>
(g=>{var h,a,k,p="The Google Maps JavaScript API",c="google",l="importLibrary",q="__ib__",m=document,b=window;b=b[c]||(b[c]={});var d=b.maps||(b.maps={}),r=new Set,e=new URLSearchParams,u=()=>h||(h=new Promise(async(f,n)=>{await (a=m.createElement("script"));e.set("libraries",[...r]+"");for(k in g)e.set(k.replace(/[A-Z]/g,t=>"_"+t[0].toLowerCase()),g[k]);e.set("callback",c+".maps."+q);a.src=`https://maps.${c}apis.com/maps/api/js?`+e;d[q]=f;a.onerror=()=>h=n(Error(p+" could not load."));a.nonce=m.querySelector("script[nonce]")?.nonce||"";m.head.append(a)}));d[l]?console.warn(p+" only loads once. Ignoring:",g):d[l]=(f,...n)=>r.add(f)&&u().then(()=>d[l](f,...n))})({
  key: <?= json_encode($mapsKey) ?>,
  v: "weekly",
  language: "es",
  region: "CL"
});

(async () => {
  const queries = <?= json_encode($connectivity, JSON_UNESCAPED_UNICODE) ?>;
  const resolved = {};
  let mapInstance = null;
  let infoWindow = null;
  const markerObjs = {};
  let selectedId = queries[0]?.id || 'burgos80';

  const summaryEl = document.getElementById('mapSelectedSummary');
  const extLinkEl = document.getElementById('mapExternalLink');
  const errEl = document.getElementById('mapResolveError');

  function updateSummaryUI(id) {
    const place = resolved[id];
    if (place) {
      if (summaryEl) summaryEl.textContent = `${place.displayName} — ${place.formattedAddress}`;
      if (extLinkEl && place.googleMapsURI) {
        extLinkEl.href = place.googleMapsURI;
        extLinkEl.classList.remove('hidden');
      }
    } else {
      if (summaryEl) summaryEl.textContent = 'Entorno corporativo · Las Condes, Santiago';
      if (extLinkEl) extLinkEl.classList.add('hidden');
    }

    document.querySelectorAll('.connectivity-btn').forEach((btn) => {
      const isAct = btn.getAttribute('data-conn-id') === id;
      btn.className = `connectivity-btn flex min-h-[60px] w-full items-start justify-between gap-4 px-4 py-3.5 text-left transition-colors ${isAct ? 'bg-[#FFFFFF]' : 'hover:bg-[#FFFFFF]/60'}`;
    });
  }

  function buildInfoContent(place) {
    const wrap = document.createElement('div');
    wrap.className = 'p-1 text-[#111210]';
    const cat = document.createElement('p');
    cat.className = 'font-mono text-[10px] tracking-wider text-[#8A6D46]';
    cat.textContent = place.category;
    const title = document.createElement('p');
    title.className = 'mt-0.5 text-sm font-semibold';
    title.textContent = place.displayName;
    const addr = document.createElement('p');
    addr.className = 'mt-1 text-xs text-[#565651]';
    addr.textContent = place.formattedAddress;
    wrap.appendChild(cat);
    wrap.appendChild(title);
    wrap.appendChild(addr);
    if (place.googleMapsURI) {
      const a = document.createElement('a');
      a.href = place.googleMapsURI;
      a.target = '_blank';
      a.rel = 'noopener noreferrer';
      a.className = 'mt-2 inline-flex items-center gap-1 text-xs font-medium text-[#1E3A2F] underline underline-offset-2';
      const sp = document.createElement('span');
      sp.textContent = 'Ver en Google Maps';
      a.appendChild(sp);
      const svgNS = 'http://www.w3.org/2000/svg';
      const svg = document.createElementNS(svgNS, 'svg');
      svg.setAttribute('xmlns', svgNS);
      svg.setAttribute('width', '12');
      svg.setAttribute('height', '12');
      svg.setAttribute('viewBox', '0 0 24 24');
      svg.setAttribute('fill', 'none');
      svg.setAttribute('stroke', 'currentColor');
      svg.setAttribute('stroke-width', '2');
      svg.setAttribute('stroke-linecap', 'round');
      svg.setAttribute('stroke-linejoin', 'round');
      svg.setAttribute('class', 'h-3 w-3');
      svg.setAttribute('aria-hidden', 'true');
      svg.innerHTML = '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>';
      a.appendChild(svg);
      wrap.appendChild(a);
    }
    return wrap;
  }

  try {
    const [{ Map: GMap, InfoWindow }, { AdvancedMarkerElement, PinElement }, { Place }] = await Promise.all([
      google.maps.importLibrary("maps"),
      google.maps.importLibrary("marker"),
      google.maps.importLibrary("places")
    ]);

    mapInstance = new GMap(document.getElementById("gmap"), {
      center: { lat: -33.414, lng: -70.592 },
      zoom: 15,
      mapId: "DEMO_MAP_ID",
      gestureHandling: "cooperative",
      streetViewControl: false,
      mapTypeControl: false
    });
    infoWindow = new InfoWindow({ maxWidth: 260 });

    const results = await Promise.all(queries.map(async (q) => {
      const { places } = await Place.searchByText({
        textQuery: q.query,
        fields: ["displayName", "formattedAddress", "location", "googleMapsURI"],
        language: "es",
        region: "CL",
        maxResultCount: 1
      });
      const top = places?.[0];
      if (!top || !top.location) return null;
      return {
        id: q.id,
        label: q.label,
        category: q.category,
        displayName: top.displayName || q.label,
        formattedAddress: top.formattedAddress || "",
        location: { lat: top.location.lat(), lng: top.location.lng() },
        googleMapsURI: top.googleMapsURI || ""
      };
    }));

    results.forEach((place, idx) => {
      if (!place) return;
      resolved[place.id] = place;

      const isPrimary = idx === 0 || place.id === 'burgos80' || place.id === 'main';
      const pin = new PinElement({
        background: isPrimary ? '#1E3A2F' : '#FFFFFF',
        borderColor: isPrimary ? '#111210' : '#1E3A2F',
        glyphColor: isPrimary ? '#F5F4F0' : '#111210',
        scale: isPrimary ? 1.25 : 1.0
      });
      const marker = new AdvancedMarkerElement({
        map: mapInstance,
        position: place.location,
        title: place.displayName,
        content: pin.element
      });
      marker.addListener('click', () => selectConnectivity(place.id, true));
      markerObjs[place.id] = { marker, pin, isPrimary };

      const btn = document.querySelector(`.connectivity-btn[data-conn-id="${CSS.escape(place.id)}"]`);
      if (btn) {
        const t = btn.querySelector('.conn-title');
        const a = btn.querySelector('.conn-addr');
        if (t) t.textContent = place.displayName;
        if (a && place.formattedAddress) a.textContent = place.formattedAddress;
      }
    });

    const selectConnectivity = (id, openPopup) => {
      selectedId = id;
      updateSummaryUI(id);
      Object.entries(markerObjs).forEach(([pid, obj]) => {
        const isSel = pid === id;
        obj.pin.background = obj.isPrimary ? '#1E3A2F' : (isSel ? '#111210' : '#FFFFFF');
        obj.pin.borderColor = obj.isPrimary ? '#111210' : '#1E3A2F';
        obj.pin.glyphColor = (obj.isPrimary || isSel) ? '#F5F4F0' : '#111210';
      });
      const target = id ? resolved[id] : null;
      if (target && mapInstance) {
        mapInstance.panTo(target.location);
        mapInstance.setZoom(id === 'burgos80' || id === 'main' ? 16 : 15);
        if (openPopup && markerObjs[id] && infoWindow) {
          infoWindow.setContent(buildInfoContent(target));
          infoWindow.open({ map: mapInstance, anchor: markerObjs[id].marker });
        }
      }
    };

    infoWindow.addListener('closeclick', () => selectConnectivity(null, false));

    document.querySelectorAll('.connectivity-btn').forEach((btn) => {
      btn.addEventListener('click', () => selectConnectivity(btn.getAttribute('data-conn-id'), true));
    });

    const primaryPlace = resolved['burgos80'] || resolved['main'] || Object.values(resolved)[0];
    if (primaryPlace) {
      selectConnectivity(primaryPlace.id, true);
    }
  } catch (err) {
    if (errEl) {
      errEl.textContent = err instanceof Error ? err.message : 'No fue posible resolver las ubicaciones en Google Maps.';
      errEl.classList.remove('hidden');
    }
  }
})();
</script>
<?php endif; ?>
</body>
</html>
