<?php
session_start();

/* ================== KAWALAN AKSES ================== */
if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'pelajar') {
    header("Location: pelajar_login.php");
    exit();
}

/* ================== SAMBUNG DATABASE ================== */
require '../db.php';

$id_pengguna = $_SESSION['id_pengguna'];

/* ================== DATA PELAJAR ================== */
$dataPelajar = mysqli_fetch_assoc(mysqli_query($sambung, "
    SELECT p.id_pelajar, u.nama_penuh, u.peranan
    FROM pelajar p
    JOIN pengguna u ON p.id_pengguna = u.id_pengguna
    WHERE p.id_pengguna='$id_pengguna'
"));

$id_pelajar  = $dataPelajar['id_pelajar'];
$nama_penuh  = $dataPelajar['nama_penuh'];
$peranan     = strtoupper($dataPelajar['peranan']);

function ambil_nama_depan($nama_penuh)
{
    $nama = preg_split('/\s+/', trim($nama_penuh));
    $hasil = [];

    foreach ($nama as $kata) {
        if (strtolower($kata) == 'bin' || strtolower($kata) == 'binti') break;
        $hasil[] = $kata;
        if (count($hasil) == 2) break;
    }
    return implode(" ", $hasil);
}

$nama_pendek = ambil_nama_depan($nama_penuh);

/* ================== TAB ================== */
$tab = $_GET['tab'] ?? 'dalam';
$status = $_GET['status'] ?? '';
$search   = $_GET['search'] ?? '';
$tahun    = $_GET['tahun'] ?? '';
$peringkat = $_GET['peringkat'] ?? '';
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Penyertaan PAJSK | MyKoku</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="includes/notif-style.css">

    <style>
        /* ===== STYLE ASAL (KEKAL) ===== */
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

        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px
        }

        .tabs a {
            padding: 8px 18px;
            border-radius: 8px;
            background: #d9d9d9;
            color: #333;
            text-decoration: none;
            transition: 0.2s;
        }

        .tabs a.aktif {
            background: #0b4da2;
            color: #fff
        }

        .tabs .kanan {
            margin-left: auto;
            background: #0b4da2;
            color: #fff;
        }

        .tabs .kanan i {
            margin-right: 8px;
        }

        .table-box {
            background: #fff;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            overflow: visible;
            position: relative;
            z-index: 1;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table th {
            background: #f1f6ff;
            color: #0b4da2;
            font-weight: 600;
        }

        table tr {
            background: #fff;
            transition: all 0.25s ease;
        }

        .table-luar {
            overflow: visible;
        }

        .table-luar td:nth-child(7) {
            text-align: center;
            vertical-align: middle;
        }

        .table-luar tr:hover {
            overflow: visible;
            z-index: 2;
            position: relative;
        }

        .table-luar tr,
        .table-luar td {
            overflow: visible;
            position: relative;
        }

        .table-luar th:nth-child(10),
        .table-luar td:nth-child(10),
        .table-luar th:nth-child(11),
        .table-luar td:nth-child(11) {
            width: 10%;
            min-width: 115px;
            text-align: center;
            line-height: 1.5;
        }

        .table-luar td:nth-child(10),
        .table-luar td:nth-child(11) {
            color: #444;
            font-size: 13px;
        }

        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .action-btn {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            padding: 0;
            border-radius: 10px;
            text-decoration: none;
            color: #fff;
            font-size: 14px;
            font-weight: 500;
            transition: transform 0.2s ease, opacity 0.2s ease;
        }

        .action-btn::after {
            content: attr(data-tooltip);
            position: absolute;
            bottom: calc(100% + 10px);
            left: 50%;
            transform: translateX(-50%) scale(0.95);
            opacity: 0;
            white-space: nowrap;
            background: rgba(0, 0, 0, 0.85);
            color: #fff;
            padding: 6px 10px;
            border-radius: 8px;
            font-size: 12px;
            pointer-events: none;
            transition: opacity 0.2s ease, transform 0.2s ease;
            z-index: 10;
        }

        .action-btn:hover {
            transform: translateY(-1px);
            opacity: 0.95;
        }

        .action-btn:hover::after {
            opacity: 1;
            transform: translateX(-50%) scale(1);
        }

        .btn-dokumen {
            position: relative;
        }

        .btn-dokumen::after {
            content: attr(data-tooltip);
            position: absolute;
            bottom: calc(100% + 10px);
            left: 50%;
            transform: translateX(-50%) scale(0.95);
            opacity: 0;
            white-space: nowrap;
            background: rgba(0, 0, 0, 0.85);
            color: #fff;
            padding: 6px 10px;
            border-radius: 8px;
            font-size: 12px;
            pointer-events: none;
            transition: opacity 0.2s ease, transform 0.2s ease;
            z-index: 10;
        }

        .btn-dokumen:hover::after {
            opacity: 1;
            transform: translateX(-50%) scale(1);
        }

        .action-btn.edit {
            background: #1c6ed5;
        }

        .action-btn.delete {
            background: #dc3545;
        }

        .action-btn.disabled {
            background: #9ca3af;
            cursor: not-allowed;
            opacity: 0.75;
        }

        .action-btn.disabled:hover {
            transform: none;
            opacity: 0.85;
        }

        table tr:hover {
            background: #f5f9ff;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08);
            cursor: pointer;
        }

        table tr:hover .status {
            transform: scale(1.05);
        }

        th,
        td {
            text-align: center;
            vertical-align: middle;
            padding: 14px 10px;
        }

        td strong {
            color: #333;
            transition: 0.2s;
        }

        table tr:hover td strong {
            color: #0b4da2;
        }

        td small {
            color: #888;
        }

        th:nth-child(1) {
            width: 20%;
        }

        th:nth-child(2) {
            width: 10%;
        }

        th:nth-child(3) {
            width: 12%;
        }

        th:nth-child(4) {
            width: 15%;
        }

        th:nth-child(5) {
            width: 10%;
        }

        th:nth-child(6) {
            width: 10%;
        }

        th:nth-child(7) {
            width: 10%;
        }

        th:nth-child(8) {
            width: 8%;
        }

        th:nth-child(9) {
            width: 5%;
        }

        .aktiviti-title {
            font-weight: 600;
            /* bold tapi masih cantik */
            text-align: center;
            color: #2d3436;
        }

        /* Status styling */
        .status {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            transition: 0.25s;
        }

        .status.Lulus {
            background: #d4edda;
            color: #155724;
        }

        .status.Menunggu {
            background: #fff3cd;
            color: #856404;
        }

        .status.Ditolak {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-pencapaian {
            background: #ffeaa7;
            color: #b7791f;
            padding: 5px 10px;
            border-radius: 12px;
            font-size: 12px;
            margin-bottom: 4px;
            display: inline-block;
        }

        .badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-align: center;
        }

        /* Status kelulusan */
        .badge-lulus {
            background: #d4edda;
            color: #155724;
        }

        .badge-tolak {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-pending {
            background: #e2e3e5;
            color: #6c757d;
        }

        /* PAJSK */
        .badge-layak {
            background: #d4edda;
            color: #155724;
        }

        .badge-tidak {
            background: #f8d7da;
            color: #721c24;
        }

        .tabs a.aktif {
            background: #0b4da2;
            color: #fff;
            font-weight: 500;
        }

        .tabs a:hover {
            transform: translateY(-2px);
        }

        .btn-sijil {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            background: #eef3ff;
            border-radius: 10px;
            font-size: 18px;
            text-decoration: none;
            color: #0b4da2;
            transition: 0.2s;
            border: 1px solid #dbe4ff;
        }

        .btn-sijil:hover {
            background: #0b4da2;
            color: #fff;
            transform: translateY(-2px);
        }

        .filter-status {
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filter-status label {
            font-size: 14px;
            color: #0b4da2;
            font-weight: 600;
        }

        .filter-status select {
            padding: 10px 14px;
            border-radius: 10px;
            border: 1px solid #dcdde1;
            background: #fff;
            font-size: 14px;
            outline: none;
            cursor: pointer;
            transition: 0.2s;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }

        .filter-status select:hover {
            border-color: #0b4da2;
        }

        .dokumen-group {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            gap: 8px;
            position: relative;
            min-width: 90px;
        }

        .dokumen-group .dropdown-sijil:last-child:nth-child(3),
        .dokumen-group>a:last-child:nth-child(3) {
            grid-column: 1 / span 2;
            justify-self: center;
        }

        .btn-dokumen {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #eef3ff;
            color: #0b4da2;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 16px;
            border: 1px solid #dbe4ff;
            transition: 0.2s;
            margin: auto;
            /* 🔥 penting */
        }

        .btn-dokumen:hover {
            background: #0b4da2;
            color: #fff;
            transform: translateY(-2px);
        }

        .table-text {
            font-size: 15px;
            color: #333;
            font-weight: 400;
        }

        .dropdown-sijil {
            position: relative;
            z-index: 9999;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            bottom: 41px;
            top: auto;
            left: 50%;
            transform: translateX(-50%);
            background: #fff;
            min-width: 140px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.18);
            overflow: hidden;
            z-index: 999999;
            animation: fadeDropdown .5s ease;
        }

        .dropdown-content a {
            display: block;
            padding: 10px 14px;
            color: #333;
            text-decoration: none;
            font-size: 13px;
            transition: 0.2s;
            text-align: left;
            white-space: nowrap;
        }

        .dropdown-content a:hover {
            background: #f1f6ff;
            color: #0b4da2;
        }

        .dropdown-sijil:hover {
            z-index: 999999;
        }

        .dropdown-sijil:hover .dropdown-content {
            display: block;
        }

        .table-scroll {
            overflow-x: auto;
            overflow-y: visible;
            position: relative;
        }

        .btn-dokumen {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #eef3ff;
            color: #0b4da2;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 16px;
            border: 1px solid #dbe4ff;
            transition: 0.2s;
        }

        .btn-dokumen:hover {
            background: #0b4da2;
            color: #fff;
            transform: translateY(-2px);
        }

        /* ===== FILTER BOX ===== */
        .filter-status {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            margin-bottom: 20px;
        }

        /* INPUT SEARCH */
        .filter-status input[type="text"] {
            padding: 10px 14px;
            border-radius: 10px;
            border: 1px solid #dcdde1;
            font-size: 14px;
            outline: none;
            width: 220px;
            transition: 0.2s;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }

        .filter-status input[type="text"]:focus {
            border-color: #0b4da2;
        }

        /* SELECT */
        .filter-status select {
            padding: 10px 14px;
            border-radius: 10px;
            border: 1px solid #dcdde1;
            background: #fff;
            font-size: 14px;
            cursor: pointer;
            transition: 0.2s;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }

        .filter-status select:hover {
            border-color: #0b4da2;
        }

        /* BUTTON CARI */
        .btn-cari {
            background: #0b4da2;
            color: #fff;
            border: none;
            padding: 10px 16px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: 0.2s;
        }

        .btn-cari:hover {
            background: #083a7a;
            transform: translateY(-2px);
        }

        /* RESET BUTTON */
        .btn-reset {
            background: #f1f2f6;
            color: #333;
            padding: 10px 14px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 14px;
            transition: 0.2s;
        }

        .btn-reset:hover {
            background: #dfe4ea;
        }

        @keyframes fadeDropdown {
            from {
                opacity: 0;
                transform: translateX(-50%) translateY(-5px);
            }

            to {
                opacity: 1;
                transform: translateX(-50%) translateY(0);
            }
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
            <li><a href="dashboard_pelajar.php"><i class="fa fa-home"></i><span>Laman Utama</span></a></li>
            <li><a href="kelabunit_pelajar.php"><i class="fa fa-sitemap"></i><span>Kelab Unit</span></a></li>
            <li><a href="aktiviti_pelajar.php"><i class="fa fa-calendar"></i><span>Aktiviti</span></a></li>
            <li><a href="gallery_pelajar.php"><i class="fa fa-image"></i><span>Galeri</span></a></li>
            <li class="aktif"><a href="#"><i class="fa fa-list"></i><span>Penyertaan</span></a></li>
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
            <h1>Penyertaan Program</h1>

            <div class="tabs">
                <a href="?tab=dalam" class="<?= $tab == 'dalam' ? 'aktif' : '' ?>">Aktiviti Dalam</a>
                <a href="?tab=luar" class="<?= $tab == 'luar' ? 'aktif' : '' ?>">Aktiviti Luar</a>
                <a href="permohonan_aktiviti_luar.php" class="kanan">
                    <i class="fa fa-file-text-o"></i> Permohonan Aktiviti Luar
                </a>
            </div>

            <div class="table-box">

                <form method="GET" class="filter-status">

                    <input type="hidden" name="tab" value="<?= $tab ?>">

                    <!-- SEARCH (guna button) -->
                    <input type="text" name="search"
                        placeholder="🔍 Cari aktiviti..."
                        value="<?= htmlspecialchars($search) ?>">

                    <button type="submit" name="cari" class="btn-cari">
                        <i class="fa fa-search"></i> Cari
                    </button>

                    <!-- TAHUN (AUTO) -->
                    <select name="tahun" onchange="this.form.submit()">
                        <option value="">Semua Tahun</option>
                        <?php
                        $tahunList = mysqli_query($sambung, "
            SELECT DISTINCT YEAR(tarikh_aktiviti) AS tahun
            FROM aktiviti
            ORDER BY tahun DESC
        ");

                        while ($t = mysqli_fetch_assoc($tahunList)) { ?>
                            <option value="<?= $t['tahun'] ?>"
                                <?= ($tahun == $t['tahun']) ? 'selected' : '' ?>>
                                <?= $t['tahun'] ?>
                            </option>
                        <?php } ?>
                    </select>

                    <!-- PERINGKAT (AUTO) -->
                    <select name="peringkat" onchange="this.form.submit()">
                        <option value="">Semua Peringkat</option>
                        <option value="sekolah" <?= ($peringkat == 'sekolah') ? 'selected' : '' ?>>Sekolah</option>
                        <option value="daerah" <?= ($peringkat == 'daerah') ? 'selected' : '' ?>>Daerah</option>
                        <option value="negeri" <?= ($peringkat == 'negeri') ? 'selected' : '' ?>>Negeri</option>
                        <option value="kebangsaan" <?= ($peringkat == 'kebangsaan') ? 'selected' : '' ?>>Kebangsaan</option>
                        <option value="antarabangsa" <?= ($peringkat == 'antarabangsa') ? 'selected' : '' ?>>Antarabangsa</option>
                    </select>

                    <?php if ($tab == 'luar') { ?>

                        <!-- STATUS (LUAR SAHAJA) -->
                        <select name="status" onchange="this.form.submit()">
                            <option value="">Semua Status</option>
                            <option value="menunggu" <?= ($status ?? '') == 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                            <option value="lulus" <?= ($status ?? '') == 'lulus' ? 'selected' : '' ?>>Lulus</option>
                            <option value="ditolak" <?= ($status ?? '') == 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                        </select>

                    <?php } ?>

                    <!-- RESET -->
                    <a href="?tab=<?= $tab ?>" class="btn-reset">Reset</a>

                </form>

                <?php
                /* ================== AKTIVITI DALAM ================== */
                if ($tab == 'dalam') {

                    $sql = mysqli_query($sambung, "
                    SELECT 
                        pa.id_pendaftaran,
                        a.nama_aktiviti,
                        a.tarikh_aktiviti,
                        a.masa,
                        a.tempat,
                        a.kategori,
                        a.peringkat,
                        pa.status_akhir,
                        pa.tarikh_kelulusan_akhir
                    FROM pendaftaran_aktiviti pa
                    JOIN aktiviti a ON pa.id_aktiviti = a.id_aktiviti
                    WHERE 
                        pa.id_pengguna = '$id_pengguna'
                        AND pa.status_akhir = 'lulus'
                        AND a.tarikh_aktiviti < CURDATE()
                        AND ('$tahun' = '' OR YEAR(a.tarikh_aktiviti) = '$tahun')
                        AND ('$peringkat' = '' OR a.peringkat = '$peringkat')
                        AND (
                            '$search' = '' 
                            OR a.nama_aktiviti LIKE '%$search%'
                        )
                    ORDER BY a.tarikh_aktiviti DESC
                    ");
                ?>

                    <table>
                        <tr>
                            <th>Aktiviti</th>
                            <th>Tarikh</th>
                            <th>Masa</th>
                            <th>Tempat</th>
                            <th>Kategori</th>
                            <th>Peringkat</th>
                            <th>Pencapaian</th>
                            <th>Sijil</th>
                            <th>Status</th>
                        </tr>

                        <?php if (mysqli_num_rows($sql) > 0) {
                            while ($r = mysqli_fetch_assoc($sql)) {
                                $id_pendaftaran = $r['id_pendaftaran'];

                                $pencapaian = mysqli_query($sambung, "
                                    SELECT p.pencapaian, s.nama_file
                                    FROM pencapaian p
                                    LEFT JOIN pencapaian_sijil s 
                                        ON p.id_pencapaian = s.id_pencapaian
                                    WHERE p.id_pendaftaran = '$id_pendaftaran'
                                "); ?>
                                <tr>
                                    <td>
                                        <div class="aktiviti-title"><?= $r['nama_aktiviti'] ?></div>
                                    </td>

                                    <td><?= date("d/m/Y", strtotime($r['tarikh_aktiviti'])) ?></td>

                                    <td><?= $r['masa'] ?></td>

                                    <td><?= $r['tempat'] ?></td>

                                    <td><?= ucfirst(strtolower($r['kategori'])) ?></td>

                                    <td><?= ucfirst(strtolower($r['peringkat'])) ?></td>

                                    <td>
                                        <?php
                                        $pencapaian = mysqli_query($sambung, "
                                            SELECT p.pencapaian, s.nama_file
                                            FROM pencapaian p
                                            LEFT JOIN pencapaian_sijil s 
                                                ON p.id_pencapaian = s.id_pencapaian
                                            WHERE p.id_pendaftaran = '$id_pendaftaran'
                                        ");

                                        if (mysqli_num_rows($pencapaian) > 0) {
                                            while ($pc = mysqli_fetch_assoc($pencapaian)) {
                                                if (!empty($pc['pencapaian'])) {
                                                    echo "<div class='badge-pencapaian'>🏆 {$pc['pencapaian']}</div>";
                                                }
                                            }
                                        } else {
                                            echo "-";
                                        }
                                        ?>
                                    </td>

                                    <td>
                                        <?php
                                        $pencapaian = mysqli_query($sambung, "
                                            SELECT s.nama_file
                                            FROM pencapaian p
                                            LEFT JOIN pencapaian_sijil s 
                                                ON p.id_pencapaian = s.id_pencapaian
                                            WHERE p.id_pendaftaran = '$id_pendaftaran'
                                        ");

                                        $senarai_sijil = [];

                                        while ($pc = mysqli_fetch_assoc($pencapaian)) {
                                            if (!empty($pc['nama_file'])) {
                                                $senarai_sijil[] = $pc['nama_file'];
                                            }
                                        }

                                        if (count($senarai_sijil) > 0) {
                                        ?>
                                            <div class="dropdown-sijil">

                                                <button class="btn-dokumen" type="button" title="Sijil">
                                                    <i class="fa-solid fa-award"></i>
                                                </button>

                                                <div class="dropdown-content">

                                                    <?php
                                                    $bil = 1;
                                                    foreach ($senarai_sijil as $sijil) {
                                                        echo "
                                                            <a href='../sijil_luar/$sijil' target='_blank'>
                                                                Sijil $bil
                                                            </a>
                                                        ";
                                                        $bil++;
                                                    }
                                                    ?>

                                                </div>

                                            </div>
                                        <?php
                                        } else {
                                            echo "-";
                                        }
                                        ?>
                                    </td>

                                    <td>
                                        <span class="status selesai">
                                            Selesai
                                        </span><br>
                                        <small>
                                            <?= $r['tarikh_kelulusan_akhir'] ?
                                                date("d/m/Y", strtotime($r['tarikh_kelulusan_akhir']))
                                                : '-' ?>
                                        </small>
                                    </td>
                                </tr>
                            <?php }
                        } else { ?>
                            <tr>
                                <td colspan="7" align="center">Tiada rekod aktiviti</td>
                            </tr>
                        <?php } ?>
                    </table>

                <?php
                    /* ================== AKTIVITI LUAR ================== */
                } else {

                    $query = "
                    SELECT 
                        id_aktiviti_luar,
                        nama_aktiviti_luar,
                        kategori,
                        peringkat,
                        pencapaian,
                        penganjur,
                        tarikh_aktiviti,
                        sijil,
                        poster,
                        surat_bskk,
                        status_kelulusan,
                        status_pajsk,
                        catatan_guru
                    FROM aktiviti_luar
                    WHERE id_pelajar = '$id_pelajar'
                    ";

                    if (!empty($status)) {
                        $query .= " AND status_kelulusan = '$status'";
                    }

                    if (!empty($tahun)) {
                        $query .= " AND YEAR(tarikh_aktiviti) = '$tahun'";
                    }

                    if (!empty($peringkat)) {
                        $query .= " AND peringkat = '$peringkat'";
                    }

                    if (!empty($search)) {
                        $query .= " AND nama_aktiviti_luar LIKE '%$search%'";
                    }

                    $query .= " ORDER BY tarikh_aktiviti DESC";

                    $sql = mysqli_query($sambung, $query);
                ?>



                    <div class="table-scroll">

                        <table class="table-luar">
                            <tr>
                                <th>Aktiviti</th>
                                <th>Penganjur</th>
                                <th>Tarikh Aktiviti</th>
                                <th>Kategori</th>
                                <th>Peringkat</th>
                                <th>Pencapaian</th>
                                <th>Dokumen Sokongan</th>
                                <th>Status</th>
                                <th>PAJSK</th>
                                <th>Catatan Guru</th>
                                <th>Tindakan</th>
                            </tr>

                            <?php if (mysqli_num_rows($sql) > 0) {
                                while ($r = mysqli_fetch_assoc($sql)) { ?>

                                    <tr>

                                        <!-- Aktiviti -->
                                        <td>
                                            <div class="aktiviti-title">
                                                <?= $r['nama_aktiviti_luar'] ?>
                                            </div>
                                        </td>

                                        <!-- Penganjur -->
                                        <td>
                                            <?= $r['penganjur'] ?>
                                        </td>

                                        <!-- Tarikh -->
                                        <td>
                                            <?= date("d/m/Y", strtotime($r['tarikh_aktiviti'])) ?>
                                        </td>

                                        <!-- Kategori -->
                                        <td><?= !empty($r['kategori']) ? ucfirst($r['kategori']) : '-' ?></td>

                                        <!-- Peringkat -->
                                        <td>
                                            <?= $r['peringkat'] ?: '-' ?>
                                        </td>

                                        <!-- Pencapaian -->
                                        <td>
                                            <?php
                                            if (!empty($r['pencapaian'])) {
                                                echo "<div class='badge-pencapaian'>
                                                🏆 {$r['pencapaian']}
                                            </div>";
                                            } else {
                                                echo "-";
                                            }
                                            ?>
                                        </td>

                                        <!-- DOKUMEN SOKONGAN -->
                                        <td>

                                            <div class="dokumen-group">

                                                <?php
                                                $adaDokumen = false;

                                                /* ================= POSTER ================= */
                                                if (!empty($r['poster'])) {

                                                    $adaDokumen = true;

                                                    echo "
                                                    <a class='btn-dokumen'
                                                        href='../poster/{$r['poster']}'
                                                        target='_blank'
                                                        title='Poster'
                                                        data-tooltip='Poster'>

                                                        <i class='fa-solid fa-image'></i>
                                                    </a>
                                                    ";
                                                }

                                                /* ================= BSKK ================= */
                                                if (!empty($r['surat_bskk'])) {

                                                    $adaDokumen = true;

                                                    echo "
                                                    <a class='btn-dokumen'
                                                        href='../bskk/{$r['surat_bskk']}'
                                                        target='_blank'
                                                        title='Surat BSKK'
                                                        data-tooltip='Surat BSKK'>

                                                        <i class='fa-solid fa-file-lines'></i>
                                                    </a>
                                                    ";
                                                }

                                                /* ================= SIJIL MULTIPLE ================= */
                                                if (!empty($r['sijil'])) {

                                                    $adaDokumen = true;

                                                    $senarai_sijil = explode(",", $r['sijil']);
                                                ?>

                                                    <div class="dropdown-sijil">

                                                        <button class="btn-dokumen" type="button" title="Sijil" data-tooltip="Sijil">
                                                            <i class="fa-solid fa-award"></i>
                                                        </button>

                                                        <div class="dropdown-content">

                                                            <?php
                                                            $bil = 1;

                                                            foreach ($senarai_sijil as $sijil) {

                                                                $sijil = trim($sijil);

                                                                if (!empty($sijil)) {

                                                                    echo "
                                                                    <a href='../sijil_luar/$sijil' target='_blank'>
                                                                        Sijil $bil
                                                                    </a>
                                                                    ";

                                                                    $bil++;
                                                                }
                                                            }
                                                            ?>

                                                        </div>

                                                    </div>

                                                <?php
                                                }

                                                if (!$adaDokumen) {
                                                    echo "<span style='color:#999;'>-</span>";
                                                }
                                                ?>

                                            </div>

                                        </td>

                                        <!-- Status -->
                                        <td>
                                            <?php
                                            $status = strtolower($r['status_kelulusan']);

                                            if ($status == 'lulus') {
                                                echo "<span class='badge badge-lulus'>Lulus</span>";
                                            } elseif ($status == 'ditolak') {
                                                echo "<span class='badge badge-tolak'>Ditolak</span>";
                                            } else {
                                                echo "<span class='badge badge-pending'>Menunggu</span>";
                                            }
                                            ?>
                                        </td>

                                        <!-- PAJSK -->
                                        <td>

                                            <?php
                                            $p = strtolower($r['status_pajsk'] ?? '');

                                            if ($p == 'layak') {
                                                echo "<span class='badge badge-layak'>Layak</span>";
                                            } elseif ($p == 'tidak_layak') {
                                                echo "<span class='badge badge-tidak'>Tidak Layak</span>";
                                            } else {
                                                echo "<span class='badge badge-pending'>Belum Disemak</span>";
                                            }
                                            ?>

                                        </td>

                                        <!-- Catatan -->
                                        <td>
                                            <span class="table-text">
                                                <?= !empty($r['catatan_guru'])
                                                    ? $r['catatan_guru']
                                                    : '-' ?>
                                            </span>
                                        </td>

                                        <td>
                                            <div class="action-buttons">
                                                <?php if ($status == 'menunggu') { ?>
                                                    <a href="kemaskini_aktiviti_luar.php?id=<?= $r['id_aktiviti_luar'] ?>" class="action-btn edit" data-tooltip="Kemaskini" title="Kemaskini" aria-label="Kemaskini">
                                                        <i class="fa fa-pencil"></i>
                                                    </a>
                                                    <a href="padam_aktiviti_luar.php?id=<?= $r['id_aktiviti_luar'] ?>" class="action-btn delete" data-tooltip="Padam" title="Padam" aria-label="Padam" onclick="return confirm('Padam rekod aktiviti ini?');">
                                                        <i class="fa fa-trash"></i>
                                                    </a>
                                                <?php } else { ?>
                                                    <span class="action-btn disabled" data-tooltip="Tindakan hanya tersedia apabila status Menunggu" title="Tindakan tidak tersedia">
                                                        <i class="fa fa-pencil"></i>
                                                    </span>
                                                    <span class="action-btn disabled" data-tooltip="Tindakan hanya tersedia apabila status Menunggu" title="Tindakan tidak tersedia">
                                                        <i class="fa fa-trash"></i>
                                                    </span>
                                                <?php } ?>
                                            </div>
                                        </td>

                                    </tr>

                                <?php }
                            } else { ?>

                                <tr>
                                    <td colspan="11" align="center"><br>
                                        Tiada rekod aktiviti luar
                                    </td>
                                </tr>

                            <?php } ?>

                        </table>
                    </div>

                <?php } ?>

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