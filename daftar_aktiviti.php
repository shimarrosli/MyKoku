<?php
session_start();

/* ================== SAMBUNG DATABASE ================== */
require '../db.php';

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: pelajar_login.php");
    exit();
}

$id_pengguna = $_SESSION['id_pengguna'];
$id_aktiviti = $_GET['id'] ?? null;

if (!$id_aktiviti) {
    die("ID aktiviti tidak sah");
}

/* ================== AMBIL ID PENGGUNA GURU ================== */
$dataGuru = mysqli_fetch_assoc(mysqli_query($sambung, "
    SELECT g.id_pengguna
    FROM aktiviti a
    JOIN guru_unit_koku guk 
        ON a.id_unit = guk.id_unit
    JOIN guru g
        ON guk.id_guru = g.id_guru
    WHERE a.id_aktiviti = '$id_aktiviti'
    AND guk.peranan = 'penasihat'
    AND guk.status = 'aktif'
"));

/* ================== SEMAK DUPLICATE ================== */
$check = mysqli_query($sambung, "
    SELECT id_pendaftaran 
    FROM pendaftaran_aktiviti
    WHERE id_pengguna='$id_pengguna'
    AND id_aktiviti='$id_aktiviti'
");

if (mysqli_num_rows($check) > 0) {
    echo "<script>
        alert('Anda sudah mendaftar aktiviti ini');
        window.history.back();
    </script>";
    exit();
}

/* ================== INSERT DATA ================== */
$insert = mysqli_query($sambung, "
    INSERT INTO pendaftaran_aktiviti
    (
        id_aktiviti, 
        id_pengguna, 
        status_kelulusan, 
        status_akhir, 
        jenis_masuk
    )
    VALUES
    (
        '$id_aktiviti', 
        '$id_pengguna', 
        'menunggu', 
        'menunggu', 
        'pelajar'
    )
");

/* ================== NOTIF PELAJAR ================== */
mysqli_query($sambung, "
    INSERT INTO notifikasi
    (
        id_pengguna,
        tajuk,
        mesej,
        link
    )
    VALUES
    (
        '$id_pengguna',
        'Pendaftaran Berjaya',
        'Permohonan aktiviti berjaya dihantar.',
        'aktiviti_pelajar.php?tab=status'
    )
");

/* ================== NOTIF GURU ================== */
mysqli_query($sambung, "
    INSERT INTO notifikasi
    (
        id_pengguna,
        tajuk,
        mesej,
        link
    )
    VALUES
    (
        '{$dataGuru['id_pengguna']}',
        'Permohonan Baru',
        'Terdapat permohonan aktiviti baru daripada pelajar.',
        'senarai_pelajar_aktiviti.php?id=$id_aktiviti'
    )
");

/* ================== SEMAK BERJAYA / TIDAK ================== */
if ($insert) {

    echo "<script>
        alert('Berjaya daftar aktiviti!');
        window.location.href='aktiviti_pelajar.php?tab=status';
    </script>";

} else {

    echo "<script>
        alert('Gagal daftar. Sila cuba lagi.');
        window.history.back();
    </script>";
}
?>
