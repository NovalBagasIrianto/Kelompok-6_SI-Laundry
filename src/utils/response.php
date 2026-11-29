<?php
declare(strict_types=1);

function resultOk(string $message = 'Berhasil', mixed $data = null, string $code = 'OK'): array
{
    return [
        'ok'      => true,
        'code'    => $code,
        'message' => $message,
        'data'    => $data,
    ];
}

function resultError(string $message, string $code = 'ERROR', mixed $data = null): array
{
    return [
        'ok'      => false,
        'code'    => $code,
        'message' => $message,
        'data'    => $data,
    ];
}

function sendJsonResponse(array $result, int $httpStatus = 200): never
{
    http_response_code($httpStatus);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
    exit;
}

function getJsonInput(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return $_POST;
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $_POST;
}
