<?php
session_start();

require '../db.php';

$id_unit = intval($_POST['id_unit']);
$id_sesi = intval($_POST['id_sesi'] ?? 0);

if (isset($_POST['id_pelajar']) && is_array($_POST['id_pelajar'])) {

    foreach ($_POST['id_pelajar'] as $id_pelajar) {

        $id_pelajar = intval($id_pelajar);

        // Elak duplicate
        $semak = mysqli_query($sambung,
            "SELECT * FROM koku_pelajar
             WHERE id_unit='$id_unit'
             AND id_pelajar='$id_pelajar'"
        );

        if (mysqli_num_rows($semak) == 0) {

            mysqli_query($sambung,
                "INSERT INTO koku_pelajar(id_unit, id_pelajar, id_sesi)
                 VALUES('$id_unit','$id_pelajar','$id_sesi')"
            );
        }
    }
}

header("Location: senarai_pelajar_kelab.php?id_unit=$id_unit&id_sesi=$id_sesi");
exit();
?>