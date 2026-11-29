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

    // F-03: daftar + cari berdasarkan nama atau no HP
    public function listPelanggan(?string $keyword = null): array
    {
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

        return $this->ok('Daftar pelanggan', $st->fetchAll());
    }

    // F-03: tambah (HP dan alamat opsional)
    public function createPelanggan(array $in): array
    {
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

    // F-03: ubah
    public function updatePelanggan(int $id, array $in): array
    {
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