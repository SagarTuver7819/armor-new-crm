<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$response = ['status' => false, 'message' => 'Invalid action'];

// 1. Get Customers filtered by Customer Type
if ($action === 'get_customers_by_type') {
    $customer_type_id = isset($_GET['customer_type_id']) ? (int)$_GET['customer_type_id'] : 0;

    $where = "status = 1";
    if ($customer_type_id > 0) {
        $where .= " AND COALESCE(customer_type_id, 0) IN (0, $customer_type_id)";
    }

    $customers = db_rows("SELECT id, firm_name, person_name, mobile_no FROM customer WHERE $where ORDER BY firm_name ASC");
    $data = [];
    foreach ($customers as $c) {
        $displayName = !empty($c['firm_name']) ? $c['firm_name'] : $c['person_name'];
        if (!empty($c['person_name']) && $c['firm_name'] !== $c['person_name']) {
            $displayName .= ' (' . $c['person_name'] . ')';
        }
        $data[] = [
            'id' => $c['id'],
            'name' => $displayName
        ];
    }

    echo json_encode(['status' => true, 'data' => $data]);
    exit;
}

// 2. Get Single Customer Full Details & Quotation Counts
if ($action === 'get_customer_details') {
    $customer_id = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;

    if ($customer_id <= 0) {
        echo json_encode(['status' => false, 'message' => 'Invalid customer ID']);
        exit;
    }

    $sql = "SELECT c.*, s.name as state_name, u.name as sales_officer_name 
            FROM customer c 
            LEFT JOIN state s ON s.id = c.state_id 
            LEFT JOIN users u ON u.id = c.sales_officer_id 
            WHERE c.id = $customer_id LIMIT 1";
    $customer = db_row($sql);

    if (!$customer) {
        echo json_encode(['status' => false, 'message' => 'Customer not found']);
        exit;
    }

    // Parse Shipping Addresses
    $shippingAddresses = [];
    if (!empty($customer['shipping_address'])) {
        $decoded = json_decode($customer['shipping_address'], true);
        if (is_array($decoded)) {
            $shippingAddresses = array_filter(array_map('trim', $decoded));
        } else {
            $shippingAddresses = [trim($customer['shipping_address'])];
        }
    }
    if (empty($shippingAddresses) && !empty($customer['address'])) {
        $shippingAddresses = [trim($customer['address'])];
    }

    // Quotation Counts for this customer
    $totalCountRow = db_row("SELECT COUNT(*) as cnt FROM quotation WHERE customer_id = $customer_id AND status IN (1, 2)");
    $totalCount = (int)($totalCountRow['cnt'] ?? 0);

    $currentMonth = date('Y-m');
    $monthlyCountRow = db_row("SELECT COUNT(*) as cnt FROM quotation WHERE customer_id = $customer_id AND status IN (1, 2) AND DATE_FORMAT(quotation_date, '%Y-%m') = '$currentMonth'");
    $monthlyCount = (int)($monthlyCountRow['cnt'] ?? 0);

    $data = [
        'id'                    => (int)$customer['id'],
        'customer_type_id'      => (int)$customer['customer_type_id'],
        'firm_name'             => $customer['firm_name'] ?? '',
        'person_name'           => $customer['person_name'] ?? '',
        'phone'                 => $customer['mobile_no'] ?? '',
        'address'               => $customer['address'] ?? '',
        'state'                 => $customer['state_name'] ?? '',
        'gstin'                 => $customer['gst_no'] ?? '',
        'billing_address'       => $customer['billing_address'] ?? $customer['address'] ?? '',
        'shipping_addresses'    => array_values($shippingAddresses),
        'default_shipping'      => !empty($shippingAddresses) ? $shippingAddresses[0] : ($customer['address'] ?? ''),
        'sales_officer_id'      => (int)$customer['sales_officer_id'],
        'transport_by_id'       => (int)$customer['transport_by_id'],
        'transporter_detail_id' => (int)$customer['transporter_detail_id'],
        'cash_discount'         => (float)($customer['cash_discount'] ?? 0),
        'additional_discount'   => (float)($customer['additional_discount'] ?? 0),
        'total_quotations'      => $totalCount,
        'monthly_quotations'    => $monthlyCount
    ];

    echo json_encode(['status' => true, 'data' => $data]);
    exit;
}

// 3. Generate Next Quotation Number
if ($action === 'get_next_quotation_no') {
    $quotationNo = generate_quotation_no();
    echo json_encode(['status' => true, 'quotation_no' => $quotationNo, 'quotation_date' => date('d-m-Y')]);
    exit;
}

// 4. Get Transporter Details by Transport By
if ($action === 'get_transporter_details') {
    $transport_by_id = isset($_GET['transport_by_id']) ? (int)$_GET['transport_by_id'] : 0;
    $details = [];
    if ($transport_by_id > 0) {
        $details = db_rows("SELECT id, name FROM transporter_detail WHERE transport_by_id = $transport_by_id AND status = 1 ORDER BY name ASC");
    }
    echo json_encode(['status' => true, 'data' => $details ?: []]);
    exit;
}

// 5. Get Terms & Condition Text by ID
if ($action === 'get_terms_detail') {
    $terms_id = isset($_GET['terms_id']) ? (int)$_GET['terms_id'] : 0;
    $detail = '';
    if ($terms_id > 0) {
        $row = db_row("SELECT terms_condition FROM terms_condition WHERE id = $terms_id LIMIT 1");
        $detail = $row['terms_condition'] ?? '';
    }
    echo json_encode(['status' => true, 'detail' => $detail]);
    exit;
}

// 6. Get Products by Category with Variants, Product Code, Price, and Units
if ($action === 'get_products_by_category') {
    $category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

    $where = "p.status = 1";
    if ($category_id > 0) {
        $where .= " AND p.category_id = $category_id";
    }

    $sql = "SELECT p.id as product_id, p.name as product_name, p.hsn_code, p.tax_id, p.customer_unit_id, p.sales_unit_id,
                   t.value as tax_value,
                   u1.name as customer_unit_name, u2.name as sales_unit_name,
                   pv.id as pv_id, pv.variant_id, pv.product_code, pv.price, pv.inner_qty,
                   v.name as variant_name
            FROM product p
            LEFT JOIN tax t ON t.id = p.tax_id
            LEFT JOIN unit u1 ON u1.id = p.customer_unit_id
            LEFT JOIN unit u2 ON u2.id = p.sales_unit_id
            LEFT JOIN product_variant pv ON pv.product_id = p.id AND pv.status = 1
            LEFT JOIN variant v ON v.id = pv.variant_id
            WHERE $where
            ORDER BY p.name ASC, v.name ASC";

    $rows = db_rows($sql);
    $products = [];

    foreach ($rows as $r) {
        $prodName = $r['product_name'];
        $varName = trim($r['variant_name'] ?? '');
        $prodCode = trim($r['product_code'] ?? '');

        $displayName = $prodName;
        if ($varName !== '') {
            $displayName .= ' - ' . $varName;
        }
        if ($prodCode !== '') {
            $displayName .= ' (' . $prodCode . ')';
        }
        $taxVal = (float)($r['tax_value'] ?? 0);
        if ($taxVal > 0) {
            $displayName .= ' [' . (rtrim(rtrim(number_format($taxVal, 2), '0'), '.')) . '% GST]';
        } else {
            $displayName .= ' [0% GST]';
        }

        // Allowed order units for this product (customer unit and sales unit)
        $allowedUnits = [];
        if (!empty($r['customer_unit_id']) && !empty($r['customer_unit_name'])) {
            $allowedUnits[] = [
                'id' => (int)$r['customer_unit_id'],
                'name' => $r['customer_unit_name']
            ];
        }
        if (!empty($r['sales_unit_id']) && !empty($r['sales_unit_name']) && (int)$r['sales_unit_id'] !== (int)$r['customer_unit_id']) {
            $allowedUnits[] = [
                'id' => (int)$r['sales_unit_id'],
                'name' => $r['sales_unit_name']
            ];
        }

        $key = $r['product_id'] . '_' . ($r['variant_id'] ?: 0) . '_' . ($r['pv_id'] ?: 0);
        $products[] = [
            'key'                => $key,
            'product_id'         => (int)$r['product_id'],
            'variant_id'         => (int)($r['variant_id'] ?? 0),
            'pv_id'              => (int)($r['pv_id'] ?? 0),
            'product_name'       => $prodName,
            'variant_name'       => $varName,
            'product_code'       => $prodCode,
            'display_name'       => $displayName,
            'hsn_code'           => $r['hsn_code'] ?? '',
            'price'              => (float)($r['price'] ?? 0),
            'inner_qty'          => (float)($r['inner_qty'] ?? 0),
            'tax_percentage'     => (float)($r['tax_value'] ?? 0),
            'allowed_units'      => $allowedUnits
        ];
    }

    echo json_encode(['status' => true, 'data' => $products]);
    exit;
}

// 5. Get Quotation Follow-ups
if ($action === 'get_quotation_followups') {
    $quotation_id = isset($_GET['quotation_id']) ? (int)decrypt_id($_GET['quotation_id']) : 0;
    if ($quotation_id <= 0 && isset($_GET['raw_quotation_id'])) {
        $quotation_id = (int)$_GET['raw_quotation_id'];
    }

    if ($quotation_id <= 0) {
        echo json_encode(['status' => false, 'message' => 'Invalid quotation ID', 'data' => []]);
        exit;
    }

    // Fetch quotation meta for header
    $qMeta = db_row("SELECT q.quotation_no, 
                            COALESCE(c.firm_name, c.person_name, '-') AS customer_name,
                            COALESCE(u.name, '-') AS sales_person_name
                     FROM quotation q
                     LEFT JOIN customer c ON c.id = q.customer_id
                     LEFT JOIN users u ON u.id = q.sales_executive_id
                     WHERE q.id = " . $quotation_id . " LIMIT 1");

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
            WHERE f.quotation_id = " . $quotation_id . "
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
        'quotation_meta' => [
            'quotation_no' => $qMeta['quotation_no'] ?? '-',
            'customer_name' => $qMeta['customer_name'] ?? '-',
            'sales_person_name' => $qMeta['sales_person_name'] ?? '-'
        ]
    ]);
    exit;
}

// 6. Save Quotation Follow-up (Insert or Update)
if ($action === 'save_quotation_followup') {
    requirePermissionJson('quotation', 'adds');
    $rawQId = $_POST['quotation_id'] ?? '';
    $quotation_id = (int)decrypt_id($rawQId);
    if ($quotation_id <= 0 && is_numeric($rawQId)) {
        $quotation_id = (int)$rawQId;
    }

    if ($quotation_id <= 0) {
        echo json_encode(['status' => false, 'message' => 'Please select a valid quotation.']);
        exit;
    }

    $quotation = db_row("SELECT id, customer_id, sales_executive_id, quotation_no FROM quotation WHERE id = " . $quotation_id . " LIMIT 1");
    if (!$quotation) {
        echo json_encode(['status' => false, 'message' => 'Quotation not found.']);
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
    $custId = (int)($quotation['customer_id'] ?? 0);
    $salesPersonId = (int)($quotation['sales_executive_id'] ?? 0);

    $followup_date_sql = !empty($followup_date) ? "'" . db_escape($followup_date) . "'" : "NULL";
    $desc_sql = "'" . db_escape($description) . "'";

    if ($followup_id > 0) {
        // Edit existing follow-up
        $updateSql = "UPDATE followup SET 
                        description = $desc_sql,
                        followup_through_id = $followup_through_id,
                        followup_date = $followup_date_sql,
                        followup_status_id = $followup_status_id,
                        updated_by = $userId,
                        updated_at = NOW()
                      WHERE id = $followup_id AND quotation_id = $quotation_id";
        $saved = db_query($updateSql);
        $successMsg = 'Follow-up updated successfully.';
    } else {
        // Add new follow-up
        $followup_type_sql = "'quotation'";
        $entry_type_sql = "'adminpanel'";

        $insertSql = "INSERT INTO followup (
                        quotation_id, customer_id, sales_person_id, description, 
                        followup_through_id, followup_date, followup_status_id, 
                        followup_type, entry_type, status, created_by, updated_by
                      ) VALUES (
                        $quotation_id, $custId, $salesPersonId, $desc_sql,
                        $followup_through_id, $followup_date_sql, $followup_status_id,
                        $followup_type_sql, $entry_type_sql, 1, $userId, $userId
                      )";
        $saved = db_query($insertSql);
        $successMsg = 'Follow-up saved successfully.';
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

// 6.1 Save Follow-up Response & Action
if ($action === 'save_followup_response') {
    requirePermissionJson('quotation', 'updates');
    $followup_id = !empty($_POST['followup_id']) ? (int)$_POST['followup_id'] : 0;
    $response_desc = !empty($_POST['response_description']) ? trim($_POST['response_description']) : '';
    $followup_action = !empty($_POST['followup_action']) ? trim($_POST['followup_action']) : 'end_followup';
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

// 7. Delete Quotation Follow-up
if ($action === 'delete_quotation_followup') {
    requirePermissionJson('quotation', 'deletes');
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

// 8. Save Quotation Lost Reason (Mark Status = 3)
if ($action === 'save_quotation_lost') {
    requirePermissionJson('quotation', 'updates');
    $rawQId = $_POST['quotation_id'] ?? '';
    $quotation_id = (int)decrypt_id($rawQId);
    if ($quotation_id <= 0 && is_numeric($rawQId)) {
        $quotation_id = (int)$rawQId;
    }

    $lost_reason = !empty($_POST['lost_reason']) ? trim($_POST['lost_reason']) : '';

    if ($quotation_id <= 0) {
        echo json_encode(['status' => false, 'message' => 'Invalid quotation ID.']);
        exit;
    }

    if (empty($lost_reason)) {
        echo json_encode(['status' => false, 'message' => 'Please enter reason for lost.']);
        exit;
    }

    $quotation = db_row("SELECT id, status FROM quotation WHERE id = $quotation_id LIMIT 1");
    if (!$quotation) {
        echo json_encode(['status' => false, 'message' => 'Quotation not found.']);
        exit;
    }

    $userId = $_SESSION['user_id'] ?? 1;
    $reasonEsc = db_escape($lost_reason);

    $sql = "UPDATE quotation SET 
                status = 3, 
                lost_reason = '$reasonEsc', 
                updated_by = $userId, 
                updated_at = NOW() 
            WHERE id = $quotation_id";

    if (db_query($sql)) {
        echo json_encode(['status' => true, 'message' => 'Quotation marked as Lost successfully.']);
    } else {
        echo json_encode(['status' => false, 'message' => 'Failed to update quotation: ' . mysqli_error($conn)]);
    }
    exit;
}

// Default response if no match
echo json_encode($response);
exit;
