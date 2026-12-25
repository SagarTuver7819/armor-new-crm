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

$moduleKey = 'leave-request';
$tbl = 'leave_request';

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$isEdit = $id > 0;

// Permission check
if ($isEdit) {
    if (!hasPermission($moduleKey, 'updates')) {
        $response['message'] = 'You do not have permission to update leave request.';
        echo json_encode($response);
        exit;
    }
} else {
    if (!hasPermission($moduleKey, 'adds')) {
        $response['message'] = 'You do not have permission to add leave request.';
        echo json_encode($response);
        exit;
    }
}

// Validate fields
$leave_type_id    = isset($_POST['leave_type_id']) ? (int)$_POST['leave_type_id'] : 0;
$sales_person_id  = isset($_POST['sales_person_id']) ? (int)$_POST['sales_person_id'] : 0;
$leave_details    = trim($_POST['leave_details'] ?? '');
$latitude         = trim($_POST['latitude'] ?? '');
$longitude        = trim($_POST['longitude'] ?? '');
$from_date_raw    = trim($_POST['from_date'] ?? '');
$from_time        = trim($_POST['from_time'] ?? '');
$to_date_raw      = trim($_POST['to_date'] ?? '');
$to_time          = trim($_POST['to_time'] ?? '');
$leave_category   = trim($_POST['leave_category'] ?? '');
$remove_image     = isset($_POST['remove_image']) && (int)$_POST['remove_image'] === 1;

if ($leave_type_id <= 0) {
    $response['message'] = 'Please select Leave Type.';
    echo json_encode($response);
    exit;
}

if ($sales_person_id <= 0) {
    $response['message'] = 'Please select Sales Person.';
    echo json_encode($response);
    exit;
}

// Validate Latitude format & range if entered
if ($latitude !== '') {
    if (!preg_match('/^-?([0-8]?[0-9](\.[0-9]+)?|90(\.0+)?)$/', $latitude)) {
        $response['message'] = 'Please enter a valid Latitude between -90 and 90.';
        echo json_encode($response);
        exit;
    }
}

// Validate Longitude format & range if entered
if ($longitude !== '') {
    if (!preg_match('/^-?(1[0-7][0-9](\.[0-9]+)?|[0-9]?[0-9](\.[0-9]+)?|180(\.0+)?)$/', $longitude)) {
        $response['message'] = 'Please enter a valid Longitude between -180 and 180.';
        echo json_encode($response);
        exit;
    }
}

if ($from_date_raw === '') {
    $response['message'] = 'Please select From Date.';
    echo json_encode($response);
    exit;
}

if ($to_date_raw === '') {
    $response['message'] = 'Please select To Date.';
    echo json_encode($response);
    exit;
}

// Convert dates to Y-m-d (input format can be d-m-Y or Y-m-d)
$from_date = date('Y-m-d', strtotime($from_date_raw));
$to_date   = date('Y-m-d', strtotime($to_date_raw));

if ($to_date < $from_date) {
    $response['message'] = 'To Date cannot be earlier than From Date.';
    echo json_encode($response);
    exit;
}

// Check for duplicate / overlapping leave for the same sales person
$overlapCondition = $isEdit ? "AND id != $id" : "";
$existingLeave = db_row("SELECT id, from_date, to_date FROM $tbl 
                         WHERE sales_person_id = $sales_person_id 
                         AND (from_date <= '$to_date' AND to_date >= '$from_date') 
                         $overlapCondition 
                         LIMIT 1");

if ($existingLeave) {
    $exFrom = date('d-m-Y', strtotime($existingLeave['from_date']));
    $exTo   = date('d-m-Y', strtotime($existingLeave['to_date']));
    $response['message'] = "Leave request for this person already exists for this date range ($exFrom to $exTo).";
    echo json_encode($response);
    exit;
}

// Format times if provided
$from_time_sql = !empty($from_time) ? "'" . date('H:i:s', strtotime($from_time)) . "'" : "NULL";
$to_time_sql   = !empty($to_time) ? "'" . date('H:i:s', strtotime($to_time)) . "'" : "NULL";

// Handle image upload
$targetDir = BASE_PATH . '/uploads/leave_request/';
if (!is_dir($targetDir)) {
    @mkdir($targetDir, 0777, true);
}

$imageName = null;
$hasNewUpload = isset($_FILES['image']) && !empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK;

if ($hasNewUpload) {
    $uploadedFile = $_FILES['image'];
    $allowedMimes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    $fileMime = mime_content_type($uploadedFile['tmp_name']);
    $fileExt  = strtolower(pathinfo($uploadedFile['name'], PATHINFO_EXTENSION));

    if (!in_array($fileMime, $allowedMimes) && !in_array($fileExt, ['jpg', 'jpeg', 'png', 'webp'])) {
        $response['message'] = 'Invalid file format. Please upload JPG, PNG, or WEBP.';
        echo json_encode($response);
        exit;
    }

    $convertedName = upload_and_convert_to_webp($uploadedFile, $targetDir, 'leave', 85);
    if (!$convertedName) {
        $response['message'] = 'Failed to upload image. Please try again.';
        echo json_encode($response);
        exit;
    }
    $imageName = $convertedName;
}

$currentUserId = getCurrentUserId() ?: 1;

$leave_details_esc  = db_escape($leave_details);
$latitude_esc       = db_escape($latitude);
$longitude_esc      = db_escape($longitude);
$leave_category_esc = db_escape($leave_category);

if ($isEdit) {
    // Existing record check
    $existing = db_row("SELECT * FROM $tbl WHERE id = $id LIMIT 1");
    if (!$existing) {
        $response['message'] = 'Leave request not found.';
        echo json_encode($response);
        exit;
    }

    $finalImage = $existing['image'];
    if ($hasNewUpload) {
        // Remove old image if replaced
        if (!empty($existing['image']) && file_exists($targetDir . $existing['image'])) {
            @unlink($targetDir . $existing['image']);
        }
        $finalImage = $imageName;
    } elseif ($remove_image) {
        if (!empty($existing['image']) && file_exists($targetDir . $existing['image'])) {
            @unlink($targetDir . $existing['image']);
        }
        $finalImage = null;
    }

    $imageSqlVal = $finalImage !== null ? "'" . db_escape($finalImage) . "'" : "NULL";

    $updateSql = "UPDATE $tbl SET 
                    leave_type_id = $leave_type_id,
                    sales_person_id = $sales_person_id,
                    leave_details = '$leave_details_esc',
                    latitude = '$latitude_esc',
                    longitude = '$longitude_esc',
                    image = $imageSqlVal,
                    from_date = '$from_date',
                    from_time = $from_time_sql,
                    to_date = '$to_date',
                    to_time = $to_time_sql,
                    leave_category = '$leave_category_esc',
                    updated_by = $currentUserId,
                    updated_at = NOW()
                  WHERE id = $id";

    if (db_query($updateSql)) {
        $response['status']  = true;
        $response['message'] = 'Leave Request updated successfully.';
    } else {
        $response['message'] = 'Failed to update Leave Request.';
    }
} else {
    $imageSqlVal = $imageName !== null ? "'" . db_escape($imageName) . "'" : "NULL";

    $insertSql = "INSERT INTO $tbl 
                    (leave_type_id, sales_person_id, leave_details, latitude, longitude, image, from_date, from_time, to_date, to_time, leave_category, status, created_by, updated_by, created_at, updated_at)
                  VALUES 
                    ($leave_type_id, $sales_person_id, '$leave_details_esc', '$latitude_esc', '$longitude_esc', $imageSqlVal, '$from_date', $from_time_sql, '$to_date', $to_time_sql, '$leave_category_esc', 1, $currentUserId, $currentUserId, NOW(), NOW())";

    if (db_query($insertSql)) {
        $response['status']  = true;
        $response['message'] = 'Leave Request added successfully.';
    } else {
        $response['message'] = 'Failed to add Leave Request.';
    }
}

echo json_encode($response);
exit;
