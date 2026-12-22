<?php
/*
 * faktor.php : pelajar menyusun kedudukan lima faktor (F05).
 * Kedudukan 1 = faktor paling penting. Kedudukan ini menentukan susunan
 * pasangan dalam perbandingan berpasangan (faktor A = kedudukan lebih tinggi).
 */
require_once __DIR__ . '/inc/auth.php';
perlu_peranan('pelajar');
$p = perlu_peringkat(1);
$id_penilaian = (int)$p['id_penilaian'];

$faktor = q("SELECT * FROM d6_faktor WHERE status = 'aktif' ORDER BY id_faktor")->fetchAll();
$n = count($faktor);
$ralat = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    semak_csrf();
    $kedudukan = array_map('intval', $_POST['kedudukan'] ?? []);   // [id_faktor => kedudukan]
    $nilai = array_values($kedudukan);
    sort($nilai);
    // Setiap kedudukan 1..n mesti digunakan tepat sekali.
    if (count($kedudukan) !== $n || $nilai !== range(1, $n)) {
        $ralat = 'Setiap faktor mesti diberi kedudukan yang berbeza, dari 1 hingga ' . $n . '.';
    } else {
        db()->beginTransaction();
        reset_selepas($id_penilaian, 'faktor');      // perbandingan dan penilaian lama tidak sah lagi
        foreach ($faktor as $f) {
            q('INSERT INTO d8_penilaian_faktor (id_penilaian, id_faktor, kedudukan) VALUES (?, ?, ?)',
              [$id_penilaian, $f['id_faktor'], $kedudukan[$f['id_faktor']]]);
        }
        db()->commit();
        pindah('perbandingan.php');
    }
}

// Kedudukan sedia ada (jika pelajar kembali ke halaman ini)
$sedia = [];
foreach (faktor_ikut_kedudukan($id_penilaian) as $r) $sedia[$r['id_faktor']] = (int)$r['kedudukan'];

$tajuk = 'Kedudukan faktor';
require __DIR__ . '/inc/header.php';
?>
<?= kepala_langkah(2, 'Susun faktor', 'Beri <strong>1</strong> kepada faktor paling penting hingga <strong>' . $n . '</strong> bagi yang paling kurang penting.') ?>
<?php if ($ralat): ?><div class="mesej mesej-ralat"><?= ikon('amaran') ?><span><?= e($ralat) ?></span></div><?php endif; ?>

<form method="post" class="kad" id="borang-kedudukan">
  <?= medan_csrf() ?>
  <ul class="senarai-faktor">
  <?php foreach ($faktor as $f): $pilih = $_POST['kedudukan'][$f['id_faktor']] ?? ($sedia[$f['id_faktor']] ?? ''); ?>
    <li>
      <span class="faktor-ikon"><?= ikon_faktor((int)$f['id_faktor']) ?></span>
      <span class="faktor-teks"><strong><?= e($f['nama_faktor']) ?></strong><small><?= e($f['penerangan']) ?></small></span>
      <select name="kedudukan[<?= (int)$f['id_faktor'] ?>]" class="pilih-kedudukan" aria-label="Kedudukan <?= e($f['nama_faktor']) ?>" required>
        <option value="">#</option>
        <?php for ($k = 1; $k <= $n; $k++): ?>
          <option value="<?= $k ?>" <?= (string)$pilih === (string)$k ? 'selected' : '' ?>><?= $k ?></option>
        <?php endfor; ?>
      </select>
    </li>
  <?php endforeach; ?>
  </ul>
  <div class="kaki-borang">
    <span class="nota"><?= ikon('info') ?> Ubah susunan = jawapan langkah 3 hingga 5 dipadam.</span>
    <button class="butang">Simpan dan teruskan <?= ikon('anak_panah') ?></button>
  </div>
</form>
<?php require __DIR__ . '/inc/footer.php'; ?>
