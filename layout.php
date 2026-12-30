<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/ahp.php';
need_login();

function mulai($judul, $aktif, $topbar = false) {
    $menu = ['dashboard' => ['Dashboard', 'dashboard.php'], 'kriteria' => ['Kelola Kriteria', 'kriteria.php'],
        'provider' => ['Kelola Provider', 'provider.php'], 'pk' => ['Perbandingan Kriteria', 'perbandingan_kriteria.php'],
        'pp' => ['Perbandingan Provider', 'perbandingan_provider.php'], 'ahp' => ['Hitung AHP', 'hitung_ahp.php'],
        'laporan' => ['Laporan Hasil', 'laporan.php'], 'logout' => ['Logout', 'logout.php']];
    ?><!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> - <?= e(APP_TITLE) ?></title><link rel="stylesheet" href="assets/style.css"></head>
<body><div class="wrap">
<aside class="sidebar"><h2>SPK Wi-Fi</h2>
<?php foreach ($menu as $k => [$label, $url]): ?><a href="<?= $url ?>" class="<?= $k === $aktif ? 'on' : '' ?>"><?= $label ?></a><?php endforeach; ?>
</aside><main class="main">
<?php if ($topbar): ?><div class="topbar"><?= e($_SESSION['user']) ?> | <a href="logout.php" class="btn-out">Logout</a></div><?php endif; ?>
<h1><?= e($judul) ?></h1>
<?php if ($f = flash()): ?><div class="alert"><?= e($f) ?></div><?php endif;
}
function selesai() { echo '</main></div></body></html>'; }

// CRUD generik untuk tabel kriteria / provider
function crud_page($tbl, $judul, $aktif, $label) {
    $pdo = db(); $self = basename($_SERVER['SCRIPT_NAME']);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $a = $_POST['aksi'] ?? ''; $id = (int)($_POST['id'] ?? 0);
        $kode = trim($_POST['kode'] ?? ''); $nama = trim($_POST['nama'] ?? '');
        $panjang = fn($s) => preg_match_all('/./us', $s);
        if ($a !== 'hapus' && ($kode === '' || $nama === '')) { flash('Gagal menyimpan: kode dan nama wajib diisi.'); header('Location: ' . $self); exit; }
        if ($a !== 'hapus' && $panjang($kode) > 10) { flash('Gagal menyimpan: kode maksimal 10 karakter.'); header('Location: ' . $self); exit; }
        if ($a !== 'hapus' && $panjang($nama) > 100) { flash('Gagal menyimpan: nama maksimal 100 karakter.'); header('Location: ' . $self); exit; }
        try {
            if ($a === 'hapus') { $pdo->prepare("DELETE FROM $tbl WHERE id=?")->execute([$id]); flash('Data dihapus.'); }
            elseif ($kode !== '' && $nama !== '') {
                if ($a === 'ubah') $pdo->prepare("UPDATE $tbl SET kode=?, nama=? WHERE id=?")->execute([$kode, $nama, $id]);
                else $pdo->prepare("INSERT INTO $tbl (kode, nama) VALUES (?, ?)")->execute([$kode, $nama]);
                flash('Data tersimpan.');
            }
        } catch (PDOException $ex) { flash($ex->getCode() == '23000' ? 'Gagal menyimpan: kode sudah dipakai.' : 'Terjadi kesalahan basis data.'); }
        header('Location: ' . $self); exit;
    }
    $edit = null;
    if (isset($_GET['edit'])) { $st = $pdo->prepare("SELECT * FROM $tbl WHERE id=?"); $st->execute([(int)$_GET['edit']]); $edit = $st->fetch(); }
    $rows = $pdo->query("SELECT * FROM $tbl ORDER BY id")->fetchAll();
    mulai($judul, $aktif); ?>
<form method="post" class="inline">
  <input type="hidden" name="aksi" value="<?= $edit ? 'ubah' : 'tambah' ?>"><input type="hidden" name="id" value="<?= $edit['id'] ?? 0 ?>">
  <input name="kode" placeholder="Kode" value="<?= e($edit['kode'] ?? '') ?>" required style="width:90px">
  <input name="nama" placeholder="Nama <?= e($label) ?>" value="<?= e($edit['nama'] ?? '') ?>" required style="width:280px">
  <button class="btn green"><?= $edit ? 'Ubah' : 'Tambah' ?></button>
  <?php if ($edit): ?><a href="<?= $self ?>" class="btn gray">Batal</a><?php endif; ?>
</form>
<p><i>Perhatian: menambah atau menghapus data mengharuskan perbandingan dilengkapi ulang, lalu AHP dihitung dan disimpan kembali.</i></p>
<table class="tbl"><tr><th>No</th><th>Kode</th><th>Nama <?= e($label) ?></th><th>Aksi</th></tr>
<?php foreach ($rows as $i => $r): ?><tr><td><?= $i + 1 ?></td><td><?= e($r['kode']) ?></td><td><?= e($r['nama']) ?></td>
<td><a class="btn orange" href="<?= $self ?>?edit=<?= $r['id'] ?>">Edit</a>
<form method="post" style="display:inline" onsubmit="return confirm('Hapus data ini beserta perbandingannya?')">
<input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn red">Hapus</button></form></td></tr>
<?php endforeach; ?></table><?php
    selesai();
}
