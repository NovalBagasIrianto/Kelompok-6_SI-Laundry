<?php
/**
 * F-04 + B-05: layanan dan tarif (DFD 2.0 Kelola Layanan & Tarif).
 * Layanan = jenis (Cuci Reguler, Express, ...). Tarif = harga per satuan di bawah layanan ("Cuci kiloan - Rp 7.000/kg").
 * Mengubah hanya Admin; membaca Admin, Kasir, Pelanggan, Pemilik (selain Admin hanya layanan aktif).
 */
class LayananService extends BaseService
{
    private const BACA = ['Admin', 'Kasir', 'Pelanggan', 'Pemilik'];

    private function validasiLayanan(array $in, bool $lengkap): ?array
    {
        if ($lengkap && trim((string) ($in['nama_layanan'] ?? '')) === '') {
            return $this->gagal('VALIDASI_GAGAL', 'Nama layanan wajib diisi');
        }
        if (isset($in['nama_layanan']) && mb_strlen(trim((string) $in['nama_layanan'])) > 100) {
            return $this->gagal('VALIDASI_GAGAL', 'Nama layanan maksimal 100 karakter');
        }
        if (isset($in['status_aktif']) && !in_array((int) $in['status_aktif'], [0, 1], true)) {
            return $this->gagal('VALIDASI_GAGAL', 'status_aktif harus 1 atau 0');
        }
        return null;
    }

    private function validasiTarif(array $in, bool $lengkap): ?array
    {
        if ($lengkap) {
            foreach (['id_layanan', 'nama_tarif', 'harga', 'satuan'] as $k) {
                if (!isset($in[$k]) || trim((string) $in[$k]) === '') {
                    return $this->gagal('VALIDASI_GAGAL', "Field $k wajib diisi");
                }
            }
        }
        if (isset($in['nama_tarif']) && mb_strlen(trim((string) $in['nama_tarif'])) > 100) {
            return $this->gagal('VALIDASI_GAGAL', 'Nama tarif maksimal 100 karakter');
        }
        if (isset($in['satuan']) && (trim((string) $in['satuan']) === '' || mb_strlen(trim((string) $in['satuan'])) > 30)) {
            return $this->gagal('VALIDASI_GAGAL', 'Satuan wajib diisi (maksimal 30 karakter)');
        }
        if (isset($in['harga']) && (!is_numeric($in['harga']) || $in['harga'] <= 0 || $in['harga'] > 9999999999)) {
            return $this->gagal('VALIDASI_GAGAL', 'Harga harus lebih dari 0');
        }
        if (isset($in['estimasi_hari']) && !ctype_digit((string) $in['estimasi_hari'])) {
            return $this->gagal('VALIDASI_GAGAL', 'Estimasi hari harus angka bulat');
        }
        return null;
    }

    private function ada(string $tabel, string $kolom, int $id): bool
    {
        $st = $this->db->prepare("SELECT 1 FROM $tabel WHERE $kolom = ?");
        $st->execute([$id]);
        return (bool) $st->fetch();
    }

    // ------------------------------------------------------------ layanan
    /** Daftar layanan beserta tarif-tarifnya. */
    public function listLayanan(bool $hanyaAktif = false): array
    {
        if ($err = $this->cekAkses(self::BACA, 'Tidak boleh melihat data layanan')) {
            return $err;
        }
        if ($this->peran() !== 'Admin') {
            $hanyaAktif = true;
        }
        $sql = 'SELECT id_layanan, nama_layanan, deskripsi, status_aktif FROM layanan';
        if ($hanyaAktif) {
            $sql .= ' WHERE status_aktif = 1';
        }
        $rows = $this->db->query($sql . ' ORDER BY id_layanan')->fetchAll();
        $tarif = $this->listTarif($hanyaAktif);
        $per = [];
        foreach ($tarif['data'] as $t) {
            $per[$t['id_layanan']][] = $t;
        }
        foreach ($rows as &$r) {
            $r['id_layanan'] = (int) $r['id_layanan'];
            $r['status_aktif'] = (int) $r['status_aktif'];
            $r['tarif'] = $per[$r['id_layanan']] ?? [];
        }
        return $this->ok('Daftar layanan', $rows);
    }

    public function createLayanan(array $in): array
    {
        if ($err = $this->cekAkses(['Admin'], 'Hanya Admin yang boleh menambah layanan')) {
            return $err;
        }
        if ($err = $this->validasiLayanan($in, true)) {
            return $err;
        }
        $this->db->prepare('INSERT INTO layanan (nama_layanan, deskripsi, status_aktif) VALUES (?, ?, 1)')->execute([
            trim($in['nama_layanan']), trim((string) ($in['deskripsi'] ?? '')) ?: null,
        ]);
        return $this->ok('Layanan ditambahkan', ['id_layanan' => (int) $this->db->lastInsertId()]);
    }

    /** Termasuk aktif/nonaktif lewat status_aktif (1/0). */
    public function updateLayanan(int $id, array $in): array
    {
        if ($err = $this->cekAkses(['Admin'], 'Hanya Admin yang boleh mengubah layanan')) {
            return $err;
        }
        if ($err = $this->validasiLayanan($in, false)) {
            return $err;
        }
        if (!$this->ada('layanan', 'id_layanan', $id)) {
            return $this->gagal('TIDAK_DITEMUKAN', 'Layanan tidak ditemukan');
        }
        $set = [];
        $par = [];
        foreach (['nama_layanan', 'deskripsi', 'status_aktif'] as $k) {
            if (array_key_exists($k, $in)) {
                $set[] = "$k = ?";
                $par[] = is_string($in[$k]) ? (trim($in[$k]) === '' && $k === 'deskripsi' ? null : trim($in[$k])) : $in[$k];
            }
        }
        if (!$set) {
            return $this->gagal('VALIDASI_GAGAL', 'Tidak ada data yang diubah');
        }
        $par[] = $id;
        $this->db->prepare('UPDATE layanan SET ' . implode(', ', $set) . ' WHERE id_layanan = ?')->execute($par);
        return $this->ok('Layanan diperbarui', ['id_layanan' => $id]);
    }

    // ------------------------------------------------------------ tarif
    /** Daftar datar semua tarif ("Cuci kiloan - Rp 7.000/kg"): dipakai dropdown pilih layanan. */
    public function listTarif(bool $hanyaAktif = false, ?int $idLayanan = null): array
    {
        if ($err = $this->cekAkses(self::BACA, 'Tidak boleh melihat data tarif')) {
            return $err;
        }
        if ($this->peran() !== 'Admin') {
            $hanyaAktif = true;
        }
        $sql = 'SELECT t.id_tarif, t.id_layanan, l.nama_layanan, t.nama_tarif, t.harga, t.satuan, t.estimasi_hari, l.status_aktif AS layanan_aktif
                FROM tarif t JOIN layanan l ON l.id_layanan = t.id_layanan WHERE 1 = 1';
        $par = [];
        if ($hanyaAktif) {
            $sql .= ' AND l.status_aktif = 1';
        }
        if ($idLayanan !== null) {
            $sql .= ' AND t.id_layanan = ?';
            $par[] = $idLayanan;
        }
        $st = $this->db->prepare($sql . ' ORDER BY t.id_tarif');
        $st->execute($par);
        $rows = $st->fetchAll();
        foreach ($rows as &$r) {
            $r['id_tarif'] = (int) $r['id_tarif'];
            $r['id_layanan'] = (int) $r['id_layanan'];
            $r['harga'] = (float) $r['harga'];
            $r['estimasi_hari'] = (int) $r['estimasi_hari'];
            $r['layanan_aktif'] = (int) $r['layanan_aktif'];
        }
        return $this->ok('Daftar tarif', $rows);
    }

    public function createTarif(array $in): array
    {
        if ($err = $this->cekAkses(['Admin'], 'Hanya Admin yang boleh menambah tarif')) {
            return $err;
        }
        if ($err = $this->validasiTarif($in, true)) {
            return $err;
        }
        if (!$this->ada('layanan', 'id_layanan', (int) $in['id_layanan'])) {
            return $this->gagal('TIDAK_DITEMUKAN', 'Layanan tidak ditemukan');
        }
        $this->db->prepare('INSERT INTO tarif (id_layanan, nama_tarif, harga, satuan, estimasi_hari) VALUES (?, ?, ?, ?, ?)')->execute([
            (int) $in['id_layanan'], trim($in['nama_tarif']), $in['harga'], trim($in['satuan']), (int) ($in['estimasi_hari'] ?? 0),
        ]);
        return $this->ok('Tarif ditambahkan', ['id_tarif' => (int) $this->db->lastInsertId()]);
    }

    public function updateTarif(int $id, array $in): array
    {
        if ($err = $this->cekAkses(['Admin'], 'Hanya Admin yang boleh mengubah tarif')) {
            return $err;
        }
        if ($err = $this->validasiTarif($in, false)) {
            return $err;
        }
        if (!$this->ada('tarif', 'id_tarif', $id)) {
            return $this->gagal('TIDAK_DITEMUKAN', 'Tarif tidak ditemukan');
        }
        if (isset($in['id_layanan']) && !$this->ada('layanan', 'id_layanan', (int) $in['id_layanan'])) {
            return $this->gagal('TIDAK_DITEMUKAN', 'Layanan tidak ditemukan');
        }
        $set = [];
        $par = [];
        foreach (['id_layanan', 'nama_tarif', 'harga', 'satuan', 'estimasi_hari'] as $k) {
            if (array_key_exists($k, $in)) {
                $set[] = "$k = ?";
                $par[] = is_string($in[$k]) ? trim($in[$k]) : $in[$k];
            }
        }
        if (!$set) {
            return $this->gagal('VALIDASI_GAGAL', 'Tidak ada data yang diubah');
        }
        $par[] = $id;
        $this->db->prepare('UPDATE tarif SET ' . implode(', ', $set) . ' WHERE id_tarif = ?')->execute($par);
        return $this->ok('Tarif diperbarui', ['id_tarif' => $id]);
    }

    /** Admin > tab Harga. Pesanan lama tidak terpengaruh (harga disalin ke detail_pesanan). */
    public function ubahHarga(int $idTarif, $harga): array
    {
        return $this->updateTarif($idTarif, ['harga' => $harga]);
    }

    /** Hanya tarif yang belum pernah dipakai pesanan. Selain itu: nonaktifkan layanannya. */
    public function hapusTarif(int $id): array
    {
        if ($err = $this->cekAkses(['Admin'], 'Hanya Admin yang boleh menghapus tarif')) {
            return $err;
        }
        if (!$this->ada('tarif', 'id_tarif', $id)) {
            return $this->gagal('TIDAK_DITEMUKAN', 'Tarif tidak ditemukan');
        }
        if ($this->ada('detail_pesanan', 'id_tarif', $id)) {
            return $this->gagal('TARIF_DIPAKAI', 'Tarif sudah dipakai pesanan. Ubah harganya atau nonaktifkan layanannya');
        }
        $this->db->prepare('DELETE FROM tarif WHERE id_tarif = ?')->execute([$id]);
        return $this->ok('Tarif dihapus', ['id_tarif' => $id]);
    }
}