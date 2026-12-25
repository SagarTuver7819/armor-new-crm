<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$isEdit = $id > 0;

$action = $isEdit ? 'updates' : 'adds';
if (!hasPermission('complain', $action)) {
    die('Permission denied.');
}

$complainNo            = isset($_POST['complain_no']) ? trim($_POST['complain_no']) : '';
if (empty($complainNo) && !$isEdit) {
    $complainNo = generate_complain_no();
}

$sourceOfComplainId   = isset($_POST['source_of_complain_id']) ? (int)$_POST['source_of_complain_id'] : 0;
$complainCategoryId    = isset($_POST['complain_category_id']) ? (int)$_POST['complain_category_id'] : 0;
$complainSubCategoryId = isset($_POST['complain_sub_category_id']) ? (int)$_POST['complain_sub_category_id'] : 0;
$customerTypeId        = isset($_POST['customer_type_id']) ? (int)$_POST['customer_type_id'] : 0;
$customerId            = isset($_POST['customer_id']) ? (int)$_POST['customer_id'] : 0;

$address               = isset($_POST['address']) ? trim($_POST['address']) : '';
$contactPerson         = isset($_POST['contact_person']) ? trim($_POST['contact_person']) : '';
$countryId             = isset($_POST['country_id']) ? (int)$_POST['country_id'] : 0;
$stateId               = isset($_POST['state_id']) ? (int)$_POST['state_id'] : 0;
$cityId                = isset($_POST['city_id']) ? (int)$_POST['city_id'] : 0;
$zoneId                = isset($_POST['zone_id']) ? (int)$_POST['zone_id'] : 0;
$remark                = isset($_POST['remark']) ? trim($_POST['remark']) : '';

$complainCreatedBy     = isset($_POST['complain_created_by']) ? (int)$_POST['complain_created_by'] : 0;
$complainAssignedTo    = isset($_POST['complain_assigned_to']) ? (int)$_POST['complain_assigned_to'] : 0;
$rawComplainDate       = isset($_POST['complain_date']) ? trim($_POST['complain_date']) : '';
$complainDate          = formatDate($rawComplainDate, 'Y-m-d') ?: date('Y-m-d');

$productSubCategoryId  = isset($_POST['product_sub_category_id']) ? (int)$_POST['product_sub_category_id'] : 0;
$productId             = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$requirementDetailNote = isset($_POST['requirement_detail_note']) ? trim($_POST['requirement_detail_note']) : '';

$currentUserId         = getCurrentUserId() ?: 1;

// Escape strings
$complainNoEsc            = db_escape($complainNo);
$addressEsc               = db_escape($address);
$contactPersonEsc         = db_escape($contactPerson);
$remarkEsc                = db_escape($remark);
$requirementDetailNoteEsc = db_escape($requirementDetailNote);

if ($isEdit) {
    $updateSql = "UPDATE complain SET 
                    source_of_complain_id = $sourceOfComplainId,
                    complain_category_id = $complainCategoryId,
                    complain_sub_category_id = $complainSubCategoryId,
                    customer_type_id = $customerTypeId,
                    customer_id = $customerId,
                    address = '$addressEsc',
                    contact_person = '$contactPersonEsc',
                    country_id = $countryId,
                    state_id = $stateId,
                    city_id = $cityId,
                    zone_id = $zoneId,
                    remark = '$remarkEsc',
                    complain_created_by = $complainCreatedBy,
                    complain_assigned_to = $complainAssignedTo,
                    complain_date = '$complainDate',
                    product_sub_category_id = $productSubCategoryId,
                    product_id = $productId,
                    requirement_detail_note = '$requirementDetailNoteEsc',
                    updated_by = $currentUserId,
                    updated_at = NOW()
                  WHERE id = $id";
    
    if (!db_query($updateSql)) {
        die("Error updating complain: " . mysqli_error($conn));
    }
    $complainId = $id;
} else {
    $insertSql = "INSERT INTO complain (
                    complain_no,
                    source_of_complain_id,
                    complain_category_id,
                    complain_sub_category_id,
                    customer_type_id,
                    customer_id,
                    address,
                    contact_person,
                    country_id,
                    state_id,
                    city_id,
                    zone_id,
                    remark,
                    complain_created_by,
                    complain_assigned_to,
                    complain_date,
                    product_sub_category_id,
                    product_id,
                    requirement_detail_note,
                    status,
                    created_by,
                    updated_by,
                    created_at,
                    updated_at
                  ) VALUES (
                    '$complainNoEsc',
                    $sourceOfComplainId,
                    $complainCategoryId,
                    $complainSubCategoryId,
                    $customerTypeId,
                    $customerId,
                    '$addressEsc',
                    '$contactPersonEsc',
                    $countryId,
                    $stateId,
                    $cityId,
                    $zoneId,
                    '$remarkEsc',
                    $complainCreatedBy,
                    $complainAssignedTo,
                    '$complainDate',
                    $productSubCategoryId,
                    $productId,
                    '$requirementDetailNoteEsc',
                    1,
                    $currentUserId,
                    $currentUserId,
                    NOW(),
                    NOW()
                  )";
                  
    if (!db_query($insertSql)) {
        die("Error inserting complain: " . mysqli_error($conn));
    }
    $complainId = db_insert_id();
}

// Handle Multiple Images Upload (Maximum 10 images allowed per complain)
if (!empty($_FILES['images']['name']) && is_array($_FILES['images']['name'])) {
    $targetDir = BASE_PATH . '/uploads/complain/';
    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0777, true);
    }

    $currCountRow = db_row("SELECT COUNT(*) as cnt FROM complain_images WHERE complain_id = $complainId");
    $currentCount = (int)($currCountRow['cnt'] ?? 0);
    $maxTotalImages = 10;
    $allowedNew = max(0, $maxTotalImages - $currentCount);

    $fileCount = count($_FILES['images']['name']);
    $uploadedCount = 0;

    for ($i = 0; $i < $fileCount; $i++) {
        if ($uploadedCount >= $allowedNew) {
            break; // Do not exceed max limit of 10 images
        }

        if (!empty($_FILES['images']['name'][$i]) && $_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
            $singleFile = [
                'name'     => $_FILES['images']['name'][$i],
                'type'     => $_FILES['images']['type'][$i] ?? '',
                'tmp_name' => $_FILES['images']['tmp_name'][$i],
                'error'    => $_FILES['images']['error'][$i],
                'size'     => $_FILES['images']['size'][$i] ?? 0
            ];

            $savedName = upload_and_convert_to_webp($singleFile, $targetDir, 'complain', 85);
            if (!$savedName) {
                // Fallback direct upload if conversion is skipped
                $ext = strtolower(pathinfo($singleFile['name'], PATHINFO_EXTENSION));
                $savedName = 'complain_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                if (!move_uploaded_file($singleFile['tmp_name'], $targetDir . $savedName)) {
                    $savedName = false;
                }
            }

            if ($savedName) {
                $savedNameEsc = db_escape($savedName);
                db_query("INSERT INTO complain_images (complain_id, image_name) VALUES ($complainId, '$savedNameEsc')");
                $uploadedCount++;
            }
        }
    }
}

header("Location: " . SITE_URL . "complain");
exit;
