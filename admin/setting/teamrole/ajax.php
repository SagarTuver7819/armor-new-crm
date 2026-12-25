<?php

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

$tbl = 'roles';
$canEdit   = hasPermission('teamrole', 'updates');
$canDelete = hasPermission('teamrole', 'deletes');

$columns = [
    0 => null,
    1 => 'r.name',
    2 => 'r.status',
    3 => null
];

$select = "r.id, r.name, r.status";

handle_datatable([
    'table'                => "$tbl r",
    'joins'                => '',
    'select'               => $select,
    'base_conditions'      => [],
    'search_columns'       => ['r.name'],
    'order_columns'        => $columns,
    'default_order_column' => 'r.id',
    'default_order_dir'    => 'DESC',
    'row_callback'         => function ($row, $srNo) use ($tbl, $canEdit, $canDelete) {
        $encId = encrypt_id($row['id']);
        $settingItem = !$canEdit ? '' : '<li>
            <a class="dropdown-item text-info" href="' . SITE_URL . 'teamrole/setting/' . $encId . '">
               <i data-lucide="settings" class="fs-14"></i> Setting
            </a>
        </li>';

        return [
            $srNo,
            htmlspecialchars($row['name'] ?? ''),
            dt_status_switch($encId, $row['status'], $tbl, true),
            dt_action_dropdown($encId, $tbl, [
                'can_edit'     => $canEdit,
                'can_delete'   => $canDelete,
                'edit_class'   => 'team_role_edit',
                'is_encrypted' => true,
                'extra_items'  => $settingItem
            ])
        ];
    }
]);
