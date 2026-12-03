<?php
declare(strict_types=1);

/**
 * AD Capital — Webhook JSON Dispatcher & Configurable HTTPS CRM Adapter
 */

function ad_is_safe_webhook_url(string $url): bool
{
    $url = trim($url);
    if ($url === '') {
        return false;
    }
    $parts = parse_url($url);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        return false;
    }
    $scheme = strtolower($parts['scheme']);
    if ($scheme !== 'https' && $scheme !== 'http') {
        return false;
    }
    $host = strtolower($parts['host']);
    if ($host === 'localhost' || $host === '::1' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
        return false;
    }
    $ip = filter_var($host, FILTER_VALIDATE_IP);
    if ($ip !== false && !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        return false;
    }
    return true;
}

function ad_dispatch_webhook_lead(array $leadPayload, string $leadUuid): array
{
    $pdo = ad_pdo();
    $tc = ad_tracking_config();
    $webhookUrl = trim((string) ($tc['webhook_url'] ?? ''));

    if (!ad_is_safe_webhook_url($webhookUrl)) {
        return ['status' => 'skipped', 'http_code' => 0];
    }

    $headers = [
        'Content-Type: application/json',
        'Accept: application/json',
        'X-Idempotency-Key: ' . $leadUuid,
    ];

    $ch = curl_init($webhookUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($leadPayload, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $responseBody = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    $success = ($curlErr === '' && $httpCode >= 200 && $httpCode < 300);
    $status = $success ? 'delivered' : 'failed';
    $detail = $curlErr !== '' ? $curlErr : ('HTTP ' . $httpCode . ': ' . substr((string) $responseBody, 0, 500));

    $upd = $pdo->prepare(
        'UPDATE leads SET webhook_status = :st, webhook_attempts = webhook_attempts + 1, webhook_last_response = :resp, updated_at = :ts WHERE lead_uuid = :uuid'
    );
    $upd->execute([
        ':st' => $status,
        ':resp' => $detail,
        ':ts' => gmdate('c'),
        ':uuid' => $leadUuid,
    ]);

    return ['status' => $status, 'http_code' => $httpCode];
}

function ad_dispatch_lead_to_crm(int $leadRowId): array
{
    $pdo = ad_pdo();
    $stmt = $pdo->prepare('SELECT * FROM leads WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $leadRowId]);
    $lead = $stmt->fetch();

    if (!$lead) {
        return ['status' => 'failed', 'message' => 'Lead no encontrado'];
    }

    $enabled = ad_get_setting('crm_enabled', '0') === '1';
    $endpoint = trim(ad_get_setting('crm_endpoint', ''));

    if (!$enabled || !ad_is_safe_webhook_url($endpoint) || !str_starts_with($endpoint, 'https://')) {
        return ['status' => 'pending', 'message' => 'Integración CRM aún no configurada'];
    }

    $authHeaderName = trim(ad_get_setting('crm_auth_header', 'Authorization'));
    $authToken = trim(ad_get_setting('crm_auth_token', ''));
    $mapJson = ad_get_setting('crm_field_map_json', '{}');
    $fieldMap = json_decode($mapJson, true);
    if (!is_array($fieldMap)) {
        $fieldMap = [];
    }

    $sourceData = [
        'lead_id' => $lead['lead_uuid'],
        'oficina' => $lead['oficina'] ?? '',
        'estado' => $lead['estado'] ?? 'nuevo',
        'property_name' => $lead['property_name'],
        'nombre' => $lead['full_name'],
        'empresa' => $lead['organization'],
        'cargo' => $lead['cargo'] ?? '',
        'email' => $lead['email'],
        'telefono' => $lead['phone'],
        'necesidad_espacio' => $lead['necesidad_espacio'] ?? '',
        'plazo_mudanza' => $lead['plazo_mudanza'] ?? '',
        'profile' => $lead['profile'],
        'reason' => $lead['reason'],
        'message' => $lead['message'],
        'utm_source' => $lead['utm_source'],
        'utm_medium' => $lead['utm_medium'],
        'utm_campaign' => $lead['utm_campaign'],
        'utm_content' => $lead['utm_content'],
        'utm_term' => $lead['utm_term'],
        'gclid' => $lead['gclid'] ?? '',
        'fbclid' => $lead['fbclid'] ?? '',
        'li_fat_id' => $lead['li_fat_id'] ?? '',
        'fbc' => $lead['fbc'] ?? '',
        'fbp' => $lead['fbp'] ?? '',
        'page_url' => $lead['page_url'] ?? '',
        'referrer' => $lead['referrer'] ?? $lead['origin'],
        'fecha_hora' => $lead['fecha_hora'] ?? $lead['created_at'],
    ];

    $payload = [];
    if (empty($fieldMap)) {
        $payload = $sourceData;
    } else {
        foreach ($sourceData as $internalKey => $value) {
            $targetKey = $fieldMap[$internalKey] ?? $internalKey;
            $payload[$targetKey] = $value;
        }
    }

    $headers = [
        'Content-Type: application/json',
        'Accept: application/json',
        'X-Idempotency-Key: ' . $lead['lead_uuid'],
    ];
    if ($authToken !== '') {
        $headers[] = $authHeaderName . ': ' . $authToken;
    }

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $responseBody = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    $success = ($curlErr === '' && $httpCode >= 200 && $httpCode < 300);
    $newStatus = $success ? 'delivered' : 'failed';

    $upd = $pdo->prepare(
        'UPDATE leads SET crm_status = :st, crm_attempts = crm_attempts + 1, crm_last_response = :resp, updated_at = :ts WHERE id = :id'
    );
    $upd->execute([
        ':st' => $newStatus,
        ':resp' => $curlErr !== '' ? $curlErr : ('HTTP ' . $httpCode . ': ' . substr((string) $responseBody, 0, 1000)),
        ':ts' => gmdate('Y-m-d H:i:s'),
        ':id' => $leadRowId,
    ]);

    $log = $pdo->prepare(
        'INSERT INTO crm_logs (lead_id, http_code, response_body, status, created_at) VALUES (:lid, :code, :body, :st, :ts)'
    );
    $log->execute([
        ':lid' => $leadRowId,
        ':code' => $httpCode,
        ':body' => $curlErr !== '' ? $curlErr : substr((string) $responseBody, 0, 2000),
        ':st' => $newStatus,
        ':ts' => gmdate('Y-m-d H:i:s'),
    ]);

    return ['status' => $newStatus, 'http_code' => $httpCode];
}
