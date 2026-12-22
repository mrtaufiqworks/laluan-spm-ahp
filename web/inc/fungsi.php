<?php
/*
 * inc/fungsi.php
 * Fungsi bantuan yang digunakan oleh semua halaman.
 */
require_once __DIR__ . '/db.php';

/* Paparkan teks dengan selamat dalam HTML (menghalang serangan XSS). */
function e($teks): string
{
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

/* Bina alamat relatif kepada folder utama sistem (berfungsi juga dari folder admin/). */
function url(string $halaman = ''): string
{
    static $asas = null;
    if ($asas === null) {
        $d = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        if (substr($d, -6) === '/admin') {
            $d = substr($d, 0, -6);
        }
        $asas = rtrim($d, '/') . '/';
    }
    return $asas . $halaman;
}

/* Pindah ke halaman lain dan hentikan skrip. */
function pindah(string $halaman): void
{
    header('Location: ' . url($halaman));
    exit;
}

/* Mesej makluman satu kali (dipaparkan pada halaman seterusnya). */
function set_mesej(string $jenis, string $teks): void
{
    $_SESSION['mesej'][] = [$jenis, $teks];    // jenis: berjaya | ralat | info
}

function ambil_mesej(): array
{
    $m = $_SESSION['mesej'] ?? [];
    unset($_SESSION['mesej']);
    return $m;
}

/* Tarikh dan masa semasa dalam format pangkalan data. */
function sekarang(): string
{
    return date('Y-m-d H:i:s');
}

/* Format tarikh untuk paparan, contoh 2026-03-01 -> 01/03/2026. */
function tarikh_papar(?string $t): string
{
    return $t ? date('d/m/Y', strtotime($t)) : 'Belum dinyatakan';
}

/* ================= Fungsi berkaitan penilaian pelajar ================= */

/* Penilaian semasa (D7) bagi pelajar. Seorang pelajar hanya ada satu. */
function penilaian_semasa(int $id_pengguna): ?array
{
    $r = q('SELECT * FROM d7_penilaian WHERE id_pengguna = ?', [$id_pengguna])->fetch();
    return $r ?: null;
}

/* Faktor (D6 + D8) disusun mengikut kedudukan pilihan pelajar (1 = paling penting). */
function faktor_ikut_kedudukan(int $id_penilaian): array
{
    return q('SELECT pf.*, f.nama_faktor, f.penerangan
              FROM d8_penilaian_faktor pf JOIN d6_faktor f ON f.id_faktor = pf.id_faktor
              WHERE pf.id_penilaian = ? ORDER BY pf.kedudukan', [$id_penilaian])->fetchAll();
}

/* Laluan yang layak bagi penilaian ini (D11 + D3). */
function laluan_layak(int $id_penilaian): array
{
    return q("SELECT h.*, l.* FROM d11_hasil_cadangan h JOIN d3_laluan l ON l.id_laluan = h.id_laluan
              WHERE h.id_penilaian = ? AND h.status_kelayakan = 'layak' ORDER BY l.id_laluan",
             [$id_penilaian])->fetchAll();
}

/*
 * Tentukan sejauh mana pelajar telah melengkapkan proses:
 *   0 = belum isi keputusan SPM
 *   1 = tapisan kelayakan selesai (dan sekurang-kurangnya 2 laluan layak)
 *   2 = kedudukan faktor selesai
 *   3 = perbandingan berpasangan selesai (pemberat sudah dikira)
 *   4 = penilaian laluan selesai (keputusan tersedia)
 *  -1 = kurang daripada 2 laluan layak (proses AHP tidak diteruskan)
 */
function peringkat_pelajar(int $id_pengguna): int
{
    $p = penilaian_semasa($id_pengguna);
    if (!$p) return 0;
    $id = (int)$p['id_penilaian'];
    if (count(laluan_layak($id)) < 2) return -1;
    $faktor = faktor_ikut_kedudukan($id);
    if (count($faktor) < 5) return 1;
    if ($p['status_konsistensi'] === null) return 2;
    $skor = q('SELECT COUNT(*) FROM d11_hasil_cadangan WHERE id_penilaian = ? AND skor IS NOT NULL', [$id])->fetchColumn();
    return $skor > 0 ? 4 : 3;
}

/* Halang pelajar melompat langkah. Contoh: perlu_peringkat(2) untuk halaman perbandingan. */
function perlu_peringkat(int $minimum): array
{
    $id_pengguna = (int)$_SESSION['id_pengguna'];
    $tahap = peringkat_pelajar($id_pengguna);
    if ($tahap < $minimum) {
        set_mesej('info', 'Sila lengkapkan langkah sebelumnya terlebih dahulu.');
        pindah('papan_pemuka.php');
    }
    return penilaian_semasa($id_pengguna) ?? [];
}

/*
 * Kosongkan data langkah seterusnya apabila pelajar mengubah langkah awal.
 * Contoh: jika kedudukan faktor diubah, perbandingan dan penilaian lama tidak sah lagi.
 */
function reset_selepas(int $id_penilaian, string $langkah): void
{
    if ($langkah === 'faktor') {
        q('DELETE FROM d8_penilaian_faktor WHERE id_penilaian = ?', [$id_penilaian]);
    }
    if (in_array($langkah, ['faktor', 'perbandingan'], true)) {
        q('DELETE FROM d9_perbandingan WHERE id_penilaian = ?', [$id_penilaian]);
        q('UPDATE d8_penilaian_faktor SET pemberat = NULL WHERE id_penilaian = ?', [$id_penilaian]);
        q('UPDATE d7_penilaian SET cr_pertama = NULL, cr_akhir = NULL, bil_pusingan = 0,
           status_konsistensi = NULL WHERE id_penilaian = ?', [$id_penilaian]);
    }
    // Semua langkah: penilaian laluan dan skor lama dipadam.
    q('DELETE FROM d10_penilaian_laluan WHERE id_penilaian = ?', [$id_penilaian]);
    q('UPDATE d11_hasil_cadangan SET skor = NULL, kedudukan = NULL WHERE id_penilaian = ?', [$id_penilaian]);
}

/* ================= Fungsi berkaitan hierarki Laluan -> Institusi -> Bidang ================= */

/*
 * Butiran bidang (D4) berserta nama institusi (D12) bagi senarai ID.
 * $teks_id ialah nilai lajur bidang_layak dalam D11, contohnya "3,4".
 */
function bidang_ikut_id(?string $teks_id): array
{
    $id = array_values(array_filter(array_map('intval', explode(',', (string)$teks_id))));
    if (!$id) return [];
    $tanda = implode(',', array_fill(0, count($id), '?'));
    return q("SELECT b.*, i.nama_institusi FROM d4_bidang_laluan b
              JOIN d12_institusi i ON i.id_institusi = b.id_institusi
              WHERE b.id_bidang_laluan IN ($tanda)
              ORDER BY i.nama_institusi, b.nama_bidang", $id)->fetchAll();
}

/*
 * Senarai bidang layak dalam bentuk HTML, dikumpulkan mengikut institusi
 * (sama seperti paparan Langkah 4): nama institusi, kemudian setiap bidang
 * pada baris sendiri dengan penanda anak panah kecil.
 */
function senarai_bidang_layak(?string $teks_id): string
{
    $ikut = [];
    foreach (bidang_ikut_id($teks_id) as $b) $ikut[$b['nama_institusi']][] = $b['nama_bidang'];
    if (!$ikut) return '';
    $html = '<div class="senarai-bidang">';
    foreach ($ikut as $institusi => $bidang) {
        $html .= '<p class="nama-institusi">' . e($institusi) . '</p><ul class="bidang-layak">';
        foreach ($bidang as $nama) $html .= '<li>' . e($nama) . '</li>';
        $html .= '</ul>';
    }
    return $html . '</div>';
}

/* Label ringkas, contohnya "UiTM – Kejuruteraan, UM – Sains Fizikal". */
function label_bidang_layak(?string $teks_id): string
{
    return implode(', ', array_map(fn($b) => $b['nama_institusi'] . ' – ' . $b['nama_bidang'], bidang_ikut_id($teks_id)));
}
