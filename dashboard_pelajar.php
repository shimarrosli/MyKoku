<?php
session_start();

/* ================== KAWALAN AKSES ================== */
if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'pelajar') {
    header("Location: pelajar_login.php");
    exit();
}

/* ================== SAMBUNG DATABASE ================== */
require '../db.php';

/* ================== JUMLAH DATA PELAJAR ================== */
$id_pengguna = $_SESSION['id_pengguna'];

// Jumlah aktiviti yang disertai pelajar
$aktiviti_sertai = mysqli_fetch_assoc(mysqli_query($sambung, "
    SELECT COUNT(*) AS jumlah 
    FROM pendaftaran_aktiviti pa
    JOIN aktiviti a ON pa.id_aktiviti = a.id_aktiviti
    WHERE pa.id_pengguna = '$id_pengguna'
"))['jumlah'];

// Jumlah kelab/unit yang disertai pelajar
$kelab_sertai = mysqli_fetch_assoc(mysqli_query($sambung, "
    SELECT COUNT(*) AS jumlah 
    FROM koku_pelajar pu
    JOIN unit_koku uk ON pu.id_unit = uk.id_unit
    WHERE pu.id_pelajar = (SELECT id_pelajar FROM pelajar WHERE id_pengguna = '$id_pengguna')
"))['jumlah'];

// Jumlah pengumuman terkini (misalnya, pengumuman dalam 30 hari terakhir)
$pengumuman_terkini = mysqli_fetch_assoc(mysqli_query($sambung, "
    SELECT COUNT(*) AS jumlah 
    FROM pengumuman 
    WHERE tarikh_dicipta >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
"))['jumlah'];

// Jumlah aktiviti yang akan datang
$aktiviti_akan_datang = mysqli_fetch_assoc(mysqli_query($sambung, "
    SELECT COUNT(*) AS jumlah 
    FROM pendaftaran_aktiviti pa
    JOIN aktiviti a ON pa.id_aktiviti = a.id_aktiviti
    WHERE pa.id_pengguna = '$id_pengguna'
    AND a.tarikh_aktiviti > CURDATE()
"))['jumlah'];

/* ================== DATA PELAJAR ================== */
$sql_pelajar = mysqli_query(
    $sambung,
    "SELECT nama_penuh, peranan 
     FROM pengguna 
     WHERE id_pengguna = '$id_pengguna'"
);

$data_pelajar = mysqli_fetch_assoc($sql_pelajar);

$nama_penuh = $data_pelajar['nama_penuh'] ?? "PELAJAR";
$peranan = strtoupper($data_pelajar['peranan'] ?? "PELAJAR");

function ambil_nama_depan($nama_penuh)
{

    $nama = preg_split('/\s+/', trim($nama_penuh));
    $hasil = [];

    foreach ($nama as $kata) {
        if (strtolower($kata) == 'bin' || strtolower($kata) == 'binti') {
            break;
        }
        $hasil[] = $kata;
        if (count($hasil) == 2) {
            break;
        }
    }

    return implode(" ", $hasil);
}

$nama_pendek = ambil_nama_depan($nama_penuh);

$aktiviti_dekat = mysqli_query($sambung, "
    SELECT a.nama_aktiviti, a.tarikh_aktiviti
    FROM pendaftaran_aktiviti pa
    JOIN aktiviti a ON pa.id_aktiviti = a.id_aktiviti
    WHERE pa.id_pengguna = '$id_pengguna'
    AND a.tarikh_aktiviti >= CURDATE()
    ORDER BY a.tarikh_aktiviti ASC
    LIMIT 3
");

?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Papan Pemuka Pelajar | MyKoku</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="includes/notif-style.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif
        }

        body {
            display: flex;
            background: #e6e6e6
        }

         .menu-sisi {
            width: 250px;
            background: #0b4da2;
            color: #fff;
            height: 100vh;
            padding: 20px;
            transition: .3s;
            position: fixed;
            top: 0;
            left: 0;
            overflow-y: auto;
        }

        .kandungan {
            flex: 1;
            margin-left: 250px;
            transition: 0.3s;
        }

        .menu-sisi.tutup {
            width: 70px;
            margin-left: 70px;
        }

        /* Sorok teks */
        .menu-sisi.tutup span,
        .menu-sisi.tutup h2 {
            display: none;
        }

        /* Logo center */
        .menu-sisi.tutup .logo {
            justify-content: center;
        }

        .menu-sisi.tutup .logo img {
            width: 40px;
        }

        /* Icon center */
        .menu-sisi.tutup li a {
            justify-content: center;
        }

        .menu-sisi.tutup li i {
            margin-right: 0;
            font-size: 20px;
        }

        .logo {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            gap: 10px;
            margin-bottom: 35px;
        }

        .logo img {
            width: 55px;
            display: block;
        }

        .logo h2 {
            font-size: 20px;
            font-weight: 600;
            margin: 0;
            color: #fff;
        }

        .menu-sisi ul {
            list-style: none
        }

        .menu-sisi li {
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 5px;
            cursor: pointer
        }

        .menu-sisi li i {
            margin-right: 10px
        }

        .menu-sisi li:hover,
        .menu-sisi .aktif {
            background: #fff;
            color: #0b4da2
        }

        .menu-sisi a {
            color: inherit;
            text-decoration: none;
            display: block;
        }

        .header {
            background: #1c6ed5;
            color: #fff;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center
        }

        .header .toggle {
            font-size: 22px;
            cursor: pointer;
        }

        .pengguna {
            display: flex;
            align-items: center;
            gap: 15px
        }

        .header button {
            background: #ff7675;
            border: none;
            color: #fff;
            padding: 8px 16px;
            border-radius: 10px;
            cursor: pointer;
            transition: 0.2s;
        }

        .header button:hover {
            background: #d63031;
        }

        .isi {
            padding: 25px
        }

        .isi h1 {
            margin-bottom: 20px;
            color: #333
        }

        /* ===== KAD ===== */
        .kad {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px
        }

        .kotak {
            background: #fff;
            padding: 20px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            gap: 15px
        }

        .kotak i {
            font-size: 26px;
            padding: 15px;
            border-radius: 50%;
            color: #fff
        }

        .aktiviti-sertai i {
            background: #6c63ff
        }

        .kelab-sertai i {
            background: #ff7a45
        }

        .pengumuman-terkini i {
            background: #f5b942
        }

        .aktiviti-akan-datang i {
            background: #3f3d56
        }

        @media(max-width:900px) {
            .kad {
                grid-template-columns: repeat(2, 1fr)
            }
        }

        @media(max-width:600px) {
            .menu-sisi {
                display: none
            }
        }

        .welcome-card {
            background: linear-gradient(135deg, #1c6ed5, #0b4da2);
            color: #fff;
            padding: 25px;
            border-radius: 18px;
            margin-bottom: 25px;
        }

        .welcome-card h2 {
            margin-bottom: 8px;
            font-weight: 600;
        }

        .welcome-card p {
            font-size: 14px;
            opacity: 0.9;
        }

        .panel {
            background: #fff;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
        }

        .panel h3 {
            margin-bottom: 15px;
            color: #333;
        }

        .aktiviti-list {
            list-style: none;
        }

        .aktiviti-list li {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }

        .aktiviti-list span {
            color: #888;
            font-size: 13px;
        }

        .kosong {
            color: #777;
            font-size: 14px;
        }
    </style>
</head>

<body>

    <!-- ===== MENU SISI ===== -->
    <div class="menu-sisi" id="menu">
        <div class="logo">
            <img src="logo.png">
            <h2>MyKoku</h2>
        </div>

        <ul>
            <li class="aktif"><a href="#"><i class="fa fa-home"></i><span>Laman Utama</span></a></li>
            <li><a href="kelabunit_pelajar.php"><i class="fa fa-sitemap"></i><span>Kelab Unit</span></a></li>
            <li><a href="aktiviti_pelajar.php"><i class="fa fa-calendar"></i><span>Aktiviti</span></a></li>
            <li><a href="gallery_pelajar.php"><i class="fa fa-image"></i><span>Galeri</span></a></li>
            <li><a href="penyertaan_pelajar.php"><i class="fa fa-list"></i><span>Penyertaan</span></a></li>
            <li><a href="pengumuman_pelajar.php"><i class="fa fa-bullhorn"></i><span>Pengumuman</span></a></li>
            <li><a href="profil_pelajar.php"><i class="fa fa-user-circle"></i><span>Profil</span></a></li>
        </ul>
    </div>

    <!-- ===== KANDUNGAN ===== -->
    <div class="kandungan">

        <div class="header">
            <i class="fa fa-bars toggle" onclick="toggleMenu()"></i>

            <div class="pengguna">
                <?php include 'includes/notification.php'; ?>
                <i class="fa fa-user-circle" style="font-size:28px;"></i>
                <div>
                    <strong><?= $nama_pendek ?></strong><br>
                    <small><?= $peranan ?></small>
                </div>
                <button onclick="location.href='log_keluar.php'">
                    <i class="fa fa-sign-out"></i> Log Keluar
                </button>
            </div>
        </div>

        <div class="isi">

            <div class="welcome-card">
                <h2>Selamat Datang, <?= $nama_pendek ?> 👋</h2>
                <p>
                    Anda kini berada di sistem <strong>MyKoku</strong>.
                    Semak penyertaan kokurikulum, aktiviti akan datang dan pengumuman terkini di sini.
                </p>
            </div>

            <h1>Papan Pemuka</h1>

            <div class="kad">
                <div class="kotak aktiviti-sertai"><i class="fa fa-calendar-check-o"></i>
                    <div>
                        <p>Aktiviti Disertai</p>
                        <h3><?= $aktiviti_sertai ?></h3>
                    </div>
                </div>
                <div class="kotak kelab-sertai"><i class="fa fa-sitemap"></i>
                    <div>
                        <p>Kelab & Unit Disertai</p>
                        <h3><?= $kelab_sertai ?></h3>
                    </div>
                </div>
                <div class="kotak pengumuman-terkini"><i class="fa fa-bullhorn"></i>
                    <div>
                        <p>Pengumuman Terkini</p>
                        <h3><?= $pengumuman_terkini ?></h3>
                    </div>
                </div>
                <div class="kotak aktiviti-akan-datang"><i class="fa fa-calendar"></i>
                    <div>
                        <p>Aktiviti Akan Datang</p>
                        <h3><?= $aktiviti_akan_datang ?></h3>
                    </div>
                </div>
            </div>

            <div class="panel">
                <h3>📅 Aktiviti Terdekat</h3>

                <?php if (mysqli_num_rows($aktiviti_dekat) > 0): ?>
                    <ul class="aktiviti-list">
                        <?php while ($a = mysqli_fetch_assoc($aktiviti_dekat)): ?>
                            <li>
                                <strong><?= $a['nama_aktiviti'] ?></strong>
                                <span><?= date('d/m/Y', strtotime($a['tarikh_aktiviti'])) ?></span>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                <?php else: ?>
                    <p class="kosong">Tiada aktiviti akan datang.</p>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <script>
        function toggleMenu() {
            document.getElementById('menu').classList.toggle('tutup');
        }
    </script>
    <script src="includes/notif.js"></script>

</body>

</html>