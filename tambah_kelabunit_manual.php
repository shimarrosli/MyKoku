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
function namaPendek($nama_penuh)
{
    $kata = explode(" ", trim($nama_penuh));
    $indeks_bin = array_search('bin', array_map('strtolower', $kata));
    $indeks_binti = array_search('binti', array_map('strtolower', $kata));

    if ($indeks_bin !== false) $kata = array_slice($kata, 0, $indeks_bin);
    elseif ($indeks_binti !== false) $kata = array_slice($kata, 0, $indeks_binti);

    return implode(" ", array_slice($kata, 0, 2));
}

$nama_pendek = $data_admin && isset($data_admin['nama_penuh']) && trim($data_admin['nama_penuh']) !== ''
    ? namaPendek($data_admin['nama_penuh'])
    : "ADMIN";

$peranan = strtoupper($_SESSION['peranan']);

/* ================== SIMPAN DATA ================== */
$ralat = "";
$nama_unit = $jenis_unit = "";

if (isset($_POST['simpan'])) {
    $nama_unit  = trim($_POST['nama_unit']);
    $jenis_unit = $_POST['jenis_unit'];
    $status_unit = "aktif";

    if ($nama_unit == "" || $jenis_unit == "") {
        $ralat = "Sila lengkapkan semua maklumat Unit Kokurikulum.";
    } else {
        $sql = "INSERT INTO unit_koku (nama_unit, jenis_unit, status_unit) 
                VALUES ('$nama_unit', '$jenis_unit', '$status_unit')";

        if (mysqli_query($sambung, $sql)) {
            $_SESSION['msg_berjaya'] = "Unit Kokurikulum berjaya ditambah";
            header("Location: kelabunit_admin.php");
            exit();
        } else {
            $ralat = "Gagal menyimpan data Unit Kokurikulum";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Tambah Unit Kokurikulum | MyKoku</title>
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
            box-shadow: 0 10px 30px rgba(0, 0, 0, .1)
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
            <button class="btn-back" onclick="location.href='tambah_kelabunit_pilihan.php'"><i class="fa fa-arrow-left"></i></button>
            <strong>Tambah Unit Kokurikulum</strong>
        </div>

        <div class="pengguna">
            <?php include 'includes/notification.php'; ?>
            <i class="fa fa-user-circle" style="font-size:28px;"></i>
            <div>
                <strong><?= htmlspecialchars($nama_pendek) ?></strong><br>
                <small><?= htmlspecialchars($peranan) ?></small>
            </div>
            <button onclick="location.href='log_keluar.php'"><i class="fa fa-sign-out"></i> Log Keluar</button>
        </div>
    </div>

    <div class="isi">
        <div class="form-box">

            <h2>Maklumat Unit Kokurikulum</h2>

            <?php if ($ralat): ?>
                <div class="msg-ralat"><?= $ralat ?></div>
            <?php endif; ?>

            <form method="POST">

                <div class="section-title">Maklumat Unit</div>

                <div class="form-group">
                    <i class="fa fa-sitemap"></i>
                    <input type="text" name="nama_unit" placeholder="Nama Unit"
                        value="<?= htmlspecialchars($nama_unit) ?>" required>
                </div>

                <div class="form-group">
                    <i class="fa fa-list"></i>
                    <select name="jenis_unit" required>
                        <option value="">-- Pilih Jenis Unit --</option>
                        <option value="Unit Beruniform">Unit Beruniform</option>
                        <option value="Kelab Persatuan">Kelab Persatuan</option>
                        <option value="Sukan Permainan">Sukan Permainan</option>
                    </select>
                </div>

                <div class="btn-group">
                    <button type="submit" name="simpan" class="btn btn-simpan"><i class="fa fa-save"></i> Simpan</button>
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