<?php
session_start();

/* ================== KAWALAN AKSES ================== */
if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login_admin.php");
    exit();
}

/* ================== SAMBUNG DATABASE ================== */
require '../db.php';

/* ================== DATA ADMIN ================== */
$sql_admin = mysqli_query(
    $sambung,
    "SELECT nama_penuh, peranan 
     FROM pengguna 
     WHERE id_pengguna = " . $_SESSION['id_pengguna']
);

$data_admin = mysqli_fetch_assoc($sql_admin);

/* ================== FUNGSI NAMA PENDEK ================== */
function namaPendek($nama_penuh)
{
    $nama_penuh = trim($nama_penuh);
    $kata = explode(" ", $nama_penuh);

    // Cari 'bin' atau 'binti'
    $indeks_bin = array_search('bin', array_map('strtolower', $kata));
    $indeks_binti = array_search('binti', array_map('strtolower', $kata));

    if ($indeks_bin !== false) {
        $kata = array_slice($kata, 0, $indeks_bin);
    } elseif ($indeks_binti !== false) {
        $kata = array_slice($kata, 0, $indeks_binti);
    }

    // Ambil maksimum 2 patah perkataan
    $kata = array_slice($kata, 0, 2);

    return implode(" ", $kata);
}

/* ================== TUKAR NAMA HEADER ================== */
$nama_pendek = "ADMIN"; // default
if ($data_admin && isset($data_admin['nama_penuh']) && trim($data_admin['nama_penuh']) !== '') {
    $nama_pendek = namaPendek($data_admin['nama_penuh']);
}

$peranan = strtoupper($_SESSION['peranan']);

/* ================== DATA PELAJAR KELAB ================== */
$id_unit = $_GET['id_unit'] ?? 0;
$id_sesi = isset($_GET['id_sesi']) ? intval($_GET['id_sesi']) : 0;

/* ================== DAPATKAN NAMA KELAB & CHECK STATUS ================== */
$sql_unit = mysqli_query(
    $sambung,
    "SELECT nama_unit, status_unit FROM unit_koku WHERE id_unit = '$id_unit'"
);
$unit = mysqli_fetch_assoc($sql_unit);
$nama_unit = $unit['nama_unit'] ?? '';
$status_unit = $unit['status_unit'] ?? 'tidak_aktif';

/* Jika unit tidak aktif, reject akses */
if ($status_unit != 'aktif') {
    header("Location: kelabunit_admin.php?menu=kelab&error=unit_tidak_aktif");
    exit();
}

$sql = "
SELECT 
    u.nama_penuh,
    p.kelas,
    p.tahun,
    k.status_keahlian
FROM koku_pelajar k
JOIN pelajar p ON k.id_pelajar = p.id_pelajar
JOIN pengguna u ON p.id_pengguna = u.id_pengguna
WHERE k.id_unit = '$id_unit'
  AND LOWER(u.status_akaun) = 'aktif'
ORDER BY u.nama_penuh
";
$data = mysqli_query($sambung, $sql);

?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Senarai Pelajar Kelab | MyKoku</title>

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

        .kiri {
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 18px;
        }

        .btn-back {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: #fff;
            padding: 8px 12px;
            border-radius: 10px;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-back:hover {
            background: rgba(255, 255, 255, 0.35);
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
            transition: 0.2s;
        }

        .pengguna button:hover {
            background: #d63031;
        }

        /* ===== CONTENT ===== */
        .isi {
            padding: 40px 20px;
            display: flex;
            justify-content: center;
        }

        .form-box {
            background: #ffffff;
            padding: 35px;
            border-radius: 20px;
            width: 100%;
            max-width: 900px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.12);
        }

        .form-box h2 {
            margin-bottom: 20px;
            color: #1c6ed5;
        }

        /* ===== SEARCH ===== */
        #searchInput {
            padding: 10px 14px;
            border-radius: 10px;
            width: 280px;
            margin-bottom: 20px;
            border: 1px solid #ccc;
            font-size: 14px;
            transition: 0.2s;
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
            color: #2d3436;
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

        td:last-child {
            font-weight: 500;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            gap: 15px;
            flex-wrap: wrap;
        }

        .card-header h2 {
            color: #1c6ed5;
            margin: 0;
        }

        /* search bar di kanan atas */
        .card-header #searchInput {
            margin-bottom: 0;
            width: 260px;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 600px) {
            .header {
                flex-direction: column;
                gap: 10px;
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
        <div class="kiri">
            <button class="btn-back" onclick="location.href='kelabunit_admin.php'">
                <i class="fa fa-arrow-left"></i>
            </button>
            <strong>Senarai Pelajar</strong>
        </div>
        <div class="pengguna" style="display:flex;align-items:center;gap:15px;">
            <?php include 'includes/notification.php'; ?>
            <i class="fa fa-user-circle" style="font-size:28px;"></i>
            <div>
                <strong><?= htmlspecialchars($nama_pendek) ?></strong><br>
                <small><?= htmlspecialchars($peranan) ?></small>
            </div>
            <button onclick="location.href='log_keluar.php'">
                <i class="fa fa-sign-out"></i> Log Keluar
            </button>
        </div>
    </div>

    <div class="isi">
        <div class="form-box">
            <div class="card-header">
                <h2>Senarai Pelajar – <?= htmlspecialchars($nama_unit) ?></h2>
                <input type="text" id="searchInput" placeholder="Cari pelajar...">
            </div>

            <div class="table-box">
                <table>
                    <tr>
                        <th>Nama Pelajar</th>
                        <th>Kelas</th>
                        <th>Tahun</th>
                        <th>Status</th>
                    </tr>
                    <?php if (mysqli_num_rows($data) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($data)): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['nama_penuh']) ?></td>
                                <td><?= htmlspecialchars($row['kelas']) ?></td>
                                <td><?= htmlspecialchars($row['tahun']) ?></td>
                                <td><?= ucfirst($row['status_keahlian']) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4">Tiada pelajar dalam kelab ini</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>

    <script>
        document.getElementById("searchInput").addEventListener("keyup", function() {
            let input = this.value.toLowerCase();
            let rows = document.querySelectorAll("table tr:not(:first-child)");
            rows.forEach(row => {
                let text = row.innerText.toLowerCase();
                row.style.display = text.includes(input) ? "" : "none";
            });
        });
    </script>

    <script src="includes/notif.js"></script>
</body>

</html>