<?php
session_start();
if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login_admin.php");
    exit();
}

require '../db.php';

$id_pengguna = $_GET['id'] ?? 0;

// Dapatkan nama guru
$sql = mysqli_query($sambung, "
    SELECT nama_penuh 
    FROM pengguna 
    WHERE id_pengguna = $id_pengguna
");
$guru = mysqli_fetch_assoc($sql);

$ralat = "";
if (isset($_POST['nyahaktif'])) {

    $update = mysqli_query($sambung, "
        UPDATE pengguna 
        SET status_akaun='nyahaktif' 
        WHERE id_pengguna=$id_pengguna
    ");

    if ($update) {
        header("Location: guru_adminpage.php");
        exit();
    } else {
        $ralat = "Gagal nyahaktif akaun guru.";
    }
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>Nyahaktif Akaun Guru | MyKoku</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        *{
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body{
            background: linear-gradient(120deg,#7f8c8d,#2c3e50);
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
        }

        h2{
            text-align: center;
            color: #2c3e50;
            margin-bottom: 8px;
        }

        .nama{
            text-align: center;
            font-weight: 500;
            margin-bottom: 20px;
            color: #555;
        }

        .warning{
            background: #f4f6f8;
            color: #2c3e50;
            padding: 12px;
            border-radius: 10px;
            font-size: 14px;
            text-align: center;
            margin-bottom: 20px;
        }

        .btn{
            width: 100%;
            padding: 12px;
            margin-top: 15px;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            cursor: pointer;
        }

        .btn-nyah{
            background: #7f8c8d;
            color: #fff;
        }

        .btn-nyah:hover{
            background: #707b7c;
        }

        .btn-batal{
            background: #3498db;
            color: #fff;
            margin-top: 10px;
        }

        .btn-batal:hover{
            background: #2e86c1;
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
    <h2>Nyahaktif Akaun Guru</h2>
    <div class="nama"><?= $guru['nama_penuh'] ?></div>

    <div class="warning">
        Akaun guru ini akan <b>DINYAH-AKTIFKAN</b> dan tidak boleh log masuk.
    </div>

    <?php if ($ralat != ""): ?>
        <div class="warning"><?= $ralat ?></div>
    <?php endif; ?>

    <form method="POST">
        <button type="submit" name="nyahaktif" class="btn btn-nyah">
            Ya, Nyahaktif Akaun
        </button>

        <button type="button" class="btn btn-batal"
                onclick="location.href='guru_adminpage.php'">
            Batal
        </button>
    </form>
</div>

</body>
</html>
