<?php
/*
 * keputusan.php : paparan keputusan cadangan (F10).
 *  - Kedudukan laluan yang layak berserta skor
 *  - Sumbangan setiap faktor kepada skor (w x r), supaya pelajar faham sebabnya
 *  - Senarai laluan tidak layak berserta sebab
 *  - Nota jika jawapan perbandingan masih kurang konsisten (tanpa istilah CR, B01)
 */
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/python.php';
perlu_peranan('pelajar');
$p = perlu_peringkat(4);
$id_penilaian = (int)$p['id_penilaian'];

$faktor = faktor_ikut_kedudukan($id_penilaian);
$layak = q("SELECT h.*, l.nama_laluan FROM d11_hasil_cadangan h JOIN d3_laluan l ON l.id_laluan = h.id_laluan
            WHERE h.id_penilaian = ? AND h.status_kelayakan = 'layak' ORDER BY h.kedudukan", [$id_penilaian])->fetchAll();
$tidak_layak = q("SELECT h.*, l.nama_laluan FROM d11_hasil_cadangan h JOIN d3_laluan l ON l.id_laluan = h.id_laluan
                  WHERE h.id_penilaian = ? AND h.status_kelayakan = 'tidak layak' ORDER BY l.id_laluan", [$id_penilaian])->fetchAll();

// Kira semula sumbangan setiap faktor melalui Python (sumber pengiraan yang sama, B03).
$sumbangan = [];
$ralat = '';
try {
    $tahap = [];
    foreach (q('SELECT * FROM d10_penilaian_laluan WHERE id_penilaian = ?', [$id_penilaian]) as $r) {
        $tahap[$r['id_laluan']][$r['id_faktor']] = (int)$r['tahap'];
    }
    $susun = [];
    foreach ($tahap as $id_laluan => $ikut_faktor) {
        foreach ($faktor as $f) $susun[(string)$id_laluan][] = $ikut_faktor[$f['id_faktor']];
    }
    $hasil = panggil_python('/ahp/skor', ['pemberat' => array_map(fn($f) => (float)$f['pemberat'], $faktor), 'tahap' => $susun]);
    foreach ($hasil['hasil'] as $h) $sumbangan[(int)$h['id_laluan']] = $h['sumbangan'];
} catch (RalatPython $ex) {
    $ralat = $ex->getMessage() . ' Pecahan sumbangan faktor tidak dapat dipaparkan.';
}
$skor_maks = max(array_map(fn($l) => (float)$l['skor'], $layak) ?: [1]);

$tajuk = 'Keputusan';
require __DIR__ . '/inc/header.php';
$warna = ['#6366f1', '#f97316', '#10b981', '#ec4899', '#0ea5e9'];   // satu warna bagi setiap faktor
?>
<?= kepala_langkah(6, 'Keputusan cadangan') ?>
<?php if ($ralat): ?><div class="mesej mesej-ralat"><?= ikon('amaran') ?><span><?= e($ralat) ?></span></div><?php endif; ?>

<?php if ($p['status_konsistensi'] === 'kurang konsisten'): ?>
  <div class="mesej mesej-amaran"><?= ikon('amaran') ?><span>Jawapan perbandingan anda masih kurang selaras selepas <?= MAKS_PUSINGAN ?> semakan.
    Gunakan cadangan ini dengan berhati-hati. <a href="perbandingan.php">Buat semula perbandingan</a></span></div>
<?php endif; ?>


<div class="senarai-kedudukan">
<?php foreach ($layak as $l): $no = (int)$l['kedudukan']; ?>
  <article class="kad kad-kedudukan kedudukan-<?= min($no, 4) ?>">
    <span class="pingat"><?= $no === 1 ? ikon('piala') : $no ?></span>
    <div class="kad-kedudukan-isi">
      <?php if ($no === 1): ?><p class="juara-label">Paling sesuai untuk anda</p><?php endif; ?>
      <div class="baris-antara">
        <h3><?= e($l['nama_laluan']) ?></h3>
        <b class="skor"><?= number_format((float)$l['skor'], 3) ?></b>
      </div>
      <?php if (isset($sumbangan[(int)$l['id_laluan']])): ?>
        <div class="bar-sumbangan" role="img" aria-label="Sumbangan faktor kepada skor">
          <?php foreach ($sumbangan[(int)$l['id_laluan']] as $k => $nilai): ?>
            <span style="width:<?= round($nilai / $skor_maks * 100, 2) ?>%;background:<?= $warna[$k % 5] ?>"
                  title="<?= e($faktor[$k]['nama_faktor']) ?>: <?= number_format($nilai, 3) ?>"><?= $nilai / $skor_maks >= .08 ? number_format($nilai, 3) : '' ?></span>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="palang"><span style="width:<?= round((float)$l['skor'] / $skor_maks * 100) ?>%"></span></div>
      <?php endif; ?>
      <details class="bidang-ringkas">
        <summary>Bidang yang anda layak</summary>
        <?= senarai_bidang_layak($l['bidang_layak']) ?>
      </details>
    </div>
  </article>
<?php endforeach; ?>
</div>

<?php if ($sumbangan): ?>
  <div class="legenda-faktor">
    <?php foreach ($faktor as $k => $f): ?>
      <span><i style="background:<?= $warna[$k % 5] ?>"></i><?= e($f['nama_faktor']) ?> <small>(<?= number_format((float)$f['pemberat'], 3) ?>)</small></span>
    <?php endforeach; ?>
  </div>
  <p class="nota tengah">Setiap warna = sumbangan faktor (pemberat &times; kesesuaian). Nilai dalam kurungan ialah pemberat faktor.</p>
<?php endif; ?>

<?php if ($tidak_layak): ?>
<h2 class="tajuk-bahagian"><?= ikon('pangkah') ?>Tidak layak</h2>
<div class="grid-laluan">
  <?php foreach ($tidak_layak as $l): ?>
    <article class="kad kad-status tidak-layak">
      <header><h2><?= e($l['nama_laluan']) ?></h2></header>
      <?= senarai_sebab($l['sebab_tidak_layak']) ?>
    </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<p class="nota tengah"><?= ikon('info') ?> Cadangan ini panduan sahaja. Rujuk sumber rasmi dan kaunselor sebelum memohon.</p>
<div class="kaki-borang tidak-cetak">
  <a class="butang butang-kedua" href="nilai.php"><?= ikon('pensel') ?> Ubah penilaian</a>
  <button class="butang" onclick="window.print()"><?= ikon('cetak') ?> Cetak keputusan</button>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
