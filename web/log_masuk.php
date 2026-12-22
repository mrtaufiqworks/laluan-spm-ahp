<?php
/* log_masuk.php : log masuk pelajar dan admin (F02) */
require_once __DIR__ . '/inc/auth.php';

$ralat = '';
$emel = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    semak_csrf();
    $emel = strtolower(trim($_POST['emel'] ?? ''));
    $pengguna = q('SELECT * FROM d1_pengguna WHERE emel = ?', [$emel])->fetch();

    // password_verify membandingkan kata laluan dengan cincang yang disimpan.
    if ($pengguna && password_verify($_POST['kata_laluan'] ?? '', $pengguna['kata_laluan'])) {
        session_regenerate_id(true);     // ID sesi baharu selepas log masuk (keselamatan)
        $_SESSION['id_pengguna'] = (int)$pengguna['id_pengguna'];
        $_SESSION['nama']        = $pengguna['nama'];
        $_SESSION['peranan']     = $pengguna['peranan'];
        // Arahkan mengikut peranan.
        pindah($pengguna['peranan'] === 'admin' ? 'admin/index.php' : 'papan_pemuka.php');
    }
    // Mesej umum: tidak mendedahkan sama ada e-mel atau kata laluan yang salah.
    $ralat = 'E-mel atau kata laluan tidak betul.';
}

$tajuk = 'Log masuk';
$kelas_badan = 'halaman-tetamu';
require __DIR__ . '/inc/header.php';
?>
<div class="kad kad-tetamu">
  <a class="balik" href="index.php"><?= ikon('kembali') ?></a>
  <div class="kad-tetamu-ikon"><?= ikon('masuk') ?></div>
  <h1>Log masuk</h1>
  <?php if ($ralat): ?><div class="mesej mesej-ralat"><?= ikon('amaran') ?><span><?= e($ralat) ?></span></div><?php endif; ?>
  <form method="post">
    <?= medan_csrf() ?>
    <label class="medan-ikon"><?= ikon('emel') ?><input type="email" name="emel" value="<?= e($emel) ?>" placeholder="E-mel" aria-label="E-mel" required></label>
    <label class="medan-ikon"><?= ikon('kunci') ?><input type="password" name="kata_laluan" placeholder="Kata laluan" aria-label="Kata laluan" required></label>
    <button class="butang butang-penuh">Log masuk</button>
  </form>
  <p class="kaki-kad">Belum ada akaun? <a href="daftar.php">Daftar</a></p>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
