<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

// Custom action: Update designation order positions
if (isset($_POST['action']) && $_POST['action'] === 'update_position') {
    header('Content-Type: application/json');
    if (!hasPermission('designation', 'updates')) {
        echo json_encode(['status' => false, 'message' => 'Permission denied.']);
        exit;
    }

    $order = isset($_POST['order']) && is_array($_POST['order']) ? $_POST['order'] : [];

    if (empty($order)) {
        echo json_encode(['status' => false, 'message' => 'Invalid request parameters.']);
        exit;
    }

    $position = 1;
    foreach ($order as $id) {
        $recId = (int)$id;
        if ($recId > 0) {
            db_query("UPDATE designation SET order_by = $position, updated_at = NOW() WHERE id = $recId");
            $position++;
        }
    }

    echo json_encode([
        'status'  => true,
        'message' => 'Positions updated successfully.'
    ]);
    exit;
}

$masterConfig = [
    'tbl'       => 'designation',
    'pageNm'    => 'Designation',
    'moduleKey' => 'designation',
    'beforeSave' => function (&$dataValues, $id) {
        if ($id <= 0) {
            $maxOrder = db_row("SELECT MAX(order_by) AS max_order FROM designation");
            $dataValues['order_by'] = ((int)($maxOrder['max_order'] ?? 0)) + 1;
        }
        return true;
    }
];

require_once BASE_PATH . '/component/master-store.php';

