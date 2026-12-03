<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/bootstrap.php';
require_once dirname(__DIR__) . '/lib/crm.php';

if (!ad_is_installed()) {
    header('Location: ../install.php');
    exit;
}

$pdo = ad_pdo();
$flash = null;
$error = null;

// Logout
if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: ./');
    exit;
}

// Login POST
if (empty($_SESSION['admin_logged_in']) && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Token de seguridad inválido.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :e LIMIT 1');
        $stmt->execute([':e' => $email]);
        $user = $stmt->fetch();
        if ($user && password_verify($pass, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_email'] = $user['email'];
            header('Location: ./');
            exit;
        }
        $error = 'Credenciales incorrectas.';
    }
}

if (empty($_SESSION['admin_logged_in'])):
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Acceso Administrador — AD Capital</title>
  <style>
    body { font-family: system-ui, sans-serif; background: #F5F4F0; color: #111210; display: flex; min-height: 100vh; align-items: center; justify-content: center; margin: 0; padding: 16px; }
    .box { width: 100%; max-width: 400px; background: #FFF; border: 1px solid rgba(17,18,16,0.15); padding: 36px; }
    h1 { margin: 0 0 8px; font-size: 22px; }
    label { display: block; font-size: 12px; font-weight: 600; margin: 14px 0 6px; }
    input { width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid rgba(17,18,16,0.25); font-size: 14px; }
    button { width: 100%; margin-top: 22px; background: #111210; color: #F5F4F0; border: 0; padding: 12px; font-size: 14px; cursor: pointer; }
    .err { background: #FEF2F2; color: #9A3412; padding: 10px; font-size: 13px; margin-bottom: 12px; border: 1px solid #9A3412; }
  </style>
</head>
<body>
  <div class="box">
    <h1>Administrador Privado</h1>
    <p style="font-size:13px;color:#565651;margin:0 0 20px;">AD Capital · Gestión de Inmueble</p>
    <?php if ($error): ?><div class="err"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />
      <input type="hidden" name="action" value="login" />
      <label for="email">Correo electrónico</label>
      <input id="email" name="email" type="email" required />
      <label for="password">Contraseña</label>
      <input id="password" name="password" type="password" required />
      <button type="submit">Ingresar</button>
    </form>
  </div>
</body>
</html>
<?php
exit;
endif;

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="leads_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['lead_id', 'oficina', 'estado', 'nombre', 'empresa', 'cargo', 'email', 'telefono', 'necesidad_espacio', 'plazo_mudanza', 'perfil', 'motivo', 'mensaje', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'gclid', 'fbclid', 'li_fat_id', 'fbc', 'fbp', 'page_url', 'referrer', 'webhook_status', 'fecha_hora']);
    $rows = $pdo->query('SELECT * FROM leads ORDER BY id DESC')->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['lead_uuid'], $r['oficina'] ?? '', $r['estado'] ?? 'nuevo',
            $r['full_name'], $r['organization'], $r['cargo'] ?? '',
            $r['email'], $r['phone'], $r['necesidad_espacio'] ?? '', $r['plazo_mudanza'] ?? '',
            $r['profile'], $r['reason'], $r['message'],
            $r['utm_source'], $r['utm_medium'], $r['utm_campaign'], $r['utm_content'], $r['utm_term'],
            $r['gclid'] ?? '', $r['fbclid'] ?? '', $r['li_fat_id'] ?? '',
            $r['fbc'] ?? '', $r['fbp'] ?? '', $r['page_url'] ?? '', $r['referrer'] ?? $r['origin'],
            $r['webhook_status'] ?? 'skipped', $r['fecha_hora'] ?? $r['created_at'],
        ]);
    }
    fclose($out);
    exit;
}

// Authenticated POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Token CSRF inválido.';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        try {
            if ($action === 'save_content' || $action === 'save_draft') {
                $keys = [
                    'brand_name', 'property_name', 'unit_label', 'address', 'operation_type',
                    'surface_sqm', 'floor_number', 'parking_spaces', 'storage_units',
                    'hero_headline', 'hero_subheadline', 'hero_video_note',
                    'presentation_title', 'presentation_body', 'program_items_json',
                    'commercial_conditions_json', 'connectivity_queries_json',
                    'accent_color', 'canvas_color', 'commercial_email', 'commercial_phone',
                    'google_maps_api_key', 'gtm_id', 'ga4_id', 'gads_id', 'meta_pixel_id', 'linkedin_partner_id',
                    'crm_endpoint', 'crm_auth_header', 'crm_auth_token', 'crm_field_map_json',
                ];
                $toggles = ['show_hero', 'show_presentation', 'show_specs', 'show_gallery', 'show_floorplan', 'show_location', 'show_broker', 'require_consent', 'crm_enabled'];

                $collected = [];
                foreach ($keys as $k) {
                    if (isset($_POST[$k])) {
                        $collected[$k] = trim((string) $_POST[$k]);
                    }
                }
                foreach ($toggles as $t) {
                    $collected[$t] = !empty($_POST[$t]) ? '1' : '0';
                }

                if ($action === 'save_draft') {
                    ad_set_setting('draft_overrides_json', json_encode($collected, JSON_UNESCAPED_UNICODE));
                    $flash = 'Borrador guardado. Use "Vista previa" para revisar antes de publicar.';
                } else {
                    foreach ($collected as $k => $v) {
                        ad_set_setting($k, $v);
                    }
                    ad_set_setting('draft_overrides_json', '');
                    $flash = 'Cambios publicados en el sitio en vivo.';
                }
            } elseif ($action === 'publish_draft') {
                $draftJson = ad_get_setting('draft_overrides_json', '');
                $draft = json_decode($draftJson, true);
                if (is_array($draft)) {
                    foreach ($draft as $k => $v) {
                        ad_set_setting((string) $k, (string) $v);
                    }
                    ad_set_setting('draft_overrides_json', '');
                    $flash = 'Borrador publicado correctamente.';
                }
            } elseif ($action === 'upload_video') {
                if (!empty($_FILES['video_mp4']['tmp_name'])) {
                    $res = ad_handle_upload($_FILES['video_mp4'], ['video/mp4' => 'mp4'], 'video', 104857600);
                    ad_set_setting('hero_video_mp4', $res['relative_url']);
                }
                if (!empty($_FILES['video_webm']['tmp_name'])) {
                    $res = ad_handle_upload($_FILES['video_webm'], ['video/webm' => 'webm'], 'video', 104857600);
                    ad_set_setting('hero_video_webm', $res['relative_url']);
                }
                if (!empty($_FILES['hero_poster']['tmp_name'])) {
                    $res = ad_handle_upload($_FILES['hero_poster'], ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'], 'video', 15728640);
                    ad_set_setting('hero_poster', $res['relative_url']);
                }
                $flash = 'Material audiovisual de portada actualizado.';
            } elseif ($action === 'upload_gallery' && !empty($_FILES['gallery_files']['name'][0])) {
                $allowedImg = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                $count = count($_FILES['gallery_files']['name']);
                $maxOrder = (int) $pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM gallery_items')->fetchColumn();
                for ($i = 0; $i < $count; $i++) {
                    $single = [
                        'name' => $_FILES['gallery_files']['name'][$i],
                        'type' => $_FILES['gallery_files']['type'][$i],
                        'tmp_name' => $_FILES['gallery_files']['tmp_name'][$i],
                        'error' => $_FILES['gallery_files']['error'][$i],
                        'size' => $_FILES['gallery_files']['size'][$i],
                    ];
                    $up = ad_handle_upload($single, $allowedImg, 'gallery', 15728640);
                    $maxOrder++;
                    $stmt = $pdo->prepare('INSERT INTO gallery_items (title, program, description, image_url, is_primary, sort_order) VALUES (:t, :p, :d, :u, 0, :o)');
                    $stmt->execute([
                        ':t' => trim((string) ($_POST['gallery_title'] ?? '')) ?: pathinfo($up['original_name'], PATHINFO_FILENAME),
                        ':p' => trim((string) ($_POST['gallery_program'] ?? 'Recinto interior')),
                        ':d' => trim((string) ($_POST['gallery_description'] ?? '')),
                        ':u' => $up['relative_url'],
                        ':o' => $maxOrder,
                    ]);
                }
                $flash = 'Fotografías cargadas en la galería.';
            } elseif ($action === 'gallery_action') {
                $gid = (int) ($_POST['gallery_id'] ?? 0);
                $op = (string) ($_POST['op'] ?? '');
                if ($op === 'primary') {
                    $pdo->exec('UPDATE gallery_items SET is_primary = 0');
                    $pdo->prepare('UPDATE gallery_items SET is_primary = 1 WHERE id = :id')->execute([':id' => $gid]);
                } elseif ($op === 'delete') {
                    $pdo->prepare('DELETE FROM gallery_items WHERE id = :id')->execute([':id' => $gid]);
                } elseif ($op === 'up') {
                    $pdo->prepare('UPDATE gallery_items SET sort_order = sort_order - 2 WHERE id = :id')->execute([':id' => $gid]);
                }
                $flash = 'Galería actualizada.';
            } elseif ($action === 'upload_plan' && !empty($_FILES['plan_file']['tmp_name'])) {
                $up = ad_handle_upload($_FILES['plan_file'], [
                    'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'application/pdf' => 'pdf',
                ], 'plans', 26214400);
                $ftype = $up['mime'] === 'application/pdf' ? 'pdf' : 'image';
                $stmt = $pdo->prepare('INSERT INTO floor_plans (title, file_url, file_type, zones_json, sort_order) VALUES (:t, :u, :ft, :z, 1)');
                $stmt->execute([
                    ':t' => trim((string) ($_POST['plan_title'] ?? 'Planta de distribución')),
                    ':u' => $up['relative_url'],
                    ':ft' => $ftype,
                    ':z' => '[]',
                ]);
                $flash = 'Plano incorporado correctamente.';
            } elseif ($action === 'delete_plan') {
                $pdo->prepare('DELETE FROM floor_plans WHERE id = :id')->execute([':id' => (int) ($_POST['plan_id'] ?? 0)]);
                $flash = 'Plano eliminado.';
            } elseif ($action === 'upload_doc' && !empty($_FILES['doc_file']['tmp_name'])) {
                $up = ad_handle_upload($_FILES['doc_file'], [
                    'application/pdf' => 'pdf', 'image/png' => 'png', 'image/jpeg' => 'jpg',
                ], 'docs', 26214400);
                $pdo->prepare('INSERT INTO documents (title, file_url, created_at) VALUES (:t, :u, :ts)')->execute([
                    ':t' => trim((string) ($_POST['doc_title'] ?? $up['original_name'])),
                    ':u' => $up['relative_url'],
                    ':ts' => gmdate('Y-m-d H:i:s'),
                ]);
                $flash = 'Documento descargable agregado.';
            } elseif ($action === 'delete_doc') {
                $pdo->prepare('DELETE FROM documents WHERE id = :id')->execute([':id' => (int) ($_POST['doc_id'] ?? 0)]);
                $flash = 'Documento eliminado.';
            } elseif ($action === 'retry_crm') {
                $res = ad_dispatch_lead_to_crm((int) ($_POST['lead_id'] ?? 0));
                $flash = 'Reintento CRM ejecutado. Estado: ' . $res['status'];
            } elseif ($action === 'update_estado') {
                $lid = (int) ($_POST['lead_id'] ?? 0);
                $newEstado = (string) ($_POST['estado'] ?? 'nuevo');
                if (in_array($newEstado, ['nuevo', 'contactado', 'visita', 'propuesta', 'arrendado'], true)) {
                    $pdo->prepare('UPDATE leads SET estado = :st, updated_at = :ts WHERE id = :id')
                        ->execute([':st' => $newEstado, ':ts' => gmdate('c'), ':id' => $lid]);
                    $flash = 'Estado del lead actualizado a "' . $newEstado . '".';
                }
            }
        } catch (Throwable $ex) {
            $error = $ex->getMessage();
        }
    }
}

$s = ad_get_all_settings(true);
$hasDraft = trim(ad_get_setting('draft_overrides_json', '')) !== '';
$gallery = $pdo->query('SELECT * FROM gallery_items ORDER BY is_primary DESC, sort_order ASC, id ASC')->fetchAll();
$plans = $pdo->query('SELECT * FROM floor_plans ORDER BY sort_order ASC, id ASC')->fetchAll();
$docs = $pdo->query('SELECT * FROM documents ORDER BY id DESC')->fetchAll();
$leads = $pdo->query('SELECT * FROM leads ORDER BY id DESC LIMIT 100')->fetchAll();
$csrf = csrf_token();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Administrador — <?= e($s['property_name'] ?? 'AD Capital') ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#F5F4F0] text-[#111210] antialiased">
  <header class="border-b border-[#111210]/12 bg-[#FFFFFF]">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-6 py-4">
      <div>
        <span class="text-xs font-mono text-[#8A6D46]">ADMIN PRIVADO · <?= e($s['subdomain'] ?? '') ?></span>
        <h1 class="text-lg font-semibold"><?= e($s['property_name'] ?? 'AD Capital') ?></h1>
      </div>
      <div class="flex flex-wrap items-center gap-3 text-xs">
        <a href="../" target="_blank" class="border border-[#111210]/20 px-3 py-2 hover:border-[#111210]">Ver sitio publicado</a>
        <a href="../?preview=1" target="_blank" class="border border-[#1E3A2F] text-[#1E3A2F] px-3 py-2">Vista previa borrador</a>
        <?php if ($hasDraft): ?>
          <form method="post" class="inline">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
            <input type="hidden" name="action" value="publish_draft" />
            <button type="submit" class="bg-[#1E3A2F] text-white px-3 py-2 font-medium">Publicar borrador</button>
          </form>
        <?php endif; ?>
        <a href="?logout=1" class="text-[#565651] underline px-2">Cerrar sesión</a>
      </div>
    </div>
  </header>

  <main class="mx-auto max-w-6xl space-y-10 px-6 py-10">
    <?php if ($flash): ?><div class="border border-[#1E3A2F] bg-[#ECFDF5] p-4 text-sm"><?= e($flash) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="border border-[#9A3412] bg-[#FEF2F2] p-4 text-sm text-[#9A3412]"><?= e($error) ?></div><?php endif; ?>

    <!-- 1. Contenidos, Secciones, Identidad, Analítica y CRM -->
    <section class="border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8">
      <h2 class="text-xl font-semibold">1. Contenidos, identidad, analítica y CRM</h2>
      <form method="post" class="mt-6 space-y-6">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
          <div><label class="block text-xs font-semibold mb-1">Nombre edificio</label><input name="property_name" value="<?= e($s['property_name'] ?? '') ?>" class="w-full border p-2 text-sm" /></div>
          <div><label class="block text-xs font-semibold mb-1">Piso / Unidad</label><input name="unit_label" value="<?= e($s['unit_label'] ?? '') ?>" class="w-full border p-2 text-sm" /></div>
          <div><label class="block text-xs font-semibold mb-1">Dirección</label><input name="address" value="<?= e($s['address'] ?? '') ?>" class="w-full border p-2 text-sm" /></div>
          <div><label class="block text-xs font-semibold mb-1">Superficie (m²)</label><input name="surface_sqm" value="<?= e($s['surface_sqm'] ?? '') ?>" class="w-full border p-2 text-sm" /></div>
          <div><label class="block text-xs font-semibold mb-1">Piso</label><input name="floor_number" value="<?= e($s['floor_number'] ?? '') ?>" class="w-full border p-2 text-sm" /></div>
          <div><label class="block text-xs font-semibold mb-1">Estacionamientos</label><input name="parking_spaces" value="<?= e($s['parking_spaces'] ?? '') ?>" class="w-full border p-2 text-sm" /></div>
          <div><label class="block text-xs font-semibold mb-1">Bodegas</label><input name="storage_units" value="<?= e($s['storage_units'] ?? '') ?>" class="w-full border p-2 text-sm" /></div>
          <div><label class="block text-xs font-semibold mb-1">Color de acento</label><input type="color" name="accent_color" value="<?= e($s['accent_color'] ?? '#1E3A2F') ?>" class="h-10 w-full border p-1" /></div>
          <div><label class="block text-xs font-semibold mb-1">Color de fondo base</label><input type="color" name="canvas_color" value="<?= e($s['canvas_color'] ?? '#F5F4F0') ?>" class="h-10 w-full border p-1" /></div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div><label class="block text-xs font-semibold mb-1">Titular portada</label><input name="hero_headline" value="<?= e($s['hero_headline'] ?? '') ?>" class="w-full border p-2 text-sm" /></div>
          <div><label class="block text-xs font-semibold mb-1">Nota estado de video</label><input name="hero_video_note" value="<?= e($s['hero_video_note'] ?? '') ?>" class="w-full border p-2 text-sm" /></div>
        </div>
        <div><label class="block text-xs font-semibold mb-1">Bajada portada</label><textarea name="hero_subheadline" rows="2" class="w-full border p-2 text-sm"><?= e($s['hero_subheadline'] ?? '') ?></textarea></div>
        <div><label class="block text-xs font-semibold mb-1">Título presentación</label><input name="presentation_title" value="<?= e($s['presentation_title'] ?? '') ?>" class="w-full border p-2 text-sm" /></div>
        <div><label class="block text-xs font-semibold mb-1">Texto presentación</label><textarea name="presentation_body" rows="3" class="w-full border p-2 text-sm"><?= e($s['presentation_body'] ?? '') ?></textarea></div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div><label class="block text-xs font-semibold mb-1">Programa interior (JSON array)</label><textarea name="program_items_json" rows="4" class="w-full border p-2 font-mono text-xs"><?= e($s['program_items_json'] ?? '[]') ?></textarea></div>
          <div><label class="block text-xs font-semibold mb-1">Condiciones comerciales (JSON)</label><textarea name="commercial_conditions_json" rows="4" class="w-full border p-2 font-mono text-xs"><?= e($s['commercial_conditions_json'] ?? '[]') ?></textarea></div>
        </div>

        <div class="border-t pt-4">
          <p class="text-xs font-semibold mb-2">Secciones activas</p>
          <div class="flex flex-wrap gap-4 text-xs">
            <?php foreach (['show_hero'=>'Portada','show_presentation'=>'Presentación','show_specs'=>'Superficies','show_gallery'=>'Galería','show_floorplan'=>'Planos','show_location'=>'Mapa','show_broker'=>'Contacto/Brokers'] as $tk => $tl): ?>
              <label class="flex items-center gap-1.5"><input type="checkbox" name="<?= $tk ?>" value="1" <?= ($s[$tk] ?? '1') === '1' ? 'checked' : '' ?> /> <?= $tl ?></label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="border-t pt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
          <div><label class="block text-xs font-semibold mb-1">Google Maps API Key</label><input name="google_maps_api_key" value="<?= e($s['google_maps_api_key'] ?? '') ?>" class="w-full border p-2 text-xs font-mono" /></div>
          <div><label class="block text-xs font-semibold mb-1">Google Tag Manager ID</label><input name="gtm_id" value="<?= e($s['gtm_id'] ?? '') ?>" placeholder="GTM-XXXX" class="w-full border p-2 text-xs font-mono" /></div>
          <div><label class="block text-xs font-semibold mb-1">GA4 ID</label><input name="ga4_id" value="<?= e($s['ga4_id'] ?? '') ?>" placeholder="G-XXXX" class="w-full border p-2 text-xs font-mono" /></div>
          <div><label class="block text-xs font-semibold mb-1">Google Ads ID</label><input name="gads_id" value="<?= e($s['gads_id'] ?? '') ?>" class="w-full border p-2 text-xs font-mono" /></div>
          <div><label class="block text-xs font-semibold mb-1">Meta Pixel ID</label><input name="meta_pixel_id" value="<?= e($s['meta_pixel_id'] ?? '') ?>" class="w-full border p-2 text-xs font-mono" /></div>
          <div><label class="block text-xs font-semibold mb-1">LinkedIn Partner ID</label><input name="linkedin_partner_id" value="<?= e($s['linkedin_partner_id'] ?? '') ?>" class="w-full border p-2 text-xs font-mono" /></div>
        </div>
        <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="require_consent" value="1" <?= ($s['require_consent'] ?? '1') === '1' ? 'checked' : '' ?> /> Requerir consentimiento previo antes de activar rastreadores</label>

        <div class="border-t pt-4 space-y-4">
          <label class="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="crm_enabled" value="1" <?= ($s['crm_enabled'] ?? '0') === '1' ? 'checked' : '' ?> /> Activar derivación automática al CRM</label>
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div><label class="block text-xs font-semibold mb-1">Endpoint HTTPS CRM</label><input name="crm_endpoint" value="<?= e($s['crm_endpoint'] ?? '') ?>" placeholder="https://crm.empresa.cl/api/leads" class="w-full border p-2 text-xs font-mono" /></div>
            <div><label class="block text-xs font-semibold mb-1">Header Auth</label><input name="crm_auth_header" value="<?= e($s['crm_auth_header'] ?? 'Authorization') ?>" class="w-full border p-2 text-xs font-mono" /></div>
            <div><label class="block text-xs font-semibold mb-1">Token / Credencial</label><input name="crm_auth_token" type="password" value="<?= e($s['crm_auth_token'] ?? '') ?>" class="w-full border p-2 text-xs font-mono" /></div>
          </div>
          <div><label class="block text-xs font-semibold mb-1">Correspondencia de campos CRM (JSON)</label><textarea name="crm_field_map_json" rows="2" class="w-full border p-2 font-mono text-xs"><?= e($s['crm_field_map_json'] ?? '{}') ?></textarea></div>
        </div>

        <div class="flex flex-wrap gap-3">
          <button type="submit" name="action" value="save_draft" class="border border-[#111210] px-5 py-2.5 text-xs font-medium">Guardar borrador</button>
          <button type="submit" name="action" value="save_content" class="bg-[#111210] text-white px-5 py-2.5 text-xs font-medium">Publicar cambios</button>
        </div>
      </form>
    </section>

    <!-- 2. Video de portada -->
    <section class="border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8">
      <h2 class="text-xl font-semibold">2. Video de portada (subida directa desde computador)</h2>
      <form method="post" enctype="multipart/form-data" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
        <input type="hidden" name="action" value="upload_video" />
        <div class="border border-dashed border-[#111210]/30 p-4 text-xs"><label class="block font-semibold mb-2">Archivo MP4</label><input type="file" name="video_mp4" accept="video/mp4" /></div>
        <div class="border border-dashed border-[#111210]/30 p-4 text-xs"><label class="block font-semibold mb-2">Archivo WebM</label><input type="file" name="video_webm" accept="video/webm" /></div>
        <div class="border border-dashed border-[#111210]/30 p-4 text-xs"><label class="block font-semibold mb-2">Imagen respaldo (Poster)</label><input type="file" name="hero_poster" accept="image/*" /></div>
        <div class="sm:col-span-3"><button type="submit" class="bg-[#111210] text-white px-5 py-2.5 text-xs font-medium">Subir / Reemplazar video</button></div>
      </form>
    </section>

    <!-- 3. Galería de interiores -->
    <section class="border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8">
      <h2 class="text-xl font-semibold">3. Galería fotográfica (carga múltiple y arrastrar archivos)</h2>
      <form method="post" enctype="multipart/form-data" class="mt-4 space-y-4">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
        <input type="hidden" name="action" value="upload_gallery" />
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
          <input name="gallery_title" placeholder="Título del espacio" class="border p-2 text-sm" />
          <input name="gallery_program" placeholder="Subtítulo / Piso" class="border p-2 text-sm" />
          <input name="gallery_description" placeholder="Descripción breve" class="border p-2 text-sm" />
        </div>
        <div class="border border-dashed border-[#111210]/35 bg-[#F5F4F0] p-6 text-xs">
          <input type="file" name="gallery_files[]" multiple accept="image/*" class="w-full" />
        </div>
        <button type="submit" class="bg-[#111210] text-white px-5 py-2.5 text-xs font-medium">Subir fotografías</button>
      </form>

      <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <?php foreach ($gallery as $g): ?>
          <div class="border p-3 text-xs space-y-2">
            <img src="../<?= e($g['image_url']) ?>" alt="" class="h-32 w-full object-cover" />
            <p class="font-semibold"><?= e($g['title']) ?> <?= $g['is_primary'] ? '(Principal)' : '' ?></p>
            <div class="flex gap-2">
              <form method="post"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" /><input type="hidden" name="action" value="gallery_action" /><input type="hidden" name="gallery_id" value="<?= (int) $g['id'] ?>" /><button name="op" value="primary" class="underline">Principal</button> <button name="op" value="up" class="underline">Subir orden</button> <button name="op" value="delete" class="underline text-[#9A3412]">Eliminar</button></form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- 4. Planos y Documentos -->
    <section class="border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8 grid grid-cols-1 gap-8 lg:grid-cols-2">
      <div>
        <h2 class="text-xl font-semibold">4. Planos (PNG / JPG / PDF)</h2>
        <form method="post" enctype="multipart/form-data" class="mt-4 space-y-3 text-xs">
          <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
          <input type="hidden" name="action" value="upload_plan" />
          <input name="plan_title" placeholder="Nombre del plano (ej. Piso 11 — Of. 1101)" class="w-full border p-2 text-sm" required />
          <input type="file" name="plan_file" accept="image/*,application/pdf" required />
          <button type="submit" class="bg-[#111210] text-white px-4 py-2 font-medium">Subir plano</button>
        </form>
        <ul class="mt-4 space-y-2 text-xs">
          <?php foreach ($plans as $p): ?>
            <li class="flex justify-between border-b pb-2"><span><?= e($p['title']) ?> (<?= e($p['file_type']) ?>)</span><form method="post"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" /><input type="hidden" name="action" value="delete_plan" /><input type="hidden" name="plan_id" value="<?= (int) $p['id'] ?>" /><button class="text-[#9A3412] underline">Eliminar</button></form></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div>
        <h2 class="text-xl font-semibold">5. Documentos descargables</h2>
        <form method="post" enctype="multipart/form-data" class="mt-4 space-y-3 text-xs">
          <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
          <input type="hidden" name="action" value="upload_doc" />
          <input name="doc_title" placeholder="Título del documento (ej. Ficha Comercial)" class="w-full border p-2 text-sm" required />
          <input type="file" name="doc_file" accept="application/pdf,image/*" required />
          <button type="submit" class="bg-[#111210] text-white px-4 py-2 font-medium">Subir documento</button>
        </form>
        <ul class="mt-4 space-y-2 text-xs">
          <?php foreach ($docs as $d): ?>
            <li class="flex justify-between border-b pb-2"><span><?= e($d['title']) ?></span><form method="post"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" /><input type="hidden" name="action" value="delete_doc" /><input type="hidden" name="doc_id" value="<?= (int) $d['id'] ?>" /><button class="text-[#9A3412] underline">Eliminar</button></form></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </section>

    <!-- 5. Contactos recibidos & Estado CRM -->
    <section class="border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <h2 class="text-xl font-semibold">6. Contactos recibidos y derivación CRM</h2>
        <a href="?export=csv" class="bg-[#1E3A2F] text-white px-4 py-2 text-xs font-medium">Exportar CSV</a>
      </div>
      <div class="mt-4 overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
          <thead>
            <tr class="border-b">
              <th class="py-2 pr-3">Fecha</th>
              <th class="py-2 pr-3">Nombre / Empresa / Cargo</th>
              <th class="py-2 pr-3">Requerimiento</th>
              <th class="py-2 pr-3">UTM / IDs</th>
              <th class="py-2 pr-3">Estado comercial</th>
              <th class="py-2 pr-3">Webhook / CRM</th>
              <th class="py-2">Acción</th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <?php foreach ($leads as $l): ?>
              <tr>
                <td class="py-2 pr-3 font-mono"><?= e($l['fecha_hora'] ?? $l['created_at']) ?></td>
                <td class="py-2 pr-3"><strong><?= e($l['full_name']) ?></strong><br><?= e($l['organization']) ?> <?= !empty($l['cargo']) ? '· ' . e($l['cargo']) : '' ?><br><?= e($l['email']) ?> · <?= e($l['phone']) ?></td>
                <td class="py-2 pr-3"><?= e($l['necesidad_espacio'] ?? '-') ?><br><?= e($l['plazo_mudanza'] ?? '-') ?></td>
                <td class="py-2 pr-3 font-mono"><?= e(($l['utm_source'] ?: '-') . '/' . ($l['utm_campaign'] ?: '-')) ?><br><?= e($l['oficina'] ?? '') ?></td>
                <td class="py-2 pr-3">
                  <form method="post" class="flex items-center gap-1">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
                    <input type="hidden" name="action" value="update_estado" />
                    <input type="hidden" name="lead_id" value="<?= (int) $l['id'] ?>" />
                    <select name="estado" onchange="this.form.submit()" class="border px-2 py-1 text-xs bg-white">
                      <?php foreach (['nuevo', 'contactado', 'visita', 'propuesta', 'arrendado'] as $stOpt): ?>
                        <option value="<?= $stOpt ?>" <?= ($l['estado'] ?? 'nuevo') === $stOpt ? 'selected' : '' ?>><?= ucfirst($stOpt) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </form>
                </td>
                <td class="py-2 pr-3 font-mono"><?= e($l['webhook_status'] ?? 'skipped') ?> / <?= e($l['crm_status']) ?></td>
                <td class="py-2">
                  <form method="post"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" /><input type="hidden" name="action" value="retry_crm" /><input type="hidden" name="lead_id" value="<?= (int) $l['id'] ?>" /><button class="underline">Reintentar CRM</button></form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</body>
</html>
