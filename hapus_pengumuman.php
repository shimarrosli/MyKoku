<?php
session_start();

if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login_admin.php");
    exit();
}

require '../db.php';

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {

    mysqli_query($sambung, "
        DELETE FROM pengumuman
        WHERE id_pengumuman = $id
    ");
}

header("Location: pengumuman_admin.php?view=aktif");
exit();
?>