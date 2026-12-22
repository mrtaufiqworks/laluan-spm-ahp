"""
ahp.py
======
Semua pengiraan AHP (Proses Hierarki Analitis) dalam sistem.

Fail ini TIDAK tahu apa-apa tentang pangkalan data atau laman web.
Ia hanya menerima nombor dan memulangkan nombor. Ini memudahkan ujian
(lihat test_ahp.py) kerana kita boleh terus membandingkan hasil dengan
Jadual 3.4, 3.5 dan 3.6 dalam tesis.

Rujukan tesis:
  - Bahagian 3.2.1  Pemberat faktor (vektor eigen, Persamaan 3.1 dan 3.2)
  - Bahagian 3.2.2  Nisbah konsistensi (Persamaan 3.3 dan 3.4)
  - Bahagian 3.2.3  Panduan pembetulan jawapan (Persamaan 3.5)
  - Bahagian 3.2.4  Skor laluan menggunakan penarafan (Persamaan 3.6)
"""

import math
import numpy as np

# ---------------------------------------------------------------------------
# Pemalar (nilai tetap)
# ---------------------------------------------------------------------------

# Indeks rawak (RI) Saaty mengikut saiz matriks n.
# Projek ini sentiasa menggunakan n = 5, maka RI = 1.12 (Jadual 3.2).
RI = {1: 0.0, 2: 0.0, 3: 0.58, 4: 0.90, 5: 1.12, 6: 1.24, 7: 1.32, 8: 1.41, 9: 1.45}

# Ambang nisbah konsistensi. CR <= 0.10 dianggap konsisten.
AMBANG_CR = 0.10

# Bilangan maksimum pusingan pembetulan (bahagian 3.2.3).
MAKS_PUSINGAN_PEMBETULAN = 3

# Matriks perbandingan tahap kesesuaian (Jadual 3.4).
# Baris dan lajur disusun: tahap 5, 4, 3, 2, 1.
# Nilai ini ditetapkan SEKALI oleh pembangun, bukan oleh pelajar.
MATRIKS_TAHAP = np.array([
    [1,   2,   3,   5,   6],
    [1/2, 1,   2,   3,   5],
    [1/3, 1/2, 1,   2,   3],
    [1/5, 1/3, 1/2, 1,   2],
    [1/6, 1/5, 1/3, 1/2, 1],
])

# Nilai keutamaan tahap r (hasil Jadual 3.4, dibundarkan 2 tempat perpuluhan).
# Disimpan sebagai tetapan tetap. test_ahp.py menyemak bahawa nilai ini
# memang sama dengan hasil pengiraan semula daripada MATRIKS_TAHAP.
NILAI_R = {5: 1.00, 4: 0.60, 3: 0.35, 2: 0.20, 1: 0.13}


# ---------------------------------------------------------------------------
# 1. Bina matriks perbandingan daripada jawapan pelajar
# ---------------------------------------------------------------------------

def bina_matriks(n, jawapan):
    """
    Bina matriks perbandingan berpasangan A (n x n).

    jawapan: senarai tuple (i, j, nilai)
        i, j  = indeks faktor (0 hingga n-1)
        nilai = berapa kali faktor i lebih penting daripada faktor j (1 hingga 9)

    Peraturan matriks AHP:
        a_ii = 1           (faktor dibandingkan dengan dirinya sendiri)
        a_ij = nilai       (jawapan pelajar)
        a_ji = 1 / nilai   (salingan, pelajar tidak perlu menjawab dua kali)
    """
    A = np.ones((n, n))
    for i, j, nilai in jawapan:
        A[i, j] = float(nilai)
        A[j, i] = 1.0 / float(nilai)
    return A


# ---------------------------------------------------------------------------
# 2. Pemberat menggunakan vektor eigen (Persamaan 3.1 dan 3.2)
# ---------------------------------------------------------------------------

def pemberat_eigen(A):
    """
    Kira pemberat w dan lambda maksimum bagi matriks A.

    Aw = lambda_maks * w   (Persamaan 3.1)
    jumlah w = 1           (Persamaan 3.2)

    NumPy mengira semua nilai eigen. Kita ambil yang terbesar (lambda_maks)
    dan vektor eigen yang sepadan, kemudian normalkan supaya jumlahnya 1.
    """
    nilai_eigen, vektor_eigen = np.linalg.eig(A)
    k = int(np.argmax(nilai_eigen.real))          # indeks nilai eigen terbesar
    lambda_maks = float(nilai_eigen[k].real)
    w = np.abs(vektor_eigen[:, k].real)            # abs: vektor boleh keluar bertanda negatif
    w = w / w.sum()                                # normalkan: jumlah = 1
    return w, lambda_maks


# ---------------------------------------------------------------------------
# 3. Nisbah konsistensi (Persamaan 3.3 dan 3.4)
# ---------------------------------------------------------------------------

def konsistensi(lambda_maks, n):
    """
    CI = (lambda_maks - n) / (n - 1)   (Persamaan 3.3)
    CR = CI / RI                       (Persamaan 3.4)
    """
    ci = (lambda_maks - n) / (n - 1)
    cr = ci / RI[n] if RI[n] > 0 else 0.0
    # Ralat pembundaran kecil boleh memberi nilai negatif yang sangat kecil.
    ci = max(ci, 0.0)
    cr = max(cr, 0.0)
    return ci, cr


# ---------------------------------------------------------------------------
# 4. Panduan pembetulan (Persamaan 3.5)
# ---------------------------------------------------------------------------

# Nilai skala yang dibenarkan pada bar skala (1 hingga 9).
SKALA_SAATY = [1, 2, 3, 4, 5, 6, 7, 8, 9]


def nilai_skala_terdekat(nisbah):
    """
    Cari nilai skala Saaty (1 hingga 9) yang paling hampir dengan nisbah w_i / w_j.

    Jarak diukur dalam skala log, kerana skala AHP ialah skala nisbah:
    beza antara 1 dan 2 (dua kali ganda) lebih bermakna daripada beza antara 8 dan 9.

    Bar skala dalam antara muka dihadkan supaya faktor yang lebih tinggi
    kedudukannya sentiasa sama penting atau lebih penting (bahagian 3.2.1).
    Maka cadangan juga dihadkan kepada 1 hingga 9.
    """
    nisbah = max(nisbah, 1e-9)
    return min(SKALA_SAATY, key=lambda s: abs(math.log(s) - math.log(nisbah)))


def pasangan_paling_tidak_selaras(A, w, pasangan):
    """
    Cari pasangan faktor yang paling bercanggah dengan jawapan lain.

    e_ij = | ln( a_ij * w_j / w_i ) |   (Persamaan 3.5)

    Jika jawapan selaras sepenuhnya, a_ij = w_i / w_j, maka e_ij = ln(1) = 0.
    Semakin besar e_ij, semakin jawapan itu bercanggah dengan jawapan yang lain.

    pasangan: senarai (i, j) yang dijawab oleh pelajar.
    Pulangkan: (i, j, ralat, nilai_cadangan)
    """
    terbaik = None
    for i, j in pasangan:
        e = abs(math.log(A[i, j] * w[j] / w[i]))
        if terbaik is None or e > terbaik[2]:
            cadangan = nilai_skala_terdekat(w[i] / w[j])
            terbaik = (i, j, e, cadangan)
    return terbaik


def kira_pemberat(n, jawapan):
    """
    Fungsi utama untuk Peringkat 2 (bahagian pertama).

    Menerima jawapan perbandingan pelajar dan memulangkan:
      - pemberat w bagi setiap faktor
      - lambda_maks, CI, CR
      - sama ada konsisten
      - cadangan pembetulan (jika tidak konsisten)
    """
    A = bina_matriks(n, jawapan)
    w, lambda_maks = pemberat_eigen(A)
    ci, cr = konsistensi(lambda_maks, n)
    konsisten = cr <= AMBANG_CR

    hasil = {
        "pemberat": [float(x) for x in w],
        "lambda_maks": lambda_maks,
        "ci": ci,
        "cr": cr,
        "konsisten": konsisten,
        "cadangan": None,
    }
    if not konsisten:
        i, j, e, cadangan = pasangan_paling_tidak_selaras(A, w, [(a, b) for a, b, _ in jawapan])
        hasil["cadangan"] = {"i": i, "j": j, "ralat": e, "nilai_cadangan": cadangan,
                             "nilai_semasa": float(A[i, j])}
    return hasil


# ---------------------------------------------------------------------------
# 5. Skor laluan (Persamaan 3.6)
# ---------------------------------------------------------------------------

def kira_skor(pemberat, tahap_laluan):
    """
    S_j = jumlah( w_i * r_ij )   (Persamaan 3.6)

    pemberat:     senarai w bagi setiap faktor (panjang n)
    tahap_laluan: dict {id_laluan: [tahap faktor 1, ..., tahap faktor n]}
                  tahap ialah kod 1 hingga 5 yang dipilih oleh pelajar.

    Untuk setiap laluan:
      1. Tukar tahap kepada r menggunakan NILAI_R (jadual tetap).
      2. Sumbangan setiap faktor = w_i * r_ij.
      3. Skor = jumlah sumbangan.
    Kemudian laluan disusun daripada skor tertinggi.
    """
    hasil = []
    for id_laluan, senarai_tahap in tahap_laluan.items():
        sumbangan = [round(float(w) * NILAI_R[int(t)], 5) for w, t in zip(pemberat, senarai_tahap)]
        hasil.append({"id_laluan": id_laluan, "sumbangan": sumbangan, "skor": round(sum(sumbangan), 5)})

    # Susun dari skor tertinggi. Jika skor sama, susunan asal dikekalkan.
    hasil.sort(key=lambda h: h["skor"], reverse=True)
    for kedudukan, h in enumerate(hasil, start=1):
        h["kedudukan"] = kedudukan
    return hasil


def kira_nilai_r_daripada_matriks():
    """
    Kira semula nilai r daripada MATRIKS_TAHAP (bahagian 3.2.4).
    Fungsi ini hanya digunakan dalam ujian untuk membuktikan NILAI_R betul:
      1. Pemberat tahap melalui vektor eigen (0.437, 0.265, 0.154, 0.090, 0.055)
      2. Bahagi dengan pemberat terbesar supaya tahap 5 = 1.00 (mod ideal)
    """
    w, lambda_maks = pemberat_eigen(MATRIKS_TAHAP)
    r = w / w.max()
    _, cr = konsistensi(lambda_maks, 5)
    return {5 - k: round(float(r[k]), 2) for k in range(5)}, w, lambda_maks, cr
