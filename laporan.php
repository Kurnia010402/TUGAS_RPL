<?php
require 'layout.php';
$pdo = db();
$rows = $pdo->query("SELECT h.peringkat, p.nama, h.skor FROM hasil_ranking h JOIN provider p ON p.id=h.provider_id ORDER BY h.peringkat")->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'simpan') {
    if ($rows) {
        $pdo->prepare("INSERT INTO laporan (jenis, nama_pengguna) VALUES (?, ?)")->execute(['Hasil Ranking', $_SESSION['user']]);
        flash('Laporan berhasil disimpan.');
    } else flash('Belum ada hasil ranking untuk disimpan.');
}
mulai('Hasil Laporan Ranking', 'laporan'); ?>
<p class="noprint">Jenis Laporan: <select class="pilih"><option>Hasil Ranking</option></select></p>
<p><?= e(APP_TITLE) ?><br>Tanggal: <?= date('d-m-Y') ?> | Pengguna: <?= e($_SESSION['user']) ?></p>
<table class="tbl"><tr><th>Peringkat</th><th>Provider</th><th>Skor Akhir</th></tr>
<?php foreach ($rows as $r): ?><tr><td><?= $r['peringkat'] ?></td><td><?= e($r['nama']) ?></td><td><?= number_format($r['skor'], 4) ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="3">Belum ada hasil. Jalankan dan simpan perhitungan di menu Hitung AHP.</td></tr><?php endif; ?></table>
<?php if ($rows): ?><p>Kesimpulan: provider yang direkomendasikan adalah <b><?= e($rows[0]['nama']) ?></b>.</p><?php endif; ?>
<div class="noprint"><button class="btn orange" onclick="window.print()">Cetak Laporan</button>
<a class="btn red" href="export_pdf.php">Export PDF</a>
<a class="btn green" href="export_excel.php">Export Excel</a>
<form method="post" style="display:inline"><input type="hidden" name="aksi" value="simpan"><button class="btn purple">Simpan Laporan</button></form></div>
<?php selesai();
