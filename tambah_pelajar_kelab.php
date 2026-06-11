<?php
session_start();
if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') header("Location: admin_login.php");

require '../db.php';

$sql_admin = mysqli_query($sambung, "SELECT nama_penuh, peranan FROM pengguna WHERE id_pengguna=" . $_SESSION['id_pengguna']);
$data_admin = mysqli_fetch_assoc($sql_admin);

$nama_pendek = "ADMIN";

if ($data_admin && !empty(trim($data_admin['nama_penuh']))) {

    // Pecahkan nama ikut space
    $nama_arr = explode(" ", trim($data_admin['nama_penuh']));
    $nama_bersih = [];

    foreach ($nama_arr as $perkataan) {
        // Henti jika jumpa bin atau binti (case-insensitive)
        if (strtolower($perkataan) === 'bin' || strtolower($perkataan) === 'binti') {
            break;
        }
        $nama_bersih[] = $perkataan;

        // Maksimum 2 perkataan sahaja
        if (count($nama_bersih) == 2) {
            break;
        }
    }

    // Gabung semula
    if (!empty($nama_bersih)) {
        $nama_pendek = implode(" ", $nama_bersih);
    }
}

$peranan = strtoupper($_SESSION['peranan']);
$id_unit = isset($_GET['id_unit']) ? intval($_GET['id_unit']) : 0;

/* ================== DAPATKAN ID UNIT & JENIS UNIT ================== */
$id_unit = $_GET['id_unit'] ?? 0;
$sql_unit = mysqli_query($sambung, "SELECT * FROM unit_koku WHERE id_unit='$id_unit'");
$unit_row = mysqli_fetch_assoc($sql_unit);
$jenis_unit = $unit_row['jenis_unit'] ?? '';
$status_unit = $unit_row['status_unit'] ?? 'tidak_aktif';

/* Jika unit tidak aktif, reject akses */
if ($status_unit != 'aktif') {
    header("Location: kelabunit_admin.php?menu=kelab&error=unit_tidak_aktif");
    exit();
}

/* ================== DAPATKAN ID SESI ================== */
$id_sesi = isset($_GET['id_sesi']) ? intval($_GET['id_sesi']) : 0;

/* ================== SENARAI PELAJAR (EXCLUDE JENIS UNIT YANG SAMA) ================== */
$sql_pelajar = "
SELECT p.id_pelajar, u.nama_penuh, p.kelas, p.tahun
FROM pelajar p
JOIN pengguna u ON p.id_pengguna=u.id_pengguna
WHERE p.id_pelajar NOT IN (
    SELECT k.id_pelajar
    FROM koku_pelajar k
    JOIN unit_koku uk ON k.id_unit=uk.id_unit
    WHERE uk.jenis_unit='$jenis_unit'
)
ORDER BY u.nama_penuh
";
$senarai_pelajar = mysqli_query($sambung, $sql_pelajar);

?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Tambah Pelajar ke <?= htmlspecialchars($unit_row['nama_unit']) ?> | MyKoku</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="includes/notif-style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #f1f3f6;
            color: #2d3436;
        }

        /* ===== HEADER ===== */
        .header {
            background: #1c6ed5;
            color: #fff;
            padding: 16px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        .btn-back {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: #fff;
            padding: 8px 12px;
            border-radius: 10px;
            cursor: pointer;
        }

        .pengguna {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .pengguna button {
            background: #ff7675;
            border: none;
            color: #fff;
            padding: 8px 16px;
            border-radius: 10px;
            cursor: pointer;
        }

        /* ===== CONTENT ===== */
        .isi {
            padding: 40px 20px;
            display: flex;
            justify-content: center;
        }

        /* ===== CARD ===== */
        .card {
            background: #fff;
            width: 100%;
            max-width: 1000px;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.12);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .card-header h2 {
            color: #1c6ed5;
        }

        /* ===== SEARCH ===== */
        #searchInput {
            padding: 10px 14px;
            border-radius: 10px;
            width: 260px;
            border: 1px solid #ccc;
            font-size: 14px;
        }

        #searchInput:focus {
            outline: none;
            border-color: #1c6ed5;
            box-shadow: 0 0 0 3px rgba(28, 110, 213, 0.15);
        }

        /* ===== TABLE ===== */
        .table-box {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        th {
            background: #f4f6f8;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 13px;
        }

        th,
        td {
            padding: 14px 12px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        tr:hover {
            background: #f9fbff;
        }

        /* ===== BUTTON ===== */
        .btn-action {
            border: none;
            padding: 8px 14px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-add {
            background: linear-gradient(135deg, #00b894, #2ecc71);
            color: #fff;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 600px) {
            .card-header {
                flex-direction: column;
                align-items: flex-start;
            }

            #searchInput {
                width: 100%;
            }
        }
    </style>
</head>

<body>

    <div class="header">
        <div style="display:flex;align-items:center;gap:10px;">
            <button class="btn-back" onclick="history.back()"><i class="fa fa-arrow-left"></i></button>
            <strong style="margin-left:10px;">Tambah Pelajar ke <?= htmlspecialchars($unit_row['nama_unit']) ?></strong>
        </div>
        <div class="pengguna">
                <?php include 'includes/notification.php'; ?>
            <i class="fa fa-user-circle" style="font-size:28px;"></i>
            <div>
                <strong><?= $nama_pendek ?></strong><br>
                <small><?= $peranan ?></small>
            </div>
            <button onclick="location.href='log_keluar.php'"><i class="fa fa-sign-out"></i> Log Keluar</button>
        </div>
    </div>

    <div class="isi">
        <div class="card">
            <div class="card-header">
                <h2>Pilih Pelajar</h2>
                <input type="text" id="searchInput" placeholder="Cari pelajar...">
            </div>
            <form method="POST" action="simpan_pelajar_kelab.php">
                <input type="hidden" name="id_unit" value="<?= $id_unit ?>">
                <input type="hidden" name="id_sesi" value="<?= $id_sesi ?>">

                <div class="table-box">
                    <table id="pelajarTable">
                        <tr>
                            <th>Nama Pelajar</th>
                            <th>Kelas</th>
                            <th>Tahun</th>
                            <th>
                                <input type="checkbox" id="checkAll">
                            </th>
                        </tr>
                        <?php while ($row = mysqli_fetch_assoc($senarai_pelajar)): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['nama_penuh']) ?></td>
                                <td><?= htmlspecialchars($row['kelas']) ?></td>
                                <td><?= htmlspecialchars($row['tahun']) ?></td>
                                <td>
                                    <input type="checkbox"
                                        name="id_pelajar[]"
                                        value="<?= $row['id_pelajar'] ?>"
                                        class="muridCheck">
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </table>
                </div>

                <div style="margin-top:20px;display:flex;justify-content:flex-end;">
                    <button type="submit" class="btn-action btn-add">
                        <i class="fa fa-save"></i>
                        Tambah Murid Dipilih
                    </button>
                </div>

            </form>
        </div>
    </div>

    <script>
        const searchInput = document.getElementById("searchInput");
        searchInput.addEventListener("keyup", function() {
            const filter = searchInput.value.toLowerCase();
            const rows = document.querySelectorAll("#pelajarTable tr:not(:first-child)");
            rows.forEach(row => {
                const nama = row.cells[0].textContent.toLowerCase();
                row.style.display = nama.includes(filter) ? "" : "none";
            });
        });

        const checkAll = document.getElementById("checkAll");

        checkAll.addEventListener("change", function() {
            const checks = document.querySelectorAll(".muridCheck");

            checks.forEach(cb => {
                cb.checked = checkAll.checked;
            });
        });
    </script>
    <script src="includes/notif.js"></script>

</body>

</html>