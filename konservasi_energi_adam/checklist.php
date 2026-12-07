
<?php
require_once 'config.php';

need_login();

$myNis = $_SESSION['user']['nis'];

// ==========================================
// PROSES HAPUS CHECKLIST
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    need_level(['Admin', 'Guru']);

    db_exec(
        'DELETE FROM checklist WHERE id_checklist = ?',
        'i',
        [(int) $_POST['id']]
    );

    flash('Checklist dihapus.');
    redirect('checklist.php');
}

// ==========================================
// FILTER DATA
// ==========================================
$dari    = $_GET['dari'] ?? '';
$sampai  = $_GET['sampai'] ?? '';
$q       = trim($_GET['q'] ?? '');

$where = ['1=1'];
$t     = '';
$p     = [];

if ($myNis) {
    $where[] = 'c.nis = ?';
    $t .= 'i';
    $p[] = $myNis;
}

if ($dari) {
    $where[] = 'c.tanggal >= ?';
    $t .= 's';
    $p[] = $dari;
}

if ($sampai) {
    $where[] = 'c.tanggal <= ?';
    $t .= 's';
    $p[] = $sampai;
}

if ($q !== '') {
    $where[] = '(s.nama LIKE ? OR s.kelas LIKE ?)';
    $t .= 'ss';
    $p[] = "%$q%";
    $p[] = "%$q%";
}

// ==========================================
// AMBIL DATA CHECKLIST
// ==========================================
$sql = "
    SELECT
        c.*,
        s.nama,
        s.kelas,
        COUNT(d.id_detail) AS n,
        COALESCE(SUM(d.status = 'Ya'), 0) AS ya
    FROM checklist c
    JOIN siswa s
        ON s.nis = c.nis
    LEFT JOIN detail_checklist d
        ON d.id_checklist = c.id_checklist
    WHERE " . implode(' AND ', $where) . "
    GROUP BY c.id_checklist
    ORDER BY c.tanggal DESC, c.jam DESC
";

$rows = db_all($sql, $t, $p);

$title = 'Riwayat Checklist';

require 'header.php';
?>

<!-- ======================================
     FILTER DAN TOMBOL AKSI
======================================= -->
<div class="card">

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

        <?php if (!$myNis): ?>
            <label>
                Siswa / Kelas
                <input
                    type="text"
                    name="q"
                    value="<?= e($q) ?>"
                    placeholder="Cari siswa atau kelas..."
                >
            </label>
        <?php endif; ?>

        <button class="btn sm">
            Filter
        </button>

        <a
            href="checklist.php"
            class="btn ghost sm"
        >
            Reset
        </a>

        <a
            href="checklist_form.php"
            class="btn sm right"
        >
            + Isi Checklist
        </a>

    </form>

    <!-- ==================================
         TABEL RIWAYAT CHECKLIST
    =================================== -->
    <div class="tw">

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Tanggal</th>
                    <th>Jam</th>
                    <th>Siswa</th>
                    <th>Kelas</th>
                    <th>Item</th>
                    <th>Sesuai</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($rows as $r): ?>

                    <?php
                    $pr = $r['n']
                        ? round(($r['ya'] / $r['n']) * 100)
                        : 0;

                    $warna = $pr >= 80
                        ? 'g'
                        : ($pr >= 50 ? 'y' : 'r');
                    ?>

                    <tr>
                        <td>
                            <?= (int) $r['id_checklist'] ?>
                        </td>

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
                            <span class="pill <?= $warna ?>">
                                <?= $pr ?>%
                            </span>
                        </td>

                        <td class="act">

                            <a
                                href="checklist_detail.php?id=<?= (int) $r['id_checklist'] ?>"
                                class="btn sm"
                            >
                                Detail
                            </a>

                            <?php if (is_level('Admin', 'Guru')): ?>

                                <form
                                    method="post"
                                    onsubmit="return confirm('Hapus checklist ini?')"
                                >
                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int) $r['id_checklist'] ?>"
                                    >

                                    <button class="btn sm danger">
                                        Hapus
                                    </button>
                                </form>

                            <?php endif; ?>

                        </td>
                    </tr>

                <?php endforeach; ?>

                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="8" class="muted">
                            Belum ada checklist.
                        </td>
                    </tr>
                <?php endif; ?>

            </tbody>
        </table>

    </div>

</div>

<?php require 'footer.php'; ?>
