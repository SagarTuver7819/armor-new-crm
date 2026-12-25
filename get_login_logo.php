<?php
require_once __DIR__ . '/conn/db.php';
require_once __DIR__ . '/conn/dbqry.php';

header('Content-Type: application/json');

$login = trim($_POST['login'] ?? ($_GET['login'] ?? ''));

if (empty($login)) {
    echo json_encode([
        'status' => false,
        'logo'   => null
    ]);
    exit;
}

$loginEsc = mysqli_real_escape_string($conn, $login);

// 1. Check if user exists by email or username
$user = db_row("SELECT id, user_type FROM users WHERE email = '$loginEsc' OR username = '$loginEsc' LIMIT 1");

$logoUrl = null;
$companyName = null;

if (!empty($user)) {
    $userType = $user['user_type'] ?? '';

    if (in_array($userType, ['admin', 'superadmin'], true)) {
        // Admin Branding
        $adminUser = db_row("SELECT login_logo, header_logo FROM users WHERE user_type IN ('admin', 'superadmin') AND (login_logo IS NOT NULL OR header_logo IS NOT NULL) ORDER BY id ASC LIMIT 1");
        if (!empty($adminUser['login_logo']) && file_exists(BASE_PATH . '/uploads/system/' . $adminUser['login_logo'])) {
            $logoUrl = SITE_URL . 'uploads/system/' . $adminUser['login_logo'];
        } elseif (!empty($adminUser['header_logo']) && file_exists(BASE_PATH . '/uploads/system/' . $adminUser['header_logo'])) {
            $logoUrl = SITE_URL . 'uploads/system/' . $adminUser['header_logo'];
        } else {
            $logoUrl = SITE_URL . 'assets/image/crm_logo.png';
        }
        $companyName = 'Admin';
    } else {
        // Company Branding: check company_setting > company > Admin/System default
        $compSetting = db_row("SELECT company_name, login_logo, dashboard_logo FROM company_setting ORDER BY id ASC LIMIT 1");
        $companyName = !empty($compSetting['company_name']) ? $compSetting['company_name'] : 'Armor Steel Industries Private Limited';

        if (!empty($compSetting['login_logo'])) {
            if (file_exists(BASE_PATH . '/uploads/system/' . $compSetting['login_logo'])) {
                $logoUrl = SITE_URL . 'uploads/system/' . $compSetting['login_logo'];
            } elseif (file_exists(BASE_PATH . '/uploads/company/' . $compSetting['login_logo'])) {
                $logoUrl = SITE_URL . 'uploads/company/' . $compSetting['login_logo'];
            }
        } elseif (!empty($compSetting['dashboard_logo'])) {
            if (file_exists(BASE_PATH . '/uploads/system/' . $compSetting['dashboard_logo'])) {
                $logoUrl = SITE_URL . 'uploads/system/' . $compSetting['dashboard_logo'];
            } elseif (file_exists(BASE_PATH . '/uploads/company/' . $compSetting['dashboard_logo'])) {
                $logoUrl = SITE_URL . 'uploads/company/' . $compSetting['dashboard_logo'];
            }
        } else {
            // Fallback to Admin login logo or default CRM logo
            $adminUser = db_row("SELECT login_logo, header_logo FROM users WHERE user_type IN ('admin', 'superadmin') AND (login_logo IS NOT NULL OR header_logo IS NOT NULL) ORDER BY id ASC LIMIT 1");
            if (!empty($adminUser['login_logo']) && file_exists(BASE_PATH . '/uploads/system/' . $adminUser['login_logo'])) {
                $logoUrl = SITE_URL . 'uploads/system/' . $adminUser['login_logo'];
            } elseif (!empty($adminUser['header_logo']) && file_exists(BASE_PATH . '/uploads/system/' . $adminUser['header_logo'])) {
                $logoUrl = SITE_URL . 'uploads/system/' . $adminUser['header_logo'];
            } else {
                $logoUrl = SITE_URL . 'assets/image/crm_logo.png';
            }
        }
    }
}

if (!empty($logoUrl)) {
    echo json_encode([
        'status'       => true,
        'logo'         => $logoUrl,
        'company_name' => $companyName
    ]);
} else {
    echo json_encode([
        'status' => false,
        'logo'   => null
    ]);
}
exit;
