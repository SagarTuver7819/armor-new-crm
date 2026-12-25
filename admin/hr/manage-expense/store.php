<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

header('Content-Type: application/json');

$response = [
    'status'  => false,
    'message' => 'Something went wrong.'
];

$moduleKey = 'manage-expense';
$tbl = 'manage_expense';

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$isEdit = $id > 0;

// Permission check
if ($isEdit) {
    if (!hasPermission($moduleKey, 'updates')) {
        $response['message'] = 'You do not have permission to update expense.';
        echo json_encode($response);
        exit;
    }
} else {
    if (!hasPermission($moduleKey, 'adds')) {
        $response['message'] = 'You do not have permission to add expense.';
        echo json_encode($response);
        exit;
    }
}

// Read inputs
$sales_person_id         = isset($_POST['sales_person_id']) ? (int)$_POST['sales_person_id'] : 0;
$expense_type            = trim($_POST['expense_type'] ?? 'Regular');
$advance_type            = trim($_POST['advance_type'] ?? '');
$expense_category_id     = isset($_POST['expense_category_id']) ? (int)$_POST['expense_category_id'] : 0;
$expense_sub_category_id = isset($_POST['expense_sub_category_id']) ? (int)$_POST['expense_sub_category_id'] : 0;
$amount_raw              = trim($_POST['amount'] ?? '');
$remark                  = trim($_POST['remark'] ?? '');
$remove_image            = isset($_POST['remove_image']) && (int)$_POST['remove_image'] === 1;

// 1. Validate Sales Person
if ($sales_person_id <= 0) {
    $response['message'] = 'Please select Sales Person.';
    echo json_encode($response);
    exit;
}

// 2. Validate Expense Type
if (!in_array($expense_type, ['Regular', 'Advance'], true)) {
    $response['message'] = 'Please select a valid Expense Type.';
    echo json_encode($response);
    exit;
}

// If Advance, Advance Type is required
if ($expense_type === 'Advance' && $advance_type === '') {
    $response['message'] = 'Please select Advance Type.';
    echo json_encode($response);
    exit;
}

// 3. Validate Expense Category
if ($expense_category_id <= 0) {
    $response['message'] = 'Please select Expense Category.';
    echo json_encode($response);
    exit;
}

// 4. Validate Expense Sub Category
if ($expense_sub_category_id <= 0) {
    $response['message'] = 'Please select Expense Sub Category.';
    echo json_encode($response);
    exit;
}

// Fetch sub category for amount rules and image requirement
$subCat = db_row("SELECT * FROM expense_sub_category WHERE id = $expense_sub_category_id LIMIT 1");
if (!$subCat) {
    $response['message'] = 'Selected Expense Sub Category does not exist.';
    echo json_encode($response);
    exit;
}

// Ensure the sub category belongs to the selected sales person
if (!empty($subCat['sales_executive_id'])) {
    $allowedExecIds = array_map('trim', explode(',', (string)$subCat['sales_executive_id']));
    if (!in_array((string)$sales_person_id, $allowedExecIds, true)) {
        $response['message'] = 'Selected Expense Sub Category is not assigned to this Sales Person.';
        echo json_encode($response);
        exit;
    }
}

// 5. Validate Amount
if ($amount_raw === '' || !is_numeric($amount_raw) || (float)$amount_raw <= 0) {
    $response['message'] = 'Please enter a valid positive Amount.';
    echo json_encode($response);
    exit;
}
$amount = (float)$amount_raw;

// Check sub category type limits if set (General min/max, Food fix amount, KiloMeter rate)
$subType = (string)$subCat['type'];
if ($subType === '1' || strtolower($subType) === 'general') {
    $min = $subCat['min_amount'] !== null ? (float)$subCat['min_amount'] : null;
    $max = $subCat['max_amount'] !== null ? (float)$subCat['max_amount'] : null;
    if ($min !== null && $amount < $min) {
        $response['message'] = "Amount cannot be less than the minimum allowed amount (₹ " . number_format($min, 2) . ").";
        echo json_encode($response);
        exit;
    }
    if ($max !== null && $amount > $max) {
        $response['message'] = "Amount cannot exceed the maximum allowed amount (₹ " . number_format($max, 2) . ").";
        echo json_encode($response);
        exit;
    }
}

// 6. Handle Image Upload & Validation
$newImage = null;
$existingImage = null;
if ($isEdit) {
    $currentRecord = db_row("SELECT image FROM $tbl WHERE id = $id LIMIT 1");
    $existingImage = $currentRecord['image'] ?? null;
}

$hasNewFile = isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK;

// If image is required by sub category
$isImageRequired = ((int)$subCat['is_image_required'] === 1);
if ($isImageRequired) {
    if (!$isEdit && !$hasNewFile) {
        $response['message'] = 'Bill / receipt image is required for this expense sub category.';
        echo json_encode($response);
        exit;
    }
    if ($isEdit && $remove_image && !$hasNewFile) {
        $response['message'] = 'Bill / receipt image is required. You cannot remove it without uploading a replacement.';
        echo json_encode($response);
        exit;
    }
    if ($isEdit && empty($existingImage) && !$hasNewFile) {
        $response['message'] = 'Bill / receipt image is required for this expense sub category.';
        echo json_encode($response);
        exit;
    }
}

$uploadFolder = BASE_PATH . '/uploads/expense/';
if (!is_dir($uploadFolder)) {
    @mkdir($uploadFolder, 0777, true);
}

if ($hasNewFile) {
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
    $fileInfo = pathinfo($_FILES['image']['name']);
    $ext = strtolower($fileInfo['extension'] ?? '');

    if (!in_array($ext, $allowedExts, true)) {
        $response['message'] = 'Invalid file format. Only image files (JPG, JPEG, PNG, WEBP) are allowed. PDF files are not allowed.';
        echo json_encode($response);
        exit;
    }

    if ($_FILES['image']['size'] > 5 * 1024 * 1024) {
        $response['message'] = 'Image size cannot exceed 5MB.';
        echo json_encode($response);
        exit;
    }

    $uploaded = upload_and_convert_to_webp($_FILES['image'], $uploadFolder, 'expense', 85);
    if ($uploaded) {
        $newImage = $uploaded;
    } else {
        $response['message'] = 'Failed to process and upload image.';
        echo json_encode($response);
        exit;
    }
}

// 7. Save to Database
$userId = getCurrentUserId();
$salesPersonEsc     = (int)$sales_person_id;
$expenseTypeEsc     = db_escape($expense_type);
$advanceTypeSql     = ($expense_type === 'Advance' && $advance_type !== '') ? "'" . db_escape($advance_type) . "'" : "NULL";
$categoryEsc        = (int)$expense_category_id;
$subCategoryEsc     = (int)$expense_sub_category_id;
$amountEsc          = (float)$amount;
$remarkEsc          = db_escape($remark);

if ($isEdit) {
    $imageUpdateSql = "";
    if ($newImage !== null) {
        if (!empty($existingImage) && file_exists($uploadFolder . $existingImage)) {
            @unlink($uploadFolder . $existingImage);
        }
        $imageUpdateSql = ", image = '$newImage'";
    } elseif ($remove_image) {
        if (!empty($existingImage) && file_exists($uploadFolder . $existingImage)) {
            @unlink($uploadFolder . $existingImage);
        }
        $imageUpdateSql = ", image = NULL";
    }

    $sql = "UPDATE $tbl SET 
                sales_person_id = $salesPersonEsc,
                expense_type = '$expenseTypeEsc',
                advance_type = $advanceTypeSql,
                expense_category_id = $categoryEsc,
                expense_sub_category_id = $subCategoryEsc,
                amount = $amountEsc,
                remark = '$remarkEsc',
                updated_by = $userId,
                updated_at = NOW()
                $imageUpdateSql
            WHERE id = $id";

    $res = db_query($sql);
    if ($res) {
        $response['status'] = true;
        $response['message'] = 'Expense updated successfully.';
        $response['redirect'] = SITE_URL . 'manage-expense';
    } else {
        $response['message'] = 'Failed to update expense in database.';
    }
} else {
    $imageValSql = ($newImage !== null) ? "'$newImage'" : "NULL";

    $sql = "INSERT INTO $tbl (
                sales_person_id,
                expense_type,
                advance_type,
                expense_category_id,
                expense_sub_category_id,
                amount,
                image,
                remark,
                status,
                created_by,
                updated_by,
                created_at,
                updated_at
            ) VALUES (
                $salesPersonEsc,
                '$expenseTypeEsc',
                $advanceTypeSql,
                $categoryEsc,
                $subCategoryEsc,
                $amountEsc,
                $imageValSql,
                '$remarkEsc',
                1,
                $userId,
                $userId,
                NOW(),
                NOW()
            )";

    $res = db_query($sql);
    if ($res) {
        $response['status'] = true;
        $response['message'] = 'Expense created successfully.';
        $response['redirect'] = SITE_URL . 'manage-expense';
    } else {
        $response['message'] = 'Failed to save expense in database.';
    }
}

echo json_encode($response);
exit;
