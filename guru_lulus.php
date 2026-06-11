<?php
session_start();

if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login_admin.php");
    exit();
}

require '../db.php';

$id_pengguna = $_GET['id'] ?? 0;

/* ===== DAPATKAN MAKLUMAT GURU ===== */
$sql = mysqli_query($sambung, "
    SELECT nama_penuh 
    FROM pengguna 
    WHERE id_pengguna = $id_pengguna
");
$guru = mysqli_fetch_assoc($sql);

if (!$guru) {
    die("Data guru tidak dijumpai");
}

/* ===== PROSES LULUS ===== */
$ralat = "";
if (isset($_POST['lulus'])) {

    $update = mysqli_query($sambung, "
        UPDATE pengguna 
        SET status_akaun='aktif', peranan='guru'
        WHERE id_pengguna=$id_pengguna
    ");

    if ($update) {
        header("Location: guru_adminpage.php");
        exit();
    } else {
        $ralat = "Gagal mengaktifkan akaun guru.";
    }
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>Kelulusan Akaun Guru | MyKoku</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        *{
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body{
            background: linear-gradient(120deg,#27ae60,#1e8449);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0;
        }

        .card{
            background: #fff;
            width: 420px;
            padding: 30px;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(0,0,0,.25);
            animation: fadeIn .4s ease;
            text-align: center;
        }

        h2{
            color: #27ae60;
            margin-bottom: 8px;
        }

        .nama{
            font-weight: 500;
            margin-bottom: 20px;
            color: #555;
        }

        .success-box{
            background: #eafaf1;
            color: #1e8449;
            padding: 14px;
            border-radius: 12px;
            font-size: 14px;
            margin-bottom: 20px;
        }

        .error{
            background: #fdecea;
            color: #c0392b;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .btn{
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            cursor: pointer;
        }

        .btn-lulus{
            background: #27ae60;
            color: #fff;
        }

        .btn-lulus:hover{
            background: #219150;
        }

        .btn-batal{
            background: #7f8c8d;
            color: #fff;
            margin-top: 10px;
        }

        .btn-batal:hover{
            background: #707b7c;
        }

        @keyframes fadeIn{
            from{
                opacity: 0;
                transform: translateY(8px);
            }
            to{
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body>

<div class="card">
    <h2>Kelulusan Akaun Guru</h2>
    <div class="nama"><?= htmlspecialchars($guru['nama_penuh']) ?></div>

    <div class="success-box">
        Akaun guru ini akan <b>DILULUSKAN</b> dan boleh log masuk ke sistem.
    </div>

    <?php if ($ralat != ""): ?>
        <div class="error"><?= $ralat ?></div>
    <?php endif; ?>

    <form method="POST">
        <button type="submit" name="lulus" class="btn btn-lulus">
            ✔ Ya, Luluskan Akaun
        </button>

        <button type="button" class="btn btn-batal"
                onclick="location.href='guru_adminpage.php'">
            Batal
        </button>
    </form>
</div>

</body>
</html>
