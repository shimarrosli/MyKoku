<?php
session_start();

/* ================== KAWALAN AKSES ================== */
if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login_admin.php");
    exit();
}

/* ================== SAMBUNG DATABASE ================== */
require '../db.php';

/* ================== DATA ADMIN ================== */
$sql_admin = mysqli_query(
    $sambung,
    "SELECT nama_penuh, peranan 
     FROM pengguna 
     WHERE id_pengguna = " . $_SESSION['id_pengguna']
);

$data_admin = mysqli_fetch_assoc($sql_admin);

/* ================== FUNGSI NAMA PENDEK ================== */
function namaPendek($nama_penuh)
{
    $nama_penuh = trim($nama_penuh);

    $kata = explode(" ", $nama_penuh);

    $indeks_bin = array_search('bin', array_map('strtolower', $kata));
    $indeks_binti = array_search('binti', array_map('strtolower', $kata));

    if ($indeks_bin !== false) {
        $kata = array_slice($kata, 0, $indeks_bin);
    } elseif ($indeks_binti !== false) {
        $kata = array_slice($kata, 0, $indeks_binti);
    }

    $kata = array_slice($kata, 0, 2);

    return implode(" ", $kata);
}

/* ================== HEADER ================== */
$nama_pendek = "ADMIN";

if (
    $data_admin &&
    isset($data_admin['nama_penuh']) &&
    trim($data_admin['nama_penuh']) !== ''
) {
    $nama_pendek = namaPendek($data_admin['nama_penuh']);
}

$peranan = strtoupper($_SESSION['peranan']);

/* ================== FILTER ================== */

$id_sesi = isset($_GET['id_sesi']) ? (int)$_GET['id_sesi'] : 0;
$id_unit = isset($_GET['id_unit']) ? (int)$_GET['id_unit'] : 0;
$cari = trim($_GET['cari'] ?? '');

/* ================== SENARAI SESI ================== */

$list_sesi = mysqli_query($sambung, "
    SELECT *
    FROM sesi
    ORDER BY nama_sesi DESC
");

/* ================== SENARAI UNIT ================== */

$list_unit = mysqli_query($sambung, "
    SELECT *
    FROM unit_koku
    WHERE status_unit = 'aktif'
    ORDER BY nama_unit ASC
");

/* ================== QUERY PELAJAR ================== */

$where = [];

if ($id_sesi > 0) {
    $where[] = "kk.id_sesi = '$id_sesi'";
}

if ($id_unit > 0) {
    $where[] = "kk.id_unit = '$id_unit'";
}

if ($cari != '') {
    $where[] = "p.nama_penuh LIKE '%$cari%'";
}

$where = ["1=1"]; // supaya search tetap jalan walaupun kosong

$where[] = "kk.status_keahlian = 'aktif'";

if ($id_sesi > 0) {
    $where[] = "kk.id_sesi = '$id_sesi'";
}

if ($id_unit > 0) {
    $where[] = "kk.id_unit = '$id_unit'";
}

if ($cari != '') {
    $where[] = "p.nama_penuh LIKE '%$cari%'";
}

$where_sql = "";

if (!empty($where)) {
    $where_sql = "WHERE " . implode(" AND ", $where);
}

/* ================== PAGINATION ================== */

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

if ($page < 1) {
    $page = 1;
}

$limit = 10;

$start = ($page - 1) * $limit;

/* ================== TOTAL DATA ================== */

$query_total = "
SELECT COUNT(*) AS total

FROM koku_pelajar kk

JOIN pelajar pel
ON kk.id_pelajar = pel.id_pelajar

JOIN pengguna p
ON pel.id_pengguna = p.id_pengguna

JOIN unit_koku uk
ON kk.id_unit = uk.id_unit

JOIN sesi s
ON kk.id_sesi = s.id_sesi

$where_sql
";

$total_result = mysqli_query($sambung, $query_total);

$total_row = mysqli_fetch_assoc($total_result);

$total_data = $total_row['total'];

$total_page = ceil($total_data / $limit);

$query = "
SELECT 
    pel.id_pelajar,
    p.nama_penuh,
    pel.tahun,
    pel.kelas,
    uk.nama_unit,
    s.nama_sesi,
    kk.status_keahlian,

    COUNT(k.id_kehadiran) AS jumlah_perjumpaan,

    SUM(
        CASE 
            WHEN k.status_kehadiran = 'hadir'
            THEN 1
            ELSE 0
        END
    ) AS jumlah_hadir,

    COALESCE(
        ROUND(
            SUM(CASE WHEN k.status_kehadiran = 'hadir' THEN 1 ELSE 0 END) * 100
            / NULLIF(COUNT(k.id_kehadiran), 0)
        ,1),
        0
    ) AS peratus

FROM koku_pelajar kk

JOIN pelajar pel
ON kk.id_pelajar = pel.id_pelajar

JOIN pengguna p
ON pel.id_pengguna = p.id_pengguna

JOIN unit_koku uk
ON kk.id_unit = uk.id_unit

JOIN sesi s
ON kk.id_sesi = s.id_sesi

LEFT JOIN kehadiran_koku k
ON k.id_pelajar = kk.id_pelajar
AND k.id_unit = kk.id_unit
AND k.id_sesi = kk.id_sesi

$where_sql

GROUP BY 
kk.id_keahlian

ORDER BY 

peratus DESC,

pel.tahun ASC,

p.nama_penuh ASC

LIMIT $start, $limit
";

$rekod = mysqli_query($sambung, $query);
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Kehadiran Pelajar | MyKoku</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <link rel="stylesheet" href="includes/notif-style.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #e6e6e6;
        }

        .header {
            background: #1c6ed5;
            color: white;

            padding: 15px 30px;

            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .kiri {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .btn-back {
            background: rgba(255, 255, 255, 0.2);

            border: none;
            color: white;

            padding: 8px 12px;

            border-radius: 10px;

            cursor: pointer;
            transition: 0.2s;
        }

        .btn-back:hover {
            background: rgba(255, 255, 255, 0.35);
        }

        .pengguna {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .pengguna button {
            background: #ff7675;

            border: none;

            color: white;

            padding: 8px 16px;

            border-radius: 10px;

            cursor: pointer;
            transition: 0.2s;
        }

        .pengguna button:hover {
            background: #d63031;
        }

        /* ================= CONTENT ================= */

        .container {
            padding: 25px;
        }

        .box {
            background: white;

            border-radius: 18px;

            padding: 25px;
        }

        .tajuk {
            margin-bottom: 20px;
        }

        /* ================= FILTER ================= */

        .filter-box {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 15px;

            margin-bottom: 25px;
        }

        .filter-box input,
        .filter-box select {
            width: 100%;

            padding: 12px;

            border: 1px solid #ccc;

            border-radius: 10px;

            outline: none;
        }

        .btn-filter {
            background: #1c6ed5;
            color: white;

            border: none;

            border-radius: 10px;

            cursor: pointer;

            padding: 12px;
        }

        .btn-filter:hover {
            background: #1452a3;
        }

        /* ================= PAGINATION ================= */

        .pagination {
            margin-top: 25px;

            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;

            flex-wrap: wrap;
        }

        .pagination a {
            text-decoration: none;

            min-width: 40px;
            height: 40px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: 10px;

            background: #f1f5f9;

            color: #333;

            font-weight: 500;

            transition: 0.2s;
        }

        .pagination a:hover {
            background: #dbeafe;
        }

        .pagination a.active {
            background: #1c6ed5;
            color: white;
        }

        /* ================= TABLE ================= */

        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table th {
            background: #1c6ed5;
            color: white;

            padding: 14px;

            text-align: left;
        }

        table td {
            padding: 14px;

            border-bottom: 1px solid #eee;
        }

        table tr:hover {
            background: #f8fbff;
        }

        /* ================= BADGE ================= */

        .badge {
            padding: 6px 12px;

            border-radius: 30px;

            font-size: 13px;
            font-weight: 600;
        }

        .hijau {
            background: #d4f8df;
            color: #15803d;
        }

        .kuning {
            background: #fff4cc;
            color: #b7791f;
        }

        .merah {
            background: #ffd6d6;
            color: #c53030;
        }

        @media(max-width:700px) {

            .header {
                padding: 15px;
            }

            .container {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

    <!-- ================= HEADER ================= -->

    <div class="header">

        <div class="kiri">

            <button class="btn-back"
                onclick="location.href='kehadiran_admin.php'">

                <i class="fa fa-arrow-left"></i>

            </button>

            <strong>Kehadiran Mengikut Pelajar</strong>

        </div>

        <div class="pengguna">

            <?php include 'includes/notification.php'; ?>

            <i class="fa fa-user-circle" style="font-size:28px;"></i>

            <div>
                <strong><?= htmlspecialchars($nama_pendek) ?></strong><br>

                <small><?= htmlspecialchars($peranan) ?></small>
            </div>

            <button onclick="location.href='log_keluar.php'">

                <i class="fa fa-sign-out"></i> Log Keluar

            </button>

        </div>
    </div>

    <!-- ================= CONTENT ================= -->

    <div class="container">

        <div class="box">

            <div class="tajuk">
                <h2>Semakan Kehadiran Pelajar</h2>
            </div>

            <!-- FILTER -->

            <form method="GET">

                <div class="filter-box">

                    <!-- SESI -->

                    <select name="id_sesi">

                        <option value="">
                            -- Pilih Sesi --
                        </option>

                        <?php while ($s = mysqli_fetch_assoc($list_sesi)) : ?>

                            <option value="<?= $s['id_sesi'] ?>"
                                <?= ($id_sesi == $s['id_sesi']) ? 'selected' : '' ?>>

                                <?= htmlspecialchars($s['nama_sesi']) ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                    <!-- UNIT -->

                    <select name="id_unit">

                        <option value="">
                            -- Pilih Kelab / Unit --
                        </option>

                        <?php while ($u = mysqli_fetch_assoc($list_unit)) : ?>

                            <option value="<?= $u['id_unit'] ?>"
                                <?= ($id_unit == $u['id_unit']) ? 'selected' : '' ?>>

                                <?= htmlspecialchars($u['nama_unit']) ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                    <!-- SEARCH -->

                    <input type="text"
                        name="cari"
                        placeholder="Cari nama pelajar..."
                        value="<?= htmlspecialchars($cari) ?>">

                    <!-- BUTTON -->

                    <button class="btn-filter">

                        <i class="fa fa-search"></i>
                        Cari

                    </button>

                </div>

            </form>

            <!-- TABLE -->

            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>
                            <th>Bil</th>
                            <th>Nama Pelajar</th>
                            <th>Kelas</th>
                            <th>Kelab / Unit</th>
                            <th>Sesi</th>
                            <th>Status</th>
                            <th>Hadir</th>
                            <th>Jumlah</th>
                            <th>Peratus</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php
                        $bil = 1;

                        if (mysqli_num_rows($rekod) > 0):

                            while ($row = mysqli_fetch_assoc($rekod)) :

                                $jumlah = $row['jumlah_perjumpaan'];
                                $hadir = $row['jumlah_hadir'];

                                $peratus = 0;

                                if ($jumlah > 0) {
                                    $peratus = ($hadir / $jumlah) * 100;
                                }

                                if ($peratus >= 80) {
                                    $badge = "hijau";
                                } elseif ($peratus >= 50) {
                                    $badge = "kuning";
                                } else {
                                    $badge = "merah";
                                }
                        ?>

                                <tr>

                                    <td><?= $bil++ ?></td>

                                    <td>
                                        <?= htmlspecialchars($row['nama_penuh']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['tahun']) ?>
                                        <?= htmlspecialchars($row['kelas']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['nama_unit']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['nama_sesi']) ?>
                                    </td>

                                    <td>

                                        <?php if ($row['status_keahlian'] == 'aktif'): ?>

                                            <span class="badge hijau">
                                                Aktif
                                            </span>

                                        <?php else: ?>

                                            <span class="badge merah">
                                                Tidak Aktif
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <?= $hadir ?>
                                    </td>

                                    <td>
                                        <?= $jumlah ?>
                                    </td>

                                    <td>

                                        <span class="badge <?= $badge ?>">

                                            <?= number_format($peratus, 1) ?>%

                                        </span>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else : ?>

                            <tr>

                                <td colspan="9" style="text-align:center;">

                                    Tiada rekod dijumpai

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>
                <!-- PAGINATION -->

                <div class="pagination">

                    <?php if ($page > 1): ?>

                        <a href="?id_sesi=<?= $id_sesi ?>&id_unit=<?= $id_unit ?>&cari=<?= urlencode($cari) ?>&page=<?= $page - 1 ?>">

                            <i class="fa fa-angle-left"></i>

                        </a>

                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $total_page; $i++): ?>

                        <a href="?id_sesi=<?= $id_sesi ?>&id_unit=<?= $id_unit ?>&cari=<?= urlencode($cari) ?>&page=<?= $i ?>"

                            class="<?= ($page == $i) ? 'active' : '' ?>">

                            <?= $i ?>

                        </a>

                    <?php endfor; ?>

                    <?php if ($page < $total_page): ?>

                        <a href="?id_sesi=<?= $id_sesi ?>&id_unit=<?= $id_unit ?>&cari=<?= urlencode($cari) ?>&page=<?= $page + 1 ?>">

                            <i class="fa fa-angle-right"></i>

                        </a>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

    <script src="includes/notif.js"></script>

</body>

</html>