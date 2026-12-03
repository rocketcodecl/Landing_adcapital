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
$commercialConditions = json_decode((string) ($s['commercial_conditions_json'] ?? '[]'), true) ?: [];
$connectivity = json_decode((string) ($s['connectivity_queries_json'] ?? '[]'), true) ?: [];
$accentColor = $s['accent_color'] ?? '#1E3A2F';
$canvasColor = $s['canvas_color'] ?? '#F5F4F0';
$mapsKey = trim((string) ($s['google_maps_api_key'] ?? ''));
$tc = ad_tracking_config();
$oficinaId = (string) ($tc['oficina_id'] ?? 'burgos-80-1101');
$metaPixelId = (string) ($tc['meta_pixel_id'] ?? '');
$linkedinPartnerId = (string) ($tc['linkedin_partner_id'] ?? '');
$googleTagId = (string) ($tc['google_tag_id'] ?? '');
$csrf = csrf_token();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($s['property_name'] ?? 'AD Capital') ?> — <?= e($s['unit_label'] ?? '') ?> | <?= e($s['brand_name'] ?? 'AD Capital') ?></title>
  <meta name="description" content="<?= e($s['hero_subheadline'] ?? '') ?>" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@400;500;600&family=DM+Sans:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    :root { --accent: <?= e($accentColor) ?>; --canvas: <?= e($canvasColor) ?>; }
    body { font-family: "DM Sans", system-ui, sans-serif; background: var(--canvas); color: #111210; }
    h1, h2, h3, .font-display { font-family: "Bricolage Grotesque", system-ui, sans-serif; }
    .font-mono { font-family: "IBM Plex Mono", monospace; }
    .tabular-nums { font-variant-numeric: tabular-nums; }
  </style>
</head>
<body class="antialiased">
<?php if ($isPreview): ?>
  <div class="bg-[#1E3A2F] text-[#F5F4F0] px-6 py-2 text-xs flex justify-between items-center">
    <span>Modo Vista Previa (borrador no publicado)</span>
    <a href="admin/" class="underline">Volver a /admin</a>
  </div>
<?php endif; ?>

<header class="sticky top-0 z-40 border-b border-[#111210]/10 bg-[var(--canvas)]/95 backdrop-blur-sm">
  <div class="mx-auto flex h-16 max-w-[1440px] items-center justify-between gap-8 px-6 lg:px-12">
    <a href="#portada" class="font-display text-lg font-semibold tracking-tight whitespace-nowrap shrink-0"><?= e(strtoupper($s['brand_name'] ?? 'AD CAPITAL')) ?></a>
    <nav class="hidden md:flex items-center gap-7 text-sm font-medium text-[#565651]">
      <?php if (($s['show_presentation'] ?? '1') === '1'): ?><a href="#inmueble" class="hover:text-[#111210] whitespace-nowrap">El Inmueble</a><?php endif; ?>
      <?php if (($s['show_specs'] ?? '1') === '1'): ?><a href="#superficies" class="hover:text-[#111210] whitespace-nowrap">Superficies</a><?php endif; ?>
      <?php if (($s['show_gallery'] ?? '1') === '1'): ?><a href="#interiores" class="hover:text-[#111210] whitespace-nowrap">Interiores</a><?php endif; ?>
      <?php if (($s['show_floorplan'] ?? '1') === '1'): ?><a href="#planos" class="hover:text-[#111210] whitespace-nowrap">Planos</a><?php endif; ?>
      <?php if (($s['show_location'] ?? '1') === '1'): ?><a href="#ubicacion" class="hover:text-[#111210] whitespace-nowrap">Ubicación</a><?php endif; ?>
    </nav>
    <a href="#contacto" class="inline-flex items-center bg-[#111210] px-4 py-2 text-xs font-medium text-[#F5F4F0] hover:bg-[var(--accent)] whitespace-nowrap shrink-0">Contacto Comercial</a>
  </div>
</header>

<main>
<?php if (($s['show_hero'] ?? '1') === '1'): ?>
<section id="portada" class="relative flex min-h-[calc(100svh-4rem)] flex-col justify-between overflow-hidden bg-[#111210] text-[#F5F4F0]">
  <div class="absolute inset-0">
    <?php if (!empty($s['hero_video_mp4']) || !empty($s['hero_video_webm'])): ?>
      <video id="heroVideo" class="h-full w-full object-cover" autoplay muted loop playsinline preload="auto" poster="<?= e($s['hero_poster'] ?? '') ?>">
        <?php if (!empty($s['hero_video_webm'])): ?><source src="<?= e($s['hero_video_webm']) ?>" type="video/webm" /><?php endif; ?>
        <?php if (!empty($s['hero_video_mp4'])): ?><source src="<?= e($s['hero_video_mp4']) ?>" type="video/mp4" /><?php endif; ?>
      </video>
    <?php elseif (!empty($s['hero_poster'])): ?>
      <img src="<?= e($s['hero_poster']) ?>" alt="<?= e($s['property_name'] ?? '') ?>" class="h-full w-full object-cover" />
    <?php endif; ?>
    <div class="absolute inset-0 bg-gradient-to-t from-[#111210]/90 via-[#111210]/45 to-[#111210]/50"></div>
  </div>
  <div class="relative z-10 mx-auto flex w-full max-w-[1440px] flex-wrap items-center justify-between gap-4 border-b border-[#F5F4F0]/15 px-6 py-5 lg:px-12 text-xs text-[#F5F4F0]/80">
    <div><?= e($s['operation_type'] ?? '') ?> · <?= e($s['address'] ?? '') ?> · <span class="font-mono"><?= e($s['unit_label'] ?? '') ?></span></div>
    <div><?= e($s['hero_video_note'] ?? '') ?></div>
  </div>
  <div class="relative z-10 mx-auto w-full max-w-[1440px] px-6 pb-12 pt-20 lg:px-12">
    <div class="grid grid-cols-1 items-end gap-10 lg:grid-cols-12">
      <div class="lg:col-span-8">
        <p class="mb-3 font-mono text-xs text-[#F5F4F0]/80"><?= e(strtoupper($s['unit_label'] ?? '')) ?></p>
        <h1 class="font-display text-5xl font-medium tracking-tight sm:text-7xl lg:text-8xl"><?= e($s['hero_headline'] ?? $s['property_name'] ?? '') ?></h1>
        <p class="mt-5 max-w-xl text-base text-[#F5F4F0]/90 sm:text-lg"><?= e($s['hero_subheadline'] ?? '') ?></p>
      </div>
      <div class="lg:col-span-4 lg:text-right">
        <span class="text-xs text-[#F5F4F0]/75">Superficie útil</span>
        <p class="mt-1 font-display text-5xl font-medium tabular-nums sm:text-6xl"><?= e($s['surface_sqm'] ?? '') ?> m²</p>
        <p class="mt-1 font-mono text-xs text-[#F5F4F0]/80 tabular-nums"><?= e($s['parking_spaces'] ?? '') ?> estacionamientos · <?= e($s['storage_units'] ?? '') ?> bodega</p>
      </div>
    </div>
    <div class="mt-10 flex flex-wrap items-center justify-between gap-4 border-t border-[#F5F4F0]/20 pt-6">
      <button type="button" onclick="const v=document.getElementById('heroVideo');if(v){if(v.paused){v.play();this.textContent='Pausar video';}else{v.pause();this.textContent='Reproducir video';}}" class="border border-[#F5F4F0]/30 px-4 py-2 text-xs font-medium">Pausar video</button>
      <a href="#contacto" class="bg-[#F5F4F0] px-5 py-2.5 text-xs font-medium text-[#111210]">Solicitar antecedentes y visita</a>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (($s['show_presentation'] ?? '1') === '1'): ?>
<section id="inmueble" class="border-b border-[#111210]/12 py-12 lg:py-16">
  <div class="mx-auto max-w-[1440px] px-6 lg:px-12">
    <div class="mb-8 flex justify-between border-b border-[#111210]/12 pb-3 text-xs text-[#565651]">
      <span class="font-mono">01. Presentación del Inmueble</span>
      <span><?= e($s['address'] ?? '') ?></span>
    </div>
    <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-14">
      <div class="lg:col-span-6">
        <h2 class="font-display text-3xl font-medium tracking-tight sm:text-4xl"><?= e($s['presentation_title'] ?? '') ?></h2>
        <p class="mt-6 text-[17px] leading-relaxed text-[#565651] sm:text-lg"><?= nl2br(e($s['presentation_body'] ?? '')) ?></p>
        <div class="mt-8 border-t border-[#111210]/12 pt-6">
          <p class="text-sm font-medium text-[#565651]">Programa interior</p>
          <div class="mt-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
            <?php foreach ($programItems as $idx => $item): ?>
              <div class="border-b border-[#111210]/10 pb-2 text-[15px]"><span class="font-mono text-xs text-[#8A6D46] mr-2">0<?= $idx + 1 ?></span><?= e((string) $item) ?></div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="lg:col-span-6">
        <?php if (!empty($gallery[0])): ?>
          <img src="<?= e($gallery[0]['image_url']) ?>" alt="<?= e($gallery[0]['title']) ?>" class="h-full max-h-[480px] w-full object-cover" />
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (($s['show_specs'] ?? '1') === '1'): ?>
<section id="superficies" class="border-b border-[#111210]/12 bg-[#FFFFFF] py-12 lg:py-16">
  <div class="mx-auto max-w-[1440px] px-6 lg:px-12">
    <div class="mb-8 flex justify-between border-b border-[#111210]/12 pb-3 text-xs text-[#565651]">
      <span class="font-mono">02. Superficies y Antecedentes Técnicos</span>
      <span>Ficha técnica</span>
    </div>
    <div class="grid grid-cols-2 gap-8 border-b border-[#111210]/12 pb-10 md:grid-cols-4">
      <div><span class="font-display text-5xl font-medium tabular-nums"><?= e($s['surface_sqm'] ?? '') ?></span> <span class="font-mono text-sm text-[#8A6D46]">m²</span><p class="mt-2 text-[15px]">Superficie útil</p></div>
      <div><span class="font-display text-5xl font-medium tabular-nums"><?= e($s['floor_number'] ?? '') ?></span> <span class="font-mono text-sm text-[#8A6D46]">Piso</span><p class="mt-2 text-[15px]"><?= e($s['unit_label'] ?? '') ?></p></div>
      <div><span class="font-display text-5xl font-medium tabular-nums"><?= e($s['parking_spaces'] ?? '') ?></span> <span class="font-mono text-sm text-[#8A6D46]">Unid.</span><p class="mt-2 text-[15px]">Estacionamientos</p></div>
      <div><span class="font-display text-5xl font-medium tabular-nums"><?= e($s['storage_units'] ?? '') ?></span> <span class="font-mono text-sm text-[#8A6D46]">Unid.</span><p class="mt-2 text-[15px]">Bodega</p></div>
    </div>
    <div class="mt-10 grid grid-cols-1 gap-10 lg:grid-cols-2">
      <div>
        <h3 class="font-display text-xl font-medium">Condiciones comerciales</h3>
        <dl class="mt-4 divide-y divide-[#111210]/10 border-y border-[#111210]/12">
          <?php foreach ($commercialConditions as $cond): ?>
            <div class="grid grid-cols-12 py-3.5 text-[15px]"><dt class="col-span-5 text-sm text-[#565651]"><?= e((string) ($cond['label'] ?? '')) ?></dt><dd class="col-span-7"><?= e((string) ($cond['value'] ?? '')) ?></dd></div>
          <?php endforeach; ?>
        </dl>
      </div>
      <div>
        <h3 class="font-display text-xl font-medium">Documentos descargables</h3>
        <?php if (empty($docs)): ?>
          <p class="mt-4 text-[15px] leading-relaxed text-[#565651]">Solicite la ficha comercial completa a través del formulario de contacto.</p>
        <?php else: ?>
          <div class="mt-4 divide-y divide-[#111210]/10 border-y border-[#111210]/12">
            <?php foreach ($docs as $doc): ?>
              <a href="<?= e($doc['file_url']) ?>" download class="flex justify-between py-3.5 text-[15px] hover:underline">
                <span><?= e($doc['title']) ?></span><span class="font-mono text-xs text-[#8A6D46]">Descargar</span>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (($s['show_gallery'] ?? '1') === '1' && !empty($gallery)): ?>
<section id="interiores" class="border-b border-[#111210]/12 py-12 lg:py-16">
  <div class="mx-auto max-w-[1440px] px-6 lg:px-12">
    <div class="mb-8 flex justify-between border-b border-[#111210]/12 pb-3 text-xs text-[#565651]">
      <span class="font-mono">03. Espacios Interiores</span>
      <span>Galería fotográfica</span>
    </div>
    <div class="grid grid-cols-1 gap-6 md:grid-cols-3 lg:gap-8">
      <?php foreach ($gallery as $i => $g): ?>
        <article class="flex flex-col">
          <div class="aspect-[4/3] overflow-hidden bg-[#ECEAE3]">
            <img src="<?= e($g['image_url']) ?>" alt="<?= e($g['title']) ?>" class="h-full w-full object-cover" />
          </div>
          <div class="mt-3.5 border-t border-[#111210]/12 pt-3">
            <div class="flex flex-wrap justify-between items-baseline gap-2">
              <h3 class="font-display text-lg font-medium"><span class="font-mono text-xs text-[#8A6D46] mr-2">0<?= $i + 1 ?></span><?= e($g['title']) ?></h3>
              <span class="text-xs font-mono text-[#565651]"><?= e($g['program']) ?></span>
            </div>
            <p class="mt-2 text-[15px] leading-relaxed text-[#565651]"><?= e($g['description']) ?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (($s['show_floorplan'] ?? '1') === '1' && !empty($plans)): ?>
<section id="planos" class="border-b border-[#111210]/12 bg-[#FFFFFF] py-12 lg:py-16">
  <div class="mx-auto max-w-[1440px] px-6 lg:px-12">
    <div class="mb-8 flex justify-between border-b border-[#111210]/12 pb-3 text-xs text-[#565651]">
      <span class="font-mono">04. Planos y Distribución</span>
      <span><?= e($s['unit_label'] ?? '') ?></span>
    </div>
    <div class="space-y-8">
      <?php foreach ($plans as $plan): ?>
        <div class="border border-[#111210]/15 p-6">
          <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
            <h3 class="font-display text-2xl font-medium"><?= e($plan['title']) ?></h3>
            <a href="<?= e($plan['file_url']) ?>" download class="bg-[#111210] px-4 py-2 text-xs font-medium text-[#F5F4F0]">Descargar plano</a>
          </div>
          <?php if ($plan['file_type'] === 'pdf'): ?>
            <iframe src="<?= e($plan['file_url']) ?>" class="h-[540px] w-full border-0" title="<?= e($plan['title']) ?>"></iframe>
          <?php else: ?>
            <img src="<?= e($plan['file_url']) ?>" alt="<?= e($plan['title']) ?>" class="w-full h-auto" />
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (($s['show_location'] ?? '1') === '1'): ?>
<section id="ubicacion" class="border-b border-[#111210]/12 py-12 lg:py-16">
  <div class="mx-auto max-w-[1440px] px-6 lg:px-12">
    <div class="mb-8 flex justify-between border-b border-[#111210]/12 pb-3 text-xs text-[#565651]">
      <span class="font-mono">05. Ubicación y Conectividad</span>
      <span><?= e($s['address'] ?? '') ?></span>
    </div>
    <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
      <div class="lg:col-span-7 border border-[#111210]/15 bg-[#FFFFFF] p-4">
        <div id="gmap" class="h-[400px] w-full bg-[#ECEAE3] flex items-center justify-center text-sm text-[#565651]">
          <?= $mapsKey !== '' ? 'Cargando mapa de Google...' : 'Configure la API Key de Google Maps en /admin para activar el mapa interactivo.' ?>
        </div>
      </div>
      <div class="lg:col-span-5">
        <h2 class="font-display text-3xl font-medium">Entorno y conectividad</h2>
        <div class="mt-5 divide-y divide-[#111210]/10 border-y border-[#111210]/12">
          <?php foreach ($connectivity as $pt): ?>
            <div class="py-3.5 flex justify-between items-baseline">
              <div>
                <p class="text-[15px] font-medium"><?= e((string) ($pt['label'] ?? '')) ?></p>
                <p class="text-sm text-[#565651] mt-1"><?= e((string) ($pt['query'] ?? '')) ?></p>
              </div>
              <span class="font-mono text-xs text-[#8A6D46]"><?= e((string) ($pt['category'] ?? '')) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (($s['show_broker'] ?? '1') === '1'): ?>
<section id="contacto" class="bg-[#FFFFFF] py-12 lg:py-16">
  <div class="mx-auto max-w-[1440px] px-6 lg:px-12">
    <div class="grid grid-cols-1 gap-10 lg:grid-cols-12">
      <div class="lg:col-span-5">
        <span class="font-mono text-xs text-[#565651]">06. Brokers y Contacto Comercial</span>
        <h2 class="mt-4 font-display text-3xl font-medium">Coordinación de visitas y antecedentes</h2>
        <p class="mt-4 text-[17px] leading-relaxed text-[#565651]">Atención directa para corredores inmobiliarios corporativos, consultores y empresas interesadas.</p>
      </div>
      <div class="lg:col-span-7 border border-[#111210]/15 bg-[#F5F4F0] p-8">
        <form id="leadForm" class="space-y-4">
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
          <input type="text" name="company_fax" class="hidden" tabindex="-1" autocomplete="off" />

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div><label class="block text-sm font-medium mb-1">Nombre y apellido</label><input required name="nombre" class="w-full border border-[#111210]/20 bg-white px-3 py-2.5 text-[15px]" /></div>
            <div><label class="block text-sm font-medium mb-1">Email corporativo</label><input required type="email" name="email" class="w-full border border-[#111210]/20 bg-white px-3 py-2.5 text-[15px]" /></div>
            <div><label class="block text-sm font-medium mb-1">Teléfono / WhatsApp</label><input required name="telefono" class="w-full border border-[#111210]/20 bg-white px-3 py-2.5 text-[15px]" /></div>
            <div><label class="block text-sm font-medium mb-1">Empresa o corredora</label><input required name="empresa" class="w-full border border-[#111210]/20 bg-white px-3 py-2.5 text-[15px]" /></div>
            <div><label class="block text-sm font-medium mb-1">Cargo</label><input required name="cargo" class="w-full border border-[#111210]/20 bg-white px-3 py-2.5 text-[15px]" /></div>
            <div><label class="block text-sm font-medium mb-1">m² o N° de personas que necesitan</label><input required name="necesidad_espacio" placeholder="Ej. 220 m² o 18 personas" class="w-full border border-[#111210]/20 bg-white px-3 py-2.5 text-[15px]" /></div>
            <div><label class="block text-sm font-medium mb-1">Plazo de mudanza</label><select required name="plazo_mudanza" class="w-full border border-[#111210]/20 bg-white px-3 py-2.5 text-[15px]"><option value="Menos de 3 meses">Menos de 3 meses</option><option value="3-6 meses">3-6 meses</option><option value="Más de 6 meses">Más de 6 meses</option></select></div>
            <div><label class="block text-sm font-medium mb-1">Perfil</label><select name="perfil" class="w-full border border-[#111210]/20 bg-white px-3 py-2.5 text-[15px]"><option>Broker inmobiliario</option><option>Empresa interesada</option></select></div>
            <div class="sm:col-span-2"><label class="block text-sm font-medium mb-1">Motivo</label><select name="motivo" class="w-full border border-[#111210]/20 bg-white px-3 py-2.5 text-[15px]"><option>Solicitar información</option><option>Consultar condiciones comerciales</option><option>Coordinar visita</option></select></div>
          </div>
          <div><label class="block text-sm font-medium mb-1">Mensaje opcional</label><textarea name="mensaje" rows="3" class="w-full border border-[#111210]/20 bg-white px-3 py-2 text-[15px]"></textarea></div>
          <label class="flex items-start gap-2 text-sm text-[#565651]"><input type="checkbox" name="consentimiento" value="1" required class="mt-1" /> Autorizo el tratamiento de datos para esta consulta comercial.</label>
          <div id="leadFeedback" class="hidden text-sm p-4 border"></div>
          <button type="submit" class="bg-[#111210] px-6 py-3 text-sm font-medium text-[#F5F4F0] hover:bg-[var(--accent)]">Enviar solicitud comercial</button>
        </form>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>
</main>

<footer class="bg-[#111210] py-10 text-[#F5F4F0] text-sm">
  <div class="mx-auto max-w-[1440px] px-6 lg:px-12 flex flex-wrap justify-between gap-4">
    <span>© <?= date('Y') ?> <?= e($s['brand_name'] ?? 'AD Capital') ?> · <?= e($s['property_name'] ?? '') ?></span>
    <span><?= e($s['address'] ?? '') ?></span>
  </div>
</footer>

<script>
const TRACKING_CFG = {
  oficinaId: <?= json_encode($oficinaId) ?>,
  metaPixelId: <?= json_encode($metaPixelId) ?>,
  linkedinPartnerId: <?= json_encode($linkedinPartnerId) ?>,
  googleTagId: <?= json_encode($googleTagId) ?>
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
  const u = v.trim().toUpperCase();
  return u !== '' && !u.includes('XXXX') && !u.startsWith('TU_') && !u.includes('PLACEHOLDER');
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
  if (isRealTagId(TRACKING_CFG.googleTagId)) {
    const gid = TRACKING_CFG.googleTagId;
    if (gid.toUpperCase().startsWith('GTM-')) {
      window.dataLayer.push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
      const s = document.createElement('script'); s.async = true; s.src = 'https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(gid);
      document.head.appendChild(s);
    } else {
      window.gtag = window.gtag || function(){ window.dataLayer.push(arguments); };
      const s = document.createElement('script'); s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(gid);
      document.head.appendChild(s);
      window.gtag('js', new Date());
      window.gtag('config', gid);
    }
  }
}

function fireLeadEvent(leadId, plazo) {
  window.dataLayer = window.dataLayer || [];
  window.dataLayer.push({ event: 'Lead', event_id: leadId, oficina: TRACKING_CFG.oficinaId, plazo_mudanza: plazo });
  if (isRealTagId(TRACKING_CFG.googleTagId) && typeof window.gtag === 'function') {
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

document.getElementById('leadForm')?.addEventListener('submit', async (ev) => {
  ev.preventDefault();
  const attr = captureAttribution();
  syncHiddenFields(attr);
  const fd = new FormData(ev.target);
  const payload = Object.fromEntries(fd.entries());
  payload.consentimiento = fd.get('consentimiento') === '1';

  const fb = document.getElementById('leadFeedback');
  fb.classList.remove('hidden');
  fb.className = 'text-sm p-4 border border-[#111210]/20 bg-white text-[#111210]';
  fb.textContent = 'Enviando solicitud comercial...';

  const res = await fetch('api/lead.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify(payload)
  });
  const data = await res.json();
  if (data.ok && data.lead_id) {
    document.getElementById('hf_lead_id').value = data.lead_id;
    fireLeadEvent(data.lead_id, payload.plazo_mudanza || '');
    fb.className = 'text-sm p-4 border border-[#1E3A2F] bg-[#ECFDF5] text-[#111210]';
    fb.textContent = 'Solicitud enviada correctamente. Nuestro equipo se pondrá en contacto a la brevedad. Referencia: ' + data.lead_id;
    ev.target.reset();
  } else {
    fb.className = 'text-sm p-4 border border-[#9A3412] bg-[#FEF2F2] text-[#9A3412]';
    fb.textContent = data.error || 'Error al enviar la solicitud.';
  }
});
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
  const [{ Map: GMap }, { AdvancedMarkerElement }, { Place }] = await Promise.all([
    google.maps.importLibrary("maps"),
    google.maps.importLibrary("marker"),
    google.maps.importLibrary("places")
  ]);
  const { places } = await Place.searchByText({ textQuery: <?= json_encode($s['address'] ?? 'Burgos 80, Las Condes, Santiago') ?>, fields: ["displayName", "location"], maxResultCount: 1 });
  const center = places?.[0]?.location || { lat: -33.414, lng: -70.592 };
  const map = new GMap(document.getElementById("gmap"), { center, zoom: 16, mapId: "DEMO_MAP_ID" });
  new AdvancedMarkerElement({ map, position: center, title: <?= json_encode($s['property_name'] ?? 'Burgos 80') ?> });
})();
</script>
<?php endif; ?>
</body>
</html>
