<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

header('Content-Type: application/json');

$response = [
    'status' => false,
    'message' => 'Something went wrong.'
];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    echo json_encode($response);
    exit;
}

$userId = getCurrentUserId();
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$isEdit = $id > 0;

$requiredPermission = $isEdit ? 'updates' : 'adds';
if (!hasPermission('channel-partner-order', $requiredPermission)) {
    $response['message'] = 'You do not have permission to perform this action.';
    echo json_encode($response);
    exit;
}

// 1. Validate Main Fields
$quotationId         = isset($_POST['quotation_id']) ? (int)$_POST['quotation_id'] : 0;
$customerTypeId      = isset($_POST['customer_type_id']) ? (int)$_POST['customer_type_id'] : 0;
$customerId          = isset($_POST['customer_id']) ? (int)$_POST['customer_id'] : 0;
$orderNo             = isset($_POST['order_no']) ? trim($_POST['order_no']) : '';
$orderDateRaw        = isset($_POST['order_date']) ? trim($_POST['order_date']) : '';
$challanNo           = isset($_POST['challan_no']) ? trim($_POST['challan_no']) : '';
$poNo                = isset($_POST['po_no']) ? trim($_POST['po_no']) : '';
$poDateRaw           = isset($_POST['po_date']) ? trim($_POST['po_date']) : '';
$vendorCode          = isset($_POST['vendor_code']) ? trim($_POST['vendor_code']) : '';
$tenderCode          = isset($_POST['tender_code']) ? trim($_POST['tender_code']) : '';
$transportById       = isset($_POST['transport_by_id']) ? (int)$_POST['transport_by_id'] : 0;
$transporterDetailId = isset($_POST['transporter_detail_id']) ? (int)$_POST['transporter_detail_id'] : 0;
$delivery            = isset($_POST['delivery']) ? trim($_POST['delivery']) : '';
$bookingPlace        = isset($_POST['booking_place']) ? trim($_POST['booking_place']) : '';
$bookingPincode      = isset($_POST['booking_pincode']) ? trim($_POST['booking_pincode']) : '';
$maxDispatchDateRaw  = isset($_POST['max_dispatch_date']) ? trim($_POST['max_dispatch_date']) : '';
$termsConditionId    = isset($_POST['terms_condition_id']) ? (int)$_POST['terms_condition_id'] : 0;
$salesExecutiveId    = isset($_POST['sales_executive_id']) ? (int)$_POST['sales_executive_id'] : 0;

$billingAddress      = isset($_POST['billing_address']) ? trim($_POST['billing_address']) : '';
$shippingAddress     = isset($_POST['shipping_address']) ? trim($_POST['shipping_address']) : '';

// Ensure plain text address if JSON array string was submitted
if (!empty($shippingAddress) && (str_starts_with($shippingAddress, '[') || str_starts_with($shippingAddress, '{'))) {
    $decodedShip = json_decode($shippingAddress, true);
    if (is_array($decodedShip) && !empty($decodedShip)) {
        $shippingAddress = trim((string)reset($decodedShip));
    }
}

$remark              = isset($_POST['remark']) ? trim($_POST['remark']) : '';
$termsConditionsContent = isset($_POST['terms_conditions_content']) ? trim($_POST['terms_conditions_content']) : '';

// Financial Totals
$totalQty            = isset($_POST['total_qty']) ? (float)$_POST['total_qty'] : 0.00;
$totalAmount         = isset($_POST['total_amount']) ? (float)$_POST['total_amount'] : 0.00;
$cashDisPercent      = isset($_POST['cash_discount_percent']) ? (float)$_POST['cash_discount_percent'] : 0.00;
$cashDisAmount       = isset($_POST['cash_discount_amount']) ? (float)$_POST['cash_discount_amount'] : 0.00;
$addDisPercent       = isset($_POST['additional_discount_percent']) ? (float)$_POST['additional_discount_percent'] : 0.00;
$addDisAmount        = isset($_POST['additional_discount_amount']) ? (float)$_POST['additional_discount_amount'] : 0.00;
$totalTaxable        = isset($_POST['total_taxable']) ? (float)$_POST['total_taxable'] : 0.00;
$subTotal            = isset($_POST['sub_total']) ? (float)$_POST['sub_total'] : 0.00;
$totalTax            = isset($_POST['total_tax']) ? (float)$_POST['total_tax'] : 0.00;
$gstOnOff            = isset($_POST['gst_on_off']) ? 1 : 0;
$tcsOnOff            = isset($_POST['tcs_on_off']) ? 1 : 0;
$tcsAmount           = isset($_POST['tcs_amount']) ? (float)$_POST['tcs_amount'] : 0.00;
$roundOff            = isset($_POST['round_off']) ? (float)$_POST['round_off'] : 0.00;
$grandTotal          = isset($_POST['grand_total']) ? (float)$_POST['grand_total'] : 0.00;

if ($customerId <= 0) {
    $response['message'] = 'Please select a customer.';
    echo json_encode($response);
    exit;
}

if (empty($orderNo)) {
    $response['message'] = 'Order number is required.';
    echo json_encode($response);
    exit;
}

if ($transportById <= 0) {
    $response['message'] = 'Please select Transport By.';
    echo json_encode($response);
    exit;
}

if ($transporterDetailId <= 0) {
    $response['message'] = 'Please select Transporter Detail.';
    echo json_encode($response);
    exit;
}

if (empty($delivery)) {
    $response['message'] = 'Please select Delivery option.';
    echo json_encode($response);
    exit;
}

if ($termsConditionId <= 0) {
    $response['message'] = 'Please select Terms & Condition.';
    echo json_encode($response);
    exit;
}

if ($salesExecutiveId <= 0) {
    $response['message'] = 'Please select a Sales Executive.';
    echo json_encode($response);
    exit;
}

if (empty($billingAddress)) {
    $response['message'] = 'Billing Address is required.';
    echo json_encode($response);
    exit;
}

if (empty($shippingAddress)) {
    $response['message'] = 'Shipping Address is required.';
    echo json_encode($response);
    exit;
}

// Convert dates
$orderDate = !empty($orderDateRaw) ? formatDate($orderDateRaw, 'Y-m-d') : date('Y-m-d');
$poDate = !empty($poDateRaw) ? formatDate($poDateRaw, 'Y-m-d') : null;
$maxDispatchDate = !empty($maxDispatchDateRaw) ? formatDate($maxDispatchDateRaw, 'Y-m-d') : null;

// Unique Order No Check
$orderNoEsc = db_escape($orderNo);
$dupCheckSql = "SELECT id FROM orders WHERE order_no = '$orderNoEsc'";
if ($isEdit) {
    $dupCheckSql .= " AND id != $id";
}
if (db_row($dupCheckSql)) {
    $response['message'] = "Order No. '$orderNo' already exists. Please use a unique order number.";
    echo json_encode($response);
    exit;
}

// 2. Validate Items
$items = isset($_POST['items']) && is_array($_POST['items']) ? $_POST['items'] : [];
if (empty($items)) {
    $response['message'] = 'Please add at least one product item to the order.';
    echo json_encode($response);
    exit;
}

// Verify discounts <= 44%
foreach ($items as $idx => $it) {
    $price = (float)($it['price'] ?? 0);
    $disPercent = (float)($it['discount_percentage'] ?? 0);
    $disFlat = (float)($it['discount_flat'] ?? 0);
    $maxAllowedFlat = ($price * 44) / 100;
    
    if ($disPercent > 44 || ($price > 0 && $disFlat > $maxAllowedFlat)) {
        $response['message'] = 'Maximum discount allowed is 44%. Please adjust discount on item #' . ($idx + 1);
        echo json_encode($response);
        exit;
    }
}

// 3. Begin Transaction
mysqli_begin_transaction($conn);

try {
    $challanNoEsc          = db_escape($challanNo);
    $poNoEsc               = db_escape($poNo);
    $vendorCodeEsc         = db_escape($vendorCode);
    $tenderCodeEsc         = db_escape($tenderCode);
    $bookingPlaceEsc       = db_escape($bookingPlace);
    $bookingPincodeEsc     = db_escape($bookingPincode);
    $shippingAddressEsc    = db_escape($shippingAddress);
    $billingAddressEsc     = db_escape($billingAddress);
    $remarkEsc             = db_escape($remark);
    $termsContentEsc       = db_escape($termsConditionsContent);

    $poDateVal             = $poDate ? "'$poDate'" : "NULL";
    $maxDispatchDateVal    = $maxDispatchDate ? "'$maxDispatchDate'" : "NULL";

    // In Channel Partner Order module, order is marked as channel partner order
    $custRow = db_row("SELECT is_channel_partner FROM customer WHERE id = $customerId LIMIT 1");
    $isChannelPartner = (!empty($custRow['is_channel_partner']) || $custRow !== null) ? 1 : 1;

    if ($isEdit) {
        $sql = "UPDATE orders SET 
                    quotation_id = $quotationId,
                    customer_type_id = $customerTypeId,
                    customer_id = $customerId,
                    is_channel_partner = $isChannelPartner,
                    order_no = '$orderNoEsc',
                    order_date = '$orderDate',
                    challan_no = '$challanNoEsc',
                    po_no = '$poNoEsc',
                    po_date = $poDateVal,
                    vendor_code = '$vendorCodeEsc',
                    tender_code = '$tenderCodeEsc',
                    transport_by_id = $transportById,
                    transporter_detail_id = $transporterDetailId,
                    delivery = '" . db_escape($delivery) . "',
                    booking_place = '$bookingPlaceEsc',
                    booking_pincode = '$bookingPincodeEsc',
                    max_dispatch_date = $maxDispatchDateVal,
                    terms_condition_id = $termsConditionId,
                    sales_executive_id = $salesExecutiveId,
                    shipping_address = '$shippingAddressEsc',
                    billing_address = '$billingAddressEsc',
                    total_qty = $totalQty,
                    total_amount = $totalAmount,
                    cash_discount_percent = $cashDisPercent,
                    cash_discount_amount = $cashDisAmount,
                    additional_discount_percent = $addDisPercent,
                    additional_discount_amount = $addDisAmount,
                    total_taxable = $totalTaxable,
                    sub_total = $subTotal,
                    total_tax = $totalTax,
                    gst_on_off = $gstOnOff,
                    tcs_on_off = $tcsOnOff,
                    tcs_amount = $tcsAmount,
                    round_off = $roundOff,
                    grand_total = $grandTotal,
                    remark = '$remarkEsc',
                    terms_conditions_content = '$termsContentEsc',
                    updated_by = $userId,
                    updated_at = NOW()
                WHERE id = $id";
        
        if (!mysqli_query($conn, $sql)) {
            throw new Exception("Failed to update order: " . mysqli_error($conn));
        }

        // Remove old items
        if (!mysqli_query($conn, "DELETE FROM order_items WHERE order_id = $id")) {
            throw new Exception("Failed to clear old order items: " . mysqli_error($conn));
        }

        $orderId = $id;
    } else {
        $sql = "INSERT INTO orders (
                    quotation_id, customer_type_id, customer_id, is_channel_partner, order_no, order_date,
                    challan_no, po_no, po_date, vendor_code, tender_code,
                    transport_by_id, transporter_detail_id, delivery, booking_place, booking_pincode, max_dispatch_date,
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
                    $quotationId, $customerTypeId, $customerId, $isChannelPartner, '$orderNoEsc', '$orderDate',
                    '$challanNoEsc', '$poNoEsc', $poDateVal, '$vendorCodeEsc', '$tenderCodeEsc',
                    $transportById, $transporterDetailId, '" . db_escape($delivery) . "', '$bookingPlaceEsc', '$bookingPincodeEsc', $maxDispatchDateVal,
                    $termsConditionId, $salesExecutiveId,
                    '$shippingAddressEsc', '$billingAddressEsc',
                    $totalQty, $totalAmount,
                    $cashDisPercent, $cashDisAmount,
                    $addDisPercent, $addDisAmount,
                    $totalTaxable, $subTotal, $totalTax, $gstOnOff, $tcsOnOff, $tcsAmount,
                    $roundOff, $grandTotal,
                    '$remarkEsc', '$termsContentEsc',
                    1, $userId, $userId, NOW(), NOW()
                )";
        
        if (!mysqli_query($conn, $sql)) {
            throw new Exception("Failed to insert order: " . mysqli_error($conn));
        }

        $orderId = mysqli_insert_id($conn);
    }

    // Insert items
    foreach ($items as $it) {
        $pId        = (int)($it['product_id'] ?? 0);
        $vId        = (int)($it['variant_id'] ?? 0);
        $bId        = (int)($it['brand_id'] ?? 0);
        $uId        = (int)($it['unit_id'] ?? 0);
        $oQty       = (float)($it['order_qty'] ?? 1);
        $pCode      = db_escape($it['product_code'] ?? '');
        $hCode      = db_escape($it['hsn_code'] ?? '');
        $desc       = db_escape($it['description'] ?? '');
        $qtyNos     = (float)($it['qty_nos'] ?? $oQty);
        $price      = (float)($it['price'] ?? 0);
        $qty        = $qtyNos;
        $rate       = (float)($it['rate'] ?? 0);
        $disFlat    = (float)($it['discount_flat'] ?? 0);
        $disPercent = (float)($it['discount_percentage'] ?? 0);
        $disAmount  = (float)($it['discount_amount'] ?? 0);
        $taxPercent = (float)($it['tax_percentage'] ?? 0);
        $taxAmount  = (float)($it['tax_amount'] ?? 0);
        $amount     = (float)($it['amount'] ?? 0);
        $taxableAmt = (float)($it['taxable_amount'] ?? 0);
        $itemSubTot = (float)($it['sub_total'] ?? 0);

        $itemSql = "INSERT INTO order_items (
                        order_id, product_id, variant_id, brand_id, unit_id,
                        order_qty, product_code, hsn_code, description,
                        qty_nos, price, qty, rate,
                        discount_flat, discount_percentage, discount_amount,
                        tax_percentage, tax_amount, amount, taxable_amount, sub_total, created_at
                    ) VALUES (
                        $orderId, $pId, $vId, $bId, $uId,
                        $oQty, '$pCode', '$hCode', '$desc',
                        $qtyNos, $price, $qty, $rate,
                        $disFlat, $disPercent, $disAmount,
                        $taxPercent, $taxAmount, $amount, $taxableAmt, $itemSubTot, NOW()
                    )";
        
        if (!mysqli_query($conn, $itemSql)) {
            throw new Exception("Failed to insert order item: " . mysqli_error($conn));
        }
    }

    // When order is created against a quotation, update quotation status to 2 (Order Generated)
    if ($quotationId > 0) {
        if (!mysqli_query($conn, "UPDATE quotation SET status = 2, updated_by = $userId, updated_at = NOW() WHERE id = $quotationId")) {
            throw new Exception("Failed to update quotation status: " . mysqli_error($conn));
        }
    }

    mysqli_commit($conn);

    $encryptedId = encrypt_id($orderId);
    $response['status']  = true;
    $response['message'] = $isEdit ? 'Order updated successfully!' : 'Order created successfully!';
    $response['order_id'] = $encryptedId;
    $response['redirect_url'] = SITE_URL . 'channel-partner-order';

} catch (Exception $e) {
    mysqli_rollback($conn);
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
exit;
