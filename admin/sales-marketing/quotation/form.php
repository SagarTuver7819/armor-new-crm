<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

$pageNm = 'Quotation';
$tbl = 'quotation';

$id = isset($_GET['id']) ? decrypt_id($_GET['id']) : 0;
$isEdit = $id > 0;

$preselectedCustomerId = 0;
if (!$isEdit && isset($_GET['customer_id'])) {
    $rawCId = $_GET['customer_id'];
    $decCId = decrypt_id($rawCId);
    $preselectedCustomerId = ($decCId > 0) ? $decCId : (int)$rawCId;
}

$quotation = [
    'id'                    => 0,
    'customer_type_id'      => '',
    'customer_id'           => $preselectedCustomerId ?: '',
    'quotation_no'          => '',
    'quotation_date'        => date('d-m-Y'),
    'vendor_rfq_no'         => '',
    'tender_code'           => '',
    'tender_no'             => '',
    'terms_condition_id'    => '',
    'transport_by_id'       => '',
    'transporter_detail_id' => '',
    'delivery'              => 'Door',
    'sales_executive_id'    => '',
    'shipping_address'      => '',
    'billing_address'       => '',
    'attachment'            => '',
    'cash_discount_percent'     => '0.00',
    'cash_discount_amount'      => '0.00',
    'additional_discount_percent' => '0.00',
    'additional_discount_amount' => '0.00',
    'total_taxable'             => '0.00',
    'sub_total'                 => '0.00',
    'total_tax'                 => '0.00',
    'grand_total'               => '0.00',
    'remark'                    => '',
    'terms_conditions_content'  => '',
    'regards'                   => 'admin'
];

$customerInfo = [
    'firm_name'   => '',
    'person_name' => '',
    'phone'       => '',
    'address'     => '',
    'state'       => '',
    'gstin'       => '',
    'total_count' => 0,
    'monthly_count' => 0
];

if ($isEdit) {
    $quotationData = db_row("SELECT * FROM $tbl WHERE id = $id LIMIT 1");
    if (!$quotationData) {
        die($pageNm . ' not found.');
    }
    $quotation = array_merge($quotation, $quotationData);
    if (!empty($quotation['quotation_date'])) {
        $quotation['quotation_date'] = date('d-m-Y', strtotime($quotation['quotation_date']));
    }

    $hasOrderRow = db_row("SELECT id FROM orders WHERE quotation_id = $id LIMIT 1");
    $hasOrder = !empty($hasOrderRow['id']);

    // Fetch customer details if exists
    if (!empty($quotation['customer_id'])) {
        $cRow = db_row("SELECT c.*, s.name as state_name FROM customer c LEFT JOIN state s ON s.id = c.state_id WHERE c.id = " . (int)$quotation['customer_id']);
        if ($cRow) {
            $customerInfo['firm_name'] = $cRow['firm_name'] ?? '';
            $customerInfo['person_name'] = $cRow['person_name'] ?? '';
            $customerInfo['phone'] = $cRow['mobile_no'] ?? '';
            $customerInfo['address'] = $cRow['address'] ?? '';
            $customerInfo['state'] = $cRow['state_name'] ?? '';
            $customerInfo['gstin'] = $cRow['gst_no'] ?? '';

            $cId = (int)$quotation['customer_id'];
            $tot = db_row("SELECT COUNT(*) as cnt FROM quotation WHERE customer_id = $cId AND status IN (1, 2)");
            $customerInfo['total_count'] = (int)($tot['cnt'] ?? 0);

            $currM = date('Y-m');
            $mon = db_row("SELECT COUNT(*) as cnt FROM quotation WHERE customer_id = $cId AND status IN (1, 2) AND DATE_FORMAT(quotation_date, '%Y-%m') = '$currM'");
            $customerInfo['monthly_count'] = (int)($mon['cnt'] ?? 0);

            // Count shipping addresses
            $initShipCount = 0;
            if (!empty($cRow['shipping_address'])) {
                $decInitShip = json_decode($cRow['shipping_address'], true);
                if (is_array($decInitShip)) {
                    $initShipCount = count(array_filter(array_map('trim', $decInitShip)));
                } else {
                    $initShipCount = trim($cRow['shipping_address']) !== '' ? 1 : 0;
                }
            }
            $customerInfo['shipping_count'] = $initShipCount;
        }
    }

    // Fetch existing items for edit mode with product, variant, brand, unit names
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
                              WHERE qi.quotation_id = $id
                              ORDER BY qi.id ASC");
} else {
    $existingItems = [];

    // Pre-populate customer details if customer_id was passed in URL (e.g. from customer list "Generate Quotation")
    if ($preselectedCustomerId > 0) {
        $cRow = db_row("SELECT c.*, s.name as state_name FROM customer c LEFT JOIN state s ON s.id = c.state_id WHERE c.id = " . (int)$preselectedCustomerId);
        if ($cRow) {
            $quotation['customer_type_id']      = $cRow['customer_type_id'] ?? '';
            $quotation['sales_executive_id']    = $cRow['sales_officer_id'] ?? '';
            $quotation['transport_by_id']       = $cRow['transport_by_id'] ?? '';
            $quotation['transporter_detail_id'] = $cRow['transporter_detail_id'] ?? '';
            $quotation['billing_address']       = $cRow['billing_address'] ?? ($cRow['address'] ?? '');

            // Decode shipping address
            $sAddrs = [];
            if (!empty($cRow['shipping_address'])) {
                $decoded = json_decode($cRow['shipping_address'], true);
                if (is_array($decoded)) {
                    $sAddrs = array_filter(array_map('trim', $decoded));
                } else {
                    $sAddrs = [trim($cRow['shipping_address'])];
                }
            }
            $quotation['shipping_address'] = !empty($sAddrs) ? reset($sAddrs) : ($cRow['address'] ?? '');

            $customerInfo['firm_name']   = $cRow['firm_name'] ?? '';
            $customerInfo['person_name'] = $cRow['person_name'] ?? '';
            $customerInfo['phone']       = $cRow['mobile_no'] ?? '';
            $customerInfo['address']     = $cRow['address'] ?? '';
            $customerInfo['state']       = $cRow['state_name'] ?? '';
            $customerInfo['gstin']       = $cRow['gst_no'] ?? '';

            $tot = db_row("SELECT COUNT(*) as cnt FROM quotation WHERE customer_id = $preselectedCustomerId AND status IN (1, 2)");
            $customerInfo['total_count'] = (int)($tot['cnt'] ?? 0);

            $currM = date('Y-m');
            $mon = db_row("SELECT COUNT(*) as cnt FROM quotation WHERE customer_id = $preselectedCustomerId AND status IN (1, 2) AND DATE_FORMAT(quotation_date, '%Y-%m') = '$currM'");
            $customerInfo['monthly_count'] = (int)($mon['cnt'] ?? 0);
            $customerInfo['shipping_count'] = count($sAddrs);
        }
    }
}

// Master Dropdowns
$customerTypes    = db_rows("SELECT id, name FROM customer_type WHERE status = 1 ORDER BY id ASC");
$termsConditions  = db_rows("SELECT id, name FROM terms_condition WHERE status = 1 ORDER BY id ASC");
$transportBys     = db_rows("SELECT id, name FROM transport_by WHERE status = 1 ORDER BY id ASC");
$salesExecutives  = db_rows("SELECT u.id, u.name 
                             FROM users u 
                             LEFT JOIN designation d ON d.id = u.designation_id 
                             WHERE u.status = 1 
                             ORDER BY u.name ASC");

$categories       = db_rows("SELECT id, name FROM category WHERE status = 1 ORDER BY name ASC");
$brands           = db_rows("SELECT id, name FROM brand WHERE status = 1 ORDER BY name ASC");

// Customers initially (active ones)
$customers = db_rows("SELECT id, firm_name, person_name, customer_type_id FROM customer WHERE status = 1 ORDER BY firm_name ASC");

include BASE_PATH . '/include/header.php';

$requiredAction = $isEdit ? 'updates' : 'adds';
checkPermissionOrDeny('quotation', $requiredAction);

$breadcrumbType = 'form';
$parentUrl = SITE_URL . 'quotation';
include BASE_PATH . '/component/breadcrumb.php';
?>
<link rel="stylesheet" href="<?= SITE_URL ?>assets/libs/quill/quill.snow.css">

<div class="row g-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form id="quotationForm" method="POST" action="<?= SITE_URL ?>admin/sales-marketing/quotation/store.php" enctype="multipart/form-data">
                    <input type="hidden" name="id" value="<?= $id ?>">

                    <!-- 1. INPUT FIELDS GRID (col-lg-3 col-md-3) -->
                    <div class="row g-3">
                        <!-- Select Customer Type -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label fw-semibold">Select Customer Type <span class="text-danger">*</span></label>
                                <select name="customer_type_id" id="select-customer-type" class="form-select">
                                    <option value="">Select Customer Type</option>
                                    <?php foreach ($customerTypes as $ct): ?>
                                        <option value="<?= $ct['id'] ?>" <?= ((int)$ct['id'] === (int)$quotation['customer_type_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($ct['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Select Customer -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label fw-semibold">Select Customer <span class="text-danger">*</span></label>
                                <select name="customer_id" id="select-customer" class="form-select" required>
                                    <option value="">Select Customer</option>
                                    <?php foreach ($customers as $c): ?>
                                        <?php
                                        $disp = !empty($c['firm_name']) ? $c['firm_name'] : $c['person_name'];
                                        if (!empty($c['person_name']) && $c['firm_name'] !== $c['person_name']) {
                                            $disp .= ' (' . $c['person_name'] . ')';
                                        }
                                        ?>
                                        <option value="<?= $c['id'] ?>"
                                            data-type="<?= $c['customer_type_id'] ?>"
                                            <?= ((int)$c['id'] === (int)$quotation['customer_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($disp) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Quotation No -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label fw-semibold">Quotation No. <span class="text-danger">*</span></label>
                                <input type="text" name="quotation_no" id="quotation_no" class="form-control bg-light"
                                    value="<?= htmlspecialchars($quotation['quotation_no']) ?>" readonly required>
                            </div>
                        </div>

                        <!-- Quotation Date -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label fw-semibold">Quotation Date <span class="text-danger">*</span></label>
                                <input type="text" name="quotation_date" id="quotation_date" class="form-control"
                                    value="<?= htmlspecialchars($quotation['quotation_date']) ?>" placeholder="DD-MM-YYYY" required>
                            </div>
                        </div>

                        <!-- Vendor No / RFQ No -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label">Vendor No / RFQ No</label>
                                <input type="text" name="vendor_rfq_no" id="vendor_rfq_no" class="form-control"
                                    value="<?= htmlspecialchars($quotation['vendor_rfq_no']) ?>" placeholder="vendor no / rfq no">
                            </div>
                        </div>

                        <!-- Tender Code -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label">Tender Code</label>
                                <input type="text" name="tender_code" id="tender_code" class="form-control"
                                    value="<?= htmlspecialchars($quotation['tender_code']) ?>" placeholder="Tender Code">
                            </div>
                        </div>

                        <!-- Tender No -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label">Tender No</label>
                                <input type="text" name="tender_no" id="tender_no" class="form-control"
                                    value="<?= htmlspecialchars($quotation['tender_no']) ?>" placeholder="Tender No">
                            </div>
                        </div>

                        <!-- Transport By -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label fw-semibold">Transport By <span class="text-danger">*</span></label>
                                <select name="transport_by_id" id="select-transport-by" class="form-select">
                                    <option value="">Select Transport By</option>
                                    <?php foreach ($transportBys as $tb): ?>
                                        <option value="<?= $tb['id'] ?>" <?= ((int)$tb['id'] === (int)$quotation['transport_by_id']) ? 'selected' : '' ?>>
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
                                        <input class="form-check-input" type="radio" name="delivery" id="deliveryDoor" value="Door" <?= ((string)($quotation['delivery'] ?? '') === 'Door') ? 'checked' : '' ?> required>
                                        <label class="form-check-label" for="deliveryDoor">Door</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="delivery" id="deliveryGodown" value="Godown" <?= ((string)($quotation['delivery'] ?? '') === 'Godown') ? 'checked' : '' ?> required>
                                        <label class="form-check-label" for="deliveryGodown">Godown</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Select Terms & Condition -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label fw-semibold">Select Terms & Condition <span class="text-danger">*</span></label>
                                <select name="terms_condition_id" id="select-terms" class="form-select">
                                    <option value="">Select Terms & Condition</option>
                                    <?php foreach ($termsConditions as $tc): ?>
                                        <option value="<?= $tc['id'] ?>" <?= ((int)$tc['id'] === (int)$quotation['terms_condition_id']) ? 'selected' : '' ?>>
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
                                        <option value="<?= $se['id'] ?>" <?= ((int)$se['id'] === (int)$quotation['sales_executive_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($se['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Add Attachment / Select Image -->
                        <div class="col-lg-3 col-md-3 col-sm-12">
                            <div class="mb-2">
                                <label class="form-label fw-semibold">Add Attachment <small class="text-muted fw-normal">(Select Image / PDF)</small></label>
                                <div class="input-group">
                                    <input type="text" class="form-control bg-light" id="attachmentDisplay"
                                        value="<?= !empty($quotation['attachment']) ? htmlspecialchars($quotation['attachment']) : '' ?>"
                                        placeholder="No File Selected" readonly>
                                    <input type="file" name="attachment" id="attachmentInput" class="d-none" accept="image/*,application/pdf">
                                    <input type="hidden" name="remove_attachment" id="remove_attachment" value="0">
                                    <button class="btn btn-select-file px-3" type="button" id="selectAttachmentBtn">
                                        SELECT FILE
                                    </button>
                                </div>
                                <?php
                                $hasExistingAttachment = !empty($quotation['attachment']) && file_exists(BASE_PATH . '/uploads/quotation/' . $quotation['attachment']);
                                $existingAttachmentUrl = $hasExistingAttachment ? SITE_URL . 'uploads/quotation/' . $quotation['attachment'] : '';
                                $isPdf = $hasExistingAttachment && strtolower(pathinfo($quotation['attachment'], PATHINFO_EXTENSION)) === 'pdf';
                                ?>
                                <div id="attachmentPreviewContainer" class="image-preview-wrapper <?= $hasExistingAttachment ? '' : 'd-none' ?>">
                                    <img id="attachmentPreviewImg" src="<?= (!$isPdf && $hasExistingAttachment) ? $existingAttachmentUrl : '' ?>"
                                        alt="Preview" class="image-preview-thumb <?= $isPdf ? 'd-none' : '' ?>">
                                    <div id="attachmentPdfPreview" class="d-inline-flex align-items-center gap-1 p-2 bg-light border rounded <?= $isPdf ? '' : 'd-none' ?>">
                                        <i data-lucide="file-text" class="fs-18 text-danger"></i>
                                        <a href="<?= $existingAttachmentUrl ?>" target="_blank" class="small text-dark fw-semibold text-decoration-underline" id="attachmentPdfLink">View PDF</a>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-danger btn-remove-preview" id="removeAttachmentBtn" title="Remove attachment">
                                        <i data-lucide="x" class="fs-12"></i>
                                    </button>
                                </div>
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
                                    <!-- Col 1: Customer Company Name, Company Owner Name, Phone -->
                                    <div class="col-lg-3 col-md-6 col-sm-12">
                                        <div class="d-flex flex-column gap-2">
                                            <div>
                                                <span class="fw-medium text-dark d-block">Customer Company Name:</span>
                                                <span class="text-break" id="dispFirmName"><?= htmlspecialchars($customerInfo['firm_name'] ?: '-') ?></span>
                                            </div>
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
                                                <?= nl2br(htmlspecialchars($quotation['billing_address'] ?: '-')) ?>
                                            </div>
                                            <input type="hidden" name="billing_address" id="billing_address" value="<?= htmlspecialchars($quotation['billing_address']) ?>">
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
                                                <?php $hasMultiShipping = !empty($customerInfo['shipping_count']) && (int)$customerInfo['shipping_count'] > 1; ?>
                                                <button type="button" class="btn btn-xs btn-outline-info py-0 px-2 <?= $hasMultiShipping ? '' : 'd-none' ?>" id="btnChangeShipping" title="Change Shipping Address">
                                                    <i data-lucide="edit-3" class="fs-12 me-1"></i> Change
                                                </button>
                                            </div>
                                            <div class="text-break text-muted fs-12 flex-grow-1" id="dispShippingAddress">
                                                <?= nl2br(htmlspecialchars($quotation['shipping_address'] ?: '-')) ?>
                                            </div>
                                            <input type="hidden" name="shipping_address" id="shipping_address" value="<?= htmlspecialchars($quotation['shipping_address']) ?>">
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

                    <!-- 5. PRODUCTS ITEM TABLE (Matching Screenshot Columns) -->
                    <div class="table-responsive my-2 quotation-table-scroll-container">
                        <table class="table table-bordered table-sm align-middle mb-0 quotation-items-table" id="quotationItemsTable">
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
                            <tbody id="quotationItemsBody">
                                <!-- Dynamic rows added here -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Empty state notice when no items added -->
                    <div id="noItemsNotice" class="text-center py-4 text-muted border border-top-0 rounded-bottom mb-3 bg-light">
                        <i data-lucide="shopping-cart" class="fs-24 mb-1 text-secondary"></i>
                        <div>No products added yet. Select category and product above and click <strong>ADD</strong>.</div>
                    </div>

                    <!-- 6. SUMMARY & TOTALS SECTION (Right aligned as per screenshot) -->
                    <div class="row justify-content-end mt-3">
                        <div class="col-lg-5 col-md-7 col-sm-12">
                            <div class="card border shadow-none p-3 bg-light">
                                <!-- Cash Discount (%) -->
                                <div class="row align-items-center mb-2">
                                    <div class="col-6 text-end fw-semibold text-dark">
                                        Cash Discount (%)
                                    </div>
                                    <div class="col-3">
                                        <input type="number" step="0.01" min="0" max="100" name="cash_discount_percent" id="cash_discount_percent" class="form-control form-control-sm text-end" value="<?= htmlspecialchars((string)($quotation['cash_discount_percent'] ?? '0.00')) ?>">
                                    </div>
                                    <div class="col-3">
                                        <input type="text" name="cash_discount_amount" id="cash_discount_amount" class="form-control form-control-sm text-end bg-white" value="<?= htmlspecialchars((string)($quotation['cash_discount_amount'] ?? '0.00')) ?>" readonly>
                                    </div>
                                </div>

                                <!-- Additional Discount (%) -->
                                <div class="row align-items-center mb-2">
                                    <div class="col-6 text-end fw-semibold text-dark">
                                        Additional Discount (%)
                                    </div>
                                    <div class="col-3">
                                        <input type="number" step="0.01" min="0" max="100" name="additional_discount_percent" id="additional_discount_percent" class="form-control form-control-sm text-end" value="<?= htmlspecialchars((string)($quotation['additional_discount_percent'] ?? '0.00')) ?>">
                                    </div>
                                    <div class="col-3">
                                        <input type="text" name="additional_discount_amount" id="additional_discount_amount" class="form-control form-control-sm text-end bg-white" value="<?= htmlspecialchars((string)($quotation['additional_discount_amount'] ?? '0.00')) ?>" readonly>
                                    </div>
                                </div>

                                <!-- Total Taxable -->
                                <div class="row align-items-center mb-2">
                                    <div class="col-6 text-end fw-semibold text-dark">
                                        Total Taxable
                                    </div>
                                    <div class="col-6">
                                        <input type="text" name="total_taxable" id="total_taxable" class="form-control form-control-sm text-end bg-white fw-bold" value="0.00" readonly>
                                    </div>
                                </div>

                                <!-- GST On/Off Switch -->
                                <div class="row align-items-center mb-2">
                                    <div class="col-6 text-end fw-semibold text-dark">
                                        GST On Off Switch
                                        <input type="checkbox" id="gst_on_off" name="gst_on_off" value="1" class="form-check-input ms-2" checked>
                                    </div>
                                    <div class="col-6">
                                        <input type="text" name="total_tax" id="total_tax" class="form-control form-control-sm text-end bg-white" value="0.00" readonly>
                                    </div>
                                </div>

                                <!-- TCS On/Off Switch -->
                                <div class="row align-items-center mb-2">
                                    <div class="col-6 text-end fw-semibold text-dark">
                                        TCS On Off Switch
                                        <input type="checkbox" id="tcs_on_off" name="tcs_on_off" value="1" class="form-check-input ms-2">
                                    </div>
                                    <div class="col-6">
                                        <input type="text" name="tcs_amount" id="tcs_amount" class="form-control form-control-sm text-end bg-white" value="0.00" readonly>
                                    </div>
                                </div>

                                <!-- Round Off -->
                                <div class="row align-items-center mb-2">
                                    <div class="col-6 text-end fw-semibold text-dark">
                                        Round Off
                                    </div>
                                    <div class="col-6">
                                        <input type="text" name="round_off" id="round_off" class="form-control form-control-sm text-end bg-white" value="0.00" readonly>
                                    </div>
                                </div>

                                <!-- Grand Total -->
                                <div class="row align-items-center pt-2 border-top">
                                    <div class="col-6 text-end fw-bold text-dark fs-15">
                                        Grand Total
                                    </div>
                                    <div class="col-6">
                                        <input type="text" name="grand_total" id="grand_total" class="form-control text-end bg-white fw-bold text-primary fs-15" value="0.00" readonly>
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
                                    <?= $quotation['terms_conditions_content'] ?>
                                </div>
                            </div>
                            <input type="hidden" name="terms_conditions_content" id="terms_conditions_content" value="<?= htmlspecialchars($quotation['terms_conditions_content']) ?>">
                        </div>

                        <!-- Remarks (Rich Text) -->
                        <div class="col-lg-6 col-md-12">
                            <label class="form-label fw-semibold">Remarks</label>
                            <div class="quotation-editor-wrapper">
                                <div id="remark-editor" class="quotation-editor">
                                    <?= $quotation['remark'] ?? '' ?>
                                </div>
                            </div>
                            <input type="hidden" name="remark" id="remark" value="<?= htmlspecialchars($quotation['remark'] ?? '') ?>">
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
                                        <select id="selectSavedShippingDropdown" class="form-select no-tomselect">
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
                            <?php if (!$hasOrder): ?>
                                <a href="<?= SITE_URL ?>all-orders/add?quotation_id=<?= encrypt_id($id) ?>" target="_blank" class="btn btn-success px-3 fw-semibold">
                                    <i data-lucide="shopping-cart" class="fs-16 me-1"></i> Generate Order
                                </a>
                            <?php endif; ?>
                            <a href="<?= SITE_URL ?>quotation/print/<?= encrypt_id($id) ?>" target="_blank" class="btn btn-secondary px-3 fw-semibold">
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
                    sortField: [{
                        field: '$order'
                    }, {
                        field: '$score'
                    }]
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
        const itemProductSelect = initTomSelect('#item_product_select');
        const itemBrandSelect = initTomSelect('#item_brand_id');
        const itemUnitSelect = initTomSelect('#item_unit_id');

        // Quill Editors Initialization (Terms & Conditions and Regards)
        let quillToolbarOptions = [
            [{
                'font': []
            }, {
                'size': []
            }],
            ['bold', 'italic', 'underline', 'strike'],
            [{
                'color': []
            }, {
                'background': []
            }],
            [{
                'header': [1, 2, 3, 4, 5, 6, false]
            }],
            [{
                'list': 'ordered'
            }, {
                'list': 'bullet'
            }],
            [{
                'align': []
            }],
            ['link', 'clean']
        ];

        let termsQuill = null;
        let remarkQuill = null;

        if (typeof Quill !== 'undefined') {
            let termsEl = document.querySelector('#terms-editor');
            if (termsEl) {
                termsQuill = Quill.find(termsEl) || new Quill(termsEl, {
                    theme: 'snow',
                    modules: {
                        toolbar: quillToolbarOptions
                    }
                });
            }
            let remarkEl = document.querySelector('#remark-editor');
            if (remarkEl) {
                remarkQuill = Quill.find(remarkEl) || new Quill(remarkEl, {
                    theme: 'snow',
                    modules: {
                        toolbar: quillToolbarOptions
                    }
                });
            }
        }

        // Auto-populate Terms & Conditions Quill editor when terms dropdown changes
        $(document).on('change', '#select-terms', function() {
            let termsId = $(this).val();
            if (termsId) {
                $.ajax({
                    url: SITE_URL + 'admin/sales-marketing/quotation/ajax_action.php',
                    type: 'GET',
                    data: {
                        action: 'get_terms_detail',
                        terms_id: termsId
                    },
                    dataType: 'json',
                    success: function(res) {
                        if (res.status && termsQuill) {
                            termsQuill.root.innerHTML = res.detail || '';
                        }
                    }
                });
            }
        });

        // Pre-populate shipping addresses list if customer already loaded from PHP
        let currentCustomerShippingList = <?= json_encode(!empty($sAddrs) ? array_values($sAddrs) : (!empty($decInitShip) && is_array($decInitShip) ? array_values(array_filter(array_map('trim', $decInitShip))) : [])) ?>;
        const isEditMode = <?= $isEdit ? 'true' : 'false' ?>;
        const initialTransporterDetailId = <?= (int)$quotation['transporter_detail_id'] ?>;
        const initialTransportById = <?= (int)$quotation['transport_by_id'] ?>;

        // Load next quotation number (if new quotation)
        function fetchNextQuotationNo() {
            $.ajax({
                url: SITE_URL + 'admin/sales-marketing/quotation/ajax_action.php',
                type: 'GET',
                data: {
                    action: 'get_next_quotation_no'
                },
                dataType: 'json',
                success: function(res) {
                    if (res.status && (!isEditMode || !$('#quotation_no').val())) {
                        $('#quotation_no').val(res.quotation_no);
                    }
                }
            });
        }

        if (!isEditMode && !$('#quotation_no').val()) {
            fetchNextQuotationNo();
        }

        // Filter Customers when Customer Type changes
        $(document).on('change', '#select-customer-type', function() {
            let typeId = $(this).val();
            $.ajax({
                url: SITE_URL + 'admin/sales-marketing/quotation/ajax_action.php',
                type: 'GET',
                data: {
                    action: 'get_customers_by_type',
                    customer_type_id: typeId
                },
                dataType: 'json',
                success: function(res) {
                    if (res.status && customerSelect) {
                        customerSelect.clear();
                        customerSelect.clearOptions();
                        customerSelect.addOption({
                            value: '',
                            text: 'Select Customer',
                            $order: 1
                        });
                        let order = 2;
                        $.each(res.data, function(idx, c) {
                            customerSelect.addOption({
                                value: String(c.id),
                                text: c.name,
                                $order: order++
                            });
                        });
                        customerSelect.setValue('');
                        customerSelect.refreshOptions(false);
                    }
                }
            });
        });

        // AUTO-POPULATE ON CUSTOMER SELECT
        $(document).on('change', '#select-customer', function() {
            let customerId = $(this).val();
            if (!customerId) {
                // Reset customer display details
                $('#dispFirmName').text('-');
                $('#dispPersonName').text('-');
                $('#dispPhone').text('-');
                $('#dispAddress').text('-');
                $('#dispState').text('-');
                $('#dispGstin').text('-');
                currentCustomerShippingList = [];
                $('#btnChangeShipping').addClass('d-none');
                return;
            }

            $.ajax({
                url: SITE_URL + 'admin/sales-marketing/quotation/ajax_action.php',
                type: 'GET',
                data: {
                    action: 'get_customer_details',
                    customer_id: customerId
                },
                dataType: 'json',
                success: function(res) {
                    if (res.status && res.data) {
                        let d = res.data;

                        // 1. Populate Info Block
                        $('#dispFirmName').text(d.firm_name || '-');
                        $('#dispPersonName').text(d.person_name || '-');
                        $('#dispPhone').text(d.phone || '-');
                        $('#dispAddress').text(d.address || '-');
                        $('#dispState').text(d.state || '-');
                        $('#dispGstin').text(d.gstin || '-');

                        // 3. Populate Addresses (Billing & Shipping)
                        let billAddr = d.billing_address || d.address || '';
                        let shipAddr = d.default_shipping || '';

                        if (!isEditMode || !$('#billing_address').val().trim()) {
                            $('#billing_address').val(billAddr);
                            $('#dispBillingAddress').html(billAddr ? billAddr.replace(/\n/g, '<br>') : '-');
                            if (billAddr) {
                                $('#billing_address').valid();
                            }
                        }
                        if (!isEditMode || !$('#shipping_address').val().trim()) {
                            $('#shipping_address').val(shipAddr);
                            $('#dispShippingAddress').html(shipAddr ? shipAddr.replace(/\n/g, '<br>') : '-');
                            if (shipAddr) {
                                $('#shipping_address').valid();
                            }
                        }
                        currentCustomerShippingList = d.shipping_addresses || [];

                        // Show or hide "Change" shipping button (only visible if multiple addresses exist)
                        if (currentCustomerShippingList.length > 1) {
                            $('#btnChangeShipping').removeClass('d-none');
                        } else {
                            $('#btnChangeShipping').addClass('d-none');
                        }

                        // 4. Auto-select Customer Type if not selected
                        if (d.customer_type_id && customerTypeSelect && !customerTypeSelect.getValue()) {
                            customerTypeSelect.setValue(String(d.customer_type_id));
                        }

                        // 5. Auto-select Sales Executive if mapped to customer
                        if (d.sales_officer_id && salesExecSelect && (!isEditMode || !salesExecSelect.getValue())) {
                            salesExecSelect.setValue(String(d.sales_officer_id));
                        }

                        // 6. Auto-select Transport By & Transporter Detail if available
                        if (d.transport_by_id && transportBySelect && (!isEditMode || !transportBySelect.getValue())) {
                            transportBySelect.setValue(String(d.transport_by_id));
                            loadTransporterDetails(d.transport_by_id, d.transporter_detail_id);
                        }

                        // 7. Auto-fill Cash Discount & Additional Discount from customer if present
                        if (!isEditMode) {
                            let cCashDisc = (d.cash_discount !== undefined && d.cash_discount !== null && parseFloat(d.cash_discount) > 0) ? parseFloat(d.cash_discount) : 0;
                            let cAddDisc = (d.additional_discount !== undefined && d.additional_discount !== null && parseFloat(d.additional_discount) > 0) ? parseFloat(d.additional_discount) : 0;
                            $('#cash_discount_percent').val(cCashDisc.toFixed(2));
                            $('#additional_discount_percent').val(cAddDisc.toFixed(2));
                            recalculateSummaryTotals();
                        }
                    }
                }
            });
        });

        // Load Transporter Details function
        function loadTransporterDetails(transportById, selectedDetailId, callback) {
            if (!transportById) {
                if (transporterDetailSelect) {
                    transporterDetailSelect.clear();
                    transporterDetailSelect.clearOptions();
                    transporterDetailSelect.addOption({
                        value: '',
                        text: 'Select Transporter Detail',
                        $order: 1
                    });
                    transporterDetailSelect.setValue('');
                }
                if (typeof callback === 'function') callback();
                return;
            }

            $.ajax({
                url: SITE_URL + 'admin/sales-marketing/quotation/ajax_action.php',
                type: 'GET',
                data: {
                    action: 'get_transporter_details',
                    transport_by_id: transportById
                },
                dataType: 'json',
                success: function(response) {
                    if (response.status && transporterDetailSelect) {
                        transporterDetailSelect.clear();
                        transporterDetailSelect.clearOptions();
                        transporterDetailSelect.addOption({
                            value: '',
                            text: 'Select Transporter Detail',
                            $order: 1
                        });
                        let tOrder = 2;
                        $.each(response.data, function(k, val) {
                            transporterDetailSelect.addOption({
                                value: String(val.id),
                                text: val.name,
                                $order: tOrder++
                            });
                        });
                        if (selectedDetailId) {
                            transporterDetailSelect.setValue(String(selectedDetailId));
                        } else {
                            transporterDetailSelect.setValue('');
                        }
                        transporterDetailSelect.refreshOptions(false);
                    }
                    if (typeof callback === 'function') callback();
                }
            });
        }

        $(document).on('change', '#select-transport-by', function() {
            let tbId = $(this).val();
            loadTransporterDetails(tbId, null);
        });

        // Initial load for edit mode or when generating quotation from customer
        if (initialTransportById > 0) {
            loadTransporterDetails(initialTransportById, initialTransporterDetailId);
        }

        // Initial customer shipping addresses and related field sync
        let initialCustomerId = <?= (int)($quotation['customer_id'] ?? 0) ?>;
        if (initialCustomerId > 0) {
            // If not edit mode (e.g. redirected from Customer -> Generate Quotation), trigger full population
            if (!isEditMode) {
                $('#select-customer').trigger('change');
            } else {
                $.ajax({
                    url: SITE_URL + 'admin/sales-marketing/quotation/ajax_action.php',
                    type: 'GET',
                    data: {
                        action: 'get_customer_details',
                        customer_id: initialCustomerId
                    },
                    dataType: 'json',
                    success: function(res) {
                        if (res.status && res.data && res.data.shipping_addresses) {
                            currentCustomerShippingList = res.data.shipping_addresses;
                            if (currentCustomerShippingList.length > 1) {
                                $('#btnChangeShipping').removeClass('d-none');
                            } else {
                                $('#btnChangeShipping').addClass('d-none');
                            }
                        }
                    }
                });
            }
        }

        // Change Shipping Modal & Handler
        $('#btnChangeShipping').on('click', function() {
            let customerId = $('#select-customer').val() || initialCustomerId;
            if (!customerId) {
                showToast('Please select a customer first.', 'warning');
                return;
            }

            let currShipping = $('#shipping_address').val().trim();

            function renderShippingOptions(addresses) {
                if (addresses && addresses.length > 0) {
                    $('#customerAddressesList').removeClass('d-none');
                    $('#noCustomerShippingNotice').addClass('d-none');
                    let optsHtml = '<option value="">-- Choose Saved Address --</option>';
                    addresses.forEach(function(addr, idx) {
                        let trimmed = addr.trim();
                        let isSelected = (currShipping && currShipping === trimmed) ? ' selected' : '';
                        let previewText = trimmed.replace(/\n/g, ' ').substring(0, 70) + (trimmed.length > 70 ? '...' : '');
                        optsHtml += `<option value="${encodeURIComponent(trimmed)}"${isSelected}>Address ${idx + 1}: ${previewText}</option>`;
                    });
                    $('#selectSavedShippingDropdown').html(optsHtml);
                } else {
                    $('#customerAddressesList').addClass('d-none');
                    $('#noCustomerShippingNotice').removeClass('d-none');
                }

                const modalEl = document.getElementById('shippingModal');
                const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modal.show();
            }

            if (currentCustomerShippingList && currentCustomerShippingList.length > 0) {
                renderShippingOptions(currentCustomerShippingList);
            } else {
                // Fetch directly via AJAX if not cached yet
                $.ajax({
                    url: SITE_URL + 'admin/sales-marketing/quotation/ajax_action.php',
                    type: 'GET',
                    data: {
                        action: 'get_customer_details',
                        customer_id: customerId
                    },
                    dataType: 'json',
                    success: function(res) {
                        if (res.status && res.data && res.data.shipping_addresses) {
                            currentCustomerShippingList = res.data.shipping_addresses;
                        }
                        renderShippingOptions(currentCustomerShippingList);
                    },
                    error: function() {
                        renderShippingOptions([]);
                    }
                });
            }
        });

        // When selecting address from modal dropdown - immediately preview / prepare
        $(document).on('change', '#selectSavedShippingDropdown', function() {
            let selectedVal = $(this).val();
            if (selectedVal) {
                let decodedAddr = decodeURIComponent(selectedVal);
                $('#shipping_address').val(decodedAddr);
                $('#dispShippingAddress').html(decodedAddr ? decodedAddr.replace(/\n/g, '<br>') : '-');
            }
        });

        // Apply Button confirmation
        $('#btnApplyShipping').on('click', function() {
            let selectedVal = $('#selectSavedShippingDropdown').val();
            if (selectedVal) {
                let decodedAddr = decodeURIComponent(selectedVal);
                $('#shipping_address').val(decodedAddr);
                $('#dispShippingAddress').html(decodedAddr ? decodedAddr.replace(/\n/g, '<br>') : '-');
                $('#shipping_address').valid();
            }
            let modalEl = document.getElementById('shippingModal');
            let modalInst = bootstrap.Modal.getInstance(modalEl);
            if (modalInst) {
                modalInst.hide();
            }
        });

        // Attachment Picker
        $('#selectAttachmentBtn').on('click', function() {
            $('#attachmentInput').trigger('click');
        });

        $('#attachmentInput').on('change', function(e) {
            let file = e.target.files[0];
            if (file) {
                let validExtensions = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'application/pdf'];
                let fileExt = file.name.split('.').pop().toLowerCase();
                let isPdf = fileExt === 'pdf' || file.type === 'application/pdf';

                if (!validExtensions.includes(file.type) && !['jpg', 'jpeg', 'png', 'webp', 'pdf'].includes(fileExt)) {
                    showToast('Please select a valid image (JPG, PNG, WEBP) or PDF.', 'error');
                    $(this).val('');
                    return;
                }
                if (file.size > 10 * 1024 * 1024) {
                    showToast('Attachment file size cannot exceed 10MB.', 'error');
                    $(this).val('');
                    return;
                }

                $('#attachmentDisplay').val(file.name);
                $('#remove_attachment').val('0');

                if (isPdf) {
                    $('#attachmentPreviewImg').addClass('d-none').attr('src', '');
                    $('#attachmentPdfLink').text(file.name).removeAttr('href');
                    $('#attachmentPdfPreview').removeClass('d-none');
                    $('#attachmentPreviewContainer').removeClass('d-none');
                } else {
                    let reader = new FileReader();
                    reader.onload = function(evt) {
                        $('#attachmentPreviewImg').attr('src', evt.target.result).removeClass('d-none');
                        $('#attachmentPdfPreview').addClass('d-none');
                        $('#attachmentPreviewContainer').removeClass('d-none');
                    };
                    reader.readAsDataURL(file);
                }

                if (window.lucide) lucide.createIcons();
            }
        });

        // Remove Attachment / Image
        $('#removeAttachmentBtn').on('click', function() {
            $('#attachmentInput').val('');
            $('#attachmentDisplay').val('');
            $('#attachmentPreviewImg').attr('src', '').addClass('d-none');
            $('#attachmentPdfPreview').addClass('d-none');
            $('#attachmentPreviewContainer').addClass('d-none');
            $('#remove_attachment').val('1');
        });

        // ========================================================
        // PRODUCT SELECTION & ITEMS CALCULATION LOGIC
        // ========================================================
        let categoryProductsData = [];
        let quotationItems = [];

        // Render Product Dropdown filtering out already added items
        function refreshProductDropdown() {
            let availableCount = 0;

            // Check if a product from category is already in quotationItems
            function isAlreadyAdded(p) {
                return quotationItems.some(function(item) {
                    if (item.item_key && item.item_key === p.key) return true;
                    if (parseInt(item.product_id) === parseInt(p.product_id) &&
                        parseInt(item.variant_id) === parseInt(p.variant_id)) {
                        return true;
                    }
                    return false;
                });
            }

            if (itemProductSelect) {
                itemProductSelect.clear();
                itemProductSelect.clearOptions();
                itemProductSelect.addOption({
                    value: '',
                    text: 'Select Product',
                    $order: 1
                });
                let pOrder = 2;

                $.each(categoryProductsData, function(idx, p) {
                    if (!isAlreadyAdded(p)) {
                        itemProductSelect.addOption({
                            value: p.key,
                            text: p.display_name,
                            $order: pOrder++
                        });
                        availableCount++;
                    }
                });

                if (categoryProductsData.length > 0 && availableCount === 0) {
                    itemProductSelect.addOption({
                        value: '',
                        text: 'All products from this category are added',
                        $order: 2
                    });
                } else if (categoryProductsData.length === 0 && $('#item_category_id').val()) {
                    itemProductSelect.addOption({
                        value: '',
                        text: 'No products found',
                        $order: 2
                    });
                }

                itemProductSelect.setValue('');
                itemProductSelect.refreshOptions(false);
            } else {
                let select = $('#item_product_select');
                let optHtml = '<option value="">Select Product</option>';
                $.each(categoryProductsData, function(idx, p) {
                    if (!isAlreadyAdded(p)) {
                        optHtml += `<option value="${p.key}">${p.display_name}</option>`;
                        availableCount++;
                    }
                });
                if (categoryProductsData.length > 0 && availableCount === 0) {
                    optHtml = '<option value="">All products from this category are added</option>';
                } else if (categoryProductsData.length === 0 && $('#item_category_id').val()) {
                    optHtml = '<option value="">No products found</option>';
                }
                select.html(optHtml);
            }

            // Reset Order Unit
            if (itemUnitSelect) {
                itemUnitSelect.clear();
                itemUnitSelect.clearOptions();
                itemUnitSelect.addOption({
                    value: '',
                    text: 'Select Order Unit',
                    $order: 1
                });
                itemUnitSelect.setValue('');
            } else {
                $('#item_unit_id').html('<option value="">Select Order Unit</option>');
            }
        }

        // Filter products when Category changes
        $(document).on('change', '#item_category_id', function() {
            let categoryId = $(this).val();
            categoryProductsData = [];

            if (itemProductSelect) {
                itemProductSelect.clear();
                itemProductSelect.clearOptions();
                itemProductSelect.addOption({
                    value: '',
                    text: categoryId ? 'Loading products...' : 'Select Product',
                    $order: 1
                });
                itemProductSelect.setValue('');
            }

            if (!categoryId) {
                refreshProductDropdown();
                return;
            }

            $.ajax({
                url: SITE_URL + 'admin/sales-marketing/quotation/ajax_action.php',
                type: 'GET',
                data: {
                    action: 'get_products_by_category',
                    category_id: categoryId
                },
                dataType: 'json',
                success: function(res) {
                    if (res.status && res.data) {
                        categoryProductsData = res.data;
                        refreshProductDropdown();
                    } else {
                        categoryProductsData = [];
                        refreshProductDropdown();
                    }
                }
            });
        });

        // When a product (or variant) is chosen, populate its allowed customer/sales units
        $(document).on('change', '#item_product_select', function() {
            let chosenKey = $(this).val();

            if (itemUnitSelect) {
                itemUnitSelect.clear();
                itemUnitSelect.clearOptions();
                itemUnitSelect.addOption({
                    value: '',
                    text: 'Select Order Unit',
                    $order: 1
                });
            } else {
                $('#item_unit_id').html('<option value="">Select Order Unit</option>');
            }

            if (!chosenKey) return;

            let found = categoryProductsData.find(item => item.key === chosenKey);
            if (found && found.allowed_units && found.allowed_units.length > 0) {
                if (itemUnitSelect) {
                    let uOrder = 2;
                    let firstVal = '';
                    $.each(found.allowed_units, function(i, u) {
                        if (i === 0) firstVal = String(u.id);
                        itemUnitSelect.addOption({
                            value: String(u.id),
                            text: u.name,
                            $order: uOrder++
                        });
                    });
                    itemUnitSelect.setValue(firstVal);
                    itemUnitSelect.refreshOptions(false);
                } else {
                    let uHtml = '';
                    $.each(found.allowed_units, function(i, u) {
                        let sel = (i === 0) ? ' selected' : '';
                        uHtml += `<option value="${u.id}"${sel}>${u.name}</option>`;
                    });
                    $('#item_unit_id').html(uHtml);
                }
            }
        });

        // Add Item to Quotation Items Table
        $('#btnAddItem').on('click', function() {
            let chosenKey = $('#item_product_select').val();
            if (!chosenKey) {
                showToast('Please select a product first.', 'error');
                return;
            }

            let found = categoryProductsData.find(item => item.key === chosenKey);
            if (!found) {
                showToast('Invalid product selected.', 'error');
                return;
            }

            let brandId = $('#item_brand_id').val();
            let brandName = $('#item_brand_id option:selected').text();
            if (itemBrandSelect && itemBrandSelect.getItem(brandId)) {
                brandName = $(itemBrandSelect.getItem(brandId)).text();
            }
            if (!brandId) {
                showToast('Please select a brand.', 'error');
                return;
            }

            let unitId = $('#item_unit_id').val();
            let unitName = $('#item_unit_id option:selected').text();
            if (itemUnitSelect && itemUnitSelect.getItem(unitId)) {
                unitName = $(itemUnitSelect.getItem(unitId)).text();
            }
            if (!unitId) {
                showToast('Please select an order unit.', 'error');
                return;
            }

            let qty = Math.round(parseFloat($('#item_qty').val())) || 1;
            if (qty <= 0) {
                showToast('Quantity must be greater than 0.', 'error');
                return;
            }

            // Qty in NOS calculation:
            // If order unit is NOS, qty_nos = qty.
            // Otherwise, if product has inner_qty > 0, qty_nos = qty * inner_qty, else qty.
            let innerQty = parseFloat(found.inner_qty) || 0;
            let isNosUnit = (unitName.trim().toUpperCase() === 'NOS');
            let qtyNos = isNosUnit ? qty : ((innerQty > 0) ? Math.round(qty * innerQty) : qty);

            let price = parseFloat(found.price) || 0;
            let taxPercent = parseFloat(found.tax_percentage) || 0;
            let amount = qtyNos * price;
            let taxableAmount = amount;

            let gstOnOff = $('#gst_on_off').is(':checked');
            let gstAmount = 0.00;
            if (gstOnOff && taxPercent > 0) {
                gstAmount = (taxableAmount * taxPercent) / 100;
            }
            let subTotal = taxableAmount + gstAmount;

            let newItem = {
                id: 'item_' + Date.now() + '_' + Math.floor(Math.random() * 1000),
                item_key: chosenKey,
                product_id: found.product_id,
                variant_id: found.variant_id,
                pv_id: found.pv_id,
                product_name: found.product_name,
                variant_name: found.variant_name,
                product_code: found.product_code,
                display_name: found.display_name,
                hsn_code: found.hsn_code,
                brand_id: brandId,
                brand_name: brandName,
                unit_id: unitId,
                unit_name: unitName,
                inner_qty: innerQty,
                order_qty: qty,
                description: found.display_name,
                qty_nos: qtyNos,
                price: price,
                dis_flat: 0.00,
                dis_percent: 0.00,
                rate: price,
                amount: amount,
                tax_percentage: taxPercent,
                taxable_amount: taxableAmount,
                gst_amount: gstAmount,
                sub_total: subTotal
            };

            quotationItems.push(newItem);
            renderQuotationItems();
            calculateAllTotals();
            refreshProductDropdown();

            // Reset input fields
            $('#item_qty').val(1);
        });

        // Render table rows
        function renderQuotationItems() {
            let tbody = $('#quotationItemsBody');
            tbody.empty();

            if (quotationItems.length === 0) {
                $('#noItemsNotice').removeClass('d-none');
                $('#display_total_qty').val('0');
                $('#display_total_amount').val('0');
                return;
            }

            $('#noItemsNotice').addClass('d-none');

            quotationItems.forEach(function(item, idx) {
                let rowHtml = `
                <tr data-id="${item.id}">
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-link text-danger p-0 btn-remove-item" data-id="${item.id}" title="Remove item">
                            <i data-lucide="trash-2" class="fs-16"></i>
                        </button>
                    </td>
                    <td>
                        <strong class="text-dark">${item.product_name}</strong>
                        ${item.variant_name ? `<div class="small text-muted">${item.variant_name}</div>` : ''}
                        <div class="mt-1">
                            <span class="badge bg-light text-dark border fs-11">${parseFloat(item.tax_percentage || 0)}% GST</span>
                        </div>
                        <input type="hidden" name="items[${idx}][product_id]" value="${item.product_id}">
                        <input type="hidden" name="items[${idx}][variant_id]" value="${item.variant_id}">
                        <input type="hidden" name="items[${idx}][pv_id]" value="${item.pv_id}">
                    </td>
                    <td>
                        ${item.brand_name}
                        <input type="hidden" name="items[${idx}][brand_id]" value="${item.brand_id}">
                    </td>
                    <td>
                        ${item.unit_name}
                        <input type="hidden" name="items[${idx}][unit_id]" value="${item.unit_id}">
                    </td>
                    <td>
                        <input type="number" step="1" min="1" class="form-control form-control-sm text-center item-calc-input integer-only-input item-order-qty" name="items[${idx}][order_qty]" value="${Math.round(item.order_qty) || 1}">
                    </td>
                    <td class="cell-prod-desc">
                        <textarea class="form-control form-control-sm item-desc-textarea" name="items[${idx}][description]" rows="2" placeholder="Enter description">${item.description}</textarea>
                    </td>
                    <td>
                        <input type="text" class="form-control form-control-sm text-center" name="items[${idx}][hsn_code]" value="${item.hsn_code}">
                    </td>
                    <td>
                        <input type="number" step="1" min="0" class="form-control form-control-sm text-center bg-light item-qty-nos" name="items[${idx}][qty_nos]" value="${Math.round(item.qty_nos) || 0}" readonly>
                    </td>
                    <td>
                        <input type="number" step="1" min="0" class="form-control form-control-sm text-end item-calc-input integer-only-input item-price" name="items[${idx}][price]" value="${Math.round(item.price)}">
                    </td>
                    <td>
                        <input type="number" step="1" min="0" class="form-control form-control-sm text-end item-calc-input integer-only-input item-dis-flat ${Math.round(item.dis_percent) > 0 ? 'bg-light' : ''}" name="items[${idx}][discount_flat]" value="${Math.round(item.dis_flat)}" ${Math.round(item.dis_percent) > 0 ? 'disabled' : ''}>
                    </td>
                    <td>
                        <input type="number" step="1" min="0" max="44" class="form-control form-control-sm text-end item-calc-input integer-only-input item-dis-percent ${Math.round(item.dis_flat) > 0 ? 'bg-light' : ''}" name="items[${idx}][discount_percentage]" value="${Math.round(item.dis_percent)}" ${Math.round(item.dis_flat) > 0 ? 'disabled' : ''}>
                    </td>
                    <td>
                        <input type="text" class="form-control form-control-sm text-end bg-light item-rate" name="items[${idx}][rate]" value="${Math.round(item.rate)}" readonly>
                    </td>
                    <td>
                        <input type="text" class="form-control form-control-sm text-end bg-light item-amount" name="items[${idx}][amount]" value="${Math.round(item.amount)}" readonly>
                    </td>
                    <td>
                        <input type="text" class="form-control form-control-sm text-end bg-light item-taxable-amount" name="items[${idx}][taxable_amount]" value="${Math.round(item.taxable_amount)}" readonly>
                        <input type="hidden" name="items[${idx}][tax_percentage]" class="item-tax-percent" value="${item.tax_percentage}">
                    </td>
                    <td>
                        <input type="text" class="form-control form-control-sm text-end bg-light item-gst-amount" name="items[${idx}][tax_amount]" value="${Math.round(item.gst_amount)}" readonly>
                    </td>
                    <td>
                        <input type="number" step="0.01" min="0" class="form-control form-control-sm text-end fw-bold item-sub-total" name="items[${idx}][sub_total]" value="${item.sub_total.toFixed(2)}">
                    </td>
                </tr>
            `;
                tbody.append(rowHtml);
            });

            if (window.lucide) {
                lucide.createIcons();
            }
        }

        // Remove row
        $(document).on('click', '.btn-remove-item', function() {
            let itemId = $(this).data('id');
            quotationItems = quotationItems.filter(item => item.id !== itemId);
            renderQuotationItems();
            calculateAllTotals();
            refreshProductDropdown();
        });

        // Real-time row recalculation on input change (Forward calculation from inputs)
        $(document).on('input', '.item-calc-input', function() {
            let row = $(this).closest('tr');
            let itemId = row.data('id');
            let item = quotationItems.find(it => it.id === itemId);
            if (!item) return;

            let orderQty = Math.round(parseFloat(row.find('.item-order-qty').val())) || 0;

            // Recalculate Qty in NOS automatically when order_qty changes
            let isNosUnit = ((item.unit_name || '').trim().toUpperCase() === 'NOS');
            let innerQty = parseFloat(item.inner_qty) || 0;
            let qtyNos = isNosUnit ? orderQty : ((innerQty > 0) ? Math.round(orderQty * innerQty) : orderQty);
            row.find('.item-qty-nos').val(qtyNos);

            let price = Math.round(parseFloat(row.find('.item-price').val())) || 0;
            let flatInput = row.find('.item-dis-flat');
            let percentInput = row.find('.item-dis-percent');
            let disFlat = Math.round(parseFloat(flatInput.val())) || 0;
            let disPercent = Math.round(parseFloat(percentInput.val())) || 0;

            // Maximum discount allowed is 44% of product price
            let maxAllowedFlatDis = Math.floor((price * 44) / 100);

            if (disPercent > 44) {
                showToast('Maximum discount allowed is 44%. Discount percentage has been set to 44%.', 'warning');
                disPercent = 44;
                percentInput.val(44);
            }

            if (price > 0 && disFlat > maxAllowedFlatDis) {
                showToast(`Maximum discount allowed is 44% (₹${maxAllowedFlatDis}). Flat discount has been set to ₹${maxAllowedFlatDis}.`, 'warning');
                disFlat = maxAllowedFlatDis;
                flatInput.val(maxAllowedFlatDis);
            }

            // Mutual exclusion: if flat entered, disable percent; if percent entered, disable flat
            if (disFlat > 0) {
                percentInput.prop('disabled', true).addClass('bg-light').val(0);
                disPercent = 0;
            } else if (disPercent > 0) {
                flatInput.prop('disabled', true).addClass('bg-light').val(0);
                disFlat = 0;
            } else {
                // Both are 0 or empty, re-enable both
                flatInput.prop('disabled', false).removeClass('bg-light');
                percentInput.prop('disabled', false).removeClass('bg-light');
            }

            // Calculate rate: price minus discount
            let unitDiscount = 0;
            if (disPercent > 0) {
                unitDiscount = (price * disPercent) / 100;
            } else if (disFlat > 0) {
                unitDiscount = disFlat;
            }
            let rate = Math.max(0, price - unitDiscount);
            let amount = qtyNos * price;
            let taxableAmount = qtyNos * rate;

            let gstOnOff = $('#gst_on_off').is(':checked');
            let gstAmount = 0;
            if (gstOnOff && item.tax_percentage > 0) {
                gstAmount = (taxableAmount * item.tax_percentage) / 100;
            }
            let subTotal = taxableAmount + gstAmount;

            // Update item object
            item.order_qty = orderQty;
            item.qty_nos = qtyNos;
            item.price = price;
            item.dis_flat = disFlat;
            item.dis_percent = disPercent;
            item.rate = rate;
            item.amount = amount;
            item.taxable_amount = taxableAmount;
            item.gst_amount = gstAmount;
            item.sub_total = subTotal;

            // Update row DOM (Whole numbers for all except Sub Total)
            row.find('.item-rate').val(Math.round(rate));
            row.find('.item-amount').val(Math.round(amount));
            row.find('.item-taxable-amount').val(Math.round(taxableAmount));
            row.find('.item-gst-amount').val(Math.round(gstAmount));
            row.find('.item-sub-total').val(subTotal.toFixed(2));

            calculateAllTotals();
        });

        // Description & HSN change sync
        $(document).on('input', '.item-desc-textarea', function() {
            let row = $(this).closest('tr');
            let itemId = row.data('id');
            let item = quotationItems.find(it => it.id === itemId);
            if (item) {
                item.description = $(this).val();
            }
        });

        // Sub Total change (Reverse calculation: Sub Total allows decimal values)
        $(document).on('input', '.item-sub-total', function() {
            let row = $(this).closest('tr');
            let itemId = row.data('id');
            let item = quotationItems.find(it => it.id === itemId);
            if (!item) return;

            let subTotal = parseFloat($(this).val()) || 0;
            let qtyNos = Math.round(item.qty_nos) || Math.round(item.order_qty) || 1;
            let gstOnOff = $('#gst_on_off').is(':checked');
            let taxPercent = parseFloat(item.tax_percentage) || 0;

            let taxableAmount = subTotal;
            let gstAmount = 0;
            if (gstOnOff && taxPercent > 0) {
                taxableAmount = subTotal / (1 + (taxPercent / 100));
                gstAmount = subTotal - taxableAmount;
            }

            let rate = qtyNos > 0 ? (taxableAmount / qtyNos) : taxableAmount;
            let amount = qtyNos * rate;

            item.sub_total = subTotal;
            item.taxable_amount = taxableAmount;
            item.gst_amount = gstAmount;
            item.rate = rate;
            item.amount = amount;

            // Update row display (Whole numbers for all except Sub Total)
            row.find('.item-rate').val(Math.round(rate));
            row.find('.item-amount').val(Math.round(amount));
            row.find('.item-taxable-amount').val(Math.round(taxableAmount));
            row.find('.item-gst-amount').val(Math.round(gstAmount));

            calculateAllTotals(true);
        });

        // Overall Totals Calculation
        function calculateAllTotals(skipSubTotalDomUpdate = false) {
            let totalQty = 0;
            let totalAmount = 0;
            let totalTaxable = 0;
            let totalGst = 0;

            let gstOnOff = $('#gst_on_off').is(':checked');

            quotationItems.forEach(function(item) {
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

                // Reflect in table row DOM if not skipped
                if (!skipSubTotalDomUpdate) {
                    let row = $(`#quotationItemsTable tr[data-id="${item.id}"]`);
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

            // Update displays (Total QTY and Total Amount shown as whole numbers)
            $('#display_total_qty').val(Math.round(totalQty));
            $('#display_total_amount').val(Math.round(totalAmount));
            $('#total_taxable').val(finalTaxable.toFixed(2));
            $('#total_tax').val(effectiveGst.toFixed(2));
            $('#round_off').val(roundOff.toFixed(2));
            $('#grand_total').val(grandTotal.toFixed(2));
        }

        // Block decimal point (.) and other non-integers on all integer-only inputs in quotation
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

        // Pre-populate quotation items in edit mode
        <?php if (!empty($existingItems)): ?>
            const rawExistingItems = <?= json_encode($existingItems, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            if (Array.isArray(rawExistingItems)) {
                rawExistingItems.forEach(function(row) {
                    let itemKey = row.variant_id > 0 ? (row.product_id + '_' + row.variant_id) : String(row.product_id);
                    quotationItems.push({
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
                renderQuotationItems();
                calculateAllTotals();
            }
        <?php endif; ?>

        // ========================================================
        // JQUERY VALIDATION SETUP (Matching System Standard)
        // ========================================================
        let validationRules = {
            customer_type_id: {
                required: true
            },
            customer_id: {
                required: true
            },
            quotation_no: {
                required: true
            },
            quotation_date: {
                required: true
            },
            transport_by_id: {
                required: true
            },
            transporter_detail_id: {
                required: true
            },
            delivery: {
                required: true
            },
            terms_condition_id: {
                required: true
            },
            sales_executive_id: {
                required: true
            },
            billing_address: {
                required: true
            },
            shipping_address: {
                required: true
            }
        };

        let validationMessages = {
            customer_type_id: {
                required: "Please select customer type"
            },
            customer_id: {
                required: "Please select customer"
            },
            quotation_no: {
                required: "Quotation number is required"
            },
            quotation_date: {
                required: "Please select quotation date"
            },
            transport_by_id: {
                required: "Please select transport by"
            },
            transporter_detail_id: {
                required: "Please select transporter detail"
            },
            delivery: {
                required: "Please select delivery option"
            },
            terms_condition_id: {
                required: "Please select terms & condition"
            },
            sales_executive_id: {
                required: "Please select sales executive"
            },
            billing_address: {
                required: "Billing address is required"
            },
            shipping_address: {
                required: "Shipping address is required"
            }
        };

        $("#quotationForm").validate({
            rules: validationRules,
            messages: validationMessages,
            errorElement: "span",
            errorClass: "validation-error text-danger",
            ignore: ':hidden:not(#select-customer-type, #select-customer, #select-transport-by, #select-transporter-detail, #select-terms, #select-sales-executive, #quotation_no, #quotation_date, #billing_address, #shipping_address)',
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
                // Populate Quill contents to hidden inputs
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

                // Validate that at least one product item is added
                if (quotationItems.length === 0) {
                    showToast('Please add at least one product item to the quotation.', 'warning');
                    return false;
                }

                // Validate that no item discount exceeds 44%
                let hasExcessDiscount = false;
                $('#quotationItemsTable tbody tr').each(function() {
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

                // Temporarily enable any disabled discount inputs so they are included in FormData
                let $disabledDiscounts = $(form).find('.item-dis-flat:disabled, .item-dis-percent:disabled');
                $disabledDiscounts.prop('disabled', false);

                let formData = new FormData(form);

                // Re-disable them immediately after creating FormData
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
                                window.location.href = SITE_URL + 'quotation';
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

        // Clear validation error when TomSelect values change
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