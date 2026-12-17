USE db_si_laundry;

-- --------------------------------------------------------
-- Data Awal users (Password default semua akun: password)
-- --------------------------------------------------------
INSERT INTO users (id_user, nama, username, email, password, no_hp, alamat, role, status_akun) VALUES
(1, 'Budi',             'budi',    'budi@example.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081111111111', 'Jl. Merdeka No. 1', 'Pelanggan', 'aktif'),
(2, 'Siti Pelanggan',   'siti',    'siti@example.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '082222222222', 'Jl. Sudirman No. 2', 'Pelanggan', 'aktif'),
(3, 'Kasir Satu',       'kasir1',  'kasir@example.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '083333333333', NULL, 'Kasir', 'aktif'),
(4, 'Kurir Satu',       'kurir1',  'kurir@example.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '084444444444', NULL, 'Kurir', 'aktif'),
(5, 'Pemilik Laundry',  'pemilik', 'pemilik@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '085555555555', NULL, 'Pemilik', 'aktif'),
(6, 'Admin Sistem',     'admin',   'admin@example.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '086666666666', NULL, 'Admin', 'aktif');

-- --------------------------------------------------------
-- Data Awal layanan (3 layanan aktif)
-- --------------------------------------------------------
INSERT INTO layanan (id_layanan, nama_layanan, deskripsi, status_aktif) VALUES
(1, 'Cuci Reguler', 'Layanan cuci setrika harian standar', 1),
(2, 'Cuci Express', 'Layanan cuci setrika kilat selesai 1 hari', 1),
(3, 'Cuci Satuan',  'Perawatan khusus per potong pakaian atau perlengkapan', 1);

-- --------------------------------------------------------
-- Data Awal tarif (4 tarif aktif)
-- --------------------------------------------------------
INSERT INTO tarif (id_tarif, id_layanan, nama_tarif, harga, satuan, estimasi_hari) VALUES
(1, 1, 'Cuci kiloan',          7000.00,  'kg',  3),
(2, 2, 'Cuci express kiloan',  12000.00, 'kg',  1),
(3, 3, 'Bed Cover',            30000.00, 'pcs', 4),
(4, 3, 'Jaket',                15000.00, 'pcs', 3);
