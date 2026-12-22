<?php
/*
 * admin/bidang.php : urus bidang (D4) dan syarat kelayakan (D5) bagi satu institusi (F11).
 * Hierarki: Laluan -> Institusi -> Bidang (halaman ini).
 * Setiap bidang ada butiran (yuran, tempoh, kampus, kerjaya, kemudahan, info) dan syarat.
 */
require_once __DIR__ . '/../inc/auth.php';
perlu_peranan('admin');

$id_institusi = (int)($_GET['id_institusi'] ?? $_POST['id_institusi'] ?? 0);
$institusi = q('SELECT i.*, l.nama_laluan, l.sumber_maklumat, l.tarikh_semakan FROM d12_institusi i
                JOIN d3_laluan l ON l.id_laluan = i.id_laluan WHERE i.id_institusi = ?', [$id_institusi])->fetch();
if (!$institusi) pindah('admin/laluan.php');
$id_laluan = (int)$institusi['id_laluan'];
$balik = 'admin/bidang.php?id_institusi=' . $id_institusi;

// Medan butiran bagi setiap bidang
const MEDAN_BIDANG = ['yuran' => 'Yuran', 'tempoh' => 'Tempoh', 'kampus' => 'Kampus / kawasan',
                      'kerjaya' => 'Kerjaya', 'kemudahan' => 'Kemudahan', 'info' => 'Info'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    semak_csrf();
    $tindakan = $_POST['tindakan'] ?? '';
    $id_bidang = (int)($_POST['id_bidang_laluan'] ?? 0);

    // Pastikan bidang yang diubah memang milik institusi ini.
    if ($id_bidang && !q('SELECT 1 FROM d4_bidang_laluan WHERE id_bidang_laluan = ? AND id_institusi = ?', [$id_bidang, $id_institusi])->fetch()) {
        http_response_code(400); exit('Bidang tidak sah.');
    }

    switch ($tindakan) {
        case 'tambah_bidang':
            $nama = trim($_POST['nama_bidang'] ?? '');
            if ($nama !== '') {
                q('INSERT INTO d4_bidang_laluan (id_institusi, nama_bidang) VALUES (?, ?)', [$id_institusi, $nama]);
                $id_bidang = (int)db()->lastInsertId();
                set_mesej('berjaya', 'Bidang ditambah.');
            }
            break;
        case 'butiran_bidang':
            // Simpan nama dan semua medan butiran bidang
            $nama = trim($_POST['nama_bidang'] ?? '');
            if ($nama === '') { set_mesej('ralat', 'Nama bidang wajib diisi.'); break; }
            $nilai = [mb_substr($nama, 0, 100)];
            foreach (array_keys(MEDAN_BIDANG) as $m) $nilai[] = trim($_POST[$m] ?? '');
            $nilai[] = $id_bidang;
            q('UPDATE d4_bidang_laluan SET nama_bidang = ?, ' . implode(', ', array_map(fn($m) => "$m = ?", array_keys(MEDAN_BIDANG))) .
              ' WHERE id_bidang_laluan = ?', $nilai);
            set_mesej('berjaya', 'Butiran bidang disimpan.');
            break;
        case 'status_bidang':
            q("UPDATE d4_bidang_laluan SET status = CASE WHEN status = 'aktif' THEN 'tidak aktif' ELSE 'aktif' END
               WHERE id_bidang_laluan = ?", [$id_bidang]);
            set_mesej('berjaya', 'Status bidang dikemas kini.');
            break;
        case 'tambah_syarat':
            // Satu syarat = "sekurang-kurangnya N subjek daripada senarai mendapat gred G ke atas".
            // Pilih satu subjek (syarat biasa) atau beberapa subjek (syarat berkumpulan).
            $subjek = array_values(array_intersect(SUBJEK_SPM, $_POST['subjek'] ?? []));
            $gred = $_POST['gred_minimum'] ?? '';
            $n = (int)($_POST['bilangan_minimum'] ?? 1);
            if (!$subjek || !in_array($gred, GRED_SPM, true)) {
                set_mesej('ralat', 'Pilih sekurang-kurangnya satu subjek dan gred minimum.');
            } elseif ($n < 1 || $n > count($subjek)) {
                set_mesej('ralat', 'Bilangan minimum mesti antara 1 dan bilangan subjek yang dipilih (' . count($subjek) . ').');
            } else {
                q('INSERT INTO d5_syarat_kelayakan (id_bidang_laluan, subjek, gred_minimum, bilangan_minimum) VALUES (?, ?, ?, ?)',
                  [$id_bidang, implode(', ', $subjek), $gred, $n]);
                set_mesej('berjaya', 'Syarat disimpan. Ingat untuk mengemas kini sumber dan tarikh semakan laluan.');
            }
            break;
        case 'padam_syarat':
            q('DELETE FROM d5_syarat_kelayakan WHERE id_syarat = ? AND id_bidang_laluan = ?', [(int)$_POST['id_syarat'], $id_bidang]);
            set_mesej('berjaya', 'Syarat dipadam.');
            break;
    }
    // Kembali ke halaman dengan bidang yang sama terbuka
    pindah($balik . ($id_bidang ? '&buka=' . $id_bidang . '#b' . $id_bidang : ''));
}

$bidang = q('SELECT * FROM d4_bidang_laluan WHERE id_institusi = ? ORDER BY id_bidang_laluan', [$id_institusi])->fetchAll();

$tajuk = 'Bidang dan syarat';
require __DIR__ . '/../inc/header.php';
?>
<nav class="remah"><a href="laluan.php">Laluan</a><?= ikon('anak_panah') ?>
  <a href="institusi.php?id_laluan=<?= $id_laluan ?>"><?= e($institusi['nama_laluan']) ?></a><?= ikon('anak_panah') ?>
  <span><?= e($institusi['nama_institusi']) ?></span></nav>
<header class="kepala-halaman">
  <h1><?= e($institusi['nama_institusi']) ?></h1>
  <p class="meta-sebaris"><?= ikon('buku') ?><?= count($bidang) ?> bidang
     <?= ikon('pautan') ?><?= e($institusi['sumber_maklumat'] ?: 'Sumber belum dinyatakan') ?>
     <?= ikon('kalendar') ?><?= e(tarikh_papar($institusi['tarikh_semakan'])) ?></p>
</header>

<details class="bantuan">
  <summary><?= ikon('info') ?> Cara mengisi syarat</summary>
  <p>Setiap syarat = <b>sekurang-kurangnya N subjek</b> daripada senarai yang ditanda mencapai <b>gred minimum</b>.
     Bidang layak jika <b>semua</b> syaratnya dipenuhi.</p>
  <p>Contoh "A- dalam 1 dan B dalam 3 daripada Fizik, Matematik Tambahan, Kimia, Matematik" = dua syarat:
     (1) tanda empat subjek, gred A-, bilangan 1; (2) tanda empat subjek yang sama, gred B, bilangan 3.</p>
</details>

<?php foreach ($bidang as $b):
    $syarat = q('SELECT * FROM d5_syarat_kelayakan WHERE id_bidang_laluan = ? ORDER BY id_syarat', [$b['id_bidang_laluan']])->fetchAll();
    $buka = (int)($_GET['buka'] ?? 0) === (int)$b['id_bidang_laluan']; ?>
  <details id="b<?= (int)$b['id_bidang_laluan'] ?>" class="kad bidang-admin <?= $b['status'] === 'aktif' ? '' : 'pudar' ?>"<?= $buka ? ' open' : '' ?>>
    <summary>
      <span class="bidang-nama"><?= e($b['nama_bidang']) ?></span>
      <span class="cip cip-kecil"><?= count($syarat) ?> syarat</span>
      <span class="lencana <?= $b['status'] === 'aktif' ? 'hijau' : 'kelabu' ?>"><?= e(ucfirst($b['status'])) ?></span>
    </summary>

    <div class="bidang-admin-isi">
      <form method="post" class="sebaris kanan">
        <?= medan_csrf() ?><input type="hidden" name="tindakan" value="status_bidang">
        <input type="hidden" name="id_institusi" value="<?= $id_institusi ?>">
        <input type="hidden" name="id_bidang_laluan" value="<?= (int)$b['id_bidang_laluan'] ?>">
        <button class="pautan"><?= $b['status'] === 'aktif' ? 'Nyahaktifkan bidang' : 'Aktifkan bidang' ?></button>
      </form>

      <details class="tambah-syarat">
        <summary><?= ikon('pensel') ?> Butiran bidang</summary>
        <form method="post">
          <?= medan_csrf() ?><input type="hidden" name="tindakan" value="butiran_bidang">
          <input type="hidden" name="id_institusi" value="<?= $id_institusi ?>">
          <input type="hidden" name="id_bidang_laluan" value="<?= (int)$b['id_bidang_laluan'] ?>">
          <label>Nama bidang <input name="nama_bidang" value="<?= e($b['nama_bidang']) ?>" required maxlength="100"></label>
          <div class="grid2">
            <?php foreach (MEDAN_BIDANG as $m => $label): ?>
              <label><?= e($label) ?>
                <?php if (in_array($m, ['kampus', 'kerjaya', 'kemudahan', 'info'], true)): ?>
                  <textarea name="<?= $m ?>" rows="2"><?= e($b[$m]) ?></textarea>
                <?php else: ?>
                  <input name="<?= $m ?>" value="<?= e($b[$m]) ?>" maxlength="<?= $m === 'tempoh' ? 50 : 100 ?>">
                <?php endif; ?></label>
            <?php endforeach; ?>
          </div>
          <button class="butang butang-kecil"><?= ikon('semak') ?> Simpan butiran</button>
        </form>
      </details>

      <table class="jadual">
        <thead><tr><th>Syarat</th><th class="tengah">Gred minimum</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($syarat as $sy):
            $senarai = array_map('trim', explode(',', $sy['subjek']));
            $n = (int)$sy['bilangan_minimum']; ?>
          <tr>
            <td><?php if (count($senarai) === 1): ?><?= e($senarai[0]) ?>
                <?php else: ?><span class="cip cip-kecil">Min. <?= $n ?> daripada</span> <?= e(implode(', ', $senarai)) ?><?php endif; ?></td>
            <td class="tengah"><span class="gred"><?= e($sy['gred_minimum']) ?></span></td>
            <td class="kanan"><form method="post" class="sebaris">
              <?= medan_csrf() ?><input type="hidden" name="tindakan" value="padam_syarat">
              <input type="hidden" name="id_institusi" value="<?= $id_institusi ?>">
              <input type="hidden" name="id_bidang_laluan" value="<?= (int)$b['id_bidang_laluan'] ?>">
              <input type="hidden" name="id_syarat" value="<?= (int)$sy['id_syarat'] ?>">
              <button class="butang butang-ikon merah" title="Padam syarat"><?= ikon('pangkah') ?></button></form></td></tr>
        <?php endforeach; ?>
        <?php if (!$syarat): ?><tr><td colspan="3" class="kosong">Tiada syarat lagi.</td></tr><?php endif; ?>
        </tbody>
      </table>

      <details class="tambah-syarat">
        <summary><?= ikon('tambah') ?> Tambah syarat</summary>
        <form method="post">
          <?= medan_csrf() ?><input type="hidden" name="tindakan" value="tambah_syarat">
          <input type="hidden" name="id_institusi" value="<?= $id_institusi ?>">
          <input type="hidden" name="id_bidang_laluan" value="<?= (int)$b['id_bidang_laluan'] ?>">
          <?php foreach (SUBJEK_KUMPULAN as $kumpulan => $senarai): ?>
            <p class="tajuk-kumpulan"><?= e($kumpulan) ?></p>
            <div class="senarai-tanda">
              <?php foreach ($senarai as $subj): ?>
                <label><input type="checkbox" name="subjek[]" value="<?= e($subj) ?>"> <?= e($subj) ?></label>
              <?php endforeach; ?>
            </div>
          <?php endforeach; ?>
          <div class="sebaris">
            <label>Gred minimum
              <select name="gred_minimum" required><option value="">--</option>
                <?php foreach (GRED_SPM as $g): ?><option><?= e($g) ?></option><?php endforeach; ?></select></label>
            <label>Bilangan minimum
              <input type="number" name="bilangan_minimum" value="1" min="1" max="<?= count(SUBJEK_SPM) ?>" required style="width:90px"></label>
            <button class="butang butang-kecil"><?= ikon('semak') ?> Simpan syarat</button>
          </div>
        </form>
      </details>
    </div>
  </details>
<?php endforeach; ?>

<form method="post" class="kad baris-tambah">
  <?= medan_csrf() ?><input type="hidden" name="tindakan" value="tambah_bidang">
  <input type="hidden" name="id_institusi" value="<?= $id_institusi ?>">
  <input name="nama_bidang" placeholder="Nama bidang baharu" aria-label="Nama bidang baharu" required maxlength="100">
  <button class="butang"><?= ikon('tambah') ?> Tambah bidang</button>
</form>
<?php require __DIR__ . '/../inc/footer.php'; ?>
