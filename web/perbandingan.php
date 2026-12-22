<?php
/*
 * perbandingan.php : perbandingan berpasangan (F06) dan pengiraan pemberat (F07).
 *
 * Aliran:
 *  1. Sepuluh pasangan dibina daripada lima faktor mengikut kedudukan.
 *     Faktor A = kedudukan lebih tinggi, jadi pelajar hanya memilih 1 hingga 9
 *     ("sama atau lebih penting"). Ini hanya mengehadkan antara muka, bukan formula.
 *  2. Jawapan dihantar ke Python (/ahp/pemberat) -> pemberat w, CR dan cadangan.
 *  3. CR <= 0.10  : pemberat disimpan, pelajar ke langkah seterusnya.
 *     CR >  0.10  : sistem menunjukkan pasangan yang paling tidak selaras dan nilai
 *                   yang dicadangkan. Pelajar boleh membetulkan sehingga 3 pusingan.
 *     Selepas 3 pusingan, keputusan tetap dipaparkan dengan nota "kurang konsisten".
 *  Istilah "CR" TIDAK dipaparkan kepada pelajar (B01).
 */
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/python.php';
perlu_peranan('pelajar');
$p = perlu_peringkat(2);
$id_penilaian = (int)$p['id_penilaian'];

// ---- Bina senarai faktor dan pasangan ----
$faktor = faktor_ikut_kedudukan($id_penilaian);     // indeks 0 = kedudukan 1
$n = count($faktor);
$pasangan = [];                                     // [i, j] dengan i < j (i lebih tinggi kedudukannya)
for ($i = 0; $i < $n; $i++) {
    for ($j = $i + 1; $j < $n; $j++) $pasangan[] = [$i, $j];
}

/* Pusingan terakhir yang disimpan dalam D9 (0 jika belum ada). */
function pusingan_terakhir(int $id_penilaian): int
{
    return (int)q('SELECT COALESCE(MAX(pusingan), 0) FROM d9_perbandingan WHERE id_penilaian = ?', [$id_penilaian])->fetchColumn();
}

/* Jawapan pusingan tertentu dalam bentuk [kunci "i-j" => nilai]. */
function jawapan_pusingan(int $id_penilaian, int $pusingan, array $faktor): array
{
    $indeks = [];
    foreach ($faktor as $k => $f) $indeks[$f['id_faktor']] = $k;
    $hasil = [];
    foreach (q('SELECT * FROM d9_perbandingan WHERE id_penilaian = ? AND pusingan = ?', [$id_penilaian, $pusingan]) as $r) {
        $hasil[$indeks[$r['id_faktor_a']] . '-' . $indeks[$r['id_faktor_b']]] = (int)$r['nilai_skala'];
    }
    return $hasil;
}

/* Tukar jawapan kepada format yang diterima oleh Python. */
function format_python(array $jawapan): array
{
    $senarai = [];
    foreach ($jawapan as $kunci => $nilai) {
        [$i, $j] = array_map('intval', explode('-', $kunci));
        $senarai[] = ['i' => $i, 'j' => $j, 'nilai' => $nilai];
    }
    return $senarai;
}

$ralat = '';
$cadangan = null;     // pasangan yang perlu disemak semula
$jawapan = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    semak_csrf();
    // Jika pelajar sudah selesai sebelum ini dan menghantar semula, mulakan semula dari pusingan 1.
    if ($p['status_konsistensi'] !== null) {
        reset_selepas($id_penilaian, 'perbandingan');
    }

    // ---- Baca dan sahkan jawapan ----
    foreach ($pasangan as [$i, $j]) {
        $v = (int)($_POST['nilai']["$i-$j"] ?? 0);
        if ($v < 1 || $v > 9) { $ralat = 'Sila jawab semua pasangan.'; }
        $jawapan["$i-$j"] = $v;
    }

    if (!$ralat) {
        try {
            $hasil = panggil_python('/ahp/pemberat', ['n' => $n, 'jawapan' => format_python($jawapan)]);
            $pusingan = pusingan_terakhir($id_penilaian) + 1;   // 1 = percubaan pertama
            $bil_pembetulan = $pusingan - 1;

            db()->beginTransaction();
            // Simpan jawapan pusingan ini (D9)
            foreach ($pasangan as [$i, $j]) {
                q('INSERT INTO d9_perbandingan (id_penilaian, id_faktor_a, id_faktor_b, nilai_skala, pusingan)
                   VALUES (?, ?, ?, ?, ?)',
                  [$id_penilaian, $faktor[$i]['id_faktor'], $faktor[$j]['id_faktor'], $jawapan["$i-$j"], $pusingan]);
            }
            // CR pertama direkod sekali sahaja (untuk Ujian 2: peratus konsisten pada percubaan pertama)
            if ($pusingan === 1) {
                q('UPDATE d7_penilaian SET cr_pertama = ? WHERE id_penilaian = ?', [round($hasil['cr'], 4), $id_penilaian]);
            }
            q('UPDATE d7_penilaian SET cr_akhir = ?, bil_pusingan = ? WHERE id_penilaian = ?',
              [round($hasil['cr'], 4), $bil_pembetulan, $id_penilaian]);

            $selesai = $hasil['konsisten'] || $bil_pembetulan >= MAKS_PUSINGAN;
            if ($selesai) {
                // Simpan pemberat w ke D8 dan status konsistensi ke D7
                foreach ($faktor as $k => $f) {
                    q('UPDATE d8_penilaian_faktor SET pemberat = ? WHERE id_penilaian_faktor = ?',
                      [round($hasil['pemberat'][$k], 5), $f['id_penilaian_faktor']]);
                }
                q('UPDATE d7_penilaian SET status_konsistensi = ? WHERE id_penilaian = ?',
                  [$hasil['konsisten'] ? 'konsisten' : 'kurang konsisten', $id_penilaian]);
                db()->commit();
                pindah('maklumat.php');
            }
            db()->commit();
            $cadangan = $hasil['cadangan'];
        } catch (RalatPython $ex) {
            if (db()->inTransaction()) db()->rollBack();
            $ralat = $ex->getMessage();
        }
    }
} else {
    // GET: paparkan jawapan pusingan terakhir (jika ada)
    $pt = pusingan_terakhir($id_penilaian);
    if ($pt > 0) {
        $jawapan = jawapan_pusingan($id_penilaian, $pt, $faktor);
        // Jika pelajar meninggalkan halaman semasa pembetulan, kira semula cadangan.
        if ($p['status_konsistensi'] === null) {
            try {
                $hasil = panggil_python('/ahp/pemberat', ['n' => $n, 'jawapan' => format_python($jawapan)]);
                $cadangan = $hasil['konsisten'] ? null : $hasil['cadangan'];
            } catch (RalatPython $ex) {
                $ralat = $ex->getMessage();
            }
        }
    }
}

$bil_pembetulan_semasa = max(0, pusingan_terakhir($id_penilaian) - 1);
$p = penilaian_semasa((int)$_SESSION['id_pengguna']);

$tajuk = 'Perbandingan faktor';
require __DIR__ . '/inc/header.php';
?>
<?= kepala_langkah(3, 'Banding faktor', 'Faktor kiri lebih tinggi kedudukannya. Pilih sejauh mana ia <strong>lebih penting</strong> daripada faktor kanan.') ?>

<?php if ($ralat): ?><div class="mesej mesej-ralat"><?= ikon('amaran') ?><span><?= e($ralat) ?></span></div><?php endif; ?>

<?php if ($cadangan):
    $a = $faktor[$cadangan['i']]['nama_faktor'];
    $b = $faktor[$cadangan['j']]['nama_faktor']; ?>
  <div class="mesej mesej-amaran"><?= ikon('amaran') ?><span>
    <strong>Jawapan anda belum selaras.</strong>
    Semak pasangan <strong><?= e($a) ?></strong> &ndash; <strong><?= e($b) ?></strong>:
    anda memilih <?= (int)$cadangan['nilai_semasa'] ?>, cadangan <strong><?= (int)$cadangan['nilai_cadangan'] ?></strong>
    (<?= e(SKALA_PERBANDINGAN[(int)$cadangan['nilai_cadangan']]) ?>).
    <small class="pusingan">Semakan <?= $bil_pembetulan_semasa + 1 ?> / <?= MAKS_PUSINGAN ?></small></span>
  </div>
<?php elseif ($p['status_konsistensi'] !== null): ?>
  <div class="mesej mesej-info"><?= ikon('info') ?><span>Langkah ini sudah selesai. Hantar semula = perbandingan baharu.
    <a href="maklumat.php">Ke langkah 4</a></span></div>
<?php endif; ?>

<form method="post" class="kad">
  <?= medan_csrf() ?>
  <div class="legenda-skala"><span>1 Sama penting</span><span class="legenda-garis"></span><span>9 Amat lebih penting</span></div>
  <div class="grid-pasangan">
  <?php foreach ($pasangan as $no => [$i, $j]):
      $kunci = "$i-$j";
      $pilih = $jawapan[$kunci] ?? 1;
      $sorot = $cadangan && $cadangan['i'] == $i && $cadangan['j'] == $j; ?>
    <div class="pasangan <?= $sorot ? 'sorot' : '' ?>">
      <div class="pasangan-tajuk">
        <span class="faktor-a"><?= ikon_faktor((int)$faktor[$i]['id_faktor']) ?><?= e($faktor[$i]['nama_faktor']) ?></span>
        <span class="lawan">vs</span>
        <span class="faktor-b"><?= e($faktor[$j]['nama_faktor']) ?><?= ikon_faktor((int)$faktor[$j]['id_faktor']) ?></span>
      </div>
      <div class="bar-skala" data-a="<?= e($faktor[$i]['nama_faktor']) ?>" data-b="<?= e($faktor[$j]['nama_faktor']) ?>">
        <?php for ($v = 1; $v <= 9; $v++): ?>
          <label title="<?= e(SKALA_PERBANDINGAN[$v]) ?>">
            <input type="radio" name="nilai[<?= $kunci ?>]" value="<?= $v ?>" <?= $v === $pilih ? 'checked' : '' ?>>
            <span<?= $sorot && $v === (int)$cadangan['nilai_cadangan'] ? ' class="dicadang"' : '' ?>><?= $v ?></span>
          </label>
        <?php endfor; ?>
      </div>
      <div class="penerangan-skala"></div>
    </div>
  <?php endforeach; ?>
  </div>
  <div class="kaki-borang"><span></span><button class="butang">Hantar jawapan <?= ikon('anak_panah') ?></button></div>
</form>
<?php require __DIR__ . '/inc/footer.php'; ?>
