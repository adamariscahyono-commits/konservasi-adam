
<?php

require_once 'config.php';

need_level(['Admin', 'Guru']);

// ==========================================
// HAK AKSES
// ==========================================

$admin = is_level('Admin');

// ==========================================
// PROSES TAMBAH, EDIT, DAN HAPUS DATA SISWA
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        // ==================================
        // HAPUS DATA SISWA (ADMIN SAJA)
        // ==================================

        if (($_POST['aksi'] ?? '') === 'hapus') {

            if (!$admin) {
                throw new Exception('Guru tidak memiliki akses menghapus siswa.');
            }

            db_exec(
                'DELETE FROM siswa WHERE nis = ?',
                'i',
                [(int) ($_POST['nis'] ?? 0)]
            );

            flash('Data siswa dihapus (checklist terkait ikut terhapus).');

        } else {

            // ==============================
            // AMBIL DATA DARI FORM
            // ==============================

            $nis = (int) ($_POST['nis'] ?? 0);
            $nama = trim($_POST['nama'] ?? '');
            $kelas = trim($_POST['kelas'] ?? '');
            $old_nis = trim($_POST['old_nis'] ?? '');

            // ==============================
            // GURU TIDAK BOLEH MENAMBAH
            // ==============================

            if (!$admin && $old_nis === '') {
                throw new Exception('Guru hanya boleh mengedit data siswa.');
            }

            // ==============================
            // VALIDASI DATA SISWA
            // ==============================

            if ($nis <= 0 || $nama === '' || $kelas === '') {
                throw new Exception('Semua field wajib diisi.');
            }

            // ==============================
            // UPDATE DATA SISWA
            // ==============================

            if ($old_nis !== '') {

                // Pastikan data lama benar-benar ada
                $cek = db_one(
                    'SELECT nis FROM siswa WHERE nis = ?',
                    'i',
                    [(int) $old_nis]
                );

                if (!$cek) {
                    throw new Exception('Data siswa tidak ditemukan.');
                }

                db_exec(
                    'UPDATE siswa
                     SET nis = ?,
                         nama = ?,
                         kelas = ?
                     WHERE nis = ?',
                    'issi',
                    [
                        $nis,
                        $nama,
                        $kelas,
                        (int) $old_nis
                    ]
                );

                flash('Data siswa diperbarui.');

            } else {

                // ==========================
                // TAMBAH DATA SISWA (ADMIN)
                // ==========================

                if (!$admin) {
                    throw new Exception('Anda tidak memiliki akses menambah siswa.');
                }

                db_exec(
                    'INSERT INTO siswa (nis, nama, kelas)
                     VALUES (?, ?, ?)',
                    'iss',
                    [
                        $nis,
                        $nama,
                        $kelas
                    ]
                );

                flash('Siswa ditambahkan.');

            }

        }

    } catch (mysqli_sql_exception $ex) {

        flash(
            $ex->getCode() == 1062
                ? 'NIS sudah terdaftar.'
                : 'Gagal menyimpan: ' . $ex->getMessage(),
            'err'
        );

    } catch (Exception $ex) {

        flash($ex->getMessage(), 'err');

    }

    redirect('siswa.php');

}

// ==========================================
// AMBIL DATA SISWA UNTUK DIEDIT
// ==========================================

$edit = isset($_GET['edit'])
    ? db_one(
        'SELECT * FROM siswa WHERE nis = ?',
        'i',
        [(int) $_GET['edit']]
    )
    : null;

// ==========================================
// PENCARIAN DATA SISWA
// ==========================================

$q = trim($_GET['q'] ?? '');

$rows = db_all(
    'SELECT *
     FROM siswa
     WHERE nama LIKE ?
        OR kelas LIKE ?
        OR nis LIKE ?
     ORDER BY kelas, nama',
    'sss',
    [
        "%$q%",
        "%$q%",
        "%$q%"
    ]
);

// ==========================================
// PENGATURAN HALAMAN
// ==========================================

$title = 'Data Siswa';

require 'header.php';

?>

<!-- ======================================
     KONTEN HALAMAN DATA SISWA
======================================= -->

<div class="grid2 <?= $admin ? 'side' : '' ?>">

    <!-- ==================================
         FORM TAMBAH DAN EDIT SISWA
    =================================== -->

    <?php if ($admin || $edit): ?>

        <form method="post" class="card">

            <h3>
                <?= $edit ? 'Edit Siswa' : 'Tambah Siswa' ?>
            </h3>

            <input
                type="hidden"
                name="old_nis"
                value="<?= e($edit['nis'] ?? '') ?>"
            >

            <!-- NIS -->

            <label>
                NIS

                <input
                    type="number"
                    name="nis"
                    required
                    value="<?= e($edit['nis'] ?? '') ?>"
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

            <!-- KELAS -->

            <label>
                Kelas

                <input
                    type="text"
                    name="kelas"
                    required
                    maxlength="10"
                    placeholder="XI RPL 1"
                    value="<?= e($edit['kelas'] ?? '') ?>"
                >
            </label>

            <!-- SIMPAN -->

            <button type="submit" class="btn">
                Simpan
            </button>

            <!-- BATAL -->

            <?php if ($edit): ?>

                <a
                    class="btn ghost"
                    href="siswa.php"
                >
                    Batal
                </a>

            <?php endif; ?>

        </form>

    <?php endif; ?>

    <!-- ==================================
         TABEL DAN PENCARIAN DATA SISWA
    =================================== -->

    <div class="card">

        <!-- PENCARIAN -->

        <form class="inline" method="get">

            <input
                type="text"
                name="q"
                placeholder="Cari NIS / nama / kelas"
                value="<?= e($q) ?>"
            >

            <button type="submit" class="btn sm">
                Cari
            </button>

        </form>

        <!-- TABEL SISWA -->

        <div class="tw">

            <table>

                <tr>
                    <th>NIS</th>
                    <th>Nama</th>
                    <th>Kelas</th>
                    <th>Aksi</th>
                </tr>

                <?php foreach ($rows as $r): ?>

                    <tr>

                        <td>
                            <?= e($r['nis']) ?>
                        </td>

                        <td>
                            <?= e($r['nama']) ?>
                        </td>

                        <td>
                            <?= e($r['kelas']) ?>
                        </td>

                        <td class="act">

                            <!-- EDIT: ADMIN DAN GURU -->

                            <a
                                class="btn sm"
                                href="?edit=<?= (int) $r['nis'] ?>"
                            >
                                Edit
                            </a>

                            <!-- HAPUS: ADMIN SAJA -->

                            <?php if ($admin): ?>

                                <form
                                    method="post"
                                    onsubmit="return confirm('Hapus siswa ini beserta checklistnya?')"
                                >

                                    <input
                                        type="hidden"
                                        name="aksi"
                                        value="hapus"
                                    >

                                    <input
                                        type="hidden"
                                        name="nis"
                                        value="<?= (int) $r['nis'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn sm danger"
                                    >
                                        Hapus
                                    </button>

                                </form>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <!-- DATA KOSONG -->

                <?php if (!$rows): ?>

                    <tr>
                        <td colspan="4" class="muted">
                            Tidak ada data.
                        </td>
                    </tr>

                <?php endif; ?>

            </table>

        </div>

    </div>

</div>

<?php require 'footer.php'; ?>
