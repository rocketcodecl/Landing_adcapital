<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/bootstrap.php';
require_once dirname(__DIR__) . '/lib/crm.php';

header('Content-Type: application/json; charset=utf-8');

if (!ad_is_installed()) {
    http_response_code(503);
    echo json_encode(['ok' => false, 'error' => 'Instancia no instalada.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido.']);
    exit;
}

$raw = file_get_contents('php://input');
$input = json_decode((string) $raw, true);
if (!is_array($input)) {
    $input = $_POST;
}

if (!verify_csrf($input['csrf_token'] ?? null)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Sesión expirada. Recargue la página e intente nuevamente.']);
    exit;
}

// Honeypot anti-spam
if (trim((string) ($input['company_fax'] ?? '')) !== '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Solicitud rechazada.']);
    exit;
}

$fullName = mb_substr(trim((string) ($input['nombre'] ?? $input['full_name'] ?? '')), 0, 160);
$org = mb_substr(trim((string) ($input['empresa'] ?? $input['organization'] ?? '')), 0, 160);
$cargo = mb_substr(trim((string) ($input['cargo'] ?? '')), 0, 120);
$email = strtolower(mb_substr(trim((string) ($input['email'] ?? '')), 0, 190));
$phone = mb_substr(trim((string) ($input['telefono'] ?? $input['phone'] ?? '')), 0, 30);
$necesidad = mb_substr(trim((string) ($input['necesidad_espacio'] ?? '')), 0, 120);
$plazo = mb_substr(trim((string) ($input['plazo_mudanza'] ?? '')), 0, 60);
$profile = mb_substr(trim((string) ($input['perfil'] ?? $input['profile'] ?? '')), 0, 80);
$reason = mb_substr(trim((string) ($input['motivo'] ?? $input['reason'] ?? '')), 0, 120);
$message = mb_substr(trim((string) ($input['mensaje'] ?? $input['message'] ?? '')), 0, 1500);
$consent = !empty($input['consentimiento']) || !empty($input['consent']);

$allowedTimelines = ['Menos de 3 meses', '3-6 meses', 'Más de 6 meses'];

if (mb_strlen($fullName) < 3 || mb_strlen($org) < 2) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Complete nombre y empresa/corredora.']);
    exit;
}
if (mb_strlen($cargo) < 2) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Indique su cargo.']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Correo electrónico corporativo inválido.']);
    exit;
}
if (!preg_match('/^[+\d\s()-]{8,25}$/', $phone)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Teléfono / WhatsApp inválido.']);
    exit;
}
if (mb_strlen($necesidad) < 1) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Indique los m² o N° de personas que necesitan.']);
    exit;
}
if (!in_array($plazo, $allowedTimelines, true)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Seleccione un plazo de mudanza válido.']);
    exit;
}
if (!$consent) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Debe autorizar el tratamiento de datos.']);
    exit;
}

$pdo = ad_pdo();
$tc = ad_tracking_config();
$oficina = trim((string) ($tc['oficina_id'] ?? 'burgos-80-1101')) ?: 'burgos-80-1101';
$propertyName = ad_get_setting('property_name', 'Burgos 80') . ' — ' . ad_get_setting('unit_label', '');

$leadUuid = ad_uuid_v4();
$nowIso = gmdate('c');
$estado = 'nuevo';

$utmSource = substr(trim((string) ($input['utm_source'] ?? '')), 0, 120);
$utmMedium = substr(trim((string) ($input['utm_medium'] ?? '')), 0, 120);
$utmCampaign = substr(trim((string) ($input['utm_campaign'] ?? '')), 0, 120);
$utmContent = substr(trim((string) ($input['utm_content'] ?? '')), 0, 120);
$utmTerm = substr(trim((string) ($input['utm_term'] ?? '')), 0, 120);
$gclid = substr(trim((string) ($input['gclid'] ?? '')), 0, 180);
$fbclid = substr(trim((string) ($input['fbclid'] ?? '')), 0, 180);
$liFatId = substr(trim((string) ($input['li_fat_id'] ?? '')), 0, 180);
$fbc = substr(trim((string) ($input['fbc'] ?? $input['_fbc'] ?? ($_COOKIE['_fbc'] ?? ''))), 0, 255);
$fbp = substr(trim((string) ($input['fbp'] ?? $input['_fbp'] ?? ($_COOKIE['_fbp'] ?? ''))), 0, 255);
$pageUrl = substr(trim((string) ($input['page_url'] ?? '')), 0, 500);
$referrer = substr(trim((string) ($input['referrer'] ?? $input['origin'] ?? 'Acceso directo')), 0, 500) ?: 'Acceso directo';

$adIds = array_filter([
    'gclid' => $gclid,
    'fbclid' => $fbclid,
    'li_fat_id' => $liFatId,
    '_fbc' => $fbc,
    '_fbp' => $fbp,
], static fn ($v) => $v !== '');

$stmt = $pdo->prepare(
    'INSERT INTO leads (
        lead_uuid, oficina, estado, property_name, full_name, organization, cargo,
        email, phone, necesidad_espacio, plazo_mudanza, profile, reason, message,
        origin, utm_source, utm_medium, utm_campaign, utm_content, utm_term,
        gclid, fbclid, li_fat_id, fbc, fbp, page_url, referrer, fecha_hora,
        ad_identifiers_json, webhook_status, webhook_attempts, webhook_last_response,
        crm_status, crm_attempts, crm_last_response, created_at, updated_at
    ) VALUES (
        :uuid, :oficina, :estado, :prop, :fn, :org, :cargo,
        :em, :ph, :nec, :plazo, :pr, :rs, :msg,
        :orig, :us, :um, :uc, :uco, :ut,
        :gclid, :fbclid, :lifat, :fbc, :fbp, :purl, :ref, :fh,
        :adjson, :wst, 0, :wresp,
        :cst, 0, :cresp, :ca, :ua
    )'
);

$stmt->execute([
    ':uuid' => $leadUuid,
    ':oficina' => $oficina,
    ':estado' => $estado,
    ':prop' => $propertyName,
    ':fn' => $fullName,
    ':org' => $org,
    ':cargo' => $cargo,
    ':em' => $email,
    ':ph' => $phone,
    ':nec' => $necesidad,
    ':plazo' => $plazo,
    ':pr' => $profile,
    ':rs' => $reason,
    ':msg' => $message,
    ':orig' => substr($referrer, 0, 250),
    ':us' => $utmSource,
    ':um' => $utmMedium,
    ':uc' => $utmCampaign,
    ':uco' => $utmContent,
    ':ut' => $utmTerm,
    ':gclid' => $gclid,
    ':fbclid' => $fbclid,
    ':lifat' => $liFatId,
    ':fbc' => $fbc,
    ':fbp' => $fbp,
    ':purl' => $pageUrl,
    ':ref' => $referrer,
    ':fh' => $nowIso,
    ':adjson' => json_encode($adIds, JSON_UNESCAPED_UNICODE),
    ':wst' => 'skipped',
    ':wresp' => '',
    ':cst' => 'pending',
    ':cresp' => '',
    ':ca' => $nowIso,
    ':ua' => $nowIso,
]);

$leadRowId = (int) $pdo->lastInsertId();

$webhookPayload = [
    'lead_id' => $leadUuid,
    'oficina' => $oficina,
    'estado' => $estado,
    'nombre' => $fullName,
    'email' => $email,
    'telefono' => $phone,
    'empresa' => $org,
    'cargo' => $cargo,
    'necesidad_espacio' => $necesidad,
    'plazo_mudanza' => $plazo,
    'perfil' => $profile,
    'motivo' => $reason,
    'mensaje' => $message,
    'consentimiento' => true,
    'utm_source' => $utmSource,
    'utm_medium' => $utmMedium,
    'utm_campaign' => $utmCampaign,
    'utm_content' => $utmContent,
    'utm_term' => $utmTerm,
    'gclid' => $gclid,
    'fbclid' => $fbclid,
    'li_fat_id' => $liFatId,
    'fbc' => $fbc,
    'fbp' => $fbp,
    'page_url' => $pageUrl,
    'referrer' => $referrer,
    'fecha_hora' => $nowIso,
];

$webhookResult = ad_dispatch_webhook_lead($webhookPayload, $leadUuid);
$crmResult = ad_dispatch_lead_to_crm($leadRowId);

echo json_encode([
    'ok' => true,
    'lead_id' => $leadUuid,
    'lead_uuid' => $leadUuid,
    'oficina' => $oficina,
    'estado' => $estado,
    'property' => $propertyName,
    'fecha_hora' => $nowIso,
    'submitted_at' => $nowIso,
    'webhook_status' => $webhookResult['status'],
    'crm_status' => $crmResult['status'],
]);
