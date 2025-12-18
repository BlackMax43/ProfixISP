<?php
require_once 'vendor/autoload.php';
require_once 'includes/auth.php';
require_once 'includes/billing.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

$auth = new Auth();
$auth->requirePermission('billing');

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Set header style
$headerStyle = [
    'font' => [
        'bold' => true,
        'color' => ['rgb' => '000000'],
        'size' => 14,
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => 'FF0000'],
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER,
    ],
];

// Add company header
$sheet->mergeCells('A1:H1');
$sheet->setCellValue('A1', 'Profix Computer Systems');
$sheet->getStyle('A1')->applyFromArray($headerStyle);
$sheet->getRowDimension(1)->setRowHeight(30);

$auth = new Auth();
$auth->requirePermission('billing');

$billing = new Billing();

// Get filter parameters
$status = $_GET['status'] ?? '';
$customerId = $_GET['customer_id'] ?? '';
$page = (int)($_GET['page'] ?? 1);
$limit = 1000; // Large limit for export
$offset = 0; // Start from beginning

// Get all invoices for export
$invoices = $billing->getAllInvoices($limit, $offset, $status, $customerId ?: null);

// Set headers
$sheet->setCellValue('A3', 'Invoice #');
$sheet->setCellValue('B3', 'Customer');
$sheet->setCellValue('C3', 'Amount');
$sheet->setCellValue('D3', 'Due Date');
$sheet->setCellValue('E3', 'Status');
$sheet->setCellValue('F3', 'Payment Date');
$sheet->setCellValue('G3', 'Payment Method');
$sheet->setCellValue('H3', 'Reference #');

// Style headers
$headerStyle = [
    'font' => ['bold' => true],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => 'CCCCCC'],
    ],
];
$sheet->getStyle('A3:H3')->applyFromArray($headerStyle);

// Add data
$row = 4;
foreach($invoices as $invoice) {
    $sheet->setCellValue('A' . $row, htmlspecialchars($invoice['invoice_number']));
    $sheet->setCellValue('B' . $row, htmlspecialchars($invoice['first_name'] . ' ' . $invoice['last_name']));
    $sheet->setCellValue('C' . $row, '₱' . number_format($invoice['total_amount'], 2));
    $sheet->setCellValue('D' . $row, date('M d, Y', strtotime($invoice['due_date'])));
    $sheet->setCellValue('E' . $row, ucfirst($invoice['status']));

    if($invoice['status'] == 'paid') {
        $sheet->setCellValue('F' . $row, date('M d, Y', strtotime($invoice['paid_at'])));
        $sheet->setCellValue('G' . $row, ucfirst(str_replace('_', ' ', $invoice['payment_method'])));
        $sheet->setCellValue('H' . $row, $invoice['reference_number']);
    } else {
        $sheet->setCellValue('F' . $row, 'N/A');
        $sheet->setCellValue('G' . $row, 'N/A');
        $sheet->setCellValue('H' . $row, 'N/A');
    }

    $row++;
}

// Auto-size columns
foreach(range('A','H') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Set headers for download
$filename = 'payments_report_' . date('Y-m-d') . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
?>