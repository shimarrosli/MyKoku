<?php
session_start();

/* ================== KAWALAN AKSES ================== */
if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'pelajar') {
    header("Location: pelajar_login.php");
    exit();
}

/* ================== SAMBUNG DATABASE ================== */
require '../db.php';

/* ================== AMBIL DATA ================== */
$id_pengguna = $_SESSION['id_pengguna'];

$info_pengguna = mysqli_fetch_assoc(mysqli_query(
    $sambung,
    "SELECT * FROM pengguna WHERE id_pengguna='$id_pengguna'"
));

$info_pelajar = mysqli_fetch_assoc(mysqli_query(
    $sambung,
    "SELECT * FROM pelajar WHERE id_pengguna='$id_pengguna'"
));

$nama_penuh      = $info_pengguna['nama_penuh'] ?? '';
$no_ic           = $info_pengguna['no_ic'] ?? '';
$emel            = $info_pengguna['emel'] ?? '';
$tarikh_lahir    = $info_pengguna['tarikh_lahir'] ?? '';
$peranan         = strtoupper($info_pengguna['peranan'] ?? 'PELAJAR');

$kelas           = $info_pelajar['kelas'] ?? '';
$tahun           = $info_pelajar['tahun'] ?? '';
$nama_penjaga    = $info_pelajar['nama_penjaga'] ?? '';
$no_tel_penjaga  = $info_pelajar['no_tel_penjaga'] ?? '';

/* ================== MODE EDIT ================== */
$edit_mode = ($_GET['action'] ?? '') === 'edit';
$errors = [];
$success = '';

if ($edit_mode && $_SERVER['REQUEST_METHOD'] == 'POST') {

    $emel_baru = trim(mysqli_real_escape_string($sambung, $_POST['emel']));
    $nama_penjaga_baru = trim(mysqli_real_escape_string($sambung, $_POST['nama_penjaga']));
    $no_tel_penjaga_baru = trim(mysqli_real_escape_string($sambung, $_POST['no_tel_penjaga']));

    // ====== VALIDASI ======
    if (empty($emel_baru)) {
        $errors[] = "Emel tidak boleh kosong.";
    } elseif (!filter_var($emel_baru, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format emel tidak sah.";
    } else {
        // Check duplicate email
        $cek_emel = mysqli_query($sambung, "SELECT id_pengguna FROM pengguna WHERE emel='$emel_baru' AND id_pengguna!='$id_pengguna'");
        if (mysqli_num_rows($cek_emel) > 0) {
            $errors[] = "Emel sudah digunakan oleh pengguna lain.";
        }
    }

    if (empty($nama_penjaga_baru)) {
        $errors[] = "Nama penjaga tidak boleh kosong.";
    } elseif (!preg_match("/^[a-zA-Z\s]+$/", $nama_penjaga_baru)) {
        $errors[] = "Nama penjaga hanya boleh mengandungi huruf dan ruang.";
    }

    if (empty($no_tel_penjaga_baru)) {
        $errors[] = "No telefon penjaga tidak boleh kosong.";
    } elseif (!preg_match("/^\d{3,4}-\d{6,7}$/", $no_tel_penjaga_baru)) {
        $errors[] = "Format no telefon penjaga salah. Contoh: 012-3456789 atau 0123-456789";
    } else {
        // Check duplicate phone, ignore '-' semasa compare
        $no_tel_bersih = str_replace('-', '', $no_tel_penjaga_baru);
        $cek_tel = mysqli_query($sambung, "SELECT id_pengguna FROM pelajar WHERE REPLACE(no_tel_penjaga,'-','')='$no_tel_bersih' AND id_pengguna!='$id_pengguna'");
        if (mysqli_num_rows($cek_tel) > 0) {
            $errors[] = "No telefon penjaga sudah digunakan oleh pelajar lain.";
        }
    }

    // ====== UPDATE DATA JIKA TIADA RALAT ======
    if (empty($errors)) {
        mysqli_query(
            $sambung,
            "UPDATE pengguna SET emel='$emel_baru' WHERE id_pengguna='$id_pengguna'"
        );

        mysqli_query(
            $sambung,
            "UPDATE pelajar 
             SET nama_penjaga='$nama_penjaga_baru',
                 no_tel_penjaga='$no_tel_penjaga_baru'
             WHERE id_pengguna='$id_pengguna'"
        );

        $success = "Profil berjaya dikemaskini.";

        $emel = $emel_baru;
        $nama_penjaga = $nama_penjaga_baru;
        $no_tel_penjaga = $no_tel_penjaga_baru;

        $edit_mode = false;
    }
}

/* ================== NAMA PENDEK ================== */
function namaPendek($nama)
{
    $kata = explode(" ", trim($nama));
    $hasil = [];
    foreach ($kata as $k) {
        if (strtolower($k) == 'bin' || strtolower($k) == 'binti') break;
        $hasil[] = $k;
        if (count($hasil) == 2) break;
    }
    return implode(" ", $hasil);
}
$nama_pendek = namaPendek($nama_penuh);
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Profil Pelajar | MyKoku</title>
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

        .isi {
            padding: 25px
        }

        .isi h1 {
            margin-bottom: 20px;
            color: #333
        }

        .form-box {
            background: #fff;
            padding: 30px;
            border-radius: 18px;
            max-width: 650px
        }

        .section-title {
            margin-top: 25px;
            font-weight: 600;
            color: #1c6ed5
        }

        .form-group {
            margin-top: 15px;
            position: relative
        }

        .form-group i {
            position: absolute;
            top: 50%;
            left: 12px;
            transform: translateY(-50%);
            color: #888
        }

        .form-group input {
            width: 100%;
            padding: 12px 12px 12px 40px;
            border-radius: 10px;
            border: 1px solid #ccc
        }

        .readonly input {
            background: #f1f1f1
        }

        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 25px
        }

        .btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 10px;
            cursor: pointer
        }

        .btn-simpan {
            background: #1c6ed5;
            color: #fff
        }

        .btn-padam {
            background: #dc3545;
            color: #fff
        }

        .msg-ralat {
            background: #ffe6e6;
            color: #842029;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 10px
        }

        .msg-success {
            background: #d1e7dd;
            color: #0f5132;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 10px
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
            <li><a href="penyertaan_pelajar.php"><i class="fa fa-list"></i><span>Penyertaan</span></a></li>
            <li><a href="pengumuman_pelajar.php"><i class="fa fa-bullhorn"></i><span>Pengumuman</span></a></li>
            <li class="aktif"><a href="#"><i class="fa fa-user-circle"></i><span>Profil</span></a></li>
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
            <h1>Profil Pelajar</h1>

            <div class="form-box">

                <?php if ($success): ?><div class="msg-success"><?= $success ?></div><?php endif; ?>
                <?php foreach ($errors as $e): ?><div class="msg-ralat"><?= $e ?></div><?php endforeach; ?>

                <?php if (!$edit_mode): ?>

                    <div class="section-title">Maklumat Tetap</div>

                    <div class="form-group readonly"><i class="fa fa-user"></i><input value="<?= htmlspecialchars($nama_penuh) ?>" readonly></div>
                    <div class="form-group readonly"><i class="fa fa-id-card"></i><input value="<?= htmlspecialchars($no_ic) ?>" readonly></div>
                    <div class="form-group readonly"><i class="fa fa-users"></i><input value="<?= htmlspecialchars($kelas) ?>" readonly></div>
                    <div class="form-group readonly"><i class="fa fa-calendar"></i><input value="<?= htmlspecialchars($tahun) ?>" readonly></div>

                    <div class="section-title">Maklumat Boleh Dikemaskini</div>

                    <div class="form-group readonly"><i class="fa fa-envelope"></i><input value="<?= htmlspecialchars($emel) ?>" readonly></div>
                    <div class="form-group readonly"><i class="fa fa-user-circle"></i><input value="<?= htmlspecialchars($nama_penjaga) ?>" readonly></div>
                    <div class="form-group readonly"><i class="fa fa-phone"></i><input value="<?= htmlspecialchars($no_tel_penjaga) ?>" readonly></div>

                    <div class="btn-group">
                        <button class="btn btn-simpan" onclick="location.href='?action=edit'">
                            <i class="fa fa-edit"></i> Kemaskini Profil
                        </button>
                    </div>

                <?php else: ?>

                    <form method="POST">

                        <div class="section-title">Maklumat Boleh Dikemaskini</div>

                        <div class="form-group">
                            <i class="fa fa-envelope"></i>
                            <input type="email" name="emel" value="<?= htmlspecialchars($emel) ?>" required>
                        </div>

                        <div class="form-group">
                            <i class="fa fa-user-circle"></i>
                            <input type="text" name="nama_penjaga" value="<?= htmlspecialchars($nama_penjaga) ?>" required>
                        </div>

                        <div class="form-group">
                            <i class="fa fa-phone"></i>
                            <input type="text" name="no_tel_penjaga" value="<?= htmlspecialchars($no_tel_penjaga) ?>" required>
                        </div>

                        <div class="btn-group">
                            <button class="btn btn-simpan" type="submit">Simpan</button>
                            <button class="btn btn-padam" type="button" onclick="location.href='profil_pelajar.php'">Batal</button>
                        </div>

                    </form>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <script src="includes/notif.js"></script>
</body>

</html>