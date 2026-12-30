# SPK Wi-Fi

Sistem Pendukung Keputusan Pemilihan Provider Wi-Fi Rumah pada Kampung Kamurang Menggunakan Metode Analytical Hierarchy Process (AHP) Berbasis Web. Dibangun dengan PHP native (tanpa *framework*) dan MySQL.

## Kebutuhan

- PHP 8 (diuji pada PHP 8.3) dengan ekstensi `pdo_mysql`.
- MySQL atau MariaDB, misalnya dari paket XAMPP.
- Peramban modern (Chrome, Edge, atau Firefox).

## Menjalankan

1. Salin atau *clone* repositori ke folder `htdocs/spk_wifi`.

   ```bash
   git clone https://github.com/Kurnia010402/TUGAS_RPL.git spk_wifi
   ```

2. Jalankan Apache dan MySQL.
3. Impor `database.sql` lewat phpMyAdmin.
4. Bila akun MySQL berbeda dari `root` tanpa kata sandi, ubah `config.php`.
5. Buka <http://localhost/spk_wifi>.

## Akun contoh

| Username | Password |
|---|---|
| `warga` | `warga123` |

Akun dibuat otomatis saat halaman login pertama kali dibuka.

## Fitur

| Menu | Fungsi |
|---|---|
| Dashboard | Jumlah data, provider terbaik, dan ringkasan peringkat |
| Kelola Kriteria | Tambah, ubah, dan hapus kriteria penilaian |
| Kelola Provider | Tambah, ubah, dan hapus provider Wi-Fi |
| Perbandingan Kriteria | Perbandingan berpasangan, bobot, dan uji konsistensi |
| Perbandingan Provider | Perbandingan berpasangan provider untuk tiap kriteria |
| Hitung AHP | Ranking, rincian per kriteria, grafik, dan penyimpanan hasil |
| Laporan Hasil | Cetak, ekspor PDF dan Excel, serta simpan laporan |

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
3. Isi **Perbandingan Kriteria** dengan skala 1–9, lalu tekan **Simpan**.
4. Isi **Perbandingan Provider** untuk setiap kriteria, lalu tekan **Simpan**.
5. Buka **Hitung AHP**, tekan **Proses AHP Sekarang**, lalu **Simpan Hasil Ranking**.
6. Lihat hasilnya di **Laporan Hasil**.

Tombol **Hitung** hanya menampilkan hasil. Data tersimpan lewat tombol **Simpan**, dan ditolak bila CR lebih dari 0,1.

## Metode AHP

1. Membentuk matriks perbandingan berpasangan.
2. Menormalisasi matriks dan menghitung bobot prioritas (rata-rata baris).
3. Menghitung λ maks, *Consistency Index* (CI = (λ maks − n) / (n − 1)), dan *Consistency Ratio* (CR = CI / RI).
4. Penilaian dianggap konsisten jika CR ≤ 0,1.
5. Skor akhir provider = jumlah dari (bobot kriteria × bobot provider pada kriteria tersebut).

## Struktur

| Berkas | Isi |
|---|---|
| `config.php` | Koneksi basis data dan fungsi bantu |
| `layout.php` | Tata letak dan pengelolaan data kriteria/provider |
| `ahp.php` | Perhitungan AHP dan validasi nilai |
| `perbandingan_kriteria.php`, `perbandingan_provider.php` | Penilaian berpasangan |
| `hitung_ahp.php`, `laporan.php` | Hasil dan laporan |
| `export_pdf.php`, `export_excel.php` | Ekspor laporan |
| `database.sql` | Skema dan data awal |
| `assets/style.css` | Tampilan antarmuka |
| `pengujian/` | Dokumen test case black box dan white box |
| `demo-netlify/` | Versi demo JavaScript untuk Netlify |

## Pengujian

Black box: 105 dari 105 test case lulus. White box: 41 jalur lulus. Uji ulang setelah perbaikan memakai SQLite sebagai pengganti MySQL; rinciannya ada di dokumen pada folder `pengujian/`.

## Desain

[Desain Figma](https://www.figma.com/design/E2ZI82Wnc47Rfy9YOeuN1M/Desain-SPK-Provider-Wi-Fi-Kampung-Kamurang)

## Versi demo

Netlify tidak menjalankan PHP, sehingga <https://tugas-rpl-9gqp.netlify.app/> memakai versi JavaScript di `demo-netlify/`. Versi demo menyimpan data di peramban dan tidak memuat perbaikan pada versi PHP. Aplikasi yang dikumpulkan dan diuji adalah versi PHP.

## Pengembang

Muhammad Kurnia Suwardi (202243502549), Kelas R76
