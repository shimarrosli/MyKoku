<?php
require('../fpdf/fpdf.php');

session_start();

if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login_admin.php");
    exit();
}

require '../db.php';

$id_sesi = isset($_GET['id_sesi']) ? (int)$_GET['id_sesi'] : 0;
$id_unit = isset($_GET['id_unit']) ? (int)$_GET['id_unit'] : 0;

if ($id_sesi <= 0 || $id_unit <= 0) {
    echo "<script>
        alert('Sila pilih sesi dan unit kokurikulum');
        window.history.back();
    </script>";
    exit();
}

/* ================= DATA ASAS ================= */
$unit = mysqli_fetch_assoc(mysqli_query($sambung, "
    SELECT nama_unit
    FROM unit_koku
    WHERE id_unit = '$id_unit'
"));

$sesi = mysqli_fetch_assoc(mysqli_query($sambung, "
    SELECT nama_sesi
    FROM sesi
    WHERE id_sesi = '$id_sesi'
"));

$nama_unit = $unit['nama_unit'] ?? 'Unit Kokurikulum';
$nama_sesi = $sesi['nama_sesi'] ?? '-';

/* ================= DATA PELAJAR ================= */
$data_pelajar = mysqli_query($sambung, "
    SELECT
        p.nama_penuh,
        pel.tahun,
        pel.kelas,

        COUNT(k.id_kehadiran) AS jumlah,

        SUM(
            CASE
                WHEN k.status_kehadiran = 'hadir'
                THEN 1
                ELSE 0
            END
        ) AS hadir

    FROM koku_pelajar kp

    JOIN pelajar pel
    ON kp.id_pelajar = pel.id_pelajar

    JOIN pengguna p
    ON pel.id_pengguna = p.id_pengguna

    LEFT JOIN kehadiran_koku k
    ON kp.id_pelajar = k.id_pelajar
    AND k.id_unit = '$id_unit'
    AND k.id_sesi = '$id_sesi'

    WHERE kp.id_unit = '$id_unit'
    AND kp.id_sesi = '$id_sesi'
    AND kp.status_keahlian = 'aktif'

    GROUP BY kp.id_pelajar

    ORDER BY
        pel.tahun ASC,
        pel.kelas ASC,
        p.nama_penuh ASC
");

if (!$data_pelajar) {
    die("Query error: " . mysqli_error($sambung));
}

$rows = [];
$kelas_stats = [];
$total_hadir = 0;
$total_jumlah = 0;

while ($row = mysqli_fetch_assoc($data_pelajar)) {
    $row['hadir'] = (int)$row['hadir'];
    $row['jumlah'] = (int)$row['jumlah'];
    $row['tidak_hadir'] = $row['jumlah'] - $row['hadir'];
    $row['peratus'] = ($row['jumlah'] > 0)
        ? round(($row['hadir'] / $row['jumlah']) * 100, 1)
        : 0;

    $kelas = trim($row['tahun'] . ' ' . $row['kelas']);

    if (!isset($kelas_stats[$kelas])) {
        $kelas_stats[$kelas] = [
            'kelas' => $kelas,
            'pelajar' => 0,
            'hadir' => 0,
            'jumlah' => 0
        ];
    }

    $kelas_stats[$kelas]['pelajar']++;
    $kelas_stats[$kelas]['hadir'] += $row['hadir'];
    $kelas_stats[$kelas]['jumlah'] += $row['jumlah'];

    $total_hadir += $row['hadir'];
    $total_jumlah += $row['jumlah'];

    $rows[] = $row;
}

foreach ($kelas_stats as $key => $kelas) {
    $kelas_stats[$key]['peratus'] = ($kelas['jumlah'] > 0)
        ? round(($kelas['hadir'] / $kelas['jumlah']) * 100, 1)
        : 0;
}

usort($kelas_stats, function ($a, $b) {
    return $b['peratus'] <=> $a['peratus'];
});

$ranking_pelajar = $rows;

usort($ranking_pelajar, function ($a, $b) {
    if ($b['peratus'] == $a['peratus']) {
        return strcmp($a['nama_penuh'], $b['nama_penuh']);
    }

    return $b['peratus'] <=> $a['peratus'];
});

$total_tidak = $total_jumlah - $total_hadir;
$purata = ($total_jumlah > 0)
    ? round(($total_hadir / $total_jumlah) * 100, 1)
    : 0;

$pelajar_terbaik = count($ranking_pelajar) > 0 ? $ranking_pelajar[0]['nama_penuh'] : '-';
$pelajar_terendah = count($ranking_pelajar) > 0 ? $ranking_pelajar[count($ranking_pelajar) - 1]['nama_penuh'] : '-';
$kelas_terbaik = count($kelas_stats) > 0 ? $kelas_stats[0]['kelas'] : '-';
$kelas_terendah = count($kelas_stats) > 0 ? $kelas_stats[count($kelas_stats) - 1]['kelas'] : '-';

function cleanFilename($text)
{
    $text = preg_replace('/[^A-Za-z0-9_\- ]/', '', $text);
    $text = trim(str_replace(' ', '_', $text));

    return $text !== '' ? $text : 'laporan';
}

class PDF extends FPDF
{
    function Header()
    {
        $this->SetFillColor(235, 245, 255);
        $this->Rect(0, 0, 210, 50, 'F');

        $this->Image(__DIR__ . '/../Logo-KPM.png', 5, 5, 0, 35);
        $this->Image(__DIR__ . '/../logo.png', 170, 13, 0, 25);

        $this->SetY(17);

        $this->SetFont('Arial', 'B', 18);
        $this->SetTextColor(0, 51, 102);
        $this->Cell(0, 8, 'STATISTIK KEHADIRAN', 0, 1, 'C');

        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(0, 70, 140);
        $this->Cell(0, 7, 'KOKURIKULUM', 0, 1, 'C');

        $this->SetFont('Arial', '', 10);
        $this->SetTextColor(90, 90, 90);
        $this->Cell(0, 6, 'SEKOLAH KEBANGSAAN BANGI', 0, 1, 'C');

        $this->SetDrawColor(180, 180, 180);
        $this->Line(0, 50, 210, 50);
        $this->Ln(4);
    }

    function Footer()
    {
        $this->SetY(-15);

        $this->SetDrawColor(180, 180, 180);
        $this->Line(15, $this->GetY(), 195, $this->GetY());

        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(120, 120, 120);

        $this->Ln(2);
        $this->Cell(
            0,
            10,
            'Dijana oleh Sistem MyKoku | Muka Surat ' . $this->PageNo(),
            0,
            0,
            'C'
        );
    }

    function SummaryCard($x, $y, $w, $title, $value, $r, $g, $b)
    {
        $this->SetFillColor($r, $g, $b);
        $this->Rect($x, $y, $w, 24, 'DF');

        $this->SetXY($x, $y + 4);
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(80, 80, 80);
        $this->Cell($w, 6, $title, 0, 1, 'C');

        $this->SetX($x);
        $this->SetFont('Arial', 'B', 11);
        $this->SetTextColor(0, 70, 140);
        $this->Cell($w, 8, $value, 0, 0, 'C');
    }

    function TableHeader($headers, $widths)
    {
        $this->SetFont('Arial', 'B', 10);
        $this->SetFillColor(28, 110, 213);
        $this->SetTextColor(255);

        foreach ($headers as $index => $header) {
            $end = ($index === count($headers) - 1) ? 1 : 0;
            $this->Cell($widths[$index], 10, $header, 1, $end, 'C', true);
        }
    }
}

$pdf = new PDF('P', 'mm', 'A4');
$pdf->SetAutoPageBreak(true, 20);
$pdf->AddPage();

/* ================= INFO BOX ================= */
$pdf->SetFillColor(248, 250, 252);
$pdf->Rect(15, 55, 180, 34, 'DF');

$pdf->SetXY(15, 60);
$pdf->SetFont('Arial', 'B', 12);
$pdf->SetTextColor(28, 110, 213);
$pdf->Cell(180, 7, 'Maklumat Laporan', 0, 1, 'C');

$pdf->SetFont('Arial', '', 11);
$pdf->SetTextColor(80, 80, 80);
$pdf->Cell(185, 6, 'Unit Kokurikulum : ' . $nama_unit, 0, 1, 'C');
$pdf->Cell(185, 6, 'Sesi : ' . $nama_sesi, 0, 1, 'C');
$pdf->Cell(185, 6, 'Tarikh : ' . date('d/m/Y'), 0, 1, 'C');

/* ================= SUMMARY ================= */
$pdf->SummaryCard(15, 98, 42, 'Pelajar Aktif', count($rows), 200, 230, 255);
$pdf->SummaryCard(61, 98, 42, 'Jumlah Hadir', $total_hadir, 220, 255, 220);
$pdf->SummaryCard(107, 98, 42, 'Tidak Hadir', $total_tidak, 255, 230, 230);
$pdf->SummaryCard(153, 98, 42, 'Purata', $purata . '%', 255, 245, 210);

/* ================= BAR RINGKAS ================= */
$pdf->SetY(132);
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetTextColor(28, 110, 213);
$pdf->Cell(0, 8, 'Nisbah Kehadiran', 0, 1);

$bar_x = 15;
$bar_y = $pdf->GetY() + 2;
$bar_w = 180;
$hadir_w = $total_jumlah > 0 ? ($total_hadir / $total_jumlah) * $bar_w : 0;
$tidak_w = $bar_w - $hadir_w;

$pdf->SetFillColor(242, 245, 252);
$pdf->Rect($bar_x, $bar_y, $bar_w, 18, 'F');
$pdf->SetDrawColor(200, 200, 200);
$pdf->Rect($bar_x, $bar_y, $bar_w, 18);

$pdf->SetFillColor(34, 197, 94);
$pdf->Rect($bar_x, $bar_y, $hadir_w, 18, 'F');
$pdf->SetFillColor(248, 113, 113);
$pdf->Rect($bar_x + $hadir_w, $bar_y, $tidak_w, 18, 'F');

$pdf->SetFont('Arial', 'B', 10);
$pdf->SetTextColor(255);
$pdf->SetXY($bar_x + 3, $bar_y + 4);
$pdf->Cell(max(20, $hadir_w - 6), 10, 'Hadir ' . ($total_jumlah > 0 ? round(($total_hadir / $total_jumlah) * 100, 1) . '%' : '0%'), 0, 0, 'L');
$pdf->SetXY($bar_x + $hadir_w + 3, $bar_y + 4);
$pdf->Cell(max(20, $tidak_w - 6), 10, 'Tidak Hadir ' . ($total_jumlah > 0 ? round(($total_tidak / $total_jumlah) * 100, 1) . '%' : '0%'), 0, 0, 'L');

$pdf->SetY($bar_y + 22);
$pdf->SetFont('Arial', '', 9);
$pdf->SetTextColor(100, 100, 100);
$pdf->Cell(0, 5, 'Graf di atas menunjukkan nisbah rekod hadir dan tidak hadir bagi sesi dan unit pilihan.', 0, 1);

$pdf->Ln(2);
$pdf->SetFillColor(34, 197, 94);
$pdf->Rect(15, $pdf->GetY(), 5, 5, 'F');
$pdf->SetXY(21, $pdf->GetY());
$pdf->Cell(35, 5, 'Hadir', 0, 0, 'L');
$pdf->SetFillColor(248, 113, 113);
$pdf->Rect(60, $pdf->GetY(), 5, 5, 'F');
$pdf->SetXY(66, $pdf->GetY());
$pdf->Cell(40, 5, 'Tidak Hadir', 0, 1, 'L');

/* ================= TABLE KELAS ================= */
$pdf->Ln(8);
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetTextColor(28, 110, 213);
$pdf->Cell(0, 8, 'Ranking Kelas', 0, 1);

$pdf->TableHeader(['No', 'Kelas', 'Pelajar', 'Hadir', 'Jumlah', 'Peratus'], [12, 50, 25, 30, 30, 43]);

$pdf->SetFont('Arial', '', 10);
$fill = false;
$no = 1;

if (count($kelas_stats) > 0) {
    foreach ($kelas_stats as $kelas) {
        $pdf->SetFillColor($fill ? 245 : 255, $fill ? 249 : 255, 255);
        $pdf->SetTextColor(0);

        $pdf->Cell(12, 9, $no++, 1, 0, 'C', true);
        $pdf->Cell(50, 9, $kelas['kelas'], 1, 0, 'C', true);
        $pdf->Cell(25, 9, $kelas['pelajar'], 1, 0, 'C', true);
        $pdf->Cell(30, 9, $kelas['hadir'], 1, 0, 'C', true);
        $pdf->Cell(30, 9, $kelas['jumlah'], 1, 0, 'C', true);

        if ($kelas['peratus'] >= 80) {
            $pdf->SetTextColor(0, 90, 160);
        } elseif ($kelas['peratus'] >= 50) {
            $pdf->SetTextColor(150, 100, 0);
        } else {
            $pdf->SetTextColor(200, 0, 0);
        }

        $pdf->Cell(43, 9, $kelas['peratus'] . '%', 1, 1, 'C', true);
        $fill = !$fill;
    }
} else {
    $pdf->SetTextColor(0);
    $pdf->Cell(190, 9, 'Tiada rekod dijumpai', 1, 1, 'C');
}

/* ================= TABLE PELAJAR ================= */
$pdf->AddPage();
$pdf->SetY(58);

$pdf->SetFont('Arial', 'B', 11);
$pdf->SetTextColor(28, 110, 213);
$pdf->Cell(0, 8, 'Ranking Pelajar', 0, 1);

$pdf->TableHeader(['No', 'Nama Pelajar', 'Kelas', 'Hadir', 'Jumlah', 'Peratus'], [12, 78, 28, 22, 22, 28]);

$pdf->SetFont('Arial', '', 10);
$fill = false;
$no = 1;

if (count($ranking_pelajar) > 0) {
    foreach ($ranking_pelajar as $row) {
        if ($pdf->GetY() > 260) {
            $pdf->AddPage();
            $pdf->SetY(58);
            $pdf->SetFont('Arial', 'B', 11);
            $pdf->SetTextColor(28, 110, 213);
            $pdf->Cell(0, 8, 'Ranking Pelajar', 0, 1);
            $pdf->TableHeader(['No', 'Nama Pelajar', 'Kelas', 'Hadir', 'Jumlah', 'Peratus'], [12, 78, 28, 22, 22, 28]);
            $pdf->SetFont('Arial', '', 10);
        }

        $pdf->SetFillColor($fill ? 245 : 255, $fill ? 249 : 255, 255);
        $pdf->SetTextColor(0);

        $kelas = $row['tahun'] . ' ' . $row['kelas'];

        $pdf->Cell(12, 9, $no++, 1, 0, 'C', true);
        $pdf->Cell(78, 9, substr($row['nama_penuh'], 0, 34), 1, 0, 'L', true);
        $pdf->Cell(28, 9, $kelas, 1, 0, 'C', true);
        $pdf->Cell(22, 9, $row['hadir'], 1, 0, 'C', true);
        $pdf->Cell(22, 9, $row['jumlah'], 1, 0, 'C', true);

        if ($row['peratus'] >= 80) {
            $pdf->SetTextColor(0, 90, 160);
        } elseif ($row['peratus'] >= 50) {
            $pdf->SetTextColor(150, 100, 0);
        } else {
            $pdf->SetTextColor(200, 0, 0);
        }

        $pdf->Cell(28, 9, $row['peratus'] . '%', 1, 1, 'C', true);
        $fill = !$fill;
    }
} else {
    $pdf->SetTextColor(0);
    $pdf->Cell(190, 9, 'Tiada rekod dijumpai', 1, 1, 'C');
}

$pdf->Output(
    'D',
    'statistik_kehadiran_' . cleanFilename($nama_unit) . '_' . cleanFilename($nama_sesi) . '.pdf'
);
?>
