
<?php

require_once 'config.php';

need_level(['Admin', 'Guru']);

// ==========================================
// FILTER DATA
// ==========================================

$dari   = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$tah    = $_GET['tahapan'] ?? '';
$per    = (int) ($_GET['perangkat'] ?? 0);
$kelas  = trim($_GET['kelas'] ?? '');

$where = ['c.tanggal BETWEEN ? AND ?'];
$t = 'ss';
$p = [$dari, $sampai];

if (in_array($tah, TAHAPAN)) {
    $where[] = 'd.tahapan = ?';
    $t .= 's';
    $p[] = $tah;
}

if ($per) {
    $where[] = 'd.id_perangkat = ?';
    $t .= 'i';
    $p[] = $per;
}

if ($kelas !== '') {
    $where[] = 's.kelas LIKE ?';
    $t .= 's';
    $p[] = "%$kelas%";
}

// ==========================================
// AMBIL DATA LAPORAN
// ==========================================

$rows = db_all(
    'SELECT
        c.tanggal,
        c.jam,
        s.nis,
        s.nama,
        s.kelas,
        p.nama_perangkat,
        d.tahapan,
        d.kondisi,
        d.status,
        d.keterangan
    FROM detail_checklist d
    JOIN checklist c ON c.id_checklist = d.id_checklist
    JOIN siswa s ON s.nis = c.nis
    JOIN perangkat p ON p.id_perangkat = d.id_perangkat
    WHERE ' . implode(' AND ', $where) . '
    ORDER BY c.tanggal, c.jam, s.nama',
    $t,
    $p
);

// ==========================================
// EXPORT DATA KE CSV
// ==========================================

if (isset($_GET['csv'])) {

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_konservasi_energi.csv"');

    $o = fopen('php://output', 'w');

    // BOM agar karakter terbaca dengan baik di Excel
    fwrite($o, "\xEF\xBB\xBF");

    fputcsv($o, [
        'Tanggal',
        'Jam',
        'NIS',
        'Nama',
        'Kelas',
        'Perangkat',
        'Tahapan',
        'Kondisi',
        'Status',
        'Keterangan'
    ]);

    foreach ($rows as $r) {
        fputcsv($o, [
            $r['tanggal'],
            $r['jam'],
            $r['nis'],
            $r['nama'],
            $r['kelas'],
            $r['nama_perangkat'],
            $r['tahapan'],
            $r['kondisi'],
            $r['status'],
            $r['keterangan']
        ]);
    }

    fclose($o);
    exit;
}

// ==========================================
// PERHITUNGAN STATISTIK
// ==========================================

$ya = count(
    array_filter(
        $rows,
        fn($r) => $r['status'] === 'Ya'
    )
);

$persentase = $rows
    ? round(($ya / count($rows)) * 100)
    : 0;

$title = 'Laporan Konservasi Energi';

// ==========================================
// DATA PERANGKAT
// ==========================================

$plist = db_all(
    'SELECT id_perangkat, nama_perangkat
     FROM perangkat
     ORDER BY nama_perangkat'
);

// ==========================================
// TAMPILAN HALAMAN
// ==========================================

require 'header.php';

?>

<!-- ======================================
     FORM FILTER LAPORAN
======================================= -->

<div class="card noprint">

    <form class="inline" method="get">

        <label>
            Dari
            <input
                type="date"
                name="dari"
                value="<?= e($dari) ?>"
            >
        </label>

        <label>
            Sampai
            <input
                type="date"
                name="sampai"
                value="<?= e($sampai) ?>"
            >
        </label>

        <label>
            Tahapan
            <select name="tahapan">
                <option value="">Semua</option>

                <?php foreach (TAHAPAN as $x): ?>
                    <option
                        value="<?= e($x) ?>"
                        <?= $tah === $x ? 'selected' : '' ?>
                    >
                        <?= e($x) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </label>

        <label>
            Perangkat
            <select name="perangkat">
                <option value="0">Semua</option>

                <?php foreach ($plist as $x): ?>
                    <option
                        value="<?= (int) $x['id_perangkat'] ?>"
                        <?= $per == $x['id_perangkat'] ? 'selected' : '' ?>
                    >
                        <?= e($x['nama_perangkat']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </label>

        <label>
            Kelas
            <input
                type="text"
                name="kelas"
                value="<?= e($kelas) ?>"
                placeholder="XI RPL"
            >
        </label>

        <button class="btn sm">
            Tampilkan
        </button>

        <button
            class="btn ghost sm"
            name="csv"
            value="1"
        >
            Unduh CSV
        </button>

        <button
            type="button"
            class="btn ghost sm"
            onclick="window.print()"
        >
            Cetak
        </button>

    </form>

</div>

<!-- ======================================
     HASIL LAPORAN
======================================= -->

<div class="card">

    <p>
        <b>
            Periode <?= tgl($dari) ?> s/d <?= tgl($sampai) ?>
        </b>

        &middot;

        <?= count($rows) ?> item

        &middot;

        Sesuai:

        <b><?= $persentase ?>%</b>

        (<?= $ya ?> Ya, <?= count($rows) - $ya ?> Tidak)
    </p>

    <div class="tw">

        <table>

            <tr>
                <th>Tanggal</th>
                <th>Siswa</th>
                <th>Kelas</th>
                <th>Perangkat</th>
                <th>Tahapan</th>
                <th>Kondisi</th>
                <th>Status</th>
                <th>Keterangan</th>
            </tr>

            <?php foreach ($rows as $r): ?>

                <tr>

                    <td>
                        <?= tgl($r['tanggal']) ?>
                        <small>
                            <?= substr($r['jam'], 0, 5) ?>
                        </small>
                    </td>

                    <td>
                        <?= e($r['nama']) ?>
                    </td>

                    <td>
                        <?= e($r['kelas']) ?>
                    </td>

                    <td>
                        <?= e($r['nama_perangkat']) ?>
                    </td>

                    <td>
                        <?= e($r['tahapan']) ?>
                    </td>

                    <td>
                        <?= e($r['kondisi']) ?>
                    </td>

                    <td>
                        <span class="pill <?= $r['status'] === 'Ya' ? 'g' : 'r' ?>">
                            <?= e($r['status']) ?>
                        </span>
                    </td>

                    <td>
                        <?= e($r['keterangan']) ?>
                    </td>

                </tr>

            <?php endforeach; ?>

            <?php if (!$rows): ?>

                <tr>
                    <td colspan="8" class="muted">
                        Tidak ada data pada filter ini.
                    </td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

</div>

<?php require 'footer.php'; ?>
