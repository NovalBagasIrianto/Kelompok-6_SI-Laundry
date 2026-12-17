<?php
header('Content-Type: text/html; charset=utf-8');
require __DIR__ . '/../src/bootstrap.php';

$db = getDb();
$p  = new PelangganService($db);
$l  = new LayananService($db);

function cek(string $nama, array $hasil, bool $harapOk, ?string $harapCode = null): void
{
    $lulus = $hasil['ok'] === $harapOk && ($harapCode === null || $hasil['code'] === $harapCode);
    echo ($lulus ? '✅ ' : '❌ ') . $nama . " → {$hasil['code']}: {$hasil['message']}<br>";
}

echo '<h3>Belum login (N-03)</h3>';
unset($_SESSION['peran']);
cek('Cari pelanggan', $p->listPelanggan(), false, 'BELUM_LOGIN');
cek('Tambah pelanggan', $p->createPelanggan(['nama_pelanggan' => 'X']), false, 'BELUM_LOGIN');
cek('Lihat layanan', $l->listLayanan(), false, 'BELUM_LOGIN');

echo '<h3>Pelanggan sebagai Kasir</h3>';
$_SESSION['peran'] = 'Kasir';
$budi = $p->createPelanggan(['nama_pelanggan' => 'Budi', 'no_hp' => '081234567890', 'alamat' => 'Jl. Mawar 5']);
cek('Tambah lengkap', $budi, true);
$siti = $p->createPelanggan(['nama_pelanggan' => 'Siti']);
cek('Tambah tanpa HP/alamat', $siti, true);
cek('Nama kosong', $p->createPelanggan(['nama_pelanggan' => '']), false, 'VALIDASI_GAGAL');
cek('HP salah format', $p->createPelanggan(['nama_pelanggan' => 'Ani', 'no_hp' => 'abc']), false, 'VALIDASI_GAGAL');
cek('Cari nama "bud"', $p->listPelanggan('bud'), true);
cek('Cari HP "0812"', $p->listPelanggan('0812'), true);
echo count($p->listPelanggan('zzz')['data']) === 0
    ? '✅ Cari "zzz" → kosong<br>'
    : '❌ Cari "zzz" seharusnya kosong<br>';
cek('Ubah alamat', $p->updatePelanggan($budi['data']['id_pelanggan'] ?? 0, ['alamat' => 'Jl. Melati 9']), true);
cek('Ubah id tidak ada', $p->updatePelanggan(99999, ['alamat' => 'x']), false, 'TIDAK_DITEMUKAN');

echo '<h3>Pelanggan sebagai Admin (hanya mencari)</h3>';
$_SESSION['peran'] = 'Admin';
cek('Admin cari pelanggan', $p->listPelanggan('bud'), true);
cek('Admin tambah ditolak', $p->createPelanggan(['nama_pelanggan' => 'Y']), false, 'AKSES_DITOLAK');
cek('Admin ubah ditolak', $p->updatePelanggan($budi['data']['id_pelanggan'] ?? 0, ['alamat' => 'z']), false, 'AKSES_DITOLAK');

$_SESSION['id_admin'] = (int) $db->query('SELECT MIN(id_admin) FROM admin')->fetchColumn();

echo '<h3>Layanan sebagai Kasir</h3>';
$_SESSION['peran'] = 'Kasir';
cek('Kasir lihat layanan aktif', $l->listLayanan(true), true);
cek('Kasir tambah ditolak', $l->createLayanan([
    'nama_layanan' => 'Cuci Uji', 'jenis_hitung' => 'Kiloan', 'harga' => 7000, 'satuan' => 'kg',
]), false, 'AKSES_DITOLAK');
cek('Kasir ubah ditolak', $l->updateLayanan(1, ['harga' => 9999]), false, 'AKSES_DITOLAK');

echo '<h3>Layanan sebagai Admin</h3>';
$_SESSION['peran'] = 'Admin';
$r = $l->createLayanan([
    'nama_layanan' => 'Cuci Uji', 'jenis_hitung' => 'Kiloan', 'harga' => 7000, 'satuan' => 'kg', 'estimasi_hari' => 2,
]);
cek('Admin tambah', $r, true);
$id = $r['data']['id_layanan'] ?? 0;
cek('Harga nol ditolak', $l->createLayanan([
    'nama_layanan' => 'X', 'jenis_hitung' => 'Kiloan', 'harga' => 0, 'satuan' => 'kg',
]), false, 'VALIDASI_GAGAL');
cek('Jenis hitung salah', $l->createLayanan([
    'nama_layanan' => 'X', 'jenis_hitung' => 'Lain', 'harga' => 1000, 'satuan' => 'kg',
]), false, 'VALIDASI_GAGAL');
cek('Ubah harga', $l->updateLayanan($id, ['harga' => 8000]), true);
cek('Nonaktifkan', $l->updateLayanan($id, ['status_aktif' => 0]), true);
$aktif = array_column($l->listLayanan(true)['data'], 'id_layanan');
echo in_array($id, $aktif)
    ? '❌ Masih muncul di daftar aktif<br>'
    : '✅ Hilang dari daftar aktif<br>';
cek('Ubah id tidak ada', $l->updateLayanan(99999, ['harga' => 1000]), false, 'TIDAK_DITEMUKAN');

// Bersihkan data uji
$db->prepare('DELETE FROM layanan WHERE id_layanan = ?')->execute([$id]);
foreach ([$budi, $siti] as $x) {
    if (!empty($x['data']['id_pelanggan'])) {
        $db->prepare('DELETE FROM pelanggan WHERE id_pelanggan = ?')->execute([$x['data']['id_pelanggan']]);
    }
}
unset($_SESSION['peran']);
echo '<p><i>Data uji sudah dibersihkan.</i></p>';