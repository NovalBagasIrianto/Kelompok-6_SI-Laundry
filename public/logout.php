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
    $authService = new AuthService();
    $result = $authService->logout();
    sendJsonResponse($result, 200);
} catch (Throwable $e) {
    sendJsonResponse(
        resultError('Terjadi kesalahan pada server.', 'SERVER_ERROR'),
        500
    );
}
