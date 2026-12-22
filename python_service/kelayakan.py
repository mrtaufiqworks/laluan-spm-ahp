"""
kelayakan.py
============
Peringkat 1: tapisan kelayakan berasaskan peraturan (F04).

Peraturan yang digunakan (Bab 2 dan Bab 3):
  - Setiap BIDANG dalam sesuatu laluan mempunyai senarai syarat
    (jadual D5 syarat_kelayakan). Setiap syarat berbentuk:
        "sekurang-kurangnya N subjek daripada senarai ini mendapat gred G ke atas"
    iaitu: subjek (satu atau lebih, dipisahkan dengan koma), gred_minimum
    dan bilangan_minimum (N).
      Contoh 1 (syarat biasa): subjek "Matematik", gred B, N = 1
      Contoh 2 (syarat berkumpulan):
        subjek "Fizik, Matematik Tambahan, Kimia, Matematik", gred A-, N = 1
        subjek "Fizik, Matematik Tambahan, Kimia, Matematik", gred B,  N = 3
  - Bidang LAYAK jika pelajar memenuhi SEMUA syarat bidang tersebut.
  - Laluan LAYAK jika sekurang-kurangnya SATU bidangnya layak.
  - Bagi laluan yang tidak layak, sistem memulangkan sebabnya
    (contohnya "Matematik Tambahan: perlu B, anda dapat C").
"""

# Susunan gred SPM daripada yang paling tinggi kepada yang paling rendah.
# Indeks yang lebih kecil = gred yang lebih baik.
SUSUNAN_GRED = ["A+", "A", "A-", "B+", "B", "C+", "C", "D", "E", "G", "TH"]


def kedudukan_gred(gred):
    """Tukar gred kepada nombor supaya boleh dibandingkan (A+ = 0, A = 1, ...)."""
    gred = (gred or "").strip().upper()
    return SUSUNAN_GRED.index(gred) if gred in SUSUNAN_GRED else len(SUSUNAN_GRED)


def memenuhi_gred(gred_pelajar, gred_minimum):
    """Benar jika gred pelajar sama atau lebih baik daripada gred minimum."""
    return kedudukan_gred(gred_pelajar) <= kedudukan_gred(gred_minimum)


def senarai_subjek(teks):
    """Pecahkan teks "Fizik, Kimia" kepada senarai ["Fizik", "Kimia"]."""
    return [x.strip() for x in str(teks).split(",") if x.strip()]


def semak_syarat(gred_pelajar, syarat):
    """
    Semak SATU syarat: adakah sekurang-kurangnya N subjek dalam senarai
    mencapai gred minimum?

    Pulangkan (dipenuhi, sebab). sebab = None jika dipenuhi.
    """
    subjek = senarai_subjek(syarat["subjek"])
    minimum = syarat["gred_minimum"]
    # Syarat lama tanpa bilangan_minimum dianggap N = 1.
    n = int(syarat.get("bilangan_minimum") or 1)

    # Kira subjek dalam senarai yang mencapai gred minimum.
    lulus = [x for x in subjek if x in gred_pelajar and memenuhi_gred(gred_pelajar[x], minimum)]
    if len(lulus) >= n:
        return True, None

    # Bina sebab yang mudah difahami pelajar.
    if len(subjek) == 1:
        x = subjek[0]
        if x not in gred_pelajar:
            return False, f"{x}: tidak diambil (perlu sekurang-kurangnya {minimum})"
        return False, f"{x}: perlu sekurang-kurangnya {minimum}, anda mendapat {gred_pelajar[x]}"
    return False, (f"Perlu sekurang-kurangnya {minimum} dalam {n} daripada "
                   f"{', '.join(subjek)}; anda mempunyai {len(lulus)}")


def semak_bidang(gred_pelajar, syarat):
    """
    Semak satu bidang: SEMUA syarat mesti dipenuhi.

    gred_pelajar: dict {nama subjek: gred}, contohnya {"Matematik": "A"}
    syarat:       senarai dict {"subjek", "gred_minimum", "bilangan_minimum"}

    Pulangkan (layak, senarai_sebab)
    """
    sebab = []
    for s in syarat:
        dipenuhi, alasan = semak_syarat(gred_pelajar, s)
        if not dipenuhi:
            sebab.append(alasan)
    return len(sebab) == 0, sebab


def tapis_laluan(gred_pelajar, laluan):
    """
    Fungsi utama Peringkat 1.

    laluan: senarai dict
        {"id_laluan": 1, "nama_laluan": "Asasi",
         "bidang": [{"id_bidang_laluan": 1, "nama_bidang": "...",
                     "syarat": [{"subjek": ..., "gred_minimum": ...}, ...]}, ...]}

    Pulangkan senarai dict bagi setiap laluan:
        {"id_laluan", "status_kelayakan" ("layak"/"tidak layak"),
         "bidang_layak": [nama bidang], "id_bidang_layak": [id bidang],
         "sebab_tidak_layak": [teks]}
    """
    hasil = []
    for l in laluan:
        bidang_layak = []
        id_bidang_layak = []
        sebab_semua = []
        for b in l.get("bidang", []):
            layak, sebab = semak_bidang(gred_pelajar, b.get("syarat", []))
            if layak:
                bidang_layak.append(b["nama_bidang"])
                id_bidang_layak.append(b.get("id_bidang_laluan"))
            else:
                # Simpan sebab bersama nama bidang supaya pelajar faham.
                sebab_semua.append(f"{b['nama_bidang']}: " + "; ".join(sebab))

        status = "layak" if bidang_layak else "tidak layak"
        if not l.get("bidang"):
            sebab_semua.append("Tiada bidang aktif bagi laluan ini.")
        hasil.append({
            "id_laluan": l["id_laluan"],
            "status_kelayakan": status,
            "bidang_layak": bidang_layak,
            # ID bidang yang layak: PHP menggunakannya untuk memaparkan butiran bidang
            "id_bidang_layak": id_bidang_layak,
            # Sebab hanya penting jika laluan tidak layak.
            "sebab_tidak_layak": [] if status == "layak" else sebab_semua,
        })
    return hasil
