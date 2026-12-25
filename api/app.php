<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../conn/db.php';
require_once __DIR__ . '/../conn/dbqry.php';
require_once __DIR__ . '/../conn/helper.php';

function apiResponse($status, $message, $data = [])
{
    http_response_code($status);
    echo json_encode([
        'status'  => $status === 200,
        'message' => $message,
        'data'    => $data
    ]);
    exit;
}


$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

if ($action === 'login') {
    if ($method !== 'POST') {
        apiResponse(405, 'Only POST method is allowed.');
    }

    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $login = trim($input['username'] ?? ($input['login'] ?? ($input['email'] ?? '')));
    $password = $input['password'] ?? '';

    if ($login === '' || $password === '') {
        apiResponse(400, 'Username/Email and password are required.');
    }

    $loginEscaped = db_escape($login);

    $sql = "SELECT u.id, u.name, u.username, u.email, u.password, u.user_type, ut.name AS user_type_name, u.role_id, r.name AS role_name, u.app_key, u.status 
        FROM users u 
        LEFT JOIN roles r ON r.id = u.role_id 
        LEFT JOIN user_type ut ON (ut.id = u.user_type)
        WHERE (u.username = '$loginEscaped' OR u.email = '$loginEscaped') LIMIT 1";

    $user = db_row($sql);

    if (!$user) {
        apiResponse(401, 'Invalid username/email');
    }

    if (isset($user['status']) && (int)$user['status'] !== 1) {
        apiResponse(403, 'Your account is inactive. Please contact administrator.');
    }

    if (!password_verify($password, $user['password'])) {
        apiResponse(401, 'Invalid password.');
    }

    $token = bin2hex(random_bytes(32));
    $tokenEscaped = db_escape($token);
    $userId = (int)$user['id'];
    $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
    db_query("UPDATE users SET app_key = '$tokenEscaped', app_key_expires_at = '$expiresAt', updated_at = NOW() WHERE id = $userId");

    $roleName = $user['role_name'] ?? null;
    if (empty($roleName) && isAdminType($user['user_type'])) {
        $roleName = 'Admin';
    }
    $user['role'] = $roleName;

    $userTypeName = $user['user_type_name'] ?? null;
    if (empty($userTypeName)) {
        if (isAdminType($user['user_type'])) {
            $userTypeName = 'Admin';
        } else {
            $userTypeName = $user['user_type'];
        }
    }
    $user['user_type'] = $userTypeName;

    unset($user['password']);
    unset($user['app_key']);
    unset($user['role_id']);
    unset($user['role_name']);
    unset($user['user_type_name']);

    apiResponse(200, 'Login successful.', [
        'token' => $token,
        'expires_at' => $expiresAt,
        'user'  => $user
    ]);
}

function getBearerToken()
{
    $headers = null;
    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $headers = trim($_SERVER['HTTP_AUTHORIZATION']);
    } elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $headers = trim($_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
    } elseif (function_exists('apache_request_headers')) {
        $requestHeaders = apache_request_headers();
        $requestHeaders = array_combine(array_map('ucwords', array_keys($requestHeaders)), array_values($requestHeaders));
        if (isset($requestHeaders['Authorization'])) {
            $headers = trim($requestHeaders['Authorization']);
        }
    }

    if (!empty($headers) && preg_match('/Bearer\s+(.*)$/i', $headers, $matches)) {
        return trim($matches[1]);
    }

    return trim($_GET['token'] ?? ($_POST['token'] ?? ''));
}

function getAuthenticatedUser()
{
    $token = getBearerToken();
    if (empty($token)) {
        apiResponse(401, 'Authorization token is required.');
    }

    $tokenEscaped = db_escape($token);
    $user = db_row("SELECT id, name, username, email, user_type, role_id, app_key_expires_at, status 
                    FROM users 
                    WHERE app_key = '$tokenEscaped' LIMIT 1");

    if (!$user) {
        apiResponse(401, 'Invalid or expired token.');
    }

    if (isset($user['status']) && (int)$user['status'] !== 1) {
        apiResponse(403, 'User account is inactive.');
    }

    if (!empty($user['app_key_expires_at']) && strtotime($user['app_key_expires_at']) < time()) {
        apiResponse(401, 'Token has expired. Please login again.');
    }

    return $user;
}

if ($action === 'get_role') {
    if ($method !== 'GET') {
        apiResponse(405, 'Only GET method is allowed.');
    }

    $authUser = getAuthenticatedUser();
    $roleId = (int)($authUser['role_id'] ?? 0);

    $roleData = null;

    if (isAdminType($authUser['user_type'])) {
        $roleData = [
            'id' => 0,
            'name' => 'Admin',
            'user_type' => 'admin',
            'is_admin' => true,
            'permissions' => 'ALL'
        ];
    } else {
        $roleData = db_rows("SELECT id, name FROM roles WHERE status = 1 ORDER BY name ASC");
    }

    apiResponse(200, 'Role retrieved successfully.', [
        'user_id' => (int)$authUser['id'],
        'username' => $authUser['username'],
        'role' => $roleData
    ]);
}

if ($action === 'create_company') {
    if ($method !== 'POST') {
        apiResponse(405, 'Only POST method is allowed.');
    }

    $authUser = getAuthenticatedUser();
    $userId = (int)($authUser['id'] ?? 0);

    if (!isAdminType($authUser['user_type'])) {
        apiResponse(403, 'Only the Admin can create a company.');
    }

    $rawInput = file_get_contents('php://input');
    $jsonInput = json_decode($rawInput, true);
    $input = is_array($jsonInput) ? $jsonInput : $_POST;

    $company_type_id = (int)($input['company_type_id'] ?? 0);
    $name            = trim($input['name'] ?? '');
    $person_name     = trim($input['person_name'] ?? '');
    $mobile_no       = trim($input['mobile_no'] ?? '');
    $email           = strtolower(trim($input['email'] ?? ''));
    $password_raw    = trim($input['password'] ?? '');
    $country_id      = (int)($input['country_id'] ?? 0);
    $state_id        = (int)($input['state_id'] ?? 0);
    $city_id         = (int)($input['city_id'] ?? 0);

    // Validations for required fields only
    if ($company_type_id <= 0) {
        apiResponse(400, 'Company type is required.');
    }
    if ($name === '') {
        apiResponse(400, 'Company name is required.');
    }
    if ($person_name === '') {
        apiResponse(400, 'Person name is required.');
    }
    if ($mobile_no === '') {
        apiResponse(400, 'Mobile no is required.');
    }
    if ($email === '') {
        apiResponse(400, 'Email is required.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        apiResponse(400, 'Please enter a valid email address.');
    }
    if ($password_raw === '') {
        apiResponse(400, 'Password is required.');
    }
    if ($country_id <= 0) {
        apiResponse(400, 'Country is required.');
    }
    if ($state_id <= 0) {
        apiResponse(400, 'State is required.');
    }
    if ($city_id <= 0) {
        apiResponse(400, 'City is required.');
    }

    // Unique checks
    $nameEsc = db_escape($name);
    $uniqueName = db_row("SELECT id FROM company WHERE name = '$nameEsc' AND status = 1 LIMIT 1");
    if (!empty($uniqueName)) {
        apiResponse(400, 'Company name already exists.');
    }

    $emailEsc = db_escape($email);
    $uniqueEmail = db_row("SELECT id FROM company WHERE email = '$emailEsc' AND status = 1 LIMIT 1");
    if (!empty($uniqueEmail)) {
        apiResponse(400, 'Email already exists. Please use a different email.');
    }

    // Check unique email in users table
    $uniqueUserEmail = db_row("SELECT id FROM users WHERE email = '$emailEsc' LIMIT 1");
    if (!empty($uniqueUserEmail)) {
        apiResponse(400, 'User with this email already exists.');
    }

    // Escapes & Hash
    $personNameEsc  = db_escape($person_name);
    $mobileNoEsc    = db_escape($mobile_no);
    $hashedPassword = password_hash($password_raw, PASSWORD_BCRYPT);
    $ip             = $_SERVER['REMOTE_ADDR'] ?? '';

    // Insert only required fields into company table
    $sqlCompany = "INSERT INTO company (
        company_type_id, name, person_name, mobile_no, email, password, 
        country_id, state_id, city_id, created_by, created_at, updated_at
    ) VALUES (
        '$company_type_id', '$nameEsc', '$personNameEsc', '$mobileNoEsc', '$emailEsc', '$hashedPassword',
        '$country_id', '$state_id', '$city_id', '$userId', NOW(), NOW()
    )";

    $resCompany = db_query($sqlCompany);
    if (!$resCompany) {
        apiResponse(500, 'Failed to create company: ' . mysqli_error($conn));
    }

    $newCompanyId = db_insert_id($conn);

    // 1. Ensure Global Company Admin Role exists
    $roleName = 'Company Admin';
    $roleCheck = db_row("SELECT id FROM roles WHERE name = '" . db_escape($roleName) . "' LIMIT 1");
    if (!empty($roleCheck)) {
        $roleId = (int)$roleCheck['id'];
    } else {
        db_query("INSERT INTO roles (name, status, created_by, created_at, updated_at) 
                  VALUES ('" . db_escape($roleName) . "', 1, '$userId', NOW(), NOW())");
        $roleId = db_insert_id($conn);
    }

    // 2. Create Company Admin User in users table
    $sqlUser = "INSERT INTO users (
        role_id, name, username, email, password, 
        mobile_no, country_id, state_id, city_id, user_type, ip_address, created_by, created_at, updated_at
    ) VALUES (
        '$roleId', '$personNameEsc', '$nameEsc', '$emailEsc', '$hashedPassword',
        '$mobileNoEsc', '$country_id', '$state_id', '$city_id', 'company_admin', '$ip', '$userId', NOW(), NOW()
    )";
    db_query($sqlUser);
    $newUserId = db_insert_id($conn);

    // 3. Assign Default Module Permissions to Role
    if (!empty($roleId)) {
        $allModules = db_rows("SELECT id FROM module WHERE status = 1");
        foreach ($allModules as $mod) {
            $mId = (int)$mod['id'];
            if ($mId <= 0) continue;

            $existPerm = db_row("SELECT id FROM role_permissions WHERE role_id = $roleId AND module_id = $mId LIMIT 1");
            if (empty($existPerm)) {
                $permSql = "INSERT INTO role_permissions (role_id, module_id, views, adds, updates, deletes, print, excel, created_by, created_at, updated_at) 
                            VALUES ($roleId, $mId, 1, 1, 1, 1, 1, 1, $userId, NOW(), NOW())";
                db_query($permSql);
            }
        }
    }

    apiResponse(200, 'Company created successfully.', [
        'company_id' => $newCompanyId,
        'user_id'    => $newUserId,
        'role_id'    => $roleId,
        'name'       => $name,
        'email'      => $email
    ]);
}


apiResponse(404, 'Invalid API action.');