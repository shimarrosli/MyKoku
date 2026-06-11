<?php
session_start();

// =================== KAWALAN AKSES ===================
if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login_admin.php");
    exit();
}

// =================== SAMBUNG DATABASE ===================
require '../db.php';

// =================== DAPATKAN DATA PENGUMUMAN ===================
$id_pengumuman = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$sql = mysqli_query($sambung, "
    SELECT * 
    FROM pengumuman 
    WHERE id_pengumuman = $id_pengumuman
");

$pengumuman = mysqli_fetch_assoc($sql);
if (!$pengumuman) {
    die("Pengumuman tidak dijumpai.");
}

// =================== PROSES KEMASKINI ===================
$ralat = "";

if (isset($_POST['simpan'])) {

    $tajuk = trim($_POST['tajuk_pengumuman']);
    $kandungan = trim($_POST['kandungan']);
    $target = $_POST['target'] ?? 'semua';
    $tarikh_tamat = !empty($_POST['tarikh_tamat']) ? $_POST['tarikh_tamat'] : null;

    if ($tajuk == "" || $kandungan == "" || $target == "") {
        $ralat = "Sila lengkapkan semua maklumat.";
    } else {

        $stmt = mysqli_prepare($sambung, "
            UPDATE pengumuman
            SET tajuk_pengumuman=?, kandungan=?, target=?, tarikh_tamat=?
            WHERE id_pengumuman=?
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "ssssi",
            $tajuk,
            $kandungan,
            $target,
            $tarikh_tamat,
            $id_pengumuman
        );

        mysqli_stmt_execute($stmt);

        header("Location: pengumuman_adminpage.php?view=aktif");
        exit();
    }
}

// =================== DAPATKAN SENARAI UNIT ===================
$unit_query = mysqli_query($sambung, "SELECT id_unit, nama_unit FROM unit_koku ORDER BY nama_unit ASC");
$unit_list = [];
while ($row = mysqli_fetch_assoc($unit_query)) {
    $unit_list[] = $row;
}
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Edit Pengumuman | MyKoku</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f0f2f5;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .card {
            background: #fff;
            border-radius: 15px;
            padding: 30px 35px;
            width: 100%;
            max-width: 650px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }

        h2 {
            color: #1c6ed5;
            margin-bottom: 25px;
            font-weight: 600;
            text-align: center;
        }

        form {
            display: flex;
            flex-direction: column;
        }

        label {
            margin-bottom: 6px;
            font-weight: 500;
            color: #333;
        }

        input[type=text],
        textarea,
        select,
        input[type=date] {
            width: 100%;
            box-sizing: border-box;
            padding: 12px 15px;
            border-radius: 10px;
            border: 1px solid #ccc;
            font-size: 14px;
            outline: none;
            transition: 0.3s;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }

        input[type=text],
        textarea,
        select,
        input[type=date] {
            width: 100%;
            box-sizing: border-box;
            padding: 12px 15px;
            border-radius: 10px;
            border: 1px solid #ccc;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
            /* pastikan sama */
            outline: none;
            transition: 0.3s;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }

        textarea {
            resize: vertical;
            min-height: 120px;
        }

        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: 0.3s;
        }

        .btn-simpan {
            background: #1c6ed5;
            color: #fff;
            width: 48%;
        }

        .btn-simpan:hover {
            background: #155bb5;
        }

        .btn-batal {
            background: #7f8c8d;
            color: #fff;
            width: 48%;
            margin-left: 4%;
        }

        .btn-batal:hover {
            background: #707b7c;
        }

        .error {
            background: #fdecea;
            color: #c0392b;
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 15px;
            font-size: 14px;
        }

        @media(max-width:600px) {

            .btn-simpan,
            .btn-batal {
                width: 100%;
                margin-left: 0;
                margin-top: 10px;
            }
        }
    </style>
</head>

<body>

    <div class="card">
        <h2>Edit Pengumuman</h2>

        <?php if ($ralat): ?>
            <div class="error"><?= htmlspecialchars($ralat) ?></div>
        <?php endif; ?>

        <form method="post">
            <label for="tajuk_pengumuman">Tajuk Pengumuman</label>
            <input type="text" id="tajuk_pengumuman" name="tajuk_pengumuman" value="<?= htmlspecialchars($pengumuman['tajuk_pengumuman']) ?>" required>

            <label for="kandungan">Kandungan</label>
            <textarea id="kandungan" name="kandungan" required><?= htmlspecialchars($pengumuman['kandungan']) ?></textarea>

            <label for="target">Target</label>
            <select id="target" name="target" required onchange="toggleUnit(this.value)">
                <option value="semua" <?= ($pengumuman['target'] === 'semua') ? 'selected' : '' ?>>Semua</option>
                <option value="unit_koku" <?= ($pengumuman['target'] === 'unit_koku') ? 'selected' : '' ?>>Unit Koku</option>
            </select>

            <div id="unitDiv" style="display:<?= ($pengumuman['target'] === 'unit_koku') ? 'block' : 'none' ?>;">
                <label for="id_unit">Pilih Unit</label>
                <select id="id_unit" name="id_unit">
                    <option value="">-- Sila Pilih --</option>
                    <?php foreach ($unit_list as $unit): ?>
                        <option value="<?= $unit['id_unit'] ?>" <?= ($pengumuman['id_unit'] == $unit['id_unit']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($unit['nama_unit']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <label for="tarikh_tamat">Tarikh Tamat</label>
            <input type="date" id="tarikh_tamat" name="tarikh_tamat" value="<?= $pengumuman['tarikh_tamat'] ?>">

            <div style="display:flex; justify-content:space-between; gap:4%;">
                <button type="submit" name="simpan" class="btn btn-simpan">Simpan</button>
                <button type="button" class="btn btn-batal" onclick="window.history.back();">Batal</button>
            </div>
        </form>
    </div>

    <script>
        function toggleUnit(value) {
            document.getElementById('unitDiv').style.display = (value === 'unit_koku') ? 'block' : 'none';
        }
    </script>
    
    <script src="includes/notif.js"></script>

</body>

</html>