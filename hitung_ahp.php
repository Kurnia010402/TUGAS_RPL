<?php
require 'layout.php';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'proses') $_SESSION['proses'] = true;
    elseif ($aksi === 'simpan' && !empty($_SESSION['proses'])) {
        $h = ahp_hitung(); // hitung ulang agar yang disimpan selalu data terbaru
        if (isset($h['ranking']) && $h['konsisten']) {
            $pdo->beginTransaction();
            $pdo->exec("DELETE FROM hasil_ranking");
            $st = $pdo->prepare("INSERT INTO hasil_ranking (provider_id,skor,peringkat) VALUES (?,?,?)");
            foreach ($h['ranking'] as $r) $st->execute([$r['provider_id'], $r['skor'], $r['peringkat']]);
            $pdo->commit();
            flash('Hasil ranking berhasil disimpan.');
        } else flash('Hasil tidak disimpan: perbandingan belum lengkap atau belum konsisten.');
    }
}
$h = !empty($_SESSION['proses']) ? ahp_hitung() : null;
$tersimpan = $pdo->query("SELECT h.peringkat, p.nama, h.skor FROM hasil_ranking h JOIN provider p ON p.id=h.provider_id ORDER BY h.peringkat")->fetchAll();
mulai('Perhitungan AHP', 'ahp'); ?>
<p>Klik tombol di bawah untuk melakukan perhitungan AHP lengkap dan mendapatkan ranking provider.</p>
<form method="post"><input type="hidden" name="aksi" value="proses"><button class="btn purple">Proses AHP Sekarang</button></form>
<?php if ($h && isset($h['error'])): ?><div class="hasil bad"><b><?= e($h['error']) ?></b></div>
<?php elseif ($h): ?>
<div class="hasil <?= $h['konsisten'] ? '' : 'bad' ?>"><h3>Hasil Perhitungan AHP Lengkap</h3>
<b>λ maks = <?= number_format($h['lam'], 3) ?> | CI = <?= number_format(abs($h['ci']), 4) ?> | CR = <?= number_format(abs($h['cr']), 5) ?> (<?= $h['cr'] <= 0.1 ? 'KONSISTEN' : 'TIDAK KONSISTEN' ?>)</b><br>
Ranking Provider:<ol>
<?php foreach ($h['ranking'] as $r): ?><li><b><?= e($r['nama']) ?></b> (Skor: <?= number_format($r['skor'], 4) ?>)</li><?php endforeach; ?></ol>
<p>Rekomendasi: <b><?= e($h['ranking'][0]['nama']) ?></b></p>
<table class="tbl"><tr><th>Kriteria (bobot)</th><?php foreach ($h['ranking'] as $r): ?><th><?= e($r['nama']) ?></th><?php endforeach; ?></tr>
<?php foreach ($h['kriteria'] as $i => $nama): ?><tr><td><?= e($nama) ?> (<?= number_format($h['bobot'][$i], 3) ?>)</td>
<?php foreach ($h['ranking'] as $r): ?><td><?= number_format($h['rinci'][$r['provider_id']][$nama], 4) ?></td><?php endforeach; ?></tr><?php endforeach; ?></table>
<h3>Grafik Skor Akhir</h3>
<?php foreach ($h['ranking'] as $r): ?><div class="bar"><span><?= e($r['nama']) ?></span><div><i style="width:<?= round($r['skor'] * 100, 2) ?>%"></i></div><span><?= number_format($r['skor'], 4) ?></span></div><?php endforeach; ?>
<?php if ($h['konsisten']): ?><form method="post"><input type="hidden" name="aksi" value="simpan"><button class="btn green">Simpan Hasil Ranking</button></form>
<?php elseif ($h['cr'] > 0.1): ?><i>CR &gt; 0,1: perbaiki perbandingan kriteria sebelum menyimpan hasil.</i>
<?php else: ?><i>Perbandingan provider belum konsisten pada kriteria: <?= e(implode(', ', $h['tidak_konsisten'])) ?>. Perbaiki sebelum menyimpan hasil.</i><?php endif; ?></div>
<?php endif; ?>
<?php if ($tersimpan): ?><h3>Hasil Perangkingan Tersimpan</h3>
<table class="tbl"><tr><th>Peringkat</th><th>Provider</th><th>Skor</th></tr>
<?php foreach ($tersimpan as $r): ?><tr><td><?= $r['peringkat'] ?></td><td><?= e($r['nama']) ?></td><td><?= number_format($r['skor'], 4) ?></td></tr><?php endforeach; ?></table>
<?php endif; selesai();
