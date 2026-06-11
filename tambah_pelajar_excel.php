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

$msg = $ralat = "";

/* ================== PROSES EXCEL ================== */
if (isset($_POST['import'])) {

    if ($_FILES['fail_excel']['name'] == "") {
        $ralat = "Sila pilih fail Excel";
    } else {

        $spreadsheet = IOFactory::load($_FILES['fail_excel']['tmp_name']);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();

        $errors = []; // untuk simpan row yang salah

        foreach ($rows as $index => $data) {

            // Skip header
            if ($index == 0) continue;

            // Ambil semua data, trim
            $no_ic          = isset($data[0]) ? trim($data[0]) : '';
            $nama_penuh     = isset($data[1]) ? trim($data[1]) : '';
            $emel           = isset($data[2]) ? trim($data[2]) : '';
            $kelas          = isset($data[3]) ? trim($data[3]) : '';
            $nama_penjaga   = isset($data[4]) ? trim($data[4]) : '';
            $no_tel_penjaga = isset($data[5]) ? trim($data[5]) : '';

            // Jika row sepenuhnya kosong → skip
            if ($no_ic == "" && $nama_penuh == "" && $emel == "" && $kelas == "" && $nama_penjaga == "" && $no_tel_penjaga == "") {
                continue;
            }

            // Mulakan array untuk simpan error row ini
            $row_errors = [];

            // ===== Validasi setiap field =====
            if ($no_ic == "") {
                $row_errors[] = "IC kosong";
            } else {

                // ❌ Tolak IC yang ada dash
                if (strpos($no_ic, '-') !== false) {
                    $row_errors[] = "IC mesti tanpa dash (-)";
                }

                // ✔️ Mesti 12 digit nombor
                if (!preg_match('/^[0-9]{12}$/', $no_ic)) {
                    $row_errors[] = "IC mesti 12 digit nombor";
                }

                // ✔️ Validasi tarikh lahir dalam IC
                if (count($row_errors) == 0) {
                    $yy = substr($no_ic, 0, 2);
                    $mm = substr($no_ic, 2, 2);
                    $dd = substr($no_ic, 4, 2);

                    $tahun_penuh = ($yy <= date('y')) ? "20$yy" : "19$yy";

                    if (!checkdate((int)$mm, (int)$dd, (int)$tahun_penuh)) {
                        $row_errors[] = "Tarikh lahir dalam IC tidak sah";
                    }
                }
            }

            if ($nama_penuh == "") $row_errors[] = "Nama penuh kosong";
            if ($emel == "") $row_errors[] = "Emel kosong";
            if ($kelas == "") $row_errors[] = "Kelas kosong";
            if ($nama_penjaga == "") $row_errors[] = "Nama penjaga kosong";
            if ($no_tel_penjaga == "") $row_errors[] = "No telefon penjaga kosong";

            // Jika ada error, simpan dan skip row
            if (count($row_errors) > 0) {
                $errors[] = "Row " . ($index + 1) . " : " . implode(", ", $row_errors) . ". Data diabaikan.";
                continue;
            }

            // ===== TARIKH LAHIR & TAHUN dari IC =====
            $yy = substr($no_ic, 0, 2);
            $mm = substr($no_ic, 2, 2);
            $dd = substr($no_ic, 4, 2);

            $tahun_penuh = ($yy <= date('y')) ? "20$yy" : "19$yy";
            $tarikh_lahir = "$tahun_penuh-$mm-$dd";

            $umur = date('Y') - $tahun_penuh;

            if ($umur == 10) $tahun = 4;
            elseif ($umur == 11) $tahun = 5;
            elseif ($umur == 12) $tahun = 6;
            else {
                $errors[] = "Row " . ($index + 1) . " umur tidak sesuai (" . $umur . " tahun). Data diabaikan.";
                continue;
            }

            // ===== CHECK DUPLICATE DALAM DATABASE =====

            // IC
            $cek_ic = mysqli_query(
                $sambung,
                "SELECT id_pengguna FROM pengguna WHERE no_ic = '$no_ic'"
            );
            if (mysqli_num_rows($cek_ic) > 0) {
                $errors[] = "Row " . ($index + 1) . " IC telah wujud dalam sistem.";
                continue;
            }

            // Emel
            $cek_emel = mysqli_query(
                $sambung,
                "SELECT id_pengguna FROM pengguna WHERE emel = '$emel'"
            );
            if (mysqli_num_rows($cek_emel) > 0) {
                $errors[] = "Row " . ($index + 1) . " emel telah digunakan.";
                continue;
            }

            // Kata laluan
            $kata_laluan = password_hash($no_ic, PASSWORD_DEFAULT);

            // INSERT pengguna
            mysqli_query($sambung, "
        INSERT INTO pengguna
        (no_ic, nama_penuh, emel, tarikh_lahir, peranan, status_akaun, kata_laluan)
        VALUES
        ('$no_ic', '$nama_penuh', '$emel', '$tarikh_lahir', 'pelajar', 'aktif', '$kata_laluan')");

            $id_pengguna = mysqli_insert_id($sambung);
            if ($id_pengguna == 0) continue;

            // INSERT pelajar
            mysqli_query($sambung, "
        INSERT INTO pelajar
        (id_pengguna, kelas, tahun, nama_penjaga, no_tel_penjaga)
        VALUES
        ('$id_pengguna', '$kelas', '$tahun', '$nama_penjaga', '$no_tel_penjaga')
    ");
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
            <button class="btn-back" onclick="location.href='tambah_pelajar_pilihan.php'">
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
            <h2>Import Pelajar Menggunakan Excel</h2><br>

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
                <a href="template_pelajar.xlsx" download class="btn-simpan">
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