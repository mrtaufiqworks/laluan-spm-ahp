<?php
/*
 * nilai.php : pelajar menilai tahap kesesuaian setiap laluan bagi setiap faktor (F09),
 * kemudian sistem mengira skor dan kedudukan (F10).
 *
 * Tahap (1 hingga 5) ditukar kepada nilai r oleh Python menggunakan jadual tetap
 * (Jadual 3.4), kemudian skor S = jumlah (w x r).
 */
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/python.php';
perlu_peranan('pelajar');
$p = perlu_peringkat(3);
$id_penilaian = (int)$p['id_penilaian'];

$faktor = faktor_ikut_kedudukan($id_penilaian);    // berserta pemberat w
$laluan = laluan_layak($id_penilaian);
$ralat = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    semak_csrf();
    $tahap = [];     // [id_laluan => [tahap faktor 1, ..., tahap faktor n]] mengikut susunan $faktor
    foreach ($laluan as $l) {
        foreach ($faktor as $f) {
            $t = (int)($_POST['tahap'][$l['id_laluan']][$f['id_faktor']] ?? 0);
            if (!isset(TAHAP_SESUAI[$t])) { $ralat = 'Sila nilai semua laluan bagi setiap faktor.'; }
            $tahap[(string)$l['id_laluan']][] = $t;
        }
    }

    if (!$ralat) {
        try {
            $pemberat = array_map(fn($f) => (float)$f['pemberat'], $faktor);
            $hasil = panggil_python('/ahp/skor', ['pemberat' => $pemberat, 'tahap' => $tahap]);

            db()->beginTransaction();
            reset_selepas($id_penilaian, 'nilai');
            // D10: tahap yang dipilih
            foreach ($laluan as $l) {
                foreach ($faktor as $k => $f) {
                    q('INSERT INTO d10_penilaian_laluan (id_penilaian, id_laluan, id_faktor, tahap) VALUES (?, ?, ?, ?)',
                      [$id_penilaian, $l['id_laluan'], $f['id_faktor'], $tahap[(string)$l['id_laluan']][$k]]);
                }
            }
            // D11: skor dan kedudukan
            foreach ($hasil['hasil'] as $h) {
                q('UPDATE d11_hasil_cadangan SET skor = ?, kedudukan = ? WHERE id_penilaian = ? AND id_laluan = ?',
                  [$h['skor'], $h['kedudukan'], $id_penilaian, (int)$h['id_laluan']]);
            }
            db()->commit();
            pindah('keputusan.php');
        } catch (RalatPython $ex) {
            if (db()->inTransaction()) db()->rollBack();
            $ralat = $ex->getMessage();
        }
    }
}

// Nilai sedia ada (jika pelajar kembali ke halaman ini)
$sedia = [];
foreach (q('SELECT * FROM d10_penilaian_laluan WHERE id_penilaian = ?', [$id_penilaian]) as $r) {
    $sedia[$r['id_laluan']][$r['id_faktor']] = (int)$r['tahap'];
}

$tajuk = 'Penilaian laluan';
require __DIR__ . '/inc/header.php';
?>
<?= kepala_langkah(5, 'Nilai laluan', 'Sejauh mana setiap laluan sesuai dengan anda bagi setiap faktor? <a href="maklumat.php">Lihat maklumat</a>') ?>
<?php if ($ralat): ?><div class="mesej mesej-ralat"><?= ikon('amaran') ?><span><?= e($ralat) ?></span></div><?php endif; ?>

<form method="post" class="kad">
  <?= medan_csrf() ?>
  <div class="legenda-tahap">
    <?php foreach (array_reverse(TAHAP_SESUAI, true) as $kod => $label): ?><span><b class="tahap-<?= $kod ?>"><?= $kod ?></b><?= e($label) ?></span><?php endforeach; ?>
  </div>
  <div class="skrol">
  <table class="jadual jadual-nilai">
    <thead>
      <tr><th></th>
        <?php foreach ($laluan as $l): ?><th><?= e($l['nama_laluan']) ?></th><?php endforeach; ?></tr>
    </thead>
    <tbody>
    <?php foreach ($faktor as $f): ?>
      <tr>
        <th scope="row" title="<?= e($f['penerangan']) ?>"><span class="faktor-ikon kecil"><?= ikon_faktor((int)$f['id_faktor']) ?></span><?= e($f['nama_faktor']) ?></th>
        <?php foreach ($laluan as $l):
            $nama = 'tahap[' . (int)$l['id_laluan'] . '][' . (int)$f['id_faktor'] . ']';
            $pilih = $_POST['tahap'][$l['id_laluan']][$f['id_faktor']] ?? ($sedia[$l['id_laluan']][$f['id_faktor']] ?? ''); ?>
          <td><div class="pilih-tahap" role="radiogroup" aria-label="<?= e($f['nama_faktor'] . ' - ' . $l['nama_laluan']) ?>">
            <?php foreach (array_reverse(TAHAP_SESUAI, true) as $kod => $label): ?>
              <label title="<?= e($label) ?>"><input type="radio" name="<?= $nama ?>" value="<?= $kod ?>" <?= (string)$pilih === (string)$kod ? 'checked' : '' ?>><span class="tahap-<?= $kod ?>"><?= $kod ?></span></label>
            <?php endforeach; ?>
          </div></td>
        <?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <div class="kaki-borang"><span></span><button class="butang">Kira cadangan <?= ikon('anak_panah') ?></button></div>
</form>
<?php require __DIR__ . '/inc/footer.php'; ?>
