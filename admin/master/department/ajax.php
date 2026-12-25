<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

$tbl = 'department';
$canEdit   = hasPermission('department', 'updates');
$canDelete = hasPermission('department', 'deletes');

$searchColumns = ['d.name', 'd.code'];
$columns = [
    0 => null,
    1 => 'd.name',
    2 => 'd.code',
    3 => 'd.status',
    4 => null
];

handle_datatable([
    'table'                => "$tbl d",
    'search_columns'       => $searchColumns,
    'order_columns'        => $columns,
    'default_order_column' => 'd.id',
    'default_order_dir'    => 'DESC',
    'row_callback'         => function ($row, $srNo) use ($tbl, $canEdit, $canDelete) {
        $rowItem = [$srNo];
        $rowItem[] = htmlspecialchars($row['name'] ?? '');
        $rowItem[] = htmlspecialchars($row['code'] ?? '');
        $rowItem[] = dt_status_switch($row['id'], $row['status'], $tbl);
        $rowItem[] = dt_action_dropdown($row['id'], $tbl, [
            'can_edit'   => $canEdit,
            'can_delete' => $canDelete,
            'edit_class' => 'department_edit'
        ]);

        return $rowItem;
    }
]);
