<?php
session_start();

if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login_admin.php");
    exit();
}

require '../db.php';

/* ================== DATA ADMIN ================== */
$sql_admin = mysqli_query(
    $sambung,
    "SELECT nama_penuh FROM pengguna WHERE id_pengguna=" . $_SESSION['id_pengguna']
);

$data_admin = mysqli_fetch_assoc($sql_admin);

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

$nama_pendek = "ADMIN";

if ($data_admin && !empty($data_admin['nama_penuh'])) {
    $nama_pendek = namaPendek($data_admin['nama_penuh']);
}

$peranan = strtoupper($_SESSION['peranan']);

/* ================== SESI PILIHAN ================== */
$id_sesi = isset($_GET['id_sesi']) ? (int)$_GET['id_sesi'] : 0;
$list_sesi = mysqli_query($sambung, "SELECT * FROM sesi ORDER BY nama_sesi DESC");

if ($id_sesi === 0) {
    $active_sesi = mysqli_query($sambung, "SELECT id_sesi FROM sesi WHERE status = 'aktif' LIMIT 1");
    if ($active_sesi && $row_active = mysqli_fetch_assoc($active_sesi)) {
        $id_sesi = (int) $row_active['id_sesi'];
    }
}

/* ================== PAGINATION ================== */
$limit = 10;

$search = isset($_GET['search'])
    ? trim($_GET['search'])
    : '';

$filter_tahun = isset($_GET['tahun'])
    ? trim($_GET['tahun'])
    : '';

$page = isset($_GET['page'])
    ? (int)$_GET['page']
    : 1;

if ($page < 1) {
    $page = 1;
}

$start = ($page - 1) * $limit;

$where = [];

if ($search !== '') {
    $search_safe = mysqli_real_escape_string($sambung, $search);
    $where[] = "(
        u.nama_penuh LIKE '%$search_safe%'
        OR p.kelas LIKE '%$search_safe%'
        OR p.tahun LIKE '%$search_safe%'
    )";
}

if ($filter_tahun !== '') {
    $tahun_safe = mysqli_real_escape_string($sambung, $filter_tahun);
    $where[] = "p.tahun = '$tahun_safe'";
}

$where_sql = '';

if (!empty($where)) {
    $where_sql = 'WHERE ' . implode(' AND ', $where);
}

$query_params = [];

if ($search !== '') {
    $query_params['search'] = $search;
}

if ($filter_tahun !== '') {
    $query_params['tahun'] = $filter_tahun;
}

if ($id_sesi > 0) {
    $query_params['id_sesi'] = $id_sesi;
}

function paginationLink($page_number, $query_params)
{
    $query_params['page'] = $page_number;

    return '?' . http_build_query($query_params);
}

/* ================== SENARAI PELAJAR ================== */
$sesi_filter_dalam = $id_sesi > 0 ? "AND a.id_sesi = '$id_sesi'" : '';
$sesi_filter_luar = $id_sesi > 0 ? "AND al.id_sesi = '$id_sesi'" : '';

$sql_pelajar = mysqli_query($sambung, "
    SELECT 
        p.id_pelajar,
        p.id_pengguna,
        u.nama_penuh,
        p.tahun,
        p.kelas,

        /* jumlah aktiviti dalam */
        (
            SELECT COUNT(*)
            FROM pendaftaran_aktiviti pa
            JOIN aktiviti a 
                ON pa.id_aktiviti = a.id_aktiviti
            WHERE 
                pa.id_pengguna = p.id_pengguna
                AND pa.status_akhir = 'lulus'
                AND a.tarikh_aktiviti < CURDATE()
                $sesi_filter_dalam
        ) AS jumlah_dalam,

        /* jumlah aktiviti luar */
        (
            SELECT COUNT(*)
            FROM aktiviti_luar al
            WHERE al.id_pelajar = p.id_pelajar
            AND al.status_kelulusan = 'lulus'
            $sesi_filter_luar
        ) AS jumlah_luar

    FROM pelajar p

    JOIN pengguna u 
        ON p.id_pengguna = u.id_pengguna

    $where_sql

    ORDER BY 
    p.tahun ASC,
    p.kelas ASC,
    u.nama_penuh ASC

    LIMIT $start, $limit
");

/* ================== TOTAL PAGE ================== */
$total_query = mysqli_query($sambung, "
    SELECT COUNT(*) AS total
    FROM pelajar p
    JOIN pengguna u
        ON p.id_pengguna = u.id_pengguna
    $where_sql
");

$total_data = mysqli_fetch_assoc($total_query);

$total_pelajar = $total_data['total'];

$total_page = ceil($total_pelajar / $limit);

/* ================== SUMMARY ================== */

/* jumlah pelajar */
$total_pelajar_q = mysqli_query($sambung, "
    SELECT COUNT(*) AS total
    FROM pelajar
");

$total_pelajar = mysqli_fetch_assoc($total_pelajar_q)['total'];

/* jumlah aktiviti dalam */
$total_dalam_q = mysqli_query($sambung, "
    SELECT COUNT(*) AS total
    FROM pendaftaran_aktiviti pa
    JOIN aktiviti a ON pa.id_aktiviti = a.id_aktiviti
    WHERE pa.status_akhir='lulus'
    " . ($id_sesi > 0 ? "AND a.id_sesi = '$id_sesi'" : "") . "
");

$total_dalam = mysqli_fetch_assoc($total_dalam_q)['total'];

/* jumlah aktiviti luar */
$total_luar_q = mysqli_query($sambung, "
    SELECT COUNT(*) AS total
    FROM aktiviti_luar
    WHERE status_kelulusan='lulus'
    " . ($id_sesi > 0 ? "AND id_sesi = '$id_sesi'" : "") . "
");

$total_luar = mysqli_fetch_assoc($total_luar_q)['total'];

/* jumlah aktiviti luar menunggu */
$total_luar_menunggu_q = mysqli_query($sambung, "
    SELECT COUNT(*) AS total
    FROM aktiviti_luar
    WHERE status_kelulusan = 'menunggu'
    " . ($id_sesi > 0 ? "AND id_sesi = '$id_sesi'" : "") . "
");

$total_luar_menunggu = mysqli_fetch_assoc($total_luar_menunggu_q)['total'];
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>PAJSK | MyKoku</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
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
            background: #e6e6e6;
        }

        /* ================= MENU ================= */
        .menu-sisi {
            width: 250px;
            background: #0b4da2;
            color: white;
            min-height: 100vh;
            padding: 20px;
            transition: 0.3s;
            flex-shrink: 0;
        }

        .menu-sisi.tutup {
            width: 70px;
            padding: 20px 10px;
        }

        .menu-sisi.tutup span,
        .menu-sisi.tutup h2 {
            display: none;
        }

        .menu-sisi.tutup li i {
            margin-right: 0;
            font-size: 20px;
        }

        .menu-sisi.tutup li a {
            justify-content: center;
        }

        .logo {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 35px;
            gap: 10px;
        }

        .logo img {
            width: 55px;
        }

        .logo h2 {
            font-size: 20px;
            font-weight: 600;
            margin: 0;
            color: #fff;
        }

        .menu-sisi ul {
            list-style: none;
        }

        .menu-sisi li {
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 5px;
            transition: 0.2s;
        }

        .menu-sisi li:hover,
        .menu-sisi .aktif {
            background: white;
            color: #0b4da2;
        }

        .menu-sisi a {
            color: inherit;
            text-decoration: none;
            display: flex;
            align-items: center;
        }

        .menu-sisi i {
            margin-right: 10px;
        }

        /* ================= CONTENT ================= */
        .kandungan {
            flex: 1;
            min-width: 0;
        }

        .header {
            background: #1c6ed5;
            color: white;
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

        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .pagination a {
            text-decoration: none;
            padding: 8px 14px;
            border-radius: 10px;
            background: #f1f6ff;
            color: #0b4da2;
            font-weight: 500;
            transition: 0.2s;
        }

        .pagination a:hover {
            background: #0b4da2;
            color: #fff;
        }

        .aktif-page {
            background: #0b4da2 !important;
            color: #fff !important;
        }

        .header button {
            background: #ff7675;
            border: none;
            color: white;
            padding: 8px 16px;
            border-radius: 10px;
            cursor: pointer;
            transition: 0.2s;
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

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
            margin-bottom: 20px;
        }

        .summary-card {
            background: #fff;
            border-radius: 18px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .summary-card h2 {
            font-size: 32px;
            color: #0b4da2;
            margin-bottom: 8px;
        }

        .summary-card p {
            color: #666;
            font-size: 14px;
        }

        /* ================= TABLE ================= */
        .table-box {
            background: white;
            border-radius: 15px;
            padding: 20px;
            overflow-x: auto;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        #searchInput {
            padding: 10px 15px;
            border-radius: 10px;
            border: 1px solid #ccc;
            width: 260px;
        }

        #searchInput:focus {
            outline: none;
            border-color: #1c6ed5;
            box-shadow: 0 0 0 3px rgba(28, 110, 213, .15);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f1f6ff;
            color: #0b4da2;
        }

        th,
        td {
            padding: 14px;
            text-align: center;
            border-bottom: 1px solid #eee;
        }

        tr:hover {
            background: #f8fbff;
        }

        .btn-action {
            background: #1c6ed5;
            color: white;
            border: none;
            padding: 8px 14px;
            border-radius: 10px;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-action:hover {
            background: #0b4da2;
            transform: translateY(-2px);
        }

        .filter-box {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            gap: 12px;
            flex-wrap: wrap;
        }

        .filter-box input,
        .filter-box select {
            padding: 10px 14px;
            border-radius: 10px;
            border: 1px solid #dcdde1;
            font-size: 14px;
        }

        /* kiri input */
        .filter-left {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        /* input style kemas */
        .filter-left input,
        .filter-left select {
            padding: 10px 14px;
            border-radius: 10px;
            border: 1px solid #dcdde1;
            outline: none;
            transition: 0.2s;
        }

        .filter-left input:focus,
        .filter-left select:focus {
            border-color: #1c6ed5;
            box-shadow: 0 0 0 3px rgba(28, 110, 213, 0.15);
        }

        /* BUTTON PENDING */
        .btn-pending {
            background: linear-gradient(135deg, #ffb74d, #ff9800);
            color: white;
            padding: 10px 14px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: 0.25s ease;
            box-shadow: 0 4px 10px rgba(255, 152, 0, 0.25);
        }

        /* HOVER EFFECT */
        .btn-pending:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(255, 152, 0, 0.35);
            background: linear-gradient(135deg, #ffa726, #fb8c00);
        }

        .filter-actions {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
        }

        .btn-export {
            background: linear-gradient(135deg, #34c759, #1f9d55);
            color: white;
            padding: 10px 14px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: 0.25s ease;
            box-shadow: 0 4px 10px rgba(31, 157, 85, 0.25);
        }

        .btn-export:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(31, 157, 85, 0.35);
            background: linear-gradient(135deg, #2fbf54, #15803d);
        }
    </style>
</head>

<body>

    <!-- MENU -->
    <div class="menu-sisi" id="menu">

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
            <li class="aktif"><a href="#"><i class="fa fa-link"></i><span>PAJSK</span></a></li>
            <li><a href="pengumuman_adminpage.php"><i class="fa fa-bullhorn"></i><span>Pengumuman</span></a></li>
            <li><a href="profil_admin.php"><i class="fa fa-user-circle"></i><span>Profil</span></a></li>
        </ul>

    </div>

    <!-- CONTENT -->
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

            <h1>Senarai Pelajar PAJSK</h1>

            <div class="summary-grid">

                <div class="summary-card">
                    <h2><?= $total_pelajar ?></h2>
                    <p>Jumlah Pelajar</p>
                </div>

                <div class="summary-card">
                    <h2><?= $total_dalam ?></h2>
                    <p>Aktiviti Dalam</p>
                </div>

                <div class="summary-card">
                    <h2><?= $total_luar ?></h2>
                    <p>Aktiviti Luar</p>
                </div>

                <div class="summary-card">
                    <h2><?= $total_luar_menunggu ?></h2>
                    <p>Aktiviti Luar Menunggu</p>
                </div>

            </div>

            <div class="table-box">

                <div class="filter-box">

                    <!-- LEFT SIDE -->
                    <form method="GET" class="filter-left">
                        <input
                            type="text"
                            id="searchInput"
                            name="search"
                            value="<?= htmlspecialchars($search) ?>"
                            placeholder="Cari pelajar...">

                        <select id="filterTahun" name="tahun">
                            <option value="">Semua Tahun</option>
                            <option value="4" <?= ($filter_tahun === '4') ? 'selected' : '' ?>>Tahun 4</option>
                            <option value="5" <?= ($filter_tahun === '5') ? 'selected' : '' ?>>Tahun 5</option>
                            <option value="6" <?= ($filter_tahun === '6') ? 'selected' : '' ?>>Tahun 6</option>
                        </select>

                        <select name="id_sesi">
                            <option value="">Pilih Sesi</option>
                            <?php mysqli_data_seek($list_sesi, 0); while ($s = mysqli_fetch_assoc($list_sesi)): ?>
                                <option value="<?= $s['id_sesi'] ?>" <?= ($id_sesi === (int)$s['id_sesi']) ? 'selected' : '' ?>><?= htmlspecialchars($s['nama_sesi']) ?></option>
                            <?php endwhile; ?>
                        </select>

                        <button type="submit" class="btn-action">
                            <i class="fa fa-search"></i>
                            Cari
                        </button>

                        <?php if ($search !== '' || $filter_tahun !== '' || $id_sesi > 0) { ?>
                            <a href="pajsk_adminpage.php<?= $id_sesi > 0 ? '?id_sesi=' . $id_sesi : '' ?>" class="btn-action" style="text-decoration:none;background:#636e72;">
                                Reset
                            </a>
                        <?php } ?>
                    </form>

                    <!-- RIGHT SIDE BUTTON -->
                    <div class="filter-actions">
                        <a href="export_pajsk_excel.php?id_sesi=<?= $id_sesi ?>" class="btn-export">
                            <i class="fa fa-file-excel-o"></i>
                            Eksport PAJSK
                        </a>

                        <a href="senarai_aktiviti_luar_pending_admin.php?id_sesi=<?= $id_sesi ?>" class="btn-pending">
                            <i class="fa fa-clock"></i>
                            Semak & Lulus Aktiviti Luar
                        </a>
                    </div>

                </div>

                <table id="pajskTable">

                    <tr>
                        <th>No</th>
                        <th>Nama Pelajar</th>
                        <th>Kelas</th>
                        <th>Aktiviti Dalam</th>
                        <th>Aktiviti Luar</th>
                        <th>Tindakan</th>
                    </tr>

                    <?php
                    $bil = 1;

                    while ($p = mysqli_fetch_assoc($sql_pelajar)) {
                    ?>

                        <tr>

                            <td><?= $bil++ ?></td>

                            <td><?= $p['nama_penuh'] ?></td>

                            <td>
                                <?=
                                (!empty($p['tahun']) || !empty($p['kelas']))
                                    ? $p['tahun'] . ' ' . $p['kelas']
                                    : '-'
                                ?>
                            </td>

                            <td>
                                <span style="
        background:#e8f5e9;
        color:#2e7d32;
        padding:6px 12px;
        border-radius:20px;
        font-size:12px;
        font-weight:600;
    ">
                                    <?= $p['jumlah_dalam'] ?> Aktiviti
                                </span>
                            </td>

                            <td>
                                <span style="
        background:#e3f2fd;
        color:#1565c0;
        padding:6px 12px;
        border-radius:20px;
        font-size:12px;
        font-weight:600;
    ">
                                    <?= $p['jumlah_luar'] ?> Aktiviti
                                </span>
                            </td>

                            <td>

                                <a href="pajsk_pelajar_detail.php?id=<?= $p['id_pelajar'] ?>">

                                    <button class="btn-action">
                                        <i class="fa fa-eye"></i>
                                        Lihat PAJSK
                                    </button>

                                </a>

                            </td>

                        </tr>

                    <?php } ?>

                </table>

                <div class="pagination">

                    <?php if ($page > 1) { ?>
                        <a href="<?= paginationLink($page - 1, $query_params) ?>">
                            ← Sebelum
                        </a>
                    <?php } ?>

                    <?php for ($i = 1; $i <= $total_page; $i++) { ?>

                        <a href="<?= paginationLink($i, $query_params) ?>"
                            class="<?= ($page == $i) ? 'aktif-page' : '' ?>">

                            <?= $i ?>

                        </a>

                    <?php } ?>

                    <?php if ($page < $total_page) { ?>
                        <a href="<?= paginationLink($page + 1, $query_params) ?>">
                            Seterusnya →
                        </a>
                    <?php } ?>

                </div>

            </div>

        </div>

    </div>

    <script>
        document.getElementById("filterTahun").addEventListener("change", function() {
            this.form.submit();
        });

        function toggleMenu() {
            document.getElementById('menu').classList.toggle('tutup');
        }
    </script>
    <script src="includes/notif.js"></script>

</body>

</html>
