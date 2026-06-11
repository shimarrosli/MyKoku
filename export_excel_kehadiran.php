<?php
session_start();

/* ================== KAWALAN AKSES ================== */
if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login_admin.php");
    exit();
}

/* ================== SAMBUNG DATABASE ================== */
require '../db.php';

/* ================== GET DATA ================== */
$id_sesi = isset($_GET['id_sesi']) ? (int)$_GET['id_sesi'] : 0;
$id_unit = isset($_GET['id_unit']) ? (int)$_GET['id_unit'] : 0;

if ($id_sesi <= 0 || $id_unit <= 0) {
    echo "<script>
        alert('Sila pilih sesi dan unit kokurikulum');
        window.history.back();
    </script>";
    exit();
}

/* ================== MAKLUMAT LAPORAN ================== */
$unit_q = mysqli_query($sambung, "
    SELECT nama_unit
    FROM unit_koku
    WHERE id_unit = '$id_unit'
");

$unit = mysqli_fetch_assoc($unit_q);
$nama_unit = $unit['nama_unit'] ?? 'Unit Kokurikulum';

$sesi_q = mysqli_query($sambung, "
    SELECT nama_sesi
    FROM sesi
    WHERE id_sesi = '$id_sesi'
");

$sesi = mysqli_fetch_assoc($sesi_q);
$nama_sesi = $sesi['nama_sesi'] ?? '-';

/* ================== DATA KEHADIRAN ================== */
$data = mysqli_query($sambung, "
    SELECT
        p.nama_penuh,
        pel.kelas,
        pel.tahun,
        kp.status_keahlian,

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

if (!$data) {
    die("Query error: " . mysqli_error($sambung));
}

$rows = [];
$total_hadir = 0;
$total_jumlah = 0;

while ($row = mysqli_fetch_assoc($data)) {
    $row['hadir'] = (int)$row['hadir'];
    $row['jumlah'] = (int)$row['jumlah'];

    $total_hadir += $row['hadir'];
    $total_jumlah += $row['jumlah'];

    $rows[] = $row;
}

$purata = ($total_jumlah > 0)
    ? round(($total_hadir / $total_jumlah) * 100, 1)
    : 0;

function cleanFilename($text)
{
    $text = preg_replace('/[^A-Za-z0-9_\- ]/', '', $text);
    $text = trim(str_replace(' ', '_', $text));

    return $text !== '' ? $text : 'laporan';
}

function xlsText($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

function xlsCell($value, $style = 'Cell', $type = 'String', $merge = 0)
{
    $merge_attr = $merge > 0 ? ' ss:MergeAcross="' . $merge . '"' : '';

    return '<Cell ss:StyleID="' . $style . '"' . $merge_attr . '><Data ss:Type="' . $type . '">' . xlsText($value) . '</Data></Cell>';
}

$filename = 'kehadiran_' . cleanFilename($nama_unit) . '_' . cleanFilename($nama_sesi) . '.xls';
$expanded_rows = count($rows) > 0 ? count($rows) + 12 : 13;

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<?mso-application progid="Excel.Sheet"?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
    xmlns:o="urn:schemas-microsoft-com:office:office"
    xmlns:x="urn:schemas-microsoft-com:office:excel"
    xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"
    xmlns:html="http://www.w3.org/TR/REC-html40">
    <DocumentProperties xmlns="urn:schemas-microsoft-com:office:office">
        <Author>MyKoku</Author>
        <Title>Laporan Kehadiran Kokurikulum</Title>
    </DocumentProperties>

    <Styles>
        <Style ss:ID="Default" ss:Name="Normal">
            <Alignment ss:Vertical="Center"/>
            <Font ss:FontName="Arial" ss:Size="10"/>
        </Style>

        <Style ss:ID="Title">
            <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
            <Font ss:FontName="Arial" ss:Size="18" ss:Bold="1" ss:Color="#003366"/>
            <Interior ss:Color="#EBF5FF" ss:Pattern="Solid"/>
        </Style>

        <Style ss:ID="Subtitle">
            <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
            <Font ss:FontName="Arial" ss:Size="12" ss:Bold="1" ss:Color="#00468C"/>
            <Interior ss:Color="#EBF5FF" ss:Pattern="Solid"/>
        </Style>

        <Style ss:ID="School">
            <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
            <Font ss:FontName="Arial" ss:Size="10" ss:Color="#5A5A5A"/>
            <Interior ss:Color="#EBF5FF" ss:Pattern="Solid"/>
        </Style>

        <Style ss:ID="SectionTitle">
            <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
            <Font ss:FontName="Arial" ss:Size="11" ss:Bold="1" ss:Color="#1C6ED5"/>
            <Interior ss:Color="#F8FAFC" ss:Pattern="Solid"/>
            <Borders>
                <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
            </Borders>
        </Style>

        <Style ss:ID="InfoLabel">
            <Font ss:FontName="Arial" ss:Size="10" ss:Bold="1"/>
            <Interior ss:Color="#F8FAFC" ss:Pattern="Solid"/>
            <Borders>
                <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
            </Borders>
        </Style>

        <Style ss:ID="InfoValue">
            <Borders>
                <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
            </Borders>
        </Style>

        <Style ss:ID="SummaryBlue">
            <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
            <Font ss:FontName="Arial" ss:Size="11" ss:Bold="1" ss:Color="#005AA0"/>
            <Interior ss:Color="#C8E6FF" ss:Pattern="Solid"/>
        </Style>

        <Style ss:ID="SummaryGreen">
            <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
            <Font ss:FontName="Arial" ss:Size="11" ss:Bold="1" ss:Color="#007800"/>
            <Interior ss:Color="#DCFFDC" ss:Pattern="Solid"/>
        </Style>

        <Style ss:ID="SummaryYellow">
            <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
            <Font ss:FontName="Arial" ss:Size="11" ss:Bold="1" ss:Color="#966400"/>
            <Interior ss:Color="#FFF5D2" ss:Pattern="Solid"/>
        </Style>

        <Style ss:ID="Header">
            <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
            <Font ss:FontName="Arial" ss:Size="10" ss:Bold="1" ss:Color="#FFFFFF"/>
            <Interior ss:Color="#1C6ED5" ss:Pattern="Solid"/>
            <Borders>
                <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1C6ED5"/>
                <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1C6ED5"/>
                <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1C6ED5"/>
                <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1C6ED5"/>
            </Borders>
        </Style>

        <Style ss:ID="Cell">
            <Borders>
                <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
            </Borders>
        </Style>

        <Style ss:ID="CellAlt">
            <Interior ss:Color="#F5F9FF" ss:Pattern="Solid"/>
            <Borders>
                <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
            </Borders>
        </Style>

        <Style ss:ID="Center">
            <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
            <Borders>
                <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
            </Borders>
        </Style>

        <Style ss:ID="CenterAlt">
            <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
            <Interior ss:Color="#F5F9FF" ss:Pattern="Solid"/>
            <Borders>
                <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
            </Borders>
        </Style>

        <Style ss:ID="Good">
            <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
            <Font ss:FontName="Arial" ss:Size="10" ss:Bold="1" ss:Color="#15803D"/>
            <Interior ss:Color="#D4F8DF" ss:Pattern="Solid"/>
            <Borders>
                <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
            </Borders>
        </Style>

        <Style ss:ID="Mid">
            <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
            <Font ss:FontName="Arial" ss:Size="10" ss:Bold="1" ss:Color="#B7791F"/>
            <Interior ss:Color="#FFF4CC" ss:Pattern="Solid"/>
            <Borders>
                <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
            </Borders>
        </Style>

        <Style ss:ID="Low">
            <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
            <Font ss:FontName="Arial" ss:Size="10" ss:Bold="1" ss:Color="#C53030"/>
            <Interior ss:Color="#FFD6D6" ss:Pattern="Solid"/>
            <Borders>
                <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
            </Borders>
        </Style>
    </Styles>

    <Worksheet ss:Name="Kehadiran">
        <Table ss:ExpandedColumnCount="7" ss:ExpandedRowCount="<?= $expanded_rows ?>" x:FullColumns="1" x:FullRows="1">
            <Column ss:Width="45"/>
            <Column ss:Width="260"/>
            <Column ss:Width="80"/>
            <Column ss:Width="90"/>
            <Column ss:Width="70"/>
            <Column ss:Width="70"/>
            <Column ss:Width="85"/>

            <Row ss:Height="28">
                <?= xlsCell('LAPORAN KEHADIRAN', 'Title', 'String', 6) ?>
            </Row>
            <Row ss:Height="22">
                <?= xlsCell('KOKURIKULUM', 'Subtitle', 'String', 6) ?>
            </Row>
            <Row ss:Height="20">
                <?= xlsCell('SEKOLAH KEBANGSAAN BANGI', 'School', 'String', 6) ?>
            </Row>
            <Row/>

            <Row ss:Height="22">
                <?= xlsCell('Maklumat Laporan', 'SectionTitle', 'String', 6) ?>
            </Row>
            <Row>
                <?= xlsCell('Unit Kokurikulum', 'InfoLabel', 'String', 1) ?>
                <?= xlsCell($nama_unit, 'InfoValue', 'String', 4) ?>
            </Row>
            <Row>
                <?= xlsCell('Sesi', 'InfoLabel', 'String', 1) ?>
                <?= xlsCell($nama_sesi, 'InfoValue', 'String', 4) ?>
            </Row>
            <Row>
                <?= xlsCell('Tarikh Dijana', 'InfoLabel', 'String', 1) ?>
                <?= xlsCell(date('d/m/Y'), 'InfoValue', 'String', 4) ?>
            </Row>
            <Row/>

            <Row ss:Height="24">
                <?= xlsCell('PELAJAR: ' . count($rows), 'SummaryBlue', 'String', 1) ?>
                <?= xlsCell('JUMLAH HADIR: ' . $total_hadir, 'SummaryGreen', 'String', 2) ?>
                <?= xlsCell('PURATA: ' . $purata . '%', 'SummaryYellow', 'String', 1) ?>
            </Row>
            <Row/>

            <Row ss:Height="23">
                <?= xlsCell('Bil', 'Header') ?>
                <?= xlsCell('Nama Pelajar', 'Header') ?>
                <?= xlsCell('Kelas', 'Header') ?>
                <?= xlsCell('Status', 'Header') ?>
                <?= xlsCell('Hadir', 'Header') ?>
                <?= xlsCell('Jumlah', 'Header') ?>
                <?= xlsCell('Peratus', 'Header') ?>
            </Row>

            <?php if (count($rows) > 0): ?>
                <?php foreach ($rows as $index => $row): ?>
                    <?php
                    $peratus = ($row['jumlah'] > 0)
                        ? round(($row['hadir'] / $row['jumlah']) * 100, 1)
                        : 0;

                    if ($peratus >= 80) {
                        $badge = 'Good';
                    } elseif ($peratus >= 50) {
                        $badge = 'Mid';
                    } else {
                        $badge = 'Low';
                    }

                    $cell = ($index % 2 == 1) ? 'CellAlt' : 'Cell';
                    $center = ($index % 2 == 1) ? 'CenterAlt' : 'Center';
                    ?>

                    <Row>
                        <?= xlsCell($index + 1, $center, 'Number') ?>
                        <?= xlsCell($row['nama_penuh'], $cell) ?>
                        <?= xlsCell($row['tahun'] . ' ' . $row['kelas'], $center) ?>
                        <?= xlsCell(ucfirst($row['status_keahlian']), $center) ?>
                        <?= xlsCell($row['hadir'], $center, 'Number') ?>
                        <?= xlsCell($row['jumlah'], $center, 'Number') ?>
                        <?= xlsCell($peratus . '%', $badge) ?>
                    </Row>
                <?php endforeach; ?>
            <?php else: ?>
                <Row>
                    <?= xlsCell('Tiada rekod dijumpai', 'Center', 'String', 6) ?>
                </Row>
            <?php endif; ?>
        </Table>
    </Worksheet>
</Workbook>
