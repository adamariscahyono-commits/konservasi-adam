<?php
require_once 'config.php';
need_login();
$u = $_SESSION['user'];
$cur = basename($_SERVER['PHP_SELF']);
$menu = [
    ['dashboard.php', 'Dashboard', ['Admin','Guru','Siswa']],
    ['checklist.php', 'Checklist', ['Admin','Guru','Siswa']],
    ['checklist_form.php', '+ Isi Checklist', ['Admin','Guru','Siswa']],
    ['perangkat.php', 'Perangkat', ['Admin','Guru','Siswa']],
    ['laporan.php', 'Laporan', ['Admin',]],
    ['users.php', 'Pengguna', ['Admin']],
];
?><!DOCTYPE html>
<html lang="id"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Konservasi Energi') ?> - Konservasi Energi</title>
<link rel="stylesheet" href="assets/style.css">
</head><body>
<header class="top">
  <div class="brand">⚡ Konservasi Energi</div>
  <nav>
    <?php foreach ($menu as [$f, $l, $lv]) if (in_array($u['level'], $lv)): ?>
      <a href="<?= $f ?>" class="<?= $cur === $f ? 'on' : '' ?>"><?= $l ?></a>
    <?php endif; ?>
  </nav>
  <div class="who"><?= e($u['nama']) ?> <span class="badge"><?= e($u['level']) ?></span> <a href="logout.php">Keluar</a></div>
</header>
<main>
<?php if (!empty($_SESSION['flash'])): [$m, $t] = $_SESSION['flash']; unset($_SESSION['flash']); ?>
  <div class="alert <?= $t ?>"><?= e($m) ?></div>
<?php endif; ?>
<h1><?= e($title ?? '') ?></h1>
