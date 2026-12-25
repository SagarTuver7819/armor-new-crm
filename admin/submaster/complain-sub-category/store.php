<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

// Custom action: Fetch all active complain categories
if (isset($_GET['action']) && $_GET['action'] === 'get_categories') {
    header('Content-Type: application/json');
    $catSql = "SELECT id, name FROM complain_category WHERE status = 1 ORDER BY name ASC";
    $cats = db_rows($catSql);
    echo json_encode(['status' => true, 'data' => $cats ?: []]);
    exit;
}

$masterConfig = [
    'tbl'          => 'complain_sub_category',
    'pageNm'       => 'Complain Sub Category',
    'moduleKey'    => 'complain-sub-category',
    'hasCompany'   => false,
    'fields'       => [
        'complain_category_id' => 'int'
    ],
    'uniqueFields' => ['complain_category_id', 'name'],
    'beforeSave'   => function(&$dataValues, $id) {
        if (empty($dataValues['complain_category_id']) || (int)$dataValues['complain_category_id'] <= 0) {
            echo json_encode(['status' => false, 'message' => 'Please select complain/request category.']);
            return false;
        }
        return true;
    }
];

require_once BASE_PATH . '/component/master-store.php';
