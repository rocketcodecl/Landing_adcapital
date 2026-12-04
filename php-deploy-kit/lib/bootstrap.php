<?php
declare(strict_types=1);

/**
 * AD Capital — Bootstrap, Security, PDO & File Upload Helpers (PHP 8.2 / 8.3)
 */

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'secure' => $isHttps,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function ad_base_dir(): string
{
    return dirname(__DIR__);
}

function ad_is_installed(): bool
{
    return is_file(ad_base_dir() . '/config/installed.lock')
        && is_file(ad_base_dir() . '/config/config.php');
}

function ad_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $path = ad_base_dir() . '/config/config.php';
        if (!is_file($path)) {
            throw new RuntimeException('Aplicación no instalada. Ejecute install.php.');
        }
        $cfg = require $path;
    }
    return $cfg;
}

function ad_tracking_config(): array
{
    static $tcfg = null;
    if ($tcfg === null) {
        $defaults = [
            'oficina_id' => 'burgos-80-1101',
            'meta_pixel_id' => '',
            'linkedin_partner_id' => '',
            'google_tag_id' => '',
            'google_tag_ids' => [],
            'webhook_url' => '',
        ];
        $base = $defaults;
        $path = ad_base_dir() . '/tracking.config.php';
        if (is_file($path)) {
            $loaded = require $path;
            if (is_array($loaded)) {
                $base = array_merge($defaults, $loaded);
            }
        }

        $configGoogleTag = trim((string) ($base['google_tag_id'] ?? ''));
        $googleTagIds = [];

        try {
            if (ad_is_installed()) {
                $settings = ad_get_all_settings(false);
                $metaPanel = trim((string) ($settings['meta_pixel_id'] ?? ''));
                if ($metaPanel !== '') {
                    $base['meta_pixel_id'] = $metaPanel;
                }
                $linkedinPanel = trim((string) ($settings['linkedin_partner_id'] ?? ''));
                if ($linkedinPanel !== '') {
                    $base['linkedin_partner_id'] = $linkedinPanel;
                }

                $gtmId = trim((string) ($settings['gtm_id'] ?? ''));
                $ga4Id = trim((string) ($settings['ga4_id'] ?? ''));
                $gadsId = trim((string) ($settings['gads_id'] ?? ''));

                if ($gtmId !== '') {
                    $googleTagIds = [$gtmId];
                } else {
                    if ($ga4Id !== '') {
                        $googleTagIds[] = $ga4Id;
                    }
                    if ($gadsId !== '') {
                        $googleTagIds[] = $gadsId;
                    }
                }
            }
        } catch (Throwable $ex) {
            // Si la base de datos no responde, conservar valores de tracking.config.php
        }

        if (empty($googleTagIds) && $configGoogleTag !== '') {
            $googleTagIds = [$configGoogleTag];
        }

        $base['google_tag_ids'] = array_values(array_unique($googleTagIds));
        $base['google_tag_id'] = $base['google_tag_ids'][0] ?? $configGoogleTag;
        $tcfg = $base;
    }
    return $tcfg;
}

function ad_pdo(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $cfg = ad_config();
    $db = $cfg['db'];
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    if ($db['driver'] === 'sqlite') {
        $pdo = new PDO('sqlite:' . $db['sqlite_path'], null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON;');
    } else {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $db['host'],
            (int) ($db['port'] ?? 3306),
            $db['name']
        );
        $pdo = new PDO($dsn, $db['user'], $db['pass'], $options);
    }

    return $pdo;
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    return is_string($token) && $sessionToken !== '' && hash_equals($sessionToken, $token);
}

function ad_uuid_v4(): string
{
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function ad_get_setting(string $key, string $default = ''): string
{
    $stmt = ad_pdo()->prepare('SELECT setting_value FROM site_settings WHERE setting_key = :k LIMIT 1');
    $stmt->execute([':k' => $key]);
    $row = $stmt->fetch();
    return $row ? (string) $row['setting_value'] : $default;
}

function ad_get_all_settings(bool $useDraft = false): array
{
    $rows = ad_pdo()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
    $settings = [];
    foreach ($rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }

    if ($useDraft && !empty($settings['draft_overrides_json'])) {
        $draft = json_decode((string) $settings['draft_overrides_json'], true);
        if (is_array($draft)) {
            $settings = array_merge($settings, $draft);
        }
    }
    return $settings;
}

function ad_set_setting(string $key, string $value): void
{
    $pdo = ad_pdo();
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
        $stmt = $pdo->prepare(
            'INSERT INTO site_settings (setting_key, setting_value) VALUES (:k, :v)
             ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value'
        );
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO site_settings (setting_key, setting_value) VALUES (:k, :v)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
    }
    $stmt->execute([':k' => $key, ':v' => $value]);
}

function ad_handle_upload(array $file, array $allowedMimes, string $subFolder, int $maxBytes = 52428800): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Error al subir el archivo (código ' . (int) ($file['error'] ?? -1) . ').');
    }
    if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > $maxBytes) {
        throw new RuntimeException('El archivo excede el tamaño máximo permitido.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!$mime || !isset($allowedMimes[$mime])) {
        throw new RuntimeException('Tipo de archivo no permitido: ' . ($mime ?: 'desconocido'));
    }

    $ext = $allowedMimes[$mime];
    $safeSub = preg_replace('/[^a-z0-9_-]/i', '', $subFolder) ?: 'general';
    $targetDir = ad_base_dir() . '/uploads/' . $safeSub;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
        throw new RuntimeException('No se pudo crear el directorio de carga.');
    }

    $filename = bin2hex(random_bytes(12)) . '.' . $ext;
    $targetPath = $targetDir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        throw new RuntimeException('No se pudo almacenar el archivo en el servidor.');
    }

    return [
        'relative_url' => 'uploads/' . $safeSub . '/' . $filename,
        'mime' => $mime,
        'original_name' => basename((string) ($file['name'] ?? $filename)),
    ];
}
