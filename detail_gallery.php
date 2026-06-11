<?php
session_start();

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

$id_aktiviti = $_GET['id'] ?? 0;

$aktiviti = mysqli_fetch_assoc(mysqli_query($sambung, "
    SELECT a.*, uk.nama_unit
    FROM aktiviti a
    LEFT JOIN unit_koku uk
        ON a.id_unit = uk.id_unit
    WHERE a.id_aktiviti = '$id_aktiviti'
"));

$gambar = mysqli_query($sambung, "
    SELECT *
    FROM gambar_aktiviti
    WHERE id_aktiviti = '$id_aktiviti'
    ORDER BY id_gambar DESC
");
?>

<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Detail Gallery</title>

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


        .btn-kembali {
            background: #f3f4f6;
            color: #374151;
        }

        .btn-kembali:hover {
            background: #dde3ea;
        }

        .top-card {
            background: #fff;
            padding: 22px 24px;
            border-radius: 18px;
            margin: 20px auto 25px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
            max-width: 950px;
            width: 95%;
        }

        .top-card h1 {
            margin-bottom: 8px;
            font-size: 22px;
            color: #222;
        }

        .top-card p {
            color: #666;
            line-height: 1.7;
            font-size: 14px;
        }

        .top-card h1 {
            margin-bottom: 8px;
            color: #222;
        }

        .top-card p {
            color: #666;
            line-height: 1.7;
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 18px;
            max-width: 950px;
            margin: 0 auto 40px;
            padding: 0 10px;
        }

        .gallery-grid a {
            display: block;
            border-radius: 16px;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.06);
            transition: 0.3s ease;
            position: relative;
        }

        .gallery-grid a::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(to top, rgba(0, 0, 0, 0.25), transparent);
            opacity: 0;
            transition: 0.3s;
        }

        .gallery-grid a:hover {
            transform: translateY(-6px) scale(1.02);
            box-shadow: 0 14px 30px rgba(0, 0, 0, 0.15);
        }

        .gallery-grid a:hover::after {
            opacity: 1;
        }

        .gallery-grid img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            display: block;
            transition: 0.4s ease;
            filter: saturate(1.05) contrast(1.02);
        }

        .gallery-grid a:hover img {
            transform: scale(1.08);
        }

        .album-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .album-card {
            background: #fff;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(0, 0, 0, .06);
            transition: .25s ease;
            text-decoration: none;
            color: inherit;
        }

        .album-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 14px 30px rgba(0, 0, 0, .10);
        }

        .album-image {
            width: 100%;
            height: 220px;
            overflow: hidden;
            position: relative;
        }

        .album-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .total-gambar {
            position: absolute;
            bottom: 12px;
            right: 12px;
            background: rgba(0, 0, 0, .7);
            color: #fff;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }

        .album-content {
            padding: 18px;
        }

        .album-content h3 {
            font-size: 17px;
            margin-bottom: 10px;
            color: #222;
        }

        .album-meta {
            display: flex;
            flex-direction: column;
            gap: 6px;
            font-size: 13px;
            color: #666;
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
            gap: 18px;
            margin-top: 25px;
        }

        .gallery-item {
            border-radius: 16px;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 8px 20px rgba(0, 0, 0, .06);
            transition: .25s;
        }

        .gallery-item:hover {
            transform: translateY(-4px);
        }

        .gallery-item img {
            width: 100%;
            height: 240px;
            object-fit: cover;
            display: block;
        }

        .empty-state {
            background: #fff;
            border-radius: 20px;
            padding: 40px 25px;
            text-align: center;
            box-shadow: 0 8px 20px rgba(0, 0, 0, .05);
            max-width: 500px;
            margin: 30px auto;
        }

        .empty-state h2 {
            font-size: 18px;
            color: #222;
        }

        .empty-state p {
            font-size: 14px;
            line-height: 1.6;
        }

        .empty-icon {
            width: 75px;
            height: 75px;
            margin: 0 auto 15px;
            border-radius: 50%;
            background: linear-gradient(135deg, #1c6ed5, #74b3ff);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 30px;
        }

        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .tabs a {
            padding: 10px 18px;
            border-radius: 10px;
            text-decoration: none;
            background: #fff;
            color: #333;
            font-weight: 500;
            transition: .2s;
        }

        .tabs a.active {
            background: #1c6ed5;
            color: #fff;
        }
    </style>
</head>

<body>

    <div class="header">
        <div class="kiri">
            <button class="btn-back" onclick="location.href='gallery_pelajar.php'">
                <i class="fa fa-arrow-left"></i>
            </button>
            <strong>Galeri Aktiviti & Program</strong>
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

    <div class="top-card">

        <h1>
            <?= htmlspecialchars($aktiviti['nama_aktiviti']) ?>
        </h1>

        <p>
            <?= htmlspecialchars($aktiviti['nama_unit']) ?>
            •
            <?= date('d M Y', strtotime($aktiviti['tarikh_aktiviti'])) ?>
        </p>

        <br>

        <p>
            <?= nl2br(htmlspecialchars($aktiviti['keterangan'])) ?>
        </p>

    </div>

    <?php if (mysqli_num_rows($gambar) > 0): ?>

        <div class="gallery-grid">

            <?php while ($g = mysqli_fetch_assoc($gambar)): ?>

                <?php if (!empty($g['path_gambar'])): ?>

                    <a href="../<?= htmlspecialchars($g['path_gambar']) ?>" target="_blank">

                        <img
                            src="../<?= htmlspecialchars($g['path_gambar']) ?>"
                            onerror="this.src='../assets/no-image.png';">

                    </a>

                <?php endif; ?>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="empty-state">

            <div class="empty-icon">
                <i class="fa fa-image"></i>
            </div>

            <h2>Tiada Gambar Diupload</h2>

            <p style="color:#666;margin-top:10px;">
                Gambar untuk aktiviti ini masih belum dimuat naik oleh pihak guru / unit.
            </p>

        </div>

    <?php endif; ?>

    <script src="includes/notif.js"></script>

</body>

</html>