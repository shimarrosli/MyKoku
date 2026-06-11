<?php
session_start();

// Hanya admin biasa boleh padam
if ($_SESSION['peranan'] != 'admin') {
    die("Akses ditolak.");
}

// Sambung database
require '../db.php';

// Ambil ID admin
$id_admin = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_admin > 0) {
    // Semak wujud dan peranan admin
    $sql_check = "SELECT peranan FROM pengguna WHERE id_pengguna = ?";
    $stmt_check = mysqli_prepare($sambung, $sql_check);
    mysqli_stmt_bind_param($stmt_check, "i", $id_admin);
    mysqli_stmt_execute($stmt_check);
    $result_check = mysqli_stmt_get_result($stmt_check);
    $data = mysqli_fetch_assoc($result_check);

    if ($data && $data['peranan'] == 'super_admin') {
        // Tukar balik jadi guru
        $sql_update = "UPDATE pengguna SET peranan='guru' WHERE id_pengguna=?";
        $stmt_update = mysqli_prepare($sambung, $sql_update);
        mysqli_stmt_bind_param($stmt_update, "i", $id_admin);
        if (!mysqli_stmt_execute($stmt_update)) {
            die("Gagal update peranan: " . mysqli_error($sambung));
        }
    } else {
        die("ID tidak wujud atau bukan admin.");
    }
} else {
    die("ID tidak sah.");
}

// Redirect ke profil admin
header("Location: profil_admin.php");
exit();
