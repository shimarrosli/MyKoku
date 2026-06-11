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
    $kata = preg_split('/\s+/', trim($nama));
    return $kata[0] . (isset($kata[1]) ? ' ' . $kata[1] : '');
}
$nama_pendek = ambil_nama_depan($nama_penuh);

/* ================== WHERE CLAUSE ================== */
$where = "
    p.status='lulus'
    AND p.tarikh_tamat >= CURDATE()
";

/* ================== PAGINATION ================== */
$limit = 5;
$page = $_GET['page'] ?? 1;
$mula = ($page - 1) * $limit;

$pengumuman = mysqli_query($sambung, "
    SELECT p.*, u.nama_penuh
    FROM pengumuman p
    JOIN pengguna u ON p.dicipta_oleh = u.id_pengguna
    WHERE $where
    ORDER BY p.tarikh_dicipta DESC
    LIMIT $mula, $limit
");

/* ================== TOTAL PAGE ================== */
$kira = mysqli_query($sambung, "SELECT COUNT(*) AS total FROM pengumuman p WHERE $where");
$total = mysqli_fetch_assoc($kira)['total'];
$total_page = ceil($total / $limit);
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Pengumuman Pelajar | MyKoku</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="includes/notif-style.css">

    <style>
        /* ===== BASE ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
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
            transition: 0.3s;
        }

        .menu-sisi.tutup {
            width: 70px;
            margin-left: 70px;
        }

        .menu-sisi.tutup span,
        .menu-sisi.tutup h2 {
            display: none;
        }

        /* CENTER ICON */
        .menu-sisi.tutup ul li a {
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .menu-sisi.tutup ul li i {
            margin-right: 0;
            font-size: 20px;
        }

        .menu-sisi.tutup .logo {
            justify-content: center;
        }

        /* ===== EMPTY STATE ===== */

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
            font-size: 20px;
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

        .header {
            background: #1c6ed5;
            color: #fff;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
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

        .header button:hover {
            background: #d63031;
        }

        .isi {
            padding: 25px;
        }

        .isi h1 {
            margin-bottom: 20px;
            color: #333;
        }

        .form-filter {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            align-items: center;
        }

        .form-filter select {
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid #ccc;
        }

        /* ===== CARD PENGUMUMAN ===== */
        .card {
            background: #fff;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 18px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06);
            position: relative;
            transition: 0.25s ease;
        }

        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.08);
        }

        .card h4 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 6px;
            color: #1c2b4a;
        }

        .card p {
            margin-top: 14px;
            font-size: 14.5px;
            line-height: 1.7;
            color: #444;
        }

        .card small {
            color: #7a7a7a;
            font-size: 13px;
        }

        .badge {
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .badge.semua {
            background: #e8f2ff;
            color: #1c6ed5;
        }

        .badge.unit {
            background: #fff3e6;
            color: #fd7e14;
        }

        .badge.baru {
            background: #1c6ed5;
            /* biru pekat */
            color: #fff;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 999px;
            position: absolute;
            top: 18px;
            right: 18px;
            z-index: 10;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
        }

        .status-lulus {
            background: #eafaf1;
            color: #27ae60;
        }

        .status-menunggu {
            background: #fff8e1;
            color: #f39c12;
        }

        .status-ditolak {
            background: #fdecea;
            color: #e74c3c;
        }

        .pagination {
            margin-top: 20px;
            display: flex;
            gap: 6px;
        }

        .pagination a {
            padding: 6px 12px;
            border-radius: 6px;
            background: #eee;
            text-decoration: none;
            color: #333;
        }

        .pagination a.active {
            background: #1c6ed5;
            color: #fff;
        }
    </style>
</head>

<body>
    <!-- MENU SISI -->
    <div class="menu-sisi">
        <div class="logo">
            <img src="logo.png">
            <h2>MyKoku</h2>
        </div>
        <ul>
            <li><a href="dashboard_pelajar.php"><i class="fa fa-home"></i><span>Laman Utama</span></a></li>
            <li><a href="kelabunit_pelajar.php"><i class="fa fa-sitemap"></i><span>Kelab Unit</span></a></li>
            <li><a href="aktiviti_pelajar.php"><i class="fa fa-calendar"></i><span>Aktiviti</span></a></li>
            <li><a href="gallery_pelajar.php"><i class="fa fa-image"></i><span>Galeri</span></a></li>
            <li><a href="penyertaan_pelajar.php"><i class="fa fa-list"></i><span>Penyertaan</span></a></li>
            <li class="aktif"><a href="#"><i class="fa fa-bullhorn"></i><span>Pengumuman</span></a></li>
            <li><a href="profil_pelajar.php"><i class="fa fa-user-circle"></i><span>Profil</span></a></li>
        </ul>
    </div>

    <!-- KANDUNGAN -->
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
            <h1>Pengumuman</h1>

            <div class="card-list">

                <?php if (mysqli_num_rows($pengumuman) > 0): ?>

                    <?php while ($p = mysqli_fetch_assoc($pengumuman)):
                        $baru = strtotime($p['tarikh_dicipta']) >= strtotime('-3 days');
                    ?>

                        <div class="card">

                            <?php if ($baru): ?>
                                <span class="badge baru">BARU</span>
                            <?php endif; ?>

                            <h4><?= htmlspecialchars($p['tajuk_pengumuman']) ?></h4>

                            <small>
                                <?= date('d M Y', strtotime($p['tarikh_dicipta'])) ?>
                                |
                                <?= htmlspecialchars($p['nama_penuh']) ?>
                            </small>

                            <p><?= nl2br(htmlspecialchars($p['kandungan'])) ?></p>

                            <div style="margin-top:12px; display:flex; gap:8px; flex-wrap:wrap;">

                                <span class="badge unit">
                                    UMUM
                                </span>

                                <span class="badge status-<?= $p['status'] ?>">
                                    <?= strtoupper($p['status']) ?>
                                </span>

                            </div>

                        </div>

                    <?php endwhile; ?>

                    <?php if ($total_page > 1): ?>

                        <div class="pagination">

                            <?php for ($i = 1; $i <= $total_page; $i++): ?>

                                <a class="<?= ($i == $page) ? 'active' : '' ?>"
                                    href="?page=<?= $i ?>">

                                    <?= $i ?>

                                </a>

                            <?php endfor; ?>

                        </div>

                    <?php endif; ?>

                <?php else: ?>

                    <div class="empty-state">

                        <div class="empty-icon">
                            <i class="fa fa-bullhorn"></i>
                        </div>

                        <h2>Tiada Pengumuman</h2>

                        <p>
                            Belum ada pengumuman yang terkini.
                        </p>

                    </div>

                <?php endif; ?>

            </div>

        </div>
    </div>

    <script>
        function toggleMenu() {
            document.querySelector('.menu-sisi').classList.toggle('tutup');
        }
    </script>

    <script src="includes/notif.js"></script>
</body>

</html>