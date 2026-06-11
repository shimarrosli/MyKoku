<?php
session_start();
require '../db.php';

if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) {
    die("Tiada ID pelajar");
}

$id_pelajar = mysqli_real_escape_string($sambung, $_GET['id']);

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

/* ================== DATA PELAJAR ================== */
$pelajar = mysqli_fetch_assoc(mysqli_query($sambung, "
    SELECT pl.*, u.nama_penuh 
    FROM pelajar pl
    JOIN pengguna u ON pl.id_pengguna = u.id_pengguna
    WHERE pl.id_pelajar = '$id_pelajar'
"));

if (!$pelajar) {
    die("Pelajar tidak dijumpai");
}

/* ================== FORMAT TARIKH ================== */
function formatTarikhBM($tarikh)
{
    if (!$tarikh) return '-';

    $bulan = [
        1 => 'Januari',
        'Februari',
        'Mac',
        'April',
        'Mei',
        'Jun',
        'Julai',
        'Ogos',
        'September',
        'Oktober',
        'November',
        'Disember'
    ];

    $ts = strtotime($tarikh);
    $hari = date('d', $ts);
    $bln = (int)date('m', $ts);
    $tahun = date('Y', $ts);

    return "$hari {$bulan[$bln]} $tahun";
}

/* ================== AKTIVITI DALAM ================== */
$data_dalam = mysqli_query($sambung, "
    SELECT 
        a.nama_aktiviti,
        a.tarikh_aktiviti,
        a.kategori,
        a.peringkat,
        pa.id_pendaftaran
    FROM pendaftaran_aktiviti pa
    JOIN aktiviti a ON pa.id_aktiviti = a.id_aktiviti
    WHERE 
        pa.id_pengguna = '{$pelajar['id_pengguna']}'
        AND pa.status_akhir = 'lulus'
        AND a.tarikh_aktiviti < CURDATE()
    ORDER BY a.tarikh_aktiviti DESC
");

/* ================== AKTIVITI LUAR ================== */
$data_luar = mysqli_query($sambung, "
    SELECT 
        al.nama_aktiviti_luar,
        al.kategori,
        al.peringkat,
        al.pencapaian,
        al.penganjur,
        al.tarikh_aktiviti,
        al.status_kelulusan,
        al.status_pajsk,
        al.catatan_guru,
        al.sijil,
        al.id_sesi,
        s.nama_sesi,
        YEAR(al.tarikh_aktiviti) AS tahun
    FROM aktiviti_luar al
    LEFT JOIN sesi s ON al.id_sesi = s.id_sesi
    WHERE al.id_pelajar = $id_pelajar
    AND al.status_kelulusan = 'lulus'
    ORDER BY al.tarikh_aktiviti DESC
");
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Admin - Detail Pelajar</title>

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

        .header {
            background: #1c6ed5;
            color: #fff;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center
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

        .container {
            max-width: 1000px;
            margin: auto
        }

        .card {
            background: #fff;
            padding: 20px;
            border-radius: 16px;
            margin-bottom: 20px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
        }

        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 15px
        }

        .tab-btn {
            flex: 1;
            padding: 12px;
            border: none;
            background: #f1f5f9;
            border-radius: 12px;
            cursor: pointer;
        }

        .tab-btn.active {
            background: #1c6ed5;
            color: #fff;
        }

        .tab-content {
            display: none
        }

        .tab-content.active {
            display: block
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border-radius: 12px;
            overflow: hidden;
        }

        th {
            background: #1c6ed5;
            color: #fff;
            padding: 12px;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            text-align: center;
        }

        .badge-pajsk-layak {
            background: #d4edda;
            color: #155724;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-pajsk-tolak {
            background: #f8d7da;
            color: #721c24;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .catatan {
            max-width: 250px;
            text-align: left;
            white-space: normal;
            line-height: 1.5;
        }
    </style>
</head>

<body>

    <div class="header">
        <div class="kiri">
            <button class="btn-back" onclick="history.back()">
                <i class="fa fa-arrow-left"></i>
            </button>
            <strong>Detail Penyertaan Pelajar Unit</strong>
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

    <div class="container"><br>

        <!-- MAKLUMAT PELAJAR -->
        <div class="card">
            <h2>Maklumat Pelajar</h2>
            <p><b>Nama:</b> <?= htmlspecialchars($pelajar['nama_penuh']) ?></p>
            <p><b>Kelas:</b> <?= $pelajar['tahun'] . ' ' . $pelajar['kelas'] ?></p>
        </div>

        <!-- TAB -->
        <div class="tabs">
            <button class="tab-btn active" onclick="openTab('dalam')">Aktiviti Dalam</button>
            <button class="tab-btn" onclick="openTab('luar')">Aktiviti Luar</button>
        </div>

        <!-- DALAM -->
        <div id="dalam" class="tab-content active">
            <div class="card">

                <table>
                    <tr>
                        <th>Aktiviti</th>
                        <th>Kategori</th>
                        <th>Peringkat</th>
                        <th>Tarikh</th>
                        <th>Pencapaian</th>
                        <th>Sijil</th>
                    </tr>

                    <?php while ($row = mysqli_fetch_assoc($data_dalam)) { ?>

                        <?php
                        $id_pendaftaran = $row['id_pendaftaran'];

                        /* ================= PENCAPAIAN ================= */
                        $pencapaian = mysqli_query($sambung, "
            SELECT pencapaian
            FROM pencapaian
            WHERE id_pendaftaran = '$id_pendaftaran'
        ");

                        /* ================= SIJIL ================= */
                        $sijil = mysqli_query($sambung, "
            SELECT s.nama_file
            FROM pencapaian p
            JOIN pencapaian_sijil s 
                ON p.id_pencapaian = s.id_pencapaian
            WHERE p.id_pendaftaran = '$id_pendaftaran'
        ");
                        ?>

                        <tr>
                            <td><?= $row['nama_aktiviti'] ?></td>
                            <td><?= $row['kategori'] ?></td>
                            <td><?= $row['peringkat'] ?></td>
                            <td><?= formatTarikhBM($row['tarikh_aktiviti']) ?></td>

                            <!-- PENCAPAIAN -->
                            <td>
                                <?php
                                if (mysqli_num_rows($pencapaian) > 0) {
                                    while ($p = mysqli_fetch_assoc($pencapaian)) {
                                        echo $p['pencapaian'] . "<br>";
                                    }
                                } else {
                                    echo "Tiada";
                                }
                                ?>
                            </td>

                            <!-- SIJIL -->
                            <td>
                                <?php
                                if (mysqli_num_rows($sijil) > 0) {
                                    while ($s = mysqli_fetch_assoc($sijil)) {
                                        echo "<a href='../sijil_luar/{$s['nama_file']}' target='_blank'>Lihat</a><br>";
                                    }
                                } else {
                                    echo "Tiada";
                                }
                                ?>
                            </td>

                        </tr>

                    <?php } ?>

                </table>

            </div>
        </div>

        <!-- LUAR -->
        <div id="luar" class="tab-content">
            <div class="card">

                <table>
                    <tr>
                        <th>Nama Aktiviti</th>
                        <th>Kategori</th>
                        <th>Peringkat</th>
                        <th>Pencapaian</th>
                        <th>Penganjur</th>
                        <th>Tarikh</th>
                        <th>Status</th>
                        <th>Status PAJSK</th>
                        <th>Catatan Guru</th>
                        <th>Sijil</th>
                    </tr>

                    <?php if (mysqli_num_rows($data_luar) > 0) { ?>
                        <?php while ($row = mysqli_fetch_assoc($data_luar)) { ?>
                            <tr>
                                <td><?= $row['nama_aktiviti_luar'] ?></td>
                                <td><?= ucfirst($row['kategori'] ?? '-') ?></td>
                                <td><?= $row['peringkat'] ?? '-' ?></td>
                                <td><?= $row['pencapaian'] ?? '-' ?></td>
                                <td><?= $row['penganjur'] ?></td>
                                <td><?= formatTarikhBM($row['tarikh_aktiviti']) ?></td>

                                <td>
                                    <?php if ($row['status_kelulusan'] == 'lulus') { ?>
                                        <span class="badge">Lulus</span>
                                    <?php } elseif ($row['status_kelulusan'] == 'menunggu') { ?>
                                        <span class="badge" style="background:#fff3cd;color:#856404;">Menunggu</span>
                                    <?php } else { ?>
                                        <span class="badge" style="background:#f8d7da;color:#721c24;">Ditolak</span>
                                    <?php } ?>
                                </td>

                                <td>
                                    <?php
                                    if ($row['status_pajsk'] == 'layak') {
                                        echo '<span style="background:#d4edda;color:#155724;padding:5px 10px;border-radius:20px;font-size:12px;font-weight:600;">
                Layak
              </span>';
                                    } elseif ($row['status_pajsk'] == 'tidak_layak') {
                                        echo '<span style="background:#f8d7da;color:#721c24;padding:5px 10px;border-radius:20px;font-size:12px;font-weight:600;">
                Tidak Layak
              </span>';
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>

                                <td class="catatan">
                                    <?= !empty($row['catatan_guru'])
                                        ? nl2br(htmlspecialchars($row['catatan_guru']))
                                        : '-' ?>
                                </td>

                                <td>
                                    <?php if (!empty($row['sijil'])) { ?>
                                        <a href="../sijil_luar/<?= $row['sijil'] ?>" target="_blank">Lihat</a>
                                    <?php } else { ?>
                                        Tiada
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="10" style="padding:20px; text-align:center; color:#888;">
                                Tiada rekod aktiviti luar yang telah diluluskan untuk pelajar ini.
                            </td>
                        </tr>
                    <?php } ?>

                </table>

            </div>
        </div>

    </div>

    <script>
        function openTab(tab) {
            document.querySelectorAll('.tab-content').forEach(e => e.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(e => e.classList.remove('active'));

            document.getElementById(tab).classList.add('active');
            event.target.classList.add('active');
        }
    </script>

    <script src="includes/notif.js"></script>
</body>

</html>