<?php
session_start();

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: login.php");
    exit();
}

require '../db.php';

/* ================== ADMIN INFO ================== */
$sql_admin = mysqli_query(
    $sambung,
    "SELECT nama_penuh FROM pengguna WHERE id_pengguna=" . $_SESSION['id_pengguna']
);
$data_admin = mysqli_fetch_assoc($sql_admin);

/* ================== NAMA PENDEK ================== */
function namaPendek($nama_penuh)
{
    $kata = explode(" ", trim($nama_penuh));
    $lower = array_map('strtolower', $kata);

    $bin = array_search('bin', $lower);
    $binti = array_search('binti', $lower);

    if ($bin !== false) $kata = array_slice($kata, 0, $bin);
    elseif ($binti !== false) $kata = array_slice($kata, 0, $binti);

    return implode(" ", array_slice($kata, 0, 2));
}

$nama_admin = $data_admin ? namaPendek($data_admin['nama_penuh']) : "ADMIN";
$peranan = strtoupper($_SESSION['peranan']);

/* ================== TUKAR NAMA HEADER ================== */
$nama_pendek = "ADMIN"; // default
if ($data_admin && isset($data_admin['nama_penuh']) && trim($data_admin['nama_penuh']) !== '') {
    $nama_pendek = namaPendek($data_admin['nama_penuh']);
}

$peranan = strtoupper($_SESSION['peranan']);


$id_aktiviti = isset($_GET['id']) ? intval($_GET['id']) : 0;

function tarikhBM($tarikh)
{

    if (empty($tarikh)) return '-';

    $bulan = [
        '01' => 'Januari',
        '02' => 'Februari',
        '03' => 'Mac',
        '04' => 'April',
        '05' => 'Mei',
        '06' => 'Jun',
        '07' => 'Julai',
        '08' => 'Ogos',
        '09' => 'September',
        '10' => 'Oktober',
        '11' => 'November',
        '12' => 'Disember'
    ];

    $timestamp = strtotime($tarikh);

    $hari = date('d', $timestamp);
    $bulanNum = date('m', $timestamp);
    $tahun = date('Y', $timestamp);

    return $hari . ' ' . $bulan[$bulanNum] . ' ' . $tahun;
}

/* ================== AMBIL NAMA PROGRAM ================== */
$program = mysqli_query($sambung, "
    SELECT nama_aktiviti 
    FROM aktiviti 
    WHERE id_aktiviti = '$id_aktiviti'
");
$prog = mysqli_fetch_assoc($program);
$nama_program = $prog['nama_aktiviti'] ?? 'Program';

$query = mysqli_query($sambung, "
    SELECT 
        pa.*,
        u.nama_penuh,
        p.tahun,
        p.kelas,
        p.nama_penjaga,
        p.no_tel_penjaga
    FROM pendaftaran_aktiviti pa
    JOIN pengguna u ON pa.id_pengguna = u.id_pengguna
    LEFT JOIN pelajar p ON u.id_pengguna = p.id_pengguna
    WHERE pa.id_aktiviti = '$id_aktiviti'
    AND pa.status_akhir = 'lulus'
    ORDER BY pa.tarikh_kelulusan_akhir DESC
");
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title><?= $nama_program ?></title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="includes/notif-style.css">
    <style>
       * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif
        }

        body {
            background: #e6e6e6
        }

        .box {
            max-width: 1000px;
            margin: auto;
            background: #fff;
            padding: 20px;
            border-radius: 16px;
        }

        .header {
            background: #1c6ed5;
            color: #fff;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center
        }

        .isi {
            padding: 20px 25px;
            max-width: 1400px;
            margin: 0 auto;
        }

        .kiri {
            display: flex;
            align-items: center;
            gap: 15px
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


        h2 {
            color: #1c6ed5;
            margin-bottom: 5px;
        }

        .box small {
            color: #666;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th {
            background: #1c6ed5;
            color: #fff;
            padding: 12px;
            text-align: left;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }

        tr:hover {
            background: #f8fbff;
        }
    </style>
</head>

<body>
    <div class="header">
        <div class="kiri">
            <button class="btn-back" onclick="location.href='aktiviti_adminpage.php?tab=program&subtab=selesai'">
                <i class="fa fa-arrow-left"></i>
            </button>
            <strong>Senarai Kelulusan Aktiviti Luar</strong>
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
        <div class="box">


            <!-- 🔥 TITLE PROGRAM -->
            <h2><?= $nama_program ?></h2>
            <small>Senarai peserta yang lulus sahaja</small>

            <table>
                <tr>
                    <th>No</th>
                    <th>Nama Pelajar</th>
                    <th>Tahun & Kelas</th>
                    <th>Nama Penjaga</th>
                    <th>No Telefon Penjaga</th>
                    <th>Tarikh Lulus</th>
                </tr>

                <?php if (mysqli_num_rows($query) > 0) { ?>

                    <?php $no = 1; ?>
                    <?php while ($row = mysqli_fetch_assoc($query)) { ?>

                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= $row['nama_penuh'] ?></td>

                            <!-- 🔥 TAHUN + KELAS -->
                            <td><?= $row['tahun'] ?> <?= $row['kelas'] ?></td>

                            <td><?= $row['nama_penjaga'] ?></td>

                            <td><?= $row['no_tel_penjaga'] ?></td>

                            <td><?= tarikhBM($row['tarikh_kelulusan_akhir']) ?></td>
                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="6" style="text-align:center;color:#888;padding:20px;">
                            Tiada peserta yang lulus
                        </td>
                    </tr>

                <?php } ?>

            </table>

        </div>
    </div>

    <script src="includes/notif.js"></script>
</body>

</html>