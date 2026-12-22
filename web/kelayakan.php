<?php
/* kelayakan.php : paparan hasil tapisan kelayakan, Peringkat 1 (F04) */
require_once __DIR__ . '/inc/auth.php';
perlu_peranan('pelajar');

$p = penilaian_semasa((int)$_SESSION['id_pengguna']);
if (!$p) pindah('gred.php');

$hasil = q('SELECT h.*, l.nama_laluan FROM d11_hasil_cadangan h JOIN d3_laluan l ON l.id_laluan = h.id_laluan
            WHERE h.id_penilaian = ? ORDER BY l.id_laluan', [$p['id_penilaian']])->fetchAll();
$bil_layak = count(array_filter($hasil, fn($h) => $h['status_kelayakan'] === 'layak'));

$tajuk = 'Kelayakan';
require __DIR__ . '/inc/header.php';
?>
<?= kepala_langkah(1, 'Hasil semakan kelayakan', '<strong>' . $bil_layak . '</strong> daripada ' . count($hasil) . ' laluan layak.') ?>

<?php if ($bil_layak === 1): ?>
  <div class="mesej mesej-info"><?= ikon('info') ?><span>Hanya satu laluan layak, jadi tiada perbandingan diperlukan.</span></div>
<?php elseif ($bil_layak === 0): ?>
  <div class="mesej mesej-info"><?= ikon('info') ?><span>Tiada laluan yang layak. Semak semula keputusan SPM atau rujuk kaunselor sekolah.</span></div>
<?php endif; ?>
<div class="grid-laluan">
<?php foreach ($hasil as $h): $ok = $h['status_kelayakan'] === 'layak'; ?>
  <article class="kad kad-status <?= $ok ? 'layak' : 'tidak-layak' ?>">
    <header>
      <h2><?= e($h['nama_laluan']) ?></h2>
      <span class="lencana <?= $ok ? 'hijau' : 'merah' ?>"><?= ikon($ok ? 'semak' : 'pangkah') ?><?= $ok ? 'Layak' : 'Tidak layak' ?></span>
    </header>
    <?php if ($ok): ?>
      <?= senarai_bidang_layak($h['bidang_layak']) ?>
    <?php else: ?>
      <?= senarai_sebab($h['sebab_tidak_layak']) ?>
    <?php endif; ?>
  </article>
<?php endforeach; ?>
</div>

<div class="kaki-borang">
  <a class="butang butang-kedua" href="gred.php"><?= ikon('pensel') ?> Kemas kini keputusan SPM</a>
  <?php if ($bil_layak >= 2): ?>
    <a class="butang" href="faktor.php">Teruskan <?= ikon('anak_panah') ?></a>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
