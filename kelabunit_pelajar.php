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

$id_pelajar = $dataPelajar['id_pelajar'];
$nama_penuh = $dataPelajar['nama_penuh'];
$peranan = strtoupper($dataPelajar['peranan']);

function ambil_nama_depan($nama)
{
    $nama = preg_split('/\s+/', trim($nama));
    return $nama[0] . (isset($nama[1]) ? ' ' . $nama[1] : '');
}

$nama_pendek = ambil_nama_depan($nama_penuh);

/* ================== SESI & UNIT DIPILIH ================== */
$id_sesi = $_GET['id_sesi'] ?? '';
$id_unit = $_GET['id_unit'] ?? '';

/* ================== DROPDOWN SESI ================== */
$senaraiSesi = mysqli_query($sambung, "
    SELECT id_sesi, nama_sesi
    FROM sesi
    WHERE status = 'aktif'
    ORDER BY id_sesi DESC
");

/* ================== DROPDOWN UNIT (UNIT PELAJAR JOIN) ================== */
$senaraiUnit = mysqli_query($sambung, "
    SELECT uk.id_unit, uk.nama_unit
    FROM koku_pelajar kp
    JOIN unit_koku uk ON kp.id_unit = uk.id_unit
    WHERE kp.id_pelajar = '$id_pelajar'
      AND kp.status_keahlian = 'aktif'
      AND kp.id_sesi = '$id_sesi'
    ORDER BY uk.nama_unit
");

/* ================== LOGIK KEHADIRAN UNIT ================== */
$hadir = $jumlah = $peratus = 0;
$status = '-';
$jumlah_wajib = 12;

if ($id_unit != '') {

    // Jumlah perjumpaan yang telah direkod
    $qJumlah = mysqli_query($sambung, "
        SELECT COUNT(*) AS jumlah
        FROM kehadiran_koku
        WHERE id_pelajar = '$id_pelajar'
          AND id_unit = '$id_unit'
    ");

    // Jumlah hadir
    $qHadir = mysqli_query($sambung, "
        SELECT COUNT(*) AS hadir
        FROM kehadiran_koku
        WHERE id_pelajar = '$id_pelajar'
          AND id_unit = '$id_unit'
          AND status_kehadiran = 'hadir'
    ");

    $jumlah = mysqli_fetch_assoc($qJumlah)['jumlah'];
    $hadir  = mysqli_fetch_assoc($qHadir)['hadir'];

    // Peratus ikut 12 perjumpaan
    $peratus = round(($hadir / $jumlah_wajib) * 100);

    // Status
    if ($jumlah < $jumlah_wajib) {
        $status = "Dalam Proses";
    } else {
        if ($peratus >= 80) {
            $status = "Cemerlang";
        } elseif ($peratus >= 60) {
            $status = "Memuaskan";
        } else {
            $status = "Perlu Baiki";
        }
    }
}

$guru_penasihat = $guru_biasa = '-';
$contact_penasihat = $contact_biasa = '-';

$qGuru = mysqli_query($sambung, "
    SELECT 
        u.nama_penuh,
        g.no_tel,
        guk.peranan
    FROM guru_unit_koku guk
    JOIN guru g ON guk.id_guru = g.id_guru
    JOIN pengguna u ON g.id_pengguna = u.id_pengguna
    WHERE guk.id_unit = '$id_unit'
");

while ($g = mysqli_fetch_assoc($qGuru)) {

    if ($g['peranan'] == 'penasihat') {
        $guru_penasihat = $g['nama_penuh'];
        $contact_penasihat = $g['no_tel'];
    }

    if ($g['peranan'] == 'guru_biasa') {
        $guru_biasa = $g['nama_penuh'];
        $contact_biasa = $g['no_tel'];
    }
}

?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Kelab Unit Saya | MyKoku</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="includes/notif-style.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Poppins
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

        .main {
            padding: 25px
        }

        select {
            padding: 10px;
            width: 300px;
            border-radius: 8px
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-top: 25px
        }

        .card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(6px);
            padding: 22px;
            border-radius: 18px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.06);
            transition: all 0.25s ease;
        }

        .card:hover {
            transform: translateY(-6px);
            box-shadow: 0 18px 35px rgba(0, 0, 0, 0.1);
        }

        .card i {
            font-size: 26px;
            padding: 16px;
            border-radius: 50%;
            color: #fff;
        }

        .card.hadir i {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
        }

        .card.peratus i {
            background: linear-gradient(135deg, #f39c12, #e67e22);
        }

        .card.status i {
            background: linear-gradient(135deg, #3498db, #1c6ed5);
        }

        .card h3 {
            font-size: 14px;
            color: #777
        }

        .card p {
            font-size: 22px;
            font-weight: 600
        }

        /* ===== GURU UNIT STYLE BARU ===== */
        .guru-section {
            margin-top: 30px;
        }

        .guru-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 15px;
        }

        .guru-card {
            background: linear-gradient(135deg, #ffffff, #f8faff);
            border-radius: 18px;
            padding: 20px;
            display: flex;
            gap: 18px;
            align-items: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.06);
            transition: 0.25s;
        }

        .guru-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }

        .guru-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0b4da2, #1c6ed5);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            line-height: 1;
        }

        .guru-icon i {
            display: block;
            line-height: 1;
        }

        .guru-info h4 {
            margin: 0;
            font-size: 15px;
            color: #333;
        }

        .guru-info span {
            font-size: 13px;
            color: #666;
        }

        .guru-info small {
            display: block;
            margin-top: 5px;
            font-size: 13px;
            color: #1c6ed5;
        }

        .page-title {
            margin-bottom: 20px;
        }

        .page-title h2 {
            font-size: 26px;
            font-weight: 600;
        }

        .page-title p {
            margin-top: 6px;
            font-size: 14px;
            color: #777;
        }

        select {
            padding: 12px 16px;
            border-radius: 12px;
            border: 1px solid #ddd;
            background: #f9fbff;
            font-size: 14px;
        }

        .filter-card {
            background: #ffffff;
            padding: 18px;
            border-radius: 14px;
            width: fit-content;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .actions {
            margin-top: 18px;
        }

        .btn-export {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: #c0392b;
            color: #fff;
            padding: 12px 18px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            box-shadow: 0 10px 20px rgba(192, 57, 43, 0.18);
            transition: transform 0.2s ease, background 0.2s ease;
        }

        .btn-export:hover {
            background: #992d22;
            transform: translateY(-1px);
        }

        .card {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .card i {
            font-size: 28px;
            border-radius: 50%;
            color: #fff;
        }

        .card.hadir i {
            background: #2ecc71;
        }

        .card.peratus i {
            background: #f39c12;
        }

        .card.status i {
            background: #3498db;
        }

        .card.status p {
            font-size: 15px;
            margin-top: 7px;
        }

        .badge {
            padding: 8px 16px;
            border-radius: 999px;
            font-size: 1px;
            font-weight: 600;
        }

        .badge.cemerlang {
            background: linear-gradient(135deg, #eafaf1, #d4f5e2);
            color: #1e8449;
        }

        .badge.memuaskan {
            background: linear-gradient(135deg, #fff4e6, #ffe0b2);
            color: #b9770e;
        }

        .badge.perlu-baiki {
            background: linear-gradient(135deg, #fdecea, #f9c5c0);
            color: #922b21;
        }

        .badge.dalam-proses {
            background: linear-gradient(135deg, #eef3fb, #d6e4ff);
            color: #1c6ed5;
        }

        /* ================= EMPTY STATE ================= */

        .empty-state {
            background: #fff;
            border-radius: 24px;
            padding: 60px 30px;
            text-align: center;
            box-shadow: 0 8px 25px rgba(0, 0, 0, .05);
            margin-top: 20px;
        }

        .empty-icon {
            width: 90px;
            height: 90px;
            margin: auto;
            border-radius: 50%;
            background: linear-gradient(135deg, #1c6ed5, #74b3ff);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 40px;
            margin-bottom: 20px;
        }

        .empty-state h2 {
            color: #222;
            margin-bottom: 10px;
        }

        .empty-state p {
            color: #777;
            max-width: 500px;
            margin: auto;
            line-height: 1.7;
        }

        /* ================= FORM UNIT ================= */

        .form-unit {
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .form-unit select {
            padding: 8px 12px;
            border-radius: 10px;
            border: 1px solid #ccc;
            background: #fff;
            cursor: pointer;
            transition: .3s;
            width: 200px;
        }

        .form-unit select:hover {
            border-color: #1c6ed5;
        }

        .main {
            padding: 25px
        }

        .main h1 {
            margin-bottom: 20px;
            color: #333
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
            <li class="aktif"><a href="#"><i class="fa fa-sitemap"></i><span>Kelab Unit</span></a></li>
            <li><a href="aktiviti_pelajar.php"><i class="fa fa-calendar"></i><span>Aktiviti</span></a></li>
            <li><a href="gallery_pelajar.php"><i class="fa fa-image"></i><span>Galeri</span></a></li>
            <li><a href="penyertaan_pelajar.php"><i class="fa fa-list"></i><span>Penyertaan</span></a></li>
            <li><a href="pengumuman_pelajar.php"><i class="fa fa-bullhorn"></i><span>Pengumuman</span></a></li>
            <li><a href="profil_pelajar.php"><i class="fa fa-user-circle"></i><span>Profil</span></span></a></li>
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

        <div class="main">
            <div class="page-title">
                <h1>Kelab & Unit Saya</h1>
            </div>

            <!-- PILIH UNIT -->
            <form class="form-unit" method="GET">

                <!-- DROPDOWN SESI -->
                <select name="id_sesi" onchange="this.form.submit()" required>
                    <option value="" disabled <?= ($id_sesi == '') ? 'selected' : '' ?>>
                        Pilih Sesi
                    </option>

                    <?php while ($s = mysqli_fetch_assoc($senaraiSesi)) { ?>
                        <option value="<?= $s['id_sesi'] ?>"
                            <?= ($id_sesi == $s['id_sesi']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['nama_sesi']) ?>
                        </option>
                    <?php } ?>
                </select>

                <!-- DROPDOWN UNIT (ikut sesi) -->
                <select name="id_unit" onchange="this.form.submit()" <?= ($id_sesi == '') ? 'disabled' : '' ?>>
                    <option value="" disabled selected>Pilih Unit</option>

                    <?php while ($u = mysqli_fetch_assoc($senaraiUnit)) { ?>

                        <option
                            value="<?= $u['id_unit'] ?>"
                            <?= ($id_unit == $u['id_unit']) ? 'selected' : '' ?>>

                            <?= htmlspecialchars($u['nama_unit']) ?>

                        </option>

                    <?php } ?>

                </select>

            </form>

            <?php if ($id_unit != '') { ?>

                <!-- RINGKASAN -->
                <div class="actions">
                    <a class="btn-export" href="generate_pdf_kehadiran_pelajar.php?id_sesi=<?= urlencode($id_sesi) ?>&id_unit=<?= urlencode($id_unit) ?>" target="_blank">
                        <i class="fa fa-file"></i> Eksport PDF Kehadiran
                    </a>
                </div>

                <div class="cards">
                    <div class="card hadir">
                        <i class="fa fa-check-circle"></i>
                        <div>
                            <h3>Kehadiran</h3>
                            <p><?= $hadir ?> / 12</p>
                        </div>
                    </div>

                    <div class="card peratus">
                        <i class="fa fa-percent"></i>
                        <div>
                            <h3>Peratus Kehadiran</h3>
                            <p><?= $peratus ?>%</p>
                        </div>
                    </div>

                    <div class="card status">
                        <i class="fa fa-flag"></i>
                        <div>
                            <h3>Status Kehadiran</h3>
                            <p class="badge <?= strtolower(str_replace(' ', '-', $status)) ?>">
                                <?= $status ?>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="guru-section">
                    <h3>Maklumat Guru Unit</h3>

                    <div class="guru-grid">

                        <!-- Guru Penasihat -->
                        <div class="guru-card">
                            <div class="guru-icon">
                                <i class="fa fa-heart"></i>
                            </div>
                            <div class="guru-info">
                                <h4><?= $guru_penasihat ?></h4>
                                <span>Guru Penasihat</span>
                                <small><i class="fa fa-phone"></i> <?= $contact_penasihat ?></small>
                            </div>
                        </div>

                        <!-- Guru Biasa -->
                        <div class="guru-card">
                            <div class="guru-icon">
                                <i class="fa fa-heart-o"></i>
                            </div>
                            <div class="guru-info">
                                <h4><?= $guru_biasa ?></h4>
                                <span>Guru Biasa</span>
                                <small><i class="fa fa-phone"></i> <?= $contact_biasa ?></small>
                            </div>
                        </div>

                    </div>
                </div>
            <?php } else { ?>

                <div class="empty-state">

                    <div class="empty-icon">
                        <i class="fa fa-sitemap"></i>
                    </div>

                    <h2>Pilih Unit Kokurikulum</h2>

                    <p>
                        Sila pilih unit kokurikulum terlebih dahulu
                        untuk melihat maklumat kehadiran dan guru unit.
                    </p>

                </div>

            <?php } ?>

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