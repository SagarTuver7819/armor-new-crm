<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../conn/db.php';
require_once __DIR__ . '/../../conn/dbqry.php';
require_once __DIR__ . '/../../conn/helper.php';
require_once __DIR__ . '/../../component/datatable_ajax.php';

$tbl = 'customer';

checkPermissionOrDeny('channel-partner', 'views');

$canEdit   = hasPermission('customer', 'updates');
$canDelete = hasPermission('customer', 'deletes');

$searchColumns = ['ct.name', 'c.firm_name', 'c.person_name', 'u.name', 'c.mobile_no', 'c.email', 'ci.name', 'z.name', 'c.client_code'];
$columns = [
    0  => null,
    1  => 'ct.name',
    2  => 'c.firm_name',
    3  => 'c.person_name',
    4  => 'u.name',
    5  => 'c.mobile_no',
    6  => 'ci.name',
    7  => 'z.name',
    8  => 'c.client_code',
    9  => 'c.status',
    10 => null
];

$joins = "LEFT JOIN customer_type ct ON ct.id = c.customer_type_id
          LEFT JOIN users u ON u.id = c.sales_officer_id
          LEFT JOIN (SELECT customer_id, MIN(id) AS system_user_id FROM users WHERE customer_id IS NOT NULL AND customer_id > 0 GROUP BY customer_id) cu ON cu.customer_id = c.id
          LEFT JOIN city ci ON ci.id = c.city_id
          LEFT JOIN zone z ON z.id = c.zone_id";

$select = "c.*, ct.name AS customer_type_name, u.name AS sales_officer_name, cu.system_user_id, ci.name AS city_name, z.name AS zone_name";

handle_datatable([
    'table'                => "$tbl c",
    'joins'                => $joins,
    'select'               => $select,
    'base_conditions'      => ['c.is_channel_partner = 1'],
    'search_columns'       => $searchColumns,
    'order_columns'        => $columns,
    'default_order_column' => 'c.id',
    'default_order_dir'    => 'DESC',
    'row_callback'         => function ($row, $srNo) use ($tbl, $canEdit, $canDelete) {
        $encId = encrypt_id($row['id']);

        $canAddUser = hasPermission('team-person', 'adds') || hasPermission('customer', 'adds');
        $canChangeUserPassword = hasPermission('team-person', 'updates') || hasPermission('customer', 'updates');
        $extraItems = '';

        if ($canAddUser && empty($row['system_user_id'])) {
            $custNameEsc = htmlspecialchars($row['person_name'] ?: ($row['firm_name'] ?? 'Channel Partner'), ENT_QUOTES);
            $extraItems .= '<li>
                <a class="dropdown-item text-info fw-semibold btn-add-system-user" href="javascript:void(0);" data-id="' . $encId . '" data-name="' . $custNameEsc . '" data-is-channel-partner="1">
                   <i data-lucide="user-plus" class="fs-14"></i> Add System User
                </a>
            </li>';
        } elseif ($canChangeUserPassword && !empty($row['system_user_id'])) {
            $extraItems .= '<li>
                <a class="dropdown-item text-warning fw-semibold btn-change-system-user-password" href="javascript:void(0);" data-id="' . $encId . '">
                   <i data-lucide="key-round" class="fs-14"></i> Change Password
                </a>
            </li>';
        }

        return [
            $srNo,
            htmlspecialchars($row['customer_type_name'] ?? '-'),
            htmlspecialchars($row['firm_name'] ?? '-'),
            htmlspecialchars($row['person_name'] ?? '-'),
            htmlspecialchars($row['sales_officer_name'] ?? '-'),
            htmlspecialchars($row['mobile_no'] ?? '-'),
            htmlspecialchars($row['city_name'] ?? '-'),
            htmlspecialchars($row['zone_name'] ?? '-'),
            htmlspecialchars($row['client_code'] ?? '-'),
            dt_status_switch($encId, $row['status'], $tbl, true),
            dt_action_dropdown($encId, $tbl, [
                'can_edit'     => $canEdit,
                'can_delete'   => $canDelete,
                'is_encrypted' => true,
                'edit_url'     => SITE_URL . 'customer/edit/' . $encId,
                'extra_items'  => $extraItems
            ])
        ];
    }
]);
