<?php
session_start();

/* ================== KAWALAN AKSES ================== */
if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login_admin.php");
    exit();
}

/* ================== SAMBUNG DATABASE ================== */
require '../db.php';

/* ================== SEMAK ID ================== */
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: pelajar_adminpage.php");
    exit();
}

/* ================== DATA ADMIN ================== */
$sql_admin = mysqli_query($sambung, "SELECT nama_penuh, peranan FROM pengguna WHERE id_pengguna=" . $_SESSION['id_pengguna']);
$data_admin = mysqli_fetch_assoc($sql_admin);

/* ================== FUNGSI NAMA PENDEK ================== */
function namaPendek($nama_penuh)
{
    $kata = explode(" ", trim($nama_penuh));
    $indeks_bin = array_search('bin', array_map('strtolower', $kata));
    $indeks_binti = array_search('binti', array_map('strtolower', $kata));

    if ($indeks_bin !== false) $kata = array_slice($kata, 0, $indeks_bin);
    elseif ($indeks_binti !== false) $kata = array_slice($kata, 0, $indeks_binti);

    $kata = array_slice($kata, 0, 2);
    return implode(" ", $kata);
}

$nama_pendek = $data_admin ? namaPendek($data_admin['nama_penuh']) : "ADMIN";
$peranan = strtoupper($_SESSION['peranan']);

/* ================== DAPATKAN DATA PELAJAR ================== */
$id = (int)$_GET['id'];
$sql = "SELECT p.*, u.no_ic, u.nama_penuh FROM pelajar p JOIN pengguna u ON p.id_pengguna=u.id_pengguna WHERE u.id_pengguna=$id";
$result = mysqli_query($sambung, $sql);
if (mysqli_num_rows($result) == 0) die("Pelajar tidak ditemui.");
$pelajar = mysqli_fetch_assoc($result);

/* ================== SIMPAN PERUBAHAN ================== */
$pesan = "";
if (isset($_POST['simpan'])) {
    $tahun = mysqli_real_escape_string($sambung, $_POST['tahun']);
    $kelas = mysqli_real_escape_string($sambung, $_POST['kelas']);
    $nama_penjaga = mysqli_real_escape_string($sambung, $_POST['nama_penjaga']);
    $no_tel_penjaga = mysqli_real_escape_string($sambung, $_POST['no_tel_penjaga']);

    $sql_update_pelajar = "UPDATE pelajar SET tahun='$tahun', kelas='$kelas', nama_penjaga='$nama_penjaga', no_tel_penjaga='$no_tel_penjaga' WHERE id_pengguna=$id";

    if (mysqli_query($sambung, $sql_update_pelajar)) {
        $pesan = "Maklumat pelajar berjaya dikemaskini.";
        $pelajar = array_merge($pelajar, $_POST);
    } else {
        $pesan = "Ralat: " . mysqli_error($sambung);
    }
}

/* ================== SENARAI KELAS & TAHUN ================== */
$kelas_options = ['Dahlia', 'Seroja', 'Melor', 'Kenanga', 'Kesidang', 'Kekwa', 'Melati'];
$tahun_options = ['4', '5', '6'];
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Kemaskini Pelajar | MyKoku</title>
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

        .container {
            max-width: 600px;
            margin: 30px auto;
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        form input[type=text],
        form select {
            width: 100%;
            padding: 12px 15px;
            border-radius: 10px;
            border: 1px solid #ccc;
            background: #f7f7f7;
            box-sizing: border-box;
            font-size: 15px;
            transition: all 0.3s ease;
        }

        form input[type=text]:focus,
        form select:focus {
            border-color: #0b4da2;
            background: #fff;
            outline: none;
            box-shadow: 0 0 5px rgba(11, 77, 162, 0.2);
        }

        h2 {
            margin-bottom: 20px;
            color: #333;
            text-align: center;
        }

        label {
            display: block;
            margin: 10px 0 5px;
            font-weight: 500;
        }

        input[type=text],
        select {
            width: 100%;
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid #ccc;
        }

        input[readonly] {
            background: #e9ecef;
            cursor: not-allowed;
        }

        button[type=submit] {
            margin-top: 15px;
            padding: 10px 18px;
            background: #0b4da2;
            color: #fff;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
            width: 100%;
        }

        button[type=submit]:hover {
            background: #0950a0;
        }

        .pesan {
            margin-bottom: 15px;
            padding: 10px;
            background: #d4edda;
            color: #155724;
            border-radius: 8px;
            text-align: center;
        }

        a.back-link {
            display: inline-block;
            margin-top: 15px;
            text-decoration: none;
            color: #0b4da2;
        }
    </style>
</head>

<body>
    <div class="header">
        <div class="kiri">
            <button class="btn-back" onclick="location.href='pelajar_adminpage.php'">
                <i class="fa fa-arrow-left"></i>
            </button>
            <strong>Kemaskini Pelajar</strong>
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

    <div class="container">
        <h2>Kemaskini Pelajar</h2>

        <?php if ($pesan): ?><div class="pesan"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>

        <form method="POST" id="kemaskiniForm">
            <label>Nama Penuh</label>
            <input type="text" value="<?= htmlspecialchars($pelajar['nama_penuh']) ?>" readonly>

            <label>No KP</label>
            <input type="text" value="<?= htmlspecialchars($pelajar['no_ic']) ?>" readonly>

            <label>Tahun</label>
            <select name="tahun" required>
                <option value="">-- Pilih Tahun --</option>
                <?php foreach ($tahun_options as $t): ?>
                    <option value="<?= $t ?>" <?= $pelajar['tahun'] == $t ? 'selected' : '' ?>><?= $t ?></option>
                <?php endforeach; ?>
            </select>

            <label>Kelas</label>
            <select name="kelas" required>
                <option value="">-- Pilih Kelas --</option>
                <?php foreach ($kelas_options as $kls): ?>
                    <option value="<?= $kls ?>" <?= $pelajar['kelas'] == $kls ? 'selected' : '' ?>><?= $kls ?></option>
                <?php endforeach; ?>
            </select>

            <label>Nama Penjaga</label>
            <input type="text" name="nama_penjaga" value="<?= htmlspecialchars($pelajar['nama_penjaga']) ?>" required>

            <label>No. Tel Penjaga</label>
            <input type="text" name="no_tel_penjaga" value="<?= htmlspecialchars($pelajar['no_tel_penjaga']) ?>" required maxlength="12">

            <button type="submit" name="simpan">Simpan Perubahan</button>
        </form>
    </div>

    <script>
        document.getElementById('kemaskiniForm').addEventListener('submit', function(e) {
            const nama = this.nama_penuh.value.trim();
            const no_ic = this.no_ic.value.trim();
            const tahun = this.tahun.value.trim();
            const no_tel = this.no_tel_penjaga.value.trim();

            if (nama === '') {
                alert('Sila masukkan nama penuh');
                e.preventDefault();
                return;
            }
            if (!/^\d{12}$/.test(no_ic)) {
                alert('No KP mesti 12 digit nombor');
                e.preventDefault();
                return;
            }
            if (!/^\d+$/.test(tahun) || tahun < 1 || tahun > 12) {
                alert('Tahun tidak sah');
                e.preventDefault();
                return;
            }
            if (!/^\d+$/.test(no_tel)) {
                alert('No Tel Penjaga mesti nombor');
                e.preventDefault();
                return;
            }
        });
    </script>

    <script src="includes/notif.js"></script>
</body>

</html>