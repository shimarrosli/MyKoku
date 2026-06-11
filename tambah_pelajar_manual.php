<?php
session_start();

/* ================== KAWALAN AKSES ================== */
if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login_admin.php");
    exit();
}

/* ================== SAMBUNG DATABASE ================== */
require '../db.php';

/* ================== DATA ADMIN ================== */
$sql_admin = mysqli_query(
    $sambung,
    "SELECT nama_penuh, peranan 
     FROM pengguna 
     WHERE id_pengguna = " . $_SESSION['id_pengguna']
);
$data_admin = mysqli_fetch_assoc($sql_admin);

/* ================== FUNGSI NAMA PENDEK ================== */
function namaPendek($nama)
{
    $kata = explode(" ", trim($nama));
    $kata_lower = array_map('strtolower', $kata);

    if (($i = array_search('bin', $kata_lower)) !== false ||
        ($i = array_search('binti', $kata_lower)) !== false
    ) {
        $kata = array_slice($kata, 0, $i);
    }

    return implode(" ", array_slice($kata, 0, 2));
}

$nama_pendek = $data_admin['nama_penuh'] ? namaPendek($data_admin['nama_penuh']) : "ADMIN";
$peranan = strtoupper($_SESSION['peranan']);

/* ================== INISIAL ================== */
$ralat = "";
$no_ic = $nama_penuh = $emel = $kelas = $nama_penjaga = $no_tel_penjaga = "";

/* ================== PROSES SIMPAN ================== */
if (isset($_POST['simpan'])) {

    /* Escape input */
    $no_ic = mysqli_real_escape_string($sambung, trim($_POST['no_ic']));
    $nama_penuh = mysqli_real_escape_string($sambung, trim($_POST['nama_penuh']));
    $emel = mysqli_real_escape_string($sambung, trim($_POST['emel']));
    $kelas = mysqli_real_escape_string($sambung, $_POST['kelas']);
    $nama_penjaga = mysqli_real_escape_string($sambung, trim($_POST['nama_penjaga']));
    $no_tel_penjaga = mysqli_real_escape_string($sambung, trim($_POST['no_tel_penjaga']));
    $tahun_penuh = null;

    /* ================= VALIDASI ================= */
    if (
        empty($no_ic) || empty($nama_penuh) || empty($emel) || empty($kelas)
        || empty($nama_penjaga) || empty($no_tel_penjaga)
    ) {

        $ralat = "Sila lengkapkan semua maklumat.";
    } elseif (!preg_match("/^[a-zA-Z @\/'.-]+$/", $nama_penuh)) {
        $ralat = "Nama pelajar tidak sah.";
    } elseif (!filter_var($emel, FILTER_VALIDATE_EMAIL)) {
        $ralat = "Format emel tidak sah.";
    } elseif (mysqli_num_rows(mysqli_query(
        $sambung,
        "SELECT emel FROM pengguna WHERE emel='$emel'"
    )) > 0) {
        $ralat = "Emel telah digunakan.";
    } elseif (!preg_match("/^\d{12}$/", $no_ic)) {
        $ralat = "No Kad Pengenalan mesti 12 digit nombor sahaja.";
    } else {

        /* ================= PROSES IC ================= */
        $ic = $no_ic;

        $yy = substr($ic, 0, 2);
        $mm = substr($ic, 2, 2);
        $dd = substr($ic, 4, 2);

        $tahun_penuh = (int)("20" . $yy);

        if (!checkdate((int)$mm, (int)$dd, $tahun_penuh)) {
            $ralat = "Tarikh lahir dalam IC tidak sah.";
        } else {
            $tarikh_lahir = sprintf("%04d-%02d-%02d", $tahun_penuh, $mm, $dd);
        }
    }

    /* Duplicate IC */
    if ($ralat == "" && mysqli_num_rows(mysqli_query(
        $sambung,
        "SELECT no_ic FROM pengguna WHERE no_ic='$no_ic'"
    )) > 0) {
        $ralat = "No Kad Pengenalan telah berdaftar.";
    }

    /* Validasi telefon penjaga */
    if ($ralat == "" && !preg_match("/^(01\d-\d{7,8}|0\d-\d{8})$/", $no_tel_penjaga)) {
        $ralat = "No telefon penjaga tidak sah. Contoh: 012-3456789.";
    }

    if ($ralat == "" && mysqli_num_rows(mysqli_query(
        $sambung,
        "SELECT no_tel_penjaga FROM pelajar WHERE no_tel_penjaga='$no_tel_penjaga'"
    )) > 0) {
        $ralat = "No telefon penjaga telah digunakan.";
    }

    /* ================= KIRA UMUR & DARJAH ================= */
    if ($ralat == "" && $tahun_penuh !== null) {

        $tahun_semasa = date('Y');
        $tahun_lahir = (int)$tahun_penuh;

        /* Darjah ikut tahun akademik */
        $umur = $tahun_semasa - $tahun_lahir;
        $tahun = $umur - 6;

        if ($tahun < 4 || $tahun > 6) {
            $ralat = "Pelajar tidak berada dalam lingkungan Tahun 4 hingga Tahun 6.";
        }
    }


    /* ================= SIMPAN DATA ================= */
    if ($ralat == "") {

        $kata_laluan = password_hash($no_ic, PASSWORD_DEFAULT);

        $sql_pengguna = "INSERT INTO pengguna
            (no_ic, nama_penuh, emel, tarikh_lahir, peranan, status_akaun, kata_laluan)
            VALUES
            ('$no_ic','$nama_penuh','$emel','$tarikh_lahir','pelajar','aktif','$kata_laluan')";

        if (mysqli_query($sambung, $sql_pengguna)) {

            $id_pengguna = mysqli_insert_id($sambung);

            $sql_pelajar = "INSERT INTO pelajar
                (id_pengguna, kelas, tahun, nama_penjaga, no_tel_penjaga)
                VALUES
                ('$id_pengguna','$kelas','$tahun','$nama_penjaga','$no_tel_penjaga')";

            if (mysqli_query($sambung, $sql_pelajar)) {
                $_SESSION['msg_berjaya'] = "Pelajar berjaya ditambah (Darjah $tahun $kelas)";
                header("Location: pelajar_adminpage.php");
                exit();
            } else {
                $ralat = "Gagal simpan data pelajar.";
            }
        } else {
            $ralat = "Gagal simpan data pengguna.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Tambah Pelajar | MyKoku</title>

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
            background: #e6e6e6
        }

        .header {
            background: #1c6ed5;
            color: #fff;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center
        }

        .kiri {
            display: flex;
            align-items: center;
            gap: 15px
        }

        .btn-back {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: #fff;
            padding: 8px 12px;
            border-radius: 10px;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-back:hover {
            background: rgba(255, 255, 255, 0.35);
        }

        .pengguna {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .pengguna button {
            background: #ff7675;
            border: none;
            color: #fff;
            padding: 8px 16px;
            border-radius: 10px;
            cursor: pointer;
            transition: 0.2s;
        }

        .pengguna button:hover {
            background: #d63031;
        }

        .isi {
            padding: 30px;
            display: flex;
            justify-content: center
        }

        .form-box {
            background: #fff;
            padding: 30px;
            border-radius: 18px;
            width: 100%;
            max-width: 650px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1)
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

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 12px 12px 40px;
            border-radius: 10px;
            border: 1px solid #ccc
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
            cursor: pointer;
            font-weight: 500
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
            margin-bottom: 15px
        }
    </style>
</head>

<body>

    <div class="header">
        <div class="kiri">
            <button class="btn-back" onclick="location.href='tambah_pelajar_pilihan.php'">
                <i class="fa fa-arrow-left"></i>
            </button>
            <strong>Tambah Pelajar</strong>
        </div>

        <div class="pengguna" style="display:flex;align-items:center;gap:15px;">
            <?php include 'includes/notification.php'; ?>
            <i class="fa fa-user-circle" style="font-size:28px;"></i>
            <div>
                <strong><?= htmlspecialchars($nama_pendek) ?></strong><br>
                <small><?= htmlspecialchars($peranan) ?></small>
            </div>
            <button onclick="location.href='log_keluar.php'">
                <i class="fa fa-sign-out"></i> Log Keluar
            </button>
        </div>
    </div>

    <div class="isi">
        <div class="form-box">

            <h2>Maklumat Pelajar</h2>

            <?php if ($ralat): ?>
                <div class="msg-ralat"><?= $ralat ?></div>
            <?php endif; ?>

            <form method="POST">

                <div class="section-title">Maklumat Pelajar</div>

                <div class="form-group">
                    <i class="fa fa-id-card"></i>
                    <input type="text" name="no_ic"
                        placeholder="No Kad Pengenalan (contoh: 050412081234)"
                        required
                        value="<?= htmlspecialchars($no_ic) ?>">
                </div>

                <div class="form-group">
                    <i class="fa fa-user"></i>
                    <input type="text" name="nama_penuh"
                        placeholder="Nama Penuh Pelajar"
                        required
                        value="<?= htmlspecialchars($nama_penuh) ?>">
                </div>

                <div class="form-group">
                    <i class="fa fa-envelope"></i>
                    <input type="email" name="emel"
                        placeholder="Emel Pelajar (contoh: pelajar@email.com)"
                        required
                        value="<?= htmlspecialchars($emel) ?>">
                </div>

                <div class="form-group">
                    <i class="fa fa-users"></i>
                    <select name="kelas" required>
                        <option value="">-- Pilih Nama Kelas --</option>
                        <option value="Dahlia" <?= ($kelas == "Dahlia") ? "selected" : "" ?>>Dahlia</option>
                        <option value="Seroja" <?= ($kelas == "Seroja") ? "selected" : "" ?>>Seroja</option>
                        <option value="Melor" <?= ($kelas == "Melor") ? "selected" : "" ?>>Melor</option>
                        <option value="Kenanga" <?= ($kelas == "Kenanga") ? "selected" : "" ?>>Kenanga</option>
                        <option value="Kesidang" <?= ($kelas == "Kesidang") ? "selected" : "" ?>>Kesidang</option>
                        <option value="Kekwa" <?= ($kelas == "Kekwa") ? "selected" : "" ?>>Kekwa</option>
                        <option value="Melati" <?= ($kelas == "Melati") ? "selected" : "" ?>>Melati</option>
                    </select>
                </div>

                <div class="section-title">Maklumat Penjaga</div>

                <div class="form-group">
                    <i class="fa fa-user-circle"></i>
                    <input type="text" name="nama_penjaga"
                        placeholder="Nama Penjaga"
                        required
                        value="<?= htmlspecialchars($nama_penjaga) ?>">
                </div>

                <div class="form-group">
                    <i class="fa fa-phone"></i>
                    <input type="text" name="no_tel_penjaga"
                        placeholder="No Telefon Penjaga (contoh: 012-3456789)"
                        required
                        value="<?= htmlspecialchars($no_tel_penjaga) ?>">
                </div>

                <div class="btn-group">
                    <button type="submit" name="simpan" class="btn btn-simpan">
                        <i class="fa fa-save"></i> Simpan
                    </button>

                    <button type="button" class="btn btn-padam"
                        onclick="if(confirm('Padam semua maklumat yang telah diisi?')) this.form.reset();">
                        <i class="fa fa-trash"></i> Padam
                    </button>
                </div>

            </form>
        </div>
    </div>
    <script src="includes/notif.js"></script>

</body>

</html>