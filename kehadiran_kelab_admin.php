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

/* ================== DEFAULT ================== */

$rekod = null;

$total_ahli = 0;
$purata = 0;
$tertinggi = '-';
$terendah = '-';

/* ================== QUERY ================== */

if ($id_sesi > 0 && $id_unit > 0) {

    $query = "
    SELECT 

        pel.id_pelajar,
        p.nama_penuh,
        pel.tahun,
        pel.kelas,

        kk.status_keahlian,

        COUNT(k.id_kehadiran) AS jumlah_perjumpaan,

        SUM(
            CASE
                WHEN k.status_kehadiran = 'hadir'
                THEN 1
                ELSE 0
            END
        ) AS jumlah_hadir,

        CASE

            WHEN COUNT(k.id_kehadiran) = 0
            THEN 0

            ELSE (

                SUM(
                    CASE
                        WHEN k.status_kehadiran = 'hadir'
                        THEN 1
                        ELSE 0
                    END
                )

                / COUNT(k.id_kehadiran)

            ) * 100

        END AS peratus

    FROM koku_pelajar kk

    JOIN pelajar pel
    ON kk.id_pelajar = pel.id_pelajar

    JOIN pengguna p
    ON pel.id_pengguna = p.id_pengguna

    LEFT JOIN kehadiran_koku k
    ON k.id_pelajar = kk.id_pelajar
    AND k.id_unit = kk.id_unit
    AND k.id_sesi = kk.id_sesi

    WHERE kk.id_sesi = '$id_sesi'
    AND kk.id_unit = '$id_unit'
    AND kk.status_keahlian = 'aktif'

    GROUP BY kk.id_keahlian

    ORDER BY 

    peratus DESC,

    CASE
        WHEN kk.status_keahlian = 'aktif'
        THEN 0
        ELSE 1
    END,

    pel.tahun ASC,
    pel.kelas ASC,

    p.nama_penuh ASC
    ";

    $rekod = mysqli_query($sambung, $query);

    /* ================== STATISTIK ================== */

    $total_ahli = mysqli_num_rows($rekod);

    $jumlah_peratus = 0;

    $top = null;
    $low = null;

    if ($total_ahli > 0) {

        mysqli_data_seek($rekod, 0);

        while ($r = mysqli_fetch_assoc($rekod)) {

            $p = round((float)$r['peratus'], 1);

            $jumlah_peratus += $p;

            if ($top === null) {
                $top = $r['nama_penuh'];
            }

            $low = $r['nama_penuh'];
        }

        $purata = $jumlah_peratus / $total_ahli;

        $tertinggi = $top;
        $terendah = $low;

        mysqli_data_seek($rekod, 0);
    }
}
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">

    <title>Kehadiran Kelab | MyKoku</title>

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
            color: #fff;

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
            color: #fff;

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
            color: #fff;

            padding: 8px 16px;

            border-radius: 10px;

            cursor: pointer;
        }

        .pengguna button:hover {
            background: #d63031;
        }

        /* ================= CONTENT ================= */

        .container {
            padding: 25px;
        }

        .box {
            background: #fff;

            border-radius: 18px;

            padding: 25px;
        }

        .tajuk {
            margin-bottom: 25px;
        }

        /* ================= FILTER ================= */

        .filter-box {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 15px;

            margin-bottom: 30px;
        }

        .filter-box select {
            width: 100%;

            padding: 12px;

            border: 1px solid #ccc;

            border-radius: 10px;

            outline: none;
        }

        .btn-filter {
            background: #1c6ed5;
            color: #fff;

            border: none;

            border-radius: 10px;

            cursor: pointer;

            padding: 12px;
        }

        .btn-filter:hover {
            background: #1452a3;
        }

        /* ================= EMPTY CARD ================= */

        .empty-card {
            background: #f8fbff;

            border: 2px dashed #bcd7ff;

            border-radius: 18px;

            padding: 50px 20px;

            text-align: center;
        }

        .empty-card i {
            font-size: 60px;
            color: #1c6ed5;

            margin-bottom: 20px;
        }

        .empty-card h3 {
            margin-bottom: 10px;
        }

        .empty-card p {
            color: #666;
        }

        /* ================= STATISTIK ================= */

        .statistik {
            display: grid;

            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));

            gap: 20px;

            margin-bottom: 30px;
        }

        .stat-card {
            position: relative;

            background: #f3f7ff;

            border-radius: 22px;

            padding: 24px;

            border: 1px solid #dbe7ff;

            box-shadow:
                0 10px 25px rgba(0, 0, 0, 0.10),
                0 4px 10px rgba(28, 110, 213, 0.10);

            overflow: hidden;

            transition: 0.25s ease;

            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .stat-card:hover {
            transform: translateY(-5px);

            box-shadow:
                0 16px 35px rgba(0, 0, 0, 0.14),
                0 6px 14px rgba(28, 110, 213, 0.14);
        }

        .stat-card h4 {
            color: #5f6b7a;

            font-size: 14px;

            font-weight: 500;

            margin-bottom: 10px;

            letter-spacing: 0.3px;
        }

        .stat-card h2 {
            color: #1c6ed5;

            font-size: 20px;

            font-weight: 650;

            line-height: 1.3;

            word-break: break-word;
            
            align-items: center;
        }

        .stat-card small {
            display: block;

            margin-top: 8px;

            color: #8a94a6;

            font-size: 13px;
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
            color: #fff;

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

    <div class="header">

        <div class="kiri">

            <button class="btn-back"
                onclick="location.href='kehadiran_admin.php'">

                <i class="fa fa-arrow-left"></i>

            </button>

            <strong>Kehadiran Mengikut Kelab</strong>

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
                <h2>Semakan Kehadiran Mengikut Kelab</h2>
            </div>

            <!-- FILTER -->

            <form method="GET">

                <div class="filter-box">

                    <select name="id_sesi" required>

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

                    <select name="id_unit" required>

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

                    <button class="btn-filter">

                        <i class="fa fa-search"></i>
                        Semak Kehadiran

                    </button>

                </div>

            </form>

            <!-- EMPTY STATE -->

            <?php if ($id_sesi == 0 || $id_unit == 0): ?>

                <div class="empty-card">

                    <i class="fa fa-calendar-check-o"></i>

                    <h3>Pilih Sesi dan Kelab</h3>

                    <p>
                        Sila pilih sesi dan unit kokurikulum untuk melihat
                        rekod kehadiran pelajar.
                    </p>

                </div>

            <?php else: ?>

                <!-- STATISTIK -->

                <div class="statistik">

                    <div class="stat-card">
                        <h4>Jumlah Ahli</h4>
                        <h2><?= $total_ahli ?></h2>
                    </div>

                    <div class="stat-card">
                        <h4>Purata Kehadiran</h4>
                        <h2><?= number_format($purata, 1) ?>%</h2>
                    </div>

                    <div class="stat-card">
                        <h4>Kehadiran Tertinggi</h4>
                        <h2><?= htmlspecialchars($tertinggi) ?></h2>
                    </div>

                    <div class="stat-card">
                        <h4>Kehadiran Terendah</h4>
                        <h2><?= htmlspecialchars($terendah) ?></h2>
                    </div>

                </div>

                <!-- TABLE -->

                <div class="table-responsive">

                    <table>

                        <thead>

                            <tr>
                                <th>Bil</th>
                                <th>Nama Pelajar</th>
                                <th>Kelas</th>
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

                                    $peratus = round((float)$row['peratus'], 1);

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
                                            <?= $row['jumlah_hadir'] ?>
                                        </td>

                                        <td>
                                            <?= $row['jumlah_perjumpaan'] ?>
                                        </td>

                                        <td>

                                            <span class="badge <?= $badge ?>">

                                                <?= $peratus ?>%

                                            </span>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>

                                    <td colspan="7" style="text-align:center;">

                                        Tiada rekod dijumpai

                                    </td>

                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>

    </div>

    <script src="includes/notif.js"></script>

</body>

</html>