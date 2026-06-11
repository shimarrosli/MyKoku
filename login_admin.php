<?php
session_start();

/* ================= SAMBUNGAN PANGKALAN DATA ================= */
require '../db.php';

/* ================= PROSES LOG MASUK ================= */
$ralat = "";

if (isset($_POST['logmasuk'])) {

    $no_ic = $_POST['no_ic'];
    $kata_laluan = $_POST['kata_laluan'];

    // ===== NORMALISASI IC (NOMBOR SAHAJA) =====
    $no_ic_input = preg_replace('/[^0-9]/', '', $no_ic);

    // ===== VALIDASI PANJANG IC =====
    if (strlen($no_ic_input) != 12) {
        $ralat = "No. IC mesti 12 digit";
    } else {

        // ===== QUERY KE DATABASE =====
        $sql = "SELECT * FROM pengguna 
                WHERE no_ic = ?
                AND peranan = 'admin'";

        $stmt = mysqli_prepare($sambung, $sql);
        mysqli_stmt_bind_param($stmt, "s", $no_ic_input);
        mysqli_stmt_execute($stmt);
        $hasil = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($hasil) == 1) {
            $data = mysqli_fetch_assoc($hasil);

            if (password_verify($kata_laluan, $data['kata_laluan'])) {

                $_SESSION['id_pengguna'] = $data['id_pengguna'];
                $_SESSION['no_ic'] = $data['no_ic'];
                $_SESSION['peranan'] = $data['peranan'];

                header("Location: dashboard_admin.php");
                exit();
            } else {
                $ralat = "No. IC atau kata laluan tidak sah";
            }
        } else {
            $ralat = "No. IC atau kata laluan tidak sah";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Log Masuk Admin | MyKoku</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        body {
            margin: 0;
            height: 100vh;
            background: url('bg.jpg') no-repeat center center/cover;
            display: flex;
            justify-content: center;
            align-items: center;
            font-family: 'Poppins', sans-serif;
        }

        .kotak-logmasuk {
            background: #b6b6b6ff;
            width: 360px;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
        }

        .logo-sekolah {
            width: 90px;
            margin-bottom: 10px;
        }

        .link-bawah {
            margin-top: 15px;
            font-size: 13px;
        }

        .link-bawah a {
            color: #0d47a1;
            text-decoration: none;
            font-weight: 500;
        }

        .link-bawah a:hover {
            text-decoration: underline;
        }

        input {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border-radius: 20px;
            border: none;
            box-sizing: border-box;
        }

        /* ===== FOOTER ===== */
        .footer {
            text-align: center;
            font-size: 12px;
            margin-top: 18px;
            color: #777;
        }

        button {
            width: 100%;
            padding: 10px;
            border-radius: 20px;
            border: none;
            margin-top: 10px;
            cursor: pointer;
        }

        .btn-logmasuk {
            background: #1565C0;
            color: white;
        }

        .btn-padam {
            background: #555;
            color: white;
        }

        .password-box {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #555;
        }

        .lupa {
            display: block;
            margin-top: 10px;
            font-size: 13px;
            color: #1565C0;
            text-decoration: none;
        }

        .mesej-ralat {
            background: #ffebee;
            color: #c62828;
            padding: 10px;
            border-radius: 10px;
            font-size: 14px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
    </style>

    <script>
        function togglePassword() {
            var input = document.getElementById("kataLaluan");
            var icon = document.getElementById("iconEye");

            if (input.type === "password") {
                input.type = "text";
                icon.className = "fa fa-eye-slash";
            } else {
                input.type = "password";
                icon.className = "fa fa-eye";
            }
        }

        document.addEventListener("DOMContentLoaded", function() {
            document.querySelector(".lupa").addEventListener("click", function(e) {
                e.preventDefault();
                alert("Sila hubungi pentadbir sistem untuk menetapkan semula kata laluan.");
            });
        });
    </script>
</head>

<body>

    <form method="post" class="kotak-logmasuk">

        <img src="logo.png" class="logo-sekolah">

        <h3>MYKOKU</h3>
        <p>Portal Log Masuk Pentadbiran</p>

        <?php if ($ralat != ""): ?>
            <div class="mesej-ralat">
                <i class="fa fa-exclamation-circle"></i>
                <?= $ralat ?>
            </div>
        <?php endif; ?>

        <input type="text" name="no_ic" placeholder="No KP (12 digit tanpa -)" maxlength="12" required>

        <div class="password-box">
            <input type="password" name="kata_laluan" id="kataLaluan" placeholder="Kata Laluan" required>
            <span class="toggle-password" onclick="togglePassword()">
                <i id="iconEye" class="fa fa-eye"></i>
            </span>
        </div>

        <button type="submit" name="logmasuk" class="btn-logmasuk">Log Masuk</button>
        <button type="reset" class="btn-padam">Padam</button>
        <div class="link-bawah">
            <div>
                <a href="lupa_katalaluan_admin.php">
                    <i class="fa fa-question-circle"></i> Lupa Kata Laluan?
                </a>
            </div>
        </div>
        <div class="footer">
            © <?= date('Y') ?> MyKoKu
        </div>
    </form>

</body>

</html>