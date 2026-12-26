<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

$tbl = 'customer';

// ========================================================
// CUSTOMER FOLLOW-UP ACTIONS
// ========================================================
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// 1. Get Customer Follow-ups (General or Payment)
if ($action === 'get_customer_followups') {
    header('Content-Type: application/json');
    $customer_id = isset($_GET['customer_id']) ? (int)decrypt_id($_GET['customer_id']) : 0;
    if ($customer_id <= 0 && isset($_GET['raw_customer_id'])) {
        $customer_id = (int)$_GET['raw_customer_id'];
    }

    if ($customer_id <= 0) {
        echo json_encode(['status' => false, 'message' => 'Invalid customer ID', 'data' => []]);
        exit;
    }

    $followup_type = trim($_GET['followup_type'] ?? 'customer');
    if ($followup_type === 'payment' || $followup_type === 'customer payment') {
        $typeCondition = "f.followup_type = 'customer payment'";
    } else {
        $typeCondition = "(f.followup_type = 'customer' OR f.followup_type IS NULL OR f.followup_type = '')";
    }

    $cMeta = db_row("SELECT COALESCE(c.firm_name, c.person_name, '-') AS customer_name,
                            COALESCE(u.name, '-') AS sales_person_name
                     FROM customer c
                     LEFT JOIN users u ON u.id = c.sales_officer_id
                     WHERE c.id = " . $customer_id . " LIMIT 1");

    $sql = "SELECT f.*, 
                   ft.name AS through_name, 
                   fs.name AS status_name, 
                   fs.color AS status_color,
                   fr.name AS followup_reason_name,
                   u.name AS created_by_name,
                   sp.name AS sales_person_name,
                   COALESCE(c.firm_name, c.person_name, '-') AS customer_name
            FROM followup f
            LEFT JOIN followup_through ft ON ft.id = f.followup_through_id
            LEFT JOIN followup_status fs ON fs.id = f.followup_status_id
            LEFT JOIN followup_reason fr ON fr.id = f.followup_reason_id
            LEFT JOIN users u ON u.id = f.created_by
            LEFT JOIN users sp ON sp.id = f.sales_person_id
            LEFT JOIN customer c ON c.id = f.customer_id
            WHERE f.customer_id = " . $customer_id . " AND $typeCondition
            ORDER BY f.id DESC";

    $records = db_rows($sql) ?: [];
    $formatted = [];
    foreach ($records as $r) {
        $formatted[] = [
            'id' => (int)$r['id'],
            'followup_date' => !empty($r['followup_date']) ? date('d-m-Y g:i A', strtotime($r['followup_date'])) : '-',
            'raw_followup_date' => !empty($r['followup_date']) ? $r['followup_date'] : '',
            'followup_through_id' => (int)($r['followup_through_id'] ?? 0),
            'through_name' => $r['through_name'] ?? '-',
            'followup_status_id' => (int)($r['followup_status_id'] ?? 0),
            'status_name' => $r['status_name'] ?? '-',
            'status_color' => !empty($r['status_color']) ? $r['status_color'] : '#6c757d',
            'description' => $r['description'] ?? '',
            'response' => $r['response'] ?? '',
            'response_date' => !empty($r['response_date']) ? date('d-m-Y g:i A', strtotime($r['response_date'])) : '',
            'raw_response_date' => !empty($r['response_date']) ? $r['response_date'] : '',
            'followup_action' => $r['followup_action'] ?? '',
            'followup_reason_name' => $r['followup_reason_name'] ?? '',
            'created_by' => $r['created_by_name'] ?? 'Admin',
            'created_at' => !empty($r['created_at']) ? date('d-m-Y g:i A', strtotime($r['created_at'])) : '-',
            'customer_name' => $r['customer_name'] ?? '-',
            'sales_person_name' => $r['sales_person_name'] ?? '-'
        ];
    }

    echo json_encode([
        'status' => true,
        'data' => $formatted,
        'customer_meta' => [
            'customer_name' => $cMeta['customer_name'] ?? '-',
            'sales_person_name' => $cMeta['sales_person_name'] ?? '-'
        ]
    ]);
    exit;
}

// 2. Save Customer Follow-up (Insert or Update)
if ($action === 'save_customer_followup') {
    requirePermissionJson('customer', 'adds');
    header('Content-Type: application/json');
    $rawCId = $_POST['customer_id'] ?? '';
    $customer_id = (int)decrypt_id($rawCId);
    if ($customer_id <= 0 && is_numeric($rawCId)) {
        $customer_id = (int)$rawCId;
    }

    if ($customer_id <= 0) {
        echo json_encode(['status' => false, 'message' => 'Please select a valid customer.']);
        exit;
    }

    $customer = db_row("SELECT id, sales_officer_id, firm_name, person_name FROM customer WHERE id = " . $customer_id . " LIMIT 1");
    if (!$customer) {
        echo json_encode(['status' => false, 'message' => 'Customer not found.']);
        exit;
    }

    $followup_id = !empty($_POST['followup_id']) ? (int)$_POST['followup_id'] : 0;
    $description = !empty($_POST['description']) ? trim($_POST['description']) : '';
    $followup_through_id = !empty($_POST['followup_through_id']) ? (int)$_POST['followup_through_id'] : 0;
    $raw_f_date = !empty($_POST['followup_date']) ? trim($_POST['followup_date']) : '';
    $followup_date = !empty($raw_f_date) ? date('Y-m-d H:i:s', strtotime($raw_f_date)) : date('Y-m-d H:i:s');
    $followup_status_id = !empty($_POST['followup_status_id']) ? (int)$_POST['followup_status_id'] : 0;

    if (empty($description)) {
        echo json_encode(['status' => false, 'message' => 'Please enter description.']);
        exit;
    }
    if ($followup_through_id <= 0) {
        echo json_encode(['status' => false, 'message' => 'Please select followup through.']);
        exit;
    }
    if (empty($followup_date)) {
        echo json_encode(['status' => false, 'message' => 'Please select followup date.']);
        exit;
    }
    if ($followup_status_id <= 0) {
        echo json_encode(['status' => false, 'message' => 'Please select followup status.']);
        exit;
    }

    $userId = $_SESSION['user_id'] ?? 1;
    $salesPersonId = (int)($customer['sales_officer_id'] ?? 0);
    $submittedType = trim($_POST['followup_type'] ?? 'customer');
    $followup_type_val = ($submittedType === 'payment' || $submittedType === 'customer payment') ? 'customer payment' : 'customer';

    $followup_date_sql = !empty($followup_date) ? "'" . db_escape($followup_date) . "'" : "NULL";
    $desc_sql = "'" . db_escape($description) . "'";

    if ($followup_id > 0) {
        // Edit existing follow-up
        requirePermissionJson('customer', 'updates');
        $updateSql = "UPDATE followup SET 
                        description = $desc_sql,
                        followup_through_id = $followup_through_id,
                        followup_date = $followup_date_sql,
                        followup_status_id = $followup_status_id,
                        updated_by = $userId,
                        updated_at = NOW()
                      WHERE id = $followup_id AND customer_id = $customer_id";
        $saved = db_query($updateSql);
        $successMsg = ($followup_type_val === 'customer payment' ? 'Payment follow-up' : 'Follow-up') . ' updated successfully.';
    } else {
        // Add new follow-up
        $followup_type_sql = "'" . db_escape($followup_type_val) . "'";
        $entry_type_sql = "'adminpanel'";

        $insertSql = "INSERT INTO followup (
                        quotation_id, customer_id, sales_person_id, description, 
                        followup_through_id, followup_date, followup_status_id, 
                        followup_type, entry_type, status, created_by, updated_by
                      ) VALUES (
                        0, $customer_id, $salesPersonId, $desc_sql,
                        $followup_through_id, $followup_date_sql, $followup_status_id,
                        $followup_type_sql, $entry_type_sql, 1, $userId, $userId
                      )";
        $saved = db_query($insertSql);
        $successMsg = ($followup_type_val === 'customer payment' ? 'Payment follow-up' : 'Follow-up') . ' saved successfully.';
    }

    if ($saved) {
        echo json_encode([
            'status' => true,
            'message' => $successMsg
        ]);
    } else {
        echo json_encode([
            'status' => false,
            'message' => 'Failed to save follow-up. Please try again.'
        ]);
    }
    exit;
}

// 3. Save Customer Follow-up Response & Action
if ($action === 'save_customer_followup_response') {
    requirePermissionJson('customer', 'updates');
    header('Content-Type: application/json');
    $followup_id = !empty($_POST['followup_id']) ? (int)$_POST['followup_id'] : 0;
    $response_desc = !empty($_POST['response_description']) ? trim($_POST['response_description']) : '';
    $followup_action = !empty($_POST['followup_action']) ? trim($_POST['followup_action']) : 'next_followup';
    $followup_reason_id = !empty($_POST['followup_reason_id']) ? (int)$_POST['followup_reason_id'] : 0;
    $followup_status_id = !empty($_POST['followup_status_id']) ? (int)$_POST['followup_status_id'] : 0;

    if ($followup_id <= 0) {
        echo json_encode(['status' => false, 'message' => 'Invalid follow-up ID.']);
        exit;
    }
    if (empty($response_desc)) {
        echo json_encode(['status' => false, 'message' => 'Please enter response description.']);
        exit;
    }
    if (!in_array($followup_action, ['end_followup', 'next_followup'], true)) {
        echo json_encode(['status' => false, 'message' => 'Please select a valid follow-up action.']);
        exit;
    }

    $endFollowupFieldsSql = '';
    if ($followup_action === 'end_followup') {
        if ($followup_reason_id <= 0 || $followup_status_id <= 0) {
            echo json_encode(['status' => false, 'message' => 'Please select follow-up reason and status.']);
            exit;
        }

        $reason = db_row("SELECT id FROM followup_reason WHERE id = $followup_reason_id AND status = 1 LIMIT 1");
        $status = db_row("SELECT id FROM followup_status WHERE id = $followup_status_id AND status = 1 LIMIT 1");
        if (!$reason || !$status) {
            echo json_encode(['status' => false, 'message' => 'Selected follow-up reason or status is invalid.']);
            exit;
        }

        $endFollowupFieldsSql = ",
                    followup_reason_id = $followup_reason_id,
                    followup_status_id = $followup_status_id";
    }

    $resp_esc = "'" . db_escape($response_desc) . "'";
    $action_esc = "'" . db_escape($followup_action) . "'";
    $userId = $_SESSION['user_id'] ?? 1;

    $raw_resp_date = !empty($_POST['response_date']) ? trim($_POST['response_date']) : '';
    $resp_date_sql = !empty($raw_resp_date) ? "'" . date('Y-m-d H:i:s', strtotime($raw_resp_date)) . "'" : "NOW()";

    $updateSql = "UPDATE followup SET 
                    response = $resp_esc,
                    response_date = $resp_date_sql,
                    followup_action = $action_esc,
                    updated_by = $userId,
                    updated_at = NOW()
                    $endFollowupFieldsSql
                  WHERE id = $followup_id";
    $saved = db_query($updateSql);

    if ($saved) {
        echo json_encode([
            'status' => true,
            'message' => 'Response saved successfully.',
            'followup_action' => $followup_action
        ]);
    } else {
        echo json_encode(['status' => false, 'message' => 'Failed to save response.']);
    }
    exit;
}

// 4. Delete Customer Follow-up
if ($action === 'delete_customer_followup') {
    requirePermissionJson('customer', 'deletes');
    header('Content-Type: application/json');
    $followup_id = !empty($_POST['followup_id']) ? (int)$_POST['followup_id'] : 0;
    if ($followup_id <= 0) {
        echo json_encode(['status' => false, 'message' => 'Invalid follow-up ID.']);
        exit;
    }

    $deleted = db_query("DELETE FROM followup WHERE id = $followup_id");
    if ($deleted) {
        echo json_encode(['status' => true, 'message' => 'Follow-up deleted successfully.']);
    } else {
        echo json_encode(['status' => false, 'message' => 'Failed to delete follow-up.']);
    }
    exit;
}

if (isset($_POST['action']) && $_POST['action'] === 'change_system_user_password') {
    header('Content-Type: application/json');

    if (!hasPermission('customer', 'updates') && !hasPermission('team-person', 'updates')) {
        echo json_encode(['status' => false, 'message' => 'Permission denied.']);
        exit;
    }

    $rawId = $_POST['customer_id'] ?? 0;
    $custId = is_numeric($rawId) ? (int)$rawId : decrypt_id($rawId);
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($custId <= 0) {
        echo json_encode(['status' => false, 'message' => 'Invalid customer ID.']);
        exit;
    }

    $systemUser = db_row("SELECT id FROM users WHERE customer_id = $custId ORDER BY id ASC LIMIT 1");
    if (!$systemUser) {
        echo json_encode(['status' => false, 'message' => 'No system user is linked to this customer.']);
        exit;
    }

    if (strlen($newPassword) < 8 || strlen($newPassword) > 12 || !preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,12}$/', $newPassword)) {
        echo json_encode(['status' => false, 'message' => 'Password must be 8-12 characters and contain at least one uppercase letter, one lowercase letter, and one number.']);
        exit;
    }

    if ($newPassword !== $confirmPassword) {
        echo json_encode(['status' => false, 'message' => 'New password and confirm password do not match.']);
        exit;
    }

    $hashedPassword = db_escape(password_hash($newPassword, PASSWORD_BCRYPT));
    if (db_query("UPDATE users SET password = '$hashedPassword', updated_at = NOW() WHERE id = " . (int)$systemUser['id'] . " AND customer_id = $custId")) {
        echo json_encode(['status' => true, 'message' => 'Customer system user password updated successfully.']);
    } else {
        echo json_encode(['status' => false, 'message' => 'Failed to update customer system user password. ' . mysqli_error($conn)]);
    }
    exit;
}

// Handle Add System User from Customer
if (isset($_POST['action']) && $_POST['action'] === 'add_system_user') {
    header('Content-Type: application/json');

    if (!hasPermission('customer', 'adds') && !hasPermission('team-person', 'adds')) {
        echo json_encode(['status' => false, 'message' => 'Permission denied.']);
        exit;
    }

    $rawId = $_POST['customer_id'] ?? 0;
    $custId = is_numeric($rawId) ? (int)$rawId : decrypt_id($rawId);

    if ($custId <= 0) {
        echo json_encode(['status' => false, 'message' => 'Invalid customer ID.']);
        exit;
    }

    $customer = db_row("SELECT * FROM customer WHERE id = $custId LIMIT 1");
    if (!$customer) {
        echo json_encode(['status' => false, 'message' => 'Customer record not found.']);
        exit;
    }

    $personName = trim($customer['person_name'] ?? '');
    if ($personName === '') {
        $personName = trim($customer['firm_name'] ?? 'Customer');
    }

    $mobileNo = trim($customer['mobile_no'] ?? '');
    if ($mobileNo === '') {
        echo json_encode(['status' => false, 'message' => 'Customer does not have a mobile number to set as password.']);
        exit;
    }

    $email = trim($customer['email'] ?? '');
    if ($email === '') {
        $email = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $personName)) . '_' . $custId . '@customer.local';
    }

    $systemUserType = !empty($customer['is_channel_partner']) ? 'Channel Partner' : 'Customer';
    $systemUserTypeEsc = db_escape($systemUserType);

    // 1. Resolve the user type for this customer.
    $userTypeRow = db_row("SELECT id, name FROM user_type WHERE LOWER(name) = LOWER('$systemUserTypeEsc') LIMIT 1");
    if (!$userTypeRow) {
        if (!db_query("INSERT INTO user_type (name, status, created_by, created_at, updated_at) VALUES ('$systemUserTypeEsc', 1, " . (getCurrentUserId() ?: 1) . ", NOW(), NOW())")) {
            echo json_encode(['status' => false, 'message' => 'Failed to create user type. ' . mysqli_error($conn)]);
            exit;
        }
        $userTypeId = db_insert_id();
    } else {
        $userTypeId = (int)$userTypeRow['id'];
    }

    // 2. Resolve the matching role.
    $roleNameEsc = db_escape($systemUserType);
    $roleRow = db_row("SELECT id, name FROM roles WHERE LOWER(name) = LOWER('$roleNameEsc') LIMIT 1");
    if (!$roleRow) {
        if (!db_query("INSERT INTO roles (name, status, created_by, created_at, updated_at) VALUES ('$roleNameEsc', 1, " . (getCurrentUserId() ?: 1) . ", NOW(), NOW())")) {
            echo json_encode(['status' => false, 'message' => 'Failed to create role. ' . mysqli_error($conn)]);
            exit;
        }
        $roleId = db_insert_id();
    } else {
        $roleId = (int)$roleRow['id'];
    }

    // 3. Resolve Username: Person Name (with uniqueness fallback)
    $baseUsername = trim($personName);
    $finalUsername = $baseUsername;
    $suffix = 1;
    while (true) {
        $checkUser = db_row("SELECT id FROM users WHERE username = '" . db_escape($finalUsername) . "' LIMIT 1");
        if (!$checkUser) {
            break;
        }
        $finalUsername = $baseUsername . '_' . $suffix;
        $suffix++;
    }

    // 4. Check if user already exists with this email or mobile_no
    $existingUser = db_row("SELECT id, name, username FROM users WHERE email = '" . db_escape($email) . "' OR (mobile_no = '" . db_escape($mobileNo) . "' AND mobile_no != '') LIMIT 1");
    if ($existingUser) {
        echo json_encode([
            'status'  => false,
            'message' => "A system user already exists with this mobile or email (Username: " . htmlspecialchars($existingUser['username']) . ")."
        ]);
        exit;
    }

    // 5. Hash password: Customer Mobile Number
    $hashedPassword = password_hash($mobileNo, PASSWORD_BCRYPT);

    $currentAdminId = getCurrentUserId() ?: 1;
    $nameEsc        = db_escape($personName);
    $usernameEsc    = db_escape($finalUsername);
    $emailEsc       = db_escape($email);
    $mobileEsc      = db_escape($mobileNo);
    $addressEsc     = db_escape($customer['address'] ?? '');
    $countryId      = (int)($customer['country_id'] ?? 0);
    $stateId        = (int)($customer['state_id'] ?? 0);
    $cityId         = (int)($customer['city_id'] ?? 0);
    $ip             = getClientIp();

    $insertSql = "INSERT INTO users (
                    customer_id, role_id, designation_id, reporting_to, name, username, email, password,
                    mobile_no, country_id, state_id, city_id, address, user_type, ip_address,
                    status, created_by, created_at, updated_at
                  ) VALUES (
                    $custId, $roleId, 0, 0, '$nameEsc', '$usernameEsc', '$emailEsc', '$hashedPassword',
                    '$mobileEsc', $countryId, $stateId, $cityId, '$addressEsc', '$userTypeId', '$ip',
                    1, $currentAdminId, NOW(), NOW()
                  )";

    if (db_query($insertSql)) {
        echo json_encode([
            'status'  => true,
            'message' => "Customer successfully added as System User!<br><strong>Username:</strong> " . htmlspecialchars($finalUsername) . "<br><strong>Password:</strong> " . htmlspecialchars($mobileNo)
        ]);
        exit;
    } else {
        echo json_encode([
            'status'  => false,
            'message' => 'Failed to create system user. ' . mysqli_error($conn)
        ]);
        exit;
    }
}

$canEdit   = hasPermission('customer', 'updates');
$canDelete = hasPermission('customer', 'deletes');

$searchColumns = [
    'cn.name',
    's.name',
    'ci.name',
    'c.pincode',
    'c.client_code',
    'u.name',
    'c.firm_name',
    'c.person_name',
    'c.gst_no',
    'c.mobile_no',
    'c.email',
    'cat.name',
    'c.turnover',
    'c.turnover_year',
    'z.name'
];

$columns = [
    0  => null,
    1  => "CONCAT(IFNULL(cn.name,''), ' ', IFNULL(s.name,''), ' ', IFNULL(ci.name,''))",
    2  => 'c.pincode',
    3  => 'c.client_code',
    4  => 'u.name',
    5  => 'c.firm_name',
    6  => 'c.company_establish_date',
    7  => 'c.person_name',
    8  => 'c.owner_dob',
    9  => 'c.marriage_anniversary_date',
    10 => 'c.gst_no',
    11 => 'c.mobile_no',
    12 => 'c.email',
    13 => 'cat.name',
    14 => 'c.turnover',
    15 => 'c.turnover_year',
    16 => 'z.name',
    17 => null,
    18 => 'c.created_at',
    19 => 'c.status',
    20 => null
];

$joins = "LEFT JOIN users u ON u.id = c.sales_officer_id
          LEFT JOIN (SELECT customer_id, MIN(id) AS system_user_id FROM users WHERE customer_id IS NOT NULL AND customer_id > 0 GROUP BY customer_id) cu ON cu.customer_id = c.id
          LEFT JOIN country cn ON cn.id = c.country_id
          LEFT JOIN state s ON s.id = c.state_id
          LEFT JOIN city ci ON ci.id = c.city_id
          LEFT JOIN category cat ON cat.id = c.category_id
          LEFT JOIN zone z ON z.id = c.zone_id";

$select = "c.*, u.name AS sales_officer_name, cu.system_user_id, cn.name AS country_name, s.name AS state_name, ci.name AS city_name, cat.name AS category_name, z.name AS zone_name";

handle_datatable([
    'table'                => "$tbl c",
    'joins'                => $joins,
    'select'               => $select,
    'search_columns'       => $searchColumns,
    'order_columns'        => $columns,
    'default_order_column' => 'c.id',
    'default_order_dir'    => 'DESC',
    'row_callback'         => function ($row, $srNo) use ($tbl, $canEdit, $canDelete) {
        $encId = encrypt_id($row['id']);

        $canAddQuotation = hasPermission('quotation', 'adds');
        $canAddUser = hasPermission('team-person', 'adds') || hasPermission('customer', 'adds');
        $canChangeUserPassword = hasPermission('team-person', 'updates') || hasPermission('customer', 'updates');
        $custNameEsc = htmlspecialchars($row['person_name'] ?: ($row['firm_name'] ?? 'Customer'), ENT_QUOTES);
        $extraItems = '';

        // Follow Up Option
        $extraItems .= '<li>
            <a class="dropdown-item text-secondary fw-semibold btn-customer-followup" href="javascript:void(0);" data-id="' . $encId . '" data-name="' . $custNameEsc . '">
               <i data-lucide="calendar-clock" class="fs-14"></i> Follow Up
            </a>
        </li>';

        // Payment Follow Up Option
        $extraItems .= '<li>
            <a class="dropdown-item text-success fw-semibold btn-customer-payment-followup" href="javascript:void(0);" data-id="' . $encId . '" data-name="' . $custNameEsc . '">
               <i data-lucide="banknote" class="fs-14"></i> Payment Follow Up
            </a>
        </li>';

        if ($canAddQuotation) {
            $extraItems .= '<li>
                <a class="dropdown-item text-info fw-semibold" href="' . SITE_URL . 'quotation/add?customer_id=' . $encId . '">
                   <i data-lucide="file-plus-2" class="fs-14"></i> Quotation
                </a>
            </li>';
        }
        if ($canAddUser && empty($row['system_user_id'])) {
            $isChannelPartner = !empty($row['is_channel_partner']) ? 1 : 0;
            $extraItems .= '<li>
                <a class="dropdown-item text-info fw-semibold btn-add-system-user" href="javascript:void(0);" data-id="' . $encId . '" data-name="' . $custNameEsc . '" data-is-channel-partner="' . $isChannelPartner . '">
                   <i data-lucide="user-plus" class="fs-14"></i> Add System User
                </a>
            </li>';
        } elseif ($canChangeUserPassword && !empty($row['system_user_id'])) {
            $extraItems .= '<li>
                <a class="dropdown-item text-warning fw-semibold btn-change-system-user-password" href="javascript:void(0);" data-id="' . $encId . '">
                   <i data-lucide="key-round" class="fs-14"></i> Change Password
                </a>
            </li>';
        }

        $formatGridDate = function ($value) {
            if (empty($value) || $value === '0000-00-00') {
                return '-';
            }
            $ts = strtotime($value);
            return $ts ? date('d-m-Y', $ts) : '-';
        };

        $displayText = function ($value) {
            $value = trim((string)($value ?? ''));
            return $value !== '' ? htmlspecialchars($value) : '-';
        };

        $locationHtml = '<div class="customer-location-col">'
            . '<div><span class="customer-location-label">Country:</span> ' . $displayText($row['country_name'] ?? '') . '</div>'
            . '<div><span class="customer-location-label">State:</span> ' . $displayText($row['state_name'] ?? '') . '</div>'
            . '<div><span class="customer-location-label">City:</span> ' . $displayText($row['city_name'] ?? '') . '</div>'
            . '</div>';

        // Image Path Column
        $imgHtml = '<div class="customer-table-img-placeholder"><i data-lucide="user" class="fs-18"></i></div>';
        if (!empty($row['image'])) {
            $imgPath = BASE_PATH . '/uploads/customer/' . $row['image'];
            if (file_exists($imgPath)) {
                $imgUrl = SITE_URL . 'uploads/customer/' . $row['image'];
                $imgHtml = '<a href="javascript:void(0);" class="btn-preview-customer-img" data-url="' . $imgUrl . '" data-name="' . $custNameEsc . '" title="View Image">
                    <img src="' . $imgUrl . '" alt="Customer" class="customer-table-img-thumb">
                </a>';
            }
        }

        // Customer Create Date
        $createDateHtml = '-';
        if (!empty($row['created_at'])) {
            $createDateHtml = date('d-m-Y', strtotime($row['created_at'])) . '<br><small class="text-muted">' . date('h:i:s a', strtotime($row['created_at'])) . '</small>';
        }

        return [
            $srNo,
            $locationHtml,
            $displayText($row['pincode'] ?? ''),
            $displayText($row['client_code'] ?? ''),
            $displayText($row['sales_officer_name'] ?? ''),
            '<strong>' . $displayText($row['firm_name'] ?? '') . '</strong>',
            $formatGridDate($row['company_establish_date'] ?? ''),
            $displayText($row['person_name'] ?? ''),
            $formatGridDate($row['owner_dob'] ?? ''),
            $formatGridDate($row['marriage_anniversary_date'] ?? ''),
            $displayText($row['gst_no'] ?? ''),
            $displayText($row['mobile_no'] ?? ''),
            $displayText($row['email'] ?? ''),
            $displayText($row['category_name'] ?? ''),
            $displayText($row['turnover'] ?? ''),
            $displayText($row['turnover_year'] ?? ''),
            $displayText($row['zone_name'] ?? ''),
            $imgHtml,
            $createDateHtml,
            dt_status_switch($encId, $row['status'], $tbl, true),
            dt_action_dropdown($encId, $tbl, [
                'can_edit'     => $canEdit,
                'can_delete'   => $canDelete,
                'is_encrypted' => true,
                'view_url'     => SITE_URL . 'customer/view/' . $encId,
                'edit_url'     => SITE_URL . 'customer/edit/' . $encId,
                'extra_items'  => $extraItems
            ])
        ];
    }
]);
