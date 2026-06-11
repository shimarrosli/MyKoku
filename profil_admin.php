<?php
session_start();

/* ================== KAWALAN AKSES ================== */
if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login_admin.php");
    exit();
}

/* ================== SAMBUNG DATABASE ================== */
require '../db.php';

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
/* ================== DATA ADMIN ================== */
$sql_admin = mysqli_query(
    $sambung,
    "SELECT 
        id_pengguna,
        nama_penuh,
        no_ic,
        emel,
        peranan,
        status_akaun,
        tarikh_lahir
     FROM pengguna
     WHERE id_pengguna = " . $_SESSION['id_pengguna']
);
$data_admin = mysqli_fetch_assoc($sql_admin);

/* ================== TUKAR NAMA HEADER ================== */
$nama_pendek = "ADMIN"; // default
if ($data_admin && isset($data_admin['nama_penuh']) && trim($data_admin['nama_penuh']) !== '') {
    $nama_pendek = namaPendek($data_admin['nama_penuh']);
}

$peranan = strtoupper($_SESSION['peranan']);

/* ================== ASSIGN GURU JADI ADMIN ================== */
$msg = "";
if (isset($_POST['assign_admin'])) {
    $id_guru = $_POST['id_guru'];

    $update = mysqli_query(
        $sambung,
        "UPDATE pengguna
         SET peranan = 'super_admin'
         WHERE id_pengguna = '$id_guru'
         AND peranan = 'guru'"
    );

    if ($update) {
        $msg = "Guru berjaya dijadikan ADMIN.";
    } else {
        $msg = "Gagal assign admin.";
    }
}

/* ================== SENARAI GURU ================== */
$sql_guru = mysqli_query(
    $sambung,
    "SELECT id_pengguna, nama_penuh
     FROM pengguna
     WHERE peranan = 'guru'
     AND status_akaun = 'aktif'
     ORDER BY nama_penuh"
);
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Profil Admin | MyKoku</title>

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

        /* SIDEBAR */
        .menu-sisi {
            width: 250px;
            background: #0b4da2;
            color: #fff;
            min-height: 100vh;
            padding: 20px
        }

        /* ===== MODE TUTUP ===== */
        .menu-sisi.tutup {
            width: 70px;
            padding: 20px 10px;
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

        /* CONTENT */
        .kandungan {
            flex: 1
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

        .header {
            background: #1c6ed5;
            color: #fff;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center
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
            color: #333;
        }

        /* CARD */
        .card {
            background: #fff;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 20px
        }

        .card h3 {
            color: #1c6ed5;
            margin-bottom: 15px
        }

        .info p {
            margin-bottom: 8px
        }

        form select,
        form button {
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 14px
        }

        form button {
            background: #28a745;
            color: #fff;
            border: none;
            cursor: pointer;
            margin-left: 10px
        }

        .alert {
            background: #eafaf1;
            border-left: 5px solid #28a745;
            padding: 10px;
            margin-bottom: 15px;
            color: #155724
        }

        /* ================= PROFIL ADMIN ================= */
        .profil-admin {
            display: grid;
            grid-template-columns: 120px 1fr;
            gap: 25px;
            align-items: center;
        }

        .avatar {
            width: 110px;
            height: 110px;
            background: #1c6ed5;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 55px;
        }

        .info-admin {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px 25px;
        }

        .info-box {
            background: #f4f7fc;
            padding: 12px 15px;
            border-radius: 10px;
            border-left: 4px solid #1c6ed5;
        }

        .info-box span {
            display: block;
            font-size: 12px;
            color: #666;
        }

        .info-box strong {
            font-size: 14px;
            color: #222;
        }

        /* Responsive */
        @media(max-width: 768px) {
            .profil-admin {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .info-admin {
                grid-template-columns: 1fr;
            }

            .avatar {
                margin: auto;
            }
        }
    </style>
</head>

<body>

    <!-- SIDEBAR -->
    <div class="menu-sisi">
        <div class="logo">
            <img src="logo.png">
            <h2>MyKoku</h2>
        </div>
        <ul>
            <li><a href="dashboard_admin.php"><i class="fa fa-home"></i>Laman Utama</a></li>
            <li><a href="pelajar_adminpage.php"><i class="fa fa-users"></i>Pelajar</a></li>
            <li><a href="guru_adminpage.php"><i class="fa fa-user"></i>Guru</a></li>
            <li><a href="kelabunit_admin.php"><i class="fa fa-sitemap"></i>Kelab & Unit</a></li>
            <li><a href="aktiviti_adminpage.php"><i class="fa fa-calendar"></i>Aktiviti</a></li>
            <li><a href="kehadiran_admin.php"><i class="fa fa-check-square"></i><span>Kehadiran</span></a></li>
            <li><a href="pajsk_adminpage.php"><i class="fa fa-link"></i>PAJSK</a></li>
            <li><a href="pengumuman_adminpage.php"><i class="fa fa-bullhorn"></i><span>Pengumuman</span></a></li>
            <li class="aktif"><a href="#"><i class="fa fa-user-circle"></i>Profil</a></li>
        </ul>
    </div>

    <!-- CONTENT -->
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

            <h1>Profil Saya</h1>

            <?php if ($msg): ?>
                <div class="alert"><?= $msg ?></div>
            <?php endif; ?>

            <!-- PROFIL ADMIN -->
            <div class="card">
                <h3>Maklumat Admin</h3>

                <div class="profil-admin">

                    <div class="avatar">
                        <i class="fa fa-user"></i>
                    </div>

                    <div class="info-admin">

                        <div class="info-box">
                            <span>Nama Penuh</span>
                            <strong><?= $data_admin['nama_penuh'] ?></strong>
                        </div>

                        <div class="info-box">
                            <span>No IC</span>
                            <strong><?= $data_admin['no_ic'] ?></strong>
                        </div>

                        <div class="info-box">
                            <span>Email</span>
                            <strong><?= $data_admin['emel'] ?></strong>
                        </div>

                        <div class="info-box">
                            <span>Tarikh Lahir</span>
                            <strong><?= date('d/m/Y', strtotime($data_admin['tarikh_lahir'])) ?></strong>
                        </div>

                        <div class="info-box">
                            <span>Status Akaun</span>
                            <strong><?= strtoupper($data_admin['status_akaun']) ?></strong>
                        </div>

                        <div class="info-box">
                            <span>Peranan</span>
                            <strong><?= strtoupper($data_admin['peranan']) ?></strong>
                        </div>

                    </div>
                </div>
            </div>

            <!-- ASSIGN ADMIN -->
            <?php if ($_SESSION['peranan'] == 'admin'): ?>
                <div class="card">
                    <h3>Assign Guru Sebagai Super Admin</h3>

                    <form method="post">
                        <select name="id_guru" required>
                            <option value="">-- Pilih Guru --</option>
                            <?php while ($g = mysqli_fetch_assoc($sql_guru)): ?>
                                <option value="<?= $g['id_pengguna'] ?>">
                                    <?= $g['nama_penuh'] ?>
                                </option>
                            <?php endwhile; ?>
                        </select>

                        <button type="submit" name="assign_admin">
                            <i class="fa fa-user-plus"></i> Jadikan Super Admin
                        </button>
                    </form><br>

                    <!-- OPTIONAL: Senarai Admin Sementara -->
                    <h4>Senarai Super Admin</h4>
                    <table style="width:100%; margin-top:10px; border-collapse:collapse;">
                        <tr style="background:#1c6ed5; color:#fff;">
                            <th style="padding:8px;">Nama</th>
                            <th style="padding:8px;">Tindakan</th>
                        </tr>
                        <?php
                        $sql_admin_list = mysqli_query($sambung, "SELECT id_pengguna, nama_penuh, peranan FROM pengguna WHERE peranan='super_admin'");
                        while ($row = mysqli_fetch_assoc($sql_admin_list)):
                        ?>
                            <tr style="border-bottom:1px solid #ccc;">
                                <td style="padding:8px;"><?= $row['nama_penuh'] ?></td>
                                <td style="padding:8px;">
                                    <a href="padam_admin.php?id=<?= $row['id_pengguna'] ?>"
                                        onclick="return confirm('Adakah anda pasti mahu tarik balik kuasa admin untuk <?= addslashes($row['nama_penuh']) ?>?');"
                                        style="color:#d63031; text-decoration:none;">
                                        <i class="fa fa-trash"></i> Padam
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </table>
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