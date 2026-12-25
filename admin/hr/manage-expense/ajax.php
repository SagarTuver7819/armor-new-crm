<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

$tbl = 'manage_expense';
$moduleKey = 'manage-expense';

$canEdit   = hasPermission($moduleKey, 'updates');
$canDelete = hasPermission($moduleKey, 'deletes');

$columns = [
    0 => null,
    1 => 'u.name',
    2 => 'me.expense_type',
    3 => 'ec.name',
    4 => 'esc.name',
    5 => 'me.amount',
    6 => 'me.image',
    7 => 'me.remark',
    8 => 'me.status',
    9 => null
];

handle_datatable([
    'table'                => 'manage_expense me',
    'select'               => 'me.*, u.name AS sales_person_name, ec.name AS expense_category_name, esc.name AS expense_sub_category_name',
    'joins'                => 'LEFT JOIN users u ON u.id = me.sales_person_id 
                               LEFT JOIN expense_category ec ON ec.id = me.expense_category_id 
                               LEFT JOIN expense_sub_category esc ON esc.id = me.expense_sub_category_id',
    'search_columns'       => [
        'u.name',
        'me.expense_type',
        'me.advance_type',
        'ec.name',
        'esc.name',
        'me.amount',
        'me.remark'
    ],
    'order_columns'        => $columns,
    'default_order_column' => 'me.id',
    'default_order_dir'    => 'DESC',
    'row_callback'         => function ($row, $srNo) use ($tbl, $canEdit, $canDelete) {
        $encId = encrypt_id($row['id']);

        // Expense Type Badge & Details
        $expType = $row['expense_type'] ?? 'Regular';
        $typeBadge = ($expType === 'Advance') 
            ? '<span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1">Advance</span>' 
            : '<span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1">Regular</span>';

        if ($expType === 'Advance' && !empty($row['advance_type'])) {
            $advMap = function_exists('getAdvanceExpenseTypes') ? getAdvanceExpenseTypes() : [];
            $advLabel = $advMap[$row['advance_type']] ?? $row['advance_type'];
            $typeBadge .= '<small class="d-block text-muted mt-1">' . htmlspecialchars($advLabel) . '</small>';
        }

        // Amount formatted with currency symbol
        $amountFormatted = '₹ ' . number_format((float)($row['amount'] ?? 0), 2);

        // Image preview modal / direct link
        $imageHtml = '-';
        if (!empty($row['image']) && file_exists(BASE_PATH . '/uploads/expense/' . $row['image'])) {
            $imgUrl = SITE_URL . 'uploads/expense/' . htmlspecialchars($row['image']);
            $imageHtml = '<a href="' . $imgUrl . '" target="_blank" class="d-inline-block">
                            <img src="' . $imgUrl . '" alt="Expense Bill" class="rounded border" style="width: 50px; height: 50px; object-fit: cover;">
                          </a>';
        }

        // Truncate long remark
        $remarkText = !empty($row['remark']) ? htmlspecialchars($row['remark']) : '-';
        if (mb_strlen($remarkText) > 40) {
            $remarkText = '<span title="' . $remarkText . '">' . mb_substr($remarkText, 0, 40) . '...</span>';
        }

        return [
            'DT_RowId'   => 'row_' . $row['id'],
            'DT_RowData' => ['id' => $row['id']],
            0 => $srNo,
            1 => htmlspecialchars($row['sales_person_name'] ?? '-'),
            2 => $typeBadge,
            3 => htmlspecialchars($row['expense_category_name'] ?? '-'),
            4 => htmlspecialchars($row['expense_sub_category_name'] ?? '-'),
            5 => '<span class="fw-semibold text-dark">' . $amountFormatted . '</span>',
            6 => $imageHtml,
            7 => $remarkText,
            8 => dt_status_switch($row['id'], $row['status'], $tbl),
            9 => dt_action_dropdown($row['id'], $tbl, [
                'can_edit'     => $canEdit,
                'can_delete'   => $canDelete,
                'edit_url'     => SITE_URL . 'manage-expense/edit/' . $encId,
                'use_redirect' => true
            ])
        ];
    }
]);
