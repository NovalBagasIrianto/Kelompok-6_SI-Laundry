<?php
declare(strict_types=1);

function ensureSessionStarted(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function getAuthenticatedUser(): ?array
{
    ensureSessionStarted();
    $user = $_SESSION['petugas'] ?? null;
    return is_array($user) ? $user : null;
}

/**
 * N-03: Wajib login sebelum mengakses fitur operasional.
 */
function requireLogin(bool $asJson = true): array
{
    $user = getAuthenticatedUser();
    if ($user === null) {
        if ($asJson) {
            sendJsonResponse(
                resultError('Silakan login terlebih dahulu.', 'UNAUTHENTICATED'),
                401
            );
        }
        header('Location: /login.php');
        exit;
    }

    return $user;
}

/**
 * Cek peran sesuai enum peran_petugas ('Admin' | 'Kasir'), mis. B-05 & B-06.
 */
function requireRole(array $allowedRoles, bool $asJson = true): array
{
    $user = requireLogin($asJson);
    $peran = (string) ($user['peran'] ?? '');

    if (!in_array($peran, $allowedRoles, true)) {
        if ($asJson) {
            sendJsonResponse(
                resultError('Anda tidak memiliki hak akses untuk tindakan ini.', 'FORBIDDEN'),
                403
            );
        }
        http_response_code(403);
        echo '403 Forbidden - Akses ditolak.';
        exit;
    }

    return $user;
}
