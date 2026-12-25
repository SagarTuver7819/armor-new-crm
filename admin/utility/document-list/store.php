<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

header('Content-Type: application/json');

$moduleKey = 'document-list';
$tbl = 'document_list';

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$isEdit = $id > 0;

$action = $isEdit ? 'updates' : 'adds';
if (!hasPermission($moduleKey, $action)) {
    echo json_encode(['status' => false, 'message' => 'Permission denied.']);
    exit;
}

$stateId        = isset($_POST['state_id']) ? (int)$_POST['state_id'] : 0;
$documentTypeId = isset($_POST['document_type_id']) ? (int)$_POST['document_type_id'] : 0;

// Customer type(s)
$rawCustTypes   = isset($_POST['customer_type_id']) ? $_POST['customer_type_id'] : [];
if (!is_array($rawCustTypes)) {
    $rawCustTypes = strlen((string)$rawCustTypes) > 0 ? explode(',', (string)$rawCustTypes) : [];
}
$cleanCustTypes = array_filter(array_map('intval', $rawCustTypes), fn($val) => $val > 0);
$customerTypeStr = implode(',', $cleanCustTypes);

// Sales type(s)
$rawSalesTypes  = isset($_POST['sales_type_id']) ? $_POST['sales_type_id'] : [];
if (!is_array($rawSalesTypes)) {
    $rawSalesTypes = strlen((string)$rawSalesTypes) > 0 ? explode(',', (string)$rawSalesTypes) : [];
}
$cleanSalesTypes = array_filter(array_map('intval', $rawSalesTypes), fn($val) => $val > 0);
$salesTypeStr    = implode(',', $cleanSalesTypes);

$documentName   = isset($_POST['document_name']) ? trim($_POST['document_name']) : '';
$removeImage    = isset($_POST['remove_image']) && (int)$_POST['remove_image'] === 1;

// Validation - all fields are strictly required
if ($stateId <= 0) {
    echo json_encode(['status' => false, 'message' => 'Please select state.']);
    exit;
}
if ($documentTypeId <= 0) {
    echo json_encode(['status' => false, 'message' => 'Please select document type.']);
    exit;
}
if (empty($customerTypeStr)) {
    echo json_encode(['status' => false, 'message' => 'Please select customer type.']);
    exit;
}
if (empty($salesTypeStr)) {
    echo json_encode(['status' => false, 'message' => 'Please select sales type.']);
    exit;
}
if (empty($documentName)) {
    echo json_encode(['status' => false, 'message' => 'Please enter document name.']);
    exit;
}

$documentNameEsc = db_escape($documentName);
$currentUserId   = getCurrentUserId() ?: 1;

// Existing record for edit mode
$existingDoc = null;
if ($isEdit) {
    $existingDoc = db_row("SELECT * FROM $tbl WHERE id = $id LIMIT 1");
    if (!$existingDoc) {
        echo json_encode(['status' => false, 'message' => 'Record not found.']);
        exit;
    }
}

// Handle Image Upload
$imageName = $isEdit ? ($existingDoc['image'] ?? null) : null;
$uploadDir = BASE_PATH . '/uploads/document_list/';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0777, true);
}

if ($removeImage && $isEdit && !empty($existingDoc['image'])) {
    $oldFilePath = $uploadDir . $existingDoc['image'];
    if (file_exists($oldFilePath)) {
        @unlink($oldFilePath);
    }
    $imageName = null;
}

if (isset($_FILES['image']) && !empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
    $fileInfo = pathinfo($_FILES['image']['name']);
    $ext = strtolower($fileInfo['extension'] ?? '');

    if (!in_array($ext, $allowedExts)) {
        echo json_encode(['status' => false, 'message' => 'Invalid file format. Allowed: JPG, PNG, WEBP, PDF.']);
        exit;
    }

    if ($_FILES['image']['size'] > 10 * 1024 * 1024) {
        echo json_encode(['status' => false, 'message' => 'File size cannot exceed 10MB.']);
        exit;
    }

    if ($ext === 'pdf') {
        $newFileName = 'doc_' . time() . '_' . rand(1000, 9999) . '.pdf';
        if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $newFileName)) {
            // Delete old file if edit
            if ($isEdit && !empty($existingDoc['image']) && $existingDoc['image'] !== $newFileName) {
                $oldFile = $uploadDir . $existingDoc['image'];
                if (file_exists($oldFile)) {
                    @unlink($oldFile);
                }
            }
            $imageName = $newFileName;
        } else {
            echo json_encode(['status' => false, 'message' => 'Failed to upload PDF file.']);
            exit;
        }
    } else {
        $uploadedWebp = upload_and_convert_to_webp($_FILES['image'], $uploadDir, 'doc', 90);
        if ($uploadedWebp) {
            // Delete old file if edit
            if ($isEdit && !empty($existingDoc['image']) && $existingDoc['image'] !== $uploadedWebp) {
                $oldFile = $uploadDir . $existingDoc['image'];
                if (file_exists($oldFile)) {
                    @unlink($oldFile);
                }
            }
            $imageName = $uploadedWebp;
        } else {
            echo json_encode(['status' => false, 'message' => 'Failed to upload and process image.']);
            exit;
        }
    }
}

// Check that image is strictly required
if (empty($imageName)) {
    echo json_encode(['status' => false, 'message' => 'Please select image.']);
    exit;
}

$imageEsc = "'" . db_escape($imageName) . "'";
$customerTypeEsc = db_escape($customerTypeStr);
$salesTypeEsc = db_escape($salesTypeStr);

if ($isEdit) {
    $updateSql = "UPDATE $tbl SET 
                    state_id = $stateId,
                    document_type_id = $documentTypeId,
                    customer_type_id = '$customerTypeEsc',
                    sales_type_id = '$salesTypeEsc',
                    document_name = '$documentNameEsc',
                    image = $imageEsc,
                    updated_by = $currentUserId,
                    updated_at = NOW()
                  WHERE id = $id";

    if (db_query($updateSql)) {
        echo json_encode([
            'status'  => true,
            'message' => 'Document updated successfully.'
        ]);
    } else {
        echo json_encode([
            'status'  => false,
            'message' => 'Database error: ' . mysqli_error($conn)
        ]);
    }
} else {
    $insertSql = "INSERT INTO $tbl (
                    state_id,
                    document_type_id,
                    customer_type_id,
                    sales_type_id,
                    document_name,
                    image,
                    status,
                    created_by,
                    updated_by,
                    created_at,
                    updated_at
                  ) VALUES (
                    $stateId,
                    $documentTypeId,
                    '$customerTypeEsc',
                    '$salesTypeEsc',
                    '$documentNameEsc',
                    $imageEsc,
                    1,
                    $currentUserId,
                    $currentUserId,
                    NOW(),
                    NOW()
                  )";

    if (db_query($insertSql)) {
        echo json_encode([
            'status'  => true,
            'message' => 'Document added successfully.'
        ]);
    } else {
        echo json_encode([
            'status'  => false,
            'message' => 'Database error: ' . mysqli_error($conn)
        ]);
    }
}
exit;
