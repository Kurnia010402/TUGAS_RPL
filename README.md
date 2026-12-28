# SPK Wi-Fi

Sistem Pendukung Keputusan Pemilihan Provider Wi-Fi Rumah pada Kampung Kamurang Menggunakan Metode Analytical Hierarchy Process (AHP) Berbasis Web. Dibangun dengan HTML, CSS, dan JavaScript murni (tanpa *framework*, *server*, maupun *database*).

## Kebutuhan

- Peramban modern (Chrome, Edge, atau Firefox).
- Tidak perlu memasang PHP, MySQL, atau pustaka tambahan.

## Menjalankan

Unduh atau *clone* repositori, lalu buka berkas `index.html` di peramban.

```bash
git clone https://github.com/Kurnia010402/TUGAS_RPL.git
```

Proyek ini juga sudah memiliki `netlify.toml`, sehingga dapat langsung di-*deploy* ke Netlify.

## Akun contoh

| Username | Password |
|---|---|
| `warga` | `warga123` |

## Fitur

| Menu | Fungsi |
|---|---|
| Dashboard | Ringkasan dan pintasan ke menu utama |
| Kelola Kriteria | Tambah, ubah, dan hapus kriteria penilaian |
| Kelola Provider | Tambah, ubah, dan hapus provider Wi-Fi |
| Perbandingan Kriteria | Perbandingan berpasangan antar kriteria beserta bobot dan uji konsistensi |
| Perbandingan Provider | Perbandingan berpasangan antar provider untuk tiap kriteria |
| Hitung AHP | Menghitung dan menyimpan ranking provider |
| Laporan Hasil | Menampilkan ranking tersimpan, cetak, dan ekspor PDF |

## Data awal

| Kode | Kriteria |
|---|---|
| C1 | Kecepatan Internet |
| C2 | Stabilitas Jaringan |
| C3 | Biaya Langganan |
| C4 | Kualitas Layanan Pelanggan |
| C5 | Jangkauan Jaringan |

| Kode | Provider |
|---|---|
| A1 | Indihome |
| A2 | Bnetfit |
| A3 | MyRepublic |

## Cara penggunaan

1. Masuk dengan akun contoh.
2. Sesuaikan data kriteria dan provider bila perlu.
3. Isi **Perbandingan Kriteria** dengan skala 1–9, lalu simpan.
4. Isi **Perbandingan Provider** untuk setiap kriteria, lalu simpan.
5. Buka **Hitung AHP**, klik **Proses AHP Sekarang**, lalu **Simpan Hasil Ranking**.
6. Lihat hasilnya di **Laporan Hasil**.

## Metode AHP

1. Membentuk matriks perbandingan berpasangan.
2. Menormalisasi matriks dan menghitung bobot prioritas (rata-rata baris).
3. Menghitung λ maks, *Consistency Index* (CI = (λ maks − n) / (n − 1)), dan *Consistency Ratio* (CR = CI / RI).
4. Penilaian dianggap konsisten jika CR ≤ 0,1. Hasil ranking hanya dapat disimpan jika perbandingan kriteria konsisten.
5. Skor akhir provider = jumlah dari (bobot kriteria × bobot provider pada kriteria tersebut).

## Struktur

| Berkas | Isi |
|---|---|
| `index.html` | Halaman utama |
| `app.js` | Login, pengelolaan data, perhitungan AHP, laporan, dan ekspor PDF |
| `assets/style.css` | Tampilan antarmuka dan gaya cetak |
| `netlify.toml` | Konfigurasi *deploy* Netlify |

## Penyimpanan data dan keterbatasan

- Data disimpan di `localStorage` peramban, sehingga tidak tersinkron antarperangkat dan hilang jika data peramban dihapus.
- Login hanya pembatas tampilan di sisi klien. Username dan password dapat dibaca di `app.js`, sehingga belum aman untuk data sensitif.

## Pengembang

Muhammad Kurnia Suwardi (202243502549), Kelas R76
