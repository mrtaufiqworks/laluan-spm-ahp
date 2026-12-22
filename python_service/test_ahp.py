"""
test_ahp.py
===========
Ujian padanan pengiraan (bahagian 3.2.5, Ujian 1).

Ujian ini membandingkan hasil sistem dengan nilai dalam tesis:
  - Jadual 3.4: nilai r = 1.00, 0.60, 0.35, 0.20, 0.13 dan CR = 0.010
  - Jadual 3.5: w = 0.419, 0.263, 0.160, 0.097, 0.062, lambda_maks = 5.068, CR = 0.015
  - Jadual 3.6: skor X = 0.687, Y = 0.681, Z = 0.585

Cara menjalankan:
  python -m unittest -v test_ahp.py
"""

import unittest

import ahp
import kelayakan


def jawapan_jadual_3_5():
    """
    Jawapan pelajar contoh dalam Jadual 3.5.
    Susunan faktor: 0 Kos, 1 Minat, 2 Pekerjaan, 3 Ibu bapa, 4 Lokasi.
    """
    nilai = {(0, 1): 2, (0, 2): 3, (0, 3): 4, (0, 4): 5,
             (1, 2): 2, (1, 3): 3, (1, 4): 4,
             (2, 3): 2, (2, 4): 3,
             (3, 4): 2}
    return [(i, j, v) for (i, j), v in nilai.items()]


class UjianNilaiTahap(unittest.TestCase):
    def test_nilai_r_sama_dengan_jadual_3_4(self):
        r, w, lambda_maks, cr = ahp.kira_nilai_r_daripada_matriks()
        self.assertEqual(r, ahp.NILAI_R)                      # 1.00, 0.60, 0.35, 0.20, 0.13
        self.assertAlmostEqual(w[0], 0.437, places=3)         # pemberat tahap 5
        self.assertAlmostEqual(lambda_maks, 5.043, places=3)
        self.assertAlmostEqual(cr, 0.010, places=3)


class UjianPemberat(unittest.TestCase):
    def test_jadual_3_5(self):
        h = ahp.kira_pemberat(5, jawapan_jadual_3_5())
        for dapat, jangka in zip(h["pemberat"], [0.419, 0.263, 0.160, 0.097, 0.062]):
            self.assertAlmostEqual(dapat, jangka, places=3)
        self.assertAlmostEqual(h["lambda_maks"], 5.068, places=3)
        self.assertAlmostEqual(h["ci"], 0.017, places=3)
        self.assertAlmostEqual(h["cr"], 0.015, places=3)
        self.assertTrue(h["konsisten"])
        self.assertIsNone(h["cadangan"])

    def test_jawapan_bercanggah_beri_cadangan(self):
        # Kos 9x minat, minat 9x pekerjaan, tetapi kos hanya 2x pekerjaan (bercanggah).
        jawapan = [(0, 1, 9), (0, 2, 2), (0, 3, 7), (0, 4, 8), (1, 2, 9),
                   (1, 3, 5), (1, 4, 7), (2, 3, 3), (2, 4, 5), (3, 4, 3)]
        h = ahp.kira_pemberat(5, jawapan)
        self.assertFalse(h["konsisten"])
        self.assertGreater(h["cr"], 0.10)
        self.assertIsNotNone(h["cadangan"])
        self.assertIn(h["cadangan"]["nilai_cadangan"], ahp.SKALA_SAATY)


class UjianSkor(unittest.TestCase):
    def test_jadual_3_6(self):
        w = [0.419, 0.263, 0.160, 0.097, 0.062]
        tahap = {"X": [5, 3, 4, 4, 3], "Y": [4, 5, 4, 3, 4], "Z": [3, 4, 5, 4, 5]}
        hasil = {h["id_laluan"]: h for h in ahp.kira_skor(w, tahap)}
        self.assertAlmostEqual(hasil["X"]["skor"], 0.687, places=3)
        self.assertAlmostEqual(hasil["Y"]["skor"], 0.681, delta=0.001)   # 0.6816 (tesis: 0.681 selepas pembundaran)
        self.assertAlmostEqual(hasil["Z"]["skor"], 0.585, places=3)
        self.assertEqual(hasil["X"]["kedudukan"], 1)
        self.assertEqual(hasil["Y"]["kedudukan"], 2)
        self.assertEqual(hasil["Z"]["kedudukan"], 3)


class UjianKelayakan(unittest.TestCase):
    def setUp(self):
        self.laluan = [{
            "id_laluan": 1, "nama_laluan": "Contoh",
            "bidang": [
                {"id_bidang_laluan": 1, "nama_bidang": "Sains Hayat",
                 "syarat": [{"subjek": "Biologi", "gred_minimum": "B"}]},
                {"id_bidang_laluan": 2, "nama_bidang": "Kejuruteraan",
                 "syarat": [{"subjek": "Matematik Tambahan", "gred_minimum": "B"},
                            {"subjek": "Fizik", "gred_minimum": "B"}]},
            ]}]

    def test_layak_jika_satu_bidang_layak(self):
        h = kelayakan.tapis_laluan({"Biologi": "A", "Matematik Tambahan": "C", "Fizik": "A"}, self.laluan)
        self.assertEqual(h[0]["status_kelayakan"], "layak")
        self.assertEqual(h[0]["bidang_layak"], ["Sains Hayat"])

    def test_tidak_layak_dengan_sebab(self):
        h = kelayakan.tapis_laluan({"Biologi": "C", "Matematik Tambahan": "C", "Fizik": "B"}, self.laluan)
        self.assertEqual(h[0]["status_kelayakan"], "tidak layak")
        self.assertTrue(any("Matematik Tambahan" in s for s in h[0]["sebab_tidak_layak"]))


class UjianSyaratBerkumpulan(unittest.TestCase):
    """Syarat jenis "A- dalam 1 DAN B dalam 3 daripada senarai"."""
    SENARAI = "Fizik, Matematik Tambahan, Kimia, Matematik"

    def syarat(self, n_b):
        return [{"subjek": self.SENARAI, "gred_minimum": "A-", "bilangan_minimum": 1},
                {"subjek": self.SENARAI, "gred_minimum": "B", "bilangan_minimum": n_b}]

    def test_layak(self):
        gred = {"Fizik": "A", "Matematik Tambahan": "B", "Kimia": "B+", "Matematik": "C"}
        self.assertTrue(kelayakan.semak_bidang(gred, self.syarat(3))[0])

    def test_tiada_a_tolak(self):
        gred = {"Fizik": "B+", "Matematik Tambahan": "B", "Kimia": "B+", "Matematik": "B"}
        layak, sebab = kelayakan.semak_bidang(gred, self.syarat(3))
        self.assertFalse(layak)
        self.assertIn("A- dalam 1 daripada", sebab[0])

    def test_tafsiran_empat_subjek(self):
        # Matematik C: lulus jika N = 3, gagal jika N = 4
        gred = {"Fizik": "A", "Matematik Tambahan": "B", "Kimia": "B+", "Matematik": "C"}
        self.assertTrue(kelayakan.semak_bidang(gred, self.syarat(3))[0])
        self.assertFalse(kelayakan.semak_bidang(gred, self.syarat(4))[0])

    def test_syarat_lama_tanpa_bilangan(self):
        self.assertTrue(kelayakan.semak_bidang({"Biologi": "A"}, [{"subjek": "Biologi", "gred_minimum": "B"}])[0])


if __name__ == "__main__":
    unittest.main()
