<?php
session_start();

if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'pelajar') {
    header("Location: pelajar_login.php");
    exit();
}

require '../db.php';

$id_pengguna = $_SESSION['id_pengguna'];

$dataPelajar = mysqli_fetch_assoc(mysqli_query($sambung, "
    SELECT p.id_pelajar, u.nama_penuh, u.peranan
    FROM pelajar p
    JOIN pengguna u ON p.id_pengguna = u.id_pengguna
    WHERE p.id_pengguna='$id_pengguna'
"));

if (!$dataPelajar) {
    header("Location: pelajar_login.php");
    exit();
}

$id_pelajar = $dataPelajar['id_pelajar'];
$nama_penuh = $dataPelajar['nama_penuh'];
$peranan = strtoupper($dataPelajar['peranan']);

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$aktiviti = mysqli_fetch_assoc(mysqli_query($sambung, "SELECT * FROM aktiviti_luar WHERE id_aktiviti_luar = '$id' AND id_pelajar = '$id_pelajar'"));

if (!$aktiviti) {
    echo "<script>alert('Rekod tidak dijumpai.'); window.location='penyertaan_pelajar.php?tab=luar';</script>";
    exit();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_aktiviti   = mysqli_real_escape_string($sambung, $_POST['nama_aktiviti'] ?? '');
    $penganjur       = mysqli_real_escape_string($sambung, $_POST['penganjur'] ?? '');
    $kategori        = mysqli_real_escape_string($sambung, $_POST['kategori'] ?? '');
    $peringkat       = mysqli_real_escape_string($sambung, $_POST['peringkat'] ?? '');
    $pencapaian      = mysqli_real_escape_string($sambung, $_POST['pencapaian'] ?? '');
    $tarikh_aktiviti = $_POST['tarikh_aktiviti'] ?? '';

    if ($nama_aktiviti === '') {
        $errors[] = 'Nama aktiviti tidak boleh kosong.';
    }
    if ($penganjur === '') {
        $errors[] = 'Nama penganjur diperlukan.';
    }
    if ($kategori === '') {
        $errors[] = 'Sila pilih kategori aktiviti.';
    }
    if ($peringkat === '') {
        $errors[] = 'Sila pilih peringkat aktiviti.';
    }
    if ($tarikh_aktiviti === '') {
        $errors[] = 'Tarikh aktiviti diperlukan.';
    }

    $folder_poster = '../poster/';
    $folder_bskk   = '../bskk/';
    $folder_sijil  = '../sijil_luar/';

    $poster = $aktiviti['poster'];
    $bskk = $aktiviti['surat_bskk'];
    $sijil_list = trim($aktiviti['sijil'] ?? '');

    if (!empty($_FILES['poster']['name'])) {
        if (!empty($poster) && file_exists($folder_poster . $poster)) {
            @unlink($folder_poster . $poster);
        }

        $asal = $_FILES['poster']['name'];
        $tmp  = $_FILES['poster']['tmp_name'];
        $poster = time() . '_poster_' . preg_replace('/\s+/', '_', $asal);
        move_uploaded_file($tmp, $folder_poster . $poster);
    }

    if (!empty($_FILES['bskk']['name'])) {
        if (!empty($bskk) && file_exists($folder_bskk . $bskk)) {
            @unlink($folder_bskk . $bskk);
        }

        $asal = $_FILES['bskk']['name'];
        $tmp  = $_FILES['bskk']['tmp_name'];
        $bskk = time() . '_bskk_' . preg_replace('/\s+/', '_', $asal);
        move_uploaded_file($tmp, $folder_bskk . $bskk);
    }

    if (!empty($_FILES['sijil']['name'][0])) {
        $existingSijil = [];
        if (!empty($sijil_list)) {
            $existingSijil = array_filter(array_map('trim', explode(',', $sijil_list)));
        }

        foreach ($_FILES['sijil']['name'] as $key => $name) {
            if (!empty($name)) {
                $tmp = $_FILES['sijil']['tmp_name'][$key];
                $newName = time() . '_sijil_' . preg_replace('/\s+/', '_', $name);
                move_uploaded_file($tmp, $folder_sijil . $newName);
                $existingSijil[] = $newName;
            }
        }

        $sijil_list = implode(',', $existingSijil);
    }

    if (empty($errors)) {
        $update = mysqli_query($sambung, "
            UPDATE aktiviti_luar SET
                nama_aktiviti_luar = '$nama_aktiviti',
                penganjur = '$penganjur',
                kategori = '$kategori',
                peringkat = '$peringkat',
                pencapaian = '$pencapaian',
                tarikh_aktiviti = '$tarikh_aktiviti',
                poster = '$poster',
                surat_bskk = " . ($bskk ? "'$bskk'" : "NULL") . ",
                sijil = " . ($sijil_list ? "'$sijil_list'" : "NULL") . "
            WHERE id_aktiviti_luar = '$id'
                AND id_pelajar = '$id_pelajar'
        ");

        if (!$update) {
            $errors[] = 'Gagal kemaskini rekod: ' . mysqli_error($sambung);
        } else {
            echo "<script>alert('Rekod aktiviti luar berjaya dikemaskini.'); window.location='penyertaan_pelajar.php?tab=luar';</script>";
            exit();
        }
    }
}

function ambil_nama_depan($nama_penuh)
{
    $kata = preg_split('/\s+/', trim($nama_penuh));
    $hasil = [];

    foreach ($kata as $item) {
        if (strtolower($item) == 'bin' || strtolower($item) == 'binti') {
            break;
        }
        $hasil[] = $item;
        if (count($hasil) == 2) break;
    }

    return implode(' ', $hasil);
}

$nama_pendek = ambil_nama_depan($nama_penuh);
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Kemaskini Aktiviti Luar | MyKoku</title>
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
            background: #e6e6e6;
            color: #333;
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
            max-width: 600px;
            margin: 30px auto;
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        h1 {
            margin-bottom: 20px;
            font-size: 26px;
            color: #1f2937;
        }

        .subtitle {
            margin-bottom: 24px;
            color: #4b5563;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #1f2937;
        }

        .form-group input[type=text],
        .form-group input[type=date],
        .form-group select {
            width: 100%;
            padding: 12px 14px;
            border-radius: 10px;
            border: 1px solid #d1d5db;
            background: #f7f7f7;
            font-size: 15px;
            outline: none;
            transition: all 0.2s ease;
        }

        .form-group input[type=text]:focus,
        .form-group input[type=date]:focus,
        .form-group select:focus {
            border-color: #0b4da2;
            background: #fff;
        }

        .file-upload {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }

        .file-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 14px;
            border-radius: 10px;
            background: #eef3ff;
            color: #0b4da2;
            cursor: pointer;
            border: 1px solid #dbe4ff;
            transition: all 0.2s ease;
        }

        .file-btn:hover {
            background: #0b4da2;
            color: #fff;
        }

        .file-info {
            color: #4b5563;
            font-size: 14px;
        }

        .btn-group {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 24px;
        }

        .btn {
            padding: 12px 18px;
            border-radius: 10px;
            color: #fff;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: #1c6ed5;
        }

        .btn-secondary {
            background: #6c757d;
        }

        .btn-danger {
            background: #dc3545;
        }

        .btn:hover {
            opacity: 0.95;
        }

        .pesan {
            margin-bottom: 20px;
            padding: 14px 16px;
            border-radius: 12px;
            background: #f8d7da;
            color: #842029;
        }

        .pesan.success {
            background: #d4edda;
            color: #155724;
        }

        .back-link {
            color: #fff;
            text-decoration: none;
        }
    </style>
</head>

<body>
    <div class="header">
        <div class="kiri">
            <button class="btn-back" onclick="location.href='penyertaan_pelajar.php'">
                <i class="fa fa-arrow-left"></i>
            </button>
            <strong>Kemaskini Pelajar</strong>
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

    <div class="container">
        <?php if (!empty($errors)): ?>
            <div class="pesan"><?php echo implode('<br>', $errors); ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Nama Aktiviti</label>
                <input type="text" name="nama_aktiviti" value="<?= htmlspecialchars($_POST['nama_aktiviti'] ?? $aktiviti['nama_aktiviti_luar']) ?>" required>
            </div>

            <div class="form-group">
                <label>Nama Penganjur</label>
                <input type="text" name="penganjur" value="<?= htmlspecialchars($_POST['penganjur'] ?? $aktiviti['penganjur']) ?>" required>
            </div>

            <div class="form-group">
                <label>Kategori Aktiviti</label>
                <select name="kategori" required>
                    <option value="">-- Pilih Kategori --</option>
                    <option value="kelab" <?= (($_POST['kategori'] ?? $aktiviti['kategori']) === 'kelab') ? 'selected' : '' ?>>Kelab</option>
                    <option value="unit" <?= (($_POST['kategori'] ?? $aktiviti['kategori']) === 'unit') ? 'selected' : '' ?>>Unit Beruniform</option>
                    <option value="sukan" <?= (($_POST['kategori'] ?? $aktiviti['kategori']) === 'sukan') ? 'selected' : '' ?>>Sukan</option>
                </select>
            </div>

            <div class="form-group">
                <label>Peringkat</label>
                <select name="peringkat" required>
                    <option value="">-- Pilih Peringkat --</option>
                    <?php foreach (['Sekolah', 'Daerah', 'Negeri', 'Kebangsaan', 'Antarabangsa'] as $option): ?>
                        <option value="<?= $option ?>" <?= (($_POST['peringkat'] ?? $aktiviti['peringkat']) === $option) ? 'selected' : '' ?>><?= $option ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Pencapaian</label>
                <input type="text" name="pencapaian" value="<?= htmlspecialchars($_POST['pencapaian'] ?? $aktiviti['pencapaian']) ?>" placeholder="Contoh: Johan / Penyertaan">
            </div>

            <div class="form-group">
                <label>Tarikh Aktiviti</label>
                <input type="date" name="tarikh_aktiviti" value="<?= htmlspecialchars($_POST['tarikh_aktiviti'] ?? $aktiviti['tarikh_aktiviti']) ?>" max="<?= date('Y-m-d') ?>" required>
            </div>

            <div class="form-group">
                <label>Poster Program</label>
                <div class="file-upload">
                    <label for="poster" class="file-btn"><i class="fa fa-image"></i> Pilih Poster</label>
                    <span class="file-info"><?= $aktiviti['poster'] ? htmlspecialchars($aktiviti['poster']) : 'Tiada fail sedia ada' ?></span>
                </div>
                <input type="file" id="poster" name="poster" accept="application/pdf,image/*" style="display:none;">
            </div>

            <div class="form-group">
                <label>Surat BSKK (Jika Ada)</label>
                <div class="file-upload">
                    <label for="bskk" class="file-btn"><i class="fa fa-file"></i> Pilih Surat</label>
                    <span class="file-info"><?= $aktiviti['surat_bskk'] ? htmlspecialchars($aktiviti['surat_bskk']) : 'Tiada fail sedia ada' ?></span>
                </div>
                <input type="file" id="bskk" name="bskk" accept="application/pdf" style="display:none;">
            </div>

            <div class="form-group">
                <label>Sijil Penyertaan / Pencapaian (Boleh lebih dari 1)</label>
                <div class="file-upload">
                    <label for="sijil" class="file-btn"><i class="fa fa-upload"></i> Pilih Sijil</label>
                    <span class="file-info"><?= $aktiviti['sijil'] ? htmlspecialchars($aktiviti['sijil']) : 'Tiada fail sedia ada' ?></span>
                </div>
                <input type="file" id="sijil" name="sijil[]" accept="application/pdf,image/*" multiple style="display:none;">
            </div>

            <div class="btn-group">
                <button type="submit" name="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan Perubahan</button>
                <a href="penyertaan_pelajar.php?tab=luar" class="btn btn-secondary"><i class="fa fa-arrow-left"></i> Kembali</a>
            </div>
        </form>
    </div>
    </div>
    </div>
    
    <script src="includes/notif.js"></script>
</body>

</html>