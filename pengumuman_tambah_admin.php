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
    "SELECT nama_penuh, peranan 
     FROM pengguna 
     WHERE id_pengguna = " . $_SESSION['id_pengguna']
);
$data_admin = mysqli_fetch_assoc($sql_admin);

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

/* ================== TUKAR NAMA HEADER ================== */
$nama_pendek = "ADMIN"; // default
if ($data_admin && isset($data_admin['nama_penuh']) && trim($data_admin['nama_penuh']) !== '') {
    $nama_pendek = namaPendek($data_admin['nama_penuh']);
}

$peranan = strtoupper($_SESSION['peranan']);

$ralat = "";
$tajuk = $kandungan = $target = "";
$tarikh_tamat = "";

if (isset($_POST['simpan'])) {

    $tajuk = $_POST['tajuk_pengumuman'];
    $kandungan = $_POST['kandungan'];
    $target = 'semua';
    $tarikh_tamat = $_POST['tarikh_tamat'];

    if ($tajuk == "" || $kandungan == "" || $target == "") {
        $ralat = "Sila lengkapkan semua maklumat.";
    } else {

        $sql = "INSERT INTO pengumuman
            (tajuk_pengumuman, kandungan, target, status, dicipta_oleh, tarikh_dicipta, tarikh_tamat)
            VALUES
            ('$tajuk', '$kandungan', '$target', 'lulus',
             '{$_SESSION['id_pengguna']}', NOW(),
             " . ($tarikh_tamat ? "'$tarikh_tamat'" : "NULL") . ")";

        mysqli_query($sambung, $sql);
        header("Location: pengumuman_adminpage.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Tambah Pengumuman</title>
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

        /* CARD */
        .card-form {
            background: #fff;
            padding: 35px;
            border-radius: 22px;
            max-width: 650px;
            margin: auto;
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.12);
        }

        .form-title {
            font-size: 22px;
            font-weight: 600;
            margin-bottom: 25px;
        }

        /* FORM GROUP */
        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        /* ICON INPUT (TEXT & DATE) */
        .icon-input i {
            position: absolute;
            top: 70%;
            left: 16px;
            color: #888;
            font-size: 15px;
        }

        .icon-input input {
            width: 100%;
            padding: 14px 16px 14px 46px;
            /* ruang utk ikon */
            border-radius: 14px;
            border: 1px solid #d6d6d6;
            font-size: 14.5px;
            background: #fafbff;
            transition: 0.25s;
        }

        /* TEXTAREA WITH ICON */
        .icon-textarea {
            position: relative;
        }

        .icon-textarea i {
            position: absolute;
            top: 50%;
            left: 16px;
            transform: translateY(-50%);
            color: #888;
            font-size: 15px;
        }

        .icon-textarea textarea {
            width: 100%;
            min-height: 170px;
            padding: 16px 16px 16px 46px;
            border-radius: 16px;
            border: 1px solid #d6d6d6;
            font-size: 14.5px;
            line-height: 1.8;
            background: #fafbff;
            resize: vertical;
            transition: 0.25s;
        }

        /* FOCUS */
        input:focus,
        textarea:focus {
            outline: none;
            border-color: #1c6ed5;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(28, 110, 213, 0.12);
        }

        /* PLACEHOLDER */
        input::placeholder,
        textarea::placeholder {
            color: #9aa0a6;
            font-size: 14px;
        }

        /* LABEL & HINT */
        .input-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .input-hint {
            font-size: 12.8px;
            color: #777;
            margin-top: 6px;
            display: block;
        }

        /* BUTTON */
        .btn-simpan {
            width: 100%;
            margin-top: 20px;
            padding: 14px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, #1c6ed5, #0d5bc6);
            color: #fff;
            font-size: 15px;
            cursor: pointer;
        }

        /* INPUT & TEXTAREA */
        .form-group {
            margin-bottom: 22px;
        }
    </style>
</head>

<body>

    <div class="header">
        <div class="kiri">
            <button class="btn-back" onclick="location.href='pengumuman_adminpage.php'">
                <i class="fa fa-arrow-left"></i>
            </button>
            <strong>Tambah Pengumuman</strong>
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
        <div class="card-form">

            <h2 class="form-title">Maklumat Pengumuman</h2>

            <form method="POST">
                <!-- Tajuk -->
                <div class="form-group icon-input">
                    <label class="input-label">Tajuk Pengumuman</label>
                    <i class="fa fa-bullhorn"></i>
                    <input type="text" name="tajuk_pengumuman"
                        placeholder="Tajuk pengumuman"
                        required>
                </div>

                <!-- Isi -->
                <div class="form-group">
                    <label class="input-label">Isi Pengumuman</label>

                    <div class="icon-textarea">
                        <i class="fa fa-file-text-o"></i>
                        <textarea name="kandungan"
                            placeholder="Contoh: Semua pelajar diminta hadir ke perhimpunan kokurikulum pada hari Isnin (26/1/2024), jam 2 petang."
                            required></textarea>
                    </div>
                </div>

                <!-- Tarikh -->
                <div class="form-group icon-input">
                    <label class="input-label">Tarikh Tamat</label>
                    <i class="fa fa-calendar"></i>
                    <input type="date" name="tarikh_tamat">
                </div>

                <small class="input-hint">
                    Pengumuman akan disembunyikan secara automatik selepas tarikh ini.
                    Jika dibiarkan kosong, pengumuman akan dipaparkan tanpa tarikh tamat.
                </small><br>

                <button type="submit" class="btn-simpan" name="simpan">
                    <i class="fa fa-save"></i> Simpan
                </button>
            </form>

        </div>
    </div>
    <script src="includes/notif.js"></script>
</body>

</html>