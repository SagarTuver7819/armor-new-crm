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
if (!hasPermission('quotation', $requiredPermission)) {
    $response['message'] = 'You do not have permission to perform this action.';
    echo json_encode($response);
    exit;
}

// 1. Validate Main Fields
$customerTypeId      = isset($_POST['customer_type_id']) ? (int)$_POST['customer_type_id'] : 0;
$customerId          = isset($_POST['customer_id']) ? (int)$_POST['customer_id'] : 0;
$quotationNo         = isset($_POST['quotation_no']) ? trim($_POST['quotation_no']) : '';
$quotationDateRaw    = isset($_POST['quotation_date']) ? trim($_POST['quotation_date']) : '';
$vendorRfqNo         = isset($_POST['vendor_rfq_no']) ? trim($_POST['vendor_rfq_no']) : '';
$tenderCode          = isset($_POST['tender_code']) ? trim($_POST['tender_code']) : '';
$tenderNo            = isset($_POST['tender_no']) ? trim($_POST['tender_no']) : '';
$transportById       = isset($_POST['transport_by_id']) ? (int)$_POST['transport_by_id'] : 0;
$transporterDetailId = isset($_POST['transporter_detail_id']) ? (int)$_POST['transporter_detail_id'] : 0;
$delivery            = isset($_POST['delivery']) ? trim($_POST['delivery']) : '';
$termsConditionId    = isset($_POST['terms_condition_id']) ? (int)$_POST['terms_condition_id'] : 0;
$salesExecutiveId    = isset($_POST['sales_executive_id']) ? (int)$_POST['sales_executive_id'] : 0;

$billingAddress      = isset($_POST['billing_address']) ? trim($_POST['billing_address']) : '';
$shippingAddress     = isset($_POST['shipping_address']) ? trim($_POST['shipping_address']) : '';
$remark              = isset($_POST['remark']) ? trim($_POST['remark']) : '';
$termsConditionsContent = isset($_POST['terms_conditions_content']) ? trim($_POST['terms_conditions_content']) : '';
$regards             = isset($_POST['regards']) ? trim($_POST['regards']) : 'admin';

// Financial Totals
$totalQty            = isset($_POST['total_qty']) ? (float)$_POST['total_qty'] : 0.00;
$totalAmount         = isset($_POST['total_amount']) ? (float)$_POST['total_amount'] : 0.00;
$cashDisPercent      = isset($_POST['cash_discount_percent']) ? (float)$_POST['cash_discount_percent'] : 0.00;
$cashDisAmount       = isset($_POST['cash_discount_amount']) ? (float)$_POST['cash_discount_amount'] : 0.00;
$addDisPercent       = isset($_POST['additional_discount_percent']) ? (float)$_POST['additional_discount_percent'] : 0.00;
$addDisAmount        = isset($_POST['additional_discount_amount']) ? (float)$_POST['additional_discount_amount'] : 0.00;
$totalTaxable        = isset($_POST['total_taxable']) ? (float)$_POST['total_taxable'] : 0.00;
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

if (empty($quotationNo)) {
    $response['message'] = 'Quotation number is required.';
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

// Convert date (e.g. '19-10-2026' -> '2026-10-19')
$quotationDate = null;
if (!empty($quotationDateRaw)) {
    $quotationDate = formatDate($quotationDateRaw, 'Y-m-d');
}
if (!$quotationDate) {
    $quotationDate = date('Y-m-d');
}

// Items Validation
$items = isset($_POST['items']) && is_array($_POST['items']) ? $_POST['items'] : [];
if (empty($items)) {
    $response['message'] = 'Please add at least one product item to the quotation.';
    echo json_encode($response);
    exit;
}

// Check unique Quotation No (prevent duplicates)
$quotationNoEsc = db_escape($quotationNo);
$dupCheckSql = "SELECT id FROM quotation WHERE quotation_no = '$quotationNoEsc'";
if ($isEdit) {
    $dupCheckSql .= " AND id != $id";
}
$dupCheck = db_row($dupCheckSql);
if ($dupCheck) {
    $response['message'] = 'Quotation No. already exists. Please choose a different number.';
    echo json_encode($response);
    exit;
}

// 2. Handle Attachment File Upload (Image or PDF)
$removeAttachment = isset($_POST['remove_attachment']) && (int)$_POST['remove_attachment'] === 1;
$attachmentFilename = null;
if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
    $fileTmp  = $_FILES['attachment']['tmp_name'];
    $fileName = $_FILES['attachment']['name'];
    $fileSize = $_FILES['attachment']['size'];
    $fileExt  = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
    if (!in_array($fileExt, $allowedExts)) {
        $response['message'] = 'Invalid attachment format. Only JPG, PNG, WEBP, and PDF allowed.';
        echo json_encode($response);
        exit;
    }
    if ($fileSize > 10 * 1024 * 1024) {
        $response['message'] = 'Attachment file size exceeds 10MB limit.';
        echo json_encode($response);
        exit;
    }

    $uploadDir = BASE_PATH . '/uploads/quotation/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $newFileName = 'quot_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $fileExt;
    $targetPath  = $uploadDir . $newFileName;

    if (move_uploaded_file($fileTmp, $targetPath)) {
        $attachmentFilename = $newFileName;
    }
}

// 3. Begin Database Transaction
mysqli_begin_transaction($conn);

try {
    $subTotal = $totalTaxable + $totalTax;

    if ($isEdit) {
        // Build Update Query
        $updateSql = "UPDATE quotation SET 
            customer_type_id = $customerTypeId,
            customer_id = $customerId,
            quotation_no = '$quotationNoEsc',
            quotation_date = '$quotationDate',
            vendor_rfq_no = '" . db_escape($vendorRfqNo) . "',
            tender_code = '" . db_escape($tenderCode) . "',
            tender_no = '" . db_escape($tenderNo) . "',
            terms_condition_id = $termsConditionId,
            transport_by_id = $transportById,
            transporter_detail_id = $transporterDetailId,
            delivery = '" . db_escape($delivery) . "',
            sales_executive_id = $salesExecutiveId,
            shipping_address = '" . db_escape($shippingAddress) . "',
            billing_address = '" . db_escape($billingAddress) . "',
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
            remark = '" . db_escape($remark) . "',
            terms_conditions_content = '" . db_escape($termsConditionsContent) . "',
            regards = '" . db_escape($regards) . "',
            updated_by = $userId,
            updated_at = NOW()";

        if ($attachmentFilename !== null) {
            $updateSql .= ", attachment = '" . db_escape($attachmentFilename) . "'";
        } elseif ($removeAttachment) {
            $updateSql .= ", attachment = NULL";
        }

        $updateSql .= " WHERE id = $id";

        if (!mysqli_query($conn, $updateSql)) {
            throw new Exception("Error updating quotation: " . mysqli_error($conn));
        }

        $quotationId = $id;

        // Delete existing items for clean, optimized re-insertion
        if (!mysqli_query($conn, "DELETE FROM quotation_items WHERE quotation_id = $quotationId")) {
            throw new Exception("Error clearing quotation items: " . mysqli_error($conn));
        }
    } else {
        // Build Insert Query
        $attachmentVal = $attachmentFilename ? "'" . db_escape($attachmentFilename) . "'" : "NULL";

        $insertSql = "INSERT INTO quotation (
            customer_type_id, customer_id, quotation_no, quotation_date,
            vendor_rfq_no, tender_code, tender_no, terms_condition_id, transport_by_id,
            transporter_detail_id, delivery, sales_executive_id, shipping_address, billing_address,
            attachment, total_qty, total_amount, cash_discount_percent, cash_discount_amount,
            additional_discount_percent, additional_discount_amount, total_taxable, sub_total,
            total_tax, gst_on_off, tcs_on_off, tcs_amount, round_off, grand_total,
            remark, terms_conditions_content, regards, status, created_by, updated_by, created_at, updated_at
        ) VALUES (
            $customerTypeId, $customerId, '$quotationNoEsc', '$quotationDate',
            '" . db_escape($vendorRfqNo) . "', '" . db_escape($tenderCode) . "', '" . db_escape($tenderNo) . "', $termsConditionId, $transportById,
            $transporterDetailId, '" . db_escape($delivery) . "', $salesExecutiveId, '" . db_escape($shippingAddress) . "', '" . db_escape($billingAddress) . "',
            $attachmentVal, $totalQty, $totalAmount, $cashDisPercent, $cashDisAmount,
            $addDisPercent, $addDisAmount, $totalTaxable, $subTotal,
            $totalTax, $gstOnOff, $tcsOnOff, $tcsAmount, $roundOff, $grandTotal,
            '" . db_escape($remark) . "', '" . db_escape($termsConditionsContent) . "', '" . db_escape($regards) . "', 1, $userId, $userId, NOW(), NOW()
        )";

        if (!mysqli_query($conn, $insertSql)) {
            throw new Exception("Error inserting quotation: " . mysqli_error($conn));
        }

        $quotationId = mysqli_insert_id($conn);
    }

    // 4. Batch Insert Quotation Items (High Performance Single Query)
    $itemRows = [];
    foreach ($items as $item) {
        $pId         = isset($item['product_id']) ? (int)$item['product_id'] : 0;
        $vId         = isset($item['variant_id']) ? (int)$item['variant_id'] : 0;
        $bId         = isset($item['brand_id']) ? (int)$item['brand_id'] : 0;
        $uId         = isset($item['unit_id']) ? (int)$item['unit_id'] : 0;
        $orderQty    = isset($item['order_qty']) ? (float)$item['order_qty'] : 0.00;
        $description = isset($item['description']) ? db_escape(trim($item['description'])) : '';
        $hsnCode     = isset($item['hsn_code']) ? db_escape(trim($item['hsn_code'])) : '';
        $qtyNos      = isset($item['qty_nos']) ? (float)$item['qty_nos'] : $orderQty;
        $price       = isset($item['price']) ? (float)$item['price'] : 0.00;
        $disFlat     = isset($item['discount_flat']) ? (float)$item['discount_flat'] : 0.00;
        $disPct      = isset($item['discount_percentage']) ? (float)$item['discount_percentage'] : 0.00;
        $rate        = isset($item['rate']) ? (float)$item['rate'] : 0.00;
        $amount      = isset($item['amount']) ? (float)$item['amount'] : 0.00;
        $taxableAmt  = isset($item['taxable_amount']) ? (float)$item['taxable_amount'] : 0.00;
        $taxPct      = isset($item['tax_percentage']) ? (float)$item['tax_percentage'] : 0.00;
        $taxAmt      = isset($item['tax_amount']) ? (float)$item['tax_amount'] : 0.00;
        $itemSubTot  = isset($item['sub_total']) ? (float)$item['sub_total'] : 0.00;

        $itemRows[] = "(
            $quotationId, $pId, $vId, $bId, $uId,
            $orderQty, '$description', '$hsnCode', $qtyNos,
            $price, $disFlat, $disPct, $rate,
            $amount, $taxableAmt, $taxPct, $taxAmt, $itemSubTot,
            $orderQty, NOW()
        )";
    }

    if (!empty($itemRows)) {
        $itemsSql = "INSERT INTO quotation_items (
            quotation_id, product_id, variant_id, brand_id, unit_id,
            order_qty, description, hsn_code, qty_nos,
            price, discount_flat, discount_percentage, rate,
            amount, taxable_amount, tax_percentage, tax_amount, sub_total,
            qty, created_at
        ) VALUES " . implode(",\n", $itemRows);

        if (!mysqli_query($conn, $itemsSql)) {
            throw new Exception("Error inserting quotation items: " . mysqli_error($conn));
        }
    }

    // Commit Transaction
    mysqli_commit($conn);

    $response['status']  = true;
    $response['message'] = $isEdit ? 'Quotation updated successfully.' : 'Quotation created successfully.';
    $response['id']      = encrypt_id($quotationId);
} catch (Exception $e) {
    mysqli_rollback($conn);
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
exit;
