<?php
/**
 * Obra Norte — receptor de leads (POST JSON / form-urlencoded)
 * Sin dependencias. Respuesta JSON + códigos HTTP.
 */

declare(strict_types=1);

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

const TO_EMAIL = 'contacto@obranorte.cl';
const FROM_EMAIL = 'noreply@obranorte.cl';
const FROM_NAME = 'Obra Norte Web';
const MAX_NOMBRE = 120;
const MAX_CONTACTO = 180;
const MAX_DETALLES = 1000;

const SERVICIOS_WHITELIST = [
    'construccion-casas',
    'ampliaciones-casas',
    'reparacion-techos',
    'remodelaciones',
    'quinchos-terrazas',
    'radieres-cierres',
    'estructuras-metalicas',
    'obra-gruesa',
    'estructura-metalcom',
    'terminaciones',
    'cobertura-la-serena-coquimbo',
    'cobertura-ovalle',
    'cobertura-copiapo',
    'cobertura-vallenar-caldera',
    'otro',
];

/**
 * @param array<string, mixed> $payload
 * @param int $code
 */
function json_response(array $payload, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function client_method(): string
{
    return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
}

/**
 * @return array<string, mixed>
 */
function read_input(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

    if (str_contains($contentType, 'application/json')) {
        $raw = file_get_contents('php://input');
        if ($raw === false || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    return [
        'nombre' => $_POST['nombre'] ?? '',
        'contacto' => $_POST['contacto'] ?? '',
        'servicio' => $_POST['servicio'] ?? '',
        'detalles' => $_POST['detalles'] ?? '',
        'empresa_web' => $_POST['empresa_web'] ?? '',
    ];
}

function str_len(string $text): int
{
    if (function_exists('mb_strlen')) {
        return (int) mb_strlen($text, 'UTF-8');
    }
    return strlen($text);
}

function str_cut(string $text, int $max): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $max, 'UTF-8');
    }
    return substr($text, 0, $max);
}

function clean_text(mixed $value, int $max): string
{
    if (!is_string($value) && !is_numeric($value)) {
        return '';
    }
    $text = trim((string) $value);
    $text = str_replace(["\r", "\n", "\0"], ' ', $text);
    $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
    return str_cut($text, $max);
}

function is_valid_email(string $email): bool
{
    if ($email === '' || strlen($email) > 180) {
        return false;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    // Bloqueo básico de inyección de cabeceras
    return !preg_match('/[\r\n]/', $email);
}

function is_valid_phone(string $phone): bool
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    $len = strlen($digits);
    return $len >= 8 && $len <= 15;
}

function safe_header_value(string $value): string
{
    return str_replace(["\r", "\n", "%0a", "%0d", "%0A", "%0D"], '', $value);
}

if (client_method() !== 'POST') {
    header('Allow: POST');
    json_response([
        'ok' => false,
        'message' => 'Método no permitido. Use POST.',
    ], 405);
}

$input = read_input();

// Honeypot: éxito silencioso para bots
$honeypot = clean_text($input['empresa_web'] ?? '', 80);
if ($honeypot !== '') {
    json_response([
        'ok' => true,
        'message' => 'Solicitud enviada. Te contactaremos pronto.',
    ], 200);
}

$nombre = clean_text($input['nombre'] ?? '', MAX_NOMBRE);
$contacto = clean_text($input['contacto'] ?? '', MAX_CONTACTO);
$servicio = clean_text($input['servicio'] ?? '', 80);
$detalles = clean_text($input['detalles'] ?? '', MAX_DETALLES);

if ($nombre === '' || str_len($nombre) < 2) {
    json_response([
        'ok' => false,
        'message' => 'Ingresa un nombre válido (2 a 120 caracteres).',
    ], 422);
}

$emailOk = is_valid_email($contacto);
$phoneOk = is_valid_phone($contacto);

if (!$emailOk && !$phoneOk) {
    json_response([
        'ok' => false,
        'message' => 'Ingresa un teléfono o correo electrónico válido.',
    ], 422);
}

if ($servicio === '' || !in_array($servicio, SERVICIOS_WHITELIST, true)) {
    json_response([
        'ok' => false,
        'message' => 'Selecciona un servicio o comuna válido.',
    ], 422);
}

$labels = [
    'construccion-casas' => 'Construcción de casas',
    'ampliaciones-casas' => 'Ampliación de casas',
    'reparacion-techos' => 'Reparación de techos',
    'remodelaciones' => 'Remodelaciones',
    'quinchos-terrazas' => 'Quinchos y terrazas',
    'radieres-cierres' => 'Radieres y cierres',
    'estructuras-metalicas' => 'Estructuras metálicas',
    'obra-gruesa' => 'Obra gruesa',
    'estructura-metalcom' => 'Estructura Metalcom',
    'terminaciones' => 'Terminaciones',
    'cobertura-la-serena-coquimbo' => 'Cobertura — La Serena / Coquimbo',
    'cobertura-ovalle' => 'Cobertura — Ovalle / Limarí',
    'cobertura-copiapo' => 'Cobertura — Copiapó / Tierra Amarilla',
    'cobertura-vallenar-caldera' => 'Cobertura — Vallenar / Caldera / Huasco',
    'otro' => 'Otro / consultar',
];

$servicioLabel = $labels[$servicio] ?? $servicio;
$ip = clean_text($_SERVER['REMOTE_ADDR'] ?? 'desconocida', 64);
$ua = clean_text($_SERVER['HTTP_USER_AGENT'] ?? 'desconocido', 240);
$now = gmdate('Y-m-d H:i:s') . ' UTC';

$subject = 'Nueva solicitud de presupuesto — Obra Norte';
$bodyLines = [
    'Nueva solicitud desde obranorte.cl',
    '----------------------------------',
    'Nombre: ' . $nombre,
    'Contacto: ' . $contacto,
    'Tipo de contacto: ' . ($emailOk ? 'Correo' : 'Teléfono'),
    'Servicio / Comuna: ' . $servicioLabel . ' (' . $servicio . ')',
    'Detalles / m²: ' . ($detalles !== '' ? $detalles : '(sin detalle)'),
    '----------------------------------',
    'Fecha: ' . $now,
    'IP: ' . $ip,
    'UA: ' . $ua,
];
$body = implode("\n", $bodyLines);

$fromNameSafe = safe_header_value(FROM_NAME);
$fromEmailSafe = safe_header_value(FROM_EMAIL);
$toSafe = safe_header_value(TO_EMAIL);

$headers = [
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
    'From: ' . $fromNameSafe . ' <' . $fromEmailSafe . '>',
    'X-Mailer: ObraNorte-ContactForm',
];

if ($emailOk) {
    $headers[] = 'Reply-To: ' . safe_header_value($contacto);
}

$encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
$headersString = implode("\r\n", $headers);

$sent = @mail($toSafe, $encodedSubject, $body, $headersString);

if (!$sent) {
    json_response([
        'ok' => false,
        'message' => 'No se pudo enviar el mensaje en este momento. Intenta más tarde o escribe a contacto@obranorte.cl.',
    ], 500);
}

json_response([
    'ok' => true,
    'message' => 'Solicitud enviada. Te contactaremos a la brevedad.',
], 200);
