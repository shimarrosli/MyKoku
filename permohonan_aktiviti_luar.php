<?php
session_start();

/* ================== KAWALAN AKSES ================== */
if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'pelajar') {
    header("Location: pelajar_login.php");
    exit();
}

/* ================== SAMBUNG DATABASE ================== */
require '../db.php';

$id_pengguna = $_SESSION['id_pengguna'];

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

/* ================== AMBIL SESI AKTIF ================== */
$sesi = mysqli_fetch_assoc(mysqli_query($sambung, "
    SELECT id_sesi
    FROM sesi
    WHERE status='aktif'
    LIMIT 1
"));

$id_sesi = $sesi['id_sesi'];

/* ================== SUBMIT ================== */
if (isset($_POST['submit'])) {

    /* ================== AMBIL DATA FORM ================== */
    $nama_aktiviti   = mysqli_real_escape_string($sambung, $_POST['nama_aktiviti']);
    $kategori        = mysqli_real_escape_string($sambung, $_POST['kategori']);
    $peringkat       = mysqli_real_escape_string($sambung, $_POST['peringkat']);
    $pencapaian      = mysqli_real_escape_string($sambung, $_POST['pencapaian']);
    $penganjur       = mysqli_real_escape_string($sambung, $_POST['penganjur']);
    $tarikh_aktiviti = $_POST['tarikh_aktiviti'];

    /* ================== FOLDER ================== */
    $folder_poster = "../poster/";
    $folder_bskk   = "../bskk/";
    $folder_sijil  = "../sijil_luar/";

    $poster = "";
    $bskk   = NULL;

    $sijil_array = [];

    /* ================== UPLOAD POSTER ================== */
    if (!empty($_FILES['poster']['name'])) {

        $asal = $_FILES['poster']['name'];
        $tmp  = $_FILES['poster']['tmp_name'];

        $poster = time() . '_poster_' . preg_replace('/\s+/', '_', $asal);

        move_uploaded_file($tmp, $folder_poster . $poster);
    }

    /* ================== UPLOAD BSKK ================== */
    if (!empty($_FILES['bskk']['name'])) {

        $asal = $_FILES['bskk']['name'];
        $tmp  = $_FILES['bskk']['tmp_name'];

        $bskk = time() . '_bskk_' . preg_replace('/\s+/', '_', $asal);

        move_uploaded_file($tmp, $folder_bskk . $bskk);
    }

    /* ================== UPLOAD SIJIL MULTIPLE ================== */
    if (!empty($_FILES['sijil']['name'][0])) {

        foreach ($_FILES['sijil']['name'] as $key => $name) {

            if (!empty($name)) {

                $tmp = $_FILES['sijil']['tmp_name'][$key];

                $newName = time() . '_sijil_' . preg_replace('/\s+/', '_', $name);

                move_uploaded_file($tmp, $folder_sijil . $newName);

                $sijil_array[] = $newName;
            }
        }
    }

    /* ================== GABUNG SIJIL ================== */
    $semua_sijil = implode(",", $sijil_array);

    /* ================== INSERT DATABASE ================== */
    $insert = mysqli_query($sambung, "
            INSERT INTO aktiviti_luar (
                id_pelajar,
                id_sesi,
                nama_aktiviti_luar,
                kategori,
                peringkat,
                pencapaian,
                penganjur,
                tarikh_aktiviti,
                poster,
                surat_bskk,
                sijil
            ) VALUES (
                '$id_pelajar',
                '$id_sesi',
                '$nama_aktiviti',
                '$kategori',
                '$peringkat',
                '$pencapaian',
                '$penganjur',
                '$tarikh_aktiviti',
                '$poster',
                " . ($bskk ? "'$bskk'" : "NULL") . ",
                '$semua_sijil'
            )
        ");

    if (!$sesi) {
        die("Tiada sesi aktif dijumpai");
    }

    /* ================== CHECK ERROR ================== */

    if (!$insert) {
        die("Ralat simpan data: " . mysqli_error($sambung));
    }

    /* ================== NOTIF PELAJAR ================== */

    $mesej_pelajar = "Permohonan aktiviti luar anda telah dihantar dan sedang diproses.";

    $notif_pelajar = mysqli_query($sambung, "
    INSERT INTO notifikasi
    (
        id_pengguna,
        tajuk,
        mesej,
        link
    )
    VALUES
    (
        '$id_pengguna',
        'Permohonan Aktiviti Luar',
        '$mesej_pelajar',
        'penyertaan_pelajar.php?tab=aktiviti_luar'
    )
");

    if (!$notif_pelajar) {
        die('Ralat notif pelajar: ' . mysqli_error($sambung));
    }

    /* ================== NOTIF ADMIN ================== */

    $mesej_admin = "Terdapat permohonan aktiviti luar baru daripada pelajar.";

    $notif_admin = mysqli_query($sambung, "
    INSERT INTO notifikasi
    (
        id_pengguna,
        tajuk,
        mesej,
        link
    )
    VALUES
    (
        '3',
        'Permohonan Baru',
        '$mesej_admin',
        'semakan_aktiviti_luar.php'
    )
");

    if (!$notif_admin) {
        die('Ralat notif admin: ' . mysqli_error($sambung));
    }

    /* ================== SUCCESS ================== */

    echo "
<script>
    alert('Permohonan berjaya dihantar!');
    window.location='penyertaan_pelajar.php?tab=aktiviti_luar';
</script>
";

    exit();
}
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Permohonan Aktiviti Luar</title>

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

        /* ================= HEADER ================= */

        .header {
            background: #1c6ed5;
            color: #fff;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .kiri {
            display: flex;
            align-items: center;
            gap: 15px;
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

        /* ================= CONTAINER ================= */

        .container {
            max-width: 700px;
            margin: 40px auto;
            background: #fff;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, .1);
        }

        h2 {
            margin-bottom: 20px;
        }

        .tajuk {
            margin-bottom: 20px;
        }

        .tajuk h1 {
            color: #2a2e33;
            font-size: 28px;
            margin-bottom: 5px;
        }

        .tajuk p {
            color: #666;
            font-size: 14px;
        }

        /* ================= CARD ================= */

        .form-box {
            background: #ffffff;
            padding: 35px;
            border-radius: 20px;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.08);
            max-width: 900px;
            margin: auto;
            border: 1px solid #eef2f7;
        }

        /* ================= INFO BOX ================= */

        .info-box {
            background: linear-gradient(135deg, #eef5ff, #f6f9ff);
            border-left: 5px solid #1c6ed5;
            padding: 16px 18px;
            border-radius: 12px;
            margin-bottom: 25px;
            color: #1e3a8a;
            font-size: 13px;
            line-height: 1.6;
        }

        /* ================= FORM ================= */

        .section-title {
            font-size: 15px;
            font-weight: 700;
            color: #2a2e33;
            margin-bottom: 18px;
            padding-bottom: 8px;
            border-bottom: 2px solid #eef2f7;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 22px 18px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-size: 13px;
            font-weight: 600;
            color: #374151;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            background: #f9fafb;
            font-size: 14px;
            transition: all 0.2s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #1c6ed5;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(28, 110, 213, 0.12);
            outline: none;
        }

        /* ================= UPLOAD ================= */

        .upload-box {
            background: #f8fbff;
            border: 2px dashed #c7d7ee;
            border-radius: 14px;
            padding: 20px;
        }

        .upload-box:hover {
            border-color: #1c6ed5;
        }

        input[type=file] {
            width: 100%;
            background: #fff;
            padding: 10px;
            border-radius: 10px;
            border: 1px solid #dbe3ef;
        }

        .upload-box small {
            display: block;
            margin-top: 8px;
            color: #666;
            font-size: 12px;
        }

        /* ================= BUTTON ================= */

        .btn-group {
            display: flex;
            gap: 12px;
            margin-top: 30px;
        }

        .btn {
            flex: 1;
            padding: 12px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .btn-simpan {
            background: linear-gradient(135deg, #1c6ed5, #0b4da2);
            color: white;
            box-shadow: 0 6px 15px rgba(28, 110, 213, 0.25);
        }

        .btn-simpan:hover {
            transform: translateY(-2px);
        }

        .btn-kembali {
            background: #f3f4f6;
            color: #374151;
        }

        .btn-kembali:hover {
            background: #dde3ea;
        }

        /* ===== UPLOAD SECTION UPGRADE ===== */
        .upload-box {
            background: #f9fbff;
            border: 1px solid #e3ecf7;
            border-radius: 16px;
            padding: 18px;
        }

        /* setiap item upload jadi "mini card" */
        .upload-item {
            background: #ffffff;
            border: 1px solid #e6eef8;
            border-radius: 14px;
            padding: 14px;
            margin-bottom: 14px;
            transition: 0.2s ease;
        }

        .upload-item:hover {
            border-color: #1c6ed5;
            box-shadow: 0 6px 16px rgba(28, 110, 213, 0.08);
        }

        /* label atas */
        .upload-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* button */
        .file-btn {
            background: #1c6ed5;
            color: #fff;
            padding: 8px 12px;
            border-radius: 10px;
            font-size: 12px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }

        .file-btn:hover {
            background: #0b4da2;
        }

        /* file text */
        .file-name {
            font-size: 12px;
            color: #6b7280;
            flex: 0 0 auto;
            text-align: right;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .file-upload {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 10px;
            padding: 12px;
            border: 2px dashed #cbd5e1;
            border-radius: 12px;
            background: #f8fbff;
        }

        .file-upload span {
            margin-left: 0;
            flex: 0 0 auto;
            white-space: nowrap;
        }

        #poster-name,
        #bskk-name,
        #sijil-name {
            font-size: 12px;
            color: #6b7280;
            white-space: nowrap;
        }

        .file-btn {
            background: #1c6ed5;
            color: #fff;
            padding: 10px 14px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 500;
        }

        .file-btn i {
            color: #fff;
        }

        .file-btn:hover {
            background: #0b4da2;
        }

        input[type="file"] {
            display: none;
        }

        .file-btn,
        .file-btn * {
            color: #fff !important;
        }

        #file-name {
            font-size: 13px;
            color: #6b7280;
        }

        /* ================= RESPONSIVE ================= */

        @media(max-width:768px) {

            .header {
                padding: 15px;
            }

            .grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: span 1;
            }

            .btn-group {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>
    <div class="header">
        <div class="kiri">
            <button class="btn-back" onclick="location.href='penyertaan_pelajar.php'">
                <i class="fa fa-arrow-left"></i>
            </button>
            <strong>Permohonan Aktiviti Luar</strong>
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
        <div class="tajuk">
            <h1>Permohonan Aktiviti Luar</h1>
            <p>Lengkapkan maklumat aktiviti luar yang telah anda sertai.</p>
        </div>

        <div class="form-box">

            <form method="POST" enctype="multipart/form-data">

                <div class="grid">

                    <div class="form-group full">
                        <label>Nama Aktiviti</label>
                        <input type="text"
                            name="nama_aktiviti"
                            placeholder="Contoh: Kejohanan Bola Sepak MSSM"
                            required>
                    </div>

                    <div class="form-group full">
                        <label>Nama Penganjur</label>

                        <input type="text"
                            name="penganjur"
                            placeholder="Contoh: Kementerian Pendidikan Malaysia"
                            required>
                    </div>

                    <div class="form-group">
                        <label>Kategori Aktiviti</label>

                        <select name="kategori" required>
                            <option value="">-- Pilih Kategori --</option>
                            <option value="kelab">Kelab</option>
                            <option value="unit">Unit Beruniform</option>
                            <option value="sukan">Sukan</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Peringkat</label>

                        <select name="peringkat" required>
                            <option value="">-- Pilih Peringkat --</option>
                            <option>Sekolah</option>
                            <option>Daerah</option>
                            <option>Negeri</option>
                            <option>Kebangsaan</option>
                            <option>Antarabangsa</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Pencapaian</label>

                        <input type="text"
                            name="pencapaian"
                            placeholder="Contoh: Johan / Naib Johan / Penyertaan">
                    </div>

                    <div class="form-group">
                        <label>Tarikh Aktiviti</label>

                        <input type="date"
                            name="tarikh_aktiviti"
                            max="<?= date('Y-m-d') ?>"
                            required>
                    </div>

                    <div class="form-group full">
                        <div class="upload-box">

                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                                <label style="font-weight:600; font-size:14px; color:#1f2937;">
                                    Dokumen Sokongan
                                </label>

                                <small style="color:#6b7280; font-size:12px;">
                                    Format dibenarkan: PDF / JPEG / PNG
                                </small>
                            </div>

                            <!-- POSTER WAJIB -->
                            <div style="margin-bottom:18px;">
                                <label style="font-weight:500; font-size:13px; color:#374151;">
                                    Poster Program <span style="color:#dc2626;">(WAJIB)</span>
                                </label>

                                <div class="file-upload">
                                    <input type="file" id="poster" name="poster"
                                        accept="application/pdf,image/*" hidden required>

                                    <label for="poster" class="file-btn">
                                        <i class="fa fa-image"></i> Pilih Poster
                                    </label>

                                    <span id="poster-name">Tiada fail dipilih</span>
                                </div>
                            </div>

                            <!-- BSKK OPTIONAL -->
                            <div style="margin-bottom:18px;">
                                <label style="font-weight:500; font-size:13px; color:#374151;">
                                    Surat BSKK <span style="color:#6b7280;">(Jika Ada)</span>
                                </label>

                                <div class="file-upload">
                                    <input type="file" id="bskk" name="bskk"
                                        accept="application/pdf" hidden>

                                    <label for="bskk" class="file-btn">
                                        <i class="fa fa-file"></i> Pilih Surat
                                    </label>

                                    <span id="bskk-name">Tiada fail dipilih</span>
                                </div>
                            </div>

                            <!-- SIJIL MULTIPLE -->
                            <div>
                                <label style="font-weight:500; font-size:13px; color:#374151;">
                                    Sijil Penyertaan / Pencapaian
                                    <span style="color:#6b7280;">(Boleh lebih dari 1)</span>
                                </label>

                                <div class="file-upload">
                                    <input type="file" id="sijil" name="sijil[]"
                                        accept="application/pdf,image/*" multiple>

                                    <label for="sijil" class="file-btn">
                                        <i class="fa fa-upload"></i> Pilih Sijil
                                    </label>

                                    <span id="sijil-name">Tiada fail dipilih</span>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="btn-group">

                    <button class="btn btn-simpan"
                        type="submit"
                        name="submit">

                        <i class="fa fa-paper-plane"></i>
                        Hantar Permohonan
                    </button>

                    <button class="btn btn-kembali"
                        type="button"
                        onclick="if(confirm('Kosongkan semua maklumat?')) this.form.reset();">
                        <i class="fa fa-eraser"></i>
                        Padam
                    </button>

                </div>

            </form>

        </div>

    </div>
    <script>
        function showFileName(inputId, labelId, multiple = false) {
            document.getElementById(inputId).addEventListener("change", function() {

                let label = document.getElementById(labelId);

                if (multiple) {
                    let files = Array.from(this.files).map(f => f.name);
                    label.textContent = files.length ? files.join(", ") : "Tiada fail dipilih";
                } else {
                    label.textContent = this.files[0] ?
                        this.files[0].name :
                        "Tiada fail dipilih";
                }
            });
        }

        showFileName("poster", "poster-name");
        showFileName("bskk", "bskk-name");
        showFileName("sijil", "sijil-name", true);
    </script>
    <script src="includes/notif.js"></script>
</body>

</html>