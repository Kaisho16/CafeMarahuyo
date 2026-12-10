<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Auth;
use App\Database;
use App\DbException;
use App\Filters;
use App\Http;
use App\Session;
use App\Validator;

/*
 * CSV downloads (opens in Excel / Google Sheets).
 *   /api/export.php?type=inventory
 *   /api/export.php?type=movements&dateFrom=2026-12-01&dateTo=2026-12-10&movementType=OUT&reason=waste
 */
$user = Auth::user();
if ($user === null) {
    Http::redirect('/login.php');
}
if (!Auth::can('reports.export', $user)) {
    http_response_code(403);
    exit('Your role is not allowed to export data.');
}
Session::release();

$exports = [
    'inventory' => [
        'procedure' => 'dbo.usp_Report_Inventory',
        'columns' => [
            'Sku' => 'SKU', 'Name' => 'Item', 'CategoryName' => 'Category', 'SupplierName' => 'Supplier',
            'Unit' => 'Unit', 'QuantityOnHand' => 'On hand', 'ReorderLevel' => 'Reorder level',
            'UnitCost' => 'Unit cost (PHP)', 'StockValue' => 'Stock value (PHP)', 'StockStatus' => 'Status',
            'NextExpiry' => 'Next expiry', 'ExpiringQty' => 'Qty expiring in 7 days', 'ExpiredQty' => 'Qty expired',
            'AvgDailyUsage30d' => 'Avg daily usage (30 days)', 'DaysOfCover' => 'Days of stock left', 'UpdatedAt' => 'Last updated',
        ],
    ],
    'movements' => [
        'procedure' => 'dbo.usp_Report_Movements',
        'columns' => [
            'MovementDate' => 'Date', 'Sku' => 'SKU', 'ItemName' => 'Item', 'CategoryName' => 'Category',
            'MovementType' => 'Type', 'Reason' => 'Reason', 'Quantity' => 'Quantity', 'Unit' => 'Unit',
            'UnitCost' => 'Unit cost (PHP)', 'TotalCost' => 'Value (PHP)', 'QuantityBefore' => 'Stock before',
            'QuantityAfter' => 'Stock after', 'ReferenceNo' => 'Reference', 'Notes' => 'Notes', 'UserName' => 'Recorded by',
        ],
    ],
];

$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
if (!isset($exports[$type])) {
    http_response_code(404);
    exit('Unknown export.');
}

$params = [];
if ($type === 'movements') {
    // The movement-type filter is passed as "movementType" because "type" selects the export.
    $query = $_GET;
    $query['type'] = $_GET['movementType'] ?? null;
    $v = new Validator($query);
    $params = Filters::movements($v);
    if ($v->failed()) {
        http_response_code(422);
        exit('Invalid filters.');
    }
}

try {
    $rows = Database::rows($exports[$type]['procedure'], $params);
} catch (DbException $e) {
    http_response_code(500);
    exit($e->getMessage());
}

$filename = sprintf('cafe-marahuyo-%s-%s.csv', $type, date('Ymd-Hi'));
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'wb');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows ₱ and accents correctly
$columns = $exports[$type]['columns'];
fputcsv($out, array_values($columns), ',', '"', '');
foreach ($rows as $row) {
    $line = [];
    foreach (array_keys($columns) as $key) {
        $value = $row[$key] ?? '';
        // Neutralize spreadsheet formulas in text cells (CSV injection).
        if (is_string($value) && $value !== '' && preg_match('/^[=+\-@\t\r]/', $value) && !is_numeric($value)) {
            $value = "'" . $value;
        }
        $line[] = $value;
    }
    fputcsv($out, $line, ',', '"', '');
}
fclose($out);
