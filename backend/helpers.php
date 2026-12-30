<?php

declare(strict_types=1);

// format respon
function success($data = null, $message = "OK", $status = 200)
{
    sendJson(['success' => true, 'message' => $message, 'data' => $data], $status);
}
function fail($message, $status = 400, $errors = [])
{
    $body = ['success' => false, 'message' => $message];
    $body['errors'] = $errors ? $errors : null;
    sendJson($body, $status);
}


function sendJson($body, $status)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function readJson(): array
{
    $raw = trim((string) file_get_contents('php://input'));
    if ($raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        fail('Body request harus berupa JSON yang valid.', 400);
    }
    return $data;
}

//cors
function applyCors($origin)
{
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

function requestPath(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');

    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }

    return '/' . trim($path, '/');
}
// function requestPath(): string
// {
//     return '/' . trim(str_replace(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '', parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)), '/');
// }

//req/query parameter
function queryParam(string $key): ?string
{
    $value = $_GET[$key] ?? null;
    return is_string($value) && trim($value) !== '' ? trim($value) : null;
}
