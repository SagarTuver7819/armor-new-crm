<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

header('Content-Type: application/json');
$tbl = 'users';
$pageNm = 'Team Person';
$response = [
    'status' => false,
    'message' => 'Something went wrong.'
];

$userId = getCurrentUserId();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    echo json_encode($response);
    exit;
}

$id          = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$requiredAction = ($id > 0) ? 'updates' : 'adds';
if (!hasPermission('team-person', $requiredAction)) {
    $response['message'] = 'Permission denied. You do not have permission to ' . (($id > 0) ? 'edit' : 'create') . ' team persons.';
    echo json_encode($response);
    exit;
}

// The Admin account is edited only from its own profile page
if ($id > 0 && isAdminUserId($id)) {
    denyJson('The Admin user cannot be edited from here.');
}

$role_id        = isset($_POST['role_id']) ? (int) $_POST['role_id'] : 0;
$designation_id = isset($_POST['designation_id']) ? (int) $_POST['designation_id'] : 0;
$reporting_to   = isset($_POST['reporting_to']) ? (int) $_POST['reporting_to'] : 0;
$user_type      = trim($_POST['user_type'] ?? '');

$name        = trim($_POST['name'] ?? '');
$username    = trim($_POST['username'] ?? '');
$email       = trim($_POST['email'] ?? '');
$mobile_no   = trim($_POST['mobile_no'] ?? '');
$password    = $_POST['password'] ?? '';
$address     = trim($_POST['address'] ?? '');

$country_id  = isset($_POST['country_id']) ? (int) $_POST['country_id'] : 0;
$state_id    = isset($_POST['state_id']) ? (int) $_POST['state_id'] : 0;
$city_id     = isset($_POST['city_id']) ? (int) $_POST['city_id'] : 0;

if ($name === '') {
    $response['message'] = 'Name is required.';
    echo json_encode($response);
    exit;
}
if ($username === '') {
    $response['message'] = 'Username is required.';
    echo json_encode($response);
    exit;
}
if ($email === '') {
    $response['message'] = 'Email is required.';
    echo json_encode($response);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $response['message'] = 'Please enter a valid email address.';
    echo json_encode($response);
    exit;
}
if ($mobile_no === '') {
    $response['message'] = 'Mobile number is required.';
    echo json_encode($response);
    exit;
}
if ($id === 0 && empty($password)) {
    $response['message'] = 'Password is required.';
    echo json_encode($response);
    exit;
}
if ($role_id <= 0) {
    $response['message'] = 'Please select a role.';
    echo json_encode($response);
    exit;
}
if ($user_type === '') {
    $response['message'] = 'Please select user type.';
    echo json_encode($response);
    exit;
}

// Normalize user_type to ID
if (is_numeric($user_type)) {
    $userTypeId = (int)$user_type;
} else {
    $utRow = db_row("SELECT id FROM user_type WHERE LOWER(name) = '" . strtolower(db_escape($user_type)) . "' LIMIT 1");
    $userTypeId = !empty($utRow['id']) ? (int)$utRow['id'] : 0;
}

if ($userTypeId <= 0) {
    $response['message'] = 'Please select a valid user type.';
    echo json_encode($response);
    exit;
}

// Store user_type as ID
$user_type = (string)$userTypeId;

// Check if user_type is Staff (ID 1)
$isUserTypeStaff = ($userTypeId === 1);

if ($isUserTypeStaff) {
    if ($designation_id <= 0) {
        $response['message'] = 'Please select a designation.';
        echo json_encode($response);
        exit;
    }

    $desigRow = db_row("SELECT id, order_by FROM designation WHERE id = $designation_id LIMIT 1");
    $desigOrder = (int)($desigRow['order_by'] ?? 1);

    if ($desigOrder > 1) {
        if ($reporting_to <= 0) {
            $response['message'] = 'Please select reporting to person.';
            echo json_encode($response);
            exit;
        }
    } else {
        $reporting_to = 0;
    }
} else {
    $designation_id = 0;
    $reporting_to   = 0;
}

if ($country_id <= 0) {
    $response['message'] = 'Please select a country.';
    echo json_encode($response);
    exit;
}
if ($state_id <= 0) {
    $response['message'] = 'Please select a state.';
    echo json_encode($response);
    exit;
}
if ($city_id <= 0) {
    $response['message'] = 'Please select a city.';
    echo json_encode($response);
    exit;
}

// Only the Admin can move their own team member account to another role
if ($id > 0 && $id === $userId && $role_id !== (int)getCurrentUser()['role_id']) {
    denyJson('You cannot change your own role.');
}

// Escape strings
$name_esc      = db_escape($name);
$username_esc  = db_escape($username);
$email_esc     = db_escape($email);
$mobile_esc    = db_escape($mobile_no);
$address_esc   = db_escape($address);
$user_type_esc = db_escape($user_type);

// Unique Username check
$userCheckSql = ($id > 0)
    ? "SELECT id FROM $tbl WHERE username = '$username_esc' AND id != $id LIMIT 1"
    : "SELECT id FROM $tbl WHERE username = '$username_esc' LIMIT 1";
if (!empty(db_row($userCheckSql))) {
    $response['message'] = 'Username is already taken. Please choose another.';
    echo json_encode($response);
    exit;
}

// Unique Email check
$emailCheckSql = ($id > 0)
    ? "SELECT id FROM $tbl WHERE email = '$email_esc' AND id != $id LIMIT 1"
    : "SELECT id FROM $tbl WHERE email = '$email_esc' LIMIT 1";
if (!empty(db_row($emailCheckSql))) {
    $response['message'] = 'Email is already registered. Please choose another.';
    echo json_encode($response);
    exit;
}

$ip = getClientIp();

if ($id > 0) {
    $updatePasswordSql = "";
    if (!empty($password)) {
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $updatePasswordSql = ", password = '$hashed'";
    }

    $sql = "UPDATE $tbl SET 
                role_id = $role_id,
                designation_id = $designation_id,
                reporting_to = $reporting_to,
                user_type = '$user_type_esc',
                name = '$name_esc',
                username = '$username_esc',
                email = '$email_esc',
                mobile_no = '$mobile_esc',
                country_id = $country_id,
                state_id = $state_id,
                city_id = $city_id,
                address = '$address_esc',
                ip_address = '$ip',
                updated_at = NOW()
                $updatePasswordSql 
            WHERE id = $id";

    $res = db_query($sql);
    $msg = $pageNm . ' updated successfully.';
} else {
    $hashed = password_hash($password, PASSWORD_BCRYPT);
    $sql = "INSERT INTO $tbl(role_id, designation_id, reporting_to, name, username, email, password, mobile_no, country_id, state_id, city_id, address, user_type, ip_address, status, created_by, created_at, updated_at) 
            VALUES ($role_id, $designation_id, $reporting_to, '$name_esc', '$username_esc', '$email_esc', '$hashed', '$mobile_esc', $country_id, $state_id, $city_id, '$address_esc', '$user_type_esc', '$ip', 1, '$userId', NOW(), NOW())";

    $res = db_query($sql);
    $msg = $pageNm . ' created successfully.';
}

if ($res) {
    $response['status'] = true;
    $response['message'] = $msg;
} else {
    $response['message'] = 'Failed to save ' . $pageNm;
}

echo json_encode($response);
exit;
