<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

$tbl = 'channel_partner_customer';

checkPermissionOrDeny('channel-partner-customer', 'views');

$canEdit   = hasPermission('channel-partner-customer', 'updates');
$canDelete = hasPermission('channel-partner-customer', 'deletes');

$searchColumns = [
    'cp.firm_name',
    'cp.person_name',
    'cpc.customer_name',
    'cpc.person_name',
    'cpc.mobile_no',
    'cpc.email',
    'cpc.gst_no',
    'ci.name',
    'st.name'
];

$columns = [
    0  => null,
    1  => 'cp.firm_name',
    2  => 'cpc.customer_name',
    3  => 'cpc.person_name',
    4  => 'cpc.mobile_no',
    5  => 'cpc.email',
    6  => 'cpc.gst_no',
    7  => 'ci.name',
    8  => 'st.name',
    9  => 'cpc.status',
    10 => null
];

$joins = "LEFT JOIN customer cp ON cp.id = cpc.channel_partner_id
          LEFT JOIN country co ON co.id = cpc.country_id
          LEFT JOIN state st ON st.id = cpc.state_id
          LEFT JOIN city ci ON ci.id = cpc.city_id";

$select = "cpc.*, 
           cp.firm_name AS cp_firm_name, 
           cp.person_name AS cp_person_name,
           ci.name AS city_name, 
           st.name AS state_name";

handle_datatable([
    'table'                => "$tbl cpc",
    'joins'                => $joins,
    'select'               => $select,
    'search_columns'       => $searchColumns,
    'order_columns'        => $columns,
    'default_order_column' => 'cpc.id',
    'default_order_dir'    => 'DESC',
    'row_callback'         => function ($row, $srNo) use ($tbl, $canEdit, $canDelete) {
        $encId = encrypt_id($row['id']);

        $cpDisplay = htmlspecialchars($row['cp_firm_name'] ?? '');
        if (!empty($row['cp_person_name'])) {
            $cpDisplay = $cpDisplay ? ($cpDisplay . ' (' . htmlspecialchars($row['cp_person_name']) . ')') : htmlspecialchars($row['cp_person_name']);
        }
        if (empty($cpDisplay)) {
            $cpDisplay = '-';
        }

        return [
            $srNo,
            $cpDisplay,
            htmlspecialchars($row['customer_name'] ?? '-'),
            htmlspecialchars($row['person_name'] ?? '-'),
            htmlspecialchars($row['mobile_no'] ?? '-'),
            htmlspecialchars($row['email'] ?? '-'),
            htmlspecialchars($row['gst_no'] ?? '-'),
            htmlspecialchars($row['city_name'] ?? '-'),
            htmlspecialchars($row['state_name'] ?? '-'),
            dt_status_switch($encId, $row['status'], $tbl, true),
            dt_action_dropdown($encId, $tbl, [
                'can_edit'     => $canEdit,
                'can_delete'   => $canDelete,
                'is_encrypted' => true,
                'edit_url'     => SITE_URL . 'channel-partner-customer/edit/' . $encId
            ])
        ];
    }
]);
