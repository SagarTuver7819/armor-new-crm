<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

$tbl = 'leave_request';
$moduleKey = 'leave-request';

$canEdit   = hasPermission($moduleKey, 'updates');
$canDelete = hasPermission($moduleKey, 'deletes');

$columns = [
    0 => null,
    1 => 'u.name',
    2 => 'lt.name',
    3 => 'lr.leave_category',
    4 => 'lr.from_date',
    5 => 'lr.to_date',
    6 => 'lr.image',
    7 => 'lr.status',
    8 => null
];

handle_datatable([
    'table'                => 'leave_request lr',
    'select'               => 'lr.*, u.name AS sales_person_name, lt.name AS leave_type_name',
    'joins'                => 'LEFT JOIN users u ON u.id = lr.sales_person_id LEFT JOIN leave_type lt ON lt.id = lr.leave_type_id',
    'search_columns'       => [
        'u.name',
        'lt.name',
        'lr.leave_category',
        'lr.leave_details',
        'lr.from_date',
        'lr.to_date'
    ],
    'order_columns'        => $columns,
    'default_order_column' => 'lr.id',
    'default_order_dir'    => 'DESC',
    'row_callback'         => function ($row, $srNo) use ($tbl, $canEdit, $canDelete) {
        $encId = encrypt_id($row['id']);

        // From Date & Time
        $fromDateTime = !empty($row['from_date']) ? date('d-m-Y', strtotime($row['from_date'])) : '-';
        if (!empty($row['from_time'])) {
            $fromDateTime .= ' ' . date('h:i A', strtotime($row['from_time']));
        }

        // To Date & Time
        $toDateTime = !empty($row['to_date']) ? date('d-m-Y', strtotime($row['to_date'])) : '-';
        if (!empty($row['to_time'])) {
            $toDateTime .= ' ' . date('h:i A', strtotime($row['to_time']));
        }

        // Image HTML
        $imageHtml = '-';
        if (!empty($row['image']) && file_exists(BASE_PATH . '/uploads/leave_request/' . $row['image'])) {
            $imgUrl = SITE_URL . 'uploads/leave_request/' . htmlspecialchars($row['image']);
            $imageHtml = '<a href="' . $imgUrl . '" target="_blank" class="d-inline-block">
                            <img src="' . $imgUrl . '" alt="Leave Attachment" class="rounded border" style="width: 50px; height: 50px; object-fit: cover;">
                          </a>';
        }

        $categoryMap = [
            '1' => 'Full Day',
            '2' => 'First Half',
            '3' => 'Second Half',
            'Full Day' => 'Full Day',
            'First Half' => 'First Half',
            'Second Half' => 'Second Half'
        ];
        $categoryLabel = $categoryMap[$row['leave_category']] ?? $row['leave_category'];
        $leaveCategoryBadge = !empty($categoryLabel) 
            ? '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1">' . htmlspecialchars($categoryLabel) . '</span>' 
            : '-';

        return [
            'DT_RowId'   => 'row_' . $row['id'],
            'DT_RowData' => ['id' => $row['id']],
            0 => $srNo,
            1 => htmlspecialchars($row['sales_person_name'] ?? '-'),
            2 => htmlspecialchars($row['leave_type_name'] ?? '-'),
            3 => $leaveCategoryBadge,
            4 => $fromDateTime,
            5 => $toDateTime,
            6 => $imageHtml,
            7 => dt_status_switch($row['id'], $row['status'], $tbl),
            8 => dt_action_dropdown($row['id'], $tbl, [
                'can_edit'     => $canEdit,
                'can_delete'   => $canDelete,
                'edit_url'     => SITE_URL . 'leave-request/edit/' . $encId,
                'use_redirect' => true
            ])
        ];
    }
]);
