/*
 * assets/app.js : interaksi kecil di sebelah pelayar.
 * Semua semakan penting tetap dibuat semula di pelayan (PHP).
 */

// 1. Bar skala: paparkan maksud nilai yang dipilih dalam ayat penuh.
const MAKSUD = {
  1: 'sama penting dengan', 2: 'antara sama dan sedikit lebih penting daripada',
  3: 'sedikit lebih penting daripada', 4: 'antara sedikit dan jauh lebih penting daripada',
  5: 'jauh lebih penting daripada', 6: 'antara jauh dan sangat jauh lebih penting daripada',
  7: 'sangat jauh lebih penting daripada', 8: 'antara sangat jauh dan amat sangat lebih penting daripada',
  9: 'amat sangat lebih penting daripada'
};
document.querySelectorAll('.bar-skala').forEach(function (bar) {
  const papar = bar.parentElement.querySelector('.penerangan-skala');
  function kemasKini() {
    const dipilih = bar.querySelector('input:checked');
    if (dipilih && papar) {
      papar.textContent = bar.dataset.a + ' ' + MAKSUD[dipilih.value] + ' ' + bar.dataset.b + '.';
    }
  }
  bar.addEventListener('change', kemasKini);
  kemasKini();
});

// 2. Halaman kedudukan faktor: amaran jika kedudukan yang sama dipilih dua kali.
const borangKedudukan = document.getElementById('borang-kedudukan');
if (borangKedudukan) {
  borangKedudukan.addEventListener('submit', function (ev) {
    const nilai = Array.from(borangKedudukan.querySelectorAll('.pilih-kedudukan')).map(s => s.value);
    if (new Set(nilai).size !== nilai.length) {
      ev.preventDefault();
      alert('Setiap faktor mesti diberi kedudukan yang berbeza.');
    }
  });
}

// 3. Halaman keputusan SPM: tambah baris subjek baharu.
const butangTambah = document.getElementById('tambah-baris');
if (butangTambah) {
  butangTambah.addEventListener('click', function () {
    const tbody = document.querySelector('#jadual-gred tbody');
    const baris = tbody.rows[0].cloneNode(true);
    baris.querySelectorAll('select').forEach(s => s.selectedIndex = 0);
    baris.cells[0].textContent = tbody.rows.length + 1;
    tbody.appendChild(baris);
  });
}

// 4. Halaman maklumat laluan: tab bagi setiap laluan (tanpa JavaScript, semua laluan dipaparkan).
const tab = document.querySelector('.tab-laluan');
if (tab) {
  const butang = tab.querySelectorAll('button');
  function tunjuk(id) {
    butang.forEach(b => b.classList.toggle('aktif', b.dataset.tab === id));
    document.querySelectorAll('.kad-laluan').forEach(k => { k.hidden = k.id !== id; });
  }
  butang.forEach(b => b.addEventListener('click', () => tunjuk(b.dataset.tab)));
  if (butang.length) tunjuk(butang[0].dataset.tab);
}

// 5. Halaman susun faktor: tandakan kedudukan yang sudah digunakan.
document.querySelectorAll('.pilih-kedudukan').forEach(function (s, _, semua) {
  s.addEventListener('change', function () {
    const dipakai = Array.from(semua).map(x => x.value).filter(Boolean);
    semua.forEach(x => x.classList.toggle('berulang', x.value && dipakai.filter(v => v === x.value).length > 1));
  });
});
