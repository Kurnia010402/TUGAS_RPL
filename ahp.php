<?php
// Random Index (Saaty) untuk n = 1..15
const RI_TABLE = [1=>0, 2=>0, 3=>0.58, 4=>0.90, 5=>1.12, 6=>1.24, 7=>1.32, 8=>1.41,
                  9=>1.45, 10=>1.49, 11=>1.51, 12=>1.48, 13=>1.56, 14=>1.57, 15=>1.59];

function load_kriteria() { return db()->query("SELECT * FROM kriteria ORDER BY id")->fetchAll(); }
function load_provider() { return db()->query("SELECT * FROM provider ORDER BY id")->fetchAll(); }

function pairs_kriteria() {
    $p = [];
    foreach (db()->query("SELECT * FROM perbandingan_kriteria") as $r) $p[$r['kriteria1_id'].'_'.$r['kriteria2_id']] = $r['nilai'];
    return $p;
}
function pairs_provider($kid) {
    $st = db()->prepare("SELECT * FROM perbandingan_provider WHERE kriteria_id=?"); $st->execute([$kid]);
    $p = [];
    foreach ($st as $r) $p[$r['provider1_id'].'_'.$r['provider2_id']] = $r['nilai'];
    return $p;
}

// Bangun matriks perbandingan berpasangan (resiprokal otomatis)
function ahp_matrix(array $ids, array $pairs) {
    $n = count($ids); $m = [];
    for ($i = 0; $i < $n; $i++) {
        $m[$i][$i] = 1;
        for ($j = $i + 1; $j < $n; $j++) {
            $v = (float)($pairs[$ids[$i].'_'.$ids[$j]] ?? 1);
            if ($v <= 0) $v = 1;
            $m[$i][$j] = $v; $m[$j][$i] = 1 / $v;
        }
    }
    return $m;
}

// Normalisasi kolom -> eigen vector, lambda max, CI, CR
function ahp_weights(array $m) {
    $n = count($m); $col = array_fill(0, $n, 0);
    for ($i = 0; $i < $n; $i++) for ($j = 0; $j < $n; $j++) $col[$j] += $m[$i][$j];
    $w = [];
    for ($i = 0; $i < $n; $i++) {
        $s = 0; for ($j = 0; $j < $n; $j++) $s += $m[$i][$j] / $col[$j];
        $w[$i] = $s / $n;
    }
    $lam = 0;
    for ($i = 0; $i < $n; $i++) {
        $s = 0; for ($j = 0; $j < $n; $j++) $s += $m[$i][$j] * $w[$j];
        $lam += $s / $w[$i];
    }
    $lam /= $n;
    $ci = $n > 1 ? ($lam - $n) / ($n - 1) : 0;
    $ri = RI_TABLE[$n] ?? 1.59;
    $cr = $ri > 0 ? $ci / $ri : 0;
    return ['w' => $w, 'lam' => $lam, 'ci' => $ci, 'cr' => $cr];
}

// Perhitungan AHP lengkap: bobot kriteria x bobot lokal provider
function ahp_hitung() {
    $K = load_kriteria(); $P = load_provider();
    if (count($K) < 2 || count($P) < 2) return ['error' => 'Minimal harus ada 2 kriteria dan 2 provider.'];
    $kid = array_column($K, 'id'); $pid = array_column($P, 'id');

    $needK = count($K) * (count($K) - 1) / 2;
    if (count(pairs_kriteria()) < $needK) return ['error' => 'Perbandingan kriteria belum lengkap. Isi dan simpan dulu di menu Perbandingan Kriteria.'];

    $ck = ahp_weights(ahp_matrix($kid, pairs_kriteria()));
    $skor = array_fill(0, count($P), 0.0); $rinci = []; $tidak = [];
    $needP = count($P) * (count($P) - 1) / 2;
    foreach ($K as $i => $k) {
        $pp = pairs_provider($k['id']);
        if (count($pp) < $needP) return ['error' => 'Perbandingan provider untuk kriteria "'.$k['nama'].'" belum lengkap.'];
        $r = ahp_weights(ahp_matrix($pid, $pp));
        if ($r['cr'] > 0.1) $tidak[] = $k['nama'];
        foreach ($P as $j => $p) { $rinci[$p['id']][$k['nama']] = $ck['w'][$i] * $r['w'][$j]; $skor[$j] += $ck['w'][$i] * $r['w'][$j]; }
    }
    $rank = [];
    foreach ($P as $j => $p) $rank[] = ['provider_id' => $p['id'], 'nama' => $p['nama'], 'skor' => $skor[$j]];
    usort($rank, fn($a, $b) => $b['skor'] <=> $a['skor']);
    foreach ($rank as $i => &$r) $r['peringkat'] = $i + 1;
    return ['ci' => $ck['ci'], 'cr' => $ck['cr'], 'konsisten' => $ck['cr'] <= 0.1 && !$tidak, 'bobot' => $ck['w'], 'ranking' => $rank,
        'lam' => $ck['lam'], 'kriteria' => array_column($K, 'nama'), 'rinci' => $rinci, 'tidak_konsisten' => $tidak];
}

// Pilihan skala Saaty: 9..1..1/9
function skala_options($sel) {
    $o = function ($v, $l) use ($sel) {
        return '<option value="'.round($v, 6).'"'.(abs((float)$sel - $v) < 0.0001 ? ' selected' : '').'>'.$l.'</option>';
    };
    $h = '';
    for ($i = 9; $i >= 2; $i--) $h .= $o($i, $i);
    $h .= $o(1, '1');
    for ($i = 2; $i <= 9; $i++) $h .= $o(1 / $i, '1/'.$i);
    return $h;
}

// Validasi nilai dari formulir: semua pasangan harus ada dan bernilai skala 1-9 atau kebalikannya.
// Mengembalikan array pasangan => nilai, atau null bila tidak valid.
function baca_nilai($input, array $ids) {
    if (!is_array($input)) return null;
    $skala = range(1, 9);
    for ($i = 2; $i <= 9; $i++) $skala[] = 1 / $i;
    $hasil = []; $n = count($ids);
    for ($i = 0; $i < $n; $i++) for ($j = $i + 1; $j < $n; $j++) {
        $key = $ids[$i].'_'.$ids[$j]; $v = $input[$key] ?? null; $cocok = null;
        if (!is_numeric($v)) return null;
        foreach ($skala as $s) if (abs((float)$v - $s) < 0.0001) { $cocok = $s; break; }
        if ($cocok === null) return null;
        $hasil[$key] = $cocok;
    }
    return count($input) === count($hasil) ? $hasil : null;
}
