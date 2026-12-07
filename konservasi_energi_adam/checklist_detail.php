
<?php

require_once 'config.php';

need_login();

// ==========================================
// AMBIL ID CHECKLIST
// ==========================================

$id = (int) ($_GET['id'] ?? 0);

// ==========================================
// AMBIL DATA CHECKLIST DAN IDENTITAS SISWA
// ==========================================

$c = db_one(
    'SELECT
        c.*,
        s.nama,
        s.kelas
     FROM checklist c
     JOIN siswa s
        ON s.nis = c.nis
     WHERE c.id_checklist = ?',
    'i',
    [$id]
);

// ==========================================
// VALIDASI CHECKLIST DAN HAK AKSES
// ==========================================

if (
    !$c ||
    (
        $_SESSION['user']['nis'] &&
        $_SESSION['user']['nis'] != $c['nis']
    )
) {

    flash('Checklist tidak ditemukan.', 'err');

    redirect('checklist.php');

}

// ==========================================
// AMBIL DETAIL CHECKLIST
// ==========================================

$d = db_all(
    'SELECT
        d.*,
        p.nama_perangkat,
        p.jenis
     FROM detail_checklist d
     JOIN perangkat p
        ON p.id_perangkat = d.id_perangkat
     WHERE d.id_checklist = ?
     ORDER BY
        FIELD(
            d.tahapan,
            "SEBELUM",
            "SELAMA",
            "SESUDAH",
            "5R"
        ),
        p.nama_perangkat',
    'i',
    [$id]
);

// ==========================================
// PERHITUNGAN STATUS CHECKLIST
// ==========================================

// Menghitung jumlah status Ya

$ya = count(
    array_filter(
        $d,
        fn($x) => $x['status'] === 'Ya'
    )
);

// Menghitung total item checklist

$total = count($d);

// Menghitung persentase kesesuaian

$persen = $total > 0
    ? round(($ya / $total) * 100)
    : 0;

// ==========================================
// PENGATURAN HALAMAN
// ==========================================

$title = 'Detail Checklist #' . $id;

require 'header.php';

?>

<!-- ======================================
     DETAIL CHECKLIST KONSERVASI ENERGI
======================================= -->

<div class="card">

    <!-- ==================================
         INFORMASI CHECKLIST
    =================================== -->

    <div class="meta">

        <!-- Nama Siswa -->

        <div>

            <small>
                Siswa
            </small>

            <b>
                <?= e($c['nama']) ?>
            </b>

        </div>

        <!-- NIS dan Kelas -->

        <div>

            <small>
                NIS / Kelas
            </small>

            <b>
                <?= e($c['nis']) ?>
                /
                <?= e($c['kelas']) ?>
            </b>

        </div>

        <!-- Tanggal dan Jam -->

        <div>

            <small>
                Waktu
            </small>

            <b>
                <?= tgl($c['tanggal']) ?>,
                <?= substr($c['jam'], 0, 5) ?>
            </b>

        </div>

        <!-- Persentase Kesesuaian -->

        <div>

            <small>
                Kesesuaian
            </small>

            <b>
                <?= $persen ?>%
                (<?= $ya ?>/<?= $total ?>)
            </b>

        </div>

    </div>

    <!-- ==================================
         TABEL DETAIL CHECKLIST
    =================================== -->

    <div class="tw">

        <table>

            <tr>

                <th>Tahapan</th>
                <th>Perangkat</th>
                <th>Kondisi</th>
                <th>Status</th>
                <th>Keterangan</th>

            </tr>

            <!-- Menampilkan Detail Checklist -->

            <?php foreach ($d as $r): ?>

                <tr>

                    <!-- Tahapan -->

                    <td>

                        <span class="chip">
                            <?= e($r['tahapan']) ?>
                        </span>

                    </td>

                    <!-- Nama Perangkat dan Jenis -->

                    <td>

                        <?= e($r['nama_perangkat']) ?>

                        <small class="muted">
                            (<?= e($r['jenis']) ?>)
                        </small>

                    </td>

                    <!-- Kondisi Perangkat -->

                    <td>
                        <?= e($r['kondisi']) ?>
                    </td>

                    <!-- Status Kesesuaian -->

                    <td>

                        <span class="pill <?= $r['status'] === 'Ya' ? 'g' : 'r' ?>">

                            <?= e($r['status']) ?>

                        </span>

                    </td>

                    <!-- Keterangan -->

                    <td>
                        <?= e($r['keterangan']) ?>
                    </td>

                </tr>

            <?php endforeach; ?>

            <!-- Jika Tidak Ada Detail Checklist -->

            <?php if (!$d): ?>

                <tr>

                    <td colspan="5" class="muted">
                        Belum ada detail checklist.
                    </td>

                </tr>

            <?php endif; ?>

        </table>

    </div>

    <!-- ==================================
         TOMBOL NAVIGASI DAN CETAK
    =================================== -->

    <a
        class="btn ghost"
        href="checklist.php"
    >
        ← Kembali
    </a>

    <button
        type="button"
        class="btn"
        onclick="window.print()"
    >
        Cetak
    </button>

</div>

<?php require 'footer.php'; ?>
