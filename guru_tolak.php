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
if (isset($_POST['tolak'])) {

    $alasan = mysqli_real_escape_string(
        $sambung,
        $_POST['alasan'] ?? ''
    );

    // Update status jadi ditolak
    $update = mysqli_query($sambung, "
        UPDATE pengguna 
        SET status_akaun='ditolak'
        WHERE id_pengguna=$id_pengguna
    ");

    if ($update) {
        header("Location: guru_adminpage.php");
        exit();
    } else {
        $ralat = "Gagal menolak permohonan.";
    }
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>Tolak Permohonan Guru | MyKoku</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        *{
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body{
            background: linear-gradient(120deg,#c0392b,#8e1b10);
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
            color: #c0392b;
            margin-bottom: 8px;
        }

        .nama{
            text-align: center;
            font-weight: 500;
            margin-bottom: 20px;
            color: #555;
        }

        .warning{
            background: #fdecea;
            color: #c0392b;
            padding: 12px;
            border-radius: 10px;
            font-size: 14px;
            text-align: center;
            margin-bottom: 20px;
        }

        textarea{
            width: 100%;
            min-height: 90px;
            padding: 12px;
            border-radius: 10px;
            border: 1px solid #ccc;
            resize: none;
            outline: none;
        }

        textarea:focus{
            border-color: #c0392b;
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

        .btn-tolak{
            background: #c0392b;
            color: #fff;
        }

        .btn-tolak:hover{
            background: #a93226;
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
    <h2>Tolak Permohonan Guru</h2>
    <div class="nama"><?= $guru['nama_penuh'] ?></div>

    <div class="warning">
        Permohonan guru ini akan <b>DITOLAK</b> dan tidak boleh log masuk.
    </div>

    <?php if ($ralat != ""): ?>
        <div class="warning"><?= $ralat ?></div>
    <?php endif; ?>

    <form method="POST">

        <button type="submit" name="tolak" class="btn btn-tolak">
            Ya, Tolak Permohonan
        </button>

        <button type="button" class="btn btn-batal"
                onclick="location.href='guru_adminpage.php'">
            Batal
        </button>
    </form>
</div>

</body>
</html>
