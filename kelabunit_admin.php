<?php
session_start();
if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login_admin.php");
    exit();
}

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

/* ================== Sesi Pilihan ================== */
$id_sesi = isset($_GET['id_sesi']) ? (int)$_GET['id_sesi'] : 0;
$list_sesi = mysqli_query($sambung, "SELECT * FROM sesi ORDER BY nama_sesi DESC");

/* Auto-pick active session if none selected */
if ($id_sesi == 0) {
    $active_sesi = mysqli_query($sambung, "SELECT id_sesi FROM sesi WHERE status = 'aktif' LIMIT 1");
    if ($active_sesi && $row_active = mysqli_fetch_assoc($active_sesi)) {
        header("Location: kelabunit_admin.php?menu=" . (isset($_GET['menu']) ? htmlspecialchars($_GET['menu']) : 'kelab') . "&id_sesi=" . $row_active['id_sesi']);
        exit();
    }
}

/* ================== TUKAR STATUS UNIT ================== */
if (isset($_GET['toggle_status'], $_GET['id_unit'])) {

    $id_unit = (int) $_GET['id_unit'];
    $status_baru = ($_GET['toggle_status'] === 'aktif')
        ? 'aktif'
        : 'tidak_aktif';

    mysqli_query(
        $sambung,
        "UPDATE unit_koku 
         SET status_unit = '$status_baru' 
         WHERE id_unit = $id_unit"
    );

    $id_sesi = isset($_GET['id_sesi']) ? (int)$_GET['id_sesi'] : '';
    $sesi_param = $id_sesi ? "&id_sesi=$id_sesi" : '';
    header("Location: kelabunit_admin.php?menu=" . $_GET['menu'] . $sesi_param);
    exit();
}

/* SUB-MENU */
$submenu_list = ["Kelab", "Unit", "Sukan"];
$selected = isset($_GET['menu']) && in_array($_GET['menu'], $submenu_list) ? $_GET['menu'] : "Kelab";

/* ================== CARI ================== */
$cari = "";
$where_cari = "";
if (isset($_GET['cari']) && $_GET['cari'] !== '') {
    $cari = mysqli_real_escape_string($sambung, $_GET['cari']);
    $where_cari = "AND (
        uk.nama_unit LIKE '%$cari%' OR
        p.nama_penuh LIKE '%$cari%' OR
        b.nama_penuh LIKE '%$cari%'
    )";
}

/* Mapping sub-menu ke jenis_unit di DB */
$jenis_mapping = [
    "kelab" => "Kelab Persatuan",
    "unit"  => "Unit Beruniform",
    "sukan" => "Sukan Permainan"
];

$menu = isset($_GET['menu']) ? strtolower($_GET['menu']) : "kelab"; // default Kelab

$jenis_unit = $jenis_mapping[$menu];

$sql = "
SELECT 
    uk.*,
    MAX(p.nama_penuh) AS nama_penasihat,
    GROUP_CONCAT(b.nama_penuh SEPARATOR ', ') AS nama_guru_biasa
FROM unit_koku uk
LEFT JOIN guru_unit_koku gkp
    ON uk.id_unit = gkp.id_unit AND gkp.peranan = 'penasihat'
LEFT JOIN guru gp
    ON gkp.id_guru = gp.id_guru
LEFT JOIN pengguna p
    ON gp.id_pengguna = p.id_pengguna
LEFT JOIN guru_unit_koku gkb
    ON uk.id_unit = gkb.id_unit AND gkb.peranan = 'guru_biasa'
LEFT JOIN guru gb
    ON gkb.id_guru = gb.id_guru
LEFT JOIN pengguna b
    ON gb.id_pengguna = b.id_pengguna
WHERE uk.jenis_unit = '$jenis_unit' 
      $where_cari
GROUP BY uk.id_unit
ORDER BY 
    CASE 
        WHEN uk.status_unit = 'aktif' THEN 1
        ELSE 2
    END,
    uk.nama_unit ASC
";

$senarai = mysqli_query($sambung, $sql);
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Kelab & Unit | MyKoku</title>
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
            display: flex;
            background: #e6e6e6;
            overflow-x: hidden;
        }

        .menu-sisi {
            flex-shrink: 0;
        }

        .kandungan {
            flex: 1;
            min-width: 0;
        }

        /* ===== MENU SISI ===== */
        .menu-sisi {
            width: 250px;
            background: #0b4da2;
            color: #fff;
            min-height: 100vh;
            padding: 20px;
            transition: 0.3s;
        }

        /* ===== LOGO ===== */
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

        /* ===== MENU LIST ===== */
        .menu-sisi ul {
            list-style: none
        }

        .menu-sisi li {
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 5px;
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

        .menu-sisi li i {
            margin-right: 10px
        }

        .menu-sisi span {
            display: inline;
        }

        /* ===== MODE TUTUP ===== */
        .menu-sisi.tutup {
            width: 70px;
            padding: 20px 10px;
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
            align-items: center;
        }

        .toggle {
            font-size: 22px;
            cursor: pointer;
        }

        .pengguna {
            display: flex;
            align-items: center;
            gap: 15px;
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

        /* Sub-menu bercantum dengan header */
        .submenu-container {
            background: #1c6ed5;
            padding: 10px 30px;
            display: flex;
            gap: 10px
        }

        .submenu-container button {
            padding: 8px 12px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            background: #fff;
            color: #1c6ed5;
            font-weight: 600
        }

        .submenu-container button.active {
            background: #28a745;
            color: #fff;
        }

        .sub-menu {
            display: flex;
            gap: 20px;
            margin-left: 5px;
            margin-top: 20px;
            /* jarak dari header */
        }

        .sub-menu a {
            padding: 8px 15px;
            background: #1c6ed5;
            color: #fff;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
        }

        .sub-menu a.aktif {
            background: #0b4da2;
        }

        .isi {
            padding: 20px
        }

        .isi h1 {
            margin-bottom: 20px;
            color: #333;
        }

        .table-box {
            background: #fff;
            padding: 20px;
            border-radius: 15px;
            margin-top: 15px
        }

        table {
            width: 100%;
            border-collapse: collapse
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            text-align: left
        }

        th {
            background: #f4f6f8
        }

        .btn-action {
            background: #1c6ed5;
            color: #fff;
            border: none;
            padding: 8px 12px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px
        }

        .btn-add {
            background: #28a745
        }

        .btn-export {
            background: linear-gradient(135deg, #34c759, #1f9d55);
            color: white;
            padding: 10px 14px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.25s ease;
            box-shadow: 0 4px 10px rgba(31, 157, 85, 0.25);
            border: none;
            cursor: pointer;
            margin-bottom: 15px;
        }

        .btn-export:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(31, 157, 85, 0.35);
            background: linear-gradient(135deg, #2fbf54, #15803d);
        }

        .btn-tambah {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
            padding: 10px 14px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.25s ease;
            box-shadow: 0 4px 10px rgba(59, 130, 246, 0.25);
            border: none;
            cursor: pointer;
            margin-bottom: 15px;
        }

        .btn-tambah:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(59, 130, 246, 0.35);
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
        }

        /* Session cards (pilih sesi) */
        .session-grid{
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
            gap:20px;
            margin-bottom:20px;
        }

        .session-card{
            background:#f3f7ff;
            border-radius:12px;
            padding:18px;
            border:1px solid #dbe7ff;
            cursor:pointer;
            transition:0.2s;
            text-align:center;
        }

        .session-card:hover{
            transform:translateY(-4px);
        }

        .session-card h4{
            color:#1c6ed5;
            margin-bottom:6px;
        }

        .session-card p{
            color:#666;
            font-size:14px;
        }
    </style>
</head>

<body>

    <div class="menu-sisi" id="menu">
        <div class="logo">
            <img src="logo.png">
            <h2>MyKoku</h2>
        </div>
        <ul>
            <li><a href="dashboard_admin.php"><i class="fa fa-home"></i><span>Laman Utama</span></a></li>
            <li><a href="pelajar_adminpage.php"><i class="fa fa-users"></i><span>Pelajar</span></a></li>
            <li><a href="guru_adminpage.php"><i class="fa fa-user"></i><span>Guru</span></a></li>
            <li class="aktif"><a href="#"><i class="fa fa-sitemap"></i><span>Kelab & Unit</span></a></li>
            <li><a href="aktiviti_adminpage.php"><i class="fa fa-calendar"></i><span>Aktiviti</span></a></li>
            <li><a href="kehadiran_admin.php"><i class="fa fa-check-square"></i><span>Kehadiran</span></a></li>
            <li><a href="pajsk_adminpage.php"><i class="fa fa-link"></i><span>PAJSK</span></a></li>
            <li><a href="pengumuman_adminpage.php"><i class="fa fa-bullhorn"></i><span>Pengumuman</span></a></li>
            <li><a href="profil_admin.php"><i class="fa fa-user-circle"></i><span>Profil</span></a></li>
        </ul>
    </div>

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
            <!-- Tajuk -->
            <h1>Pengurusan <?= $selected ?></h1>

            <!-- Sub-menu -->
            <div class="sub-menu">
                <a href="?menu=kelab" class="<?= ($menu == "kelab") ? "aktif" : "" ?>">Kelab</a>
                <a href="?menu=unit" class="<?= ($menu == "unit") ? "aktif" : "" ?>">Unit</a>
                <a href="?menu=sukan" class="<?= ($menu == "sukan") ? "aktif" : "" ?>">Sukan</a>
            </div>

            <!-- Bar action: search + tambah -->
            <div class="bar-action" style="display:flex; justify-content:space-between; align-items:center; margin:15px 0;">
                <!-- Optional search box (boleh dikeluarkan jika tak nak) -->
                <form method="GET" id="formCari" style="flex:1; max-width:480px; margin-right:10px; display:flex; gap:8px; align-items:center;">
                    <select name="id_sesi" onchange="this.form.submit()" style="padding:10px; border-radius:8px; border:1px solid #ccc;">
                        <option value="">-- Pilih Sesi --</option>
                        <?php mysqli_data_seek($list_sesi,0); while($sesi_row = mysqli_fetch_assoc($list_sesi)): ?>
                            <option value="<?= $sesi_row['id_sesi'] ?>" <?= ($sesi_row['id_sesi'] == $id_sesi) ? 'selected' : '' ?>><?= htmlspecialchars($sesi_row['nama_sesi']) ?></option>
                        <?php endwhile; ?>
                    </select>

                    <input
                        type="text"
                        name="cari"
                        placeholder="Cari unit / guru..."
                        id="inputCari"
                        value="<?= htmlspecialchars($cari) ?>"
                        style="flex:1; padding:10px; border-radius:8px; border:1px solid #ccc;">

                    <input type="hidden" name="menu" value="<?= htmlspecialchars($menu) ?>"> <!-- kekalkan sub-menu -->
                </form>

                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <button class="btn-export" onclick="location.href='export_kelabunit_excel.php?menu=<?= htmlspecialchars($menu) ?>&id_sesi=<?= $id_sesi ?>'">
                        <i class="fa fa-file-excel-o"></i> Eksport <?= $selected ?>
                    </button>

                    <!-- Butang tambah -->
                    <button class="btn-tambah" onclick="location.href='tambah_kelabunit_pilihan.php?jenis=<?= $selected ?>'">
                        <i class="fa fa-plus"></i> Tambah <?= $selected ?> Baharu
                    </button>
                </div>
            </div>

            <div class="table-box">

                <?php if ($id_sesi > 0): ?>

                    <div style="margin-bottom:15px;">
                        <strong>Sesi dipilih: </strong>
                        <?php $sname = mysqli_fetch_assoc(mysqli_query($sambung, "SELECT nama_sesi FROM sesi WHERE id_sesi='$id_sesi'"))['nama_sesi'] ?? '-'; ?>
                        <?= htmlspecialchars($sname) ?>
                    </div>

                    <table>
                        <tr>
                            <th>Nama <?= $selected ?></th>
                            <th>Jenis</th>
                            <th>Guru Penasihat</th>
                            <th>Guru Biasa</th>
                            <th>Status</th>
                            <th style="padding-left:35px">Tindakan</th>

                        </tr>
                        <?php $no = 1; while ($row = mysqli_fetch_assoc($senarai)): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['nama_unit']) ?></td>
                                <td><?= htmlspecialchars($row['jenis_unit']) ?></td>
                                <td>
                                    <?= $row['nama_penasihat'] ? htmlspecialchars($row['nama_penasihat']) : '<em>Belum ditetapkan</em>' ?>
                                </td>

                                <td>
                                    <?= $row['nama_guru_biasa'] ? htmlspecialchars($row['nama_guru_biasa']) : '<em>Tiada</em>' ?>
                                </td>

                                <td>
                                    <?php if ($row['status_unit'] == 'aktif'): ?>
                                        <span style="color:#28a745;font-weight:600">Aktif</span>
                                    <?php else: ?>
                                        <span style="color:#dc3545;font-weight:600">Tidak Aktif</span>
                                    <?php endif; ?>
                                </td>

                                <td style="padding-left:35px">
                                    <div style="display:flex;gap:10px;flex-wrap:wrap">
                                        <?php if ($row['status_unit'] == 'aktif'): ?>
                                            <button class="btn-action" onclick="location.href='senarai_pelajar_kelab.php?id_unit=<?= $row['id_unit'] ?>&id_sesi=<?= $id_sesi ?>'">
                                                <i class="fa fa-users"></i> Senarai Pelajar
                                            </button>

                                            <button class="btn-action btn-add" onclick="location.href='tambah_pelajar_kelab.php?id_unit=<?= $row['id_unit'] ?>&id_sesi=<?= $id_sesi ?>'">
                                                <i class="fa fa-plus"></i> Tambah Pelajar
                                            </button>

                                            <?php if ($id_sesi > 0): ?>
                                                <button class="btn-action" onclick="location.href='assign_guru_unit.php?id_unit=<?= $row['id_unit'] ?>&id_sesi=<?= $id_sesi ?>'">
                                                    <i class="fa fa-user-plus"></i> Assign Guru
                                                </button>
                                            <?php else: ?>
                                                <button class="btn-action" style="opacity:0.7; cursor:not-allowed;" onclick="alert('Sila pilih sesi terlebih dahulu.')">
                                                    <i class="fa fa-user-plus"></i> Assign Guru
                                                </button>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <button class="btn-action" style="opacity:0.5; cursor:not-allowed;" onclick="alert('Unit tidak aktif. Tidak boleh tambah pelajar.')">
                                                <i class="fa fa-users"></i> Senarai Pelajar
                                            </button>

                                            <button class="btn-action btn-add" style="opacity:0.5; cursor:not-allowed;" onclick="alert('Unit tidak aktif. Tidak boleh tambah pelajar.')">
                                                <i class="fa fa-plus"></i> Tambah Pelajar
                                            </button>

                                            <button class="btn-action" style="opacity:0.5; cursor:not-allowed;" onclick="alert('Unit tidak aktif. Tidak boleh assign guru.')">
                                                <i class="fa fa-user-plus"></i> Assign Guru
                                            </button>
                                        <?php endif; ?>

                                        <?php if ($row['status_unit'] == 'aktif'): ?>
                                            <button class="btn-action" style="background:#dc3545" onclick="if(confirm('Nyahaktifkan unit ini?')) location.href='?menu=<?= $menu ?>&toggle_status=nyahaktif&id_unit=<?= $row['id_unit'] ?>&id_sesi=<?= $id_sesi ?>'">
                                            <i class="fa fa-ban"></i> Nyahaktif
                                        </button>
                                    <?php else: ?>
                                        <button class="btn-action"
                                            style="background:#28a745"
                                            onclick="if(confirm('Aktifkan semula unit ini?')) location.href='?menu=<?= $menu ?>&toggle_status=aktif&id_unit=<?= $row['id_unit'] ?>&id_sesi=<?= $id_sesi ?>'">
                                            <i class="fa fa-check"></i> Aktifkan
                                        </button>
                                    <?php endif; ?>

                                </div>
                            </td>

                        </tr>
                    <?php endwhile; ?>
                </table>

                <?php else: ?>
                    <div style="padding:20px; text-align:center; color:#666;">
                        <p><i class="fa fa-info-circle" style="font-size:20px; margin-right:8px;"></i><strong>Tiada sesi aktif</strong></p>
                        <p style="font-size:14px; margin-top:8px;">Sila buat sesi aktif terlebih dahulu.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function toggleMenu() {
            document.getElementById('menu').classList.toggle('tutup');
        }
        let timer = null;
        document.getElementById('inputCari').addEventListener('keyup', function() {
            clearTimeout(timer);
            timer = setTimeout(() => {
                document.getElementById('formCari').submit();
            }, 400);
        });
    </script>
    <script src="includes/notif.js"></script>
</body>

</html>
