<?php
/*
 * admin/statistik.php : ringkasan penggunaan sistem.
 * Data ini juga menyokong Ujian 2 dalam Bab 6 (konsistensi jawapan pelajar).
 * CR boleh dipaparkan di sini kerana halaman ini untuk admin sahaja.
 */
require_once __DIR__ . '/../inc/auth.php';
perlu_peranan('admin');

$pelajar = (int)q("SELECT COUNT(*) FROM d1_pengguna WHERE peranan = 'pelajar'")->fetchColumn();
$penilaian = (int)q('SELECT COUNT(*) FROM d7_penilaian WHERE status_konsistensi IS NOT NULL')->fetchColumn();
$konsisten_awal = (int)q('SELECT COUNT(*) FROM d7_penilaian WHERE cr_pertama IS NOT NULL AND cr_pertama <= 0.10')->fetchColumn();
$ada_cr = (int)q('SELECT COUNT(*) FROM d7_penilaian WHERE cr_pertama IS NOT NULL')->fetchColumn();
$konsisten_akhir = (int)q("SELECT COUNT(*) FROM d7_penilaian WHERE status_konsistensi = 'konsisten'")->fetchColumn();
$purata_pusingan = q('SELECT AVG(bil_pusingan) FROM d7_penilaian WHERE status_konsistensi IS NOT NULL')->fetchColumn();
$purata_cr = q('SELECT AVG(cr_pertama) FROM d7_penilaian WHERE cr_pertama IS NOT NULL')->fetchColumn();

// Laluan yang paling kerap berada di kedudukan pertama
$teratas = q('SELECT l.nama_laluan, COUNT(*) AS bil FROM d11_hasil_cadangan h JOIN d3_laluan l ON l.id_laluan = h.id_laluan
              WHERE h.kedudukan = 1 GROUP BY l.nama_laluan ORDER BY bil DESC')->fetchAll();

// Purata pemberat setiap faktor bagi semua pelajar yang selesai
$pemberat = q('SELECT f.nama_faktor, AVG(pf.pemberat) AS purata FROM d8_penilaian_faktor pf JOIN d6_faktor f ON f.id_faktor = pf.id_faktor
               WHERE pf.pemberat IS NOT NULL GROUP BY f.nama_faktor ORDER BY purata DESC')->fetchAll();

$peratus = fn($a, $b) => $b ? number_format($a / $b * 100, 1) . '%' : '-';

$tajuk = 'Statistik';
require __DIR__ . '/../inc/header.php';
?>
<header class="kepala-halaman"><h1>Statistik</h1></header>
<div class="grid-statistik">
  <div class="kad statistik"><span class="statistik-ikon"><?= ikon('pengguna') ?></span><span class="nombor"><?= $pelajar ?></span><span class="statistik-label">Pelajar berdaftar</span></div>
  <div class="kad statistik"><span class="statistik-ikon"><?= ikon('semak') ?></span><span class="nombor"><?= $penilaian ?></span><span class="statistik-label">Penilaian selesai</span></div>
  <div class="kad statistik"><span class="statistik-ikon"><?= ikon('neraca') ?></span><span class="nombor"><?= $peratus($konsisten_awal, $ada_cr) ?></span><span class="statistik-label">Konsisten pada percubaan pertama (CR &le; 0.10)</span></div>
  <div class="kad statistik"><span class="statistik-ikon"><?= ikon('pelaras') ?></span><span class="nombor"><?= $peratus($konsisten_akhir, $penilaian) ?></span><span class="statistik-label">Konsisten selepas pembetulan</span></div>
  <div class="kad statistik"><span class="statistik-ikon"><?= ikon('anak_panah') ?></span><span class="nombor"><?= $purata_pusingan !== null ? number_format((float)$purata_pusingan, 2) : '-' ?></span><span class="statistik-label">Purata pusingan pembetulan</span></div>
  <div class="kad statistik"><span class="statistik-ikon"><?= ikon('carta') ?></span><span class="nombor"><?= $purata_cr !== null ? number_format((float)$purata_cr, 4) : '-' ?></span><span class="statistik-label">Purata CR percubaan pertama</span></div>
</div>

<div class="grid2">
  <section class="kad">
    <h2 class="tajuk-bahagian"><?= ikon('piala') ?>Laluan di kedudukan pertama</h2>
    <?php $maks_t = max(array_map(fn($t) => (int)$t['bil'], $teratas) ?: [1]); ?>
    <?php foreach ($teratas as $t): ?>
      <div class="bar-mendatar"><span class="bar-label"><?= e($t['nama_laluan']) ?></span>
        <span class="bar-trek"><span style="width:<?= round($t['bil'] / $maks_t * 100) ?>%"></span></span><b><?= (int)$t['bil'] ?></b></div>
    <?php endforeach; ?>
    <?php if (!$teratas): ?><p class="kosong">Belum ada data.</p><?php endif; ?>
  </section>
  <section class="kad">
    <h2 class="tajuk-bahagian"><?= ikon('pelaras') ?>Purata pemberat faktor</h2>
    <?php foreach ($pemberat as $f): ?>
      <div class="bar-mendatar"><span class="bar-label"><?= e($f['nama_faktor']) ?></span>
        <span class="bar-trek"><span style="width:<?= round($f['purata'] * 100) ?>%"></span></span><b><?= number_format((float)$f['purata'], 3) ?></b></div>
    <?php endforeach; ?>
    <?php if (!$pemberat): ?><p class="kosong">Belum ada data.</p><?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/../inc/footer.php'; ?>
