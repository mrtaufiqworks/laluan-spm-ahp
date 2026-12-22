<?php
/*
 * gred.php : pelajar memasukkan keputusan SPM (F04, bahagian input).
 * Selepas disimpan, sistem terus menjalankan tapisan kelayakan (Peringkat 1).
 */
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/python.php';
perlu_peranan('pelajar');
$id_pengguna = (int)$_SESSION['id_pengguna'];
$ralat = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    semak_csrf();
    // Borang menghantar dua senarai selari: subjek[] dan gred[]
    $gred_pelajar = [];
    foreach ($_POST['subjek'] ?? [] as $k => $subjek) {
        $gred = $_POST['gred'][$k] ?? '';
        if ($subjek === '' && $gred === '') continue;          // baris kosong diabaikan
        if (!in_array($subjek, SUBJEK_SPM, true) || !in_array($gred, GRED_SPM, true)) {
            $ralat[] = 'Subjek atau gred tidak sah pada baris ' . ($k + 1) . '.';
            continue;
        }
        if (isset($gred_pelajar[$subjek])) {
            $ralat[] = "Subjek $subjek dimasukkan lebih daripada sekali.";
        }
        $gred_pelajar[$subjek] = $gred;
    }
    if (count($gred_pelajar) < 6) $ralat[] = 'Sila masukkan sekurang-kurangnya enam subjek SPM.';

    if (!$ralat) {
        try {
            // ---- 1. Kumpul laluan aktif, bidang aktif dan syarat (D3, D4, D5) ----
            $laluan = [];
            foreach (q("SELECT id_laluan, nama_laluan FROM d3_laluan WHERE status = 'aktif' ORDER BY id_laluan")->fetchAll() as $l) {
                // Bidang aktif bagi institusi aktif di bawah laluan ini (D12 + D4).
                // Nama dihantar sebagai "Institusi – Bidang" supaya sebab tidak layak jelas.
                $bidang = q("SELECT b.id_bidang_laluan, b.nama_bidang, i.nama_institusi
                             FROM d4_bidang_laluan b JOIN d12_institusi i ON i.id_institusi = b.id_institusi
                             WHERE i.id_laluan = ? AND i.status = 'aktif' AND b.status = 'aktif'
                             ORDER BY i.nama_institusi, b.nama_bidang", [$l['id_laluan']])->fetchAll();
                foreach ($bidang as &$b) {
                    $b['nama_bidang'] = $b['nama_institusi'] . ' – ' . $b['nama_bidang'];
                    unset($b['nama_institusi']);
                    $b['syarat'] = q('SELECT subjek, gred_minimum, bilangan_minimum FROM d5_syarat_kelayakan WHERE id_bidang_laluan = ?',
                                     [$b['id_bidang_laluan']])->fetchAll();
                }
                unset($b);
                $l['bidang'] = $bidang;
                $laluan[] = $l;
            }

            // ---- 2. Hantar ke Python untuk tapisan kelayakan ----
            $hasil = panggil_python('/kelayakan', ['gred' => $gred_pelajar, 'laluan' => $laluan]);

            // ---- 3. Simpan semua dalam satu transaksi (semua berjaya atau semua dibatalkan) ----
            db()->beginTransaction();
            // D2: gantikan keputusan SPM lama
            q('DELETE FROM d2_keputusan_spm WHERE id_pengguna = ?', [$id_pengguna]);
            foreach ($gred_pelajar as $subjek => $gred) {
                q('INSERT INTO d2_keputusan_spm (id_pengguna, subjek, gred) VALUES (?, ?, ?)', [$id_pengguna, $subjek, $gred]);
            }
            // D7: penilaian lama dipadam (data D8 hingga D11 ikut terpadam melalui ON DELETE CASCADE)
            q('DELETE FROM d7_penilaian WHERE id_pengguna = ?', [$id_pengguna]);
            q('INSERT INTO d7_penilaian (id_pengguna, bil_pusingan) VALUES (?, 0)', [$id_pengguna]);
            $id_penilaian = (int)db()->lastInsertId();
            // D11: status kelayakan setiap laluan (bidang_layak = ID bidang yang layak)
            foreach ($hasil['hasil'] as $h) {
                q('INSERT INTO d11_hasil_cadangan (id_penilaian, id_laluan, status_kelayakan, bidang_layak, sebab_tidak_layak)
                   VALUES (?, ?, ?, ?, ?)',
                  [$id_penilaian, $h['id_laluan'], $h['status_kelayakan'],
                   implode(',', $h['id_bidang_layak']), implode(' | ', $h['sebab_tidak_layak'])]);
            }
            db()->commit();
            pindah('kelayakan.php');
        } catch (RalatPython $ex) {
            $ralat[] = $ex->getMessage();
        } catch (Throwable $ex) {
            if (db()->inTransaction()) db()->rollBack();
            throw $ex;
        }
    }
    // Jika ada ralat, kekalkan input pelajar dalam borang.
    $baris = [];
    foreach ($_POST['subjek'] ?? [] as $k => $s) $baris[] = ['subjek' => $s, 'gred' => $_POST['gred'][$k] ?? ''];
} else {
    // Paparkan keputusan yang pernah disimpan (jika ada)
    $baris = q('SELECT subjek, gred FROM d2_keputusan_spm WHERE id_pengguna = ? ORDER BY id_keputusan', [$id_pengguna])->fetchAll();
}

// Sediakan sekurang-kurangnya 10 baris borang
while (count($baris) < 10) $baris[] = ['subjek' => '', 'gred' => ''];

$tajuk = 'Keputusan SPM';
require __DIR__ . '/inc/header.php';
?>
<?= kepala_langkah(1, 'Keputusan SPM', 'Pilih subjek dan gred anda (sekurang-kurangnya 6 subjek).') ?>
<?php foreach ($ralat as $r): ?><div class="mesej mesej-ralat"><?= ikon('amaran') ?><span><?= e($r) ?></span></div><?php endforeach; ?>

<form method="post" class="kad">
  <?= medan_csrf() ?>
  <table class="jadual jadual-gred" id="jadual-gred">
    <thead><tr><th>#</th><th>Subjek</th><th>Gred</th></tr></thead>
    <tbody>
    <?php foreach ($baris as $k => $b): ?>
      <tr>
        <td><?= $k + 1 ?></td>
        <td><select name="subjek[]">
              <option value="">Pilih subjek</option>
              <?php foreach (SUBJEK_KUMPULAN as $kumpulan => $senarai): ?>
                <optgroup label="<?= e($kumpulan) ?>">
                <?php foreach ($senarai as $s): ?>
                  <option <?= $s === $b['subjek'] ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
                </optgroup>
              <?php endforeach; ?>
            </select></td>
        <td><select name="gred[]">
              <option value="">--</option>
              <?php foreach (GRED_SPM as $g): ?>
                <option <?= $g === $b['gred'] ? 'selected' : '' ?>><?= e($g) ?></option>
              <?php endforeach; ?>
            </select></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <div class="kaki-borang">
    <button type="button" class="butang butang-kedua" id="tambah-baris"><?= ikon('tambah') ?> Tambah subjek</button>
    <button class="butang">Simpan dan semak kelayakan <?= ikon('anak_panah') ?></button>
  </div>
  <p class="nota"><?= ikon('info') ?> Simpan semula akan memulakan semula penilaian anda.</p>
</form>
<?php require __DIR__ . '/inc/footer.php'; ?>
