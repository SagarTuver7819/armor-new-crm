<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

$tbl = 'category';
$canEdit   = hasPermission('category', 'updates');
$canDelete = hasPermission('category', 'deletes');
$isAdmin = isAdmin();

$columns = [
    0 => null,
    1 => 'cat.name',
    2 => 'cat.image',
    3 => 'cat.status',
    4 => null
];

handle_datatable([
    'table'                => "$tbl cat",
    'search_columns'       => ['cat.name'],
    'order_columns'        => $columns,
    'default_order_column' => 'cat.id',
    'default_order_dir'    => 'DESC',
    'row_callback'         => function ($row, $srNo) use ($tbl, $canEdit, $canDelete) {
        // Image display
        if (!empty($row['image'])) {
            $imgPath = SITE_URL . 'uploads/category/' . htmlspecialchars($row['image']);
            $imageHtml = '<a href="' . $imgPath . '" target="_blank">
                <img src="' . $imgPath . '" alt="' . htmlspecialchars($row['name']) . '" class="table-img-thumb">
            </a>';
        } else {
            $imageHtml = '<span class="avatar avatar-sm rounded bg-light text-muted table-img-placeholder">
                <i data-lucide="image" class="fs-18"></i>
            </span>';
        }

        $rowItem = [
            $srNo,
            htmlspecialchars($row['name'] ?? ''),
            $imageHtml,
            dt_status_switch($row['id'], $row['status'], $tbl),
            dt_action_dropdown($row['id'], $tbl, [
                'can_edit'   => $canEdit,
                'can_delete' => $canDelete,
                'edit_class' => 'category_edit'
            ])
        ];

        return $rowItem;
    }
]);
