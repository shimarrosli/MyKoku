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
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Kehadiran | MyKoku</title>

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

        /* ================= HEADER ================= */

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
            background: rgba(255,255,255,0.2);

            border: none;
            color: white;

            padding: 8px 12px;

            border-radius: 10px;

            cursor: pointer;

            transition: 0.2s;
        }

        .btn-back:hover {
            background: rgba(255,255,255,0.35);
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

        .isi {
            min-height: 80vh;

            display: flex;
            justify-content: center;
            align-items: center;

            padding: 20px;
        }

        .box {
            background: white;

            padding: 30px;

            border-radius: 20px;

            width: 100%;
            max-width: 850px;

            text-align: center;
        }

        .box h2 {
            margin-bottom: 25px;
        }

        /* ================= CARD ================= */

        .pilihan {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .card {
            background: #f5f7fa;

            border-radius: 18px;

            padding: 30px 20px;

            cursor: pointer;

            transition: 0.3s;
        }

        .card:hover {
            background: #e1ecff;

            transform: translateY(-5px);
        }

        .card i {
            font-size: 42px;

            color: #1c6ed5;

            margin-bottom: 15px;
        }

        .card h3 {
            margin-bottom: 10px;
            color: #222;
        }

        .card p {
            color: #666;
            font-size: 14px;
        }

        @media(max-width:700px) {

            .pilihan {
                grid-template-columns: 1fr;
            }

            .header {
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
                onclick="location.href='dashboard_admin.php'">

                <i class="fa fa-arrow-left"></i>

            </button>

            <strong>Pengurusan Kehadiran</strong>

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

    <div class="isi">

        <div class="box">

            <h2>Pilih Jenis Semakan Kehadiran</h2>

            <div class="pilihan">

                <!-- IKUT PELAJAR -->

                <div class="card"
                    onclick="location.href='kehadiran_pelajar_admin.php'">

                    <i class="fa fa-users"></i>

                    <h3>Mengikut Pelajar</h3>

                    <p>
                        Semak rekod kehadiran berdasarkan pelajar
                    </p>

                </div>

                <!-- IKUT KELAB -->

                <div class="card"
                    onclick="location.href='kehadiran_kelab_admin.php'">

                    <i class="fa fa-sitemap"></i>

                    <h3>Mengikut Kelab</h3>

                    <p>
                        Semak kehadiran ahli mengikut kelab dan unit
                    </p>

                </div>

                <!-- STATISTIK -->

                <div class="card"
                    onclick="location.href='statistik_kehadiran_admin.php'">

                    <i class="fa fa-bar-chart"></i>

                    <h3>Statistik Kehadiran</h3>

                    <p>
                        Lihat statistik dan analisis kehadiran
                    </p>

                </div>

                <!-- EXPORT -->

                <div class="card"
                    onclick="location.href='export_kehadiran_admin.php'">

                    <i class="fa fa-file-pdf-o"></i>

                    <h3>Export PDF / Excel</h3>

                    <p>
                        Muat turun laporan kehadiran pelajar
                    </p>

                </div>

            </div>

        </div>

    </div>

    <script src="includes/notif.js"></script>

</body>

</html>