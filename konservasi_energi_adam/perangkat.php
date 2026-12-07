
<?php

require_once 'config.php';

need_login();

$admin = is_level('Admin');

// ==========================================
// PROSES TAMBAH, EDIT, DAN HAPUS PERANGKAT
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

 need_level(['Admin']);

    try {

        // ==================================
        // HAPUS PERANGKAT
        // ==================================

        if (($_POST['aksi'] ?? '') === 'hapus') {

            db_exec(
                'DELETE FROM perangkat WHERE id_perangkat = ?',
                'i',
                [(int) $_POST['id']]
            );

            flash('Perangkat dihapus (detail checklist terkait ikut terhapus).');

        } else {

            // ==============================
            // AMBIL DATA FORM
            // ==============================

            $n = trim($_POST['nama_perangkat'] ?? '');
            $j = trim($_POST['jenis'] ?? '');
            $k = trim($_POST['keterangan'] ?? '');

            if ($n === '' || $j === '') {
                throw new Exception('Nama dan jenis wajib diisi.');
            }

            // ==============================
            // UPDATE DATA PERANGKAT
            // ==============================

            if (!empty($_POST['id'])) {

                db_exec(
                    'UPDATE perangkat
                     SET nama_perangkat = ?,
                         jenis = ?,
                         keterangan = ?
                     WHERE id_perangkat = ?',
                    'sssi',
                    [
                        $n,
                        $j,
                        $k,
                        (int) $_POST['id']
                    ]
                );

                flash('Perangkat diperbarui.');

            } else {

                // ==========================
                // TAMBAH DATA PERANGKAT
                // ==========================

                db_exec(
                    'INSERT INTO perangkat
                     (nama_perangkat, jenis, keterangan)
                     VALUES (?, ?, ?)',
                    'sss',
                    [
                        $n,
                        $j,
                        $k
                    ]
                );

                flash('Perangkat ditambahkan.');

            }

        }

    } catch (Exception $ex) {

        flash($ex->getMessage(), 'err');

    }

    redirect('perangkat.php');

}

// ==========================================
// AMBIL DATA PERANGKAT UNTUK DIEDIT
// ==========================================

$edit = (
    $admin && isset($_GET['edit'])
)
    ? db_one(
        'SELECT * FROM perangkat WHERE id_perangkat = ?',
        'i',
        [(int) $_GET['edit']]
    )
    : null;

// ==========================================
// AMBIL SELURUH DATA PERANGKAT
// ==========================================

$rows = db_all(
    'SELECT
        p.*,
        (
            SELECT COUNT(*)
            FROM detail_checklist d
            WHERE d.id_perangkat = p.id_perangkat
        ) AS dipakai
     FROM perangkat p
     ORDER BY jenis, nama_perangkat'
);

// ==========================================
// PENGATURAN HALAMAN
// ==========================================

$title = 'Data Perangkat';

require 'header.php';

?>

<!-- ======================================
     KONTEN HALAMAN PERANGKAT
======================================= -->

<div class="grid2 <?= $admin ? 'side' : '' ?>">

    <!-- ==================================
         FORM TAMBAH DAN EDIT PERANGKAT
    =================================== -->

    <?php if ($admin): ?>

        <form method="post" class="card">

            <h3>
                <?= $edit ? 'Edit Perangkat' : 'Tambah Perangkat' ?>
            </h3>

            <input
                type="hidden"
                name="id"
                value="<?= e($edit['id_perangkat'] ?? '') ?>"
            >

            <!-- Nama Perangkat -->

            <label>
                Nama perangkat

                <input
                    type="text"
                    name="nama_perangkat"
                    required
                    maxlength="100"
                    value="<?= e($edit['nama_perangkat'] ?? '') ?>"
                >
            </label>

            <!-- Jenis Perangkat -->

            <label>
                Jenis

                <input
                    type="text"
                    name="jenis"
                    required
                    maxlength="50"
                    placeholder="Penerangan / Pendingin / Elektronik"
                    value="<?= e($edit['jenis'] ?? '') ?>"
                >
            </label>

            <!-- Keterangan -->

            <label>
                Keterangan

                <textarea
                    name="keterangan"
                    rows="3"
                ><?= e($edit['keterangan'] ?? '') ?></textarea>
            </label>

            <!-- Tombol Simpan -->

            <button type="submit" class="btn">
                Simpan
            </button>

            <!-- Tombol Batal Edit -->

            <?php if ($edit): ?>

                <a
                    class="btn ghost"
                    href="perangkat.php"
                >
                    Batal
                </a>

            <?php endif; ?>

        </form>

    <?php endif; ?>

    <!-- ==================================
         TABEL DATA PERANGKAT
    =================================== -->

    <div class="card">

        <div class="tw">

            <table>

                <tr>
                    <th>Perangkat</th>
                    <th>Jenis</th>
                    <th>Keterangan</th>
                    <th>Dicek</th>

                    <?php if ($admin): ?>
                        <th>Aksi</th>
                    <?php endif; ?>

                </tr>

                <!-- Menampilkan Data Perangkat -->

                <?php foreach ($rows as $r): ?>

                    <tr>

                        <td>
                            <b>
                                <?= e($r['nama_perangkat']) ?>
                            </b>
                        </td>

                        <td>
                            <span class="chip">
                                <?= e($r['jenis']) ?>
                            </span>
                        </td>

                        <td>
                            <?= e($r['keterangan']) ?>
                        </td>

                        <td>
                            <?= (int) $r['dipakai'] ?>x
                        </td>

                        <!-- Tombol Aksi Admin dan Guru -->

                        <?php if ($admin): ?>

                            <td class="act">

                                <!-- Tombol Edit -->

                                <a
                                    class="btn sm"
                                    href="?edit=<?= (int) $r['id_perangkat'] ?>"
                                >
                                    Edit
                                </a>

                                <!-- Tombol Hapus -->

                                <form
                                    method="post"
                                    onsubmit="return confirm('Hapus perangkat ini?')"
                                >

                                    <input
                                        type="hidden"
                                        name="aksi"
                                        value="hapus"
                                    >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int) $r['id_perangkat'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn sm danger"
                                    >
                                        Hapus
                                    </button>

                                </form>

                            </td>

                        <?php endif; ?>

                    </tr>

                <?php endforeach; ?>

                <!-- Jika Data Kosong -->

                <?php if (!$rows): ?>

                    <tr>
                        <td colspan="<?= $admin ? 5 : 4 ?>" class="muted">
                            Belum ada perangkat.
                        </td>
                    </tr>

                <?php endif; ?>

            </table>

        </div>

    </div>

</div>

<?php require 'footer.php'; ?>
