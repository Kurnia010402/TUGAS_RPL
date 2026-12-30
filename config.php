<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
define('DB_HOST', 'localhost');
define('DB_NAME', 'spk_wifi');
define('DB_USER', 'root');
define('DB_PASS', '');
define('APP_TITLE', 'Sistem Pendukung Keputusan Pemilihan Provider Wi-Fi Rumah pada Kampung Kamurang Menggunakan Metode Analytical Hierarchy Process (AHP) Berbasis Web');

function db() {
    static $pdo;
    if (!$pdo) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    }
    return $pdo;
}
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function need_login() { if (empty($_SESSION['user'])) { header('Location: login.php'); exit; } }
function flash($m = null) {
    if ($m !== null) { $_SESSION['flash'] = $m; return; }
    $f = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']); return $f;
}
