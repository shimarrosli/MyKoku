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
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">

    <title>Export Kehadiran | MyKoku</title>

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

        /* ================= CONTENT ================= */

        .container{
            padding:25px;
        }

        .box{
            background:white;

            border-radius:22px;

            padding:30px;
        }

        .tajuk{
            margin-bottom:30px;
        }

        /* ================= FILTER ================= */

        .filter-grid{
            display:grid;

            grid-template-columns:repeat(auto-fit,minmax(220px,1fr));

            gap:18px;

            margin-bottom:30px;
        }

        .filter-grid select{
            width:100%;

            padding:13px;

            border:1px solid #d1d5db;

            border-radius:12px;

            outline:none;

            background:white;
        }

        /* ================= CARD ================= */

        .export-grid{
            display:grid;

            grid-template-columns:repeat(auto-fit,minmax(250px,1fr));

            gap:20px;
        }

        .export-card{
            background:#f3f7ff;

            border-radius:22px;

            padding:28px 22px;

            border:1px solid #dbe7ff;

            box-shadow:
                0 10px 25px rgba(0,0,0,0.10),
                0 4px 10px rgba(28,110,213,0.10);

            transition:0.25s ease;

            text-align:center;
        }

        .export-card:hover{
            transform:translateY(-5px);
        }

        .export-card i{
            font-size:50px;

            color:#1c6ed5;

            margin-bottom:18px;
        }

        .export-card h3{
            margin-bottom:10px;

            color:#222;
        }

        .export-card p{
            color:#666;

            font-size:14px;

            margin-bottom:20px;

            line-height:1.6;
        }

        .export-card button{
            width:100%;

            padding:12px;

            border:none;

            border-radius:12px;

            background:#1c6ed5;

            color:white;

            font-weight:500;

            cursor:pointer;

            transition:0.2s;
        }

        .export-card button:hover{
            background:#1452a3;
        }

        /* Pastikan ikon dalam butang mewarisi warna teks butang (contoh: putih) */
        .export-card button i{
            color: inherit;
            margin-right:8px;
        }

        /* ================= INFO ================= */

        .info-box{
            background:#f8fbff;

            border:2px dashed #bcd7ff;

            border-radius:18px;

            padding:25px;

            margin-bottom:30px;
        }

        .info-box h3{
            margin-bottom:10px;
        }

        .info-box p{
            color:#666;

            line-height:1.7;
        }

        @media(max-width:700px){

            .header{
                padding:15px;
            }

            .container{
                padding:15px;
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

        <strong>Export Kehadiran</strong>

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
            <h2>Export Laporan Kehadiran</h2>
        </div>

        <!-- INFO -->

        <div class="info-box">

            <h3>Pilih Maklumat Laporan</h3>

            <p>
                Sila pilih sesi dan unit kokurikulum sebelum
                membuat export laporan kehadiran dalam bentuk
                PDF atau Excel.
            </p>

        </div>

        <!-- FORM -->

        <form method="GET">

            <div class="filter-grid">

                <!-- SESI -->

                <select name="id_sesi" required>

                    <option value="">
                        -- Pilih Sesi --
                    </option>

                    <?php while($s = mysqli_fetch_assoc($list_sesi)) : ?>

                        <option value="<?= $s['id_sesi'] ?>">

                            <?= htmlspecialchars($s['nama_sesi']) ?>

                        </option>

                    <?php endwhile; ?>

                </select>

                <!-- UNIT -->

                <select name="id_unit" required>

                    <option value="">
                        -- Pilih Kelab / Unit --
                    </option>

                    <?php while($u = mysqli_fetch_assoc($list_unit)) : ?>

                        <option value="<?= $u['id_unit'] ?>">

                            <?= htmlspecialchars($u['nama_unit']) ?>

                        </option>

                    <?php endwhile; ?>

                </select>

            </div>

            <!-- EXPORT CARD -->

            <div class="export-grid">

                <!-- PDF -->

                <div class="export-card">

                    <i class="fa fa-file-pdf-o"></i>

                    <h3>Export PDF</h3>

                    <p>
                        Jana laporan kehadiran dalam bentuk PDF
                        untuk tujuan cetakan dan dokumentasi rasmi.
                    </p>

                    <button type="submit"
                        formaction="generate_pdf_kehadiran.php">

                        <i class="fa fa-download"></i>
                        Muat Turun PDF

                    </button>

                </div>

                <!-- EXCEL -->

                <div class="export-card">

                    <i class="fa fa-file-excel-o"></i>

                    <h3>Export Excel</h3>

                    <p>
                        Muat turun data kehadiran dalam format Excel
                        untuk analisis dan simpanan data.
                    </p>

                    <button type="submit"
                        formaction="export_excel_kehadiran.php">

                        <i class="fa fa-download"></i>
                        Muat Turun Excel

                    </button>

                </div>

                <!-- STATISTIK -->

                <div class="export-card">

                    <i class="fa fa-bar-chart"></i>

                    <h3>Export Statistik</h3>

                    <p>
                        Jana laporan statistik lengkap kehadiran
                        pelajar mengikut sesi dan unit.
                    </p>

                    <button type="submit"
                        formaction="generate_statistik_kehadiran.php">

                        <i class="fa fa-download"></i>
                        Muat Turun Statistik

                    </button>

                </div>

            </div>

        </form>

    </div>

</div>

<script src="includes/notif.js"></script>

</body>
</html>