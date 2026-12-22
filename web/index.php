<?php
/* index.php : halaman utama (laman pendaratan) */
require_once __DIR__ . '/inc/auth.php';
if (sudah_log_masuk()) {
    pindah($_SESSION['peranan'] === 'admin' ? 'admin/index.php' : 'papan_pemuka.php');
}
$tajuk = 'Utama';
$kelas_badan = 'halaman-tetamu';
require __DIR__ . '/inc/header.php';
?>
<section class="pendaratan">
  <div class="ilustrasi-spm" aria-hidden="true">
    <svg viewBox="0 -14 230 214">
      <defs>
        <linearGradient id="kertas" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0" stop-color="#ffffff"/><stop offset="1" stop-color="#eef1ff"/>
        </linearGradient>
      </defs>
      <!-- slip keputusan SPM -->
      <g transform="rotate(-6 110 110)">
        <rect x="45" y="40" width="130" height="150" rx="14" fill="url(#kertas)"/>
        <text x="96" y="84" text-anchor="middle" class="teks-spm">SPM</text>
        <rect x="68" y="100" width="56" height="8" rx="4" fill="#c7d2fe"/><rect x="134" y="100" width="18" height="8" rx="4" fill="#818cf8"/>
        <rect x="68" y="120" width="56" height="8" rx="4" fill="#c7d2fe"/><rect x="134" y="120" width="18" height="8" rx="4" fill="#818cf8"/>
        <rect x="68" y="140" width="56" height="8" rx="4" fill="#c7d2fe"/><rect x="134" y="140" width="18" height="8" rx="4" fill="#818cf8"/>
        <rect x="68" y="160" width="40" height="8" rx="4" fill="#c7d2fe"/><rect x="134" y="160" width="18" height="8" rx="4" fill="#818cf8"/>
      </g>
      <!-- topi graduasi -->
      <g transform="translate(124 -4)">
        <path d="M0 30 48 8l48 22-48 22z" fill="#1e1b4b"/>
        <path d="M20 40v18c0 8 13 14 28 14s28-6 28-14V40L48 52z" fill="#312e81"/>
        <path d="M92 32v26" stroke="#fb923c" stroke-width="4" stroke-linecap="round"/>
        <circle cx="92" cy="62" r="6" fill="#fb923c"/>
      </g>
    </svg>
  </div>
  <h1 class="jenama"><?= e(NAMA_RINGKAS) ?></h1>
  <p class="slogan">Semak kelayakan. Temui laluan yang paling sesuai selepas SPM.</p>
  <div class="butang-kumpulan">
    <a class="butang butang-besar" href="log_masuk.php"><?= ikon('masuk') ?> Log masuk</a>
    <a class="butang butang-besar butang-kaca" href="daftar.php"><?= ikon('tambah_pengguna') ?> Daftar akaun</a>
  </div>
</section>
<?php require __DIR__ . '/inc/footer.php'; ?>
