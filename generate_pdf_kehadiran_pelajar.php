<?php
session_start();

if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] !== 'pelajar') {
    header('Location: pelajar_login.php');
    exit();
}

require '../db.php';
require_once(__DIR__ . '/../fpdf/fpdf.php');

$id_pengguna = $_SESSION['id_pengguna'];
$id_sesi = (int)($_GET['id_sesi'] ?? 0);
$id_unit = (int)($_GET['id_unit'] ?? 0);

if ($id_sesi === 0 || $id_unit === 0) {
    die('Parameter tidak lengkap. Sila kembali dan cuba semula.');
}

$pelajar_data = mysqli_fetch_assoc(mysqli_query($sambung, "SELECT id_pelajar, kelas, tahun FROM pelajar WHERE id_pengguna = '$id_pengguna'"));

if (!$pelajar_data) {
    die('Rekod pelajar tidak ditemui.');
}

$id_pelajar = $pelajar_data['id_pelajar'];

$keahlian = mysqli_fetch_assoc(mysqli_query($sambung, "SELECT COUNT(*) AS cnt FROM koku_pelajar WHERE id_pelajar = '$id_pelajar' AND id_unit = '$id_unit' AND id_sesi = '$id_sesi' AND status_keahlian = 'aktif'"));

if (!$keahlian || $keahlian['cnt'] == 0) {
    die('Anda tidak mempunyai akses ke unit ini atau keahlian anda tidak aktif.');
}

$pengguna = mysqli_fetch_assoc(mysqli_query($sambung, "SELECT nama_penuh FROM pengguna WHERE id_pengguna = '$id_pengguna'"));
$unit = mysqli_fetch_assoc(mysqli_query($sambung, "SELECT nama_unit FROM unit_koku WHERE id_unit = '$id_unit'"));
$sesi = mysqli_fetch_assoc(mysqli_query($sambung, "SELECT nama_sesi FROM sesi WHERE id_sesi = '$id_sesi'"));

$nama_pelajar = $pengguna['nama_penuh'] ?? '-';
$nama_unit = $unit['nama_unit'] ?? '-';
$nama_sesi = $sesi['nama_sesi'] ?? '-';
$kelas = $pelajar_data['tahun'] . ' ' . $pelajar_data['kelas'];

$query = "
SELECT
    perjumpaan_kehadiran,
    tarikh_kehadiran,
    COALESCE(status_kehadiran, 'tidak_hadir') AS status_kehadiran
FROM kehadiran_koku
WHERE id_pelajar = '$id_pelajar'
  AND id_unit = '$id_unit'
  AND id_sesi = '$id_sesi'
ORDER BY perjumpaan_kehadiran ASC, tarikh_kehadiran ASC
";

$result = mysqli_query($sambung, $query);

if (!$result) {
    die('Ralat SQL: ' . mysqli_error($sambung));
}

$attendance = [];
$jumlah_hadir = 0;
$jumlah_rekod = mysqli_num_rows($result);

while ($row = mysqli_fetch_assoc($result)) {
    if (strtolower(trim($row['status_kehadiran'])) === 'hadir') {
        $jumlah_hadir++;
    }

    $attendance[] = $row;
}

$peratus = round(($jumlah_hadir / 12) * 100);
if ($peratus > 100) {
    $peratus = 100;
}

class PDF extends FPDF
{
    function Header()
    {
        $this->SetFillColor(235, 245, 255);
        $this->Rect(0, 0, 210, 50, 'F');

        if (file_exists(__DIR__ . '/../Logo-KPM.png')) {
            $this->Image(__DIR__ . '/../Logo-KPM.png', 5, 5, 0, 35);
        }

        if (file_exists(__DIR__ . '/../logo.png')) {
            $this->Image(__DIR__ . '/../logo.png', 170, 13, 0, 25);
        }

        $this->SetY(17);
        $this->SetFont('Arial', 'B', 18);
        $this->SetTextColor(0, 51, 102);
        $this->Cell(0, 8, 'LAPORAN KEHADIRAN PELAJAR', 0, 1, 'C');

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
        $this->Cell(0, 10, 'Dijana oleh Sistem MyKoku | Muka Surat ' . $this->PageNo(), 0, 0, 'C');
    }
}

$pdf = new PDF('P', 'mm', 'A4');
$pdf->SetAutoPageBreak(true, 20);
$pdf->AddPage();

$pdf->SetFillColor(248, 250, 252);
$pdf->Rect(15, 55, 180, 48, 'F');
$pdf->SetDrawColor(220, 220, 220);
$pdf->Rect(15, 55, 180, 48, 'D');

$pdf->SetXY(15, 60);
$pdf->SetFont('Arial', 'B', 12);
$pdf->SetTextColor(28, 110, 213);
$pdf->Cell(180, 7, 'Maklumat Laporan', 0, 1, 'C');

$pdf->SetFont('Arial', '', 11);
$pdf->SetTextColor(80, 80, 80);
$pdf->Cell(180, 6, 'Pelajar : ' . $nama_pelajar, 0, 1, 'C');
$pdf->Cell(180, 6, 'Kelas : ' . $kelas, 0, 1, 'C');
$pdf->Cell(180, 6, 'Unit : ' . $nama_unit, 0, 1, 'C');
$pdf->Cell(180, 6, 'Sesi : ' . $nama_sesi, 0, 1, 'C');
$pdf->Cell(180, 6, 'Tarikh : ' . date('d/m/Y'), 0, 1, 'C');

$pdf->Ln(18);

$pdf->SetFont('Arial', 'B', 11);
$pdf->SetFillColor(200, 230, 255);
$pdf->Rect(15, 110, 58, 22, 'DF');
$pdf->SetXY(15, 111);
$pdf->SetTextColor(0, 90, 160);
$pdf->Cell(58, 20, 'REKOD: ' . $jumlah_rekod, 0, 0, 'C');

$pdf->SetFillColor(220, 255, 220);
$pdf->Rect(76, 110, 58, 22, 'DF');
$pdf->SetXY(76, 111);
$pdf->SetTextColor(0, 120, 0);
$pdf->Cell(58, 20, 'HADIR: ' . $jumlah_hadir, 0, 0, 'C');

$pdf->SetFillColor(255, 245, 210);
$pdf->Rect(137, 110, 58, 22, 'DF');
$pdf->SetXY(137, 111);
$pdf->SetTextColor(150, 100, 0);
$pdf->Cell(58, 20, 'PERATUS: ' . $peratus . '%', 0, 1, 'C');

$pdf->Ln(14);

$tableWidth = 133;
$tableX = (210 - $tableWidth) / 2;

$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(28, 110, 213);
$pdf->SetTextColor(255);

$pdf->SetX($tableX);
$pdf->Cell(18, 10, 'No', 1, 0, 'C', true);
$pdf->Cell(35, 10, 'Perjumpaan', 1, 0, 'C', true);
$pdf->Cell(40, 10, 'Tarikh', 1, 0, 'C', true);
$pdf->Cell(40, 10, 'Status', 1, 1, 'C', true);

$pdf->SetFont('Arial', '', 10);
$pdf->SetTextColor(0);

if (count($attendance) === 0) {
    $pdf->SetX($tableX);
    $pdf->Cell($tableWidth, 10, 'Tiada rekod kehadiran untuk unit ini.', 1, 1, 'C');
} else {
    $fill = false;
    $no = 1;

    foreach ($attendance as $record) {
        $pdf->SetX($tableX);
        $pdf->SetFillColor($fill ? 245 : 255, $fill ? 249 : 255, 255);
        $pdf->Cell(18, 10, $no++, 1, 0, 'C', true);
        $pdf->Cell(35, 10, $record['perjumpaan_kehadiran'] ?: '-', 1, 0, 'C', true);
        $pdf->Cell(40, 10, $record['tarikh_kehadiran'] ? date('d/m/Y', strtotime($record['tarikh_kehadiran'])) : '-', 1, 0, 'C', true);

        $status = trim($record['status_kehadiran']);
        if (strtolower($status) === 'hadir') {
            $pdf->SetTextColor(0, 90, 160);
            $statusText = 'HADIR';
        } else {
            $pdf->SetTextColor(200, 0, 0);
            $statusText = 'TIDAK HADIR';
        }

        $pdf->Cell(40, 10, $statusText, 1, 1, 'C', true);
        $pdf->SetTextColor(0);
        $fill = !$fill;
    }
}

$file_name = 'kehadiran_' . preg_replace('/[^A-Za-z0-9_]/', '_', strtolower($nama_unit)) . '_' . date('Ymd') . '.pdf';
$pdf->Output('D', $file_name);
