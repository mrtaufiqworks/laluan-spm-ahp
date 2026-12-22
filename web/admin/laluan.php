<?php
/*
 * admin/laluan.php : urus laluan (D3) termasuk sumber dan tarikh semakan (F11, B04).
 * Hierarki: Laluan -> Institusi (institusi.php) -> Bidang dan syarat (bidang.php).
 * Laluan tidak dipadam kerana mungkin sudah digunakan dalam penilaian pelajar;
 * sebaliknya status ditukar kepada "tidak aktif" supaya tidak lagi dipaparkan.
 */
require_once __DIR__ . '/../inc/auth.php';
perlu_peranan('admin');

// Butiran (yuran, tempoh, kampus, kerjaya, kemudahan, info) diurus pada setiap bidang.
$medan = ['nama_laluan', 'penerangan', 'sumber_maklumat', 'tarikh_semakan'];
$ralat = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    semak_csrf();
    $tindakan = $_POST['tindakan'] ?? '';

    if ($tindakan === 'status') {
        // Tukar aktif <-> tidak aktif
        q("UPDATE d3_laluan SET status = CASE WHEN status = 'aktif' THEN 'tidak aktif' ELSE 'aktif' END WHERE id_laluan = ?",
          [(int)$_POST['id_laluan']]);
        set_mesej('berjaya', 'Status laluan dikemas kini.');
        pindah('admin/laluan.php');
    }

    if ($tindakan === 'simpan') {
        $data = [];
        foreach ($medan as $m) $data[$m] = trim($_POST[$m] ?? '');
        $data['tarikh_semakan'] = $data['tarikh_semakan'] ?: null;
        if ($data['nama_laluan'] === '') {
            $ralat = 'Nama laluan wajib diisi.';
        } else {
            $id = (int)($_POST['id_laluan'] ?? 0);
            if ($id) {
                $set = implode(', ', array_map(fn($m) => "$m = ?", $medan));
                q("UPDATE d3_laluan SET $set WHERE id_laluan = ?", [...array_values($data), $id]);
            } else {
                $kol = implode(', ', $medan);
                $tanda = implode(', ', array_fill(0, count($medan), '?'));
                q("INSERT INTO d3_laluan ($kol) VALUES ($tanda)", array_values($data));
            }
            set_mesej('berjaya', 'Maklumat laluan disimpan.');
            pindah('admin/laluan.php');
        }
    }
}

// Laluan yang sedang disunting (?edit=id) atau borang baharu (?baru=1)
$sunting = null;
if (isset($_GET['edit'])) {
    $sunting = q('SELECT * FROM d3_laluan WHERE id_laluan = ?', [(int)$_GET['edit']])->fetch() ?: null;
} elseif (isset($_GET['baru']) || $ralat) {
    $sunting = array_fill_keys($medan, '') + ['id_laluan' => 0];
}
if ($ralat) $sunting = array_merge($sunting ?? [], $_POST);

$senarai = q('SELECT l.*, (SELECT COUNT(*) FROM d12_institusi i WHERE i.id_laluan = l.id_laluan) AS bil_institusi
              FROM d3_laluan l ORDER BY l.id_laluan')->fetchAll();

$tajuk = 'Urus laluan';
require __DIR__ . '/../inc/header.php';
?>
<header class="kepala-halaman baris-antara">
  <h1>Laluan</h1>
  <?php if ($sunting === null): ?><a class="butang" href="?baru=1"><?= ikon('tambah') ?> Tambah laluan</a><?php endif; ?>
</header>
<?php if ($ralat): ?><div class="mesej mesej-ralat"><?= ikon('amaran') ?><span><?= e($ralat) ?></span></div><?php endif; ?>

<?php if ($sunting !== null): ?>
  <form method="post" class="kad">
    <?= medan_csrf() ?>
    <input type="hidden" name="tindakan" value="simpan">
    <input type="hidden" name="id_laluan" value="<?= (int)($sunting['id_laluan'] ?? 0) ?>">
    <h2><?= !empty($sunting['id_laluan']) ? 'Sunting laluan' : 'Laluan baharu' ?></h2>
    <div class="grid2">
      <label>Nama laluan <input name="nama_laluan" value="<?= e($sunting['nama_laluan']) ?>" required maxlength="100"></label>
      <label>Tarikh semakan <input type="date" name="tarikh_semakan" value="<?= e($sunting['tarikh_semakan']) ?>"></label>
    </div>
    <label>Penerangan <textarea name="penerangan" rows="2"><?= e($sunting['penerangan']) ?></textarea></label>
    <label>Sumber maklumat <textarea name="sumber_maklumat" rows="2" placeholder="Contoh: e-Panduan UPU"><?= e($sunting['sumber_maklumat']) ?></textarea></label>
    <div class="kaki-borang"><a class="butang butang-kedua" href="laluan.php">Batal</a><button class="butang"><?= ikon('semak') ?> Simpan</button></div>
  </form>
<?php endif; ?>

<div class="grid-laluan">
  <?php foreach ($senarai as $l): $aktif_l = $l['status'] === 'aktif'; ?>
    <article class="kad kad-admin <?= $aktif_l ? '' : 'pudar' ?>">
      <header class="baris-antara">
        <h2><?= e($l['nama_laluan']) ?></h2>
        <span class="lencana <?= $aktif_l ? 'hijau' : 'kelabu' ?>"><?= e(ucfirst($l['status'])) ?></span>
      </header>
      <ul class="meta">
        <li><?= ikon('bangunan') ?><?= (int)$l['bil_institusi'] ?> institusi</li>
        <li><?= ikon('pautan') ?><?= e($l['sumber_maklumat'] ?: '-') ?></li>
        <li><?= ikon('kalendar') ?><?= e(tarikh_papar($l['tarikh_semakan'])) ?></li>
      </ul>
      <div class="tindakan">
        <a class="butang butang-kecil" href="institusi.php?id_laluan=<?= (int)$l['id_laluan'] ?>">Institusi &amp; bidang</a>
        <a class="butang butang-kecil butang-kedua" href="?edit=<?= (int)$l['id_laluan'] ?>"><?= ikon('pensel') ?>Sunting</a>
        <form method="post" class="sebaris">
          <?= medan_csrf() ?><input type="hidden" name="tindakan" value="status">
          <input type="hidden" name="id_laluan" value="<?= (int)$l['id_laluan'] ?>">
          <button class="pautan"><?= $aktif_l ? 'Nyahaktifkan' : 'Aktifkan' ?></button>
        </form>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../inc/footer.php'; ?>
