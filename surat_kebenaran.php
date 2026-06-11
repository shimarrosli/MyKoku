<?php
session_start();
/* ================== SAMBUNG DATABASE ================== */
require '../db.php';

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: pelajar_login.php");
    exit();
}

$id_pengguna = $_SESSION['id_pengguna'];
$id_aktiviti = $_GET['id'];

/* ================== DATA PELAJAR ================== */
$dataPelajar = mysqli_fetch_assoc(mysqli_query($sambung, "
    SELECT u.nama_penuh, u.no_ic,
           p.tahun, p.kelas,
           p.nama_penjaga, p.no_tel_penjaga
    FROM pengguna u
    LEFT JOIN pelajar p ON p.id_pengguna = u.id_pengguna
    WHERE u.id_pengguna='$id_pengguna'
"));

/* ================== AMBIL ID PENGGUNA GURU ================== */
$dataGuru = mysqli_fetch_assoc(mysqli_query($sambung, "
    SELECT g.id_pengguna
    FROM aktiviti a
    JOIN guru_unit_koku guk 
        ON a.id_unit = guk.id_unit
    JOIN guru g
        ON guk.id_guru = g.id_guru
    WHERE a.id_aktiviti = '$id_aktiviti'
    AND guk.peranan = 'penasihat'
    AND guk.status = 'aktif'
"));

/* ================== DATA AKTIVITI ================== */
$aktiviti = mysqli_fetch_assoc(mysqli_query($sambung, "
    SELECT *
    FROM aktiviti
    WHERE id_aktiviti='$id_aktiviti'
"));

/* ================== CHECK PENDAFTARAN ================== */
$pendaftaran = mysqli_fetch_assoc(mysqli_query($sambung, "
    SELECT id_pendaftaran
    FROM pendaftaran_aktiviti
    WHERE id_pengguna='$id_pengguna'
    AND id_aktiviti='$id_aktiviti'
    LIMIT 1
"));

/* elak error kalau tak jumpa */
$id_pendaftaran = $pendaftaran['id_pendaftaran'] ?? 0;

/* ================== CHECK DUPLICATE ================== */
$check = mysqli_query($sambung, "
    SELECT *
    FROM surat_kebenaran_parent
    WHERE id_pendaftaran='$id_pendaftaran'
    LIMIT 1
");

$dah_hantar = mysqli_num_rows($check);

$unit = mysqli_fetch_assoc(mysqli_query($sambung, "
    SELECT nama_unit
    FROM unit_koku
    WHERE id_unit='{$aktiviti['id_unit']}'
"));

/* ================== SIMPAN ================== */
if (isset($_POST['hantar']) && $dah_hantar == 0 && $id_pendaftaran != 0) {

    $ic = mysqli_real_escape_string($sambung, $_POST['ic']);
    $alamat = mysqli_real_escape_string($sambung, $_POST['alamat']);
    $penyakit = mysqli_real_escape_string($sambung, $_POST['penyakit']);
    $signature = mysqli_real_escape_string($sambung, $_POST['signature']);

    mysqli_query($sambung, "
        INSERT INTO surat_kebenaran_parent
        (
            id_pendaftaran,
            no_ic,
            alamat,
            penyakit,
            pengesahan
        )
        VALUES
        (
            '$id_pendaftaran',
            '$ic',
            '$alamat',
            '$penyakit',
            1
        )
        ");

    echo "
    <script>
        alert('Surat berjaya dihantar!');
        window.location.href='aktiviti_pelajar.php?tab=status';
    </script>
    ";
    exit();
}

/* ================== NOTIF PELAJAR ================== */

mysqli_query($sambung, "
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
        'Penghantaran Berjaya',
        'Surat kebenaran anda telah dihantar.',
        'aktiviti_pelajar.php?tab=status'
    )
");

/* ================== NOTIF GURU ================== */

mysqli_query($sambung, "
    INSERT INTO notifikasi
    (
        id_pengguna,
        tajuk,
        mesej,
        link
    )
    VALUES
    (
        '{$dataGuru['id_pengguna']}',
        'Surat Kebenaran Diterima',
        'Surat Kebenaran telah diisi oleh penjaga.',
        'senarai_pelajar_aktiviti.php?id=$id_aktiviti'
    )
");
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Surat Kebenaran Waris</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif
        }

        body {
            background: #e6e6e6;
            font-family: "Georgia", "Times New Roman", serif;
            color: #222;
        }

        .header {
            background: #1c6ed5;
            color: #fff;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        h2 {
            text-align: center;
            font-size: 22px;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin-top: 10px;
        }

        .subtitle {
            text-align: center;
            font-size: 14px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #444;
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

        .btn-kembali {
            background: #f3f4f6;
            color: #374151;
        }

        .btn-kembali:hover {
            background: #dde3ea;
        }

        .notice-box {
            max-width: 900px;
            margin: 20px auto 10px;
            background: #fff8e1;
            border: 1px solid #ffc107;
            border-left: 6px solid #ffb300;
            padding: 25px 20px;
            border-radius: 8px;
            font-size: 14px;
            color: #333;
        }

        .notice-box p {
            margin-top: 6px;
            margin-bottom: 5px;
            line-height: 1.6;
        }

        .container {
            background: #fff;
            max-width: 900px;
            margin: 20px auto;
            padding: 50px 60px;
            border: 1px solid #000;
            border-radius: 2px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        .top-code {
            font-size: 14px;
            margin-bottom: 10px;
        }

        h2 {
            text-align: center;
            margin: 0;
            font-size: 26px;
        }

        .subtitle {
            text-align: center;
            margin-top: 8px;
            margin-bottom: 35px;
            font-size: 20px;
            font-weight: bold;
            text-transform: uppercase;
        }

        p {
            font-size: 16px;
            line-height: 1.8;
            text-align: justify;
            margin-bottom: 12px;
        }

        .line {
            display: inline-block;
            border-bottom: 1px solid #000;
            min-width: 200px;
            padding: 0 5px;
        }

        .line2 {
            display: inline-block;
            border-bottom: 1px dotted #000;
            min-width: 350px;
        }

        .input {
            width: 100%;
            border: none;
            border-bottom: 1px solid black;
            padding: 8px 0;
            font-size: 17px;
            font-family: "Times New Roman", serif;
            margin-top: 5px;
            outline: none;
        }

        textarea.input {
            resize: none;
            height: 70px;
        }

        .section {
            margin-top: 25px;
        }

        .table {
            width: 100%;
            margin-top: 20px;
            border-collapse: collapse;
        }

        .table td {
            padding: 8px 0;
            vertical-align: top;
            font-size: 18px;
        }

        .checkbox {
            margin-top: 30px;
            font-size: 18px;
        }

        .form-row {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 15px;
        }

        .form-label {
            width: 180px;
            font-weight: 600;
            color: #333;
            padding-top: 8px;
        }

        .form-input {
            flex: 1;
        }

        .input-box,
        .textarea-box {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-family: inherit;
            font-size: 14px;
            outline: none;
            transition: 0.2s;
        }

        .input-box:focus,
        .textarea-box:focus {
            border-color: #1c6ed5;
            box-shadow: 0 0 0 3px rgba(28, 110, 213, 0.1);
        }

        .textarea-box {
            resize: vertical;
            min-height: 80px;
        }

        .radio-error {
            color: red;
            font-weight: bold;
        }

        button {
            width: 100%;
            margin-top: 30px;
            padding: 14px;
            font-size: 17px;
            border: none;
            background: #ccc;
            color: #fff;
            cursor: not-allowed;
            transition: 0.3s;
        }

        button.active {
            background: #000;
            cursor: pointer;
        }

        .success {
            text-align: center;
            padding: 50px;
        }

        .success h1 {
            color: green;
        }

        .header-logo {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .logo {
            height: 80px;
            object-fit: contain;
        }

        .line {
            display: inline-block;
            border-bottom: 1px solid #000;
            min-width: 250px;
            padding: 0 5px;
        }

        .line-long {
            display: inline-block;
            border-bottom: 1px solid #000;
            min-width: 450px;
            padding: 0 5px;
        }

        .table {
            width: 100%;
            margin-top: 20px;
            border-collapse: collapse;
        }

        .table td {
            padding: 6px 0;
            font-size: 16px;
            vertical-align: top;
        }

        .section {
            margin-top: 20px;
            font-size: 16px;
            line-height: 1.8;
        }

        input.input,
        textarea.input {
            border: none;
            border-bottom: 1px solid #000;
            width: 100%;
            font-size: 16px;
            padding: 6px 0;
            outline: none;
            font-family: inherit;
        }

        textarea.input {
            height: 70px;
            resize: none;
        }

        .checkbox {
            margin-top: 25px;
            font-size: 16px;
        }

        .header-logo {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            align-items: center;
            margin-bottom: 25px;
        }

        .logo-kpm {
            height: 120px;
            justify-self: start;
            margin-left: -10px;
        }

        .logo-sekolah {
            height: 85px;
            justify-self: end;
            margin-right: 15px;
        }

        .title {
            text-align: center;
            font-weight: bold;
            font-size: 18px;
            line-height: 1.6;
        }

        .input-inline {
            border: none;
            outline: none;
            font-family: inherit;
            font-size: 16px;
            width: 100%;
            background: transparent;
        }

        .line {
            display: inline-block;
            border-bottom: 1px solid #000;
            min-width: 200px;
            padding: 0 5px;
        }

        .btn-kembali {
            position: sticky;
            top: 0;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin: 15px 0 10px 20px;
            padding: 10px 18px;
            font-size: 14px;
            font-weight: 500;
            background: #fff;
            color: #1c6ed5;
            border: 1px solid #1c6ed5;
            border-radius: 10px;
            text-decoration: none;
            width: fit-content;
            transition: 0.2s ease;
        }

        .btn-kembali:hover {
            background: #1c6ed5;
            color: #fff;
            transform: translateX(-3px);
        }

        .form-section {
            background: #fafafa;
            border: 1px solid #ddd;
            padding: 18px;
            border-radius: 10px;
            margin: 20px 0;
        }

        .form-block {
            margin: 12px 0;
        }

        .form-block label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
            color: #333;
        }

        .input-box {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        .radio-box {
            background: #fff;
            border: 1px solid #ddd;
            padding: 10px;
            border-radius: 8px;
        }

        .radio-box label {
            display: block;
            padding: 6px 0;
            cursor: pointer;
        }

        .input-box:focus {
            border-color: #1c6ed5;
            box-shadow: 0 0 0 3px rgba(28, 110, 213, 0.1);
        }

        .required {
            border-left: 4px solid #e74c3c;
            background: #fffdfd;
        }

        .inline-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
        }

        .inline-row label {
            font-weight: 600;
            min-width: 140px;
        }

        .inline-value {
            flex: 1;
            border-bottom: 1px solid #000;
            padding: 6px 8px;
            font-size: 15px;
        }

        .radio-big label {
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 8px;
            cursor: pointer;
        }

        .radio-big input[type="radio"] {
            transform: scale(1.3);
            accent-color: #1c6ed5;
        }

        .radio-big label:hover {
            background: #f3f4f6;
            border-radius: 6px;
        }

        .confirm-box {
            margin-top: 25px;
            padding: 15px;
            background: #eef6ff;
            border: 1px solid #1c6ed5;
            border-radius: 8px;
        }

        .confirm-label {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            cursor: pointer;
            font-size: 15px;
            line-height: 1.6;
            color: #222;
        }

        .confirm-label input[type="checkbox"] {
            transform: scale(1.3);
            margin-top: 3px;
            accent-color: #1c6ed5;
        }

        .confirm-label span {
            flex: 1;
        }
    </style>
</head>

<body>

    <a href="javascript:history.back()" class="btn-kembali">
        <i class="fa fa-arrow-left"></i>
        <span>Kembali</span>
    </a>

    <div class="notice-box">
        <b><i class="fa fa-info-circle"></i> Arahan Penting</b>
        <p>
            Sila isi semua maklumat yang diperlukan sebelum menghantar surat kebenaran ini.
            Pastikan semua maklumat adalah tepat untuk rekod rasmi sekolah.
        </p>
    </div>

    <div class="container">

        <div class="top-code">
            JPS/SPK-UK/06
        </div>

        <div class="header-logo">

            <img src="../Logo-KPM.png" alt="KPM" class="logo-kpm">

            <div class="title">
                KEMENTERIAN PENDIDIKAN MALAYSIA<br>
                SURAT KEBENARAN IBU BAPA / PENJAGA
            </div>

            <img src="../logo.png" alt="Sekolah" class="logo-sekolah">
        </div>

        <?php if ($dah_hantar > 0) { ?>

            <div class="success">
                <h1>✓ SURAT KEBENARAN TELAH DIHANTAR</h1>
                <p>Terima kasih. Surat kebenaran waris telah direkodkan.</p>
            </div>

        <?php } else { ?>

            <form method="POST">

                <h2>SURAT AKUAN KEBENARAN WARIS</h2>

                <div class="subtitle">
                    MENYERTAI AKTIVITI KOKURIKULUM
                </div>

                <p>
                    Saya <b><?= $dataPelajar['nama_penjaga'] ?></b>, dengan ini mengaku bahawa maklumat berikut adalah benar:
                </p>

                <div class="form-section">

                    <div class="form-block">
                        <label>No Kad Pengenalan (WAJIB)</label>
                        <input type="text" name="ic" class="input-box required" required
                            placeholder="Contoh: 010203-10-1234">
                    </div>

                    <div class="form-block">
                        <label>Alamat (WAJIB)</label>
                        <textarea name="alamat" class="input-box required" required
                            placeholder="Masukkan alamat penuh"></textarea>
                    </div>

                    <div class="form-block inline-row">
                        <label>No Telefon</label>
                        <div class="inline-value">
                            <?= $dataPelajar['no_tel_penjaga'] ?>
                        </div>
                    </div>

                </div>
                ,dengan ini mengaku bahawa saya adalah waris kepada murid seperti di bawah.
                </p>

                <p>
                    mengaku adalah waris kepada murid bernama di bawah :
                </p>

                <table class="table">

                    <tr>
                        <td width="220"><b>Nama Murid</b></td>
                        <td width="20">:</td>
                        <td>
                            <span class="line2">
                                <?= $dataPelajar['nama_penuh'] ?>
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <td><b>Kelas</b></td>
                        <td>:</td>
                        <td>
                            <span class="line2">
                                <?= $dataPelajar['tahun'] . ' ' . $dataPelajar['kelas'] ?>
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <td><b>No Pengenalan / Sijil Lahir</b></td>
                        <td>:</td>
                        <td>
                            <span class="line2">
                                <?= htmlspecialchars($dataPelajar['no_ic']) ?>
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <td><b>Sekolah</b></td>
                        <td>:</td>
                        <td>
                            <span class="line2">
                                SK Bangi
                            </span>
                        </td>
                    </tr>

                </table>

                <p>
                    Saya dengan ini memberi kebenaran bertulis saya kepada anak / jagaan saya untuk menyertai:
                </p>

                <table class="table">

                    <tr>
                        <td width="220"><b>Nama Program</b></td>
                        <td width="20">:</td>
                        <td>
                            <span class="line2">
                                <?= $aktiviti['nama_aktiviti'] ?>
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <td><b>Tempat</b></td>
                        <td>:</td>
                        <td>
                            <span class="line2">
                                <?= $aktiviti['tempat'] ?? '-' ?>
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <td><b>Tarikh</b></td>
                        <td>:</td>
                        <td>
                            <span class="line2">
                                <?= date('d F Y', strtotime($aktiviti['tarikh_aktiviti'])) ?>
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <td><b>Anjuran</b></td>
                        <td>:</td>
                        <td>
                            <span class="line2">
                                <?= $aktiviti['anjuran'] ?? 'Sekolah' ?>
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <td><b>Kelolaan</b></td>
                        <td>:</td>
                        <td>
                            <span class="line2">
                                <?= $unit['nama_unit'] ?? 'Unit Kokurikulum' ?>
                            </span>
                        </td>
                    </tr>

                </table>

                <div class="section">

                    <p>
                        2. Saya difahamkan bahawa soal keselamatan dan disiplin sentiasa diberi perhatian sewajarnya oleh Guru / Pegawai / Urusetia yang telah diamanahkan.
                    </p>

                    <p>
                        3. Saya dengan ini mengakui bahawa pelajar di atas mempunyai status kesihatan seperti berikut:
                    </p>

                    <div class="form-section">

                        <div class="form-block">
                            <label>Status Kesihatan</label>

                            <div id="penyakitGroup" class="radio-box radio-big">

                                <label>
                                    <input type="radio" name="status_penyakit" value="tiada">
                                    Tiada penyakit kronik / berjangkit
                                </label>

                                <label>
                                    <input type="radio" name="status_penyakit" value="ada">
                                    Ada penyakit
                                </label>

                            </div>
                        </div>

                        <div id="nyatakanBox" style="display:none;">
                            <div class="form-block">
                                <label>Nyatakan (jika ada)</label>
                                <input type="text" name="penyakit" class="input-box"
                                    placeholder="Contoh: Asma, alahan makanan">
                            </div>
                        </div>

                    </div>

                    <div id="nyatakanBox" style="display:none;">
                        <p>Nyatakan (jika ada):</p>
                        <input type="text" name="penyakit" class="input" placeholder="Contoh: Asma, alahan makanan">
                    </div>

                    <div class="section">

                        <table class="table">

                            <tr>
                                <td width="150">Tarikh</td>
                                <td width="20">:</td>
                                <td>
                                    <?= date('d/m/Y') ?>
                                </td>
                            </tr>

                        </table>

                    </div>

                    <div class="confirm-box">
                        <label class="confirm-label">
                            <input type="checkbox" id="setuju">
                            <span>
                                Saya mengesahkan bahawa semua maklumat yang diberikan adalah benar.
                            </span>
                        </label>
                    </div>

                    <button type="submit" name="hantar" id="btn" disabled>
                        HANTAR SURAT KEBENARAN
                    </button>

            </form>

        <?php } ?>

    </div>

    <script>
        const cb = document.getElementById('setuju');
        const btn = document.getElementById('btn');

        if (cb) {

            cb.addEventListener('change', function() {

                btn.disabled = !this.checked;

                if (this.checked) {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }

            });

        }

        document.addEventListener('DOMContentLoaded', function() {

            const radios = document.querySelectorAll('input[name="status_penyakit"]');
            const box = document.getElementById('nyatakanBox');
            const input = document.querySelector('input[name="penyakit"]');

            function toggleBox() {
                const selected = document.querySelector('input[name="status_penyakit"]:checked');

                if (selected && selected.value === 'ada') {
                    box.style.display = 'block';
                } else {
                    box.style.display = 'none';
                    if (input) input.value = '';
                }
            }

            radios.forEach(radio => {
                radio.addEventListener('change', toggleBox);
            });

            // run sekali masa load
            toggleBox();

        });

        document.querySelector('input[name="ic"]').addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, '');

            if (value.length > 6 && value.length <= 8) {
                value = value.slice(0, 6) + '-' + value.slice(6);
            } else if (value.length > 8) {
                value = value.slice(0, 6) + '-' + value.slice(6, 8) + '-' + value.slice(8, 12);
            }

            this.value = value;
        });

        const radios = document.querySelectorAll('input[name="status_penyakit"]');
        const group = document.getElementById('penyakitGroup');

        function checkRadio() {
            let checked = false;

            radios.forEach(r => {
                if (r.checked) checked = true;
            });

            if (!checked) {
                group.classList.add('radio-error');
            } else {
                group.classList.remove('radio-error');
            }
        }

        radios.forEach(r => {
            r.addEventListener('change', checkRadio);
        });
    </script>

</body>

</html>