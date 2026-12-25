// Login hanya pembatas tampilan: siapa pun bisa membaca file ini.
const USER = 'warga', PASS = 'warga123';
const JUDUL = 'Sistem Pendukung Keputusan Pemilihan Provider Wi-Fi Rumah pada Kampung Kamurang Menggunakan Metode Analytical Hierarchy Process (AHP) Berbasis Web';
const KEY = 'spk_wifi';
const list = (pre, names) => names.map((nama, i) => ({ id: i + 1, kode: pre + (i + 1), nama }));
let D;
try { D = JSON.parse(localStorage.getItem(KEY)); } catch (e) {}
D = D || {
  k: list('C', ['Kecepatan Internet', 'Stabilitas Jaringan', 'Biaya Langganan', 'Kualitas Layanan Pelanggan', 'Jangkauan Jaringan']),
  p: list('A', ['Indihome', 'Bnetfit', 'MyRepublic']),
  pk: {}, pp: {}, hasil: [], seq: 100
};
const simpan = () => localStorage.setItem(KEY, JSON.stringify(D));
const e = s => String(s ?? '').replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
let pesan = '', hasilAhp = null, edit = 0, pilih = 0, tampil = false;

const RI = [0, 0, 0, .58, .9, 1.12, 1.24, 1.32, 1.41, 1.45, 1.49, 1.51, 1.48, 1.56, 1.57, 1.59];
const pasangan = a => a.flatMap((x, i) => a.slice(i + 1).map(y => [x, y, x.id + '_' + y.id]));
function bobot(items, pairs) {
  const n = items.length, m = items.map(() => Array(n).fill(1));
  for (let i = 0; i < n; i++) for (let j = i + 1; j < n; j++) {
    const v = pairs[items[i].id + '_' + items[j].id] || 1;
    m[i][j] = v; m[j][i] = 1 / v;
  }
  const col = items.map((_, j) => m.reduce((s, r) => s + r[j], 0));
  const w = m.map(r => r.reduce((s, v, j) => s + v / col[j], 0) / n);
  const lam = m.reduce((s, r, i) => s + r.reduce((t, v, j) => t + v * w[j], 0) / w[i], 0) / n;
  const ci = n > 1 ? (lam - n) / (n - 1) : 0, ri = RI[n] ?? 1.59;
  return { w, lam, ci, cr: ri > 0 ? ci / ri : 0 };
}
function hitung() {
  const K = D.k, P = D.p;
  if (K.length < 2 || P.length < 2) return { error: 'Minimal harus ada 2 kriteria dan 2 provider.' };
  if (pasangan(K).some(x => !D.pk[x[2]])) return { error: 'Perbandingan kriteria belum lengkap. Isi dan simpan dulu di menu Perbandingan Kriteria.' };
  const ck = bobot(K, D.pk), skor = P.map(() => 0);
  for (const [i, k] of K.entries()) {
    const pp = D.pp[k.id] || {};
    if (pasangan(P).some(x => !pp[x[2]])) return { error: 'Perbandingan provider untuk kriteria "' + k.nama + '" belum lengkap.' };
    bobot(P, pp).w.forEach((v, j) => skor[j] += ck.w[i] * v);
  }
  const ranking = P.map((p, j) => ({ id: p.id, nama: p.nama, skor: skor[j] })).sort((a, b) => b.skor - a.skor);
  return { ci: ck.ci, cr: ck.cr, ranking };
}
const skala = sel => [9,8,7,6,5,4,3,2,1,1/2,1/3,1/4,1/5,1/6,1/7,1/8,1/9].map(v =>
  `<option value="${v}"${Math.abs(sel - v) < 1e-4 ? ' selected' : ''}>${v >= 1 ? v : '1/' + Math.round(1 / v)}</option>`).join('');
const rows = () => D.hasil.map((r, i) => ({ ...r, no: i + 1, nama: D.p.find(p => p.id === r.id)?.nama })).filter(r => r.nama);

function crud(t, label) {
  const x = D[t].find(r => r.id === edit);
  return `<form class="inline" data-f="crud">
<input name="kode" placeholder="Kode" value="${e(x?.kode)}" required style="width:90px">
<input name="nama" placeholder="Nama ${label}" value="${e(x?.nama)}" required style="width:280px">
<button class="btn green">${x ? 'Ubah' : 'Tambah'}</button> ${x ? '<button type="button" class="btn gray" data-a="batal">Batal</button>' : ''}</form>
<table class="tbl"><tr><th>No</th><th>Kode</th><th>Nama ${label}</th><th>Aksi</th></tr>
${D[t].map((r, i) => `<tr><td>${i + 1}</td><td>${e(r.kode)}</td><td>${e(r.nama)}</td><td><button class="btn orange" data-a="edit" data-id="${r.id}">Edit</button>
<button class="btn red" data-a="hapus" data-id="${r.id}">Hapus</button></td></tr>`).join('')}</table>`;
}
const tabelBanding = (items, pairs, label, tombol) => `<form data-f="banding"><table class="tbl"><tr><th>${label} 1</th><th>${label} 2</th><th>Nilai Perbandingan (1–9)</th></tr>
${pasangan(items).map(([a, b, key]) => `<tr><td>${e(a.nama)}</td><td>${e(b.nama)}</td><td><select name="${key}">${skala(pairs[key] || 1)}</select></td></tr>`).join('')}</table>
<button class="btn green">${tombol}</button></form>`;
const daftar = (items, w) => `<ol>${items.map((x, i) => `<li><b>${e(x.nama)}</b>: ${w[i].toFixed(3)}</li>`).join('')}</ol>`;

const HAL = {
  dashboard: ['Dashboard', 'Dashboard', () => `<p>Selamat datang di Sistem Pendukung Keputusan Pemilihan Provider Wi-Fi menggunakan metode AHP.</p><div class="cards">
<a class="card" href="#kriteria"><h3>Kriteria</h3><p>Kelola kriteria penilaian: ${e(D.k.slice(0, 4).map(k => k.nama).join(', ') + (D.k.length > 4 ? ', dst.' : '.'))}</p></a>
<a class="card" href="#provider"><h3>Provider</h3><p>Kelola data provider Wi-Fi yang akan dinilai.</p></a>
<a class="card" href="#pk"><h3>Perbandingan</h3><p>Lakukan perbandingan kriteria dan provider.</p></a>
<a class="card" href="#laporan"><h3>Hasil</h3><p>Lihat ranking provider terbaik berdasarkan perhitungan AHP.</p></a></div>`],
  kriteria: ['Kelola Kriteria', 'Kelola Kriteria', () => crud('k', 'Kriteria')],
  provider: ['Kelola Provider', 'Kelola Provider', () => crud('p', 'Provider')],
  pk: ['Perbandingan Kriteria', 'Perbandingan Kriteria', () => {
    if (D.k.length < 2) return '<p>Tambahkan minimal 2 kriteria dulu di menu Kelola Kriteria.</p>';
    let h = '<p>Bandingkan tingkat kepentingan antar kriteria menggunakan skala 1–9 (pilih 1/3, 1/5, dst. jika Kriteria 2 lebih penting).</p>' + tabelBanding(D.k, D.pk, 'Kriteria', 'Hitung Bobot Kriteria');
    if (tampil) { const r = bobot(D.k, D.pk);
      h += `<div class="hasil ${r.cr <= .1 ? '' : 'bad'}"><h3>Bobot Kriteria (Eigen Vector)</h3>${daftar(D.k, r.w)}<b>λ maks = ${r.lam.toFixed(3)} | CI = ${r.ci.toFixed(4)} | CR = ${r.cr.toFixed(4)} (${r.cr <= .1 ? 'KONSISTEN' : 'TIDAK KONSISTEN, mohon perbaiki penilaian'})</b></div>`; }
    return h;
  }],
  pp: ['Perbandingan Provider', 'Perbandingan Provider', () => {
    let h = `<p>Pilih kriteria terlebih dahulu, lalu bandingkan provider untuk kriteria tersebut (skala 1–9).</p><form>Pilih Kriteria:
<select class="pilih"><option value="">-- Pilih Kriteria --</option>${D.k.map(k => `<option value="${k.id}"${k.id === pilih ? ' selected' : ''}>${e(k.nama)}</option>`).join('')}</select></form>`;
    if (!D.k.some(k => k.id === pilih) || D.p.length < 2) return h;
    const pairs = D.pp[pilih] || {};
    h += tabelBanding(D.p, pairs, 'Provider', 'Hitung Bobot Provider');
    if (tampil) { const r = bobot(D.p, pairs);
      h += `<div class="hasil ${r.cr <= .1 ? '' : 'bad'}"><h3>Bobot Lokal Provider</h3>${daftar(D.p, r.w)}<b>CI = ${r.ci.toFixed(4)} | CR = ${r.cr.toFixed(4)} (${r.cr <= .1 ? 'KONSISTEN' : 'TIDAK KONSISTEN'})</b></div>`; }
    return h;
  }],
  ahp: ['Hitung AHP', 'Perhitungan AHP', () => {
    let h = '<p>Klik tombol di bawah untuk melakukan perhitungan AHP lengkap dan mendapatkan ranking provider.</p><button class="btn purple" data-a="proses">Proses AHP Sekarang</button>';
    const r = hasilAhp;
    if (!r) return h;
    if (r.error) return h + `<div class="hasil bad"><b>${e(r.error)}</b></div>`;
    const ok = r.cr <= .1;
    return h + `<div class="hasil ${ok ? '' : 'bad'}"><h3>Hasil Perhitungan AHP Lengkap</h3><b>CI = ${r.ci.toFixed(4)} | CR = ${r.cr.toFixed(5)} (${ok ? 'KONSISTEN' : 'TIDAK KONSISTEN'})</b><br>Ranking Provider:<ol>
${r.ranking.map(x => `<li><b>${e(x.nama)}</b> (Skor: ${x.skor.toFixed(4)})</li>`).join('')}</ol>
${ok ? '<button class="btn green" data-a="simpan">Simpan Hasil Ranking</button>' : '<i>CR &gt; 0,1: perbaiki perbandingan kriteria sebelum menyimpan hasil.</i>'}</div>`;
  }],
  laporan: ['Laporan Hasil', 'Hasil Laporan Ranking', () => `<table class="tbl"><tr><th>Peringkat</th><th>Provider</th><th>Skor Akhir</th></tr>
${rows().map(r => `<tr><td>${r.no}</td><td>${e(r.nama)}</td><td>${r.skor.toFixed(4)}</td></tr>`).join('') || '<tr><td colspan="3">Belum ada hasil. Jalankan dan simpan perhitungan di menu Hitung AHP.</td></tr>'}</table>
<div class="noprint"><button class="btn orange" data-a="cetak">Cetak Laporan</button> <button class="btn red" data-a="pdf">Export PDF</button></div>`]
};
const hal = () => HAL[location.hash.slice(1)] ? location.hash.slice(1) : 'dashboard';

function render() {
  if (!sessionStorage.getItem('user')) {
    document.title = 'Login - ' + JUDUL; document.body.className = 'login';
    document.body.innerHTML = `<form class="box" data-f="login"><h2>Login</h2>${pesan ? `<div class="err">${pesan}</div>` : ''}
<label>Username</label><input name="username" placeholder="Masukkan username" required autofocus>
<label>Password</label><input type="password" name="password" placeholder="Masukkan password" required><button>Login</button></form>`;
    pesan = ''; return;
  }
  const a = hal(), [, judul, isi] = HAL[a];
  document.title = judul + ' - ' + JUDUL; document.body.className = '';
  document.body.innerHTML = `<div class="wrap"><aside class="sidebar"><h2>SPK Wi-Fi</h2>
${Object.entries(HAL).map(([k, v]) => `<a href="#${k}" class="${k === a ? 'on' : ''}">${v[0]}</a>`).join('')}<a href="#" data-a="logout">Logout</a></aside>
<main class="main">${a === 'dashboard' ? '<div class="topbar">Warga | <a href="#" class="btn-out" data-a="logout">Logout</a></div>' : ''}
<h1>${judul}</h1>${pesan ? `<div class="alert">${e(pesan)}</div>` : ''}${isi()}</main></div>`;
  pesan = '';
}

function pdf() {
  const t = (x, y, s, sz = 11, f = 'F1') => `BT /${f} ${sz} Tf ${x} ${y} Td (${String(s).replace(/[^\x20-\x7E]/g, '').replace(/[\\()]/g, '\\$&')}) Tj ET\n`;
  let c = t(50, 790, 'HASIL LAPORAN RANKING PROVIDER WI-FI', 14, 'F2') +
    t(50, 770, 'Sistem Pendukung Keputusan Pemilihan Provider Wi-Fi Rumah pada Kampung Kamurang') + t(50, 756, 'Menggunakan Metode AHP'), y = 728;
  c += t(60, y, 'Peringkat', 11, 'F2') + t(180, y, 'Provider', 11, 'F2') + t(420, y, 'Skor Akhir', 11, 'F2');
  for (const r of rows()) { y -= 20; c += t(75, y, r.no) + t(180, y, r.nama) + t(420, y, r.skor.toFixed(4)); }
  c += t(50, y - 40, 'Dicetak: ' + new Date().toLocaleString('id-ID'), 9);
  const o = ['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 6 0 R >> >> /Contents 5 0 R >>',
    '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>', `<< /Length ${c.length} >>\nstream\n${c}\nendstream`,
    '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>'];
  let s = '%PDF-1.4\n'; const off = [];
  o.forEach((b, i) => { off.push(s.length); s += `${i + 1} 0 obj\n${b}\nendobj\n`; });
  const x = s.length;
  s += 'xref\n0 7\n0000000000 65535 f \n' + off.map(v => String(v).padStart(10, '0') + ' 00000 n \n').join('') + `trailer\n<< /Size 7 /Root 1 0 R >>\nstartxref\n${x}\n%%EOF`;
  return s;
}

addEventListener('submit', ev => {
  ev.preventDefault();
  const f = ev.target, v = Object.fromEntries(new FormData(f));
  if (f.dataset.f === 'login') {
    if (v.username.trim() === USER && v.password === PASS) { sessionStorage.setItem('user', USER); location.hash = 'dashboard'; }
    else pesan = 'Username atau password salah.';
  } else if (f.dataset.f === 'crud') {
    const t = hal() === 'kriteria' ? 'k' : 'p', kode = v.kode.trim(), nama = v.nama.trim();
    if (!kode || !nama) return;
    if (D[t].some(r => r.id !== edit && r.kode.toLowerCase() === kode.toLowerCase())) pesan = 'Gagal menyimpan: kode sudah dipakai.';
    else {
      const x = D[t].find(r => r.id === edit);
      if (x) Object.assign(x, { kode, nama }); else D[t].push({ id: ++D.seq, kode, nama });
      edit = 0; hasilAhp = null; pesan = 'Data tersimpan.'; simpan();
    }
  } else if (f.dataset.f === 'banding') {
    const isi = Object.fromEntries(Object.entries(v).map(([k, n]) => [k, Number(n)]));
    if (hal() === 'pk') { D.pk = isi; pesan = 'Perbandingan kriteria tersimpan.'; }
    else { D.pp[pilih] = isi; pesan = 'Perbandingan provider tersimpan.'; }
    tampil = true; hasilAhp = null; simpan();
  }
  render();
});
addEventListener('change', ev => { if (ev.target.className === 'pilih') { pilih = Number(ev.target.value); tampil = false; render(); } });
addEventListener('click', ev => {
  const b = ev.target.closest('[data-a]'); if (!b) return;
  const a = b.dataset.a, id = Number(b.dataset.id), t = hal() === 'kriteria' ? 'k' : 'p';
  if (a === 'cetak') return print();
  if (a === 'pdf') {
    const l = document.createElement('a');
    l.href = URL.createObjectURL(new Blob([pdf()], { type: 'application/pdf' }));
    l.download = 'laporan_ranking_provider.pdf'; l.click(); return;
  }
  ev.preventDefault();
  if (a === 'logout') { sessionStorage.removeItem('user'); hasilAhp = null; }
  if (a === 'edit') edit = id;
  if (a === 'batal') edit = 0;
  if (a === 'hapus') {
    if (!confirm('Hapus data ini beserta perbandingannya?')) return;
    D[t] = D[t].filter(r => r.id !== id);
    const bersih = o => Object.fromEntries(Object.entries(o).filter(([k]) => !k.split('_').includes(String(id))));
    if (t === 'k') { D.pk = bersih(D.pk); delete D.pp[id]; }
    else { for (const k in D.pp) D.pp[k] = bersih(D.pp[k]); D.hasil = D.hasil.filter(r => r.id !== id); }
    edit = 0; hasilAhp = null; pesan = 'Data dihapus.'; simpan();
  }
  if (a === 'proses') hasilAhp = hitung();
  if (a === 'simpan') { D.hasil = hasilAhp.ranking.map(({ id, skor }) => ({ id, skor })); pesan = 'Hasil ranking berhasil disimpan.'; simpan(); }
  render();
});
addEventListener('hashchange', () => { edit = 0; pilih = 0; tampil = false; render(); });
render();
