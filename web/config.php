<?php
/*
 * config.php
 * Tetapan utama sistem. Ubah nilai di sini mengikut komputer anda.
 */

// ---- Sambungan pangkalan data (MySQL melalui XAMPP / Laragon) ----
// DSN = "Data Source Name": jenis pangkalan data, hos, nama pangkalan data.
define('DB_DSN',  getenv('APP_DB_DSN')  ?: 'mysql:host=127.0.0.1;dbname=zz_myfuturepath;charset=utf8mb4');
define('DB_USER', getenv('APP_DB_USER') ?: 'root');
define('DB_PASS', getenv('APP_DB_PASS') !== false ? getenv('APP_DB_PASS') : '');   // XAMPP: kata laluan root kosong

// ---- Alamat perkhidmatan pengiraan Python (Flask) ----
define('PYTHON_URL', getenv('APP_PYTHON_URL') ?: 'http://127.0.0.1:5000');

// ---- Nama sistem (dipaparkan di bahagian atas setiap halaman) ----
define('NAMA_SISTEM', 'Sistem Cadangan Laluan Pengajian Lepasan SPM');
define('NAMA_RINGKAS', 'LaluanSPM');   // nama ringkas pada logo

// ---- Senarai subjek SPM ----
// Senarai yang sama digunakan oleh pelajar (isi gred) dan admin (isi syarat),
// supaya ejaan subjek sentiasa sepadan semasa tapisan kelayakan.
// Ejaan mengikut e-Panduan UPU. Subjek disusun mengikut kumpulan supaya senang dicari.
const SUBJEK_KUMPULAN = [
    'Teras' => [
        'Bahasa Melayu', 'Bahasa Inggeris', 'Matematik', 'Sejarah',
        'Pendidikan Islam', 'Pendidikan Moral', 'Sains',
    ],
    'Sains dan Matematik' => [
        'Matematik Tambahan', 'Fizik', 'Kimia', 'Biologi', 'Sains Tambahan',
        'Sains Komputer', 'Sains Sukan', 'Sains Rumah Tangga', 'Asas Kelestarian',
    ],
    'Teknikal dan Kejuruteraan' => [
        'Pengajian Kejuruteraan Mekanikal', 'Pengajian Kejuruteraan Elektrik & Elektronik',
        'Pengajian Kejuruteraan Awam', 'Lukisan Kejuruteraan', 'Grafik Komunikasi Teknikal',
        'Reka Cipta', 'Teknologi Kejuruteraan',
    ],
    'Pertanian' => [
        'Pertanian', 'Sains Pertanian', 'Tanaman Makanan', 'Akuakultur & Haiwan Rekreasi',
        'Landskap Dan Nurseri', 'Hortikultur Hiasan Dan Landskap', 'Pengeluaran Tanaman',
        'Kejenteraan Ladang', 'Pengurusan Ladang',
    ],
    'Vokasional (MPV)' => [
        'Kimpalan Arka Dan Gas', 'Pendawaian Domestik', 'Kerja Paip Domestik', 'Pembinaan Domestik',
        'Menservis Automobil', 'Menservis Motosikal', 'Menservis Peralatan Elektrik Domestik',
        'Menservis Peralatan Penyejukan & Penyamanan Udara', 'Pembuatan Perabot',
        'Hiasan Dalaman Asas', 'Katering Dan Penyajian', 'Pemprosesan Makanan',
        'Rekaan Dan Jahitan Pakaian', 'Produksi Reka Tanda',
    ],
    'Seni dan Reka Bentuk' => [
        'Pendidikan Seni Visual', 'Seni Halus 2d', 'Seni Halus 3d', 'Lukisan', 'Reka Bentuk Grafik',
        'Reka Bentuk Grafik Digital', 'Reka Bentuk Industri', 'Reka Bentuk Kraf', 'Hiasan Dalaman',
        'Produksi Multimedia', 'Multimedia Kreatif',
    ],
    'Kemanusiaan dan Perdagangan' => [
        'Geografi', 'Ekonomi', 'Prinsip Perakaunan', 'Perniagaan', 'Pengajian Keusahawanan',
    ],
    'Pendidikan Islam (Elektif)' => [
        'Tasawwur Islam', "Pendidikan Syari'ah Islamiah", 'Pendidikan Al-quran Dan Al-sunnah',
    ],
    'Bahasa' => [
        'Bahasa Arab', 'Bahasa Arab Tinggi', 'Bahasa Cina', 'Bahasa Tamil',
        'Bahasa Iban', 'Bahasa Kadazandusun', 'Bahasa Semai',
    ],
];

// Senarai rata semua subjek (untuk pengesahan input).
define('SUBJEK_SPM', array_merge(...array_values(SUBJEK_KUMPULAN)));

// ---- Gred SPM, daripada tertinggi ke terendah (sama seperti kelayakan.py) ----
const GRED_SPM = ['A+', 'A', 'A-', 'B+', 'B', 'C+', 'C', 'D', 'E', 'G', 'TH'];

// ---- Tahap kesesuaian (kod 1 hingga 5) untuk penilaian laluan (F09) ----
const TAHAP_SESUAI = [
    5 => 'Sangat sesuai',
    4 => 'Sesuai',
    3 => 'Sederhana sesuai',
    2 => 'Kurang sesuai',
    1 => 'Tidak sesuai',
];

// ---- Penerangan skala perbandingan (F06) ----
// Pelajar hanya menyatakan berapa kali faktor kedudukan lebih tinggi
// "sama atau lebih penting" berbanding faktor kedudukan lebih rendah.
const SKALA_PERBANDINGAN = [
    1 => 'Sama penting',
    2 => 'Antara sama dan sedikit lebih penting',
    3 => 'Sedikit lebih penting',
    4 => 'Antara sedikit dan jauh lebih penting',
    5 => 'Jauh lebih penting',
    6 => 'Antara jauh dan sangat jauh lebih penting',
    7 => 'Sangat jauh lebih penting',
    8 => 'Antara sangat jauh dan amat sangat lebih penting',
    9 => 'Amat sangat lebih penting',
];

// Had pusingan pembetulan apabila jawapan kurang selaras (Bab 3).
const MAKS_PUSINGAN = 3;
