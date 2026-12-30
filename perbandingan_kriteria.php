<?php
require 'layout.php';
$K = load_kriteria(); $pdo = db(); $r = null; $err = ''; $isian = null;
$ids = array_column($K, 'id');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && count($K) >= 2) {
    $isian = baca_nilai($_POST['nilai'] ?? null, $ids);
    if ($isian === null) $err = 'Nilai tidak valid. Isi semua pasangan dengan skala 1–9 atau kebalikannya. Data tidak disimpan.';
    else {
        $r = ahp_weights(ahp_matrix($ids, $isian));
        if (($_POST['aksi'] ?? '') === 'simpan') {
            if ($r['cr'] > 0.1) $err = 'Data tidak disimpan karena CR > 0,1. Mohon perbaiki penilaian.';
            else {
                $st = $pdo->prepare("INSERT INTO perbandingan_kriteria (kriteria1_id,kriteria2_id,nilai) VALUES (?,?,?)
                                     ON DUPLICATE KEY UPDATE nilai=VALUES(nilai)");
                $pdo->beginTransaction();
                foreach ($isian as $key => $v) { [$a, $b] = explode('_', $key); $st->execute([(int)$a, (int)$b, $v]); }
                $pdo->commit();
                flash('Perbandingan kriteria tersimpan.');
            }
        }
    }
}
$pairs = $isian ?? pairs_kriteria();
mulai('Perbandingan Kriteria', 'pk');
if (count($K) < 2) { echo '<p>Tambahkan minimal 2 kriteria dulu di menu Kelola Kriteria.</p>'; selesai(); exit; } ?>
<?php if ($err): ?><div class="hasil bad"><b><?= e($err) ?></b></div><?php endif; ?>
<p>Bandingkan tingkat kepentingan antar kriteria menggunakan skala 1–9 (pilih 1/3, 1/5, dst. jika Kriteria 2 lebih penting).</p>
<p><i>Panduan: 1 sama penting, 3 sedikit lebih penting, 5 lebih penting, 7 sangat lebih penting, 9 mutlak lebih penting.</i></p>
<form method="post">
<table class="tbl"><tr><th>Kriteria 1</th><th>Kriteria 2</th><th>Nilai Perbandingan (1–9)</th></tr>
<?php for ($i = 0; $i < count($K); $i++) for ($j = $i + 1; $j < count($K); $j++):
  $key = $K[$i]['id'].'_'.$K[$j]['id']; ?>
<tr><td><?= e($K[$i]['nama']) ?></td><td><?= e($K[$j]['nama']) ?></td>
<td><select name="nilai[<?= $key ?>]"><?= skala_options($pairs[$key] ?? 1) ?></select></td></tr>
<?php endfor; ?></table>
<button class="btn purple" name="aksi" value="hitung">Hitung Bobot Kriteria</button>
<button class="btn green" name="aksi" value="simpan">Simpan</button>
<button class="btn gray" type="button" onclick="this.form.querySelectorAll('select').forEach(s=>s.value='1')">Reset</button>
</form>
<?php if ($r) { ?>
<div class="hasil <?= $r['cr'] <= 0.1 ? '' : 'bad' ?>"><h3>Bobot Kriteria (Eigen Vector)</h3>
<ol><?php foreach ($K as $i => $k): ?><li><b><?= e($k['nama']) ?></b>: <?= number_format($r['w'][$i], 3) ?></li><?php endforeach; ?></ol>
<b>λ maks = <?= number_format($r['lam'], 3) ?> | CI = <?= number_format(abs($r['ci']), 4) ?> | CR = <?= number_format(abs($r['cr']), 4) ?>
(<?= $r['cr'] <= 0.1 ? 'KONSISTEN' : 'TIDAK KONSISTEN, mohon perbaiki penilaian' ?>)</b></div>
<?php } selesai();
