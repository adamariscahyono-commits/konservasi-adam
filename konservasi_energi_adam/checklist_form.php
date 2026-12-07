
<?php

require_once 'config.php';

need_login();

// ==========================================
// DATA PENGGUNA LOGIN
// ==========================================

$myNis = $_SESSION['user']['nis'];

// ==========================================
// AMBIL DATA SISWA
// ==========================================

$siswa = db_all(
    'SELECT nis, nama, kelas
     FROM siswa
     ORDER BY kelas, nama'
);

// ==========================================
// AMBIL DATA PERANGKAT
// ==========================================

$perangkat = db_all(
    'SELECT id_perangkat, nama_perangkat, jenis
     FROM perangkat
     ORDER BY nama_perangkat'
);

// ==========================================
// PROSES SIMPAN CHECKLIST
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    global $conn;

    try {

        // ==================================
        // AMBIL DATA FORM
        // ==================================

        $nis = $myNis ?: (int) ($_POST['nis'] ?? 0);

        $tanggal = $_POST['tanggal'] ?? '';
        $jam = $_POST['jam'] ?? '';

        // ==================================
        // VALIDASI DATA SISWA
        // ==================================

        if (!db_one(
            'SELECT nis FROM siswa WHERE nis = ?',
            'i',
            [$nis]
        )) {

            throw new Exception('Siswa tidak ditemukan.');

        }

        // ==================================
        // VALIDASI TANGGAL DAN JAM
        // ==================================

        if (!$tanggal || !$jam) {

            throw new Exception('Tanggal dan jam wajib diisi.');

        }

        // ==================================
        // AMBIL DATA ITEM CHECKLIST
        // ==================================

        $items = [];

        foreach ($_POST['id_perangkat'] ?? [] as $i => $idp) {

            $tah = $_POST['tahapan'][$i] ?? '';
            $kon = trim($_POST['kondisi'][$i] ?? '');
            $st = $_POST['status'][$i] ?? '';

            // Validasi setiap item checklist

            if (
                !(int) $idp ||
                !in_array($tah, TAHAPAN, true) ||
                !in_array($st, ['Ya', 'Tidak'], true) ||
                $kon === ''
            ) {
                continue;
            }

            // Simpan item yang valid

            $items[] = [
                (int) $idp,
                $tah,
                $kon,
                $st,
                trim($_POST['keterangan'][$i] ?? '')
            ];

        }

        // ==================================
        // VALIDASI JUMLAH ITEM
        // ==================================

        if (!$items) {

            throw new Exception(
                'Isi minimal satu baris perangkat dengan lengkap.'
            );

        }

        // ==================================
        // MULAI TRANSAKSI DATABASE
        // ==================================

        $conn->begin_transaction();

        // ==================================
        // SIMPAN DATA CHECKLIST UTAMA
        // ==================================

        db_exec(
            'INSERT INTO checklist (nis, tanggal, jam)
             VALUES (?, ?, ?)',
            'iss',
            [
                $nis,
                $tanggal,
                $jam . (strlen($jam) === 5 ? ':00' : '')
            ]
        );

        // Ambil ID checklist yang baru dibuat

        $idc = $conn->insert_id;

        // ==================================
        // SIMPAN DETAIL CHECKLIST
        // ==================================

        foreach ($items as $it) {

            db_exec(
                'INSERT INTO detail_checklist
                (
                    id_checklist,
                    id_perangkat,
                    tahapan,
                    kondisi,
                    status,
                    keterangan
                )
                VALUES (?, ?, ?, ?, ?, ?)',
                'iissss',
                [
                    $idc,
                    ...$it
                ]
            );

        }

        // ==================================
        // SELESAIKAN TRANSAKSI
        // ==================================

        $conn->commit();

        flash('Checklist tersimpan.');

        redirect(
            'checklist_detail.php?id=' . $idc
        );

    } catch (Throwable $ex) {

        // ==================================
        // BATALKAN TRANSAKSI JIKA GAGAL
        // ==================================

        if (isset($conn)) {

            try {
                $conn->rollback();
            } catch (Throwable $t) {
                // Abaikan jika rollback gagal
            }

        }

        flash($ex->getMessage(), 'err');

        redirect('checklist_form.php');

    }

}

// ==========================================
// PENGATURAN HALAMAN
// ==========================================

$title = 'Isi Checklist Konservasi Energi';

require 'header.php';

// ==========================================
// FUNGSI MEMBUAT BARIS CHECKLIST
// ==========================================

function row_html($perangkat, $idx = '') {

    ob_start();

    ?>

    <tr class="item">

        <!-- Pilihan Perangkat -->

        <td>

            <select name="id_perangkat[]">

                <?php foreach ($perangkat as $p): ?>

                    <option value="<?= (int) $p['id_perangkat'] ?>">
                        <?= e($p['nama_perangkat']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </td>

        <!-- Pilihan Tahapan -->

        <td>

            <select name="tahapan[]">

                <?php foreach (TAHAPAN as $t): ?>

                    <option value="<?= e($t) ?>">
                        <?= e($t) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </td>

        <!-- Input Kondisi -->

        <td>

            <input
                type="text"
                name="kondisi[]"
                maxlength="100"
                placeholder="mis. Sudah dimatikan"
            >

        </td>

        <!-- Pilihan Status -->

        <td>

            <select name="status[]">

                <option value="Ya">
                    Ya
                </option>

                <option value="Tidak">
                    Tidak
                </option>

            </select>

        </td>

        <!-- Input Keterangan -->

        <td>

            <input
                type="text"
                name="keterangan[]"
                placeholder="Opsional"
            >

        </td>

        <!-- Tombol Hapus Baris -->

        <td>

            <button
                type="button"
                class="btn sm danger"
                onclick="delRow(this)"
            >
                ✕
            </button>

        </td>

    </tr>

    <?php

    return ob_get_clean();

}

?>

<!-- ======================================
     FORM CHECKLIST KONSERVASI ENERGI
======================================= -->

<form method="post" class="card">

    <!-- ==================================
         INFORMASI SISWA DAN WAKTU
    =================================== -->

    <div class="row3">

        <?php if ($myNis): ?>

            <?php

            $me = array_values(
                array_filter(
                    $siswa,
                    fn($s) => $s['nis'] == $myNis
                )
            )[0] ?? null;

            ?>

            <!-- Data Siswa Login -->

            <label>

                Siswa

                <input
                    type="text"
                    value="<?= e(
                        $me
                            ? $me['nama'] . ' (' . $me['nis'] . ')'
                            : $myNis
                    ) ?>"
                    disabled
                >

            </label>

        <?php else: ?>

            <!-- Pilihan Siswa Admin dan Guru -->

            <label>

                Siswa

                <select name="nis" required>

                    <option value="">
                        - pilih siswa -
                    </option>

                    <?php foreach ($siswa as $s): ?>

                        <option value="<?= (int) $s['nis'] ?>">

                            <?= e($s['nama']) ?>
                            -
                            <?= e($s['kelas']) ?>
                            (<?= e($s['nis']) ?>)

                        </option>

                    <?php endforeach; ?>

                </select>

            </label>

        <?php endif; ?>

        <!-- Input Tanggal -->

        <label>

            Tanggal

            <input
                type="date"
                name="tanggal"
                required
                value="<?= date('Y-m-d') ?>"
            >

        </label>

        <!-- Input Jam -->

        <label>

            Jam

            <input
                type="time"
                name="jam"
                required
                value="<?= date('H:i') ?>"
            >

        </label>

    </div>

    <!-- ==================================
         PETUNJUK PENGISIAN
    =================================== -->

    <p class="muted small">

        Pilih <b>Ya</b> bila kondisi sesuai prinsip hemat energi
        (misalnya perangkat dimatikan setelah dipakai),
        dan <b>Tidak</b> bila belum.

    </p>

    <!-- ==================================
         TABEL ITEM CHECKLIST
    =================================== -->

    <div class="tw">

        <table id="tbl">

            <tr>

                <th>Perangkat</th>
                <th>Tahapan</th>
                <th>Kondisi</th>
                <th>Sesuai?</th>
                <th>Keterangan</th>
                <th></th>

            </tr>

            <!-- Baris Checklist Pertama -->

            <?= row_html($perangkat) ?>

        </table>

    </div>

    <!-- ==================================
         TOMBOL TAMBAH BARIS
    =================================== -->

    <button
        type="button"
        class="btn ghost"
        onclick="addRow()"
    >
        + Tambah baris
    </button>

    <!-- ==================================
         TOMBOL SIMPAN CHECKLIST
    =================================== -->

    <button
        type="submit"
        class="btn"
    >
        Simpan Checklist
    </button>

</form>

<!-- ======================================
     TEMPLATE BARIS CHECKLIST
======================================= -->

<template id="tpl">

    <?= row_html($perangkat) ?>

</template>

<!-- ======================================
     JAVASCRIPT TAMBAH DAN HAPUS BARIS
======================================= -->

<script>

// ==========================================
// TAMBAH BARIS CHECKLIST
// ==========================================

function addRow() {

    document
        .querySelector('#tbl')
        .insertAdjacentHTML(
            'beforeend',
            document.getElementById('tpl').innerHTML
        );

}

// ==========================================
// HAPUS BARIS CHECKLIST
// ==========================================

function delRow(button) {

    const rows = document.querySelectorAll('#tbl .item');

    // Minimal harus ada satu baris

    if (rows.length > 1) {

        button.closest('tr').remove();

    }

}

</script>

<?php require 'footer.php'; ?>
