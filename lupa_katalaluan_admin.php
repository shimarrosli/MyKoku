<?php
session_start();

/* ================= SAMBUNG DATABASE ================= */
require '../db.php';

$ralat = "";
$berjaya = "";

/* ================= LANGKAH 1 : SAH IC ADMIN ================= */
if (isset($_POST['sah_ic'])) {

    // Ambil input terus tanpa ubah apa-apa selain nombor
    $no_ic_input = preg_replace('/[^0-9]/', '', $_POST['no_ic']); // Hanya nombor

    // Pastikan panjang 12 digit
    if (strlen($no_ic_input) != 12) {
        $ralat = "No IC mesti 12 digit tanpa dash";
    } else {

        // Cari terus dalam DB ikut format **tanpa dash**
        $sql = "SELECT id_pengguna FROM pengguna 
                WHERE no_ic=? AND peranan='admin'";
        $stmt = mysqli_prepare($sambung, $sql);
        mysqli_stmt_bind_param($stmt, "s", $no_ic_input);
        mysqli_stmt_execute($stmt);
        $hasil = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($hasil) == 1) {
            $data = mysqli_fetch_assoc($hasil);
            $_SESSION['reset_admin_id'] = $data['id_pengguna'];
        } else {
            $ralat = "Akaun admin tidak dijumpai";
        }
    }
}

/* ================= LANGKAH 2 : RESET PASSWORD ================= */
if (isset($_POST['reset_password'])) {

    if (!isset($_SESSION['reset_admin_id'])) {
        $ralat = "Sesi tamat. Sila ulang semula.";
    } else {

        $pass1 = $_POST['password_baru'];
        $pass2 = $_POST['sah_password'];

        if ($pass1 != $pass2) {
            $ralat = "Pengesahan kata laluan tidak sepadan";
        } else {

            $hash = password_hash($pass1, PASSWORD_DEFAULT);
            $id = $_SESSION['reset_admin_id'];

            $sql = "UPDATE pengguna SET kata_laluan=? WHERE id_pengguna=?";
            $stmt = mysqli_prepare($sambung, $sql);
            mysqli_stmt_bind_param($stmt, "si", $hash, $id);
            mysqli_stmt_execute($stmt);

            unset($_SESSION['reset_admin_id']);
            $berjaya = "Kata laluan admin berjaya ditetapkan semula";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Lupa Kata Laluan Admin | MyKoku</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        body {
            margin: 0;
            height: 100vh;
            background: url('bg.jpg') no-repeat center/cover;
            display: flex;
            justify-content: center;
            align-items: center;
            font-family: 'Poppins', sans-serif;
        }

        .kotak {
            background: #b6b6b6ff;
            width: 360px;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
        }

        input,
        button {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border-radius: 20px;
            border: none;
        }

        button {
            background: #1565C0;
            color: white;
        }

        .mesej-ralat {
            background: #ffebee;
            color: #c62828;
            padding: 10px;
            border-radius: 10px;
            font-size: 14px;
        }

        .mesej-berjaya {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 10px;
            border-radius: 10px;
            font-size: 14px;
        }

        a {
            text-decoration: none;
            color: #0d47a1;
            font-size: 13px;
        }

        .password-box {
            position: relative;
            width: 100%;
        }

        .password-box input {
            width: 100%;
            box-sizing: border-box;
            padding: 10px 45px 10px 15px;
            /* kanan lebih utk icon */
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #555;
        }
    </style>
</head>

<body>

    <form method="post" class="kotak">

        <h3>Lupa Kata Laluan Admin</h3>

        <?php if ($ralat): ?>
            <div class="mesej-ralat"><?= $ralat ?></div>
        <?php endif; ?>

        <?php if ($berjaya): ?>
            <div class="mesej-berjaya">
                <?= $berjaya ?>
            </div>
        <?php endif; ?>

        <!-- LANGKAH 1 -->
        <?php if (!isset($_SESSION['reset_admin_id']) && !$berjaya): ?>
            <input type="text" name="no_ic" placeholder="No. Kad Pengenalan Admin" maxlength="12" required>
            <button type="submit" name="sah_ic">Sahkan Akaun</button>
        <?php endif; ?>

        <!-- LANGKAH 2 -->
        <?php if (isset($_SESSION['reset_admin_id']) && !$berjaya): ?>
            <div class="password-box">
                <input type="password" name="password_baru" id="passwordBaru" placeholder="Kata Laluan Baharu" required>
                <span class="toggle-password" onclick="togglePassword('passwordBaru', 'icon1')">
                    <i id="icon1" class="fa fa-eye"></i>
                </span>
            </div>

            <div class="password-box">
                <input type="password" name="sah_password" id="sahPassword" placeholder="Sahkan Kata Laluan" required>
                <span class="toggle-password" onclick="togglePassword('sahPassword', 'icon2')">
                    <i id="icon2" class="fa fa-eye"></i>
                </span>
            </div>
            <button type="submit" name="reset_password">Reset Kata Laluan</button>
        <?php endif; ?>

        <br>
        <a href="login_admin.php">← Kembali ke Log Masuk</a>

    </form>
    <script>
        function togglePassword(inputId, iconId) {
            var input = document.getElementById(inputId);
            var icon = document.getElementById(iconId);

            if (input.type === "password") {
                input.type = "text";
                icon.className = "fa fa-eye-slash";
            } else {
                input.type = "password";
                icon.className = "fa fa-eye";
            }
        }
    </script>

</body>

</html>