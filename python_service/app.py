"""
app.py
======
Perkhidmatan pengiraan Python (Flask) yang dipanggil oleh PHP (Jadual 3.8).

PHP menghantar data dalam bentuk JSON melalui HTTP ke alamat
http://127.0.0.1:5000 dan menerima jawapan JSON.
Perkhidmatan ini TIDAK menyentuh pangkalan data. PHP yang membaca dan
menyimpan data. Python hanya mengira.

Laluan (endpoint):
  GET  /kesihatan       semak sama ada perkhidmatan berjalan
  POST /kelayakan       Peringkat 1: tapisan kelayakan (F04)
  POST /ahp/pemberat    Peringkat 2: pemberat, CR dan cadangan pembetulan (F07)
  POST /ahp/skor        Peringkat 2: skor dan kedudukan laluan (F10)

Cara menjalankan:
  python app.py
"""

from flask import Flask, jsonify, request

import ahp
import kelayakan

app = Flask(__name__)


@app.get("/kesihatan")
def kesihatan():
    """Digunakan oleh PHP untuk memastikan perkhidmatan Python sedang berjalan."""
    return jsonify({"status": "ok"})


@app.post("/kelayakan")
def semak_kelayakan():
    """
    Input JSON:
      {"gred": {"Matematik": "A", ...},
       "laluan": [ {id_laluan, nama_laluan, bidang:[{id_bidang_laluan, nama_bidang,
                    syarat:[{subjek, gred_minimum, bilangan_minimum}]}]} ]}
       subjek boleh mengandungi beberapa subjek dipisahkan dengan koma.
    Output JSON:
      {"hasil": [ {id_laluan, status_kelayakan, bidang_layak, sebab_tidak_layak} ],
       "bilangan_layak": n}
    """
    data = request.get_json(force=True)
    hasil = kelayakan.tapis_laluan(data.get("gred", {}), data.get("laluan", []))
    bilangan_layak = sum(1 for h in hasil if h["status_kelayakan"] == "layak")
    return jsonify({"hasil": hasil, "bilangan_layak": bilangan_layak})


@app.post("/ahp/pemberat")
def ahp_pemberat():
    """
    Input JSON:
      {"n": 5,
       "jawapan": [ {"i": 0, "j": 1, "nilai": 3}, ... ]}   (10 jawapan bagi n = 5)
       i dan j ialah indeks faktor mengikut susunan yang dihantar oleh PHP.
    Output JSON:
      {"pemberat": [...], "lambda_maks": ..., "ci": ..., "cr": ...,
       "konsisten": true/false, "cadangan": null atau {i, j, ralat, nilai_cadangan, nilai_semasa}}
    """
    data = request.get_json(force=True)
    n = int(data.get("n", 5))
    jawapan = [(int(x["i"]), int(x["j"]), float(x["nilai"])) for x in data.get("jawapan", [])]

    # Semakan asas: setiap pasangan mesti dijawab sekali.
    if len(jawapan) != n * (n - 1) // 2:
        return jsonify({"ralat": f"Perlu {n * (n - 1) // 2} jawapan, diterima {len(jawapan)}."}), 400
    if any(not (1 <= v <= 9) for _, _, v in jawapan):
        return jsonify({"ralat": "Nilai skala mesti antara 1 dan 9."}), 400

    return jsonify(ahp.kira_pemberat(n, jawapan))


@app.post("/ahp/skor")
def ahp_skor():
    """
    Input JSON:
      {"pemberat": [w1, ..., w5],
       "tahap": {"<id_laluan>": [t1, ..., t5], ...}}   t = kod tahap 1 hingga 5
    Output JSON:
      {"hasil": [ {id_laluan, sumbangan:[...], skor, kedudukan}, ... ],
       "nilai_r": {"5": 1.0, ...}}
    """
    data = request.get_json(force=True)
    pemberat = [float(w) for w in data.get("pemberat", [])]
    tahap = {k: [int(t) for t in v] for k, v in data.get("tahap", {}).items()}
    if any(t not in ahp.NILAI_R for v in tahap.values() for t in v):
        return jsonify({"ralat": "Kod tahap mesti antara 1 dan 5."}), 400
    return jsonify({"hasil": ahp.kira_skor(pemberat, tahap), "nilai_r": ahp.NILAI_R})


if __name__ == "__main__":
    # host 127.0.0.1: hanya boleh diakses dari komputer yang sama (lebih selamat).
    app.run(host="127.0.0.1", port=5000, debug=False)
