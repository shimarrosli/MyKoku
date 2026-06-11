<?php
session_start();

/* ================== SAMBUNG DATABASE ================== */
require '../db.php';

/* ================== PROSES LOGIN ================== */
$ralat = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Ambil input dari form
    // Ambil input dari form
    $no_ic_input = isset($_POST['ic']) ? trim($_POST['ic']) : '';
    $password_input = isset($_POST['password']) ? trim($_POST['password']) : '';

    // Semak kosong
    if (empty($no_ic_input) || empty($password_input)) {
        $ralat = "Sila isi IC dan kata laluan.";
    } else {

        // Pastikan IC bersih 12 digit tanpa dash
        $no_ic = preg_replace("/[^0-9]/", "", $no_ic_input); // buang simbol/dash
        if (strlen($no_ic) != 12) {
            $ralat = "No Kad Pengenalan mesti 12 digit.";
        } else {
            // Prepared statement untuk cari pengguna
            $stmt = mysqli_prepare($sambung, "SELECT id_pengguna, nama_penuh, peranan, kata_laluan
                                           FROM pengguna
                                           WHERE no_ic = ? AND peranan = 'pelajar' AND status_akaun = 'aktif'");
            mysqli_stmt_bind_param($stmt, "s", $no_ic);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) == 1) {
                $user = mysqli_fetch_assoc($result);

                // Semak password hashed
                if (password_verify($password_input, $user['kata_laluan'])) {
                    $_SESSION['id_pengguna'] = $user['id_pengguna'];
                    $_SESSION['peranan'] = $user['peranan'];
                    header("Location: dashboard_pelajar.php");
                    exit();
                } else {
                    $ralat = "IC atau kata laluan salah.";
                }
            } else {
                $ralat = "IC atau kata laluan salah, atau akaun tidak aktif.";
            }

            mysqli_stmt_close($stmt);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>MyKoKu | Log Masuk Pelajar</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">


    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            min-height: 100vh;
            background: url('school.jpg') center/cover no-repeat;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        body::before {
            content: "";
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0.45);
            backdrop-filter: blur(6px);
            z-index: -1;
        }

        /* ===== CARD ===== */
        .login-box {
            width: 420px;
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(10px);
            padding: 32px 35px;
            border-radius: 18px;
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.25);
            border: 1px solid rgba(255, 255, 255, 0.35);
        }

        /* ===== HEADER ===== */
        .login-header {
            text-align: center;
            margin-bottom: 25px;
        }

        .login-header img {
            width: 70px;
            margin-bottom: 8px;
        }

        .login-header h2 {
            font-size: 26px;
            color: #072e69;
            font-weight: 900;
        }

        .login-header p {
            font-size: 13px;
            color: #2e3c7a;
            font-weight: 400;
            letter-spacing: 0.3px;
        }

        /* ===== FORM ===== */
        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 6px;
            display: block;
        }

        .form-group input {
            width: 100%;
            padding: 11px 12px;
            font-size: 14px;
            border-radius: 8px;
            border: 1px solid #ccc;
            transition: 0.2s;
            color: #1E1E1E;
            font-weight: 500;
        }

        .form-group input:focus {
            border-color: #0D47A1;
            background: #FAFCFF;
            box-shadow: 0 0 0 2px rgba(13, 71, 161, 0.15);
            outline: none;
        }

        /* ===== ERROR ===== */
        .error {
            background: #FDECEA;
            color: #B71C1C;
            padding: 10px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 15px;
            text-align: center;
        }

        /* ===== LUPA PASSWORD ===== */
        .forgot {
            text-align: right;
            margin-top: -5px;
            margin-bottom: 18px;
        }

        .forgot a {
            font-size: 13px;
            color: #0D47A1;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .forgot a:hover {
            text-decoration: underline;
        }

        ::placeholder {
            color: #9E9E9E;
            font-size: 14px;
            font-weight: 400;
        }

        /* ===== BUTTON ===== */
        .btn {
            width: 100%;
            padding: 11px;
            font-size: 14px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-login {
            background: #0D47A1;
            color: #fff;
            margin-bottom: 10px;
        }

        .btn-login:hover {
            background: #08306B;
        }

        .btn-reset {
            background: #f1f1f1;
        }

        .btn-reset:hover {
            background: #e0e0e0;
        }

        /* ===== FOOTER ===== */
        .footer {
            text-align: center;
            font-size: 12px;
            margin-top: 18px;
            color: #777;
        }

        .app-title {
            font-size: 30px;
            font-weight: 700;
            color: #0D47A1;
            letter-spacing: 1px;
            margin-bottom: 4px;
        }

        .app-subtitle {
            font-size: 12.5px;
            font-weight: 400;
            color: #8A8A8A;
            letter-spacing: 1.2px;
            text-transform: uppercase;
        }

        .password-box {
            position: relative;
            width: 100%;
        }

        .password-box input {
            width: 100%;
            padding: 11px 40px 11px 12px;
            /* ruang utk icon */
            box-sizing: border-box;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #555;
            font-size: 15px;
        }

        .toggle-password:hover {
            color: #0D47A1;
        }
    </style>
</head>

<body>

    <div class="login-box">

        <div class="login-header">
            <img src="logo.png" alt="Logo Sekolah">
            <h2 class="app-title">MyKoKu</h2>
            <p class="app-subtitle">Sistem Pengurusan Kokurikulum SK Bangi</p>
        </div>

        <!-- Papar ralat PHP -->
        <?php if ($ralat != "") { ?>
            <div class="error"><?= $ralat ?></div>
        <?php } ?>

        <form method="POST">

            <div class="form-group">
                <label>No. Kad Pengenalan</label>
                <input
                    type="text"
                    name="ic"
                    placeholder="Contoh: 050101101234"
                    maxlength="12"
                    pattern="\d{12}"
                    title="Masukkan 12 digit No Kad Pengenalan tanpa dash"
                    required>
            </div>

            <div class="form-group">
                <label>Kata Laluan</label>
                <div class="password-box">
                    <input type="password" name="password" id="password"
                        placeholder="Masukkan kata laluan" required>
                    <span class="toggle-password" onclick="togglePassword()">
                        <i id="eyeIcon" class="fa-solid fa-eye"></i>
                    </span>
                </div>
            </div>

            <div class="forgot">
                <a href="lupa_katalaluan.php">
                    <i class="fas fa-lock"></i> Lupa kata laluan?
                </a>
            </div>

            <button type="submit" class="btn btn-login">Log Masuk</button>
            <button type="reset" class="btn btn-reset">Kosongkan</button>

        </form>

        <div class="footer">
            © <?= date('Y') ?> MyKoKu
        </div>

    </div>
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById("password");
            const eyeIcon = document.getElementById("eyeIcon");

            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                eyeIcon.classList.remove("fa-eye");
                eyeIcon.classList.add("fa-eye-slash");
            } else {
                passwordInput.type = "password";
                eyeIcon.classList.remove("fa-eye-slash");
                eyeIcon.classList.add("fa-eye");
            }
        }
    </script>

</body>

</html>