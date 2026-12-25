<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

// Custom action: Fetch all active categories
if (isset($_GET['action']) && $_GET['action'] === 'get_categories') {
    header('Content-Type: application/json');
    $cats = db_rows("SELECT id, name FROM category WHERE status = 1 ORDER BY name ASC");
    echo json_encode(['status' => true, 'message' => 'Categories retrieved.', 'data' => $cats ?: []]);
    exit;
}

$masterConfig = [
    'tbl'          => 'sub_category',
    'pageNm'       => 'Sub Category',
    'moduleKey'    => 'sub-category',
    'hasCompany'   => false,
    'fields'       => [
        'category_id' => 'int'
    ],
    'uniqueFields' => ['category_id', 'name'],
    'hasImage'     => true,
    'uploadFolder' => 'subcategory',
    'beforeSave'   => function(&$dataValues, $id) {
        if (empty($dataValues['category_id']) || (int)$dataValues['category_id'] <= 0) {
            echo json_encode(['status' => false, 'message' => 'Please select a category.']);
            return false;
        }
        return true;
    },
    'onEditData'   => function(&$editResult, $id) {
        $cats = db_rows("SELECT id, name FROM category WHERE status = 1 ORDER BY name ASC");
        return ['categories' => $cats ?: []];
    }
];

require_once BASE_PATH . '/component/master-store.php';
