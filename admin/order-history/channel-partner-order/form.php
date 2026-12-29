<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

$pageNm = 'Channel Partner Order';
$tbl = 'orders';

$id = isset($_GET['id']) ? decrypt_id($_GET['id']) : 0;
$repeatId = isset($_GET['repeat_id']) ? decrypt_id($_GET['repeat_id']) : 0;
$isRepeat = ($id <= 0 && $repeatId > 0);
$isEdit = $id > 0;

$quotationId = 0;
if (!$isEdit && !$isRepeat && isset($_GET['quotation_id'])) {
    $rawQId = $_GET['quotation_id'];
    $decQId = decrypt_id($rawQId);
    $quotationId = ($decQId > 0) ? $decQId : (int)$rawQId;
}

$order = [
    'id'                        => 0,
    'quotation_id'              => $quotationId,
    'customer_type_id'          => '',
    'customer_id'               => '',
    'order_no'                  => '',
    'order_date'                => date('d-m-Y'),
    'challan_no'                => '',
    'po_no'                     => '',
    'po_date'                   => date('d-m-Y'),
    'vendor_code'               => '',
    'tender_code'               => '',
    'transport_by_id'           => '',
    'transporter_detail_id'     => '',
    'delivery'                  => 'Door',
    'booking_place'             => '',
    'booking_pincode'           => '',
    'max_dispatch_date'         => '',
    'terms_condition_id'        => '',
    'sales_executive_id'        => '',
    'shipping_address'          => '',
    'billing_address'           => '',
    'cash_discount_percent'     => '0.00',
    'cash_discount_amount'      => '0.00',
    'additional_discount_percent' => '0.00',
    'additional_discount_amount'=> '0.00',
    'total_taxable'             => '0.00',
    'sub_total'                 => '0.00',
    'total_tax'                 => '0.00',
    'gst_on_off'                => 1,
    'tcs_on_off'                => 0,
    'tcs_amount'                => '0.00',
    'round_off'                 => '0.00',
    'grand_total'               => '0.00',
    'remark'                    => '',
    'terms_conditions_content'  => '',
];

$customerInfo = [
    'firm_name'   => '',
    'person_name' => '',
    'phone'       => '',
    'address'     => '',
    'state'       => '',
    'gstin'       => ''
];

if ($isEdit || $isRepeat) {
    $sourceOrderId = $isEdit ? $id : $repeatId;
    $orderData = db_row("SELECT * FROM $tbl WHERE id = $sourceOrderId LIMIT 1");
    if (!$orderData) {
        die('Order not found.');
    }
    $order = array_merge($order, $orderData);

    if ($isRepeat) {
        // Repeat mode: New order with blank order_no (will auto-generate next number), today's dates, reset id
        $order['id'] = 0;
        $order['order_no'] = '';
        $order['order_date'] = date('d-m-Y');
        $order['po_date'] = date('d-m-Y');
        $order['max_dispatch_date'] = '';
    } else {
        // Normal Edit mode: keep dates as formatted
        if (!empty($order['order_date'])) {
            $order['order_date'] = date('d-m-Y', strtotime($order['order_date']));
        }
        if (!empty($order['po_date'])) {
            $order['po_date'] = date('d-m-Y', strtotime($order['po_date']));
        }
        if (!empty($order['max_dispatch_date'])) {
            $order['max_dispatch_date'] = date('d-m-Y', strtotime($order['max_dispatch_date']));
        }
    }

    // Fetch customer details if exists
    if (!empty($order['customer_id'])) {
        $cRow = db_row("SELECT c.*, s.name as state_name FROM customer c LEFT JOIN state s ON s.id = c.state_id WHERE c.id = " . (int)$order['customer_id']);
        if ($cRow) {
            $customerInfo['firm_name'] = $cRow['firm_name'] ?? '';
            $customerInfo['person_name'] = $cRow['person_name'] ?? '';
            $customerInfo['phone'] = $cRow['mobile_no'] ?? '';
            $customerInfo['address'] = $cRow['address'] ?? '';
            $customerInfo['state'] = $cRow['state_name'] ?? '';
            $customerInfo['gstin'] = $cRow['gst_no'] ?? '';
        }
    }

    // Clean shipping address if stored as JSON array string
    if (!empty($order['shipping_address'])) {
        $trimmedShip = trim($order['shipping_address']);
        if (str_starts_with($trimmedShip, '[') || str_starts_with($trimmedShip, '{')) {
            $decodedShip = json_decode($trimmedShip, true);
            if (is_array($decodedShip) && !empty($decodedShip)) {
                $order['shipping_address'] = (string)reset($decodedShip);
            }
        }
    }

    // Fetch existing items for edit / repeat mode
    $existingItems = db_rows("SELECT oi.*, 
                                     p.name AS product_name,
                                     b.name AS brand_name,
                                     u.name AS unit_name,
                                     pv.id AS pv_id,
                                     pv.product_code AS pv_product_code,
                                     pv.inner_qty AS pv_inner_qty,
                                     v.name AS variant_name
                              FROM order_items oi
                              LEFT JOIN product p ON p.id = oi.product_id
                              LEFT JOIN brand b ON b.id = oi.brand_id
                              LEFT JOIN unit u ON u.id = oi.unit_id
                              LEFT JOIN product_variant pv ON (pv.product_id = oi.product_id AND (pv.variant_id = oi.variant_id OR (pv.variant_id IS NULL AND oi.variant_id = 0)))
                              LEFT JOIN variant v ON v.id = oi.variant_id
                              WHERE oi.order_id = $sourceOrderId
                              ORDER BY oi.id ASC");
} elseif ($quotationId > 0) {
    // Convert from Quotation
    $qData = db_row("SELECT * FROM quotation WHERE id = $quotationId LIMIT 1");
    if ($qData) {
        $order['customer_type_id']         = $qData['customer_type_id'] ?? '';
        $order['customer_id']              = $qData['customer_id'] ?? '';
        $order['transport_by_id']          = $qData['transport_by_id'] ?? '';
        $order['transporter_detail_id']    = $qData['transporter_detail_id'] ?? '';
        $order['delivery']                 = !empty($qData['delivery']) ? $qData['delivery'] : 'Door';
        $order['terms_condition_id']       = $qData['terms_condition_id'] ?? '';
        $order['sales_executive_id']       = $qData['sales_executive_id'] ?? '';
        $order['shipping_address']         = $qData['shipping_address'] ?? '';
        $order['billing_address']          = $qData['billing_address'] ?? '';
        $order['cash_discount_percent']    = $qData['cash_discount_percent'] ?? '0.00';
        $order['cash_discount_amount']     = $qData['cash_discount_amount'] ?? '0.00';
        $order['additional_discount_percent'] = $qData['additional_discount_percent'] ?? '0.00';
        $order['additional_discount_amount']  = $qData['additional_discount_amount'] ?? '0.00';
        $order['total_taxable']            = $qData['total_taxable'] ?? '0.00';
        $order['sub_total']                = $qData['sub_total'] ?? '0.00';
        $order['total_tax']                = $qData['total_tax'] ?? '0.00';
        $order['gst_on_off']               = isset($qData['gst_on_off']) ? (int)$qData['gst_on_off'] : 1;
        $order['tcs_on_off']               = isset($qData['tcs_on_off']) ? (int)$qData['tcs_on_off'] : 0;
        $order['tcs_amount']               = $qData['tcs_amount'] ?? '0.00';
        $order['round_off']                = $qData['round_off'] ?? '0.00';
        $order['grand_total']              = $qData['grand_total'] ?? '0.00';
        $order['remark']                   = $qData['remark'] ?? '';
        $order['terms_conditions_content'] = $qData['terms_conditions_content'] ?? '';

        if (!empty($order['customer_id'])) {
            $cRow = db_row("SELECT c.*, s.name as state_name FROM customer c LEFT JOIN state s ON s.id = c.state_id WHERE c.id = " . (int)$order['customer_id']);
            if ($cRow) {
                $customerInfo['firm_name'] = $cRow['firm_name'] ?? '';
                $customerInfo['person_name'] = $cRow['person_name'] ?? '';
                $customerInfo['phone'] = $cRow['mobile_no'] ?? '';
                $customerInfo['address'] = $cRow['address'] ?? '';
                $customerInfo['state'] = $cRow['state_name'] ?? '';
                $customerInfo['gstin'] = $cRow['gst_no'] ?? '';
            }
        }

        if (!empty($order['shipping_address'])) {
            $trimmedShip = trim($order['shipping_address']);
            if (str_starts_with($trimmedShip, '[') || str_starts_with($trimmedShip, '{')) {
                $decodedShip = json_decode($trimmedShip, true);
                if (is_array($decodedShip) && !empty($decodedShip)) {
                    $order['shipping_address'] = (string)reset($decodedShip);
                }
            }
        }

        // Fetch quotation items and map directly to items array
        $existingItems = db_rows("SELECT qi.*, 
                                         p.name AS product_name,
                                         b.name AS brand_name,
                                         u.name AS unit_name,
                                         pv.id AS pv_id,
                                         pv.product_code AS pv_product_code,
                                         pv.inner_qty AS pv_inner_qty,
                                         v.name AS variant_name
                                  FROM quotation_items qi
                                  LEFT JOIN product p ON p.id = qi.product_id
                                  LEFT JOIN brand b ON b.id = qi.brand_id
                                  LEFT JOIN unit u ON u.id = qi.unit_id
                                  LEFT JOIN product_variant pv ON (pv.product_id = qi.product_id AND (pv.variant_id = qi.variant_id OR (pv.variant_id IS NULL AND qi.variant_id = 0)))
                                  LEFT JOIN variant v ON v.id = qi.variant_id
                                  WHERE qi.quotation_id = $quotationId
                                  ORDER BY qi.id ASC");
    } else {
        $existingItems = [];
    }
} else {
    $existingItems = [];
}

// Master Dropdowns
$customerTypes    = db_rows("SELECT id, name FROM customer_type WHERE status = 1 ORDER BY id ASC");
$termsConditions  = db_rows("SELECT id, name FROM terms_condition WHERE status = 1 ORDER BY id ASC");
$transportBys     = db_rows("SELECT id, name FROM transport_by WHERE status = 1 ORDER BY id ASC");
$salesExecutives  = db_rows("SELECT u.id, u.name 
                             FROM users u 
                             WHERE u.status = 1 
                             ORDER BY u.name ASC");

$categories       = db_rows("SELECT id, name FROM category WHERE status = 1 ORDER BY name ASC");
$brands           = db_rows("SELECT id, name FROM brand WHERE status = 1 ORDER BY name ASC");

// Channel Partner Customers initially (active ones with is_channel_partner = 1)
$customers = db_rows("SELECT id, firm_name, person_name, customer_type_id FROM customer WHERE is_channel_partner = 1 AND status = 1 ORDER BY firm_name ASC");

include BASE_PATH . '/include/header.php';

$requiredAction = $isEdit ? 'updates' : 'adds';
checkPermissionOrDeny('channel-partner-order', $requiredAction);

$breadcrumbType = 'form';
$parentUrl = SITE_URL . 'channel-partner-order';
$customName = $isRepeat ? 'Repeat Channel Partner Order' : '';
include BASE_PATH . '/component/breadcrumb.php';
?>
<link rel="stylesheet" href="<?= SITE_URL ?>assets/libs/quill/quill.snow.css">

<style>
/* Same table scroll and description wrap styles from quotation */
.quotation-table-scroll-container {
    width: 100% !important;
    max-width: 100% !important;
    overflow-x: auto !important;
    -webkit-overflow-scrolling: touch;
    border: 1px solid #e9ebec;
    border-radius: 4px;
    background-color: #ffffff;
    margin-bottom: 1rem;
    position: relative;
    box-sizing: border-box;
}

.quotation-items-table {
    min-width: 1950px !important;
    width: 100% !important;
    border-collapse: collapse !important;
    table-layout: fixed !important;
    margin-bottom: 0 !important;
}

.quotation-items-table thead th {
    padding: 8px 10px !important;
    vertical-align: middle !important;
    white-space: nowrap !important;
    font-size: 11.5px !important;
    letter-spacing: 0.3px;
    text-transform: uppercase;
}

.quotation-items-table tbody td {
    padding: 6px 8px !important;
    vertical-align: middle !important;
    white-space: nowrap;
}

.quotation-items-table th.col-delete,
.quotation-items-table td.col-delete { width: 55px !important; text-align: center; }
.quotation-items-table th.col-prod-name,
.quotation-items-table td.col-prod-name { width: 260px !important; white-space: normal !important; }
.quotation-items-table th.col-brand,
.quotation-items-table td.col-brand { width: 120px !important; }
.quotation-items-table th.col-unit,
.quotation-items-table td.col-unit { width: 95px !important; }
.quotation-items-table th.col-order-qty,
.quotation-items-table td.col-order-qty { width: 110px !important; }
.quotation-items-table th.col-prod-desc,
.quotation-items-table td.col-prod-desc { width: 280px !important; white-space: normal !important; }
.quotation-items-table th.col-hsn,
.quotation-items-table td.col-hsn { width: 125px !important; }
.quotation-items-table th.col-qty-nos,
.quotation-items-table td.col-qty-nos { width: 125px !important; }
.quotation-items-table th.col-price,
.quotation-items-table td.col-price { width: 125px !important; }
.quotation-items-table th.col-dis-flat,
.quotation-items-table td.col-dis-flat { width: 105px !important; }
.quotation-items-table th.col-dis-percent,
.quotation-items-table td.col-dis-percent { width: 95px !important; }
.quotation-items-table th.col-rate,
.quotation-items-table td.col-rate { width: 120px !important; }
.quotation-items-table th.col-amount,
.quotation-items-table td.col-amount { width: 125px !important; }
.quotation-items-table th.col-taxable,
.quotation-items-table td.col-taxable { width: 140px !important; }
.quotation-items-table th.col-gst-amt,
.quotation-items-table td.col-gst-amt { width: 125px !important; }
.quotation-items-table th.col-subtotal,
.quotation-items-table td.col-subtotal { width: 135px !important; }

.item-desc-textarea {
    width: 100% !important;
    min-height: 40px !important;
    height: 42px;
    font-size: 12px !important;
    line-height: 1.35 !important;
    padding: 4px 6px !important;
    resize: vertical !important;
    white-space: pre-wrap !important;
    word-break: break-word !important;
    overflow-wrap: break-word !important;
    box-sizing: border-box !important;
}

.quotation-badge-qty {
    background-color: #0dcaf0 !important;
    color: #ffffff !important;
    border: none !important;
    font-size: 15px;
    width: 110px;
}
.quotation-badge-amount {
    background-color: #0d6efd !important;
    color: #ffffff !important;
    border: none !important;
    font-size: 15px;
    width: 140px;
}
.quotation-editor-wrapper {
    background: #fff;
    border: 1px solid #ced4da;
    border-radius: 4px;
}
.quotation-editor-wrapper .ql-toolbar {
    border: none;
    border-bottom: 1px solid #ced4da;
    background: #fafafa;
}
.quotation-editor-wrapper .ql-container {
    border: none;
    min-height: 140px;
    font-size: 13px;
}
</style>

<div class="row g-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form id="orderForm" method="POST" action="<?= SITE_URL ?>admin/order-history/channel-partner-order/store.php" enctype="multipart/form-data">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <input type="hidden" name="quotation_id" value="<?= (int)($order['quotation_id'] ?? $quotationId) ?>">

                    <!-- 1. INPUT FIELDS GRID (col-lg-3 col-md-3 - IDENTICAL TO QUOTATION) -->
                    <div class="row g-3">
                        <!-- Select Customer Type -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label fw-semibold">Select Customer Type <span class="text-danger">*</span></label>
                                <select name="customer_type_id" id="select-customer-type" class="form-select">
                                    <option value="">Select Customer Type</option>
                                    <?php foreach ($customerTypes as $ct): ?>
                                        <option value="<?= $ct['id'] ?>" <?= ((int)$ct['id'] === (int)$order['customer_type_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($ct['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Select Channel Partner -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label fw-semibold">Select Channel Partner <span class="text-danger">*</span></label>
                                <select name="customer_id" id="select-customer" class="form-select" required>
                                    <option value="">Select Channel Partner</option>
                                    <?php foreach ($customers as $c): ?>
                                        <?php 
                                            $disp = !empty($c['firm_name']) ? $c['firm_name'] : $c['person_name'];
                                            if (!empty($c['person_name']) && $c['firm_name'] !== $c['person_name']) {
                                                $disp .= ' (' . $c['person_name'] . ')';
                                            }
                                        ?>
                                        <option value="<?= $c['id'] ?>" 
                                            data-type="<?= $c['customer_type_id'] ?>"
                                            <?= ((int)$c['id'] === (int)$order['customer_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($disp) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Order No -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label fw-semibold">Order No. <span class="text-danger">*</span></label>
                                <input type="text" name="order_no" id="order_no" class="form-control bg-light" 
                                       value="<?= htmlspecialchars($order['order_no']) ?>" readonly required>
                            </div>
                        </div>

                        <!-- Order Date -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label fw-semibold">Order Date <span class="text-danger">*</span></label>
                                <input type="text" name="order_date" id="order_date" class="form-control" 
                                       value="<?= htmlspecialchars($order['order_date']) ?>" placeholder="DD-MM-YYYY" required>
                            </div>
                        </div>

                        <!-- Challan No -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label">Challan No.</label>
                                <input type="text" name="challan_no" id="challan_no" class="form-control" 
                                       value="<?= htmlspecialchars($order['challan_no']) ?>" placeholder="Challan No.">
                            </div>
                        </div>

                        <!-- PO No -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label">PO No.</label>
                                <input type="text" name="po_no" id="po_no" class="form-control" 
                                       value="<?= htmlspecialchars($order['po_no']) ?>" placeholder="PO No.">
                            </div>
                        </div>

                        <!-- PO Date -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label">PO Date</label>
                                <input type="text" name="po_date" id="po_date" class="form-control" 
                                       value="<?= htmlspecialchars($order['po_date']) ?>" placeholder="DD-MM-YYYY">
                            </div>
                        </div>

                        <!-- Vendor Code -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label">Vendor Code</label>
                                <input type="text" name="vendor_code" id="vendor_code" class="form-control" 
                                       value="<?= htmlspecialchars($order['vendor_code']) ?>" placeholder="Vendor Code">
                            </div>
                        </div>

                        <!-- Tender Code -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label">Tender Code</label>
                                <input type="text" name="tender_code" id="tender_code" class="form-control" 
                                       value="<?= htmlspecialchars($order['tender_code']) ?>" placeholder="Tender Code">
                            </div>
                        </div>

                        <!-- Transport By -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label fw-semibold">Transport By <span class="text-danger">*</span></label>
                                <select name="transport_by_id" id="select-transport-by" class="form-select">
                                    <option value="">Select Transport By</option>
                                    <?php foreach ($transportBys as $tb): ?>
                                        <option value="<?= $tb['id'] ?>" <?= ((int)$tb['id'] === (int)$order['transport_by_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($tb['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Transporter Detail -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label fw-semibold">Transporter Detail <span class="text-danger">*</span></label>
                                <select name="transporter_detail_id" id="select-transporter-detail" class="form-select">
                                    <option value="">Select Transporter Detail</option>
                                </select>
                            </div>
                        </div>

                        <!-- Delivery -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label fw-semibold">Delivery <span class="text-danger">*</span></label>
                                <div class="d-flex align-items-center gap-3 pt-1">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="delivery" id="deliveryDoor" value="Door" <?= ((string)($order['delivery'] ?? 'Door') === 'Door') ? 'checked' : '' ?> required>
                                        <label class="form-check-label" for="deliveryDoor">Door</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="delivery" id="deliveryGodown" value="Godown" <?= ((string)($order['delivery'] ?? '') === 'Godown') ? 'checked' : '' ?> required>
                                        <label class="form-check-label" for="deliveryGodown">Godown</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Booking Place -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label">Booking Place</label>
                                <input type="text" name="booking_place" id="booking_place" class="form-control" 
                                       value="<?= htmlspecialchars($order['booking_place']) ?>" placeholder="Booking Place">
                            </div>
                        </div>

                        <!-- Booking Pincode -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label">Booking Pincode</label>
                                <input type="text" name="booking_pincode" id="booking_pincode" class="form-control" 
                                       value="<?= htmlspecialchars($order['booking_pincode']) ?>" placeholder="Booking Pincode">
                            </div>
                        </div>

                        <!-- Max. Dispatch Date -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label">Max. Dispatch Date</label>
                                <input type="text" name="max_dispatch_date" id="max_dispatch_date" class="form-control" 
                                       value="<?= htmlspecialchars($order['max_dispatch_date']) ?>" placeholder="DD-MM-YYYY">
                            </div>
                        </div>

                        <!-- Select Terms & Condition -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label fw-semibold">Select Terms & Condition <span class="text-danger">*</span></label>
                                <select name="terms_condition_id" id="select-terms" class="form-select" required>
                                    <option value="">Select Terms & Condition</option>
                                    <?php foreach ($termsConditions as $tc): ?>
                                        <option value="<?= $tc['id'] ?>" <?= ((int)$tc['id'] === (int)$order['terms_condition_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($tc['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Sales Executive -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label fw-semibold">Sales Executive <span class="text-danger">*</span></label>
                                <select name="sales_executive_id" id="select-sales-executive" class="form-select" required>
                                    <option value="">Select Sales Executive</option>
                                    <?php foreach ($salesExecutives as $se): ?>
                                        <option value="<?= $se['id'] ?>" <?= ((int)$se['id'] === (int)$order['sales_executive_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($se['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- 2. CUSTOMER DETAILS (WITH BILLING & SHIPPING ADDRESS) SECTION -->
                    <div class="row g-3 mt-1">
                        <div class="col-12">
                            <div class="card bg-light border p-3 rounded">
                                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                                    <h6 class="fw-bold text-dark mb-0"><i data-lucide="user" class="fs-16 me-1 text-primary"></i> Customer Detail</h6>
                                </div>
                                <div class="row g-3 text-secondary fs-13">
                                    <!-- Col 1: Company Owner Name, Phone -->
                                    <div class="col-lg-3 col-md-6 col-sm-12">
                                        <div class="d-flex flex-column gap-2">
                                            <div>
                                                <span class="fw-medium text-dark d-block">Company Owner Name:</span>
                                                <span class="text-break" id="dispPersonName"><?= htmlspecialchars($customerInfo['person_name'] ?: '-') ?></span>
                                            </div>
                                            <div>
                                                <span class="fw-medium text-dark d-block">Phone:</span>
                                                <span id="dispPhone"><?= htmlspecialchars($customerInfo['phone'] ?: '-') ?></span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Col 2: State, GSTIN, Registered Address -->
                                    <div class="col-lg-3 col-md-6 col-sm-12">
                                        <div class="d-flex flex-column gap-2">
                                            <div>
                                                <span class="fw-medium text-dark d-block">State:</span>
                                                <span id="dispState"><?= htmlspecialchars($customerInfo['state'] ?: '-') ?></span>
                                            </div>
                                            <div>
                                                <span class="fw-medium text-dark d-block">GSTIN:</span>
                                                <span class="fw-semibold text-dark" id="dispGstin"><?= htmlspecialchars($customerInfo['gstin'] ?: '-') ?></span>
                                            </div>
                                            <div>
                                                <span class="fw-medium text-dark d-block">Address:</span>
                                                <span class="text-break" id="dispAddress"><?= htmlspecialchars($customerInfo['address'] ?: '-') ?></span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Col 3: Billing Address -->
                                    <div class="col-lg-3 col-md-6 col-sm-12">
                                        <div class="card bg-white border p-2 h-100">
                                            <div class="d-flex align-items-center mb-1">
                                                <i data-lucide="file-text" class="fs-14 me-1 text-secondary"></i>
                                                <span class="fw-semibold text-dark">Billing Address:</span>
                                                <span class="text-danger ms-1">*</span>
                                            </div>
                                            <div class="text-break text-muted fs-12 flex-grow-1" id="dispBillingAddress">
                                                <?= nl2br(htmlspecialchars($order['billing_address'] ?: '-')) ?>
                                            </div>
                                            <input type="hidden" name="billing_address" id="billing_address" value="<?= htmlspecialchars($order['billing_address']) ?>">
                                        </div>
                                    </div>

                                    <!-- Col 4: Shipping Address & Change Shipping Button -->
                                    <div class="col-lg-3 col-md-6 col-sm-12">
                                        <div class="card bg-white border p-2 h-100">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <div class="d-flex align-items-center">
                                                    <i data-lucide="truck" class="fs-14 me-1 text-secondary"></i>
                                                    <span class="fw-semibold text-dark">Shipping Address:</span>
                                                    <span class="text-danger ms-1">*</span>
                                                </div>
                                                <button type="button" class="btn btn-xs btn-outline-info py-0 px-2" id="btnChangeShipping" title="Change Shipping Address">
                                                    <i data-lucide="edit-3" class="fs-12 me-1"></i> Change
                                                </button>
                                            </div>
                                            <div class="text-break text-muted fs-12 flex-grow-1" id="dispShippingAddress">
                                                <?= nl2br(htmlspecialchars($order['shipping_address'] ?: '-')) ?>
                                            </div>
                                            <input type="hidden" name="shipping_address" id="shipping_address" value="<?= htmlspecialchars($order['shipping_address']) ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. PRODUCT SELECTION ROW (Category, Product, Brand, Order Unit, Qty, ADD button) -->
                    <div class="card border p-3 mt-3 shadow-none bg-white">
                        <div class="row g-2 align-items-end">
                            <!-- Category -->
                            <div class="col-lg-3 col-md-6 col-sm-12">
                                <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                                <select id="item_category_id" class="form-select">
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Products (with Variant & Code) -->
                            <div class="col-lg-3 col-md-6 col-sm-12">
                                <label class="form-label fw-semibold">Products <span class="text-danger">*</span></label>
                                <select id="item_product_select" class="form-select">
                                    <option value="">Select Product</option>
                                </select>
                            </div>

                            <!-- Select Brand -->
                            <div class="col-lg-2 col-md-4 col-sm-12">
                                <label class="form-label fw-semibold">Select Brand <span class="text-danger">*</span></label>
                                <select id="item_brand_id" class="form-select">
                                    <option value="">Select Brand</option>
                                    <?php foreach ($brands as $b): ?>
                                        <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Select Order Unit (Customer / Sales Unit) -->
                            <div class="col-lg-2 col-md-4 col-sm-12">
                                <label class="form-label fw-semibold">Select Order Unit <span class="text-danger">*</span></label>
                                <select id="item_unit_id" class="form-select">
                                    <option value="">Select Order Unit</option>
                                </select>
                            </div>

                            <!-- Quantity -->
                            <div class="col-lg-1 col-md-2 col-sm-6">
                                <label class="form-label fw-semibold">Quantity <span class="text-danger">*</span></label>
                                <input type="number" step="1" min="1" id="item_qty" class="form-control integer-only-input" placeholder="Qty" value="1">
                            </div>

                            <!-- ADD Button -->
                            <div class="col-lg-1 col-md-2 col-sm-6 text-end">
                                <button type="button" class="btn btn-dark text-white w-100 fw-bold" id="btnAddItem">
                                    ADD
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- 4. TOTAL QTY & TOTAL AMOUNT BADGES -->
                    <div class="d-flex justify-content-center align-items-center gap-4 my-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="fw-bold text-dark">Total QTY</span>
                            <input type="text" id="display_total_qty" name="total_qty" class="form-control text-center bg-light fw-bold quotation-badge-qty" value="0" readonly>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="fw-bold text-dark">Total Amount</span>
                            <input type="text" id="display_total_amount" name="total_amount" class="form-control text-center bg-light fw-bold quotation-badge-amount" value="0" readonly>
                        </div>
                    </div>

                    <!-- 5. PRODUCTS ITEM TABLE (Matching Quotation Columns) -->
                    <div class="table-responsive my-2 quotation-table-scroll-container">
                        <table class="table table-bordered table-sm align-middle mb-0 quotation-items-table" id="orderItemsTable">
                            <thead class="bg-light text-center">
                                <tr>
                                    <th class="col-delete">Delete</th>
                                    <th class="col-prod-name">Product Name</th>
                                    <th class="col-brand">Brand</th>
                                    <th class="col-unit">Unit</th>
                                    <th class="col-order-qty">Order Qty</th>
                                    <th class="col-prod-desc">Product Description</th>
                                    <th class="col-hsn">HSN Code</th>
                                    <th class="col-qty-nos">Qty (in NOS)</th>
                                    <th class="col-price">Price (in INR)</th>
                                    <th class="col-dis-flat">Dis(Flat)</th>
                                    <th class="col-dis-percent">Dis(%)</th>
                                    <th class="col-rate">RATE (in INR)</th>
                                    <th class="col-amount">Amount</th>
                                    <th class="col-taxable">Taxable Amount</th>
                                    <th class="col-gst-amt">GST Amount</th>
                                    <th class="col-subtotal">Sub Total</th>
                                </tr>
                            </thead>
                            <tbody id="orderItemsBody">
                                <!-- Dynamic rows added here -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Empty state notice when no items added -->
                    <div id="noItemsNotice" class="text-center py-4 text-muted border border-top-0 rounded-bottom mb-3 bg-light">
                        <i data-lucide="shopping-cart" class="fs-24 mb-1 text-secondary"></i>
                        <div>No products added yet. Select category and product above and click <strong>ADD</strong>.</div>
                    </div>

                    <!-- 6. SUMMARY & TOTALS SECTION -->
                    <div class="row justify-content-end mt-3">
                        <div class="col-lg-5 col-md-7 col-sm-12">
                            <div class="card border shadow-none p-3 bg-light">
                                <!-- Cash Discount (%) -->
                                <div class="row align-items-center mb-2">
                                    <div class="col-6 text-end fw-semibold text-dark">
                                        Cash Discount (%)
                                    </div>
                                    <div class="col-3">
                                        <input type="number" step="0.01" min="0" max="100" name="cash_discount_percent" id="cash_discount_percent" class="form-control form-control-sm text-end" value="<?= htmlspecialchars((string)($order['cash_discount_percent'] ?? '0.00')) ?>">
                                    </div>
                                    <div class="col-3">
                                        <input type="text" name="cash_discount_amount" id="cash_discount_amount" class="form-control form-control-sm text-end bg-white" value="<?= htmlspecialchars((string)($order['cash_discount_amount'] ?? '0.00')) ?>" readonly>
                                    </div>
                                </div>

                                <!-- Additional Discount (%) -->
                                <div class="row align-items-center mb-2">
                                    <div class="col-6 text-end fw-semibold text-dark">
                                        Additional Discount (%)
                                    </div>
                                    <div class="col-3">
                                        <input type="number" step="0.01" min="0" max="100" name="additional_discount_percent" id="additional_discount_percent" class="form-control form-control-sm text-end" value="<?= htmlspecialchars((string)($order['additional_discount_percent'] ?? '0.00')) ?>">
                                    </div>
                                    <div class="col-3">
                                        <input type="text" name="additional_discount_amount" id="additional_discount_amount" class="form-control form-control-sm text-end bg-white" value="<?= htmlspecialchars((string)($order['additional_discount_amount'] ?? '0.00')) ?>" readonly>
                                    </div>
                                </div>

                                <!-- Total Taxable -->
                                <div class="row align-items-center mb-2">
                                    <div class="col-6 text-end fw-semibold text-dark">
                                        Total Taxable
                                    </div>
                                    <div class="col-6">
                                        <input type="text" name="total_taxable" id="total_taxable" class="form-control form-control-sm text-end bg-white fw-bold" value="<?= htmlspecialchars((string)($order['total_taxable'] ?? '0.00')) ?>" readonly>
                                    </div>
                                </div>

                                <!-- GST On/Off Switch -->
                                <div class="row align-items-center mb-2">
                                    <div class="col-6 text-end fw-semibold text-dark">
                                        GST On Off Switch
                                        <input type="checkbox" id="gst_on_off" name="gst_on_off" value="1" class="form-check-input ms-2" <?= (!isset($order['gst_on_off']) || $order['gst_on_off'] == 1) ? 'checked' : '' ?>>
                                    </div>
                                    <div class="col-6">
                                        <input type="text" name="total_tax" id="total_tax" class="form-control form-control-sm text-end bg-white" value="<?= htmlspecialchars((string)($order['total_tax'] ?? '0.00')) ?>" readonly>
                                    </div>
                                </div>

                                <!-- TCS On/Off Switch -->
                                <div class="row align-items-center mb-2">
                                    <div class="col-6 text-end fw-semibold text-dark">
                                        TCS On Off Switch
                                        <input type="checkbox" id="tcs_on_off" name="tcs_on_off" value="1" class="form-check-input ms-2" <?= (!empty($order['tcs_on_off'])) ? 'checked' : '' ?>>
                                    </div>
                                    <div class="col-6">
                                        <input type="text" name="tcs_amount" id="tcs_amount" class="form-control form-control-sm text-end bg-white" value="<?= htmlspecialchars((string)($order['tcs_amount'] ?? '0.00')) ?>" readonly>
                                    </div>
                                </div>

                                <!-- Round Off -->
                                <div class="row align-items-center mb-2">
                                    <div class="col-6 text-end fw-semibold text-dark">
                                        Round Off
                                    </div>
                                    <div class="col-6">
                                        <input type="text" name="round_off" id="round_off" class="form-control form-control-sm text-end bg-white" value="<?= htmlspecialchars((string)($order['round_off'] ?? '0.00')) ?>" readonly>
                                    </div>
                                </div>

                                <!-- Grand Total -->
                                <div class="row align-items-center pt-2 border-top">
                                    <div class="col-6 text-end fw-bold text-dark fs-15">
                                        Grand Total
                                    </div>
                                    <div class="col-6">
                                        <input type="text" name="grand_total" id="grand_total" class="form-control text-end bg-white fw-bold text-primary fs-15" value="<?= htmlspecialchars((string)($order['grand_total'] ?? '0.00')) ?>" readonly>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 7. TERMS & CONDITIONS & REMARKS SECTION -->
                    <div class="row g-3 mt-2">
                        <!-- Terms & Conditions (Rich Text) -->
                        <div class="col-lg-6 col-md-12">
                            <label class="form-label fw-semibold">Terms & Conditions</label>
                            <div class="quotation-editor-wrapper">
                                <div id="terms-editor" class="quotation-editor">
                                    <?= $order['terms_conditions_content'] ?>
                                </div>
                            </div>
                            <input type="hidden" name="terms_conditions_content" id="terms_conditions_content" value="<?= htmlspecialchars($order['terms_conditions_content']) ?>">
                        </div>

                        <!-- Remarks (Rich Text) -->
                        <div class="col-lg-6 col-md-12">
                            <label class="form-label fw-semibold">Remarks</label>
                            <div class="quotation-editor-wrapper">
                                <div id="remark-editor" class="quotation-editor">
                                    <?= $order['remark'] ?? '' ?>
                                </div>
                            </div>
                            <input type="hidden" name="remark" id="remark" value="<?= htmlspecialchars($order['remark'] ?? '') ?>">
                        </div>
                    </div>

                    <!-- CHANGE SHIPPING MODAL -->
                    <div class="modal fade" id="shippingModal" tabindex="-1" aria-labelledby="shippingModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header bg-light">
                                    <h5 class="modal-title fw-bold" id="shippingModalLabel"><i data-lucide="map-pin" class="fs-16 me-1"></i> Choose Shipping Address</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <div id="customerAddressesList" class="mb-2">
                                        <label class="form-label fw-semibold">Select Shipping Address:</label>
                                        <select id="selectSavedShippingDropdown" class="form-select">
                                            <option value="">-- Choose Saved Address --</option>
                                        </select>
                                    </div>
                                    <div id="noCustomerShippingNotice" class="text-muted small d-none">
                                        No saved shipping addresses found for this customer.
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                    <button type="button" class="btn btn-primary" id="btnApplyShipping">Apply Address</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Submit / Cancel / Print Bottom Controls -->
                    <div class="mt-4 pt-3 border-top d-flex justify-content-end align-items-center gap-2">
                        <?php if ($isEdit): ?>
                            <a href="<?= SITE_URL ?>channel-partner-order/print/<?= encrypt_id($id) ?>" target="_blank" class="btn btn-secondary px-3 fw-semibold">
                                <i data-lucide="printer" class="fs-16 me-1"></i> Print / PDF
                            </a>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold" id="submitBtn">
                            <span id="submitText">Submit</span>
                            <span id="submitLoader" class="spinner-border spinner-border-sm d-none"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
include BASE_PATH . '/include/footer.php';
?>

<script>
$(document).ready(function() {
    if (window.lucide) {
        lucide.createIcons();
    }

    // Initialize TomSelect dropdowns
    function initTomSelect(selector) {
        if (typeof TomSelect !== 'undefined' && $(selector).length && !$(selector)[0].tomselect) {
            return new TomSelect(selector, {
                create: false,
                plugins: ['dropdown_input'],
                sortField: [{ field: '$order' }, { field: '$score' }]
            });
        }
        return $(selector)[0]?.tomselect || null;
    }

    const customerTypeSelect = initTomSelect('#select-customer-type');
    const customerSelect = initTomSelect('#select-customer');
    const termsSelect = initTomSelect('#select-terms');
    const transportBySelect = initTomSelect('#select-transport-by');
    const transporterDetailSelect = initTomSelect('#select-transporter-detail');
    const salesExecSelect = initTomSelect('#select-sales-executive');

    // Product Row TomSelects
    const itemCategorySelect = initTomSelect('#item_category_id');
    const itemProductSelect  = initTomSelect('#item_product_select');
    const itemBrandSelect    = initTomSelect('#item_brand_id');
    const itemUnitSelect     = initTomSelect('#item_unit_id');

    // Initialize Datepickers
    if (typeof flatpickr !== 'undefined') {
        flatpickr('#order_date', { dateFormat: 'd-m-Y', allowInput: true });
        flatpickr('#po_date', { dateFormat: 'd-m-Y', allowInput: true });
        flatpickr('#max_dispatch_date', { dateFormat: 'd-m-Y', allowInput: true });
    }

    // Quill Editors Initialization
    let quillToolbarOptions = [
        [{ 'font': [] }, { 'size': [] }],
        ['bold', 'italic', 'underline', 'strike'],
        [{ 'color': [] }, { 'background': [] }],
        [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
        [{ 'list': 'ordered' }, { 'list': 'bullet' }],
        [{ 'align': [] }],
        ['link', 'clean']
    ];

    let termsQuill = null;
    let remarkQuill = null;

    if (typeof Quill !== 'undefined') {
        let termsEl = document.querySelector('#terms-editor');
        if (termsEl) {
            termsQuill = Quill.find(termsEl) || new Quill(termsEl, {
                theme: 'snow',
                modules: { toolbar: quillToolbarOptions }
            });
        }
        let remarkEl = document.querySelector('#remark-editor');
        if (remarkEl) {
            remarkQuill = Quill.find(remarkEl) || new Quill(remarkEl, {
                theme: 'snow',
                modules: { toolbar: quillToolbarOptions }
            });
        }
    }

    // Auto-populate Terms & Conditions Quill editor when terms dropdown changes
    $(document).on('change', '#select-terms', function() {
        let termsId = $(this).val();
        if (termsId) {
            $.ajax({
                url: SITE_URL + 'admin/order-history/channel-partner-order/ajax_action.php',
                type: 'GET',
                data: { action: 'get_terms_detail', terms_id: termsId },
                dataType: 'json',
                success: function(res) {
                    if (res.status && termsQuill) {
                        termsQuill.root.innerHTML = res.detail || '';
                    }
                }
            });
        }
    });

    let currentCustomerShippingList = [];
    const isEditMode = <?= $isEdit ? 'true' : 'false' ?>;
    const isFromQuotation = <?= ($quotationId > 0) ? 'true' : 'false' ?>;
    const initialTransporterDetailId = <?= (int)$order['transporter_detail_id'] ?>;
    const initialTransportById = <?= (int)$order['transport_by_id'] ?>;

    let initialCustomerId = <?= (int)($order['customer_id'] ?? 0) ?>;
    if (initialCustomerId > 0) {
        $.ajax({
            url: SITE_URL + 'admin/order-history/channel-partner-order/ajax_action.php',
            type: 'GET',
            data: { action: 'get_customer_detail', customer_id: initialCustomerId },
            dataType: 'json',
            success: function(res) {
                if (res.status && res.data && res.data.shipping_addresses) {
                    currentCustomerShippingList = res.data.shipping_addresses;
                }
            }
        });
    }

    // Load next order number (if new order)
    function fetchNextOrderNo() {
        $.ajax({
            url: SITE_URL + 'admin/order-history/channel-partner-order/ajax_action.php',
            type: 'GET',
            data: { action: 'get_next_order_no' },
            dataType: 'json',
            success: function(res) {
                if (res.status && (!isEditMode || !$('#order_no').val())) {
                    $('#order_no').val(res.order_no);
                }
            }
        });
    }

    if (!isEditMode && !$('#order_no').val()) {
        fetchNextOrderNo();
    }

    // Filter Channel Partners when Customer Type changes
    $(document).on('change', '#select-customer-type', function() {
        let typeId = $(this).val();
        $.ajax({
            url: SITE_URL + 'admin/order-history/channel-partner-order/ajax_action.php',
            type: 'GET',
            data: { action: 'get_customers_by_type', customer_type_id: typeId },
            dataType: 'json',
            success: function(res) {
                if (customerSelect) {
                    // Keep the chosen customer (e.g. from a quotation) if it is still in the list
                    let current = customerSelect.getValue();
                    let keep = !!current && res.status && Array.isArray(res.data) && res.data.some(c => String(c.id) === current);
                    customerSelect.clear(keep);
                    customerSelect.clearOptions();
                    customerSelect.addOption({ value: '', text: 'Select Channel Partner', $order: 1 });
                    let order = 2;
                    if (res.status && Array.isArray(res.data)) {
                        res.data.forEach(function(cust) {
                            customerSelect.addOption({
                                value: String(cust.id),
                                text: cust.name,
                                $order: order++
                            });
                        });
                    }
                    customerSelect.setValue(keep ? current : '', keep);
                    customerSelect.refreshOptions(false);
                }
            }
        });
    });

    // Helper function to extract plain address if given a JSON array string
    function cleanAddressText(addr) {
        if (!addr) return '';
        let s = String(addr).trim();
        if (s.startsWith('[') || s.startsWith('{')) {
            try {
                let parsed = JSON.parse(s);
                if (Array.isArray(parsed) && parsed.length > 0) {
                    return String(parsed[0]).trim();
                }
            } catch (e) {}
        }
        return s;
    }

    // Populate Customer info and addresses when Customer changes
    $(document).on('change', '#select-customer', function() {
        let customerId = $(this).val();
        if (!customerId) {
            $('#dispFirmName, #dispPersonName, #dispPhone, #dispState, #dispGstin, #dispAddress').text('-');
            $('#dispBillingAddress, #dispShippingAddress').text('-');
            $('#billing_address, #shipping_address').val('');
            currentCustomerShippingList = [];
            return;
        }

        $.ajax({
            url: SITE_URL + 'admin/order-history/channel-partner-order/ajax_action.php',
            type: 'GET',
            data: { action: 'get_customer_detail', customer_id: customerId },
            dataType: 'json',
            success: function(res) {
                if (res.status && res.data) {
                    let d = res.data;
                    $('#dispFirmName').text(d.firm_name || '-');
                    $('#dispPersonName').text(d.person_name || '-');
                    $('#dispPhone').text(d.phone || '-');
                    $('#dispState').text(d.state || '-');
                    $('#dispGstin').text(d.gstin || '-');
                    $('#dispAddress').text(d.address || '-');

                    let cleanBill = cleanAddressText(d.billing_address || d.address || '');
                    let cleanShip = cleanAddressText(d.shipping_address || (Array.isArray(d.shipping_addresses) && d.shipping_addresses.length ? d.shipping_addresses[0] : cleanBill));

                    if ((!isEditMode && !isFromQuotation) || !$('#billing_address').val().trim()) {
                        $('#dispBillingAddress').html(cleanBill ? cleanBill.replace(/\n/g, '<br>') : '-');
                        $('#billing_address').val(cleanBill);
                        if (cleanBill) {
                            $('#billing_address').valid();
                        }
                    }
                    if ((!isEditMode && !isFromQuotation) || !$('#shipping_address').val().trim()) {
                        $('#dispShippingAddress').html(cleanShip ? cleanShip.replace(/\n/g, '<br>') : '-');
                        $('#shipping_address').val(cleanShip);
                        if (cleanShip) {
                            $('#shipping_address').valid();
                        }
                    }

                    if (customerTypeSelect && d.customer_type_id && !customerTypeSelect.getValue()) {
                        customerTypeSelect.setValue(String(d.customer_type_id));
                    }

                    // Auto-select Sales Executive mapped to this customer
                    if (d.sales_officer_id && salesExecSelect && ((!isEditMode && !isFromQuotation) || !salesExecSelect.getValue())) {
                        salesExecSelect.setValue(String(d.sales_officer_id));
                    }

                    // Auto-select Transport By & Transporter Detail if available
                    if (d.transport_by_id && transportBySelect && ((!isEditMode && !isFromQuotation) || !transportBySelect.getValue())) {
                        transportBySelect.setValue(String(d.transport_by_id));
                        loadTransporters(d.transport_by_id, d.transporter_detail_id);
                    }

                    // Auto-fill Cash Discount & Additional Discount from customer if present
                    if (!isEditMode && !isFromQuotation) {
                        let cCashDisc = (d.cash_discount !== undefined && d.cash_discount !== null && parseFloat(d.cash_discount) > 0) ? parseFloat(d.cash_discount) : 0;
                        let cAddDisc = (d.additional_discount !== undefined && d.additional_discount !== null && parseFloat(d.additional_discount) > 0) ? parseFloat(d.additional_discount) : 0;
                        $('#cash_discount_percent').val(cCashDisc.toFixed(2));
                        $('#additional_discount_percent').val(cAddDisc.toFixed(2));
                        recalculateSummaryTotals();
                    }

                    currentCustomerShippingList = (d.shipping_addresses || []).map(cleanAddressText);
                }
            }
        });
    });

    // Transporter Detail dynamic loading
    function loadTransporters(transportById, selectedId) {
        if (!transportById) {
            if (transporterDetailSelect) {
                transporterDetailSelect.clear();
                transporterDetailSelect.clearOptions();
                transporterDetailSelect.addOption({ value: '', text: 'Select Transporter Detail', $order: 1 });
                transporterDetailSelect.setValue('');
                transporterDetailSelect.refreshOptions(false);
            }
            return;
        }
        $.ajax({
            url: SITE_URL + 'admin/order-history/channel-partner-order/ajax_action.php',
            type: 'GET',
            data: { action: 'get_transporter_details', transport_by_id: transportById },
            dataType: 'json',
            success: function(res) {
                if (transporterDetailSelect) {
                    transporterDetailSelect.clear();
                    transporterDetailSelect.clearOptions();
                    transporterDetailSelect.addOption({ value: '', text: 'Select Transporter Detail', $order: 1 });
                    let tOrder = 2;
                    if (res.status && Array.isArray(res.data)) {
                        res.data.forEach(function(item) {
                            transporterDetailSelect.addOption({
                                value: String(item.id),
                                text: item.name,
                                $order: tOrder++
                            });
                        });
                        if (selectedId) {
                            transporterDetailSelect.setValue(String(selectedId));
                        } else {
                            transporterDetailSelect.setValue('');
                        }
                        transporterDetailSelect.refreshOptions(false);
                    }
                }
            }
        });
    }

    $(document).on('change', '#select-transport-by', function() {
        loadTransporters($(this).val(), null);
    });

    if (initialTransportById > 0) {
        loadTransporters(initialTransportById, initialTransporterDetailId);
    }

    // Change Shipping Modal & Handler (Matching Quotation exactly)
    $('#btnChangeShipping').on('click', function() {
        let customerId = $('#select-customer').val() || initialCustomerId;
        if (!customerId) {
            showToast('Please select a customer first.', 'warning');
            return;
        }

        let currShipping = cleanAddressText($('#shipping_address').val().trim());

        if (currentCustomerShippingList && currentCustomerShippingList.length > 0) {
            $('#customerAddressesList').removeClass('d-none');
            $('#noCustomerShippingNotice').addClass('d-none');
            let optsHtml = '<option value="">-- Choose Saved Address --</option>';
            currentCustomerShippingList.forEach(function(rawAddr, idx) {
                let addr = cleanAddressText(rawAddr);
                let isSelected = (currShipping && currShipping === addr) ? ' selected' : '';
                let previewText = addr.replace(/\n/g, ' ').substring(0, 70) + (addr.length > 70 ? '...' : '');
                optsHtml += `<option value="${encodeURIComponent(addr)}"${isSelected}>Address ${idx + 1}: ${previewText}</option>`;
            });
            $('#selectSavedShippingDropdown').html(optsHtml);
        } else {
            $('#customerAddressesList').addClass('d-none');
            $('#noCustomerShippingNotice').removeClass('d-none');
        }

        let modal = new bootstrap.Modal(document.getElementById('shippingModal'));
        modal.show();
    });

    // When selecting address from modal dropdown - immediately preview
    $(document).on('change', '#selectSavedShippingDropdown', function() {
        let selectedVal = $(this).val();
        if (selectedVal) {
            let decodedAddr = decodeURIComponent(selectedVal);
            $('#shipping_address').val(decodedAddr);
            $('#dispShippingAddress').html(decodedAddr ? decodedAddr.replace(/\n/g, '<br>') : '-');
        }
    });

    $('#btnApplyShipping').on('click', function() {
        let selectedVal = $('#selectSavedShippingDropdown').val();
        if (selectedVal) {
            let decodedAddr = decodeURIComponent(selectedVal);
            $('#shipping_address').val(decodedAddr);
            $('#dispShippingAddress').html(decodedAddr ? decodedAddr.replace(/\n/g, '<br>') : '-');
            $('#shipping_address').valid();
        }
        let modalEl = document.getElementById('shippingModal');
        let modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) {
            modalInstance.hide();
        }
    });

    // ========================================================
    // PRODUCT SELECTION & ITEMS LOGIC (Identical to Quotation)
    // ========================================================
    let cachedCategoryProducts = [];
    let orderItems = [];

    // Filter products when Category changes
    $(document).on('change', '#item_category_id', function() {
        let catId = $(this).val();
        cachedCategoryProducts = [];

        if (itemProductSelect) {
            itemProductSelect.clear();
            itemProductSelect.clearOptions();
            itemProductSelect.addOption({ value: '', text: catId ? 'Loading products...' : 'Select Product', $order: 1 });
            itemProductSelect.setValue('');
            itemProductSelect.refreshOptions(false);
        }
        if (itemUnitSelect) {
            itemUnitSelect.clear();
            itemUnitSelect.clearOptions();
            itemUnitSelect.addOption({ value: '', text: 'Select Order Unit', $order: 1 });
            itemUnitSelect.setValue('');
            itemUnitSelect.refreshOptions(false);
        }

        if (!catId) {
            if (itemProductSelect) {
                itemProductSelect.clearOptions();
                itemProductSelect.addOption({ value: '', text: 'Select Product', $order: 1 });
                itemProductSelect.setValue('');
                itemProductSelect.refreshOptions(false);
            }
            return;
        }

        $.ajax({
            url: SITE_URL + 'admin/order-history/channel-partner-order/ajax_action.php',
            type: 'GET',
            data: { action: 'get_products_by_category', category_id: catId },
            dataType: 'json',
            success: function(res) {
                if (itemProductSelect) {
                    itemProductSelect.clear();
                    itemProductSelect.clearOptions();
                    itemProductSelect.addOption({ value: '', text: 'Select Product', $order: 1 });
                    let pOrder = 2;
                    if (res.status && Array.isArray(res.data) && res.data.length > 0) {
                        cachedCategoryProducts = res.data;
                        res.data.forEach(function(item) {
                            itemProductSelect.addOption({
                                value: item.key,
                                text: item.display_name,
                                $order: pOrder++
                            });
                        });
                    } else {
                        itemProductSelect.addOption({ value: '', text: 'No products found', $order: 2 });
                    }
                    itemProductSelect.setValue('');
                    itemProductSelect.refreshOptions(false);
                }
            }
        });
    });

    $(document).on('change', '#item_product_select', function() {
        let key = $(this).val();

        if (itemUnitSelect) {
            itemUnitSelect.clear();
            itemUnitSelect.clearOptions();
            itemUnitSelect.addOption({ value: '', text: 'Select Order Unit', $order: 1 });
            itemUnitSelect.setValue('');
        }

        if (!key) {
            if (itemUnitSelect) {
                itemUnitSelect.refreshOptions(false);
            }
            return;
        }

        let p = cachedCategoryProducts.find(x => x.key === key);
        if (p && itemUnitSelect && Array.isArray(p.allowed_units) && p.allowed_units.length > 0) {
            let uOrder = 2;
            let firstVal = '';
            p.allowed_units.forEach(function(u, idx) {
                if (idx === 0) firstVal = String(u.id);
                itemUnitSelect.addOption({
                    value: String(u.id),
                    text: u.name,
                    $order: uOrder++
                });
            });
            itemUnitSelect.setValue(firstVal);
            itemUnitSelect.refreshOptions(false);
        }
    });

    // ADD Item Button Handler
    $('#btnAddItem').on('click', function() {
        let pKey = $('#item_product_select').val();
        let bId = $('#item_brand_id').val();
        let uId = $('#item_unit_id').val();
        let qty = parseInt($('#item_qty').val(), 10) || 0;

        if (!pKey) {
            showToast('Please select a product.', 'warning');
            return;
        }
        if (!bId) {
            showToast('Please select a brand.', 'warning');
            return;
        }
        if (!uId) {
            showToast('Please select an order unit.', 'warning');
            return;
        }
        if (qty <= 0) {
            showToast('Please enter a valid quantity.', 'warning');
            return;
        }

        let prod = cachedCategoryProducts.find(x => x.key === pKey);
        if (!prod) {
            showToast('Product data not loaded. Please reselect category.', 'error');
            return;
        }

        let bText = $('#item_brand_id option:selected').text();
        let uText = $('#item_unit_id option:selected').text();

        let innerQty = parseFloat(prod.inner_qty) || 0;
        let qtyNos = (innerQty > 0) ? (qty * innerQty) : qty;
        let price = Math.round(parseFloat(prod.price)) || 0;
        let rate = price;
        let amount = Math.round(qty * rate);
        let taxable = amount;
        let gstAmt = Math.round((taxable * (prod.tax_percentage || 0)) / 100);
        let subTotal = taxable + gstAmt;

        let newItem = {
            id: 'item_' + Date.now() + '_' + Math.floor(Math.random() * 1000),
            item_key: pKey,
            product_id: prod.product_id,
            variant_id: prod.variant_id || 0,
            pv_id: prod.pv_id || 0,
            product_name: prod.product_name,
            variant_name: prod.variant_name || '',
            product_code: prod.product_code || '',
            display_name: prod.display_name,
            hsn_code: prod.hsn_code || '',
            brand_id: parseInt(bId),
            brand_name: bText,
            unit_id: parseInt(uId),
            unit_name: uText,
            inner_qty: innerQty,
            order_qty: qty,
            description: prod.display_name,
            qty_nos: qtyNos,
            price: price,
            dis_flat: 0,
            dis_percent: 0,
            rate: rate,
            amount: amount,
            tax_percentage: prod.tax_percentage || 0,
            taxable_amount: taxable,
            gst_amount: gstAmt,
            sub_total: subTotal
        };

        orderItems.push(newItem);
        renderOrderItems();
        calculateAllTotals();

        // Reset product row
        if (itemProductSelect) {
            itemProductSelect.setValue('');
            itemProductSelect.refreshOptions(false);
        }
        if (itemUnitSelect) {
            itemUnitSelect.clear();
            itemUnitSelect.clearOptions();
            itemUnitSelect.addOption({ value: '', text: 'Select Order Unit', $order: 1 });
            itemUnitSelect.setValue('');
            itemUnitSelect.refreshOptions(false);
        }
        $('#item_qty').val(1);
    });

    // Render Order Items Table
    function renderOrderItems() {
        let $tbody = $('#orderItemsBody');
        $tbody.empty();

        if (orderItems.length === 0) {
            $('#noItemsNotice').removeClass('d-none');
            return;
        }

        $('#noItemsNotice').addClass('d-none');

        orderItems.forEach(function(item, idx) {
            let rowHtml = `
            <tr data-id="${item.id}" data-index="${idx}">
                <!-- Delete -->
                <td class="col-delete text-center">
                    <button type="button" class="btn btn-sm btn-link text-danger p-0 btn-delete-item" title="Delete">
                        <i data-lucide="trash-2" class="fs-16"></i>
                    </button>
                    <input type="hidden" name="items[${idx}][product_id]" value="${item.product_id}">
                    <input type="hidden" name="items[${idx}][variant_id]" value="${item.variant_id}">
                    <input type="hidden" name="items[${idx}][brand_id]" value="${item.brand_id}">
                    <input type="hidden" name="items[${idx}][unit_id]" value="${item.unit_id}">
                    <input type="hidden" name="items[${idx}][product_code]" value="${item.product_code || ''}">
                    <input type="hidden" name="items[${idx}][hsn_code]" value="${item.hsn_code || ''}">
                    <input type="hidden" name="items[${idx}][tax_percentage]" value="${item.tax_percentage || 0}">
                </td>

                <!-- Product Name -->
                <td class="col-prod-name">
                    <div class="fw-semibold text-dark fs-13">${item.product_name}</div>
                    ${item.variant_name ? `<span class="badge bg-secondary-subtle text-secondary me-1 fs-11">${item.variant_name}</span>` : ''}
                    ${item.product_code ? `<small class="text-muted">(${item.product_code})</small>` : ''}
                    <div class="mt-1">
                        <span class="badge bg-light text-dark border fs-11">${parseFloat(item.tax_percentage || 0)}% GST</span>
                    </div>
                </td>

                <!-- Brand -->
                <td class="col-brand">
                    <span class="fs-12 text-secondary">${item.brand_name || '-'}</span>
                </td>

                <!-- Unit -->
                <td class="col-unit">
                    <span class="fs-12 text-secondary">${item.unit_name || '-'}</span>
                </td>

                <!-- Order Qty -->
                <td class="col-order-qty">
                    <input type="number" step="1" min="1" name="items[${idx}][order_qty]" 
                           class="form-control form-control-sm text-center item-order-qty integer-only-input" 
                           value="${Math.round(item.order_qty)}">
                </td>

                <!-- Product Description (Textarea Text Wrap) -->
                <td class="col-prod-desc">
                    <textarea name="items[${idx}][description]" 
                              class="form-control form-control-sm item-desc-textarea" 
                              rows="2" placeholder="Description">${item.description || ''}</textarea>
                </td>

                <!-- HSN Code -->
                <td class="col-hsn">
                    <input type="text" class="form-control form-control-sm bg-light" 
                           value="${item.hsn_code || ''}" readonly>
                </td>

                <!-- Qty (in NOS) -->
                <td class="col-qty-nos">
                    <input type="text" name="items[${idx}][qty_nos]" 
                           class="form-control form-control-sm text-center bg-light item-qty-nos" 
                           value="${Math.round(item.qty_nos)}" readonly>
                </td>

                <!-- Price (in INR) -->
                <td class="col-price">
                    <input type="number" step="1" name="items[${idx}][price]" 
                           class="form-control form-control-sm text-end item-price integer-only-input" 
                           value="${Math.round(item.price)}">
                </td>

                <!-- Dis(Flat) -->
                <td class="col-dis-flat">
                    <input type="number" step="1" min="0" name="items[${idx}][discount_flat]" 
                           class="form-control form-control-sm text-end item-dis-flat integer-only-input" 
                           value="${Math.round(item.dis_flat)}" ${item.dis_percent > 0 ? 'disabled' : ''}>
                </td>

                <!-- Dis(%) -->
                <td class="col-dis-percent">
                    <input type="number" step="1" min="0" max="44" name="items[${idx}][discount_percentage]" 
                           class="form-control form-control-sm text-end item-dis-percent integer-only-input" 
                           value="${Math.round(item.dis_percent)}" ${item.dis_flat > 0 ? 'disabled' : ''}>
                </td>

                <!-- RATE (in INR) -->
                <td class="col-rate">
                    <input type="text" name="items[${idx}][rate]" 
                           class="form-control form-control-sm text-end bg-light item-rate" 
                           value="${Math.round(item.rate)}" readonly>
                </td>

                <!-- Amount -->
                <td class="col-amount">
                    <input type="text" name="items[${idx}][amount]" 
                           class="form-control form-control-sm text-end bg-light item-amount" 
                           value="${Math.round(item.amount)}" readonly>
                </td>

                <!-- Taxable Amount -->
                <td class="col-taxable">
                    <input type="text" name="items[${idx}][taxable_amount]" 
                           class="form-control form-control-sm text-end bg-light item-taxable-amount" 
                           value="${Math.round(item.taxable_amount)}" readonly>
                </td>

                <!-- GST Amount -->
                <td class="col-gst-amt">
                    <input type="text" name="items[${idx}][tax_amount]" 
                           class="form-control form-control-sm text-end bg-light item-gst-amount" 
                           value="${Math.round(item.gst_amount)}" readonly>
                </td>

                <!-- Sub Total (Editable with reverse calculation) -->
                <td class="col-subtotal">
                    <input type="number" step="0.01" min="0" name="items[${idx}][sub_total]" 
                           class="form-control form-control-sm text-end item-sub-total bg-white fw-bold" 
                           value="${item.sub_total.toFixed(2)}">
                </td>
            </tr>
            `;
            $tbody.append(rowHtml);
        });

        if (window.lucide) {
            lucide.createIcons();
        }
    }

    // Delete item handler
    $(document).on('click', '.btn-delete-item', function() {
        let row = $(this).closest('tr');
        let itemId = row.data('id');
        orderItems = orderItems.filter(x => x.id !== itemId);
        renderOrderItems();
        calculateAllTotals();
    });

    // Update item description
    $(document).on('input', '.item-desc-textarea', function() {
        let row = $(this).closest('tr');
        let itemId = row.data('id');
        let item = orderItems.find(x => x.id === itemId);
        if (item) {
            item.description = $(this).val();
        }
    });

    // Reverse Calculation on Sub Total input
    $(document).on('input', '.item-sub-total', function() {
        let row = $(this).closest('tr');
        let itemId = row.data('id');
        let item = orderItems.find(x => x.id === itemId);
        if (!item) return;

        let enteredSubTotal = parseFloat($(this).val()) || 0;
        let gstOnOff = $('#gst_on_off').is(':checked');
        let taxPercent = item.tax_percentage || 0;

        let taxableAmount = 0;
        let gstAmount = 0;

        if (gstOnOff && taxPercent > 0) {
            taxableAmount = enteredSubTotal / (1 + (taxPercent / 100));
            gstAmount = enteredSubTotal - taxableAmount;
        } else {
            taxableAmount = enteredSubTotal;
            gstAmount = 0;
        }

        let orderQty = Math.round(parseFloat(item.order_qty)) || 1;
        let effectiveRate = Math.round(taxableAmount / orderQty);

        item.sub_total = enteredSubTotal;
        item.taxable_amount = taxableAmount;
        item.gst_amount = gstAmount;
        item.amount = taxableAmount;
        item.rate = effectiveRate;
        item.price = effectiveRate;
        item.dis_flat = 0;
        item.dis_percent = 0;

        row.find('.item-price').val(effectiveRate);
        row.find('.item-dis-flat').val(0).prop('disabled', false);
        row.find('.item-dis-percent').val(0).prop('disabled', false);
        row.find('.item-rate').val(effectiveRate);
        row.find('.item-amount').val(Math.round(taxableAmount));
        row.find('.item-taxable-amount').val(Math.round(taxableAmount));
        row.find('.item-gst-amount').val(Math.round(gstAmount));

        calculateAllTotals(true);
    });

    // Dynamic row calculation on qty, price, discount change
    $(document).on('input', '.item-order-qty, .item-price, .item-dis-flat, .item-dis-percent', function() {
        let row = $(this).closest('tr');
        let itemId = row.data('id');
        let item = orderItems.find(x => x.id === itemId);
        if (!item) return;

        let orderQty = Math.round(parseFloat(row.find('.item-order-qty').val())) || 0;
        let price = Math.round(parseFloat(row.find('.item-price').val())) || 0;
        let disFlat = Math.round(parseFloat(row.find('.item-dis-flat').val())) || 0;
        let disPercent = Math.round(parseFloat(row.find('.item-dis-percent').val())) || 0;

        // Mutual exclusion for flat vs percent discount
        if ($(this).hasClass('item-dis-flat')) {
            if (disFlat > 0) {
                row.find('.item-dis-percent').val(0).prop('disabled', true);
                disPercent = 0;
            } else {
                row.find('.item-dis-percent').prop('disabled', false);
            }
        } else if ($(this).hasClass('item-dis-percent')) {
            if (disPercent > 0) {
                row.find('.item-dis-flat').val(0).prop('disabled', true);
                disFlat = 0;
            } else {
                row.find('.item-dis-flat').prop('disabled', false);
            }
        }

        // 44% Max Discount Limit Validation
        let maxAllowedFlat = Math.floor((price * 44) / 100);
        if (disPercent > 44) {
            disPercent = 44;
            row.find('.item-dis-percent').val(44);
            showToast('Discount percentage cannot exceed 44%.', 'warning');
        }
        if (price > 0 && disFlat > maxAllowedFlat) {
            disFlat = maxAllowedFlat;
            row.find('.item-dis-flat').val(maxAllowedFlat);
            showToast(`Flat discount cannot exceed 44% (₹${maxAllowedFlat}).`, 'warning');
        }

        // Calculate Rate
        let rate = price;
        if (disFlat > 0) {
            rate = Math.max(0, price - disFlat);
        } else if (disPercent > 0) {
            let discountVal = (price * disPercent) / 100;
            rate = Math.max(0, price - discountVal);
        }
        rate = Math.round(rate);

        let qtyNos = (item.inner_qty > 0) ? (orderQty * item.inner_qty) : orderQty;
        qtyNos = Math.round(qtyNos);

        let amount = Math.round(orderQty * rate);
        let taxable = amount;

        let gstOnOff = $('#gst_on_off').is(':checked');
        let gstAmt = 0;
        if (gstOnOff && item.tax_percentage > 0) {
            gstAmt = (taxable * item.tax_percentage) / 100;
        }
        let subTotal = taxable + gstAmt;

        item.order_qty = orderQty;
        item.qty_nos = qtyNos;
        item.price = price;
        item.dis_flat = disFlat;
        item.dis_percent = disPercent;
        item.rate = rate;
        item.amount = amount;
        item.taxable_amount = taxable;
        item.gst_amount = gstAmt;
        item.sub_total = subTotal;

        row.find('.item-qty-nos').val(qtyNos);
        row.find('.item-rate').val(rate);
        row.find('.item-amount').val(amount);
        row.find('.item-taxable-amount').val(taxable);
        row.find('.item-gst-amount').val(Math.round(gstAmt));
        row.find('.item-sub-total').val(subTotal.toFixed(2));

        calculateAllTotals();
    });

    // Grand Totals and Summary Calculation
    function calculateAllTotals(skipSubTotalDomUpdate = false) {
        let totalQty = 0;
        let totalAmount = 0;
        let totalTaxable = 0;
        let totalGst = 0;
        let gstOnOff = $('#gst_on_off').is(':checked');

        orderItems.forEach(function(item) {
            totalQty += item.order_qty;
            totalAmount += item.amount;
            totalTaxable += item.taxable_amount;

            let gst = 0;
            if (gstOnOff && item.tax_percentage > 0) {
                gst = (item.taxable_amount * item.tax_percentage) / 100;
            }
            item.gst_amount = gst;
            item.sub_total = item.taxable_amount + gst;
            totalGst += gst;

            if (!skipSubTotalDomUpdate) {
                let row = $(`#orderItemsTable tr[data-id="${item.id}"]`);
                if (row.length) {
                    row.find('.item-gst-amount').val(Math.round(gst));
                    row.find('.item-sub-total').val(item.sub_total.toFixed(2));
                }
            }
        });

        // Cash Discount & Additional Discount
        let cashDisPercent = parseFloat($('#cash_discount_percent').val()) || 0;
        let cashDisAmount = (totalTaxable * cashDisPercent) / 100;
        $('#cash_discount_amount').val(cashDisAmount.toFixed(2));

        let addDisPercent = parseFloat($('#additional_discount_percent').val()) || 0;
        let addDisAmount = (totalTaxable * addDisPercent) / 100;
        $('#additional_discount_amount').val(addDisAmount.toFixed(2));

        let finalTaxable = Math.max(0, totalTaxable - cashDisAmount - addDisAmount);

        // Recompute GST on final taxable if discounts applied
        let effectiveGst = 0;
        if (gstOnOff && totalTaxable > 0) {
            let discountRatio = finalTaxable / totalTaxable;
            effectiveGst = totalGst * discountRatio;
        }

        // TCS on/off
        let tcsOnOff = $('#tcs_on_off').is(':checked');
        let tcsAmount = 0;
        if (tcsOnOff) {
            tcsAmount = (finalTaxable + effectiveGst) * 0.001; // Standard 0.1% TCS
        }
        $('#tcs_amount').val(tcsAmount.toFixed(2));

        let netBeforeRound = finalTaxable + effectiveGst + tcsAmount;
        let grandTotal = Math.round(netBeforeRound);
        let roundOff = grandTotal - netBeforeRound;

        // Update displays
        $('#display_total_qty').val(Math.round(totalQty));
        $('#display_total_amount').val(Math.round(totalAmount));
        $('#total_taxable').val(finalTaxable.toFixed(2));
        $('#total_tax').val(effectiveGst.toFixed(2));
        $('#round_off').val(roundOff.toFixed(2));
        $('#grand_total').val(grandTotal.toFixed(2));
    }

    // Block decimals on integer-only inputs
    $(document).on('keydown', '.integer-only-input', function(e) {
        if (e.key === '.' || e.key === ',' || e.key === 'e' || e.key === 'E' || e.key === '+' || e.key === '-') {
            e.preventDefault();
            return false;
        }
    });

    $(document).on('input paste', '.integer-only-input', function() {
        let el = this;
        setTimeout(function() {
            let val = $(el).val();
            if (val !== undefined && val !== null && val !== '') {
                let cleaned = String(val).replace(/[^0-9]/g, '');
                if (val !== cleaned) {
                    $(el).val(cleaned);
                    $(el).trigger('input');
                }
            }
        }, 0);
    });

    // Trigger calculation on discount, gst or tcs switch change
    $(document).on('input change', '#cash_discount_percent, #additional_discount_percent, #gst_on_off, #tcs_on_off', function() {
        calculateAllTotals();
    });

    // Pre-populate order items in edit mode
    <?php if (!empty($existingItems)): ?>
    const rawExistingItems = <?= json_encode($existingItems, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    if (Array.isArray(rawExistingItems)) {
        rawExistingItems.forEach(function(row) {
            let itemKey = row.variant_id > 0 ? (row.product_id + '_' + row.variant_id) : String(row.product_id);
            orderItems.push({
                id: 'item_' + row.id,
                item_key: itemKey,
                product_id: parseInt(row.product_id) || 0,
                variant_id: parseInt(row.variant_id) || 0,
                pv_id: parseInt(row.pv_id) || 0,
                product_name: row.product_name || '',
                variant_name: row.variant_name || '',
                product_code: row.pv_product_code || row.product_code || '',
                display_name: row.product_name + (row.variant_name ? ' (' + row.variant_name + ')' : ''),
                hsn_code: row.hsn_code || '',
                brand_id: parseInt(row.brand_id) || 0,
                brand_name: row.brand_name || '',
                unit_id: parseInt(row.unit_id) || 0,
                unit_name: row.unit_name || '',
                inner_qty: parseFloat(row.pv_inner_qty) || 0,
                order_qty: parseFloat(row.order_qty || row.qty) || 0,
                description: row.description || '',
                qty_nos: parseFloat(row.qty_nos || row.qty) || 0,
                price: parseFloat(row.price || row.rate) || 0,
                dis_flat: parseFloat(row.discount_flat) || 0,
                dis_percent: parseFloat(row.discount_percentage) || 0,
                rate: parseFloat(row.rate) || 0,
                amount: parseFloat(row.amount) || 0,
                tax_percentage: parseFloat(row.tax_percentage) || 0,
                taxable_amount: parseFloat(row.taxable_amount) || 0,
                gst_amount: parseFloat(row.tax_amount) || 0,
                sub_total: parseFloat(row.sub_total) || 0
            });
        });
        renderOrderItems();
        calculateAllTotals();
    }
    <?php endif; ?>

    // Form Validation and Submission
    let validationRules = {
        customer_type_id: { required: true },
        customer_id: { required: true },
        order_no: { required: true },
        order_date: { required: true },
        transport_by_id: { required: true },
        transporter_detail_id: { required: true },
        delivery: { required: true },
        terms_condition_id: { required: true },
        sales_executive_id: { required: true },
        billing_address: { required: true },
        shipping_address: { required: true }
    };

    let validationMessages = {
        customer_type_id: { required: "Please select customer type" },
        customer_id: { required: "Please select customer" },
        order_no: { required: "Order number is required" },
        order_date: { required: "Please select order date" },
        transport_by_id: { required: "Please select transport by" },
        transporter_detail_id: { required: "Please select transporter detail" },
        delivery: { required: "Please select delivery option" },
        terms_condition_id: { required: "Please select terms & condition" },
        sales_executive_id: { required: "Please select sales executive" },
        billing_address: { required: "Billing address is required" },
        shipping_address: { required: "Shipping address is required" }
    };

    $("#orderForm").validate({
        rules: validationRules,
        messages: validationMessages,
        errorElement: "span",
        errorClass: "validation-error text-danger",
        ignore: ':hidden:not(#select-customer-type, #select-customer, #select-transport-by, #select-transporter-detail, #select-terms, #select-sales-executive, #order_no, #order_date, #billing_address, #shipping_address)',
        errorPlacement: function(error, element) {
            if (element.attr('name') === 'delivery') {
                error.insertAfter(element.closest('.d-flex'));
            } else if (element.attr('name') === 'billing_address') {
                error.insertAfter($('#dispBillingAddress'));
            } else if (element.attr('name') === 'shipping_address') {
                error.insertAfter($('#dispShippingAddress'));
            } else if (element.hasClass('form-select') && element[0].tomselect) {
                error.insertAfter($(element[0].tomselect.wrapper));
            } else if (element.closest('.input-group').length) {
                error.insertAfter(element.closest('.input-group'));
            } else {
                error.insertAfter(element);
            }
        },
        submitHandler: function(form) {
            if (termsQuill) {
                let termsHtml = termsQuill.root.innerHTML;
                if (termsQuill.getText().trim().length === 0 && !termsHtml.includes('<img')) {
                    termsHtml = '';
                }
                $('#terms_conditions_content').val(termsHtml);
            }
            if (remarkQuill) {
                let remarkHtml = remarkQuill.root.innerHTML;
                if (remarkQuill.getText().trim().length === 0 && !remarkHtml.includes('<img')) {
                    remarkHtml = '';
                }
                $('#remark').val(remarkHtml);
            }

            if (orderItems.length === 0) {
                showToast('Please add at least one product item to the order.', 'warning');
                return false;
            }

            // Check discount constraints <= 44%
            let hasExcessDiscount = false;
            $('#orderItemsTable tbody tr').each(function() {
                let row = $(this);
                let price = Math.round(parseFloat(row.find('.item-price').val())) || 0;
                let disFlat = Math.round(parseFloat(row.find('.item-dis-flat').val())) || 0;
                let disPercent = Math.round(parseFloat(row.find('.item-dis-percent').val())) || 0;
                let maxAllowedFlat = Math.floor((price * 44) / 100);

                if (disPercent > 44) {
                    showToast('Discount percentage cannot exceed 44%.', 'error');
                    row.find('.item-dis-percent').focus();
                    hasExcessDiscount = true;
                    return false;
                }
                if (price > 0 && disFlat > maxAllowedFlat) {
                    showToast(`Flat discount cannot exceed 44% (₹${maxAllowedFlat}).`, 'error');
                    row.find('.item-dis-flat').focus();
                    hasExcessDiscount = true;
                    return false;
                }
            });

            if (hasExcessDiscount) {
                return false;
            }

            let $disabledDiscounts = $(form).find('.item-dis-flat:disabled, .item-dis-percent:disabled');
            $disabledDiscounts.prop('disabled', false);

            let formData = new FormData(form);
            $disabledDiscounts.prop('disabled', true);

            let $btn = $('#submitBtn');
            let $loader = $('#submitLoader');
            let $text = $('#submitText');
            let origText = $text.text();

            $.ajax({
                url: $(form).attr('action'),
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                beforeSend: function() {
                    $btn.prop('disabled', true);
                    $loader.removeClass('d-none');
                    $text.text('Saving...');
                },
                success: function(res) {
                    if (res.status === true) {
                        showToast(res.message, 'success');
                        setTimeout(function() {
                            window.location.href = SITE_URL + 'channel-partner-order';
                        }, 800);
                    } else {
                        showToast(res.message || 'Error occurred while saving.', 'error');
                        $btn.prop('disabled', false);
                        $loader.addClass('d-none');
                        $text.text(origText);
                    }
                },
                error: function(xhr, status, error) {
                    showToast('Server connection failed: ' + error, 'error');
                    $btn.prop('disabled', false);
                    $loader.addClass('d-none');
                    $text.text(origText);
                }
            });
            return false;
        }
    });

    $('#select-customer-type, #select-customer, #select-transport-by, #select-transporter-detail, #select-terms, #select-sales-executive').on('change', function() {
        if ($(this).val()) {
            $(this).valid();
        }
    });

    $('input[name="delivery"]').on('change', function() {
        if ($(this).val()) {
            $('input[name="delivery"]').valid();
        }
    });
});
</script>
</body>
</html>
