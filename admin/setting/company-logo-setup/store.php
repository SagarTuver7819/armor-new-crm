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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    echo json_encode($response);
    exit;
}

$userId = getCurrentUserId();
if ($userId <= 0) {
    $response['message'] = 'Authentication required. Please login again.';
    echo json_encode($response);
    exit;
}

// Check permission: admin or company permission
$isAdmin = isAdmin();
if (!$isAdmin && !hasPermission('company', 'updates')) {
    $response['message'] = 'Permission denied. You do not have permission to update company logo settings.';
    echo json_encode($response);
    exit;
}

// Fetch or initialize company_setting row
$companySetting = db_row("SELECT * FROM company_setting ORDER BY id ASC LIMIT 1");
if (!$companySetting) {
    mysqli_query($conn, "INSERT INTO company_setting (company_name, created_at, updated_at) VALUES ('Armor Steel Industries Private Limited', NOW(), NOW())");
    $settingId = mysqli_insert_id($conn);
    $companySetting = db_row("SELECT * FROM company_setting WHERE id = $settingId LIMIT 1");
} else {
    $settingId = (int)$companySetting['id'];
}

$companyName             = trim($_POST['company_name'] ?? '');
$documentHeaderDetails   = trim($_POST['document_header_details'] ?? '');
$documentFooterDetails   = trim($_POST['document_footer_details'] ?? '');
$bankDetails             = trim($_POST['bank_details'] ?? '');

$removeLoginLogo         = (isset($_POST['remove_login_logo']) && $_POST['remove_login_logo'] == '1');
$removeDashboardLogo     = (isset($_POST['remove_dashboard_logo']) && $_POST['remove_dashboard_logo'] == '1');
$removeFavicon           = (isset($_POST['remove_favicon']) && $_POST['remove_favicon'] == '1');
$removeLetterhead        = (isset($_POST['remove_letterhead']) && $_POST['remove_letterhead'] == '1');

// Directory for uploads
$uploadDir = BASE_PATH . '/uploads/system/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Helper function for uploading images
function processSetupUpload($fileKey, $prefix, $uploadDir, &$response) {
    if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
        $fileSize      = $_FILES[$fileKey]['size'];
        $fileName      = $_FILES[$fileKey]['name'];
        $extCmps       = explode('.', $fileName);
        $fileExtension = strtolower(end($extCmps));

        $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'svg', 'gif', 'ico'];
        if (!in_array($fileExtension, $allowedExts, true)) {
            $response['message'] = 'Invalid file type. Allowed formats: JPG, PNG, GIF, WEBP, SVG, ICO.';
            echo json_encode($response);
            exit;
        }

        // Max 5MB
        if ($fileSize > 5 * 1024 * 1024) {
            $response['message'] = 'Uploaded file exceeds maximum limit of 5MB.';
            echo json_encode($response);
            exit;
        }

        // SVG or ICO direct move or convert to webp/safe name
        if ($fileExtension === 'svg' || $fileExtension === 'ico') {
            $newFileName = $prefix . '_' . time() . '_' . rand(1000, 9999) . '.' . $fileExtension;
            if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $uploadDir . $newFileName)) {
                return $newFileName;
            }
        } else {
            $convertedName = upload_and_convert_to_webp($_FILES[$fileKey], $uploadDir, $prefix, 90);
            if ($convertedName) {
                return $convertedName;
            }
            // Fallback standard move
            $newFileName = $prefix . '_' . time() . '_' . rand(1000, 9999) . '.' . $fileExtension;
            if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $uploadDir . $newFileName)) {
                return $newFileName;
            }
        }
    }
    return null;
}

$uploadedLoginLogo   = processSetupUpload('login_logo', 'login_logo', $uploadDir, $response);
$uploadedHeaderLogo  = processSetupUpload('header_logo', 'header_logo', $uploadDir, $response);
$uploadedFavicon     = processSetupUpload('favicon', 'favicon', $uploadDir, $response);
$uploadedLetterhead  = processSetupUpload('approved_letterhead', 'letterhead', $uploadDir, $response);

// Determine final values
$currentLoginLogo   = $companySetting['login_logo'] ?? '';
$currentHeaderLogo  = $companySetting['dashboard_logo'] ?? '';
$currentFavicon     = $companySetting['favicon'] ?? '';
$currentLetterhead  = $companySetting['approved_letterhead'] ?? '';

// 1. Login Logo resolution
if ($uploadedLoginLogo) {
    if (!empty($currentLoginLogo) && file_exists($uploadDir . $currentLoginLogo)) {
        @unlink($uploadDir . $currentLoginLogo);
    }
    $finalLoginLogo = $uploadedLoginLogo;
} elseif ($removeLoginLogo) {
    if (!empty($currentLoginLogo) && file_exists($uploadDir . $currentLoginLogo)) {
        @unlink($uploadDir . $currentLoginLogo);
    }
    $finalLoginLogo = '';
} else {
    $finalLoginLogo = $currentLoginLogo;
}

// 2. Dashboard / Header Logo resolution
if ($uploadedHeaderLogo) {
    if (!empty($currentHeaderLogo) && file_exists($uploadDir . $currentHeaderLogo)) {
        @unlink($uploadDir . $currentHeaderLogo);
    }
    $finalHeaderLogo = $uploadedHeaderLogo;
} elseif ($removeDashboardLogo) {
    if (!empty($currentHeaderLogo) && file_exists($uploadDir . $currentHeaderLogo)) {
        @unlink($uploadDir . $currentHeaderLogo);
    }
    $finalHeaderLogo = '';
} else {
    $finalHeaderLogo = $currentHeaderLogo;
}

// 3. Favicon resolution
if ($uploadedFavicon) {
    if (!empty($currentFavicon) && file_exists($uploadDir . $currentFavicon)) {
        @unlink($uploadDir . $currentFavicon);
    }
    $finalFavicon = $uploadedFavicon;
} elseif ($removeFavicon) {
    if (!empty($currentFavicon) && file_exists($uploadDir . $currentFavicon)) {
        @unlink($uploadDir . $currentFavicon);
    }
    $finalFavicon = '';
} else {
    $finalFavicon = $currentFavicon;
}

// 4. Approved Letterhead resolution
if ($uploadedLetterhead) {
    if (!empty($currentLetterhead) && file_exists($uploadDir . $currentLetterhead)) {
        @unlink($uploadDir . $currentLetterhead);
    }
    $finalLetterhead = $uploadedLetterhead;
} elseif ($removeLetterhead) {
    if (!empty($currentLetterhead) && file_exists($uploadDir . $currentLetterhead)) {
        @unlink($uploadDir . $currentLetterhead);
    }
    $finalLetterhead = '';
} else {
    $finalLetterhead = $currentLetterhead;
}

// Build SQL update query for company_setting table
$companyNameEsc            = db_escape($companyName);
$documentHeaderDetailsEsc  = db_escape($documentHeaderDetails);
$documentFooterDetailsEsc  = db_escape($documentFooterDetails);
$bankDetailsEsc            = db_escape($bankDetails);
$finalLoginLogoEsc         = db_escape($finalLoginLogo);
$finalHeaderLogoEsc        = db_escape($finalHeaderLogo);
$finalFaviconEsc           = db_escape($finalFavicon);
$finalLetterheadEsc        = db_escape($finalLetterhead);

$updateSql = "UPDATE company_setting SET 
                company_name = '$companyNameEsc',
                login_logo = " . ($finalLoginLogo !== '' ? "'$finalLoginLogoEsc'" : "NULL") . ",
                dashboard_logo = " . ($finalHeaderLogo !== '' ? "'$finalHeaderLogoEsc'" : "NULL") . ",
                favicon = " . ($finalFavicon !== '' ? "'$finalFaviconEsc'" : "NULL") . ",
                approved_letterhead = " . ($finalLetterhead !== '' ? "'$finalLetterheadEsc'" : "NULL") . ",
                document_header_details = '$documentHeaderDetailsEsc',
                document_footer_details = '$documentFooterDetailsEsc',
                bank_details = '$bankDetailsEsc',
                updated_at = NOW()
              WHERE id = $settingId";

if (mysqli_query($conn, $updateSql)) {
    // Also sync system branding if user is admin
    if ($isAdmin) {
        $userUpdate = "UPDATE users SET 
                         login_logo = " . ($finalLoginLogo !== '' ? "'$finalLoginLogoEsc'" : "NULL") . ",
                         header_logo = " . ($finalHeaderLogo !== '' ? "'$finalHeaderLogoEsc'" : "NULL") . ",
                         favicon = " . ($finalFavicon !== '' ? "'$finalFaviconEsc'" : "NULL") . ",
                         updated_at = NOW()
                       WHERE id = $userId";
        mysqli_query($conn, $userUpdate);
    }

    $response['status']  = true;
    $response['message'] = 'Company Logo Setup updated successfully!';
    $response['data']    = [
        'company_name'            => $companyName,
        'login_logo'              => $finalLoginLogo ? SITE_URL . 'uploads/system/' . $finalLoginLogo : SITE_URL . 'assets/image/crm_logo.png',
        'dashboard_logo'          => $finalHeaderLogo ? SITE_URL . 'uploads/system/' . $finalHeaderLogo : SITE_URL . 'assets/image/crm_logo.png',
        'favicon'                 => $finalFavicon ? SITE_URL . 'uploads/system/' . $finalFavicon : SITE_URL . 'assets/image/crm_logo.png',
        'approved_letterhead'     => $finalLetterhead ? SITE_URL . 'uploads/system/' . $finalLetterhead : null,
        'document_header_details' => $documentHeaderDetails,
        'document_footer_details' => $documentFooterDetails,
        'bank_details'            => $bankDetails
    ];
} else {
    $response['message'] = 'Database update failed: ' . mysqli_error($conn);
}

echo json_encode($response);
exit;
