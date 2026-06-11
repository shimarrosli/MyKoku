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

/* ================== SENARAI SESI ================== */

$list_sesi = mysqli_query($sambung, "
    SELECT *
    FROM sesi
    ORDER BY nama_sesi DESC
");

/* ================== DEFAULT ================== */

$total_hadir = 0;
$total_tidak = 0;
$jumlah_rekod = 0;
$purata = 0;

$peratus_keseluruhan = 0;
$peratus_unit = 0;
$peratus_kelab = 0;
$peratus_sukan = 0;

$senarai_unit = null;
$senarai_pelajar = null;

/* ================== QUERY STATISTIK ================== */

if ($id_sesi > 0) {

    /* ================== TOTAL HADIR ================== */

    $q_hadir = mysqli_query($sambung, "
        SELECT COUNT(*) AS total
        FROM kehadiran_koku
        WHERE id_sesi = '$id_sesi'
        AND status_kehadiran = 'hadir'
    ");

    $total_hadir = mysqli_fetch_assoc($q_hadir)['total'];

    /* ================== TOTAL TAK HADIR ================== */

    $q_tidak = mysqli_query($sambung, "
        SELECT COUNT(*) AS total
        FROM kehadiran_koku
        WHERE id_sesi = '$id_sesi'
        AND status_kehadiran = 'tidak_hadir'
    ");

    $total_tidak = mysqli_fetch_assoc($q_tidak)['total'];

    /* ================== JUMLAH ================== */

    $jumlah_rekod = $total_hadir + $total_tidak;

    if ($jumlah_rekod > 0) {
        $purata = ($total_hadir / $jumlah_rekod) * 100;
        $peratus_keseluruhan = $purata;
    }

    $peratus_unit = mysqli_fetch_assoc(mysqli_query($sambung, "
        SELECT
            COALESCE(ROUND(
                SUM(CASE WHEN k.status_kehadiran = 'hadir' THEN 1 ELSE 0 END) * 100
                / NULLIF(COUNT(k.id_kehadiran), 0)
            ,1), 0) AS peratus
        FROM kehadiran_koku k
        JOIN unit_koku uk ON k.id_unit = uk.id_unit
        WHERE k.id_sesi = '$id_sesi'
        AND uk.jenis_unit = 'Unit Beruniform'
    "))['peratus'];

    $peratus_kelab = mysqli_fetch_assoc(mysqli_query($sambung, "
        SELECT
            COALESCE(ROUND(
                SUM(CASE WHEN k.status_kehadiran = 'hadir' THEN 1 ELSE 0 END) * 100
                / NULLIF(COUNT(k.id_kehadiran), 0)
            ,1), 0) AS peratus
        FROM kehadiran_koku k
        JOIN unit_koku uk ON k.id_unit = uk.id_unit
        WHERE k.id_sesi = '$id_sesi'
        AND uk.jenis_unit = 'Kelab Persatuan'
    "))['peratus'];

    $peratus_sukan = mysqli_fetch_assoc(mysqli_query($sambung, "
        SELECT
            COALESCE(ROUND(
                SUM(CASE WHEN k.status_kehadiran = 'hadir' THEN 1 ELSE 0 END) * 100
                / NULLIF(COUNT(k.id_kehadiran), 0)
            ,1), 0) AS peratus
        FROM kehadiran_koku k
        JOIN unit_koku uk ON k.id_unit = uk.id_unit
        WHERE k.id_sesi = '$id_sesi'
        AND uk.jenis_unit = 'Sukan Permainan'
    "))['peratus'];

    $senarai_unit = mysqli_query($sambung, "

        SELECT

            uk.nama_unit,

            COUNT(k.id_kehadiran) AS jumlah,

            SUM(
                CASE
                    WHEN k.status_kehadiran = 'hadir'
                    THEN 1
                    ELSE 0
                END
            ) AS hadir,

            (
                SUM(
                    CASE
                        WHEN k.status_kehadiran = 'hadir'
                        THEN 1
                        ELSE 0
                    END
                )

                /

                COUNT(k.id_kehadiran)

            ) * 100 AS peratus

        FROM unit_koku uk

        LEFT JOIN kehadiran_koku k
        ON uk.id_unit = k.id_unit

        WHERE k.id_sesi = '$id_sesi'

        GROUP BY uk.id_unit

        ORDER BY peratus DESC
    ");

    /* ================== PELAJAR TERBAIK ================== */

    $senarai_pelajar = mysqli_query($sambung, "

        SELECT

            p.nama_penuh,

            COUNT(k.id_kehadiran) AS jumlah,

            SUM(
                CASE
                    WHEN k.status_kehadiran = 'hadir'
                    THEN 1
                    ELSE 0
                END
            ) AS hadir,

            (
                SUM(
                    CASE
                        WHEN k.status_kehadiran = 'hadir'
                        THEN 1
                        ELSE 0
                    END
                )

                /

                COUNT(k.id_kehadiran)

            ) * 100 AS peratus

        FROM pelajar pel

        JOIN pengguna p
        ON pel.id_pengguna = p.id_pengguna

        LEFT JOIN kehadiran_koku k
        ON pel.id_pelajar = k.id_pelajar

        WHERE k.id_sesi = '$id_sesi'

        GROUP BY pel.id_pelajar

        ORDER BY peratus DESC
    ");
}
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Statistik Kehadiran | MyKoku</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <link rel="stylesheet" href="includes/notif-style.css">

    <style>
        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:'Poppins',sans-serif;
        }

        body{
            background:#e6e6e6;
        }

        .header{
            background:#1c6ed5;
            color:#fff;

            padding:15px 30px;

            display:flex;
            justify-content:space-between;
            align-items:center;
        }

        .kiri{
            display:flex;
            align-items:center;
            gap:15px;
        }

        .btn-back{
            background:rgba(255,255,255,0.2);

            border:none;
            color:#fff;

            padding:8px 12px;

            border-radius:10px;

            cursor:pointer;
        }

        .btn-back:hover{
            background:rgba(255,255,255,0.35);
        }

        .pengguna{
            display:flex;
            align-items:center;
            gap:15px;
        }

        .pengguna button{
            background:#ff7675;

            border:none;
            color:white;

            padding:8px 16px;

            border-radius:10px;

            cursor:pointer;
        }

        .pengguna button:hover{
            background:#d63031;
        }

        .container{
            padding:25px;
        }

        .box{
            background:white;

            border-radius:20px;

            padding:25px;
        }

        .tajuk{
            margin-bottom:25px;
        }

        /* ================= FILTER ================= */

        .filter-box{
            display:grid;
            grid-template-columns:1fr 200px;
            gap:15px;

            margin-bottom:30px;
        }

        .filter-box select{
            padding:12px;

            border:1px solid #ccc;

            border-radius:10px;
        }

        .btn-filter{
            background:#1c6ed5;
            color:white;

            border:none;

            border-radius:10px;

            cursor:pointer;
        }

        .btn-filter:hover{
            background:#1452a3;
        }

        /* ================= STATISTIK ================= */

        .statistik{
            display:grid;

            grid-template-columns:repeat(auto-fit,minmax(230px,1fr));

            gap:20px;

            margin-bottom:30px;
        }

        .stat-card{
            background:#f3f7ff;

            border-radius:22px;

            padding:24px;

            border:1px solid #dbe7ff;

            box-shadow:
                0 10px 25px rgba(0,0,0,0.10),
                0 4px 10px rgba(28,110,213,0.10);

            transition:0.25s ease;
        }

        .stat-card:hover{
            transform:translateY(-5px);
        }

        .stat-card h4{
            color:#5f6b7a;

            font-size:14px;

            font-weight:500;

            margin-bottom:10px;
        }

        .stat-card h2{
            color:#1c6ed5;

            font-size:24px;

            font-weight:650;

            line-height:1.3;
        }

        /* ================= TABLE ================= */

        .grid-table{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:20px;
        }

        .table-box{
            background:#fafcff;

            border-radius:18px;

            padding:20px;

            border:1px solid #e5e7eb;
        }

        .table-box h3{
            margin-bottom:15px;
        }

        table{
            width:100%;
            border-collapse:collapse;
        }

        table th{
            background:#1c6ed5;
            color:white;

            padding:12px;

            font-size:14px;
        }

        table td{
            padding:12px;

            border-bottom:1px solid #eee;

            font-size:14px;
        }

        table tr:hover{
            background:#f8fbff;
        }

        .badge{
            padding:5px 10px;

            border-radius:30px;

            font-size:12px;

            font-weight:600;
        }

        .hijau{
            background:#d4f8df;
            color:#15803d;
        }

        .kuning{
            background:#fff4cc;
            color:#b7791f;
        }

        .merah{
            background:#ffd6d6;
            color:#c53030;
        }

        .empty-card{
            background:#f8fbff;

            border:2px dashed #bcd7ff;

            border-radius:18px;

            padding:50px 20px;

            text-align:center;
        }

        .empty-card i{
            font-size:60px;
            color:#1c6ed5;

            margin-bottom:20px;
        }

        @media(max-width:900px){

            .grid-table{
                grid-template-columns:1fr;
            }
        }

        @media(max-width:700px){

            .header{
                padding:15px;
            }

            .container{
                padding:15px;
            }

            .filter-box{
                grid-template-columns:1fr;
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

        <strong>Statistik Kehadiran</strong>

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

<div class="container">

    <div class="box">

        <div class="tajuk">
            <h2>Analisis Statistik Kehadiran</h2>
        </div>

        <!-- FILTER -->

        <form method="GET">

            <div class="filter-box">

                <select name="id_sesi" required>

                    <option value="">
                        -- Pilih Sesi --
                    </option>

                    <?php while($s = mysqli_fetch_assoc($list_sesi)) : ?>

                        <option value="<?= $s['id_sesi'] ?>"
                        
                            <?= ($id_sesi == $s['id_sesi']) ? 'selected' : '' ?>>

                            <?= htmlspecialchars($s['nama_sesi']) ?>

                        </option>

                    <?php endwhile; ?>

                </select>

                <button class="btn-filter">

                    <i class="fa fa-bar-chart"></i>
                    Papar Statistik

                </button>

            </div>

        </form>

        <?php if($id_sesi == 0): ?>

            <div class="empty-card">

                <i class="fa fa-bar-chart"></i>

                <h3>Pilih Sesi</h3>

                <p>
                    Sila pilih sesi untuk melihat statistik kehadiran kokurikulum.
                </p>

            </div>

        <?php else: ?>

            <!-- STATISTIK -->

            <div class="statistik">

                <div class="stat-card">
                    <h4>Peratusan Keseluruhan</h4>
                    <h2><?= number_format($peratus_keseluruhan,1) ?>%</h2>
                </div>

                <div class="stat-card">
                    <h4>Peratusan Unit Beruniform</h4>
                    <h2><?= number_format($peratus_unit,1) ?>%</h2>
                </div>

                <div class="stat-card">
                    <h4>Peratusan Kelab Persatuan</h4>
                    <h2><?= number_format($peratus_kelab,1) ?>%</h2>
                </div>

                <div class="stat-card">
                    <h4>Peratusan Sukan Permainan</h4>
                    <h2><?= number_format($peratus_sukan,1) ?>%</h2>
                </div>

            </div>

            <!-- TABLE -->

            <div class="grid-table">

                <!-- UNIT -->

                <div class="table-box">

                    <h3>Ranking Unit Kokurikulum</h3>

                    <table>

                        <thead>

                            <tr>
                                <th>Unit</th>
                                <th>Peratus</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php while($u = mysqli_fetch_assoc($senarai_unit)) :

                                $peratus = round((float)$u['peratus'],1);

                                if($peratus >= 80){
                                    $badge = "hijau";
                                }
                                elseif($peratus >= 50){
                                    $badge = "kuning";
                                }
                                else{
                                    $badge = "merah";
                                }
                            ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($u['nama_unit']) ?>
                                </td>

                                <td>

                                    <span class="badge <?= $badge ?>">

                                        <?= $peratus ?>%

                                    </span>

                                </td>

                            </tr>

                            <?php endwhile; ?>

                        </tbody>

                    </table>

                </div>

                <!-- PELAJAR -->

                <div class="table-box">

                    <h3>Ranking Pelajar</h3>

                    <table>

                        <thead>

                            <tr>
                                <th>Pelajar</th>
                                <th>Peratus</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php while($p = mysqli_fetch_assoc($senarai_pelajar)) :

                                $peratus = round((float)$p['peratus'],1);

                                if($peratus >= 80){
                                    $badge = "hijau";
                                }
                                elseif($peratus >= 50){
                                    $badge = "kuning";
                                }
                                else{
                                    $badge = "merah";
                                }
                            ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($p['nama_penuh']) ?>
                                </td>

                                <td>

                                    <span class="badge <?= $badge ?>">

                                        <?= $peratus ?>%

                                    </span>

                                </td>

                            </tr>

                            <?php endwhile; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        <?php endif; ?>

    </div>

</div>

<script src="includes/notif.js"></script>

</body>
</html>