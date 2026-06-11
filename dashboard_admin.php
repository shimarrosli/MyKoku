<?php
session_start();

/* ================== KAWALAN AKSES ================== */
if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login_admin.php");
    exit();
}

/* ================== SAMBUNG DATABASE ================== */
require '../db.php';

/* ================== JUMLAH DATA ================== */
$pelajar  = mysqli_fetch_assoc(mysqli_query($sambung, "SELECT COUNT(*) AS jumlah FROM pelajar"))['jumlah'];
$guru     = mysqli_fetch_assoc(mysqli_query($sambung, "SELECT COUNT(*) AS jumlah FROM guru"))['jumlah'];
$aktiviti = mysqli_fetch_assoc(mysqli_query($sambung, "SELECT COUNT(*) AS jumlah FROM aktiviti"))['jumlah'];
$kelab    = mysqli_fetch_assoc(mysqli_query($sambung, "SELECT COUNT(*) AS jumlah FROM unit_koku"))['jumlah'];

/* ================== DATA ADMIN ================== */
$sql_admin = mysqli_query(
    $sambung,
    "SELECT nama_penuh, peranan 
     FROM pengguna 
     WHERE id_pengguna = " . $_SESSION['id_pengguna']
);
$data_admin = mysqli_fetch_assoc($sql_admin);

$nama_penuh = $data_admin['nama_penuh'] ?? "ADMIN SISTEM";
$peranan = strtoupper($data_admin['peranan'] ?? "ADMIN");

function ambil_nama_depan($nama)
{
    $arr = explode(" ", trim($nama));
    return $arr[0];
}
$nama_pendek = ambil_nama_depan($nama_penuh);

$id_sesi_aktif = mysqli_fetch_assoc(mysqli_query(
    $sambung,
    "SELECT id_sesi
     FROM sesi
     WHERE status='aktif'
     LIMIT 1"
))['id_sesi'];

$pelajar_tidak_lengkap = mysqli_fetch_assoc(mysqli_query(
    $sambung,
    "
    SELECT COUNT(*) AS jumlah
    FROM (
        SELECT p.id_pelajar
        FROM pelajar p

        LEFT JOIN koku_pelajar kp
            ON p.id_pelajar = kp.id_pelajar
            AND kp.status_keahlian='aktif'
            AND kp.id_sesi='$id_sesi_aktif'

        LEFT JOIN unit_koku uk
            ON kp.id_unit = uk.id_unit

        GROUP BY p.id_pelajar

        HAVING
            COUNT(DISTINCT CASE
                WHEN uk.jenis_unit='Unit Beruniform'
                THEN uk.id_unit
            END) < 1

            OR

            COUNT(DISTINCT CASE
                WHEN uk.jenis_unit='Kelab Persatuan'
                THEN uk.id_unit
            END) < 1

            OR

            COUNT(DISTINCT CASE
                WHEN uk.jenis_unit='Sukan Permainan'
                THEN uk.id_unit
            END) < 1

    ) x
    "
))['jumlah'];

/* ================== DATA KEHADIRAN UNIT ================== */

$data_kehadiran = mysqli_query(
    $sambung,
    "
    SELECT
        uk.nama_unit,

        ROUND(
            (SUM(CASE WHEN kk.status_kehadiran='hadir' THEN 1 ELSE 0 END)
            / COUNT(*)) * 100
        ,2) AS peratus_kehadiran

    FROM kehadiran_koku kk
    JOIN unit_koku uk ON kk.id_unit = uk.id_unit
    GROUP BY kk.id_unit
    ORDER BY peratus_kehadiran DESC
    "
);

$unit = [];
$peratus = [];

while ($row = mysqli_fetch_assoc($data_kehadiran)) {
    $unit[] = $row['nama_unit'];
    $peratus[] = $row['peratus_kehadiran'];
}

/* ================== SENARAI TAK LENGKAP JOIN KOKU ================== */
$senarai_tidak_lengkap = mysqli_query($sambung, "
SELECT
    p.id_pelajar,
    pg.nama_penuh,

    COUNT(DISTINCT CASE
        WHEN uk.jenis_unit='Unit Beruniform'
        THEN uk.id_unit
    END) AS uniform_count,

    COUNT(DISTINCT CASE
        WHEN uk.jenis_unit='Kelab Persatuan'
        THEN uk.id_unit
    END) AS kelab_count,

    COUNT(DISTINCT CASE
        WHEN uk.jenis_unit='Sukan Permainan'
        THEN uk.id_unit
    END) AS sukan_count

FROM pelajar p

INNER JOIN pengguna pg
ON p.id_pengguna = pg.id_pengguna

LEFT JOIN koku_pelajar kp
ON p.id_pelajar = kp.id_pelajar
AND kp.status_keahlian='aktif'
AND kp.id_sesi='$id_sesi_aktif'

LEFT JOIN unit_koku uk
ON kp.id_unit = uk.id_unit

GROUP BY p.id_pelajar, pg.nama_penuh

HAVING
uniform_count < 1
OR kelab_count < 1
OR sukan_count < 1

ORDER BY pg.nama_penuh

LIMIT 5
");

$pengumuman = mysqli_query($sambung, "
SELECT *
FROM pengumuman
WHERE (tarikh_tamat IS NULL OR tarikh_tamat >= CURDATE())
  AND (target='semua' OR target='admin')
ORDER BY tarikh_dicipta DESC
LIMIT 5
");

$jumlah_pengumuman = mysqli_fetch_assoc(mysqli_query($sambung, "
SELECT COUNT(*) AS jumlah
FROM pengumuman
WHERE (tarikh_tamat IS NULL OR tarikh_tamat >= CURDATE())
  AND (target='semua' OR target='admin')
"))['jumlah'];

/* ================== PENDING AKTIVITI LUAR ================== */

$pending_aktiviti_luar = mysqli_fetch_assoc(mysqli_query(
    $sambung,
    "SELECT COUNT(*) AS jumlah
     FROM aktiviti_luar
     WHERE status_kelulusan = 'menunggu'
     AND id_sesi = '$id_sesi_aktif'
    "
))['jumlah'];

$aktiviti_akan_datang = mysqli_query($sambung, "
    SELECT id_aktiviti, nama_aktiviti, tarikh_aktiviti, tempat
    FROM aktiviti
    WHERE jenis = 'EVENT'
      AND tarikh_aktiviti >= CURDATE()
    ORDER BY tarikh_aktiviti ASC
    LIMIT 5
");

$senarai_pending = mysqli_query($sambung, "
SELECT a.*, u.nama_penuh
FROM aktiviti_luar a
JOIN pelajar p ON p.id_pelajar = a.id_pelajar
JOIN pengguna u ON u.id_pengguna = p.id_pengguna
WHERE a.status_kelulusan = 'menunggu'
AND a.id_sesi = '$id_sesi_aktif'
ORDER BY a.tarikh_aktiviti DESC
LIMIT 5
");

/* ================== DATA CARTA ================== */
$data_carta = mysqli_query(
    $sambung,
    "SELECT MONTH(tarikh_aktiviti) AS bulan, COUNT(*) AS jumlah
     FROM aktiviti
     GROUP BY MONTH(tarikh_aktiviti)
     ORDER BY MONTH(tarikh_aktiviti)"
);

$bulan = [];
$jumlah = [];

while ($row = mysqli_fetch_assoc($data_carta)) {
    $bulan[] = "Bulan " . $row['bulan'];
    $jumlah[] = $row['jumlah'];
}
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Papan Pemuka Admin | MyKoku</title>

    <!-- Font Awesome 5 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="includes/notif-style.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            display: flex;
            background: #f4f7fb;
            overflow-x: hidden;
        }

        .menu-sisi {
            flex-shrink: 0;
        }

        .kandungan {
            flex: 1;
            min-width: 0;
            margin-left: 250px
        }

        /* ===== MENU SISI ===== */
        .menu-sisi {
            width: 250px;
            background: #0b4da2;
            color: #fff;
            min-height: 100vh;
            padding: 20px;
            transition: 0.3s;
            position: fixed;
        }

        /* ===== LOGO ===== */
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

        /* ===== MENU LIST ===== */
        .menu-sisi ul {
            list-style: none
        }

        .menu-sisi li {
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 5px;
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

        .menu-sisi li i {
            margin-right: 10px
        }

        .menu-sisi span {
            display: inline;
        }

        /* ===== MODE TUTUP ===== */
        .menu-sisi.tutup {
            width: 70px;
            padding: 20px 10px;
        }

        .menu-sisi.tutup~.kandungan {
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

        .header {
            background: #1c6ed5;
            color: #fff;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .toggle {
            font-size: 22px;
            cursor: pointer;
        }

        .pengguna {
            display: flex;
            align-items: center;
            gap: 15px;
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

        .panel {
            background: #fff;
            border-radius: 18px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, .06);
        }

        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .panel-header h3 {
            color: #333;
            font-size: 20px;
        }

        .btn-view {
            text-decoration: none;
            padding: 8px 14px;
            background: #f4f7fb;
            border-radius: 10px;
            color: #333;
            font-size: 13px;
            font-weight: 500;
        }

        .list-item {
            display: flex;
            gap: 12px;
            margin-bottom: 18px;
        }

        .dot-red {
            width: 10px;
            height: 10px;
            background: #e74c3c;
            border-radius: 50%;
            margin-top: 8px;
            flex-shrink: 0;
        }

        .list-item strong {
            color: #333;
            display: block;
        }

        .list-item small {
            color: #777;
        }

        .kotak.warning i {
            background: #e74c3c;
        }

        .bottom-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 20px;
        }

        /* ================= ROW STRUCTURE ================= */
        .row-utama {
            margin-bottom: 25px;
        }

        .row-bawah {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        /* RESPONSIVE */
        @media (max-width: 900px) {
            .row-bawah {
                grid-template-columns: 1fr;
            }
        }

        @media(max-width:900px) {

            .dashboard-grid,
            .bottom-grid {
                grid-template-columns: 1fr;
            }

        }

        /* ===== ISI ===== */
        .isi {
            padding: 30px;
        }

        .isi h1 {
            margin-bottom: 25px;
            color: #222;
            font-size: 28px;
            font-weight: 600;
        }

        /* ================= KAD ================= */
        .kad {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 22px;
            margin-bottom: 30px;
        }

        .kotak {
            background: #fff;
            padding: 24px;
            border-radius: 18px;
            display: flex;
            gap: 18px;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06);
            transition: 0.25s ease;
        }

        .kotak:hover {
            transform: translateY(-4px);
        }

        .panel,
        .besar,
        .row-bawah .panel,
        .row-utama .besar {
            transition: all 0.25s ease;
        }

        .panel,
        .besar,
        .kotak {
            will-change: transform;
        }

        .row-utama .besar {
            border-radius: 18px;
        }

        .row-utama .besar:hover {
            transform: translateY(-6px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
        }

        .row-bawah .panel:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.12);
        }

        /* ================= HOVER STYLE ================= */

        .panel:hover,
        .besar:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
        }

        .kotak i {
            font-size: 28px;
            width: 65px;
            height: 65px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 18px;
            color: #fff;
            flex-shrink: 0;
        }
        
        .empty-state {
            text-align: center;
            color: #888;
            padding: 15px;
            font-size: 14px;
        }

        .pelajar i {
            background: #6c63ff;
        }

        .guru i {
            background: #ff7a45;
        }

        .aktiviti i {
            background: #f5b942;
        }

        .kelab i {
            background: #00b894;
        }

        .kotak p {
            color: #777;
            font-size: 14px;
            margin-bottom: 5px;
        }

        .kotak h3 {
            font-size: 30px;
            color: #222;
        }

        /* ===== CARD BESAR ===== */
        .besar {
            background: #fff;
            padding: 25px;
            border-radius: 18px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06);
        }

        .besar h3 {
            margin-bottom: 20px;
            color: #333;
            font-size: 20px;
        }

        canvas {
            max-height: 350px;
        }

        .pengumuman i {
            background: #9b59b6;
        }

        .pending i {
            background: #f39c12;
        }

        .dot-kuning {
            width: 10px;
            height: 10px;
            background: #f39c12;
            border-radius: 50%;
            margin-top: 8px;
        }

        /* ===== PANEL PENDING (AKTIVITI LUAR) ===== */
        .panel.pending {
            background: #fff;
            border-radius: 18px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06);
        }

        /* badge jumlah */
        .badge-pending {
            background: #f39c12;
            color: #fff;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            margin-left: 10px;
        }

        /* highlight item pending */
        .panel.pending .list-item {
            padding: 10px 0;
            border-bottom: 1px solid #f1f1f1;
        }

        .panel.pending .list-item:last-child {
            border-bottom: none;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 900px) {

            .kad {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {

            .kad {
                grid-template-columns: 1fr;
            }

            .isi {
                padding: 20px;
            }

            .kotak {
                padding: 20px;
            }

            .kotak h3 {
                font-size: 24px;
            }
        }
    </style>

</head>

<body>

    <!-- ===== SIDEBAR ===== -->
    <div class="menu-sisi" id="menu">
        <div class="logo">
            <img src="logo.png">
            <h2>MyKoku</h2>
        </div>

        <ul>
            <li class="aktif"><a href="#"><i class="fa fa-home"></i><span>Laman Utama</span></a></li>
            <li><a href="pelajar_adminpage.php"><i class="fa fa-users"></i><span>Pelajar</span></a></li>
            <li><a href="guru_adminpage.php"><i class="fa fa-user"></i><span>Guru</span></a></li>
            <li><a href="kelabunit_admin.php"><i class="fa fa-sitemap"></i><span>Kelab & Unit</span></a></li>
            <li><a href="aktiviti_adminpage.php"><i class="fa fa-calendar"></i><span>Aktiviti</span></a></li>
            <li><a href="kehadiran_admin.php"><i class="fa fa-check-square"></i><span>Kehadiran</span></a></li>
            <li><a href="pajsk_adminpage.php"><i class="fa fa-link"></i><span>PAJSK</span></a></li>
            <li><a href="pengumuman_adminpage.php"><i class="fa fa-bullhorn"></i><span>Pengumuman</span></a></li>
            <li><a href="profil_admin.php"><i class="fa fa-user-circle"></i><span>Profil</span></a></li>
        </ul>
    </div>

    <!-- ===== CONTENT ===== -->
    <div class="kandungan">

        <div class="header">
            <i class="fa fa-bars toggle" onclick="toggleMenu()"></i>

            <div class="pengguna">
                <?php include 'includes/notification.php'; ?>
                <i class="fa fa-user-circle" style="font-size:28px"></i>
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
            <h1>Papan Pemuka</h1>

            <div class="kad">
                <div class="kotak pelajar"><i class="fa fa-users"></i>
                    <div>
                        <p>Jumlah Pelajar</p>
                        <h3><?= $pelajar ?></h3>
                    </div>
                </div>
                <div class="kotak guru"><i class="fa fa-user"></i>
                    <div>
                        <p>Jumlah Guru</p>
                        <h3><?= $guru ?></h3>
                    </div>
                </div>
                <div class="kotak kelab"><i class="fa fa-sitemap"></i>
                    <div>
                        <p>Jumlah Kelab Unit</p>
                        <h3><?= $kelab ?></h3>
                    </div>
                </div>
                <div class="kotak aktiviti"><i class="fa fa-calendar"></i>
                    <div>
                        <p>Jumlah Aktiviti</p>
                        <h3><?= $aktiviti ?></h3>
                    </div>
                </div>
                <div class="kotak warning"><i class="fa fa-exclamation-triangle"></i>
                    <div>
                        <p>Belum Lengkap Koku</p>
                        <h3><?= $pelajar_tidak_lengkap ?></h3>
                    </div>
                </div>
                <div class="kotak pending"><i class="fa fa-hourglass-half"></i>
                    <div>
                        <p>Aktiviti Luar Pending</p>
                        <h3><?= $pending_aktiviti_luar ?></h3>
                    </div>
                </div>
            </div>

            <div class="row-utama">

                <div class="besar">
                    <h3>Statistik Kehadiran Kokurikulum (Mengikut Unit)</h3>
                    <canvas id="cartaKehadiran" height="120"></canvas>
                </div>

            </div>

            <div class="row-bawah">

                <div class="panel pending">

                    <div class="panel-header">
                        <h3>Aktiviti Luar Menunggu Kelulusan</h3>

                        <a href="aktiviti_luar_pending.php" class="btn-view">Lihat Semua</a>
                    </div>

                    <?php if ($senarai_pending && mysqli_num_rows($senarai_pending) > 0) { ?>

                        <?php while ($row = mysqli_fetch_assoc($senarai_pending)) { ?>

                            <div class="pelajar-item">

                                <div class="dot-kuning"></div>

                                <div>
                                    <strong><?= htmlspecialchars($row['nama_penuh']) ?></strong>

                                    <br>

                                    <small>
                                        <?= htmlspecialchars($row['nama_aktiviti_luar']) ?>
                                        (<?= $row['kategori'] ?>)
                                    </small>
                                </div>

                            </div>

                        <?php } ?>

                    <?php } else { ?>
                    
                            <p class="empty-state">Tiada aktiviti luar menunggu kelulusan</p>

                    <?php } ?>

                </div>

                <!-- ================= PELAJAR TAK LENGKAP ================= -->
                <div class="panel">

                    <div class="panel-header">
                        <h3>Pelajar Belum Lengkap</h3>

                        <a href="pelajar_tidak_lengkap.php"
                            class="btn-view">
                            Lihat Semua
                        </a>
                    </div>

                    <?php if ($senarai_tidak_lengkap && mysqli_num_rows($senarai_tidak_lengkap) > 0) { ?>

                        <?php while ($p = mysqli_fetch_assoc($senarai_tidak_lengkap)) { ?>

                            <div class="list-item">

                                <div class="dot-red"></div>

                                <div>

                                    <strong>
                                        <?= htmlspecialchars($p['nama_penuh']) ?>
                                    </strong>

                                    <small>
                                        <?php
                                        $kurang = [];

                                        if ($p['uniform_count'] < 1) $kurang[] = "Uniform";
                                        if ($p['kelab_count'] < 1) $kurang[] = "Kelab";
                                        if ($p['sukan_count'] < 1) $kurang[] = "Sukan";

                                        echo "Belum sertai: " . implode(", ", $kurang);
                                        ?>
                                    </small>

                                </div>

                            </div>

                        <?php } ?>

                    <?php } else { ?>

                        <p class="empty-state">
                            Tiada pelajar yang belum lengkap kokurikulum
                        </p>

                    <?php } ?>

                </div>

            </div>

            <div class="bottom-grid">

                <!-- ================= PENGUMUMAN ================= -->

                <div class="panel">

                    <div class="panel-header">
                        <h3>Pengumuman Terkini</h3>

                        <a href="pengumuman_adminpage.php" class="btn-view">
                            Lihat Semua
                        </a>
                    </div>

                    <?php if ($pengumuman && mysqli_num_rows($pengumuman) > 0) { ?>

                    <?php while ($p = mysqli_fetch_assoc($pengumuman)) { ?>
                
                        <div class="list-item">
                
                            <div class="dot-red" style="background:#9b59b6"></div>
                
                            <div>
                
                                <strong>
                                    <?= htmlspecialchars($p['tajuk_pengumuman']) ?>
                                </strong>
                
                                <small>
                                    <?= date('d/m/Y', strtotime($p['tarikh_dicipta'])) ?>
                
                                    <?php if (!empty($p['tarikh_tamat'])) { ?>
                                        - Tamat: <?= date('d/m/Y', strtotime($p['tarikh_tamat'])) ?>
                                    <?php } ?>
                                </small>
                
                            </div>
                
                        </div>
                
                    <?php } ?>
                
                <?php } else { ?>
                
                    <p class="empty-state">
                        Tiada pengumuman terkini
                    </p>
                
                <?php } ?>

                </div>

                <!-- ================= AKTIVITI AKAN DATANG ================= -->

                <div class="panel">

                    <div class="panel-header">
                        <h3>Aktiviti Akan Datang</h3>

                        <a href="aktiviti_adminpage.php?tab=program&akses=&kategori=&unit=&subtab=akan_datang"
                            class="btn-view">
                            Lihat Semua
                        </a>
                    </div>

                    <?php if ($aktiviti_akan_datang && mysqli_num_rows($aktiviti_akan_datang) > 0) { ?>

                        <?php while ($a = mysqli_fetch_assoc($aktiviti_akan_datang)) { ?>

                            <div class="list-item">
                                <div class="dot-red" style="background:#00b894"></div>

                                <div>
                                    <strong>
                                        <?= htmlspecialchars($a['nama_aktiviti']) ?>
                                    </strong>

                                    <small>
                                        <?= date('d/m/Y', strtotime($a['tarikh_aktiviti'])) ?>
                                    </small>
                                </div>
                            </div>

                        <?php } ?>

                    <?php } else { ?>

                        <p class="empty-state">Tiada aktiviti akan datang</p>

                    <?php } ?>

                </div>

            </div>

        </div>
    </div>

    <script>
        function toggleMenu() {
            document.getElementById('menu').classList.toggle('tutup');
        }

        const ctx = document.getElementById('cartaKehadiran');

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($unit) ?>,
                datasets: [{
                    label: 'Peratus Kehadiran (%)',
                    data: <?= json_encode($peratus) ?>,
                    backgroundColor: '#00b894'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        display: false
                    }
                },

                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: {
                            callback: function(value) {
                                return value + '%';
                            }
                        }
                    }
                }
            }
        });
    </script>
    <script src="includes/notif.js"></script>

</body>

</html>