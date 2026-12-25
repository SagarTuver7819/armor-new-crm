<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

$tbl = 'document_list';
$moduleKey = 'document-list';

$canEdit   = hasPermission($moduleKey, 'updates');
$canDelete = hasPermission($moduleKey, 'deletes');

// Pre-fetch lookups for customer types and sales types (designations)
$custTypeRows = db_rows("SELECT id, name FROM customer_type");
$custTypeMap = [];
if (!empty($custTypeRows)) {
    foreach ($custTypeRows as $ct) {
        $custTypeMap[(string)$ct['id']] = $ct['name'];
    }
}

$salesTypeRows = db_rows("SELECT id, name FROM designation");
$salesTypeMap = [];
if (!empty($salesTypeRows)) {
    foreach ($salesTypeRows as $des) {
        $salesTypeMap[(string)$des['id']] = $des['name'];
    }
}

$searchColumns = [
    's.name',
    'dt.name',
    'dl.document_name'
];

$columns = [
    0 => null,
    1 => 's.name',
    2 => 'dt.name',
    3 => null,
    4 => null,
    5 => 'dl.document_name',
    6 => null,
    7 => 'dl.status',
    8 => null
];

$joins = "LEFT JOIN state s ON s.id = dl.state_id
          LEFT JOIN document_type dt ON dt.id = dl.document_type_id";

$select = "dl.*, 
           s.name AS state_name,
           dt.name AS document_type_name";

handle_datatable([
    'table'                => "$tbl dl",
    'joins'                => $joins,
    'select'               => $select,
    'search_columns'       => $searchColumns,
    'order_columns'        => $columns,
    'default_order_column' => 'dl.id',
    'default_order_dir'    => 'DESC',
    'row_callback'         => function ($row, $srNo) use ($tbl, $canEdit, $canDelete, $custTypeMap, $salesTypeMap) {
        $encId = encrypt_id($row['id']);

        // Resolve multiple customer types
        $custNames = [];
        if (!empty($row['customer_type_id'])) {
            $cIds = explode(',', (string)$row['customer_type_id']);
            foreach ($cIds as $cid) {
                $cid = trim($cid);
                if (isset($custTypeMap[$cid])) {
                    $custNames[] = $custTypeMap[$cid];
                }
            }
        }
        $customerTypeDisplay = !empty($custNames) ? implode(', ', $custNames) : '-';

        // Resolve multiple sales types
        $salesNames = [];
        if (!empty($row['sales_type_id'])) {
            $sIds = explode(',', (string)$row['sales_type_id']);
            foreach ($sIds as $sid) {
                $sid = trim($sid);
                if (isset($salesTypeMap[$sid])) {
                    $salesNames[] = $salesTypeMap[$sid];
                }
            }
        }
        $salesTypeDisplay = !empty($salesNames) ? implode(', ', $salesNames) : '-';

        $imageHtml = '-';
        if (!empty($row['image']) && file_exists(BASE_PATH . '/uploads/document_list/' . $row['image'])) {
            $imgUrl = SITE_URL . 'uploads/document_list/' . htmlspecialchars($row['image']);
            $isPdf = pathinfo($row['image'], PATHINFO_EXTENSION) === 'pdf';
            if ($isPdf) {
                $imageHtml = '<a href="' . $imgUrl . '" target="_blank" class="badge bg-danger-subtle text-danger p-2 text-decoration-none">
                                <i data-lucide="file-text" style="width: 14px; height: 14px;" class="me-1"></i>PDF
                              </a>';
            } else {
                $imageHtml = '<a href="' . $imgUrl . '" target="_blank" class="d-inline-block">
                                <img src="' . $imgUrl . '" alt="Document" class="rounded border" style="width: 42px; height: 42px; object-fit: cover;">
                              </a>';
            }
        }

        return [
            $srNo,
            htmlspecialchars($row['state_name'] ?? '-'),
            htmlspecialchars($row['document_type_name'] ?? '-'),
            htmlspecialchars($customerTypeDisplay),
            htmlspecialchars($salesTypeDisplay),
            htmlspecialchars($row['document_name'] ?? '-'),
            $imageHtml,
            dt_status_switch($encId, $row['status'], $tbl, true),
            dt_action_dropdown($row['id'], $tbl, [
                'can_edit'     => $canEdit,
                'can_delete'   => $canDelete,
                'edit_url'     => SITE_URL . 'document-list/edit/' . $encId,
                'use_redirect' => true
            ])
        ];
    }
]);
