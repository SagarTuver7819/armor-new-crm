<?php
require_once __DIR__ . '../../conn/db.php';
require_once __DIR__ . '../../conn/dbqry.php';
require_once __DIR__ . '../../conn/helper.php';

$response = ['status' => false, 'message' => ''];

$proTypes = [
    '1' => 'With Variant',
    '2' => 'Without Variant'
];
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $id  = isset($_GET['id']) ? decrypt_id($_GET['id']) : 0;
    $tbl = isset($_GET['tbl']) ? trim($_GET['tbl']) : '';

    if ($id <= 0) {

        $response['message'] = 'Invalid record ID.';
        echo json_encode($response);
        exit;
    }

    if ($tbl === '') {

        $response['message'] = 'Invalid table name.';
        echo json_encode($response);
        exit;
    }

    requireRecordPermission($tbl, $id, 'deletes');

    // Centralized Foreign Key / Child Dependency Check for all tables
    $childRelations = [
        'customer' => [
            ['tbl' => 'orders', 'col' => 'customer_id', 'label' => 'Orders'],
            ['tbl' => 'quotation', 'col' => 'customer_id', 'label' => 'Quotations'],
            ['tbl' => 'complain', 'col' => 'customer_id', 'label' => 'Complains'],
            ['tbl' => 'channel_partner_customer', 'col' => 'channel_partner_id', 'label' => 'Channel Partner Customers'],
            ['tbl' => 'users', 'col' => 'customer_id', 'label' => 'System Users']
        ],
        'channel_partner_customer' => [],
        'category' => [
            ['tbl' => 'sub_category', 'col' => 'category_id', 'label' => 'Sub Categories'],
            ['tbl' => 'product', 'col' => 'category_id', 'label' => 'Products']
        ],
        'sub_category' => [
            ['tbl' => 'product', 'col' => 'sub_category_id', 'label' => 'Products']
        ],
        'product' => [
            ['tbl' => 'order_items', 'col' => 'product_id', 'label' => 'Orders'],
            ['tbl' => 'quotation_items', 'col' => 'product_id', 'label' => 'Quotations'],
            ['tbl' => 'product_variant', 'col' => 'product_id', 'label' => 'Product Variants'],
            ['tbl' => 'complain', 'col' => 'product_id', 'label' => 'Complains']
        ],
        'country' => [
            ['tbl' => 'state', 'col' => 'country_id', 'label' => 'States'],
            ['tbl' => 'city', 'col' => 'country_id', 'label' => 'Cities'],
            ['tbl' => 'customer', 'col' => 'country_id', 'label' => 'Customers'],
            ['tbl' => 'channel_partner_customer', 'col' => 'country_id', 'label' => 'Channel Partner Customers'],
            ['tbl' => 'users', 'col' => 'country_id', 'label' => 'Users']
        ],
        'state' => [
            ['tbl' => 'city', 'col' => 'state_id', 'label' => 'Cities'],
            ['tbl' => 'customer', 'col' => 'state_id', 'label' => 'Customers'],
            ['tbl' => 'channel_partner_customer', 'col' => 'state_id', 'label' => 'Channel Partner Customers'],
            ['tbl' => 'users', 'col' => 'state_id', 'label' => 'Users'],
            ['tbl' => 'document_list', 'col' => 'state_id', 'label' => 'Document Lists']
        ],
        'city' => [
            ['tbl' => 'customer', 'col' => 'city_id', 'label' => 'Customers'],
            ['tbl' => 'channel_partner_customer', 'col' => 'city_id', 'label' => 'Channel Partner Customers'],
            ['tbl' => 'users', 'col' => 'city_id', 'label' => 'Users']
        ],
        'zone' => [
            ['tbl' => 'customer', 'col' => 'zone_id', 'label' => 'Customers'],
            ['tbl' => 'complain', 'col' => 'zone_id', 'label' => 'Complains']
        ],
        'document_type' => [
            ['tbl' => 'document_list', 'col' => 'document_type_id', 'label' => 'Document Lists']
        ],
        'transport_by' => [
            ['tbl' => 'transporter_detail', 'col' => 'transport_by_id', 'label' => 'Transporter Details'],
            ['tbl' => 'customer', 'col' => 'transport_by_id', 'label' => 'Customers'],
            ['tbl' => 'quotation', 'col' => 'transport_by_id', 'label' => 'Quotations'],
            ['tbl' => 'orders', 'col' => 'transport_by_id', 'label' => 'Orders']
        ],
        'transporter_detail' => [
            ['tbl' => 'customer', 'col' => 'transporter_detail_id', 'label' => 'Customers'],
            ['tbl' => 'quotation', 'col' => 'transporter_detail_id', 'label' => 'Quotations'],
            ['tbl' => 'orders', 'col' => 'transporter_detail_id', 'label' => 'Orders']
        ],
        'company_type' => [
            ['tbl' => 'company', 'col' => 'company_type_id', 'label' => 'Companies']
        ],
        'tax' => [
            ['tbl' => 'product', 'col' => 'tax_id', 'label' => 'Products']
        ],
        'unit' => [
            ['tbl' => 'product', 'col' => 'sales_unit_id', 'label' => 'Products (Sales Unit)'],
            ['tbl' => 'product', 'col' => 'customer_unit_id', 'label' => 'Products (Customer Unit)'],
            ['tbl' => 'order_items', 'col' => 'unit_id', 'label' => 'Order Items'],
            ['tbl' => 'quotation_items', 'col' => 'unit_id', 'label' => 'Quotation Items']
        ],
        'variant' => [
            ['tbl' => 'product_variant', 'col' => 'variant_id', 'label' => 'Product Variants'],
            ['tbl' => 'order_items', 'col' => 'variant_id', 'label' => 'Order Items'],
            ['tbl' => 'quotation_items', 'col' => 'variant_id', 'label' => 'Quotation Items']
        ],
        'brand' => [
            ['tbl' => 'order_items', 'col' => 'brand_id', 'label' => 'Order Items'],
            ['tbl' => 'quotation_items', 'col' => 'brand_id', 'label' => 'Quotation Items']
        ],
        'payment_type' => [
            ['tbl' => 'order_payments', 'col' => 'payment_type_id', 'label' => 'Order Payments']
        ],
        'terms_condition' => [
            ['tbl' => 'quotation', 'col' => 'terms_condition_id', 'label' => 'Quotations'],
            ['tbl' => 'orders', 'col' => 'terms_condition_id', 'label' => 'Orders']
        ],
        'complain_category' => [
            ['tbl' => 'complain_sub_category', 'col' => 'complain_category_id', 'label' => 'Complain Sub Categories'],
            ['tbl' => 'complain', 'col' => 'complain_category_id', 'label' => 'Complains']
        ],
        'complain_sub_category' => [
            ['tbl' => 'complain', 'col' => 'complain_sub_category_id', 'label' => 'Complains']
        ],
        'source_of_inquiry' => [
            ['tbl' => 'complain', 'col' => 'source_of_complain_id', 'label' => 'Complains']
        ],
        'dispatch_order_status' => [
            ['tbl' => 'orders', 'col' => 'dispatch_order_status_id', 'label' => 'Orders']
        ],
        'roles' => [
            ['tbl' => 'users', 'col' => 'role_id', 'label' => 'Users'],
            ['tbl' => 'role_permissions', 'col' => 'role_id', 'label' => 'Role Permissions']
        ],
        'designation' => [
            ['tbl' => 'users', 'col' => 'designation_id', 'label' => 'Users'],
            ['tbl' => 'document_list', 'col' => 'sales_type_id', 'label' => 'Document Lists']
        ],
        'user_type' => [
            ['tbl' => 'users', 'col' => 'user_type', 'label' => 'Users']
        ],
        'users' => [
            ['tbl' => 'customer', 'col' => 'sales_officer_id', 'label' => 'Customers'],
            ['tbl' => 'orders', 'col' => 'sales_executive_id', 'label' => 'Orders'],
            ['tbl' => 'quotation', 'col' => 'sales_executive_id', 'label' => 'Quotations'],
            ['tbl' => 'complain', 'col' => 'complain_created_by', 'label' => 'Complains (Created By)'],
            ['tbl' => 'complain', 'col' => 'complain_assigned_to', 'label' => 'Complains (Assigned To)']
        ],
        'orders' => [
            ['tbl' => 'order_items', 'col' => 'order_id', 'label' => 'Order Items'],
            ['tbl' => 'order_payments', 'col' => 'order_id', 'label' => 'Order Payments'],
            ['tbl' => 'order_attachments', 'col' => 'order_id', 'label' => 'Order Attachments']
        ],
        'quotation' => [
            ['tbl' => 'quotation_items', 'col' => 'quotation_id', 'label' => 'Quotation Items'],
            ['tbl' => 'orders', 'col' => 'quotation_id', 'label' => 'Orders']
        ]
    ];

    if (isset($childRelations[$tbl])) {
        foreach ($childRelations[$tbl] as $rel) {
            $childTbl = $rel['tbl'];
            $childCol = $rel['col'];
            $label    = $rel['label'];

            $escapedId = db_escape((string)$id);
            if ($tbl === 'user_type' && $childCol === 'user_type') {
                $checkRow = db_row("SELECT id FROM users WHERE (user_type = '$escapedId' OR user_type = (SELECT name FROM user_type WHERE id = $id LIMIT 1)) LIMIT 1");
            } elseif ($childTbl === 'document_list' && in_array($childCol, ['customer_type_id', 'sales_type_id'])) {
                $checkRow = db_row("SELECT id FROM `$childTbl` WHERE FIND_IN_SET('$escapedId', `$childCol`) LIMIT 1");
            } else {
                $checkRow = db_row("SELECT id FROM `$childTbl` WHERE `$childCol` = '$escapedId' LIMIT 1");
            }

            if (!empty($checkRow)) {
                $niceTblName = ucwords(str_replace('_', ' ', $tbl));
                echo json_encode([
                    'status'  => false,
                    'message' => "This {$niceTblName} cannot be deleted because it is already used in {$label}."
                ]);
                exit;
            }
        }
    }

    $imageUploadFolders = [
        'category'         => 'category',
        'sub_category'     => 'subcategory',
        'product'          => 'product',
        'expense_category' => 'expense_category',
        'document_list'    => 'document_list',
        'banner'           => 'banner',
        'leave_request'    => 'leave_request',
        'manage_expense'   => 'expense'
    ];

    if (isset($imageUploadFolders[$tbl])) {
        $folder = $imageUploadFolders[$tbl];
        $row = db_row("SELECT image FROM $tbl WHERE id = $id LIMIT 1");
        if (!empty($row['image'])) {
            $filePath = BASE_PATH . '/uploads/' . $folder . '/' . $row['image'];
            if (file_exists($filePath)) {
                @unlink($filePath);
            }
        }
    }

    if ($tbl === 'complain') {
        $compImgs = db_rows("SELECT image_name FROM complain_images WHERE complain_id = $id");
        if (!empty($compImgs)) {
            foreach ($compImgs as $cImg) {
                if (!empty($cImg['image_name'])) {
                    $imgFile = BASE_PATH . '/uploads/complain/' . $cImg['image_name'];
                    if (file_exists($imgFile)) {
                        @unlink($imgFile);
                    }
                }
            }
            db_query("DELETE FROM complain_images WHERE complain_id = $id");
        }
    }

    $deleteSql = "DELETE FROM $tbl WHERE id = $id";
    $deleteResult = db_query($deleteSql);
    if ($deleteResult) {
        $response['status'] = true;
        $response['message'] = 'Record deleted successfully.';
    } else {
        $response['message'] = 'Failed to delete record.';
    }

    echo json_encode($response);
    exit;
}

if (isset($_POST['action']) && $_POST['action'] === 'status') {
    $id  = isset($_POST['id']) ? decrypt_id($_POST['id']) : 0;
    $tbl = isset($_POST['tbl']) ? trim($_POST['tbl']) : '';

    if ($id <= 0) {

        $response['message'] = 'Invalid record ID.';
        echo json_encode($response);
        exit;
    }

    if ($tbl === '') {

        $response['message'] = 'Invalid table name.';
        echo json_encode($response);
        exit;
    }

    if ($id <= 0) {
        $response['message'] = 'Invalid plan ID.';
        echo json_encode($response);
        exit;
    }

    requireRecordPermission($tbl, $id, 'updates');

    $deleteSql = "UPDATE $tbl SET status = " . (int)($_POST['status'] ?? 0) . " WHERE id = " . (int) $id;
    $deleteResult = db_query($deleteSql);
    if ($deleteResult) {
        $response['status'] = true;
        $response['message'] = 'Status update successfully.';
    } else {
        $response['message'] = 'Failed to delete record.';
    }

    echo json_encode($response);
    exit;
}

if (isset($_POST['action']) && $_POST['action'] === 'update_position') {
    $tbl   = isset($_POST['tbl']) ? trim($_POST['tbl']) : '';
    $order = isset($_POST['order']) && is_array($_POST['order']) ? $_POST['order'] : [];

    if (empty($tbl)) {
        echo json_encode(['status' => false, 'message' => 'Invalid table name.']);
        exit;
    }

    requirePermissionJson(tableModules($tbl), 'updates');

    if (empty($order)) {
        echo json_encode(['status' => false, 'message' => 'No order provided.']);
        exit;
    }

    $position = 1;
    foreach ($order as $id) {
        $recId = (int)$id;
        if ($recId > 0) {
            db_query("UPDATE `{$tbl}` SET order_by = {$position}, updated_at = NOW() WHERE id = {$recId}");
            $position++;
        }
    }

    echo json_encode([
        'status'  => true,
        'message' => 'Positions updated successfully.'
    ]);
    exit;
}



if (isset($_GET['action']) && $_GET['action'] === 'country_base_state') {
    $country_id  = isset($_GET['country_id']) ? $_GET['country_id'] : 0;
    $stateResult = db_query("SELECT id, name FROM state WHERE country_id = " . (int) $country_id . " AND status = 1 ORDER BY name ASC");
    $response['status'] = true;
    if ($stateResult && $stateResult->num_rows > 0) {
        while ($stateRow = $stateResult->fetch_assoc()) {
            $response['data'][] = ["id" => $stateRow['id'], "name" => $stateRow['name']];
        }
    } else {
        $response['message'] = 'State not found.';
    }
    echo json_encode($response);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'category_base_expense_sub_category') {
    $categoryId = isset($_GET['expense_category_id']) ? (int)$_GET['expense_category_id'] : 0;
    $salesPersonId = isset($_GET['sales_person_id']) ? (int)$_GET['sales_person_id'] : 0;

    $response['status'] = true;
    $response['data'] = [];

    if ($categoryId > 0) {
        $subSql = "SELECT id, name, type, min_amount, max_amount, per_km_rate, fix_amount, is_image_required, sales_executive_id 
                   FROM expense_sub_category 
                   WHERE expense_category_id = $categoryId AND status = 1 
                   ORDER BY name ASC";
        $subs = db_rows($subSql);
        if ($subs) {
            $filtered = [];
            foreach ($subs as $s) {
                // If salesPersonId is not provided or not in sales_executive_id, skip
                if ($salesPersonId <= 0 || empty($s['sales_executive_id'])) {
                    continue;
                }
                $execIds = array_map('trim', explode(',', (string)$s['sales_executive_id']));
                if (!in_array((string)$salesPersonId, $execIds, true)) {
                    continue;
                }
                $filtered[] = [
                    'id'                => (int)$s['id'],
                    'name'              => $s['name'],
                    'type'              => $s['type'],
                    'min_amount'        => $s['min_amount'],
                    'max_amount'        => $s['max_amount'],
                    'per_km_rate'       => $s['per_km_rate'],
                    'fix_amount'        => $s['fix_amount'],
                    'is_image_required' => (int)$s['is_image_required']
                ];
            }
            $response['data'] = $filtered;
        } else {
            $response['message'] = 'Expense Sub Category not found.';
        }
    } else {
        $response['message'] = 'Please select Expense Category.';
    }
    echo json_encode($response);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'state_base_city') {
    $rawStateId = isset($_GET['state_id']) ? $_GET['state_id'] : '';
    $stateIds = [];
    if (is_array($rawStateId)) {
        $stateIds = array_filter(array_map('intval', $rawStateId));
    } elseif (is_string($rawStateId) || is_numeric($rawStateId)) {
        $parts = explode(',', (string)$rawStateId);
        $stateIds = array_filter(array_map('intval', $parts));
    }

    $response['status'] = true;
    $response['data'] = [];

    if (!empty($stateIds)) {
        $inStates = implode(',', $stateIds);
        $cityResult = db_query("SELECT id, name, state_id FROM city WHERE state_id IN ($inStates) AND status = 1 ORDER BY name ASC");
        if ($cityResult && $cityResult->num_rows > 0) {
            while ($cityRow = $cityResult->fetch_assoc()) {
                $response['data'][] = ["id" => $cityRow['id'], "name" => $cityRow['name'], "state_id" => $cityRow['state_id']];
            }
        } else {
            $response['message'] = 'City not found.';
        }
    } else {
        $response['message'] = 'Please select state.';
    }
    echo json_encode($response);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'sample_order_excel') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!hasPermission('all-orders', 'adds') && !hasPermission('all-orders', 'views')) {
        die('Permission denied.');
    }

    $filename = 'Order_Import_Sample_' . date('Y-m-d') . '.xls';
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    // Fetch a sample product if available
    $sampleProd = db_row("SELECT p.name AS product_name, pv.product_code, pv.price, t.value AS tax_val 
                          FROM product p 
                          LEFT JOIN product_variant pv ON pv.product_id = p.id 
                          LEFT JOIN tax t ON t.id = p.tax_id 
                          WHERE pv.product_code IS NOT NULL AND pv.product_code != '' 
                          LIMIT 1");
    $samplePName = $sampleProd['product_name'] ?? 'Sample Product(1_CSP(1_04_2023)';
    $samplePCode = $sampleProd['product_code'] ?? 'SP001';
    $samplePrice = (float)($sampleProd['price'] ?? 100);
    if ($samplePrice <= 0) $samplePrice = 100;
    $sampleTax = (float)($sampleProd['tax_val'] ?? 18);
    $sampleTaxAmt = round(($samplePrice * $sampleTax) / 100, 2);
    $sampleTotal = $samplePrice + $sampleTaxAmt;

    // Fetch sample customer & sales person
    $sampleCust = db_row("SELECT firm_name, person_name, client_code, gst_no, address, city_id FROM customer LIMIT 1");
    $sampleCustName = $sampleCust['firm_name'] ?? 'Customer Name';
    $sampleClientCode = $sampleCust['client_code'] ?? 'CC001';
    $sampleGst = $sampleCust['gst_no'] ?? '24AAAAA0000A1Z5';
    $sampleAddr = $sampleCust['address'] ?? 'Ahmedabad, Gujarat';

    $sampleUser = db_row("SELECT name FROM users WHERE user_type = 1 LIMIT 1");
    $sampleSales = $sampleUser['name'] ?? 'Sales Person';
    $sampleComp = db_row("SELECT name FROM company LIMIT 1");
    $sampleCompName = $sampleComp['name'] ?? 'ARMOR STEEL INDUSTRIES PRIVATE LIMITED';

    ?>
    <html xmlns:o="urn:schemas-microsoft-com:office:office"
          xmlns:x="urn:schemas-microsoft-com:office:excel"
          xmlns="http://www.w3.org/TR/REC-html40">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <style>
            table {
                border-collapse: collapse;
                width: 100%;
            }
            th, td {
                border: 0.5pt solid #000000;
                padding: 6px 10px;
                vertical-align: middle;
                font-family: Arial, sans-serif;
                font-size: 10pt;
            }
            .notice-header {
                font-size: 13pt;
                font-weight: bold;
                text-align: center;
                padding: 10px;
                color: #000;
                background-color: #ffffff;
            }
            .head-red {
                background-color: #ff0000;
                color: #000000;
                font-weight: bold;
                text-align: center;
            }
            .head-yellow {
                background-color: #ffff00;
                color: #000000;
                font-weight: bold;
                text-align: center;
            }
            .head-darkred {
                background-color: #cc0000;
                color: #000000;
                font-weight: bold;
                text-align: center;
            }
            .text-left { text-align: left; }
            .text-right { text-align: right; }
            .text-center { text-align: center; }
        </style>
    </head>
    <body>
        <table>
            <thead>
                <tr>
                    <th colspan="18" class="notice-header">
                        Customer & Sales Person CRM ma na hoy to auto add thase. Jo Product CRM ma na hoy to te order product ni entry padse nahi.
                    </th>
                </tr>
                <tr>
                    <th class="head-red" style="width: 100px;">order no.</th>
                    <th class="head-red" style="width: 95px;">order date</th>
                    <th class="head-red" style="width: 95px;">po date</th>
                    <th class="head-red" style="width: 160px;">company</th>
                    <th class="head-red" style="width: 160px;">customer name</th>
                    <th class="head-red" style="width: 95px;">client code</th>
                    <th class="head-red" style="width: 130px;">GST No.</th>
                    <th class="head-red" style="width: 160px;">shipping address</th>
                    <th class="head-red" style="width: 160px;">billing address</th>
                    <th class="head-red" style="width: 110px;">Booking place</th>
                    <th class="head-red" style="width: 110px;">Booking pincode</th>
                    <th class="head-red" style="width: 140px;">sales person name</th>
                    <th class="head-yellow" style="width: 220px;">Product name</th>
                    <th class="head-yellow" style="width: 120px;">product code</th>
                    <th class="head-yellow" style="width: 60px;">qty</th>
                    <th class="head-darkred" style="width: 90px;">Amount</th>
                    <th class="head-darkred" style="width: 75px;">GST (%)</th>
                    <th class="head-darkred" style="width: 100px;">Total Amount</th>
                </tr>
            </thead>
            <tbody>
                <!-- First item of the order -->
                <tr>
                    <td class="text-left" style="mso-number-format:'\@';"></td>
                    <td class="text-right" style="mso-number-format:'\@';"><?= date('d-m-Y') ?></td>
                    <td class="text-right" style="mso-number-format:'\@';"><?= date('d-m-Y') ?></td>
                    <td class="text-left"><?= htmlspecialchars($sampleCompName) ?></td>
                    <td class="text-left"><?= htmlspecialchars($sampleCustName) ?></td>
                    <td class="text-left" style="mso-number-format:'\@';"><?= htmlspecialchars($sampleClientCode) ?></td>
                    <td class="text-left" style="mso-number-format:'\@';"><?= htmlspecialchars($sampleGst) ?></td>
                    <td class="text-left"><?= htmlspecialchars($sampleAddr) ?></td>
                    <td class="text-left"><?= htmlspecialchars($sampleAddr) ?></td>
                    <td class="text-left">Ahmedabad</td>
                    <td class="text-right" style="mso-number-format:'\@';">380001</td>
                    <td class="text-left"><?= htmlspecialchars($sampleSales) ?></td>
                    <td class="text-left"><?= htmlspecialchars($samplePName) ?></td>
                    <td class="text-left" style="mso-number-format:'\@';"><?= htmlspecialchars($samplePCode) ?></td>
                    <td class="text-right">1</td>
                    <td class="text-right"><?= number_format($samplePrice, 2, '.', '') ?></td>
                    <td class="text-right"><?= $sampleTax ?></td>
                    <td class="text-right"><?= number_format($sampleTotal, 2, '.', '') ?></td>
                </tr>
                <!-- Second item of the same order (Customer / Order info can be left blank or repeated) -->
                <tr>
                    <td class="text-left" style="mso-number-format:'\@';"></td>
                    <td class="text-right" style="mso-number-format:'\@';"></td>
                    <td class="text-right" style="mso-number-format:'\@';"></td>
                    <td class="text-left"></td>
                    <td class="text-left"></td>
                    <td class="text-left" style="mso-number-format:'\@';"></td>
                    <td class="text-left" style="mso-number-format:'\@';"></td>
                    <td class="text-left"></td>
                    <td class="text-left"></td>
                    <td class="text-left"></td>
                    <td class="text-right" style="mso-number-format:'\@';"></td>
                    <td class="text-left"></td>
                    <td class="text-left">HOSE COUPLING 63MM SS</td>
                    <td class="text-left" style="mso-number-format:'\@';">HC-63-SS</td>
                    <td class="text-right">2</td>
                    <td class="text-right">450.00</td>
                    <td class="text-right">18</td>
                    <td class="text-right">1062.00</td>
                </tr>
            </tbody>
        </table>
    </body>
    </html>
    <?php
    exit;
}

if (!function_exists('armor_xlsx_col_letter')) {
    function armor_xlsx_col_letter($index)
    {
        $index = (int)$index + 1;
        $letter = '';
        while ($index > 0) {
            $index--;
            $letter = chr(65 + ($index % 26)) . $letter;
            $index = intdiv($index, 26);
        }
        return $letter;
    }
}

if (!function_exists('armor_xlsx_escape')) {
    function armor_xlsx_escape($value)
    {
        return htmlspecialchars((string)$value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('armor_build_customer_sample_xlsx')) {
    function armor_build_customer_sample_xlsx($headers, $rows, $requiredHeaders)
    {
        if (!class_exists('ZipArchive')) {
            return false;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'crmxlsx');
        if ($tmp === false) {
            return false;
        }

        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
            @unlink($tmp);
            return false;
        }

        $required = [];
        foreach ($requiredHeaders as $name) {
            $required[strtolower($name)] = true;
        }

        $sheetRows = array_merge([$headers], $rows);
        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="18"/>'
            . '<cols>';
        for ($i = 0; $i < count($headers); $i++) {
            $sheetXml .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="20" customWidth="1"/>';
        }
        $sheetXml .= '</cols><sheetData>';

        foreach ($sheetRows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $sheetXml .= '<row r="' . $rowNum . '">';
            foreach ($headers as $cIdx => $headerName) {
                $value = ($rIdx === 0) ? $headerName : ($row[$cIdx] ?? '');
                $cellRef = armor_xlsx_col_letter($cIdx) . $rowNum;
                $style = ($rIdx === 0)
                    ? (isset($required[strtolower($headerName)]) ? 2 : 3)
                    : 1;
                $sheetXml .= '<c r="' . $cellRef . '" t="inlineStr" s="' . $style . '"><is><t xml:space="preserve">' . armor_xlsx_escape($value) . '</t></is></c>';
            }
            $sheetXml .= '</row>';
        }
        $sheetXml .= '</sheetData></worksheet>';

        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="3">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FF000000"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFF0000"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFD4D4D4"/></left><right style="thin"><color rgb="FFD4D4D4"/></right><top style="thin"><color rgb="FFD4D4D4"/></top><bottom style="thin"><color rgb="FFD4D4D4"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="4">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Customer Sample" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/styles.xml', $styles);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $binary = file_get_contents($tmp);
        @unlink($tmp);
        return ($binary === false || $binary === '') ? false : $binary;
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'sample_customer_excel') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!hasPermission('customer', 'adds') && !hasPermission('customer', 'views')) {
        die('Permission denied.');
    }

    $sampleSales = db_row("SELECT u.name
                           FROM users u
                           LEFT JOIN designation d ON d.id = u.designation_id
                           WHERE u.status = 1 AND d.name LIKE '%Sales Person%'
                           ORDER BY u.id ASC LIMIT 1");
    $sampleCategory = db_row("SELECT name FROM category WHERE status = 1 ORDER BY id ASC LIMIT 1");
    $sampleZone = db_row("SELECT name FROM zone WHERE status = 1 ORDER BY id ASC LIMIT 1");
    $sampleTransport = db_row("SELECT id, name FROM transport_by WHERE status = 1 ORDER BY id ASC LIMIT 1");
    $sampleTransportId = (int)($sampleTransport['id'] ?? 0);
    $sampleTransporter = $sampleTransportId > 0
        ? db_row("SELECT name FROM transporter_detail WHERE status = 1 AND transport_by_id = $sampleTransportId ORDER BY id ASC LIMIT 1")
        : null;

    $salesPersonName = $sampleSales['name'] ?? 'Rahul Mehta';
    $categoryName = $sampleCategory['name'] ?? 'FIRE FIGHTING PRODUCTS';
    $zoneName = $sampleZone['name'] ?? 'Central Zone';
    $transportByName = $sampleTransport['name'] ?? 'Road';
    $transporterName = $sampleTransporter['name'] ?? 'Eagle Cargo';

    $sampleCusts = [
        [
            'sales_person_name'          => $salesPersonName,
            'firm_name'                  => 'SEAWIND SYSTEM',
            'company_establish_date'     => '15-08-2010',
            'person_name'                => 'Seawind Info',
            'owner_dob'                  => '12-05-1985',
            'marriage_anniversary_date'  => '18-11-2012',
            'gst_no'                     => '24AAAAA0000A1Z5',
            'mobile_no'                  => '9876543210',
            'email'                      => 'info@seawind.com',
            'category_name'              => $categoryName,
            'client_code'                => 'GJ0001',
            'turnover'                   => '1000',
            'turnover_year'              => '2025-2026',
            'country_name'               => 'India',
            'state_name'                 => 'Gujarat',
            'city_name'                  => 'Rajkot',
            'zone_name'                  => $zoneName,
            'pincode'                    => '360001',
            'transport_by_name'          => $transportByName,
            'transporter_detail_name'    => $transporterName,
            'address'                    => 'Gondal Road, Rajkot',
            'remark'                     => 'Sample customer',
            'billing_address'            => 'Gondal Road, Rajkot',
            'is_channel_partner'         => 'No',
            'shipping_address'           => 'Gondal Road, Rajkot',
            'contact_phone_no'           => '9876500001',
            'contact_person_name'        => 'Amit Shah',
            'pan_no'                     => 'ABCDE1234F',
            'latitude'                   => '22.303895',
            'longitude'                  => '70.802160',
            'cash_discount'              => '0.00',
            'additional_discount'        => '0.00',
            'whatsapp_no'                => '9876543210',
            'cc_email'                   => 'cc@seawind.com',
            'purchasing_from'            => 'Rajkot',
            'address_line_2'             => 'Near Circle',
            'balance_type'               => 'Credit',
            'opening_balance'            => '0.00'
        ],
        [
            'sales_person_name'          => $salesPersonName,
            'firm_name'                  => 'ARMOR TRADERS',
            'company_establish_date'     => '01-04-2016',
            'person_name'                => 'Rajesh Patel',
            'owner_dob'                  => '20-01-1980',
            'marriage_anniversary_date'  => '',
            'gst_no'                     => '24BBBBB1111B1Z2',
            'mobile_no'                  => '9825012345',
            'email'                      => 'sales@armortraders.com',
            'category_name'              => $categoryName,
            'client_code'                => 'GJ0002',
            'turnover'                   => '2500',
            'turnover_year'              => '2025-2026',
            'country_name'               => 'India',
            'state_name'                 => 'Gujarat',
            'city_name'                  => 'Surat',
            'zone_name'                  => $zoneName,
            'pincode'                    => '395001',
            'transport_by_name'          => $transportByName,
            'transporter_detail_name'    => $transporterName,
            'address'                    => 'Ring Road, Surat',
            'remark'                     => '',
            'billing_address'            => 'Ring Road, Surat',
            'is_channel_partner'         => 'Yes',
            'shipping_address'           => 'Ring Road, Surat',
            'contact_phone_no'           => '9825000002',
            'contact_person_name'        => 'Mehul Patel',
            'pan_no'                     => 'BBBBB1111B',
            'latitude'                   => '21.170240',
            'longitude'                  => '72.831062',
            'cash_discount'              => '0.00',
            'additional_discount'        => '0.00',
            'whatsapp_no'                => '9825012345',
            'cc_email'                   => 'info@armortraders.com',
            'purchasing_from'            => 'Surat',
            'address_line_2'             => 'Opposite Market',
            'balance_type'               => 'Debit',
            'opening_balance'            => '500.00'
        ]
    ];

    $sampleHeaders = [
        'Sales Person',
        'Customer Company Name',
        'Company Establish Date',
        'Company Owner Name',
        "Owner's DOB",
        'Date of Marriage Anniversary',
        'GST No',
        'Mobile No',
        'Email',
        'Category',
        'Client Code',
        'Turnover',
        'Turnover Year',
        'Country',
        'State',
        'City',
        'Zone',
        'Pincode',
        'Transport By',
        'Transporter Detail',
        'Address',
        'Remark',
        'Billing Address',
        'Is Channel Partner',
        'Shipping Address',
        'Contact Phone No',
        'Contact Person Name',
        'Pan Number',
        'Latitude',
        'Longitude',
        'Cash Discount',
        'Additional Discount',
        'WhatsApp No',
        'CC Email',
        'Purchasing From',
        'Address Line 2',
        'Balance Type',
        'Opening Balance'
    ];
    $sampleRows = [];
    foreach ($sampleCusts as $sc) {
        $sampleRows[] = [
            $sc['sales_person_name'] ?? '',
            $sc['firm_name'] ?? '',
            $sc['company_establish_date'] ?? '',
            $sc['person_name'] ?? '',
            $sc['owner_dob'] ?? '',
            $sc['marriage_anniversary_date'] ?? '',
            $sc['gst_no'] ?? '',
            $sc['mobile_no'] ?? '',
            $sc['email'] ?? '',
            $sc['category_name'] ?? '',
            $sc['client_code'] ?? '',
            $sc['turnover'] ?? '0',
            $sc['turnover_year'] ?? '',
            $sc['country_name'] ?? 'India',
            $sc['state_name'] ?? 'Gujarat',
            $sc['city_name'] ?? '',
            $sc['zone_name'] ?? '',
            $sc['pincode'] ?? '',
            $sc['transport_by_name'] ?? '',
            $sc['transporter_detail_name'] ?? '',
            $sc['address'] ?? '',
            $sc['remark'] ?? '',
            $sc['billing_address'] ?? '',
            $sc['is_channel_partner'] ?? 'No',
            $sc['shipping_address'] ?? '',
            $sc['contact_phone_no'] ?? '',
            $sc['contact_person_name'] ?? '',
            $sc['pan_no'] ?? '',
            $sc['latitude'] ?? '',
            $sc['longitude'] ?? '',
            $sc['cash_discount'] ?? '0.00',
            $sc['additional_discount'] ?? '0.00',
            $sc['whatsapp_no'] ?? '',
            $sc['cc_email'] ?? '',
            $sc['purchasing_from'] ?? '',
            $sc['address_line_2'] ?? '',
            $sc['balance_type'] ?? '',
            $sc['opening_balance'] ?? '0.00'
        ];
    }

    $xlsxBinary = armor_build_customer_sample_xlsx(
        $sampleHeaders,
        $sampleRows,
        ['Sales Person', 'Customer Company Name', 'Company Owner Name', 'Mobile No', 'Email']
    );
    if ($xlsxBinary !== false) {
        $filename = 'Customer_Import_Sample_' . date('Y-m-d') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($xlsxBinary));
        header('Pragma: no-cache');
        header('Expires: 0');
        echo $xlsxBinary;
        exit;
    }

    $filename = 'Customer_Import_Sample_' . date('Y-m-d') . '.xls';
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    ?>
    <html xmlns:o="urn:schemas-microsoft-com:office:office"
          xmlns:x="urn:schemas-microsoft-com:office:excel"
          xmlns="http://www.w3.org/TR/REC-html40">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <!--[if gte mso 9]>
        <xml>
            <x:ExcelWorkbook>
                <x:ExcelWorksheets>
                    <x:ExcelWorksheet>
                        <x:Name>Customer Sample</x:Name>
                        <x:WorksheetOptions>
                            <x:DisplayGridlines/>
                        </x:WorksheetOptions>
                    </x:ExcelWorksheet>
                </x:ExcelWorksheets>
            </x:ExcelWorkbook>
        </xml>
        <![endif]-->
        <style>
            table {
                border-collapse: collapse;
                width: 100%;
                mso-displayed-decimal-separator: "\.";
                mso-displayed-thousand-separator: "\,";
            }
            th, td {
                border: 0.5pt solid #d4d4d4;
                padding: 5px 8px;
                vertical-align: middle;
                font-family: Calibri, Arial, sans-serif;
                font-size: 11pt;
            }
            .head-red {
                background-color: #ff0000;
                color: #ffffff;
                font-weight: bold;
                text-align: center;
                border: 0.5pt solid #d4d4d4;
            }
            .head-normal {
                background-color: #ffffff;
                color: #000000;
                font-weight: bold;
                text-align: center;
                border: 0.5pt solid #d4d4d4;
            }
            .text-left { text-align: left; border: 0.5pt solid #d4d4d4; }
            .text-right { text-align: right; border: 0.5pt solid #d4d4d4; }
            .text-center { text-align: center; border: 0.5pt solid #d4d4d4; }
        </style>
    </head>
    <body>
        <table border="1" cellpadding="5" cellspacing="0" style="border-collapse: collapse;">
            <thead>
                <tr>
                    <th class="head-red" style="width: 140px;">Sales Person</th>
                    <th class="head-red" style="width: 180px;">Customer Company Name</th>
                    <th class="head-normal" style="width: 150px;">Company Establish Date</th>
                    <th class="head-red" style="width: 150px;">Company Owner Name</th>
                    <th class="head-normal" style="width: 120px;">Owner's DOB</th>
                    <th class="head-normal" style="width: 180px;">Date of Marriage Anniversary</th>
                    <th class="head-normal" style="width: 140px;">GST No</th>
                    <th class="head-red" style="width: 120px;">Mobile No</th>
                    <th class="head-red" style="width: 180px;">Email</th>
                    <th class="head-normal" style="width: 160px;">Category</th>
                    <th class="head-normal" style="width: 110px;">Client Code</th>
                    <th class="head-normal" style="width: 110px;">Turnover</th>
                    <th class="head-normal" style="width: 120px;">Turnover Year</th>
                    <th class="head-normal" style="width: 100px;">Country</th>
                    <th class="head-normal" style="width: 110px;">State</th>
                    <th class="head-normal" style="width: 110px;">City</th>
                    <th class="head-normal" style="width: 110px;">Zone</th>
                    <th class="head-normal" style="width: 100px;">Pincode</th>
                    <th class="head-normal" style="width: 130px;">Transport By</th>
                    <th class="head-normal" style="width: 180px;">Transporter Detail</th>
                    <th class="head-normal" style="width: 160px;">Address</th>
                    <th class="head-normal" style="width: 160px;">Remark</th>
                    <th class="head-normal" style="width: 220px;">Billing Address</th>
                    <th class="head-normal" style="width: 140px;">Is Channel Partner</th>
                    <th class="head-normal" style="width: 220px;">Shipping Address</th>
                    <th class="head-normal" style="width: 130px;">Contact Phone No</th>
                    <th class="head-normal" style="width: 160px;">Contact Person Name</th>
                    <th class="head-normal" style="width: 120px;">Pan Number</th>
                    <th class="head-normal" style="width: 100px;">Latitude</th>
                    <th class="head-normal" style="width: 100px;">Longitude</th>
                    <th class="head-normal" style="width: 110px;">Cash Discount</th>
                    <th class="head-normal" style="width: 130px;">Additional Discount</th>
                    <th class="head-normal" style="width: 120px;">WhatsApp No</th>
                    <th class="head-normal" style="width: 180px;">CC Email</th>
                    <th class="head-normal" style="width: 130px;">Purchasing From</th>
                    <th class="head-normal" style="width: 180px;">Address Line 2</th>
                    <th class="head-normal" style="width: 130px;">Balance Type</th>
                    <th class="head-normal" style="width: 110px;">Opening Balance</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sampleCusts as $sc): ?>
                <tr>
                    <td class="text-left"><?= htmlspecialchars($sc['sales_person_name'] ?? '') ?></td>
                    <td class="text-left"><?= htmlspecialchars($sc['firm_name'] ?? '') ?></td>
                    <td class="text-center" style="mso-number-format:'\@';"><?= htmlspecialchars($sc['company_establish_date'] ?? '') ?></td>
                    <td class="text-left"><?= htmlspecialchars($sc['person_name'] ?? '') ?></td>
                    <td class="text-center" style="mso-number-format:'\@';"><?= htmlspecialchars($sc['owner_dob'] ?? '') ?></td>
                    <td class="text-center" style="mso-number-format:'\@';"><?= htmlspecialchars($sc['marriage_anniversary_date'] ?? '') ?></td>
                    <td class="text-left" style="mso-number-format:'\@';"><?= htmlspecialchars($sc['gst_no'] ?? '') ?></td>
                    <td class="text-right" style="mso-number-format:'\@';"><?= htmlspecialchars($sc['mobile_no'] ?? '') ?></td>
                    <td class="text-left"><?= htmlspecialchars($sc['email'] ?? '') ?></td>
                    <td class="text-left"><?= htmlspecialchars($sc['category_name'] ?? '') ?></td>
                    <td class="text-left" style="mso-number-format:'\@';"><?= htmlspecialchars($sc['client_code'] ?? '') ?></td>
                    <td class="text-right"><?= htmlspecialchars($sc['turnover'] ?? '0') ?></td>
                    <td class="text-left" style="mso-number-format:'\@';"><?= htmlspecialchars($sc['turnover_year'] ?? '') ?></td>
                    <td class="text-left"><?= htmlspecialchars($sc['country_name'] ?? 'India') ?></td>
                    <td class="text-left"><?= htmlspecialchars($sc['state_name'] ?? 'Gujarat') ?></td>
                    <td class="text-left"><?= htmlspecialchars($sc['city_name'] ?? '') ?></td>
                    <td class="text-left"><?= htmlspecialchars($sc['zone_name'] ?? '') ?></td>
                    <td class="text-right" style="mso-number-format:'\@';"><?= htmlspecialchars($sc['pincode'] ?? '') ?></td>
                    <td class="text-left"><?= htmlspecialchars($sc['transport_by_name'] ?? '') ?></td>
                    <td class="text-left"><?= htmlspecialchars($sc['transporter_detail_name'] ?? '') ?></td>
                    <td class="text-left"><?= htmlspecialchars($sc['address'] ?? '') ?></td>
                    <td class="text-left"><?= htmlspecialchars($sc['remark'] ?? '') ?></td>
                    <td class="text-left"><?= htmlspecialchars($sc['billing_address'] ?? '') ?></td>
                    <td class="text-center"><?= htmlspecialchars($sc['is_channel_partner'] ?? 'No') ?></td>
                    <td class="text-left"><?= htmlspecialchars($sc['shipping_address'] ?? '') ?></td>
                    <td class="text-right" style="mso-number-format:'\@';"><?= htmlspecialchars($sc['contact_phone_no'] ?? '') ?></td>
                    <td class="text-left"><?= htmlspecialchars($sc['contact_person_name'] ?? '') ?></td>
                    <td class="text-left" style="mso-number-format:'\@';"><?= htmlspecialchars($sc['pan_no'] ?? '') ?></td>
                    <td class="text-right"><?= htmlspecialchars($sc['latitude'] ?? '') ?></td>
                    <td class="text-right"><?= htmlspecialchars($sc['longitude'] ?? '') ?></td>
                    <td class="text-right"><?= htmlspecialchars($sc['cash_discount'] ?? '0.00') ?></td>
                    <td class="text-right"><?= htmlspecialchars($sc['additional_discount'] ?? '0.00') ?></td>
                    <td class="text-right" style="mso-number-format:'\@';"><?= htmlspecialchars($sc['whatsapp_no'] ?? '') ?></td>
                    <td class="text-left"><?= htmlspecialchars($sc['cc_email'] ?? '') ?></td>
                    <td class="text-left"><?= htmlspecialchars($sc['purchasing_from'] ?? '') ?></td>
                    <td class="text-left"><?= htmlspecialchars($sc['address_line_2'] ?? '') ?></td>
                    <td class="text-left"><?= htmlspecialchars($sc['balance_type'] ?? '') ?></td>
                    <td class="text-right"><?= htmlspecialchars($sc['opening_balance'] ?? '0.00') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </body>
    </html>
    <?php
    exit;
}

if (isset($_POST['action']) && $_POST['action'] === 'import_order_excel') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');

    if (!hasPermission('all-orders', 'adds')) {
        echo json_encode(['status' => false, 'message' => 'Permission denied: You do not have permission to add orders.']);
        exit;
    }

    if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['status' => false, 'message' => 'Please select a valid excel file.']);
        exit;
    }

    $fileTmp = $_FILES['excel_file']['tmp_name'];
    $fileContent = file_get_contents($fileTmp);
    if (empty($fileContent)) {
        echo json_encode(['status' => false, 'message' => 'Uploaded file is empty.']);
        exit;
    }

    // Helper parser for HTML-based Excel or CSV/TSV
    $rowsData = [];

    // Check if file is HTML Excel
    if (stripos($fileContent, '<table') !== false) {
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        // UTF-8 wrapper for DOMDocument
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $fileContent);
        libxml_clear_errors();

        $tables = $dom->getElementsByTagName('table');
        if ($tables->length > 0) {
            $table = $tables->item(0);
            $trNodes = $table->getElementsByTagName('tr');
            foreach ($trNodes as $tr) {
                $cells = [];
                foreach ($tr->childNodes as $child) {
                    if (in_array(strtolower($child->nodeName), ['td', 'th'])) {
                        $cells[] = trim($child->textContent);
                    }
                }
                if (!empty($cells)) {
                    $rowsData[] = $cells;
                }
            }
        }
    }

    // Fallback: CSV parsing if not HTML table
    if (empty($rowsData)) {
        if (($handle = fopen($fileTmp, 'r')) !== false) {
            while (($data = fgetcsv($handle, 2000, ",")) !== false) {
                if (!empty(array_filter($data, fn($v) => trim($v) !== ''))) {
                    $rowsData[] = array_map('trim', $data);
                }
            }
            fclose($handle);
        }
    }

    if (empty($rowsData)) {
        echo json_encode(['status' => false, 'message' => 'Could not read any rows from the file. Please ensure it is a valid format.']);
        exit;
    }

    // Identify the header row index
    // Expected header keywords: 'order no', 'customer name', 'product code', 'qty', etc.
    $headerRowIdx = -1;
    $colMap = [];

    foreach ($rowsData as $idx => $r) {
        $rowStr = strtolower(implode(' ', $r));
        if (str_contains($rowStr, 'customer name') && (str_contains($rowStr, 'product') || str_contains($rowStr, 'qty'))) {
            $headerRowIdx = $idx;
            foreach ($r as $cIdx => $cellText) {
                // Remove non-alphanumeric chars properly keeping all letters and numbers
                $cleaned = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string)$cellText));
                if (str_contains($cleaned, 'orderno')) $colMap['order_no'] = $cIdx;
                elseif (str_contains($cleaned, 'orderdate')) $colMap['order_date'] = $cIdx;
                elseif (str_contains($cleaned, 'podate')) $colMap['po_date'] = $cIdx;
                elseif ($cleaned === 'company' || str_contains($cleaned, 'companyname')) $colMap['company'] = $cIdx;
                elseif (str_contains($cleaned, 'customername')) $colMap['customer_name'] = $cIdx;
                elseif (str_contains($cleaned, 'clientcode')) $colMap['client_code'] = $cIdx;
                elseif (str_contains($cleaned, 'gst') && !str_contains($cleaned, 'percent') && !str_contains($cleaned, '%')) $colMap['gst_no'] = $cIdx;
                elseif (str_contains($cleaned, 'shipping')) $colMap['shipping_address'] = $cIdx;
                elseif (str_contains($cleaned, 'billing')) $colMap['billing_address'] = $cIdx;
                elseif (str_contains($cleaned, 'bookingpincode') || str_contains($cleaned, 'pincode') || $cleaned === 'pin') $colMap['booking_pincode'] = $cIdx;
                elseif (str_contains($cleaned, 'bookingplace') || str_contains($cleaned, 'place') || $cleaned === 'city') $colMap['booking_place'] = $cIdx;
                elseif (str_contains($cleaned, 'salesperson')) $colMap['sales_person'] = $cIdx;
                elseif (str_contains($cleaned, 'productname')) $colMap['product_name'] = $cIdx;
                elseif (str_contains($cleaned, 'productcode')) $colMap['product_code'] = $cIdx;
                elseif ($cleaned === 'qty' || str_contains($cleaned, 'quantity')) $colMap['qty'] = $cIdx;
                elseif ($cleaned === 'amount' || str_contains($cleaned, 'price') || str_contains($cleaned, 'rate')) $colMap['price'] = $cIdx;
                elseif (str_contains($cleaned, 'gst') && (str_contains($cleaned, 'percent') || str_contains($cleaned, '%'))) $colMap['gst_percent'] = $cIdx;
                elseif (str_contains($cleaned, 'totalamount') || str_contains($cleaned, 'grandtotal')) $colMap['total_amount'] = $cIdx;
            }
            break;
        }
    }

    if ($headerRowIdx === -1 || !isset($colMap['customer_name'])) {
        echo json_encode(['status' => false, 'message' => 'Invalid Excel structure! Table header with "customer name" and "Product name / product code" could not be found.']);
        exit;
    }

    // Default terms & condition
    $defTerms = db_row("SELECT id, name FROM terms_condition WHERE status = 1 ORDER BY id ASC LIMIT 1");
    $defTermsId = (int)($defTerms['id'] ?? 1);

    // Default customer type
    $defCustType = db_row("SELECT id FROM customer_type WHERE status = 1 ORDER BY id ASC LIMIT 1");
    $defCustTypeId = (int)($defCustType['id'] ?? 1);

    $currentUserId = getCurrentUserId();
    $totalRows = count($rowsData);
    $errors = [];
    $groupedOrders = []; // Group items by Order (order_no or customer+date)

    // Pre-cache Customers
    $allCustomers = db_rows("SELECT id, firm_name, person_name, client_code, customer_type_id, gst_no, address, city_id, state_id, pincode FROM customer");
    $custByClientCode = [];
    $custByName = [];
    foreach ($allCustomers as $c) {
        if (!empty($c['client_code'])) {
            $custByClientCode[strtolower(trim($c['client_code']))] = $c;
        }
        if (!empty($c['firm_name'])) {
            $custByName[strtolower(trim($c['firm_name']))] = $c;
        }
        if (!empty($c['person_name'])) {
            $custByName[strtolower(trim($c['person_name']))] = $c;
        }
    }

    // Pre-cache Users (Sales Persons)
    $allUsers = db_rows("SELECT id, name FROM users WHERE status = 1");
    $usersByName = [];
    foreach ($allUsers as $u) {
        $usersByName[strtolower(trim($u['name']))] = (int)$u['id'];
    }

    // Pre-cache Products and Variants
    $allProducts = db_rows("SELECT p.id, p.name, p.hsn_code, p.tax_id, p.sales_unit_id, pv.id AS pv_id, pv.product_code, pv.price, pv.variant_id, t.value AS tax_value
                            FROM product p
                            LEFT JOIN product_variant pv ON pv.product_id = p.id
                            LEFT JOIN tax t ON t.id = p.tax_id");
    $prodByCode = [];
    $prodByName = [];
    foreach ($allProducts as $p) {
        if (!empty($p['product_code'])) {
            $prodByCode[strtolower(trim($p['product_code']))] = $p;
        }
        if (!empty($p['name'])) {
            $prodByName[strtolower(trim($p['name']))] = $p;
        }
    }

    // Fallback defaults for missing products
    $defCategory = db_row("SELECT id FROM category WHERE status = 1 ORDER BY id ASC LIMIT 1");
    $defCategoryId = (int)($defCategory['id'] ?? 1);
    $defSubCategory = db_row("SELECT id FROM sub_category WHERE status = 1 ORDER BY id ASC LIMIT 1");
    $defSubCategoryId = (int)($defSubCategory['id'] ?? 1);
    $defUnit = db_row("SELECT id FROM unit WHERE status = 1 ORDER BY id ASC LIMIT 1");
    $defUnitId = (int)($defUnit['id'] ?? 1);
    $allTaxes = db_rows("SELECT id, value FROM tax WHERE status = 1");
    $taxMapByVal = [];
    foreach ($allTaxes as $t) {
        $taxMapByVal[(int)round((float)$t['value'])] = (int)$t['id'];
    }

    // Fallback defaults for missing Customer & Sales Person
    $defRole = db_row("SELECT id FROM roles WHERE status = 1 ORDER BY id ASC LIMIT 1");
    $defRoleId = (int)($defRole['id'] ?? 1);
    $defDesig = db_row("SELECT id FROM designation WHERE status = 1 ORDER BY order_by DESC LIMIT 1");
    $defDesigId = (int)($defDesig['id'] ?? 1);
    $defCountry = db_row("SELECT id FROM country WHERE status = 1 ORDER BY id ASC LIMIT 1");
    $defCountryId = (int)($defCountry['id'] ?? 1);
    $defState = db_row("SELECT id FROM state WHERE status = 1 ORDER BY id ASC LIMIT 1");
    $defStateId = (int)($defState['id'] ?? 1);
    $defCity = db_row("SELECT id FROM city WHERE status = 1 ORDER BY id ASC LIMIT 1");
    $defCityId = (int)($defCity['id'] ?? 1);

    // State tracking for multi-product rows under the same order
    $lastCust = null;
    $lastUserId = 0;
    $lastOrderNo = '';
    $lastOrderDate = '';
    $lastPoDate = '';
    $lastShipping = '';
    $lastBilling = '';
    $lastBPlace = '';
    $lastBPincode = '';
    $lastGroupKey = '';
    $skippedProductsCount = 0;

    // First pass: validate, match/create customer & sales person, and group each data row
    for ($i = $headerRowIdx + 1; $i < $totalRows; $i++) {
        $row = $rowsData[$i];
        if (empty(array_filter($row, fn($v) => trim($v) !== ''))) {
            continue; // Skip blank rows
        }

        $rowNum = $i + 1;

        $cleanField = function($val) {
            return trim(str_replace(["\xc2\xa0", "&nbsp;", "\r", "\n", "\t"], ' ', (string)($val ?? '')));
        };

        $clientCode = isset($colMap['client_code']) ? $cleanField($row[$colMap['client_code']] ?? '') : '';
        $custName = isset($colMap['customer_name']) ? $cleanField($row[$colMap['customer_name']] ?? '') : '';
        $salesName = isset($colMap['sales_person']) ? $cleanField($row[$colMap['sales_person']] ?? '') : '';
        $gstNo = isset($colMap['gst_no']) ? $cleanField($row[$colMap['gst_no']] ?? '') : '';
        $pCode = isset($colMap['product_code']) ? $cleanField($row[$colMap['product_code']] ?? '') : '';
        $pName = isset($colMap['product_name']) ? $cleanField($row[$colMap['product_name']] ?? '') : '';
        $qty = isset($colMap['qty']) ? (float)str_replace(',', '', $cleanField($row[$colMap['qty']] ?? '1')) : 1;
        $price = isset($colMap['price']) ? (float)str_replace(['₹', ',', ' '], '', $cleanField($row[$colMap['price']] ?? '0')) : 0;
        $gstPercentRaw = isset($colMap['gst_percent']) ? $cleanField($row[$colMap['gst_percent']] ?? '') : '';
        $orderNo = isset($colMap['order_no']) ? $cleanField($row[$colMap['order_no']] ?? '') : '';
        $orderDate = isset($colMap['order_date']) ? $cleanField($row[$colMap['order_date']] ?? '') : '';
        $poDate = isset($colMap['po_date']) ? $cleanField($row[$colMap['po_date']] ?? '') : '';
        $shipping = isset($colMap['shipping_address']) ? $cleanField($row[$colMap['shipping_address']] ?? '') : '';
        $billing = isset($colMap['billing_address']) ? $cleanField($row[$colMap['billing_address']] ?? '') : '';
        $bPlace = isset($colMap['booking_place']) ? $cleanField($row[$colMap['booking_place']] ?? '') : '';
        $bPincode = isset($colMap['booking_pincode']) ? $cleanField($row[$colMap['booking_pincode']] ?? '') : '';

        // Match Customer: if empty customer columns but preceded by an order, inherit previous order info
        $matchedCust = null;
        if ($clientCode !== '' && isset($custByClientCode[strtolower($clientCode)])) {
            $matchedCust = $custByClientCode[strtolower($clientCode)];
        } elseif ($custName !== '' && isset($custByName[strtolower($custName)])) {
            $matchedCust = $custByName[strtolower($custName)];
        } elseif ($clientCode === '' && $custName === '' && !empty($lastCust)) {
            // Inherit from preceding row for multi-product orders
            $matchedCust = $lastCust;
        }

        // If Customer does NOT exist, auto-create Customer in CRM
        if (!$matchedCust && ($custName !== '' || $clientCode !== '')) {
            $newFirmName = $custName !== '' ? $custName : 'Customer ' . $clientCode;
            $newClientCode = $clientCode !== '' ? $clientCode : ('CC-' . strtoupper(substr(md5($newFirmName . time()), 0, 6)));
            $newAddr = $billing ?: ($shipping ?: 'India');
            $newFirmNameEsc = db_escape($newFirmName);
            $newClientCodeEsc = db_escape($newClientCode);
            $newGstEsc = db_escape($gstNo);
            $newAddrEsc = db_escape($newAddr);
            $newShipEsc = db_escape($shipping ?: $newAddr);
            $newBPincodeEsc = db_escape($bPincode);

            $insCustSql = "INSERT INTO customer (
                customer_type_id, firm_name, person_name, client_code, gst_no,
                address, billing_address, shipping_address, pincode,
                country_id, state_id, city_id, status, created_by, updated_by, created_at, updated_at
            ) VALUES (
                $defCustTypeId, '$newFirmNameEsc', '$newFirmNameEsc', '$newClientCodeEsc', '$newGstEsc',
                '$newAddrEsc', '$newAddrEsc', '$newShipEsc', '$newBPincodeEsc',
                $defCountryId, $defStateId, $defCityId, 1, $currentUserId, $currentUserId, NOW(), NOW()
            )";

            if (mysqli_query($conn, $insCustSql)) {
                $newCustId = mysqli_insert_id($conn);
                $matchedCust = [
                    'id'               => $newCustId,
                    'firm_name'        => $newFirmName,
                    'person_name'      => $newFirmName,
                    'client_code'      => $newClientCode,
                    'customer_type_id' => $defCustTypeId,
                    'gst_no'           => $gstNo,
                    'address'          => $newAddr,
                    'city_id'          => $defCityId,
                    'state_id'         => $defStateId,
                    'pincode'          => $bPincode
                ];

                // Cache for subsequent rows
                $custByClientCode[strtolower($newClientCode)] = $matchedCust;
                $custByName[strtolower($newFirmName)] = $matchedCust;
            }
        }

        if (!$matchedCust) {
            $errors[] = "Row #{$rowNum}: Customer name athva client code missing chhe.";
            continue;
        }

        // Match Sales Person: if empty, inherit from previous row or default to current user
        $matchedUserId = 0;
        if ($salesName !== '') {
            $matchedUserId = $usersByName[strtolower($salesName)] ?? 0;
        } elseif (!empty($lastUserId)) {
            $matchedUserId = $lastUserId;
        }

        // If Sales Person does NOT exist, auto-create Sales Person User in CRM
        if (!$matchedUserId && $salesName !== '') {
            $newUserNameEsc = db_escape($salesName);
            $randomUserTag = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $salesName)) . rand(100, 999);
            $newEmail = $randomUserTag . '@armorsteel.com';
            $defaultHashedPass = password_hash('123456', PASSWORD_BCRYPT);

            $insUserSql = "INSERT INTO users (
                role_id, designation_id, name, username, email, password,
                country_id, state_id, city_id, user_type, status, created_by, created_at, updated_at
            ) VALUES (
                $defRoleId, $defDesigId, '$newUserNameEsc', '$randomUserTag', '$newEmail', '$defaultHashedPass',
                $defCountryId, $defStateId, $defCityId, 'user', 1, $currentUserId, NOW(), NOW()
            )";

            if (mysqli_query($conn, $insUserSql)) {
                $matchedUserId = mysqli_insert_id($conn);
                $usersByName[strtolower($salesName)] = $matchedUserId;
            }
        }

        if (!$matchedUserId) {
            $matchedUserId = $currentUserId ?: 1;
        }

        $currOrderNo = $orderNo !== '' ? $orderNo : $lastOrderNo;
        $currOrderDate = $orderDate !== '' ? $orderDate : ($lastOrderDate ?: date('Y-m-d'));
        $currPoDate = $poDate !== '' ? $poDate : $lastPoDate;
        $currShipping = $shipping !== '' ? $shipping : ($lastShipping ?: ($matchedCust['address'] ?? ''));
        $currBilling = $billing !== '' ? $billing : ($lastBilling ?: ($matchedCust['address'] ?? ''));
        $currBPlace = $bPlace !== '' ? $bPlace : $lastBPlace;
        $currBPincode = $bPincode !== '' ? $bPincode : ($lastBPincode ?: ($matchedCust['pincode'] ?? ''));

        // Group Key: use Order No if present, otherwise unique per Customer + Date + sequential order batch
        if (!empty($currOrderNo)) {
            $groupKey = 'ORD_' . $currOrderNo;
        } elseif ($clientCode === '' && $custName === '' && !empty($lastGroupKey)) {
            $groupKey = $lastGroupKey;
        } else {
            $groupKey = 'CUST_' . $matchedCust['id'] . '_' . ($currOrderDate ?: date('Y-m-d')) . '_' . $i;
        }

        // Update state tracking
        $lastCust = $matchedCust;
        $lastUserId = $matchedUserId;
        $lastOrderNo = $currOrderNo;
        $lastOrderDate = $currOrderDate;
        $lastPoDate = $currPoDate;
        $lastShipping = $currShipping;
        $lastBilling = $currBilling;
        $lastBPlace = $currBPlace;
        $lastBPincode = $currBPincode;
        $lastGroupKey = $groupKey;

        // Match Product in CRM
        $matchedProduct = null;
        if ($pCode !== '' && isset($prodByCode[strtolower($pCode)])) {
            $matchedProduct = $prodByCode[strtolower($pCode)];
        } elseif ($pName !== '' && isset($prodByName[strtolower($pName)])) {
            $matchedProduct = $prodByName[strtolower($pName)];
        }

        // USER REQUIREMENT: "jo product na hoy to te order product ni entry ny pde"
        // If product does NOT exist in CRM, do NOT create product and do NOT add entry into order_items
        if (!$matchedProduct) {
            $skippedProductsCount++;
            continue; // Skip this product entry
        }

        // Determine Tax Rate from Excel GST column or product default or 18%
        $taxVal = 18.0;
        if ($gstPercentRaw !== '' && is_numeric(str_replace('%', '', $gstPercentRaw))) {
            $taxVal = (float)str_replace('%', '', $gstPercentRaw);
        } elseif (isset($matchedProduct['tax_value'])) {
            $taxVal = (float)$matchedProduct['tax_value'];
        }

        // Price fallback
        if ($price <= 0) {
            $price = (float)($matchedProduct['price'] ?? 0);
        }

        if (!isset($groupedOrders[$groupKey])) {
            $groupedOrders[$groupKey] = [
                'order_no'           => $currOrderNo,
                'customer_id'        => (int)$matchedCust['id'],
                'customer_type_id'   => (int)($matchedCust['customer_type_id'] ?: $defCustTypeId),
                'sales_executive_id' => $matchedUserId,
                'order_date'         => !empty($currOrderDate) ? formatDate($currOrderDate, 'Y-m-d') : date('Y-m-d'),
                'po_date'            => !empty($currPoDate) ? formatDate($currPoDate, 'Y-m-d') : null,
                'booking_place'      => $currBPlace,
                'booking_pincode'    => $currBPincode,
                'shipping_address'   => $currShipping ?: ($matchedCust['address'] ?? ''),
                'billing_address'    => $currBilling ?: ($matchedCust['address'] ?? ''),
                'items'              => []
            ];
        }

        $itemAmount = $qty * $price;
        $itemTaxAmt = round(($itemAmount * $taxVal) / 100, 2);
        $itemSubTot = $itemAmount + $itemTaxAmt;

        $groupedOrders[$groupKey]['items'][] = [
            'product_id'     => (int)$matchedProduct['id'],
            'variant_id'     => (int)($matchedProduct['variant_id'] ?? 0),
            'brand_id'       => 0,
            'unit_id'        => (int)($matchedProduct['sales_unit_id'] ?? 0),
            'order_qty'      => $qty,
            'qty_nos'        => $qty,
            'qty'            => $qty,
            'product_code'   => $matchedProduct['product_code'] ?: $pCode,
            'hsn_code'       => $matchedProduct['hsn_code'] ?: '',
            'description'    => $matchedProduct['name'] ?: $pName,
            'price'          => $price,
            'rate'           => $price,
            'discount_flat'  => 0,
            'discount_percentage' => 0,
            'discount_amount'=> 0,
            'tax_percentage' => $taxVal,
            'tax_amount'     => $itemTaxAmt,
            'amount'         => $itemAmount,
            'taxable_amount' => $itemAmount,
            'sub_total'      => $itemSubTot
        ];
    }

    // Filter out any grouped orders that ended up with 0 items (e.g. if all products in that order didn't exist in CRM)
    $groupedOrders = array_filter($groupedOrders, function($ord) {
        return !empty($ord['items']);
    });

    if (!empty($errors)) {
        echo json_encode([
            'status'  => false,
            'message' => "Excel Validation Failed (" . count($errors) . " issues):<br>" . implode("<br>", array_slice($errors, 0, 10)) . (count($errors) > 10 ? "<br>...and more." : "")
        ]);
        exit;
    }

    if (empty($groupedOrders)) {
        echo json_encode(['status' => false, 'message' => 'No valid order rows found in the uploaded file.']);
        exit;
    }

    // Helper for generating next order number
    $countRow = db_row("SELECT COUNT(*) as cnt FROM orders");
    $nextNumber = ((int)($countRow['cnt'] ?? 0)) + 1;

    // Begin DB transaction
    mysqli_begin_transaction($conn);

    try {
        $createdCount = 0;

        foreach ($groupedOrders as $ord) {
            $finalOrderNo = trim($ord['order_no']);
            if (empty($finalOrderNo)) {
                $finalOrderNo = 'PI/' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
                while (db_row("SELECT id FROM orders WHERE order_no = '" . db_escape($finalOrderNo) . "' LIMIT 1")) {
                    $nextNumber++;
                    $finalOrderNo = 'PI/' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
                }
                $nextNumber++;
            } else {
                // If order_no exists, throw error
                if (db_row("SELECT id FROM orders WHERE order_no = '" . db_escape($finalOrderNo) . "' LIMIT 1")) {
                    throw new Exception("Order No. '{$finalOrderNo}' already exists in the system.");
                }
            }

            // Calculate Order Financials
            $totalQty = 0;
            $totalTaxable = 0;
            $totalTax = 0;
            $grandTotal = 0;

            foreach ($ord['items'] as $it) {
                $totalQty += (float)$it['order_qty'];
                $totalTaxable += (float)$it['taxable_amount'];
                $totalTax += (float)$it['tax_amount'];
                $grandTotal += (float)$it['sub_total'];
            }

            $orderNoEsc = db_escape($finalOrderNo);
            $orderDate = $ord['order_date'];
            $poDateVal = !empty($ord['po_date']) ? "'" . $ord['po_date'] . "'" : "NULL";
            $bPlaceEsc = db_escape($ord['booking_place']);
            $bPincodeEsc = db_escape($ord['booking_pincode']);
            $shipEsc = db_escape($ord['shipping_address']);
            $billEsc = db_escape($ord['billing_address']);
            $cId = (int)$ord['customer_id'];
            $ctId = (int)$ord['customer_type_id'];
            $seId = (int)$ord['sales_executive_id'];

            $insertOrderSql = "INSERT INTO orders (
                quotation_id, customer_type_id, customer_id, order_no, order_date,
                challan_no, po_no, po_date, vendor_code, tender_code,
                transport_by_id, transporter_detail_id, booking_place, booking_pincode, max_dispatch_date,
                terms_condition_id, sales_executive_id,
                shipping_address, billing_address,
                total_qty, total_amount,
                cash_discount_percent, cash_discount_amount,
                additional_discount_percent, additional_discount_amount,
                total_taxable, sub_total, total_tax, gst_on_off, tcs_on_off, tcs_amount,
                round_off, grand_total,
                remark, terms_conditions_content,
                status, created_by, updated_by, created_at, updated_at
            ) VALUES (
                0, $ctId, $cId, '$orderNoEsc', '$orderDate',
                '', '', $poDateVal, '', '',
                0, 0, '$bPlaceEsc', '$bPincodeEsc', NULL,
                $defTermsId, $seId,
                '$shipEsc', '$billEsc',
                $totalQty, $totalTaxable,
                0, 0,
                0, 0,
                $totalTaxable, $totalTaxable, $totalTax, 1, 0, 0,
                0, $grandTotal,
                'Imported via Excel', '',
                1, $currentUserId, $currentUserId, NOW(), NOW()
            )";

            if (!mysqli_query($conn, $insertOrderSql)) {
                throw new Exception("Failed to insert order: " . mysqli_error($conn));
            }

            $orderId = mysqli_insert_id($conn);

            // Insert Items
            foreach ($ord['items'] as $it) {
                $pId = (int)$it['product_id'];
                $vId = (int)$it['variant_id'];
                $bId = (int)$it['brand_id'];
                $uId = (int)$it['unit_id'];
                $oQty = (float)$it['order_qty'];
                $pCode = db_escape($it['product_code']);
                $hCode = db_escape($it['hsn_code']);
                $desc = db_escape($it['description']);
                $price = (float)$it['price'];
                $taxPct = (float)$it['tax_percentage'];
                $taxAmt = (float)$it['tax_amount'];
                $taxableAmt = (float)$it['taxable_amount'];
                $itemSubTot = (float)$it['sub_total'];

                $insertItemSql = "INSERT INTO order_items (
                    order_id, product_id, variant_id, brand_id, unit_id,
                    order_qty, product_code, hsn_code, description,
                    qty_nos, price, qty, rate,
                    discount_flat, discount_percentage, discount_amount,
                    tax_percentage, tax_amount, amount, taxable_amount, sub_total, created_at
                ) VALUES (
                    $orderId, $pId, $vId, $bId, $uId,
                    $oQty, '$pCode', '$hCode', '$desc',
                    $oQty, $price, $oQty, $price,
                    0, 0, 0,
                    $taxPct, $taxAmt, $taxableAmt, $taxableAmt, $itemSubTot, NOW()
                )";

                if (!mysqli_query($conn, $insertItemSql)) {
                    throw new Exception("Failed to insert order item: " . mysqli_error($conn));
                }
            }

            $createdCount++;
        }

        mysqli_commit($conn);
        $succMsg = "{$createdCount} order(s) successfully imported and created!";
        if ($skippedProductsCount > 0) {
            $succMsg .= " ({$skippedProductsCount} item(s) skipped because they do not exist in CRM products).";
        }
        echo json_encode([
            'status'  => true,
            'message' => $succMsg
        ]);
        exit;

    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo json_encode([
            'status'  => false,
            'message' => 'Error importing orders: ' . $e->getMessage()
        ]);
        exit;
    }
}

if (isset($_POST['action']) && $_POST['action'] === 'import_customer_excel') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');

    if (!hasPermission('customer', 'adds')) {
        echo json_encode(['status' => false, 'message' => 'Permission denied: You do not have permission to add customer.']);
        exit;
    }

    if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['status' => false, 'message' => 'Please select a valid excel file.']);
        exit;
    }

    $fileTmp = $_FILES['excel_file']['tmp_name'];
    $fileContent = file_get_contents($fileTmp);
    if (empty($fileContent)) {
        echo json_encode(['status' => false, 'message' => 'Uploaded file is empty.']);
        exit;
    }

    if (stripos($fileContent, 'Excel Workbook Frameset') !== false) {
        echo json_encode(['status' => false, 'message' => 'Excel saved this file as a web page, and the customer rows are stored outside the uploaded file. Open the file in Excel, use Save As, choose Excel Workbook (.xlsx), and import that .xlsx file.']);
        exit;
    }

    $rowsData = [];

    // 1. Try parsing as standard modern Excel (.xlsx / Zip)
    if (class_exists('ZipArchive')) {
        $zip = new ZipArchive();
        if ($zip->open($fileTmp) === true) {
            // Read shared strings
            $sharedStrings = [];
            $ssXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($ssXml) {
                $ssDom = @simplexml_load_string($ssXml);
                if ($ssDom && isset($ssDom->si)) {
                    foreach ($ssDom->si as $val) {
                        if (isset($val->t)) {
                            $sharedStrings[] = (string)$val->t;
                        } elseif (isset($val->r)) {
                            $tPart = '';
                            foreach ($val->r as $rPart) {
                                $tPart .= (string)$rPart->t;
                            }
                            $sharedStrings[] = $tPart;
                        } else {
                            $sharedStrings[] = '';
                        }
                    }
                }
            }

            // Read first worksheet
            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            if ($sheetXml === false) {
                for ($zi = 0; $zi < $zip->numFiles; $zi++) {
                    $zipName = $zip->getNameIndex($zi);
                    if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', $zipName)) {
                        $sheetXml = $zip->getFromName($zipName);
                        break;
                    }
                }
            }
            if ($sheetXml) {
                $sheetDom = @simplexml_load_string($sheetXml);
                if ($sheetDom && isset($sheetDom->sheetData->row)) {
                    foreach ($sheetDom->sheetData->row as $rowNode) {
                        $rowCells = [];
                        foreach ($rowNode->c as $cNode) {
                            $cellRef = (string)$cNode['r'];
                            // Extract column index from A1, B1, etc.
                            preg_match('/^([A-Z]+)/', $cellRef, $matches);
                            $colLetters = $matches[1] ?? 'A';
                            $colIndex = 0;
                            for ($l = 0; $l < strlen($colLetters); $l++) {
                                $colIndex = $colIndex * 26 + (ord($colLetters[$l]) - 64);
                            }
                            $colIndex--; // 0-indexed

                            $tType = (string)$cNode['t'];
                            $val = isset($cNode->v) ? (string)$cNode->v : '';
                            if ($tType === 's' && isset($sharedStrings[(int)$val])) {
                                $val = $sharedStrings[(int)$val];
                            } elseif ($tType === 'inlineStr') {
                                if (isset($cNode->is->t)) {
                                    $val = (string)$cNode->is->t;
                                } elseif (isset($cNode->is->r)) {
                                    $tPart = '';
                                    foreach ($cNode->is->r as $rPart) {
                                        $tPart .= (string)$rPart->t;
                                    }
                                    $val = $tPart;
                                }
                            }
                            $rowCells[$colIndex] = trim((string)$val);
                        }
                        if (!empty($rowCells)) {
                            $maxCol = max(array_keys($rowCells));
                            $fullRow = [];
                            for ($c = 0; $c <= $maxCol; $c++) {
                                $fullRow[$c] = $rowCells[$c] ?? '';
                            }
                            if (!empty(array_filter($fullRow, fn($v) => trim($v) !== ''))) {
                                $rowsData[] = $fullRow;
                            }
                        }
                    }
                }
            }
            $zip->close();
        }
    }

    // 2. Fallback: Excel 2003 XML Spreadsheet
    if (empty($rowsData) && (stripos($fileContent, 'urn:schemas-microsoft-com:office:spreadsheet') !== false || stripos($fileContent, '<Workbook') !== false)) {
        $xml = @simplexml_load_string($fileContent);
        if ($xml) {
            $ssNs = 'urn:schemas-microsoft-com:office:spreadsheet';
            $xml->registerXPathNamespace('ss', $ssNs);
            $worksheets = $xml->xpath('//ss:Worksheet');
            if (!empty($worksheets)) {
                $table = $worksheets[0]->children($ssNs)->Table;
                if ($table) {
                    foreach ($table->children($ssNs)->Row as $rowNode) {
                        $cells = [];
                        $col = 0;
                        foreach ($rowNode->children($ssNs)->Cell as $cellNode) {
                            $attrs = $cellNode->attributes($ssNs);
                            if (isset($attrs['Index'])) {
                                $col = ((int)$attrs['Index']) - 1;
                            }
                            $dataNode = $cellNode->children($ssNs)->Data;
                            $cells[$col] = trim((string)$dataNode);
                            $col++;
                        }
                        if (!empty($cells)) {
                            $maxCol = max(array_keys($cells));
                            $fullRow = [];
                            for ($c = 0; $c <= $maxCol; $c++) {
                                $fullRow[$c] = $cells[$c] ?? '';
                            }
                            if (!empty(array_filter($fullRow, fn($v) => trim($v) !== ''))) {
                                $rowsData[] = $fullRow;
                            }
                        }
                    }
                }
            }
        }
    }

    // 3. Fallback: Check if HTML Excel (.xls HTML table)
    if (empty($rowsData) && stripos($fileContent, '<table') !== false) {
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $fileContent);
        libxml_clear_errors();

        $tables = $dom->getElementsByTagName('table');
        $fallbackRows = [];
        for ($t = 0; $t < $tables->length; $t++) {
            $tableRows = [];
            $table = $tables->item($t);
            $trNodes = $table->getElementsByTagName('tr');
            foreach ($trNodes as $tr) {
                $cells = [];
                foreach ($tr->childNodes as $child) {
                    if (in_array(strtolower($child->nodeName), ['td', 'th'])) {
                        $cells[] = trim(preg_replace('/\s+/', ' ', $child->textContent));
                    }
                }
                if (!empty($cells) && !empty(array_filter($cells, fn($v) => trim($v) !== ''))) {
                    $tableRows[] = $cells;
                }
            }
            if (empty($tableRows)) {
                continue;
            }
            if (empty($fallbackRows)) {
                $fallbackRows = $tableRows;
            }
            foreach ($tableRows as $candidateRow) {
                $normCells = array_map(function ($c) {
                    return strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string)$c));
                }, $candidateRow);
                if (in_array('customercompanyname', $normCells) || in_array('companyownername', $normCells) || in_array('firmname', $normCells)) {
                    $rowsData = $tableRows;
                    break 2;
                }
            }
        }
        if (empty($rowsData) && !empty($fallbackRows)) {
            $rowsData = $fallbackRows;
        }
    }

    // 4. Fallback: CSV / TSV
    $looksLikeMarkup = stripos($fileContent, '<html') !== false || stripos($fileContent, '<?xml') !== false || stripos($fileContent, '<Workbook') !== false;
    $looksLikeBinary = strncmp($fileContent, "\xD0\xCF\x11\xE0", 4) === 0 || strncmp($fileContent, 'PK', 2) === 0;
    if (empty($rowsData) && !$looksLikeMarkup && !$looksLikeBinary) {
        if (($handle = fopen($fileTmp, 'r')) !== false) {
            while (($data = fgetcsv($handle, 0, ",")) !== false) {
                if (!empty(array_filter($data, fn($v) => trim($v) !== ''))) {
                    $rowsData[] = array_map('trim', $data);
                }
            }
            fclose($handle);
        }
    }

    if (empty($rowsData)) {
        if ($looksLikeBinary && strncmp($fileContent, "\xD0\xCF\x11\xE0", 4) === 0) {
            echo json_encode(['status' => false, 'message' => 'This .xls file uses the older Excel binary format. Open it in Excel, use Save As, choose Excel Workbook (.xlsx) or CSV, and import that file.']);
            exit;
        }
        echo json_encode(['status' => false, 'message' => 'Could not read any rows from the file. Please ensure it is a valid format (.xlsx, .xls, .csv).']);
        exit;
    }

    // Find Header Row
    $headerRowIdx = -1;
    $colMap = [];

    foreach ($rowsData as $idx => $r) {
        // Normalize each cell by stripping extra spaces and non-alphanumeric chars
        $normCells = array_map(function($c) {
            return strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string)$c));
        }, $r);

        // Check if this row contains 'customercompanyname', 'firmname', 'customername', 'personname', or 'firm'
        $hasFirm = in_array('customercompanyname', $normCells) || in_array('firmname', $normCells) || in_array('firm', $normCells) || in_array('customername', $normCells);
        $hasPerson = in_array('companyownername', $normCells) || in_array('personnamecompanyownername', $normCells) || in_array('personname', $normCells) || in_array('person', $normCells) || in_array('contactperson', $normCells);
        $hasMobile = in_array('mobileno', $normCells) || in_array('mobile', $normCells) || in_array('phone', $normCells);

        if ($hasFirm || ($hasPerson && $hasMobile)) {
            $headerRowIdx = $idx;
            foreach ($r as $cIdx => $cellText) {
                $cleaned = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string)$cellText));
                if (str_contains($cleaned, 'salesperson') || str_contains($cleaned, 'salesofficer') || str_contains($cleaned, 'salesexecutive')) $colMap['sales_person'] = $cIdx;
                elseif (str_contains($cleaned, 'companyestablishdate') || str_contains($cleaned, 'establishdate')) $colMap['company_establish_date'] = $cIdx;
                elseif (str_contains($cleaned, 'ownersdob') || $cleaned === 'ownerdob' || $cleaned === 'dob') $colMap['owner_dob'] = $cIdx;
                elseif (str_contains($cleaned, 'marriageanniversary') || str_contains($cleaned, 'anniversary')) $colMap['marriage_anniversary_date'] = $cIdx;
                elseif (str_contains($cleaned, 'contactphoneno') || str_contains($cleaned, 'contactphone') || $cleaned === 'contactno') $colMap['contact_phone_no'] = $cIdx;
                elseif (str_contains($cleaned, 'contactpersonname') || str_contains($cleaned, 'contactperson')) $colMap['contact_person_name'] = $cIdx;
                elseif (str_contains($cleaned, 'customercompanyname') || str_contains($cleaned, 'firmname') || $cleaned === 'firm' || str_contains($cleaned, 'customername')) $colMap['firm_name'] = $cIdx;
                elseif (str_contains($cleaned, 'personname') || str_contains($cleaned, 'companyownername') || $cleaned === 'person') $colMap['person_name'] = $cIdx;
                elseif (str_contains($cleaned, 'turnoveryear')) $colMap['turnover_year'] = $cIdx;
                elseif (str_contains($cleaned, 'turnover')) $colMap['turnover'] = $cIdx;
                elseif ($cleaned === 'email' || str_contains($cleaned, 'emailaddress')) $colMap['email'] = $cIdx;
                elseif (str_contains($cleaned, 'ccemail')) $colMap['cc_email'] = $cIdx;
                elseif (str_contains($cleaned, 'pannumber') || str_contains($cleaned, 'panno') || $cleaned === 'pan') $colMap['pan_no'] = $cIdx;
                elseif (str_contains($cleaned, 'whatsapp')) $colMap['whatsapp_no'] = $cIdx;
                elseif (str_contains($cleaned, 'mobileno') || str_contains($cleaned, 'mobile') || str_contains($cleaned, 'phone')) $colMap['mobile_no'] = $cIdx;
                elseif (str_contains($cleaned, 'shipping')) $colMap['shipping_address'] = $cIdx;
                elseif (str_contains($cleaned, 'billing')) $colMap['billing_address'] = $cIdx;
                elseif (str_contains($cleaned, 'address2') || str_contains($cleaned, 'addressline2')) $colMap['address_2'] = $cIdx;
                elseif (str_contains($cleaned, 'address')) $colMap['address'] = $cIdx;
                elseif ($cleaned === 'country') $colMap['country'] = $cIdx;
                elseif ($cleaned === 'state') $colMap['state'] = $cIdx;
                elseif ($cleaned === 'city') $colMap['city'] = $cIdx;
                elseif (str_contains($cleaned, 'zone')) $colMap['zone'] = $cIdx;
                elseif (str_contains($cleaned, 'bookingpincode') || str_contains($cleaned, 'pincode') || $cleaned === 'pin') $colMap['pincode'] = $cIdx;
                elseif (str_contains($cleaned, 'gst')) $colMap['gst_no'] = $cIdx;
                elseif (str_contains($cleaned, 'cashdiscount')) $colMap['cash_discount'] = $cIdx;
                elseif (str_contains($cleaned, 'additionaldiscount')) $colMap['additional_discount'] = $cIdx;
                elseif (str_contains($cleaned, 'transporterdetail') || str_contains($cleaned, 'transporter')) $colMap['transporter_detail'] = $cIdx;
                elseif (str_contains($cleaned, 'transportby') || str_contains($cleaned, 'transport')) $colMap['transport_by'] = $cIdx;
                elseif (str_contains($cleaned, 'latitude') || $cleaned === 'lat') $colMap['latitude'] = $cIdx;
                elseif (str_contains($cleaned, 'longitude') || $cleaned === 'long' || $cleaned === 'lng') $colMap['longitude'] = $cIdx;
                elseif (str_contains($cleaned, 'purchasingfrom') || str_contains($cleaned, 'purchasing')) $colMap['purchasing_from'] = $cIdx;
                elseif (str_contains($cleaned, 'openingbalance') || str_contains($cleaned, 'openingbal')) $colMap['opening_balance'] = $cIdx;
                elseif (str_contains($cleaned, 'balancetype') || $cleaned === 'type') $colMap['balance_type'] = $cIdx;
                elseif (str_contains($cleaned, 'clientcode')) $colMap['client_code'] = $cIdx;
                elseif ($cleaned === 'category' || str_contains($cleaned, 'category')) $colMap['category'] = $cIdx;
                elseif ($cleaned === 'remark' || str_contains($cleaned, 'remark')) $colMap['remark'] = $cIdx;
                elseif (str_contains($cleaned, 'channelpartner')) $colMap['is_channel_partner'] = $cIdx;
            }
            break;
        }
    }
    if ($headerRowIdx === -1 || (!isset($colMap['firm_name']) && !isset($colMap['person_name']))) {
        echo json_encode(['status' => false, 'message' => 'Invalid Excel structure! Table header with "Customer Company Name" or "Company Owner Name" could not be found.']);
        exit;
    }

    // Load Lookup Dictionaries
    // Load active users with designation 'Sales Person' (matching customer form logic)
    $users = db_rows("SELECT u.id, u.name 
                      FROM users u 
                      LEFT JOIN designation d ON d.id = u.designation_id 
                      WHERE u.status = 1 
                        AND d.name LIKE '%Sales Person%'");
    $userMap = [];
    foreach ($users as $u) {
        $userMap[strtolower(trim($u['name']))] = (int)$u['id'];
    }
    $currentUserId = getCurrentUserId() ?: 1;

    $states = db_rows("SELECT id, name FROM state WHERE status = 1");
    $stateMap = [];
    foreach ($states as $st) {
        $stateMap[strtolower(trim($st['name']))] = (int)$st['id'];
    }

    $cities = db_rows("SELECT id, name, state_id FROM city WHERE status = 1");
    $cityMap = [];
    foreach ($cities as $ct) {
        $cityMap[strtolower(trim($ct['name']))] = (int)$ct['id'];
    }

    $zones = db_rows("SELECT id, name FROM zone WHERE status = 1");
    $zoneMap = [];
    foreach ($zones as $zn) {
        $zoneMap[strtolower(trim($zn['name']))] = (int)$zn['id'];
    }

    $transportBys = db_rows("SELECT id, name FROM transport_by WHERE status = 1");
    $transportByMap = [];
    foreach ($transportBys as $tb) {
        $transportByMap[strtolower(trim($tb['name']))] = (int)$tb['id'];
    }

    $transDetails = db_rows("SELECT id, name, transport_by_id FROM transporter_detail WHERE status = 1");
    $transDetailMap = [];
    foreach ($transDetails as $td) {
        $transDetailMap[strtolower(trim($td['name']))] = (int)$td['id'];
    }

    $countries = db_rows("SELECT id, name FROM country WHERE status = 1");
    $countryMap = [];
    foreach ($countries as $c) {
        $countryMap[strtolower(trim($c['name']))] = (int)$c['id'];
    }

    $categories = db_rows("SELECT id, name FROM category WHERE status = 1");
    $categoryMap = [];
    foreach ($categories as $cat) {
        $categoryMap[strtolower(trim($cat['name']))] = (int)$cat['id'];
    }

    $parseImportDate = function ($val) {
        $val = trim((string)$val);
        if ($val === '') {
            return '';
        }
        if (is_numeric($val) && (float)$val > 20000 && (float)$val < 80000) {
            $unix = ((int)$val - 25569) * 86400;
            return gmdate('Y-m-d', $unix);
        }
        return formatDate($val, 'Y-m-d') ?: false;
    };

    // Fetch existing customers to avoid duplicate insertions by client_code or GST
    $existingCusts = db_rows("SELECT id, client_code, gst_no, mobile_no, firm_name FROM customer");
    $existingByCode = [];
    $existingByGst = [];
    $existingByMobile = [];
    foreach ($existingCusts as $ec) {
        if (!empty($ec['client_code'])) $existingByCode[strtolower(trim($ec['client_code']))] = (int)$ec['id'];
        if (!empty($ec['gst_no'])) $existingByGst[strtoupper(trim($ec['gst_no']))] = (int)$ec['id'];
        if (!empty($ec['mobile_no'])) $existingByMobile[trim($ec['mobile_no'])] = (int)$ec['id'];
    }

    $cleanField = function($val) {
        return trim(str_replace(["\xc2\xa0", "&nbsp;", "\r", "\n", "\t"], ' ', (string)($val ?? '')));
    };

    $insertedCount = 0;
    $updatedCount = 0;
    $skippedCount = 0;
    $errors = [];

    mysqli_begin_transaction($conn);

    try {
        for ($i = $headerRowIdx + 1; $i < count($rowsData); $i++) {
            $row = $rowsData[$i];
            if (empty(array_filter($row, fn($v) => trim($v) !== ''))) {
                continue; // skip blank row
            }

            $firmName     = isset($colMap['firm_name']) ? $cleanField($row[$colMap['firm_name']] ?? '') : '';
            $personName   = isset($colMap['person_name']) ? $cleanField($row[$colMap['person_name']] ?? '') : '';
            $clientCode   = isset($colMap['client_code']) ? $cleanField($row[$colMap['client_code']] ?? '') : '';
            $gstNo        = isset($colMap['gst_no']) ? strtoupper($cleanField($row[$colMap['gst_no']] ?? '')) : '';
            $mobileNo     = isset($colMap['mobile_no']) ? $cleanField($row[$colMap['mobile_no']] ?? '') : '';
            $email        = isset($colMap['email']) ? $cleanField($row[$colMap['email']] ?? '') : '';
            $ccEmail      = isset($colMap['cc_email']) ? $cleanField($row[$colMap['cc_email']] ?? '') : '';
            $turnover     = isset($colMap['turnover']) ? $cleanField($row[$colMap['turnover']] ?? '') : '';
            $turnoverYr   = isset($colMap['turnover_year']) ? $cleanField($row[$colMap['turnover_year']] ?? '') : '';
            $address      = isset($colMap['address']) ? $cleanField($row[$colMap['address']] ?? '') : '';
            $billingAddr  = isset($colMap['billing_address']) ? $cleanField($row[$colMap['billing_address']] ?? '') : ($address ?: '');
            $shippingAddr = isset($colMap['shipping_address']) ? $cleanField($row[$colMap['shipping_address']] ?? '') : ($address ?: '');
            $salesStr     = isset($colMap['sales_person']) ? strtolower($cleanField($row[$colMap['sales_person']] ?? '')) : '';
            $countryStr   = isset($colMap['country']) ? strtolower($cleanField($row[$colMap['country']] ?? '')) : '';
            $stateStr     = isset($colMap['state']) ? strtolower($cleanField($row[$colMap['state']] ?? '')) : '';
            $cityStr      = isset($colMap['city']) ? strtolower($cleanField($row[$colMap['city']] ?? '')) : '';
            $zoneStr      = isset($colMap['zone']) ? strtolower($cleanField($row[$colMap['zone']] ?? '')) : '';
            $pincode      = isset($colMap['pincode']) ? $cleanField($row[$colMap['pincode']] ?? '') : '';
            $panNo        = isset($colMap['pan_no']) ? strtoupper($cleanField($row[$colMap['pan_no']] ?? '')) : '';
            $whatsappNo   = isset($colMap['whatsapp_no']) ? $cleanField($row[$colMap['whatsapp_no']] ?? '') : '';
            $purchasing   = isset($colMap['purchasing_from']) ? $cleanField($row[$colMap['purchasing_from']] ?? '') : '';
            $address2     = isset($colMap['address_2']) ? $cleanField($row[$colMap['address_2']] ?? '') : '';
            $balanceType  = isset($colMap['balance_type']) ? $cleanField($row[$colMap['balance_type']] ?? '') : '';
            $transportStr = isset($colMap['transport_by']) ? strtolower($cleanField($row[$colMap['transport_by']] ?? '')) : '';
            $transDetailStr = isset($colMap['transporter_detail']) ? strtolower($cleanField($row[$colMap['transporter_detail']] ?? '')) : '';
            $latitude     = isset($colMap['latitude']) ? $cleanField($row[$colMap['latitude']] ?? '') : '';
            $longitude    = isset($colMap['longitude']) ? $cleanField($row[$colMap['longitude']] ?? '') : '';
            $cashDisc     = isset($colMap['cash_discount']) ? (float)str_replace(['%', ','], '', $cleanField($row[$colMap['cash_discount']] ?? '0')) : 0.0;
            $addDisc      = isset($colMap['additional_discount']) ? (float)str_replace(['%', ','], '', $cleanField($row[$colMap['additional_discount']] ?? '0')) : 0.0;
            $openBal      = isset($colMap['opening_balance']) ? (float)str_replace([',', ' '], '', $cleanField($row[$colMap['opening_balance']] ?? '0')) : 0.0;
            $establishRaw = isset($colMap['company_establish_date']) ? $cleanField($row[$colMap['company_establish_date']] ?? '') : '';
            $ownerDobRaw  = isset($colMap['owner_dob']) ? $cleanField($row[$colMap['owner_dob']] ?? '') : '';
            $anniversaryRaw = isset($colMap['marriage_anniversary_date']) ? $cleanField($row[$colMap['marriage_anniversary_date']] ?? '') : '';
            $categoryStr  = isset($colMap['category']) ? strtolower($cleanField($row[$colMap['category']] ?? '')) : '';
            $remark       = isset($colMap['remark']) ? $cleanField($row[$colMap['remark']] ?? '') : '';
            $channelPartnerRaw = isset($colMap['is_channel_partner']) ? strtolower($cleanField($row[$colMap['is_channel_partner']] ?? '')) : '';
            $contactPhone = isset($colMap['contact_phone_no']) ? $cleanField($row[$colMap['contact_phone_no']] ?? '') : '';
            $contactPerson = isset($colMap['contact_person_name']) ? $cleanField($row[$colMap['contact_person_name']] ?? '') : '';

            // -------------------------------------------------------------
            // Strict Validation of the 5 Required Fields:
            // 1. Sales Person (must exist in users table)
            // 2. Customer Company Name (required)
            // 3. Company Owner Name (required)
            // 4. Mobile No (required)
            // 5. Email (required & valid email format)
            // -------------------------------------------------------------

            // 1. Sales Person (must exist in users table with 'Sales Person' designation)
            if ($salesStr === '' || !isset($userMap[$salesStr])) {
                $rawSalesPerson = isset($colMap['sales_person']) ? ($row[$colMap['sales_person']] ?? '') : '';
                $errors[] = "Row #" . ($i + 1) . ": Sales Person '" . htmlspecialchars($rawSalesPerson) . "' does not exist or does not have 'Sales Person' designation. Row skipped.";
                $skippedCount++;
                continue;
            }
            $salesId = (int)$userMap[$salesStr];

            // 2. Customer Company Name
            if ($firmName === '') {
                $errors[] = "Row #" . ($i + 1) . ": Customer Company Name is required. Row skipped.";
                $skippedCount++;
                continue;
            }

            // 3. Company Owner Name
            if ($personName === '') {
                $errors[] = "Row #" . ($i + 1) . ": Company Owner Name is required. Row skipped.";
                $skippedCount++;
                continue;
            }

            // 4. Mobile No
            if ($mobileNo === '') {
                $errors[] = "Row #" . ($i + 1) . ": Mobile No is required. Row skipped.";
                $skippedCount++;
                continue;
            }

            // 5. Email (required and must be valid format)
            if ($email === '') {
                $errors[] = "Row #" . ($i + 1) . ": Email is required. Row skipped.";
                $skippedCount++;
                continue;
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Row #" . ($i + 1) . ": Email '" . htmlspecialchars($email) . "' is invalid. Row skipped.";
                $skippedCount++;
                continue;
            }

            $establishDate = $parseImportDate($establishRaw);
            $ownerDob = $parseImportDate($ownerDobRaw);
            $anniversaryDate = $parseImportDate($anniversaryRaw);
            if ($establishRaw !== '' && ($establishDate === false || $establishDate === '')) {
                $errors[] = "Row #" . ($i + 1) . ": Company Establish Date must be DD-MM-YYYY. Row skipped.";
                $skippedCount++;
                continue;
            }
            if ($ownerDobRaw !== '' && ($ownerDob === false || $ownerDob === '')) {
                $errors[] = "Row #" . ($i + 1) . ": Owner's DOB must be DD-MM-YYYY. Row skipped.";
                $skippedCount++;
                continue;
            }
            if ($anniversaryRaw !== '' && ($anniversaryDate === false || $anniversaryDate === '')) {
                $errors[] = "Row #" . ($i + 1) . ": Date of Marriage Anniversary must be DD-MM-YYYY. Row skipped.";
                $skippedCount++;
                continue;
            }
            $today = date('Y-m-d');
            if (($establishDate !== '' && $establishDate > $today) || ($ownerDob !== '' && $ownerDob > $today) || ($anniversaryDate !== '' && $anniversaryDate > $today)) {
                $errors[] = "Row #" . ($i + 1) . ": Dates cannot be in the future. Row skipped.";
                $skippedCount++;
                continue;
            }

            // Other dropdown fields: If found in master tables then store ID, otherwise 0
            $countryId      = isset($countryMap[$countryStr]) ? (int)$countryMap[$countryStr] : 0;
            $stateId        = isset($stateMap[$stateStr]) ? (int)$stateMap[$stateStr] : 0;
            $cityId         = isset($cityMap[$cityStr]) ? (int)$cityMap[$cityStr] : 0;
            $zoneId         = isset($zoneMap[$zoneStr]) ? (int)$zoneMap[$zoneStr] : 0;
            $categoryId     = isset($categoryMap[$categoryStr]) ? (int)$categoryMap[$categoryStr] : 0;
            $isChannelPartner = in_array($channelPartnerRaw, ['1', 'yes', 'y', 'true'], true) ? 1 : 0;

            // Generate Client Code if blank
            if ($clientCode === '') {
                $generated = generate_client_code($stateId > 0 ? $stateId : $stateStr);
                $clientCode = $generated['client_code'] ?? ('CC-' . strtoupper(substr(md5($firmName . microtime()), 0, 6)));
            }

            // Shipping Address JSON
            $shipJson = !empty($shippingAddr) ? json_encode([$shippingAddr], JSON_UNESCAPED_UNICODE) : '';
            $contactJson = '';
            if ($contactPhone !== '' || $contactPerson !== '') {
                $contactJson = json_encode([[
                    'phone_no'       => $contactPhone,
                    'contact_person' => $contactPerson
                ]], JSON_UNESCAPED_UNICODE);
            }

            // Check if customer already exists by client_code or gst_no
            $existingId = 0;
            if (isset($existingByCode[strtolower($clientCode)])) {
                $existingId = $existingByCode[strtolower($clientCode)];
            } elseif ($gstNo !== '' && isset($existingByGst[$gstNo])) {
                $existingId = $existingByGst[$gstNo];
            }

            // Transport IDs
            $transportById = isset($transportByMap[$transportStr]) ? $transportByMap[$transportStr] : 0;
            $transDetailId = isset($transDetailMap[$transDetailStr]) ? $transDetailMap[$transDetailStr] : 0;

            $firmEsc = db_escape($firmName);
            $personEsc = db_escape($personName);
            $codeEsc = db_escape($clientCode);
            $gstEsc = db_escape($gstNo);
            $mobileEsc = db_escape($mobileNo);
            $emailEsc = db_escape($email);
            $ccEmailEsc = db_escape($ccEmail);
            $turnoverEsc = db_escape($turnover);
            $turnoverYrEsc = db_escape($turnoverYr);
            $addrEsc = db_escape($address);
            $addr2Esc = db_escape($address2);
            $balTypeEsc = db_escape($balanceType);
            $latEsc = db_escape($latitude);
            $lngEsc = db_escape($longitude);
            $bAddrEsc = db_escape($billingAddr);
            $sAddrJsonEsc = db_escape($shipJson);
            $pinEsc = db_escape($pincode);
            $panEsc = db_escape($panNo);
            $waEsc = db_escape($whatsappNo);
            $purchasingEsc = db_escape($purchasing);
            $remarkEsc = db_escape($remark);
            $contactJsonEsc = db_escape($contactJson);
            $establishDateSql = $establishDate !== '' ? "'" . db_escape($establishDate) . "'" : 'NULL';
            $ownerDobSql = $ownerDob !== '' ? "'" . db_escape($ownerDob) . "'" : 'NULL';
            $anniversarySql = $anniversaryDate !== '' ? "'" . db_escape($anniversaryDate) . "'" : 'NULL';

            if ($existingId > 0) {
                // Update existing customer record
                $upSql = "UPDATE customer SET
                            sales_officer_id = $salesId,
                            firm_name = '$firmEsc',
                            company_establish_date = $establishDateSql,
                            person_name = '$personEsc',
                            owner_dob = $ownerDobSql,
                            marriage_anniversary_date = $anniversarySql,
                            gst_no = '$gstEsc',
                            mobile_no = '$mobileEsc',
                            email = '$emailEsc',
                            cc_email = '$ccEmailEsc',
                            turnover = '$turnoverEsc',
                            turnover_year = '$turnoverYrEsc',
                            address = '$addrEsc',
                            address_line_2 = '$addr2Esc',
                            billing_address = '$bAddrEsc',
                            shipping_address = '$sAddrJsonEsc',
                            contact_detail = '$contactJsonEsc',
                            category_id = $categoryId,
                            remark = '$remarkEsc',
                            is_channel_partner = $isChannelPartner,
                            country_id = $countryId,
                            state_id = $stateId,
                            city_id = $cityId,
                            zone_id = $zoneId,
                            pincode = '$pinEsc',
                            transport_by_id = $transportById,
                            transporter_detail_id = $transDetailId,
                            balance_type = '$balTypeEsc',
                            pan_no = '$panEsc',
                            latitude = '$latEsc',
                            longitude = '$lngEsc',
                            whatsapp_no = '$waEsc',
                            purchasing_from = '$purchasingEsc',
                            cash_discount = $cashDisc,
                            additional_discount = $addDisc,
                            opening_balance = $openBal,
                            updated_by = $currentUserId,
                            updated_at = NOW()
                          WHERE id = $existingId";
                if (!mysqli_query($conn, $upSql)) {
                    throw new Exception("Row " . ($i + 1) . ": " . mysqli_error($conn));
                }
                $updatedCount++;
            } else {
                // Insert new customer record
                $insSql = "INSERT INTO customer (
                            sales_officer_id, firm_name, company_establish_date, person_name, owner_dob, marriage_anniversary_date, client_code,
                            gst_no, mobile_no, email, cc_email, turnover, turnover_year, address, address_line_2, billing_address, shipping_address, contact_detail,
                            category_id, remark, is_channel_partner,
                            country_id, state_id, city_id, zone_id, pincode,
                            transport_by_id, transporter_detail_id, balance_type,
                            pan_no, latitude, longitude, whatsapp_no, purchasing_from, cash_discount, additional_discount, opening_balance,
                            status, created_by, updated_by, created_at, updated_at
                           ) VALUES (
                            $salesId, '$firmEsc', $establishDateSql, '$personEsc', $ownerDobSql, $anniversarySql, '$codeEsc',
                            '$gstEsc', '$mobileEsc', '$emailEsc', '$ccEmailEsc', '$turnoverEsc', '$turnoverYrEsc', '$addrEsc', '$addr2Esc', '$bAddrEsc', '$sAddrJsonEsc', '$contactJsonEsc',
                            $categoryId, '$remarkEsc', $isChannelPartner,
                            $countryId, $stateId, $cityId, $zoneId, '$pinEsc',
                            $transportById, $transDetailId, '$balTypeEsc',
                            '$panEsc', '$latEsc', '$lngEsc', '$waEsc', '$purchasingEsc', $cashDisc, $addDisc, $openBal,
                            1, $currentUserId, $currentUserId, NOW(), NOW()
                           )";
                if (!mysqli_query($conn, $insSql)) {
                    throw new Exception("Row " . ($i + 1) . ": " . mysqli_error($conn));
                }
                $newId = mysqli_insert_id($conn);
                $existingByCode[strtolower($clientCode)] = $newId;
                if ($gstNo !== '') $existingByGst[$gstNo] = $newId;
                $insertedCount++;
            }
        }

        mysqli_commit($conn);
        $msg = "Customer import successful! ";
        if ($insertedCount > 0) $msg .= "{$insertedCount} new customer(s) added. ";
        if ($updatedCount > 0) $msg .= "{$updatedCount} existing customer(s) updated. ";
        if ($skippedCount > 0) $msg .= "{$skippedCount} row(s) skipped due to missing or invalid required fields. ";
        if ($insertedCount === 0 && $updatedCount === 0 && $skippedCount === 0) $msg = "No customer records were found to import.";

        if (!empty($errors)) {
            $errHtml = implode('<br>', array_slice($errors, 0, 10));
            if (count($errors) > 10) {
                $errHtml .= '<br>...and ' . (count($errors) - 10) . ' more issue(s).';
            }
            if ($insertedCount > 0 || $updatedCount > 0) {
                $msg .= '<br><br><strong>Warnings/Errors:</strong><br>' . $errHtml;
            } else {
                echo json_encode([
                    'status'  => false,
                    'message' => '<strong>Import Failed:</strong><br>' . $errHtml
                ]);
                exit;
            }
        }

        echo json_encode([
            'status'  => true,
            'message' => trim($msg),
            'errors'  => $errors
        ]);
        exit;

    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo json_encode([
            'status'  => false,
            'message' => 'Error importing customers: ' . $e->getMessage()
        ]);
        exit;
    }
}

function is_image_column($colName) {
    $colName = strtolower(trim($colName));
    $exactImageCols = [
        'image', 'profile_img', 'header_image', 'footer_image', 
        'app_logo', 'favicon', 'login_logo', 'logo', 'icon', 'photo'
    ];
    if (in_array($colName, $exactImageCols, true)) {
        return true;
    }
    return str_ends_with($colName, '_img') 
        || str_ends_with($colName, '_image') 
        || str_ends_with($colName, '_logo') 
        || str_ends_with($colName, '_icon');
}

function resolve_upload_image($tbl, $filename) {
    if (empty($filename) || !is_string($filename)) {
        return null;
    }
    $filename = basename(trim($filename));
    if ($filename === '') {
        return null;
    }

    $folderMappings = [
        'category'     => 'category',
        'sub_category' => 'subcategory',
        'product'      => 'product',
        'company'      => 'company',
        'users'        => 'profile'
    ];

    $foldersToTry = [];
    if (isset($folderMappings[$tbl])) {
        $foldersToTry[] = $folderMappings[$tbl];
    }
    $foldersToTry[] = $tbl;
    $foldersToTry[] = 'company';
    $foldersToTry[] = 'system';
    $foldersToTry[] = 'profile';
    $foldersToTry[] = 'product';
    $foldersToTry[] = 'category';
    $foldersToTry[] = 'subcategory';
    $foldersToTry = array_unique($foldersToTry);

    foreach ($foldersToTry as $folder) {
        $fullPath = BASE_PATH . '/uploads/' . $folder . '/' . $filename;
        if (file_exists($fullPath) && is_file($fullPath)) {
            return [
                'full_path' => $fullPath,
                'url'       => SITE_URL . 'uploads/' . $folder . '/' . $filename,
                'folder'    => $folder,
                'filename'  => $filename
            ];
        }
    }

    return null;
}

function get_excel_image_src($imgInfo) {
    if (!$imgInfo || empty($imgInfo['full_path']) || !file_exists($imgInfo['full_path'])) {
        return '';
    }
    $fullPath = $imgInfo['full_path'];
    $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));

    if ($ext === 'webp') {
        if (function_exists('imagecreatefromwebp') && function_exists('imagepng')) {
            $im = @imagecreatefromwebp($fullPath);
            if ($im) {
                ob_start();
                imagepng($im);
                $pngData = ob_get_clean();
                imagedestroy($im);
                if (!empty($pngData)) {
                    return 'data:image/png;base64,' . base64_encode($pngData);
                }
            }
        }
    }

    return $imgInfo['url'];
}

function get_cell_alignment($colKey, $val) {
    $col = strtolower(trim((string)$colKey));
    // Explicit date column names
    if (str_contains($col, 'date') || str_contains($col, '_at')) {
        return 'right';
    }
    // Explicit numeric/amount/quantity/price/rate/percent columns
    if (
        str_contains($col, 'amount') ||
        str_contains($col, 'price') ||
        str_contains($col, 'rate') ||
        str_contains($col, 'total') ||
        str_contains($col, 'qty') ||
        str_contains($col, 'quantity') ||
        str_contains($col, 'discount') ||
        str_contains($col, 'tax') ||
        str_contains($col, 'subtotal') ||
        str_contains($col, 'round_off') ||
        str_contains($col, 'balance') ||
        str_contains($col, 'credit') ||
        str_contains($col, 'debit') ||
        str_contains($col, 'turnover') ||
        str_ends_with($col, '_no') ||
        str_ends_with($col, '_id')
    ) {
        return 'right';
    }

    if ($val === null || $val === '') {
        return 'left';
    }

    $strVal = trim((string)$val);

    // Date check (e.g. 2026-10-22, 22-10-2026, 22/10/2026, 2026-10-22 14:30:00)
    if (preg_match('/^\d{4}[-\/]\d{1,2}[-\/]\d{1,2}(?:\s+\d{1,2}:\d{1,2}(?::\d{1,2})?)?$/', $strVal) ||
        preg_match('/^\d{1,2}[-\/]\d{1,2}[-\/]\d{4}(?:\s+\d{1,2}:\d{1,2}(?::\d{1,2})?)?$/', $strVal)) {
        return 'right';
    }

    // Number check (e.g. 123, 123.45, ₹123.45, -123.45)
    $cleanNum = preg_replace('/[₹,\s]/u', '', $strVal);
    if (is_numeric($cleanNum)) {
        return 'right';
    }

    return 'left';
}

if (isset($_GET['action']) && $_GET['action'] === 'export_excel') {
    $tbl = isset($_GET['tbl']) ? trim($_GET['tbl']) : '';
    $module = isset($_GET['module']) && trim($_GET['module']) !== '' ? trim($_GET['module']) : $tbl;
    $pageNm = isset($_GET['pageNm']) && trim($_GET['pageNm']) !== '' ? trim($_GET['pageNm']) : ucfirst(str_replace('_', ' ', $tbl));
    $fieldsParam = isset($_GET['fields']) ? trim($_GET['fields']) : 'name';

    if ($tbl === '') {
        die('Invalid table name.');
    }

    $module = requireExportPermission($tbl, $module, $fieldsParam, 'excel');

    $isAdmin = isAdmin();
    $baseConditions = [];

    // Filter channel partner if module is channel-partner
    if ($module === 'channel-partner' && $tbl === 'customer') {
        $baseConditions[] = "t.`is_channel_partner` = 1";
    }

    $knownRelations = [
        'category_id'     => ['tbl' => 'category', 'col' => 'name', 'alias' => 'cat', 'field' => 'category_name'],
        'sub_category_id' => ['tbl' => 'sub_category', 'col' => 'name', 'alias' => 'subcat', 'field' => 'sub_category_name'],
        'country_id'      => ['tbl' => 'country', 'col' => 'name', 'alias' => 'cntry', 'field' => 'country_name'],
        'state_id'        => ['tbl' => 'state', 'col' => 'name', 'alias' => 'st', 'field' => 'state_name'],
        'city_id'         => ['tbl' => 'city', 'col' => 'name', 'alias' => 'ct', 'field' => 'city_name'],
        'zone_id'         => ['tbl' => 'zone', 'col' => 'name', 'alias' => 'zn', 'field' => 'zone_name'],
        'sales_officer_id'=> ['tbl' => 'users', 'col' => 'name', 'alias' => 'soff', 'field' => 'sales_officer_name'],
        'role_id'         => ['tbl' => 'roles', 'col' => 'name', 'alias' => 'rl', 'field' => 'role_name'],
        'department_id'   => ['tbl' => 'department', 'col' => 'name', 'alias' => 'dept', 'field' => 'department_name'],
        'designation_id'  => ['tbl' => 'designation', 'col' => 'name', 'alias' => 'desg', 'field' => 'designation_name'],
        'tax_id'          => ['tbl' => 'tax', 'col' => 'name', 'alias' => 'tx', 'field' => 'tax_name'],
        'sales_unit_id'        => ['tbl' => 'unit', 'col' => 'name', 'alias' => 'su', 'field' => 'sales_unit_name'],
        'customer_unit_id'     => ['tbl' => 'unit', 'col' => 'name', 'alias' => 'cusu', 'field' => 'customer_unit_name'],
        'complain_category_id' => ['tbl' => 'complain_category', 'col' => 'name', 'alias' => 'compcat', 'field' => 'complain_category_name'],
        'transport_by_id'      => ['tbl' => 'transport_by', 'col' => 'name', 'alias' => 'transby', 'field' => 'transport_by_name'],
    ];

    $fieldsList = array_filter(array_map('trim', explode(',', $fieldsParam)));
    $parsedFields = [];
    $extraJoins = [];
    $extraSelects = [];

    foreach ($fieldsList as $f) {
        if (str_contains($f, ':')) {
            [$colName, $colLabel] = explode(':', $f, 2);
            $colName = trim($colName);
            $colLabel = trim($colLabel);
        } else {
            $colName = trim($f);
            $colLabel = ucwords(str_replace('_', ' ', $colName));
        }

        // If field has dot like category.name
        if (str_contains($colName, '.')) {
            [$relTbl, $relCol] = explode('.', $colName, 2);
            $alias = 'rel_' . $relTbl;
            $fieldAlias = $relTbl . '_' . $relCol;
            $extraJoins[$alias] = "LEFT JOIN `$relTbl` $alias ON $alias.id = t.`{$relTbl}_id`";
            $extraSelects[] = "$alias.`$relCol` AS `$fieldAlias`";
            $parsedFields[$fieldAlias] = [
                'label' => $colLabel,
                'raw_col' => "$alias.`$relCol`",
                'type' => 'text'
            ];
        } elseif (isset($knownRelations[$colName])) {
            $rel = $knownRelations[$colName];
            $alias = $rel['alias'];
            $relCol = $rel['col'];
            $fieldAlias = $rel['field'];
            $extraJoins[$alias] = "LEFT JOIN `{$rel['tbl']}` $alias ON $alias.id = t.`$colName`";
            $extraSelects[] = "$alias.`$relCol` AS `$fieldAlias`";
            $parsedFields[$fieldAlias] = [
                'label' => $colLabel,
                'raw_col' => "$alias.`$relCol`",
                'type' => 'text'
            ];
        } else {
            $parsedFields[$colName] = [
                'label'   => $colLabel,
                'raw_col' => "t.`$colName`",
                'type'    => is_image_column($colName) ? 'image' : 'text'
            ];
        }
    }

    // Get list of actual columns in table $tbl to avoid unknown column SQL errors
    $tableColumns = [];
    $showCols = db_rows("SHOW COLUMNS FROM `$tbl`");
    if (!empty($showCols)) {
        foreach ($showCols as $sc) {
            if (!empty($sc['Field'])) {
                $tableColumns[strtolower($sc['Field'])] = true;
            }
        }
    }

    $hasCompanyCol = !empty($tableColumns['company_id']);

    $search = trim($_GET['search'] ?? '');
    if ($search !== '') {
        $searchEsc = db_escape($search);
        $searchConditions = [];
        if ($isAdmin && $hasCompanyCol) {
            $searchConditions[] = "c.name LIKE '%$searchEsc%'";
        }
        foreach ($parsedFields as $cKey => $info) {
            if ($info['type'] !== 'image') {
                // If it belongs directly to table t, ensure column exists
                if (str_starts_with($info['raw_col'], 't.`')) {
                    if (empty($tableColumns[strtolower($cKey)])) {
                        continue;
                    }
                }
                $searchConditions[] = "{$info['raw_col']} LIKE '%$searchEsc%'";
            }
        }
        if (!empty($searchConditions)) {
            $baseConditions[] = "(" . implode(" OR ", $searchConditions) . ")";
        }
    }

    $where = !empty($baseConditions) ? "WHERE " . implode(" AND ", $baseConditions) : "";

    $joinsSql = "";
    $selectSql = "";
    if (!empty($extraJoins)) {
        $joinsSql .= " " . implode(" ", $extraJoins);
    }
    if (!empty($extraSelects)) {
        $selectSql .= ", " . implode(", ", $extraSelects);
    }

    // Special layout for quotation table
    if ($tbl === 'quotation') {
        $quotConditions = [];
        $search = trim($_GET['search'] ?? '');
        if ($search !== '') {
            $searchEsc = db_escape($search);
            $quotConditions[] = "(
                t.quotation_no LIKE '%$searchEsc%'
                OR c.firm_name LIKE '%$searchEsc%'
                OR c.person_name LIKE '%$searchEsc%'
                OR c.client_code LIKE '%$searchEsc%'
                OR c.mobile_no LIKE '%$searchEsc%'
                OR u.name LIKE '%$searchEsc%'
                OR ct.name LIKE '%$searchEsc%'
            )";
        }
        $quotWhere = !empty($quotConditions) ? "WHERE " . implode(" AND ", $quotConditions) : "";

        $quotSql = "SELECT t.id, t.quotation_no, t.quotation_date, t.grand_total,
                           c.firm_name, c.person_name, c.client_code, c.mobile_no,
                           ct.name AS quotation_type,
                           u.name AS sales_person_name,
                           COALESCE(o.order_count, 0) AS has_order
                    FROM quotation t
                    LEFT JOIN customer c ON c.id = t.customer_id
                    LEFT JOIN customer_type ct ON ct.id = t.customer_type_id
                    LEFT JOIN users u ON u.id = t.sales_executive_id
                    LEFT JOIN (
                        SELECT quotation_id, COUNT(*) AS order_count
                        FROM orders
                        WHERE quotation_id > 0
                        GROUP BY quotation_id
                    ) o ON o.quotation_id = t.id
                    $quotWhere
                    ORDER BY t.id DESC";
        $rows = db_rows($quotSql);

        $filename = 'Quotation_Report_' . date('Y-m-d_H-i-s') . '.xls';
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
        ?>
        <html xmlns:o="urn:schemas-microsoft-com:office:office"
              xmlns:x="urn:schemas-microsoft-com:office:excel"
              xmlns="http://www.w3.org/TR/REC-html40">
        <head>
            <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
            <!--[if gte mso 9]>
            <xml>
                <x:ExcelWorkbook>
                    <x:ExcelWorksheets>
                        <x:ExcelWorksheet>
                            <x:Name>Quotation Report</x:Name>
                            <x:WorksheetOptions>
                                <x:DisplayGridlines/>
                            </x:WorksheetOptions>
                        </x:ExcelWorksheet>
                    </x:ExcelWorksheets>
                </x:ExcelWorkbook>
            </xml>
            <![endif]-->
            <style>
                table {
                    border-collapse: collapse;
                    width: 100%;
                }
                th, td {
                    border: 0.5pt solid #000000;
                    padding: 6px 10px;
                    vertical-align: middle;
                    font-family: Arial, sans-serif;
                    font-size: 10pt;
                }
                .title-header {
                    background-color: #f7eedb;
                    font-weight: bold;
                    font-size: 11pt;
                    text-align: center;
                    letter-spacing: 0.3px;
                }
                .col-header {
                    background-color: #f1ebd8;
                    font-weight: bold;
                    text-align: center;
                }
                .text-center {
                    text-align: center;
                }
                .text-left {
                    text-align: left;
                }
                .text-right {
                    text-align: right;
                }
            </style>
        </head>
        <body>
            <?php
            $printedBy = strtoupper($_SESSION['username'] ?? 'ADMIN');
            $printDate = date('d-m-Y h:i A');
            $reportTitle = "QUOTATION REPORT " . $printDate . " PRINTED BY : " . htmlspecialchars($printedBy);
            ?>
            <table>
                <thead>
                    <tr>
                        <th colspan="11" class="title-header"><?= $reportTitle ?></th>
                    </tr>
                    <tr>
                        <th class="col-header" style="width: 50px; text-align: right;">No.</th>
                        <th class="col-header" style="width: 100px; text-align: left;">Inquiry No.</th>
                        <th class="col-header" style="width: 110px; text-align: left;">Quotation No.</th>
                        <th class="col-header" style="width: 110px; text-align: right;">Quotation Date</th>
                        <th class="col-header" style="width: 130px; text-align: left;">Status</th>
                        <th class="col-header" style="width: 220px; text-align: left;">Company Owner Name</th>
                        <th class="col-header" style="width: 100px; text-align: left;">Client Code</th>
                        <th class="col-header" style="width: 130px; text-align: right;">Company Mobile No</th>
                        <th class="col-header" style="width: 160px; text-align: left;">Sales Person Name</th>
                        <th class="col-header" style="width: 130px; text-align: left;">Quotation Type</th>
                        <th class="col-header" style="width: 130px; text-align: right;">Order Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php $sr = 1; foreach ($rows as $r): ?>
                            <?php
                                $statusText = (!empty($r['has_order']) && (int)$r['has_order'] > 0) ? 'Order Generated' : 'Approved';
                                $quotDate = !empty($r['quotation_date']) ? date('d-m-Y', strtotime($r['quotation_date'])) : '-';
                                $personName = !empty($r['person_name']) ? $r['person_name'] : ($r['firm_name'] ?? '-');
                            ?>
                            <tr>
                                <td class="text-right" style="text-align: right;"><?= $sr++ ?></td>
                                <td class="text-left" style="text-align: left; mso-number-format:'\@';">#INQ/0</td>
                                <td class="text-left" style="text-align: left; mso-number-format:'\@';"><?= htmlspecialchars($r['quotation_no'] ?? '-') ?></td>
                                <td class="text-right" style="text-align: right; mso-number-format:'\@';"><?= $quotDate ?></td>
                                <td class="text-left" style="text-align: left; font-weight: bold;"><?= $statusText ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($personName) ?></td>
                                <td class="text-left" style="text-align: left; mso-number-format:'\@';"><?= htmlspecialchars($r['client_code'] ?? '-') ?></td>
                                <td class="text-right" style="text-align: right; mso-number-format:'\@';"><?= htmlspecialchars($r['mobile_no'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['sales_person_name'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['quotation_type'] ?? '-') ?></td>
                                <td class="text-right" style="text-align: right; mso-number-format:'\₹\#\,\#\#0\.00';">₹<?= number_format((float)($r['grand_total'] ?? 0), 2, '.', '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="11" class="text-center" style="text-align: center;">No records found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </body>
        </html>
        <?php
        exit;
    }

    // Special layout for orders table (Order History)
    if ($tbl === 'orders') {
        $orderConditions = [];
        if ($module === 'channel-partner-order') {
            $orderConditions[] = "(t.is_channel_partner = 1 OR c.is_channel_partner = 1)";
        }
        $search = trim($_GET['search'] ?? '');
        if ($search !== '') {
            $searchEsc = db_escape($search);
            $orderConditions[] = "(
                t.order_no LIKE '%$searchEsc%'
                OR q.quotation_no LIKE '%$searchEsc%'
                OR c.firm_name LIKE '%$searchEsc%'
                OR c.person_name LIKE '%$searchEsc%'
                OR c.client_code LIKE '%$searchEsc%'
                OR u.name LIKE '%$searchEsc%'
                OR ct.name LIKE '%$searchEsc%'
                OR dos.name LIKE '%$searchEsc%'
            )";
        }
        $orderWhere = !empty($orderConditions) ? "WHERE " . implode(" AND ", $orderConditions) : "";

        $orderSql = "SELECT t.id, t.order_no, t.order_date, t.grand_total, t.quotation_id,
                            q.quotation_no,
                            dos.name AS dispatch_status_name,
                            c.firm_name, c.person_name, c.client_code,
                            u.name AS sales_person_name,
                            ct.name AS order_type
                     FROM orders t
                     LEFT JOIN quotation q ON q.id = t.quotation_id
                     LEFT JOIN dispatch_order_status dos ON dos.id = t.dispatch_order_status_id
                     LEFT JOIN customer c ON c.id = t.customer_id
                     LEFT JOIN users u ON u.id = t.sales_executive_id
                     LEFT JOIN customer_type ct ON ct.id = t.customer_type_id
                     $orderWhere
                     ORDER BY t.id DESC";
        $rows = db_rows($orderSql);

        $filename = 'Order_History_Report_' . date('Y-m-d_H-i-s') . '.xls';
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $printedBy = strtoupper($_SESSION['username'] ?? 'ADMIN');
        $printDate = date('d-m-Y h:i A');
        $reportTitle = "ORDER HISTORY REPORT " . $printDate . " PRINTED BY : " . htmlspecialchars($printedBy);
        ?>
        <html xmlns:o="urn:schemas-microsoft-com:office:office"
              xmlns:x="urn:schemas-microsoft-com:office:excel"
              xmlns="http://www.w3.org/TR/REC-html40">
        <head>
            <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
            <!--[if gte mso 9]>
            <xml>
                <x:ExcelWorkbook>
                    <x:ExcelWorksheets>
                        <x:ExcelWorksheet>
                            <x:Name>Order History</x:Name>
                            <x:WorksheetOptions>
                                <x:DisplayGridlines/>
                            </x:WorksheetOptions>
                        </x:ExcelWorksheet>
                    </x:ExcelWorksheets>
                </x:ExcelWorkbook>
            </xml>
            <![endif]-->
            <style>
                table {
                    border-collapse: collapse;
                    width: 100%;
                }
                th, td {
                    border: 0.5pt solid #000000;
                    padding: 6px 10px;
                    vertical-align: middle;
                    font-family: Arial, sans-serif;
                    font-size: 10pt;
                }
                .title-header {
                    background-color: #f7eedb;
                    font-weight: bold;
                    font-size: 11pt;
                    text-align: center;
                    letter-spacing: 0.3px;
                }
                .col-header {
                    background-color: #f1ebd8;
                    font-weight: bold;
                    text-align: center;
                }
                .text-center {
                    text-align: center;
                }
                .text-left {
                    text-align: left;
                }
                .text-right {
                    text-align: right;
                }
            </style>
        </head>
        <body>
            <table>
                <thead>
                    <tr>
                        <th colspan="9" class="title-header"><?= $reportTitle ?></th>
                    </tr>
                    <tr>
                        <th class="col-header" style="width: 50px; text-align: right;">No.</th>
                        <th class="col-header" style="width: 120px; text-align: left;">Order No.</th>
                        <th class="col-header" style="width: 120px; text-align: left;">Quotation No.</th>
                        <th class="col-header" style="width: 110px; text-align: right;">Order Date</th>
                        <th class="col-header" style="width: 140px; text-align: left;">Dispatch Order Status</th>
                        <th class="col-header" style="width: 220px; text-align: left;">Customer Name</th>
                        <th class="col-header" style="width: 110px; text-align: left;">Client Code</th>
                        <th class="col-header" style="width: 160px; text-align: left;">Sales Person Name</th>
                        <th class="col-header" style="width: 140px; text-align: right;">Order Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php $sr = 1; foreach ($rows as $r): ?>
                            <?php
                                $oDate = !empty($r['order_date']) ? date('d-m-Y', strtotime($r['order_date'])) : '-';
                                $customerName = !empty($r['firm_name']) ? $r['firm_name'] : ($r['person_name'] ?? '-');
                            ?>
                            <tr>
                                <td class="text-right" style="text-align: right;"><?= $sr++ ?></td>
                                <td class="text-left" style="text-align: left; mso-number-format:'\@';"><?= htmlspecialchars($r['order_no'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left; mso-number-format:'\@';"><?= htmlspecialchars($r['quotation_no'] ?? '-') ?></td>
                                <td class="text-right" style="text-align: right; mso-number-format:'\@';"><?= $oDate ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['dispatch_status_name'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($customerName) ?></td>
                                <td class="text-left" style="text-align: left; mso-number-format:'\@';"><?= htmlspecialchars($r['client_code'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['sales_person_name'] ?? '-') ?></td>
                                <td class="text-right" style="text-align: right; mso-number-format:'\₹\#\,\#\#0\.00';">₹<?= number_format((float)($r['grand_total'] ?? 0), 2, '.', '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center" style="text-align: center;">No records found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </body>
        </html>
        <?php
        exit;
    }

    // Special layout for product table: Sr., Photo, Product Code, Product Name (with Variant / Size)
    if ($tbl === 'product') {
        $productConditions = [];
        $search = trim($_GET['search'] ?? '');
        if ($search !== '') {
            $searchEsc = db_escape($search);
            $productConditions[] = "(
                t.name LIKE '%$searchEsc%' 
                OR pv.product_code LIKE '%$searchEsc%' 
                OR v.name LIKE '%$searchEsc%'
                OR cat.name LIKE '%$searchEsc%'
                OR sub.name LIKE '%$searchEsc%'
                OR u_sales.name LIKE '%$searchEsc%'
                OR u_cust.name LIKE '%$searchEsc%'
                OR t.hsn_code LIKE '%$searchEsc%'
                OR (CASE WHEN t.type = 1 THEN 'With Variant' WHEN t.type = 2 THEN 'Without Variant' ELSE '' END) LIKE '%$searchEsc%'
            )";
        }
        $productWhere = !empty($productConditions) ? "WHERE " . implode(" AND ", $productConditions) : "";

        $withPrice = !empty($_GET['with_price']) && $_GET['with_price'] == '1';

        $productSql = "SELECT t.id, t.name, t.image, pv.product_code, pv.price, v.name AS variant_name
                       FROM product t
                       LEFT JOIN product_variant pv ON pv.product_id = t.id
                       LEFT JOIN variant v ON v.id = pv.variant_id
                       LEFT JOIN category cat ON cat.id = t.category_id
                       LEFT JOIN sub_category sub ON sub.id = t.sub_category_id
                       LEFT JOIN unit u_sales ON u_sales.id = t.sales_unit_id
                       LEFT JOIN unit u_cust ON u_cust.id = t.customer_unit_id
                       $productWhere
                       ORDER BY t.id DESC, pv.id ASC";
        $rows = db_rows($productSql);

        $filename = 'Product_List_' . date('Y-m-d_H-i-s') . '.xls';
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
        ?>
        <html xmlns:o="urn:schemas-microsoft-com:office:office"
              xmlns:x="urn:schemas-microsoft-com:office:excel"
              xmlns="http://www.w3.org/TR/REC-html40">
        <head>
            <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
            <!--[if gte mso 9]>
            <xml>
                <x:ExcelWorkbook>
                    <x:ExcelWorksheets>
                        <x:ExcelWorksheet>
                            <x:Name>Product</x:Name>
                            <x:WorksheetOptions>
                                <x:DisplayGridlines/>
                            </x:WorksheetOptions>
                        </x:ExcelWorksheet>
                    </x:ExcelWorksheets>
                </x:ExcelWorkbook>
            </xml>
            <![endif]-->
            <style>
                table {
                    border-collapse: collapse;
                    width: 100%;
                }
                th, td {
                    border: 0.5pt solid #000000;
                    padding: 6px 10px;
                    vertical-align: middle;
                    font-family: Arial, sans-serif;
                    font-size: 10pt;
                }
                .title-header {
                    background-color: #f7eedb;
                    font-weight: bold;
                    font-size: 11pt;
                    text-align: center;
                    letter-spacing: 0.3px;
                }
                .col-header {
                    background-color: #f1ebd8;
                    font-weight: bold;
                    text-align: center;
                }
                .text-center {
                    text-align: center;
                }
                .text-right {
                    text-align: right;
                }
            </style>
        </head>
        <body>
            <?php
            $printedBy = strtoupper($_SESSION['username'] ?? 'ADMIN');
            $printDate = date('d-m-Y h:i A');
            $prodTotalCols = $withPrice ? 5 : 4;
            $productReportTitle = "PRODUCT REPORT " . $printDate . " PRINTED BY : " . htmlspecialchars($printedBy);
            ?>
            <table>
                <thead>
                    <tr>
                        <th colspan="<?= $prodTotalCols ?>" class="title-header"><?= $productReportTitle ?></th>
                    </tr>
                    <tr>
                        <th class="col-header" style="width: 60px; text-align: right;">Sr No.</th>
                        <th class="col-header" style="width: 90px; text-align: center;">Photo</th>
                        <th class="col-header" style="width: 180px; text-align: left;">Product Code</th>
                        <th class="col-header" style="width: 320px; text-align: left;">Product</th>
                        <?php if ($withPrice): ?>
                            <th class="col-header" style="width: 120px; text-align: right;">Price</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php $sr = 1; foreach ($rows as $r): ?>
                            <tr style="height: 50px;">
                                <td class="text-center" style="text-align: center; vertical-align: middle;"><?= $sr++ ?></td>
                                <td class="text-center" style="text-align: center; vertical-align: middle;">
                                    <?php 
                                        $resolved = resolve_upload_image('product', $r['image'] ?? '');
                                        if ($resolved): 
                                            $excelSrc = get_excel_image_src($resolved);
                                    ?>
                                        <a href="<?= $resolved['url'] ?>" target="_blank" style="text-decoration:none;">
                                            <img src="<?= $excelSrc ?>" width="40" height="40" border="0" style="display:inline-block; border:1px solid #ccc; width:40px; height:40px;" />
                                        </a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td style="vertical-align: middle; mso-number-format:'\@'; background-color: #ffffff;">
                                    <?= htmlspecialchars($r['product_code'] ?? '-') ?>
                                </td>
                                <td style="text-align: center; vertical-align: middle; white-space: normal; background-color: #ffffff;">
                                    <b><?= htmlspecialchars($r['name'] ?? '') ?></b>
                                    <?php if (!empty($r['variant_name'])): ?>
                                        <br><span style="font-size: 9.5pt; color: #555555;">Size: <?= htmlspecialchars($r['variant_name']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <?php if ($withPrice): ?>
                                    <td class="text-right" style="text-align: right; vertical-align: middle; mso-number-format:'\₹\#\,\#\#0';">
                                        ₹<?= number_format((float)($r['price'] ?? 0), 0) ?>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?= $withPrice ? 5 : 4 ?>" style="text-align: center;">No records found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </body>
        </html>
        <?php
        exit;
    }

    // Special layout for leave_request table
    if ($tbl === 'leave_request') {
        $lrConditions = [];
        $search = trim($_GET['search'] ?? '');
        if ($search !== '') {
            $searchEsc = db_escape($search);
            $lrConditions[] = "(
                u.name LIKE '%$searchEsc%'
                OR lt.name LIKE '%$searchEsc%'
                OR t.leave_category LIKE '%$searchEsc%'
                OR t.leave_details LIKE '%$searchEsc%'
                OR t.from_date LIKE '%$searchEsc%'
                OR t.to_date LIKE '%$searchEsc%'
            )";
        }
        $lrWhere = !empty($lrConditions) ? "WHERE " . implode(" AND ", $lrConditions) : "";

        $lrSql = "SELECT t.*, u.name AS sales_person_name, lt.name AS leave_type_name
                  FROM leave_request t
                  LEFT JOIN users u ON u.id = t.sales_person_id
                  LEFT JOIN leave_type lt ON lt.id = t.leave_type_id
                  $lrWhere
                  ORDER BY t.id DESC";
        $rows = db_rows($lrSql);

        $filename = 'Leave_Request_Report_' . date('Y-m-d_H-i-s') . '.xls';
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $printedBy = strtoupper($_SESSION['username'] ?? 'ADMIN');
        $printDate = date('d-m-Y h:i A');
        $lrReportTitle = "LEAVE REQUEST REPORT " . $printDate . " PRINTED BY : " . htmlspecialchars($printedBy);

        $categoryMap = [
            '1' => 'Full Day',
            '2' => 'First Half',
            '3' => 'Second Half',
            'Full Day' => 'Full Day',
            'First Half' => 'First Half',
            'Second Half' => 'Second Half'
        ];
        ?>
        <html xmlns:o="urn:schemas-microsoft-com:office:office"
              xmlns:x="urn:schemas-microsoft-com:office:excel"
              xmlns="http://www.w3.org/TR/REC-html40">
        <head>
            <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
            <!--[if gte mso 9]>
            <xml>
                <x:ExcelWorkbook>
                    <x:ExcelWorksheets>
                        <x:ExcelWorksheet>
                            <x:Name>Leave Request</x:Name>
                            <x:WorksheetOptions>
                                <x:DisplayGridlines/>
                            </x:WorksheetOptions>
                        </x:ExcelWorksheet>
                    </x:ExcelWorksheets>
                </x:ExcelWorkbook>
            </xml>
            <![endif]-->
            <style>
                table {
                    border-collapse: collapse;
                    width: 100%;
                }
                th, td {
                    border: 0.5pt solid #000000;
                    padding: 6px 10px;
                    vertical-align: middle;
                    font-family: Arial, sans-serif;
                    font-size: 10pt;
                }
                .title-header {
                    background-color: #f7eedb;
                    font-weight: bold;
                    font-size: 11pt;
                    text-align: center;
                    letter-spacing: 0.3px;
                }
                .col-header {
                    background-color: #f1ebd8;
                    font-weight: bold;
                    text-align: center;
                }
                .text-center {
                    text-align: center;
                }
                .text-left {
                    text-align: left;
                }
                .text-right {
                    text-align: right;
                }
            </style>
        </head>
        <body>
            <table>
                <thead>
                    <tr>
                        <th colspan="12" class="title-header"><?= $lrReportTitle ?></th>
                    </tr>
                    <tr>
                        <th class="col-header" style="width: 50px; text-align: right;">Sr No.</th>
                        <th class="col-header" style="width: 160px; text-align: left;">Sales Person</th>
                        <th class="col-header" style="width: 140px; text-align: left;">Leave Type</th>
                        <th class="col-header" style="width: 130px; text-align: left;">Leave Category</th>
                        <th class="col-header" style="width: 110px; text-align: right;">From Date</th>
                        <th class="col-header" style="width: 100px; text-align: right;">From Time</th>
                        <th class="col-header" style="width: 110px; text-align: right;">To Date</th>
                        <th class="col-header" style="width: 100px; text-align: right;">To Time</th>
                        <th class="col-header" style="width: 110px; text-align: left;">Latitude</th>
                        <th class="col-header" style="width: 110px; text-align: left;">Longitude</th>
                        <th class="col-header" style="width: 220px; text-align: left;">Leave Details</th>
                        <th class="col-header" style="width: 90px; text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php $sr = 1; foreach ($rows as $r): ?>
                            <?php
                                $fromDate = !empty($r['from_date']) ? date('d-m-Y', strtotime($r['from_date'])) : '-';
                                $fromTime = !empty($r['from_time']) ? date('h:i A', strtotime($r['from_time'])) : '-';
                                $toDate   = !empty($r['to_date']) ? date('d-m-Y', strtotime($r['to_date'])) : '-';
                                $toTime   = !empty($r['to_time']) ? date('h:i A', strtotime($r['to_time'])) : '-';
                                $catRaw   = (string)($r['leave_category'] ?? '');
                                $catLabel = $categoryMap[$catRaw] ?? ($catRaw !== '' ? $catRaw : '-');
                                $statusLabel = ((int)($r['status'] ?? 0) === 1) ? 'Active' : 'Inactive';
                            ?>
                            <tr>
                                <td class="text-right" style="text-align: right;"><?= $sr++ ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['sales_person_name'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['leave_type_name'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($catLabel) ?></td>
                                <td class="text-right" style="text-align: right; mso-number-format:'\@';"><?= $fromDate ?></td>
                                <td class="text-right" style="text-align: right; mso-number-format:'\@';"><?= $fromTime ?></td>
                                <td class="text-right" style="text-align: right; mso-number-format:'\@';"><?= $toDate ?></td>
                                <td class="text-right" style="text-align: right; mso-number-format:'\@';"><?= $toTime ?></td>
                                <td class="text-left" style="text-align: left; mso-number-format:'\@';"><?= htmlspecialchars($r['latitude'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left; mso-number-format:'\@';"><?= htmlspecialchars($r['longitude'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['leave_details'] ?? '-') ?></td>
                                <td class="text-center" style="text-align: center;"><?= $statusLabel ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="12" class="text-center" style="text-align: center;">No records found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </body>
        </html>
        <?php
        exit;
    }

    // Special layout for expense_sub_category table
    if ($tbl === 'expense_sub_category') {
        $staffUserRows = db_rows("SELECT id, name FROM users WHERE user_type = 1 OR user_type = '1' OR user_type = 'Staff'");
        $staffUserMap = [];
        foreach ($staffUserRows as $su) {
            $staffUserMap[(string)$su['id']] = $su['name'];
        }
        $expenseTypeMap = getExpenseType();

        $escConditions = [];
        $search = trim($_GET['search'] ?? '');
        if ($search !== '') {
            $searchEsc = db_escape($search);
            $escConditions[] = "(
                ec.name LIKE '%$searchEsc%'
                OR t.name LIKE '%$searchEsc%'
                OR t.type LIKE '%$searchEsc%'
            )";
        }
        $escWhere = !empty($escConditions) ? "WHERE " . implode(" AND ", $escConditions) : "";

        $escSql = "SELECT t.*, ec.name AS expense_category_name
                   FROM expense_sub_category t
                   LEFT JOIN expense_category ec ON ec.id = t.expense_category_id
                   $escWhere
                   ORDER BY t.id DESC";
        $rows = db_rows($escSql);

        $filename = 'Expense_Sub_Category_Report_' . date('Y-m-d_H-i-s') . '.xls';
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $printedBy = strtoupper($_SESSION['username'] ?? 'ADMIN');
        $printDate = date('d-m-Y h:i A');
        $reportTitle = "EXPENSE SUB CATEGORY REPORT " . $printDate . " PRINTED BY : " . htmlspecialchars($printedBy);
        ?>
        <html xmlns:o="urn:schemas-microsoft-com:office:office"
              xmlns:x="urn:schemas-microsoft-com:office:excel"
              xmlns="http://www.w3.org/TR/REC-html40">
        <head>
            <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
            <!--[if gte mso 9]>
            <xml>
                <x:ExcelWorkbook>
                    <x:ExcelWorksheets>
                        <x:ExcelWorksheet>
                            <x:Name>Expense Sub Category</x:Name>
                            <x:WorksheetOptions>
                                <x:DisplayGridlines/>
                            </x:WorksheetOptions>
                        </x:ExcelWorksheet>
                    </x:ExcelWorksheets>
                </x:ExcelWorkbook>
            </xml>
            <![endif]-->
            <style>
                table {
                    border-collapse: collapse;
                    width: 100%;
                }
                th, td {
                    border: 0.5pt solid #000000;
                    padding: 6px 10px;
                    vertical-align: middle;
                    font-family: Arial, sans-serif;
                    font-size: 10pt;
                }
                .title-header {
                    background-color: #f7eedb;
                    font-weight: bold;
                    font-size: 11pt;
                    text-align: center;
                    letter-spacing: 0.3px;
                }
                .col-header {
                    background-color: #f1ebd8;
                    font-weight: bold;
                    text-align: center;
                }
                .text-center { text-align: center; }
                .text-left { text-align: left; }
                .text-right { text-align: right; }
            </style>
        </head>
        <body>
            <table>
                <thead>
                    <tr>
                        <th colspan="8" class="title-header"><?= $reportTitle ?></th>
                    </tr>
                    <tr>
                        <th class="col-header" style="width: 50px; text-align: right;">Sr No.</th>
                        <th class="col-header" style="width: 180px; text-align: left;">Expense Category</th>
                        <th class="col-header" style="width: 200px; text-align: left;">Name</th>
                        <th class="col-header" style="width: 260px; text-align: left;">Sales Executive</th>
                        <th class="col-header" style="width: 110px; text-align: left;">Type</th>
                        <th class="col-header" style="width: 170px; text-align: left;">Amount Details</th>
                        <th class="col-header" style="width: 110px; text-align: center;">Image Required</th>
                        <th class="col-header" style="width: 90px; text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php $sr = 1; foreach ($rows as $r): ?>
                            <?php
                                // Sales executive names
                                $salesNames = [];
                                if (!empty($r['sales_executive_id'])) {
                                    $ids = array_filter(array_map('trim', explode(',', (string)$r['sales_executive_id'])));
                                    foreach ($ids as $uid) {
                                        if (isset($staffUserMap[$uid])) {
                                            $salesNames[] = $staffUserMap[$uid];
                                        }
                                    }
                                }
                                $salesDisplay = !empty($salesNames) ? implode(', ', $salesNames) : '-';

                                // Type
                                $typeVal = (string)($r['type'] ?? '');
                                $typeLabel = $expenseTypeMap[$typeVal] ?? $typeVal;

                                // Amount Details
                                $amtStr = '-';
                                if ($typeVal === '1' || strtolower($typeVal) === 'general') {
                                    $minF = $r['min_amount'] !== null ? number_format((float)$r['min_amount'], 2) : '0.00';
                                    $maxF = $r['max_amount'] !== null ? number_format((float)$r['max_amount'], 2) : '0.00';
                                    $amtStr = "Min: ₹{$minF} | Max: ₹{$maxF}";
                                } elseif ($typeVal === '2' || strtolower($typeVal) === 'kilometer') {
                                    $perKmF = $r['per_km_rate'] !== null ? number_format((float)$r['per_km_rate'], 2) : '0.00';
                                    $amtStr = "Rate: ₹{$perKmF} / km";
                                } elseif ($typeVal === '3' || strtolower($typeVal) === 'food') {
                                    $fixF = $r['fix_amount'] !== null ? number_format((float)$r['fix_amount'], 2) : '0.00';
                                    $amtStr = "Fix: ₹{$fixF}";
                                }

                                $isImgReq = !empty($r['is_image_required']) ? 'Required' : 'Optional';
                                $statusLabel = ((int)($r['status'] ?? 0) === 1) ? 'Active' : 'Inactive';
                            ?>
                            <tr>
                                <td class="text-right" style="text-align: right;"><?= $sr++ ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['expense_category_name'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['name'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($salesDisplay) ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($typeLabel) ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($amtStr) ?></td>
                                <td class="text-center" style="text-align: center;"><?= $isImgReq ?></td>
                                <td class="text-center" style="text-align: center;"><?= $statusLabel ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center" style="text-align: center;">No records found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </body>
        </html>
        <?php
        exit;
    }

    // Special layout for manage_expense table
    if ($tbl === 'manage_expense') {
        $meConditions = [];
        $search = trim($_GET['search'] ?? '');
        if ($search !== '') {
            $searchEsc = db_escape($search);
            $meConditions[] = "(
                u.name LIKE '%$searchEsc%'
                OR t.expense_type LIKE '%$searchEsc%'
                OR t.advance_type LIKE '%$searchEsc%'
                OR ec.name LIKE '%$searchEsc%'
                OR esc.name LIKE '%$searchEsc%'
                OR t.amount LIKE '%$searchEsc%'
                OR t.remark LIKE '%$searchEsc%'
            )";
        }
        $meWhere = !empty($meConditions) ? "WHERE " . implode(" AND ", $meConditions) : "";

        $meSql = "SELECT t.*, u.name AS sales_person_name, ec.name AS expense_category_name, esc.name AS expense_sub_category_name
                  FROM manage_expense t
                  LEFT JOIN users u ON u.id = t.sales_person_id
                  LEFT JOIN expense_category ec ON ec.id = t.expense_category_id
                  LEFT JOIN expense_sub_category esc ON esc.id = t.expense_sub_category_id
                  $meWhere
                  ORDER BY t.id DESC";
        $rows = db_rows($meSql);

        $filename = 'Manage_Expense_Report_' . date('Y-m-d_H-i-s') . '.xls';
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $printedBy = strtoupper($_SESSION['username'] ?? 'ADMIN');
        $printDate = date('d-m-Y h:i A');
        $reportTitle = "MANAGE EXPENSE REPORT " . $printDate . " PRINTED BY : " . htmlspecialchars($printedBy);
        ?>
        <html xmlns:o="urn:schemas-microsoft-com:office:office"
              xmlns:x="urn:schemas-microsoft-com:office:excel"
              xmlns="http://www.w3.org/TR/REC-html40">
        <head>
            <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
            <!--[if gte mso 9]>
            <xml>
                <x:ExcelWorkbook>
                    <x:ExcelWorksheets>
                        <x:ExcelWorksheet>
                            <x:Name>Manage Expense</x:Name>
                            <x:WorksheetOptions>
                                <x:DisplayGridlines/>
                            </x:WorksheetOptions>
                        </x:ExcelWorksheet>
                    </x:ExcelWorksheets>
                </x:ExcelWorkbook>
            </xml>
            <![endif]-->
            <style>
                table {
                    border-collapse: collapse;
                    width: 100%;
                }
                th, td {
                    border: 0.5pt solid #000000;
                    padding: 6px 10px;
                    vertical-align: middle;
                    font-family: Arial, sans-serif;
                    font-size: 10pt;
                }
                .title-header {
                    background-color: #f7eedb;
                    font-weight: bold;
                    font-size: 11pt;
                    text-align: center;
                    letter-spacing: 0.3px;
                }
                .col-header {
                    background-color: #f1ebd8;
                    font-weight: bold;
                    text-align: center;
                }
                .text-center { text-align: center; }
                .text-left { text-align: left; }
                .text-right { text-align: right; }
            </style>
        </head>
        <body>
            <table>
                <thead>
                    <tr>
                        <th colspan="9" class="title-header"><?= $reportTitle ?></th>
                    </tr>
                    <tr>
                        <th class="col-header" style="width: 50px; text-align: right;">Sr No.</th>
                        <th class="col-header" style="width: 160px; text-align: left;">Sales Person</th>
                        <th class="col-header" style="width: 130px; text-align: left;">Expense Type</th>
                        <th class="col-header" style="width: 160px; text-align: left;">Category</th>
                        <th class="col-header" style="width: 180px; text-align: left;">Sub Category</th>
                        <th class="col-header" style="width: 120px; text-align: right;">Amount</th>
                        <th class="col-header" style="width: 90px; text-align: center;">Photo</th>
                        <th class="col-header" style="width: 220px; text-align: left;">Remark</th>
                        <th class="col-header" style="width: 90px; text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php $sr = 1; foreach ($rows as $r): ?>
                            <?php
                                $expType = $r['expense_type'] ?? 'Regular';
                                if ($expType === 'Advance' && !empty($r['advance_type'])) {
                                    $advMap = function_exists('getAdvanceExpenseTypes') ? getAdvanceExpenseTypes() : [];
                                    $advLabel = $advMap[$r['advance_type']] ?? $r['advance_type'];
                                    $expType .= ' (' . $advLabel . ')';
                                }
                                $statusLabel = ((int)($r['status'] ?? 0) === 1) ? 'Active' : 'Inactive';
                            ?>
                            <tr style="height: 45px;">
                                <td class="text-right" style="text-align: right;"><?= $sr++ ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['sales_person_name'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($expType) ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['expense_category_name'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['expense_sub_category_name'] ?? '-') ?></td>
                                <td class="text-right" style="text-align: right; mso-number-format:'\₹\#\,\#\#0\.00';">₹<?= number_format((float)($r['amount'] ?? 0), 2) ?></td>
                                <td class="text-center" style="text-align: center; vertical-align: middle;">
                                    <?php 
                                        $resolved = resolve_upload_image('expense', $r['image'] ?? '');
                                        if ($resolved): 
                                            $excelSrc = get_excel_image_src($resolved);
                                    ?>
                                        <a href="<?= $resolved['url'] ?>" target="_blank" style="text-decoration:none;">
                                            <img src="<?= $excelSrc ?>" width="35" height="35" border="0" style="display:inline-block; border:1px solid #ccc; width:35px; height:35px;" />
                                        </a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['remark'] ?? '-') ?></td>
                                <td class="text-center" style="text-align: center;"><?= $statusLabel ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center" style="text-align: center;">No records found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </body>
        </html>
        <?php
        exit;
    }

    // Special layout for document_list table
    if ($tbl === 'document_list') {
        $custTypeRows = db_rows("SELECT id, name FROM customer_type");
        $custTypeMap = [];
        foreach ($custTypeRows as $ct) {
            $custTypeMap[(string)$ct['id']] = $ct['name'];
        }

        $salesTypeRows = db_rows("SELECT id, name FROM designation");
        $salesTypeMap = [];
        foreach ($salesTypeRows as $des) {
            $salesTypeMap[(string)$des['id']] = $des['name'];
        }

        $docConditions = [];
        $search = trim($_GET['search'] ?? '');
        if ($search !== '') {
            $searchEsc = db_escape($search);
            $docConditions[] = "(
                s.name LIKE '%$searchEsc%'
                OR dt.name LIKE '%$searchEsc%'
                OR t.document_name LIKE '%$searchEsc%'
            )";
        }
        $docWhere = !empty($docConditions) ? "WHERE " . implode(" AND ", $docConditions) : "";

        $docSql = "SELECT t.*, s.name AS state_name, dt.name AS document_type_name
                   FROM document_list t
                   LEFT JOIN state s ON s.id = t.state_id
                   LEFT JOIN document_type dt ON dt.id = t.document_type_id
                   $docWhere
                   ORDER BY t.id DESC";
        $rows = db_rows($docSql);

        $filename = 'Document_List_Report_' . date('Y-m-d_H-i-s') . '.xls';
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $printedBy = strtoupper($_SESSION['username'] ?? 'ADMIN');
        $printDate = date('d-m-Y h:i A');
        $reportTitle = "DOCUMENT LIST REPORT " . $printDate . " PRINTED BY : " . htmlspecialchars($printedBy);
        ?>
        <html xmlns:o="urn:schemas-microsoft-com:office:office"
              xmlns:x="urn:schemas-microsoft-com:office:excel"
              xmlns="http://www.w3.org/TR/REC-html40">
        <head>
            <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
            <!--[if gte mso 9]>
            <xml>
                <x:ExcelWorkbook>
                    <x:ExcelWorksheets>
                        <x:ExcelWorksheet>
                            <x:Name>Document List</x:Name>
                            <x:WorksheetOptions>
                                <x:DisplayGridlines/>
                            </x:WorksheetOptions>
                        </x:ExcelWorksheet>
                    </x:ExcelWorksheets>
                </x:ExcelWorkbook>
            </xml>
            <![endif]-->
            <style>
                table {
                    border-collapse: collapse;
                    width: 100%;
                }
                th, td {
                    border: 0.5pt solid #000000;
                    padding: 6px 10px;
                    vertical-align: middle;
                    font-family: Arial, sans-serif;
                    font-size: 10pt;
                }
                .title-header {
                    background-color: #f7eedb;
                    font-weight: bold;
                    font-size: 11pt;
                    text-align: center;
                    letter-spacing: 0.3px;
                }
                .col-header {
                    background-color: #f1ebd8;
                    font-weight: bold;
                    text-align: center;
                }
                .text-center { text-align: center; }
                .text-left { text-align: left; }
                .text-right { text-align: right; }
            </style>
        </head>
        <body>
            <table>
                <thead>
                    <tr>
                        <th colspan="8" class="title-header"><?= $reportTitle ?></th>
                    </tr>
                    <tr>
                        <th class="col-header" style="width: 50px; text-align: right;">Sr No.</th>
                        <th class="col-header" style="width: 150px; text-align: left;">State</th>
                        <th class="col-header" style="width: 160px; text-align: left;">Document Type</th>
                        <th class="col-header" style="width: 220px; text-align: left;">Customer Type</th>
                        <th class="col-header" style="width: 220px; text-align: left;">Sales Type</th>
                        <th class="col-header" style="width: 220px; text-align: left;">Document Name</th>
                        <th class="col-header" style="width: 90px; text-align: center;">Photo / Doc</th>
                        <th class="col-header" style="width: 90px; text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php $sr = 1; foreach ($rows as $r): ?>
                            <?php
                                // Resolve customer types
                                $custNames = [];
                                if (!empty($r['customer_type_id'])) {
                                    $cIds = explode(',', (string)$r['customer_type_id']);
                                    foreach ($cIds as $cid) {
                                        $cid = trim($cid);
                                        if (isset($custTypeMap[$cid])) {
                                            $custNames[] = $custTypeMap[$cid];
                                        }
                                    }
                                }
                                $custDisplay = !empty($custNames) ? implode(', ', $custNames) : '-';

                                // Resolve sales types
                                $salesNames = [];
                                if (!empty($r['sales_type_id'])) {
                                    $sIds = explode(',', (string)$r['sales_type_id']);
                                    foreach ($sIds as $sid) {
                                        $sid = trim($sid);
                                        if (isset($salesTypeMap[$sid])) {
                                            $salesNames[] = $salesTypeMap[$sid];
                                        }
                                    }
                                }
                                $salesDisplay = !empty($salesNames) ? implode(', ', $salesNames) : '-';

                                $statusLabel = ((int)($r['status'] ?? 0) === 1) ? 'Active' : 'Inactive';
                            ?>
                            <tr style="height: 45px;">
                                <td class="text-right" style="text-align: right;"><?= $sr++ ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['state_name'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['document_type_name'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($custDisplay) ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($salesDisplay) ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['document_name'] ?? '-') ?></td>
                                <td class="text-center" style="text-align: center; vertical-align: middle;">
                                    <?php 
                                        $resolved = resolve_upload_image('document_list', $r['image'] ?? '');
                                        if ($resolved): 
                                            $excelSrc = get_excel_image_src($resolved);
                                            $isPdf = pathinfo($r['image'], PATHINFO_EXTENSION) === 'pdf';
                                    ?>
                                        <?php if ($isPdf): ?>
                                            <a href="<?= $resolved['url'] ?>" target="_blank">PDF Link</a>
                                        <?php else: ?>
                                            <a href="<?= $resolved['url'] ?>" target="_blank" style="text-decoration:none;">
                                                <img src="<?= $excelSrc ?>" width="35" height="35" border="0" style="display:inline-block; border:1px solid #ccc; width:35px; height:35px;" />
                                            </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td class="text-center" style="text-align: center;"><?= $statusLabel ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center" style="text-align: center;">No records found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </body>
        </html>
        <?php
        exit;
    }

    $sql = "SELECT t.* $selectSql FROM `$tbl` t $joinsSql $where ORDER BY t.id DESC";
    $rows = db_rows($sql);

    $filename = $pageNm . '_List_' . date('Y-m-d_H-i-s') . '.xls';

    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    // Check if any field is an image field
    $hasImageField = false;
    foreach ($parsedFields as $info) {
        if (($info['type'] ?? '') === 'image') {
            $hasImageField = true;
            break;
        }
    }
    ?>
    <html xmlns:o="urn:schemas-microsoft-com:office:office"
          xmlns:x="urn:schemas-microsoft-com:office:excel"
          xmlns="http://www.w3.org/TR/REC-html40">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <!--[if gte mso 9]>
        <xml>
            <x:ExcelWorkbook>
                <x:ExcelWorksheets>
                    <x:ExcelWorksheet>
                        <x:Name><?= htmlspecialchars($pageNm) ?></x:Name>
                        <x:WorksheetOptions>
                            <x:DisplayGridlines/>
                        </x:WorksheetOptions>
                    </x:ExcelWorksheet>
                </x:ExcelWorksheets>
            </x:ExcelWorkbook>
        </xml>
        <![endif]-->
        <style>
            table {
                border-collapse: collapse;
                width: 100%;
            }
            th, td {
                border: 0.5pt solid #000000;
                padding: 6px 10px;
                vertical-align: middle;
                font-family: Arial, sans-serif;
                font-size: 10pt;
            }
            .title-header {
                background-color: #f7eedb;
                font-weight: bold;
                font-size: 11pt;
                text-align: center;
                letter-spacing: 0.3px;
            }
            .col-header {
                background-color: #f1ebd8;
                font-weight: bold;
                text-align: center;
            }
            .text-center {
                text-align: center;
            }
            .text-left {
                text-align: left;
            }
            .text-right {
                text-align: right;
            }
        </style>
    </head>
    <body>
        <?php
        $printedBy = strtoupper($_SESSION['username'] ?? 'ADMIN');
        $printDate = date('d-m-Y h:i A');
        $totalHeaderCols = 1 + count($parsedFields);
        $genericReportTitle = strtoupper($pageNm) . " REPORT " . $printDate . " PRINTED BY : " . htmlspecialchars($printedBy);
        ?>
        <table>
            <thead>
                <tr>
                    <th colspan="<?= $totalHeaderCols ?>" class="title-header"><?= $genericReportTitle ?></th>
                </tr>
                <tr>
                    <th class="col-header" style="width: 60px; text-align: right;">Sr No.</th>
                    <?php foreach ($parsedFields as $colKey => $info): ?>
                        <?php 
                            $sampleAlign = ($info['type'] === 'image' || $colKey === 'status') ? 'center' : get_cell_alignment($colKey, '');
                        ?>
                        <th class="col-header" style="text-align:<?= $sampleAlign ?>;">
                            <?= htmlspecialchars($info['label']) ?>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($rows)): ?>
                    <?php $sr = 1; foreach ($rows as $r): ?>
                        <?php 
                            $rowHeightStyle = "";
                            if ($hasImageField) {
                                // Check if this row has an image
                                $rowHasImg = false;
                                foreach ($parsedFields as $cKey => $inf) {
                                    if (($inf['type'] ?? '') === 'image' && !empty($r[$cKey])) {
                                        $rowHasImg = true;
                                        break;
                                    }
                                }
                                if ($rowHasImg) {
                                    $rowHeightStyle = ' style="height: 50px;"';
                                }
                            }
                        ?>
                        <tr<?= $rowHeightStyle ?>>
                            <td class="text-right" style="text-align: right;"><?= $sr++ ?></td>
                            <?php foreach ($parsedFields as $colKey => $info): ?>
                                <?php 
                                    $cellVal = $r[$colKey] ?? '';
                                    if ($colKey === 'type' && $tbl == 'product') {
                                        $cellVal = $proTypes[$cellVal] ?? $cellVal;
                                    } elseif ($colKey === 'status') {
                                        $cellVal = ($cellVal == 1) ? 'Active' : 'Inactive';
                                    }
                                    $align = ($info['type'] === 'image' || $colKey === 'status') ? 'center' : get_cell_alignment($colKey, $cellVal);
                                ?>
                                <?php if ($info['type'] === 'image'): ?>
                                    <td class="text-center" style="text-align: center; vertical-align: middle;">
                                        <?php 
                                            $resolved = resolve_upload_image($tbl, $cellVal);
                                            if ($resolved): 
                                                $excelSrc = get_excel_image_src($resolved);
                                        ?>
                                            <a href="<?= $resolved['url'] ?>" target="_blank" style="text-decoration:none;">
                                                <img src="<?= $excelSrc ?>" width="40" height="40" border="0" style="display:inline-block; border:1px solid #ccc; width:40px; height:40px;" />
                                            </a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                <?php elseif ($colKey === 'status'): ?>
                                    <td class="text-center" style="text-align: center;"><?= htmlspecialchars($cellVal) ?></td>
                                <?php else: ?>
                                    <td class="text-<?= $align ?>" style="text-align: <?= $align ?>;"><?= htmlspecialchars($cellVal) ?></td>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="<?= 1 + count($parsedFields) + (($isAdmin && $hasCompanyCol) ? 1 : 0) ?>" style="text-align: center;">No records found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </body>
    </html>
    <?php
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'print_data') {
    $tbl = isset($_GET['tbl']) ? trim($_GET['tbl']) : '';
    $module = isset($_GET['module']) && trim($_GET['module']) !== '' ? trim($_GET['module']) : $tbl;
    $pageNm = isset($_GET['pageNm']) && trim($_GET['pageNm']) !== '' ? trim($_GET['pageNm']) : ucfirst(str_replace('_', ' ', $tbl));
    $fieldsParam = isset($_GET['fields']) ? trim($_GET['fields']) : 'name';

    if ($tbl === '') {
        die('Invalid table name.');
    }

    $module = requireExportPermission($tbl, $module, $fieldsParam, 'print');

    $isAdmin = isAdmin();
    $baseConditions = [];

    // Filter channel partner if module is channel-partner
    if ($module === 'channel-partner' && $tbl === 'customer') {
        $baseConditions[] = "t.`is_channel_partner` = 1";
    }

    // Known relation mappings: col => [table, display_col, join_alias, label_alias]
    $knownRelations = [
        'category_id'     => ['tbl' => 'category', 'col' => 'name', 'alias' => 'cat', 'field' => 'category_name'],
        'sub_category_id' => ['tbl' => 'sub_category', 'col' => 'name', 'alias' => 'subcat', 'field' => 'sub_category_name'],
        'country_id'      => ['tbl' => 'country', 'col' => 'name', 'alias' => 'cntry', 'field' => 'country_name'],
        'state_id'        => ['tbl' => 'state', 'col' => 'name', 'alias' => 'st', 'field' => 'state_name'],
        'city_id'         => ['tbl' => 'city', 'col' => 'name', 'alias' => 'ct', 'field' => 'city_name'],
        'zone_id'         => ['tbl' => 'zone', 'col' => 'name', 'alias' => 'zn', 'field' => 'zone_name'],
        'sales_officer_id'=> ['tbl' => 'users', 'col' => 'name', 'alias' => 'soff', 'field' => 'sales_officer_name'],
        'role_id'         => ['tbl' => 'roles', 'col' => 'name', 'alias' => 'rl', 'field' => 'role_name'],
        'department_id'   => ['tbl' => 'department', 'col' => 'name', 'alias' => 'dept', 'field' => 'department_name'],
        'designation_id'  => ['tbl' => 'designation', 'col' => 'name', 'alias' => 'desg', 'field' => 'designation_name'],
        'tax_id'          => ['tbl' => 'tax', 'col' => 'name', 'alias' => 'tx', 'field' => 'tax_name'],
        'sales_unit_id'   => ['tbl' => 'unit', 'col' => 'name', 'alias' => 'su', 'field' => 'sales_unit_name'],
        'customer_unit_id'=> ['tbl' => 'unit', 'col' => 'name', 'alias' => 'cusu', 'field' => 'customer_unit_name'],
        'complain_category_id'=> ['tbl' => 'complain_category', 'col' => 'name', 'alias' => 'compcat', 'field' => 'complain_category_name'],
        'transport_by_id'     => ['tbl' => 'transport_by', 'col' => 'name', 'alias' => 'transby', 'field' => 'transport_by_name'],
    ];

    // Image folders map per table
    $imageUploadFolders = [
        'category'     => 'category',
        'sub_category' => 'subcategory',
        'product'      => 'product'
    ];

    // Parse requested fields: e.g. "name" or "name:Name"
    $fieldsList = array_filter(array_map('trim', explode(',', $fieldsParam)));
    $parsedFields = [];
    $extraJoins = [];
    $extraSelects = [];

    foreach ($fieldsList as $f) {
        if (str_contains($f, ':')) {
            [$colName, $colLabel] = explode(':', $f, 2);
            $colName = trim($colName);
            $colLabel = trim($colLabel);
        } else {
            $colName = trim($f);
            $colLabel = ucwords(str_replace('_', ' ', $colName));
        }

        if (str_contains($colName, '.')) {
            [$relTbl, $relCol] = explode('.', $colName, 2);
            $alias = 'rel_' . $relTbl;
            $fieldAlias = $relTbl . '_' . $relCol;
            $extraJoins[$alias] = "LEFT JOIN `$relTbl` $alias ON $alias.id = t.`{$relTbl}_id`";
            $extraSelects[] = "$alias.`$relCol` AS `$fieldAlias`";
            $parsedFields[$fieldAlias] = [
                'label' => $colLabel,
                'raw_col' => "$alias.`$relCol`",
                'type' => 'text'
            ];
        } elseif (isset($knownRelations[$colName])) {
            $rel = $knownRelations[$colName];
            $alias = $rel['alias'];
            $relCol = $rel['col'];
            $fieldAlias = $rel['field'];
            $extraJoins[$alias] = "LEFT JOIN `{$rel['tbl']}` $alias ON $alias.id = t.`$colName`";
            $extraSelects[] = "$alias.`$relCol` AS `$fieldAlias`";
            $parsedFields[$fieldAlias] = [
                'label' => $colLabel,
                'raw_col' => "$alias.`$relCol`",
                'type' => 'text'
            ];
        } else {
            $parsedFields[$colName] = [
                'label'   => $colLabel,
                'raw_col' => "t.`$colName`",
                'type'    => is_image_column($colName) ? 'image' : 'text'
            ];
        }
    }

    // Get list of actual columns in table $tbl to avoid unknown column SQL errors
    $tableColumns = [];
    $showCols = db_rows("SHOW COLUMNS FROM `$tbl`");
    if (!empty($showCols)) {
        foreach ($showCols as $sc) {
            if (!empty($sc['Field'])) {
                $tableColumns[strtolower($sc['Field'])] = true;
            }
        }
    }

    $hasCompanyCol = !empty($tableColumns['company_id']);

    $search = trim($_GET['search'] ?? '');
    if ($search !== '') {
        $searchEsc = db_escape($search);
        $searchConditions = [];
        if ($isAdmin && $hasCompanyCol) {
            $searchConditions[] = "c.name LIKE '%$searchEsc%'";
        }
        foreach ($parsedFields as $cKey => $info) {
            if ($info['type'] !== 'image') {
                // If it belongs directly to table t, ensure column exists
                if (str_starts_with($info['raw_col'], 't.`')) {
                    if (empty($tableColumns[strtolower($cKey)])) {
                        continue;
                    }
                }
                $searchConditions[] = "{$info['raw_col']} LIKE '%$searchEsc%'";
            }
        }
        if (!empty($searchConditions)) {
            $baseConditions[] = "(" . implode(" OR ", $searchConditions) . ")";
        }
    }

    $where = !empty($baseConditions) ? "WHERE " . implode(" AND ", $baseConditions) : "";

    $joinsSql = "";
    $selectSql = "";
    if (!empty($extraJoins)) {
        $joinsSql .= " " . implode(" ", $extraJoins);
    }
    if (!empty($extraSelects)) {
        $selectSql .= ", " . implode(", ", $extraSelects);
    }

    // Special print/PDF layout for quotation table
    if ($tbl === 'quotation') {
        $quotConditions = [];
        $search = trim($_GET['search'] ?? '');
        if ($search !== '') {
            $searchEsc = db_escape($search);
            $quotConditions[] = "(
                t.quotation_no LIKE '%$searchEsc%'
                OR c.firm_name LIKE '%$searchEsc%'
                OR c.person_name LIKE '%$searchEsc%'
                OR c.client_code LIKE '%$searchEsc%'
                OR c.mobile_no LIKE '%$searchEsc%'
                OR u.name LIKE '%$searchEsc%'
                OR ct.name LIKE '%$searchEsc%'
            )";
        }
        $quotWhere = !empty($quotConditions) ? "WHERE " . implode(" AND ", $quotConditions) : "";

        $quotSql = "SELECT t.id, t.quotation_no, t.quotation_date, t.grand_total,
                           c.firm_name, c.person_name, c.client_code, c.mobile_no,
                           ct.name AS quotation_type,
                           u.name AS sales_person_name,
                           COALESCE(o.order_count, 0) AS has_order
                    FROM quotation t
                    LEFT JOIN customer c ON c.id = t.customer_id
                    LEFT JOIN customer_type ct ON ct.id = t.customer_type_id
                    LEFT JOIN users u ON u.id = t.sales_executive_id
                    LEFT JOIN (
                        SELECT quotation_id, COUNT(*) AS order_count
                        FROM orders
                        WHERE quotation_id > 0
                        GROUP BY quotation_id
                    ) o ON o.quotation_id = t.id
                    $quotWhere
                    ORDER BY t.id DESC";
        $rows = db_rows($quotSql);

        $printedBy = strtoupper($_SESSION['username'] ?? 'ADMIN');
        $printDate = date('d-m-Y h:i A');
        $reportTitle = "QUOTATION REPORT " . $printDate . " PRINTED BY : " . htmlspecialchars($printedBy);
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?= $reportTitle ?></title>
            <style>
                @page {
                    size: landscape;
                    margin: 8mm;
                }
                * {
                    box-sizing: border-box;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }
                body {
                    font-family: Arial, Helvetica, sans-serif;
                    margin: 0;
                    padding: 10px;
                    color: #000;
                    background: #fff;
                }
                .print-table {
                    width: 100%;
                    border-collapse: collapse;
                    border: 2px solid #555;
                }
                .print-table th, 
                .print-table td {
                    border: 1px solid #777;
                    padding: 5px 8px;
                    font-size: 11px;
                    color: #000;
                    vertical-align: middle;
                }
                .title-header {
                    text-align: center;
                    font-weight: bold;
                    font-size: 13px;
                    padding: 7px 4px;
                    background-color: #f7eedb !important;
                    border-bottom: 2px solid #555 !important;
                    letter-spacing: 0.3px;
                }
                .col-header {
                    font-weight: bold;
                    font-size: 11px;
                    background-color: #f1ebd8 !important;
                    text-align: center;
                    color: #111;
                }
                .text-center {
                    text-align: center;
                }
                .text-left {
                    text-align: left;
                }
                .text-right {
                    text-align: right;
                }
                .no-print {
                    margin-bottom: 12px;
                    text-align: right;
                }
                .btn {
                    display: inline-block;
                    padding: 5px 14px;
                    font-size: 12px;
                    cursor: pointer;
                    border-radius: 3px;
                    text-decoration: none;
                    border: 1px solid #6c757d;
                    background: #6c757d;
                    color: #fff;
                }
                .btn-primary {
                    background: #0d6efd;
                    border-color: #0d6efd;
                }
                @media print {
                    .no-print {
                        display: none !important;
                    }
                    body {
                        padding: 0;
                    }
                }
            </style>
        </head>
        <body>
            <div class="no-print">
                <button class="btn btn-primary" onclick="window.print()">Print</button>
                <button class="btn" onclick="window.close()">Close</button>
            </div>

            <table class="print-table">
                <thead>
                    <tr>
                        <th colspan="11" class="title-header">
                            <?= $reportTitle ?>
                        </th>
                    </tr>
                    <tr>
                        <th class="col-header" style="width: 40px; text-align: right;">No.</th>
                        <th class="col-header" style="width: 85px; text-align: left;">Inquiry No.</th>
                        <th class="col-header" style="width: 95px; text-align: left;">Quotation No.</th>
                        <th class="col-header" style="width: 95px; text-align: right;">Quotation Date</th>
                        <th class="col-header" style="width: 115px; text-align: left;">Status</th>
                        <th class="col-header" style="text-align: left;">Company Owner Name</th>
                        <th class="col-header" style="width: 90px; text-align: left;">Client Code</th>
                        <th class="col-header" style="width: 110px; text-align: right;">Company Mobile No</th>
                        <th class="col-header" style="text-align: left; width: 140px;">Sales Person Name</th>
                        <th class="col-header" style="width: 110px; text-align: left;">Quotation Type</th>
                        <th class="col-header text-right" style="width: 110px; text-align: right;">Order Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php $sr = 1; foreach ($rows as $r): ?>
                            <?php
                                $statusText = (!empty($r['has_order']) && (int)$r['has_order'] > 0) ? 'Order Generated' : 'Approved';
                                $quotDate = !empty($r['quotation_date']) ? date('d-m-Y', strtotime($r['quotation_date'])) : '-';
                                $personName = !empty($r['person_name']) ? $r['person_name'] : ($r['firm_name'] ?? '-');
                            ?>
                            <tr>
                                <td class="text-right" style="text-align: right;"><?= $sr++ ?></td>
                                <td class="text-left" style="text-align: left;">#INQ/0</td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['quotation_no'] ?? '-') ?></td>
                                <td class="text-right" style="text-align: right;"><?= $quotDate ?></td>
                                <td class="text-left" style="text-align: left; font-weight: 600;"><?= $statusText ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($personName) ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['client_code'] ?? '-') ?></td>
                                <td class="text-right" style="text-align: right;"><?= htmlspecialchars($r['mobile_no'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['sales_person_name'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['quotation_type'] ?? '-') ?></td>
                                <td class="text-right" style="text-align: right; font-weight: 500;">₹<?= number_format((float)($r['grand_total'] ?? 0), 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="11" class="text-center" style="padding: 12px;">No records found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <script>
                window.addEventListener('load', function() {
                    setTimeout(function() {
                        window.print();
                    }, 300);
                });
            </script>
        </body>
        </html>
        <?php
        exit;
    }

    // Special print/PDF layout for orders table (Order History)
    if ($tbl === 'orders') {
        $orderConditions = [];
        if ($module === 'channel-partner-order') {
            $orderConditions[] = "(t.is_channel_partner = 1 OR c.is_channel_partner = 1)";
        }
        $search = trim($_GET['search'] ?? '');
        if ($search !== '') {
            $searchEsc = db_escape($search);
            $orderConditions[] = "(
                t.order_no LIKE '%$searchEsc%'
                OR q.quotation_no LIKE '%$searchEsc%'
                OR c.firm_name LIKE '%$searchEsc%'
                OR c.person_name LIKE '%$searchEsc%'
                OR c.client_code LIKE '%$searchEsc%'
                OR u.name LIKE '%$searchEsc%'
                OR ct.name LIKE '%$searchEsc%'
                OR dos.name LIKE '%$searchEsc%'
            )";
        }
        $orderWhere = !empty($orderConditions) ? "WHERE " . implode(" AND ", $orderConditions) : "";

        $orderSql = "SELECT t.id, t.order_no, t.order_date, t.grand_total, t.quotation_id,
                            q.quotation_no,
                            dos.name AS dispatch_status_name,
                            c.firm_name, c.person_name, c.client_code,
                            u.name AS sales_person_name,
                            ct.name AS order_type
                     FROM orders t
                     LEFT JOIN quotation q ON q.id = t.quotation_id
                     LEFT JOIN dispatch_order_status dos ON dos.id = t.dispatch_order_status_id
                     LEFT JOIN customer c ON c.id = t.customer_id
                     LEFT JOIN users u ON u.id = t.sales_executive_id
                     LEFT JOIN customer_type ct ON ct.id = t.customer_type_id
                     $orderWhere
                     ORDER BY t.id DESC";
        $rows = db_rows($orderSql);

        $printedBy = strtoupper($_SESSION['username'] ?? 'ADMIN');
        $printDate = date('d-m-Y h:i A');
        $reportTitle = "ORDER HISTORY REPORT " . $printDate . " PRINTED BY : " . htmlspecialchars($printedBy);
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?= $reportTitle ?></title>
            <style>
                @page {
                    size: landscape;
                    margin: 8mm;
                }
                * {
                    box-sizing: border-box;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }
                body {
                    font-family: Arial, Helvetica, sans-serif;
                    margin: 0;
                    padding: 10px;
                    color: #000;
                    background: #fff;
                }
                .print-table {
                    width: 100%;
                    border-collapse: collapse;
                    border: 2px solid #555;
                }
                .print-table th, 
                .print-table td {
                    border: 1px solid #777;
                    padding: 5px 8px;
                    font-size: 11px;
                    color: #000;
                    vertical-align: middle;
                }
                .title-header {
                    text-align: center;
                    font-weight: bold;
                    font-size: 13px;
                    padding: 7px 4px;
                    background-color: #f7eedb !important;
                    border-bottom: 2px solid #555 !important;
                    letter-spacing: 0.3px;
                }
                .col-header {
                    font-weight: bold;
                    font-size: 11px;
                    background-color: #f1ebd8 !important;
                    text-align: center;
                    color: #111;
                }
                .text-center {
                    text-align: center;
                }
                .text-left {
                    text-align: left;
                }
                .text-right {
                    text-align: right;
                }
                .no-print {
                    margin-bottom: 12px;
                    text-align: right;
                }
                .btn {
                    display: inline-block;
                    padding: 5px 14px;
                    font-size: 12px;
                    cursor: pointer;
                    border-radius: 3px;
                    text-decoration: none;
                    border: 1px solid #6c757d;
                    background: #6c757d;
                    color: #fff;
                }
                .btn-primary {
                    background: #0d6efd;
                    border-color: #0d6efd;
                }
                @media print {
                    .no-print {
                        display: none !important;
                    }
                    body {
                        padding: 0;
                    }
                }
            </style>
        </head>
        <body>
            <div class="no-print">
                <button class="btn btn-primary" onclick="window.print()">Print</button>
                <button class="btn" onclick="window.close()">Close</button>
            </div>

            <table class="print-table">
                <thead>
                    <tr>
                        <th colspan="9" class="title-header">
                            <?= $reportTitle ?>
                        </th>
                    </tr>
                    <tr>
                        <th class="col-header" style="width: 50px; text-align: right;">No.</th>
                        <th class="col-header" style="width: 120px; text-align: left;">Order No.</th>
                        <th class="col-header" style="width: 120px; text-align: left;">Quotation No.</th>
                        <th class="col-header" style="width: 110px; text-align: right;">Order Date</th>
                        <th class="col-header" style="width: 140px; text-align: left;">Dispatch Order Status</th>
                        <th class="col-header" style="width: 220px; text-align: left;">Customer Name</th>
                        <th class="col-header" style="width: 110px; text-align: left;">Client Code</th>
                        <th class="col-header" style="width: 160px; text-align: left;">Sales Person Name</th>
                        <th class="col-header" style="width: 140px; text-align: right;">Order Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php $sr = 1; foreach ($rows as $r): ?>
                            <?php
                                $oDate = !empty($r['order_date']) ? date('d-m-Y', strtotime($r['order_date'])) : '-';
                                $customerName = !empty($r['firm_name']) ? $r['firm_name'] : ($r['person_name'] ?? '-');
                            ?>
                            <tr>
                                <td class="text-right" style="text-align: right;"><?= $sr++ ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['order_no'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;">
                                    <?php if (!empty($r['quotation_no']) && !empty($r['quotation_id'])): ?>
                                        <a href="<?= SITE_URL ?>quotation/print/<?= encrypt_id($r['quotation_id']) ?>" target="_blank" style="color: #6f42c1; text-decoration: underline; font-weight: 500;">
                                            <?= htmlspecialchars($r['quotation_no']) ?>
                                        </a>
                                    <?php else: ?>
                                        <?= htmlspecialchars($r['quotation_no'] ?? '-') ?>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right" style="text-align: right;"><?= $oDate ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['dispatch_status_name'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($customerName) ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['client_code'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['sales_person_name'] ?? '-') ?></td>
                                <td class="text-right" style="text-align: right; font-weight: 500;">₹<?= number_format((float)($r['grand_total'] ?? 0), 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center" style="padding: 12px;">No records found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <script>
                window.addEventListener('load', function() {
                    setTimeout(function() {
                        window.print();
                    }, 300);
                });
            </script>
        </body>
        </html>
        <?php
        exit;
    }

    // Special print/PDF layout for product table: Sr., Photo, Product Code, Product Name (with Variant / Size)
    if ($tbl === 'product') {
        $productConditions = [];
        $search = trim($_GET['search'] ?? '');
        if ($search !== '') {
            $searchEsc = db_escape($search);
            $productConditions[] = "(
                t.name LIKE '%$searchEsc%' 
                OR pv.product_code LIKE '%$searchEsc%' 
                OR v.name LIKE '%$searchEsc%'
                OR cat.name LIKE '%$searchEsc%'
                OR sub.name LIKE '%$searchEsc%'
                OR u_sales.name LIKE '%$searchEsc%'
                OR u_cust.name LIKE '%$searchEsc%'
                OR t.hsn_code LIKE '%$searchEsc%'
                OR (CASE WHEN t.type = 1 THEN 'With Variant' WHEN t.type = 2 THEN 'Without Variant' ELSE '' END) LIKE '%$searchEsc%'
            )";
        }
        $productWhere = !empty($productConditions) ? "WHERE " . implode(" AND ", $productConditions) : "";

        $withPrice = !empty($_GET['with_price']) && $_GET['with_price'] == '1';

        $productSql = "SELECT t.id, t.name, t.image, pv.product_code, pv.price, v.name AS variant_name
                       FROM product t
                       LEFT JOIN product_variant pv ON pv.product_id = t.id
                       LEFT JOIN variant v ON v.id = pv.variant_id
                       LEFT JOIN category cat ON cat.id = t.category_id
                       LEFT JOIN sub_category sub ON sub.id = t.sub_category_id
                       LEFT JOIN unit u_sales ON u_sales.id = t.sales_unit_id
                       LEFT JOIN unit u_cust ON u_cust.id = t.customer_unit_id
                       $productWhere
                       ORDER BY t.id DESC, pv.id ASC";
        $rows = db_rows($productSql);

        $printedBy = strtoupper($_SESSION['username'] ?? 'ADMIN');
        $printDate = date('d-m-Y h:i A');
        $masterTitle = "PRODUCT REPORT " . $printDate . " PRINTED BY : " . htmlspecialchars($printedBy);
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?= $masterTitle ?></title>
            <style>
                @page {
                    size: portrait;
                    margin: 8mm;
                }
                * {
                    box-sizing: border-box;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }
                body {
                    font-family: Arial, Helvetica, sans-serif;
                    margin: 0;
                    padding: 10px;
                    color: #000;
                    background: #fff;
                }
                .print-table {
                    width: 100%;
                    border-collapse: collapse;
                    border: 2px solid #555;
                }
                .print-table th, 
                .print-table td {
                    border: 1px solid #777;
                    padding: 6px 10px;
                    font-size: 11px;
                    color: #000;
                    vertical-align: middle;
                }
                .title-header {
                    text-align: center;
                    font-weight: bold;
                    font-size: 13px;
                    padding: 7px 4px;
                    background-color: #f7eedb !important;
                    border-bottom: 2px solid #555 !important;
                    letter-spacing: 0.3px;
                }
                .col-header {
                    font-weight: bold;
                    font-size: 11px;
                    background-color: #f1ebd8 !important;
                    text-align: center;
                    color: #111;
                }
                .text-center {
                    text-align: center;
                }
                .text-right {
                    text-align: right;
                }
                .no-print {
                    margin-bottom: 12px;
                    text-align: right;
                }
                .btn {
                    display: inline-block;
                    padding: 5px 14px;
                    font-size: 12px;
                    cursor: pointer;
                    border-radius: 3px;
                    text-decoration: none;
                    border: 1px solid #6c757d;
                    background: #6c757d;
                    color: #fff;
                }
                .btn-primary {
                    background: #0d6efd;
                    border-color: #0d6efd;
                }
                .product-img {
                    max-width: 55px;
                    max-height: 55px;
                    width: auto;
                    height: auto;
                    object-fit: contain;
                    display: inline-block;
                }
                .no-img-box {
                    display: inline-flex;
                    flex-direction: column;
                    align-items: center;
                    justify-content: center;
                    color: #888;
                    font-size: 8px;
                    line-height: 1.1;
                    padding: 2px;
                }
                .no-img-box svg {
                    width: 22px;
                    height: 22px;
                    margin-bottom: 2px;
                    stroke: #999;
                }
                @media print {
                    .no-print {
                        display: none !important;
                    }
                    body {
                        padding: 0;
                    }
                }
            </style>
        </head>
        <body>
            <div class="no-print">
                <button class="btn btn-primary" onclick="window.print()">Print</button>
                <button class="btn" onclick="window.close()">Close</button>
            </div>

            <table class="print-table">
                <thead>
                    <tr>
                        <th colspan="<?= $withPrice ? 5 : 4 ?>" class="title-header">
                            <?= $masterTitle ?>
                        </th>
                    </tr>
                    <tr>
                        <th class="col-header" style="width: 55px;">Sr.</th>
                        <th class="col-header" style="width: 90px;">Photo</th>
                        <th class="col-header" style="width: 170px;">Product Code</th>
                        <th class="col-header" style="min-width: 250px;">Product Name</th>
                        <?php if ($withPrice): ?>
                            <th class="col-header text-right" style="width: 110px; text-align: right;">Price</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php $sr = 1; foreach ($rows as $r): ?>
                            <tr>
                                <td class="text-center" style="width: 55px; font-weight: 500;"><?= $sr++ ?></td>
                                <td class="text-center" style="width: 90px;">
                                    <?php 
                                        $resolved = resolve_upload_image('product', $r['image'] ?? '');
                                        if ($resolved): 
                                    ?>
                                        <img src="<?= $resolved['url'] ?>" alt="Photo" class="product-img">
                                    <?php else: ?>
                                        <div class="no-img-box">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                                <rect width="18" height="18" x="3" y="3" rx="2" ry="2"/>
                                                <circle cx="9" cy="9" r="2"/>
                                                <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>
                                            </svg>
                                            <span>NO IMAGE<br>FOUND</span>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center" style="letter-spacing: 0.3px; font-size: 11px;">
                                    <?= htmlspecialchars($r['product_code'] ?? '-') ?>
                                </td>
                                <td class="text-center">
                                    <div style="font-weight: bold; font-size: 11px; text-transform: uppercase;"><?= htmlspecialchars($r['name'] ?? '') ?></div>
                                    <?php if (!empty($r['variant_name'])): ?>
                                        <div style="font-size: 10px; color: #555; margin-top: 2px;">Size: <?= htmlspecialchars($r['variant_name']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <?php if ($withPrice): ?>
                                    <td class="text-right" style="text-align: right; font-size: 11px; font-weight: 600;">
                                        ₹<?= number_format((float)($r['price'] ?? 0), 0) ?>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?= $withPrice ? 5 : 4 ?>" class="text-center" style="padding: 12px;">No records found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <script>
                window.addEventListener('load', function() {
                    setTimeout(function() {
                        window.print();
                    }, 300);
                });
            </script>
        </body>
        </html>
        <?php
        exit;
    }

    // Special print layout for leave_request table
    if ($tbl === 'leave_request') {
        $lrConditions = [];
        $search = trim($_GET['search'] ?? '');
        if ($search !== '') {
            $searchEsc = db_escape($search);
            $lrConditions[] = "(
                u.name LIKE '%$searchEsc%'
                OR lt.name LIKE '%$searchEsc%'
                OR t.leave_category LIKE '%$searchEsc%'
                OR t.leave_details LIKE '%$searchEsc%'
                OR t.from_date LIKE '%$searchEsc%'
                OR t.to_date LIKE '%$searchEsc%'
            )";
        }
        $lrWhere = !empty($lrConditions) ? "WHERE " . implode(" AND ", $lrConditions) : "";

        $lrSql = "SELECT t.*, u.name AS sales_person_name, lt.name AS leave_type_name
                  FROM leave_request t
                  LEFT JOIN users u ON u.id = t.sales_person_id
                  LEFT JOIN leave_type lt ON lt.id = t.leave_type_id
                  $lrWhere
                  ORDER BY t.id DESC";
        $rows = db_rows($lrSql);

        $printedBy = strtoupper($_SESSION['username'] ?? 'ADMIN');
        $printDate = date('d-m-Y h:i A');
        $lrReportTitle = "LEAVE REQUEST REPORT " . $printDate . " PRINTED BY : " . htmlspecialchars($printedBy);

        $categoryMap = [
            '1' => 'Full Day',
            '2' => 'First Half',
            '3' => 'Second Half',
            'Full Day' => 'Full Day',
            'First Half' => 'First Half',
            'Second Half' => 'Second Half'
        ];
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?= $lrReportTitle ?></title>
            <style>
                @page {
                    size: landscape;
                    margin: 8mm;
                }
                * {
                    box-sizing: border-box;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }
                body {
                    font-family: Arial, Helvetica, sans-serif;
                    margin: 0;
                    padding: 10px;
                    color: #000;
                    background: #fff;
                }
                .print-table {
                    width: 100%;
                    border-collapse: collapse;
                    border: 2px solid #555;
                }
                .print-table th, 
                .print-table td {
                    border: 1px solid #777;
                    padding: 5px 8px;
                    font-size: 11px;
                    color: #000;
                    vertical-align: middle;
                }
                .title-header {
                    text-align: center;
                    font-weight: bold;
                    font-size: 13px;
                    padding: 7px 4px;
                    background-color: #f7eedb !important;
                    border-bottom: 2px solid #555 !important;
                    letter-spacing: 0.3px;
                }
                .col-header {
                    font-weight: bold;
                    font-size: 11px;
                    background-color: #f1ebd8 !important;
                    text-align: center;
                    color: #111;
                }
                .text-center {
                    text-align: center;
                }
                .text-left {
                    text-align: left;
                }
                .text-right {
                    text-align: right;
                }
                .no-print {
                    margin-bottom: 12px;
                    text-align: right;
                }
                .btn {
                    display: inline-block;
                    padding: 5px 14px;
                    font-size: 12px;
                    cursor: pointer;
                    border-radius: 3px;
                    text-decoration: none;
                    border: 1px solid #6c757d;
                    background: #6c757d;
                    color: #fff;
                }
                .btn-primary {
                    background: #0d6efd;
                    border-color: #0d6efd;
                }
                @media print {
                    .no-print {
                        display: none !important;
                    }
                    body {
                        padding: 0;
                    }
                }
            </style>
        </head>
        <body>
            <div class="no-print">
                <button class="btn btn-primary" onclick="window.print()">Print</button>
                <button class="btn" onclick="window.close()">Close</button>
            </div>

            <table class="print-table">
                <thead>
                    <tr>
                        <th colspan="12" class="title-header">
                            <?= $lrReportTitle ?>
                        </th>
                    </tr>
                    <tr>
                        <th class="col-header" style="width: 45px; text-align: right;">Sr No.</th>
                        <th class="col-header" style="text-align: left;">Sales Person</th>
                        <th class="col-header" style="text-align: left; width: 120px;">Leave Type</th>
                        <th class="col-header" style="text-align: left; width: 110px;">Leave Category</th>
                        <th class="col-header" style="text-align: right; width: 85px;">From Date</th>
                        <th class="col-header" style="text-align: right; width: 75px;">From Time</th>
                        <th class="col-header" style="text-align: right; width: 85px;">To Date</th>
                        <th class="col-header" style="text-align: right; width: 75px;">To Time</th>
                        <th class="col-header" style="text-align: left; width: 90px;">Latitude</th>
                        <th class="col-header" style="text-align: left; width: 90px;">Longitude</th>
                        <th class="col-header" style="text-align: left;">Leave Details</th>
                        <th class="col-header" style="text-align: center; width: 70px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php $sr = 1; foreach ($rows as $r): ?>
                            <?php
                                $fromDate = !empty($r['from_date']) ? date('d-m-Y', strtotime($r['from_date'])) : '-';
                                $fromTime = !empty($r['from_time']) ? date('h:i A', strtotime($r['from_time'])) : '-';
                                $toDate   = !empty($r['to_date']) ? date('d-m-Y', strtotime($r['to_date'])) : '-';
                                $toTime   = !empty($r['to_time']) ? date('h:i A', strtotime($r['to_time'])) : '-';
                                $catRaw   = (string)($r['leave_category'] ?? '');
                                $catLabel = $categoryMap[$catRaw] ?? ($catRaw !== '' ? $catRaw : '-');
                                $statusLabel = ((int)($r['status'] ?? 0) === 1) ? 'Active' : 'Inactive';
                            ?>
                            <tr>
                                <td class="text-right" style="text-align: right;"><?= $sr++ ?></td>
                                <td class="text-left" style="text-align: left; font-weight: 500;"><?= htmlspecialchars($r['sales_person_name'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['leave_type_name'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($catLabel) ?></td>
                                <td class="text-right" style="text-align: right;"><?= $fromDate ?></td>
                                <td class="text-right" style="text-align: right;"><?= $fromTime ?></td>
                                <td class="text-right" style="text-align: right;"><?= $toDate ?></td>
                                <td class="text-right" style="text-align: right;"><?= $toTime ?></td>
                                <td class="text-left" style="text-align: left; font-size: 10px;"><?= htmlspecialchars($r['latitude'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left; font-size: 10px;"><?= htmlspecialchars($r['longitude'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['leave_details'] ?? '-') ?></td>
                                <td class="text-center" style="text-align: center;"><?= $statusLabel ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="12" class="text-center" style="padding: 12px;">No records found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <script>
                window.addEventListener('load', function() {
                    setTimeout(function() {
                        window.print();
                    }, 300);
                });
            </script>
        </body>
        </html>
        <?php
        exit;
    }

    // Special print layout for expense_sub_category table
    if ($tbl === 'expense_sub_category') {
        $staffUserRows = db_rows("SELECT id, name FROM users WHERE user_type = 1 OR user_type = '1' OR user_type = 'Staff'");
        $staffUserMap = [];
        foreach ($staffUserRows as $su) {
            $staffUserMap[(string)$su['id']] = $su['name'];
        }
        $expenseTypeMap = getExpenseType();

        $escConditions = [];
        $search = trim($_GET['search'] ?? '');
        if ($search !== '') {
            $searchEsc = db_escape($search);
            $escConditions[] = "(
                ec.name LIKE '%$searchEsc%'
                OR t.name LIKE '%$searchEsc%'
                OR t.type LIKE '%$searchEsc%'
            )";
        }
        $escWhere = !empty($escConditions) ? "WHERE " . implode(" AND ", $escConditions) : "";

        $escSql = "SELECT t.*, ec.name AS expense_category_name
                   FROM expense_sub_category t
                   LEFT JOIN expense_category ec ON ec.id = t.expense_category_id
                   $escWhere
                   ORDER BY t.id DESC";
        $rows = db_rows($escSql);

        $printedBy = strtoupper($_SESSION['username'] ?? 'ADMIN');
        $printDate = date('d-m-Y h:i A');
        $reportTitle = "EXPENSE SUB CATEGORY REPORT " . $printDate . " PRINTED BY : " . htmlspecialchars($printedBy);
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?= $reportTitle ?></title>
            <style>
                @page { size: landscape; margin: 8mm; }
                * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                body { font-family: Arial, Helvetica, sans-serif; margin: 0; padding: 10px; color: #000; background: #fff; }
                .print-table { width: 100%; border-collapse: collapse; border: 2px solid #555; }
                .print-table th, .print-table td { border: 1px solid #777; padding: 5px 8px; font-size: 11px; color: #000; vertical-align: middle; }
                .title-header { text-align: center; font-weight: bold; font-size: 13px; padding: 7px 4px; background-color: #f7eedb !important; border-bottom: 2px solid #555 !important; letter-spacing: 0.3px; }
                .col-header { font-weight: bold; font-size: 11px; background-color: #f1ebd8 !important; text-align: center; color: #111; }
                .text-center { text-align: center; }
                .text-left { text-align: left; }
                .text-right { text-align: right; }
                .no-print { margin-bottom: 12px; text-align: right; }
                .btn { display: inline-block; padding: 5px 14px; font-size: 12px; cursor: pointer; border-radius: 3px; text-decoration: none; border: 1px solid #6c757d; background: #6c757d; color: #fff; }
                .btn-primary { background: #0d6efd; border-color: #0d6efd; }
                @media print { .no-print { display: none !important; } body { padding: 0; } }
            </style>
        </head>
        <body>
            <div class="no-print">
                <button class="btn btn-primary" onclick="window.print()">Print</button>
                <button class="btn" onclick="window.close()">Close</button>
            </div>

            <table class="print-table">
                <thead>
                    <tr>
                        <th colspan="8" class="title-header"><?= $reportTitle ?></th>
                    </tr>
                    <tr>
                        <th class="col-header" style="width: 45px; text-align: right;">Sr No.</th>
                        <th class="col-header" style="width: 160px; text-align: left;">Expense Category</th>
                        <th class="col-header" style="width: 170px; text-align: left;">Name</th>
                        <th class="col-header" style="text-align: left;">Sales Executive</th>
                        <th class="col-header" style="width: 90px; text-align: left;">Type</th>
                        <th class="col-header" style="width: 140px; text-align: left;">Amount Details</th>
                        <th class="col-header" style="width: 85px; text-align: center;">Image Required</th>
                        <th class="col-header" style="width: 70px; text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php $sr = 1; foreach ($rows as $r): ?>
                            <?php
                                $salesNames = [];
                                if (!empty($r['sales_executive_id'])) {
                                    $ids = array_filter(array_map('trim', explode(',', (string)$r['sales_executive_id'])));
                                    foreach ($ids as $uid) {
                                        if (isset($staffUserMap[$uid])) {
                                            $salesNames[] = $staffUserMap[$uid];
                                        }
                                    }
                                }
                                $salesDisplay = !empty($salesNames) ? implode(', ', $salesNames) : '-';

                                $typeVal = (string)($r['type'] ?? '');
                                $typeLabel = $expenseTypeMap[$typeVal] ?? $typeVal;

                                $amtStr = '-';
                                if ($typeVal === '1' || strtolower($typeVal) === 'general') {
                                    $minF = $r['min_amount'] !== null ? number_format((float)$r['min_amount'], 2) : '0.00';
                                    $maxF = $r['max_amount'] !== null ? number_format((float)$r['max_amount'], 2) : '0.00';
                                    $amtStr = "Min: ₹{$minF}<br>Max: ₹{$maxF}";
                                } elseif ($typeVal === '2' || strtolower($typeVal) === 'kilometer') {
                                    $perKmF = $r['per_km_rate'] !== null ? number_format((float)$r['per_km_rate'], 2) : '0.00';
                                    $amtStr = "Rate: ₹{$perKmF} / km";
                                } elseif ($typeVal === '3' || strtolower($typeVal) === 'food') {
                                    $fixF = $r['fix_amount'] !== null ? number_format((float)$r['fix_amount'], 2) : '0.00';
                                    $amtStr = "Fix: ₹{$fixF}";
                                }

                                $isImgReq = !empty($r['is_image_required']) ? 'Required' : 'Optional';
                                $statusLabel = ((int)($r['status'] ?? 0) === 1) ? 'Active' : 'Inactive';
                            ?>
                            <tr>
                                <td class="text-right" style="text-align: right;"><?= $sr++ ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['expense_category_name'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left; font-weight: 500;"><?= htmlspecialchars($r['name'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left; font-size: 10px;"><?= htmlspecialchars($salesDisplay) ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($typeLabel) ?></td>
                                <td class="text-left" style="text-align: left; font-size: 10px;"><?= $amtStr ?></td>
                                <td class="text-center" style="text-align: center;"><?= $isImgReq ?></td>
                                <td class="text-center" style="text-align: center;"><?= $statusLabel ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center" style="padding: 12px;">No records found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <script>
                window.addEventListener('load', function() {
                    setTimeout(function() {
                        window.print();
                    }, 300);
                });
            </script>
        </body>
        </html>
        <?php
        exit;
    }

    // Special print layout for manage_expense table
    if ($tbl === 'manage_expense') {
        $meConditions = [];
        $search = trim($_GET['search'] ?? '');
        if ($search !== '') {
            $searchEsc = db_escape($search);
            $meConditions[] = "(
                u.name LIKE '%$searchEsc%'
                OR t.expense_type LIKE '%$searchEsc%'
                OR t.advance_type LIKE '%$searchEsc%'
                OR ec.name LIKE '%$searchEsc%'
                OR esc.name LIKE '%$searchEsc%'
                OR t.amount LIKE '%$searchEsc%'
                OR t.remark LIKE '%$searchEsc%'
            )";
        }
        $meWhere = !empty($meConditions) ? "WHERE " . implode(" AND ", $meConditions) : "";

        $meSql = "SELECT t.*, u.name AS sales_person_name, ec.name AS expense_category_name, esc.name AS expense_sub_category_name
                  FROM manage_expense t
                  LEFT JOIN users u ON u.id = t.sales_person_id
                  LEFT JOIN expense_category ec ON ec.id = t.expense_category_id
                  LEFT JOIN expense_sub_category esc ON esc.id = t.expense_sub_category_id
                  $meWhere
                  ORDER BY t.id DESC";
        $rows = db_rows($meSql);

        $printedBy = strtoupper($_SESSION['username'] ?? 'ADMIN');
        $printDate = date('d-m-Y h:i A');
        $reportTitle = "MANAGE EXPENSE REPORT " . $printDate . " PRINTED BY : " . htmlspecialchars($printedBy);
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?= $reportTitle ?></title>
            <style>
                @page { size: landscape; margin: 8mm; }
                * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                body { font-family: Arial, Helvetica, sans-serif; margin: 0; padding: 10px; color: #000; background: #fff; }
                .print-table { width: 100%; border-collapse: collapse; border: 2px solid #555; }
                .print-table th, .print-table td { border: 1px solid #777; padding: 5px 8px; font-size: 11px; color: #000; vertical-align: middle; }
                .title-header { text-align: center; font-weight: bold; font-size: 13px; padding: 7px 4px; background-color: #f7eedb !important; border-bottom: 2px solid #555 !important; letter-spacing: 0.3px; }
                .col-header { font-weight: bold; font-size: 11px; background-color: #f1ebd8 !important; text-align: center; color: #111; }
                .text-center { text-align: center; }
                .text-left { text-align: left; }
                .text-right { text-align: right; }
                .no-print { margin-bottom: 12px; text-align: right; }
                .btn { display: inline-block; padding: 5px 14px; font-size: 12px; cursor: pointer; border-radius: 3px; text-decoration: none; border: 1px solid #6c757d; background: #6c757d; color: #fff; }
                .btn-primary { background: #0d6efd; border-color: #0d6efd; }
                .photo-thumb { width: 32px; height: 32px; object-fit: cover; border-radius: 3px; border: 1px solid #ccc; }
                @media print { .no-print { display: none !important; } body { padding: 0; } }
            </style>
        </head>
        <body>
            <div class="no-print">
                <button class="btn btn-primary" onclick="window.print()">Print</button>
                <button class="btn" onclick="window.close()">Close</button>
            </div>

            <table class="print-table">
                <thead>
                    <tr>
                        <th colspan="9" class="title-header"><?= $reportTitle ?></th>
                    </tr>
                    <tr>
                        <th class="col-header" style="width: 45px; text-align: right;">Sr No.</th>
                        <th class="col-header" style="width: 140px; text-align: left;">Sales Person</th>
                        <th class="col-header" style="width: 110px; text-align: left;">Expense Type</th>
                        <th class="col-header" style="width: 130px; text-align: left;">Category</th>
                        <th class="col-header" style="width: 140px; text-align: left;">Sub Category</th>
                        <th class="col-header text-right" style="width: 95px; text-align: right;">Amount</th>
                        <th class="col-header" style="width: 60px; text-align: center;">Photo</th>
                        <th class="col-header" style="text-align: left;">Remark</th>
                        <th class="col-header" style="width: 65px; text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php $sr = 1; foreach ($rows as $r): ?>
                            <?php
                                $expType = $r['expense_type'] ?? 'Regular';
                                if ($expType === 'Advance' && !empty($r['advance_type'])) {
                                    $advMap = function_exists('getAdvanceExpenseTypes') ? getAdvanceExpenseTypes() : [];
                                    $advLabel = $advMap[$r['advance_type']] ?? $r['advance_type'];
                                    $expType .= ' (' . $advLabel . ')';
                                }
                                $statusLabel = ((int)($r['status'] ?? 0) === 1) ? 'Active' : 'Inactive';
                            ?>
                            <tr>
                                <td class="text-right" style="text-align: right;"><?= $sr++ ?></td>
                                <td class="text-left" style="text-align: left; font-weight: 500;"><?= htmlspecialchars($r['sales_person_name'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($expType) ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['expense_category_name'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['expense_sub_category_name'] ?? '-') ?></td>
                                <td class="text-right" style="text-align: right; font-weight: 500;">₹<?= number_format((float)($r['amount'] ?? 0), 2) ?></td>
                                <td class="text-center" style="text-align: center;">
                                    <?php 
                                        $resolved = resolve_upload_image('expense', $r['image'] ?? '');
                                        if ($resolved): 
                                    ?>
                                        <img src="<?= $resolved['url'] ?>" alt="Photo" class="photo-thumb">
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['remark'] ?? '-') ?></td>
                                <td class="text-center" style="text-align: center;"><?= $statusLabel ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center" style="padding: 12px;">No records found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <script>
                window.addEventListener('load', function() {
                    setTimeout(function() {
                        window.print();
                    }, 300);
                });
            </script>
        </body>
        </html>
        <?php
        exit;
    }

    // Special print layout for document_list table
    if ($tbl === 'document_list') {
        $custTypeRows = db_rows("SELECT id, name FROM customer_type");
        $custTypeMap = [];
        foreach ($custTypeRows as $ct) {
            $custTypeMap[(string)$ct['id']] = $ct['name'];
        }

        $salesTypeRows = db_rows("SELECT id, name FROM designation");
        $salesTypeMap = [];
        foreach ($salesTypeRows as $des) {
            $salesTypeMap[(string)$des['id']] = $des['name'];
        }

        $docConditions = [];
        $search = trim($_GET['search'] ?? '');
        if ($search !== '') {
            $searchEsc = db_escape($search);
            $docConditions[] = "(
                s.name LIKE '%$searchEsc%'
                OR dt.name LIKE '%$searchEsc%'
                OR t.document_name LIKE '%$searchEsc%'
            )";
        }
        $docWhere = !empty($docConditions) ? "WHERE " . implode(" AND ", $docConditions) : "";

        $docSql = "SELECT t.*, s.name AS state_name, dt.name AS document_type_name
                   FROM document_list t
                   LEFT JOIN state s ON s.id = t.state_id
                   LEFT JOIN document_type dt ON dt.id = t.document_type_id
                   $docWhere
                   ORDER BY t.id DESC";
        $rows = db_rows($docSql);

        $printedBy = strtoupper($_SESSION['username'] ?? 'ADMIN');
        $printDate = date('d-m-Y h:i A');
        $reportTitle = "DOCUMENT LIST REPORT " . $printDate . " PRINTED BY : " . htmlspecialchars($printedBy);
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?= $reportTitle ?></title>
            <style>
                @page { size: landscape; margin: 8mm; }
                * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                body { font-family: Arial, Helvetica, sans-serif; margin: 0; padding: 10px; color: #000; background: #fff; }
                .print-table { width: 100%; border-collapse: collapse; border: 2px solid #555; }
                .print-table th, .print-table td { border: 1px solid #777; padding: 5px 8px; font-size: 11px; color: #000; vertical-align: middle; }
                .title-header { text-align: center; font-weight: bold; font-size: 13px; padding: 7px 4px; background-color: #f7eedb !important; border-bottom: 2px solid #555 !important; letter-spacing: 0.3px; }
                .col-header { font-weight: bold; font-size: 11px; background-color: #f1ebd8 !important; text-align: center; color: #111; }
                .text-center { text-align: center; }
                .text-left { text-align: left; }
                .text-right { text-align: right; }
                .no-print { margin-bottom: 12px; text-align: right; }
                .btn { display: inline-block; padding: 5px 14px; font-size: 12px; cursor: pointer; border-radius: 3px; text-decoration: none; border: 1px solid #6c757d; background: #6c757d; color: #fff; }
                .btn-primary { background: #0d6efd; border-color: #0d6efd; }
                .doc-thumb { width: 32px; height: 32px; object-fit: cover; border-radius: 3px; border: 1px solid #ccc; }
                @media print { .no-print { display: none !important; } body { padding: 0; } }
            </style>
        </head>
        <body>
            <div class="no-print">
                <button class="btn btn-primary" onclick="window.print()">Print</button>
                <button class="btn" onclick="window.close()">Close</button>
            </div>

            <table class="print-table">
                <thead>
                    <tr>
                        <th colspan="8" class="title-header"><?= $reportTitle ?></th>
                    </tr>
                    <tr>
                        <th class="col-header" style="width: 45px; text-align: right;">Sr No.</th>
                        <th class="col-header" style="width: 140px; text-align: left;">State</th>
                        <th class="col-header" style="width: 150px; text-align: left;">Document Type</th>
                        <th class="col-header" style="width: 180px; text-align: left;">Customer Type</th>
                        <th class="col-header" style="width: 180px; text-align: left;">Sales Type</th>
                        <th class="col-header" style="text-align: left;">Document Name</th>
                        <th class="col-header" style="width: 75px; text-align: center;">Doc / Image</th>
                        <th class="col-header" style="width: 65px; text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php $sr = 1; foreach ($rows as $r): ?>
                            <?php
                                $custNames = [];
                                if (!empty($r['customer_type_id'])) {
                                    $cIds = explode(',', (string)$r['customer_type_id']);
                                    foreach ($cIds as $cid) {
                                        $cid = trim($cid);
                                        if (isset($custTypeMap[$cid])) {
                                            $custNames[] = $custTypeMap[$cid];
                                        }
                                    }
                                }
                                $custDisplay = !empty($custNames) ? implode(', ', $custNames) : '-';

                                $salesNames = [];
                                if (!empty($r['sales_type_id'])) {
                                    $sIds = explode(',', (string)$r['sales_type_id']);
                                    foreach ($sIds as $sid) {
                                        $sid = trim($sid);
                                        if (isset($salesTypeMap[$sid])) {
                                            $salesNames[] = $salesTypeMap[$sid];
                                        }
                                    }
                                }
                                $salesDisplay = !empty($salesNames) ? implode(', ', $salesNames) : '-';

                                $statusLabel = ((int)($r['status'] ?? 0) === 1) ? 'Active' : 'Inactive';
                            ?>
                            <tr>
                                <td class="text-right" style="text-align: right;"><?= $sr++ ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['state_name'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left;"><?= htmlspecialchars($r['document_type_name'] ?? '-') ?></td>
                                <td class="text-left" style="text-align: left; font-size: 10px;"><?= htmlspecialchars($custDisplay) ?></td>
                                <td class="text-left" style="text-align: left; font-size: 10px;"><?= htmlspecialchars($salesDisplay) ?></td>
                                <td class="text-left" style="text-align: left; font-weight: 500;"><?= htmlspecialchars($r['document_name'] ?? '-') ?></td>
                                <td class="text-center" style="text-align: center;">
                                    <?php 
                                        $resolved = resolve_upload_image('document_list', $r['image'] ?? '');
                                        if ($resolved): 
                                            $isPdf = pathinfo($r['image'], PATHINFO_EXTENSION) === 'pdf';
                                    ?>
                                        <?php if ($isPdf): ?>
                                            <a href="<?= $resolved['url'] ?>" target="_blank" style="font-size: 10px;">PDF</a>
                                        <?php else: ?>
                                            <img src="<?= $resolved['url'] ?>" alt="Doc" class="doc-thumb">
                                        <?php endif; ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td class="text-center" style="text-align: center;"><?= $statusLabel ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center" style="padding: 12px;">No records found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <script>
                window.addEventListener('load', function() {
                    setTimeout(function() {
                        window.print();
                    }, 300);
                });
            </script>
        </body>
        </html>
        <?php
        exit;
    }

    $sql = "SELECT t.* $selectSql FROM `$tbl` t $joinsSql $where ORDER BY t.id DESC";
    $rows = db_rows($sql);

    $printedBy = strtoupper($_SESSION['username'] ?? 'ADMIN');
    $printDate = date('d-m-Y h:i A');
    $masterTitle = strtoupper($pageNm) . " REPORT " . $printDate . " PRINTED BY : " . htmlspecialchars($printedBy);
    $totalCols = 1 + count($parsedFields);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= $masterTitle ?></title>
        <style>
            @page {
                size: landscape;
                margin: 8mm;
            }
            * {
                box-sizing: border-box;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            body {
                font-family: Arial, Helvetica, sans-serif;
                margin: 0;
                padding: 10px;
                color: #000;
                background: #fff;
            }
            .print-table {
                width: 100%;
                border-collapse: collapse;
                border: 2px solid #555;
            }
            .print-table th, 
            .print-table td {
                border: 1px solid #777;
                padding: 5px 8px;
                font-size: 11px;
                color: #000;
                vertical-align: middle;
            }
            .title-header {
                text-align: center;
                font-weight: bold;
                font-size: 13px;
                padding: 7px 4px;
                background-color: #f7eedb !important;
                border-bottom: 2px solid #555 !important;
                letter-spacing: 0.3px;
            }
            .col-header {
                font-weight: bold;
                font-size: 11px;
                background-color: #f1ebd8 !important;
                text-align: center;
                color: #111;
            }
            .text-center {
                text-align: center;
            }
            .text-left {
                text-align: left;
            }
            .no-print {
                margin-bottom: 12px;
                text-align: right;
            }
            .btn {
                display: inline-block;
                padding: 5px 14px;
                font-size: 12px;
                cursor: pointer;
                border-radius: 3px;
                text-decoration: none;
                border: 1px solid #6c757d;
                background: #6c757d;
                color: #fff;
            }
            .btn-primary {
                background: #0d6efd;
                border-color: #0d6efd;
            }
            @media print {
                .no-print {
                    display: none !important;
                }
                body {
                    padding: 0;
                }
            }
        </style>
    </head>
    <body>
        <div class="no-print">
            <button class="btn btn-primary" onclick="window.print()">Print</button>
            <button class="btn" onclick="window.close()">Close</button>
        </div>

        <table class="print-table">
            <thead>
                <tr>
                    <th colspan="<?= $totalCols ?>" class="title-header">
                        <?= $masterTitle ?>
                    </th>
                </tr>
                <tr>
                    <th class="col-header text-right" style="width: 55px; text-align: right;">Sr No.</th>
                    <?php foreach ($parsedFields as $colKey => $info): ?>
                        <?php 
                            $sampleAlign = ($info['type'] === 'image' || $colKey === 'status') ? 'center' : get_cell_alignment($colKey, '');
                        ?>
                        <th class="col-header text-<?= $sampleAlign ?>" style="text-align: <?= $sampleAlign ?>; <?= ($info['type'] === 'image') ? 'width: 60px;' : '' ?>"><?= htmlspecialchars($info['label']) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($rows)): ?>
                    <?php $sr = 1; foreach ($rows as $r): ?>
                        <tr>
                            <td class="text-right" style="text-align: right;"><?= $sr++ ?></td>
                            <?php foreach ($parsedFields as $colKey => $info): ?>
                                <?php
                                    $cellVal = $r[$colKey] ?? '';
                                    if ($colKey === 'type' && $tbl == 'product') {
                                        $cellVal = $proTypes[$cellVal] ?? $cellVal;
                                    } else if ($colKey === 'status') {
                                        $cellVal = ($cellVal == 1) ? 'Active' : 'Inactive';
                                    }
                                    $align = ($info['type'] === 'image' || $colKey === 'status') ? 'center' : get_cell_alignment($colKey, $cellVal);
                                ?>
                                <?php if ($info['type'] === 'image'): ?>
                                    <td class="text-center" style="text-align: center;">
                                        <?php 
                                            $resolved = resolve_upload_image($tbl, $cellVal);
                                            if ($resolved): 
                                        ?>
                                            <img src="<?= $resolved['url'] ?>" alt="Img" style="width: 30px; height: 30px; object-fit: cover; border-radius: 3px; border: 1px solid #ccc;">
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                <?php elseif ($colKey === 'status'): ?>
                                    <td class="text-center" style="text-align: center;"><?= htmlspecialchars($cellVal) ?></td>
                                <?php else: ?>
                                    <td class="text-<?= $align ?>" style="text-align: <?= $align ?>;"><?= htmlspecialchars($cellVal) ?></td>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="<?= $totalCols ?>" class="text-center" style="padding: 12px;">No records found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <script>
            window.addEventListener('load', function() {
                setTimeout(function() {
                    window.print();
                }, 300);
            });
        </script>
    </body>
    </html>
    <?php
    exit;
}


