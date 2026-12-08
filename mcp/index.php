<?php
/**
 * Obra Norte — MCP Streamable HTTP mínimo (tools/list + tools/call).
 * Endpoint: /mcp
 */
declare(strict_types=1);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept, Mcp-Session-Id, MCP-Protocol-Version');
header('Access-Control-Expose-Headers: Mcp-Session-Id');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$SERVICES = [
    'construccion-casas' => 'Construcción de casas',
    'ampliaciones-casas' => 'Ampliación de casas',
    'reparacion-techos' => 'Reparación de techos',
    'remodelaciones' => 'Remodelaciones',
    'quinchos-terrazas' => 'Quinchos y terrazas',
    'radieres-cierres' => 'Radieres y cierres',
    'estructuras-metalicas' => 'Estructuras metálicas',
    'cobertura-la-serena-coquimbo' => 'La Serena / Coquimbo',
    'cobertura-ovalle' => 'Ovalle / Limarí',
    'cobertura-copiapo' => 'Copiapó / Tierra Amarilla',
    'cobertura-vallenar-caldera' => 'Vallenar / Caldera / Huasco',
    'otro' => 'Otro / consultar',
];

function json_out(array $payload, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function rpc_result($id, $result): array
{
    return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
}

function rpc_error($id, int $code, string $message): array
{
    return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]];
}

function tool_list(): array
{
    global $SERVICES;
    $serviceEnum = array_keys($SERVICES);
    return [
        'tools' => [
            [
                'name' => 'listar_servicios',
                'description' => 'Lista servicios y hubs de cobertura de Obra Norte con slugs válidos para solicitar_presupuesto.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => new stdClass(),
                    'additionalProperties' => false,
                ],
            ],
            [
                'name' => 'solicitar_presupuesto',
                'description' => 'Envía una solicitud de presupuesto referencial a contacto@obranorte.cl.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'nombre' => ['type' => 'string', 'description' => 'Nombre del solicitante'],
                        'contacto' => ['type' => 'string', 'description' => 'Teléfono o correo'],
                        'servicio' => [
                            'type' => 'string',
                            'description' => 'Slug de servicio o cobertura',
                            'enum' => $serviceEnum,
                        ],
                        'detalles' => [
                            'type' => 'string',
                            'description' => 'Detalles / m² aproximados (opcional)',
                        ],
                    ],
                    'required' => ['nombre', 'contacto', 'servicio'],
                    'additionalProperties' => false,
                ],
            ],
        ],
    ];
}

function call_contacto(array $args): array
{
    $payload = [
        'nombre' => isset($args['nombre']) ? (string) $args['nombre'] : '',
        'contacto' => isset($args['contacto']) ? (string) $args['contacto'] : '',
        'servicio' => isset($args['servicio']) ? (string) $args['servicio'] : '',
        'detalles' => isset($args['detalles']) ? (string) $args['detalles'] : '',
        'empresa_web' => '',
    ];

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $url = $scheme . '://' . $host . '/contacto.php';

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
    ]);
    $body = curl_exec($ch);
    $errno = curl_errno($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($errno || $body === false) {
        return [
            'content' => [['type' => 'text', 'text' => 'No se pudo contactar el formulario interno.']],
            'isError' => true,
        ];
    }

    $data = json_decode($body, true);
    $ok = $status >= 200 && $status < 300 && is_array($data) && !empty($data['ok']);
    $msg = is_array($data) && isset($data['message'])
        ? (string) $data['message']
        : ($ok ? 'Solicitud enviada.' : 'No se pudo enviar la solicitud.');

    return [
        'content' => [['type' => 'text', 'text' => $msg]],
        'isError' => !$ok,
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    json_out([
        'name' => 'obranorte',
        'version' => '1.0.0',
        'description' => 'MCP Obra Norte — presupuesto y listado de servicios',
        'transport' => 'streamable-http',
        'capabilities' => ['tools' => new stdClass()],
    ]);
}

$raw = file_get_contents('php://input');
$msg = json_decode($raw ?: '', true);
if (!is_array($msg)) {
    json_out(rpc_error(null, -32700, 'Parse error'), 400);
}

$id = $msg['id'] ?? null;
$method = isset($msg['method']) ? (string) $msg['method'] : '';
$params = isset($msg['params']) && is_array($msg['params']) ? $msg['params'] : [];

if ($method === 'initialize') {
    json_out(rpc_result($id, [
        'protocolVersion' => '2025-03-26',
        'capabilities' => ['tools' => new stdClass()],
        'serverInfo' => ['name' => 'obranorte', 'version' => '1.0.0'],
    ]));
}

if ($method === 'notifications/initialized' || $method === 'ping') {
    if ($id === null) {
        http_response_code(202);
        exit;
    }
    json_out(rpc_result($id, new stdClass()));
}

if ($method === 'tools/list') {
    json_out(rpc_result($id, tool_list()));
}

if ($method === 'tools/call') {
    $name = isset($params['name']) ? (string) $params['name'] : '';
    $args = isset($params['arguments']) && is_array($params['arguments']) ? $params['arguments'] : [];

    if ($name === 'listar_servicios') {
        global $SERVICES;
        $lines = [];
        foreach ($SERVICES as $slug => $label) {
            $lines[] = $slug . ' — ' . $label;
        }
        json_out(rpc_result($id, [
            'content' => [['type' => 'text', 'text' => implode("\n", $lines)]],
        ]));
    }

    if ($name === 'solicitar_presupuesto') {
        json_out(rpc_result($id, call_contacto($args)));
    }

    json_out(rpc_result($id, [
        'content' => [['type' => 'text', 'text' => 'Herramienta desconocida: ' . $name]],
        'isError' => true,
    ]));
}

json_out(rpc_error($id, -32601, 'Method not found: ' . $method), 404);
