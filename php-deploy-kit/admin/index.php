<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/bootstrap.php';
require_once dirname(__DIR__) . '/lib/crm.php';

if (!ad_is_installed()) {
    header('Location: ../install.php');
    exit;
}

$pdo = ad_pdo();

/**
 * Evolución idempotente de esquema para CRM Pro y gestión de equipo
 * sin modificar install.php.
 */
function ad_admin_ensure_schema(PDO $pdo): void
{
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

    $getColumns = static function (string $table) use ($pdo, $driver): array {
        $cols = [];
        if ($driver === 'sqlite') {
            $rows = $pdo->query("PRAGMA table_info({$table})")->fetchAll();
            foreach ($rows as $r) {
                $cols[] = (string) ($r['name'] ?? '');
            }
        } else {
            $rows = $pdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll();
            foreach ($rows as $r) {
                $cols[] = (string) ($r['Field'] ?? '');
            }
        }
        return $cols;
    };

    try {
        $leadCols = $getColumns('leads');
        if (!in_array('internal_notes', $leadCols, true)) {
            $pdo->exec('ALTER TABLE leads ADD COLUMN internal_notes TEXT');
        }
        if (!in_array('assigned_to', $leadCols, true)) {
            $pdo->exec('ALTER TABLE leads ADD COLUMN assigned_to VARCHAR(120)');
        }
        if (!in_array('last_contacted_at', $leadCols, true)) {
            $pdo->exec('ALTER TABLE leads ADD COLUMN last_contacted_at VARCHAR(40)');
        }

        $userCols = $getColumns('users');
        if (!in_array('full_name', $userCols, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN full_name VARCHAR(120)');
        }
        if (!in_array('role', $userCols, true)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN role VARCHAR(60) DEFAULT 'Administrador'");
        }
    } catch (Throwable $ex) {
        // Silencioso en caso de permisos restringidos
    }
}

ad_admin_ensure_schema($pdo);

$flash = null;
$error = null;
$allowedTabs = [
    'crm', 'identity', 'hero', 'presentation', 'specs',
    'gallery', 'floorplan', 'location', 'broker', 'tracking', 'team',
];
$activeTab = (string) ($_POST['active_tab'] ?? $_GET['tab'] ?? 'crm');
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'crm';
}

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
        if ($user && password_verify($pass, (string) $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_user_id'] = (int) $user['id'];
            $_SESSION['admin_email'] = (string) $user['email'];
            $_SESSION['admin_name'] = trim((string) ($user['full_name'] ?? '')) ?: (string) $user['email'];
            $_SESSION['admin_role'] = trim((string) ($user['role'] ?? '')) ?: 'Administrador';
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
  <title>Acceso CRM & CMS — AD Capital</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,500;12..96,600&family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/admin.css" />
</head>
<body class="min-h-screen bg-[#F5F4F0] text-[#111210] antialiased flex items-center justify-center p-6">
  <div class="w-full max-w-md border border-[#111210]/15 bg-[#FFFFFF] p-8 sm:p-10 shadow-sm">
    <p class="font-mono text-[11px] uppercase tracking-[0.18em] text-[#8A6D46]">AD CAPITAL · CONSOLA COMERCIAL</p>
    <h1 class="mt-2 font-display text-3xl font-medium tracking-tight text-[#111210]">Acceso Administrador</h1>
    <p class="mt-2 text-sm text-[#565651]">Gestión editorial del inmueble, campañas y seguimiento de leads.</p>
    <?php if ($error): ?>
      <div class="mt-5 border border-[#9A3412]/40 bg-[#FEF2F2] px-4 py-3 text-xs text-[#9A3412]"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" class="mt-6 space-y-4">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />
      <input type="hidden" name="action" value="login" />
      <div>
        <label for="email" class="block text-xs font-medium text-[#111210] mb-1.5">Correo electrónico</label>
        <input id="email" name="email" type="email" required autocomplete="email" class="w-full border border-[#111210]/20 bg-[#F5F4F0]/40 px-3.5 py-2.5 text-sm focus:border-[#1E3A2F] focus:bg-white focus:outline-none" />
      </div>
      <div>
        <label for="password" class="block text-xs font-medium text-[#111210] mb-1.5">Contraseña</label>
        <input id="password" name="password" type="password" required autocomplete="current-password" class="w-full border border-[#111210]/20 bg-[#F5F4F0]/40 px-3.5 py-2.5 text-sm focus:border-[#1E3A2F] focus:bg-white focus:outline-none" />
      </div>
      <button type="submit" class="mt-2 w-full bg-[#111210] px-5 py-3 text-sm font-medium text-[#F5F4F0] transition-colors hover:bg-[#1E3A2F] cursor-pointer">
        Ingresar al panel
      </button>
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
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($out, [
        'lead_id', 'oficina', 'estado', 'responsable', 'nombre', 'empresa', 'cargo',
        'email', 'telefono', 'necesidad_espacio', 'plazo_mudanza', 'perfil', 'motivo',
        'mensaje', 'notas_internas', 'utm_source', 'utm_medium', 'utm_campaign',
        'utm_content', 'utm_term', 'gclid', 'fbclid', 'li_fat_id', 'fbc', 'fbp',
        'page_url', 'referrer', 'webhook_status', 'crm_status', 'fecha_hora',
    ]);
    $rows = $pdo->query('SELECT * FROM leads ORDER BY id DESC')->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['lead_uuid'], $r['oficina'] ?? '', $r['estado'] ?? 'nuevo', $r['assigned_to'] ?? '',
            $r['full_name'], $r['organization'], $r['cargo'] ?? '',
            $r['email'], $r['phone'], $r['necesidad_espacio'] ?? '', $r['plazo_mudanza'] ?? '',
            $r['profile'], $r['reason'], $r['message'], $r['internal_notes'] ?? '',
            $r['utm_source'], $r['utm_medium'], $r['utm_campaign'], $r['utm_content'], $r['utm_term'],
            $r['gclid'] ?? '', $r['fbclid'] ?? '', $r['li_fat_id'] ?? '',
            $r['fbc'] ?? '', $r['fbp'] ?? '', $r['page_url'] ?? '', $r['referrer'] ?? $r['origin'],
            $r['webhook_status'] ?? 'skipped', $r['crm_status'] ?? '', $r['fecha_hora'] ?? $r['created_at'],
        ]);
    }
    fclose($out);
    exit;
}

// Authenticated POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Token CSRF inválido. Recargue la página e intente nuevamente.';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        try {
            if ($action === 'save_content' || $action === 'save_draft') {
                $keys = [
                    // Identidad
                    'brand_name', 'property_name', 'unit_label', 'address', 'operation_type', 'subdomain',
                    'accent_color', 'canvas_color',
                    // 00 Portada
                    'hero_headline', 'hero_subheadline', 'hero_video_note',
                    'hero_surface_kicker', 'hero_plan_link_label', 'hero_cta_label',
                    // 01 Presentación
                    'section_01_badge', 'presentation_title', 'presentation_body', 'presentation_secondary_body',
                    'presentation_program_title', 'presentation_image_caption', 'program_items_json',
                    // 02 Superficies
                    'section_02_badge', 'surface_sqm', 'spec_surface_detail',
                    'floor_number', 'spec_floor_detail',
                    'parking_spaces', 'spec_parking_detail',
                    'storage_units', 'spec_storage_detail',
                    'specs_left_title', 'specs_left_subtitle', 'confirmed_specs_json',
                    'specs_right_title', 'specs_right_subtitle', 'commercial_conditions_json',
                    'specs_cta_text', 'specs_cta_button',
                    // 03 Galería
                    'section_03_badge', 'gallery_title', 'gallery_subtitle',
                    // 04 Planos
                    'floorplan_badge', 'floorplan_intro',
                    // 05 Ubicación
                    'section_05_badge', 'location_title', 'location_body', 'location_hint',
                    'connectivity_queries_json', 'google_maps_api_key',
                    // 06 Brokers, Formulario y Footer
                    'section_06_badge', 'broker_title', 'broker_body', 'broker_cards_json',
                    'broker_cta_1_label', 'broker_cta_2_label',
                    'form_title', 'form_subtitle', 'form_consent_text',
                    'commercial_email', 'commercial_phone',
                    'footer_description', 'privacy_modal_title', 'privacy_modal_p1', 'privacy_modal_p2',
                    // Tracking & CRM externo
                    'gtm_id', 'ga4_id', 'gads_id', 'meta_pixel_id', 'linkedin_partner_id',
                    'crm_endpoint', 'crm_auth_header', 'crm_auth_token', 'crm_field_map_json',
                ];
                $toggles = [
                    'show_hero', 'show_presentation', 'show_specs', 'show_gallery',
                    'show_floorplan', 'show_location', 'show_broker', 'require_consent', 'crm_enabled',
                ];

                $collected = [];
                foreach ($keys as $k) {
                    if (array_key_exists($k, $_POST)) {
                        $collected[$k] = trim((string) $_POST[$k]);
                    }
                }
                foreach ($toggles as $t) {
                    $collected[$t] = !empty($_POST[$t]) ? '1' : '0';
                }

                if ($action === 'save_draft') {
                    ad_set_setting('draft_overrides_json', json_encode($collected, JSON_UNESCAPED_UNICODE));
                    $flash = 'Borrador guardado correctamente. Use "Vista previa borrador" para revisar antes de publicar.';
                } else {
                    foreach ($collected as $k => $v) {
                        ad_set_setting($k, $v);
                    }
                    ad_set_setting('draft_overrides_json', '');
                    $flash = 'Todos los cambios editoriales fueron publicados en el sitio en vivo.';
                }
            } elseif ($action === 'publish_draft') {
                $draftJson = ad_get_setting('draft_overrides_json', '');
                $draft = json_decode($draftJson, true);
                if (is_array($draft)) {
                    foreach ($draft as $k => $v) {
                        ad_set_setting((string) $k, (string) $v);
                    }
                    ad_set_setting('draft_overrides_json', '');
                    $flash = 'Borrador publicado en vivo correctamente.';
                }
            } elseif ($action === 'discard_draft') {
                ad_set_setting('draft_overrides_json', '');
                $flash = 'Borrador descartado. Se muestran los valores publicados actualmente.';
            } elseif ($action === 'upload_video') {
                $updated = 0;
                if (!empty($_FILES['video_mp4']['tmp_name'])) {
                    $res = ad_handle_upload($_FILES['video_mp4'], ['video/mp4' => 'mp4'], 'video', 104857600);
                    ad_set_setting('hero_video_mp4', $res['relative_url']);
                    $updated++;
                }
                if (!empty($_FILES['video_webm']['tmp_name'])) {
                    $res = ad_handle_upload($_FILES['video_webm'], ['video/webm' => 'webm'], 'video', 104857600);
                    ad_set_setting('hero_video_webm', $res['relative_url']);
                    $updated++;
                }
                if (!empty($_FILES['hero_poster']['tmp_name'])) {
                    $res = ad_handle_upload($_FILES['hero_poster'], ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'], 'video', 15728640);
                    ad_set_setting('hero_poster', $res['relative_url']);
                    $updated++;
                }
                $flash = $updated > 0 ? 'Material audiovisual de portada actualizado.' : 'Seleccione al menos un archivo para subir.';
            } elseif ($action === 'clear_media') {
                $key = (string) ($_POST['media_key'] ?? '');
                if (in_array($key, ['hero_video_mp4', 'hero_video_webm', 'hero_poster', 'presentation_image'], true)) {
                    ad_set_setting($key, '');
                    $flash = 'Archivo multimedia desvinculado correctamente.';
                }
            } elseif ($action === 'upload_presentation_image' && !empty($_FILES['presentation_file']['tmp_name'])) {
                $res = ad_handle_upload($_FILES['presentation_file'], ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'], 'presentation', 15728640);
                ad_set_setting('presentation_image', $res['relative_url']);
                $flash = 'Fotografía de presentación actualizada.';
            } elseif ($action === 'upload_gallery' && !empty($_FILES['gallery_files']['name'][0])) {
                $allowedImg = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                $count = count($_FILES['gallery_files']['name']);
                $maxOrder = (int) $pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM gallery_items')->fetchColumn();
                $uploadedCount = 0;
                for ($i = 0; $i < $count; $i++) {
                    if (empty($_FILES['gallery_files']['tmp_name'][$i])) {
                        continue;
                    }
                    $single = [
                        'name' => $_FILES['gallery_files']['name'][$i],
                        'type' => $_FILES['gallery_files']['type'][$i],
                        'tmp_name' => $_FILES['gallery_files']['tmp_name'][$i],
                        'error' => $_FILES['gallery_files']['error'][$i],
                        'size' => $_FILES['gallery_files']['size'][$i],
                    ];
                    $up = ad_handle_upload($single, $allowedImg, 'gallery', 15728640);
                    $maxOrder++;
                    $baseTitle = trim((string) ($_POST['gallery_title'] ?? ''));
                    $finalTitle = $baseTitle !== ''
                        ? ($count > 1 ? $baseTitle . ' (' . ($i + 1) . ')' : $baseTitle)
                        : pathinfo($up['original_name'], PATHINFO_FILENAME);
                    $stmt = $pdo->prepare('INSERT INTO gallery_items (title, program, description, image_url, is_primary, sort_order) VALUES (:t, :p, :d, :u, 0, :o)');
                    $stmt->execute([
                        ':t' => $finalTitle,
                        ':p' => trim((string) ($_POST['gallery_program'] ?? '')) ?: 'Recinto interior',
                        ':d' => trim((string) ($_POST['gallery_description'] ?? '')),
                        ':u' => $up['relative_url'],
                        ':o' => $maxOrder,
                    ]);
                    $uploadedCount++;
                }
                $flash = $uploadedCount . ' fotografía(s) agregada(s) a la galería.';
            } elseif ($action === 'update_gallery_item') {
                $gid = (int) ($_POST['gallery_id'] ?? 0);
                $title = trim((string) ($_POST['item_title'] ?? ''));
                $program = trim((string) ($_POST['item_program'] ?? ''));
                $description = trim((string) ($_POST['item_description'] ?? ''));
                $sortOrder = (int) ($_POST['item_sort_order'] ?? 0);
                if ($gid > 0 && $title !== '') {
                    if (!empty($_FILES['replace_image']['tmp_name'])) {
                        $up = ad_handle_upload($_FILES['replace_image'], ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'], 'gallery', 15728640);
                        $pdo->prepare('UPDATE gallery_items SET title = :t, program = :p, description = :d, sort_order = :o, image_url = :u WHERE id = :id')
                            ->execute([':t' => $title, ':p' => $program, ':d' => $description, ':o' => $sortOrder, ':u' => $up['relative_url'], ':id' => $gid]);
                    } else {
                        $pdo->prepare('UPDATE gallery_items SET title = :t, program = :p, description = :d, sort_order = :o WHERE id = :id')
                            ->execute([':t' => $title, ':p' => $program, ':d' => $description, ':o' => $sortOrder, ':id' => $gid]);
                    }
                    $flash = 'Fotografía "' . $title . '" actualizada.';
                }
            } elseif ($action === 'gallery_action') {
                $gid = (int) ($_POST['gallery_id'] ?? 0);
                $op = (string) ($_POST['op'] ?? '');
                if ($op === 'primary') {
                    $pdo->exec('UPDATE gallery_items SET is_primary = 0');
                    $pdo->prepare('UPDATE gallery_items SET is_primary = 1 WHERE id = :id')->execute([':id' => $gid]);
                    $flash = 'Fotografía marcada como principal.';
                } elseif ($op === 'delete') {
                    $pdo->prepare('DELETE FROM gallery_items WHERE id = :id')->execute([':id' => $gid]);
                    $flash = 'Fotografía eliminada de la galería.';
                } elseif ($op === 'up') {
                    $pdo->prepare('UPDATE gallery_items SET sort_order = sort_order - 2 WHERE id = :id')->execute([':id' => $gid]);
                    $flash = 'Orden de fotografía actualizado.';
                }
            } elseif ($action === 'upload_plan' && !empty($_FILES['plan_file']['tmp_name'])) {
                $up = ad_handle_upload($_FILES['plan_file'], [
                    'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'application/pdf' => 'pdf',
                ], 'plans', 26214400);
                $ftype = $up['mime'] === 'application/pdf' ? 'pdf' : 'image';
                $maxOrder = (int) $pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM floor_plans')->fetchColumn();
                $stmt = $pdo->prepare('INSERT INTO floor_plans (title, file_url, file_type, zones_json, sort_order) VALUES (:t, :u, :ft, :z, :o)');
                $stmt->execute([
                    ':t' => trim((string) ($_POST['plan_title'] ?? 'Planta de distribución')),
                    ':u' => $up['relative_url'],
                    ':ft' => $ftype,
                    ':z' => '[]',
                    ':o' => $maxOrder + 1,
                ]);
                $flash = 'Plano incorporado correctamente.';
            } elseif ($action === 'update_plan') {
                $pid = (int) ($_POST['plan_id'] ?? 0);
                $title = trim((string) ($_POST['plan_title'] ?? ''));
                $sortOrder = (int) ($_POST['plan_sort_order'] ?? 1);
                if ($pid > 0 && $title !== '') {
                    if (!empty($_FILES['replace_plan_file']['tmp_name'])) {
                        $up = ad_handle_upload($_FILES['replace_plan_file'], [
                            'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'application/pdf' => 'pdf',
                        ], 'plans', 26214400);
                        $ftype = $up['mime'] === 'application/pdf' ? 'pdf' : 'image';
                        $pdo->prepare('UPDATE floor_plans SET title = :t, sort_order = :o, file_url = :u, file_type = :ft WHERE id = :id')
                            ->execute([':t' => $title, ':o' => $sortOrder, ':u' => $up['relative_url'], ':ft' => $ftype, ':id' => $pid]);
                    } else {
                        $pdo->prepare('UPDATE floor_plans SET title = :t, sort_order = :o WHERE id = :id')
                            ->execute([':t' => $title, ':o' => $sortOrder, ':id' => $pid]);
                    }
                    $flash = 'Datos del plano actualizados.';
                }
            } elseif ($action === 'save_plan_zones') {
                $pid = (int) ($_POST['plan_id'] ?? 0);
                $rawZones = (string) ($_POST['zones_json'] ?? '[]');
                $decoded = json_decode($rawZones, true);
                if ($pid > 0 && is_array($decoded)) {
                    $pdo->prepare('UPDATE floor_plans SET zones_json = :z WHERE id = :id')
                        ->execute([':z' => json_encode(array_values($decoded), JSON_UNESCAPED_UNICODE), ':id' => $pid]);
                    $flash = 'Zonas interactivas del plano guardadas correctamente (' . count($decoded) . ' recintos).';
                } else {
                    $error = 'No se pudieron procesar las zonas del plano.';
                }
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
            } elseif ($action === 'update_doc') {
                $did = (int) ($_POST['doc_id'] ?? 0);
                $title = trim((string) ($_POST['doc_title'] ?? ''));
                if ($did > 0 && $title !== '') {
                    $pdo->prepare('UPDATE documents SET title = :t WHERE id = :id')->execute([':t' => $title, ':id' => $did]);
                    $flash = 'Nombre del documento actualizado.';
                }
            } elseif ($action === 'delete_doc') {
                $pdo->prepare('DELETE FROM documents WHERE id = :id')->execute([':id' => (int) ($_POST['doc_id'] ?? 0)]);
                $flash = 'Documento eliminado.';
            } elseif ($action === 'retry_crm') {
                $res = ad_dispatch_lead_to_crm((int) ($_POST['lead_id'] ?? 0));
                $flash = 'Reintento CRM ejecutado. Estado: ' . ($res['status'] ?? 'completado');
            } elseif ($action === 'update_estado') {
                $lid = (int) ($_POST['lead_id'] ?? 0);
                $newEstado = (string) ($_POST['estado'] ?? 'nuevo');
                if ($lid > 0 && in_array($newEstado, ['nuevo', 'contactado', 'visita', 'propuesta', 'arrendado'], true)) {
                    $pdo->prepare('UPDATE leads SET estado = :st, updated_at = :ts WHERE id = :id')
                        ->execute([':st' => $newEstado, ':ts' => gmdate('c'), ':id' => $lid]);
                    $flash = 'Estado comercial actualizado a "' . ucfirst($newEstado) . '".';
                }
            } elseif ($action === 'save_lead_detail') {
                $lid = (int) ($_POST['lead_id'] ?? 0);
                $newEstado = (string) ($_POST['estado'] ?? 'nuevo');
                $assignedTo = trim((string) ($_POST['assigned_to'] ?? ''));
                $notes = trim((string) ($_POST['internal_notes'] ?? ''));
                if ($lid > 0 && in_array($newEstado, ['nuevo', 'contactado', 'visita', 'propuesta', 'arrendado'], true)) {
                    $now = gmdate('c');
                    $pdo->prepare('UPDATE leads SET estado = :st, assigned_to = :asg, internal_notes = :nt, last_contacted_at = :lc, updated_at = :ts WHERE id = :id')
                        ->execute([
                            ':st' => $newEstado,
                            ':asg' => $assignedTo,
                            ':nt' => $notes,
                            ':lc' => $newEstado !== 'nuevo' ? $now : null,
                            ':ts' => $now,
                            ':id' => $lid,
                        ]);
                    $flash = 'Ficha del lead guardada correctamente.';
                }
            } elseif ($action === 'create_user') {
                $fullName = trim((string) ($_POST['user_full_name'] ?? ''));
                $email = strtolower(trim((string) ($_POST['user_email'] ?? '')));
                $role = trim((string) ($_POST['user_role'] ?? 'Editor comercial')) ?: 'Editor comercial';
                $pass = (string) ($_POST['user_password'] ?? '');
                if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new RuntimeException('Ingrese un nombre y un correo electrónico válido.');
                }
                if (strlen($pass) < 8) {
                    throw new RuntimeException('La contraseña debe tener al menos 8 caracteres.');
                }
                $exists = $pdo->prepare('SELECT id FROM users WHERE email = :e LIMIT 1');
                $exists->execute([':e' => $email]);
                if ($exists->fetch()) {
                    throw new RuntimeException('Ya existe una cuenta registrada con ese correo electrónico.');
                }
                $pdo->prepare('INSERT INTO users (email, password_hash, full_name, role, created_at) VALUES (:e, :h, :n, :r, :ts)')
                    ->execute([
                        ':e' => $email,
                        ':h' => password_hash($pass, PASSWORD_DEFAULT),
                        ':n' => $fullName,
                        ':r' => $role,
                        ':ts' => gmdate('Y-m-d H:i:s'),
                    ]);
                $flash = 'Usuario "' . $fullName . '" agregado al equipo.';
            } elseif ($action === 'update_user') {
                $uid = (int) ($_POST['user_id'] ?? 0);
                $fullName = trim((string) ($_POST['user_full_name'] ?? ''));
                $role = trim((string) ($_POST['user_role'] ?? 'Editor comercial')) ?: 'Editor comercial';
                if ($uid > 0 && $fullName !== '') {
                    $pdo->prepare('UPDATE users SET full_name = :n, role = :r WHERE id = :id')
                        ->execute([':n' => $fullName, ':r' => $role, ':id' => $uid]);
                    if ($uid === (int) ($_SESSION['admin_user_id'] ?? 0)) {
                        $_SESSION['admin_name'] = $fullName;
                        $_SESSION['admin_role'] = $role;
                    }
                    $flash = 'Perfil de equipo actualizado.';
                }
            } elseif ($action === 'change_password') {
                $targetUid = (int) ($_POST['target_user_id'] ?? ($_SESSION['admin_user_id'] ?? 0));
                $newPass = (string) ($_POST['new_password'] ?? '');
                if (strlen($newPass) < 8) {
                    throw new RuntimeException('La nueva contraseña debe tener al menos 8 caracteres.');
                }
                if ($targetUid === (int) ($_SESSION['admin_user_id'] ?? 0)) {
                    $curr = (string) ($_POST['current_password'] ?? '');
                    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
                    $stmt->execute([':id' => $targetUid]);
                    $row = $stmt->fetch();
                    if (!$row || !password_verify($curr, (string) $row['password_hash'])) {
                        throw new RuntimeException('Su contraseña actual no coincide.');
                    }
                }
                $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = :id')
                    ->execute([':h' => password_hash($newPass, PASSWORD_DEFAULT), ':id' => $targetUid]);
                $flash = 'Contraseña actualizada correctamente.';
            } elseif ($action === 'delete_user') {
                $uid = (int) ($_POST['user_id'] ?? 0);
                $currentUid = (int) ($_SESSION['admin_user_id'] ?? 0);
                $totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
                if ($uid === $currentUid) {
                    throw new RuntimeException('No puede eliminar su propia cuenta mientras tiene sesión activa.');
                }
                if ($totalUsers <= 1) {
                    throw new RuntimeException('Debe permanecer al menos un usuario administrador activo.');
                }
                $pdo->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $uid]);
                $flash = 'Usuario eliminado del equipo.';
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
$leads = $pdo->query('SELECT * FROM leads ORDER BY id DESC LIMIT 300')->fetchAll();
$teamUsers = $pdo->query('SELECT id, email, full_name, role, created_at FROM users ORDER BY id ASC')->fetchAll();
$csrf = csrf_token();

// Logs CRM agrupados por lead_id
$crmLogsByLead = [];
try {
    $allLogs = $pdo->query('SELECT * FROM crm_logs ORDER BY id DESC LIMIT 400')->fetchAll();
    foreach ($allLogs as $log) {
        $lid = (int) ($log['lead_id'] ?? 0);
        if (!isset($crmLogsByLead[$lid])) {
            $crmLogsByLead[$lid] = [];
        }
        if (count($crmLogsByLead[$lid]) < 5) {
            $crmLogsByLead[$lid][] = $log;
        }
    }
} catch (Throwable $ex) {
    $crmLogsByLead = [];
}

// KPIs CRM
$stageOrder = ['nuevo', 'contactado', 'visita', 'propuesta', 'arrendado'];
$stageMeta = [
    'nuevo'      => ['label' => 'Nuevo',      'badge' => 'bg-[#111210]/8 text-[#111210] border-[#111210]/15'],
    'contactado' => ['label' => 'Contactado', 'badge' => 'bg-[#1E3A2F]/10 text-[#1E3A2F] border-[#1E3A2F]/25'],
    'visita'     => ['label' => 'Visita',     'badge' => 'bg-[#8A6D46]/12 text-[#8A6D46] border-[#8A6D46]/30'],
    'propuesta'  => ['label' => 'Propuesta',  'badge' => 'bg-amber-50 text-amber-800 border-amber-300'],
    'arrendado'  => ['label' => 'Arrendado',  'badge' => 'bg-emerald-50 text-emerald-800 border-emerald-300'],
];
$stageCounts = array_fill_keys($stageOrder, 0);
foreach ($leads as $l) {
    $stVal = (string) ($l['estado'] ?? 'nuevo');
    if (!isset($stageCounts[$stVal])) {
        $stVal = 'nuevo';
    }
    $stageCounts[$stVal]++;
}
$totalLeadsCount = count($leads);
$activePipelineCount = $stageCounts['visita'] + $stageCounts['propuesta'];
$conversionPct = $totalLeadsCount > 0 ? round(($stageCounts['arrendado'] / $totalLeadsCount) * 100, 1) : 0.0;

// Helpers de valores actuales o defaults visibles en CMS (para que no haya campos vacíos confusos)
$sv = static function (string $key, string $default = '') use ($s): string {
    $val = trim((string) ($s[$key] ?? ''));
    return $val !== '' ? $val : $default;
};

$unitNumberDisplay = str_ireplace('Piso 11 · ', '', (string) ($s['unit_label'] ?? 'Oficina 1101'));

// Decodificar repeaters con fallback limpio para que el editor visual siempre muestre las filas editables
$programItemsArr = json_decode((string) ($s['program_items_json'] ?? '[]'), true);
if (!is_array($programItemsArr)) {
    $programItemsArr = [];
}

$confirmedSpecsArr = json_decode((string) ($s['confirmed_specs_json'] ?? '[]'), true);
if (!is_array($confirmedSpecsArr)) {
    $confirmedSpecsArr = [];
}

$commercialCondArr = json_decode((string) ($s['commercial_conditions_json'] ?? '[]'), true);
if (!is_array($commercialCondArr)) {
    $commercialCondArr = [];
}

$connectivityArr = json_decode((string) ($s['connectivity_queries_json'] ?? '[]'), true);
if (!is_array($connectivityArr)) {
    $connectivityArr = [];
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
$brokerCardsArr = json_decode((string) ($s['broker_cards_json'] ?? ''), true);
if (!is_array($brokerCardsArr) || count($brokerCardsArr) === 0) {
    $brokerCardsArr = $defaultBrokerCards;
}

$crmFieldMapAssoc = json_decode((string) ($s['crm_field_map_json'] ?? '{}'), true);
if (!is_array($crmFieldMapAssoc)) {
    $crmFieldMapAssoc = [];
}
$crmFieldMapPairs = [];
foreach ($crmFieldMapAssoc as $srcK => $dstK) {
    $crmFieldMapPairs[] = ['source' => (string) $srcK, 'target' => (string) $dstK];
}

// Datos planos con aspect ratio real para editor visual de zonas
$plansPayload = [];
foreach ($plans as $pl) {
    $aspectW = 4096;
    $aspectH = 1384;
    $viewBoxH = 338;
    if (($pl['file_type'] ?? 'image') !== 'pdf' && !empty($pl['file_url'])) {
        $localPath = dirname(__DIR__) . '/' . ltrim((string) $pl['file_url'], '/');
        if (is_file($localPath)) {
            $dim = @getimagesize($localPath);
            if (is_array($dim) && !empty($dim[0]) && !empty($dim[1])) {
                $aspectW = (int) $dim[0];
                $aspectH = (int) $dim[1];
                $viewBoxH = max(120, (int) round(1000 * ($aspectH / $aspectW)));
            }
        }
    }
    $zDecoded = json_decode((string) ($pl['zones_json'] ?? '[]'), true);
    $plansPayload[] = [
        'id' => (int) $pl['id'],
        'title' => (string) $pl['title'],
        'file_url' => (string) $pl['file_url'],
        'file_type' => (string) $pl['file_type'],
        'viewBoxH' => $viewBoxH,
        'zones' => is_array($zDecoded) ? array_values($zDecoded) : [],
    ];
}

// Payload seguro de leads para el drawer CRM
$leadsMap = [];
foreach ($leads as $l) {
    $lid = (int) $l['id'];
    $leadsMap[(string) $lid] = [
        'id' => $lid,
        'lead_uuid' => (string) ($l['lead_uuid'] ?? ''),
        'oficina' => (string) ($l['oficina'] ?? ''),
        'estado' => (string) ($l['estado'] ?? 'nuevo'),
        'assigned_to' => (string) ($l['assigned_to'] ?? ''),
        'internal_notes' => (string) ($l['internal_notes'] ?? ''),
        'full_name' => (string) ($l['full_name'] ?? ''),
        'organization' => (string) ($l['organization'] ?? ''),
        'cargo' => (string) ($l['cargo'] ?? ''),
        'email' => (string) ($l['email'] ?? ''),
        'phone' => (string) ($l['phone'] ?? ''),
        'necesidad_espacio' => (string) ($l['necesidad_espacio'] ?? ''),
        'plazo_mudanza' => (string) ($l['plazo_mudanza'] ?? ''),
        'profile' => (string) ($l['profile'] ?? ''),
        'reason' => (string) ($l['reason'] ?? ''),
        'message' => (string) ($l['message'] ?? ''),
        'utm_source' => (string) ($l['utm_source'] ?? ''),
        'utm_medium' => (string) ($l['utm_medium'] ?? ''),
        'utm_campaign' => (string) ($l['utm_campaign'] ?? ''),
        'utm_content' => (string) ($l['utm_content'] ?? ''),
        'utm_term' => (string) ($l['utm_term'] ?? ''),
        'gclid' => (string) ($l['gclid'] ?? ''),
        'fbclid' => (string) ($l['fbclid'] ?? ''),
        'li_fat_id' => (string) ($l['li_fat_id'] ?? ''),
        'fbc' => (string) ($l['fbc'] ?? ''),
        'fbp' => (string) ($l['fbp'] ?? ''),
        'page_url' => (string) ($l['page_url'] ?? ''),
        'referrer' => (string) ($l['referrer'] ?? $l['origin'] ?? ''),
        'fecha_hora' => (string) ($l['fecha_hora'] ?? $l['created_at'] ?? ''),
        'last_contacted_at' => (string) ($l['last_contacted_at'] ?? ''),
        'webhook_status' => (string) ($l['webhook_status'] ?? 'skipped'),
        'crm_status' => (string) ($l['crm_status'] ?? 'skipped'),
        'logs' => $crmLogsByLead[$lid] ?? [],
    ];
}

$navItems = [
    ['id' => 'crm',          'group' => 'COMERCIAL', 'code' => 'CRM', 'label' => 'CRM & Pipeline',      'badge' => (string) $totalLeadsCount],
    ['id' => 'identity',     'group' => 'LANDING',   'code' => 'ID',  'label' => 'Identidad y Secciones', 'badge' => ''],
    ['id' => 'hero',         'group' => 'LANDING',   'code' => '00',  'label' => 'Portada y Video',     'badge' => ''],
    ['id' => 'presentation', 'group' => 'LANDING',   'code' => '01',  'label' => 'Presentación',        'badge' => ''],
    ['id' => 'specs',        'group' => 'LANDING',   'code' => '02',  'label' => 'Superficies y Docs',  'badge' => ''],
    ['id' => 'gallery',      'group' => 'LANDING',   'code' => '03',  'label' => 'Galería',             'badge' => (string) count($gallery)],
    ['id' => 'floorplan',    'group' => 'LANDING',   'code' => '04',  'label' => 'Planos y Zonas',      'badge' => (string) count($plans)],
    ['id' => 'location',     'group' => 'LANDING',   'code' => '05',  'label' => 'Mapa y Conectividad', 'badge' => ''],
    ['id' => 'broker',       'group' => 'LANDING',   'code' => '06',  'label' => 'Brokers, Form y Footer', 'badge' => ''],
    ['id' => 'tracking',     'group' => 'SISTEMA',   'code' => 'TAG', 'label' => 'Tracking y CRM Ext.', 'badge' => ''],
    ['id' => 'team',         'group' => 'SISTEMA',   'code' => 'USR', 'label' => 'Equipo y Seguridad',  'badge' => (string) count($teamUsers)],
];
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>CRM & CMS — <?= e($s['property_name'] ?? 'AD Capital') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,500;12..96,600&family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/admin.css" />
</head>
<body class="min-h-screen bg-[#F5F4F0] text-[#111210] antialiased">
  <!-- Formulario maestro unificado: todos los inputs de settings se vinculan con form="cmsMasterForm" para evitar formularios anidados y nunca perder cambios entre pestañas -->
  <form id="cmsMasterForm" method="post" class="hidden">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
    <input type="hidden" name="active_tab" id="masterActiveTabInput" value="<?= e($activeTab) ?>" />
    <input type="hidden" name="program_items_json" id="input_program_items_json" value="<?= e(json_encode($programItemsArr, JSON_UNESCAPED_UNICODE)) ?>" />
    <input type="hidden" name="confirmed_specs_json" id="input_confirmed_specs_json" value="<?= e(json_encode($confirmedSpecsArr, JSON_UNESCAPED_UNICODE)) ?>" />
    <input type="hidden" name="commercial_conditions_json" id="input_commercial_conditions_json" value="<?= e(json_encode($commercialCondArr, JSON_UNESCAPED_UNICODE)) ?>" />
    <input type="hidden" name="connectivity_queries_json" id="input_connectivity_queries_json" value="<?= e(json_encode($connectivityArr, JSON_UNESCAPED_UNICODE)) ?>" />
    <input type="hidden" name="broker_cards_json" id="input_broker_cards_json" value="<?= e(json_encode($brokerCardsArr, JSON_UNESCAPED_UNICODE)) ?>" />
    <input type="hidden" name="crm_field_map_json" id="input_crm_field_map_json" value="<?= e(json_encode($crmFieldMapAssoc, JSON_UNESCAPED_UNICODE)) ?>" />
  </form>

  <!-- Topbar Corporativa -->
  <header class="sticky top-0 z-30 border-b border-[#111210]/12 bg-[#FFFFFF]/95 backdrop-blur-sm">
    <div class="mx-auto flex max-w-[1600px] flex-wrap items-center justify-between gap-4 px-5 py-3.5 lg:px-8">
      <div class="flex items-center gap-4">
        <button type="button" id="mobileSidebarToggle" class="inline-flex h-10 w-10 items-center justify-center border border-[#111210]/15 bg-[#F5F4F0] text-[#111210] lg:hidden" aria-label="Menú de secciones">
          <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></svg>
        </button>
        <div>
          <div class="flex flex-wrap items-center gap-2">
            <span class="font-mono text-[11px] uppercase tracking-[0.16em] text-[#8A6D46]"><?= e(strtoupper($s['brand_name'] ?? 'AD CAPITAL')) ?> · CRM PRO</span>
            <?php if (!empty($s['subdomain'])): ?>
              <span class="border border-[#111210]/12 bg-[#F5F4F0] px-2 py-0.5 font-mono text-[11px] text-[#565651]"><?= e($s['subdomain']) ?></span>
            <?php endif; ?>
            <?php if ($hasDraft): ?>
              <span class="border border-amber-300 bg-amber-50 px-2 py-0.5 font-mono text-[11px] text-amber-800">Borrador pendiente</span>
            <?php endif; ?>
          </div>
          <h1 class="font-display text-lg font-medium tracking-tight text-[#111210]">
            <?= e($s['property_name'] ?? 'AD Capital') ?>
            <span class="text-sm font-normal text-[#565651]">· <?= e($s['unit_label'] ?? '') ?></span>
          </h1>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2.5 text-xs">
        <a href="../" target="_blank" class="inline-flex items-center gap-1.5 border border-[#111210]/20 bg-[#FFFFFF] px-3.5 py-2 font-medium text-[#111210] hover:border-[#111210]">
          Ver sitio en vivo
          <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
        </a>
        <a href="../?preview=1" target="_blank" class="inline-flex items-center gap-1.5 border border-[#1E3A2F]/40 bg-[#1E3A2F]/5 px-3.5 py-2 font-medium text-[#1E3A2F] hover:bg-[#1E3A2F]/10">
          Vista previa borrador
        </a>
        <?php if ($hasDraft): ?>
          <form method="post" class="inline">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
            <input type="hidden" name="active_tab" class="tab-sync-input" value="<?= e($activeTab) ?>" />
            <input type="hidden" name="action" value="publish_draft" />
            <button type="submit" class="bg-[#1E3A2F] px-3.5 py-2 font-medium text-[#F5F4F0] hover:bg-[#111210] cursor-pointer">Publicar borrador</button>
          </form>
        <?php endif; ?>
        <div class="hidden sm:flex items-center gap-2 border-l border-[#111210]/12 pl-3 text-[#565651]">
          <span class="font-medium text-[#111210]"><?= e((string) ($_SESSION['admin_name'] ?? $_SESSION['admin_email'] ?? 'Admin')) ?></span>
          <a href="?logout=1" class="underline hover:text-[#111210]">Salir</a>
        </div>
      </div>
    </div>
  </header>

  <div class="mx-auto flex max-w-[1600px] flex-col lg:flex-row">
    <!-- Sidebar Persistente -->
    <aside id="adminSidebar" class="hidden w-full shrink-0 border-b border-[#111210]/12 bg-[#FFFFFF] lg:block lg:min-h-[calc(100vh-4.5rem)] lg:w-72 lg:border-b-0 lg:border-r">
      <nav class="p-4 space-y-6" aria-label="Secciones del panel">
        <?php
        $groups = ['COMERCIAL' => 'Comercial & Leads', 'LANDING' => 'Editor de Landing por Sección', 'SISTEMA' => 'Integraciones y Equipo'];
        foreach ($groups as $gKey => $gLabel):
        ?>
          <div>
            <p class="px-3 mb-2 font-mono text-[10px] uppercase tracking-[0.18em] text-[#8A6D46]"><?= e($gLabel) ?></p>
            <div class="space-y-1">
              <?php foreach ($navItems as $item): if ($item['group'] !== $gKey) continue; $isActive = ($activeTab === $item['id']); ?>
                <button
                  type="button"
                  data-tab-target="<?= e($item['id']) ?>"
                  class="nav-tab-btn flex w-full items-center justify-between px-3 py-2.5 text-left text-[13px] transition-colors cursor-pointer <?= $isActive ? 'bg-[#111210] text-[#F5F4F0] font-medium' : 'text-[#565651] hover:bg-[#F5F4F0] hover:text-[#111210]' ?>"
                >
                  <span class="flex items-center gap-2.5">
                    <span class="font-mono text-[10px] opacity-75 w-7"><?= e($item['code']) ?></span>
                    <span><?= e($item['label']) ?></span>
                  </span>
                  <?php if ($item['badge'] !== ''): ?>
                    <span class="font-mono text-[11px] px-1.5 py-0.5 <?= $isActive ? 'bg-[#F5F4F0]/15 text-[#F5F4F0]' : 'bg-[#F5F4F0] text-[#565651]' ?>"><?= e($item['badge']) ?></span>
                  <?php endif; ?>
                </button>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
        <div class="border-t border-[#111210]/10 pt-4 px-3 lg:hidden">
          <a href="?logout=1" class="text-xs text-[#565651] underline">Cerrar sesión (<?= e((string) ($_SESSION['admin_email'] ?? '')) ?>)</a>
        </div>
      </nav>
    </aside>

    <!-- Área de Trabajo Principal -->
    <main class="min-w-0 flex-1 p-5 sm:p-8 lg:p-10 space-y-6 pb-28">
      <?php if ($flash): ?>
        <div class="flex items-center justify-between border border-[#1E3A2F]/40 bg-[#ECFDF5] px-5 py-3.5 text-sm text-[#1E3A2F]">
          <span><?= e($flash) ?></span>
        </div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="border border-[#9A3412]/40 bg-[#FEF2F2] px-5 py-3.5 text-sm text-[#9A3412]">
          <?= e($error) ?>
        </div>
      <?php endif; ?>

      <!-- Barra Sticky de Guardado para Pestañas CMS -->
      <div id="cmsSaveBar" class="<?= in_array($activeTab, ['crm', 'team'], true) ? 'hidden' : 'flex' ?> flex-wrap items-center justify-between gap-4 border border-[#111210]/15 bg-[#FFFFFF] px-5 py-3.5 shadow-sm">
        <div class="text-xs text-[#565651]">
          <strong class="text-[#111210]">Edición por sección sin JSON:</strong> todos los textos, tablas y listas se guardan en conjunto.
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
          <?php if ($hasDraft): ?>
            <button type="submit" form="cmsMasterForm" name="action" value="discard_draft" class="border border-[#9A3412]/30 px-3.5 py-2 text-xs font-medium text-[#9A3412] hover:bg-[#FEF2F2] cursor-pointer">Descartar borrador</button>
          <?php endif; ?>
          <button type="submit" form="cmsMasterForm" name="action" value="save_draft" class="border border-[#111210] bg-[#FFFFFF] px-4 py-2 text-xs font-medium text-[#111210] hover:bg-[#F5F4F0] cursor-pointer">Guardar borrador</button>
          <button type="submit" form="cmsMasterForm" name="action" value="save_content" class="bg-[#111210] px-5 py-2 text-xs font-medium text-[#F5F4F0] hover:bg-[#1E3A2F] cursor-pointer">Publicar cambios en vivo</button>
        </div>
      </div>

      <!-- =========================================================
           TAB 1: CRM & PIPELINE PRO
           ========================================================= -->
      <section data-tab-panel="crm" class="<?= $activeTab === 'crm' ? '' : 'hidden' ?> space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
          <div>
            <p class="font-mono text-[11px] uppercase tracking-[0.16em] text-[#8A6D46]">COMERCIAL · CRM PRO</p>
            <h2 class="mt-1 font-display text-2xl sm:text-3xl font-medium tracking-tight">Pipeline y Seguimiento de Oportunidades</h2>
          </div>
          <div class="flex flex-wrap items-center gap-2.5">
            <div class="inline-flex border border-[#111210]/20 bg-[#FFFFFF] p-0.5 text-xs">
              <button type="button" id="viewKanbanBtn" class="px-3 py-1.5 font-medium bg-[#111210] text-[#F5F4F0] cursor-pointer">Pipeline Kanban</button>
              <button type="button" id="viewTableBtn" class="px-3 py-1.5 font-medium text-[#565651] hover:text-[#111210] cursor-pointer">Vista Tabla</button>
            </div>
            <a href="?export=csv" class="inline-flex items-center gap-1.5 bg-[#1E3A2F] px-4 py-2 text-xs font-medium text-[#F5F4F0] hover:bg-[#111210]">
              Exportar CSV completo
            </a>
          </div>
        </div>

        <!-- KPIs Ejecutivos -->
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
          <div class="border border-[#111210]/12 bg-[#FFFFFF] p-5">
            <p class="font-mono text-[11px] uppercase tracking-wider text-[#565651]">Total leads</p>
            <p class="mt-2 font-display text-3xl font-medium"><?= $totalLeadsCount ?></p>
            <p class="mt-1 text-xs text-[#565651]">Registrados en <?= e($s['property_name'] ?? 'inmueble') ?></p>
          </div>
          <div class="border border-[#111210]/12 bg-[#FFFFFF] p-5">
            <p class="font-mono text-[11px] uppercase tracking-wider text-[#565651]">Sin contactar (Nuevo)</p>
            <p class="mt-2 font-display text-3xl font-medium text-[#8A6D46]"><?= $stageCounts['nuevo'] ?></p>
            <p class="mt-1 text-xs text-[#565651]">Requieren primer contacto</p>
          </div>
          <div class="border border-[#111210]/12 bg-[#FFFFFF] p-5">
            <p class="font-mono text-[11px] uppercase tracking-wider text-[#565651]">Visitas y Propuestas</p>
            <p class="mt-2 font-display text-3xl font-medium text-[#1E3A2F]"><?= $activePipelineCount ?></p>
            <p class="mt-1 text-xs text-[#565651]"><?= $stageCounts['visita'] ?> visitas · <?= $stageCounts['propuesta'] ?> propuestas</p>
          </div>
          <div class="border border-[#111210]/12 bg-[#FFFFFF] p-5">
            <p class="font-mono text-[11px] uppercase tracking-wider text-[#565651]">Arrendados / Conversión</p>
            <p class="mt-2 font-display text-3xl font-medium"><?= $stageCounts['arrendado'] ?> <span class="text-base font-mono text-[#565651]">(<?= $conversionPct ?>%)</span></p>
            <p class="mt-1 text-xs text-[#565651]">Cierres confirmados</p>
          </div>
        </div>

        <!-- Filtros -->
        <div class="flex flex-wrap items-center gap-3 border border-[#111210]/12 bg-[#FFFFFF] p-4">
          <input type="search" id="crmSearchInput" placeholder="Buscar por nombre, empresa, correo o campaña UTM..." class="min-w-[240px] flex-1 border border-[#111210]/20 bg-[#F5F4F0]/40 px-3.5 py-2 text-xs focus:border-[#1E3A2F] focus:bg-white focus:outline-none" />
          <select id="crmStageFilter" class="border border-[#111210]/20 bg-[#FFFFFF] px-3 py-2 text-xs">
            <option value="">Todas las etapas</option>
            <?php foreach ($stageOrder as $stKey): ?>
              <option value="<?= e($stKey) ?>"><?= e($stageMeta[$stKey]['label']) ?> (<?= $stageCounts[$stKey] ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Vista Kanban -->
        <div id="crmKanbanView" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5">
          <?php foreach ($stageOrder as $stKey): ?>
            <div class="flex flex-col border border-[#111210]/12 bg-[#FFFFFF]">
              <div class="flex items-center justify-between border-b border-[#111210]/10 bg-[#F5F4F0]/70 px-3.5 py-2.5">
                <span class="text-xs font-semibold text-[#111210]"><?= e($stageMeta[$stKey]['label']) ?></span>
                <span class="font-mono text-[11px] border px-1.5 py-0.5 <?= e($stageMeta[$stKey]['badge']) ?>"><?= $stageCounts[$stKey] ?></span>
              </div>
              <div class="space-y-2.5 p-3 min-h-[220px]">
                <?php
                $hasInCol = false;
                foreach ($leads as $l):
                    $lStage = (string) ($l['estado'] ?? 'nuevo');
                    if ($lStage !== $stKey) continue;
                    $hasInCol = true;
                    $searchBlob = strtolower(trim(($l['full_name'] ?? '') . ' ' . ($l['organization'] ?? '') . ' ' . ($l['email'] ?? '') . ' ' . ($l['utm_campaign'] ?? '') . ' ' . ($l['utm_source'] ?? '')));
                ?>
                  <div class="crm-lead-card border border-[#111210]/15 bg-[#FFFFFF] p-3.5 text-xs transition-colors hover:border-[#1E3A2F]" data-stage="<?= e($lStage) ?>" data-search="<?= e($searchBlob) ?>">
                    <div class="flex items-start justify-between gap-2">
                      <button type="button" class="open-lead-drawer text-left font-semibold text-[#111210] hover:text-[#1E3A2F] hover:underline cursor-pointer" data-lead-id="<?= (int) $l['id'] ?>">
                        <?= e($l['full_name']) ?>
                      </button>
                      <span class="font-mono text-[10px] text-[#565651] shrink-0"><?= e(substr((string) ($l['fecha_hora'] ?? $l['created_at'] ?? ''), 0, 10)) ?></span>
                    </div>
                    <p class="mt-0.5 text-[11px] text-[#565651] truncate"><?= e($l['organization'] ?: 'Sin empresa') ?><?= !empty($l['cargo']) ? ' · ' . e($l['cargo']) : '' ?></p>
                    <div class="mt-2.5 flex flex-wrap gap-1">
                      <?php if (!empty($l['necesidad_espacio'])): ?>
                        <span class="bg-[#F5F4F0] px-1.5 py-0.5 text-[10px] text-[#111210]"><?= e($l['necesidad_espacio']) ?></span>
                      <?php endif; ?>
                      <?php if (!empty($l['plazo_mudanza'])): ?>
                        <span class="bg-[#F5F4F0] px-1.5 py-0.5 text-[10px] text-[#565651]"><?= e($l['plazo_mudanza']) ?></span>
                      <?php endif; ?>
                      <?php if (!empty($l['utm_source'])): ?>
                        <span class="border border-[#1E3A2F]/20 bg-[#1E3A2F]/5 px-1.5 py-0.5 font-mono text-[10px] text-[#1E3A2F]"><?= e($l['utm_source']) ?></span>
                      <?php endif; ?>
                    </div>
                    <?php if (!empty($l['assigned_to'])): ?>
                      <p class="mt-2 font-mono text-[10px] text-[#8A6D46]">Resp: <?= e($l['assigned_to']) ?></p>
                    <?php endif; ?>
                    <div class="mt-3 flex items-center justify-between gap-2 border-t border-[#111210]/8 pt-2">
                      <form method="post" class="flex-1">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
                        <input type="hidden" name="active_tab" value="crm" />
                        <input type="hidden" name="action" value="update_estado" />
                        <input type="hidden" name="lead_id" value="<?= (int) $l['id'] ?>" />
                        <select name="estado" onchange="this.form.submit()" class="w-full border border-[#111210]/15 bg-[#F5F4F0]/50 px-1.5 py-1 text-[11px]">
                          <?php foreach ($stageOrder as $stOpt): ?>
                            <option value="<?= e($stOpt) ?>" <?= $lStage === $stOpt ? 'selected' : '' ?>><?= e($stageMeta[$stOpt]['label']) ?></option>
                          <?php endforeach; ?>
                        </select>
                      </form>
                      <button type="button" class="open-lead-drawer border border-[#111210]/20 px-2 py-1 text-[11px] font-medium hover:border-[#111210] cursor-pointer" data-lead-id="<?= (int) $l['id'] ?>">Ficha</button>
                    </div>
                  </div>
                <?php endforeach; ?>
                <?php if (!$hasInCol): ?>
                  <p class="py-6 text-center text-[11px] text-[#565651]/70">Sin leads en esta etapa</p>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Vista Tabla -->
        <div id="crmTableView" class="hidden border border-[#111210]/12 bg-[#FFFFFF] overflow-x-auto">
          <table class="w-full text-left text-xs border-collapse">
            <thead>
              <tr class="border-b border-[#111210]/12 bg-[#F5F4F0]/70 font-mono text-[11px] text-[#565651]">
                <th class="px-4 py-3">Fecha</th>
                <th class="px-4 py-3">Contacto y Empresa</th>
                <th class="px-4 py-3">Requerimiento</th>
                <th class="px-4 py-3">Origen / Campaña</th>
                <th class="px-4 py-3">Responsable</th>
                <th class="px-4 py-3">Etapa</th>
                <th class="px-4 py-3">CRM / Webhook</th>
                <th class="px-4 py-3 text-right">Acciones</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#111210]/10">
              <?php foreach ($leads as $l):
                $lStage = (string) ($l['estado'] ?? 'nuevo');
                $searchBlob = strtolower(trim(($l['full_name'] ?? '') . ' ' . ($l['organization'] ?? '') . ' ' . ($l['email'] ?? '') . ' ' . ($l['utm_campaign'] ?? '') . ' ' . ($l['utm_source'] ?? '')));
              ?>
                <tr class="crm-lead-card hover:bg-[#F5F4F0]/40" data-stage="<?= e($lStage) ?>" data-search="<?= e($searchBlob) ?>">
                  <td class="px-4 py-3 font-mono text-[11px] text-[#565651] whitespace-nowrap"><?= e(substr((string) ($l['fecha_hora'] ?? $l['created_at'] ?? ''), 0, 16)) ?></td>
                  <td class="px-4 py-3">
                    <button type="button" class="open-lead-drawer font-semibold text-[#111210] hover:text-[#1E3A2F] hover:underline cursor-pointer" data-lead-id="<?= (int) $l['id'] ?>"><?= e($l['full_name']) ?></button>
                    <div class="text-[#565651]"><?= e($l['organization'] ?: '-') ?><?= !empty($l['cargo']) ? ' · ' . e($l['cargo']) : '' ?></div>
                    <div class="font-mono text-[11px] text-[#565651]"><?= e($l['email']) ?> · <?= e($l['phone']) ?></div>
                  </td>
                  <td class="px-4 py-3">
                    <div><?= e($l['necesidad_espacio'] ?: '-') ?></div>
                    <div class="text-[#565651]"><?= e($l['plazo_mudanza'] ?: '-') ?> · <?= e($l['profile'] ?: '-') ?></div>
                  </td>
                  <td class="px-4 py-3 font-mono text-[11px]">
                    <div><?= e(($l['utm_source'] ?: 'directo') . ' / ' . ($l['utm_campaign'] ?: '-')) ?></div>
                    <div class="text-[#565651]"><?= e($l['oficina'] ?? '') ?></div>
                  </td>
                  <td class="px-4 py-3 text-[#565651]"><?= e($l['assigned_to'] ?: 'Sin asignar') ?></td>
                  <td class="px-4 py-3">
                    <form method="post">
                      <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
                      <input type="hidden" name="active_tab" value="crm" />
                      <input type="hidden" name="action" value="update_estado" />
                      <input type="hidden" name="lead_id" value="<?= (int) $l['id'] ?>" />
                      <select name="estado" onchange="this.form.submit()" class="border border-[#111210]/20 bg-white px-2 py-1 text-xs">
                        <?php foreach ($stageOrder as $stOpt): ?>
                          <option value="<?= e($stOpt) ?>" <?= $lStage === $stOpt ? 'selected' : '' ?>><?= e($stageMeta[$stOpt]['label']) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </form>
                  </td>
                  <td class="px-4 py-3 font-mono text-[11px]"><?= e(($l['webhook_status'] ?? 'skipped') . ' / ' . ($l['crm_status'] ?? 'skipped')) ?></td>
                  <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                    <button type="button" class="open-lead-drawer border border-[#111210]/20 px-2.5 py-1 font-medium hover:border-[#111210] cursor-pointer" data-lead-id="<?= (int) $l['id'] ?>">Ver ficha</button>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($leads)): ?>
                <tr><td colspan="8" class="px-4 py-8 text-center text-[#565651]">Aún no hay consultas registradas en este inmueble.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- =========================================================
           TAB 2: IDENTIDAD, COLORES Y VISIBILIDAD DE SECCIONES
           ========================================================= -->
      <section data-tab-panel="identity" class="<?= $activeTab === 'identity' ? '' : 'hidden' ?> space-y-6">
        <div class="border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8 space-y-6">
          <div>
            <p class="font-mono text-[11px] uppercase tracking-[0.16em] text-[#8A6D46]">IDENTIDAD GENERAL DEL INMUEBLE</p>
            <h2 class="mt-1 font-display text-2xl font-medium">Datos base del edificio y estilo visual</h2>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div><label class="block text-xs font-medium mb-1">Marca / Comercializadora</label><input form="cmsMasterForm" name="brand_name" value="<?= e($sv('brand_name', 'AD Capital')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
            <div><label class="block text-xs font-medium mb-1">Nombre del edificio</label><input form="cmsMasterForm" name="property_name" value="<?= e($sv('property_name', 'Burgos 80')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
            <div><label class="block text-xs font-medium mb-1">Piso y Unidad (ej. Piso 11 · Oficina 1101)</label><input form="cmsMasterForm" name="unit_label" value="<?= e($sv('unit_label', 'Piso 11 · Oficina 1101')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
            <div class="sm:col-span-2"><label class="block text-xs font-medium mb-1">Dirección completa</label><input form="cmsMasterForm" name="address" value="<?= e($sv('address', 'Calle Burgos 80, Las Condes, Santiago')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
            <div><label class="block text-xs font-medium mb-1">Tipo de operación</label><input form="cmsMasterForm" name="operation_type" value="<?= e($sv('operation_type', 'Arriendo Corporativo')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
            <div><label class="block text-xs font-medium mb-1">Subdominio asignado</label><input form="cmsMasterForm" name="subdomain" value="<?= e($sv('subdomain', 'burgos80.adcapital.cl')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm font-mono" /></div>
            <div>
              <label class="block text-xs font-medium mb-1">Color de acento</label>
              <div class="flex items-center gap-2 border border-[#111210]/20 p-1.5">
                <input form="cmsMasterForm" type="color" name="accent_color" value="<?= e($sv('accent_color', '#1E3A2F')) ?>" class="h-8 w-12 cursor-pointer border-0 bg-transparent" />
                <span class="font-mono text-xs text-[#565651]"><?= e($sv('accent_color', '#1E3A2F')) ?></span>
              </div>
            </div>
            <div>
              <label class="block text-xs font-medium mb-1">Color de fondo base</label>
              <div class="flex items-center gap-2 border border-[#111210]/20 p-1.5">
                <input form="cmsMasterForm" type="color" name="canvas_color" value="<?= e($sv('canvas_color', '#F5F4F0')) ?>" class="h-8 w-12 cursor-pointer border-0 bg-transparent" />
                <span class="font-mono text-xs text-[#565651]"><?= e($sv('canvas_color', '#F5F4F0')) ?></span>
              </div>
            </div>
          </div>

          <div class="border-t border-[#111210]/10 pt-6">
            <h3 class="text-sm font-semibold">Secciones visibles en la landing</h3>
            <p class="mt-1 text-xs text-[#565651]">Active o desactive bloques completos según el estado comercial del inmueble.</p>
            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
              <?php foreach ([
                'show_hero' => '00 · Portada y video',
                'show_presentation' => '01 · Presentación',
                'show_specs' => '02 · Superficies y docs',
                'show_gallery' => '03 · Galería interior',
                'show_floorplan' => '04 · Plano interactivo',
                'show_location' => '05 · Mapa y entorno',
                'show_broker' => '06 · Brokers y formulario',
              ] as $tk => $tl): ?>
                <label class="flex items-center gap-2.5 border border-[#111210]/15 bg-[#F5F4F0]/50 p-3 text-xs font-medium cursor-pointer hover:border-[#111210]">
                  <input form="cmsMasterForm" type="checkbox" name="<?= e($tk) ?>" value="1" <?= ($s[$tk] ?? '1') === '1' ? 'checked' : '' ?> class="h-4 w-4 accent-[#1E3A2F]" />
                  <span><?= e($tl) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </section>

      <!-- =========================================================
           TAB 3: 00 · PORTADA Y VIDEO
           ========================================================= -->
      <section data-tab-panel="hero" class="<?= $activeTab === 'hero' ? '' : 'hidden' ?> space-y-6">
        <div class="border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8 space-y-5">
          <div>
            <p class="font-mono text-[11px] uppercase tracking-[0.16em] text-[#8A6D46]">SECCIÓN 00 · PORTADA PRINCIPAL</p>
            <h2 class="mt-1 font-display text-2xl font-medium">Titulares y llamados a la acción</h2>
          </div>
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div><label class="block text-xs font-medium mb-1">Titular principal (H1)</label><input form="cmsMasterForm" name="hero_headline" value="<?= e($sv('hero_headline', $sv('property_name', 'Burgos 80'))) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
            <div><label class="block text-xs font-medium mb-1">Nota superior derecha (estado video)</label><input form="cmsMasterForm" name="hero_video_note" value="<?= e($sv('hero_video_note', 'Material audiovisual provisional · Reemplazable desde el administrador')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
          </div>
          <div><label class="block text-xs font-medium mb-1">Bajada descriptiva de portada</label><textarea form="cmsMasterForm" name="hero_subheadline" rows="2" class="w-full border border-[#111210]/20 p-2.5 text-sm"><?= e($sv('hero_subheadline', '')) ?></textarea></div>
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div><label class="block text-xs font-medium mb-1">Etiqueta métrica derecha</label><input form="cmsMasterForm" name="hero_surface_kicker" value="<?= e($sv('hero_surface_kicker', 'Superficie útil')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
            <div><label class="block text-xs font-medium mb-1">Texto enlace secundario</label><input form="cmsMasterForm" name="hero_plan_link_label" value="<?= e($sv('hero_plan_link_label', 'Ver plano')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
            <div><label class="block text-xs font-medium mb-1">Texto botón principal</label><input form="cmsMasterForm" name="hero_cta_label" value="<?= e($sv('hero_cta_label', 'Solicitar información')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
          </div>
        </div>

        <div class="border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8 space-y-5">
          <div>
            <h3 class="font-display text-xl font-medium">Material audiovisual de portada</h3>
            <p class="mt-1 text-xs text-[#565651]">Suba video en formato MP4 o WebM y una imagen de respaldo (poster) para carga rápida.</p>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="border border-[#111210]/12 bg-[#F5F4F0]/60 p-4 text-xs space-y-2">
              <div class="flex items-center justify-between font-semibold"><span>Video MP4 actual</span><?php if (!empty($s['hero_video_mp4'])): ?><span class="font-mono text-[10px] text-[#1E3A2F]">ACTIVO</span><?php endif; ?></div>
              <?php if (!empty($s['hero_video_mp4'])): ?>
                <video src="../<?= e($s['hero_video_mp4']) ?>" controls muted class="h-28 w-full bg-black object-cover"></video>
                <form method="post"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" /><input type="hidden" name="active_tab" value="hero" /><input type="hidden" name="action" value="clear_media" /><input type="hidden" name="media_key" value="hero_video_mp4" /><button class="text-[#9A3412] underline cursor-pointer">Desvincular MP4</button></form>
              <?php else: ?><p class="text-[#565651]">Sin archivo MP4 asignado.</p><?php endif; ?>
            </div>
            <div class="border border-[#111210]/12 bg-[#F5F4F0]/60 p-4 text-xs space-y-2">
              <div class="flex items-center justify-between font-semibold"><span>Video WebM actual</span><?php if (!empty($s['hero_video_webm'])): ?><span class="font-mono text-[10px] text-[#1E3A2F]">ACTIVO</span><?php endif; ?></div>
              <?php if (!empty($s['hero_video_webm'])): ?>
                <video src="../<?= e($s['hero_video_webm']) ?>" controls muted class="h-28 w-full bg-black object-cover"></video>
                <form method="post"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" /><input type="hidden" name="active_tab" value="hero" /><input type="hidden" name="action" value="clear_media" /><input type="hidden" name="media_key" value="hero_video_webm" /><button class="text-[#9A3412] underline cursor-pointer">Desvincular WebM</button></form>
              <?php else: ?><p class="text-[#565651]">Sin archivo WebM asignado.</p><?php endif; ?>
            </div>
            <div class="border border-[#111210]/12 bg-[#F5F4F0]/60 p-4 text-xs space-y-2">
              <div class="flex items-center justify-between font-semibold"><span>Imagen Poster actual</span><?php if (!empty($s['hero_poster'])): ?><span class="font-mono text-[10px] text-[#1E3A2F]">ACTIVO</span><?php endif; ?></div>
              <?php if (!empty($s['hero_poster'])): ?>
                <img src="../<?= e($s['hero_poster']) ?>" alt="Poster portada" class="h-28 w-full object-cover" />
                <form method="post"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" /><input type="hidden" name="active_tab" value="hero" /><input type="hidden" name="action" value="clear_media" /><input type="hidden" name="media_key" value="hero_poster" /><button class="text-[#9A3412] underline cursor-pointer">Desvincular Poster</button></form>
              <?php else: ?><p class="text-[#565651]">Sin poster asignado.</p><?php endif; ?>
            </div>
          </div>

          <form method="post" enctype="multipart/form-data" class="grid grid-cols-1 gap-4 border-t border-[#111210]/10 pt-5 sm:grid-cols-3">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
            <input type="hidden" name="active_tab" value="hero" />
            <input type="hidden" name="action" value="upload_video" />
            <div class="border border-dashed border-[#111210]/30 p-4 text-xs"><label class="block font-semibold mb-2">Subir / reemplazar MP4</label><input type="file" name="video_mp4" accept="video/mp4" class="w-full" /></div>
            <div class="border border-dashed border-[#111210]/30 p-4 text-xs"><label class="block font-semibold mb-2">Subir / reemplazar WebM</label><input type="file" name="video_webm" accept="video/webm" class="w-full" /></div>
            <div class="border border-dashed border-[#111210]/30 p-4 text-xs"><label class="block font-semibold mb-2">Subir / reemplazar Poster</label><input type="file" name="hero_poster" accept="image/*" class="w-full" /></div>
            <div class="sm:col-span-3"><button type="submit" class="bg-[#111210] px-5 py-2.5 text-xs font-medium text-[#F5F4F0] hover:bg-[#1E3A2F] cursor-pointer">Subir material audiovisual</button></div>
          </form>
        </div>
      </section>

      <!-- =========================================================
           TAB 4: 01 · PRESENTACIÓN Y PROGRAMA INTERIOR
           ========================================================= -->
      <section data-tab-panel="presentation" class="<?= $activeTab === 'presentation' ? '' : 'hidden' ?> space-y-6">
        <div class="border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8 space-y-5">
          <div>
            <p class="font-mono text-[11px] uppercase tracking-[0.16em] text-[#8A6D46]">SECCIÓN 01 · EL INMUEBLE</p>
            <h2 class="mt-1 font-display text-2xl font-medium">Presentación editorial y programa</h2>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div><label class="block text-xs font-medium mb-1">Epígrafe superior de sección</label><input form="cmsMasterForm" name="section_01_badge" value="<?= e($sv('section_01_badge', '01 · Presentación — ' . ($s['address'] ?? 'Calle Burgos 80'))) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
            <div><label class="block text-xs font-medium mb-1">Pie de foto derecha</label><input form="cmsMasterForm" name="presentation_image_caption" value="<?= e($sv('presentation_image_caption', ($s['property_name'] ?? 'Burgos 80') . ' · ' . $unitNumberDisplay)) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
          </div>

          <div><label class="block text-xs font-medium mb-1">Titular editorial de presentación</label><input form="cmsMasterForm" name="presentation_title" value="<?= e($sv('presentation_title', '')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
          <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <div><label class="block text-xs font-medium mb-1">Párrafo principal</label><textarea form="cmsMasterForm" name="presentation_body" rows="4" class="w-full border border-[#111210]/20 p-2.5 text-sm"><?= e($sv('presentation_body', '')) ?></textarea></div>
            <div><label class="block text-xs font-medium mb-1">Segundo párrafo complementario</label><textarea form="cmsMasterForm" name="presentation_secondary_body" rows="4" class="w-full border border-[#111210]/20 p-2.5 text-sm"><?= e($sv('presentation_secondary_body', '')) ?></textarea></div>
          </div>

          <div class="border-t border-[#111210]/10 pt-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div class="flex-1 min-w-[220px]">
                <label class="block text-xs font-medium mb-1">Título de la caja Programa Interior</label>
                <input form="cmsMasterForm" name="presentation_program_title" value="<?= e($sv('presentation_program_title', 'Programa interior')) ?>" class="w-full max-w-md border border-[#111210]/20 p-2 text-sm" />
              </div>
              <button type="button" id="addProgramItemBtn" class="border border-[#111210] bg-[#F5F4F0] px-3.5 py-2 text-xs font-medium hover:bg-[#111210] hover:text-[#F5F4F0] cursor-pointer">+ Agregar ítem al programa</button>
            </div>
            <div id="programItemsList" class="grid grid-cols-1 gap-2.5 sm:grid-cols-2"></div>
          </div>
        </div>

        <div class="border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8 space-y-4">
          <h3 class="font-display text-xl font-medium">Fotografía vertical de presentación</h3>
          <div class="grid grid-cols-1 gap-6 md:grid-cols-2 items-center">
            <div class="border border-[#111210]/12 bg-[#F5F4F0] p-3">
              <?php if (!empty($s['presentation_image'])): ?>
                <img src="../<?= e($s['presentation_image']) ?>" alt="Fotografía presentación" class="h-56 w-full object-cover" />
                <form method="post" class="mt-2"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" /><input type="hidden" name="active_tab" value="presentation" /><input type="hidden" name="action" value="clear_media" /><input type="hidden" name="media_key" value="presentation_image" /><button class="text-xs text-[#9A3412] underline cursor-pointer">Quitar foto personalizada (usará 1ª foto de galería)</button></form>
              <?php else: ?>
                <p class="py-16 text-center text-xs text-[#565651]">Sin imagen específica configurada (usará la foto principal de la galería).</p>
              <?php endif; ?>
            </div>
            <form method="post" enctype="multipart/form-data" class="space-y-3 border border-dashed border-[#111210]/30 p-5 text-xs">
              <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
              <input type="hidden" name="active_tab" value="presentation" />
              <input type="hidden" name="action" value="upload_presentation_image" />
              <label class="block font-semibold">Subir fotografía protagonista (JPG / PNG / WebP)</label>
              <input type="file" name="presentation_file" accept="image/*" required class="w-full" />
              <button type="submit" class="bg-[#111210] px-4 py-2 font-medium text-[#F5F4F0] hover:bg-[#1E3A2F] cursor-pointer">Actualizar imagen de presentación</button>
            </form>
          </div>
        </div>
      </section>

      <!-- =========================================================
           TAB 5: 02 · SUPERFICIES, CONDICIONES Y DOCUMENTOS
           ========================================================= -->
      <section data-tab-panel="specs" class="<?= $activeTab === 'specs' ? '' : 'hidden' ?> space-y-6">
        <div class="border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8 space-y-6">
          <div>
            <p class="font-mono text-[11px] uppercase tracking-[0.16em] text-[#8A6D46]">SECCIÓN 02 · SUPERFICIES Y ANTECEDENTES</p>
            <h2 class="mt-1 font-display text-2xl font-medium">Tarjetas de métricas y ficha técnica</h2>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div><label class="block text-xs font-medium mb-1">Epígrafe sección 02</label><input form="cmsMasterForm" name="section_02_badge" value="<?= e($sv('section_02_badge', '02 · Superficies, Programa y Condiciones')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 border-t border-[#111210]/10 pt-5">
            <div class="space-y-2 border border-[#111210]/12 p-3.5 bg-[#F5F4F0]/40">
              <label class="block text-xs font-semibold">Superficie útil (m²)</label>
              <input form="cmsMasterForm" name="surface_sqm" value="<?= e($sv('surface_sqm', '228')) ?>" class="w-full border border-[#111210]/20 bg-white p-2 text-sm font-mono" />
              <input form="cmsMasterForm" name="spec_surface_detail" value="<?= e($sv('spec_surface_detail', 'Planta habilitada operativa')) ?>" placeholder="Bajada tarjeta" class="w-full border border-[#111210]/20 bg-white p-2 text-xs" />
            </div>
            <div class="space-y-2 border border-[#111210]/12 p-3.5 bg-[#F5F4F0]/40">
              <label class="block text-xs font-semibold">Nivel / Piso</label>
              <input form="cmsMasterForm" name="floor_number" value="<?= e($sv('floor_number', '11')) ?>" class="w-full border border-[#111210]/20 bg-white p-2 text-sm font-mono" />
              <input form="cmsMasterForm" name="spec_floor_detail" value="<?= e($sv('spec_floor_detail', $unitNumberDisplay . ' · Vista despejada')) ?>" placeholder="Bajada tarjeta" class="w-full border border-[#111210]/20 bg-white p-2 text-xs" />
            </div>
            <div class="space-y-2 border border-[#111210]/12 p-3.5 bg-[#F5F4F0]/40">
              <label class="block text-xs font-semibold">Estacionamientos</label>
              <input form="cmsMasterForm" name="parking_spaces" value="<?= e($sv('parking_spaces', '6')) ?>" class="w-full border border-[#111210]/20 bg-white p-2 text-sm font-mono" />
              <input form="cmsMasterForm" name="spec_parking_detail" value="<?= e($sv('spec_parking_detail', 'Unidades privadas asignadas')) ?>" placeholder="Bajada tarjeta" class="w-full border border-[#111210]/20 bg-white p-2 text-xs" />
            </div>
            <div class="space-y-2 border border-[#111210]/12 p-3.5 bg-[#F5F4F0]/40">
              <label class="block text-xs font-semibold">Bodegas</label>
              <input form="cmsMasterForm" name="storage_units" value="<?= e($sv('storage_units', '1')) ?>" class="w-full border border-[#111210]/20 bg-white p-2 text-sm font-mono" />
              <input form="cmsMasterForm" name="spec_storage_detail" value="<?= e($sv('spec_storage_detail', 'Bodega de apoyo directo')) ?>" placeholder="Bajada tarjeta" class="w-full border border-[#111210]/20 bg-white p-2 text-xs" />
            </div>
          </div>

          <div class="grid grid-cols-1 gap-6 lg:grid-cols-2 border-t border-[#111210]/10 pt-5">
            <!-- Tabla izquierda: Especificaciones confirmadas -->
            <div class="space-y-3 border border-[#111210]/12 p-4">
              <div class="flex items-center justify-between gap-2">
                <h3 class="text-sm font-semibold">Tabla izquierda: Antecedentes confirmados</h3>
                <button type="button" id="addConfirmedSpecBtn" class="border border-[#111210] bg-[#F5F4F0] px-2.5 py-1 text-[11px] font-medium hover:bg-[#111210] hover:text-[#F5F4F0] cursor-pointer">+ Agregar fila</button>
              </div>
              <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                <input form="cmsMasterForm" name="specs_left_title" value="<?= e($sv('specs_left_title', 'Especificaciones confirmadas')) ?>" placeholder="Título tabla" class="border border-[#111210]/20 p-2 text-xs" />
                <input form="cmsMasterForm" name="specs_left_subtitle" value="<?= e($sv('specs_left_subtitle', 'Antecedentes físicos del inmueble')) ?>" placeholder="Subtítulo" class="border border-[#111210]/20 p-2 text-xs" />
              </div>
              <div id="confirmedSpecsList" class="space-y-2"></div>
            </div>

            <!-- Tabla derecha: Condiciones comerciales -->
            <div class="space-y-3 border border-[#111210]/12 p-4">
              <div class="flex items-center justify-between gap-2">
                <h3 class="text-sm font-semibold">Tabla derecha: Condiciones comerciales</h3>
                <button type="button" id="addCommercialCondBtn" class="border border-[#111210] bg-[#F5F4F0] px-2.5 py-1 text-[11px] font-medium hover:bg-[#111210] hover:text-[#F5F4F0] cursor-pointer">+ Agregar fila</button>
              </div>
              <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                <input form="cmsMasterForm" name="specs_right_title" value="<?= e($sv('specs_right_title', 'Condiciones comerciales')) ?>" placeholder="Título tabla" class="border border-[#111210]/20 p-2 text-xs" />
                <input form="cmsMasterForm" name="specs_right_subtitle" value="<?= e($sv('specs_right_subtitle', 'Sujetas a validación directa')) ?>" placeholder="Subtítulo" class="border border-[#111210]/20 p-2 text-xs" />
              </div>
              <div id="commercialConditionsList" class="space-y-2"></div>
              <div class="grid grid-cols-1 gap-2 border-t border-[#111210]/10 pt-3 sm:grid-cols-3">
                <div class="sm:col-span-2"><label class="block text-[11px] text-[#565651] mb-1">Texto pie CTA</label><input form="cmsMasterForm" name="specs_cta_text" value="<?= e($sv('specs_cta_text', 'Solicite valores de arriendo, gastos comunes y condiciones contractuales vigentes directamente con nuestro equipo comercial.')) ?>" class="w-full border border-[#111210]/20 p-2 text-xs" /></div>
                <div><label class="block text-[11px] text-[#565651] mb-1">Botón CTA</label><input form="cmsMasterForm" name="specs_cta_button" value="<?= e($sv('specs_cta_button', 'Consultar valores')) ?>" class="w-full border border-[#111210]/20 p-2 text-xs" /></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Documentos descargables -->
        <div class="border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8 space-y-4">
          <div>
            <h3 class="font-display text-xl font-medium">Documentos descargables para brokers</h3>
            <p class="mt-1 text-xs text-[#565651]">Brochures PDF, fichas comerciales o reglamentos internos visibles bajo el bloque de especificaciones.</p>
          </div>
          <form method="post" enctype="multipart/form-data" class="grid grid-cols-1 gap-3 border border-dashed border-[#111210]/30 bg-[#F5F4F0]/50 p-4 sm:grid-cols-3 items-end text-xs">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
            <input type="hidden" name="active_tab" value="specs" />
            <input type="hidden" name="action" value="upload_doc" />
            <div><label class="block font-semibold mb-1">Título visible del documento</label><input name="doc_title" placeholder="Ej. Ficha Comercial Burgos 80 (PDF)" class="w-full border border-[#111210]/20 bg-white p-2 text-sm" required /></div>
            <div><label class="block font-semibold mb-1">Archivo (PDF / PNG / JPG)</label><input type="file" name="doc_file" accept="application/pdf,image/*" class="w-full" required /></div>
            <div><button type="submit" class="w-full bg-[#111210] px-4 py-2.5 font-medium text-[#F5F4F0] hover:bg-[#1E3A2F] cursor-pointer">Subir documento</button></div>
          </form>

          <div class="divide-y divide-[#111210]/10">
            <?php foreach ($docs as $d): ?>
              <div class="flex flex-wrap items-center justify-between gap-3 py-3 text-xs">
                <form method="post" class="flex flex-1 flex-wrap items-center gap-2">
                  <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
                  <input type="hidden" name="active_tab" value="specs" />
                  <input type="hidden" name="action" value="update_doc" />
                  <input type="hidden" name="doc_id" value="<?= (int) $d['id'] ?>" />
                  <input name="doc_title" value="<?= e($d['title']) ?>" class="min-w-[240px] flex-1 border border-[#111210]/20 px-2.5 py-1.5 text-sm" />
                  <button type="submit" class="border border-[#111210]/25 px-3 py-1.5 font-medium hover:border-[#111210] cursor-pointer">Guardar título</button>
                  <a href="../<?= e($d['file_url']) ?>" target="_blank" class="px-2 py-1 text-[#1E3A2F] underline">Abrir archivo</a>
                </form>
                <form method="post">
                  <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
                  <input type="hidden" name="active_tab" value="specs" />
                  <input type="hidden" name="action" value="delete_doc" />
                  <input type="hidden" name="doc_id" value="<?= (int) $d['id'] ?>" />
                  <button class="text-[#9A3412] underline cursor-pointer">Eliminar</button>
                </form>
              </div>
            <?php endforeach; ?>
            <?php if (empty($docs)): ?><p class="py-4 text-xs text-[#565651]">No hay documentos adjuntos actualmente.</p><?php endif; ?>
          </div>
        </div>
      </section>

      <!-- =========================================================
           TAB 6: 03 · GALERÍA DE INTERIORES
           ========================================================= -->
      <section data-tab-panel="gallery" class="<?= $activeTab === 'gallery' ? '' : 'hidden' ?> space-y-6">
        <div class="border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8 space-y-4">
          <div>
            <p class="font-mono text-[11px] uppercase tracking-[0.16em] text-[#8A6D46]">SECCIÓN 03 · RECORRIDO FOTOGRÁFICO</p>
            <h2 class="mt-1 font-display text-2xl font-medium">Encabezados de la sección Galería</h2>
          </div>
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div><label class="block text-xs font-medium mb-1">Epígrafe sección 03</label><input form="cmsMasterForm" name="section_03_badge" value="<?= e($sv('section_03_badge', '03 · Recorrido Interior')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
            <div><label class="block text-xs font-medium mb-1">Título sección Galería</label><input form="cmsMasterForm" name="gallery_title" value="<?= e($sv('gallery_title', 'Arquitectura interior y recintos habilitados.')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
          </div>
          <div><label class="block text-xs font-medium mb-1">Subtítulo descriptivo</label><input form="cmsMasterForm" name="gallery_subtitle" value="<?= e($sv('gallery_subtitle', 'Registro fotográfico del estado actual de la oficina: áreas de trabajo, privados ejecutivos, recepción, sala de reuniones y cafetería equipada.')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
        </div>

        <div class="border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8 space-y-5">
          <h3 class="font-display text-xl font-medium">Subir nuevas fotografías</h3>
          <form method="post" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
            <input type="hidden" name="active_tab" value="gallery" />
            <input type="hidden" name="action" value="upload_gallery" />
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
              <div><label class="block text-xs font-medium mb-1">Título del espacio</label><input name="gallery_title" placeholder="Ej. Estaciones de trabajo" class="w-full border border-[#111210]/20 p-2 text-sm" /></div>
              <div><label class="block text-xs font-medium mb-1">Subtítulo / Programa</label><input name="gallery_program" placeholder="Ej. Planta Operativa Oriente" class="w-full border border-[#111210]/20 p-2 text-sm" /></div>
              <div><label class="block text-xs font-medium mb-1">Descripción breve</label><input name="gallery_description" placeholder="Ej. Luz natural perimetral y cielo visto" class="w-full border border-[#111210]/20 p-2 text-sm" /></div>
            </div>
            <div class="border border-dashed border-[#111210]/35 bg-[#F5F4F0]/60 p-5 text-xs">
              <label class="block font-semibold mb-2">Seleccione una o varias imágenes (JPG, PNG, WebP)</label>
              <input type="file" name="gallery_files[]" multiple accept="image/*" class="w-full" required />
            </div>
            <button type="submit" class="bg-[#111210] px-5 py-2.5 text-xs font-medium text-[#F5F4F0] hover:bg-[#1E3A2F] cursor-pointer">Subir a la galería</button>
          </form>

          <div class="border-t border-[#111210]/10 pt-6 grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
            <?php foreach ($gallery as $g): ?>
              <div class="border border-[#111210]/15 bg-[#F5F4F0]/35 p-4 text-xs flex flex-col justify-between gap-3">
                <div class="space-y-3">
                  <div class="relative aspect-[16/10] bg-[#111210]/5 overflow-hidden">
                    <img src="../<?= e($g['image_url']) ?>" alt="" class="h-full w-full object-cover" />
                    <?php if (!empty($g['is_primary'])): ?>
                      <span class="absolute top-2 left-2 bg-[#1E3A2F] px-2 py-0.5 font-mono text-[10px] text-white">PRINCIPAL</span>
                    <?php endif; ?>
                  </div>

                  <form method="post" enctype="multipart/form-data" class="space-y-2">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
                    <input type="hidden" name="active_tab" value="gallery" />
                    <input type="hidden" name="action" value="update_gallery_item" />
                    <input type="hidden" name="gallery_id" value="<?= (int) $g['id'] ?>" />
                    <div class="grid grid-cols-4 gap-2">
                      <div class="col-span-3"><label class="block text-[10px] text-[#565651]">Título</label><input name="item_title" value="<?= e($g['title']) ?>" class="w-full border border-[#111210]/20 bg-white px-2 py-1 text-xs" required /></div>
                      <div><label class="block text-[10px] text-[#565651]">Orden</label><input type="number" name="item_sort_order" value="<?= (int) $g['sort_order'] ?>" class="w-full border border-[#111210]/20 bg-white px-2 py-1 text-xs font-mono" /></div>
                    </div>
                    <div><label class="block text-[10px] text-[#565651]">Subtítulo / Programa</label><input name="item_program" value="<?= e($g['program'] ?? '') ?>" class="w-full border border-[#111210]/20 bg-white px-2 py-1 text-xs" /></div>
                    <div><label class="block text-[10px] text-[#565651]">Descripción</label><textarea name="item_description" rows="2" class="w-full border border-[#111210]/20 bg-white px-2 py-1 text-xs"><?= e($g['description'] ?? '') ?></textarea></div>
                    <div><label class="block text-[10px] text-[#565651]">Reemplazar imagen (opcional)</label><input type="file" name="replace_image" accept="image/*" class="w-full text-[11px]" /></div>
                    <button type="submit" class="w-full border border-[#111210] bg-white py-1.5 font-medium hover:bg-[#111210] hover:text-white cursor-pointer">Guardar cambios de foto</button>
                  </form>
                </div>

                <form method="post" class="flex items-center justify-between border-t border-[#111210]/10 pt-2">
                  <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
                  <input type="hidden" name="active_tab" value="gallery" />
                  <input type="hidden" name="action" value="gallery_action" />
                  <input type="hidden" name="gallery_id" value="<?= (int) $g['id'] ?>" />
                  <div class="flex gap-3">
                    <button name="op" value="primary" class="underline hover:text-[#1E3A2F] cursor-pointer">Marcar principal</button>
                    <button name="op" value="up" class="underline hover:text-[#111210] cursor-pointer">Subir orden</button>
                  </div>
                  <button name="op" value="delete" onclick="return confirm('¿Eliminar esta fotografía?')" class="text-[#9A3412] underline cursor-pointer">Eliminar</button>
                </form>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </section>

      <!-- =========================================================
           TAB 7: 04 · PLANOS Y EDITOR VISUAL DE ZONAS (SIN JSON)
           ========================================================= -->
      <section data-tab-panel="floorplan" class="<?= $activeTab === 'floorplan' ? '' : 'hidden' ?> space-y-6">
        <div class="border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8 space-y-4">
          <div>
            <p class="font-mono text-[11px] uppercase tracking-[0.16em] text-[#8A6D46]">SECCIÓN 04 · PLANO DE DISTRIBUCIÓN</p>
            <h2 class="mt-1 font-display text-2xl font-medium">Textos y archivos de planta</h2>
          </div>
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div><label class="block text-xs font-medium mb-1">Epígrafe sección 04</label><input form="cmsMasterForm" name="floorplan_badge" value="<?= e($sv('floorplan_badge', '04 · Planos de Distribución — ' . $unitNumberDisplay)) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
            <div><label class="block text-xs font-medium mb-1">Descripción bajo epígrafe</label><input form="cmsMasterForm" name="floorplan_intro" value="<?= e($sv('floorplan_intro', 'Seleccione un recinto sobre el plano arquitectónico o desde el listado técnico para inspeccionar su ubicación exacta dentro de la planta de ' . ($s['surface_sqm'] ?? '228') . ' m².')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
          </div>

          <div class="border-t border-[#111210]/10 pt-5 grid grid-cols-1 gap-6 lg:grid-cols-2">
            <form method="post" enctype="multipart/form-data" class="space-y-3 border border-dashed border-[#111210]/30 bg-[#F5F4F0]/50 p-4 text-xs">
              <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
              <input type="hidden" name="active_tab" value="floorplan" />
              <input type="hidden" name="action" value="upload_plan" />
              <p class="font-semibold">Cargar nuevo plano (PNG / JPG / PDF)</p>
              <input name="plan_title" placeholder="Ej. Planta Habilitada — Piso 11" class="w-full border border-[#111210]/20 bg-white p-2 text-sm" required />
              <input type="file" name="plan_file" accept="image/*,application/pdf" required />
              <button type="submit" class="bg-[#111210] px-4 py-2 font-medium text-[#F5F4F0] hover:bg-[#1E3A2F] cursor-pointer">Subir plano</button>
            </form>

            <div class="space-y-2 text-xs">
              <p class="font-semibold">Planos registrados (el menor orden aparece primero)</p>
              <?php foreach ($plans as $pl): ?>
                <div class="flex flex-wrap items-center justify-between gap-2 border border-[#111210]/12 bg-[#F5F4F0]/40 p-2.5">
                  <form method="post" enctype="multipart/form-data" class="flex flex-1 flex-wrap items-center gap-2">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
                    <input type="hidden" name="active_tab" value="floorplan" />
                    <input type="hidden" name="action" value="update_plan" />
                    <input type="hidden" name="plan_id" value="<?= (int) $pl['id'] ?>" />
                    <input name="plan_title" value="<?= e($pl['title']) ?>" class="min-w-[180px] flex-1 border border-[#111210]/20 bg-white px-2 py-1 text-xs" />
                    <input type="number" name="plan_sort_order" value="<?= (int) $pl['sort_order'] ?>" class="w-16 border border-[#111210]/20 bg-white px-2 py-1 text-xs font-mono" title="Orden" />
                    <button type="submit" class="border border-[#111210]/25 bg-white px-2.5 py-1 font-medium hover:border-[#111210] cursor-pointer">Guardar</button>
                  </form>
                  <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
                    <input type="hidden" name="active_tab" value="floorplan" />
                    <input type="hidden" name="action" value="delete_plan" />
                    <input type="hidden" name="plan_id" value="<?= (int) $pl['id'] ?>" />
                    <button onclick="return confirm('¿Eliminar este plano?')" class="text-[#9A3412] underline cursor-pointer">Eliminar</button>
                  </form>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <!-- Editor Visual de Zonas Interactivas -->
        <div class="border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8 space-y-5">
          <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
              <h3 class="font-display text-xl font-medium">Editor visual de recintos interactivos (sin código)</h3>
              <p class="mt-1 text-xs text-[#565651]">Seleccione un recinto del listado y luego haga clic en <strong>"Dibujar área sobre el plano"</strong> para trazar su polígono/rectángulo directamente encima de la imagen.</p>
            </div>
            <?php if (!empty($plansPayload)): ?>
              <div class="flex items-center gap-2 text-xs">
                <label for="zoneEditorPlanSelect" class="font-medium">Editando plano:</label>
                <select id="zoneEditorPlanSelect" class="border border-[#111210]/20 bg-white px-3 py-1.5 text-xs">
                  <?php foreach ($plansPayload as $idx => $pp): ?>
                    <option value="<?= (int) $pp['id'] ?>"><?= e($pp['title']) ?> (<?= count($pp['zones']) ?> recintos)</option>
                  <?php endforeach; ?>
                </select>
              </div>
            <?php endif; ?>
          </div>

          <?php if (empty($plansPayload)): ?>
            <p class="border border-dashed border-[#111210]/25 p-8 text-center text-xs text-[#565651]">Suba primero un plano en formato PNG o JPG para comenzar a dibujar recintos interactivos.</p>
          <?php else: ?>
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-12 items-start">
              <!-- Lienzo interactivo del plano -->
              <div class="xl:col-span-7 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 border border-[#111210]/12 bg-[#F5F4F0] px-3.5 py-2 text-xs">
                  <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="toggleDrawRectBtn" class="border border-[#111210] bg-white px-3 py-1.5 font-medium hover:bg-[#111210] hover:text-white cursor-pointer">Dibujar área sobre el plano</button>
                    <button type="button" id="toggleMoveLabelBtn" class="border border-[#111210]/25 bg-white px-3 py-1.5 font-medium hover:border-[#111210] cursor-pointer">Ubicar etiqueta</button>
                  </div>
                  <span id="drawModeHint" class="font-mono text-[11px] text-[#565651]">Modo consulta · Haga clic en un recinto</span>
                </div>

                <div id="planCanvasWrapper" class="relative border border-[#111210]/20 bg-[#F5F4F0] select-none overflow-hidden">
                  <img id="planEditorImg" src="" alt="Plano editable" class="block w-full h-auto pointer-events-none" />
                  <svg id="planEditorSvg" viewBox="0 0 1000 338" preserveAspectRatio="none" class="absolute inset-0 h-full w-full"></svg>
                </div>
              </div>

              <!-- Lista + Propiedades del recinto seleccionado -->
              <div class="xl:col-span-5 space-y-4">
                <div class="flex items-center justify-between">
                  <span class="text-xs font-semibold">Recintos del plano</span>
                  <button type="button" id="addZoneBtn" class="border border-[#111210] bg-[#F5F4F0] px-3 py-1.5 text-xs font-medium hover:bg-[#111210] hover:text-white cursor-pointer">+ Agregar recinto</button>
                </div>

                <div id="zonesTabList" class="flex flex-wrap gap-1.5 max-h-40 overflow-y-auto border border-[#111210]/12 bg-[#F5F4F0]/40 p-2.5"></div>

                <div id="zoneFieldsBox" class="border border-[#111210]/15 bg-[#F5F4F0]/35 p-4 space-y-3 text-xs">
                  <div class="grid grid-cols-3 gap-2.5">
                    <div><label class="block text-[11px] font-medium mb-1">Código</label><input id="zCodeInput" class="w-full border border-[#111210]/20 bg-white px-2.5 py-1.5 font-mono text-xs" placeholder="Z-01" /></div>
                    <div class="col-span-2"><label class="block text-[11px] font-medium mb-1">Nombre del recinto</label><input id="zNameInput" class="w-full border border-[#111210]/20 bg-white px-2.5 py-1.5 text-xs" placeholder="Recepción" /></div>
                  </div>
                  <div><label class="block text-[11px] font-medium mb-1">Categoría / Subtítulo</label><input id="zCatInput" class="w-full border border-[#111210]/20 bg-white px-2.5 py-1.5 text-xs" placeholder="Acceso Principal" /></div>
                  <div><label class="block text-[11px] font-medium mb-1">Descripción técnica</label><textarea id="zDescInput" rows="3" class="w-full border border-[#111210]/20 bg-white px-2.5 py-1.5 text-xs"></textarea></div>
                  <div class="flex items-center justify-between pt-2 border-t border-[#111210]/10">
                    <button type="button" id="deleteZoneBtn" class="text-[#9A3412] underline cursor-pointer">Eliminar este recinto</button>
                    <form id="saveZonesForm" method="post">
                      <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
                      <input type="hidden" name="active_tab" value="floorplan" />
                      <input type="hidden" name="action" value="save_plan_zones" />
                      <input type="hidden" name="plan_id" id="zonesFormPlanId" value="" />
                      <input type="hidden" name="zones_json" id="zonesFormPayload" value="[]" />
                      <button type="submit" class="bg-[#1E3A2F] px-4 py-2 font-medium text-white hover:bg-[#111210] cursor-pointer">Guardar plano y zonas</button>
                    </form>
                  </div>
                </div>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </section>

      <!-- =========================================================
           TAB 8: 05 · MAPA Y PUNTOS DE CONECTIVIDAD
           ========================================================= -->
      <section data-tab-panel="location" class="<?= $activeTab === 'location' ? '' : 'hidden' ?> space-y-6">
        <div class="border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8 space-y-5">
          <div>
            <p class="font-mono text-[11px] uppercase tracking-[0.16em] text-[#8A6D46]">SECCIÓN 05 · UBICACIÓN Y CONECTIVIDAD</p>
            <h2 class="mt-1 font-display text-2xl font-medium">Textos de entorno y Google Maps</h2>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div><label class="block text-xs font-medium mb-1">Epígrafe sección 05</label><input form="cmsMasterForm" name="section_05_badge" value="<?= e($sv('section_05_badge', '05 · Ubicación y Entorno — Las Condes')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
            <div><label class="block text-xs font-medium mb-1">Google Maps API Key (opcional si usa embed)</label><input form="cmsMasterForm" name="google_maps_api_key" value="<?= e($sv('google_maps_api_key', '')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-xs font-mono" /></div>
          </div>
          <div><label class="block text-xs font-medium mb-1">Título de ubicación</label><input form="cmsMasterForm" name="location_title" value="<?= e($sv('location_title', 'Emplazamiento estratégico a pasos de Avenida Apoquindo.')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
          <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <div><label class="block text-xs font-medium mb-1">Texto descriptivo de conectividad</label><textarea form="cmsMasterForm" name="location_body" rows="3" class="w-full border border-[#111210]/20 p-2.5 text-sm"><?= e($sv('location_body', 'Ubicación corporativa consolidada con acceso peatonal inmediato a ejes de transporte público, estaciones de Metro Línea 1 y polo de servicios ejecutivos, bancos y gastronomía en El Golf / Las Condes.')) ?></textarea></div>
            <div><label class="block text-xs font-medium mb-1">Nota inferior junto al botón selector</label><textarea form="cmsMasterForm" name="location_hint" rows="3" class="w-full border border-[#111210]/20 p-2.5 text-sm"><?= e($sv('location_hint', 'Seleccione un punto del entorno para centrar el mapa y revisar el acceso directo en Google Maps.')) ?></textarea></div>
          </div>

          <div class="border-t border-[#111210]/10 pt-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div>
                <h3 class="text-sm font-semibold">Puntos de conectividad e inmueble en el mapa</h3>
                <p class="text-xs text-[#565651]">El primer elemento de la lista funciona automáticamente como pin principal del edificio.</p>
              </div>
              <button type="button" id="addConnectivityBtn" class="border border-[#111210] bg-[#F5F4F0] px-3.5 py-2 text-xs font-medium hover:bg-[#111210] hover:text-[#F5F4F0] cursor-pointer">+ Agregar punto</button>
            </div>
            <div id="connectivityList" class="space-y-3"></div>
          </div>
        </div>
      </section>

      <!-- =========================================================
           TAB 9: 06 · BROKERS, FORMULARIO, FOOTER Y PRIVACIDAD
           ========================================================= -->
      <section data-tab-panel="broker" class="<?= $activeTab === 'broker' ? '' : 'hidden' ?> space-y-6">
        <div class="border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8 space-y-5">
          <div>
            <p class="font-mono text-[11px] uppercase tracking-[0.16em] text-[#8A6D46]">SECCIÓN 06 · BROKERS Y CONTACTO COMERCIAL</p>
            <h2 class="mt-1 font-display text-2xl font-medium">Columna izquierda para corredores y empresas</h2>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div><label class="block text-xs font-medium mb-1">Epígrafe sección 06</label><input form="cmsMasterForm" name="section_06_badge" value="<?= e($sv('section_06_badge', '06 · Brokers y Contacto Comercial')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
            <div><label class="block text-xs font-medium mb-1">Título principal sección Brokers</label><input form="cmsMasterForm" name="broker_title" value="<?= e($sv('broker_title', 'Información preparada para evaluación y presentación a clientes.')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
          </div>
          <div><label class="block text-xs font-medium mb-1">Bajada descriptiva</label><textarea form="cmsMasterForm" name="broker_body" rows="2" class="w-full border border-[#111210]/20 p-2.5 text-sm"><?= e($sv('broker_body', 'Si usted es corredor especializado, consultor de real estate o evalúa esta oficina para su compañía, coordine directamente una visita o solicite la ficha técnica completa de ' . ($s['property_name'] ?? 'Burgos 80') . ' (' . $unitNumberDisplay . ').')) ?></textarea></div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div><label class="block text-xs font-medium mb-1">Etiqueta botón CTA 1 (Formulario)</label><input form="cmsMasterForm" name="broker_cta_1_label" value="<?= e($sv('broker_cta_1_label', 'Solicitar visita guiada')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
            <div><label class="block text-xs font-medium mb-1">Etiqueta botón CTA 2 (Planos)</label><input form="cmsMasterForm" name="broker_cta_2_label" value="<?= e($sv('broker_cta_2_label', 'Descargar ficha y plano')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
          </div>

          <div class="border-t border-[#111210]/10 pt-5 space-y-3">
            <div class="flex items-center justify-between">
              <h3 class="text-sm font-semibold">Bloques informativos para brokers</h3>
              <button type="button" id="addBrokerCardBtn" class="border border-[#111210] bg-[#F5F4F0] px-3 py-1.5 text-xs font-medium hover:bg-[#111210] hover:text-[#F5F4F0] cursor-pointer">+ Agregar bloque</button>
            </div>
            <div id="brokerCardsList" class="space-y-3"></div>
          </div>
        </div>

        <div class="border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8 space-y-5">
          <div>
            <h3 class="font-display text-xl font-medium">Formulario de contacto, pie de página y privacidad</h3>
          </div>
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div><label class="block text-xs font-medium mb-1">Título del formulario</label><input form="cmsMasterForm" name="form_title" value="<?= e($sv('form_title', 'Solicitud de información comercial')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
            <div><label class="block text-xs font-medium mb-1">Subtítulo del formulario</label><input form="cmsMasterForm" name="form_subtitle" value="<?= e($sv('form_subtitle', 'Complete los antecedentes para recibir documentación, condiciones vigentes o coordinar visita.')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
            <div><label class="block text-xs font-medium mb-1">Correo comercial de respaldo</label><input form="cmsMasterForm" name="commercial_email" value="<?= e($sv('commercial_email', 'contacto@adcapital.cl')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
            <div><label class="block text-xs font-medium mb-1">Teléfono comercial</label><input form="cmsMasterForm" name="commercial_phone" value="<?= e($sv('commercial_phone', '+56 2 0000 0000')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
          </div>
          <div><label class="block text-xs font-medium mb-1">Texto de consentimiento del formulario</label><textarea form="cmsMasterForm" name="form_consent_text" rows="2" class="w-full border border-[#111210]/20 p-2.5 text-sm"><?= e($sv('form_consent_text', 'Autorizo el tratamiento de estos datos por ' . ($s['brand_name'] ?? 'AD Capital') . ' exclusivamente para gestionar esta consulta comercial y coordinar el envío de antecedentes del inmueble.')) ?></textarea></div>

          <div class="border-t border-[#111210]/10 pt-5 space-y-4">
            <div><label class="block text-xs font-medium mb-1">Descripción en pie de página (Footer)</label><input form="cmsMasterForm" name="footer_description" value="<?= e($sv('footer_description', 'Comercialización directa de oficinas corporativas en Santiago de Chile.')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
            <div><label class="block text-xs font-medium mb-1">Título del modal de privacidad</label><input form="cmsMasterForm" name="privacy_modal_title" value="<?= e($sv('privacy_modal_title', 'Tratamiento de datos comerciales')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-sm" /></div>
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
              <div><label class="block text-xs font-medium mb-1">Párrafo 1 modal privacidad</label><textarea form="cmsMasterForm" name="privacy_modal_p1" rows="3" class="w-full border border-[#111210]/20 p-2.5 text-sm"><?= e($sv('privacy_modal_p1', 'Los antecedentes proporcionados mediante los formularios de contacto son utilizados por AD Capital exclusivamente para responder solicitudes de información, enviar fichas técnicas y coordinar visitas comerciales vinculadas al inmueble consultado.')) ?></textarea></div>
              <div><label class="block text-xs font-medium mb-1">Párrafo 2 modal privacidad</label><textarea form="cmsMasterForm" name="privacy_modal_p2" rows="3" class="w-full border border-[#111210]/20 p-2.5 text-sm"><?= e($sv('privacy_modal_p2', 'Asimismo, los parámetros de campaña UTM asociados a su consulta se conservan únicamente con fines de atribución comercial interna y evaluación de canales de difusión inmobiliaria corporativa.')) ?></textarea></div>
            </div>
          </div>
        </div>
      </section>

      <!-- =========================================================
           TAB 10: TRACKING DE CAMPAÑAS Y CRM EXTERNO
           ========================================================= -->
      <section data-tab-panel="tracking" class="<?= $activeTab === 'tracking' ? '' : 'hidden' ?> space-y-6">
        <div class="border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8 space-y-5">
          <div>
            <p class="font-mono text-[11px] uppercase tracking-[0.16em] text-[#8A6D46]">MEDICIÓN Y CONECTORES</p>
            <h2 class="mt-1 font-display text-2xl font-medium">Etiquetas de campañas publicitarias</h2>
            <p class="mt-1 text-xs text-[#565651]">Los IDs guardados aquí sobrescriben automáticamente los valores base al disparar eventos Lead con deduplicación (lead_id).</p>
          </div>
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div><label class="block text-xs font-medium mb-1">Google Tag Manager (GTM)</label><input form="cmsMasterForm" name="gtm_id" value="<?= e($sv('gtm_id', '')) ?>" placeholder="GTM-XXXXXXX" class="w-full border border-[#111210]/20 p-2.5 text-xs font-mono" /></div>
            <div><label class="block text-xs font-medium mb-1">Google Analytics 4 (GA4)</label><input form="cmsMasterForm" name="ga4_id" value="<?= e($sv('ga4_id', '')) ?>" placeholder="G-XXXXXXXXXX" class="w-full border border-[#111210]/20 p-2.5 text-xs font-mono" /></div>
            <div><label class="block text-xs font-medium mb-1">Google Ads Tag ID</label><input form="cmsMasterForm" name="gads_id" value="<?= e($sv('gads_id', '')) ?>" placeholder="AW-XXXXXXXXXX" class="w-full border border-[#111210]/20 p-2.5 text-xs font-mono" /></div>
            <div><label class="block text-xs font-medium mb-1">Meta Pixel ID</label><input form="cmsMasterForm" name="meta_pixel_id" value="<?= e($sv('meta_pixel_id', '')) ?>" placeholder="123456789012345" class="w-full border border-[#111210]/20 p-2.5 text-xs font-mono" /></div>
            <div><label class="block text-xs font-medium mb-1">LinkedIn Partner ID</label><input form="cmsMasterForm" name="linkedin_partner_id" value="<?= e($sv('linkedin_partner_id', '')) ?>" placeholder="1234567" class="w-full border border-[#111210]/20 p-2.5 text-xs font-mono" /></div>
          </div>
          <label class="flex items-center gap-2.5 text-xs cursor-pointer">
            <input form="cmsMasterForm" type="checkbox" name="require_consent" value="1" <?= ($s['require_consent'] ?? '1') === '1' ? 'checked' : '' ?> class="h-4 w-4 accent-[#1E3A2F]" />
            <span>Requerir consentimiento previo en el formulario antes de registrar leads</span>
          </label>
        </div>

        <div class="border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8 space-y-5">
          <div>
            <h3 class="font-display text-xl font-medium">Integración directa a CRM externo</h3>
            <p class="mt-1 text-xs text-[#565651]">Configure un endpoint HTTPS y mapee visualmente cada campo de AD Capital hacia su sistema CRM.</p>
          </div>

          <label class="flex items-center gap-2.5 text-xs font-semibold cursor-pointer">
            <input form="cmsMasterForm" type="checkbox" name="crm_enabled" value="1" <?= ($s['crm_enabled'] ?? '0') === '1' ? 'checked' : '' ?> class="h-4 w-4 accent-[#1E3A2F]" />
            <span>Activar envío automático al recibir un nuevo lead</span>
          </label>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div><label class="block text-xs font-medium mb-1">Endpoint HTTPS CRM</label><input form="cmsMasterForm" name="crm_endpoint" value="<?= e($sv('crm_endpoint', '')) ?>" placeholder="https://crm.empresa.cl/api/leads" class="w-full border border-[#111210]/20 p-2.5 text-xs font-mono" /></div>
            <div><label class="block text-xs font-medium mb-1">Header Auth</label><input form="cmsMasterForm" name="crm_auth_header" value="<?= e($sv('crm_auth_header', 'Authorization')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-xs font-mono" /></div>
            <div><label class="block text-xs font-medium mb-1">Token / Bearer Credencial</label><input form="cmsMasterForm" name="crm_auth_token" type="password" value="<?= e($sv('crm_auth_token', '')) ?>" class="w-full border border-[#111210]/20 p-2.5 text-xs font-mono" /></div>
          </div>

          <div class="border-t border-[#111210]/10 pt-4 space-y-3">
            <div class="flex items-center justify-between">
              <h4 class="text-xs font-semibold">Correspondencia visual de campos (sin JSON)</h4>
              <button type="button" id="addCrmMapBtn" class="border border-[#111210] bg-[#F5F4F0] px-3 py-1.5 text-xs font-medium hover:bg-[#111210] hover:text-white cursor-pointer">+ Agregar campo</button>
            </div>
            <div id="crmFieldMapList" class="space-y-2"></div>
          </div>
        </div>
      </section>

      <!-- =========================================================
           TAB 11: EQUIPO Y SEGURIDAD (MULTI-USUARIO)
           ========================================================= -->
      <section data-tab-panel="team" class="<?= $activeTab === 'team' ? '' : 'hidden' ?> space-y-6">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
          <!-- Usuarios del equipo -->
          <div class="lg:col-span-7 border border-[#111210]/15 bg-[#FFFFFF] p-6 sm:p-8 space-y-5">
            <div>
              <p class="font-mono text-[11px] uppercase tracking-[0.16em] text-[#8A6D46]">EQUIPO COMERCIAL Y EDICIÓN</p>
              <h2 class="mt-1 font-display text-2xl font-medium">Usuarios con acceso al panel</h2>
              <p class="mt-1 text-xs text-[#565651]">Agregue editores o brokers de su equipo para que ingresen con correo y contraseña propios.</p>
            </div>

            <div class="divide-y divide-[#111210]/10">
              <?php foreach ($teamUsers as $u): $isSelf = ((int) $u['id'] === (int) ($_SESSION['admin_user_id'] ?? 0)); ?>
                <div class="py-3.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                  <form method="post" class="flex flex-1 flex-wrap items-center gap-2">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
                    <input type="hidden" name="active_tab" value="team" />
                    <input type="hidden" name="action" value="update_user" />
                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>" />
                    <div class="min-w-[160px] flex-1">
                      <input name="user_full_name" value="<?= e(trim((string) ($u['full_name'] ?? '')) ?: (string) $u['email']) ?>" class="w-full border border-[#111210]/20 px-2.5 py-1.5 text-xs font-medium" />
                      <div class="mt-0.5 font-mono text-[11px] text-[#565651]"><?= e($u['email']) ?> <?= $isSelf ? '· (Tu sesión)' : '' ?></div>
                    </div>
                    <select name="user_role" class="border border-[#111210]/20 bg-white px-2.5 py-1.5 text-xs">
                      <?php foreach (['Administrador', 'Editor comercial', 'Broker'] as $rOpt): ?>
                        <option value="<?= e($rOpt) ?>" <?= ((string) ($u['role'] ?? 'Administrador')) === $rOpt ? 'selected' : '' ?>><?= e($rOpt) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" class="border border-[#111210]/25 px-3 py-1.5 font-medium hover:border-[#111210] cursor-pointer">Actualizar</button>
                  </form>
                  <?php if (!$isSelf && count($teamUsers) > 1): ?>
                    <form method="post">
                      <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
                      <input type="hidden" name="active_tab" value="team" />
                      <input type="hidden" name="action" value="delete_user" />
                      <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>" />
                      <button onclick="return confirm('¿Revocar acceso de este usuario?')" class="text-[#9A3412] underline cursor-pointer">Eliminar</button>
                    </form>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- Crear usuario + Cambiar contraseña -->
          <div class="lg:col-span-5 space-y-6">
            <div class="border border-[#111210]/15 bg-[#FFFFFF] p-6 space-y-4">
              <h3 class="font-display text-xl font-medium">Agregar nuevo integrante</h3>
              <form method="post" class="space-y-3 text-xs">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
                <input type="hidden" name="active_tab" value="team" />
                <input type="hidden" name="action" value="create_user" />
                <div><label class="block font-medium mb-1">Nombre completo</label><input name="user_full_name" required class="w-full border border-[#111210]/20 p-2 text-sm" /></div>
                <div><label class="block font-medium mb-1">Correo electrónico</label><input name="user_email" type="email" required class="w-full border border-[#111210]/20 p-2 text-sm" /></div>
                <div>
                  <label class="block font-medium mb-1">Rol</label>
                  <select name="user_role" class="w-full border border-[#111210]/20 bg-white p-2 text-sm">
                    <option value="Editor comercial">Editor comercial</option>
                    <option value="Broker">Broker</option>
                    <option value="Administrador">Administrador</option>
                  </select>
                </div>
                <div><label class="block font-medium mb-1">Contraseña inicial (mín. 8 caracteres)</label><input name="user_password" type="password" minlength="8" required class="w-full border border-[#111210]/20 p-2 text-sm" /></div>
                <button type="submit" class="w-full bg-[#111210] py-2.5 font-medium text-[#F5F4F0] hover:bg-[#1E3A2F] cursor-pointer">Crear acceso</button>
              </form>
            </div>

            <div class="border border-[#111210]/15 bg-[#FFFFFF] p-6 space-y-4">
              <h3 class="font-display text-xl font-medium">Cambiar contraseña</h3>
              <form method="post" class="space-y-3 text-xs">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
                <input type="hidden" name="active_tab" value="team" />
                <input type="hidden" name="action" value="change_password" />
                <div>
                  <label class="block font-medium mb-1">Cuenta a actualizar</label>
                  <select name="target_user_id" id="changePassTargetSelect" class="w-full border border-[#111210]/20 bg-white p-2 text-sm">
                    <?php foreach ($teamUsers as $u): ?>
                      <option value="<?= (int) $u['id'] ?>" <?= ((int) $u['id'] === (int) ($_SESSION['admin_user_id'] ?? 0)) ? 'selected' : '' ?>>
                        <?= e(trim((string) ($u['full_name'] ?? '')) ?: (string) $u['email']) ?> (<?= e($u['email']) ?>)
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div id="currentPasswordRow"><label class="block font-medium mb-1">Tu contraseña actual</label><input name="current_password" type="password" class="w-full border border-[#111210]/20 p-2 text-sm" /></div>
                <div><label class="block font-medium mb-1">Nueva contraseña (mín. 8 caracteres)</label><input name="new_password" type="password" minlength="8" required class="w-full border border-[#111210]/20 p-2 text-sm" /></div>
                <button type="submit" class="w-full border border-[#111210] py-2.5 font-medium text-[#111210] hover:bg-[#111210] hover:text-white cursor-pointer">Actualizar contraseña</button>
              </form>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>

  <!-- =========================================================
       DRAWER / MODAL DETALLE DEL LEAD (CRM PRO)
       ========================================================= -->
  <div id="leadDrawerBackdrop" class="fixed inset-0 z-50 hidden bg-[#111210]/60 backdrop-blur-[2px] justify-end">
    <div class="relative h-full w-full max-w-2xl overflow-y-auto bg-[#FFFFFF] border-l border-[#111210]/15 p-6 sm:p-8 space-y-6">
      <div class="flex items-start justify-between gap-4 border-b border-[#111210]/12 pb-4">
        <div>
          <p id="ldMetaTop" class="font-mono text-[11px] uppercase tracking-wider text-[#8A6D46]"></p>
          <h3 id="ldName" class="mt-1 font-display text-2xl font-medium"></h3>
          <p id="ldOrgRole" class="text-sm text-[#565651]"></p>
        </div>
        <button type="button" id="closeLeadDrawerBtn" class="flex h-10 w-10 items-center justify-center border border-[#111210]/20 text-lg hover:border-[#111210] cursor-pointer" aria-label="Cerrar ficha">×</button>
      </div>

      <!-- Acciones directas de contacto -->
      <div class="flex flex-wrap gap-2.5 text-xs">
        <a id="ldWhatsappLink" href="#" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 bg-[#1E3A2F] px-4 py-2 font-medium text-white hover:bg-[#111210]">Abrir WhatsApp</a>
        <a id="ldMailLink" href="#" class="inline-flex items-center gap-1.5 border border-[#111210]/25 px-4 py-2 font-medium hover:border-[#111210]">Enviar correo</a>
        <span id="ldPhoneCopy" class="inline-flex items-center border border-[#111210]/15 bg-[#F5F4F0] px-3 py-2 font-mono"></span>
      </div>

      <!-- Gestión comercial (Estado, Responsable, Notas) -->
      <form method="post" class="border border-[#111210]/15 bg-[#F5F4F0]/50 p-5 space-y-4 text-xs">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
        <input type="hidden" name="active_tab" value="crm" />
        <input type="hidden" name="action" value="save_lead_detail" />
        <input type="hidden" name="lead_id" id="ldLeadIdInput" value="" />
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <div>
            <label class="block font-semibold mb-1">Etapa en Pipeline</label>
            <select name="estado" id="ldEstadoSelect" class="w-full border border-[#111210]/20 bg-white px-3 py-2 text-xs">
              <?php foreach ($stageOrder as $stOpt): ?>
                <option value="<?= e($stOpt) ?>"><?= e($stageMeta[$stOpt]['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block font-semibold mb-1">Responsable asignado</label>
            <select name="assigned_to" id="ldAssignedSelect" class="w-full border border-[#111210]/20 bg-white px-3 py-2 text-xs">
              <option value="">Sin asignar</option>
              <?php foreach ($teamUsers as $u): $uLabel = trim((string) ($u['full_name'] ?? '')) ?: (string) $u['email']; ?>
                <option value="<?= e($uLabel) ?>"><?= e($uLabel) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div>
          <label class="block font-semibold mb-1">Notas internas y seguimiento comercial</label>
          <textarea name="internal_notes" id="ldNotesInput" rows="3" placeholder="Ej. Se envió ficha técnica, solicitó visita para el jueves 10:30..." class="w-full border border-[#111210]/20 bg-white p-2.5 text-xs"></textarea>
        </div>
        <div class="flex justify-end">
          <button type="submit" class="bg-[#111210] px-5 py-2.5 font-medium text-white hover:bg-[#1E3A2F] cursor-pointer">Guardar seguimiento</button>
        </div>
      </form>

      <!-- Requerimiento del cliente -->
      <div class="grid grid-cols-2 gap-3 border border-[#111210]/12 p-4 text-xs">
        <div><span class="block text-[#565651]">Superficie / Personas</span><strong id="ldSpaceNeed" class="font-medium"></strong></div>
        <div><span class="block text-[#565651]">Plazo de mudanza</span><strong id="ldMoveWindow" class="font-medium"></strong></div>
        <div><span class="block text-[#565651]">Perfil solicitante</span><strong id="ldProfile" class="font-medium"></strong></div>
        <div><span class="block text-[#565651]">Motivo consulta</span><strong id="ldReason" class="font-medium"></strong></div>
        <div class="col-span-2 border-t border-[#111210]/10 pt-2">
          <span class="block text-[#565651]">Comentarios enviados por el interesado</span>
          <p id="ldMessage" class="mt-1 whitespace-pre-line text-[#111210]"></p>
        </div>
      </div>

      <!-- Atribución de campañas -->
      <div class="border border-[#111210]/12 p-4 space-y-2 text-xs">
        <p class="font-mono text-[11px] uppercase tracking-wider text-[#8A6D46]">Atribución y Parámetros de Campaña</p>
        <div id="ldTrackingGrid" class="grid grid-cols-1 gap-1.5 sm:grid-cols-2 font-mono text-[11px]"></div>
      </div>

      <!-- Logs de CRM y Reintento -->
      <div class="border border-[#111210]/12 p-4 space-y-3 text-xs">
        <div class="flex items-center justify-between">
          <div>
            <p class="font-semibold">Historial de integración CRM / Webhook</p>
            <p id="ldCrmStatuses" class="font-mono text-[11px] text-[#565651]"></p>
          </div>
          <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
            <input type="hidden" name="active_tab" value="crm" />
            <input type="hidden" name="action" value="retry_crm" />
            <input type="hidden" name="lead_id" id="ldRetryLeadIdInput" value="" />
            <button type="submit" class="border border-[#111210] px-3 py-1.5 font-medium hover:bg-[#111210] hover:text-white cursor-pointer">Reintentar CRM</button>
          </form>
        </div>
        <div id="ldCrmLogsList" class="space-y-1.5 font-mono text-[11px]"></div>
      </div>
    </div>
  </div>

  <script>
  (function () {
    const SAFE_OPTIONS = {
      programItems: <?= json_encode(array_values($programItemsArr), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>,
      confirmedSpecs: <?= json_encode(array_values($confirmedSpecsArr), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>,
      commercialConditions: <?= json_encode(array_values($commercialCondArr), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>,
      connectivity: <?= json_encode(array_values($connectivityArr), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>,
      brokerCards: <?= json_encode(array_values($brokerCardsArr), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>,
      crmFieldMap: <?= json_encode(array_values($crmFieldMapPairs), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>,
      plans: <?= json_encode($plansPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>,
      leadsMap: <?= json_encode($leadsMap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>,
      currentUserId: <?= (int) ($_SESSION['admin_user_id'] ?? 0) ?>,
    };

    // --- Helper de escape HTML ---
    function escAttr(str) {
      return String(str == null ? '' : str)
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
    }

    // --- Navegación de pestañas por sección ---
    const sidebar = document.getElementById('adminSidebar');
    const mobileSidebarToggle = document.getElementById('mobileSidebarToggle');
    const tabBtns = document.querySelectorAll('.nav-tab-btn');
    const tabPanels = document.querySelectorAll('[data-tab-panel]');
    const cmsSaveBar = document.getElementById('cmsSaveBar');
    const masterActiveTabInput = document.getElementById('masterActiveTabInput');

    if (mobileSidebarToggle && sidebar) {
      mobileSidebarToggle.addEventListener('click', function () {
        sidebar.classList.toggle('hidden');
      });
    }

    function activateTab(tabId) {
      tabBtns.forEach(function (btn) {
        const active = btn.getAttribute('data-tab-target') === tabId;
        btn.className = 'nav-tab-btn flex w-full items-center justify-between px-3 py-2.5 text-left text-[13px] transition-colors cursor-pointer ' +
          (active ? 'bg-[#111210] text-[#F5F4F0] font-medium' : 'text-[#565651] hover:bg-[#F5F4F0] hover:text-[#111210]');
      });
      tabPanels.forEach(function (panel) {
        panel.classList.toggle('hidden', panel.getAttribute('data-tab-panel') !== tabId);
      });
      if (cmsSaveBar) {
        const hideBar = (tabId === 'crm' || tabId === 'team');
        cmsSaveBar.classList.toggle('hidden', hideBar);
        cmsSaveBar.classList.toggle('flex', !hideBar);
      }
      if (masterActiveTabInput) masterActiveTabInput.value = tabId;
      document.querySelectorAll('.tab-sync-input').forEach(function (inp) { inp.value = tabId; });
      if (window.innerWidth < 1024 && sidebar) sidebar.classList.add('hidden');
      if (tabId === 'floorplan') renderPlanEditor();
    }

    tabBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        activateTab(btn.getAttribute('data-tab-target'));
      });
    });

    // --- 1. Repeater Programa Interior ---
    const programState = Array.isArray(SAFE_OPTIONS.programItems) ? SAFE_OPTIONS.programItems.slice() : [];
    const programListEl = document.getElementById('programItemsList');
    const programHiddenEl = document.getElementById('input_program_items_json');

    function syncProgram() {
      if (programHiddenEl) programHiddenEl.value = JSON.stringify(programState.filter(function (v) { return String(v).trim() !== ''; }));
    }

    function renderProgramList() {
      if (!programListEl) return;
      programListEl.innerHTML = '';
      programState.forEach(function (val, idx) {
        const row = document.createElement('div');
        row.className = 'flex items-center gap-2 border border-[#111210]/15 bg-[#F5F4F0]/40 p-2';
        row.innerHTML =
          '<span class="font-mono text-[10px] text-[#8A6D46] w-6">' + String(idx + 1).padStart(2, '0') + '</span>' +
          '<input type="text" value="' + escAttr(val) + '" placeholder="Ej. Recepción y sala de espera" class="flex-1 border border-[#111210]/20 bg-white px-2.5 py-1.5 text-xs" />' +
          '<button type="button" data-del="' + idx + '" class="px-2 py-1 text-xs text-[#9A3412] hover:bg-[#FEF2F2] cursor-pointer" title="Eliminar">×</button>';
        const inp = row.querySelector('input');
        inp.addEventListener('input', function () {
          programState[idx] = inp.value;
          syncProgram();
        });
        row.querySelector('[data-del]').addEventListener('click', function () {
          programState.splice(idx, 1);
          renderProgramList();
          syncProgram();
        });
        programListEl.appendChild(row);
      });
      syncProgram();
    }
    const addProgramBtn = document.getElementById('addProgramItemBtn');
    if (addProgramBtn) addProgramBtn.addEventListener('click', function () { programState.push(''); renderProgramList(); });
    renderProgramList();

    // --- 2 & 3. Helper de Repeaters Clave/Valor ---
    function setupKeyValueRepeater(listElId, addBtnId, hiddenElId, stateArr, keyPlaceholder, valPlaceholder) {
      const listEl = document.getElementById(listElId);
      const hiddenEl = document.getElementById(hiddenElId);
      const addBtn = document.getElementById(addBtnId);

      function sync() {
        const cleaned = stateArr.filter(function (r) {
          return String(r.label || '').trim() !== '' || String(r.value || '').trim() !== '';
        });
        if (hiddenEl) hiddenEl.value = JSON.stringify(cleaned);
      }

      function render() {
        if (!listEl) return;
        listEl.innerHTML = '';
        stateArr.forEach(function (item, idx) {
          const row = document.createElement('div');
          row.className = 'grid grid-cols-12 gap-2 items-center';
          row.innerHTML =
            '<input type="text" value="' + escAttr(item.label || '') + '" placeholder="' + escAttr(keyPlaceholder) + '" class="col-span-5 border border-[#111210]/20 bg-white px-2.5 py-1.5 text-xs" />' +
            '<input type="text" value="' + escAttr(item.value || '') + '" placeholder="' + escAttr(valPlaceholder) + '" class="col-span-6 border border-[#111210]/20 bg-white px-2.5 py-1.5 text-xs" />' +
            '<button type="button" class="col-span-1 text-center text-xs text-[#9A3412] hover:bg-[#FEF2F2] py-1 cursor-pointer">×</button>';
          const inputs = row.querySelectorAll('input');
          inputs[0].addEventListener('input', function () { item.label = inputs[0].value; sync(); });
          inputs[1].addEventListener('input', function () { item.value = inputs[1].value; sync(); });
          row.querySelector('button').addEventListener('click', function () { stateArr.splice(idx, 1); render(); sync(); });
          listEl.appendChild(row);
        });
        sync();
      }

      if (addBtn) addBtn.addEventListener('click', function () { stateArr.push({ label: '', value: '' }); render(); });
      render();
    }

    setupKeyValueRepeater('confirmedSpecsList', 'addConfirmedSpecBtn', 'input_confirmed_specs_json', SAFE_OPTIONS.confirmedSpecs, 'Etiqueta (ej. Dirección)', 'Valor');
    setupKeyValueRepeater('commercialConditionsList', 'addCommercialCondBtn', 'input_commercial_conditions_json', SAFE_OPTIONS.commercialConditions, 'Concepto (ej. Canon)', 'Detalle');

    // --- 4. Repeater Conectividad / Mapa ---
    const connState = Array.isArray(SAFE_OPTIONS.connectivity) ? SAFE_OPTIONS.connectivity.slice() : [];
    const connListEl = document.getElementById('connectivityList');
    const connHiddenEl = document.getElementById('input_connectivity_queries_json');

    function slugify(text) {
      return String(text || 'punto').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'punto';
    }

    function syncConnectivity() {
      const cleaned = connState.filter(function (c) { return String(c.label || '').trim() !== ''; }).map(function (c, i) {
        return {
          id: c.id || (i === 0 ? 'main' : slugify(c.label)),
          label: String(c.label || '').trim(),
          category: String(c.category || 'Conectividad').trim(),
          query: String(c.query || c.label || '').trim(),
          contextNote: String(c.contextNote || '').trim(),
        };
      });
      if (connHiddenEl) connHiddenEl.value = JSON.stringify(cleaned);
    }

    function renderConnectivity() {
      if (!connListEl) return;
      connListEl.innerHTML = '';
      connState.forEach(function (c, idx) {
        const card = document.createElement('div');
        card.className = 'border border-[#111210]/15 bg-[#F5F4F0]/45 p-3.5 space-y-2.5 text-xs';
        card.innerHTML =
          '<div class="flex items-center justify-between gap-2">' +
            '<span class="font-mono text-[10px] ' + (idx === 0 ? 'bg-[#1E3A2F] text-white px-2 py-0.5' : 'text-[#8A6D46]') + '">' + (idx === 0 ? 'PIN PRINCIPAL DEL INMUEBLE' : 'PUNTO #' + (idx + 1)) + '</span>' +
            '<div class="flex items-center gap-2">' +
              (idx > 0 ? '<button type="button" data-up class="underline text-[#565651] cursor-pointer">Subir</button>' : '') +
              '<button type="button" data-del class="underline text-[#9A3412] cursor-pointer">Eliminar</button>' +
            '</div>' +
          '</div>' +
          '<div class="grid grid-cols-1 gap-2 sm:grid-cols-2">' +
            '<div><label class="block text-[10px] text-[#565651] mb-0.5">Nombre visible</label><input data-f="label" value="' + escAttr(c.label || '') + '" class="w-full border border-[#111210]/20 bg-white px-2.5 py-1.5 text-xs" /></div>' +
            '<div><label class="block text-[10px] text-[#565651] mb-0.5">Categoría</label><input data-f="category" value="' + escAttr(c.category || '') + '" class="w-full border border-[#111210]/20 bg-white px-2.5 py-1.5 text-xs" placeholder="Ej. Metro / Eje vial" /></div>' +
            '<div><label class="block text-[10px] text-[#565651] mb-0.5">Búsqueda exacta en Google Maps</label><input data-f="query" value="' + escAttr(c.query || '') + '" class="w-full border border-[#111210]/20 bg-white px-2.5 py-1.5 text-xs" /></div>' +
            '<div><label class="block text-[10px] text-[#565651] mb-0.5">Nota de contexto</label><input data-f="contextNote" value="' + escAttr(c.contextNote || '') + '" class="w-full border border-[#111210]/20 bg-white px-2.5 py-1.5 text-xs" /></div>' +
          '</div>';
        card.querySelectorAll('[data-f]').forEach(function (inp) {
          const field = inp.getAttribute('data-f');
          inp.addEventListener('input', function () {
            c[field] = inp.value;
            if (field === 'label' && !c._customId && idx > 0) c.id = slugify(inp.value);
            syncConnectivity();
          });
        });
        const upBtn = card.querySelector('[data-up]');
        if (upBtn) upBtn.addEventListener('click', function () {
          const tmp = connState[idx - 1];
          connState[idx - 1] = connState[idx];
          connState[idx] = tmp;
          renderConnectivity();
        });
        card.querySelector('[data-del]').addEventListener('click', function () {
          connState.splice(idx, 1);
          renderConnectivity();
        });
        connListEl.appendChild(card);
      });
      syncConnectivity();
    }
    const addConnBtn = document.getElementById('addConnectivityBtn');
    if (addConnBtn) addConnBtn.addEventListener('click', function () {
      connState.push({ id: '', label: '', category: 'Conectividad', query: '', contextNote: '' });
      renderConnectivity();
    });
    renderConnectivity();

    // --- 5. Repeater Bloques Brokers ---
    const brokerCardsState = Array.isArray(SAFE_OPTIONS.brokerCards) ? SAFE_OPTIONS.brokerCards.slice() : [];
    const brokerCardsListEl = document.getElementById('brokerCardsList');
    const brokerCardsHiddenEl = document.getElementById('input_broker_cards_json');

    function syncBrokerCards() {
      const cleaned = brokerCardsState.filter(function (b) { return String(b.title || '').trim() !== '' || String(b.description || '').trim() !== ''; });
      if (brokerCardsHiddenEl) brokerCardsHiddenEl.value = JSON.stringify(cleaned);
    }

    function renderBrokerCards() {
      if (!brokerCardsListEl) return;
      brokerCardsListEl.innerHTML = '';
      brokerCardsState.forEach(function (b, idx) {
        const card = document.createElement('div');
        card.className = 'border border-[#111210]/15 bg-[#F5F4F0]/45 p-3.5 space-y-2 text-xs';
        card.innerHTML =
          '<div class="flex items-center justify-between"><span class="font-mono text-[10px] text-[#8A6D46]">BLOQUE #' + (idx + 1) + '</span><button type="button" class="text-[#9A3412] underline cursor-pointer">Eliminar</button></div>' +
          '<input type="text" value="' + escAttr(b.title || '') + '" placeholder="Título del bloque" class="w-full border border-[#111210]/20 bg-white px-2.5 py-1.5 text-xs font-medium" />' +
          '<textarea rows="2" placeholder="Descripción" class="w-full border border-[#111210]/20 bg-white px-2.5 py-1.5 text-xs">' + escAttr(b.description || '') + '</textarea>';
        const inp = card.querySelector('input');
        const txt = card.querySelector('textarea');
        inp.addEventListener('input', function () { b.title = inp.value; syncBrokerCards(); });
        txt.addEventListener('input', function () { b.description = txt.value; syncBrokerCards(); });
        card.querySelector('button').addEventListener('click', function () { brokerCardsState.splice(idx, 1); renderBrokerCards(); });
        brokerCardsListEl.appendChild(card);
      });
      syncBrokerCards();
    }
    const addBrokerBtn = document.getElementById('addBrokerCardBtn');
    if (addBrokerBtn) addBrokerBtn.addEventListener('click', function () {
      brokerCardsState.push({ title: '', description: '' });
      renderBrokerCards();
    });
    renderBrokerCards();

    // --- 6. Repeater Correspondencia de Campos CRM (sin JSON) ---
    const crmMapState = Array.isArray(SAFE_OPTIONS.crmFieldMap) ? SAFE_OPTIONS.crmFieldMap.slice() : [];
    const crmMapListEl = document.getElementById('crmFieldMapList');
    const crmMapHiddenEl = document.getElementById('input_crm_field_map_json');
    const sourceLeadFields = ['full_name', 'email', 'phone', 'organization', 'cargo', 'necesidad_espacio', 'plazo_mudanza', 'profile', 'reason', 'message', 'utm_source', 'utm_medium', 'utm_campaign', 'gclid', 'fbclid', 'oficina'];

    function syncCrmMap() {
      const obj = {};
      crmMapState.forEach(function (pair) {
        const sKey = String(pair.source || '').trim();
        const tKey = String(pair.target || '').trim();
        if (sKey !== '' && tKey !== '') obj[sKey] = tKey;
      });
      if (crmMapHiddenEl) crmMapHiddenEl.value = JSON.stringify(obj);
    }

    function renderCrmMap() {
      if (!crmMapListEl) return;
      crmMapListEl.innerHTML = '';
      if (crmMapState.length === 0) {
        crmMapListEl.innerHTML = '<p class="text-xs text-[#565651]">Sin mapeo personalizado (se enviarán todos los campos estándar de AD Capital).</p>';
      }
      crmMapState.forEach(function (pair, idx) {
        const row = document.createElement('div');
        row.className = 'grid grid-cols-12 gap-2 items-center';
        const datalistId = 'crmSrcOpts_' + idx;
        row.innerHTML =
          '<input list="' + datalistId + '" value="' + escAttr(pair.source || '') + '" placeholder="Campo origen (ej. full_name)" class="col-span-5 border border-[#111210]/20 bg-white px-2.5 py-1.5 text-xs font-mono" />' +
          '<datalist id="' + datalistId + '">' + sourceLeadFields.map(function (f) { return '<option value="' + f + '">'; }).join('') + '</datalist>' +
          '<span class="col-span-1 text-center font-mono text-xs text-[#565651]">→</span>' +
          '<input value="' + escAttr(pair.target || '') + '" placeholder="Campo destino en su CRM" class="col-span-5 border border-[#111210]/20 bg-white px-2.5 py-1.5 text-xs font-mono" />' +
          '<button type="button" class="col-span-1 text-xs text-[#9A3412] hover:bg-[#FEF2F2] py-1 cursor-pointer">×</button>';
        const inputs = row.querySelectorAll('input');
        inputs[0].addEventListener('input', function () { pair.source = inputs[0].value; syncCrmMap(); });
        inputs[1].addEventListener('input', function () { pair.target = inputs[1].value; syncCrmMap(); });
        row.querySelector('button').addEventListener('click', function () { crmMapState.splice(idx, 1); renderCrmMap(); });
        crmMapListEl.appendChild(row);
      });
      syncCrmMap();
    }
    const addCrmMapBtn = document.getElementById('addCrmMapBtn');
    if (addCrmMapBtn) addCrmMapBtn.addEventListener('click', function () {
      crmMapState.push({ source: 'full_name', target: '' });
      renderCrmMap();
    });
    renderCrmMap();

    // Sincronización final antes de enviar formulario maestro
    const cmsMasterForm = document.getElementById('cmsMasterForm');
    if (cmsMasterForm) {
      cmsMasterForm.addEventListener('submit', function () {
        syncProgram();
        syncConnectivity();
        syncBrokerCards();
        syncCrmMap();
      });
    }

    // --- 7. Editor Visual de Planos y Zonas (sin JSON) ---
    const plansData = Array.isArray(SAFE_OPTIONS.plans) ? SAFE_OPTIONS.plans : [];
    const planSelectEl = document.getElementById('zoneEditorPlanSelect');
    const planImgEl = document.getElementById('planEditorImg');
    const planSvgEl = document.getElementById('planEditorSvg');
    const zonesTabListEl = document.getElementById('zonesTabList');
    const zonesFormPlanIdEl = document.getElementById('zonesFormPlanId');
    const zonesFormPayloadEl = document.getElementById('zonesFormPayload');
    const zCodeInput = document.getElementById('zCodeInput');
    const zNameInput = document.getElementById('zNameInput');
    const zCatInput = document.getElementById('zCatInput');
    const zDescInput = document.getElementById('zDescInput');
    const drawRectBtn = document.getElementById('toggleDrawRectBtn');
    const moveLabelBtn = document.getElementById('toggleMoveLabelBtn');
    const drawModeHint = document.getElementById('drawModeHint');

    let currentPlanIdx = 0;
    let currentZoneIdx = 0;
    let editorMode = 'view'; // 'view' | 'draw_rect' | 'move_label'
    let dragStart = null;
    let draftRect = null;

    function getActivePlan() { return plansData[currentPlanIdx] || null; }

    function syncZonesHidden() {
      const pl = getActivePlan();
      if (!pl) return;
      if (zonesFormPlanIdEl) zonesFormPlanIdEl.value = String(pl.id);
      if (zonesFormPayloadEl) zonesFormPayloadEl.value = JSON.stringify(pl.zones || []);
    }

    function setEditorMode(mode) {
      editorMode = mode;
      if (drawRectBtn) drawRectBtn.className = 'border px-3 py-1.5 font-medium cursor-pointer ' + (mode === 'draw_rect' ? 'border-[#1E3A2F] bg-[#1E3A2F] text-white' : 'border-[#111210] bg-white text-[#111210]');
      if (moveLabelBtn) moveLabelBtn.className = 'border px-3 py-1.5 font-medium cursor-pointer ' + (mode === 'move_label' ? 'border-[#1E3A2F] bg-[#1E3A2F] text-white' : 'border-[#111210]/25 bg-white text-[#111210]');
      if (drawModeHint) {
        drawModeHint.textContent = mode === 'draw_rect'
          ? 'Arrastre sobre el plano para delimitar el recinto activo'
          : (mode === 'move_label' ? 'Haga clic en el punto exacto donde irá el código' : 'Modo consulta · Haga clic en un recinto');
      }
      if (planSvgEl) planSvgEl.style.cursor = mode === 'view' ? 'pointer' : 'crosshair';
    }

    if (drawRectBtn) drawRectBtn.addEventListener('click', function () { setEditorMode(editorMode === 'draw_rect' ? 'view' : 'draw_rect'); });
    if (moveLabelBtn) moveLabelBtn.addEventListener('click', function () { setEditorMode(editorMode === 'move_label' ? 'view' : 'move_label'); });

    function svgCoordsFromEvent(evt) {
      const pl = getActivePlan();
      if (!pl || !planSvgEl) return { x: 0, y: 0 };
      const rect = planSvgEl.getBoundingClientRect();
      const x = Math.max(0, Math.min(1000, ((evt.clientX - rect.left) / rect.width) * 1000));
      const y = Math.max(0, Math.min(pl.viewBoxH, ((evt.clientY - rect.top) / rect.height) * pl.viewBoxH));
      return { x: Math.round(x), y: Math.round(y) };
    }

    function renderPlanEditor() {
      const pl = getActivePlan();
      if (!pl || !planImgEl || !planSvgEl) return;
      if (pl.zones.length > 0 && currentZoneIdx >= pl.zones.length) currentZoneIdx = 0;

      planImgEl.src = '../' + pl.file_url;
      planSvgEl.setAttribute('viewBox', '0 0 1000 ' + pl.viewBoxH);

      // Renderizar lista de recintos
      if (zonesTabListEl) {
        zonesTabListEl.innerHTML = '';
        pl.zones.forEach(function (z, idx) {
          const btn = document.createElement('button');
          btn.type = 'button';
          const active = idx === currentZoneIdx;
          btn.className = 'px-2.5 py-1 text-[11px] font-medium border cursor-pointer ' +
            (active ? 'border-[#1E3A2F] bg-[#1E3A2F] text-white' : 'border-[#111210]/20 bg-white text-[#111210] hover:border-[#111210]');
          btn.textContent = (z.code || ('Z-' + (idx + 1))) + ' · ' + (z.name || 'Sin nombre');
          btn.addEventListener('click', function () {
            currentZoneIdx = idx;
            renderPlanEditor();
          });
          zonesTabListEl.appendChild(btn);
        });
      }

      // Llenar inputs del recinto actual
      const curZone = pl.zones[currentZoneIdx] || null;
      if (curZone) {
        zCodeInput.value = curZone.code || '';
        zNameInput.value = curZone.name || '';
        zCatInput.value = curZone.category || '';
        zDescInput.value = curZone.description || '';
      } else {
        zCodeInput.value = '';
        zNameInput.value = '';
        zCatInput.value = '';
        zDescInput.value = '';
      }

      // Dibujar SVG
      planSvgEl.innerHTML = '';
      const ns = 'http://www.w3.org/2000/svg';
      pl.zones.forEach(function (z, idx) {
        const active = idx === currentZoneIdx;
        const g = document.createElementNS(ns, 'g');
        g.style.cursor = 'pointer';
        (z.shapes || []).forEach(function (sh) {
          let shapeEl;
          if (sh.kind === 'polygon' && sh.points) {
            shapeEl = document.createElementNS(ns, 'polygon');
            shapeEl.setAttribute('points', sh.points);
          } else {
            shapeEl = document.createElementNS(ns, 'rect');
            shapeEl.setAttribute('x', String(sh.x || 0));
            shapeEl.setAttribute('y', String(sh.y || 0));
            shapeEl.setAttribute('width', String(sh.width || 40));
            shapeEl.setAttribute('height', String(sh.height || 40));
          }
          shapeEl.setAttribute('fill', active ? 'rgba(30, 58, 47, 0.34)' : 'rgba(17, 18, 16, 0.08)');
          shapeEl.setAttribute('stroke', active ? '#1E3A2F' : 'rgba(17, 18, 16, 0.45)');
          shapeEl.setAttribute('stroke-width', active ? '2.5' : '1.2');
          g.appendChild(shapeEl);
        });

        const lp = z.labelPoint || { x: 40, y: 40 };
        const bg = document.createElementNS(ns, 'rect');
        bg.setAttribute('x', String((lp.x || 40) - 20));
        bg.setAttribute('y', String((lp.y || 40) - 10));
        bg.setAttribute('width', '40');
        bg.setAttribute('height', '20');
        bg.setAttribute('fill', active ? '#1E3A2F' : '#111210');
        bg.setAttribute('stroke', '#F5F4F0');
        bg.setAttribute('stroke-width', '1');
        g.appendChild(bg);

        const tx = document.createElementNS(ns, 'text');
        tx.setAttribute('x', String(lp.x || 40));
        tx.setAttribute('y', String((lp.y || 40) + 3.5));
        tx.setAttribute('text-anchor', 'middle');
        tx.setAttribute('font-size', '10');
        tx.setAttribute('font-family', 'IBM Plex Mono, monospace');
        tx.setAttribute('fill', '#F5F4F0');
        tx.textContent = z.code || ('Z-' + (idx + 1));
        g.appendChild(tx);

        g.addEventListener('click', function (ev) {
          if (editorMode === 'view') {
            ev.stopPropagation();
            currentZoneIdx = idx;
            renderPlanEditor();
          }
        });
        planSvgEl.appendChild(g);
      });

      if (draftRect) {
        const preview = document.createElementNS(ns, 'rect');
        preview.setAttribute('x', String(draftRect.x));
        preview.setAttribute('y', String(draftRect.y));
        preview.setAttribute('width', String(draftRect.width));
        preview.setAttribute('height', String(draftRect.height));
        preview.setAttribute('fill', 'rgba(138, 109, 70, 0.25)');
        preview.setAttribute('stroke', '#8A6D46');
        preview.setAttribute('stroke-width', '2');
        preview.setAttribute('stroke-dasharray', '4 3');
        planSvgEl.appendChild(preview);
      }

      syncZonesHidden();
    }

    if (planSvgEl) {
      planSvgEl.addEventListener('mousedown', function (evt) {
        const pl = getActivePlan();
        if (!pl || !pl.zones[currentZoneIdx]) return;
        const pt = svgCoordsFromEvent(evt);
        if (editorMode === 'move_label') {
          pl.zones[currentZoneIdx].labelPoint = pt;
          setEditorMode('view');
          renderPlanEditor();
          return;
        }
        if (editorMode === 'draw_rect') {
          dragStart = pt;
          draftRect = { kind: 'rect', x: pt.x, y: pt.y, width: 1, height: 1 };
          renderPlanEditor();
        }
      });

      window.addEventListener('mousemove', function (evt) {
        if (!dragStart || editorMode !== 'draw_rect') return;
        const pt = svgCoordsFromEvent(evt);
        draftRect = {
          kind: 'rect',
          x: Math.min(dragStart.x, pt.x),
          y: Math.min(dragStart.y, pt.y),
          width: Math.max(8, Math.abs(pt.x - dragStart.x)),
          height: Math.max(8, Math.abs(pt.y - dragStart.y)),
        };
        renderPlanEditor();
      });

      window.addEventListener('mouseup', function () {
        if (!dragStart || !draftRect) return;
        const pl = getActivePlan();
        if (pl && pl.zones[currentZoneIdx]) {
          pl.zones[currentZoneIdx].shapes = [draftRect];
          pl.zones[currentZoneIdx].labelPoint = {
            x: Math.round(draftRect.x + draftRect.width / 2),
            y: Math.round(draftRect.y + draftRect.height / 2),
          };
        }
        dragStart = null;
        draftRect = null;
        setEditorMode('view');
        renderPlanEditor();
      });
    }

    [
      [zCodeInput, 'code'],
      [zNameInput, 'name'],
      [zCatInput, 'category'],
      [zDescInput, 'description'],
    ].forEach(function (pair) {
      if (!pair[0]) return;
      pair[0].addEventListener('input', function () {
        const pl = getActivePlan();
        if (!pl || !pl.zones[currentZoneIdx]) return;
        pl.zones[currentZoneIdx][pair[1]] = pair[0].value;
        if (pair[1] === 'name' && !pl.zones[currentZoneIdx].id) {
          pl.zones[currentZoneIdx].id = slugify(pair[0].value);
        }
        syncZonesHidden();
        if (pair[1] === 'code' || pair[1] === 'name') {
          const btns = zonesTabListEl ? zonesTabListEl.querySelectorAll('button') : [];
          if (btns[currentZoneIdx]) {
            const z = pl.zones[currentZoneIdx];
            btns[currentZoneIdx].textContent = (z.code || 'Z') + ' · ' + (z.name || 'Sin nombre');
          }
        }
      });
    });

    const addZoneBtn = document.getElementById('addZoneBtn');
    if (addZoneBtn) addZoneBtn.addEventListener('click', function () {
      const pl = getActivePlan();
      if (!pl) return;
      const nextNum = pl.zones.length + 1;
      pl.zones.push({
        id: 'zona-' + nextNum,
        code: 'Z-' + String(nextNum).padStart(2, '0'),
        name: 'Nuevo recinto ' + nextNum,
        category: 'Área interior',
        description: '',
        shapes: [{ kind: 'rect', x: 60, y: 40, width: 120, height: 80 }],
        labelPoint: { x: 120, y: 80 },
      });
      currentZoneIdx = pl.zones.length - 1;
      setEditorMode('draw_rect');
      renderPlanEditor();
    });

    const deleteZoneBtn = document.getElementById('deleteZoneBtn');
    if (deleteZoneBtn) deleteZoneBtn.addEventListener('click', function () {
      const pl = getActivePlan();
      if (!pl || !pl.zones[currentZoneIdx]) return;
      pl.zones.splice(currentZoneIdx, 1);
      currentZoneIdx = Math.max(0, currentZoneIdx - 1);
      renderPlanEditor();
    });

    if (planSelectEl) planSelectEl.addEventListener('change', function () {
      const selId = Number(planSelectEl.value);
      const foundIdx = plansData.findIndex(function (p) { return p.id === selId; });
      currentPlanIdx = foundIdx >= 0 ? foundIdx : 0;
      currentZoneIdx = 0;
      setEditorMode('view');
      renderPlanEditor();
    });

    if (plansData.length > 0) renderPlanEditor();

    // --- 8. CRM Pro: Kanban / Tabla + Filtros + Drawer ---
    const kanbanBtn = document.getElementById('viewKanbanBtn');
    const tableBtn = document.getElementById('viewTableBtn');
    const kanbanView = document.getElementById('crmKanbanView');
    const tableView = document.getElementById('crmTableView');
    const crmSearchInput = document.getElementById('crmSearchInput');
    const crmStageFilter = document.getElementById('crmStageFilter');

    function setCrmView(mode) {
      if (!kanbanView || !tableView) return;
      const isKanban = mode === 'kanban';
      kanbanView.classList.toggle('hidden', !isKanban);
      tableView.classList.toggle('hidden', isKanban);
      if (kanbanBtn) kanbanBtn.className = 'px-3 py-1.5 font-medium cursor-pointer ' + (isKanban ? 'bg-[#111210] text-[#F5F4F0]' : 'text-[#565651] hover:text-[#111210]');
      if (tableBtn) tableBtn.className = 'px-3 py-1.5 font-medium cursor-pointer ' + (!isKanban ? 'bg-[#111210] text-[#F5F4F0]' : 'text-[#565651] hover:text-[#111210]');
    }
    if (kanbanBtn) kanbanBtn.addEventListener('click', function () { setCrmView('kanban'); });
    if (tableBtn) tableBtn.addEventListener('click', function () { setCrmView('table'); });

    function applyCrmFilters() {
      const q = (crmSearchInput ? crmSearchInput.value : '').toLowerCase().trim();
      const st = crmStageFilter ? crmStageFilter.value : '';
      document.querySelectorAll('.crm-lead-card').forEach(function (el) {
        const matchText = !q || (el.getAttribute('data-search') || '').indexOf(q) !== -1;
        const matchStage = !st || el.getAttribute('data-stage') === st;
        el.classList.toggle('hidden', !(matchText && matchStage));
      });
    }
    if (crmSearchInput) crmSearchInput.addEventListener('input', applyCrmFilters);
    if (crmStageFilter) crmStageFilter.addEventListener('change', applyCrmFilters);

    // Drawer de detalle de Lead
    const drawerBackdrop = document.getElementById('leadDrawerBackdrop');
    const closeDrawerBtn = document.getElementById('closeLeadDrawerBtn');

    function openLeadDrawer(leadId) {
      const l = SAFE_OPTIONS.leadsMap[String(leadId)];
      if (!l || !drawerBackdrop) return;

      document.getElementById('ldMetaTop').textContent = (l.oficina || 'AD CAPITAL') + ' · LEAD ' + (l.lead_uuid || '#' + l.id);
      document.getElementById('ldName').textContent = l.full_name;
      document.getElementById('ldOrgRole').textContent = (l.organization || 'Empresa por confirmar') + (l.cargo ? ' · ' + l.cargo : '');

      const digits = String(l.phone || '').replace(/[^0-9]/g, '');
      const waLink = document.getElementById('ldWhatsappLink');
      waLink.href = digits ? 'https://wa.me/' + digits : '#';
      waLink.classList.toggle('opacity-40', !digits);
      document.getElementById('ldMailLink').href = l.email ? 'mailto:' + l.email : '#';
      document.getElementById('ldPhoneCopy').textContent = (l.phone || 'Sin teléfono') + ' · ' + (l.email || '');

      document.getElementById('ldLeadIdInput').value = String(l.id);
      document.getElementById('ldRetryLeadIdInput').value = String(l.id);
      document.getElementById('ldEstadoSelect').value = l.estado || 'nuevo';
      document.getElementById('ldAssignedSelect').value = l.assigned_to || '';
      document.getElementById('ldNotesInput').value = l.internal_notes || '';

      document.getElementById('ldSpaceNeed').textContent = l.necesidad_espacio || '-';
      document.getElementById('ldMoveWindow').textContent = l.plazo_mudanza || '-';
      document.getElementById('ldProfile').textContent = l.profile || '-';
      document.getElementById('ldReason').textContent = l.reason || '-';
      document.getElementById('ldMessage').textContent = l.message || 'Sin observaciones adicionales.';

      const trackGrid = document.getElementById('ldTrackingGrid');
      const trackFields = [
        ['utm_source', l.utm_source], ['utm_medium', l.utm_medium], ['utm_campaign', l.utm_campaign],
        ['utm_content', l.utm_content], ['utm_term', l.utm_term], ['gclid', l.gclid],
        ['fbclid', l.fbclid], ['li_fat_id', l.li_fat_id], ['_fbc', l.fbc], ['_fbp', l.fbp],
        ['fecha_hora', l.fecha_hora], ['referrer', l.referrer],
      ];
      trackGrid.innerHTML = trackFields.map(function (f) {
        return '<div class="bg-[#F5F4F0]/60 px-2.5 py-1.5"><span class="text-[#565651]">' + escAttr(f[0]) + ':</span> <span class="text-[#111210]">' + escAttr(f[1] || '-') + '</span></div>';
      }).join('');

      document.getElementById('ldCrmStatuses').textContent = 'Webhook: ' + (l.webhook_status || 'skipped') + ' · CRM externo: ' + (l.crm_status || 'skipped');
      const logsEl = document.getElementById('ldCrmLogsList');
      if (Array.isArray(l.logs) && l.logs.length > 0) {
        logsEl.innerHTML = l.logs.map(function (lg) {
          return '<div class="border border-[#111210]/10 bg-[#F5F4F0]/50 p-2">' + escAttr(lg.created_at || '') + ' · HTTP ' + escAttr(lg.http_code || '-') + ' · ' + escAttr(lg.status || '') + '</div>';
        }).join('');
      } else {
        logsEl.innerHTML = '<p class="text-[#565651]">Sin registros de envío externo todavía.</p>';
      }

      drawerBackdrop.classList.remove('hidden');
      drawerBackdrop.classList.add('flex');
    }

    document.querySelectorAll('.open-lead-drawer').forEach(function (btn) {
      btn.addEventListener('click', function () {
        openLeadDrawer(btn.getAttribute('data-lead-id'));
      });
    });

    if (closeDrawerBtn && drawerBackdrop) {
      closeDrawerBtn.addEventListener('click', function () {
        drawerBackdrop.classList.add('hidden');
        drawerBackdrop.classList.remove('flex');
      });
      drawerBackdrop.addEventListener('click', function (evt) {
        if (evt.target === drawerBackdrop) {
          drawerBackdrop.classList.add('hidden');
          drawerBackdrop.classList.remove('flex');
        }
      });
    }

    // Mostrar/ocultar campo de contraseña actual al cambiar clave propia vs otro usuario
    const targetPassSelect = document.getElementById('changePassTargetSelect');
    const currPassRow = document.getElementById('currentPasswordRow');
    if (targetPassSelect && currPassRow) {
      function syncPassRow() {
        const isSelf = Number(targetPassSelect.value) === SAFE_OPTIONS.currentUserId;
        currPassRow.classList.toggle('hidden', !isSelf);
      }
      targetPassSelect.addEventListener('change', syncPassRow);
      syncPassRow();
    }
  })();
  </script>
</body>
</html>
