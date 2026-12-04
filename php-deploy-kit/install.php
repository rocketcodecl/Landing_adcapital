<?php
declare(strict_types=1);

/**
 * AD Capital — Auto-Installer Wizard (PHP 8.2 / 8.3)
 * Upload this package to any of the 4 subdomains and visit /install.php once.
 */

require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/presets.php';

if (ad_is_installed()) {
    http_response_code(403);
    echo '<!doctype html><html lang="es"><body style="font-family:system-ui;padding:48px;background:#F5F4F0;color:#111210">';
    echo '<h1>Instalación bloqueada</h1><p>Esta instancia ya fue instalada. Para reinstalar por seguridad, elimine manualmente <code>config/installed.lock</code> vía FTPS.</p>';
    echo '<p><a href="./">Ir al sitio</a> · <a href="admin/">Ir al administrador</a></p></body></html>';
    exit;
}

$presets = ad_property_presets();
$checks = [
    'php_version' => version_compare(PHP_VERSION, '8.2.0', '>='),
    'pdo_mysql' => extension_loaded('pdo_mysql'),
    'pdo_sqlite' => extension_loaded('pdo_sqlite'),
    'fileinfo' => extension_loaded('fileinfo'),
    'curl' => extension_loaded('curl'),
    'config_writable' => is_writable(__DIR__) || (is_dir(__DIR__ . '/config') && is_writable(__DIR__ . '/config')),
    'uploads_writable' => is_writable(__DIR__) || (is_dir(__DIR__ . '/uploads') && is_writable(__DIR__ . '/uploads')),
];

$error = null;
$installedOk = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Token de seguridad inválido. Recargue la página.';
    } else {
        try {
            $presetKey = $_POST['preset'] ?? 'burgos80';
            if (!isset($presets[$presetKey])) {
                $presetKey = 'burgos80';
            }
            $preset = $presets[$presetKey];

            $driver = ($_POST['db_driver'] ?? 'mysql') === 'sqlite' ? 'sqlite' : 'mysql';
            $adminEmail = filter_var(trim((string) ($_POST['admin_email'] ?? '')), FILTER_VALIDATE_EMAIL);
            $adminPass = (string) ($_POST['admin_pass'] ?? '');
            if (!$adminEmail || strlen($adminPass) < 8) {
                throw new RuntimeException('Ingrese un correo válido y una contraseña de al menos 8 caracteres para /admin.');
            }

            foreach (['config', 'storage', 'uploads', 'uploads/gallery', 'uploads/video', 'uploads/plans', 'uploads/docs'] as $dir) {
                $full = __DIR__ . '/' . $dir;
                if (!is_dir($full) && !mkdir($full, 0755, true)) {
                    throw new RuntimeException('No se pudo crear la carpeta ' . $dir);
                }
            }

            // Restrict PHP execution inside uploads directory
            file_put_contents(
                __DIR__ . '/uploads/.htaccess',
                "Options -ExecCGI -Indexes\n<FilesMatch \"\\.(php|phtml|php3|php4|php5|phar|cgi|pl)$\">\n  Require all denied\n</FilesMatch>\n"
            );

            $dbConfig = ['driver' => $driver];
            if ($driver === 'sqlite') {
                $sqlitePath = __DIR__ . '/storage/adcapital.sqlite';
                $dbConfig['sqlite_path'] = $sqlitePath;
                $pdo = new PDO('sqlite:' . $sqlitePath, null, null, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);
            } else {
                $host = trim((string) ($_POST['db_host'] ?? '127.0.0.1'));
                $port = (int) ($_POST['db_port'] ?? 3306);
                $name = trim((string) ($_POST['db_name'] ?? ''));
                $user = trim((string) ($_POST['db_user'] ?? ''));
                $pass = (string) ($_POST['db_pass'] ?? '');
                if ($name === '' || $user === '') {
                    throw new RuntimeException('Complete el nombre de base de datos y usuario MySQL/MariaDB.');
                }
                $dbConfig += compact('host', 'port', 'name', 'user', 'pass');
                $pdo = new PDO(
                    sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $name),
                    $user,
                    $pass,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
            }

            $autoInc = $driver === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
            $textLong = $driver === 'sqlite' ? 'TEXT' : 'LONGTEXT';

            $ddl = [
                "CREATE TABLE IF NOT EXISTS site_settings (
                    setting_key VARCHAR(120) PRIMARY KEY,
                    setting_value $textLong NOT NULL
                )",
                "CREATE TABLE IF NOT EXISTS users (
                    id $autoInc,
                    email VARCHAR(190) NOT NULL UNIQUE,
                    password_hash VARCHAR(255) NOT NULL,
                    created_at VARCHAR(32) NOT NULL
                )",
                "CREATE TABLE IF NOT EXISTS gallery_items (
                    id $autoInc,
                    title VARCHAR(190) NOT NULL,
                    program VARCHAR(190) NOT NULL,
                    description TEXT NOT NULL,
                    image_url VARCHAR(500) NOT NULL,
                    is_primary TINYINT NOT NULL DEFAULT 0,
                    sort_order INT NOT NULL DEFAULT 0
                )",
                "CREATE TABLE IF NOT EXISTS floor_plans (
                    id $autoInc,
                    title VARCHAR(190) NOT NULL,
                    file_url VARCHAR(500) NOT NULL,
                    file_type VARCHAR(20) NOT NULL,
                    zones_json $textLong NOT NULL,
                    sort_order INT NOT NULL DEFAULT 0
                )",
                "CREATE TABLE IF NOT EXISTS documents (
                    id $autoInc,
                    title VARCHAR(190) NOT NULL,
                    file_url VARCHAR(500) NOT NULL,
                    created_at VARCHAR(32) NOT NULL
                )",
                "CREATE TABLE IF NOT EXISTS leads (
                    id $autoInc,
                    lead_uuid VARCHAR(64) NOT NULL UNIQUE,
                    oficina VARCHAR(120) NOT NULL DEFAULT '',
                    estado VARCHAR(32) NOT NULL DEFAULT 'nuevo',
                    property_name VARCHAR(190) NOT NULL,
                    full_name VARCHAR(190) NOT NULL,
                    organization VARCHAR(190) NOT NULL,
                    cargo VARCHAR(120) NOT NULL DEFAULT '',
                    email VARCHAR(190) NOT NULL,
                    phone VARCHAR(60) NOT NULL,
                    necesidad_espacio VARCHAR(120) NOT NULL DEFAULT '',
                    plazo_mudanza VARCHAR(60) NOT NULL DEFAULT '',
                    profile VARCHAR(80) NOT NULL,
                    reason VARCHAR(120) NOT NULL,
                    message TEXT NOT NULL,
                    origin VARCHAR(255) NOT NULL,
                    utm_source VARCHAR(120) NOT NULL DEFAULT '',
                    utm_medium VARCHAR(120) NOT NULL DEFAULT '',
                    utm_campaign VARCHAR(120) NOT NULL DEFAULT '',
                    utm_content VARCHAR(120) NOT NULL DEFAULT '',
                    utm_term VARCHAR(120) NOT NULL DEFAULT '',
                    gclid VARCHAR(180) NOT NULL DEFAULT '',
                    fbclid VARCHAR(180) NOT NULL DEFAULT '',
                    li_fat_id VARCHAR(180) NOT NULL DEFAULT '',
                    fbc VARCHAR(255) NOT NULL DEFAULT '',
                    fbp VARCHAR(255) NOT NULL DEFAULT '',
                    page_url VARCHAR(500) NOT NULL DEFAULT '',
                    referrer VARCHAR(500) NOT NULL DEFAULT '',
                    fecha_hora VARCHAR(40) NOT NULL DEFAULT '',
                    ad_identifiers_json TEXT NOT NULL,
                    webhook_status VARCHAR(32) NOT NULL DEFAULT 'skipped',
                    webhook_attempts INT NOT NULL DEFAULT 0,
                    webhook_last_response TEXT NOT NULL,
                    crm_status VARCHAR(32) NOT NULL DEFAULT 'pending',
                    crm_attempts INT NOT NULL DEFAULT 0,
                    crm_last_response TEXT NOT NULL,
                    created_at VARCHAR(40) NOT NULL,
                    updated_at VARCHAR(40) NOT NULL
                )",
                "CREATE TABLE IF NOT EXISTS crm_logs (
                    id $autoInc,
                    lead_id INT NOT NULL,
                    http_code INT NOT NULL,
                    response_body TEXT NOT NULL,
                    status VARCHAR(32) NOT NULL,
                    created_at VARCHAR(32) NOT NULL
                )",
            ];

            foreach ($ddl as $sql) {
                $pdo->exec($sql);
            }

            // Write config/config.php
            $configExport = var_export([
                'db' => $dbConfig,
                'installed_at' => gmdate('c'),
                'preset' => $presetKey,
            ], true);
            file_put_contents(__DIR__ . '/config/config.php', "<?php\nreturn " . $configExport . ";\n");

            // Update oficina_id inside single tracking.config.php while keeping tag/webhook placeholders
            $oficinaMap = [
                'burgos80' => 'burgos-80-1101',
                'centenario' => 'torre-centenario',
                'elbosque' => 'torre-el-bosque',
                'capitales' => 'edificio-capitales',
            ];
            $trackingCfgPath = __DIR__ . '/tracking.config.php';
            $existingTracking = is_file($trackingCfgPath) ? (require $trackingCfgPath) : [];
            if (!is_array($existingTracking)) {
                $existingTracking = [];
            }
            $trackingExport = var_export([
                'oficina_id' => $oficinaMap[$presetKey] ?? $presetKey,
                'meta_pixel_id' => (string) ($existingTracking['meta_pixel_id'] ?? ''),
                'linkedin_partner_id' => (string) ($existingTracking['linkedin_partner_id'] ?? ''),
                'google_tag_id' => (string) ($existingTracking['google_tag_id'] ?? ''),
                'webhook_url' => (string) ($existingTracking['webhook_url'] ?? ''),
            ], true);
            file_put_contents($trackingCfgPath, "<?php\ndeclare(strict_types=1);\nreturn " . $trackingExport . ";\n");

            // Seed admin user
            $hash = password_hash($adminPass, PASSWORD_DEFAULT);
            $stmtUser = $pdo->prepare('INSERT INTO users (email, password_hash, created_at) VALUES (:e, :h, :ts)');
            $stmtUser->execute([':e' => $adminEmail, ':h' => $hash, ':ts' => gmdate('Y-m-d H:i:s')]);

            // Seed site_settings from preset + optional installer inputs (preserving preset media URLs)
            $initialSettings = [
                'google_maps_api_key' => trim((string) ($_POST['gmaps_key'] ?? '')),
                'commercial_email' => $adminEmail,
                'commercial_phone' => '',
                'show_hero' => '1',
                'show_presentation' => '1',
                'show_specs' => '1',
                'show_gallery' => '1',
                'show_floorplan' => '1',
                'show_location' => '1',
                'show_broker' => '1',
                'hero_video_mp4' => '',
                'hero_video_webm' => '',
                'hero_poster' => '',
                'presentation_image' => '',
                'gtm_id' => '',
                'ga4_id' => '',
                'gads_id' => '',
                'meta_pixel_id' => '',
                'linkedin_partner_id' => '',
                'require_consent' => '1',
                'crm_enabled' => '0',
                'crm_endpoint' => '',
                'crm_auth_header' => 'Authorization',
                'crm_auth_token' => '',
                'crm_field_map_json' => '{}',
                'draft_overrides_json' => '',
            ];
            $initialSettings = array_merge($initialSettings, $preset);

            $upsertSql = $driver === 'sqlite'
                ? 'INSERT INTO site_settings (setting_key, setting_value) VALUES (:k, :v) ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value'
                : 'INSERT INTO site_settings (setting_key, setting_value) VALUES (:k, :v) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)';
            $stmtSet = $pdo->prepare($upsertSql);
            foreach ($initialSettings as $k => $v) {
                $stmtSet->execute([':k' => $k, ':v' => (string) $v]);
            }

            // Auto-seed pre-bundled preview gallery & interactive floor plan for Burgos 80
            if ($presetKey === 'burgos80') {
                $existingGallery = (int) $pdo->query('SELECT COUNT(*) FROM gallery_items')->fetchColumn();
                if ($existingGallery === 0) {
                    $seedGallery = [
                        [
                            'Estaciones de trabajo y privados',
                            'Área operativa · Piso 11',
                            'Planta de trabajo con luz natural perimetral, cielo acústico e integración directa hacia oficinas privadas vidriadas.',
                            'assets/images/burgos80_workstations_1796333990415.jpg',
                            0,
                            1,
                        ],
                        [
                            'Salas de reuniones',
                            'Dos recintos independientes',
                            'Dos salas de reuniones habilitadas con tratamiento acústico, cierre vidriado y conectividad para sesiones de directorio.',
                            'assets/images/burgos80_meeting_room_1796333990351.jpg',
                            0,
                            2,
                        ],
                        [
                            'Cafetería y servicios',
                            'Área de apoyo interno',
                            'Recinto de cafetería equipado para el equipo interno junto a batería de servicios higiénicos integrados en planta.',
                            'assets/images/burgos80_cafeteria_1796333990667.jpg',
                            0,
                            3,
                        ],
                    ];
                    $gStmt = $pdo->prepare('INSERT INTO gallery_items (title, program, description, image_url, is_primary, sort_order) VALUES (?, ?, ?, ?, ?, ?)');
                    foreach ($seedGallery as $gItem) {
                        $gStmt->execute($gItem);
                    }
                }

                $existingPlans = (int) $pdo->query('SELECT COUNT(*) FROM floor_plans')->fetchColumn();
                if ($existingPlans === 0) {
                    $pStmt = $pdo->prepare('INSERT INTO floor_plans (title, file_url, file_type, zones_json, sort_order) VALUES (?, ?, ?, ?, ?)');
                    $pStmt->execute([
                        'Planta arquitectónica original — Oficina 1101',
                        'assets/plans/oficina_1101_4K_66f195eb.png',
                        'image',
                        json_encode(ad_burgos80_zones(), JSON_UNESCAPED_UNICODE),
                        1,
                    ]);
                }
            }

            // Lock installer
            file_put_contents(__DIR__ . '/config/installed.lock', gmdate('c') . "\n");
            $installedOk = true;
        } catch (Throwable $ex) {
            $error = $ex->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Autoinstalador AD Capital — Despliegue Multi-Subdominio</title>
  <style>
    body { font-family: system-ui, -apple-system, sans-serif; background: #F5F4F0; color: #111210; margin: 0; padding: 32px 16px; }
    .wrap { max-width: 760px; margin: 0 auto; background: #FFFFFF; border: 1px solid rgba(17,18,16,0.14); padding: 40px; }
    h1 { margin: 0 0 8px; font-size: 26px; font-weight: 600; letter-spacing: -0.02em; }
    p.sub { margin: 0 0 28px; color: #565651; font-size: 14px; }
    .checks { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 8px; margin-bottom: 28px; padding: 14px; background: #F5F4F0; font-size: 12px; }
    .ok { color: #1E3A2F; font-weight: 600; }
    .bad { color: #9A3412; font-weight: 600; }
    label { display: block; font-size: 12px; font-weight: 600; margin-bottom: 6px; margin-top: 16px; }
    input, select { width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid rgba(17,18,16,0.22); font-size: 14px; background: #FFFFFF; }
    .grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    button { margin-top: 28px; background: #111210; color: #F5F4F0; border: 0; padding: 14px 24px; font-size: 14px; font-weight: 500; cursor: pointer; }
    button:hover { background: #1E3A2F; }
    .err { background: #FEF2F2; border: 1px solid #9A3412; color: #9A3412; padding: 12px 16px; font-size: 13px; margin-bottom: 20px; }
    .done { background: #ECFDF5; border: 1px solid #1E3A2F; color: #111210; padding: 20px; }
    @media (max-width: 640px) { .grid2 { grid-template-columns: 1fr; } .wrap { padding: 24px; } }
  </style>
</head>
<body>
  <div class="wrap">
    <h1>AD Capital — Autoinstalador de Subdominio</h1>
    <p class="sub">Configure la instalación independiente para Burgos 80, Torre Centenario, Torre El Bosque o Edificio de Capitales en un solo paso.</p>

    <?php if ($installedOk): ?>
      <div class="done">
        <h2 style="margin-top:0">Instalación completada</h2>
        <p>La base de datos, el sitio público y el administrador privado quedaron operativos. El instalador fue bloqueado automáticamente.</p>
        <p>
          <a href="./" style="display:inline-block;padding:10px 18px;background:#111210;color:#F5F4F0;text-decoration:none;margin-right:8px;">Ver sitio público</a>
          <a href="admin/" style="display:inline-block;padding:10px 18px;background:#1E3A2F;color:#F5F4F0;text-decoration:none;">Ingresar a /admin</a>
        </p>
      </div>
    <?php else: ?>
      <div class="checks">
        <div>PHP 8.2+: <span class="<?= $checks['php_version'] ? 'ok' : 'bad' ?>"><?= e(PHP_VERSION) ?></span></div>
        <div>PDO MySQL: <span class="<?= $checks['pdo_mysql'] ? 'ok' : 'bad' ?>"><?= $checks['pdo_mysql'] ? 'OK' : 'No' ?></span></div>
        <div>PDO SQLite: <span class="<?= $checks['pdo_sqlite'] ? 'ok' : 'bad' ?>"><?= $checks['pdo_sqlite'] ? 'OK' : 'No' ?></span></div>
        <div>cURL / Fileinfo: <span class="<?= ($checks['curl'] && $checks['fileinfo']) ? 'ok' : 'bad' ?>"><?= ($checks['curl'] && $checks['fileinfo']) ? 'OK' : 'Falta' ?></span></div>
      </div>

      <?php if ($error): ?>
        <div class="err"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />

        <label for="preset">1. Edificio / Subdominio a instalar</label>
        <select id="preset" name="preset">
          <option value="burgos80">Burgos 80 (burgos80.adcapital.cl)</option>
          <option value="centenario">Torre Centenario (centenario.adcapital.cl)</option>
          <option value="elbosque">Torre El Bosque (elbosque.adcapital.cl)</option>
          <option value="capitales">Edificio de Capitales (capitales.adcapital.cl)</option>
        </select>

        <label for="db_driver">2. Motor de base de datos</label>
        <select id="db_driver" name="db_driver" onchange="document.getElementById('mysql_fields').style.display = this.value === 'mysql' ? 'block' : 'none'">
          <option value="mysql">MySQL / MariaDB (Servidor propio)</option>
          <option value="sqlite">SQLite (Archivo local sin credenciales externas)</option>
        </select>

        <div id="mysql_fields">
          <div class="grid2">
            <div>
              <label for="db_host">Servidor BD</label>
              <input id="db_host" name="db_host" value="127.0.0.1" />
            </div>
            <div>
              <label for="db_port">Puerto</label>
              <input id="db_port" name="db_port" value="3306" />
            </div>
            <div>
              <label for="db_name">Nombre Base de Datos</label>
              <input id="db_name" name="db_name" placeholder="adcapital_burgos80" />
            </div>
            <div>
              <label for="db_user">Usuario BD</label>
              <input id="db_user" name="db_user" placeholder="usuario_bd" />
            </div>
          </div>
          <label for="db_pass">Contraseña BD</label>
          <input id="db_pass" name="db_pass" type="password" />
        </div>

        <div class="grid2">
          <div>
            <label for="admin_email">3. Correo Administrador (/admin)</label>
            <input id="admin_email" name="admin_email" type="email" required placeholder="comercial@adcapital.cl" />
          </div>
          <div>
            <label for="admin_pass">Contraseña Administrador (mín. 8 caracteres)</label>
            <input id="admin_pass" name="admin_pass" type="password" required minlength="8" />
          </div>
        </div>

        <label for="gmaps_key">4. Google Maps API Key (opcional, editable luego en /admin)</label>
        <input id="gmaps_key" name="gmaps_key" placeholder="AIza..." />

        <button type="submit">Instalar subdominio y crear base de datos</button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>
