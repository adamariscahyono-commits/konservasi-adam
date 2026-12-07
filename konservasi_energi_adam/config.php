<?php
// Konfigurasi database (sesuaikan bila perlu)
const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'konservasi_energi_adam';

if (session_status() === PHP_SESSION_NONE) session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (Throwable $ex) {
    die('Koneksi database gagal. Pastikan MySQL aktif dan database <b>' . konservasi_adam . '</b> sudah diimport.');
}

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function db_exec($sql, $types = '', $params = []) {
    global $conn;
    $st = $conn->prepare($sql);
    if ($types !== '') $st->bind_param($types, ...$params);
    $st->execute();
    return $st;
}
function db_all($sql, $types = '', $params = []) {
    return db_exec($sql, $types, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}
function db_one($sql, $types = '', $params = []) {
    $r = db_all($sql, $types, $params);
    return $r ? $r[0] : null;
}

function flash($msg, $type = 'ok') { $_SESSION['flash'] = [$msg, $type]; }
function redirect($url) { header("Location: $url"); exit; }

function need_login() { if (empty($_SESSION['user'])) redirect('login.php'); }
function need_level(array $levels) {
    need_login();
    if (!in_array($_SESSION['user']['level'], $levels, true)) {
        flash('Anda tidak memiliki akses ke halaman itu.', 'err');
        redirect('dashboard.php');
    }
}
function is_level(...$levels) { return !empty($_SESSION['user']) && in_array($_SESSION['user']['level'], $levels, true); }

const TAHAPAN = ['SEBELUM', 'SELAMA', 'SESUDAH', '5R'];
function tgl($d) { return $d ? date('d-m-Y', strtotime($d)) : '-'; }
