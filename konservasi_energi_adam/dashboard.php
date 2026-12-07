
<?php

require_once 'config.php';

need_login();

// ==========================================
// PENGATURAN DASHBOARD
// ==========================================

$title = 'Dashboard';

$nis = $_SESSION['user']['nis'];

// Filter berdasarkan akun siswa
// Jika bukan siswa, tampilkan seluruh data

$w = $nis
    ? 'WHERE c.nis = ' . (int) $nis
    : '';

// ==========================================
// STATISTIK CHECKLIST
// ==========================================

$tot = db_one(
    "SELECT
        COUNT(DISTINCT c.id_checklist) AS cl,
        COUNT(d.id_detail) AS dt,
        COALESCE(SUM(d.status = 'Ya'), 0) AS ya,
        COALESCE(SUM(d.status = 'Tidak'), 0) AS tdk
     FROM checklist c
     LEFT JOIN detail_checklist d
        ON d.id_checklist = c.id_checklist
     $w"
);

// ==========================================
// JUMLAH DATA SISWA
// ==========================================

$jSiswa = db_one(
    'SELECT COUNT(*) AS n FROM siswa'
)['n'];

// ==========================================
// JUMLAH DATA PERANGKAT
// ==========================================

$jPer = db_one(
    'SELECT COUNT(*) AS n FROM perangkat'
)['n'];

// ==========================================
// PERHITUNGAN PERSENTASE KEPATUHAN
// ==========================================

$persen = $tot['dt'] > 0
    ? round($tot['ya'] / $tot['dt'] * 100)
    : 0;

// ==========================================
// DATA STATUS PER TAHAPAN
// ==========================================

$perTahap = db_all(
    "SELECT
        d.tahapan,
        SUM(d.status = 'Ya') AS ya,
        SUM(d.status = 'Tidak') AS tdk
     FROM detail_checklist d
     JOIN checklist c
        ON c.id_checklist = d.id_checklist
     $w
     GROUP BY d.tahapan"
);

// Mengelompokkan data berdasarkan tahapan

$perTahap = array_column(
    $perTahap,
    null,
    'tahapan'
);

// ==========================================
// DATA KEPATUHAN PER PERANGKAT
// ==========================================

$perPer = db_all(
    "SELECT
        p.nama_perangkat,
        SUM(d.status = 'Ya') AS ya,
        SUM(d.status = 'Tidak') AS tdk
     FROM perangkat p
     JOIN detail_checklist d
        ON d.id_perangkat = p.id_perangkat
     JOIN checklist c
        ON c.id_checklist = d.id_checklist
     $w
     GROUP BY p.id_perangkat
     ORDER BY p.nama_perangkat"
);

// ==========================================
// CHECKLIST TERBARU
// ==========================================

$last = db_all(
    "SELECT
        c.id_checklist,
        c.tanggal,
        c.jam,
        s.nama,
        s.kelas,
        (
            SELECT COUNT(*)
            FROM detail_checklist x
            WHERE x.id_checklist = c.id_checklist
        ) AS n
     FROM checklist c
     JOIN siswa s
        ON s.nis = c.nis
     $w
     ORDER BY
        c.tanggal DESC,
        c.jam DESC,
        c.id_checklist DESC
     LIMIT 5"
);

// ==========================================
// TAMPILAN HALAMAN
// ==========================================

require 'header.php';

?>

<!-- ======================================
     STATISTIK DASHBOARD
======================================= -->

<div class="stats">

    <!-- Jumlah Checklist -->

    <div class="stat">
        <span>
            <?= (int) $tot['cl'] ?>
        </span>
        Checklist
    </div>

    <!-- Jumlah Item Diperiksa -->

    <div class="stat">
        <span>
            <?= (int) $tot['dt'] ?>
        </span>
        Item diperiksa
    </div>

    <!-- Persentase Kepatuhan -->

    <div class="stat good">
        <span>
            <?= $persen ?>%
        </span>
        Kepatuhan hemat energi
    </div>

    <!-- Jumlah Perangkat -->

    <div class="stat">
        <span>
            <?= (int) $jPer ?>
        </span>
        Perangkat
    </div>

    <!-- Jumlah Siswa (Admin dan Guru) -->

    <?php if (!$nis): ?>

        <div class="stat">
            <span>
                <?= (int) $jSiswa ?>
            </span>
            Siswa
        </div>

    <?php endif; ?>

</div>

<!-- ======================================
     GRAFIK DAN STATISTIK
======================================= -->

<div class="grid2">

    <!-- ==================================
         STATUS PER TAHAPAN
    =================================== -->

    <div class="card">

        <h3>
            Status per tahapan
        </h3>

        <?php foreach (TAHAPAN as $t): ?>

            <?php

            $a = $perTahap[$t] ?? [
                'ya' => 0,
                'tdk' => 0
            ];

            $s = $a['ya'] + $a['tdk'];

            $p = $s
                ? round($a['ya'] / $s * 100)
                : 0;

            ?>

            <div class="bar-row">

                <b>
                    <?= e($t) ?>
                </b>

                <div class="bar">
                    <i style="width: <?= $p ?>%"></i>
                </div>

                <small>
                    <?= (int) $a['ya'] ?> Ya /
                    <?= (int) $a['tdk'] ?> Tidak
                </small>

            </div>

        <?php endforeach; ?>

    </div>

    <!-- ==================================
         KEPATUHAN PER PERANGKAT
    =================================== -->

    <div class="card">

        <h3>
            Kepatuhan per perangkat
        </h3>

        <?php if (!$perPer): ?>

            <p class="muted">
                Belum ada data.
            </p>

        <?php endif; ?>

        <?php foreach ($perPer as $r): ?>

            <?php

            $s = $r['ya'] + $r['tdk'];

            $p = $s
                ? round($r['ya'] / $s * 100)
                : 0;

            ?>

            <div class="bar-row">

                <b>
                    <?= e($r['nama_perangkat']) ?>
                </b>

                <div class="bar">
                    <i style="width: <?= $p ?>%"></i>
                </div>

                <small>
                    <?= $p ?>%
                    (<?= (int) $r['ya'] ?>/<?= (int) $s ?>)
                </small>

            </div>

        <?php endforeach; ?>

    </div>

</div>

<!-- ======================================
     TABEL CHECKLIST TERBARU
======================================= -->

<div class="card">

    <h3>
        Checklist terbaru
    </h3>

    <div class="tw">

        <table>

            <tr>
                <th>Tanggal</th>
                <th>Jam</th>
                <th>Siswa</th>
                <th>Kelas</th>
                <th>Item</th>
                <th></th>
            </tr>

            <!-- Menampilkan Checklist Terbaru -->

            <?php foreach ($last as $r): ?>

                <tr>

                    <td>
                        <?= tgl($r['tanggal']) ?>
                    </td>

                    <td>
                        <?= substr($r['jam'], 0, 5) ?>
                    </td>

                    <td>
                        <?= e($r['nama']) ?>
                    </td>

                    <td>
                        <?= e($r['kelas']) ?>
                    </td>

                    <td>
                        <?= (int) $r['n'] ?>
                    </td>

                    <td>

                        <a
                            class="btn sm"
                            href="checklist_detail.php?id=<?= (int) $r['id_checklist'] ?>"
                        >
                            Lihat
                        </a>

                    </td>

                </tr>

            <?php endforeach; ?>

            <!-- Jika Belum Ada Checklist -->

            <?php if (!$last): ?>

                <tr>
                    <td colspan="6" class="muted">
                        Belum ada checklist.
                    </td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

</div>

<!-- ======================================
     TIPS KONSERVASI ENERGI 5R
======================================= -->

<div class="card tips">

    <h3>
        Tips 5R
    </h3>

    <p>

        <b>Ringkas</b> –
        sisakan perangkat yang perlu saja

        &middot;

        <b>Rapi</b> –
        tata kabel &amp; alat

        &middot;

        <b>Resik</b> –
        bersihkan agar efisien

        &middot;

        <b>Rawat</b> –
        periksa berkala

        &middot;

        <b>Rajin</b> –
        biasakan matikan perangkat setelah dipakai.

    </p>

</div>

<?php require 'footer.php'; ?>
