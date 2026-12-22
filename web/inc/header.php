<?php
/*
 * inc/header.php
 * Bahagian atas setiap halaman: logo, menu navigasi dan mesej makluman.
 * Sebelum include fail ini, tetapkan $tajuk = 'Nama halaman';
 * $kelas_badan (pilihan) menukar gaya halaman, contohnya 'halaman-tetamu'.
 */
require_once __DIR__ . '/ui.php';
$tajuk = $tajuk ?? NAMA_SISTEM;
$peranan = $_SESSION['peranan'] ?? null;
$halaman_ini = basename($_SERVER['SCRIPT_NAME']);
$aktif = fn(string ...$h) => in_array($halaman_ini, $h, true) ? ' class="aktif"' : '';
?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($tajuk) ?> | <?= e(NAMA_SISTEM) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">
</head>
<body class="<?= e($kelas_badan ?? '') ?>">
<?php if ($peranan): ?>
<header class="atas">
  <div class="bekas atas-dalam">
    <a class="logo" href="<?= e(url($peranan === 'admin' ? 'admin/index.php' : 'papan_pemuka.php')) ?>">
      <span class="logo-ikon"><?= ikon('topi') ?></span>
      <span class="logo-teks"><?= e(NAMA_RINGKAS) ?></span>
    </a>
    <nav class="menu">
      <?php if ($peranan === 'pelajar'): ?>
        <a href="<?= e(url('papan_pemuka.php')) ?>"<?= $aktif('papan_pemuka.php') ?>><?= ikon('rumah') ?><span>Utama</span></a>
        <a href="<?= e(url('keputusan.php')) ?>"<?= $aktif('keputusan.php') ?>><?= ikon('piala') ?><span>Keputusan</span></a>
      <?php else: ?>
        <a href="<?= e(url('admin/index.php')) ?>"<?= $aktif('index.php') ?>><?= ikon('rumah') ?><span>Utama</span></a>
        <a href="<?= e(url('admin/laluan.php')) ?>"<?= $aktif('laluan.php', 'institusi.php', 'bidang.php') ?>><?= ikon('laluan') ?><span>Laluan</span></a>
        <a href="<?= e(url('admin/faktor.php')) ?>"<?= $aktif('faktor.php') ?>><?= ikon('pelaras') ?><span>Faktor</span></a>
        <a href="<?= e(url('admin/statistik.php')) ?>"<?= $aktif('statistik.php') ?>><?= ikon('carta') ?><span>Statistik</span></a>
      <?php endif; ?>
      <span class="pengguna-kini" title="<?= e($_SESSION['nama'] ?? '') ?>"><?= e(mb_strtoupper(mb_substr($_SESSION['nama'] ?? '?', 0, 1))) ?></span>
      <a class="menu-keluar" href="<?= e(url('log_keluar.php')) ?>" title="Log keluar"><?= ikon('keluar') ?><span>Log keluar</span></a>
    </nav>
  </div>
</header>
<?php endif; ?>
<main class="bekas">
<?php foreach (ambil_mesej() as [$jenis, $teks]): ?>
  <div class="mesej mesej-<?= e($jenis) ?>"><?= ikon($jenis === 'berjaya' ? 'semak' : ($jenis === 'ralat' ? 'amaran' : 'info')) ?><span><?= e($teks) ?></span></div>
<?php endforeach; ?>
