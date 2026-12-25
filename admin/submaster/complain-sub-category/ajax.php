<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

$tbl = 'complain_sub_category';
$moduleKey = 'complain-sub-category';
$canEdit   = hasPermission($moduleKey, 'updates');
$canDelete = hasPermission($moduleKey, 'deletes');

$searchColumns = ['csc.name', 'cc.name'];
$columns = [
    0 => null,
    1 => 'cc.name',
    2 => 'csc.name',
    3 => 'csc.status',
    4 => null
];

handle_datatable([
    'table'                => "$tbl csc",
    'joins'                => "LEFT JOIN complain_category cc ON cc.id = csc.complain_category_id",
    'select'               => "csc.*, cc.name AS complain_category_name",
    'search_columns'       => $searchColumns,
    'order_columns'        => $columns,
    'default_order_column' => 'csc.id',
    'default_order_dir'    => 'DESC',
    'row_callback'         => function ($row, $srNo) use ($tbl, $canEdit, $canDelete) {
        $rowItem = [$srNo];
        $rowItem[] = htmlspecialchars($row['complain_category_name'] ?? '-');
        $rowItem[] = htmlspecialchars($row['name'] ?? '');
        $rowItem[] = dt_status_switch($row['id'], $row['status'], $tbl);
        $rowItem[] = dt_action_dropdown($row['id'], $tbl, [
            'can_edit'   => $canEdit,
            'can_delete' => $canDelete,
            'edit_class' => 'complain_sub_category_edit'
        ]);

        return $rowItem;
    }
]);
