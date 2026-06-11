<?php
session_start();

if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'pelajar') {
    header("Location: pelajar_login.php");
    exit();
}

require '../db.php';

$id_pengguna = $_SESSION['id_pengguna'];

$dataPelajar = mysqli_fetch_assoc(mysqli_query($sambung, "
    SELECT p.id_pelajar
    FROM pelajar p
    WHERE p.id_pengguna = '$id_pengguna'
"));

if (!$dataPelajar) {
    header("Location: pelajar_login.php");
    exit();
}

$id_pelajar = $dataPelajar['id_pelajar'];
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$aktiviti = mysqli_fetch_assoc(mysqli_query($sambung, "SELECT * FROM aktiviti_luar WHERE id_aktiviti_luar = '$id' AND id_pelajar = '$id_pelajar'"));

if (!$aktiviti) {
    echo "<script>alert('Rekod tidak dijumpai.'); window.location='penyertaan_pelajar.php?tab=luar';</script>";
    exit();
}

$folder_poster = '../poster/';
$folder_bskk = '../bskk/';
$folder_sijil = '../sijil_luar/';

if (!empty($aktiviti['poster']) && file_exists($folder_poster . $aktiviti['poster'])) {
    @unlink($folder_poster . $aktiviti['poster']);
}

if (!empty($aktiviti['surat_bskk']) && file_exists($folder_bskk . $aktiviti['surat_bskk'])) {
    @unlink($folder_bskk . $aktiviti['surat_bskk']);
}

if (!empty($aktiviti['sijil'])) {
    foreach (explode(',', $aktiviti['sijil']) as $sijil) {
        $sijil = trim($sijil);
        if ($sijil && file_exists($folder_sijil . $sijil)) {
            @unlink($folder_sijil . $sijil);
        }
    }
}

$delete = mysqli_query($sambung, "DELETE FROM aktiviti_luar WHERE id_aktiviti_luar = '$id' AND id_pelajar = '$id_pelajar'");

if (!$delete) {
    echo "<script>alert('Gagal padam rekod: " . mysqli_error($sambung) . "'); window.location='penyertaan_pelajar.php?tab=luar';</script>";
    exit();
}

echo "<script>alert('Rekod aktiviti luar telah dipadam.'); window.location='penyertaan_pelajar.php?tab=luar';</script>";
exit();
