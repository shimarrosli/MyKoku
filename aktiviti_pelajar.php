<?php
session_start();

/* ================== KAWALAN AKSES ================== */
if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'pelajar') {
    header("Location: pelajar_login.php");
    exit();
}

$id_pengguna = $_SESSION['id_pengguna'];

/* ================== SAMBUNG DATABASE ================== */
require '../db.php';

/* ================== DATA PELAJAR ================== */
$dataPelajar = mysqli_fetch_assoc(mysqli_query($sambung, "
    SELECT p.id_pelajar, u.nama_penuh, u.peranan
    FROM pelajar p
    JOIN pengguna u ON p.id_pengguna = u.id_pengguna
    WHERE p.id_pengguna='$id_pengguna'
"));

$id_pelajar  = $dataPelajar['id_pelajar'];
$nama_penuh  = $dataPelajar['nama_penuh'];
$peranan     = strtoupper($dataPelajar['peranan']);

function ambil_nama_depan($nama_penuh)
{
    $nama = preg_split('/\s+/', trim($nama_penuh));
    $hasil = [];

    foreach ($nama as $kata) {
        if (strtolower($kata) == 'bin' || strtolower($kata) == 'binti') break;
        $hasil[] = $kata;
        if (count($hasil) == 2) break;
    }
    return implode(" ", $hasil);
}

$nama_pendek = ambil_nama_depan($nama_penuh);

/* ================== SENARAI SESI ================== */
$qSesi = mysqli_query($sambung, "
    SELECT * FROM sesi ORDER BY id_sesi DESC
");

/* ================== TAB ================== */
$id_sesi = $_GET['sesi'] ?? '';
$tab = $_GET['tab'] ?? 'mingguan';
$subtab = $_GET['subtab'] ?? 'akan_datang';

$where_subtab = ($subtab == 'selesai')
    ? "a.tarikh_aktiviti < CURDATE()"
    : "a.tarikh_aktiviti >= CURDATE()";

if ($subtab == 'akan_datang') {

    $where_event = "a.tarikh_aktiviti >= CURDATE()";
} else {

    $where_event = "
        a.tarikh_aktiviti < CURDATE()
        AND p.id_pendaftaran IS NOT NULL
        AND p.status_akhir = 'lulus'
    ";
}

/* ================== SEARCH & FILTER ================== */

$where_search = "";
$where_filter = "";

if (!empty($_GET['search'])) {

    $search = mysqli_real_escape_string($sambung, $_GET['search']);

    $where_search .= "
        AND (
            a.nama_aktiviti LIKE '%$search%'
            OR uk.nama_unit LIKE '%$search%'
            OR a.tempat LIKE '%$search%'
        )
    ";
}

if (!empty($_GET['filter_type']) && !empty($_GET['filter_value'])) {

    $type  = $_GET['filter_type'];
    $value = mysqli_real_escape_string($sambung, $_GET['filter_value']);

    // ===== KATEGORI =====
    if ($type == 'kategori') {

        $where_filter .= " AND a.kategori = '$value'";
    }

    // ===== UNIT =====
    if ($type == 'unit') {

        $where_filter .= " AND a.id_unit = '$value'";
    }

    // ===== PERINGKAT =====
    if ($type == 'peringkat' && $tab == 'program') {

        $where_filter .= " AND a.peringkat = '$value'";
    }

    // ===== TAHUN =====
    if ($type == 'tahun') {

        $where_filter .= " AND YEAR(a.tarikh_aktiviti) = '$value'";
    }
}

function e($data)
{
    return htmlspecialchars($data ?? '-');
}

function safeDate($date)
{
    if (!$date) return '-';
    return date('d M Y', strtotime($date));
}

/* ================== SENARAI AKTIVITI ================== */
$qMingguan = mysqli_query($sambung, "
SELECT a.*, uk.nama_unit, uk.jenis_unit
FROM aktiviti a
JOIN unit_koku uk ON a.id_unit = uk.id_unit
WHERE a.jenis = 'MINGGUAN'
AND ('$id_sesi' = '' OR a.id_sesi = '$id_sesi')
AND $where_subtab
AND EXISTS (
    SELECT 1
    FROM koku_pelajar kp
    WHERE kp.id_pelajar = '$id_pelajar'
    AND kp.id_unit = a.id_unit
    AND kp.status_keahlian = 'aktif'
)
ORDER BY a.tarikh_aktiviti ASC
");

$qEvent = mysqli_query($sambung, "
SELECT 
a.*, 
uk.nama_unit, 
uk.jenis_unit,
p.id_pendaftaran,
p.status_akhir

FROM aktiviti a
JOIN unit_koku uk ON a.id_unit = uk.id_unit
LEFT JOIN pendaftaran_aktiviti p 
    ON a.id_aktiviti = p.id_aktiviti 
    AND p.id_pengguna = '$id_pengguna'

WHERE a.jenis = 'EVENT'
AND $where_event
AND ('$id_sesi' = '' OR a.id_sesi = '$id_sesi')

AND (
    a.jenis_akses = 'TERBUKA'
    OR (
        a.jenis_akses = 'AHLI_SAHAJA'
        AND EXISTS (
            SELECT 1 
            FROM koku_pelajar kp
            WHERE kp.id_pelajar = '$id_pelajar'
            AND kp.id_unit = a.id_unit
            AND kp.status_keahlian = 'aktif'
        )
    )
)

ORDER BY a.tarikh_aktiviti ASC
");

/* ================== STATUS PERMOHONAN ================== */
$qStatus = mysqli_query($sambung, "
    SELECT 
        p.id_pendaftaran,
        p.status_kelulusan,
        p.status_akhir,
        a.id_aktiviti,
        a.nama_aktiviti,
        a.tarikh_aktiviti,
        uk.nama_unit,

        sk.id_surat,
        sk.pengesahan,
        sk.tarikh_submit

    FROM pendaftaran_aktiviti p
    JOIN aktiviti a ON p.id_aktiviti = a.id_aktiviti
    JOIN unit_koku uk ON a.id_unit = uk.id_unit

    LEFT JOIN surat_kebenaran_parent sk 
        ON sk.id_pendaftaran = p.id_pendaftaran

    WHERE p.id_pengguna = '$id_pengguna'
    AND ('$id_sesi' = '' OR a.id_sesi = '$id_sesi')
    AND DATE(a.tarikh_aktiviti) >= CURDATE()

    ORDER BY a.tarikh_aktiviti DESC
");
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Aktiviti Pelajar | MyKoku</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="includes/notif-style.css">

    <style>
        /* ===== STYLE ASAL (KEKAL) ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif
        }

        body {
            display: flex;
            background: #e6e6e6
        }

        .menu-sisi {
            width: 250px;
            background: #0b4da2;
            color: #fff;
            height: 100vh;
            padding: 20px;
            transition: .3s;
            position: fixed;
            top: 0;
            left: 0;
            overflow-y: auto;
        }

        .kandungan {
            flex: 1;
            margin-left: 250px;
            transition: 0.3s;
        }

        .menu-sisi.tutup {
            width: 70px;
            margin-left: 70px;
        }

        .logo {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            gap: 10px;
            margin-bottom: 35px;
        }

        .logo img {
            width: 55px;
            display: block;
        }

        .logo h2 {
            font-size: 20px;
            font-weight: 600;
            margin: 0;
            color: #fff;
        }

        .menu-sisi ul {
            list-style: none
        }

        .menu-sisi li {
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 5px;
            cursor: pointer
        }

        .menu-sisi li i {
            margin-right: 10px
        }

        .menu-sisi li:hover,
        .menu-sisi .aktif {
            background: #fff;
            color: #0b4da2
        }

        .menu-sisi a {
            color: inherit;
            text-decoration: none;
            display: block;
        }

        /* Sorok teks */
        .menu-sisi.tutup span,
        .menu-sisi.tutup h2 {
            display: none;
        }

        /* Logo center */
        .menu-sisi.tutup .logo {
            justify-content: center;
        }

        .menu-sisi.tutup .logo img {
            width: 40px;
        }

        /* Icon center */
        .menu-sisi.tutup li a {
            justify-content: center;
        }

        .menu-sisi.tutup li i {
            margin-right: 0;
            font-size: 20px;
        }

        .header {
            background: #1c6ed5;
            color: #fff;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center
        }

        .header .toggle {
            font-size: 22px;
            cursor: pointer;
        }

        .pengguna {
            display: flex;
            align-items: center;
            gap: 15px
        }

        .header button {
            background: #ff7675;
            border: none;
            color: #fff;
            padding: 8px 16px;
            border-radius: 10px;
            cursor: pointer;
            transition: 0.2s;
        }

        .header button:hover {
            background: #d63031;
        }

        .isi {
            padding: 25px
        }

        .isi h1 {
            margin-bottom: 20px;
            color: #333
        }

        /* ===== TAB ===== */
        .tabs {
            display: flex;
            gap: 15px;
            margin-bottom: 25px
        }

        .tabs a {
            padding: 10px 20px;
            border-radius: 999px;
            background: #e9eef6;
            color: #333;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px
        }

        .tabs a.active {
            background: #1c6ed5;
            color: #fff
        }

        /* ===== KAD ===== */
        .grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
        }

        .card {
            background: #fff;
            border-radius: 18px;
            padding: 18px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06);
            transition: all 0.25s ease;
            display: flex;
            flex-direction: column;
            gap: 8px;
            position: relative;
            overflow: hidden;
        }

        .card:hover {
            transform: translateY(-6px);
            box-shadow: 0 14px 30px rgba(0, 0, 0, 0.12);
        }

        .meta {
            font-size: 13px;
            color: #666;
            display: flex;
            align-items: center;
            gap: 6px;
            line-height: 1.4;
        }

        .card hr {
            border: none;
            border-top: 1px solid #eee;
        }

        .meta b {
            color: #333;
        }

        .btn i {
            font-size: 14px;
        }

        .card h3 {
            font-size: 17px;
            font-weight: 600;
            color: #1c1c1c;
        }

        .btn {
            margin-top: auto;
            padding: 10px 12px;
            border-radius: 12px;
            background: linear-gradient(135deg, #1c6ed5, #2f80ed);
            color: #fff;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-weight: 500;
            transition: 0.2s;
        }

        .btn:hover {
            transform: scale(1.03);
            opacity: 0.95;
        }

        .badge {
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12px;
            display: inline-block;
            font-weight: 500;
        }

        .menunggu {
            background: #fff4e6;
            color: #e67e22
        }

        .lulus {
            background: #eafaf1;
            color: #27ae60
        }

        .ditolak {
            background: #fdecea;
            color: #e74c3c
        }

        .filter-sesi {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #fff;
            padding: 10px 14px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
            width: fit-content;
            margin-bottom: 15px;
        }

        .filter-sesi i {
            color: #1c6ed5;
            font-size: 16px;
        }

        .filter-sesi select {
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid #dcdcdc;
            outline: none;
            font-size: 14px;
            background: #f9fbff;
            color: #333;
            cursor: pointer;
            transition: 0.2s;
        }

        .filter-sesi select:hover {
            border-color: #1c6ed5;
        }

        .filter-sesi select:focus {
            border-color: #1c6ed5;
            box-shadow: 0 0 0 3px rgba(28, 110, 213, 0.15);
            background: #fff;
        }

        @media (max-width: 1100px) {
            .grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 700px) {
            .grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <!-- ===== MENU SISI ===== -->
    <div class="menu-sisi" id="menu">
        <div class="logo">
            <img src="logo.png">
            <h2>MyKoku</h2>
        </div>

        <ul>
            <li><a href="dashboard_pelajar.php"><i class="fa fa-home"></i><span>Laman Utama</span></a></li>
            <li><a href="kelabunit_pelajar.php"><i class="fa fa-sitemap"></i><span>Kelab Unit</span></a></li>
            <li class="aktif"><a href="#"><i class="fa fa-calendar"></i><span>Aktiviti</span></a></li>
            <li><a href="gallery_pelajar.php"><i class="fa fa-image"></i><span>Galeri</span></a></li>
            <li><a href="penyertaan_pelajar.php"><i class="fa fa-list"></i><span>Penyertaan</span></a></li>
            <li><a href="pengumuman_pelajar.php"><i class="fa fa-bullhorn"></i><span>Pengumuman</span></a></li>
            <li><a href="profil_pelajar.php"><i class="fa fa-user-circle"></i><span>Profil</span></a></li>
        </ul>
    </div>

    <!-- ===== KANDUNGAN ===== -->
    <div class="kandungan">

        <div class="header">
            <i class="fa fa-bars toggle" onclick="toggleMenu()"></i>

            <div class="pengguna">

                <?php include 'includes/notification.php'; ?>
                <i class="fa fa-user-circle" style="font-size:28px;"></i>
                <div>
                    <strong><?= $nama_pendek ?></strong><br>
                    <small><?= $peranan ?></small>
                </div>
                <button onclick="location.href='log_keluar.php'">
                    <i class="fa fa-sign-out"></i> Log Keluar
                </button>
            </div>
        </div>

        <div class="isi">

            <h1>Aktiviti Kokurikulum</h1>

            <div class="filter-sesi">
                <i class="fa fa-calendar"></i>

                <form method="GET">
                    <input type="hidden" name="tab" value="<?= $tab ?>">
                    <input type="hidden" name="subtab" value="<?= $subtab ?>">

                    <select name="sesi" onchange="this.form.submit()">

                        <?php
                        // AUTO SESI SEMASA (2026)
                        $year = date('Y');

                        $current = mysqli_fetch_assoc(mysqli_query($sambung, "
                SELECT id_sesi 
                FROM sesi 
                WHERE nama_sesi = '$year'
                LIMIT 1
            "));

                        $id_sesi = $_GET['sesi'] ?? ($current['id_sesi'] ?? '');

                        // LIST semua sesi
                        $list = mysqli_query($sambung, "
                SELECT * FROM sesi 
                ORDER BY nama_sesi DESC
            ");

                        while ($s = mysqli_fetch_assoc($list)) {

                            $selected = ($id_sesi == $s['id_sesi']) ? 'selected' : '';

                            echo "<option value='{$s['id_sesi']}' $selected>
                        Sesi {$s['nama_sesi']}
                      </option>";
                        }
                        ?>

                    </select>
                </form>
            </div>
            <div class="tabs">

                <a href="?tab=mingguan&subtab=akan_datang"
                    class="<?= ($tab == 'mingguan') ? 'active' : '' ?>">
                    <i class="fa fa-history"></i> Aktiviti Mingguan
                </a>

                <a href="?tab=program"
                    class="<?= ($tab == 'program') ? 'active' : '' ?>">
                    <i class="fa fa-calendar"></i> Senarai Program
                </a>

                <a href="?tab=status"
                    class="<?= ($tab == 'status') ? 'active' : '' ?>">
                    <i class="fa fa-list"></i> Status Permohonan
                </a>

            </div>

            <?php if ($tab == 'mingguan' || $tab == 'program') { ?>
                <div class="tabs" style="margin-top:-10px; background:#f5f7fb; padding:10px; border-radius:12px;">

                    <a href="?tab=<?= $tab ?>&subtab=akan_datang"
                        class="<?= ($subtab == 'akan_datang') ? 'active' : '' ?>">
                        Akan Datang
                    </a>

                    <a href="?tab=<?= $tab ?>&subtab=selesai"
                        class="<?= ($subtab == 'selesai') ? 'active' : '' ?>">
                        Selesai
                    </a>

                </div>
            <?php } ?>

            <?php if ($tab == 'program') { ?>
                <!-- EVENT -->
                <?php if (mysqli_num_rows($qEvent) == 0) { ?>
                    <p>Tiada program.</p>
                <?php } else { ?>
                    <div class="grid">
                        <?php while ($a = mysqli_fetch_assoc($qEvent)) { ?>
                            <div class="card">

                                <!-- TAJUK -->
                                <h3><?= htmlspecialchars($a['nama_aktiviti']) ?></h3>

                                <!-- UNIT -->
                                <div class="meta" style="color:#1c6ed5;">
                                    <i class="fa fa-users"></i> <?= htmlspecialchars($a['nama_unit']) ?>
                                </div>

                                <!-- TARIKH -->
                                <div class="meta">
                                    <i class="fa fa-calendar"></i>
                                    <?= $a['tarikh_aktiviti'] ? date('d M Y', strtotime($a['tarikh_aktiviti'])) : '-' ?>
                                </div>

                                <!-- MASA -->
                                <div class="meta">
                                    <i class="fa fa-clock-o"></i>
                                    <?= $a['masa'] ?? '-' ?>
                                </div>

                                <!-- TEMPAT -->
                                <div class="meta">
                                    <i class="fa fa-map-marker"></i>
                                    <?= $a['tempat'] ?? '-' ?>
                                </div>

                                <hr style="margin:10px 0; border:0; border-top:1px solid #eee;">

                                <!-- KATEGORI & PERINGKAT -->
                                <div class="meta">
                                    <b>Kategori:</b> <?= $a['kategori'] ?>
                                </div>

                                <div class="meta">
                                    <b>Peringkat:</b> <?= ucfirst(strtolower($a['peringkat'] ?? '-')) ?>
                                </div>

                                <!-- TARIKH TUTUP -->
                                <div class="meta">
                                    <b>Tutup Daftar:</b>
                                    <?= $a['tarikh_tutup_daftar']
                                        ? date('d M Y', strtotime($a['tarikh_tutup_daftar']))
                                        : '-' ?>
                                </div>

                                <!-- KETERANGAN -->
                                <p style="margin-top:10px; font-size:13px; color:#555;">
                                    <?= $a['keterangan'] ?? '-' ?>
                                </p>

                                <!-- BUTTON GALERI (PROGRAM) -->
                                <?php if ($a['tarikh_aktiviti'] < date('Y-m-d')) { ?>

                                    <a class="btn" href="detail_gallery.php?id=<?= $a['id_aktiviti'] ?>">
                                        <i class="fa fa-image"></i> Lihat Galeri
                                    </a>

                                <?php } else { ?>

                                    <div class="badge menunggu" style="margin-top:15px;">
                                        Galeri akan tersedia selepas program selesai
                                    </div>

                                <?php } ?>

                                <!-- STATUS / BUTTON -->
                                <?php if ($a['id_pendaftaran']) { ?>

                                    <?php if ($a['status_akhir'] == 'menunggu') { ?>
                                        <div class="badge menunggu">Sedang Diproses</div>

                                    <?php } elseif ($a['status_akhir'] == 'lulus') { ?>
                                        <div class="badge lulus">Diluluskan</div>

                                    <?php } elseif ($a['status_akhir'] == 'ditolak') { ?>
                                        <div class="badge ditolak">Ditolak</div>
                                    <?php } ?>

                                <?php } else { ?>

                                    <?php if ($a['tarikh_tutup_daftar'] && $a['tarikh_tutup_daftar'] < date('Y-m-d')) { ?>
                                        <div class="badge ditolak">Pendaftaran Ditutup</div>

                                    <?php } else { ?>
                                        <button class="btn"
                                            onclick="confirmDaftar(
                        '<?= $a['id_aktiviti'] ?>',
                        '<?= addslashes($a['nama_aktiviti']) ?>',
                        '<?= date('d M Y', strtotime($a['tarikh_aktiviti'])) ?>'
                    )">
                                            <i class="fa fa-plus-circle"></i> Daftar
                                        </button>
                                    <?php } ?>

                                <?php } ?>

                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>

            <?php } elseif ($tab == 'mingguan') { ?>

                <?php if (mysqli_num_rows($qMingguan) == 0) { ?>
                    <p>Tiada aktiviti mingguan.</p>
                <?php } else { ?>

                    <!-- MINGGUAN -->
                    <div class="grid">
                        <?php while ($a = mysqli_fetch_assoc($qMingguan)) { ?>
                            <div class="card">

                                <h3><?= e($a['nama_aktiviti']) ?></h3>

                                <div class="meta" style="display:flex; gap:8px; flex-wrap:wrap;">

                                    <span>
                                        <i class="fa fa-users"></i> <?= e($a['nama_unit']) ?>
                                    </span>

                                    <span style="background:#eef3ff; padding:3px 10px; border-radius:999px; font-size:12px;">
                                        <?= e($a['kategori']) ?>
                                    </span>

                                </div>

                                <div class="meta">
                                    <i class="fa fa-calendar"></i>
                                    <?= safeDate($a['tarikh_aktiviti']) ?>
                                </div>

                                <div class="meta">
                                    <i class="fa fa-clock-o"></i>
                                    <?= e($a['masa']) ?>
                                </div>

                                <div class="meta">
                                    <i class="fa fa-map-marker"></i>
                                    <?= e($a['tempat']) ?>
                                </div>

                                <p style="margin-top:10px; font-size:13px; color:#555;">
                                    <?= e($a['keterangan']) ?>
                                </p>

                                <!-- BUTTON GALERI -->
                                <?php if ($a['tarikh_aktiviti'] < date('Y-m-d')) { ?>

                                    <a class="btn" href="detail_gallery.php?id=<?= $a['id_aktiviti'] ?>">
                                        <i class="fa fa-image"></i> Lihat Galeri
                                    </a>

                                <?php } else { ?>

                                    <div class="badge menunggu" style="margin-top:15px;">
                                        Galeri akan tersedia selepas aktiviti selesai
                                    </div>

                                <?php } ?>

                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>

            <?php } elseif ($tab == 'status') { ?>

                <div class="grid">

                    <?php if (mysqli_num_rows($qStatus) == 0) { ?>

                        <div style="
            text-align:center;
            padding:30px;
            background:#fff;
            border-radius:12px;
            color:#666;
            font-size:15px;
        ">
                            Tiada permohonan program buat masa ini.
                        </div>

                    <?php } else { ?>

                        <?php while ($s = mysqli_fetch_assoc($qStatus)) { ?>

                            <div class="card">

                                <h3><?= $s['nama_aktiviti'] ?></h3>

                                <div class="meta"><?= $s['nama_unit'] ?></div>

                                <div class="meta">
                                    <?= date('d M Y', strtotime($s['tarikh_aktiviti'])) ?>
                                </div>

                                <!-- ================== STATUS FLOW BETUL ================== -->

                                <?php if ($s['status_kelulusan'] == 'menunggu') { ?>

                                    <div class="badge menunggu">
                                        Menunggu Kelulusan Awal
                                    </div>

                                <?php } elseif ($s['status_kelulusan'] == 'ditolak') { ?>

                                    <div class="badge ditolak">
                                        Ditolak oleh Guru
                                    </div>

                                <?php } elseif ($s['status_kelulusan'] == 'lulus') { ?>

                                    <div class="badge lulus">
                                        Lulus Kelulusan Awal
                                    </div>

                                    <!-- ================== SURAT KEBENARAN ================== -->
                                    <?php if ($s['status_kelulusan'] == 'lulus' && empty($s['id_surat'])) { ?>

                                        <a class="btn" href="surat_kebenaran.php?id=<?= $s['id_aktiviti'] ?>">
                                            Isi Surat Kebenaran (Ibu Bapa)
                                        </a>

                                    <?php } elseif ($s['id_surat']) { ?>

                                        <div class="badge menunggu">
                                            Surat Telah Dihantar
                                        </div>

                                    <?php } ?>
                                    <!-- ================== KELULUSAN TAHAP 2 ================== -->

                                    <?php if (!empty($s['id_surat'])) { ?>

                                        <?php if ($s['status_akhir'] == 'menunggu') { ?>

                                            <div class="badge menunggu">
                                                Menunggu Kelulusan Akhir
                                            </div>

                                        <?php } elseif ($s['status_akhir'] == 'lulus') { ?>

                                            <div class="badge lulus">
                                                Diluluskan Sepenuhnya
                                            </div>

                                        <?php } elseif ($s['status_akhir'] == 'ditolak') { ?>

                                            <div class="badge ditolak">
                                                Ditolak Tahap 2
                                            </div>

                                        <?php } ?>

                                    <?php } else { ?>

                                        <div class="badge menunggu">
                                            Belum Isi Surat Kebenaran
                                        </div>

                                    <?php } ?>

                                <?php } ?>

                            </div>

                        <?php } ?>

                    <?php } ?>

                </div>

            <?php } ?>
        </div>

        <script>
            function toggleMenu() {
                document.getElementById('menu').classList.toggle('tutup');
            }

            function confirmDaftar(id, nama, tarikh) {
                let confirmMsg = "Anda pasti ingin daftar aktiviti ini?\n\n" +
                    "Nama: " + nama + "\n" +
                    "Tarikh: " + tarikh;

                if (confirm(confirmMsg)) {
                    window.location.href = "daftar_aktiviti.php?id=" + id;
                }
            }
        </script>
        <script src="includes/notif.js"></script>

</body>

</html>