<?php
session_start();

if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login_admin.php");
    exit();
}

require '../db.php';

$id_pengumuman = $_GET['id'] ?? 0;

/* ===== DAPATKAN MAKLUMAT PENGUMUMAN ===== */
$sql = mysqli_query($sambung, "
    SELECT p.tajuk_pengumuman, p.kandungan, u.nama_penuh 
    FROM pengumuman p
    JOIN pengguna u ON p.dicipta_oleh = u.id_pengguna
    WHERE p.id_pengumuman = $id_pengumuman
");
$pengumuman = mysqli_fetch_assoc($sql);

if (!$pengumuman) {
    die("Data pengumuman tidak dijumpai");
}

/* ===== PROSES LULUS ===== */
$ralat = "";
if (isset($_POST['lulus'])) {

    $update = mysqli_query($sambung, "
        UPDATE pengumuman 
        SET status='lulus'
        WHERE id_pengumuman=$id_pengumuman
    ");

    if ($update) {
        header("Location: pengumuman_adminpage.php?view=aktif");
        exit();
    } else {
        $ralat = "Gagal meluluskan pengumuman.";
    }
}
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Kelulusan Pengumuman | MyKoku</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: linear-gradient(120deg, #27ae60, #1e8449);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0;
        }

        .card {
            background: #fff;
            width: 480px;
            padding: 30px;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, .25);
            animation: fadeIn .4s ease;
            text-align: center;
        }

        h2 {
            color: #27ae60;
            /* hijau untuk lulus */
            margin-bottom: 8px;
        }

        .tajuk {
            font-weight: 600;
            margin-bottom: 12px;
            color: #333;
        }

        .isi {
            background: #f0f8f0;
            /* hijau muda lembut */
            color: #1e8449;
            padding: 14px;
            border-radius: 12px;
            font-size: 14px;
            margin-bottom: 20px;
            text-align: left;
        }

        .success-box {
            background: #eafaf1;
            /* hijau muda */
            color: #27ae60;
            /* hijau teks */
            padding: 14px;
            border-radius: 12px;
            font-size: 14px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .error {
            background: #fdecea;
            color: #c0392b;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .btn {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            cursor: pointer;
        }

        .btn-lulus {
            background: #27ae60;
            color: #fff;
        }

        .btn-lulus:hover {
            background: #219150;
        }

        .btn-batal {
            background: #7f8c8d;
            color: #fff;
            margin-top: 10px;
        }

        .btn-batal:hover {
            background: #707b7c;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(8px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body>

    <div class="card">
        <h2>Kelulusan Pengumuman</h2>
        <div class="tajuk"><?= htmlspecialchars($pengumuman['tajuk_pengumuman']) ?></div>

        <div class="isi">
            <?= nl2br(htmlspecialchars($pengumuman['kandungan'])) ?><br><br>
            <small>Dicipta oleh: <b><?= htmlspecialchars($pengumuman['nama_penuh']) ?></b></small>
        </div>

        <div class="success-box">
            Pengumuman ini akan <b>DILULUSKAN</b> dan akan muncul pada tab Aktif.
        </div>

        <?php if ($ralat != ""): ?>
            <div class="error"><?= $ralat ?></div>
        <?php endif; ?>

        <form method="POST">
            <button type="submit" name="lulus" class="btn btn-lulus">
                ✔ Ya, Luluskan Pengumuman
            </button>

            <button type="button" class="btn btn-batal"
                onclick="location.href='pengumuman_adminpage.php?view=menunggu'">
                Batal
            </button>
        </form>
    </div>

</body>

</html>