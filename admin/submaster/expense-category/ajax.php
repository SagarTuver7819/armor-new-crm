<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

$tbl = 'expense_category';
$moduleKey = 'expense-category';
$canEdit   = hasPermission($moduleKey, 'updates');
$canDelete = hasPermission($moduleKey, 'deletes');

$searchColumns = ['name'];
$columns = [
    0 => null,
    1 => 'name',
    2 => 'image',
    3 => 'status',
    4 => null
];

handle_datatable([
    'table'                => $tbl,
    'search_columns'       => $searchColumns,
    'order_columns'        => $columns,
    'default_order_column' => 'id',
    'default_order_dir'    => 'DESC',
    'row_callback'         => function ($row, $srNo) use ($tbl, $canEdit, $canDelete) {
        $imageHtml = '-';
        if (!empty($row['image'])) {
            $imgPath = SITE_URL . 'uploads/expense_category/' . htmlspecialchars($row['image']);
            $imageHtml = '<a href="' . $imgPath . '" target="_blank">
                <img src="' . $imgPath . '" alt="' . htmlspecialchars($row['name']) . '" class="table-img-thumb">
            </a>';
        } else {
            $imageHtml = '<span class="avatar avatar-sm rounded bg-light text-muted table-img-placeholder">
                <i data-lucide="image" class="fs-18"></i>
            </span>';
        }

        $rowItem = [$srNo];
        $rowItem[] = htmlspecialchars($row['name'] ?? '');
        $rowItem[] = $imageHtml;
        $rowItem[] = dt_status_switch($row['id'], $row['status'], $tbl);
        $rowItem[] = dt_action_dropdown($row['id'], $tbl, [
            'can_edit'   => $canEdit,
            'can_delete' => $canDelete,
            'edit_class' => 'expense_category_edit'
        ]);

        return $rowItem;
    }
]);
