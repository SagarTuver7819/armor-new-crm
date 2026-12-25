<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

// Custom action: Fetch all active transport_by options
if (isset($_GET['action']) && $_GET['action'] === 'get_transport_by') {
    header('Content-Type: application/json');
    $tbSql = "SELECT id, name FROM transport_by WHERE status = 1 ORDER BY name ASC";
    $list = db_rows($tbSql);
    echo json_encode(['status' => true, 'data' => $list ?: []]);
    exit;
}

$masterConfig = [
    'tbl'          => 'transporter_detail',
    'pageNm'       => 'Transporter Detail',
    'moduleKey'    => 'transporter-detail',
    'hasCompany'   => false,
    'fields'       => [
        'transport_by_id' => 'int'
    ],
    'uniqueFields' => ['transport_by_id', 'name'],
    'beforeSave'   => function(&$dataValues, $id) {
        if (empty($dataValues['transport_by_id']) || (int)$dataValues['transport_by_id'] <= 0) {
            echo json_encode(['status' => false, 'message' => 'Please select transport by.']);
            return false;
        }
        return true;
    }
];

require_once BASE_PATH . '/component/master-store.php';
