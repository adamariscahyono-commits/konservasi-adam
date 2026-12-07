
<?php
require_once 'config.php';

need_level(['Admin']);

// ==========================================
// PROSES FORM
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $aksi = $_POST['aksi'] ?? '';

        // --------------------------------------
        // HAPUS PENGGUNA
        // --------------------------------------
        if ($aksi === 'hapus') {
            $id = (int) ($_POST['id'] ?? 0);

            if ($id === (int) $_SESSION['user']['id']) {
                throw new Exception('Tidak dapat menghapus akun sendiri.');
            }

            if ($id <= 0) {
                throw new Exception('ID pengguna tidak valid.');
            }

            db_exec(
                'DELETE FROM users WHERE id_user = ?',
                'i',
                [$id]
            );

            flash('Pengguna berhasil dihapus.');

        } else {
            // ----------------------------------
            // AMBIL DATA FORM
            // ----------------------------------
            $id       = (int) ($_POST['id'] ?? 0);
            $username = trim($_POST['username'] ?? '');
            $nama     = trim($_POST['nama'] ?? '');
            $level    = $_POST['level'] ?? '';
            $password = $_POST['password'] ?? '';

            // ----------------------------------
            // VALIDASI DATA
            // ----------------------------------
            $level_valid = ['Admin', 'Guru', 'Siswa'];

            if (
                $username === '' ||
                $nama === '' ||
                !in_array($level, $level_valid, true)
            ) {
                throw new Exception('Data tidak lengkap atau tidak valid.');
            }

            // ----------------------------------
            // EDIT PENGGUNA
            // ----------------------------------
            if ($id > 0) {
                if ($password !== '') {
                    db_exec(
                        'UPDATE users
                         SET username = ?, nama = ?, level = ?, password = ?
                         WHERE id_user = ?',
                        'ssssi',
                        [
                            $username,
                            $nama,
                            $level,
                            password_hash($password, PASSWORD_DEFAULT),
                            $id
                        ]
                    );
                } else {
                    db_exec(
                        'UPDATE users
                         SET username = ?, nama = ?, level = ?
                         WHERE id_user = ?',
                        'sssi',
                        [
                            $username,
                            $nama,
                            $level,
                            $id
                        ]
                    );
                }

                flash('Pengguna berhasil diperbarui.');

            } else {
                // ----------------------------------
                // TAMBAH PENGGUNA
                // ----------------------------------
                if (strlen($password) < 4) {
                    throw new Exception('Password minimal 4 karakter.');
                }

                db_exec(
                    'INSERT INTO users
                     (username, password, nama, level)
                     VALUES (?, ?, ?, ?)',
                    'ssss',
                    [
                        $username,
                        password_hash($password, PASSWORD_DEFAULT),
                        $nama,
                        $level
                    ]
                );

                flash('Pengguna berhasil ditambahkan.');
            }
        }

    } catch (mysqli_sql_exception $ex) {
        flash(
            $ex->getCode() == 1062
                ? 'Username sudah dipakai.'
                : 'Terjadi kesalahan database.',
            'err'
        );

    } catch (Exception $ex) {
        flash($ex->getMessage(), 'err');
    }

    redirect('users.php');
}

// ==========================================
// AMBIL DATA PENGGUNA
// ==========================================

// Data pengguna yang akan diedit
$edit = null;

if (isset($_GET['edit'])) {
    $id_edit = (int) $_GET['edit'];

    if ($id_edit > 0) {
        $edit = db_one(
            'SELECT * FROM users WHERE id_user = ?',
            'i',
            [$id_edit]
        );
    }
}

// Daftar seluruh pengguna
$rows = db_all(
    'SELECT * FROM users ORDER BY level, username'
);

// ==========================================
// PENGATURAN HALAMAN
// ==========================================
$title = 'Manajemen Pengguna';

require 'header.php';
?>

<!-- ======================================
     KONTEN HALAMAN
======================================= -->

<div class="grid2 side">

    <!-- FORM TAMBAH / EDIT PENGGUNA -->
    <form method="post" class="card">

        <h3>
            <?= $edit ? 'Edit Pengguna' : 'Tambah Pengguna' ?>
        </h3>

        <input
            type="hidden"
            name="id"
            value="<?= e($edit['id_user'] ?? '') ?>"
        >

        <!-- USERNAME -->
        <label>
            Username

            <input
                type="text"
                name="username"
                required
                maxlength="50"
                autocomplete="off"
                value="<?= e($edit['username'] ?? '') ?>"
            >
        </label>

        <!-- NAMA -->
        <label>
            Nama

            <input
                type="text"
                name="nama"
                required
                maxlength="100"
                value="<?= e($edit['nama'] ?? '') ?>"
            >
        </label>

        <!-- LEVEL -->
        <label>
            Level

            <select name="level" required>
                <?php foreach (['Admin', 'Guru', 'Siswa'] as $level): ?>

                    <option
                        value="<?= e($level) ?>"
                        <?= ($edit['level'] ?? '') === $level ? 'selected' : '' ?>
                    >
                        <?= e($level) ?>
                    </option>

                <?php endforeach; ?>
            </select>
        </label>

        <!-- PASSWORD -->
        <label>
            Password

            <?php if ($edit): ?>
                <small>(Kosongkan jika tidak diubah)</small>
            <?php endif; ?>

            <input
                type="password"
                name="password"
                 autocomplete="new-password"
                <?= $edit ? '' : 'required' ?>
            >
        </label>

        <!-- INFORMASI -->
        <p class="muted small">
            Tip: Untuk akun Siswa, gunakan NIS sebagai username
            agar akun otomatis terhubung ke data siswa.
        </p>

        <!-- TOMBOL -->
        <button type="submit" class="btn">
            Simpan
        </button>

        <?php if ($edit): ?>

            <a href="users.php" class="btn ghost">
                Batal
            </a>

        <?php endif; ?>

    </form>


    <!-- TABEL DAFTAR PENGGUNA -->
    <div class="card">

        <div class="tw">

            <table>

                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Nama</th>
                        <th>Level</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!empty($rows)): ?>

                        <?php foreach ($rows as $r): ?>

                            <tr>

                                <td>
                                    <?= e($r['username']) ?>
                                </td>

                                <td>
                                    <?= e($r['nama']) ?>
                                </td>

                                <td>
                                    <span class="badge">
                                        <?= e($r['level']) ?>
                                    </span>
                                </td>

                                <td class="act">

                                    <!-- EDIT -->
                                    <a
                                        href="?edit=<?= (int) $r['id_user'] ?>"
                                        class="btn sm"
                                    >
                                        Edit
                                    </a>

                                    <!-- HAPUS -->
                                    <form
                                        method="post"
                                        onsubmit="return confirm('Hapus pengguna ini?')"
                                    >

                                        <input
                                            type="hidden"
                                            name="aksi"
                                            value="hapus"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int) $r['id_user'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn sm danger"
                                        >
                                            Hapus
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="muted">
                                Belum ada data pengguna.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<?php require 'footer.php'; ?>
