<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

$tbl = 'tax';
$canEdit   = hasPermission('tax', 'updates');
$canDelete = hasPermission('tax', 'deletes');

$searchColumns = ['name', 'value'];
$columns = [
    0 => null,
    1 => 'name',
    2 => 'value',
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
        $rowItem = [$srNo];
        $rowItem[] = htmlspecialchars($row['name'] ?? '');
        $rowItem[] = htmlspecialchars($row['value'] ?? '') . '%';
        $rowItem[] = dt_status_switch($row['id'], $row['status'], $tbl);
        $rowItem[] = dt_action_dropdown($row['id'], $tbl, [
            'can_edit'   => $canEdit,
            'can_delete' => $canDelete,
            'edit_class' => 'tax_edit'
        ]);

        return $rowItem;
    }
]);
