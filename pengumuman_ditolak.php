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

/* ===== PROSES TOLAK ===== */
$ralat = "";
if (isset($_POST['tolak'])) {

    $alasan = mysqli_real_escape_string($sambung, $_POST['alasan'] ?? '');

    $update = mysqli_query($sambung, "
        UPDATE pengumuman 
        SET status='ditolak', alasan_tolak='$alasan'
        WHERE id_pengumuman=$id_pengumuman
    ");

    if ($update) {
        header("Location: pengumuman_adminpage.php?view=arkib");
        exit();
    } else {
        $ralat = "Gagal menolak pengumuman.";
    }
}
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Tolak Pengumuman | MyKoku</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: linear-gradient(120deg, #e74c3c, #c0392b);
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
            color: #e74c3c;
            /* merah untuk reject */
            margin-bottom: 8px;
        }

        .tajuk {
            font-weight: 600;
            margin-bottom: 12px;
            color: #333;
        }

        .isi {
            background: #fdecea;
            /* merah muda lembut */
            color: #c0392b;
            padding: 14px;
            border-radius: 12px;
            font-size: 14px;
            margin-bottom: 20px;
            text-align: left;
        }

        .warning-box {
            background: #fdecea;
            /* merah muda */
            color: #c0392b;
            /* merah teks */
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

        textarea {
            width: 100%;
            padding: 10px;
            border-radius: 10px;
            border: 1px solid #ccc;
            margin-bottom: 15px;
            font-family: 'Poppins', sans-serif;
            resize: vertical;
            min-height: 80px;
        }

        .btn {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            cursor: pointer;
        }

        .btn-tolak {
            background: #e74c3c;
            color: #fff;
        }

        .btn-tolak:hover {
            background: #c0392b;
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
        <h2>Tolak Pengumuman</h2>
        <div class="tajuk"><?= htmlspecialchars($pengumuman['tajuk_pengumuman']) ?></div>

        <div class="isi">
            <?= nl2br(htmlspecialchars($pengumuman['kandungan'])) ?><br><br>
            <small>Dicipta oleh: <b><?= htmlspecialchars($pengumuman['nama_penuh']) ?></b></small>
        </div>

        <div class="warning-box">
            Pengumuman ini akan <b>DITOLAK</b> dan dipindahkan ke Arkib.
        </div>

        <?php if ($ralat != ""): ?>
            <div class="error"><?= $ralat ?></div>
        <?php endif; ?>

        <button type="submit" name="tolak" class="btn btn-tolak">
            ✖ Tolak Pengumuman
        </button>

        <button type="button" class="btn btn-batal"
            onclick="location.href='pengumuman_adminpage.php?view=menunggu'">
            Batal
        </button>
    </div>

</body>

</html>