<?php
class LayananService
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

    // N-03 + B-05. Kalau kunci session Raihan berbeda, ubah di sini saja.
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

    private function validasi(array $in, bool $lengkap): ?array
    {
        if ($lengkap) {
            foreach (['nama_layanan', 'jenis_hitung', 'harga', 'satuan'] as $k) {
                if (!isset($in[$k]) || trim((string) $in[$k]) === '') {
                    return $this->gagal('VALIDASI_GAGAL', "Field $k wajib diisi");
                }
            }
        }
        if (isset($in['jenis_hitung']) && !in_array($in['jenis_hitung'], ['Kiloan', 'Satuan'], true)) {
            return $this->gagal('VALIDASI_GAGAL', 'Jenis hitung harus Kiloan atau Satuan');
        }
        if (isset($in['harga']) && (!is_numeric($in['harga']) || $in['harga'] <= 0)) {
            return $this->gagal('VALIDASI_GAGAL', 'Harga harus lebih dari 0');
        }
        if (isset($in['estimasi_hari']) && !ctype_digit((string) $in['estimasi_hari'])) {
            return $this->gagal('VALIDASI_GAGAL', 'Estimasi hari harus angka bulat');
        }
        if (isset($in['status_aktif']) && !in_array((int) $in['status_aktif'], [0, 1], true)) {
            return $this->gagal('VALIDASI_GAGAL', 'status_aktif harus 1 atau 0');
        }
        return null;
    }

    // Admin (proses 3.0) dan Kasir (dibaca proses 4.3 saat membuat pesanan)
    public function listLayanan(bool $hanyaAktif = false): array
    {
        if ($err = $this->cekAkses(['Admin', 'Kasir'], 'Tidak boleh melihat data layanan')) {
            return $err;
        }

        $sql = 'SELECT id_layanan, nama_layanan, jenis_hitung, harga, satuan,
                       estimasi_hari, status_aktif
                FROM layanan';
        if ($hanyaAktif) {
            $sql .= ' WHERE status_aktif = 1';
        }
        $sql .= ' ORDER BY nama_layanan';

        return $this->ok('Daftar layanan', $this->db->query($sql)->fetchAll());
    }

    // B-05: Admin saja
    public function createLayanan(array $in): array
    {
        if ($err = $this->cekAkses(['Admin'], 'Hanya Admin yang boleh menambah layanan')) {
            return $err;
        }
        if ($err = $this->validasi($in, true)) {
            return $err;
        }

        $st = $this->db->prepare(
            'INSERT INTO layanan (nama_layanan, jenis_hitung, harga, satuan, estimasi_hari, status_aktif)
             VALUES (?, ?, ?, ?, ?, 1)'
        );
        $st->execute([
            trim($in['nama_layanan']),
            $in['jenis_hitung'],
            $in['harga'],
            trim($in['satuan']),
            (int) ($in['estimasi_hari'] ?? 0),
        ]);

        return $this->ok('Layanan ditambahkan', [
            'id_layanan' => (int) $this->db->lastInsertId(),
        ]);
    }

    // B-05: Admin saja. Aktif/nonaktif lewat status_aktif (1/0)
    public function updateLayanan(int $id, array $in): array
    {
        if ($err = $this->cekAkses(['Admin'], 'Hanya Admin yang boleh mengubah layanan')) {
            return $err;
        }
        if ($err = $this->validasi($in, false)) {
            return $err;
        }

        $cek = $this->db->prepare('SELECT 1 FROM layanan WHERE id_layanan = ?');
        $cek->execute([$id]);
        if (!$cek->fetch()) {
            return $this->gagal('TIDAK_DITEMUKAN', 'Layanan tidak ditemukan');
        }

        $set = [];
        $par = [];
        foreach (['nama_layanan', 'jenis_hitung', 'harga', 'satuan', 'estimasi_hari', 'status_aktif'] as $k) {
            if (array_key_exists($k, $in)) {
                $set[] = "$k = ?";
                $par[] = $in[$k];
            }
        }

        if (!$set) {
            return $this->gagal('VALIDASI_GAGAL', 'Tidak ada data yang diubah');
        }

        $par[] = $id;
        $this->db
            ->prepare('UPDATE layanan SET ' . implode(', ', $set) . ' WHERE id_layanan = ?')
            ->execute($par);

        return $this->ok('Layanan diperbarui', ['id_layanan' => $id]);
    }
}