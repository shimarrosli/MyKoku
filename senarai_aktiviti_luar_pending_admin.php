<?php
session_start();
require '../db.php';

if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login_admin.php");
    exit();
}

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

/* ================== SORT ================== */
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'latest';

if ($sort == 'oldest') {
    $order = "al.tarikh_aktiviti ASC";
} else {
    $order = "al.tarikh_aktiviti DESC";
}

$where = "";

$id_sesi = isset($_GET['id_sesi']) ? (int)$_GET['id_sesi'] : 0;

/* SEARCH */
if (!empty($_GET['search'])) {
    $search = mysqli_real_escape_string($sambung, $_GET['search']);
    $where .= " AND (al.nama_aktiviti_luar LIKE '%$search%' 
                OR p.nama_penuh LIKE '%$search%') ";
}

if ($id_sesi > 0) {
    $where .= " AND al.id_sesi = '$id_sesi' ";

}

/* ================== DATA PENDING ================== */
$data = mysqli_query($sambung, "
    SELECT 
        al.*,
        p.nama_penuh AS nama_pelajar,
        pl.tahun,
        pl.kelas
    FROM aktiviti_luar al
    JOIN pelajar pl ON al.id_pelajar = pl.id_pelajar
    JOIN pengguna p ON pl.id_pengguna = p.id_pengguna
    WHERE al.status_kelulusan = 'menunggu'
    $where
    ORDER BY al.tarikh_aktiviti " . ($sort == 'oldest' ? "ASC" : "DESC") . "
");
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Kelulusan Aktiviti Luar</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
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

        .table-box {
            background: #fff;
            border-radius: 18px;
            padding: 25px;
            margin-top: 20px;
            box-shadow: 0 5px 18px rgba(0, 0, 0, 0.05);
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .table-header h2 {
            font-size: 22px;
            color: #222;
        }

        .table-header small {
            color: #777;
        }

        .total-box {
            background: #eaf2ff;
            color: #0b4da2;
            padding: 10px 18px;
            border-radius: 12px;
            font-weight: 600;
        }


        /* BUTTON */
        .btn {
            padding: 6px 10px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            margin-right: 5px;
        }

        .sort-box {
            margin: 15px 0;
        }

        select {
            padding: 8px;
            border-radius: 8px;
        }

        .filter-bar {
            margin: 15px 0;
            padding: 10px 10px;
            justify-content: flex-end;
        }

        .filter-form {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-form input,
        .filter-form select {
            padding: 10px 14px;
            border: 1px solid #ddd;
            border-radius: 12px;
            min-width: 200px;
        }

        .filter-form button {
            background: #1c6ed5;
            color: #fff;
            border: none;
            padding: 10px 16px;
            border-radius: 12px;
            cursor: pointer;
        }

        .filter-form button:hover {
            background: #0b4da2;
        }

        .activity-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 20px;
        }

        /* CARD */
        .activity-card {
            background: #fff;
            border: 1px solid #edf0f5;
            border-radius: 18px;
            padding: 22px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .activity-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        }

        /* TOP */
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-badge {
            background: #f1f5f9;
            color: #475569;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }

        .card-title {
            font-size: 14px;
            font-weight: 500;
            color: #475569;
            line-height: 1.4;
            margin-top: 4px;
        }

        .card-sub {
            font-size: 13px;
            color: #6b7280;
            margin-bottom: 8px;
        }

        .card-info {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .card-body {
            background: #f8fbff;
            padding: 15px;
            border-radius: 14px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        /* TAG ROW */
        .tag-row {
            display: flex;
            gap: 8px;
        }

        /* TAG lebih jelas */
        .tag {
            padding: 5px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }

        .tag-blue {
            background: #e3f2fd;
            color: #1565c0;
        }

        .tag-green {
            background: #e8f5e9;
            color: #2e7d32;
        }

        /* TITLE lebih kuat sikit */
        .card-title {
            font-size: 15px;
            font-weight: 600;
            color: #1f2d3d;
        }

        /* SUB TEXT */
        .card-sub {
            font-size: 13px;
            color: #607d8b;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* INFO BOX (IMPORTANT PART) */
        .card-info-box {
            background: #ffffff;
            border: 1px solid #e8eef7;
            padding: 10px 12px;
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        /* INFO ITEM */
        .info-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            color: #455a64;
        }

        .info-item i {
            width: 26px;
            height: 26px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eef4ff;
            color: #1c6ed5;
            border-radius: 8px;
        }

        .activity-card:hover .info-item i {
            opacity: 1;
        }

        .student-name {
            display: flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, #1c6ed5, #4facfe);
            color: white;
            padding: 10px 14px;
            border-radius: 12px;
            font-weight: 600;
            margin: 10px 0;
            box-shadow: 0 6px 15px rgba(28, 110, 213, 0.25);
        }

        .student-name i {
            background: white;
            color: #1c6ed5;
            padding: 6px;
            border-radius: 8px;
        }

        /* DOC */
        .card-doc a {
            display: inline-flex;
            gap: 8px;
            align-items: center;
            font-size: 13px;
            color: #1c6ed5;
            font-weight: 500;
            text-decoration: none;
        }

        .no-doc {
            font-size: 12px;
            color: #999;
        }

        /* ACTION */
        .card-action {
            display: flex;
            gap: 10px;
        }

        .btn-approve,
        .btn-reject {
            flex: 1;
            text-align: center;
            padding: 10px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }

        .btn-approve {
            background: #2e7d32;
            color: #fff;
        }

        .btn-reject {
            background: #c62828;
            color: #fff;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 12px;
            flex: 1;
        }

        .card-id {
            background: linear-gradient(135deg, #1c6ed5, #4facfe);
            color: #fff;
            padding: 7px 14px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 700;
            min-width: 44px;
            text-align: center;
            box-shadow: 0 6px 15px rgba(28, 110, 213, 0.25);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .card-doc {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }

        /* ICON BUTTON */
        .btn-dokumen {
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;

            background: #eef4ff;
            color: #1c6ed5;
            border-radius: 10px;
            font-size: 16px;
            text-decoration: none;

            border: none;
            outline: none;
            cursor: pointer;

            transition: 0.5s;
        }

        .btn-dokumen:hover {
            background: #1c6ed5;
            color: white;
            transform: translateY(-2px);
        }

        /* DROPDOWN SIJIL */
        .dropdown-sijil {
            position: relative;
            display: inline-block;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            top: 45px;
            left: 0;

            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            padding: 8px;
            min-width: 140px;
            z-index: 10;
        }

        .dropdown-content a {
            display: block;
            padding: 8px 10px;
            font-size: 13px;
            color: #333;
            text-decoration: none;
            border-radius: 8px;
        }

        .dropdown-content a:hover {
            background: #f1f6ff;
        }

        /* hover buka dropdown */
        .dropdown-sijil:hover .dropdown-content {
            display: block;
        }

        .card-doc a {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: #1c6ed5;
            font-weight: 600;
            text-decoration: none;
        }

        .card-doc a:hover {
            text-decoration: underline;
        }

        .no-doc {
            font-size: 12px;
            color: #888;
        }

        .student-name {
            display: flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, #1c6ed5, #4facfe);
            color: white;
            padding: 8px 14px;
            border-radius: 12px;
            font-weight: 600;
            box-shadow: 0 6px 15px rgba(28, 110, 213, 0.25);
            font-size: 14px;
        }

        .student-name i {
            background: white;
            color: #1c6ed5;
            padding: 5px;
            border-radius: 8px;
            font-size: 12px;
        }

        .student-name span {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 220px;
        }

        @media (max-width:900px) {
            .activity-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <div class="header">
        <div class="kiri">
            <button class="btn-back" onclick="location.href='pajsk_adminpage.php'">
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

        <div class="table-box">

            <!-- SORT -->
            <div class="filter-bar">

                <form method="GET" class="filter-form">

                    <!-- SEARCH -->
                    <input type="text"
                        name="search"
                        placeholder="Cari aktiviti / pelajar..."
                        value="<?= $_GET['search'] ?? '' ?>">

                    <!-- SORT -->
                    <select name="sort">
                        <option value="latest" <?= ($sort == 'latest') ? 'selected' : '' ?>>
                            Terbaru
                        </option>
                        <option value="oldest" <?= ($sort == 'oldest') ? 'selected' : '' ?>>
                            Lama
                        </option>
                    </select>

                    <?php if ($id_sesi > 0): ?>
                        <input type="hidden" name="id_sesi" value="<?= $id_sesi ?>">
                    <?php endif; ?>

                    <button type="submit">
                        <i class="fa fa-search"></i> Cari
                    </button>

                </form>

            </div>

            <div class="table-header">

                <div>
                    <h2>Kelulusan Aktiviti Luar</h2>
                    <small>Senarai aktiviti pelajar yang menunggu kelulusan</small>
                </div>

                <div class="total-box">
                    <?= mysqli_num_rows($data) ?> Aktiviti
                </div>

            </div>

            <div class="activity-grid">

                <?php
                $no = 1;
                while ($row = mysqli_fetch_assoc($data)) {
                ?>

                    <div class="activity-card">

                        <div class="card-header">
                            <div class="header-left">

                                <div class="card-id">
                                    # <?= $no++ ?>
                                </div>

                                <div class="student-name">
                                    <i class="fa fa-user-circle"></i>
                                    <span><?= htmlspecialchars($row['nama_pelajar']) ?></span>
                                </div>

                            </div>
                            <div class="card-badge">MENUNGGU</div>
                        </div>

                        <div class="card-body">

                            <div class="tag-row">
                                <span class="tag tag-blue">
                                    <?= ucfirst($row['kategori'] ?? '-') ?>
                                </span>

                                <?php if (!empty($row['peringkat'])) { ?>
                                    <span class="tag tag-green">
                                        <?= htmlspecialchars($row['peringkat']) ?>
                                    </span>
                                <?php } ?>
                            </div>

                            <div class="card-title">
                                <?= htmlspecialchars($row['nama_aktiviti_luar']) ?>
                            </div>

                            <div class="card-sub">
                                <i class="fa fa-users"></i>
                                <?= htmlspecialchars($row['penganjur']) ?>
                            </div>

                            <div class="card-info-box">

                                <div class="info-item">
                                    <i class="fa fa-calendar"></i>
                                    <span><?= date('d M Y', strtotime($row['tarikh_aktiviti'])) ?></span>
                                </div>

                                <?php if (!empty($row['pencapaian'])) { ?>
                                    <div class="info-item">
                                        <i class="fa fa-trophy"></i>
                                        <span><?= htmlspecialchars($row['pencapaian']) ?></span>
                                    </div>
                                <?php } ?>

                            </div>

                            <div class="card-doc">
                                <?php $adaDokumen = false; ?>

                                <!-- ================= POSTER ================= -->
                                <?php if (!empty($row['poster'])) {
                                    $adaDokumen = true;
                                ?>
                                    <a class="btn-dokumen"
                                        href="../poster/<?= $row['poster'] ?>"
                                        target="_blank"
                                        title="Poster">
                                        <i class="fa-solid fa-image"></i>
                                    </a>
                                <?php } ?>

                                <!-- ================= BSKK ================= -->
                                <?php if (!empty($row['surat_bskk'])) {
                                    $adaDokumen = true;
                                ?>
                                    <a class="btn-dokumen"
                                        href="../bskk/<?= $row['surat_bskk'] ?>"
                                        target="_blank"
                                        title="Surat BSKK">
                                        <i class="fa-solid fa-file-lines"></i>
                                    </a>
                                <?php } ?>

                                <!-- ================= SIJIL MULTIPLE ================= -->
                                <?php if (!empty($row['sijil'])) {
                                    $adaDokumen = true;

                                    $senarai_sijil = array_filter(array_map('trim', explode(",", $row['sijil'])));
                                ?>

                                    <div class="dropdown-sijil">

                                        <button class="btn-dokumen" type="button" title="Sijil">
                                            <i class="fa-solid fa-award"></i>
                                        </button>

                                        <div class="dropdown-content">

                                            <?php
                                            $bil = 1;
                                            foreach ($senarai_sijil as $sijil) { ?>

                                                <a href="../sijil_luar/<?= $sijil ?>" target="_blank">
                                                    Sijil <?= $bil ?>
                                                </a>

                                            <?php
                                                $bil++;
                                            } ?>

                                        </div>
                                    </div>

                                <?php } ?>

                                <!-- ================= KALAU TAK ADA DOKUMEN ================= -->
                                <?php if (!$adaDokumen) { ?>
                                    <span class="no-doc">Tiada dokumen</span>
                                <?php } ?>
                            </div>

                        </div>

                        <div class="card-action">

                            <a class="btn-approve"
                                href="kelulusan_aktiviti.php?id=<?= $row['id_aktiviti_luar'] ?>&status=lulus">
                                Lulus
                            </a>

                            <a class="btn-reject"
                                href="kelulusan_aktiviti.php?id=<?= $row['id_aktiviti_luar'] ?>&status=ditolak">
                                Tolak
                            </a>

                        </div>

                    </div>

                <?php } ?>

            </div>

        </div>
    </div>

    <script src="includes/notif.js"></script>
</body>

</html>