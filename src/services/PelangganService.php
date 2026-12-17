<?php
/**
 * F-03: data pelanggan = tabel users dengan role Pelanggan.
 * Pelanggan berakun (mendaftar sendiri) dan pelanggan tamu (dicatat Kasir, status_akun 'tamu').
 * Admin dan Kasir boleh mencari; Kasir yang mencatat dan mengubah (DFD).
 */
class PelangganService extends BaseService
{
    private function validasi(array $in, bool $wajibNama): ?array
    {
        if ($wajibNama || array_key_exists('nama', $in)) {
            $n = trim((string) ($in['nama'] ?? ''));
            if ($n === '' || mb_strlen($n) > 100) {
                return $this->gagal('VALIDASI_GAGAL', 'Nama pelanggan wajib diisi (maksimal 100 karakter)');
            }
        }
        $hp = trim((string) ($in['no_hp'] ?? ''));
        if ($hp !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/', $hp)) {
            return $this->gagal('VALIDASI_GAGAL', 'Format no HP tidak valid (8-20 karakter)');
        }
        return null;
    }

    // Terima kunci lama "nama_pelanggan" sebagai alias "nama"
    private function normal(array $in): array
    {
        if (!array_key_exists('nama', $in) && array_key_exists('nama_pelanggan', $in)) {
            $in['nama'] = $in['nama_pelanggan'];
        }
        return $in;
    }

    public function listPelanggan(?string $keyword = null): array
    {
        if ($err = $this->cekAkses(['Admin', 'Kasir'], 'Tidak boleh melihat data pelanggan')) {
            return $err;
        }
        $sql = "SELECT id_user AS id_pelanggan, nama, no_hp, alamat, (status_akun = 'aktif') AS punya_akun
                FROM users WHERE role = 'Pelanggan' AND status_akun <> 'nonaktif'";
        $par = [];
        if ($keyword !== null && trim($keyword) !== '') {
            $sql .= ' AND (nama LIKE ? OR no_hp LIKE ?)';
            $like = '%' . trim($keyword) . '%';
            $par = [$like, $like];
        }
        $st = $this->db->prepare($sql . ' ORDER BY nama');
        $st->execute($par);
        $rows = $st->fetchAll();
        foreach ($rows as &$r) {
            $r['id_pelanggan'] = (int) $r['id_pelanggan'];
            $r['punya_akun'] = (bool) $r['punya_akun'];
        }
        return $this->ok('Hasil pencarian pelanggan', $rows);
    }

    public function createPelanggan(array $in): array
    {
        if ($err = $this->cekAkses(['Kasir'], 'Hanya Kasir yang boleh mencatat pelanggan')) {
            return $err;
        }
        $in = $this->normal($in);
        if ($err = $this->validasi($in, true)) {
            return $err;
        }
        $id = $this->buatTamu(
            trim($in['nama']),
            trim((string) ($in['no_hp'] ?? '')) ?: null,
            trim((string) ($in['alamat'] ?? '')) ?: null
        );
        return $this->ok('Pelanggan ditambahkan', ['id_pelanggan' => $id]);
    }

    public function updatePelanggan(int $id, array $in): array
    {
        if ($err = $this->cekAkses(['Kasir'], 'Hanya Kasir yang boleh mengubah data pelanggan')) {
            return $err;
        }
        $in = $this->normal($in);
        if ($err = $this->validasi($in, false)) {
            return $err;
        }
        $cek = $this->db->prepare("SELECT 1 FROM users WHERE id_user = ? AND role = 'Pelanggan' AND status_akun <> 'nonaktif'");
        $cek->execute([$id]);
        if (!$cek->fetch()) {
            return $this->gagal('TIDAK_DITEMUKAN', 'Pelanggan tidak ditemukan');
        }
        $set = [];
        $par = [];
        foreach (['nama', 'no_hp', 'alamat'] as $k) {
            if (array_key_exists($k, $in)) {
                $set[] = "$k = ?";
                $par[] = trim((string) $in[$k]) === '' ? null : trim((string) $in[$k]);
            }
        }
        if (!$set) {
            return $this->gagal('VALIDASI_GAGAL', 'Tidak ada data yang diubah');
        }
        $par[] = $id;
        $this->db->prepare('UPDATE users SET ' . implode(', ', $set) . ' WHERE id_user = ?')->execute($par);
        return $this->ok('Pelanggan diperbarui', ['id_pelanggan' => $id]);
    }

    /** Form Kasir "Order baru": nama diketik bebas. Dicari dulu, dibuat sebagai pelanggan tamu bila belum ada. */
    public function cariAtauBuatPelanggan(string $nama): array
    {
        if ($err = $this->cekAkses(['Kasir'], 'Hanya Kasir yang boleh mencatat pelanggan')) {
            return $err;
        }
        $nama = trim($nama);
        if ($nama === '' || mb_strlen($nama) > 100) {
            return $this->gagal('VALIDASI_GAGAL', 'Nama pelanggan wajib diisi (maksimal 100 karakter)');
        }
        $st = $this->db->prepare(
            "SELECT id_user, nama FROM users WHERE role = 'Pelanggan' AND status_akun <> 'nonaktif' AND LOWER(nama) = LOWER(?) ORDER BY id_user LIMIT 1"
        );
        $st->execute([$nama]);
        $r = $st->fetch();
        if ($r) {
            return $this->ok('Pelanggan ditemukan', ['id_pelanggan' => (int) $r['id_user'], 'nama' => $r['nama'], 'baru' => false]);
        }
        return $this->ok('Pelanggan baru dicatat', ['id_pelanggan' => $this->buatTamu($nama), 'nama' => $nama, 'baru' => true]);
    }
}