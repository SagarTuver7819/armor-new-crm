<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

header('Content-Type: application/json');
$tbl = 'customer';
$pageNm = 'Customer';
$response = [
    'status' => false,
    'message' => 'Something went wrong.'
];

$userId = getCurrentUserId();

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

// Client Code Remote Validation Check
if (isset($_GET['action']) && $_GET['action'] === 'check_client_code') {
    $code = isset($_GET['client_code']) ? trim($_GET['client_code']) : '';
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

    if ($code === '') {
        echo json_encode(true);
        exit;
    }

    $escapedCode = db_escape($code);
    $checkSql = "SELECT id FROM $tbl WHERE client_code = '$escapedCode'";
    if ($id > 0) {
        $checkSql .= " AND id != $id";
    }
    $checkSql .= " LIMIT 1";

    $existing = db_row($checkSql);
    echo json_encode(empty($existing));
    exit;
}

// State Wise Client Code Generator
if (isset($_GET['action']) && $_GET['action'] === 'get_next_client_code') {
    $stateId = isset($_GET['state_id']) ? (int)$_GET['state_id'] : 0;
    $generated = generate_client_code($stateId);

    $response['status']      = true;
    $response['message']     = 'Client code generated.';
    $response['client_code'] = $generated['client_code'];
    $response['prefix']      = $generated['prefix'];
    echo json_encode($response);
    exit;
}

// Fetch Transporter Details based on Transport By
if (isset($_GET['action']) && $_GET['action'] === 'get_transporter_details') {
    $transport_by_id = isset($_GET['transport_by_id']) ? (int)$_GET['transport_by_id'] : 0;
    $details = [];
    if ($transport_by_id > 0) {
        $details = db_rows("SELECT id, name FROM transporter_detail WHERE transport_by_id = $transport_by_id AND status = 1 ORDER BY name ASC");
    }
    $response['status'] = true;
    $response['data'] = $details ?: [];
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    echo json_encode($response);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$requiredAction = ($id > 0) ? 'updates' : 'adds';
if (!hasPermission('customer', $requiredAction)) {
    $response['message'] = 'Permission denied. You do not have permission to ' . (($id > 0) ? 'edit' : 'create') . ' customer.';
    echo json_encode($response);
    exit;
}

$sales_officer_id = isset($_POST['sales_officer_id']) ? (int)$_POST['sales_officer_id'] : 0;
$firm_name                 = trim($_POST['firm_name'] ?? '');
$company_establish_date_raw = trim($_POST['company_establish_date'] ?? '');
$company_establish_date    = '';
$person_name               = trim($_POST['person_name'] ?? '');
$owner_dob_raw             = trim($_POST['owner_dob'] ?? '');
$owner_dob                 = '';
$marriage_anniversary_date_raw = trim($_POST['marriage_anniversary_date'] ?? '');
$marriage_anniversary_date = '';
$gst_no           = trim($_POST['gst_no'] ?? '');
$mobile_no        = trim($_POST['mobile_no'] ?? '');
$email            = trim($_POST['email'] ?? '');
$turnover         = trim($_POST['turnover'] ?? '');
$turnover_year    = trim($_POST['turnover_year'] ?? '');
$address          = trim($_POST['address'] ?? '');
$billing_address  = trim($_POST['billing_address'] ?? '');

// Shipping addresses handling (Add More array converted to JSON)
$shippingAddresses = [];
if (isset($_POST['shipping_address']) && is_array($_POST['shipping_address'])) {
    foreach ($_POST['shipping_address'] as $addr) {
        $trimmed = trim($addr);
        if ($trimmed !== '') {
            $shippingAddresses[] = $trimmed;
        }
    }
}
$shippingAddressJson = !empty($shippingAddresses) ? json_encode($shippingAddresses, JSON_UNESCAPED_UNICODE) : '';

// Contact details handling (Phone No & Contact Person Add More converted to JSON)
$contactDetails = [];
$seenPhones = [];
if (isset($_POST['contact_phone_no']) && is_array($_POST['contact_phone_no'])) {
    $contactPersons = isset($_POST['contact_person_name']) && is_array($_POST['contact_person_name']) ? $_POST['contact_person_name'] : [];
    foreach ($_POST['contact_phone_no'] as $cIdx => $phoneVal) {
        $phone  = trim($phoneVal);
        $person = isset($contactPersons[$cIdx]) ? trim($contactPersons[$cIdx]) : '';
        if ($phone !== '' || $person !== '') {
            if ($phone !== '') {
                if (in_array($phone, $seenPhones)) {
                    $response['message'] = "Duplicate phone number ($phone) in contact details. Phone numbers must be unique.";
                    echo json_encode($response);
                    exit;
                }
                $seenPhones[] = $phone;
            }
            $contactDetails[] = [
                'phone_no'       => $phone,
                'contact_person' => $person
            ];
        }
    }
}
$contactDetailJson = !empty($contactDetails) ? json_encode($contactDetails, JSON_UNESCAPED_UNICODE) : '';

$category_id      = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
$client_code      = trim($_POST['client_code'] ?? '');
$country_id       = isset($_POST['country_id']) ? (int)$_POST['country_id'] : 0;
$state_id         = isset($_POST['state_id']) ? (int)$_POST['state_id'] : 0;
$city_id               = isset($_POST['city_id']) ? (int)$_POST['city_id'] : 0;
$zone_id               = isset($_POST['zone_id']) ? (int)$_POST['zone_id'] : 0;
$pincode               = trim($_POST['pincode'] ?? '');
$is_channel_partner    = isset($_POST['is_channel_partner']) ? 1 : 0;
$transport_by_id       = isset($_POST['transport_by_id']) ? (int)$_POST['transport_by_id'] : 0;
$transporter_detail_id = isset($_POST['transporter_detail_id']) ? (int)$_POST['transporter_detail_id'] : 0;
$remark                = trim($_POST['remark'] ?? '');

// Additional Fields (all optional)
$pan_no              = trim($_POST['pan_no'] ?? '');
$latitude            = trim($_POST['latitude'] ?? '');
$longitude           = trim($_POST['longitude'] ?? '');
$cash_discount       = isset($_POST['cash_discount']) && is_numeric($_POST['cash_discount']) ? (float)$_POST['cash_discount'] : 0.00;
$additional_discount = isset($_POST['additional_discount']) && is_numeric($_POST['additional_discount']) ? (float)$_POST['additional_discount'] : 0.00;
$whatsapp_no         = trim($_POST['whatsapp_no'] ?? '');
$cc_email            = trim($_POST['cc_email'] ?? '');
$purchasing_from     = trim($_POST['purchasing_from'] ?? '');
$address_line_2      = trim($_POST['address_line_2'] ?? '');
$balance_type        = trim($_POST['balance_type'] ?? '');
$opening_balance     = isset($_POST['opening_balance']) && is_numeric($_POST['opening_balance']) ? (float)$_POST['opening_balance'] : 0.00;

// Server-side validation
if ($sales_officer_id <= 0) {
    $response['message'] = 'Please select assigned sales person.';
    echo json_encode($response);
    exit;
}

if ($firm_name === '') {
    $response['message'] = 'Customer Company Name is required.';
    echo json_encode($response);
    exit;
}

if ($company_establish_date_raw !== '') {
    $company_establish_date = formatDate($company_establish_date_raw, 'Y-m-d');
    if (empty($company_establish_date)) {
        $response['message'] = 'Please enter a valid Company establish date.';
        echo json_encode($response);
        exit;
    }
    if ($company_establish_date > date('Y-m-d')) {
        $response['message'] = 'Company establish date cannot be in the future.';
        echo json_encode($response);
        exit;
    }
}

if ($person_name === '') {
    $response['message'] = 'Company Owner Name is required.';
    echo json_encode($response);
    exit;
}

if ($owner_dob_raw !== '') {
    $owner_dob = formatDate($owner_dob_raw, 'Y-m-d');
    if (empty($owner_dob)) {
        $response['message'] = "Please enter a valid Owner's DOB.";
        echo json_encode($response);
        exit;
    }
    if ($owner_dob > date('Y-m-d')) {
        $response['message'] = "Owner's DOB cannot be in the future.";
        echo json_encode($response);
        exit;
    }
}

if ($marriage_anniversary_date_raw !== '') {
    $marriage_anniversary_date = formatDate($marriage_anniversary_date_raw, 'Y-m-d');
    if (empty($marriage_anniversary_date)) {
        $response['message'] = 'Please enter a valid Date of Marriage Anniversary.';
        echo json_encode($response);
        exit;
    }
    if ($marriage_anniversary_date > date('Y-m-d')) {
        $response['message'] = 'Date of Marriage Anniversary cannot be in the future.';
        echo json_encode($response);
        exit;
    }
}

if ($mobile_no === '') {
    $response['message'] = 'Mobile number is required.';
    echo json_encode($response);
    exit;
}

if ($email === '') {
    $response['message'] = 'Email address is required.';
    echo json_encode($response);
    exit;
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $response['message'] = 'Please enter a valid email address.';
    echo json_encode($response);
    exit;
}

// Check unique GST if provided
if ($gst_no !== '') {
    $escapedGst = db_escape($gst_no);
    $checkGstSql = "SELECT id FROM $tbl WHERE gst_no = '$escapedGst'";
    if ($id > 0) {
        $checkGstSql .= " AND id != $id";
    }
    $checkGstSql .= " LIMIT 1";
    if (!empty(db_row($checkGstSql))) {
        $response['message'] = 'GST number already exists.';
        echo json_encode($response);
        exit;
    }
}

// Check unique Client Code if provided
if ($client_code !== '') {
    $escapedCode = db_escape($client_code);
    $checkCodeSql = "SELECT id FROM $tbl WHERE client_code = '$escapedCode'";
    if ($id > 0) {
        $checkCodeSql .= " AND id != $id";
    }
    $checkCodeSql .= " LIMIT 1";
    if (!empty(db_row($checkCodeSql))) {
        $response['message'] = 'Client code already exists.';
        echo json_encode($response);
        exit;
    }
}

// Validate Latitude if provided (-90 to 90)
if ($latitude !== '') {
    if (!is_numeric($latitude) || (float)$latitude < -90 || (float)$latitude > 90) {
        $response['message'] = 'Please enter a valid Latitude between -90 and 90.';
        echo json_encode($response);
        exit;
    }
}

// Validate Longitude if provided (-180 to 180)
if ($longitude !== '') {
    if (!is_numeric($longitude) || (float)$longitude < -180 || (float)$longitude > 180) {
        $response['message'] = 'Please enter a valid Longitude between -180 and 180.';
        echo json_encode($response);
        exit;
    }
}

// Image upload handling
$imageName = null;
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
    if (!in_array($_FILES['image']['type'], $allowedTypes)) {
        $response['message'] = 'Invalid image type. Only JPG, PNG and WebP are allowed.';
        echo json_encode($response);
        exit;
    }

    $uploadDir = BASE_PATH . '/uploads/customer/';
    $newFileName = upload_and_convert_to_webp($_FILES['image'], $uploadDir, 'cust', 85);

    if ($newFileName) {
        $imageName = $newFileName;
        if ($id > 0) {
            $old = db_row("SELECT image FROM $tbl WHERE id = $id LIMIT 1");
            if (!empty($old['image']) && file_exists($uploadDir . $old['image'])) {
                @unlink($uploadDir . $old['image']);
            }
        }
    } else {
        $response['message'] = 'Error uploading image.';
        echo json_encode($response);
        exit;
    }
}

// Image removal
$removeImage = isset($_POST['remove_image']) && $_POST['remove_image'] == '1';
if ($removeImage && $id > 0 && empty($imageName)) {
    $old = db_row("SELECT image FROM $tbl WHERE id = $id LIMIT 1");
    if (!empty($old['image'])) {
        $uploadDir = BASE_PATH . '/uploads/customer/';
        if (file_exists($uploadDir . $old['image'])) {
            @unlink($uploadDir . $old['image']);
        }
    }
    $imageUpdateClause = ", image = NULL";
} elseif ($imageName !== null) {
    $imageUpdateClause = ", image = '$imageName'";
} else {
    $imageUpdateClause = "";
}

$firmNameEsc            = db_escape($firm_name);
$companyEstablishDateSql = $company_establish_date !== '' ? "'" . db_escape($company_establish_date) . "'" : 'NULL';
$personNameEsc          = db_escape($person_name);
$ownerDobSql            = $owner_dob !== '' ? "'" . db_escape($owner_dob) . "'" : 'NULL';
$marriageAnniversarySql = $marriage_anniversary_date !== '' ? "'" . db_escape($marriage_anniversary_date) . "'" : 'NULL';
$gstNoEsc               = db_escape($gst_no);
$mobileNoEsc            = db_escape($mobile_no);
$emailEsc               = db_escape($email);
$turnoverEsc            = db_escape($turnover);
$turnoverYearEsc        = db_escape($turnover_year);
$addressEsc             = db_escape($address);
$billingAddressEsc      = db_escape($billing_address);
$shippingAddressJsonEsc = db_escape($shippingAddressJson);
$contactDetailJsonEsc   = db_escape($contactDetailJson);
$clientCodeEsc          = db_escape($client_code);
$pincodeEsc             = db_escape($pincode);
$remarkEsc              = db_escape($remark);

$panNoEsc          = db_escape($pan_no);
$latitudeEsc       = db_escape($latitude);
$longitudeEsc      = db_escape($longitude);
$whatsappNoEsc     = db_escape($whatsapp_no);
$ccEmailEsc        = db_escape($cc_email);
$purchasingFromEsc = db_escape($purchasing_from);
$addressLine2Esc   = db_escape($address_line_2);
$balanceTypeEsc    = db_escape($balance_type);

if ($id > 0) {
    $sql = "UPDATE $tbl SET 
                sales_officer_id      = '$sales_officer_id',
                firm_name             = '$firmNameEsc',
                company_establish_date = $companyEstablishDateSql,
                person_name           = '$personNameEsc',
                owner_dob             = $ownerDobSql,
                marriage_anniversary_date = $marriageAnniversarySql,
                gst_no                = '$gstNoEsc',
                mobile_no             = '$mobileNoEsc',
                email                 = '$emailEsc',
                turnover              = '$turnoverEsc',
                turnover_year         = '$turnoverYearEsc',
                address               = '$addressEsc',
                billing_address       = '$billingAddressEsc',
                shipping_address      = '$shippingAddressJsonEsc',
                contact_detail        = '$contactDetailJsonEsc',
                category_id           = '$category_id',
                client_code           = '$clientCodeEsc',
                country_id            = '$country_id',
                state_id              = '$state_id',
                city_id               = '$city_id',
                zone_id               = '$zone_id',
                pincode               = '$pincodeEsc',
                is_channel_partner    = '$is_channel_partner',
                transport_by_id       = '$transport_by_id',
                transporter_detail_id = '$transporter_detail_id',
                remark                = '$remarkEsc',
                pan_no                = '$panNoEsc',
                latitude              = '$latitudeEsc',
                longitude             = '$longitudeEsc',
                cash_discount         = '$cash_discount',
                additional_discount   = '$additional_discount',
                whatsapp_no           = '$whatsappNoEsc',
                cc_email              = '$ccEmailEsc',
                purchasing_from       = '$purchasingFromEsc',
                address_line_2        = '$addressLine2Esc',
                balance_type          = '$balanceTypeEsc',
                opening_balance       = '$opening_balance'
                $imageUpdateClause,
                updated_by            = '$userId',
                updated_at            = NOW()
            WHERE id = " . (int)$id;

    $result = db_query($sql);
    if ($result) {
        $response['status'] = true;
        $response['message'] = $pageNm . ' updated successfully.';
    } else {
        $response['message'] = 'Failed to update ' . $pageNm . '.';
    }
} else {
    $imageVal = $imageName !== null ? "'$imageName'" : "NULL";

    $sql = "INSERT INTO $tbl (
                sales_officer_id, firm_name, company_establish_date, person_name, owner_dob, marriage_anniversary_date, gst_no,
                mobile_no, email, turnover, turnover_year, address, billing_address,
                shipping_address, contact_detail, category_id, client_code, country_id, state_id, city_id,
                zone_id, pincode, is_channel_partner,
                transport_by_id, transporter_detail_id, remark,
                pan_no, latitude, longitude, cash_discount, additional_discount,
                whatsapp_no, cc_email, purchasing_from, address_line_2,
                balance_type, opening_balance,
                image, status, created_by, updated_by, created_at, updated_at
            ) VALUES (
                '$sales_officer_id', '$firmNameEsc', $companyEstablishDateSql, '$personNameEsc', $ownerDobSql, $marriageAnniversarySql, '$gstNoEsc',
                '$mobileNoEsc', '$emailEsc', '$turnoverEsc', '$turnoverYearEsc', '$addressEsc', '$billingAddressEsc',
                '$shippingAddressJsonEsc', '$contactDetailJsonEsc', '$category_id', '$clientCodeEsc', '$country_id', '$state_id', '$city_id',
                '$zone_id', '$pincodeEsc', '$is_channel_partner',
                '$transport_by_id', '$transporter_detail_id', '$remarkEsc',
                '$panNoEsc', '$latitudeEsc', '$longitudeEsc', '$cash_discount', '$additional_discount',
                '$whatsappNoEsc', '$ccEmailEsc', '$purchasingFromEsc', '$addressLine2Esc',
                '$balanceTypeEsc', '$opening_balance',
                $imageVal, 1, '$userId', '$userId', NOW(), NOW()
            )";

    $result = db_query($sql);
    if ($result) {
        $response['status'] = true;
        $response['message'] = $pageNm . ' created successfully.';
    } else {
        $response['message'] = 'Failed to create ' . $pageNm . '.';
    }
}

echo json_encode($response);
exit;
