<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

$tbl = 'terms_condition';
$moduleKey = 'terms-condition';
$canEdit   = hasPermission($moduleKey, 'updates');
$canDelete = hasPermission($moduleKey, 'deletes');
$searchColumns = ['tc.name', 'tc.terms_condition'];
$columns = [
    0 => null,
    1 => 'tc.name',
    2 => 'tc.terms_condition',
    3 => 'tc.status',
    4 => null
];

handle_datatable([
    'table'                => "$tbl tc",
    'joins'                => "",
    'select'               => "tc.*",
    'base_conditions'      => [],
    'search_columns'       => $searchColumns,
    'order_columns'        => $columns,
    'default_order_column' => 'tc.id',
    'default_order_dir'    => 'DESC',
    'row_callback'         => function ($row, $srNo) use ($tbl, $canEdit, $canDelete) {
        $rowItem = [$srNo];
        $rowItem[] = htmlspecialchars($row['name'] ?? '');
        $rowItem[] = dt_status_switch($row['id'], $row['status'], $tbl);
        $rowItem[] = dt_action_dropdown($row['id'], $tbl, [
            'can_edit'   => $canEdit,
            'can_delete' => $canDelete,
            'edit_class' => 'terms_condition_edit'
        ]);

        return $rowItem;
    }
]);
