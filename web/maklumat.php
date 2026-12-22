<?php
/*
 * maklumat.php : maklumat laluan yang layak (F08).
 *
 * Susunan: Laluan -> Institusi -> Bidang.
 * Hanya bidang yang pelajar layak dipaparkan. Setiap bidang memaparkan
 * syarat, yuran, tempoh, kampus, kerjaya, kemudahan dan info.
 * Sumber maklumat dan tarikh semakan dipaparkan bagi setiap laluan (B04).
 */
require_once __DIR__ . '/inc/auth.php';
perlu_peranan('pelajar');
$p = perlu_peringkat(3);
$laluan = laluan_layak((int)$p['id_penilaian']);

/* Syarat sesuatu bidang dalam ayat mudah, contohnya "Matematik: B" atau
   "Sekurang-kurangnya 3 daripada Fizik, Kimia, ...: B". */
function syarat_bidang(int $id_bidang): array
{
    $senarai = [];
    foreach (q('SELECT * FROM d5_syarat_kelayakan WHERE id_bidang_laluan = ? ORDER BY id_syarat', [$id_bidang]) as $s) {
        $subjek = array_map('trim', explode(',', $s['subjek']));
        $senarai[] = count($subjek) === 1
            ? $subjek[0] . ': ' . $s['gred_minimum']
            : 'Sekurang-kurangnya ' . (int)$s['bilangan_minimum'] . ' daripada ' . implode(', ', $subjek) . ': ' . $s['gred_minimum'];
    }
    return $senarai;
}

$tajuk = 'Maklumat laluan';
require __DIR__ . '/inc/header.php';
?>
<?= kepala_langkah(4, 'Maklumat laluan', 'Kenali setiap laluan yang anda layak sebelum menilainya.') ?>

<div class="tab-laluan" role="tablist">
  <?php foreach ($laluan as $k => $l): ?>
    <button type="button" role="tab" data-tab="l<?= (int)$l['id_laluan'] ?>"<?= $k === 0 ? ' class="aktif"' : '' ?>><?= e($l['nama_laluan']) ?></button>
  <?php endforeach; ?>
</div>

<?php foreach ($laluan as $l):
    // Kumpulkan bidang yang layak mengikut institusi
    $ikut_institusi = [];
    foreach (bidang_ikut_id($l['bidang_layak']) as $b) $ikut_institusi[$b['nama_institusi']][] = $b;
    $bil = array_sum(array_map('count', $ikut_institusi)); ?>
  <article class="kad kad-laluan" id="l<?= (int)$l['id_laluan'] ?>">
    <header class="kad-laluan-kepala">
      <p><?= e($l['penerangan']) ?></p>
      <span class="cip"><?= $bil ?> bidang layak</span>
    </header>

    <?php foreach ($ikut_institusi as $institusi => $senarai_bidang): ?>
      <h3 class="institusi"><?= ikon('bangunan') ?><?= e($institusi) ?></h3>
      <?php foreach ($senarai_bidang as $b): ?>
        <details class="bidang">
          <summary>
            <span class="bidang-nama"><?= e($b['nama_bidang']) ?></span>
            <span class="bidang-cip">
              <?php if ($b['tempoh']): ?><span class="cip cip-kecil"><?= ikon('kalendar') ?><?= e($b['tempoh']) ?></span><?php endif; ?>
            </span>
          </summary>
          <div class="bidang-isi">
            <section class="lebar"><h4><?= ikon('slip') ?>Syarat</h4>
              <ul class="senarai-syarat"><?php foreach (syarat_bidang((int)$b['id_bidang_laluan']) as $sy): ?><li><?= e($sy) ?></li><?php endforeach; ?></ul></section>
            <?php foreach (['yuran' => ['dompet', 'Yuran'], 'kampus' => ['lokasi', 'Kampus'], 'kerjaya' => ['beg', 'Kerjaya'],
                            'kemudahan' => ['bangunan', 'Kemudahan'], 'info' => ['info', 'Info']] as $m => [$ik, $lbl]):
                if (in_array(trim((string)$b[$m]), ['', '-'], true)) continue; ?>
              <section><h4><?= ikon($ik) ?><?= $lbl ?></h4><p><?= nl2br(e($b[$m])) ?></p></section>
            <?php endforeach; ?>
          </div>
        </details>
      <?php endforeach; ?>
    <?php endforeach; ?>

    <footer class="sumber"><?= ikon('pautan') ?><?= e($l['sumber_maklumat'] ?: 'Sumber belum dinyatakan') ?>
      <span><?= ikon('kalendar') ?><?= e(tarikh_papar($l['tarikh_semakan'])) ?></span></footer>
  </article>
<?php endforeach; ?>
<div class="kaki-borang"><span></span><a class="butang" href="nilai.php">Teruskan ke penilaian <?= ikon('anak_panah') ?></a></div>
<?php require __DIR__ . '/inc/footer.php'; ?>
