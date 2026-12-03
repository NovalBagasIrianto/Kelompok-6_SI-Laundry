<?php
class PelangganService
{
    public function __construct(private PDO $db) {}

    private function ok(string $msg, $data = null): array
    {
        return ['ok' => true, 'code' => 'OK', 'message' => $msg, 'data' => $data];
    }

    private function gagal(string $code, string $msg): array
    {
        return ['ok' => false, 'code' => $code, 'message' => $msg, 'data' => null];
    }

    // N-03 + pembatasan peran. Kunci session ada di satu tempat ini.
    private function cekAkses(array $boleh, string $pesanTolak): ?array
    {
        $peran = $_SESSION['peran'] ?? '';
        if ($peran === '') {
            return $this->gagal('BELUM_LOGIN', 'Silakan login terlebih dahulu');
        }
        if (!in_array($peran, $boleh, true)) {
            return $this->gagal('AKSES_DITOLAK', $pesanTolak);
        }
        return null;
    }

    private function validasi(array $in, bool $wajibNama): ?array
    {
        if ($wajibNama || array_key_exists('nama_pelanggan', $in)) {
            if (trim($in['nama_pelanggan'] ?? '') === '') {
                return $this->gagal('VALIDASI_GAGAL', 'Nama pelanggan wajib diisi');
            }
        }
        $hp = trim($in['no_hp'] ?? '');
        if ($hp !== '' && !preg_match('/^[0-9+\-\s]{8,15}$/', $hp)) {
            return $this->gagal('VALIDASI_GAGAL', 'Format no HP tidak valid');
        }
        return null;
    }

    // DFD 2.0: Admin dan Kasir boleh mencari
    public function listPelanggan(?string $keyword = null): array
    {
        if ($err = $this->cekAkses(['Admin', 'Kasir'], 'Tidak boleh melihat data pelanggan')) {
            return $err;
        }

        $sql = 'SELECT id_pelanggan, nama_pelanggan, no_hp, alamat FROM pelanggan';
        $par = [];

        if ($keyword !== null && trim($keyword) !== '') {
            $sql .= ' WHERE nama_pelanggan LIKE ? OR no_hp LIKE ?';
            $like = '%' . trim($keyword) . '%';
            $par  = [$like, $like];
        }

        $sql .= ' ORDER BY nama_pelanggan';
        $st = $this->db->prepare($sql);
        $st->execute($par);

        return $this->ok('Hasil pencarian pelanggan', $st->fetchAll());
    }

    // DFD 2.0: pencatatan dilakukan oleh Kasir (HP dan alamat opsional)
    public function createPelanggan(array $in): array
    {
        if ($err = $this->cekAkses(['Kasir'], 'Hanya Kasir yang boleh mencatat pelanggan')) {
            return $err;
        }
        if ($err = $this->validasi($in, true)) {
            return $err;
        }

        $st = $this->db->prepare(
            'INSERT INTO pelanggan (nama_pelanggan, no_hp, alamat) VALUES (?, ?, ?)'
        );
        $st->execute([
            trim($in['nama_pelanggan']),
            trim($in['no_hp'] ?? '') ?: null,
            trim($in['alamat'] ?? '') ?: null,
        ]);

        return $this->ok('Pelanggan ditambahkan', [
            'id_pelanggan' => (int) $this->db->lastInsertId(),
        ]);
    }

    // SRS F-03 (ubah). Tidak tergambar di DFD, dibatasi ke Kasir seperti pencatatan.
    public function updatePelanggan(int $id, array $in): array
    {
        if ($err = $this->cekAkses(['Kasir'], 'Hanya Kasir yang boleh mengubah data pelanggan')) {
            return $err;
        }
        if ($err = $this->validasi($in, false)) {
            return $err;
        }

        $cek = $this->db->prepare('SELECT 1 FROM pelanggan WHERE id_pelanggan = ?');
        $cek->execute([$id]);
        if (!$cek->fetch()) {
            return $this->gagal('TIDAK_DITEMUKAN', 'Pelanggan tidak ditemukan');
        }

        $set = [];
        $par = [];
        foreach (['nama_pelanggan', 'no_hp', 'alamat'] as $k) {
            if (array_key_exists($k, $in)) {
                $set[] = "$k = ?";
                $par[] = trim($in[$k]) === '' ? null : trim($in[$k]);
            }
        }

        if (!$set) {
            return $this->gagal('VALIDASI_GAGAL', 'Tidak ada data yang diubah');
        }

        $par[] = $id;
        $this->db
            ->prepare('UPDATE pelanggan SET ' . implode(', ', $set) . ' WHERE id_pelanggan = ?')
            ->execute($par);

        return $this->ok('Pelanggan diperbarui', ['id_pelanggan' => $id]);
    }
}