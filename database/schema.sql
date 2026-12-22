-- =====================================================================
-- schema.sql
-- Pangkalan data Sistem Cadangan Laluan Pengajian Lepasan SPM (AHP)
--
-- 12 jadual: D1 hingga D11 mengikut kamus data Bab 4, ditambah D12 institusi
-- (hierarki Laluan -> Institusi -> Bidang).
-- Nama setiap jadual didahului kod stor data DFD (d1 hingga d12),
-- supaya sepadan dengan DFD dan ERD (Rajah 4.9).
--
-- Cara guna: buka phpMyAdmin > Import > pilih fail ini,
-- atau: mysql -u root -p < schema.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS sistem_cadangan
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sistem_cadangan;

-- Padam jadual lama (jika ada) dalam susunan anak dahulu, kemudian induk.
DROP TABLE IF EXISTS d11_hasil_cadangan, d10_penilaian_laluan, d9_perbandingan,
  d8_penilaian_faktor, d7_penilaian, d6_faktor, d5_syarat_kelayakan,
  d4_bidang_laluan, d12_institusi, d3_laluan, d2_keputusan_spm, d1_pengguna;

-- ---------------------------------------------------------------------
-- D1 pengguna (Jadual 4.7): akaun pelajar dan admin
-- ---------------------------------------------------------------------
CREATE TABLE d1_pengguna (
  id_pengguna   INT(11) AUTO_INCREMENT PRIMARY KEY,
  nama          VARCHAR(100) NOT NULL,
  emel          VARCHAR(100) NOT NULL UNIQUE,          -- satu e-mel bagi satu akaun (F01)
  kata_laluan   VARCHAR(255) NOT NULL,                 -- disimpan dalam bentuk cincang (B02)
  peranan       ENUM('pelajar','admin') NOT NULL DEFAULT 'pelajar',
  tarikh_daftar DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- D2 keputusan_spm (Jadual 4.8): gred setiap subjek pelajar
-- ---------------------------------------------------------------------
CREATE TABLE d2_keputusan_spm (
  id_keputusan INT(11) AUTO_INCREMENT PRIMARY KEY,
  id_pengguna  INT(11) NOT NULL,
  subjek       VARCHAR(50) NOT NULL,
  gred         VARCHAR(2) NOT NULL,
  FOREIGN KEY (id_pengguna) REFERENCES d1_pengguna(id_pengguna) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- D3 laluan (Jadual 4.9): empat laluan (Asasi, Diploma, Matrikulasi, STPM)
-- Butiran (yuran, tempoh, kampus, kerjaya, kemudahan, info) kini disimpan
-- pada setiap bidang (D4). sumber_maklumat dan tarikh_semakan meliputi
-- semua maklumat dan syarat di bawah laluan ini (B04).
-- ---------------------------------------------------------------------
CREATE TABLE d3_laluan (
  id_laluan       INT(11) AUTO_INCREMENT PRIMARY KEY,
  nama_laluan     VARCHAR(100) NOT NULL,
  penerangan      TEXT,
  sumber_maklumat TEXT,
  tarikh_semakan  DATE,
  status          ENUM('aktif','tidak aktif') NOT NULL DEFAULT 'aktif'
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- D12 institusi: institusi yang menawarkan sesuatu laluan
-- Contoh: laluan Asasi -> UiTM, UM, ...
-- ---------------------------------------------------------------------
CREATE TABLE d12_institusi (
  id_institusi   INT(11) AUTO_INCREMENT PRIMARY KEY,
  id_laluan      INT(11) NOT NULL,
  nama_institusi VARCHAR(150) NOT NULL,
  status         ENUM('aktif','tidak aktif') NOT NULL DEFAULT 'aktif',
  FOREIGN KEY (id_laluan) REFERENCES d3_laluan(id_laluan) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- D4 bidang_laluan (Jadual 4.10): bidang STEM yang ditawarkan oleh sesuatu institusi
-- Contoh: UiTM -> Kejuruteraan. Syarat bidang disimpan dalam D5.
-- ---------------------------------------------------------------------
CREATE TABLE d4_bidang_laluan (
  id_bidang_laluan INT(11) AUTO_INCREMENT PRIMARY KEY,
  id_institusi     INT(11) NOT NULL,
  nama_bidang      VARCHAR(100) NOT NULL,
  yuran            VARCHAR(100),          -- anggaran yuran
  tempoh           VARCHAR(50),           -- tempoh pengajian
  kampus           TEXT,                  -- kawasan / kampus
  kerjaya          TEXT,                  -- prospek kerjaya
  kemudahan        TEXT,                  -- kemudahan (asrama, makmal, ...)
  info             TEXT,                  -- maklumat tambahan
  status           ENUM('aktif','tidak aktif') NOT NULL DEFAULT 'aktif',
  FOREIGN KEY (id_institusi) REFERENCES d12_institusi(id_institusi) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- D5 syarat_kelayakan (Jadual 4.11): syarat bagi setiap bidang
-- Setiap baris bermaksud:
--   "sekurang-kurangnya <bilangan_minimum> subjek daripada <subjek> mendapat <gred_minimum> ke atas"
-- subjek boleh mengandungi SATU subjek atau BEBERAPA subjek dipisahkan dengan koma.
--   Syarat biasa      : 'Matematik', 'B', 1
--   Syarat berkumpulan: 'Fizik, Matematik Tambahan, Kimia, Matematik', 'B', 3
-- Bidang layak jika SEMUA barisnya dipenuhi.
-- ---------------------------------------------------------------------
CREATE TABLE d5_syarat_kelayakan (
  id_syarat        INT(11) AUTO_INCREMENT PRIMARY KEY,
  id_bidang_laluan INT(11) NOT NULL,
  subjek           TEXT NOT NULL,
  gred_minimum     VARCHAR(2) NOT NULL,
  bilangan_minimum TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (id_bidang_laluan) REFERENCES d4_bidang_laluan(id_bidang_laluan) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- D6 faktor (Jadual 4.12): lima faktor tetap (admin hanya ubah nama dan penerangan)
-- ---------------------------------------------------------------------
CREATE TABLE d6_faktor (
  id_faktor   INT(11) AUTO_INCREMENT PRIMARY KEY,
  nama_faktor VARCHAR(50) NOT NULL,
  penerangan  TEXT,
  status      ENUM('aktif','tidak aktif') NOT NULL DEFAULT 'aktif'
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- D7 penilaian (Jadual 4.13): SATU penilaian semasa bagi setiap pelajar
-- (id_pengguna UNIQUE). Menyimpan rekod konsistensi untuk Ujian 2 Bab 6.
-- ---------------------------------------------------------------------
CREATE TABLE d7_penilaian (
  id_penilaian       INT(11) AUTO_INCREMENT PRIMARY KEY,
  id_pengguna        INT(11) NOT NULL UNIQUE,
  cr_pertama         DECIMAL(6,4) NULL,                 -- CR percubaan pertama
  cr_akhir           DECIMAL(6,4) NULL,                 -- CR selepas pembetulan terakhir
  bil_pusingan       TINYINT(1) NOT NULL DEFAULT 0,     -- bilangan pusingan pembetulan (0 hingga 3)
  status_konsistensi ENUM('konsisten','kurang konsisten') NULL,
  FOREIGN KEY (id_pengguna) REFERENCES d1_pengguna(id_pengguna) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- D8 penilaian_faktor (Jadual 4.14): kedudukan 1-5 dan pemberat w setiap faktor
-- ---------------------------------------------------------------------
CREATE TABLE d8_penilaian_faktor (
  id_penilaian_faktor INT(11) AUTO_INCREMENT PRIMARY KEY,
  id_penilaian        INT(11) NOT NULL,
  id_faktor           INT(11) NOT NULL,
  kedudukan           TINYINT(1) NOT NULL,
  pemberat            DECIMAL(6,5) NULL,
  FOREIGN KEY (id_penilaian) REFERENCES d7_penilaian(id_penilaian) ON DELETE CASCADE,
  FOREIGN KEY (id_faktor) REFERENCES d6_faktor(id_faktor)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- D9 perbandingan (Jadual 4.15): jawapan perbandingan berpasangan
-- id_faktor_a = faktor yang lebih tinggi kedudukannya.
-- nilai_skala = berapa kali faktor A lebih penting daripada faktor B (1 hingga 9).
-- Setiap pusingan disimpan supaya CR setiap pusingan boleh dikira semula.
-- ---------------------------------------------------------------------
CREATE TABLE d9_perbandingan (
  id_perbandingan INT(11) AUTO_INCREMENT PRIMARY KEY,
  id_penilaian    INT(11) NOT NULL,
  id_faktor_a     INT(11) NOT NULL,
  id_faktor_b     INT(11) NOT NULL,
  nilai_skala     TINYINT(1) NOT NULL,
  pusingan        TINYINT(1) NOT NULL DEFAULT 1,        -- 1 = percubaan pertama, 2-4 = pembetulan
  FOREIGN KEY (id_penilaian) REFERENCES d7_penilaian(id_penilaian) ON DELETE CASCADE,
  FOREIGN KEY (id_faktor_a) REFERENCES d6_faktor(id_faktor),
  FOREIGN KEY (id_faktor_b) REFERENCES d6_faktor(id_faktor)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- D10 penilaian_laluan (Jadual 4.16): tahap 1-5 bagi setiap laluan x faktor
-- ---------------------------------------------------------------------
CREATE TABLE d10_penilaian_laluan (
  id_penilaian_laluan INT(11) AUTO_INCREMENT PRIMARY KEY,
  id_penilaian        INT(11) NOT NULL,
  id_laluan           INT(11) NOT NULL,
  id_faktor           INT(11) NOT NULL,
  tahap               TINYINT(1) NOT NULL,
  FOREIGN KEY (id_penilaian) REFERENCES d7_penilaian(id_penilaian) ON DELETE CASCADE,
  FOREIGN KEY (id_laluan) REFERENCES d3_laluan(id_laluan),
  FOREIGN KEY (id_faktor) REFERENCES d6_faktor(id_faktor)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- D11 hasil_cadangan (Jadual 4.17): kelayakan, skor dan kedudukan setiap laluan
-- ---------------------------------------------------------------------
CREATE TABLE d11_hasil_cadangan (
  id_hasil          INT(11) AUTO_INCREMENT PRIMARY KEY,
  id_penilaian      INT(11) NOT NULL,
  id_laluan         INT(11) NOT NULL,
  status_kelayakan  ENUM('layak','tidak layak') NOT NULL,
  bidang_layak      TEXT,                 -- ID bidang (D4) yang layak, dipisahkan dengan koma
  sebab_tidak_layak TEXT,
  skor              DECIMAL(6,5) NULL,
  kedudukan         TINYINT(1) NULL,
  FOREIGN KEY (id_penilaian) REFERENCES d7_penilaian(id_penilaian) ON DELETE CASCADE,
  FOREIGN KEY (id_laluan) REFERENCES d3_laluan(id_laluan)
) ENGINE=InnoDB;
