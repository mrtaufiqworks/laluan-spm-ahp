<?php
/*
 * admin/institusi.php : urus institusi (D12) di bawah satu laluan (F11).
 * Contoh: laluan Asasi -> UiTM, UM.
 * Setiap institusi ada senarai bidang (bidang.php).
 */
require_once __DIR__ . '/../inc/auth.php';
perlu_peranan('admin');

$id_laluan = (int)($_GET['id_laluan'] ?? $_POST['id_laluan'] ?? 0);
$laluan = q('SELECT * FROM d3_laluan WHERE id_laluan = ?', [$id_laluan])->fetch();
if (!$laluan) pindah('admin/laluan.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    semak_csrf();
    $tindakan = $_POST['tindakan'] ?? '';
    $id_institusi = (int)($_POST['id_institusi'] ?? 0);

    // Pastikan institusi yang diubah memang milik laluan ini.
    if ($id_institusi && !q('SELECT 1 FROM d12_institusi WHERE id_institusi = ? AND id_laluan = ?', [$id_institusi, $id_laluan])->fetch()) {
        http_response_code(400); exit('Institusi tidak sah.');
    }

    $nama = trim($_POST['nama_institusi'] ?? '');
    if ($tindakan === 'tambah' && $nama !== '') {
        q('INSERT INTO d12_institusi (id_laluan, nama_institusi) VALUES (?, ?)', [$id_laluan, mb_substr($nama, 0, 150)]);
        set_mesej('berjaya', 'Institusi ditambah.');
    } elseif ($tindakan === 'nama' && $nama !== '') {
        q('UPDATE d12_institusi SET nama_institusi = ? WHERE id_institusi = ?', [mb_substr($nama, 0, 150), $id_institusi]);
        set_mesej('berjaya', 'Nama institusi dikemas kini.');
    } elseif ($tindakan === 'status') {
        // Institusi tidak aktif: semua bidangnya tidak digunakan dalam tapisan kelayakan.
        q("UPDATE d12_institusi SET status = CASE WHEN status = 'aktif' THEN 'tidak aktif' ELSE 'aktif' END
           WHERE id_institusi = ?", [$id_institusi]);
        set_mesej('berjaya', 'Status institusi dikemas kini.');
    }
    pindah('admin/institusi.php?id_laluan=' . $id_laluan);
}

$institusi = q('SELECT i.*, (SELECT COUNT(*) FROM d4_bidang_laluan b WHERE b.id_institusi = i.id_institusi) AS bil_bidang
                FROM d12_institusi i WHERE i.id_laluan = ? ORDER BY i.nama_institusi', [$id_laluan])->fetchAll();

$tajuk = 'Institusi';
require __DIR__ . '/../inc/header.php';
?>
<nav class="remah"><a href="laluan.php">Laluan</a><?= ikon('anak_panah') ?><span><?= e($laluan['nama_laluan']) ?></span></nav>
<header class="kepala-halaman"><h1>Institusi <?= e($laluan['nama_laluan']) ?></h1>
  <p class="meta-sebaris"><?= ikon('pautan') ?><?= e($laluan['sumber_maklumat'] ?: 'Sumber belum dinyatakan') ?>
     <?= ikon('kalendar') ?><?= e(tarikh_papar($laluan['tarikh_semakan'])) ?>
     <a href="laluan.php?edit=<?= $id_laluan ?>"><?= ikon('pensel') ?></a></p></header>

<div class="kad">
<table class="jadual">
  <thead><tr><th>Institusi</th><th class="tengah">Bidang</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($institusi as $i): ?>
    <tr>
      <td>
        <form method="post" class="sebaris lebar">
          <?= medan_csrf() ?><input type="hidden" name="tindakan" value="nama">
          <input type="hidden" name="id_laluan" value="<?= $id_laluan ?>">
          <input type="hidden" name="id_institusi" value="<?= (int)$i['id_institusi'] ?>">
          <input name="nama_institusi" value="<?= e($i['nama_institusi']) ?>" aria-label="Nama institusi" required maxlength="150">
          <button class="butang butang-ikon" title="Simpan nama"><?= ikon('semak') ?></button>
        </form>
      </td>
      <td class="tengah"><span class="cip"><?= (int)$i['bil_bidang'] ?></span></td>
      <td><span class="lencana <?= $i['status'] === 'aktif' ? 'hijau' : 'kelabu' ?>"><?= e(ucfirst($i['status'])) ?></span></td>
      <td class="tindakan">
        <a class="butang butang-kecil" href="bidang.php?id_institusi=<?= (int)$i['id_institusi'] ?>">Bidang &amp; syarat</a>
        <form method="post" class="sebaris">
          <?= medan_csrf() ?><input type="hidden" name="tindakan" value="status">
          <input type="hidden" name="id_laluan" value="<?= $id_laluan ?>">
          <input type="hidden" name="id_institusi" value="<?= (int)$i['id_institusi'] ?>">
          <button class="pautan"><?= $i['status'] === 'aktif' ? 'Nyahaktifkan' : 'Aktifkan' ?></button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$institusi): ?><tr><td colspan="4" class="kosong">Tiada institusi lagi.</td></tr><?php endif; ?>
  </tbody>
</table>

<form method="post" class="baris-tambah">
  <?= medan_csrf() ?><input type="hidden" name="tindakan" value="tambah">
  <input type="hidden" name="id_laluan" value="<?= $id_laluan ?>">
  <input name="nama_institusi" placeholder="Nama institusi baharu" aria-label="Nama institusi baharu" required maxlength="150">
  <button class="butang"><?= ikon('tambah') ?> Tambah institusi</button>
</form>
</div>
<?php require __DIR__ . '/../inc/footer.php'; ?>
