<?php
require_once 'vendor/autoload.php';
require_once 'includes/auth.php';
require_once 'includes/billing.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$auth = new Auth();
$auth->requirePermission('billing');

if(!isset($_GET['id'])) {
    die('Invoice ID required');
}

$invoiceId = (int)$_GET['id'];
$billing = new Billing();
$invoice = $billing->getInvoice($invoiceId);

if(!$invoice) {
    die('Invoice not found');
}

// Initialize Dompdf
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'Arial');
$options->set('isFontSubsettingEnabled', true);

$dompdf = new Dompdf($options);

// Receipt-style HTML
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Invoice #' . htmlspecialchars($invoice['invoice_number']) . '</title>
    <style>
        @page {
            size: 80mm 200mm;
            margin: 5mm;
        }
        body {
            font-family: "Courier New", monospace;
            font-size: 10px;
            line-height: 1.2;
            margin: 0;
            padding: 5mm;
            width: 70mm;
            color: #000;
        }
        .header {
            text-align: center;
            border-bottom: 1px dashed #000;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        .company-name {
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 3px;
        }
        .company-info {
            font-size: 8px;
            margin-bottom: 2px;
        }
        .invoice-title {
            font-size: 11px;
            font-weight: bold;
            text-align: center;
            margin: 10px 0;
        }
        .invoice-details {
            margin-bottom: 10px;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
        }
        .label {
            font-weight: bold;
        }
        .value {
            text-align: right;
        }
        .items {
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
            padding: 5px 0;
            margin: 10px 0;
        }
        .item-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
            font-size: 9px;
        }
        .currency {
            font-family: "DejaVu Sans", "Arial Unicode MS", sans-serif;
        }
        .totals {
            margin-top: 10px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            font-weight: bold;
            margin-bottom: 3px;
        }
        .grand-total {
            border-top: 1px solid #000;
            padding-top: 3px;
            font-size: 11px;
        }
        .footer {
            text-align: center;
            margin-top: 15px;
            font-size: 8px;
            border-top: 1px dashed #000;
            padding-top: 5px;
        }
        .status {
            text-align: center;
            font-weight: bold;
            margin: 10px 0;
            padding: 3px;
            border: 1px solid #000;
        }
        .paid {
            background: #e8f5e8;
        }
        .pending {
            background: #fff3cd;
        }
        .overdue {
            background: #f8d7da;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="company-name">PROFİX COMPUTER SYSTEMS</div>
        <div class="company-info">Internet Service Provider</div>
        <div class="company-info">Phone: (123) 456-7890</div>
        <div class="company-info">Email: info@profix.com</div>
    </div>

    <div class="invoice-title">INVOICE RECEIPT</div>

    <div class="invoice-details">
        <div class="detail-row">
            <span class="label">Invoice #:</span>
            <span class="value">' . htmlspecialchars($invoice['invoice_number']) . '</span>
        </div>
        <div class="detail-row">
            <span class="label">Date:</span>
            <span class="value">' . date('m/d/Y', strtotime($invoice['created_at'])) . '</span>
        </div>
        <div class="detail-row">
            <span class="label">Due Date:</span>
            <span class="value">' . date('m/d/Y', strtotime($invoice['due_date'])) . '</span>
        </div>
    </div>

    <div class="invoice-details">
        <div class="detail-row">
            <span class="label">Customer:</span>
            <span class="value">' . htmlspecialchars($invoice['first_name'] . ' ' . $invoice['last_name']) . '</span>
        </div>
        <div class="detail-row">
            <span class="label">Address:</span>
            <span class="value">' . htmlspecialchars($invoice['address']) . '</span>
        </div>
        <div class="detail-row">
            <span class="label">Phone:</span>
            <span class="value">' . htmlspecialchars($invoice['phone']) . '</span>
        </div>
    </div>

    <div class="items">
        <div class="item-row">
            <span>Description</span>
            <span>Amount</span>
        </div>
        <div class="item-row">
            <span>Internet Service</span>
            <span class="currency">₱' . number_format($invoice['amount'], 2) . '</span>
        </div>
    </div>

    <div class="totals">
        <div class="total-row">
            <span>Subtotal:</span>
            <span class="currency">₱' . number_format($invoice['amount'], 2) . '</span>
        </div>
        <div class="total-row">
            <span>Tax (' . number_format(($invoice['tax_amount'] / $invoice['amount']) * 100, 1) . '%):</span>
            <span class="currency">₱' . number_format($invoice['tax_amount'], 2) . '</span>
        </div>
        <div class="total-row grand-total">
            <span>TOTAL:</span>
            <span class="currency">₱' . number_format($invoice['total_amount'], 2) . '</span>
        </div>
    </div>

    <div class="status ' . strtolower($invoice['status']) . '">
        ' . strtoupper($invoice['status']) . '
    </div>

    <div class="footer">
        <div>Thank you for your business!</div>
        <div>Generated: ' . date('m/d/Y H:i') . '</div>
        <div>www.profix.com</div>
    </div>
</body>
</html>';

$dompdf->loadHtml($html);
$dompdf->setPaper([0, 0, 226.77, 566.93], 'portrait'); // 80mm x 200mm in points
$dompdf->render();

$dompdf->stream('invoice_' . $invoice['invoice_number'] . '.pdf', ['Attachment' => false]);
exit;
?>