<?php
session_start();
if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login_admin.php");
    exit();
}

/* ================== DATA ADMIN (HEADER) ================== */
require '../db.php';

$sql_admin = mysqli_query(
    $sambung,
    "SELECT nama_penuh FROM pengguna WHERE id_pengguna=" . $_SESSION['id_pengguna']
);
$data_admin = mysqli_fetch_assoc($sql_admin);

/* ================== FUNGSI NAMA PENDEK ================== */
function namaPendek($nama_penuh)
{
    $nama_penuh = trim($nama_penuh);
    $kata = explode(" ", $nama_penuh);

    // Cari 'bin' atau 'binti'
    $indeks_bin = array_search('bin', array_map('strtolower', $kata));
    $indeks_binti = array_search('binti', array_map('strtolower', $kata));

    if ($indeks_bin !== false) {
        $kata = array_slice($kata, 0, $indeks_bin);
    } elseif ($indeks_binti !== false) {
        $kata = array_slice($kata, 0, $indeks_binti);
    }

    // Ambil maksimum 2 patah perkataan
    $kata = array_slice($kata, 0, 2);

    return implode(" ", $kata);
}

/* ================== TUKAR NAMA HEADER ================== */
$nama_pendek = "ADMIN"; // default
if ($data_admin && isset($data_admin['nama_penuh']) && trim($data_admin['nama_penuh']) !== '') {
    $nama_pendek = namaPendek($data_admin['nama_penuh']);
}

$peranan = strtoupper($_SESSION['peranan']);

/* ================== SUB MENU STATUS ================== */
$status_list = ["aktif", "selesai"];
$status = isset($_GET['status']) && in_array($_GET['status'], $status_list)
    ? $_GET['status']
    : "aktif";

$tab = $_GET['tab'] ?? 'mingguan';
$subtab = $_GET['subtab'] ?? 'akan_datang';

$is_program = ($tab == 'program');
$is_mingguan = ($tab == 'mingguan');
$is_peserta = false;

if ($is_mingguan) {
    $akses = 'AHLI';
} elseif ($is_program) {

    // default = TERBUKA sahaja kalau tak filter
    $akses = $_GET['akses'] ?? 'TERBUKA';
} else {
    $akses = 'ALL';
}

$boleh_papar = true;

if ($is_mingguan) {

    if (empty($_GET['kategori']) || empty($_GET['unit'])) {
        $boleh_papar = false;
    }
} elseif ($is_program) {

    $boleh_papar = true;
}

$where = "";

/* ===== SEARCH ===== */
if (!empty($_GET['search'])) {

    $search = mysqli_real_escape_string(
        $sambung,
        $_GET['search']
    );

    $where .= "
    AND a.nama_aktiviti LIKE '%$search%'
    ";
}

/* ===== FILTER UNIT ===== */
if (
    !empty($_GET['unit']) &&
    $akses != 'TERBUKA'
) {

    $unit = $_GET['unit'];

    $where .= "
    AND a.id_unit='$unit'
    ";
}

$kategori_aktiviti = '';

if (
    !empty($_GET['kategori']) &&
    $akses != 'TERBUKA'
) {

    if ($_GET['kategori'] == 'Kelab Persatuan') {
        $kategori_aktiviti = 'KELAB';
    } elseif ($_GET['kategori'] == 'Unit Beruniform') {
        $kategori_aktiviti = 'UNIT';
    } elseif ($_GET['kategori'] == 'Sukan Permainan') {
        $kategori_aktiviti = 'SUKAN';
    }

    $where .= " AND a.kategori='$kategori_aktiviti'";
}

/* ===== FILTER AKSES ===== */

if ($tab == 'program') {

    // ambil akses dengan selamat
    $akses = $_GET['akses'] ?? 'TERBUKA';
    $akses = mysqli_real_escape_string($sambung, $akses);

    // kalau kosong atau invalid → default TERBUKA
    if ($akses == '') {
        $akses = 'TERBUKA';
    }

    $where .= " AND a.jenis_akses='$akses' ";
}

/* ================== QUERY AKTIVITI ================== */

$today = date('Y-m-d');

if ($tab == 'mingguan') {

    $jenis = "MINGGUAN";
} elseif ($tab == 'program') {

    $jenis = "EVENT";
}

if ($tab != 'peserta' && $boleh_papar) {

    // FILTER TARIKH
    if ($subtab == 'akan_datang') {

        $where .= "
        AND a.tarikh_aktiviti >= '$today'
        ";
    } else {

        $where .= "
        AND a.tarikh_aktiviti < '$today'
        ";
    }

    $query = mysqli_query($sambung, "

    SELECT 
        a.*,
        uk.nama_unit

    FROM aktiviti a

    LEFT JOIN unit_koku uk
    ON a.id_unit = uk.id_unit

    WHERE a.jenis = '$jenis'
    $where

    ORDER BY a.tarikh_aktiviti DESC

");
}
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Aktiviti | MyKoku</title>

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

        /* ===== MENU SISI ===== */
        .menu-sisi {
            width: 250px;
            background: #0b4da2;
            color: #fff;
            min-height: 100vh;
            padding: 20px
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
            margin-bottom: 5px
        }

        .menu-sisi li:hover,
        .menu-sisi .aktif {
            background: #fff;
            color: #0b4da2
        }

        .menu-sisi a {
            color: inherit;
            text-decoration: none
        }

        .menu-sisi li i {
            margin-right: 10px
        }

        /* ===== CONTENT ===== */
        .kandungan {
            flex: 1
        }

        .header {
            background: #1c6ed5;
            color: #fff;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center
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

        /* ===== ISI ===== */
        .isi {
            padding: 20px
        }

        .isi h1 {
            margin-bottom: 20px;
            color: #333;
        }

        .toggle {
            font-size: 22px;
            cursor: pointer;
        }

        /* ===== TABLE BOX ===== */
        .table-box {
            background: #fff;
            border-radius: 18px;
            padding: 25px;
            margin-top: 20px;
            box-shadow: 0 5px 18px rgba(0, 0, 0, 0.05);
        }

        /* ===== HEADER ===== */
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .table-header h2 {
            font-size: 22px;
            color: #222;
            margin-bottom: 4px;
        }

        .table-header small {
            color: #777;
        }

        .total-box {
            background: #eaf2ff;
            color: #0b4da2;
            padding: 10px 18px;
            border-radius: 12px;
            font-weight: 600;
        }

        /* ===== GRID CARD ===== */
        .activity-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 20px;
        }

        /* ===== CARD ===== */
        .activity-card {
            background: #fff;
            border: 1px solid #edf0f5;
            border-radius: 18px;
            padding: 20px;
            transition: 0.25s;
            position: relative;
        }

        .activity-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        }

        /* ===== CARD TOP ===== */
        .card-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .card-number {
            background: #f1f5ff;
            color: #0b4da2;
            padding: 6px 12px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
        }

        .badge-jenis {
            background: #eefbf3;
            color: #27ae60;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }

        /* ===== TITLE ===== */
        .activity-card h3 {
            font-size: 18px;
            color: #222;
            margin-bottom: 8px;
        }

        /* ===== UNIT ===== */
        .unit-name {
            color: #1c6ed5;
            font-size: 14px;
            margin-bottom: 18px;
        }

        /* ===== INFO ===== */
        .info-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .info-item i {
            width: 18px;
            color: #888;
        }

        .badge-open {
            background: #e8f7ee;
            color: #27ae60;
            padding: 8px 14px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
        }

        .badge-member {
            background: #fff4e5;
            color: #e67e22;
            padding: 8px 14px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
        }

        /* ===== EMPTY ===== */
        .empty-box {
            text-align: center;
            padding: 50px 20px;
            color: #888;
        }

        .empty-box i {
            font-size: 45px;
            margin-bottom: 15px;
            color: #c5c5c5;
        }

        /* ===== TABLE ===== */
        .table-scroll {
            overflow-x: auto;
        }

        .modern-table {
            width: 100%;
            border-collapse: collapse;
        }

        .modern-table th {
            background: #f5f7fb;
            padding: 14px;
            text-align: left;
            font-size: 14px;
            color: #555;
        }

        .modern-table td {
            padding: 14px;
            border-bottom: 1px solid #eee;
            font-size: 14px;
        }

        .modern-table tr:hover {
            background: #fafcff;
        }

        /* ===== STUDENT ===== */
        .student-name {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* ===== STATUS ===== */
        .status {
            padding: 7px 14px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
        }

        .status.lulus {
            background: #e8f7ee;
            color: #27ae60;
        }

        .status.ditolak {
            background: #fdeaea;
            color: #e74c3c;
        }

        .status.menunggu {
            background: #fff5e6;
            color: #f39c12;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            overflow: hidden;
            border-radius: 14px;
        }

        th {
            background: #1c6ed5;
            color: #fff;
            position: sticky;
            top: 0;
        }

        tr:nth-child(even) {
            background: #f9fbff;
        }

        tr:hover {
            background: #eef4ff;
        }

        td,
        th {
            padding: 14px;
            border-bottom: 1px solid #eee
        }

        .empty {
            text-align: center;
            padding: 40px;
            color: #888;
            font-style: italic
        }

        .btn-tambah {
            background: #0b4da2;
            color: #fff;
            border: none;
            padding: 8px 14px;
            border-radius: 8px;
            cursor: pointer
        }

        .filter-group select,
        .search-input,
        .btn-cari {
            height: 42px;
        }

        .menu-sisi.tutup {
            width: 70px;
            padding: 20px 10px;
        }

        .menu-sisi.tutup h2,
        .menu-sisi.tutup span {
            display: none;
        }

        .menu-sisi.tutup li i {
            margin-right: 0;
            font-size: 20px;
        }

        .main-tabs {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }

        .main-tabs a {
            padding: 12px 22px;
            border-radius: 14px;
            background: #fff;
            color: #333;
            text-decoration: none;
            font-weight: 600;
            border: 2px solid #dbe7ff;
            transition: 0.2s;
        }

        .main-tabs a:hover {
            background: #eef4ff;
        }

        .main-tabs a.active {
            background: #1c6ed5;
            color: #fff;
            border-color: #1c6ed5;
        }

        .sub-tabs {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 25px;
        }

        .sub-tabs span {
            font-size: 14px;
            color: #666;
            font-weight: 500;
        }

        .sub-tabs a {
            padding: 7px 16px;
            border-radius: 999px;
            background: #eef2f7;
            color: #444;
            text-decoration: none;
            font-size: 13px;
        }

        .sub-tabs a.active {
            background: #d6e4ff;
            color: #1c6ed5;
            font-weight: 600;
        }

        .activity-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .activity-meta {
            font-size: 14px;
            color: #666;
            margin-bottom: 6px;
        }

        .activity-card {
            background: #fff;
            border-radius: 20px;
            padding: 22px;
            border: 1px solid #edf1f7;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.04);
            transition: 0.25s ease;
        }

        .activity-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        }

        .activity-card h3 {
            line-height: 1.5;
        }

        .info-item {
            background: #f8fbff;
            padding: 10px 12px;
            border-radius: 12px;
        }

        .card-footer {
            display: flex;
            justify-content: flex-end;
        }

        .tag {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12px;
            margin-top: 10px;
            margin-right: 6px;
            font-weight: 500;
        }

        .tag-blue {
            background: #e8f1ff;
            color: #1c6ed5;
        }

        .tag-green {
            background: #eafaf1;
            color: #27ae60;
        }

        .badge {
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }

        .lulus {
            background: #eafaf1;
            color: #27ae60;
        }

        .ditolak {
            background: #fdecea;
            color: #e74c3c;
        }

        .menunggu {
            background: #fff4e6;
            color: #e67e22;
        }

        /* ================= TAB UTAMA ================= */

        .sub-menu {
            display: flex;
            gap: 14px;
            margin: 20px 0 10px;
            flex-wrap: wrap;
        }

        .sub-menu a {
            padding: 10px 18px;
            border-radius: 14px;
            background: #fff;
            color: #444;
            text-decoration: none;
            font-weight: 500;
            border: 1px solid #dbe7ff;
            transition: 0.25s ease;
        }

        .sub-menu a:hover {
            background: #eef4ff;
            color: #1c6ed5;
        }

        .sub-menu a.aktif {
            background: #1c6ed5;
            color: #fff;
            border-color: #1c6ed5;
            box-shadow: 0 4px 12px rgba(28, 110, 213, 0.18);
        }

        /* ================= SUBTAB ================= */

        .subtab-wrapper {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 22px;
            flex-wrap: wrap;
        }

        .subtab-wrapper span {
            font-size: 14px;
            color: #666;
            font-weight: 500;
        }

        .subtab-wrapper a {
            padding: 8px 16px;
            border-radius: 999px;
            background: #eef2f7;
            color: #444;
            text-decoration: none;
            font-size: 13px;
            transition: 0.2s ease;
        }

        .subtab-wrapper a:hover {
            background: #dce9ff;
        }

        .subtab-wrapper a.aktif {
            background: #d6e4ff;
            color: #1c6ed5;
            font-weight: 600;
        }

        /* ================= FILTER CARD ================= */

        .filter-card {
            background: #fff;
            padding: 18px 20px;
            border-radius: 18px;
            margin-bottom: 25px;

            display: flex;
            justify-content: flex-start;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        /* SEARCH */

        .search-group {
            display: flex;
            align-items: center;
            gap: 12px;
            flex: 1;
            min-width: 280px;
        }

        .search-input {
            flex: 1;
            display: flex;
            align-items: center;
            background: #f8faff;
            border: 1px solid #dfe7f3;
            border-radius: 12px;
            padding: 10px 14px;
            width: 260px;
            flex: 0 0 auto;
        }

        .search-input i {
            color: #999;
            margin-right: 10px;
        }

        .search-input input {
            border: none;
            outline: none;
            background: transparent;
            width: 100%;
            font-size: 14px;
        }

        /* FILTER */

        .filter-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-group select {
            padding: 10px 14px;
            border-radius: 12px;
            border: 1px solid #dfe3eb;
            background: #fff;
            outline: none;
            width: 220px;
            height: 42px;
            flex: 0 0 auto;
        }

        .btn-cari {
            background: #1c6ed5;
            color: #fff;
            border: none;
            padding: 10px 18px;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 500;
            transition: 0.2s;
        }

        .btn-cari:hover {
            background: #0b4da2;
        }

        /* MOBILE */

        @media(max-width:768px) {

            .filter-card {
                flex-direction: column;
                align-items: stretch;
            }

            .search-group {
                width: 100%;
            }

            .filter-group {
                width: 100%;
            }

            .filter-group select {
                flex: 1;
            }
        }
    </style>
</head>

<body>

    <!-- ===== MENU SISI ===== -->
    <div class="menu-sisi">
        <div class="logo">
            <img src="logo.png">
            <h2>MyKoku</h2>
        </div>
        <ul>
            <li><a href="dashboard_admin.php"><i class="fa fa-home"></i><span>Laman Utama</span></a></li>
            <li><a href="pelajar_adminpage.php"><i class="fa fa-users"></i><span>Pelajar</span></a></li>
            <li><a href="guru_adminpage.php"><i class="fa fa-user"></i><span>Guru</span></a></li>
            <li><a href="kelabunit_admin.php"><i class="fa fa-sitemap"></i><span>Kelab & Unit</span></a></li>
            <li class="aktif"><a href="#"><i class="fa fa-calendar"></i><span>Aktiviti</span></a></li>
            <li><a href="kehadiran_admin.php"><i class="fa fa-check-square"></i><span>Kehadiran</span></a></li>
            <li><a href="pajsk_adminpage.php"><i class="fa fa-link"></i><span>PAJSK</span></a></li>
            <li><a href="pengumuman_adminpage.php"><i class="fa fa-bullhorn"></i><span>Pengumuman</span></a></li>
            <li><a href="profil_admin.php"><i class="fa fa-user-circle"></i><span>Profil</span></a></li>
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
            <h1>

                <?php

                if ($tab == 'mingguan') {

                    echo "Senarai Aktiviti Mingguan";
                } elseif ($tab == 'program') {

                    echo "Senarai Program / Pertandingan";
                } else {

                    echo "Senarai Peserta Program";
                }

                ?>

            </h1>

            <!-- SUB MENU AKTIVITI -->
            <div class="sub-menu">

                <a href="?tab=mingguan"
                    class="<?= $tab == 'mingguan' ? 'aktif' : '' ?>">
                    Aktiviti Mingguan
                </a>

                <a href="?tab=program&akses=<?= $_GET['akses'] ?? '' ?>&kategori=<?= $_GET['kategori'] ?? '' ?>&unit=<?= $_GET['unit'] ?? '' ?>&subtab=<?= $_GET['subtab'] ?? 'akan_datang' ?>"
                    class="<?= $tab == 'program' ? 'aktif' : '' ?>">
                    Program / Pertandingan
                </a>

            </div>

            <?php if ($tab != 'peserta') { ?>

                <div class="subtab-wrapper">

                    <span>Paparan:</span>

                    <a href="?tab=<?= $tab ?>&subtab=akan_datang&kategori=<?= $_GET['kategori'] ?? '' ?>&unit=<?= $_GET['unit'] ?? '' ?>"
                        class="<?= $subtab == 'akan_datang' ? 'aktif' : '' ?>">
                        Akan Datang
                    </a>

                    <a href="?tab=<?= $tab ?>&subtab=selesai&kategori=<?= $_GET['kategori'] ?? '' ?>&unit=<?= $_GET['unit'] ?? '' ?>"
                        class="<?= $subtab == 'selesai' ? 'aktif' : '' ?>">
                        Selesai
                    </a>

                </div>

            <?php } ?>

            <div class="filter-card">

                <form method="GET" class="filter-group">

                    <input type="hidden" name="tab" value="<?= $tab ?>">
                    <input type="hidden" name="subtab" value="<?= $subtab ?>">

                    <?php if (!$is_mingguan) { ?>
                        <select name="akses" onchange="this.form.submit()">

                            <option value="TERBUKA"
                                <?= ($_GET['akses'] ?? 'TERBUKA') == 'TERBUKA' ? 'selected' : '' ?>>
                                Terbuka
                            </option>

                            <option value="AHLI"
                                <?= ($_GET['akses'] ?? '') == 'AHLI' ? 'selected' : '' ?>>
                                Ahli Unit
                            </option>

                        </select>
                    <?php } ?>

                    <!-- PILIH KATEGORI -->

                    <?php if ($akses != 'TERBUKA') { ?>
                        <select name="kategori" onchange="resetUnit(); this.form.submit()">

                            <option value="">
                                Pilih Kategori
                            </option>

                            <option value="Kelab Persatuan"
                                <?= ($_GET['kategori'] ?? '') == 'Kelab Persatuan' ? 'selected' : '' ?>>
                                Kelab
                            </option>

                            <option value="Sukan Permainan"
                                <?= ($_GET['kategori'] ?? '') == 'Sukan Permainan' ? 'selected' : '' ?>>
                                Sukan
                            </option>

                            <option value="Unit Beruniform"
                                <?= ($_GET['kategori'] ?? '') == 'Unit Beruniform' ? 'selected' : '' ?>>
                                Unit Beruniform
                            </option>

                        </select>

                        <?php if (
                            !empty($_GET['kategori']) &&
                            (
                                $tab == 'mingguan' ||
                                ($tab == 'program' && $akses == 'AHLI')
                            )
                        ) { ?>

                            <!-- UNIT IKUT KATEGORI -->
                            <select name="unit" onchange="this.form.submit()">

                                <option value="">
                                    Pilih Unit
                                </option>

                                <?php

                                if (!empty($_GET['kategori'])) {
                                    $kategoriDipilih = mysqli_real_escape_string($sambung, $_GET['kategori']);
                                } else {
                                    $kategoriDipilih = '';
                                }

                                $unitQuery = mysqli_query($sambung, "
                                    SELECT *
                                    FROM unit_koku
                                    WHERE jenis_unit = '$kategoriDipilih'
                                    ORDER BY nama_unit ASC
                                ");

                                while ($u = mysqli_fetch_assoc($unitQuery)) {

                                    $selected = (
                                        ($_GET['unit'] ?? '') == $u['id_unit']
                                    ) ? 'selected' : '';

                                    echo "
                                        <option value='" . $u['id_unit'] . "' $selected>
                                            " . $u['nama_unit'] . "
                                        </option>
                                    ";
                                }

                                ?>

                            </select>

                        <?php } ?>

                    <?php } ?>

                    <?php if ($boleh_papar) { ?>

                        <!-- SEARCH -->
                        <div class="search-input">

                            <i class="fa fa-search"></i>

                            <input type="text"
                                name="search"
                                placeholder="Cari aktiviti..."
                                value="<?= $_GET['search'] ?? '' ?>">

                        </div>

                        <button type="submit" class="btn-cari">
                            Cari
                        </button>

                    <?php } ?>

                </form>

            </div>

            <div class="table-box">

                <?php if (!$boleh_papar && $tab != 'peserta') { ?>

                    <div class="empty-box">
                        <i class="fa fa-filter"></i>

                        <p>
                            Sila pilih kategori dan unit terlebih dahulu
                        </p>
                    </div>

                <?php } else { ?>

                    <!-- ===== HEADER TABLE ===== -->
                    <div class="table-header">

                        <div>
                            <h2>
                                <?php
                                if ($tab == 'mingguan') {
                                    echo "Senarai Aktiviti Mingguan";
                                } elseif ($tab == 'program') {
                                    echo "Senarai Program";
                                } else {
                                    echo "Senarai Peserta Program";
                                }
                                ?>
                            </h2>

                            <small>
                                <?php
                                if ($tab != 'peserta' && $boleh_papar) {
                                    echo ($subtab == 'akan_datang')
                                        ? "Paparan aktiviti akan datang"
                                        : "Paparan aktiviti selesai";
                                } else {
                                    echo "Senarai pelajar yang menyertai program";
                                }
                                ?>
                            </small>
                        </div>

                        <div class="total-box">
                            <?php if ($tab != 'peserta') { ?>
                                <?= mysqli_num_rows($query) ?> Aktiviti
                            <?php } else { ?>
                                <?= mysqli_num_rows($query) ?> Peserta
                            <?php } ?>
                        </div>

                    </div>

                    <?php if ($tab != 'peserta') { ?>

                        <!-- ================== CARD VIEW AKTIVITI ================== -->

                        <?php if ($akses == 'AHLI' && empty($_GET['kategori'])) { ?>

                            <div class="empty-box">
                                <i class="fa fa-filter"></i>
                                <p>Sila pilih kategori terlebih dahulu</p>
                            </div>

                        <?php } elseif ($akses == 'AHLI' && empty($_GET['unit'])) { ?>

                            <div class="empty-box">
                                <i class="fa fa-users"></i>
                                <p>Sila pilih unit terlebih dahulu</p>
                            </div>

                        <?php } else { ?>

                            <?php if (mysqli_num_rows($query) > 0) { ?>

                                <div class="activity-grid">

                                    <?php
                                    $no = 1;

                                    while ($row = mysqli_fetch_assoc($query)) {
                                    ?>

                                        <div class="activity-card">

                                            <!-- TOP -->
                                            <div class="card-top">

                                                <div class="card-number">
                                                    #<?= $no++ ?>
                                                </div>

                                                <div class="badge-jenis">
                                                    <?= ucfirst(strtolower($row['kategori'])) ?>
                                                </div>

                                            </div>

                                            <!-- TITLE -->
                                            <h3>
                                                <?= $row['nama_aktiviti'] ?>
                                            </h3>

                                            <!-- UNIT -->
                                            <div class="unit-name">
                                                <i class="fa fa-users"></i>
                                                <?= $row['nama_unit'] ?>
                                            </div>

                                            <!-- DETAILS -->
                                            <div class="info-list">

                                                <div class="info-item">
                                                    <i class="fa fa-calendar"></i>
                                                    <?= date('d M Y', strtotime($row['tarikh_aktiviti'])) ?>
                                                </div>

                                                <div class="info-item">
                                                    <i class="fa fa-clock-o"></i>
                                                    <?= $row['masa'] ?>
                                                </div>

                                                <div class="info-item">
                                                    <i class="fa fa-map-marker"></i>
                                                    <?= $row['tempat'] ?>
                                                </div>

                                                <?php if ($tab == 'program') { ?>

                                                    <div class="info-item">
                                                        <i class="fa fa-trophy"></i>

                                                        <?= $row['peringkat']
                                                            ? ucfirst(strtolower($row['peringkat']))
                                                            : '-' ?>
                                                    </div>

                                                <?php } ?>

                                            </div><br>

                                            <!-- FOOTER -->
                                            <div class="card-footer" style="display:flex;justify-content:space-between;align-items:center;">

                                                <?php if ($row['jenis_akses'] == 'TERBUKA') { ?>

                                                    <span class="badge-open">
                                                        Terbuka
                                                    </span>

                                                <?php } else { ?>

                                                    <span class="badge-member">
                                                        Ahli Unit
                                                    </span>

                                                <?php } ?>

                                                <!-- BUTTON HANYA UNTUK PROGRAM -->
                                                <?php if ($tab == 'program') { ?>

                                                    <a href="senarai_peserta_program.php?id=<?= $row['id_aktiviti'] ?>"
                                                        style="
                                                            background:#1c6ed5;
                                                            color:#fff;
                                                            padding:6px 12px;
                                                            border-radius:8px;
                                                            font-size:12px;
                                                            text-decoration:none;
                                                        ">
                                                        Lihat Peserta
                                                    </a>

                                                <?php } ?>

                                            </div>

                                        </div>

                                    <?php } ?>

                                </div>

                            <?php } else { ?>

                                <div class="empty-box">
                                    <i class="fa fa-folder-open"></i>
                                    <p>Tiada rekod dijumpai</p>
                                </div>

                            <?php } ?>

                        <?php } ?>

                    <?php } else { ?>

                        <!-- ================== TABLE PESERTA ================== -->

                        <div class="table-scroll">

                            <table class="modern-table">

                                <tr>
                                    <th>No</th>
                                    <th>Nama Pelajar</th>
                                    <th>Program</th>
                                    <th>Unit</th>
                                    <th>Tarikh</th>
                                    <th>Status</th>
                                </tr>

                                <?php

                                if (mysqli_num_rows($query) > 0) {

                                    $no = 1;

                                    while ($row = mysqli_fetch_assoc($query)) {

                                ?>

                                        <tr>

                                            <td><?= $no++ ?></td>

                                            <td>
                                                <div class="student-name">
                                                    <i class="fa fa-user-circle"></i>
                                                    <?= $row['nama_penuh'] ?>
                                                </div>
                                            </td>

                                            <td><?= $row['nama_aktiviti'] ?></td>

                                            <td><?= $row['nama_unit'] ?></td>

                                            <td>
                                                <?= date('d M Y', strtotime($row['tarikh_aktiviti'])) ?>
                                            </td>

                                            <td>

                                                <?php if ($row['status_akhir'] == 'lulus') { ?>

                                                    <span class="status lulus">
                                                        Lulus
                                                    </span>

                                                <?php } elseif ($row['status_akhir'] == 'ditolak') { ?>

                                                    <span class="status ditolak">
                                                        Ditolak
                                                    </span>

                                                <?php } else { ?>

                                                    <span class="status menunggu">
                                                        Menunggu
                                                    </span>

                                                <?php } ?>

                                            </td>

                                        </tr>

                                    <?php
                                    }
                                } else {
                                    ?>

                                    <tr>
                                        <td colspan="6" class="empty">
                                            Tiada peserta dijumpai
                                        </td>
                                    </tr>

                                <?php } ?>

                            </table>

                        </div>

                    <?php } ?>

            </div>
        <?php } ?>
        </div>

    </div>
    <script>
        function toggleMenu() {
            document.querySelector('.menu-sisi').classList.toggle('tutup');
        }

        function resetUnit() {
            const unit = document.querySelector('select[name="unit"]');
            if (unit) unit.selectedIndex = 0;
        }
    </script>
    <script src="includes/notif.js"></script>
</body>

</html>