<?php
session_start();

/* ================== KAWALAN AKSES ================== */
if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login_admin.php");
    exit();
}

/* ================== SAMBUNG DATABASE ================== */
require '../db.php';

/* ================== DAPATKAN ID ================== */
$id_pengguna = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_pengguna <= 0) {
    header("Location: pelajar_adminpage.php");
    exit();
}

/* ================== DATA PELAJAR ================== */
$sql = mysqli_query($sambung, "
    SELECT nama_penuh 
    FROM pengguna 
    WHERE id_pengguna = $id_pengguna 
      AND peranan = 'pelajar'
");
$pelajar = mysqli_fetch_assoc($sql);

if (!$pelajar) {
    header("Location: pelajar_adminpage.php");
    exit();
}

$ralat = "";

/* ================== PROSES NYAH-AKTIF ================== */
if (isset($_POST['nyahaktif'])) {

    mysqli_begin_transaction($sambung);

    try {

        /* 1️⃣ Nyahaktif akaun pelajar */
        $result = mysqli_query($sambung, "
            UPDATE pengguna 
            SET status_akaun = 'nyahaktif' 
            WHERE id_pengguna = $id_pengguna
        ");

        if (!$result) {
            die("SQL Error: " . mysqli_error($sambung));
        }

        /* 2️⃣ Nyahaktif semua keahlian kokurikulum */
        mysqli_query($sambung, "
            UPDATE koku_pelajar 
            SET status_keahlian = 'tidak_aktif'
            WHERE id_pelajar = $id_pengguna
        ");

        mysqli_commit($sambung);
        $_SESSION['msg_berjaya'] = "Pelajar berjaya dinyahaktifkan.";
        header("Location: pelajar_adminpage.php");
        exit();
    } catch (Exception $e) {
        mysqli_rollback($sambung);
        $ralat = "Gagal nyahaktif pelajar: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Nyahaktif Akaun Pelajar | MyKoku</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        body {
            background: linear-gradient(120deg, #636e72, #2d3436);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0;
            font-family: Poppins;
        }

        .card {
            background: #fff;
            width: 420px;
            padding: 30px;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, .25);
        }

        h2 {
            text-align: center;
            color: #2d3436
        }

        .nama {
            text-align: center;
            font-weight: 500;
            margin-bottom: 20px
        }

        .warning {
            background: #f4f6f8;
            padding: 12px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
        }

        .btn {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
        }

        .btn-nyah {
            background: #7f8c8d;
            color: #fff;
        }

        .btn-batal {
            background: #0984e3;
            color: #fff;
            margin-top: 10px;
        }
    </style>
</head>

<body>

    <div class="card">
        <h2>Nyahaktif Akaun Pelajar</h2>

        <div class="nama"><?= htmlspecialchars($pelajar['nama_penuh']) ?></div>

        <div class="warning">
            Pelajar ini telah <b>PINDAH SEKOLAH</b>.<br>
            Akaun akan dinyahaktif dan semua keahlian kokurikulum akan ditutup.
        </div>

        <?php if ($ralat): ?>
            <div class="warning"><?= $ralat ?></div>
        <?php endif; ?>

        <form method="POST">
            <button type="submit" name="nyahaktif" class="btn btn-nyah">
                Ya, Nyahaktif Pelajar
            </button>

            <button type="button" class="btn btn-batal"
                onclick="location.href='pelajar_adminpage.php'">
                Batal
            </button>
        </form>
    </div>

</body>

</html>