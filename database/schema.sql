SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS notifikasi, tugas_kurir, penugasan_kurir, riwayat_status, pembayaran,
    detail_pesanan, detail_transaksi, pesanan, transaksi, tarif, layanan, pelanggan,
    users, pengguna, kasir, admin, petugas;
SET FOREIGN_KEY_CHECKS = 1;

-- Pelanggan walk-in (tanpa akun login) = baris role Pelanggan dengan status_akun 'tamu'.
-- Kolom di luar gambar ERD: username (login frontend) dan status_akun.
CREATE TABLE users (
  id_user      INT AUTO_INCREMENT PRIMARY KEY,
  nama         VARCHAR(100) NOT NULL,
  username     VARCHAR(50)  NULL UNIQUE,
  email        VARCHAR(100) NULL UNIQUE,
  password     VARCHAR(255) NOT NULL,
  no_hp        VARCHAR(20)  NULL,
  alamat       TEXT         NULL,
  role         ENUM('Pelanggan','Kasir','Kurir','Pemilik','Admin') NOT NULL,
  status_akun  ENUM('aktif','nonaktif','tamu') NOT NULL DEFAULT 'aktif',
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE layanan (
  id_layanan   INT AUTO_INCREMENT PRIMARY KEY,
  nama_layanan VARCHAR(100) NOT NULL,
  deskripsi    TEXT NULL,
  status_aktif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE tarif (
  id_tarif      INT AUTO_INCREMENT PRIMARY KEY,
  id_layanan    INT NOT NULL,
  nama_tarif    VARCHAR(100) NOT NULL,
  harga         DECIMAL(12,2) NOT NULL,
  satuan        VARCHAR(30)   NOT NULL,
  estimasi_hari INT NOT NULL DEFAULT 0,
  FOREIGN KEY (id_layanan) REFERENCES layanan(id_layanan)
) ENGINE=InnoDB;

CREATE TABLE pesanan (
  id_pesanan        INT AUTO_INCREMENT PRIMARY KEY,
  kode_pesanan      VARCHAR(30) NOT NULL UNIQUE,
  id_pelanggan      INT NOT NULL,
  id_kasir          INT NULL,
  tanggal_pesanan   DATETIME NOT NULL,
  tanggal_selesai   DATETIME NULL,
  berat_total       DECIMAL(10,2) NOT NULL DEFAULT 0,
  subtotal          DECIMAL(12,2) NOT NULL DEFAULT 0,
  diskon            DECIMAL(12,2) NOT NULL DEFAULT 0,
  total_harga       DECIMAL(12,2) NOT NULL DEFAULT 0,
  status            ENUM('Jemput','Terima','Cuci','Setrika','Siap','Antar','Selesai') NOT NULL,
  status_pembayaran ENUM('Belum lunas','Lunas') NOT NULL DEFAULT 'Belum lunas',
  catatan           TEXT NULL,
  FOREIGN KEY (id_pelanggan) REFERENCES users(id_user),
  FOREIGN KEY (id_kasir)     REFERENCES users(id_user)
) ENGINE=InnoDB AUTO_INCREMENT=1001;

CREATE TABLE detail_pesanan (
  id_detail             INT AUTO_INCREMENT PRIMARY KEY,
  id_pesanan            INT NOT NULL,
  id_tarif              INT NOT NULL,
  nama_layanan_snapshot VARCHAR(100) NOT NULL,
  harga_snapshot        DECIMAL(12,2) NOT NULL,
  jumlah                DECIMAL(10,2) NOT NULL,
  subtotal              DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan),
  FOREIGN KEY (id_tarif)   REFERENCES tarif(id_tarif)
) ENGINE=InnoDB;

CREATE TABLE pembayaran (
  id_pembayaran      INT AUTO_INCREMENT PRIMARY KEY,
  id_pesanan         INT NOT NULL,
  tanggal_pembayaran DATETIME NOT NULL,
  metode             ENUM('Tunai','Transfer','QRIS') NOT NULL,
  jumlah_bayar       DECIMAL(12,2) NOT NULL,
  bukti_pembayaran   VARCHAR(255) NULL,
  status             VARCHAR(30) NOT NULL DEFAULT 'Diterima',
  keterangan         TEXT NULL,
  FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan)
) ENGINE=InnoDB;

CREATE TABLE tugas_kurir (
  id_tugas      INT AUTO_INCREMENT PRIMARY KEY,
  id_pesanan    INT NOT NULL,
  id_kurir      INT NULL,
  jenis_tugas   VARCHAR(30) NOT NULL,
  alamat_tujuan TEXT NOT NULL,
  tanggal_tugas DATETIME NOT NULL,
  status_tugas  VARCHAR(30) NOT NULL DEFAULT 'Menunggu',
  catatan       TEXT NULL,
  FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan),
  FOREIGN KEY (id_kurir)   REFERENCES users(id_user)
) ENGINE=InnoDB;

CREATE TABLE riwayat_status (
  id_riwayat        INT AUTO_INCREMENT PRIMARY KEY,
  id_pesanan        INT NOT NULL,
  id_user           INT NULL,
  status_sebelumnya VARCHAR(50) NULL,
  status_baru       VARCHAR(50) NOT NULL,
  waktu_perubahan   DATETIME NOT NULL,
  keterangan        TEXT NULL,
  FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan),
  FOREIGN KEY (id_user)    REFERENCES users(id_user)
) ENGINE=InnoDB;

CREATE TABLE notifikasi (
  id_notifikasi INT AUTO_INCREMENT PRIMARY KEY,
  id_user       INT NOT NULL,
  id_pesanan    INT NULL,
  judul         VARCHAR(150) NOT NULL,
  pesan         TEXT NOT NULL,
  waktu_kirim   DATETIME NOT NULL,
  status_baca   TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (id_user)    REFERENCES users(id_user),
  FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan)
) ENGINE=InnoDB;