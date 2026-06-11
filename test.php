<?php
/* ================== SAMBUNG DATABASE ================== */
require '../db.php';

$result = mysqli_query($sambung, "
INSERT INTO notifikasi
(id_pengguna, tajuk, mesej, link, tarikh, status_baca)
VALUES
(1, 'TEST', 'test notif', 'test.php', NOW(), 0)
");

if (!$result) {
    die(mysqli_error($sambung));
} else {
    echo "OK INSERT BERJAYA";
}
?>