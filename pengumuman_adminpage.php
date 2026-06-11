<?php
session_start();

// =================== KAWALAN AKSES ===================
if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login_admin.php");
    exit();
}

// =================== SAMBUNG DATABASE ===================
require '../db.php';

// =================== FUNKSI TARIKH BM ===================
function tarikhBM($tarikh)
{
    if (!$tarikh) return '';
    $bulanBM = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Mac',
        4 => 'April',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Julai',
        8 => 'Ogos',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Disember'
    ];
    $timestamp = strtotime($tarikh);
    $hari = date('d', $timestamp);
    $bulan = $bulanBM[(int)date('m', $timestamp)];
    $tahun = date('Y', $timestamp);
    return "$hari $bulan $tahun";
}

// =================== DATA ADMIN ===================
$sql_admin = mysqli_query(
    $sambung,
    "SELECT nama_penuh FROM pengguna WHERE id_pengguna=" . (int)$_SESSION['id_pengguna']
);
$data_admin = mysqli_fetch_assoc($sql_admin);

// =================== FUNKSI NAMA PENDEK ===================
function namaPendek($nama_penuh)
{
    $nama_penuh = trim($nama_penuh);
    $kata = explode(" ", $nama_penuh);
    $indeks_bin = array_search('bin', array_map('strtolower', $kata));
    $indeks_binti = array_search('binti', array_map('strtolower', $kata));
    if ($indeks_bin !== false) $kata = array_slice($kata, 0, $indeks_bin);
    elseif ($indeks_binti !== false) $kata = array_slice($kata, 0, $indeks_binti);
    return implode(" ", array_slice($kata, 0, 2));
}

// =================== HEADER NAME ===================
$nama_pendek = "ADMIN";
if ($data_admin && isset($data_admin['nama_penuh']) && trim($data_admin['nama_penuh']) !== '') {
    $nama_pendek = namaPendek($data_admin['nama_penuh']);
}
$peranan = strtoupper($_SESSION['peranan']);

// =================== PAGINATION ===================
$limit = 5;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$mula = ($page - 1) * $limit;

// =================== SQL IKUT VIEW ===================
$view = $_GET['view'] ?? 'aktif';

switch ($view) {
    case 'aktif':
        $where = "
            p.status IN ('aktif','lulus')
            AND (p.tarikh_tamat IS NULL OR p.tarikh_tamat >= CURDATE())
        ";
        $order = "p.tarikh_dicipta DESC";
        break;
    case 'menunggu':
        $where = "p.status IN ('menunggu','ditolak')";
        $order = "FIELD(p.status,'menunggu','ditolak'), p.tarikh_dicipta DESC";
        break;
    case 'arkib':
        $where = "p.status = 'arkib'";
        $order = "p.tarikh_dicipta DESC";
        break;
    default:
        $where = "1";
        $order = "p.tarikh_dicipta DESC";
        break;
}

// =================== AUTO PINDAH KE ARKIB ===================
mysqli_query($sambung, "
    UPDATE pengumuman
    SET status='arkib'
    WHERE tarikh_tamat < CURDATE() AND status IN ('aktif','lulus')
");

// =================== DATA PENGUMUMAN ===================
$sql = "
SELECT p.*, u.nama_penuh
FROM pengumuman p
JOIN pengguna u ON p.dicipta_oleh = u.id_pengguna
WHERE $where
ORDER BY $order
LIMIT $mula, $limit
";
$senarai = mysqli_query($sambung, $sql);

// =================== TOTAL PENGUMUMAN ===================
$kira = mysqli_query($sambung, "
SELECT COUNT(*) AS total
FROM pengumuman p
WHERE $where
");
$total = mysqli_fetch_assoc($kira)['total'];
$total_page = ceil($total / $limit);

?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Pengumuman | MyKoku</title>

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

        .isi {
            padding: 20px
        }

        .isi h1 {
            margin-bottom: 20px;
            color: #333;
        }

        .card {
            background: #fff;
            padding: 20px;
            border-radius: 15px
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px
        }

        .btn-tambah {
            background: #28a745;
            color: #fff;
            border: none;
            padding: 8px 14px;
            border-radius: 8px
        }

        /* ===== ANNOUNCEMENT CARD (MODERN) ===== */
        .announce-item {
            background: #ffffff;
            border-radius: 16px;
            padding: 20px 22px;
            margin-bottom: 18px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06);
            position: relative;
            transition: 0.25s ease;
        }

        .announce-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.08);
        }

        /* Accent line */
        .announce-item::before {
            content: "";
            position: absolute;
            left: 0;
            top: 16px;
            bottom: 16px;
            width: 5px;
            background: linear-gradient(180deg, #1c6ed5, #4facfe);
            border-radius: 5px;
        }

        /* ===== TOP AREA ===== */
        .announce-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
            flex-wrap: wrap;
        }

        .announce-item h4 {
            font-size: 18px;
            font-weight: 600;
            color: #1c2b4a;
            margin-bottom: 6px;
        }

        .announce-item small {
            color: #7a7a7a;
            font-size: 13px;
        }

        /* ===== CONTENT ===== */
        .announce-item p {
            margin-top: 14px;
            font-size: 14.5px;
            line-height: 1.7;
            color: #444;
        }

        /* ===== BADGES ===== */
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

        /* ===== ACTION BUTTONS ===== */
        .btn-action {
            margin-top: 15px;
            display: flex;
            gap: 10px;
        }

        .btn-action a {
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            color: #fff;
            transition: 0.2s;
        }

        .btn-lulus {
            background: #27ae60
        }

        .btn-lulus:hover {
            background: #219150
        }

        .btn-tolak {
            background: #c0392b
        }

        .btn-tolak:hover {
            background: #a93226
        }

        .btn-edit {
            background: #3498db;
        }

        .btn-edit:hover {
            background: #2c80b4;
        }

        .btn-delete {
            background: #e74c3c;
        }

        .btn-delete:hover {
            background: #c0392b;
        }

        /* ===== TAB ===== */
        .tab {
            display: flex;
            gap: 10px;
            margin-bottom: 20px
        }

        .tab a {
            padding: 10px 18px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 500;
            background: #f0f0f0;
            color: #333
        }

        .tab a.aktif {
            background: #1c6ed5;
            color: #fff
        }

        /* ===== PAGINATION ===== */
        .pagination {
            margin-top: 20px;
            display: flex;
            gap: 6px
        }

        .pagination a {
            padding: 6px 12px;
            border-radius: 6px;
            background: #eee;
            text-decoration: none;
            color: #333
        }

        .pagination a.active {
            background: #1c6ed5;
            color: #fff
        }

        .btn-edit {
            background: #f39c12;
            color: #fff;
            padding: 8px 14px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
        }

        .btn-edit:hover {
            background: #e67e22;
        }

        .btn-delete {
            background: #e74c3c;
            color: #fff;
            padding: 8px 14px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
        }

        .btn-delete:hover {
            background: #c0392b;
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
            <li><a href="aktiviti_adminpage.php"><i class="fa fa-calendar"></i><span>Aktiviti</span></a></li>
            <li><a href="kehadiran_admin.php"><i class="fa fa-check-square"></i><span>Kehadiran</span></a></li>
            <li><a href="pajsk_adminpage.php"><i class="fa fa-link"></i><span>PAJSK</span></a></li>
            <li class="aktif"><a href="#"><i class="fa fa-bullhorn"></i><span>Pengumuman</span></a></li>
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
            <h1>Pengumuman</h1>

            <div class="card">
                <div class="card-header">
                    <h3>Senarai Pengumuman</h3>
                    <button class="btn-tambah" onclick="location.href='pengumuman_tambah_admin.php'">
                        <i class="fa fa-plus"></i> Tambah
                    </button>
                </div>

                <!-- TAB -->
                <div class="tab">
                    <a href="?view=aktif" class="<?= ($view == 'aktif') ? 'aktif' : '' ?>">
                        <i class="fa fa-bullhorn"></i> Aktif
                    </a>

                    <a href="?view=arkib" class="<?= ($view == 'arkib') ? 'aktif' : '' ?>">
                        <i class="fa fa-archive"></i> Arkib
                    </a>
                </div>

                <div class="card">

                    <?php if (mysqli_num_rows($senarai) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($senarai)): ?>
                            <?php
                            // Tentukan badge target dan nama sasaran
                            if ($row['target'] == 'unit_koku' && $row['id_unit']) {
                                // Dapatkan nama kelab/unit dari jadual kelab_unit
                                $sql_unit = mysqli_query($sambung, "SELECT nama_unit FROM unit_koku WHERE id_unit=" . (int)$row['id_unit']);
                                $data_unit = mysqli_fetch_assoc($sql_unit);
                                $nama_target = $data_unit ? $data_unit['nama_unit'] : 'Unit Koku';
                                $badgeTarget = 'unit';
                            } else {
                                $nama_target = 'Semua';
                                $badgeTarget = 'semua';
                            }
                            ?>

                            <div class="announce-item">
                                <!-- Container flex untuk tajuk + button -->
                                <div style="display:flex; justify-content:space-between; align-items:center;">
                                    <h4 style="margin:0;"><?= htmlspecialchars($row['tajuk_pengumuman']) ?></h4>

                                    <?php if (isset($row['status']) && in_array($row['status'], ['aktif', 'lulus'])): ?>
                                        <div style="display:flex; gap:8px;">

                                            <a href="edit_pengumuman.php?id=<?= $row['id_pengumuman'] ?>" class="btn-edit">
                                                <i class="fa fa-pencil"></i> Kemaskini
                                            </a>

                                            <a href="hapus_pengumuman.php?id=<?= $row['id_pengumuman'] ?>"
                                                class="btn-delete"
                                                onclick="return confirm('Adakah anda pasti mahu memadam pengumuman ini?')">
                                                <i class="fa fa-trash"></i> Padam
                                            </a>

                                        </div>
                                    <?php endif; ?>
                                </div>

                                <p><?= nl2br(htmlspecialchars($row['kandungan'])) ?></p>

                                <!-- BUTANG LULUS / TOLAK HANYA UNTUK TAB MENUNGGU -->
                                <?php if (($view ?? '') === 'menunggu' && $row['status'] === 'menunggu'): ?>
                                    <div class="btn-action" style="margin-top:10px;">
                                        <a href="pengumuman_lulus.php?id=<?= $row['id_pengumuman'] ?>" class="btn-lulus">
                                            <i class="fa fa-check"></i> Lulus
                                        </a>
                                        <a href="pengumuman_ditolak.php?id=<?= $row['id_pengumuman'] ?>" class="btn-tolak">
                                            <i class="fa fa-times"></i> Tolak
                                        </a>
                                    </div>
                                <?php endif; ?>

                                <!-- BADGE SASARAN DAN STATUS -->
                                <div style="margin-top:12px; display:flex; gap:8px; flex-wrap:wrap;">
                                    <?php if (isset($badgeTarget, $nama_target)): ?>
                                        <span class="badge <?= htmlspecialchars($badgeTarget) ?>">
                                            <?= htmlspecialchars($nama_target) ?>
                                        </span>
                                    <?php endif; ?>
                                    <span class="badge status-<?= htmlspecialchars($row['status']) ?>">
                                        <?= strtoupper($row['status']) ?>
                                    </span>
                                </div>
                            </div>

                        <?php endwhile; ?>

                        <!-- PAGINATION -->
                        <?php if ($total_page > 1): ?>
                            <div class="pagination">
                                <?php for ($i = 1; $i <= $total_page; $i++): ?>
                                    <a class="<?= ($i == $page) ? 'active' : '' ?>" href="?view=<?= $view ?>&page=<?= $i ?>">
                                        <?= $i ?>
                                    </a>
                                <?php endfor; ?>
                            </div>
                        <?php endif; ?>

                    <?php else: ?>
                        <p>Tiada rekod.</p>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>

    <script src="includes/notif.js"></script>

</body>

</html>