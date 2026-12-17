<?php
/**
 * Pengujian bagian Prima: PelangganService (F-03) dan LayananService (F-04, B-05).
 * Berdiri sendiri: tidak butuh AuthService, peran diisi langsung ke $_SESSION.
 * Semua data uji dibatalkan (rollback) di akhir.
 */
$cli = PHP_SAPI === 'cli';
if (!$cli) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<div style="font-family:Consolas,monospace;font-size:14px;line-height:1.5">';
}
require_once __DIR__ . '/../src/config/database_api.php';
require_once __DIR__ . '/../src/services/BaseService.php';
require_once __DIR__ . '/../src/services/PelangganService.php';
require_once __DIR__ . '/../src/services/LayananService.php';

$db = getDbApi();
$db->beginTransaction();
$pelanggan = new PelangganService($db);
$layanan = new LayananService($db);

$LULUS = 0;
$GAGAL = 0;
function tulis(string $s, bool $tebal = false): void
{
    global $cli;
    echo $cli ? $s . "\n" : ($tebal ? '<b>' : '') . htmlspecialchars($s) . ($tebal ? '</b>' : '') . '<br>';
}
function judul(string $s): void
{
    global $cli;
    $cli ? tulis("\n== $s ==") : print('<h3 style="margin:16px 0 4px">' . htmlspecialchars($s) . '</h3>');
}
function catat(bool $lulus, string $teks): void
{
    global $LULUS, $GAGAL;
    $lulus ? $LULUS++ : $GAGAL++;
    tulis(($lulus ? '[LULUS] ' : '[GAGAL] ') . $teks, !$lulus);
}
function cek(string $nama, array $h, bool $harapOk, ?string $harapCode = null): void
{
    catat($h['ok'] === $harapOk && ($harapCode === null || $h['code'] === $harapCode), "$nama → {$h['code']}: {$h['message']}");
}
function tegas(string $nama, bool $kondisi): void
{
    catat($kondisi, $nama);
}
function ada(array $rows, callable $f): bool
{
    foreach ($rows as $r) {
        if ($f($r)) {
            return true;
        }
    }
    return false;
}
// Mengisi session seperti yang dilakukan AuthService saat login (id sesuai seed_v3.sql)
function sebagai(string $peran): void
{
    $id = ['Pelanggan' => 1, 'Kasir' => 3, 'Kurir' => 4, 'Pemilik' => 5, 'Admin' => 6][$peran];
    $_SESSION = ['id_user' => $id, 'nama' => $peran, 'peran' => $peran];
}

$_SESSION = [];

judul('Belum login (N-03)');
cek('Lihat layanan', $layanan->listLayanan(), false, 'BELUM_LOGIN');
cek('Lihat tarif', $layanan->listTarif(), false, 'BELUM_LOGIN');
cek('Cari pelanggan', $pelanggan->listPelanggan(), false, 'BELUM_LOGIN');

judul('LayananService: layanan dan tarif (F-04, B-05)');
sebagai('Pelanggan');
$l = $layanan->listLayanan();
cek('Pelanggan lihat layanan', $l, true);
tegas('3 layanan aktif dengan 4 tarif', count($l['data'] ?? []) === 3 && array_sum(array_map(fn($x) => count($x['tarif']), $l['data'] ?? [])) === 4);
$t = $layanan->listTarif();
tegas('Daftar tarif datar: 4 baris', ($t['ok'] ?? false) && count($t['data']) === 4);
tegas('Tarif "Cuci kiloan" Rp 7.000/kg', ada($t['data'] ?? [], fn($x) => $x['nama_tarif'] === 'Cuci kiloan' && $x['harga'] == 7000.0 && $x['satuan'] === 'kg'));
cek('Pelanggan tambah layanan ditolak', $layanan->createLayanan(['nama_layanan' => 'X']), false, 'AKSES_DITOLAK');
cek('Pelanggan tambah tarif ditolak', $layanan->createTarif(['id_layanan' => 1, 'nama_tarif' => 'X', 'harga' => 1000, 'satuan' => 'kg']), false, 'AKSES_DITOLAK');
sebagai('Kasir');
cek('Kasir lihat tarif', $layanan->listTarif(), true);
cek('Kasir ubah harga ditolak', $layanan->ubahHarga(1, 9999), false, 'AKSES_DITOLAK');
sebagai('Admin');
$r = $layanan->createLayanan(['nama_layanan' => 'Layanan Uji', 'deskripsi' => 'Untuk tes']);
cek('Admin tambah layanan', $r, true);
$idLay = (int) ($r['data']['id_layanan'] ?? 0);
cek('Nama layanan kosong', $layanan->createLayanan(['nama_layanan' => '']), false, 'VALIDASI_GAGAL');
$r = $layanan->createTarif(['id_layanan' => $idLay, 'nama_tarif' => 'Jaket uji', 'harga' => 15000, 'satuan' => 'pcs', 'estimasi_hari' => 3]);
cek('Admin tambah tarif', $r, true);
$idTar = (int) ($r['data']['id_tarif'] ?? 0);
cek('Tarif harga nol', $layanan->createTarif(['id_layanan' => $idLay, 'nama_tarif' => 'X', 'harga' => 0, 'satuan' => 'kg']), false, 'VALIDASI_GAGAL');
cek('Tarif layanan tidak ada', $layanan->createTarif(['id_layanan' => 99999, 'nama_tarif' => 'X', 'harga' => 1000, 'satuan' => 'kg']), false, 'TIDAK_DITEMUKAN');
cek('Estimasi hari bukan angka', $layanan->createTarif(['id_layanan' => $idLay, 'nama_tarif' => 'X', 'harga' => 1000, 'satuan' => 'kg', 'estimasi_hari' => 'abc']), false, 'VALIDASI_GAGAL');
cek('Ubah harga (tab Harga)', $layanan->ubahHarga($idTar, 16000), true);
tegas('Harga tersimpan 16.000', ada($layanan->listTarif()['data'], fn($x) => $x['id_tarif'] === $idTar && $x['harga'] == 16000.0));
cek('Ubah tarif id tidak ada', $layanan->updateTarif(99999, ['harga' => 1000]), false, 'TIDAK_DITEMUKAN');
cek('Nonaktifkan layanan', $layanan->updateLayanan($idLay, ['status_aktif' => 0]), true);
cek('status_aktif tidak valid', $layanan->updateLayanan($idLay, ['status_aktif' => 5]), false, 'VALIDASI_GAGAL');
tegas('Admin masih melihat layanan nonaktif', ada($layanan->listLayanan()['data'], fn($x) => $x['id_layanan'] === $idLay));
sebagai('Pelanggan');
tegas('Pelanggan tidak melihat layanan nonaktif', !ada($layanan->listLayanan()['data'], fn($x) => $x['id_layanan'] === $idLay));
tegas('Pelanggan tidak melihat tarifnya', !ada($layanan->listTarif()['data'], fn($x) => $x['id_tarif'] === $idTar));
sebagai('Admin');
cek('Hapus tarif yang belum dipakai', $layanan->hapusTarif($idTar), true);
cek('Ubah layanan id tidak ada', $layanan->updateLayanan(99999, ['nama_layanan' => 'x']), false, 'TIDAK_DITEMUKAN');

judul('PelangganService (F-03)');
sebagai('Kasir');
$r = $pelanggan->createPelanggan(['nama' => 'Tamu Uji', 'no_hp' => '081234567890', 'alamat' => 'Jl. Uji 1']);
cek('Tambah lengkap', $r, true);
$idTamu = (int) ($r['data']['id_pelanggan'] ?? 0);
cek('Tambah tanpa HP/alamat', $pelanggan->createPelanggan(['nama' => 'Tamu Dua']), true);
cek('Nama kosong', $pelanggan->createPelanggan(['nama' => '']), false, 'VALIDASI_GAGAL');
cek('HP salah format', $pelanggan->createPelanggan(['nama' => 'Ani', 'no_hp' => 'abc']), false, 'VALIDASI_GAGAL');
tegas('Cari "bud" menemukan Budi', ada($pelanggan->listPelanggan('bud')['data'], fn($p) => $p['nama'] === 'Budi'));
tegas('Cari HP "0812" menemukan Tamu Uji', ada($pelanggan->listPelanggan('0812')['data'], fn($p) => $p['id_pelanggan'] === $idTamu));
tegas('Cari "zzz" kosong', count($pelanggan->listPelanggan('zzz')['data']) === 0);
tegas('Tamu tercatat tanpa akun login', ada($pelanggan->listPelanggan('Tamu Uji')['data'], fn($p) => $p['id_pelanggan'] === $idTamu && $p['punya_akun'] === false));
cek('Ubah alamat', $pelanggan->updatePelanggan($idTamu, ['alamat' => 'Jl. Melati 9']), true);
cek('Ubah id tidak ada', $pelanggan->updatePelanggan(99999, ['alamat' => 'x']), false, 'TIDAK_DITEMUKAN');
cek('Akun staf tidak bisa diubah lewat sini', $pelanggan->updatePelanggan(3, ['nama' => 'x']), false, 'TIDAK_DITEMUKAN');
$r = $pelanggan->cariAtauBuatPelanggan('budi');
tegas('"budi" ditemukan, bukan baru', $r['ok'] && $r['data']['baru'] === false);
$r = $pelanggan->cariAtauBuatPelanggan('Pelanggan Baru Uji');
tegas('Nama baru dibuat', $r['ok'] && $r['data']['baru'] === true);
$r = $pelanggan->cariAtauBuatPelanggan('pelanggan baru uji');
tegas('Nama sama (huruf kecil) tidak dobel', $r['ok'] && $r['data']['baru'] === false);
sebagai('Admin');
cek('Admin boleh mencari', $pelanggan->listPelanggan('bud'), true);
cek('Admin tambah ditolak', $pelanggan->createPelanggan(['nama' => 'Y']), false, 'AKSES_DITOLAK');
cek('Admin ubah ditolak', $pelanggan->updatePelanggan($idTamu, ['alamat' => 'z']), false, 'AKSES_DITOLAK');
sebagai('Pelanggan');
cek('Pelanggan cari pelanggan ditolak', $pelanggan->listPelanggan(), false, 'AKSES_DITOLAK');

$db->rollBack();
judul('Ringkasan');
tulis("LULUS: $LULUS   GAGAL: $GAGAL", true);
tulis($GAGAL === 0 ? 'Semua pengujian lulus. Data uji sudah dibatalkan.' : 'Ada yang gagal, periksa baris [GAGAL] di atas.');
if (!$cli) {
    echo '</div>';
}
exit($GAGAL === 0 ? 0 : 1);