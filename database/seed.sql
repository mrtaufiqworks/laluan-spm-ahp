-- =====================================================================
-- seed.sql
-- Data asas: akaun admin, lima faktor dan empat laluan.
--
-- Data penuh (institusi, bidang dan syarat kelayakan daripada sumber rasmi)
-- berada dalam sistem_cadangan.sql. Gunakan fail itu untuk pemasangan biasa.
-- Fail ini hanya untuk pangkalan data kosong yang akan diisi melalui modul admin.
--
-- Cara guna: jalankan selepas schema.sql.
-- =====================================================================

USE sistem_cadangan;

-- Akaun admin (F01: akaun admin disediakan terus dalam pangkalan data).
-- E-mel: admin@sistem.local   Kata laluan: Admin@123   (TUKAR selepas log masuk pertama)
INSERT INTO d1_pengguna (nama, emel, kata_laluan, peranan) VALUES
('Pentadbir Sistem', 'admin@sistem.local',
 '$2y$10$wjxj4o/Q6lLvTc/FTQadiui88kFFSFn6fbw3Nn3omxHjda3cQ8sY6', 'admin');

-- Lima faktor tetap (Jadual 2.2). Susunan id ini digunakan di seluruh sistem.
INSERT INTO d6_faktor (id_faktor, nama_faktor, penerangan) VALUES
(1, 'Pengaruh ibu bapa', 'Sejauh mana ibu bapa anda menyokong laluan ini.'),
(2, 'Kos pengajian', 'Yuran dan perbelanjaan semasa belajar dalam laluan ini.'),
(3, 'Peluang pekerjaan', 'Prospek kerjaya selepas tamat pengajian dalam laluan ini.'),
(4, 'Minat peribadi', 'Kesesuaian bidang dalam laluan ini dengan minat anda.'),
(5, 'Lokasi', 'Kedudukan dan jarak institusi dari tempat tinggal anda.');

-- Empat laluan.
INSERT INTO d3_laluan (id_laluan, nama_laluan, penerangan, sumber_maklumat, tarikh_semakan) VALUES
(1, 'Asasi', 'Program asas di institusi pengajian tinggi sebelum ijazah sarjana muda.', NULL, NULL),
(2, 'Diploma', 'Program peringkat diploma yang menggabungkan teori dan amali.', NULL, NULL),
(3, 'Matrikulasi', 'Program prauniversiti Kementerian Pendidikan.', NULL, NULL),
(4, 'STPM', 'Laluan prauniversiti di Tingkatan Enam.', NULL, NULL);
