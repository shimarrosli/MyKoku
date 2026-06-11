<?php
session_start();

/* ================== KAWALAN AKSES ================== */
if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: index.php");
    exit();
}

/* ================== SAMBUNG DATABASE ================== */
require '../db.php';

/* ================== PAGINATION ================== */
$had = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$mula = ($page - 1) * $had;

/* ================== STATUS FILTER ================== */
$status = isset($_GET['status']) && $_GET['status'] === 'nyahaktif' ? 'nyahaktif' : 'aktif';

/* ================== CARI ================== */
$cari = "";
$where_cari = "";
if (isset($_GET['cari']) && $_GET['cari'] !== '') {
    $cari = mysqli_real_escape_string($sambung, $_GET['cari']);
    $where_cari = "AND (
        u.no_ic LIKE '%$cari%' OR
        u.nama_penuh LIKE '%$cari%' OR
        p.kelas LIKE '%$cari%' OR
        p.tahun LIKE '%$cari%'
    )";
}

/* ================== KIRA JUMLAH DATA ================== */
$sql_kira = "
SELECT COUNT(*) AS jumlah
FROM pelajar p
JOIN pengguna u ON p.id_pengguna = u.id_pengguna
WHERE u.status_akaun = '$status'
$where_cari
";
$result_kira = mysqli_query($sambung, $sql_kira);
$data_kira = mysqli_fetch_assoc($result_kira);
$jumlah_data = (int)$data_kira['jumlah'];
$jumlah_page = $had > 0 ? ceil($jumlah_data / $had) : 1;

/* ================== DATA ADMIN ================== */
$sql_admin = mysqli_query(
    $sambung,
    "
    SELECT nama_penuh, peranan 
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

    if ($indeks_bin !== false) $kata = array_slice($kata, 0, $indeks_bin);
    elseif ($indeks_binti !== false) $kata = array_slice($kata, 0, $indeks_binti);

    $kata = array_slice($kata, 0, 2);
    return implode(" ", $kata);
}

/* ================== TUKAR NAMA HEADER ================== */
$nama_pendek = "ADMIN";
if ($data_admin && isset($data_admin['nama_penuh']) && trim($data_admin['nama_penuh']) !== '') {
    $nama_pendek = namaPendek($data_admin['nama_penuh']);
}
$peranan = strtoupper($_SESSION['peranan']);

/* ================== DATA PELAJAR ================== */
$sql = "
SELECT 
    p.*, 
    u.no_ic, 
    u.nama_penuh,
    u.id_pengguna,
    u.status_akaun,
    u.tarikh_nyahaktif
FROM pelajar p
JOIN pengguna u ON p.id_pengguna = u.id_pengguna
WHERE u.status_akaun = '$status'
$where_cari
ORDER BY p.tahun ASC, p.kelas ASC, u.nama_penuh ASC
LIMIT $mula, $had
";
$senarai = mysqli_query($sambung, $sql);
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Pengurusan Pelajar | MyKoku</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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

        .logo {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            gap: 10px;
            margin-bottom: 35px;
        }
        
        .toggle {
            font-size: 22px;
            cursor: pointer;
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

        .header button {
            background: #ff7675;
            border: none;
            color: #fff;
            padding: 8px 16px;
            border-radius: 10px;
            cursor: pointer;
            transition: .2s;
        }

        .header button:hover {
            background: #d63031;
        }

        .pengguna {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .isi {
            padding: 25px;
        }

        .isi h1 {
            margin-bottom: 20px;
            color: #333;
        }

        .table-box {
            background: #fff;
            padding: 20px;
            border-radius: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #f4f6f8;
        }

        .btn-tambah {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
            padding: 10px 14px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.25s ease;
            box-shadow: 0 4px 10px rgba(59, 130, 246, 0.25);
            border: none;
            cursor: pointer;
            margin-bottom: 15px;
        }

        .btn-tambah:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(59, 130, 246, 0.35);
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
        }

        .pg {
            padding: 7px 12px;
            border-radius: 8px;
            border: 1px solid #0b4da2;
            color: #0b4da2;
            text-decoration: none;
            font-size: 14px;
        }

        .pg:hover {
            background: #0b4da2;
            color: #fff;
        }

        .pg.aktif {
            background: #0b4da2;
            color: #fff;
            font-weight: 600;
        }

        .pg-dot {
            padding: 0 5px;
            color: #636e72;
        }

        .btn-tindakan {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            transition: .2s;
            color: #fff;
        }

        .btn-kemaskini {
            background: #3498db;
            /* biru */
        }

        .btn-kemaskini:hover {
            background: #2980b9;
        }

        .btn-nyahaktif {
            background: #e74c3c;
            /* merah */
        }

        .btn-nyahaktif:hover {
            background: #c0392b;
        }

        .status-tidak-aktif {
            color: #888;
            font-size: 13px;
            font-style: italic;
        }

        .submenu-status {
            display: flex;
            gap: 20px;
            margin-left: 5px;
            margin-bottom: 15px;
        }

        .submenu-status a {
            padding: 8px 15px;
            background: #1c6ed5;
            color: #fff;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
        }

        .submenu-status a.aktif {
            background: #0b4da2;
        }

        .center-col {
            text-align: center;
        }
    </style>
</head>

<body>
    <!-- ===== MENU SISI ===== -->
    <div class="menu-sisi" id="menu">
        <div class="logo"><img src="logo.png">
            <h2>MyKoku</h2>
        </div>
        <ul>
            <li><a href="dashboard_admin.php"><i class="fa fa-home"></i><span>Laman Utama</span></a></li>
            <li class="aktif"><a href="#"><i class="fa fa-users"></i><span>Pelajar</span></a></li>
            <li><a href="guru_adminpage.php"><i class="fa fa-user"></i><span>Guru</span></a></li>
            <li><a href="kelabunit_admin.php"><i class="fa fa-sitemap"></i><span>Kelab & Unit</span></a></li>
            <li><a href="aktiviti_adminpage.php"><i class="fa fa-calendar"></i><span>Aktiviti</span></a></li>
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
                <div><strong><?= htmlspecialchars($nama_pendek) ?></strong><br><small><?= htmlspecialchars($peranan) ?></small></div>
                <button onclick="location.href='log_keluar.php'"><i class="fa fa-sign-out"></i> Log Keluar</button>
            </div>
        </div>

        <div class="isi">
            <h1>Pengurusan Pelajar</h1>

            <!-- ===== SUBMENU STATUS ===== -->
            <div class="submenu-status">
                <a href="?status=aktif&cari=<?= urlencode($cari) ?>" class="<?= $status == 'aktif' ? 'aktif' : '' ?>">Pelajar Aktif</a>
                <a href="?status=nyahaktif&cari=<?= urlencode($cari) ?>" class="<?= $status == 'nyahaktif' ? 'aktif' : '' ?>">Pelajar Tidak Aktif</a>
            </div>

            <!-- ===== SEARCH DAN BUTTON ===== -->
            <div class="bar-cari-tambah" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                <form method="GET" id="formCari" style="flex:1; max-width:400px; margin-right:10px;">
                    <input type="text" name="cari" id="inputCari" value="<?= htmlspecialchars($cari) ?>" placeholder="Cari No KP / Nama / Kelas / Tahun" style="width:100%; padding:10px 14px; border-radius:8px; border:1px solid #ccc;">
                    <input type="hidden" name="status" value="<?= $status ?>">
                </form>
                <button class="btn-tambah" onclick="location.href='tambah_pelajar_pilihan.php'"><i class="fa fa-plus"></i> Tambah Pelajar Baharu</button>
            </div>

            <div class="table-box">
                <table>
                    <tr>
                        <th>Nama</th>
                        <th>No KP</th>
                        <th><?= $status == 'nyahaktif' ? 'Sesi Terakhir' : 'Tahun' ?></th>
                        <th>Kelas</th>
                        <th>Nama Penjaga</th>
                        <th>No. Tel Penjaga</th>
                        <?php if ($status == 'nyahaktif'): ?>
                            <th>Tarikh Nyahaktif</th>
                        <?php endif; ?>
                        <?php if ($status == 'aktif'): ?>
                            <th>Tindakan</th>
                        <?php endif; ?>
                    </tr>

                    <?php while ($row = mysqli_fetch_assoc($senarai)): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['nama_penuh']) ?></td>
                            <td><?= htmlspecialchars($row['no_ic']) ?></td>
                            <td class="center-col">
                                <?= $status == 'nyahaktif' && $row['tarikh_nyahaktif']
                                    ? date('Y', strtotime($row['tarikh_nyahaktif']))
                                    : htmlspecialchars($row['tahun']) ?>
                            </td>
                            <td><?= htmlspecialchars($row['kelas']) ?></td>
                            <td><?= htmlspecialchars($row['nama_penjaga']) ?></td>
                            <td class="center-col"><?= htmlspecialchars($row['no_tel_penjaga']) ?></td>
                            <?php if ($status == 'nyahaktif'): ?>
                                <td class="center-col">
                                    <?= $row['tarikh_nyahaktif']
                                        ? date('d/m/Y', strtotime($row['tarikh_nyahaktif']))
                                        : '-' ?>
                                </td>
                            <?php endif; ?>
                            <?php if ($status == 'aktif'): ?>
                                <td>
                                    <div style="display: flex; gap: 8px;">
                                        <a href="kemaskini_pelajar.php?id=<?= $row['id_pengguna'] ?>"
                                            class="btn-tindakan btn-kemaskini">
                                            <i class="fa fa-pencil"></i> Kemaskini
                                        </a>
                                        <a href="pelajar_nyahaktif.php?id=<?= $row['id_pengguna'] ?>"
                                            class="btn-tindakan btn-nyahaktif">
                                            <i class="fa fa-times"></i> Nyahaktif
                                        </a>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endwhile; ?>
                </table>

                <?php
                $jarak = 2;
                $mula_page = max(1, $page - $jarak);
                $akhir_page = min($jumlah_page, $page + $jarak);
                ?>

                <div style="margin-top:25px; display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                    <?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>&status=<?= $status ?>&cari=<?= urlencode($cari) ?>" class="pg">« Prev</a><?php endif; ?>
                    <?php if ($mula_page > 1): ?><a href="?page=1&status=<?= $status ?>&cari=<?= urlencode($cari) ?>" class="pg">1</a><?php if ($mula_page > 2): ?><span class="pg-dot">...</span><?php endif; ?><?php endif; ?>
                            <?php for ($i = $mula_page; $i <= $akhir_page; $i++): ?>
                                <a href="?page=<?= $i ?>&status=<?= $status ?>&cari=<?= urlencode($cari) ?>" class="pg <?= $page == $i ? 'aktif' : '' ?>"><?= $i ?></a>
                            <?php endfor; ?>
                            <?php if ($akhir_page < $jumlah_page): ?><?php if ($akhir_page < $jumlah_page - 1): ?><span class="pg-dot">...</span><?php endif; ?><a href="?page=<?= $jumlah_page ?>&status=<?= $status ?>&cari=<?= urlencode($cari) ?>" class="pg"><?= $jumlah_page ?></a><?php endif; ?>
                    <?php if ($page < $jumlah_page): ?><a href="?page=<?= $page + 1 ?>&status=<?= $status ?>&cari=<?= urlencode($cari) ?>" class="pg">Seterusnya »</a><?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleMenu() {
            document.getElementById('menu').classList.toggle('tutup');
        }
        let timer = null;
        document.getElementById('inputCari').addEventListener('keyup', function() {
            clearTimeout(timer);
            timer = setTimeout(() => {
                const form = document.getElementById('formCari');
                let pageInput = document.createElement('input');
                pageInput.type = 'hidden';
                pageInput.name = 'page';
                pageInput.value = 1;
                form.appendChild(pageInput);
                form.submit();
            }, 400);
        });
    </script>
    <script src="includes/notif.js"></script>

</body>

</html>