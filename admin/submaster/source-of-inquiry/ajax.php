<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

$tbl = 'source_of_inquiry';
$moduleKey = 'source-of-inquiry';
$canEdit   = hasPermission($moduleKey, 'updates');
$canDelete = hasPermission($moduleKey, 'deletes');
$searchColumns = ['t.name'];
$columns = [
    0 => null,
    1 => 't.name',
    2 => 't.status',
    3 => null
];

handle_datatable([
    'table'                => "$tbl t",
    'joins'                => "",
    'select'               => "t.*",
    'base_conditions'      => [],
    'search_columns'       => $searchColumns,
    'order_columns'        => $columns,
    'default_order_column' => 't.order_by',
    'default_order_dir'    => 'ASC',
    'row_callback'         => function ($row, $srNo) use ($tbl, $canEdit, $canDelete) {
        $rowItem = [
            'DT_RowId'   => 'row_' . $row['id'],
            'DT_RowData' => ['id' => $row['id']],
            0            => dt_drag_sr_no($srNo)
        ];

        $rowItem[] = htmlspecialchars($row['name'] ?? '');
        $rowItem[] = dt_status_switch($row['id'], $row['status'], $tbl);
        $rowItem[] = dt_action_dropdown($row['id'], $tbl, [
            'can_edit'   => $canEdit,
            'can_delete' => $canDelete,
            'edit_class' => 'source_of_inquiry_edit'
        ]);

        return $rowItem;
    }
]);