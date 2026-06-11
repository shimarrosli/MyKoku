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

function namaPendek($nama_penuh)
{
    $kata = explode(" ", trim($nama_penuh));
    $indeks_bin = array_search('bin', array_map('strtolower', $kata));
    $indeks_binti = array_search('binti', array_map('strtolower', $kata));
    if ($indeks_bin !== false) $kata = array_slice($kata, 0, $indeks_bin);
    elseif ($indeks_binti !== false) $kata = array_slice($kata, 0, $indeks_binti);
    return implode(" ", array_slice($kata, 0, 2));
}

$nama_pendek = $data_admin ? namaPendek($data_admin['nama_penuh']) : "ADMIN";
$peranan = strtoupper($_SESSION['peranan']);

/* ================== DAPATKAN UNIT ================== */
$id_unit = $_GET['id_unit'] ?? 0;
$sql_unit = mysqli_query(
    $sambung,
    "SELECT nama_unit, jenis_unit, status_unit 
     FROM unit_koku 
     WHERE id_unit = '$id_unit'"
);
$unit = mysqli_fetch_assoc($sql_unit);
if (!$unit) die("Unit tidak dijumpai");

/* Jika unit tidak aktif, reject akses */
if ($unit['status_unit'] != 'aktif') {
    header("Location: kelabunit_admin.php?menu=kelab&error=unit_tidak_aktif");
    exit();
}

/* ================== AMBIL GURU YANG DAH ASSIGN ================== */
$assigned = [
    'penasihat' => null,
    'guru_biasa' => []
];

if ($id_unit) {
    $sql_assigned = mysqli_query(
        $sambung,
        "SELECT id_guru, peranan
         FROM guru_unit_koku
         WHERE id_unit = '$id_unit'"
    );

    while ($row = mysqli_fetch_assoc($sql_assigned)) {
        if ($row['peranan'] == 'penasihat') {
            $assigned['penasihat'] = $row['id_guru'];
        } elseif ($row['peranan'] == 'guru_biasa') {
            $assigned['guru_biasa'][] = $row['id_guru'];
        }
    }
}

$gurusedia = $assigned['guru_biasa'] ?? []; // pastikan sentiasa ada array

/* ================== GURU PENASIHAT ================== */
$sql_penasihat = mysqli_query(
    $sambung,
    "SELECT g.id_guru, p.nama_penuh
     FROM guru g
     JOIN pengguna p ON g.id_pengguna = p.id_pengguna
     WHERE p.status_akaun = 'aktif'
       AND (g.id_guru NOT IN (
           SELECT id_guru 
           FROM guru_unit_koku
           WHERE peranan='penasihat' AND id_unit <> '$id_unit'
       ) OR g.id_guru = '" . ($assigned['penasihat'] ?? 0) . "')
     ORDER BY p.nama_penuh"
);

/* ================== GURU BIASA ================== */
$sql_guru_biasa = mysqli_query(
    $sambung,
    "SELECT g.id_guru, p.nama_penuh
     FROM guru g
     JOIN pengguna p ON g.id_pengguna = p.id_pengguna
     WHERE p.status_akaun = 'aktif'
       AND (g.id_guru NOT IN (
           SELECT u.id_guru
           FROM guru_unit_koku u
           JOIN unit_koku uk ON u.id_unit = uk.id_unit
           WHERE (u.peranan='guru_biasa' OR u.peranan='penasihat') AND uk.jenis_unit = '{$unit['jenis_unit']}'
       ) OR g.id_guru IN (" . implode(',', $assigned['guru_biasa'] ?: [0]) . "))
     ORDER BY p.nama_penuh"
);

$guru_biasa_all = [];
mysqli_data_seek($sql_guru_biasa, 0); // pastikan pointer query balik awal
while ($g = mysqli_fetch_assoc($sql_guru_biasa)) {
    $guru_biasa_all[$g['id_guru']] = $g['nama_penuh'];
}

$sql_sesi = mysqli_query($sambung, "
    SELECT id_sesi
    FROM sesi
    WHERE status = 'aktif'
    LIMIT 1
");

$data_sesi = mysqli_fetch_assoc($sql_sesi);

if (!$data_sesi) {
    die("Tiada sesi aktif ditemui.");
}

$id_sesi = $data_sesi['id_sesi'];

/* ================== SIMPAN DATA ================== */
$ralat = "";

if (isset($_POST['simpan'])) {
    $penasihat  = $_POST['guru_penasihat'] ?? '';
    $guru_biasa = isset($_POST['guru_biasa']) && $_POST['guru_biasa'] != ""
        ? explode(',', $_POST['guru_biasa'])
        : [];

    if ($penasihat == "") {
        $ralat = "Sila pilih Guru Penasihat.";
    } else {
        // padam assignment lama
        mysqli_query($sambung, "DELETE FROM guru_unit_koku WHERE id_unit = '$id_unit' AND id_sesi = '$id_sesi'");

        // simpan penasihat
        mysqli_query($sambung, "INSERT INTO guru_unit_koku(id_unit, id_guru, id_sesi, peranan) VALUES ('$id_unit', '$penasihat', '$id_sesi', 'penasihat')");
        // simpan guru biasa
        foreach ($guru_biasa as $id_guru) {
            if ($id_guru != "") {
                mysqli_query($sambung, "INSERT INTO guru_unit_koku(id_unit, id_guru, id_sesi, peranan) VALUES ('$id_unit', '$id_guru', '$id_sesi', 'guru_biasa')");
            }
        }

        $_SESSION['msg_berjaya'] = "Guru berjaya di-assign ke unit";
        header("Location: kelabunit_admin.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Assign Guru Unit | MyKoku</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="includes/notif-style.css">
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        /* CSS sama seperti sebelum ini (header, form, button, tag, dll) */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #e6e6e6;
        }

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

        .isi {
            padding: 30px;
            display: flex;
            justify-content: center;
        }

        .form-box {
            background: #fff;
            padding: 30px;
            border-radius: 18px;
            width: 100%;
            max-width: 650px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, .1);
        }

        .section-title {
            margin-top: 25px;
            font-weight: 600;
            color: #1c6ed5;
        }

        .form-group {
            margin-top: 15px;
            position: relative;
        }

        .form-group i {
            position: absolute;
            top: 50%;
            left: 12px;
            transform: translateY(-50%);
            color: #888;
        }

        .form-group select {
            width: 100%;
            padding: 12px 12px 12px 40px;
            border-radius: 10px;
            border: 1px solid #ccc;
        }

        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }

        .btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 500;
        }

        .btn-simpan {
            background: #1c6ed5;
            color: #fff;
        }

        .btn-padam {
            background: #dc3545;
            color: #fff;
        }

        .msg-ralat {
            background: #ffe6e6;
            color: #842029;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        #guru_biasa_tags span {
            margin-right: 5px;
            margin-top: 5px;
        }

        /* Untuk semua select2 agar nampak seragam */
        .select2-container--default .select2-selection--single {
            height: 44px;
            /* sama tinggi dengan input lain */
            padding: 5px 12px;
            border-radius: 10px;
            border: 1px solid #ccc;
            font-size: 14px;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 32px;
            /* center text vertikal */
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 32px;
            right: 10px;
        }

        .select2-container--default .select2-selection--multiple {
            min-height: 44px;
            border-radius: 10px;
            border: 1px solid #ccc;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__rendered li {
            line-height: 32px;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: #1c6ed5;
            color: #fff;
            border-radius: 12px;
            padding: 5px 10px;
            margin-top: 5px;
        }
    </style>
</head>

<body>

    <div class="header">
        <div class="kiri">
            <button class="btn-back" onclick="location.href='kelabunit_admin.php'">
                <i class="fa fa-arrow-left"></i>
            </button>
            <strong>Assign Guru Unit</strong>
        </div>
        <div class="pengguna">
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

            <h2><?= htmlspecialchars($unit['nama_unit']) ?></h2>
            <small><?= htmlspecialchars($unit['jenis_unit']) ?></small>

            <?php if ($ralat): ?>
                <div class="msg-ralat"><?= $ralat ?></div>
            <?php endif; ?>

            <form method="POST">

                <!-- Guru Penasihat -->
                <div class="section-title">Guru Penasihat</div>
                <div class="form-group">
                    <i class="fa fa-user"></i>
                    <select name="guru_penasihat" id="guru_penasihat" required style="width:100%">
                        <option value="">-- Pilih Guru Penasihat --</option>
                        <?php while ($g = mysqli_fetch_assoc($sql_penasihat)): ?>
                            <option value="<?= $g['id_guru'] ?>"
                                <?= ($assigned['penasihat'] ?? 0) == $g['id_guru'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($g['nama_penuh']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <!-- Guru Biasa -->
                <div class="section-title">Guru Biasa</div>
                <div class="form-group">
                    <i class="fa fa-users"></i>
                    <select id="guru_biasa_select" style="width:100%">
                        <option value="">-- Pilih Guru Biasa --</option>
                        <?php foreach ($guru_biasa_all as $id => $nama): ?>
                            <option value="<?= $id ?>"><?= htmlspecialchars($nama) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <div id="guru_biasa_tags">
                        <?php foreach ($assigned['guru_biasa'] as $id):
                            if (isset($guru_biasa_all[$id])):
                        ?>
                                <span class="tag" data-id="<?= $id ?>" style="display:inline-block;padding:5px 10px;margin:5px;background:#1c6ed5;color:#fff;border-radius:12px;">
                                    <?= htmlspecialchars($guru_biasa_all[$id]) ?> <i class="remove-tag" style="cursor:pointer;">x</i>
                                </span>
                        <?php endif;
                        endforeach; ?>
                    </div>
                    <input type="hidden" name="guru_biasa" id="guru_biasa_input" value="<?= implode(',', $assigned['guru_biasa'] ?? []) ?>">
                </div>

                <div class="btn-group">
                    <button type="submit" name="simpan" class="btn btn-simpan">
                        <i class="fa fa-save"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-padam"
                        onclick="if(confirm('Kosongkan pilihan?')) this.form.reset(); $('#guru_biasa_tags').html(''); $('#guru_biasa_input').val('');">
                        <i class="fa fa-trash"></i> Padam
                    </button>
                </div>

            </form>

        </div>
    </div>

    <script>
        $(document).ready(function() {
            $('#guru_penasihat').select2({
                placeholder: "-- Pilih Guru Penasihat --",
                width: '100%',
                allowClear: true
            });

            $('#guru_biasa_select').select2({
                placeholder: "-- Pilih Guru Biasa --",
                width: '100%'
            });

            // ambil guru yang dah assign dari PHP dan deduplicate
            let selectedGuru = [...new Set(<?= json_encode($assigned['guru_biasa'] ?? []) ?>)];

            // simpan semua option asal
            let originalOptions = [];
            $('#guru_biasa_select option').each(function() {
                if ($(this).val() !== '') {
                    originalOptions.push({
                        id: $(this).val(),
                        text: $(this).text()
                    });
                }
            });

            // --- Hanya prefill tag, dropdown kosong untuk yang dah assign ---
            selectedGuru.forEach(function(id) {
                let opt = originalOptions.find(o => o.id == id);
                if (opt && $('#guru_biasa_tags').find(`span[data-id='${id}']`).length === 0) {
                    $('#guru_biasa_tags').append(
                        `<span class="tag" data-id="${id}" style="display:inline-block;padding:5px 10px;margin:5px;background:#1c6ed5;color:#fff;border-radius:12px;">
                    ${opt.text} <i class="remove-tag" style="cursor:pointer;">x</i>
                </span>`
                    );
                }
            });

            function updateGuruBiasaOptions() {
                $('#guru_biasa_select').empty().append('<option value="">-- Pilih Guru Biasa --</option>');
                originalOptions.forEach(opt => {
                    if (!selectedGuru.includes(opt.id) && $('#guru_biasa_tags').find(`span[data-id='${opt.id}']`).length === 0) {
                        $('#guru_biasa_select').append(new Option(opt.text, opt.id, false, false));
                    }
                });
                $('#guru_biasa_select').trigger('change');
            }

            updateGuruBiasaOptions();

            // tambah guru biasa dari dropdown ke tag
            $('#guru_biasa_select').on('select2:select', function(e) {
                const id = e.params.data.id;
                const text = e.params.data.text;
                if (!selectedGuru.includes(id)) {
                    selectedGuru.push(id);
                    $('#guru_biasa_tags').append(
                        `<span class="tag" data-id="${id}" style="display:inline-block;padding:5px 10px;margin:5px;background:#1c6ed5;color:#fff;border-radius:12px;">
                    ${text} <i class="remove-tag" style="cursor:pointer;">x</i>
                </span>`
                    );
                    $('#guru_biasa_input').val(selectedGuru.join(','));
                    updateGuruBiasaOptions();
                }
                $('#guru_biasa_select').val(null).trigger('change');
            });

            // remove tag
            $(document).on('click', '.remove-tag', function() {
                const parent = $(this).parent();
                const id = parent.data('id').toString();
                selectedGuru = selectedGuru.filter(g => g != id);
                $('#guru_biasa_input').val(selectedGuru.join(','));
                parent.remove();
                updateGuruBiasaOptions();
            });
        });
    </script>

    <script src="includes/notif.js"></script>
</body>

</html>