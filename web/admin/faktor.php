<?php
/*
 * admin/faktor.php : kemas kini nama dan penerangan faktor (F12).
 * Bilangan faktor kekal lima kerana struktur matriks AHP (n = 5, RI = 1.12)
 * dan kajian temu bual berasaskan lima faktor ini. Admin tidak boleh menambah faktor.
 */
require_once __DIR__ . '/../inc/auth.php';
perlu_peranan('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    semak_csrf();
    foreach ($_POST['faktor'] ?? [] as $id => $f) {
        $nama = trim($f['nama_faktor'] ?? '');
        if ($nama === '') continue;
        q('UPDATE d6_faktor SET nama_faktor = ?, penerangan = ? WHERE id_faktor = ?',
          [mb_substr($nama, 0, 50), trim($f['penerangan'] ?? ''), (int)$id]);
    }
    set_mesej('berjaya', 'Maklumat faktor dikemas kini.');
    pindah('admin/faktor.php');
}

$faktor = q('SELECT * FROM d6_faktor ORDER BY id_faktor')->fetchAll();
$tajuk = 'Urus faktor';
require __DIR__ . '/../inc/header.php';
?>
<header class="kepala-halaman"><h1>Urus faktor</h1><p>Lima faktor ini tetap. Hanya nama dan penerangan boleh diubah.</p></header>
<form method="post" class="kad">
  <?= medan_csrf() ?>
  <table class="jadual jadual-borang">
    <thead><tr><th></th><th>Nama faktor</th><th>Penerangan</th></tr></thead>
    <tbody>
    <?php foreach ($faktor as $f): $id = (int)$f['id_faktor']; ?>
      <tr>
        <td><span class="faktor-ikon kecil"><?= ikon_faktor($id) ?></span></td>
        <td><input name="faktor[<?= $id ?>][nama_faktor]" value="<?= e($f['nama_faktor']) ?>" aria-label="Nama faktor <?= $id ?>" required maxlength="50"></td>
        <td><input name="faktor[<?= $id ?>][penerangan]" value="<?= e($f['penerangan']) ?>" aria-label="Penerangan faktor <?= $id ?>"></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <div class="kaki-borang"><span></span><button class="butang"><?= ikon('semak') ?> Simpan</button></div>
</form>
<?php require __DIR__ . '/../inc/footer.php'; ?>
