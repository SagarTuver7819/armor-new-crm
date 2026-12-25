<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

header('Content-Type: application/json');

$moduleKey = 'banner';
$tbl = 'banner';

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$isEdit = $id > 0;

$action = $isEdit ? 'updates' : 'adds';
if (!hasPermission($moduleKey, $action)) {
    echo json_encode(['status' => false, 'message' => 'Permission denied.']);
    exit;
}

// Class (States multiple)
$rawClass = isset($_POST['class']) ? $_POST['class'] : [];
if (!is_array($rawClass)) {
    $rawClass = strlen((string)$rawClass) > 0 ? explode(',', (string)$rawClass) : [];
}
$cleanClass = array_filter(array_map('intval', $rawClass), fn($val) => $val > 0);
$classStr   = implode(',', $cleanClass);

// Area (Cities multiple)
$rawArea = isset($_POST['area']) ? $_POST['area'] : [];
if (!is_array($rawArea)) {
    $rawArea = strlen((string)$rawArea) > 0 ? explode(',', (string)$rawArea) : [];
}
$cleanArea = array_filter(array_map('intval', $rawArea), fn($val) => $val > 0);
$areaStr   = implode(',', $cleanArea);

$removeImage = isset($_POST['remove_image']) && (int)$_POST['remove_image'] === 1;

// Validation
if (empty($classStr)) {
    echo json_encode(['status' => false, 'message' => 'Please select class (states).']);
    exit;
}
if (empty($areaStr)) {
    echo json_encode(['status' => false, 'message' => 'Please select area (cities).']);
    exit;
}

$currentUserId = getCurrentUserId() ?: 1;

// Existing record for edit mode
$existingBanner = null;
if ($isEdit) {
    $existingBanner = db_row("SELECT * FROM $tbl WHERE id = $id LIMIT 1");
    if (!$existingBanner) {
        echo json_encode(['status' => false, 'message' => 'Record not found.']);
        exit;
    }
}

// Handle Image Upload
$imageName = $isEdit ? ($existingBanner['image'] ?? null) : null;
$uploadDir = BASE_PATH . '/uploads/banner/';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0777, true);
}

if ($removeImage && $isEdit && !empty($existingBanner['image'])) {
    $oldFilePath = $uploadDir . $existingBanner['image'];
    if (file_exists($oldFilePath)) {
        @unlink($oldFilePath);
    }
    $imageName = null;
}

if (isset($_FILES['image']) && !empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
    $fileInfo = pathinfo($_FILES['image']['name']);
    $ext = strtolower($fileInfo['extension'] ?? '');

    if (!in_array($ext, $allowedExts, true)) {
        echo json_encode(['status' => false, 'message' => 'Invalid file format. Only JPG, PNG, WEBP allowed.']);
        exit;
    }

    if ($_FILES['image']['size'] > 5 * 1024 * 1024) {
        echo json_encode(['status' => false, 'message' => 'Image size cannot exceed 5MB.']);
        exit;
    }

    $newFileName = 'banner_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $targetPath = $uploadDir . $newFileName;

    if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
        // Delete old image if present
        if ($isEdit && !empty($existingBanner['image']) && $existingBanner['image'] !== $newFileName) {
            $oldFilePath = $uploadDir . $existingBanner['image'];
            if (file_exists($oldFilePath)) {
                @unlink($oldFilePath);
            }
        }
        $imageName = $newFileName;
    } else {
        echo json_encode(['status' => false, 'message' => 'Failed to upload image.']);
        exit;
    }
}

// Check image requirement
if (empty($imageName)) {
    echo json_encode(['status' => false, 'message' => 'Please select image.']);
    exit;
}

$imageNameEsc = db_escape($imageName);
$classEsc     = db_escape($classStr);
$areaEsc      = db_escape($areaStr);

if ($isEdit) {
    $updateSql = "UPDATE `$tbl` SET 
                    `image`      = '$imageNameEsc',
                    `class`      = '$classEsc',
                    `area`       = '$areaEsc',
                    `updated_by` = $currentUserId,
                    `updated_at` = CURRENT_TIMESTAMP
                  WHERE `id` = $id";
    $result = db_query($updateSql);
    if ($result) {
        echo json_encode([
            'status'  => true,
            'message' => 'Banner updated successfully.'
        ]);
    } else {
        echo json_encode([
            'status'  => false,
            'message' => 'Failed to update banner.'
        ]);
    }
} else {
    // Next order_by
    $maxOrderRow = db_row("SELECT MAX(order_by) AS max_o FROM `$tbl`");
    $nextOrder = ((int)($maxOrderRow['max_o'] ?? 0)) + 1;

    $insertSql = "INSERT INTO `$tbl` (`image`, `class`, `area`, `order_by`, `status`, `created_by`, `created_at`) 
                  VALUES ('$imageNameEsc', '$classEsc', '$areaEsc', $nextOrder, 1, $currentUserId, CURRENT_TIMESTAMP)";
    $result = db_query($insertSql);
    if ($result) {
        echo json_encode([
            'status'  => true,
            'message' => 'Banner created successfully.'
        ]);
    } else {
        echo json_encode([
            'status'  => false,
            'message' => 'Failed to create banner.'
        ]);
    }
}
