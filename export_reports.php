<?php
require_once 'vendor/autoload.php';
require_once 'includes/auth.php';
require_once 'includes/billing.php';
require_once 'includes/customer.php';
require_once 'includes/package.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

$auth = new Auth();
$auth->requirePermission('reports');

$exportType = $_GET['type'] ?? 'revenue';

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
$sheet->mergeCells('A1:E1');
$sheet->setCellValue('A1', 'Profix Computer Systems');
$sheet->getStyle('A1')->applyFromArray($headerStyle);
$sheet->getRowDimension(1)->setRowHeight(30);

switch($exportType) {
    case 'revenue':
        exportRevenueReport($sheet);
        $filename = 'revenue_report_' . date('Y-m-d') . '.xlsx';
        break;
    case 'customers':
        exportCustomerReport($sheet);
        $filename = 'customer_report_' . date('Y-m-d') . '.xlsx';
        break;
    case 'subscriptions':
        exportSubscriptionReport($sheet);
        $filename = 'subscription_report_' . date('Y-m-d') . '.xlsx';
        break;
    default:
        exportRevenueReport($sheet);
        $filename = 'report_' . date('Y-m-d') . '.xlsx';
}

function exportRevenueReport($sheet) {
    $billing = new Billing();

    // Get date range
    $startDate = $_GET['start_date'] ?? date('Y-m-01');
    $endDate = $_GET['end_date'] ?? date('Y-m-t');

    $revenueReport = $billing->getRevenueReport($startDate, $endDate);

    // Set headers
    $sheet->setCellValue('A3', 'Date');
    $sheet->setCellValue('B3', 'Payments');
    $sheet->setCellValue('C3', 'Revenue');
    $sheet->setCellValue('D3', 'Payment Methods');

    // Style headers
    $headerStyle = [
        'font' => ['bold' => true],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'CCCCCC'],
        ],
    ];
    $sheet->getStyle('A3:D3')->applyFromArray($headerStyle);

    // Add data
    $row = 4;
    foreach($revenueReport as $day) {
        $sheet->setCellValue('A' . $row, date('M d, Y', strtotime($day['payment_date'])));
        $sheet->setCellValue('B' . $row, $day['payment_count']);
        $sheet->setCellValue('C' . $row, '₱' . number_format($day['daily_revenue'], 2));
        $sheet->setCellValue('D' . $row, htmlspecialchars($day['payment_methods']));
        $row++;
    }

    // Auto-size columns
    foreach(range('A','D') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
}

function exportCustomerReport($sheet) {
    $customer = new Customer();
    $customers = $customer->getAllCustomers();

    // Set headers
    $sheet->setCellValue('A3', 'Customer Code');
    $sheet->setCellValue('B3', 'Name');
    $sheet->setCellValue('C3', 'Email');
    $sheet->setCellValue('D3', 'Phone');
    $sheet->setCellValue('E3', 'Status');
    $sheet->setCellValue('F3', 'Join Date');

    // Style headers
    $headerStyle = [
        'font' => ['bold' => true],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'CCCCCC'],
        ],
    ];
    $sheet->getStyle('A3:F3')->applyFromArray($headerStyle);

    // Add data
    $row = 4;
    foreach($customers as $cust) {
        $sheet->setCellValue('A' . $row, $cust['customer_code']);
        $sheet->setCellValue('B' . $row, $cust['first_name'] . ' ' . $cust['last_name']);
        $sheet->setCellValue('C' . $row, $cust['email']);
        $sheet->setCellValue('D' . $row, $cust['phone']);
        $sheet->setCellValue('E' . $row, ucfirst($cust['status']));
        $sheet->setCellValue('F' . $row, date('M d, Y', strtotime($cust['created_at'])));
        $row++;
    }

    // Auto-size columns
    foreach(range('A','F') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
}

function exportSubscriptionReport($sheet) {
    $subscription = new Subscription();
    $subscriptions = $subscription->getAllSubscriptions();

    // Set headers
    $sheet->setCellValue('A3', 'Customer');
    $sheet->setCellValue('B3', 'Package');
    $sheet->setCellValue('C3', 'Start Date');
    $sheet->setCellValue('D3', 'End Date');
    $sheet->setCellValue('E3', 'Price');
    $sheet->setCellValue('F3', 'Status');

    // Style headers
    $headerStyle = [
        'font' => ['bold' => true],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'CCCCCC'],
        ],
    ];
    $sheet->getStyle('A3:F3')->applyFromArray($headerStyle);

    // Add data
    $row = 4;
    foreach($subscriptions as $sub) {
        $sheet->setCellValue('A' . $row, $sub['first_name'] . ' ' . $sub['last_name']);
        $sheet->setCellValue('B' . $row, $sub['package_name']);
        $sheet->setCellValue('C' . $row, date('M d, Y', strtotime($sub['start_date'])));
        $sheet->setCellValue('D' . $row, date('M d, Y', strtotime($sub['end_date'])));
        $sheet->setCellValue('E' . $row, '₱' . number_format($sub['price'], 2));
        $sheet->setCellValue('F' . $row, ucfirst($sub['status']));
        $row++;
    }

    // Auto-size columns
    foreach(range('A','F') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
}

// Set headers for download
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
?>