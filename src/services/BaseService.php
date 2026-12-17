<?php
date_default_timezone_set('Asia/Jakarta');

abstract class BaseService
{
    public function __construct(protected PDO $db) {}

    // ---------- Format hasil standar: ok / code / message / data ----------
    protected function ok(string $msg, $data = null): array
    {
        return ['ok' => true, 'code' => 'OK', 'message' => $msg, 'data' => $data];
    }

    protected function gagal(string $code, string $msg): array
    {
        return ['ok' => false, 'code' => $code, 'message' => $msg, 'data' => null];
    }

    // ---------- Session. Kunci session ada di dua method ini saja ----------
    protected function peran(): string
    {
        return (string) ($_SESSION['peran'] ?? '');
    }

    protected function idUser(): ?int
    {
        return isset($_SESSION['id_user']) ? (int) $_SESSION['id_user'] : null;
    }

    // N-03 (wajib login) + pembatasan peran
    protected function cekAkses(array $boleh, string $pesanTolak = 'Anda tidak berhak melakukan aksi ini'): ?array
    {
        if ($this->peran() === '' || $this->idUser() === null) {
            return $this->gagal('BELUM_LOGIN', 'Silakan login terlebih dahulu');
        }
        if (!in_array($this->peran(), $boleh, true)) {
            return $this->gagal('AKSES_DITOLAK', $pesanTolak);
        }
        return null;
    }

    // ---------- Transaksi database (aman dipanggil bersarang) ----------
    protected function dalamTransaksi(callable $fn): array
    {
        $mulai = !$this->db->inTransaction();
        try {
            if ($mulai) {
                $this->db->beginTransaction();
            }
            $hasil = $fn();
            if ($mulai) {
                $hasil['ok'] ? $this->db->commit() : $this->db->rollBack();
            }
            return $hasil;
        } catch (Throwable $e) {
            if ($mulai && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[SI Laundry] ' . $e->getMessage());
            if (!$mulai) {
                throw $e;
            }
            return $this->gagal('DB_ERROR', 'Terjadi kesalahan pada basis data');
        }
    }

    // ---------- Akun ----------
    protected const PERAN = ['Pelanggan', 'Kasir', 'Kurir', 'Pemilik', 'Admin'];

    protected function buatAkun(string $nama, string $username, string $password, string $peran, ?string $email = null): array
    {
        $username = strtolower(trim($username));
        $nama = trim($nama);
        $email = $email === null || trim($email) === '' ? null : strtolower(trim($email));
        if (!in_array($peran, self::PERAN, true)) {
            return $this->gagal('VALIDASI_GAGAL', 'Peran tidak dikenal');
        }
        if (!preg_match('/^[a-z0-9]{3,30}$/', $username)) {
            return $this->gagal('VALIDASI_GAGAL', 'Username 3-30 karakter, hanya huruf kecil dan angka');
        }
        if (strlen($password) < 6 || strlen($password) > 72) {
            return $this->gagal('VALIDASI_GAGAL', 'Password 6-72 karakter');
        }
        if ($nama === '' || mb_strlen($nama) > 100) {
            return $this->gagal('VALIDASI_GAGAL', 'Nama wajib diisi (maksimal 100 karakter)');
        }
        if ($email !== null && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100)) {
            return $this->gagal('VALIDASI_GAGAL', 'Format email tidak valid');
        }
        $cek = $this->db->prepare('SELECT 1 FROM users WHERE username = ?');
        $cek->execute([$username]);
        if ($cek->fetch()) {
            return $this->gagal('USERNAME_SUDAH_ADA', 'Username sudah dipakai');
        }
        if ($email !== null) {
            $cek = $this->db->prepare('SELECT 1 FROM users WHERE email = ?');
            $cek->execute([$email]);
            if ($cek->fetch()) {
                return $this->gagal('EMAIL_SUDAH_ADA', 'Email sudah dipakai');
            }
        }

        $this->db->prepare(
            "INSERT INTO users (nama, username, email, password, role, status_akun) VALUES (?, ?, ?, ?, ?, 'aktif')"
        )->execute([$nama, $username, $email, password_hash($password, PASSWORD_DEFAULT), $peran]);

        return $this->ok('Akun dibuat', [
            'id_user' => (int) $this->db->lastInsertId(), 'username' => $username, 'peran' => $peran,
        ]);
    }

    /** Pelanggan walk-in tanpa akun login: baris users role Pelanggan, status_akun 'tamu'. */
    protected function buatTamu(string $nama, ?string $noHp = null, ?string $alamat = null): int
    {
        $this->db->prepare(
            "INSERT INTO users (nama, password, no_hp, alamat, role, status_akun) VALUES (?, ?, ?, ?, 'Pelanggan', 'tamu')"
        )->execute([$nama, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), $noHp, $alamat]);
        return (int) $this->db->lastInsertId();
    }

    // ---------- Pesanan: riwayat, notifikasi, perpindahan status ----------
    protected function ambilPesanan(int $id): ?array
    {
        $st = $this->db->prepare(
            "SELECT p.id_pesanan, p.kode_pesanan, p.id_pelanggan, p.status, p.status_pembayaran, p.total_harga,
                    (SELECT COUNT(*) FROM tugas_kurir k WHERE k.id_pesanan = p.id_pesanan AND k.jenis_tugas = 'Jemput') AS jemput_antar
             FROM pesanan p WHERE p.id_pesanan = ?"
        );
        $st->execute([$id]);
        $r = $st->fetch();
        return $r ?: null;
    }

    /** Pelanggan tamu (tanpa akun) tidak menerima notifikasi. */
    protected function catatNotifikasi(int $idUser, ?int $idPesanan, string $judul, string $pesan): void
    {
        $st = $this->db->prepare('SELECT status_akun FROM users WHERE id_user = ?');
        $st->execute([$idUser]);
        if ($st->fetchColumn() !== 'aktif') {
            return;
        }
        $this->db->prepare(
            'INSERT INTO notifikasi (id_user, id_pesanan, judul, pesan, waktu_kirim, status_baca) VALUES (?, ?, ?, ?, ?, 0)'
        )->execute([$idUser, $idPesanan, $judul, $pesan, date('Y-m-d H:i:s')]);
    }

    protected function catatRiwayat(int $idPesanan, ?string $sebelum, string $baru, ?int $idUser, ?string $ket = null): void
    {
        $this->db->prepare(
            'INSERT INTO riwayat_status (id_pesanan, id_user, status_sebelumnya, status_baru, waktu_perubahan, keterangan) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$idPesanan, $idUser, $sebelum, $baru, date('Y-m-d H:i:s'), $ket]);
    }

    /** Pindah status + riwayat + notifikasi + buat tugas Antar bila pesanan jemput-antar sudah Siap. */
    protected function pindahStatus(array $p, string $baru, ?int $idUser): void
    {
        $now = date('Y-m-d H:i:s');
        if ($baru === 'Selesai') {
            $this->db->prepare('UPDATE pesanan SET status = ?, tanggal_selesai = ? WHERE id_pesanan = ?')
                ->execute([$baru, $now, $p['id_pesanan']]);
        } else {
            $this->db->prepare('UPDATE pesanan SET status = ? WHERE id_pesanan = ?')->execute([$baru, $p['id_pesanan']]);
        }
        $this->catatRiwayat((int) $p['id_pesanan'], $p['status'], $baru, $idUser);

        $no = $p['kode_pesanan'];
        $notif = match ($baru) {
            'Terima'  => ['Cucian diterima', "Cucian #$no sudah dijemput dan diterima."],
            'Cuci'    => ['Status cucian', "Status cucian #$no: Dicuci."],
            'Setrika' => ['Status cucian', "Status cucian #$no: Disetrika."],
            'Siap'    => ['Cucian siap', (int) $p['jemput_antar'] > 0
                ? "Pesanan #$no sudah siap, kurir akan mengantar."
                : "Pesanan #$no sudah siap diambil."],
            'Antar'   => ['Cucian diantar', "Cucian #$no sedang diantar."],
            'Selesai' => ['Pesanan selesai', "Pesanan #$no selesai. Terima kasih!"],
            default   => null,
        };
        if ($notif !== null) {
            $this->catatNotifikasi((int) $p['id_pelanggan'], (int) $p['id_pesanan'], $notif[0], $notif[1]);
        }
        if ($baru === 'Siap' && (int) $p['jemput_antar'] > 0) {
            $al = $this->db->prepare("SELECT alamat_tujuan FROM tugas_kurir WHERE id_pesanan = ? AND jenis_tugas = 'Jemput' ORDER BY id_tugas LIMIT 1");
            $al->execute([$p['id_pesanan']]);
            $this->db->prepare(
                "INSERT INTO tugas_kurir (id_pesanan, jenis_tugas, alamat_tujuan, tanggal_tugas, status_tugas) VALUES (?, 'Antar', ?, ?, 'Menunggu')"
            )->execute([$p['id_pesanan'], (string) $al->fetchColumn(), $now]);
        }
    }
}