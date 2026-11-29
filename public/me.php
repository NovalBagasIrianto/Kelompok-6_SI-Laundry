<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJsonResponse(
        resultError('Metode tidak diizinkan. Gunakan GET.', 'METHOD_NOT_ALLOWED'),
        405
    );
}

try {
    $authService = new AuthService();
    $result = $authService->getCurrentUser();
    sendJsonResponse($result, $result['ok'] ? 200 : 401);
} catch (Throwable $e) {
    sendJsonResponse(
        resultError('Terjadi kesalahan pada server.', 'SERVER_ERROR'),
        500
    );
}
