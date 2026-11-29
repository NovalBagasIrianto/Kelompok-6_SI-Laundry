# Aturan Backend — SI Laundry (Target v0.3)

## 1. Stack & Struktur Folder (`src/`)
- **Bahasa/DB:** PHP Native (8.x) + PDO MySQL, session PHP (`$_SESSION`).
- `src/bootstrap.php` — entry point tunggal yang memuat config, helper, middleware, dan service.
- `src/config/database.php` — koneksi PDO ke database MySQL.
- `src/utils/response.php` — format hasil standar (`ok`, `code`, `message`, `data`) & helper JSON.
- `src/middleware/auth.php` — guard wajib login (`N-03`) & pembatasan peran (`Admin` / `Kasir`).
- `src/services/` — kelas logika bisnis (`AuthService.php`, `PelangganService.php`, `LayananService.php`).

## 2. Pembagian Kerja & Alur Git
- **Raihan (`feature/auth`):** fondasi `src/`, koneksi DB, session/middleware peran, dan `AuthService` (`F-01`, password hash `N-02`, wajib login `N-03`).
- **Prima (`feature/pelanggan-layanan`):** `PelangganService` (`F-03`) dan `LayananService` (`F-04`, mutasi/ubah harga & layanan khusus `Admin` sesuai `B-05`).
- **Alur Git:** fondasi di-push ke `develop` -> kerja di branch masing-masing -> saling review -> merge ke `develop` -> Noval merge ke `main` & beri tag.

## 3. Kontrak Method & Format Hasil Standar
- Penamaan method service menggunakan kata kerja jelas (`login`, `logout`, `getCurrentUser`, `listPelanggan`, `createPelanggan`, `updatePelanggan`, `listLayanan`, `createLayanan`, `updateLayanan`).
- Semua method service wajib mengembalikan array asosiatif seragam:
  - Sukses: `['ok' => true, 'code' => 'OK', 'message' => '...', 'data' => ...]`
  - Gagal: `['ok' => false, 'code' => 'KODE_ERROR', 'message' => '...', 'data' => null]`

## 4. Acuan Nama Kolom Tabel (ERD Final)
- **`PETUGAS`:** `id_petugas`, `nama_petugas`, `username`, `password`, `peran` (`Admin` | `Kasir`), `status_aktif`
- **`PELANGGAN`:** `id_pelanggan`, `nama_pelanggan`, `no_hp`, `alamat`
- **`LAYANAN`:** `id_layanan`, `nama_layanan`, `jenis_hitung` (`Kiloan` | `Satuan`), `harga`, `satuan`, `estimasi_hari`, `status_aktif`
- **`PESANAN`:** `id_pesanan`, `no_nota`, `id_pelanggan`, `id_petugas`, `tgl_masuk`, `tgl_estimasi_selesai`, `tgl_diambil`, `status_terkini` (`Diterima` | `Dicuci` | `Disetrika` | `Selesai` | `Diambil`), `catatan`, `diskon`, `total_tagihan`
- **`DETAIL_PESANAN`:** `id_detail`, `id_pesanan`, `id_layanan`, `kuantitas`, `harga_saat_pesan`, `keterangan`
- **`PEMBAYARAN`:** `id_pembayaran`, `id_pesanan`, `id_petugas`, `tgl_bayar`, `nominal_bayar`, `metode` (`Tunai` | `Transfer`)
- **`RIWAYAT_STATUS`:** `id_riwayat`, `id_pesanan`, `id_petugas`, `status_riwayat` (`Diterima` | `Dicuci` | `Disetrika` | `Selesai` | `Diambil`), `waktu_perubahan`
```[cite: 1, 2, 4]

Kalau ini sudah ke-commit, kabari saja—kita lanjut bikin satu file fondasi berikutnya pelan-pelan.
