<?php
require 'config.php';
$err = '';
// Buat user default (warga / warga123) jika tabel users masih kosong
$pdo = db();
if ($pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() == 0)
    $pdo->prepare("INSERT INTO users (username,password,nama) VALUES (?,?,?)")->execute(['warga', password_hash('warga123', PASSWORD_DEFAULT), 'Warga']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = $pdo->prepare("SELECT * FROM users WHERE username=?"); $st->execute([trim($_POST['username'] ?? '')]);
    $u = $st->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true); $_SESSION['user'] = $u['nama'];
        header('Location: dashboard.php'); exit;
    }
    $err = 'Username atau password salah.';
}
?><!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login - <?= e(APP_TITLE) ?></title><link rel="stylesheet" href="assets/style.css"></head>
<body class="login"><form class="box" method="post">
<h2>Login</h2>
<?php if ($err): ?><div class="err"><?= e($err) ?></div><?php endif; ?>
<label>Username</label><input name="username" placeholder="Masukkan username" required autofocus>
<label>Password</label><input type="password" name="password" placeholder="Masukkan password" required>
<button>Login</button><button type="reset" class="batal">Batal</button></form></body></html>
