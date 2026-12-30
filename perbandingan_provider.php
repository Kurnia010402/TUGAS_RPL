<?php
require 'layout.php';
$K = load_kriteria(); $P = load_provider(); $pdo = db(); $r = null; $err = ''; $isian = null;
$kid = (int)($_POST['kriteria'] ?? $_GET['kriteria'] ?? 0);
$ids = array_column($P, 'id');

if ($kid && !in_array($kid, array_map('intval', array_column($K, 'id')), true)) { $err = 'Kriteria tidak ditemukan.'; $kid = 0; }

if ($kid && count($P) >= 2 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $isian = baca_nilai($_POST['nilai'] ?? null, $ids);
    if ($isian === null) $err = 'Nilai tidak valid. Isi semua pasangan dengan skala 1–9 atau kebalikannya. Data tidak disimpan.';
    else {
        $r = ahp_weights(ahp_matrix($ids, $isian));
        if (($_POST['aksi'] ?? '') === 'simpan') {
            if ($r['cr'] > 0.1) $err = 'Data tidak disimpan karena CR > 0,1. Mohon perbaiki penilaian.';
            else {
                $st = $pdo->prepare("INSERT INTO perbandingan_provider (kriteria_id,provider1_id,provider2_id,nilai) VALUES (?,?,?,?)
                                     ON DUPLICATE KEY UPDATE nilai=VALUES(nilai)");
                $pdo->beginTransaction();
                foreach ($isian as $key => $v) { [$a, $b] = explode('_', $key); $st->execute([$kid, (int)$a, (int)$b, $v]); }
                $pdo->commit();
                flash('Perbandingan provider tersimpan.');
            }
        }
    }
}
$pairs = $isian ?? ($kid ? pairs_provider($kid) : []);
$need = count($P) * (count($P) - 1) / 2;
$sudah = [];
foreach ($K as $k) $sudah[$k['id']] = count($P) >= 2 && count(pairs_provider($k['id'])) >= $need;
mulai('Perbandingan Provider', 'pp'); ?>
<?php if ($err): ?><div class="hasil bad"><b><?= e($err) ?></b></div><?php endif; ?>
<p>Pilih kriteria terlebih dahulu, lalu bandingkan provider untuk kriteria tersebut (skala 1–9).</p>
<form method="get">Pilih Kriteria:
<select name="kriteria" class="pilih" onchange="this.form.submit()"><option value="">-- Pilih Kriteria --</option>
<?php foreach ($K as $k): ?><option value="<?= $k['id'] ?>" <?= $k['id'] == $kid ? 'selected' : '' ?>><?= e($k['nama']) ?> (<?= $sudah[$k['id']] ? 'sudah' : 'belum' ?> dibandingkan)</option><?php endforeach; ?>
</select></form>
<?php if ($kid && count($P) >= 2): ?>
<form method="post"><input type="hidden" name="kriteria" value="<?= $kid ?>">
<table class="tbl"><tr><th>Provider 1</th><th>Provider 2</th><th>Nilai Perbandingan (1–9)</th></tr>
<?php for ($i = 0; $i < count($P); $i++) for ($j = $i + 1; $j < count($P); $j++):
  $key = $P[$i]['id'].'_'.$P[$j]['id']; ?>
<tr><td><?= e($P[$i]['nama']) ?></td><td><?= e($P[$j]['nama']) ?></td>
<td><select name="nilai[<?= $key ?>]"><?= skala_options($pairs[$key] ?? 1) ?></select></td></tr>
<?php endfor; ?></table>
<button class="btn purple" name="aksi" value="hitung">Hitung Bobot Provider</button>
<button class="btn green" name="aksi" value="simpan">Simpan</button>
<button class="btn gray" type="button" onclick="this.form.querySelectorAll('select').forEach(s=>s.value='1')">Reset</button></form>
<?php if ($r) { ?>
<div class="hasil <?= $r['cr'] <= 0.1 ? '' : 'bad' ?>"><h3>Bobot Lokal Provider</h3>
<ol><?php foreach ($P as $i => $p): ?><li><b><?= e($p['nama']) ?></b>: <?= number_format($r['w'][$i], 3) ?></li><?php endforeach; ?></ol>
<b>λ maks = <?= number_format($r['lam'], 3) ?> | CI = <?= number_format(abs($r['ci']), 4) ?> | CR = <?= number_format(abs($r['cr']), 4) ?> (<?= $r['cr'] <= 0.1 ? 'KONSISTEN' : 'TIDAK KONSISTEN, mohon perbaiki penilaian' ?>)</b></div>
<?php } endif; selesai();
