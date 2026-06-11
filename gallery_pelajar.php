<?php
session_start();

if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'pelajar') {
    header("Location: pelajar_login.php");
    exit();
}

/* ================== SAMBUNG DATABASE ================== */
require '../db.php';

$id_pengguna = $_SESSION['id_pengguna'];

/* ================= DATA PELAJAR ================= */
$dataPelajar = mysqli_fetch_assoc(mysqli_query($sambung, "
    SELECT p.id_pelajar, u.nama_penuh, u.peranan
    FROM pelajar p
    JOIN pengguna u ON p.id_pengguna = u.id_pengguna
    WHERE p.id_pengguna='$id_pengguna'
"));

$id_pelajar = $dataPelajar['id_pelajar'];
$nama_penuh = $dataPelajar['nama_penuh'];
$peranan = strtoupper($dataPelajar['peranan']);

function namaPendek($nama)
{
    $kata = preg_split('/\s+/', trim($nama));
    return $kata[0] . (isset($kata[1]) ? ' ' . $kata[1] : '');
}

$nama_pendek = namaPendek($nama_penuh);

/* ================= UNIT PELAJAR ================= */
$unit_pelajar = [];

$qUnit = mysqli_query($sambung, "
    SELECT uk.id_unit, uk.nama_unit
    FROM koku_pelajar kp
    JOIN unit_koku uk ON kp.id_unit = uk.id_unit
    WHERE kp.id_pelajar = '$id_pelajar'
      AND kp.status_keahlian = 'Aktif'
    ORDER BY uk.nama_unit
");

while ($u = mysqli_fetch_assoc($qUnit)) {
    $unit_pelajar[$u['id_unit']] = $u['nama_unit'];
}

/* ================= FILTER ================= */
$jenis = $_GET['jenis'] ?? 'MINGGUAN';
$id_unit = $_GET['unit'] ?? '';
$bulan = $_GET['bulan'] ?? '';

if ($jenis == 'MINGGUAN') {

    // Aktiviti mingguan → unit yang pelajar ahli sahaja
    $where = "
        a.jenis='MINGGUAN'
        AND EXISTS (
            SELECT 1
            FROM koku_pelajar kp
            WHERE kp.id_pelajar = '$id_pelajar'
            AND kp.id_unit = a.id_unit
            AND kp.status_keahlian = 'aktif'
        )
    ";

} else {

    // Program → program yang pelajar join sahaja
    $where = "
        a.jenis='EVENT'
        AND EXISTS (
            SELECT 1
            FROM pendaftaran_aktiviti pa
            WHERE pa.id_aktiviti = a.id_aktiviti
            AND pa.id_pengguna = '$id_pengguna'
            AND pa.status_akhir = 'lulus'
        )
    ";
}

/* FILTER UNIT */
if ($id_unit != '') {
    $where .= " AND a.id_unit='$id_unit'";
}

/* FILTER BULAN */
if ($bulan != '') {

    $pecah = explode('-', $bulan);

    if (count($pecah) == 2) {

        $tahun = $pecah[0];
        $bulan_no = $pecah[1];

        $where .= "
            AND YEAR(a.tarikh_aktiviti) = '$tahun'
            AND MONTH(a.tarikh_aktiviti) = '$bulan_no'
        ";
    }
}

/* ================= QUERY GALLERY ================= */
$gallery = mysqli_query($sambung, "
SELECT
    a.id_aktiviti,
    a.nama_aktiviti,
    a.tarikh_aktiviti,
    a.tempat,
    a.jenis,
    uk.nama_unit,

    (
        SELECT COUNT(*)
        FROM gambar_aktiviti gg
        WHERE gg.id_aktiviti = a.id_aktiviti
    ) AS jumlah_gambar,

    (
        SELECT path_gambar
        FROM gambar_aktiviti gg
        WHERE gg.id_aktiviti = a.id_aktiviti
        ORDER BY gg.id_gambar DESC
        LIMIT 1
    ) AS cover_gambar

FROM aktiviti a
LEFT JOIN unit_koku uk
    ON a.id_unit = uk.id_unit

WHERE $where

ORDER BY a.tarikh_aktiviti DESC
");
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Gallery Pelajar | MyKoku</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="includes/notif-style.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Poppins;
        }

        body {
            display: flex;
            background: #e6e6e6;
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
        }

        .menu-sisi.tutup {
            width: 70px;
            margin-left: 70px;
        }

        .menu-sisi.tutup span,
        .menu-sisi.tutup h2 {
            display: none;
        }

        .logo {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            margin-bottom: 35px;
            gap: 10px;
        }

        .logo img {
            width: 55px;
        }

        .logo h2 {
            color: #fff;
        }

        .menu-sisi ul {
            list-style: none;
        }

        .menu-sisi li {
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 5px;
        }

        .menu-sisi li:hover,
        .menu-sisi .aktif {
            background: #fff;
            color: #0b4da2;
        }

        .menu-sisi a {
            color: inherit;
            text-decoration: none;
            display: block;
        }

        .menu-sisi li i {
            margin-right: 10px;
        }

        .menu-sisi.tutup ul li a {
            display: flex;
            justify-content: center;
        }

        .menu-sisi.tutup ul li i {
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
        }

        .isi {
            padding: 25px;
        }

        .page-title h1 {
            color: #333;
            margin-bottom: 5px;
        }

        .page-title p {
            color: #777;
            margin-bottom: 20px;
        }

        /* TAB */

        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .tabs a {
            padding: 10px 18px;
            border-radius: 10px;
            text-decoration: none;
            background: #fff;
            color: #333;
            font-weight: 500;
            transition: .2s;
        }

        .tabs a.active {
            background: #1c6ed5;
            color: #fff;
        }

        .tab-btn {
            padding: 12px 18px;
            border-radius: 12px;
            background: #fff;
            text-decoration: none;
            color: #333;
            font-weight: 500;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .tab-btn.active {
            background: #1c6ed5;
            color: #fff;
        }

        .gallery-item:hover {
            transform: translateY(-4px);
        }

        .gallery-item img {
            width: 100%;
            height: 240px;
            object-fit: cover;
            display: block;
        }

        /* FILTER */

        .form-filter {
            display: inline-flex;
            gap: 12px;
            flex-wrap: wrap;
            background: #fff;
            padding: 15px 18px;
            border-radius: 16px;
            margin-bottom: 25px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .logo h2 {
            font-size: 20px;
            color: #fff;
        }

        .form-filter select,
        .form-filter input {
            padding: 10px 14px;
            border-radius: 10px;
            border: 1px solid #ccc;
        }

        .album-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .album-card {
            background: #fff;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(0, 0, 0, .06);
            transition: .25s ease;
            text-decoration: none;
            color: inherit;
        }

        .album-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 14px 30px rgba(0, 0, 0, .10);
        }

        .album-image {
            width: 100%;
            height: 220px;
            overflow: hidden;
            position: relative;
        }

        .album-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .total-gambar {
            position: absolute;
            bottom: 12px;
            right: 12px;
            background: rgba(0, 0, 0, .7);
            color: #fff;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }

        .album-content {
            padding: 18px;
        }

        .album-content h3 {
            font-size: 17px;
            margin-bottom: 10px;
            color: #222;
        }

        .album-meta {
            display: flex;
            flex-direction: column;
            gap: 6px;
            font-size: 13px;
            color: #666;
        }

        /* GRID */

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }

        .gallery-card {
            background: #fff;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.06);
            transition: .25s;
        }

        .gallery-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 18px 30px rgba(0, 0, 0, 0.1);
        }

        .gallery-cover {
            position: relative;
        }

        .gallery-cover img {
            width: 100%;
            height: 220px;
            object-fit: cover;
            display: block;
        }

        .overlay {
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0.35);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: .3s;
            font-weight: 600;
        }

        .gallery-card:hover .overlay {
            opacity: 1;
        }

        .gallery-info {
            padding: 18px;
        }

        .gallery-info h3 {
            font-size: 17px;
            margin-bottom: 8px;
            color: #222;
        }

        .gallery-info small {
            color: #777;
            display: block;
            margin-bottom: 10px;
        }

        .badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 999px;
            background: #e8f1ff;
            color: #1c6ed5;
            font-size: 12px;
            font-weight: 600;
        }

        .empty-state {
            background: #fff;
            border-radius: 24px;
            padding: 60px 30px;
            text-align: center;
            box-shadow: 0 8px 25px rgba(0, 0, 0, .05);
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

        .gallery-cover img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: #f1f1f1;
            display: block;
        }

        .no-image {
            width: 100%;
            height: 200px;
            background: #f3f3f3;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            color: #777;
            gap: 8px;
            font-size: 14px;
        }

        .no-image i {
            font-size: 40px;
            color: #aaa;
        }

        .form-filter {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            background: #fff;
            padding: 15px 18px;
            border-radius: 16px;
            margin-bottom: 25px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            align-items: flex-end;
        }

        .filter-box {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 200px;
        }

        .filter-label {
            font-size: 12px;
            color: #666;
            font-weight: 500;
        }

        .filter-box select,
        .filter-box input {
            padding: 10px 14px;
            border-radius: 10px;
            border: 1px solid #ccc;
            outline: none;
            background: #fff;
        }
    </style>
</head>

<body>

    <div class="menu-sisi" id="menu">

        <div class="logo">
            <img src="logo.png">
            <h2>MyKoku</h2>
        </div>

        <ul>
            <li><a href="dashboard_pelajar.php"><i class="fa fa-home"></i><span>Laman Utama</span></a></li>
            <li><a href="kelabunit_pelajar.php"><i class="fa fa-sitemap"></i><span>Kelab Unit</span></a></li>
            <li><a href="aktiviti_pelajar.php"><i class="fa fa-calendar"></i><span>Aktiviti</span></a></li>
            <li class="aktif"><a href=""><i class="fa fa-image"></i><span>Galeri</span></a></li>
            <li><a href="penyertaan_pelajar.php"><i class="fa fa-list"></i><span>Penyertaan</span></a></li>
            <li><a href="pengumuman_pelajar.php"><i class="fa fa-bullhorn"></i><span>Pengumuman</span></a></li>
            <li><a href="profil_pelajar.php"><i class="fa fa-user-circle"></i><span>Profil</span></a></li>
        </ul>

    </div>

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

            <div class="page-title">
                <h1>Galeri Aktiviti & Program</h1>
                <p>Koleksi gambar aktiviti kokurikulum pelajar</p>
            </div>

            <!-- TAB -->
            <div class="tabs">

                <a
                    class="tab-btn <?= ($jenis == 'MINGGUAN') ? 'active' : '' ?>"
                    href="?jenis=MINGGUAN">

                    Aktiviti Mingguan

                </a>

                <a
                    class="tab-btn <?= ($jenis == 'EVENT') ? 'active' : '' ?>"
                    href="?jenis=EVENT">

                    Program

                </a>

            </div>

            <!-- FILTER -->
            <form method="GET" class="form-filter">

                <input type="hidden" name="jenis" value="<?= $jenis ?>">

                <!-- UNIT -->
                <div class="filter-box">
                    <small class="filter-label">Pilih unit</small>
                    <select name="unit" onchange="this.form.submit()">
                        <option value="">Semua Unit</option>

                        <?php foreach ($unit_pelajar as $uid => $nama_unit): ?>
                            <option value="<?= $uid ?>" <?= ($uid == $id_unit) ? 'selected' : '' ?>>
                                <?= $nama_unit ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <!-- BULAN -->
                <div class="filter-box">
                    <small class="filter-label">Pilih bulan</small>
                    <input
                        type="month"
                        name="bulan"
                        value="<?= $bulan ?>"
                        onchange="this.form.submit()">
                </div>

            </form>

            <!-- GALLERY -->

            <?php if (mysqli_num_rows($gallery) > 0): ?>

                <div class="gallery-grid">

                    <?php while ($g = mysqli_fetch_assoc($gallery)): ?>

                        <a href="detail_gallery.php?id=<?= $g['id_aktiviti'] ?>"
                            style="text-decoration:none; color:inherit;">

                            <div class="gallery-card">

                                <div class="gallery-cover">

                                    <?php if (!empty($g['cover_gambar']) && $g['jumlah_gambar'] > 0): ?>

                                        <img src="../<?= htmlspecialchars($g['cover_gambar']) ?>"
                                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">

                                    <?php else: ?>

                                        <div class="no-image">
                                            <i class="fa fa-image"></i>
                                        </div>

                                    <?php endif; ?>

                                    <div class="overlay">
                                        <i class="fa fa-image"></i>&nbsp;
                                        <?= $g['jumlah_gambar'] ?> gambar
                                    </div>

                                </div>

                                <div class="gallery-info">

                                    <h3><?= htmlspecialchars($g['nama_aktiviti']) ?></h3>

                                    <small>
                                        <?= date('d M Y', strtotime($g['tarikh_aktiviti'])) ?>
                                    </small>

                                    <span class="badge">
                                        <?= htmlspecialchars($g['nama_unit']) ?>
                                    </span>

                                </div>

                            </div>

                        </a>

                    <?php endwhile; ?>

                </div>

            <?php else: ?>

                <div class="empty-state">

                    <div class="empty-icon">
                        <i class="fa fa-image"></i>
                    </div>

                    <h2>Tiada Gambar Aktiviti</h2>

                    <p>
                        Belum ada gambar dimuat naik untuk aktiviti dalam unit ini.
                    </p>

                </div>

            <?php endif; ?>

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