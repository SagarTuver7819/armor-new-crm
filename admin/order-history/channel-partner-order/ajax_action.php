<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

header('Content-Type: application/json');

$action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : '';

// 1. Filter Channel Partner Customers (must have is_channel_partner = 1)
if ($action === 'get_customers_by_type') {
    $typeId = isset($_GET['customer_type_id']) ? (int)$_GET['customer_type_id'] : 0;
    
    $where = "status = 1 AND is_channel_partner = 1";
    if ($typeId > 0) {
        $where .= " AND customer_type_id = $typeId";
    }
    
    $customers = db_rows("SELECT id, firm_name, person_name, customer_type_id FROM customer WHERE $where ORDER BY firm_name ASC");
    
    $list = [];
    foreach ($customers as $c) {
        $disp = !empty($c['firm_name']) ? $c['firm_name'] : $c['person_name'];
        if (!empty($c['person_name']) && $c['firm_name'] !== $c['person_name']) {
            $disp .= ' (' . $c['person_name'] . ')';
        }
        $list[] = [
            'id' => $c['id'],
            'name' => $disp,
            'customer_type_id' => $c['customer_type_id']
        ];
    }
    
    echo json_encode(['status' => true, 'data' => $list]);
    exit;
}

// 2. Get Single Channel Partner Full Details (Billing, Shipping, Phone, GST, State, Addresses)
if ($action === 'get_customer_detail') {
    $customerId = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;
    if ($customerId <= 0) {
        echo json_encode(['status' => false, 'message' => 'Invalid customer ID']);
        exit;
    }
    
    $c = db_row("SELECT c.*, s.name as state_name FROM customer c LEFT JOIN state s ON s.id = c.state_id WHERE c.id = $customerId AND c.is_channel_partner = 1 LIMIT 1");
    if (!$c) {
        // Fallback without strict check in case already saved
        $c = db_row("SELECT c.*, s.name as state_name FROM customer c LEFT JOIN state s ON s.id = c.state_id WHERE c.id = $customerId LIMIT 1");
        if (!$c) {
            echo json_encode(['status' => false, 'message' => 'Channel Partner not found']);
            exit;
        }
    }
    
    // Parse Shipping Addresses properly if JSON encoded
    $shippingAddresses = [];
    if (!empty($c['shipping_address'])) {
        $decoded = json_decode($c['shipping_address'], true);
        if (is_array($decoded)) {
            $shippingAddresses = array_filter(array_map('trim', $decoded));
        } else {
            $shippingAddresses = [trim($c['shipping_address'])];
        }
    }
    
    $data = [
        'id'                    => (int)$c['id'],
        'firm_name'             => $c['firm_name'],
        'person_name'           => $c['person_name'],
        'phone'                 => $c['mobile_no'],
        'state'                 => $c['state_name'] ?? '',
        'gstin'                 => $c['gst_no'],
        'address'               => $c['address'],
        'billing_address'       => $c['billing_address'] ?: $c['address'],
        'shipping_address'      => (!empty($shippingAddresses) ? reset($shippingAddresses) : ($c['billing_address'] ?: $c['address'])),
        'shipping_addresses'    => array_values($shippingAddresses),
        'cash_discount'         => (float)($c['cash_discount'] ?? 0),
        'additional_discount'   => (float)($c['additional_discount'] ?? 0),
        'booking_place'         => $c['booking_place'] ?? '',
        'booking_pincode'       => $c['pincode'] ?? '',
        'transport_by_id'       => (int)($c['transport_by_id'] ?? 0),
        'transporter_detail_id' => (int)($c['transporter_detail_id'] ?? 0)
    ];
    
    echo json_encode(['status' => true, 'data' => $data]);
    exit;
}

// 3. Generate Next Order Number (PI Prefix e.g. PI/0001)
if ($action === 'get_next_order_no') {
    $orderNo = generate_order_no();
    echo json_encode(['status' => true, 'order_no' => $orderNo, 'order_date' => date('d-m-Y')]);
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

// 7. Get Order Attachments
if ($action === 'get_attachments') {
    $rawOrderId = $_REQUEST['order_id'] ?? '';
    $orderId = decrypt_id($rawOrderId);
    if ($orderId <= 0) {
        $orderId = (int)$rawOrderId;
    }

    if ($orderId <= 0) {
        echo json_encode(['status' => false, 'message' => 'Invalid Order ID']);
        exit;
    }

    $rows = db_rows("SELECT id, order_id, file_name, file_path, file_size, created_at 
                     FROM order_attachments 
                     WHERE order_id = $orderId 
                     ORDER BY id DESC");

    $list = [];
    foreach ($rows as $r) {
        $fullPath = BASE_PATH . '/uploads/order_attachments/' . $r['file_path'];
        $url = SITE_URL . 'uploads/order_attachments/' . $r['file_path'];
        $ext = strtolower(pathinfo($r['file_path'], PATHINFO_EXTENSION));
        $list[] = [
            'id'         => (int)$r['id'],
            'file_name'  => $r['file_name'],
            'file_path'  => $r['file_path'],
            'url'        => $url,
            'ext'        => $ext,
            'is_pdf'     => ($ext === 'pdf'),
            'file_size'  => (int)$r['file_size'],
            'created_at' => $r['created_at']
        ];
    }

    echo json_encode(['status' => true, 'data' => $list]);
    exit;
}

// 8. Upload Order Attachment
if ($action === 'upload_attachment') {
    requirePermissionJson('channel-partner-order', 'updates');
    $rawOrderId = $_POST['order_id'] ?? '';
    $orderId = decrypt_id($rawOrderId);
    if ($orderId <= 0) {
        $orderId = (int)$rawOrderId;
    }

    if ($orderId <= 0) {
        echo json_encode(['status' => false, 'message' => 'Invalid Order ID']);
        exit;
    }

    if (!isset($_FILES['attachment_file']) || $_FILES['attachment_file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['status' => false, 'message' => 'Please select a file to upload.']);
        exit;
    }

    $fileTmp  = $_FILES['attachment_file']['tmp_name'];
    $originalName = $_FILES['attachment_file']['name'];
    $fileSize = $_FILES['attachment_file']['size'];
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    $allowedExts = ['pdf'];
    if (!in_array($ext, $allowedExts)) {
        echo json_encode(['status' => false, 'message' => 'Invalid file format. Only PDF files are allowed.']);
        exit;
    }

    if ($fileSize > 25 * 1024 * 1024) {
        echo json_encode(['status' => false, 'message' => 'File size exceeds maximum 25MB limit.']);
        exit;
    }

    $uploadDir = BASE_PATH . '/uploads/order_attachments/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $baseNameOnly = pathinfo($originalName, PATHINFO_FILENAME);
    $sanitized = preg_replace('/[^a-zA-Z0-9_\-]/', '-', $baseNameOnly);
    $uniqueFileName = $sanitized . '-' . substr(md5(uniqid(rand(), true)), 0, 8) . '.' . $ext;
    $destination = $uploadDir . $uniqueFileName;

    if (!move_uploaded_file($fileTmp, $destination)) {
        echo json_encode(['status' => false, 'message' => 'Failed to save uploaded file.']);
        exit;
    }

    $escapedOriginal = db_escape($originalName);
    $escapedFile = db_escape($uniqueFileName);
    $insertSql = "INSERT INTO order_attachments (order_id, file_name, file_path, file_size, created_at)
                  VALUES ($orderId, '$escapedOriginal', '$escapedFile', $fileSize, NOW())";
    
    if (mysqli_query($conn, $insertSql)) {
        echo json_encode(['status' => true, 'message' => 'Attachment uploaded successfully!']);
    } else {
        @unlink($destination);
        echo json_encode(['status' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
    }
    exit;
}

// 9. Delete Order Attachment
if ($action === 'delete_attachment') {
    requirePermissionJson('channel-partner-order', 'updates');
    $attachmentId = isset($_POST['attachment_id']) ? (int)$_POST['attachment_id'] : 0;
    if ($attachmentId <= 0) {
        echo json_encode(['status' => false, 'message' => 'Invalid attachment ID']);
        exit;
    }

    $att = db_row("SELECT * FROM order_attachments WHERE id = $attachmentId LIMIT 1");
    if (!$att) {
        echo json_encode(['status' => false, 'message' => 'Attachment not found.']);
        exit;
    }

    $filePath = BASE_PATH . '/uploads/order_attachments/' . $att['file_path'];
    if (file_exists($filePath)) {
        @unlink($filePath);
    }

    if (mysqli_query($conn, "DELETE FROM order_attachments WHERE id = $attachmentId")) {
        echo json_encode(['status' => true, 'message' => 'Attachment deleted successfully!']);
    } else {
        echo json_encode(['status' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
    }
    exit;
}

// 10. Get Active Payment Types
if ($action === 'get_payment_types') {
    $types = db_rows("SELECT id, name FROM payment_type WHERE status = 1 ORDER BY name ASC");
    echo json_encode(['status' => true, 'data' => $types ?: []]);
    exit;
}

// 11. Get Order Payment Info / Summary
if ($action === 'get_order_payment_info' || $action === 'get_order_payment_summary') {
    $rawOrderId = $_REQUEST['order_id'] ?? '';
    $orderId = decrypt_id($rawOrderId);
    if ($orderId <= 0) {
        $orderId = (int)$rawOrderId;
    }

    if ($orderId <= 0) {
        echo json_encode(['status' => false, 'message' => 'Invalid Order ID']);
        exit;
    }

    $order = db_row("SELECT id, order_no, grand_total FROM orders WHERE id = $orderId LIMIT 1");
    if (!$order) {
        echo json_encode(['status' => false, 'message' => 'Order not found']);
        exit;
    }

    $totalOrderAmount = round((float)($order['grand_total'] ?? 0));
    $paidRow = db_row("SELECT COALESCE(SUM(payment_amount), 0) AS total_paid FROM order_payments WHERE order_id = $orderId");
    $totalPaid = round((float)($paidRow['total_paid'] ?? 0));
    $pendingAmount = max(0, $totalOrderAmount - $totalPaid);

    echo json_encode([
        'status'         => true,
        'order_id'       => $orderId,
        'order_no'       => $order['order_no'],
        'order_amount'   => $totalOrderAmount,
        'total_paid'     => $totalPaid,
        'pending_amount' => $pendingAmount,
        'is_fully_paid'  => ($pendingAmount <= 0)
    ]);
    exit;
}

// 12. Save Order Payment Received
if ($action === 'save_order_payment') {
    requirePermissionJson('channel-partner-order', 'updates');
    $rawOrderId = $_POST['order_id'] ?? '';
    $orderId = decrypt_id($rawOrderId);
    if ($orderId <= 0) {
        $orderId = (int)$rawOrderId;
    }

    if ($orderId <= 0) {
        echo json_encode(['status' => false, 'message' => 'Invalid Order ID']);
        exit;
    }

    // Verify order and current pending amount
    $order = db_row("SELECT id, order_no, grand_total FROM orders WHERE id = $orderId LIMIT 1");
    if (!$order) {
        echo json_encode(['status' => false, 'message' => 'Order not found']);
        exit;
    }

    $totalOrderAmount = round((float)($order['grand_total'] ?? 0));
    $paidRow = db_row("SELECT COALESCE(SUM(payment_amount), 0) AS total_paid FROM order_payments WHERE order_id = $orderId");
    $totalPaid = round((float)($paidRow['total_paid'] ?? 0));
    $pendingAmount = max(0, $totalOrderAmount - $totalPaid);

    if ($pendingAmount <= 0) {
        echo json_encode(['status' => false, 'message' => 'This order is already fully paid.']);
        exit;
    }

    $customerId = isset($_POST['customer_id']) ? (int)$_POST['customer_id'] : 0;
    $customerName = isset($_POST['customer_name']) ? trim($_POST['customer_name']) : '';
    $orderNo = isset($_POST['order_no']) ? trim($_POST['order_no']) : ($order['order_no'] ?? '');
    $receivedAmount = isset($_POST['payment_received_amount']) ? (int)$_POST['payment_received_amount'] : 0;
    $paymentTypeId = isset($_POST['payment_type_id']) ? (int)$_POST['payment_type_id'] : (isset($_POST['payment_type']) ? (int)$_POST['payment_type'] : 0);
    $remark = isset($_POST['remark']) ? trim($_POST['remark']) : '';

    if ($receivedAmount <= 0) {
        echo json_encode(['status' => false, 'message' => 'Please enter a valid payment received amount.']);
        exit;
    }

    if ($receivedAmount > $pendingAmount) {
        echo json_encode(['status' => false, 'message' => "Payment amount cannot exceed pending amount (₹" . number_format($pendingAmount, 0) . ")."]);
        exit;
    }

    if ($paymentTypeId <= 0) {
        echo json_encode(['status' => false, 'message' => 'Please select a payment type.']);
        exit;
    }

    $userId = getCurrentUserId();
    $custNameEsc = db_escape($customerName);
    $orderNoEsc = db_escape($orderNo);
    $remarkEsc = db_escape($remark);

    $sql = "INSERT INTO order_payments (
                order_id, customer_id, customer_name, order_no, 
                order_amount, payment_amount, payment_type_id, remark, created_by, created_at
            ) VALUES (
                $orderId, $customerId, '$custNameEsc', '$orderNoEsc',
                $totalOrderAmount, $receivedAmount, $paymentTypeId, '$remarkEsc', $userId, NOW()
            )";

    if (mysqli_query($conn, $sql)) {
        $newPending = $pendingAmount - $receivedAmount;
        $msg = 'Payment received saved successfully!';
        if ($newPending > 0) {
            $msg .= ' Remaining pending balance: ₹' . number_format($newPending, 0);
        } else {
            $msg .= ' Order is now fully paid!';
        }
        echo json_encode(['status' => true, 'message' => $msg, 'pending_amount' => $newPending]);
    } else {
        echo json_encode(['status' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
    }
    exit;
}

// 13. Update Dispatch Order Status
if ($action === 'update_dispatch_status') {
    if (!hasPermission('channel-partner-order', 'updates') && !hasPermission('all-orders', 'updates')) {
        echo json_encode(['status' => false, 'message' => 'You do not have permission to update orders.']);
        exit;
    }

    $rawId = $_POST['order_id'] ?? '';
    $orderId = decrypt_id($rawId);
    if (!$orderId && is_numeric($rawId)) {
        $orderId = (int)$rawId;
    }

    if ($orderId <= 0) {
        echo json_encode(['status' => false, 'message' => 'Invalid order ID.']);
        exit;
    }

    $statusId = isset($_POST['dispatch_order_status_id']) && $_POST['dispatch_order_status_id'] !== '' 
        ? (int)$_POST['dispatch_order_status_id'] 
        : null;

    $valSql = ($statusId !== null && $statusId > 0) ? $statusId : "NULL";
    $userId = getCurrentUserId();

    $updateSql = "UPDATE orders SET dispatch_order_status_id = $valSql, updated_by = $userId, updated_at = NOW() WHERE id = $orderId";
    if (mysqli_query($conn, $updateSql)) {
        echo json_encode(['status' => true, 'message' => 'Dispatch status updated successfully!']);
    } else {
        echo json_encode(['status' => false, 'message' => 'Failed to update dispatch status: ' . mysqli_error($conn)]);
    }
    exit;
}

echo json_encode(['status' => false, 'message' => 'Invalid action']);
exit;
