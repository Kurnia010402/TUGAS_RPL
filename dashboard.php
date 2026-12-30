<?php
require 'layout.php';
$k = array_column(load_kriteria(), 'nama');
$jumlahP = count(load_provider());
$rank = db()->query("SELECT h.peringkat, p.nama, h.skor FROM hasil_ranking h JOIN provider p ON p.id=h.provider_id ORDER BY h.peringkat")->fetchAll();
$ket = implode(', ', array_slice($k, 0, 4)) . (count($k) > 4 ? ', dst.' : '.');
mulai('Dashboard', 'dashboard', true); ?>
<p>Selamat datang di Sistem Pendukung Keputusan Pemilihan Provider Wi-Fi menggunakan metode AHP.</p>
<p>Jumlah kriteria: <b><?= count($k) ?></b> | Jumlah provider: <b><?= $jumlahP ?></b> | Provider terbaik: <b><?= $rank ? e($rank[0]['nama']) : 'belum ada' ?></b></p>
<div class="cards">
  <a class="card" href="kriteria.php"><h3>Kriteria</h3><p>Kelola kriteria penilaian: <?= e($ket) ?></p></a>
  <a class="card" href="provider.php"><h3>Provider</h3><p>Kelola data provider Wi-Fi yang akan dinilai.</p></a>
  <a class="card" href="perbandingan_kriteria.php"><h3>Perbandingan</h3><p>Lakukan perbandingan kriteria dan provider.</p></a>
  <a class="card" href="laporan.php"><h3>Hasil</h3><p>Lihat ranking provider terbaik berdasarkan perhitungan AHP.</p></a>
</div>
<?php if ($rank): ?><h3>Ringkasan Peringkat Terakhir</h3>
<table class="tbl"><tr><th>Peringkat</th><th>Provider</th><th>Skor</th></tr>
<?php foreach ($rank as $r): ?><tr><td><?= $r['peringkat'] ?></td><td><?= e($r['nama']) ?></td><td><?= number_format($r['skor'], 4) ?></td></tr><?php endforeach; ?></table>
<?php endif; selesai();
