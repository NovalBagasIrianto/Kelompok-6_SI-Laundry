<?php
declare(strict_types=1);

class AuthService
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? getDbConnection();
    }

    /**
     * F-01 & N-02: Login menggunakan username & password hash (password_verify).
     */
    public function login(string $username, string $password): array
    {
        ensureSessionStarted();

        $username = trim($username);
        if ($username === '' || $password === '') {
            return resultError('Username dan password wajib diisi.', 'VALIDATION_ERROR');
        }

        $sql = 'SELECT id_petugas, nama_petugas, username, password, peran, status_aktif
                FROM PETUGAS
                WHERE username = :username
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['username' => $username]);
        $petugas = $stmt->fetch();

        if (!is_array($petugas) || !password_verify($password, (string) $petugas['password'])) {
            return resultError('Username atau password salah.', 'INVALID_CREDENTIALS');
        }

        if ((int) ($petugas['status_aktif'] ?? 0) !== 1) {
            return resultError('Akun petugas tidak aktif. Hubungi Admin.', 'INACTIVE_ACCOUNT');
        }

        session_regenerate_id(true);

        $sessionUser = [
            'id_petugas'   => (int) $petugas['id_petugas'],
            'nama_petugas' => (string) $petugas['nama_petugas'],
            'username'     => (string) $petugas['username'],
            'peran'        => (string) $petugas['peran'],
        ];

        $_SESSION['petugas'] = $sessionUser;

        return resultOk('Login berhasil.', $sessionUser, 'OK');
    }

    public function logout(): array
    {
        ensureSessionStarted();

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

        return resultOk('Logout berhasil.', null, 'OK');
    }

    public function getCurrentUser(): array
    {
        $user = getAuthenticatedUser();
        if ($user === null) {
            return resultError('Belum ada sesi login aktif.', 'UNAUTHENTICATED');
        }

        return resultOk('Data sesi petugas aktif.', $user, 'OK');
    }
}
