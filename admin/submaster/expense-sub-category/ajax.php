<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

$tbl = 'expense_sub_category';
$moduleKey = 'expense-sub-category';
$canEdit   = hasPermission($moduleKey, 'updates');
$canDelete = hasPermission($moduleKey, 'deletes');

$searchColumns = [
    'esc.name',
    'ec.name',
    'esc.type'
];

$columns = [
    0 => null,
    1 => 'ec.name',
    2 => 'esc.name',
    3 => null,
    4 => 'esc.type',
    5 => null,
    6 => 'esc.is_image_required',
    7 => 'esc.status',
    8 => null
];

// Pre-fetch staff users to map IDs to names efficiently
$staffUserRows = db_rows("SELECT id, name FROM users WHERE user_type = 1 OR user_type = '1' OR user_type = 'Staff'");
$staffUserMap = [];
foreach ($staffUserRows as $su) {
    $staffUserMap[$su['id']] = $su['name'];
}

$expenseTypeMap = getExpenseType();

handle_datatable([
    'table'                => 'expense_sub_category esc',
    'select'               => 'esc.*, ec.name AS expense_category_name',
    'joins'                => 'LEFT JOIN expense_category ec ON ec.id = esc.expense_category_id',
    'search_columns'       => $searchColumns,
    'order_columns'        => $columns,
    'default_order_column' => 'esc.id',
    'default_order_dir'    => 'DESC',
    'row_callback'         => function ($row, $srNo) use ($tbl, $canEdit, $canDelete, $staffUserMap, $expenseTypeMap) {
        // Sales Executives badges
        $salesExecHtml = '-';
        if (!empty($row['sales_executive_id'])) {
            $ids = array_filter(array_map('trim', explode(',', $row['sales_executive_id'])));
            $names = [];
            foreach ($ids as $uid) {
                if (isset($staffUserMap[$uid])) {
                    $names[] = '<span class="badge bg-primary-subtle text-primary border border-primary-subtle me-1 mb-1">' . htmlspecialchars($staffUserMap[$uid]) . '</span>';
                }
            }
            if (!empty($names)) {
                $salesExecHtml = '<div class="d-flex flex-wrap gap-1">' . implode('', $names) . '</div>';
            }
        }

        // Type label
        $typeVal = (string)($row['type'] ?? '');
        $typeLabel = $expenseTypeMap[$typeVal] ?? $typeVal;
        $typeBadge = !empty($typeLabel)
            ? '<span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1">' . htmlspecialchars($typeLabel) . '</span>'
            : '-';

        // Rates / Amounts details depending on type
        $amountDetails = '-';
        if ($typeVal === '1' || strtolower($typeVal) === 'general') {
            $minFormatted = $row['min_amount'] !== null ? number_format((float)$row['min_amount'], 2) : '0.00';
            $maxFormatted = $row['max_amount'] !== null ? number_format((float)$row['max_amount'], 2) : '0.00';
            $amountDetails = '<span class="text-nowrap small">Min: <strong>₹' . $minFormatted . '</strong><br>Max: <strong>₹' . $maxFormatted . '</strong></span>';
        } elseif ($typeVal === '2' || strtolower($typeVal) === 'kilometer') {
            $perKmFormatted = $row['per_km_rate'] !== null ? number_format((float)$row['per_km_rate'], 2) : '0.00';
            $amountDetails = '<span class="text-nowrap small">Rate: <strong>₹' . $perKmFormatted . '</strong> / km</span>';
        } elseif ($typeVal === '3' || strtolower($typeVal) === 'food') {
            $fixFormatted = $row['fix_amount'] !== null ? number_format((float)$row['fix_amount'], 2) : '0.00';
            $amountDetails = '<span class="text-nowrap small">Fix: <strong>₹' . $fixFormatted . '</strong></span>';
        }

        // Is Image Required badge
        $isImgReq = !empty($row['is_image_required']);
        $imgReqBadge = $isImgReq
            ? '<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Required</span>'
            : '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1">Optional</span>';

        $rowItem = [
            $srNo,
            htmlspecialchars($row['expense_category_name'] ?? '-'),
            htmlspecialchars($row['name'] ?? ''),
            $salesExecHtml,
            $typeBadge,
            $amountDetails,
            $imgReqBadge,
            dt_status_switch($row['id'], $row['status'], $tbl),
            dt_action_dropdown($row['id'], $tbl, [
                'can_edit'   => $canEdit,
                'can_delete' => $canDelete,
                'edit_class' => 'expense_sub_category_edit'
            ])
        ];

        return $rowItem;
    }
]);
