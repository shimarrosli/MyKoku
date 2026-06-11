<?php
require('../fpdf/fpdf.php');

session_start();

if (!isset($_SESSION['id_pengguna'])) {
    die("Akses tidak dibenarkan");
}

require '../db.php';

$id_sesi = (int)$_GET['id_sesi'];
$id_unit = (int)$_GET['id_unit'];

/* ================= DATA ================= */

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

$data = mysqli_query($sambung, "

    SELECT

        p.nama_penuh,
        pel.kelas,
        pel.tahun,

        COUNT(k.id_kehadiran) AS jumlah,

        SUM(
            CASE
                WHEN k.status_kehadiran='hadir'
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
    AND kp.status_keahlian='aktif'

    GROUP BY kp.id_pelajar

    ORDER BY p.nama_penuh ASC
");

/* ================= PDF ================= */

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
        $this->Cell(0, 8, 'LAPORAN KEHADIRAN', 0, 1, 'C');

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
}

$pdf = new PDF('P', 'mm', 'A4');
$pdf->SetAutoPageBreak(true, 20);
$pdf->AddPage();

$nama_unit = $unit['nama_unit'] ?? 'Unit Kokurikulum';
$nama_sesi = $sesi['nama_sesi'] ?? '-';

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

/* ================= DATA LOOP ================= */
$rows = [];
$total_hadir = 0;
$total_jumlah = 0;

while ($row = mysqli_fetch_assoc($data)) {
    $row['jumlah'] = (int)$row['jumlah'];
    $row['hadir'] = (int)$row['hadir'];

    $total_hadir += $row['hadir'];
    $total_jumlah += $row['jumlah'];

    $rows[] = $row;
}

$purata_peratus = ($total_jumlah > 0)
    ? round(($total_hadir / $total_jumlah) * 100, 1)
    : 0;

/* ================= SUMMARY ================= */
$pdf->SetFont('Arial', 'B', 11);

$pdf->SetFillColor(200, 230, 255);
$pdf->Rect(15, 98, 58, 22, 'DF');
$pdf->SetXY(15, 99);
$pdf->SetTextColor(0, 90, 160);
$pdf->Cell(58, 20, 'PELAJAR: ' . count($rows), 0, 0, 'C');

$pdf->SetFillColor(220, 255, 220);
$pdf->Rect(76, 98, 58, 22, 'DF');
$pdf->SetXY(76, 99);
$pdf->SetTextColor(0, 120, 0);
$pdf->Cell(58, 20, 'JUMLAH HADIR: ' . $total_hadir, 0, 0, 'C');

$pdf->SetFillColor(255, 245, 210);
$pdf->Rect(137, 98, 58, 22, 'DF');
$pdf->SetXY(137, 99);
$pdf->SetTextColor(150, 100, 0);
$pdf->Cell(58, 20, 'PURATA: ' . $purata_peratus . '%', 0, 1, 'C');

$pdf->Ln(18);

/* ================= TABLE ================= */
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(28, 110, 213);
$pdf->SetTextColor(255);

$pdf->Cell(12, 12, 'No', 1, 0, 'C', true);
$pdf->Cell(78, 12, 'Nama Pelajar', 1, 0, 'C', true);
$pdf->Cell(28, 12, 'Kelas', 1, 0, 'C', true);
$pdf->Cell(22, 12, 'Hadir', 1, 0, 'C', true);
$pdf->Cell(22, 12, 'Jumlah', 1, 0, 'C', true);
$pdf->Cell(28, 12, 'Peratus', 1, 1, 'C', true);

$pdf->SetFont('Arial', '', 10);

$bil = 1;
$fill = false;

foreach ($rows as $row) {
    $jumlah = $row['jumlah'];
    $hadir = $row['hadir'];

    $peratus = ($jumlah > 0)
        ? round(($hadir / $jumlah) * 100, 1)
        : 0;

    $kelas = $row['tahun'] . ' ' . $row['kelas'];

    $pdf->SetFillColor($fill ? 245 : 255, $fill ? 249 : 255, 255);
    $pdf->SetTextColor(0);

    $pdf->Cell(12, 10, $bil++, 1, 0, 'C', true);
    $pdf->Cell(78, 10, substr($row['nama_penuh'], 0, 34), 1, 0, 'L', true);
    $pdf->Cell(28, 10, $kelas, 1, 0, 'C', true);
    $pdf->Cell(22, 10, $hadir, 1, 0, 'C', true);
    $pdf->Cell(22, 10, $jumlah, 1, 0, 'C', true);

    if ($peratus >= 80) {
        $pdf->SetTextColor(0, 90, 160);
    } elseif ($peratus >= 50) {
        $pdf->SetTextColor(150, 100, 0);
    } else {
        $pdf->SetTextColor(200, 0, 0);
    }

    $pdf->Cell(28, 10, $peratus . '%', 1, 1, 'C', true);

    $fill = !$fill;
}

$pdf->Output(
    'D',
    'kehadiran_' . $nama_unit . '_' . $nama_sesi . '.pdf'
);
?>
