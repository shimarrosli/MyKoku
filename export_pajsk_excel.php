<?php
session_start();

if (!isset($_SESSION['id_pengguna']) || $_SESSION['peranan'] != 'admin') {
    header("Location: login_admin.php");
    exit();
}

require '../db.php';

/* ================== SESI PILIHAN ================== */
$id_sesi = isset($_GET['id_sesi']) ? (int)$_GET['id_sesi'] : 0;
if ($id_sesi === 0) {
    $active_sesi_q = mysqli_query($sambung, "SELECT id_sesi FROM sesi WHERE status = 'aktif' LIMIT 1");
    if ($active_sesi_q && $active_row = mysqli_fetch_assoc($active_sesi_q)) {
        $id_sesi = (int) $active_row['id_sesi'];
    }
}
/* ================== HELPERS ================== */
function cleanFilename($text)
{
    $text = preg_replace('/[^A-Za-z0-9_\- ]/', '', $text);
    $text = trim(str_replace(' ', '_', $text));

    return $text !== '' ? $text : 'laporan';
}

function xlsText($value)
{
    $value = htmlspecialchars((string)$value, ENT_QUOTES | ENT_XML1, 'UTF-8');

    return str_replace(["\r\n", "\r", "\n"], '&#10;', $value);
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

function getList($sambung, $query, $field)
{
    $result = mysqli_query($sambung, $query);
    $items = [];

    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $items[] = $row[$field];
        }
    }

    return !empty($items) ? implode("\n", $items) : '-';
}

function lineCount($text)
{
    if ($text === '-') {
        return 1;
    }

    return substr_count($text, "\n") + 1;
}

/* ================== DATA UNIT ================== */
$units = mysqli_query($sambung, "
    SELECT id_unit, nama_unit
    FROM unit_koku
    WHERE status_unit = 'aktif'
    ORDER BY nama_unit ASC
");

if (!$units) {
    die("Query error: " . mysqli_error($sambung));
}

$workbook = [];

while ($unit = mysqli_fetch_assoc($units)) {
    $id_unit = (int)$unit['id_unit'];

    $pelajar_q = mysqli_query($sambung, "
        SELECT
            pel.id_pelajar,
            pel.id_pengguna,
            pel.tahun,
            pel.kelas,
            p.nama_penuh

        FROM koku_pelajar kp

        JOIN pelajar pel
        ON kp.id_pelajar = pel.id_pelajar

        JOIN pengguna p
        ON pel.id_pengguna = p.id_pengguna

        WHERE kp.id_unit = '$id_unit'
        AND kp.status_keahlian = 'aktif'

        GROUP BY pel.id_pelajar

        ORDER BY
            pel.tahun ASC,
            pel.kelas ASC,
            p.nama_penuh ASC
    ");

    if (!$pelajar_q) {
        die("Query error: " . mysqli_error($sambung));
    }

    $rows = [];

    while ($pelajar = mysqli_fetch_assoc($pelajar_q)) {
        $id_pengguna = (int)$pelajar['id_pengguna'];
        $id_pelajar = (int)$pelajar['id_pelajar'];

        $aktiviti_dalam = getList($sambung, "
            SELECT CONCAT(
                a.nama_aktiviti,
                ' (',
                DATE_FORMAT(a.tarikh_aktiviti, '%d/%m/%Y'),
                ')'
            ) AS aktiviti
            FROM pendaftaran_aktiviti pa
            JOIN aktiviti a
            ON pa.id_aktiviti = a.id_aktiviti
            WHERE pa.id_pengguna = '$id_pengguna'
            AND pa.status_akhir = 'lulus'
            AND a.id_unit = '$id_unit'
            " . ($id_sesi > 0 ? "AND a.id_sesi = '$id_sesi'" : "") . "
            AND a.tarikh_aktiviti < CURDATE()
            ORDER BY a.tarikh_aktiviti DESC
        ", 'aktiviti');

        $aktiviti_dalam_pencapaian = getList($sambung, "
            SELECT COALESCE(p.pencapaian, '-') AS pencapaian
            FROM pendaftaran_aktiviti pa
            JOIN aktiviti a
            ON pa.id_aktiviti = a.id_aktiviti
            LEFT JOIN pencapaian p ON p.id_pendaftaran = pa.id_pendaftaran
            WHERE pa.id_pengguna = '$id_pengguna'
            AND pa.status_akhir = 'lulus'
            AND a.id_unit = '$id_unit'
            " . ($id_sesi > 0 ? "AND a.id_sesi = '$id_sesi'" : "") . "
            AND a.tarikh_aktiviti < CURDATE()
            ORDER BY a.tarikh_aktiviti DESC
        ", 'pencapaian');

        $aktiviti_luar = getList($sambung, "
            SELECT CONCAT(
                nama_aktiviti_luar,
                ' (',
                DATE_FORMAT(tarikh_aktiviti, '%d/%m/%Y'),
                ')'
            ) AS aktiviti
            FROM aktiviti_luar
            WHERE id_pelajar = '$id_pelajar'
            AND status_kelulusan = 'lulus'
            " . ($id_sesi > 0 ? "AND id_sesi = '$id_sesi'" : "") . "
            AND tarikh_aktiviti < CURDATE()
            ORDER BY tarikh_aktiviti DESC
        ", 'aktiviti');

        $aktiviti_luar_pencapaian = getList($sambung, "
            SELECT COALESCE(pencapaian, '-') AS pencapaian
            FROM aktiviti_luar
            WHERE id_pelajar = '$id_pelajar'
            AND status_kelulusan = 'lulus'
            " . ($id_sesi > 0 ? "AND id_sesi = '$id_sesi'" : "") . "
            AND tarikh_aktiviti < CURDATE()
            ORDER BY tarikh_aktiviti DESC
        ", 'pencapaian');

        $rows[] = [
            'nama_penuh' => $pelajar['nama_penuh'],
            'kelas' => trim($pelajar['tahun'] . ' ' . $pelajar['kelas']),
            'aktiviti_dalam' => $aktiviti_dalam,
            'aktiviti_dalam_pencapaian' => $aktiviti_dalam_pencapaian,
            'aktiviti_luar' => $aktiviti_luar,
            'aktiviti_luar_pencapaian' => $aktiviti_luar_pencapaian,
            'jumlah_dalam' => $aktiviti_dalam === '-' ? 0 : lineCount($aktiviti_dalam),
            'jumlah_luar' => $aktiviti_luar === '-' ? 0 : lineCount($aktiviti_luar),
            'line_count' => max(
                lineCount($aktiviti_dalam),
                lineCount($aktiviti_dalam_pencapaian),
                lineCount($aktiviti_luar),
                lineCount($aktiviti_luar_pencapaian)
            )
        ];
    }

    $workbook[] = [
        'unit' => $unit,
        'rows' => $rows
    ];
}

$filename = 'laporan_pajsk_semua_unit_' . date('Ymd') . '.xls';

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
        <Title>Laporan PAJSK Mengikut Unit</Title>
    </DocumentProperties>

    <Styles>
        <Style ss:ID="Default" ss:Name="Normal">
            <Alignment ss:Vertical="Top" ss:WrapText="1"/>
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
            <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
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
            <Alignment ss:Vertical="Top" ss:WrapText="1"/>
            <Borders>
                <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
            </Borders>
        </Style>

        <Style ss:ID="CellAlt">
            <Alignment ss:Vertical="Top" ss:WrapText="1"/>
            <Interior ss:Color="#F5F9FF" ss:Pattern="Solid"/>
            <Borders>
                <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
            </Borders>
        </Style>

        <Style ss:ID="Center">
            <Alignment ss:Horizontal="Center" ss:Vertical="Top" ss:WrapText="1"/>
            <Borders>
                <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
                <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D9E2EF"/>
            </Borders>
        </Style>

        <Style ss:ID="CenterAlt">
            <Alignment ss:Horizontal="Center" ss:Vertical="Top" ss:WrapText="1"/>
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
    <?php foreach ($workbook as $sheet): ?>
        <?php
        $unit = $sheet['unit'];
        $rows = $sheet['rows'];
        $worksheet_name = sheetName($unit['nama_unit'], $used_names);
        ?>

        <Worksheet ss:Name="<?= xlsText($worksheet_name) ?>">
            <Table>
                <Column ss:Width="42"/>
                <Column ss:Width="230"/>
                <Column ss:Width="75"/>
                <Column ss:Width="55"/>
                <Column ss:Width="260"/>
                <Column ss:Width="180"/>
                <Column ss:Width="55"/>
                <Column ss:Width="260"/>
                <Column ss:Width="180"/>

                <Row ss:Height="28">
                    <?= xlsCell('LAPORAN PAJSK', 'Title', 'String', 8) ?>
                </Row>
                <Row ss:Height="22">
                    <?= xlsCell(strtoupper($unit['nama_unit']), 'Subtitle', 'String', 8) ?>
                </Row>
                <Row ss:Height="20">
                    <?= xlsCell('Aktiviti status lulus dan telah selesai sahaja | Dijana: ' . date('d/m/Y'), 'Info', 'String', 8) ?>
                </Row>
                <Row/>

                <Row ss:Height="24">
                    <?= xlsCell('Bil', 'Header') ?>
                    <?= xlsCell('Nama Pelajar', 'Header') ?>
                    <?= xlsCell('Kelas', 'Header') ?>
                    <?= xlsCell('Jumlah Dalam', 'Header') ?>
                    <?= xlsCell('Aktiviti Dalam', 'Header') ?>
                    <?= xlsCell('Pencapaian Dalam', 'Header') ?>
                    <?= xlsCell('Jumlah Luar', 'Header') ?>
                    <?= xlsCell('Aktiviti Luar', 'Header') ?>
                    <?= xlsCell('Pencapaian Luar', 'Header') ?>
                </Row>

                <?php if (count($rows) > 0): ?>
                    <?php foreach ($rows as $index => $row): ?>
                        <?php
                        $cell = ($index % 2 == 1) ? 'CellAlt' : 'Cell';
                        $center = ($index % 2 == 1) ? 'CenterAlt' : 'Center';
                        ?>

                        <Row ss:Height="<?= max(24, $row['line_count'] * 16) ?>">
                            <?= xlsCell($index + 1, $center, 'Number') ?>
                            <?= xlsCell($row['nama_penuh'], $cell) ?>
                            <?= xlsCell($row['kelas'], $center) ?>
                            <?= xlsCell($row['jumlah_dalam'], $center, 'Number') ?>
                            <?= xlsCell($row['aktiviti_dalam'], $cell) ?>
                            <?= xlsCell($row['aktiviti_dalam_pencapaian'], $cell) ?>
                            <?= xlsCell($row['jumlah_luar'], $center, 'Number') ?>
                            <?= xlsCell($row['aktiviti_luar'], $cell) ?>
                            <?= xlsCell($row['aktiviti_luar_pencapaian'], $cell) ?>
                        </Row>
                    <?php endforeach; ?>
                <?php else: ?>
                    <Row>
                        <?= xlsCell('Tiada pelajar aktif untuk unit ini', 'Center', 'String', 8) ?>
                    </Row>
                <?php endif; ?>
            </Table>
        </Worksheet>
    <?php endforeach; ?>
</Workbook>
