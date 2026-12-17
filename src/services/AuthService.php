<?php
declare(strict_types=1);

class AuthService
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? (function_exists('getDbApi') ? getDbApi() : getDbConnection());
    }

    /**
     * F-01 & N-02: Login menggunakan username & password hash (password_verify) pada tabel users.
     */
    public function login(string $username, string $password): array
    {
        if (function_exists('ensureSessionStarted')) {
            ensureSessionStarted();
        } elseif (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $username = strtolower(trim($username));
        if ($username === '' || $password === '') {
            return $this->err('Username dan password wajib diisi.', 'VALIDATION_ERROR');
        }

        $sql = 'SELECT id_user, nama, username, email, password, role, status_akun
                FROM users
                WHERE username = :username
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        if (!is_array($user) || !password_verify($password, (string) $user['password'])) {
            return $this->err('Username atau password salah.', 'INVALID_CREDENTIALS');
        }

        if (($user['status_akun'] ?? '') !== 'aktif') {
            return $this->err('Akun tidak aktif. Hubungi Admin.', 'INACTIVE_ACCOUNT');
        }

        session_regenerate_id(true);

        $sessionUser = [
            'id_user'  => (int) $user['id_user'],
            'nama'     => (string) $user['nama'],
            'username' => (string) $user['username'],
            'peran'    => (string) $user['role'],
        ];

        // Kunci session standar untuk BaseService (PelangganService, LayananService, dll.)
        $_SESSION['id_user']  = $sessionUser['id_user'];
        $_SESSION['nama']     = $sessionUser['nama'];
        $_SESSION['username'] = $sessionUser['username'];
        $_SESSION['peran']    = $sessionUser['peran'];

        // Alias kompatibilitas jika file di public/ masih membaca $_SESSION['petugas']
        $_SESSION['petugas'] = $sessionUser;

        return $this->sukses('Login berhasil.', $sessionUser);
    }

    public function logout(): array
    {
        if (function_exists('ensureSessionStarted')) {
            ensureSessionStarted();
        } elseif (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'] ?: '/',
                    'domain'   => $params['domain'] ?: '',
                    'secure'   => (bool) $params['secure'],
                    'httponly' => (bool) $params['httponly'],
                    'samesite' => $params['samesite'] ?: 'Lax',
                ]
            );
        }

        session_destroy();

        return $this->sukses('Logout berhasil.', null);
    }

    public function getCurrentUser(): array
    {
        if (function_exists('ensureSessionStarted')) {
            ensureSessionStarted();
        } elseif (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['id_user'], $_SESSION['peran'])) {
            return $this->err('Belum ada sesi login aktif.', 'UNAUTHENTICATED');
        }

        $user = [
            'id_user'  => (int) $_SESSION['id_user'],
            'nama'     => (string) ($_SESSION['nama'] ?? ''),
            'username' => (string) ($_SESSION['username'] ?? ''),
            'peran'    => (string) $_SESSION['peran'],
        ];

        return $this->sukses('Data sesi pengguna aktif.', $user);
    }

    private function sukses(string $msg, mixed $data = null): array
    {
        return function_exists('resultOk')
            ? resultOk($msg, $data, 'OK')
            : ['ok' => true, 'code' => 'OK', 'message' => $msg, 'data' => $data];
    }

    private function err(string $msg, string $code): array
    {
        return function_exists('resultError')
            ? resultError($msg, $code)
            : ['ok' => false, 'code' => $code, 'message' => $msg, 'data' => null];
    }
}
