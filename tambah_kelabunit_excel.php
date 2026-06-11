<?php
session_start();

require '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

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

$ralat = $msg = "";

/* ================== PROSES EXCEL ================== */
if (isset($_POST['import'])) {

    if ($_FILES['fail_excel']['name'] == "") {
        $ralat = "Sila pilih fail Excel (.xlsx)";
    } else {

        $tmpFile = $_FILES['fail_excel']['tmp_name'];

        try {
            $spreadsheet = IOFactory::load($tmpFile);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            $count_sukses = 0;
            $count_gagal = 0;

            $log_gagal = [];

            foreach ($rows as $index => $row) {

                // Skip header
                if ($index === 0) continue;

                // Validasi kolum wajib
                if (empty($row[0]) || empty($row[1])) {
                    $count_gagal++;
                    $log_gagal[] = "Baris " . ($index + 1) . ": Data tidak lengkap";
                    continue;
                }

                $nama_unit  = mysqli_real_escape_string($sambung, trim($row[0]));
                $jenis_unit = mysqli_real_escape_string($sambung, trim($row[1]));
                $status_unit = !empty($row[2])
                    ? mysqli_real_escape_string($sambung, trim($row[2]))
                    : 'aktif';

                // Elak duplicate unit
                $semak = mysqli_query($sambung, "
        SELECT id_unit FROM unit_koku
        WHERE nama_unit = '$nama_unit' AND jenis_unit = '$jenis_unit'
    ");

                if (mysqli_num_rows($semak) > 0) {
                    $count_gagal++;
                    $log_gagal[] = "Baris " . ($index + 1) . ": Unit telah wujud";
                    continue;
                }

                // Insert unit
                $insert = mysqli_query($sambung, "
        INSERT INTO unit_koku (nama_unit, jenis_unit, status_unit)
        VALUES ('$nama_unit', '$jenis_unit', '$status_unit')
    ");

                if ($insert) {
                    $count_sukses++;
                } else {
                    $count_gagal++;
                    $log_gagal[] = "Baris " . ($index + 1) . ": Gagal simpan ke DB";
                }
            }

            if ($count_sukses > 0) {
                $_SESSION['msg_berjaya'] = "Import berjaya. ($count_sukses unit ditambah)";
                header("Location: kelabunit_admin.php");
                exit();
            } else {
                $ralat = "Import gagal. Tiada data berjaya dimasukkan.";
            }


            $msg = "Import selesai. Berjaya: $count_sukses | Gagal: $count_gagal";
        } catch (Exception $e) {
            $ralat = "Fail Excel tidak sah atau rosak.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Import Pelajar Excel | MyKoku</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="includes/notif-style.css">
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const fileInput = document.getElementById('fail_excel');
            const fileName = document.getElementById('file-name');

            fileInput.addEventListener('change', function() {
                if (fileInput.files.length > 0) {
                    fileName.textContent = fileInput.files[0].name;
                } else {
                    fileName.textContent = "(Sila pilih fail .csv untuk import)";
                }
            });
        });
    </script>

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

        /* ===== CONTENT ===== */
        .isi {
            padding: 40px 20px;
            display: flex;
            justify-content: center;
        }

        .form-box {
            background: #ffffff;
            padding: 35px;
            border-radius: 20px;
            width: 100%;
            max-width: 600px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.12);
        }

        .form-box h2 {
            margin-bottom: 10px;
            color: #1c6ed5;
        }

        /* ===== ERROR MESSAGE ===== */
        .msg-ralat {
            background: #ffe6e6;
            color: #842029;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        /* ===== BUTTON ===== */
        .btn-simpan {
            background: linear-gradient(135deg, #6c5ce7, #00b894);
            color: #fff;
            padding: 12px 22px;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 600;
            font-size: 15px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.25);
            transition: 0.3s;
            display: inline-block;
            text-decoration: none;
        }

        .btn-simpan:hover {
            transform: translateY(-2px);
            opacity: 0.95;
        }

        /* ===== FILE UPLOAD ===== */
        .custom-file-upload {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 16px;
            cursor: pointer;
            background: #feca57;
            color: #2d3436;
            border-radius: 10px;
            font-weight: 500;
            font-size: 14px;
            border: 1px solid #f9ca24;
            transition: 0.2s;
        }

        .custom-file-upload:hover {
            background: #f9ca24;
        }

        .custom-file-upload input[type="file"] {
            display: none;
        }

        #file-name {
            margin-left: 10px;
            font-style: italic;
            color: #636e72;
            font-size: 13px;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 600px) {
            .header {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }
        }
    </style>
</head>

<body>
    <div class="header">
        <div class="kiri">
            <button class="btn-back" onclick="location.href='tambah_kelabunit_pilihan.php'">
                <i class="fa fa-arrow-left"></i>
            </button>
            <strong>Import Pelajar (Excel)</strong>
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

            <h2>Import Kelab Unit Menggunakan Excel</h2><br>

            <?php if ($ralat): ?>
                <div class="msg-ralat"><?= $ralat ?></div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="msg-ralat">
                    <ul>
                        <?php foreach ($errors as $e): ?>
                            <li><?= htmlspecialchars($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <p>📌 Sila muat turun template sebelum isi data:</p><br>
                <a href="template_kelabunit.xlsx" download class="btn-simpan">
                    <i class="fa fa-download" style="margin-right:5px;"></i>
                    Muat Turun Template Excel
                </a><br><br>

                <label class="custom-file-upload">
                    <i class="fa fa-file-excel-o" style="margin-right:5px;"></i> Pilih Fail Excel
                    <input type="file" id="fail_excel" name="fail_excel" accept=".xlsx" required>
                </label>
                <span id="file-name" style="margin-left:10px; font-style:italic;">
                    (Sila pilih fail .xlsx untuk import)
                </span>
                <br>

                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 20px;">
                    <button type="submit" name="import" class="btn-simpan">
                        <i class="fa fa-upload" style="margin-right:8px;"></i> Muat Naik
                    </button>

                    <a href="pelajar_adminpage.php" class="btn-simpan" style="background: #646d71;">
                        <i class="fa fa-arrow-left" style="margin-right:5px;"></i> Kembali Pelajar
                    </a>
                </div>

            </form>

        </div>
    </div>

    <script src="includes/notif.js"></script>
</body>

</html>