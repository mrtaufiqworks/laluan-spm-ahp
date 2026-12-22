<?php
/* daftar.php : pendaftaran akaun pelajar (F01) */
require_once __DIR__ . '/inc/auth.php';

$ralat = [];
$nama = $emel = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    semak_csrf();
    $nama  = trim($_POST['nama'] ?? '');
    $emel  = strtolower(trim($_POST['emel'] ?? ''));
    $kata  = $_POST['kata_laluan'] ?? '';
    $ulang = $_POST['ulang_kata_laluan'] ?? '';

    // Pengesahan input
    if ($nama === '' || mb_strlen($nama) > 100) $ralat[] = 'Nama wajib diisi (maksimum 100 aksara).';
    if (!filter_var($emel, FILTER_VALIDATE_EMAIL)) $ralat[] = 'Format e-mel tidak sah.';
    if (strlen($kata) < 8) $ralat[] = 'Kata laluan mesti sekurang-kurangnya 8 aksara.';
    if ($kata !== $ulang) $ralat[] = 'Pengesahan kata laluan tidak sepadan.';

    // E-mel mesti unik (satu e-mel, satu akaun)
    if (!$ralat && q('SELECT 1 FROM d1_pengguna WHERE emel = ?', [$emel])->fetch()) {
        $ralat[] = 'E-mel ini telah didaftarkan.';
    }

    if (!$ralat) {
        // password_hash: kata laluan disimpan dalam bentuk cincang, bukan teks asal (B02).
        q("INSERT INTO d1_pengguna (nama, emel, kata_laluan, peranan, tarikh_daftar)
           VALUES (?, ?, ?, 'pelajar', ?)",
          [$nama, $emel, password_hash($kata, PASSWORD_DEFAULT), sekarang()]);
        set_mesej('berjaya', 'Pendaftaran berjaya. Sila log masuk.');
        pindah('log_masuk.php');
    }
}

$tajuk = 'Daftar';
$kelas_badan = 'halaman-tetamu';
require __DIR__ . '/inc/header.php';
?>
<div class="kad kad-tetamu">
  <a class="balik" href="index.php"><?= ikon('kembali') ?></a>
  <div class="kad-tetamu-ikon"><?= ikon('tambah_pengguna') ?></div>
  <h1>Daftar akaun</h1>
  <?php foreach ($ralat as $r): ?><div class="mesej mesej-ralat"><?= ikon('amaran') ?><span><?= e($r) ?></span></div><?php endforeach; ?>
  <form method="post">
    <?= medan_csrf() ?>
    <label class="medan-ikon"><?= ikon('pengguna') ?><input name="nama" value="<?= e($nama) ?>" placeholder="Nama penuh" aria-label="Nama penuh" required maxlength="100"></label>
    <label class="medan-ikon"><?= ikon('emel') ?><input type="email" name="emel" value="<?= e($emel) ?>" placeholder="E-mel" aria-label="E-mel" required maxlength="100"></label>
    <label class="medan-ikon"><?= ikon('kunci') ?><input type="password" name="kata_laluan" placeholder="Kata laluan (min. 8 aksara)" aria-label="Kata laluan" required minlength="8"></label>
    <label class="medan-ikon"><?= ikon('kunci') ?><input type="password" name="ulang_kata_laluan" placeholder="Sahkan kata laluan" aria-label="Sahkan kata laluan" required minlength="8"></label>
    <button class="butang butang-penuh">Daftar</button>
  </form>
  <p class="kaki-kad">Sudah ada akaun? <a href="log_masuk.php">Log masuk</a></p>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
