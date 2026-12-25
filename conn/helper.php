<?php

require_once __DIR__ . '/db.php';

function encrypt_id($id)
{
    $key = hash('sha256', ID_ENCRYPT_KEY, true);

    $iv = random_bytes(16);

    $encrypted = openssl_encrypt(
        (string)$id,
        'AES-256-CBC',
        $key,
        OPENSSL_RAW_DATA,
        $iv
    );

    return rtrim(
        strtr(
            base64_encode($iv . $encrypted),
            '+/',
            '-_'
        ),
        '='
    );
}

function decrypt_id($encryptedId)
{
    $key = hash('sha256', ID_ENCRYPT_KEY, true);

    $data = base64_decode(
        strtr($encryptedId, '-_', '+/')
    );

    if ($data === false || strlen($data) < 17) {
        return false;
    }

    $iv = substr($data, 0, 16);
    $encrypted = substr($data, 16);

    $id = openssl_decrypt(
        $encrypted,
        'AES-256-CBC',
        $key,
        OPENSSL_RAW_DATA,
        $iv
    );

    if ($id === false || !ctype_digit($id)) {
        return false;
    }

    return (int)$id;
}

function generate_slug($text)
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    return $text;
}

function formatDate($date, $toFormat = 'Y-m-d')
{
    if (empty($date) || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
        return null;
    }

    $dateObj = null;

    // Detect current format
    if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $date)) {
        $dateObj = DateTime::createFromFormat('d-m-Y', $date);
    } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $dateObj = DateTime::createFromFormat('Y-m-d', $date);
    } elseif (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}(:\d{2})?$/', $date)) {
        $dateObj = new DateTime($date);
    } else {
        $ts = strtotime($date);
        if ($ts !== false) {
            $dateObj = (new DateTime())->setTimestamp($ts);
        }
    }

    if (!$dateObj) {
        return null;
    }

    return $dateObj->format($toFormat);
}

function getClientIp()
{
    return $_SERVER['REMOTE_ADDR'] ?? '';
}



/**
 * Get logged-in user ID
 */
function getCurrentUserId(): int
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return (int) ($_SESSION['user_id'] ?? 0);
}

/**
 * Permissions of the logged-in user's role: [module_id => [views, adds, updates, deletes, print, excel]]
 * Empty when the user has no role or the role is inactive.
 */
function getUserRolePermissions(): array
{
    static $permissions = null;
    if ($permissions !== null) {
        return $permissions;
    }

    $permissions = [];
    $roleId = (int)(getCurrentUser()['role_id'] ?? 0);

    if ($roleId > 0) {
        $rows = db_rows("SELECT rp.module_id, rp.views, rp.adds, rp.updates, rp.deletes, rp.print, rp.excel
                         FROM role_permissions rp
                         INNER JOIN roles r ON r.id = rp.role_id AND r.status = 1
                         WHERE rp.role_id = $roleId");
        foreach ($rows as $r) {
            $permissions[(int)$r['module_id']] = [
                'views'   => (int)$r['views'],
                'adds'    => (int)$r['adds'],
                'updates' => (int)$r['updates'],
                'deletes' => (int)$r['deletes'],
                'print'   => (int)$r['print'],
                'excel'   => (int)$r['excel'],
            ];
        }
    }

    return $permissions;
}

/**
 * Check if the current user has permission for a specific module and action.
 * The Admin always has access; every other user needs it in role_permissions.
 *
 * @param int|string $module Module ID or Module route string
 * @param string $action 'views', 'adds', 'updates', 'deletes', 'print' or 'excel'
 * @return bool
 */
function hasPermission($module, string $action = 'views'): bool
{
    if (isAdmin()) {
        return true;
    }

    static $routeIds = null;
    if (is_numeric($module)) {
        $moduleId = (int)$module;
    } else {
        if ($routeIds === null) {
            $routeIds = [];
            // Children last: when a parent and child share a route, the child is the
            // one that can be ticked on the Team Role setting page.
            foreach (db_rows("SELECT id, route FROM module ORDER BY (parent_id > 0) ASC, id DESC") as $m) {
                $routeIds[trim((string)$m['route'], '/')] = (int)$m['id'];
            }
        }
        $route = trim((string)$module, '/');
        $moduleId = $route !== '' ? ($routeIds[$route] ?? 0) : 0;
    }

    return !empty(getUserRolePermissions()[$moduleId][$action]);
}

/**
 * Common permission checker for pages.
 * If user does not have permission, prints a styled alert box and cleanly terminates with footer.
 *
 * @param int|string $module Module ID or route slug (e.g. 'team-person', 'city', 'country')
 * @param string $action 'views', 'adds', 'updates', or 'deletes'
 */
function checkPermissionOrDeny($module, string $action = 'views'): void
{
    if (!hasPermission($module, $action)) {
        $actionVerb = match ($action) {
            'adds'    => 'add records in',
            'updates' => 'edit records in',
            'deletes' => 'delete records in',
            'print' => 'print in',
            'excel' => 'export to excel in',
            default   => 'view',
        };
        echo "
            <div class='row'>
            <div class='col-md-4 col-lg-6 col-xl-4 col-xxl-3 mx-auto'>
              <div class='card m-4 border-primary shadow-sm'>
                <div class='card-body text-primary py-4 text-center'>
                    <i data-lucide='shield-alert' class='mb-2' style='width: 48px; height: 48px;'></i>
                    <h5 class='card-title text-primary'>Access Denied</h5>
                    <p class='card-text mb-0'>You do not have permission to {$actionVerb} this page.</p>
                </div>
              </div>
              </div>
            </div>";
        if (defined('BASE_PATH')) {
            include_once BASE_PATH . '/include/footer.php';
        }
        exit;
    }
}

/**
 * Common helper function to upload and convert images to WebP format.
 * If the image is an ICO file, it saves directly. Other images (JPG, PNG, GIF, WEBP)
 * are converted into optimized .webp files with transparency preserved.
 *
 * @param array $file $_FILES['input_name'] array
 * @param string $targetDir Target folder path (e.g. BASE_PATH . '/uploads/profile/')
 * @param string $prefix File name prefix (e.g. 'profile', 'login_logo', 'header_logo')
 * @param int $quality WebP quality (1 to 100, default: 85)
 * @return string|false Return new filename (e.g. 'logo_1234567_1234.webp') or false on failure
 */
function upload_and_convert_to_webp($file, $targetDir, $prefix = 'img', $quality = 85)
{
    if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    $targetDir = rtrim($targetDir, '/\\') . '/';
    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0777, true);
    }

    $tmpPath = $file['tmp_name'];
    $origName = $file['name'] ?? '';
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

    // Handle .ico and .svg files directly without conversion
    if ($ext === 'ico' || $ext === 'svg') {
        $newFileName = $prefix . '_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
        if (move_uploaded_file($tmpPath, $targetDir . $newFileName)) {
            return $newFileName;
        }
        return false;
    }

    $imgInfo = @getimagesize($tmpPath);
    if ($imgInfo === false) {
        return false;
    }

    $mime = $imgInfo['mime'];
    $srcImg = null;

    switch ($mime) {
        case 'image/jpeg':
        case 'image/jpg':
            $srcImg = @imagecreatefromjpeg($tmpPath);
            break;
        case 'image/png':
            $srcImg = @imagecreatefrompng($tmpPath);
            break;
        case 'image/webp':
            $srcImg = @imagecreatefromwebp($tmpPath);
            break;
        case 'image/gif':
            $srcImg = @imagecreatefromgif($tmpPath);
            break;
        default:
            return false;
    }

    if (!$srcImg) {
        return false;
    }

    // Preserve transparency for PNG / WebP / GIF
    imagepalettetotruecolor($srcImg);
    imagealphablending($srcImg, false);
    imagesavealpha($srcImg, true);

    $newFileName = $prefix . '_' . time() . '_' . rand(1000, 9999) . '.webp';
    $destPath = $targetDir . $newFileName;

    $saved = @imagewebp($srcImg, $destPath, $quality);
    imagedestroy($srcImg);

    return $saved ? $newFileName : false;
}

/**
 * Generate Next Quotation Number
 * Format: QT/0001
 * 
 * @param string $prefix Prefix for quotation number (default: 'QT')
 * @param int $padLength Padding length (default: 4)
 * @return string
 */
function generate_quotation_no(string $prefix = 'QT', int $padLength = 4): string
{
    $countRow = db_row("SELECT COUNT(*) as cnt FROM quotation");
    $nextNumber = ((int)($countRow['cnt'] ?? 0)) + 1;
    $quotationNo = $prefix . '/' . str_pad($nextNumber, $padLength, '0', STR_PAD_LEFT);

    while (db_row("SELECT id FROM quotation WHERE quotation_no = '" . db_escape($quotationNo) . "' LIMIT 1")) {
        $nextNumber++;
        $quotationNo = $prefix . '/' . str_pad($nextNumber, $padLength, '0', STR_PAD_LEFT);
    }

    return $quotationNo;
}

/**
 * Generate Next Order / Purchase (PI) Number
 * Format: PI/0001
 * 
 * @param string $prefix Prefix for order number (default: 'PI')
 * @param int $padLength Padding length (default: 4)
 * @return string
 */
function generate_order_no(string $prefix = 'PI', int $padLength = 4): string
{
    $countRow = db_row("SELECT COUNT(*) as cnt FROM orders");
    $nextNumber = ((int)($countRow['cnt'] ?? 0)) + 1;
    $orderNo = $prefix . '/' . str_pad($nextNumber, $padLength, '0', STR_PAD_LEFT);

    while (db_row("SELECT id FROM orders WHERE order_no = '" . db_escape($orderNo) . "' LIMIT 1")) {
        $nextNumber++;
        $orderNo = $prefix . '/' . str_pad($nextNumber, $padLength, '0', STR_PAD_LEFT);
    }

    return $orderNo;
}

/**
 * Alias for generating purchase / purchase order number
 */
function generate_purchase_no(string $prefix = 'PI', int $padLength = 4): string
{
    return generate_order_no($prefix, $padLength);
}

/**
 * Generate Next Complain Number
 * Format: #COMP/001 or #COMP/005
 * 
 * @param string $prefix Prefix for complain number (default: '#COMP')
 * @param int $padLength Padding length (default: 3)
 * @return string
 */
function generate_complain_no(string $prefix = '#COMP', int $padLength = 3): string
{
    $countRow = db_row("SELECT COUNT(*) as cnt FROM complain");
    $nextNumber = ((int)($countRow['cnt'] ?? 0)) + 1;
    $complainNo = $prefix . '/' . str_pad($nextNumber, $padLength, '0', STR_PAD_LEFT);

    while (db_row("SELECT id FROM complain WHERE complain_no = '" . db_escape($complainNo) . "' LIMIT 1")) {
        $nextNumber++;
        $complainNo = $prefix . '/' . str_pad($nextNumber, $padLength, '0', STR_PAD_LEFT);
    }

    return $complainNo;
}

function getLeaveCategory(): array
{
    return [
        '1' => 'Full Day',
        '2' => 'First Half',
        '3' => 'Second Half'
    ];
}

function getExpenseType(): array
{
    return [
        '1' => 'General',
        '2' => 'KiloMeter',
        '3' => 'Food'
    ];
}

/**
 * Generate Next State-wise Client Code
 * Format: GJ1, GJ2... GJ10, GJ11 (or RJ1, MP1, UP1...)
 * 
 * @param int|string $stateIdOrName State ID or State Name
 * @return array ['client_code' => string, 'prefix' => string]
 */
function generate_client_code($stateIdOrName = 0): array
{
    $prefix = 'CL';
    $stateName = '';

    if (is_numeric($stateIdOrName) && (int)$stateIdOrName > 0) {
        $stId = (int)$stateIdOrName;
        $stRow = db_row("SELECT name FROM state WHERE id = $stId LIMIT 1");
        $stateName = trim($stRow['name'] ?? '');
    } elseif (is_string($stateIdOrName)) {
        $stateName = trim($stateIdOrName);
    }

    if (!empty($stateName)) {
        if (stripos($stateName, 'gujarat') !== false) {
            $prefix = 'GJ';
        } elseif (stripos($stateName, 'rajasthan') !== false) {
            $prefix = 'RJ';
        } elseif (stripos($stateName, 'madhyapradesh') !== false || stripos($stateName, 'madhya') !== false) {
            $prefix = 'MP';
        } elseif (stripos($stateName, 'utarpradesh') !== false || stripos($stateName, 'uttar') !== false) {
            $prefix = 'UP';
        } elseif (stripos($stateName, 'maharashtra') !== false) {
            $prefix = 'MH';
        } else {
            $clean = preg_replace('/[^A-Za-z]/', '', $stateName);
            $prefix = strtoupper(substr($clean, 0, 2)) ?: 'CL';
        }
    }

    // Find highest numeric suffix for this prefix in customer table
    $prefixEsc = db_escape($prefix);
    $existingCodes = db_rows("SELECT client_code FROM customer WHERE client_code LIKE '{$prefixEsc}%'");

    $maxNum = 0;
    foreach ($existingCodes as $r) {
        $cCode = trim($r['client_code'] ?? '');
        if (preg_match('/^' . preg_quote($prefix, '/') . '([0-9]+)$/i', $cCode, $matches)) {
            $num = (int)$matches[1];
            if ($num > $maxNum) {
                $maxNum = $num;
            }
        }
    }

    $nextNum = $maxNum + 1;
    $nextCode = $prefix . $nextNum;

    // Safety loop to ensure uniqueness
    while (db_row("SELECT id FROM customer WHERE client_code = '" . db_escape($nextCode) . "' LIMIT 1")) {
        $nextNum++;
        $nextCode = $prefix . $nextNum;
    }

    return [
        'client_code' => $nextCode,
        'prefix'      => $prefix
    ];
}

/**
 * Advance Expense Types
 * 1 => Advance Brand Approval Expense
 * 2 => Advance Travelling Expense
 * 
 * @return array
 */
function getAdvanceExpenseTypes(): array
{
    return [
        '1' => 'Advance Brand Approval Expense',
        '2' => 'Advance Travelling Expense'
    ];
}

require_once __DIR__ . '/access.php';
