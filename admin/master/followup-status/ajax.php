<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

$tbl = 'followup_status';
$moduleKey = 'followup-status';
$canEdit   = hasPermission($moduleKey, 'updates');
$canDelete = hasPermission($moduleKey, 'deletes');

$searchColumns = ['name', 'color'];
$columns = [
    0 => null,
    1 => 'name',
    2 => 'color',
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
        $colorVal = !empty($row['color']) ? htmlspecialchars($row['color']) : '#6c757d';

        $colorBadge = '<div class="d-inline-flex align-items-center gap-2">
                        <span class="followup-color-dot rounded-circle border shadow-sm" data-color="' . $colorVal . '"></span>
                        <code class="text-uppercase fs-12 fw-semibold">' . $colorVal . '</code>
                       </div>';

        $rowItem = [$srNo];
        $rowItem[] = htmlspecialchars($row['name'] ?? '');
        $rowItem[] = $colorBadge;
        $rowItem[] = dt_status_switch($row['id'], $row['status'], $tbl);
        $rowItem[] = dt_action_dropdown($row['id'], $tbl, [
            'can_edit'   => $canEdit,
            'can_delete' => $canDelete,
            'edit_class' => 'followupstatus_edit'
        ]);

        return $rowItem;
    }
]);
