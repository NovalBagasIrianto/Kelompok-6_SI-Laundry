SET @pw = '$2y$10$DvxADPWwxeZJ0zQxwaLkpeAQcIQYRMT0aKsL6huG8czDGwn8NVq3W';

INSERT INTO users (id_user, nama, username, email, password, alamat, role) VALUES
 (1, 'Sari',       'sari',    'sari@laundrybersih.test',    @pw, 'Jl. Mawar 12', 'Pelanggan'),
 (2, 'Budi',       'budi',    'budi@laundrybersih.test',    @pw, NULL,           'Pelanggan'),
 (3, 'Rina',       'rina',    'rina@laundrybersih.test',    @pw, NULL,           'Kasir'),
 (4, 'Doni',       'doni',    'doni@laundrybersih.test',    @pw, NULL,           'Kurir'),
 (5, 'Bu Lestari', 'lestari', 'lestari@laundrybersih.test', @pw, NULL,           'Pemilik'),
 (6, 'Admin',      'admin',   'admin@laundrybersih.test',   @pw, NULL,           'Admin');

INSERT INTO layanan (id_layanan, nama_layanan, deskripsi) VALUES
 (1, 'Cuci Reguler',       'Cuci dan setrika reguler'),
 (2, 'Cuci Express',       'Selesai dalam sehari'),
 (3, 'Selimut & Bedcover', 'Cuci barang besar');

INSERT INTO tarif (id_tarif, id_layanan, nama_tarif, harga, satuan, estimasi_hari) VALUES
 (1, 1, 'Cuci kiloan',        7000,  'kg',  2),
 (2, 1, 'Cuci + setrika',     9000,  'kg',  3),
 (3, 2, 'Express 1 hari',     14000, 'kg',  1),
 (4, 3, 'Selimut / bedcover', 25000, 'pcs', 4);