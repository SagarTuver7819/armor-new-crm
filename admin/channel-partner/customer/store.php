<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

header('Content-Type: application/json');
$tbl = 'channel_partner_customer';
$response = [
    'status' => false,
    'message' => 'Something went wrong.'
];

$userId = getCurrentUserId();

// Customer Name per Channel Partner Remote Validation Check
if (isset($_GET['action']) && $_GET['action'] === 'check_customer_name') {
    $custName = isset($_GET['customer_name']) ? trim($_GET['customer_name']) : '';
    $cpId     = isset($_GET['channel_partner_id']) ? (int)$_GET['channel_partner_id'] : 0;
    $id       = isset($_GET['id']) ? (int)$_GET['id'] : 0;

    if ($custName === '' || $cpId <= 0) {
        echo json_encode(true);
        exit;
    }

    $escapedName = db_escape($custName);
    $checkSql = "SELECT id FROM $tbl WHERE channel_partner_id = $cpId AND customer_name = '$escapedName'";
    if ($id > 0) {
        $checkSql .= " AND id != $id";
    }
    $checkSql .= " LIMIT 1";

    $existing = db_row($checkSql);
    echo json_encode(empty($existing));
    exit;
}

// Email Remote Validation Check
if (isset($_GET['action']) && $_GET['action'] === 'check_email') {
    $email = isset($_GET['email']) ? trim($_GET['email']) : '';
    $id    = isset($_GET['id']) ? (int)$_GET['id'] : 0;

    if ($email === '') {
        echo json_encode(true);
        exit;
    }

    $escapedEmail = db_escape($email);
    $checkSql = "SELECT id FROM $tbl WHERE email = '$escapedEmail'";
    if ($id > 0) {
        $checkSql .= " AND id != $id";
    }
    $checkSql .= " LIMIT 1";

    $existing = db_row($checkSql);
    echo json_encode(empty($existing));
    exit;
}

// GST Remote Validation Check
if (isset($_GET['action']) && $_GET['action'] === 'check_gst') {
    $gst = isset($_GET['gst_no']) ? trim($_GET['gst_no']) : '';
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

    if ($gst === '') {
        echo json_encode(true);
        exit;
    }

    $escapedGst = db_escape($gst);
    $checkSql = "SELECT id FROM $tbl WHERE gst_no = '$escapedGst'";
    if ($id > 0) {
        $checkSql .= " AND id != $id";
    }
    $checkSql .= " LIMIT 1";

    $existing = db_row($checkSql);
    echo json_encode(empty($existing));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    echo json_encode($response);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$requiredAction = ($id > 0) ? 'updates' : 'adds';
if (!hasPermission('channel-partner-customer', $requiredAction)) {
    $response['message'] = 'Permission denied. You do not have permission to ' . (($id > 0) ? 'edit' : 'create') . ' channel partner customer.';
    echo json_encode($response);
    exit;
}

$channel_partner_id = isset($_POST['channel_partner_id']) ? (int)$_POST['channel_partner_id'] : 0;
$customer_name      = trim($_POST['customer_name'] ?? '');
$person_name        = trim($_POST['person_name'] ?? '');
$mobile_no          = trim($_POST['mobile_no'] ?? '');
$email              = trim($_POST['email'] ?? '');
$gst_no             = trim($_POST['gst_no'] ?? '');
$address            = trim($_POST['address'] ?? '');
$country_id         = isset($_POST['country_id']) ? (int)$_POST['country_id'] : 0;
$state_id           = isset($_POST['state_id']) ? (int)$_POST['state_id'] : 0;
$city_id            = isset($_POST['city_id']) ? (int)$_POST['city_id'] : 0;
$pincode            = trim($_POST['pincode'] ?? '');

// Validation
if ($channel_partner_id <= 0) {
    $response['message'] = 'Please select a Channel Partner.';
    echo json_encode($response);
    exit;
}

if ($customer_name === '') {
    $response['message'] = 'Customer name is required.';
    echo json_encode($response);
    exit;
}

if ($person_name === '') {
    $response['message'] = 'Person name is required.';
    echo json_encode($response);
    exit;
}

if ($mobile_no === '' || !preg_match('/^[0-9]{10}$/', $mobile_no)) {
    $response['message'] = 'Please enter a valid 10-digit mobile number.';
    echo json_encode($response);
    exit;
}

if ($country_id <= 0) {
    $response['message'] = 'Please select Country.';
    echo json_encode($response);
    exit;
}

if ($state_id <= 0) {
    $response['message'] = 'Please select State.';
    echo json_encode($response);
    exit;
}

if ($city_id <= 0) {
    $response['message'] = 'Please select City.';
    echo json_encode($response);
    exit;
}

// 1. Same channel partner cannot have same customer name
$escapedCustomerName = db_escape($customer_name);
$checkCpCustSql = "SELECT id FROM $tbl WHERE channel_partner_id = $channel_partner_id AND customer_name = '$escapedCustomerName'";
if ($id > 0) {
    $checkCpCustSql .= " AND id != $id";
}
$checkCpCustSql .= " LIMIT 1";
if (db_row($checkCpCustSql)) {
    $response['message'] = 'Customer with this name already exists for the selected Channel Partner.';
    echo json_encode($response);
    exit;
}

// 2. Email uniqueness check
if ($email !== '') {
    $escapedEmail = db_escape($email);
    $checkEmailSql = "SELECT id FROM $tbl WHERE email = '$escapedEmail'";
    if ($id > 0) {
        $checkEmailSql .= " AND id != $id";
    }
    $checkEmailSql .= " LIMIT 1";
    if (db_row($checkEmailSql)) {
        $response['message'] = 'Email address already exists. Please enter a unique email.';
        echo json_encode($response);
        exit;
    }
}

// 3. GST uniqueness check
if ($gst_no !== '') {
    $escapedGst = db_escape($gst_no);
    $checkSql = "SELECT id FROM $tbl WHERE gst_no = '$escapedGst'";
    if ($id > 0) {
        $checkSql .= " AND id != $id";
    }
    $checkSql .= " LIMIT 1";
    if (db_row($checkSql)) {
        $response['message'] = 'GST number already exists. Please enter a unique GST.';
        echo json_encode($response);
        exit;
    }
}

$now = date('Y-m-d H:i:s');
$channel_partner_id_val = (int)$channel_partner_id;
$customerNameEsc = db_escape($customer_name);
$personNameEsc   = db_escape($person_name);
$mobileNoEsc     = db_escape($mobile_no);
$emailEsc        = db_escape($email);
$gstNoEsc        = db_escape($gst_no);
$addressEsc      = db_escape($address);
$countryIdVal    = (int)$country_id;
$stateIdVal      = (int)$state_id;
$cityIdVal       = (int)$city_id;
$pincodeEsc      = db_escape($pincode);

if ($id > 0) {
    $existing = db_row("SELECT id FROM $tbl WHERE id = $id LIMIT 1");
    if (!$existing) {
        $response['message'] = 'Customer not found.';
        echo json_encode($response);
        exit;
    }

    $sql = "UPDATE $tbl SET 
                channel_partner_id = '$channel_partner_id_val',
                customer_name      = '$customerNameEsc',
                person_name        = '$personNameEsc',
                mobile_no          = '$mobileNoEsc',
                email              = '$emailEsc',
                gst_no             = '$gstNoEsc',
                address            = '$addressEsc',
                country_id         = '$countryIdVal',
                state_id           = '$stateIdVal',
                city_id            = '$cityIdVal',
                pincode            = '$pincodeEsc',
                updated_by         = '$userId',
                updated_at         = '$now'
            WHERE id = $id";

    $updated = db_query($sql);
    if ($updated) {
        $response['status'] = true;
        $response['message'] = 'Channel partner customer updated successfully.';
        $response['redirect'] = SITE_URL . 'channel-partner-customer';
    } else {
        $response['message'] = 'Failed to update channel partner customer.';
    }
} else {
    $sql = "INSERT INTO $tbl (
                channel_partner_id, customer_name, person_name, mobile_no, email,
                gst_no, address, country_id, state_id, city_id, pincode,
                status, created_by, updated_by, created_at, updated_at
            ) VALUES (
                '$channel_partner_id_val', '$customerNameEsc', '$personNameEsc', '$mobileNoEsc', '$emailEsc',
                '$gstNoEsc', '$addressEsc', '$countryIdVal', '$stateIdVal', '$cityIdVal', '$pincodeEsc',
                1, '$userId', '$userId', '$now', '$now'
            )";

    $inserted = db_query($sql);
    if ($inserted) {
        $response['status'] = true;
        $response['message'] = 'Channel partner customer created successfully.';
        $response['redirect'] = SITE_URL . 'channel-partner-customer';
    } else {
        $response['message'] = 'Failed to create channel partner customer.';
    }
}

echo json_encode($response);
exit;
