<?php
session_start();

if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login_admin.php");
    exit();
}

require '../db.php';

$jenis_mapping = [
    "kelab" => "Kelab Persatuan",
    "unit"  => "Unit Beruniform",
    "sukan" => "Sukan Permainan"
];

$menu = isset($_GET['menu']) ? strtolower($_GET['menu']) : "kelab";

if (!isset($jenis_mapping[$menu])) {
    $menu = "kelab";
}

$jenis_unit = $jenis_mapping[$menu];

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

function sheetName($name, &$used_names)
{
    $name = preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', ' ', $name);
    $name = trim(preg_replace('/\\s+/', ' ', $name));
    $name = $name !== '' ? substr($name, 0, 31) : 'Unit';

    $base = $name;
    $count = 1;

    while (isset($used_names[$name])) {
        $suffix = ' ' . ++$count;
        $name = substr($base, 0, 31 - strlen($suffix)) . $suffix;
    }

    $used_names[$name] = true;

    return $name;
}

$unit_q = mysqli_query($sambung, "
    SELECT id_unit, nama_unit, jenis_unit, status_unit
    FROM unit_koku
    WHERE jenis_unit = '$jenis_unit'
    ORDER BY
        CASE
            WHEN status_unit = 'aktif' THEN 1
            ELSE 2
        END,
        nama_unit ASC
");

if (!$unit_q) {
    die("Query error: " . mysqli_error($sambung));
}

$workbook = [];

while ($unit = mysqli_fetch_assoc($unit_q)) {
    $id_unit = (int)$unit['id_unit'];

    $pelajar_q = mysqli_query($sambung, "
        SELECT
            u.no_ic,
            u.nama_penuh,
            u.emel,
            pel.tahun,
            pel.kelas,
            pel.nama_penjaga,
            pel.no_tel_penjaga,
            MAX(kp.status_keahlian) AS status_keahlian

        FROM koku_pelajar kp

        JOIN pelajar pel
        ON kp.id_pelajar = pel.id_pelajar

        JOIN pengguna u
        ON pel.id_pengguna = u.id_pengguna

        WHERE kp.id_unit = '$id_unit'

        GROUP BY pel.id_pelajar

        ORDER BY
            pel.tahun ASC,
            pel.kelas ASC,
            u.nama_penuh ASC
    ");

    if (!$pelajar_q) {
        die("Query error: " . mysqli_error($sambung));
    }

    $rows = [];

    while ($pelajar = mysqli_fetch_assoc($pelajar_q)) {
        $rows[] = $pelajar;
    }

    $workbook[] = [
        'unit' => $unit,
        'rows' => $rows
    ];
}

$filename = 'senarai_pelajar_' . cleanFilename($menu) . '_' . date('Ymd') . '.xls';

header("Content-Type: application/vnd.ms-excel");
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
        <Title>Senarai Pelajar <?= xlsText($jenis_unit) ?></Title>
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
            <Font ss:FontName="Arial" ss:Size="11" ss:Bold="1" ss:Color="#00468C"/>
            <Interior ss:Color="#EBF5FF" ss:Pattern="Solid"/>
        </Style>

        <Style ss:ID="Info">
            <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
            <Font ss:FontName="Arial" ss:Size="10" ss:Color="#5A5A5A"/>
            <Interior ss:Color="#F8FAFC" ss:Pattern="Solid"/>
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
    </Styles>

    <?php $used_names = []; ?>
    <?php if (count($workbook) > 0): ?>
        <?php foreach ($workbook as $sheet): ?>
            <?php
            $unit = $sheet['unit'];
            $rows = $sheet['rows'];
            $worksheet_name = sheetName($unit['nama_unit'], $used_names);
            ?>

            <Worksheet ss:Name="<?= xlsText($worksheet_name) ?>">
                <Table>
                    <Column ss:Width="42"/>
                    <Column ss:Width="220"/>
                    <Column ss:Width="85"/>
                    <Column ss:Width="105"/>
                    <Column ss:Width="190"/>
                    <Column ss:Width="190"/>
                    <Column ss:Width="120"/>
                    <Column ss:Width="90"/>

                    <Row ss:Height="28">
                        <?= xlsCell('SENARAI PELAJAR', 'Title', 'String', 7) ?>
                    </Row>
                    <Row ss:Height="22">
                        <?= xlsCell(strtoupper($unit['nama_unit']), 'Subtitle', 'String', 7) ?>
                    </Row>
                    <Row ss:Height="20">
                        <?= xlsCell($jenis_unit . ' | Status unit: ' . ucfirst($unit['status_unit']) . ' | Dijana: ' . date('d/m/Y'), 'Info', 'String', 7) ?>
                    </Row>
                    <Row/>

                    <Row ss:Height="24">
                        <?= xlsCell('Bil', 'Header') ?>
                        <?= xlsCell('Nama Pelajar', 'Header') ?>
                        <?= xlsCell('Kelas', 'Header') ?>
                        <?= xlsCell('No IC', 'Header') ?>
                        <?= xlsCell('Emel', 'Header') ?>
                        <?= xlsCell('Nama Penjaga', 'Header') ?>
                        <?= xlsCell('No Tel Penjaga', 'Header') ?>
                        <?= xlsCell('Status', 'Header') ?>
                    </Row>

                    <?php if (count($rows) > 0): ?>
                        <?php foreach ($rows as $index => $row): ?>
                            <?php
                            $cell = ($index % 2 == 1) ? 'CellAlt' : 'Cell';
                            $center = ($index % 2 == 1) ? 'CenterAlt' : 'Center';
                            $kelas = trim($row['tahun'] . ' ' . $row['kelas']);
                            ?>

                            <Row>
                                <?= xlsCell($index + 1, $center, 'Number') ?>
                                <?= xlsCell($row['nama_penuh'], $cell) ?>
                                <?= xlsCell($kelas, $center) ?>
                                <?= xlsCell($row['no_ic'], $center) ?>
                                <?= xlsCell($row['emel'], $cell) ?>
                                <?= xlsCell($row['nama_penjaga'], $cell) ?>
                                <?= xlsCell($row['no_tel_penjaga'], $center) ?>
                                <?= xlsCell(ucfirst($row['status_keahlian']), $center) ?>
                            </Row>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <Row>
                            <?= xlsCell('Tiada pelajar untuk unit ini', 'Center', 'String', 7) ?>
                        </Row>
                    <?php endif; ?>
                </Table>
            </Worksheet>
        <?php endforeach; ?>
    <?php else: ?>
        <Worksheet ss:Name="Tiada Data">
            <Table>
                <Column ss:Width="260"/>
                <Row>
                    <?= xlsCell('Tiada unit dijumpai untuk kategori ini', 'Center') ?>
                </Row>
            </Table>
        </Worksheet>
    <?php endif; ?>
</Workbook>
