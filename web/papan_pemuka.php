<?php
/* papan_pemuka.php : halaman utama pelajar selepas log masuk (F03) */
require_once __DIR__ . '/inc/auth.php';
perlu_peranan('pelajar');

$tahap = peringkat_pelajar((int)$_SESSION['id_pengguna']);

$tajuk = 'Utama';
require __DIR__ . '/inc/header.php';

// Jika kurang 2 laluan layak (-1), hanya langkah pertama dianggap selesai dan dibuka.
$t = $tahap === -1 ? 1 : $tahap;
$halaman = array_column(LANGKAH_PELAJAR, 2);
$halaman[] = 'keputusan.php';
$label = array_column(LANGKAH_PELAJAR, 1);
$label[] = 'Keputusan';
$ikon_l = array_column(LANGKAH_PELAJAR, 0);
$ikon_l[] = 'piala';
$perlu   = [0, 1, 2, 3, 3, 4];                        // peringkat minimum untuk membuka setiap kad
$siap    = [$t >= 1, $t >= 2, $t >= 3, $t >= 4, $t >= 4, false];
$seterus = [0, 1, 2, 3, 5][$t];                     // kad yang perlu dibuat sekarang
$peratus = (int)round($t / 4 * 100);
?>
<section class="sambutan">
  <div>
    <h1>Hai, <?= e(strtok($_SESSION['nama'], ' ')) ?>!</h1>
    <div class="kemajuan"><span style="width:<?= $peratus ?>%"></span></div>
    <p class="kemajuan-teks"><?= $peratus ?>% selesai</p>
  </div>
  <?php if ($tahap !== -1): ?>
    <a class="butang butang-besar" href="<?= e($halaman[$seterus]) ?>"><?= $t >= 4 ? 'Lihat keputusan' : ($t === 0 ? 'Mula' : 'Teruskan') ?> <?= ikon('anak_panah') ?></a>
  <?php endif; ?>
</section>

<?php if ($tahap === -1): ?>
  <div class="mesej mesej-info"><?= ikon('info') ?><span>Kurang daripada dua laluan layak.
    <a href="kelayakan.php">Lihat kelayakan</a> atau <a href="gred.php">kemas kini keputusan SPM</a>.</span></div>
<?php endif; ?>

<div class="grid-langkah">
<?php foreach ($halaman as $i => $hal):
    $selesai = $siap[$i];
    $boleh   = $t >= $perlu[$i] && !($tahap === -1 && $i > 0);
    $kelas   = $selesai ? 'siap' : ($boleh ? 'kini' : 'kunci');
    $tag     = $boleh ? 'a' : 'div'; ?>
  <<?= $tag ?> class="kad-langkah <?= $kelas ?>"<?= $boleh ? ' href="' . e($hal) . '"' : '' ?>>
    <span class="kad-langkah-no"><?= $i < 5 ? $i + 1 : '' ?></span>
    <span class="kad-langkah-ikon"><?= ikon($selesai ? 'semak' : ($boleh ? $ikon_l[$i] : 'kunci')) ?></span>
    <span class="kad-langkah-label"><?= e($label[$i]) ?></span>
  </<?= $tag ?>>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
