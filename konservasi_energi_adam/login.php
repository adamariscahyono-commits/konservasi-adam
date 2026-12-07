
<?php

require_once 'config.php';

// ==========================================
// CEK SESSION LOGIN
// ==========================================

if (!empty($_SESSION['user'])) {
    redirect('dashboard.php');
}

$err = '';

// ==========================================
// PROSES LOGIN
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $pw = $_POST['password'] ?? '';

    // Ambil data pengguna berdasarkan username
    $row = db_one(
        'SELECT * FROM users WHERE username = ?',
        's',
        [$username]
    );

    // ======================================
    // VERIFIKASI PASSWORD
    // ======================================

    $hashed = $row &&
        password_get_info($row['password'])['algo'] !== null;

    $cocok = $row && (
        $hashed
            ? password_verify($pw, $row['password'])
            : hash_equals($row['password'], $pw)
    );

    if ($cocok) {

        // ==================================
        // UPDATE PASSWORD MENJADI HASH
        // ==================================

        if (!$hashed) {

            db_exec(
                'UPDATE users SET password = ? WHERE id_user = ?',
                'si',
                [
                    password_hash($pw, PASSWORD_DEFAULT),
                    $row['id_user']
                ]
            );

        }

        // ==================================
        // HUBUNGKAN AKUN SISWA DENGAN NIS
        // ==================================

        $nis = null;

        if (
            $row['level'] === 'Siswa' &&
            ctype_digit($row['username'])
        ) {

            $s = db_one(
                'SELECT nis FROM siswa WHERE nis = ?',
                'i',
                [(int) $row['username']]
            );

            if ($s) {
                $nis = (int) $s['nis'];
            }

        }

        // ==================================
        // BUAT SESSION LOGIN
        // ==================================

        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id'       => $row['id_user'],
            'username' => $row['username'],
            'nama'     => $row['nama'],
            'level'    => $row['level'],
            'nis'      => $nis
        ];

        // Arahkan ke dashboard
        redirect('dashboard.php');

    } else {

        $err = 'Username atau password salah.';

    }

}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="utf-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>Masuk - Konservasi Energi</title>

    <link
        rel="stylesheet"
        href="assets/style.css"
    >

</head>

<body class="loginpage">

    <!-- ==================================
         FORM LOGIN
    =================================== -->

    <form method="post" class="card login">

        <div class="logo">
            ⚡
        </div>

        <h2>
            Konservasi Energi
        </h2>

        <p class="muted">
            Masuk untuk mengisi dan memantau checklist penggunaan perangkat.
        </p>

        <!-- Pesan Kesalahan -->

        <?php if ($err): ?>

            <div class="alert err">
                <?= e($err) ?>
            </div>

        <?php endif; ?>

        <!-- Input Username -->

        <label>
            Username

            <input
                type="text"
                name="username"
                required
                autofocus
                autocomplete="username"
            >

        </label>

        <!-- Input Password -->

        <label>
            Password

            <input
                type="password"
                name="password"
                required
                autocomplete="current-password"
            >

        </label>

        <!-- Tombol Login -->

        <button type="submit" class="btn">
            Masuk
        </button>

        <!-- Informasi Akun -->

        <p class="muted small">
            Contoh: admin / guru / siswa &mdash;
            password:
            <code>password</code>
        </p>

    </form>

</body>
</html>
