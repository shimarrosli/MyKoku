<?php
require '../vendor/autoload.php'; // just include it, do NOT echo it

use PhpOffice\PhpSpreadsheet\Spreadsheet;

// create spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setCellValue('A1', 'Hello World');

echo "PhpSpreadsheet is working!";
