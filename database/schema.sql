DROP DATABASE IF EXISTS db_si_laundry;

CREATE DATABASE db_si_laundry
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE db_si_laundry;

-- --------------------------------------------------------
-- 1. Tabel users (Master Pengguna: Pelanggan, Kasir, Kurir, Pemilik, Admin)
-- --------------------------------------------------------
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(30) NULL UNIQUE,
    email VARCHAR(100) NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    no_hp VARCHAR(20) NULL,
    alamat TEXT NULL,
    role ENUM('Pelanggan', 'Kasir', 'Kurir', 'Pemilik', 'Admin') NOT NULL DEFAULT 'Pelanggan',
    status_akun ENUM('aktif', 'tamu', 'nonaktif') NOT NULL DEFAULT 'aktif',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 2. Tabel layanan (Master Jenis Layanan)
-- --------------------------------------------------------
CREATE TABLE layanan (
    id_layanan INT AUTO_INCREMENT PRIMARY KEY,
    nama_layanan VARCHAR(100) NOT NULL,
    deskripsi TEXT NULL,
    status_aktif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 3. Tabel tarif (Variasi Harga & Satuan per Layanan)
-- --------------------------------------------------------
CREATE TABLE tarif (
    id_tarif INT AUTO_INCREMENT PRIMARY KEY,
    id_layanan INT NOT NULL,
    nama_tarif VARCHAR(100) NOT NULL,
    harga DECIMAL(12,2) NOT NULL,
    satuan VARCHAR(30) NOT NULL,
    estimasi_hari INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_tarif_layanan FOREIGN KEY (id_layanan) REFERENCES layanan(id_layanan) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4. Tabel pesanan (Header Transaksi Laundry)
-- --------------------------------------------------------
CREATE TABLE pesanan (
    id_pesanan INT AUTO_INCREMENT PRIMARY KEY,
    kode_pesanan VARCHAR(30) NOT NULL UNIQUE,
    id_pelanggan INT NOT NULL,
    id_kasir INT NULL,
    tanggal_masuk DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tanggal_selesai DATETIME NULL,
    berat_total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    diskon DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_harga DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status ENUM('Menunggu', 'Terima', 'Cuci', 'Setrika', 'Siap', 'Antar', 'Selesai', 'Batal') NOT NULL DEFAULT 'Terima',
    status_pembayaran ENUM('Belum Lunas', 'Lunas') NOT NULL DEFAULT 'Belum Lunas',
    catatan TEXT NULL,
    CONSTRAINT fk_pesanan_pelanggan FOREIGN KEY (id_pelanggan) REFERENCES users(id_user) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_pesanan_kasir FOREIGN KEY (id_kasir) REFERENCES users(id_user) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 5. Tabel detail_pesanan (Rincian Item per Pesanan)
-- --------------------------------------------------------
CREATE TABLE detail_pesanan (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT NOT NULL,
    id_tarif INT NOT NULL,
    nama_layanan_snapshot VARCHAR(100) NULL,
    harga_snapshot DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    jumlah DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    CONSTRAINT fk_detail_pesanan FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_detail_tarif FOREIGN KEY (id_tarif) REFERENCES tarif(id_tarif) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 6. Tabel pembayaran (Catatan Transaksi Pembayaran Pesanan)
-- --------------------------------------------------------
CREATE TABLE pembayaran (
    id_pembayaran INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT NOT NULL,
    tanggal_pembayaran DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    metode ENUM('Tunai', 'Transfer', 'QRIS') NOT NULL DEFAULT 'Tunai',
    jumlah_bayar DECIMAL(12,2) NOT NULL,
    bukti_pembayaran VARCHAR(255) NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'Lunas',
    keterangan TEXT NULL,
    CONSTRAINT fk_pembayaran_pesanan FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 7. Tabel tugas_kurir (Penugasan Jemput & Antar Cucian)
-- --------------------------------------------------------
CREATE TABLE tugas_kurir (
    id_tugas INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT NOT NULL,
    id_kurir INT NULL,
    jenis_tugas ENUM('Jemput', 'Antar') NOT NULL,
    alamat_tujuan TEXT NOT NULL,
    tanggal_tugas DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status_tugas ENUM('Menunggu', 'Proses', 'Selesai') NOT NULL DEFAULT 'Menunggu',
    catatan TEXT NULL,
    CONSTRAINT fk_tugas_pesanan FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_tugas_kurir FOREIGN KEY (id_kurir) REFERENCES users(id_user) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 8. Tabel riwayat_status (Audit Log Perubahan Status Cucian)
-- --------------------------------------------------------
CREATE TABLE riwayat_status (
    id_riwayat INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT NOT NULL,
    id_user INT NULL,
    status_sebelumnya VARCHAR(30) NULL,
    status_baru VARCHAR(30) NOT NULL,
    waktu_perubahan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    keterangan TEXT NULL,
    CONSTRAINT fk_riwayat_pesanan FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_riwayat_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 9. Tabel notifikasi (Pemberitahuan Otomatis ke Pelanggan)
-- --------------------------------------------------------
CREATE TABLE notifikasi (
    id_notifikasi INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    id_pesanan INT NULL,
    judul VARCHAR(150) NOT NULL,
    pesan TEXT NOT NULL,
    waktu_kirim DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status_baca TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_notif_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_notif_pesanan FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
