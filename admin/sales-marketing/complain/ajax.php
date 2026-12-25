<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

$tbl = 'complain';

$canEdit   = hasPermission('complain', 'updates');
$canDelete = hasPermission('complain', 'deletes');

$searchColumns = [
    'cmp.complain_no',
    'soi.name',
    'cc.name',
    'csc.name',
    'ct.name',
    'c.firm_name',
    'c.person_name',
    'cmp.contact_person',
    'ci.name',
    'z.name',
    'u_created.name',
    'u_assigned.name',
    'cmp.complain_date'
];

$columns = [
    0 => null,
    1 => 'cmp.complain_no',
    2 => 'cmp.complain_date',
    3 => 'soi.name',
    4 => 'cc.name',
    5 => 'c.firm_name',
    6 => 'cmp.contact_person',
    7 => 'ci.name',
    8 => 'u_assigned.name',
    9 => 'cmp.status',
    10 => null
];

$joins = "LEFT JOIN source_of_inquiry soi ON soi.id = cmp.source_of_complain_id
          LEFT JOIN complain_category cc ON cc.id = cmp.complain_category_id
          LEFT JOIN complain_sub_category csc ON csc.id = cmp.complain_sub_category_id
          LEFT JOIN customer_type ct ON ct.id = cmp.customer_type_id
          LEFT JOIN customer c ON c.id = cmp.customer_id
          LEFT JOIN city ci ON ci.id = cmp.city_id
          LEFT JOIN zone z ON z.id = cmp.zone_id
          LEFT JOIN users u_created ON u_created.id = cmp.complain_created_by
          LEFT JOIN users u_assigned ON u_assigned.id = cmp.complain_assigned_to";

$select = "cmp.*, 
           soi.name AS source_name,
           cc.name AS category_name,
           csc.name AS sub_category_name,
           ct.name AS customer_type_name,
           c.firm_name AS company_name,
           c.person_name AS customer_person_name,
           ci.name AS city_name,
           z.name AS zone_name,
           u_created.name AS created_by_name,
           u_assigned.name AS assigned_to_name";

handle_datatable([
    'table'                => "$tbl cmp",
    'joins'                => $joins,
    'select'               => $select,
    'search_columns'       => $searchColumns,
    'order_columns'        => $columns,
    'default_order_column' => 'cmp.id',
    'default_order_dir'    => 'DESC',
    'row_callback'         => function ($row, $srNo) use ($tbl, $canEdit, $canDelete) {
        $encId = encrypt_id($row['id']);
        
        $customerDisplay = !empty($row['company_name']) ? $row['company_name'] : ($row['customer_person_name'] ?? '-');
        $contactPerson = !empty($row['contact_person']) ? $row['contact_person'] : '-';
        $complainDate = !empty($row['complain_date']) ? date('d-m-Y', strtotime($row['complain_date'])) : '-';
        $complainNo = !empty($row['complain_no']) ? $row['complain_no'] : '-';

        return [
            $srNo,
            '<span class="fw-semibold text-primary">' . htmlspecialchars($complainNo) . '</span>',
            htmlspecialchars($complainDate),
            htmlspecialchars($row['source_name'] ?? '-'),
            htmlspecialchars($row['category_name'] ?? '-'),
            htmlspecialchars($customerDisplay),
            htmlspecialchars($contactPerson),
            htmlspecialchars($row['city_name'] ?? '-'),
            htmlspecialchars($row['assigned_to_name'] ?? '-'),
            dt_status_switch($encId, $row['status'], $tbl, true),
            dt_action_dropdown($encId, $tbl, [
                'can_edit'     => $canEdit,
                'can_delete'   => $canDelete,
                'edit_url'     => SITE_URL . 'complain/edit/' . $encId,
                'use_redirect' => true
            ])
        ];
    }
]);
