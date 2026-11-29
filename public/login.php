<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(
        resultError('Metode tidak diizinkan. Gunakan POST.', 'METHOD_NOT_ALLOWED'),
        405
    );
}

try {
    $input = getJsonInput();
    $username = isset($input['username']) ? (string) $input['username'] : '';
    $password = isset($input['password']) ? (string) $input['password'] : '';

    $authService = new AuthService();
    $result = $authService->login($username, $password);

    if ($result['ok']) {
        sendJsonResponse($result, 200);
    }

    $statusMap = [
        'VALIDATION_ERROR'    => 400,
        'INVALID_CREDENTIALS' => 401,
        'INACTIVE_ACCOUNT'    => 403,
    ];
    $httpStatus = $statusMap[$result['code']] ?? 400;
    sendJsonResponse($result, $httpStatus);
} catch (Throwable $e) {
    sendJsonResponse(
        resultError('Terjadi kesalahan pada server.', 'SERVER_ERROR'),
        500
    );
}
