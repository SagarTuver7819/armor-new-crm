<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

$tbl = 'banner';
$moduleKey = 'banner';

$canEdit   = hasPermission($moduleKey, 'updates');
$canDelete = hasPermission($moduleKey, 'deletes');

// Pre-fetch lookups for states and cities
$stateRows = db_rows("SELECT id, name FROM state");
$stateMap  = [];
if (!empty($stateRows)) {
    foreach ($stateRows as $st) {
        $stateMap[(string)$st['id']] = $st['name'];
    }
}

$cityRows = db_rows("SELECT id, name FROM city");
$cityMap  = [];
if (!empty($cityRows)) {
    foreach ($cityRows as $ct) {
        $cityMap[(string)$ct['id']] = $ct['name'];
    }
}

$columns = [
    0 => null,
    1 => 'image',
    2 => null,
    3 => null,
    4 => 'status',
    5 => null
];

handle_datatable([
    'table'                => $tbl,
    'order_columns'        => $columns,
    'default_order_column' => 'order_by',
    'default_order_dir'    => 'ASC',
    'row_callback'         => function ($row, $srNo) use ($tbl, $canEdit, $canDelete, $stateMap, $cityMap) {
        $encId = encrypt_id($row['id']);

        // Resolve States from 'class' field
        $stateNames = [];
        if (!empty($row['class'])) {
            $sIds = explode(',', (string)$row['class']);
            foreach ($sIds as $sid) {
                $sid = trim($sid);
                if (isset($stateMap[$sid])) {
                    $stateNames[] = $stateMap[$sid];
                }
            }
        }
        $stateDisplay = !empty($stateNames) ? implode(', ', $stateNames) : '-';

        // Resolve Cities from 'area' field
        $cityNames = [];
        if (!empty($row['area'])) {
            $cIds = explode(',', (string)$row['area']);
            foreach ($cIds as $cid) {
                $cid = trim($cid);
                if (isset($cityMap[$cid])) {
                    $cityNames[] = $cityMap[$cid];
                }
            }
        }
        $cityDisplay = !empty($cityNames) ? implode(', ', $cityNames) : '-';

        // Image HTML
        $imageHtml = '-';
        if (!empty($row['image']) && file_exists(BASE_PATH . '/uploads/banner/' . $row['image'])) {
            $imgUrl = SITE_URL . 'uploads/banner/' . htmlspecialchars($row['image']);
            $imageHtml = '<a href="' . $imgUrl . '" target="_blank" class="d-inline-block">
                            <img src="' . $imgUrl . '" alt="Banner" class="rounded border" style="width: 70px; height: 42px; object-fit: cover;">
                          </a>';
        }

        return [
            'DT_RowId'   => 'row_' . $row['id'],
            'DT_RowData' => ['id' => $row['id']],
            0 => dt_drag_sr_no($srNo),
            1 => $imageHtml,
            2 => htmlspecialchars($stateDisplay),
            3 => htmlspecialchars($cityDisplay),
            4 => dt_status_switch($row['id'], $row['status'], $tbl),
            5 => dt_action_dropdown($row['id'], $tbl, [
                'can_edit'     => $canEdit,
                'can_delete'   => $canDelete,
                'edit_url'     => SITE_URL . 'banner/edit/' . $encId,
                'use_redirect' => true
            ])
        ];
    }
]);
