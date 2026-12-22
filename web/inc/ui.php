<?php
/*
 * inc/ui.php
 * Komponen paparan yang dikongsi: ikon SVG dan penunjuk langkah pelajar.
 * Ikon dilukis terus dalam SVG supaya sistem tidak bergantung pada pustaka luar.
 */

const IKON = [
    'rumah'     => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/>',
    'topi'      => '<path d="M2 9.5 12 5l10 4.5L12 14z"/><path d="M6 11.5V16c0 1.6 2.7 3 6 3s6-1.4 6-3v-4.5"/><path d="M22 9.5V15"/>',
    'slip'      => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h3"/>',
    'tapis'     => '<path d="M3 5h18l-7 8.5V19l-4 2v-7.5z"/>',
    'susun'     => '<path d="M11 6h10M11 12h10M11 18h10"/><path d="M4 6h2v4M4 10h3"/><path d="M4 15.5a1.5 1.5 0 1 1 3 0c0 1.5-3 2-3 3.5h3"/>',
    'neraca'    => '<path d="M12 3v18M7 21h10M5 7h14"/><path d="m5 7-3 6a3 3 0 0 0 6 0z"/><path d="m19 7-3 6a3 3 0 0 0 6 0z"/>',
    'buku'      => '<path d="M4 4.5A1.5 1.5 0 0 1 5.5 3H20v15H5.5A1.5 1.5 0 0 0 4 19.5z"/><path d="M4 19.5A1.5 1.5 0 0 0 5.5 21H20"/><path d="M8 7h8M8 11h5"/>',
    'bintang'   => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9z"/>',
    'piala'     => '<path d="M8 21h8M12 17v4"/><path d="M7 4h10v5a5 5 0 0 1-10 0z"/><path d="M7 6H4v1.5A3.5 3.5 0 0 0 7.5 11M17 6h3v1.5a3.5 3.5 0 0 1-3.5 3.5"/>',
    'keluar'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
    'masuk'     => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="m10 17 5-5-5-5M15 12H3"/>',
    'pengguna'  => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    'tambah_pengguna' => '<circle cx="10" cy="8" r="4"/><path d="M2 21a8 8 0 0 1 14-5.3M19 14v6M16 17h6"/>',
    'emel'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
    'kunci'     => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
    'semak'     => '<path d="m5 12.5 4.5 4.5L19 7"/>',
    'pangkah'   => '<path d="M6 6l12 12M18 6 6 18"/>',
    'anak_panah'=> '<path d="M5 12h14M13 6l6 6-6 6"/>',
    'kembali'   => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
    'bangunan'  => '<path d="M3 21h18"/><path d="M5 21V8l7-5 7 5v13"/><path d="M9 21v-5h6v5M9 10h.01M15 10h.01"/>',
    'laluan'    => '<circle cx="6" cy="19" r="2"/><circle cx="18" cy="5" r="2"/><path d="M6 17V12a4 4 0 0 1 4-4h4a4 4 0 0 0 4-4"/><path d="M18 7v5a4 4 0 0 1-4 4h-2"/>',
    'pelaras'   => '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
    'carta'     => '<path d="M3 21h18"/><path d="M6 17v-6M11 17V5M16 17v-9M21 17v-3"/>',
    'cetak'     => '<path d="M7 8V3h10v5"/><rect x="3" y="8" width="18" height="9" rx="2"/><path d="M7 14h10v7H7z"/>',
    'pensel'    => '<path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
    'tambah'    => '<path d="M12 5v14M5 12h14"/>',
    'info'      => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
    'amaran'    => '<path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/>',
    'kalendar'  => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    'pautan'    => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
    'dompet'    => '<rect x="3" y="6" width="18" height="14" rx="2"/><path d="M3 10h18M16 15h2"/><path d="M6 6V5a2 2 0 0 1 2-2h9"/>',
    'beg'       => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 13h18"/>',
    'hati'      => '<path d="M12 20s-8-4.7-8-10.5A4.5 4.5 0 0 1 12 7a4.5 4.5 0 0 1 8 2.5C20 15.3 12 20 12 20z"/>',
    'lokasi'    => '<path d="M12 21s7-6.2 7-11.5a7 7 0 0 0-14 0C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
    'keluarga'  => '<circle cx="8" cy="7" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M2 21a6 6 0 0 1 12 0M14 21a4 4 0 0 1 8 0"/>',
    'mata'      => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
];

/* Ikon SVG sebaris. $kelas boleh menambah saiz atau warna melalui CSS. */
function ikon(string $nama, string $kelas = ''): string
{
    $laluan = IKON[$nama] ?? IKON['info'];
    return '<svg class="ikon ' . e($kelas) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"'
         . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $laluan . '</svg>';
}

/* Ikon bagi lima faktor mengikut id_faktor (D6). */
const IKON_FAKTOR = [1 => 'keluarga', 2 => 'dompet', 3 => 'beg', 4 => 'hati', 5 => 'lokasi'];

function ikon_faktor(int $id_faktor, string $kelas = ''): string
{
    return ikon(IKON_FAKTOR[$id_faktor] ?? 'bintang', $kelas);
}

/* Lima langkah proses pelajar: [ikon, label pendek, halaman] */
const LANGKAH_PELAJAR = [
    1 => ['slip',   'Keputusan SPM', 'gred.php'],
    2 => ['susun',  'Susun faktor',  'faktor.php'],
    3 => ['neraca', 'Banding faktor', 'perbandingan.php'],
    4 => ['buku',   'Maklumat laluan', 'maklumat.php'],
    5 => ['bintang','Nilai laluan',   'nilai.php'],
];

/*
 * Kepala halaman bagi setiap langkah pelajar: penunjuk langkah + tajuk + satu ayat arahan.
 * $semasa = nombor langkah (1 hingga 5), atau 6 bagi halaman keputusan.
 */
function kepala_langkah(int $semasa, string $tajuk, string $arahan = ''): string
{
    $h = '<nav class="penunjuk" aria-label="Langkah">';
    foreach (LANGKAH_PELAJAR as $no => [$ik, $label, $halaman]) {
        $kelas = $no < $semasa ? 'siap' : ($no === $semasa ? 'kini' : '');
        $isi = '<span class="penunjuk-bulat">' . ($no < $semasa ? ikon('semak') : ikon($ik)) . '</span>'
             . '<span class="penunjuk-label">' . e($label) . '</span>';
        $h .= $no < $semasa
            ? '<a class="penunjuk-item ' . $kelas . '" href="' . e(url($halaman)) . '">' . $isi . '</a>'
            : '<span class="penunjuk-item ' . $kelas . '">' . $isi . '</span>';
    }
    $h .= '</nav>';
    $h .= '<header class="kepala-halaman">';
    if ($semasa <= 5) $h .= '<span class="label-langkah">Langkah ' . $semasa . ' / 5</span>';
    $h .= '<h1>' . e($tajuk) . '</h1>';
    if ($arahan !== '') $h .= '<p>' . $arahan . '</p>';
    return $h . '</header>';
}

/*
 * Senarai sebab tidak layak. Setiap sebab berbentuk "Institusi – Bidang: syarat 1; syarat 2".
 * Nama bidang dipaparkan tebal dan setiap syarat yang tidak dipenuhi dipaparkan sebaris.
 */
function senarai_sebab(?string $teks): string
{
    $h = '<ul class="senarai-sebab">';
    foreach (array_filter(explode(' | ', (string)$teks)) as $sebab) {
        $pos = mb_strpos($sebab, ': ');
        if ($pos === false) { $h .= '<li>' . e($sebab) . '</li>'; continue; }
        $h .= '<li><b>' . e(mb_substr($sebab, 0, $pos)) . '</b><span>'
            . implode('</span><span>', array_map('e', explode('; ', mb_substr($sebab, $pos + 2)))) . '</span></li>';
    }
    return $h . '</ul>';
}
