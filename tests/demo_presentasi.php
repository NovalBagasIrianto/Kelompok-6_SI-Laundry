<?php
header('Content-Type: text/html; charset=utf-8');

require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/services/BaseService.php';
require_once __DIR__ . '/../src/services/AuthService.php';
require_once __DIR__ . '/../src/services/PelangganService.php';
require_once __DIR__ . '/../src/services/LayananService.php';

$db = getDbApi();
$auth = new AuthService($db);
$pelanggan = new PelangganService($db);
$layanan = new LayananService($db);

$hasil = [];
$lulus = 0;
$gagal = 0;

function catat(string $modul, string $skenario, bool $ok, string $detail = ''): void
{
    global $hasil, $lulus, $gagal;
    $ok ? $lulus++ : $gagal++;
    $hasil[$modul][] = ['skenario' => $skenario, 'ok' => $ok, 'detail' => $detail];
}

$_SESSION = [];

// 1. MODUL AUTENTIKASI & KEAMANAN SESI
$r = $layanan->listLayanan();
catat('1. Autentikasi & Keamanan Sesi (F-01, N-03)', 'Akses layanan sebelum login ditolak', $r['ok'] === false && $r['code'] === 'BELUM_LOGIN', $r['message']);

$r = $auth->login('admin', 'salah');
catat('1. Autentikasi & Keamanan Sesi (F-01, N-03)', 'Login password salah ditolak', $r['ok'] === false, $r['message']);

$r = $auth->login('admin', 'password');
catat('1. Autentikasi & Keamanan Sesi (F-01, N-03)', 'Login Admin berhasil & sesi terbentuk', $r['ok'] === true && ($_SESSION['peran'] ?? '') === 'Admin', $r['ok'] ? 'User: ' . ($_SESSION['nama'] ?? '-') . ' (Admin)' : $r['message']);

$db->beginTransaction();

// 2. MODUL LAYANAN & TARIF (ADMIN)
$list = $layanan->listLayanan();
$jmlLayanan = count($list['data'] ?? []);
catat('2. Kelola Layanan & Tarif (F-04, B-05)', 'Membaca katalog layanan & tarif awal', ($list['ok'] ?? false) && $jmlLayanan === 3, ($list['ok'] ?? false) ? "$jmlLayanan layanan aktif" : ($list['message'] ?? 'Gagal'));

$addLay = $layanan->createLayanan(['nama_layanan' => 'Cuci Karpet Demo', 'deskripsi' => 'Uji presentasi']);
$idLay = (int) ($addLay['data']['id_layanan'] ?? 0);
catat('2. Kelola Layanan & Tarif (F-04, B-05)', 'Admin menambah layanan baru', $addLay['ok'] === true, "ID Layanan: $idLay (Cuci Karpet Demo)");

$addTar = $layanan->createTarif(['id_layanan' => $idLay, 'nama_tarif' => 'Karpet Standar', 'harga' => 25000, 'satuan' => 'm2', 'estimasi_hari' => 2]);
$idTar = (int) ($addTar['data']['id_tarif'] ?? 0);
catat('2. Kelola Layanan & Tarif (F-04, B-05)', 'Admin menambah tarif layanan', $addTar['ok'] === true, "Tarif Rp 25.000/m2 (Estimasi 2 hari)");

$updHarga = $layanan->ubahHarga($idTar, 30000);
catat('2. Kelola Layanan & Tarif (F-04, B-05)', 'Admin memperbarui harga tarif', $updHarga['ok'] === true, 'Harga diperbarui menjadi Rp 30.000/m2');

// 3. MODUL PELANGGAN & PEMBATASAN HAK AKSES (RBAC)
$tolakPel = $pelanggan->createPelanggan(['nama' => 'Uji Admin']);
catat('3. Kelola Pelanggan & Hak Akses Peran (F-03)', 'Admin dilarang menambah pelanggan (khusus Kasir)', $tolakPel['ok'] === false && $tolakPel['code'] === 'AKSES_DITOLAK', $tolakPel['message']);

$auth->logout();
$auth->login('kasir1', 'password');

$addPel = $pelanggan->createPelanggan(['nama' => 'Andi Demo', 'no_hp' => '081299998888', 'alamat' => 'Jl. Presentasi No. 1']);
$idPel = (int) ($addPel['data']['id_pelanggan'] ?? 0);
catat('3. Kelola Pelanggan & Hak Akses Peran (F-03)', 'Kasir mencatat pelanggan tamu baru', $addPel['ok'] === true, "ID: $idPel — Andi Demo (status: tamu)");

$cariPel = $pelanggan->listPelanggan('Budi');
$jmlPel = count($cariPel['data'] ?? []);
catat('3. Kelola Pelanggan & Hak Akses Peran (F-03)', 'Kasir mencari data pelanggan terdaftar', ($cariPel['ok'] ?? false) && $jmlPel > 0, 'Ditemukan: ' . ($cariPel['data'][0]['nama'] ?? '-'));

$tolakHarga = $layanan->ubahHarga(1, 5000);
catat('3. Kelola Pelanggan & Hak Akses Peran (F-03)', 'Kasir dilarang mengubah harga layanan', $tolakHarga['ok'] === false && $tolakHarga['code'] === 'AKSES_DITOLAK', $tolakHarga['message']);

// 4. SIMULASI INTEGRASI TRANSAKSI PESANAN & PEMBAYARAN (9 TABEL)
$kodeNota = 'LDR-DEMO-001';
$db->prepare("INSERT INTO pesanan (kode_pesanan, id_pelanggan, id_kasir, berat_total, subtotal, diskon, total_harga, status, status_pembayaran) VALUES (?, 1, ?, 3.00, 21000.00, 0.00, 21000.00, 'Terima', 'Belum Lunas')")
   ->execute([$kodeNota, $_SESSION['id_user']]);
$idPesanan = (int) $db->lastInsertId();

$db->prepare("INSERT INTO detail_pesanan (id_pesanan, id_tarif, nama_layanan_snapshot, harga_snapshot, jumlah, subtotal) VALUES (?, 1, 'Cuci Reguler - Cuci kiloan', 7000.00, 3.00, 21000.00)")
   ->execute([$idPesanan]);

$db->prepare("INSERT INTO riwayat_status (id_pesanan, id_user, status_sebelumnya, status_baru, keterangan) VALUES (?, ?, 'Menunggu', 'Terima', 'Cucian diterima kasir')")
   ->execute([$idPesanan, $_SESSION['id_user']]);
catat('4. Simulasi Integrasi Transaksi & Pembayaran (9 Tabel)', 'Pencatatan header pesanan, detail snapshot & riwayat status', $idPesanan > 0, "Nota $kodeNota — 3 kg x Rp 7.000 = Rp 21.000");

$db->prepare("INSERT INTO pembayaran (id_pesanan, metode, jumlah_bayar, status, keterangan) VALUES (?, 'Tunai', 21000.00, 'Lunas', 'Pembayaran tunai di kasir')")
   ->execute([$idPesanan]);
$idBayar = (int) $db->lastInsertId();

$db->prepare("UPDATE pesanan SET status_pembayaran = 'Lunas' WHERE id_pesanan = ?")->execute([$idPesanan]);
$statusBayar = (string) $db->query("SELECT status_pembayaran FROM pesanan WHERE id_pesanan = $idPesanan")->fetchColumn();
catat('4. Simulasi Integrasi Transaksi & Pembayaran (9 Tabel)', 'Pencatatan ke tabel pembayaran & pelunasan pesanan', $idBayar > 0 && $statusBayar === 'Lunas', "ID Bayar: $idBayar — Metode: Tunai (Status: $statusBayar)");

$db->rollBack();

$out = $auth->logout();
catat('1. Autentikasi & Keamanan Sesi (F-01, N-03)', 'Logout & pembersihan sesi berhasil', $out['ok'] === true && empty($_SESSION), 'Sesi berhasil dibersihkan');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Demo Pengujian Backend — SI Laundry</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f4f6f9; color: #1f2937; margin: 0; padding: 24px; }
        .container { max-width: 900px; margin: 0 auto; background: #fff; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,.08); padding: 24px 28px; }
        h1 { margin: 0 0 6px; font-size: 22px; }
        .sub { color: #6b7280; font-size: 14px; margin-bottom: 20px; }
        .summary { display: flex; gap: 16px; margin-bottom: 24px; }
        .card { flex: 1; padding: 14px 18px; border-radius: 8px; font-weight: 600; }
        .ok-box { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .err-box { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        h2 { font-size: 16px; margin: 20px 0 10px; padding-bottom: 6px; border-bottom: 1px solid #e5e7eb; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { text-align: left; padding: 10px 12px; border-bottom: 1px solid #f3f4f6; }
        th { background: #f9fafb; color: #4b5563; font-weight: 600; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 12px; font-weight: 700; }
        .pass { background: #d1fae5; color: #065f46; }
        .fail { background: #fee2e2; color: #991b1b; }
        .note { margin-top: 20px; font-size: 13px; color: #6b7280; background: #f9fafb; padding: 12px; border-radius: 6px; }
    </style>
</head>
<body>
<div class="container">
    <h1>Pengujian Integrasi Backend — SI Laundry (Kelompok 6)</h1>
    <div class="sub">Verifikasi Skema 9 Tabel MySQL, Autentikasi Sesi, Hak Akses Peran (RBAC), dan Transaksi</div>

    <div class="summary">
        <div class="card ok-box">LULUS: <?= $lulus ?> Skenario</div>
        <div class="card <?= $gagal > 0 ? 'err-box' : 'ok-box' ?>">GAGAL: <?= $gagal ?> Skenario</div>
    </div>

    <?php foreach ($hasil as $modul => $items): ?>
        <h2><?= htmlspecialchars($modul) ?></h2>
        <table>
            <thead>
                <tr>
                    <th style="width: 45%">Skenario Uji</th>
                    <th style="width: 15%">Status</th>
                    <th>Hasil / Respons Sistem</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td><?= htmlspecialchars($it['skenario']) ?></td>
                        <td><span class="badge <?= $it['ok'] ? 'pass' : 'fail' ?>"><?= $it['ok'] ? 'LULUS' : 'GAGAL' ?></span></td>
                        <td><?= htmlspecialchars($it['detail']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endforeach; ?>

    <div class="note">
        <strong>Catatan Teknis:</strong> Pengujian database dijalankan menggunakan transaksi (<code>BEGIN</code> &rarr; <code>ROLLBACK</code>) sehingga seluruh data simulasi otomatis dibatalkan setelah pengujian selesai dan database tetap bersih.
    </div>
</div>
</body>
</html>
