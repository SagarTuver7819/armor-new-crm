<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

// Custom action: Fetch all active expense categories
if (isset($_GET['action']) && $_GET['action'] === 'get_categories') {
    header('Content-Type: application/json');
    $catSql = "SELECT id, name FROM expense_category WHERE status = 1 ORDER BY name ASC";
    $cats = db_rows($catSql);
    echo json_encode(['status' => true, 'data' => $cats ?: []]);
    exit;
}

$masterConfig = [
    'tbl'          => 'expense_sub_category',
    'pageNm'       => 'Expense Sub Category',
    'moduleKey'    => 'expense-sub-category',
    'hasCompany'   => false,
    'hasImage'     => false,
    'fields'       => [
        'expense_category_id' => 'int',
        'type'                => 'string',
        'is_image_required'   => 'int'
    ],
    'uniqueFields' => [],
    'beforeSave'   => function(&$dataValues, $id) {
        if (empty($dataValues['expense_category_id']) || (int)$dataValues['expense_category_id'] <= 0) {
            echo json_encode(['status' => false, 'message' => 'Please select expense category.']);
            exit;
        }

        if (empty($dataValues['type'])) {
            echo json_encode(['status' => false, 'message' => 'Please select type.']);
            exit;
        }

        // Handle multiple sales executive IDs
        $salesExecIds = $_POST['sales_executive_id'] ?? [];
        $selectedExecArray = [];
        if (is_array($salesExecIds)) {
            $filtered = array_values(array_filter(array_map('trim', $salesExecIds)));
            if (empty($filtered)) {
                echo json_encode(['status' => false, 'message' => 'Please select at least one sales executive.']);
                exit;
            }
            $dataValues['sales_executive_id'] = implode(',', $filtered);
            $selectedExecArray = $filtered;
        } elseif (!empty($salesExecIds)) {
            $dataValues['sales_executive_id'] = trim($salesExecIds);
            $selectedExecArray = array_values(array_filter(array_map('trim', explode(',', (string)$salesExecIds))));
        } else {
            echo json_encode(['status' => false, 'message' => 'Please select at least one sales executive.']);
            exit;
        }

        // Check uniqueness: Same category AND same name AND same type AND same sales executive (overlap)
        $catId   = (int)$dataValues['expense_category_id'];
        $nameEsc = db_escape(trim($_POST['name'] ?? ''));
        $typeEsc = db_escape((string)$dataValues['type']);
        $checkIdWhere = ($id > 0) ? " AND id != $id" : "";

        $existRows = db_rows("SELECT id, sales_executive_id FROM expense_sub_category WHERE expense_category_id = $catId AND name = '$nameEsc' AND type = '$typeEsc' $checkIdWhere");
        if (!empty($existRows)) {
            foreach ($existRows as $er) {
                $existingExecs = array_filter(array_map('trim', explode(',', (string)($er['sales_executive_id'] ?? ''))));
                if (array_intersect($selectedExecArray, $existingExecs)) {
                    echo json_encode(['status' => false, 'message' => 'Expense Sub Category with this Category, Name, Type and Sales Executive already exists.']);
                    exit;
                }
            }
        }

        // Type conditional fields
        // Type: 1 => General, 2 => KiloMeter, 3 => Food
        $type = (string)$dataValues['type'];

        // Reset all conditional amounts to NULL first
        $dataValues['min_amount']  = 'NULL';
        $dataValues['max_amount']  = 'NULL';
        $dataValues['per_km_rate'] = 'NULL';
        $dataValues['fix_amount']  = 'NULL';

        if ($type === '1' || strtolower($type) === 'general') {
            $min = trim($_POST['min_amount'] ?? '');
            $max = trim($_POST['max_amount'] ?? '');

            if ($min === '' || !is_numeric($min) || (float)$min < 0) {
                echo json_encode(['status' => false, 'message' => 'Please enter a valid Min Amount.']);
                exit;
            }
            if ($max === '' || !is_numeric($max) || (float)$max < 0) {
                echo json_encode(['status' => false, 'message' => 'Please enter a valid Max Amount.']);
                exit;
            }
            if ((float)$max < (float)$min) {
                echo json_encode(['status' => false, 'message' => 'Max Amount cannot be less than Min Amount.']);
                exit;
            }

            $dataValues['min_amount'] = (float)$min;
            $dataValues['max_amount'] = (float)$max;
        } elseif ($type === '2' || strtolower($type) === 'kilometer') {
            $perKm = trim($_POST['per_km_rate'] ?? '');
            if ($perKm === '' || !is_numeric($perKm) || (float)$perKm < 0) {
                echo json_encode(['status' => false, 'message' => 'Please enter a valid Per KM Rate.']);
                exit;
            }
            $dataValues['per_km_rate'] = (float)$perKm;
        } elseif ($type === '3' || strtolower($type) === 'food') {
            $fix = trim($_POST['fix_amount'] ?? '');
            if ($fix === '' || !is_numeric($fix) || (float)$fix < 0) {
                echo json_encode(['status' => false, 'message' => 'Please enter a valid Fix Amount.']);
                exit;
            }
            $dataValues['fix_amount'] = (float)$fix;
        }

        // Checkbox: is_image_required
        $isImgReq = isset($_POST['is_image_required']) && in_array((string)$_POST['is_image_required'], ['1', 'on', 'true'], true) ? 1 : 0;
        $dataValues['is_image_required'] = $isImgReq;

        return true;
    }
];

require_once BASE_PATH . '/component/master-store.php';
