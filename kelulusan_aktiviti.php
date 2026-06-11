<?php
session_start();

require '../db.php';

if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    die("Akses ditolak");
}

$id = $_GET['id'] ?? 0;
$status = $_GET['status'] ?? '';

if (!in_array($status, ['lulus', 'ditolak'])) {
    die("Status tidak sah");
}

$id_admin = $_SESSION['id_pengguna'];

/* =========================
   DAPATKAN MAKLUMAT AKTIVITI
========================= */
$sql = mysqli_query($sambung, "
    SELECT *
    FROM aktiviti_luar
    WHERE id_aktiviti_luar = '$id'
");

$aktiviti = mysqli_fetch_assoc($sql);

if (!$aktiviti) {
    die("Aktiviti tidak dijumpai");
}

/* =========================
   SIMPAN
========================= */
if (isset($_POST['simpan'])) {

    $catatan_guru = mysqli_real_escape_string(
        $sambung,
        trim($_POST['catatan_guru'])
    );

    // Auto set status PAJSK
    $status_pajsk = ($status == 'lulus')
        ? 'layak'
        : 'tidak_layak';

    mysqli_query($sambung, "
        UPDATE aktiviti_luar
        SET
            status_kelulusan = '$status',
            diluluskan_oleh = '$id_admin',
            status_pajsk = '$status_pajsk',
            catatan_guru = '$catatan_guru'
        WHERE id_aktiviti_luar = '$id'
    ");

    $_SESSION['msg_berjaya'] =
        "Permohonan aktiviti luar berjaya dikemaskini.";

    header("Location: senarai_aktiviti_luar_pending_admin.php");
    exit();
}
?>

<!DOCTYPE html>

<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pengesahan Aktiviti Luar</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #f4f6f9;
        }

        .container {
            max-width: 700px;
            margin: 50px auto;
            padding: 20px;
        }

        .card {
            background: #fff;
            border-radius: 18px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, .08);
        }

        h2 {
            margin-bottom: 20px;
        }

        .status-box {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .lulus {
            background: #d4edda;
            color: #155724;
        }

        .tolak {
            background: #f8d7da;
            color: #721c24;
        }

        .info {
            margin-bottom: 10px;
        }

        .info strong {
            display: inline-block;
            width: 150px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }

        textarea {
            width: 100%;
            min-height: 120px;
            border: 1px solid #ccc;
            border-radius: 10px;
            padding: 12px;
            resize: vertical;
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .icon-box {
            width: 55px;
            height: 55px;
            border-radius: 15px;
            background: #1c6ed5;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .card-header h2 {
            margin: 0;
            font-size: 22px;
            color: #222;
        }

        .card-header p {
            margin-top: 3px;
            color: #777;
            font-size: 13px;
        }

        .detail-box {
            background: #f8f9fc;
            border-radius: 16px;
            padding: 8px 18px;
            margin: 22px 0;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 25px;
            padding: 14px 0;
            border-bottom: 1px solid #eceff3;
        }

        .form-group {
            margin-top: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
        }

        .btn-group {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }

        .btn {
            padding: 10px 18px;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-simpan {
            background: #1c6ed5;
            color: white;
        }

        .btn-simpan:hover {
            background: #1558b0;
        }

        .btn-batal {
            background: #eef2f7;
            color: #444;
        }

        .btn-batal:hover {
            background: #dfe5ec;
        }

        textarea {
            width: 100%;
            min-height: 110px;
            border: 1px solid #dcdfe4;
            border-radius: 14px;
            padding: 14px;
            font-size: 14px;
            resize: vertical;
            transition: .2s;
        }

        textarea:focus {
            outline: none;
            border-color: #1c6ed5;
            box-shadow: 0 0 0 3px rgba(28, 110, 213, .12);
        }

        .badge-success {
            background: #d1fae5;
            color: #065f46;
            padding: 6px 12px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 700;
        }

        .badge-danger {
            background: #fee2e2;
            color: #991b1b;
            padding: 6px 12px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 700;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            width: 180px;
            color: #6b7280;
            font-size: 13px;
            font-weight: 500;
        }

        .detail-value {
            flex: 1;
            text-align: right;
            color: #111827;
            font-weight: 600;
            font-size: 14px;
        }

        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-simpan {
            background: #1c6ed5;
            color: white;
        }

        .btn-batal {
            background: #dc3545;
            color: white;
            text-decoration: none;
            text-align: center;
            line-height: 44px;
        }
    </style>

</head>

<body>

    <div class="container">

        <div class="card">

            <div class="card-header">
                <div class="icon-box">
                    <i class="fas fa-clipboard-check"></i>
                </div>

                <div>
                    <h2>Pengesahan Aktiviti Luar</h2>

                    <p>
                        Sila semak maklumat sebelum mengesahkan permohonan.
                    </p>
                </div>
            </div>

            <div class="status-box <?= $status == 'lulus' ? 'lulus' : 'tolak' ?>">
                <i class="fas <?= $status == 'lulus'
                                    ? 'fa-circle-check'
                                    : 'fa-circle-xmark' ?>"></i>

                <?= $status == 'lulus'
                    ? 'Permohonan Akan Diluluskan'
                    : 'Permohonan Akan Ditolak' ?>
            </div>

            <div class="detail-box">

                <div class="detail-row">
                    <div class="detail-label">Nama Aktiviti</div>
                    <div class="detail-value">
                        <?= htmlspecialchars($aktiviti['nama_aktiviti_luar'] ?? '-') ?>
                    </div>
                </div>

                <div class="detail-row">
                    <div class="detail-label">Kategori</div>
                    <div class="detail-value">
                        <?= htmlspecialchars($aktiviti['kategori'] ?? '-') ?>
                    </div>
                </div>

                <div class="detail-row">
                    <div class="detail-label">Peringkat</div>
                    <div class="detail-value">
                        <?= htmlspecialchars($aktiviti['peringkat'] ?? '-') ?>
                    </div>
                </div>

                <div class="detail-row">
                    <div class="detail-label">Pencapaian</div>
                    <div class="detail-value">
                        <?= htmlspecialchars($aktiviti['pencapaian'] ?? '-') ?>
                    </div>
                </div>

                <div class="detail-row">
                    <div class="detail-label">Penganjur</div>
                    <div class="detail-value">
                        <?= htmlspecialchars($aktiviti['penganjur'] ?? '-') ?>
                    </div>
                </div>

                <div class="detail-row">
                    <div class="detail-label">Tarikh Aktiviti</div>
                    <div class="detail-value">
                        <?= !empty($aktiviti['tarikh_aktiviti'])
                            ? date('d/m/Y', strtotime($aktiviti['tarikh_aktiviti']))
                            : '-' ?>
                    </div>
                </div>

                <div class="detail-row">
                    <div class="detail-label">Status PAJSK</div>
                    <div class="detail-value">
                        <span class="<?= $status == 'lulus' ? 'badge-success' : 'badge-danger' ?>">
                            <?= $status == 'lulus' ? 'LAYAK' : 'TIDAK LAYAK' ?>
                        </span>
                    </div>
                </div>

            </div>

            <form method="POST">

                <div class="form-group">
                    <label>Catatan Guru / Admin</label>

                    <textarea
                        name="catatan_guru"
                        required
                        placeholder="Masukkan ulasan atau sebab kelulusan / penolakan..."></textarea>
                </div>

                <div class="btn-group">

                    <button
                        type="submit"
                        name="simpan"
                        class="btn btn-simpan">

                        <i class="fas fa-save"></i>
                        Simpan Keputusan

                    </button>

                    <a href="senarai_aktiviti_luar_pending_admin.php"
                        class="btn btn-batal">

                        <i class="fas fa-arrow-left"></i>
                        Kembali

                    </a>

                </div>

            </form>

        </div>


    </div>

</body>

</html>