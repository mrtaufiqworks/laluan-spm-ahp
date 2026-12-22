<?php
/* admin/index.php : papan pemuka admin */
require_once __DIR__ . '/../inc/auth.php';
perlu_peranan('admin');

// [bilangan, ikon, halaman yang dibuka apabila kad diklik]
$bil = [
    'Laluan aktif'    => [q("SELECT COUNT(*) FROM d3_laluan WHERE status = 'aktif'")->fetchColumn(), 'laluan', 'laluan.php'],
    'Institusi aktif' => [q("SELECT COUNT(*) FROM d12_institusi WHERE status = 'aktif'")->fetchColumn(), 'bangunan', 'laluan.php'],
    'Bidang aktif'    => [q("SELECT COUNT(*) FROM d4_bidang_laluan WHERE status = 'aktif'")->fetchColumn(), 'buku', 'laluan.php'],
    'Pelajar'         => [q("SELECT COUNT(*) FROM d1_pengguna WHERE peranan = 'pelajar'")->fetchColumn(), 'pengguna', 'statistik.php'],
];
// Laluan yang maklumatnya belum disahkan (tiada tarikh semakan) perlu diberi perhatian (B04).
$belum = q("SELECT nama_laluan FROM d3_laluan WHERE tarikh_semakan IS NULL")->fetchAll(PDO::FETCH_COLUMN);

$tajuk = 'Admin';
require __DIR__ . '/../inc/header.php';
?>
<header class="kepala-halaman"><h1>Papan pemuka</h1></header>
<?php if ($belum): ?>
  <div class="mesej mesej-amaran"><?= ikon('amaran') ?><span>Tiada tarikh semakan: <?= e(implode(', ', $belum)) ?>.
    <a href="laluan.php">Kemas kini</a></span></div>
<?php endif; ?>
<div class="grid-statistik">
  <?php foreach ($bil as $label => [$n, $ik, $hal]): ?>
    <a class="kad statistik" href="<?= e($hal) ?>">
      <span class="statistik-ikon"><?= ikon($ik) ?></span>
      <span class="nombor"><?= (int)$n ?></span>
      <span class="statistik-label"><?= e($label) ?></span>
    </a>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../inc/footer.php'; ?>
