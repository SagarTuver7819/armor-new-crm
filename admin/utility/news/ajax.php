<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

$tbl = 'news';
$moduleKey = 'news';

$canEdit   = hasPermission($moduleKey, 'updates');
$canDelete = hasPermission($moduleKey, 'deletes');

$searchColumns = ['name'];
$columns = [
    0 => null,
    1 => 'image',
    2 => 'name',
    3 => 'description',
    4 => 'status',
    5 => null
];

handle_datatable([
    'table'                => $tbl,
    'search_columns'       => $searchColumns,
    'order_columns'        => $columns,
    'default_order_column' => 'order_by',
    'default_order_dir'    => 'ASC',
    'row_callback'         => function ($row, $srNo) use ($tbl, $canEdit, $canDelete) {
        $rowItem = [
            'DT_RowId'   => 'row_' . $row['id'],
            'DT_RowData' => ['id' => $row['id']],
            0            => dt_drag_sr_no($srNo)
        ];

        // Image column
        $imageHtml = '-';
        if (!empty($row['image']) && file_exists(BASE_PATH . '/uploads/news/' . $row['image'])) {
            $imgUrl = SITE_URL . 'uploads/news/' . htmlspecialchars($row['image']);
            $imageHtml = '<a href="' . $imgUrl . '" target="_blank" class="d-inline-block">
                            <img src="' . $imgUrl . '" alt="News Image" class="rounded border" style="width: 50px; height: 50px; object-fit: cover;">
                          </a>';
        }
        $rowItem[] = $imageHtml;

        // Name column
        $rowItem[] = htmlspecialchars($row['name'] ?? '');

        // Description column (strip tags for preview, limit length)
        $descRaw = trim(strip_tags((string)($row['description'] ?? '')));
        if (mb_strlen($descRaw) > 80) {
            $descPreview = htmlspecialchars(mb_substr($descRaw, 0, 80)) . '...';
        } else {
            $descPreview = !empty($descRaw) ? htmlspecialchars($descRaw) : '-';
        }
        $rowItem[] = '<span class="fs-13 text-muted" title="' . htmlspecialchars(strip_tags((string)($row['description'] ?? ''))) . '">' . $descPreview . '</span>';

        // Status switch
        $rowItem[] = dt_status_switch($row['id'], $row['status'], $tbl);

        // Action dropdown
        $rowItem[] = dt_action_dropdown($row['id'], $tbl, [
            'can_edit'   => $canEdit,
            'can_delete' => $canDelete,
            'edit_class' => 'news_edit'
        ]);

        return $rowItem;
    }
]);
