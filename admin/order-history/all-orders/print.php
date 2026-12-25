<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

// Number to Indian Currency Words Helper
function numberToWordsIndian($number) {
    $number = round($number, 2);
    $numArr = explode('.', (string)$number);
    $whole = (int)$numArr[0];
    $fraction = isset($numArr[1]) ? (int)substr($numArr[1] . '0', 0, 2) : 0;

    $words = [
        0 => '', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five',
        6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten',
        11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen', 15 => 'Fifteen',
        16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen', 19 => 'Nineteen',
        20 => 'Twenty', 30 => 'Thirty', 40 => 'Forty', 50 => 'Fifty',
        60 => 'Sixty', 70 => 'Seventy', 80 => 'Eighty', 90 => 'Ninety'
    ];

    $convertTwoDigits = function($num) use ($words) {
        if ($num < 20) {
            return $words[$num] ?? '';
        }
        $tens = ((int)($num / 10)) * 10;
        $units = $num % 10;
        return trim(($words[$tens] ?? '') . ' ' . ($words[$units] ?? ''));
    };

    $convertThreeDigits = function($num) use ($words, $convertTwoDigits) {
        $str = '';
        if ($num >= 100) {
            $hundreds = (int)($num / 100);
            $str .= ($words[$hundreds] ?? '') . ' Hundred ';
            $num %= 100;
        }
        if ($num > 0) {
            $str .= $convertTwoDigits($num);
        }
        return trim($str);
    };

    if ($whole === 0) {
        $result = 'Zero';
    } else {
        $crore = (int)($whole / 10000000);
        $whole %= 10000000;
        $lakh = (int)($whole / 100000);
        $whole %= 100000;
        $thousand = (int)($whole / 1000);
        $whole %= 1000;
        $hundreds = $whole;

        $parts = [];
        if ($crore > 0) {
            $parts[] = $convertTwoDigits($crore) . ' Crore';
        }
        if ($lakh > 0) {
            $parts[] = $convertTwoDigits($lakh) . ' Lakh';
        }
        if ($thousand > 0) {
            $parts[] = $convertTwoDigits($thousand) . ' Thousand';
        }
        if ($hundreds > 0) {
            $parts[] = $convertThreeDigits($hundreds);
        }
        $result = implode(' ', $parts);
    }

    $result = trim($result);
    if ($fraction > 0) {
        $fractionWords = $convertTwoDigits($fraction);
        $result .= ' and ' . $fractionWords . ' Paise';
    }
    return $result ? $result . ' Only' : 'Zero Only';
}

$idParam = $_GET['id'] ?? '';
$id = decrypt_id($idParam);
if (!$id && is_numeric($idParam)) {
    $id = (int)$idParam;
}

if ($id <= 0) {
    die('<div style="text-align:center; padding: 50px; font-family: sans-serif;"><h3>Invalid Order ID</h3><p><a href="javascript:window.close();">Close Window</a></p></div>');
}

// Fetch Order Data
$order = db_row("SELECT o.*, 
                        u.name AS sales_executive_name,
                        cr.name AS created_by_name,
                        tb.name AS transport_by_name,
                        td.name AS transporter_detail_name
                 FROM orders o
                 LEFT JOIN users u ON u.id = o.sales_executive_id
                 LEFT JOIN users cr ON cr.id = o.created_by
                 LEFT JOIN transport_by tb ON tb.id = o.transport_by_id
                 LEFT JOIN transporter_detail td ON td.id = o.transporter_detail_id
                 WHERE o.id = $id LIMIT 1");

if (!$order) {
    die('<div style="text-align:center; padding: 50px; font-family: sans-serif;"><h3>Order not found.</h3></div>');
}

// Fetch Global Active Company / System Branding
$company = db_row("SELECT name AS company_name, header_image AS company_header, address AS company_address,
                          gst AS company_gst, mobile_no AS company_phone, email AS company_email, bank_details AS company_bank
                   FROM company 
                   WHERE status = 1 
                   ORDER BY id ASC LIMIT 1");
if (!$company) {
    $company = [];
}

// Fetch Company Setting details (Logo Setup / Prints / Letterhead / Bank Details)
$companySetting = db_row("SELECT company_name, dashboard_logo, login_logo, approved_letterhead, 
                                 document_header_details, document_footer_details, bank_details
                          FROM company_setting 
                          ORDER BY id ASC LIMIT 1");
if ($companySetting) {
    if (!empty($companySetting['company_name'])) {
        $company['company_name'] = $companySetting['company_name'];
    }
    if (!empty($companySetting['dashboard_logo'])) {
        $company['company_header'] = $companySetting['dashboard_logo'];
    }
    if (!empty($companySetting['bank_details'])) {
        $company['company_bank'] = $companySetting['bank_details'];
    }
    $company['approved_letterhead']     = $companySetting['approved_letterhead'] ?? '';
    $company['document_header_details'] = $companySetting['document_header_details'] ?? '';
    $company['document_footer_details'] = $companySetting['document_footer_details'] ?? '';
}

$order = array_merge($company, $order);

// Fetch Customer & State
$customer = db_row("SELECT c.*, s.name AS state_name 
                    FROM customer c 
                    LEFT JOIN state s ON s.id = c.state_id 
                    WHERE c.id = " . (int)$order['customer_id'] . " LIMIT 1");

// Fetch Order Items
$items = db_rows("SELECT oi.*, 
                         p.name AS product_name,
                         p.image AS product_image,
                         p.hsn_code AS p_hsn,
                         b.name AS brand_name,
                         u.name AS unit_name,
                         pv.product_code AS pv_product_code,
                         v.name AS variant_name
                  FROM order_items oi
                  LEFT JOIN product p ON p.id = oi.product_id
                  LEFT JOIN brand b ON b.id = oi.brand_id
                  LEFT JOIN unit u ON u.id = oi.unit_id
                  LEFT JOIN product_variant pv ON (pv.product_id = oi.product_id AND pv.variant_id = oi.variant_id)
                  LEFT JOIN variant v ON v.id = oi.variant_id
                  WHERE oi.order_id = $id
                  ORDER BY oi.id ASC");

// Parse Bank details - strictly prioritizing company_setting table
$bankDetailsRaw = '';
if (!empty($companySetting['bank_details'])) {
    $bankDetailsRaw = trim($companySetting['bank_details']);
} elseif (!empty($order['company_bank'])) {
    $bankDetailsRaw = trim($order['company_bank']);
}

// Check intra-state (Gujarat) vs inter-state (Outside Gujarat)
$isGujarat = false;
$customerState = trim($customer['state_name'] ?? '');
$customerGst = trim($customer['gst_no'] ?? '');

if (!empty($customerState)) {
    if (stripos($customerState, 'gujarat') !== false) {
        $isGujarat = true;
    }
} elseif (!empty($customerGst) && strlen($customerGst) >= 2) {
    if (substr($customerGst, 0, 2) === '24') {
        $isGujarat = true;
    }
} else {
    $isGujarat = true;
}

// Group Tax Summary by HSN
$hsnSummary = [];
$totalTaxableVal = 0;
$totalGstVal = 0;

foreach ($items as $item) {
    $hsn = !empty($item['hsn_code']) ? $item['hsn_code'] : (!empty($item['p_hsn']) ? $item['p_hsn'] : '84818020');
    $taxable = (float)($item['taxable_amount'] ?? ($item['amount'] ?? 0));
    $taxPercent = (float)($item['tax_percentage'] ?? 18);
    $taxAmount = (float)($item['tax_amount'] ?? 0);
    
    if (!isset($hsnSummary[$hsn])) {
        $hsnSummary[$hsn] = [
            'hsn' => $hsn,
            'taxable_amount' => 0,
            'tax_rate' => $taxPercent,
            'total_tax' => 0,
            'cgst_rate' => $taxPercent / 2,
            'cgst_amount' => 0,
            'sgst_rate' => $taxPercent / 2,
            'sgst_amount' => 0,
            'igst_rate' => $taxPercent,
            'igst_amount' => 0
        ];
    }
    
    $hsnSummary[$hsn]['taxable_amount'] += $taxable;
    $hsnSummary[$hsn]['total_tax'] += $taxAmount;
    $hsnSummary[$hsn]['cgst_amount'] += ($taxAmount / 2);
    $hsnSummary[$hsn]['sgst_amount'] += ($taxAmount / 2);
    $hsnSummary[$hsn]['igst_amount'] += $taxAmount;

    $totalTaxableVal += $taxable;
    $totalGstVal += $taxAmount;
}

$grandTotal = (float)($order['grand_total'] ?? 0);
$grandTotalInWords = numberToWordsIndian($grandTotal);

// Company Header Logo Path
$headerLogoUrl = SITE_URL . 'assets/image/crm_logo1.png';
if (!empty($order['company_header'])) {
    if (file_exists(BASE_PATH . '/uploads/system/' . $order['company_header'])) {
        $headerLogoUrl = SITE_URL . 'uploads/system/' . $order['company_header'];
    } elseif (file_exists(BASE_PATH . '/uploads/company/' . $order['company_header'])) {
        $headerLogoUrl = SITE_URL . 'uploads/company/' . $order['company_header'];
    }
} elseif (file_exists(BASE_PATH . '/assets/image/crm_logo.png')) {
    $headerLogoUrl = SITE_URL . 'assets/image/crm_logo.png';
}

// Approved Letterhead Path (Full A4 background)
$hasApprovedLetterhead = false;
$approvedLetterheadUrl = '';
if (!empty($order['approved_letterhead'])) {
    if (file_exists(BASE_PATH . '/uploads/system/' . $order['approved_letterhead'])) {
        $hasApprovedLetterhead = true;
        $approvedLetterheadUrl = SITE_URL . 'uploads/system/' . $order['approved_letterhead'];
    } elseif (file_exists(BASE_PATH . '/uploads/company/' . $order['approved_letterhead'])) {
        $hasApprovedLetterhead = true;
        $approvedLetterheadUrl = SITE_URL . 'uploads/company/' . $order['approved_letterhead'];
    }
}

$orderNo = $order['order_no'] ?? '-';
$orderDate = !empty($order['order_date']) ? date('d-M-Y', strtotime($order['order_date'])) : date('d-M-Y');
$buyerFirm = !empty($customer['firm_name']) ? $customer['firm_name'] : ($customer['person_name'] ?? '');
$buyerPerson = $customer['person_name'] ?? '';
$buyerAddress = !empty($order['billing_address']) ? $order['billing_address'] : ($customer['billing_address'] ?? ($customer['address'] ?? ''));
$shippingAddress = !empty($order['shipping_address']) ? $order['shipping_address'] : ($customer['shipping_address'] ?? $buyerAddress);
if (!empty($shippingAddress)) {
    $trimmedShip = trim($shippingAddress);
    if (str_starts_with($trimmedShip, '[') || str_starts_with($trimmedShip, '{')) {
        $decoded = json_decode($trimmedShip, true);
        if (is_array($decoded) && !empty($decoded)) {
            $shippingAddress = (string)reset($decoded);
        }
    }
}
$buyerCity = $customer['city_name'] ?? '';
$buyerPincode = $customer['pincode'] ?? '';
$buyerEmail = $customer['email'] ?? '';
$buyerGst = $customer['gst_no'] ?? '';
$clientCode = $customer['client_code'] ?? ($customer['id'] ?? '-');
$salesPersonName = $order['sales_executive_name'] ?? ($order['created_by_name'] ?? 'Admin');
$editedByName = !empty($order['created_by_name']) ? $order['created_by_name'] : 'Admin';

// Resolve Dynamic Theme Color Code from Session, Logo extraction or Company settings
$themePrimaryColor = APP_PRIMARY_COLOR;
if (!empty($order['order_view_color'])) {
    $themePrimaryColor = $order['order_view_color'];
}

// Convert hex to rgb for opacity/soft tint calculations
$hexClean = ltrim($themePrimaryColor, '#');
if (strlen($hexClean) === 3) {
    $hexClean = $hexClean[0].$hexClean[0].$hexClean[1].$hexClean[1].$hexClean[2].$hexClean[2];
}
$rVal = hexdec(substr($hexClean, 0, 2));
$gVal = hexdec(substr($hexClean, 2, 2));
$bVal = hexdec(substr($hexClean, 4, 2));
$themePrimaryRgb = "{$rVal}, {$gVal}, {$bVal}";
$themeDarkColor = '#0f172a';
$docTitle = 'ORDER CONFIRMATION';
$order['company_name'] = 'ARMOR STEEL INDUSTRIES PRIVATE LIMITED';
$order['company_title'] = 'ARMOR STEEL INDUSTRIES PRIVATE LIMITED';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order - <?= htmlspecialchars($orderNo) ?></title>
    <link href="<?= SITE_URL ?>assets/libs/sansation/sansation.css" rel="stylesheet">
    <script>
        (function() {
            try {
                var lastColor = localStorage.getItem('armor_last_logo_color');
                if (lastColor) {
                    var parsed = JSON.parse(lastColor);
                    if (parsed && parsed.hex && parsed.rgb) {
                        var h = parsed.hex;
                        var rgb = parsed.rgb.r + ', ' + parsed.rgb.g + ', ' + parsed.rgb.b;
                        document.documentElement.style.setProperty('--theme-primary', h);
                        document.documentElement.style.setProperty('--theme-primary-rgb', rgb);
                        document.documentElement.style.setProperty('--theme-primary-soft', 'rgba(' + rgb + ', 0.08)');
                        document.documentElement.style.setProperty('--theme-primary-soft2', 'rgba(' + rgb + ', 0.04)');
                        document.documentElement.style.setProperty('--theme-primary-medium', 'rgba(' + rgb + ', 0.16)');
                        document.documentElement.style.setProperty('--theme-primary-border', 'rgba(' + rgb + ', 0.35)');
                    }
                }
            } catch(e) {}
        })();
    </script>
    <link rel="stylesheet" href="<?= SITE_URL ?>assets/css/custom.css?v=<?= filemtime(BASE_PATH . '/assets/css/custom.css') ?>">
    <style>
        :root {
            --theme-primary: <?= htmlspecialchars($themePrimaryColor) ?>;
            --theme-primary-rgb: <?= $themePrimaryRgb ?>;
            --theme-primary-soft: rgba(<?= $themePrimaryRgb ?>, 0.08);
            --theme-primary-soft2: rgba(<?= $themePrimaryRgb ?>, 0.04);
            --theme-primary-medium: rgba(<?= $themePrimaryRgb ?>, 0.16);
            --theme-primary-border: rgba(<?= $themePrimaryRgb ?>, 0.35);
            --theme-dark: <?= htmlspecialchars($themeDarkColor) ?>;
        }
        <?php if ($hasApprovedLetterhead && !empty($approvedLetterheadUrl)): ?>
        .page-container.with-letterhead-bg {
            background-image: url('<?= htmlspecialchars($approvedLetterheadUrl) ?>');
        }
        @media print {
            .page-container.with-letterhead-bg {
                background-image: url('<?= htmlspecialchars($approvedLetterheadUrl) ?>') !important;
            }
        }
        <?php endif; ?>
    </style>
</head>
<body class="print-doc-body">

    <!-- SCREEN ONLY ACTION TOOLBAR -->
    <div class="action-bar">
        <?php if ($hasApprovedLetterhead): ?>
            <button class="btn btn-toggle-lh" id="toggleLetterheadBtn" onclick="toggleLetterheadMode();" title="Switch between Letterhead & Plain Layout">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
                <span id="toggleLetterheadTxt">Hide Letterhead</span>
            </button>
        <?php endif; ?>
        <button class="btn btn-print" onclick="window.print();">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
            Print PDF
        </button>
        <?php if (!empty($buyerEmail)): ?>
            <a href="mailto:<?= htmlspecialchars($buyerEmail) ?>?subject=Order%20<?= urlencode($orderNo) ?>" class="btn btn-mail">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                Send Mail
            </a>
        <?php endif; ?>
    </div>

    <div class="page-container <?= $hasApprovedLetterhead ? 'with-letterhead-bg' : '' ?>" id="orderPageContainer">
        <div class="order-card">

            <!-- 1. BRAND HEADER -->
            <div class="brand-header">
                <table class="header-table">
                    <tr>
                        <td style="width: 45%;">
                            <img src="<?= htmlspecialchars($headerLogoUrl) ?>" alt="Company Logo" class="header-logo">
                        </td>
                        <td class="header-contact-cell" style="width: 55%;">
                            <?php if (!empty($order['document_header_details'])): ?>
                                <div style="white-space: pre-line; line-height: 1.5; font-size: 11px;">
                                    <?= htmlspecialchars($order['document_header_details']) ?>
                                </div>
                            <?php else: ?>
                                <div class="company-mfg-title"><?= htmlspecialchars($order['company_title'] ?: ($order['company_name'] ?: 'Mfg. : All Type of Fire Fighting Equipment, Stainless Steel Casting & Valve')) ?></div>
                                <div>e-mail: <?= htmlspecialchars($order['company_email'] ?: 'sales@armorfire.co.in / mahadevcasting@gmail.com') ?></div>
                                <div>Plot No. 43 To 46/2, R.S. No. 123 P2, I.E Diamond Ind. Area, Vavdi, Rajkot-360004</div>
                                <div>Customer Care: <strong><?= htmlspecialchars($order['company_phone'] ?: '+91 9925187072 / +91 9978807072') ?></strong></div>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- 2. COLORFUL TITLE & MSME STRIP -->
            <div class="meta-strip">
                <div class="meta-strip-title"><?= htmlspecialchars($docTitle) ?></div>
                <div class="meta-strip-msme">
                    MSME Reg No.: UDYAM-GJ-20-0035299 | Type: Small
                </div>
            </div>

            <!-- 3. BUYER & ORDER DETAILS CARDS -->
            <div class="info-cards-wrapper">
                <table class="info-grid-table">
                    <tr>
                        <td class="buyer-box">
                            <span class="section-tag">Customer</span>
                            <div class="buyer-firm-name"><?= htmlspecialchars($buyerFirm ?: ($buyerPerson ?: '-')) ?></div>
                            <?php if (!empty($buyerPerson) && $buyerPerson !== $buyerFirm): ?>
                                <div class="buyer-contact-line"><strong>Attn:</strong> <?= htmlspecialchars($buyerPerson) ?></div>
                            <?php endif; ?>
                            <div class="buyer-contact-line"><strong>Billing:</strong> <?= nl2br(htmlspecialchars($buyerAddress ?: 'Rajkot, Gujarat, India')) ?></div>
                            <?php if (!empty($shippingAddress)): ?>
                                <div class="buyer-contact-line"><strong>Shipping:</strong> <?= nl2br(htmlspecialchars($shippingAddress)) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($buyerPincode)): ?>
                                <div class="buyer-contact-line">PINCODE: <?= htmlspecialchars($buyerPincode) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($buyerEmail)): ?>
                                <div class="buyer-contact-line">Email: <?= htmlspecialchars($buyerEmail) ?></div>
                            <?php endif; ?>
                            <div>
                                <span class="buyer-gstin-badge">GSTIN / UEN: <?= htmlspecialchars($buyerGst ?: '-') ?></span>
                            </div>
                        </td>

                        <td class="order-meta-box">
                            <span class="section-tag">Order Summary</span>
                            <div class="meta-pill-row">
                                <span class="meta-pill-label">Order No.</span>
                                <span class="meta-pill-val"><?= htmlspecialchars($orderNo) ?></span>
                            </div>
                            <div class="meta-pill-row">
                                <span class="meta-pill-label">Order Date</span>
                                <span class="meta-pill-val"><?= htmlspecialchars($orderDate) ?></span>
                            </div>
                            <?php if (!empty($order['challan_no'])): ?>
                                <div class="meta-pill-row">
                                    <span class="meta-pill-label">Challan No.</span>
                                    <span class="meta-pill-val"><?= htmlspecialchars($order['challan_no']) ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($order['po_no'])): ?>
                                <div class="meta-pill-row">
                                    <span class="meta-pill-label">PO No. & Date</span>
                                    <span class="meta-pill-val"><?= htmlspecialchars($order['po_no']) ?><?= !empty($order['po_date']) ? ' (' . date('d-M-Y', strtotime($order['po_date'])) . ')' : '' ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($order['transporter_detail_name'])): ?>
                                <div class="meta-pill-row">
                                    <span class="meta-pill-label">Transporter</span>
                                    <span class="meta-pill-val"><?= htmlspecialchars($order['transporter_detail_name']) ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($order['booking_place'])): ?>
                                <div class="meta-pill-row">
                                    <span class="meta-pill-label">Booking Place</span>
                                    <span class="meta-pill-val"><?= htmlspecialchars($order['booking_place']) ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="meta-pill-row">
                                <span class="meta-pill-label">Client Code</span>
                                <span class="meta-pill-val"><?= htmlspecialchars($clientCode) ?></span>
                            </div>
                            <div class="meta-pill-row" style="margin-bottom: 0;">
                                <span class="meta-pill-label">Sales Person</span>
                                <span class="meta-pill-val"><?= htmlspecialchars($salesPersonName) ?></span>
                            </div>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- 4. ITEMS TABLE (With Integrated HSN & GST Tax Breakdown) -->
            <div class="table-wrapper">
                <table class="items-table">
                    <thead>
                        <tr>
                            <th style="width: 3.5%;">#</th>
                            <th style="width: 6%;">Img</th>
                            <th style="width: 19%; text-align: left; padding-left: 6px;">Description of Goods</th>
                            <th style="width: 7.5%;">HSN/SAC</th>
                            <th style="width: 7%;">Brand</th>
                            <th style="width: 7%;">Price (₹)</th>
                            <th style="width: 4.5%;">Qty</th>
                            <th style="width: 6%;">Disc</th>
                            <th style="width: 7%;">Rate (₹)</th>
                            <th style="width: 10%;">Taxable Val</th>
                            <?php if ($isGujarat): ?>
                                <th style="width: 7%;">CGST<br><span style="font-size: 8.5px; font-weight: normal;">(Amt)</span></th>
                                <th style="width: 7%;">SGST<br><span style="font-size: 8.5px; font-weight: normal;">(Amt)</span></th>
                            <?php else: ?>
                                <th style="width: 14%;">IGST<br><span style="font-size: 8.5px; font-weight: normal;">(Rate & Amt)</span></th>
                            <?php endif; ?>
                            <th style="width: 11%; text-align: right; padding-right: 6px;">Total (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $sr = 1;
                        $totalQty = 0;
                        if (!empty($items)):
                            foreach ($items as $it): 
                                $qty = (float)($it['qty_nos'] ?? ($it['qty'] ?? 0));
                                $totalQty += $qty;
                                $pCode = !empty($it['pv_product_code']) ? $it['pv_product_code'] : ($it['product_code'] ?? '');
                                $pName = $it['product_name'] ?: ($it['description'] ?: 'Product');
                                $brandName = $it['brand_name'] ?: 'ARMOR FIRE';
                                $price = (float)($it['price'] ?? 0);
                                $rate = (float)$it['rate'];
                                $discPercent = (float)($it['discount_percentage'] ?? 0);
                                $discFlat = (float)($it['discount_flat'] ?? 0);
                                $taxableAmount = (float)($it['taxable_amount'] ?? ($it['amount'] ?? ($qty * $rate)));
                                $hsn = !empty($it['hsn_code']) ? $it['hsn_code'] : (!empty($it['p_hsn']) ? $it['p_hsn'] : '84818020');
                                $taxRate = (float)($it['tax_percentage'] ?? 18);
                                $taxAmount = (float)($it['tax_amount'] ?? 0);
                                $cgstRate = $taxRate / 2;
                                $cgstAmount = $taxAmount / 2;
                                $sgstRate = $taxRate / 2;
                                $sgstAmount = $taxAmount / 2;
                                $itemFinalTotal = (float)($it['sub_total'] ?? ($taxableAmount + $taxAmount));

                                // Format discount text: percentage, flat, or -
                                if ($discPercent > 0) {
                                    $discText = $discPercent . '%';
                                } elseif ($discFlat > 0) {
                                    $discText = '₹' . number_format($discFlat, 2);
                                } else {
                                    $discText = '-';
                                }

                                $prodImgUrl = '';
                                if (!empty($it['product_image']) && file_exists(BASE_PATH . '/uploads/product/' . $it['product_image'])) {
                                    $prodImgUrl = SITE_URL . 'uploads/product/' . $it['product_image'];
                                }
                        ?>
                            <tr>
                                <td class="text-center" style="font-weight: 700; color: #64748b;"><?= $sr++ ?></td>
                                <td class="text-center">
                                    <div class="item-thumb-box">
                                        <?php if (!empty($prodImgUrl)): ?>
                                            <img src="<?= htmlspecialchars($prodImgUrl) ?>" alt="Product" class="item-thumb">
                                        <?php else: ?>
                                            <span style="font-size: 8px; color: #94a3b8;">N/A</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-left" style="padding-left: 8px;">
                                    <strong style="color: #0f172a;"><?= htmlspecialchars($pName) ?></strong>
                                    <?php if (!empty($it['variant_name'])): ?>
                                        <span style="color: #64748b; font-size: 10px;">(<?= htmlspecialchars($it['variant_name']) ?>)</span>
                                    <?php endif; ?>
                                    <?php if (!empty($it['description']) && trim($it['description']) !== trim($pName)): ?>
                                        <div style="font-size: 9.5px; color: #64748b; margin-top: 2px;"><?= nl2br(htmlspecialchars($it['description'])) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center" style="font-weight: 600; color: #334155;"><?= htmlspecialchars($hsn) ?></td>
                                <td class="text-center"><span style="font-weight: 600; color: var(--theme-primary);"><?= htmlspecialchars($brandName) ?></span></td>
                                <td class="text-right"><?= number_format($price, 2) ?></td>
                                <td class="text-center" style="font-weight: 700;"><?= $qty ?></td>
                                <td class="text-center"><?= htmlspecialchars($discText) ?></td>
                                <td class="text-right"><?= number_format($rate, 2) ?></td>
                                <td class="text-right" style="font-weight: 600;"><?= number_format($taxableAmount, 2) ?></td>
                                <?php if ($isGujarat): ?>
                                    <td class="text-right" style="font-size: 10px;">
                                        <span style="color: #64748b; font-size: 9px;"><?= $cgstRate ?>%:</span> <?= number_format($cgstAmount, 2) ?>
                                    </td>
                                    <td class="text-right" style="font-size: 10px;">
                                        <span style="color: #64748b; font-size: 9px;"><?= $sgstRate ?>%:</span> <?= number_format($sgstAmount, 2) ?>
                                    </td>
                                <?php else: ?>
                                    <td class="text-right" style="font-size: 10px;">
                                        <span style="color: #64748b; font-size: 9px;"><?= $taxRate ?>%:</span> <?= number_format($taxAmount, 2) ?>
                                    </td>
                                <?php endif; ?>
                                <td class="text-right nowrap" style="font-weight: 700; color: #0f172a; padding-right: 5px;"><?= number_format($itemFinalTotal, 2) ?></td>
                            </tr>
                        <?php 
                            endforeach;
                        ?>
                            <!-- Subtotal / Summary Row inside Items Table -->
                            <tr style="background: #f8fafc; font-weight: 700; border-top: 1.5px solid #cbd5e1;">
                                <td colspan="6" class="text-center" style="color: #0f172a; text-transform: uppercase; font-size: 10.5px;">Total</td>
                                <td class="text-center"><?= $totalQty ?></td>
                                <td colspan="2"></td>
                                <td class="text-right nowrap">₹&nbsp;<?= number_format($totalTaxableVal, 2) ?></td>
                                <?php if ($isGujarat): ?>
                                    <td class="text-right nowrap">₹&nbsp;<?= number_format($totalGstVal / 2, 2) ?></td>
                                    <td class="text-right nowrap">₹&nbsp;<?= number_format($totalGstVal / 2, 2) ?></td>
                                <?php else: ?>
                                    <td class="text-right nowrap">₹&nbsp;<?= number_format($totalGstVal, 2) ?></td>
                                <?php endif; ?>
                                <td class="text-right nowrap" style="padding-right: 5px; color: var(--theme-primary);">₹&nbsp;<?= number_format($totalTaxableVal + $totalGstVal, 2) ?></td>
                            </tr>
                        <?php
                        else: 
                        ?>
                            <tr>
                                <td colspan="<?= $isGujarat ? 12 : 11 ?>" class="text-center" style="padding: 20px; color: #64748b;">No products added to this order.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- 5. TERMS & BANK (LEFT) + TOTALS TABLE (RIGHT) -->
            <div class="bottom-split-section">
                <table class="bottom-grid-table">
                    <tr>
                        <td class="bottom-left-col">
                            <!-- Amount in words -->
                            <div class="amount-words-card">
                                <div class="amount-words-lbl">Grand Total In Words:</div>
                                <div class="amount-words-val"><?= htmlspecialchars($grandTotalInWords) ?></div>
                            </div>

                            <!-- Bank Details -->
                            <div class="bank-card">
                                <div class="bank-card-title">Bank Details:</div>
                                <?php if (!empty($bankDetailsRaw)): ?>
                                    <div class="bank-content-wrap">
                                        <?php 
                                        $renderedBank = $bankDetailsRaw;
                                        if (strpos($renderedBank, 'data-list="bullet"') !== false || strpos($renderedBank, "data-list='bullet'") !== false) {
                                            $renderedBank = preg_replace('/<ol(\s+[^>]*)?>/i', '<ul$1 style="list-style-type: disc !important; padding-left: 18px !important; margin: 0 !important;">', $renderedBank);
                                            $renderedBank = preg_replace('/<\/ol>/i', '</ul>', $renderedBank);
                                            $renderedBank = str_replace(['data-list="bullet"', "data-list='bullet'"], 'style="list-style-type: disc !important;"', $renderedBank);
                                        }
                                        if ($renderedBank !== strip_tags($renderedBank)) {
                                            echo $renderedBank;
                                        } else {
                                            echo nl2br(htmlspecialchars($renderedBank));
                                        }
                                        ?>
                                    </div>
                                <?php else: ?>
                                    <div class="bank-line"><strong>Bank Name:</strong> ICICI BANK</div>
                                    <div class="bank-line"><strong>A/C No:</strong> 21910510002151</div>
                                    <div class="bank-line"><strong>IFSC Code:</strong> ICIC0002191</div>
                                    <div class="bank-line"><strong>Branch:</strong> UNIVERSITY ROAD, RAJKOT</div>
                                <?php endif; ?>
                            </div>

                            <!-- Terms and Condition List -->
                            <div class="terms-card">
                                <div class="terms-card-title">Terms & Conditions:</div>
                                <ul class="terms-list-wrap">
                                <?php 
                                $tcContent = trim($order['terms_conditions_content'] ?? '');
                                if (!empty($tcContent)): 
                                    $stripped = strip_tags($tcContent, '<p><li><br>');
                                    $rawPoints = preg_split('/(<p[^>]*>|<\/p>|<li[^>]*>|<\/li>|<br\s*\/?>)/i', $stripped, -1, PREG_SPLIT_NO_EMPTY);
                                    $cleanPoints = [];
                                    foreach ($rawPoints as $pt) {
                                        $pt = trim(html_entity_decode(strip_tags($pt)));
                                        $pt = ltrim($pt, "•· \t\n\r\0\x0B");
                                        if ($pt !== '') $cleanPoints[] = $pt;
                                    }
                                    if (empty($cleanPoints)) {
                                        $cleanPoints = [strip_tags($tcContent)];
                                    }
                                    foreach ($cleanPoints as $pt):
                                ?>
                                    <li class="term-item"><?= htmlspecialchars($pt) ?></li>
                                <?php 
                                    endforeach;
                                else: 
                                ?>
                                    <li class="term-item">All Rates are Ex Factory.</li>
                                    <li class="term-item">GST Applicable Extra as per norms.</li>
                                    <li class="term-item">Freight Charges Applicable Extra.</li>
                                    <li class="term-item">Payment Terms : Advance</li>
                                    <li class="term-item">All Disputes subject to Rajkot Jurisdiction.</li>
                                <?php endif; ?>
                                </ul>
                            </div>
                        </td>

                        <td class="bottom-right-col">
                            <div class="totals-card">
                                <table class="totals-table">
                                    <tr>
                                        <td class="td-label">Discount (<?= (float)($order['cash_discount_percent'] ?? 0) ?>%)</td>
                                        <td class="td-val">₹ <?= number_format((float)($order['cash_discount_amount'] ?? 0), 2) ?></td>
                                    </tr>
                                    <tr>
                                        <td class="td-label">Sub Total</td>
                                        <td class="td-val">₹ <?= number_format((float)($order['sub_total'] ?? $totalTaxableVal), 2) ?></td>
                                    </tr>
                                    <tr>
                                        <td class="td-label">Total Taxable Amount</td>
                                        <td class="td-val">₹ <?= number_format((float)($order['total_taxable'] ?? $totalTaxableVal), 2) ?></td>
                                    </tr>
                                    <?php if ($isGujarat): ?>
                                        <tr>
                                            <td class="td-label">CGST Amount</td>
                                            <td class="td-val">₹ <?= number_format((float)($order['total_tax'] ?? $totalGstVal) / 2, 2) ?></td>
                                        </tr>
                                        <tr>
                                            <td class="td-label">SGST Amount</td>
                                            <td class="td-val">₹ <?= number_format((float)($order['total_tax'] ?? $totalGstVal) / 2, 2) ?></td>
                                        </tr>
                                    <?php else: ?>
                                        <tr>
                                            <td class="td-label">IGST Amount</td>
                                            <td class="td-val">₹ <?= number_format((float)($order['total_tax'] ?? $totalGstVal), 2) ?></td>
                                        </tr>
                                    <?php endif; ?>
                                    <tr>
                                        <td class="td-label">Round Off</td>
                                        <td class="td-val">₹ <?= number_format((float)($order['round_off'] ?? 0), 2) ?></td>
                                    </tr>
                                    <tr class="grand-row">
                                        <td style="color: #fff;">Grand Total</td>
                                        <td class="td-val" style="color: #fff;">₹ <?= number_format($grandTotal, 2) ?></td>
                                    </tr>
                                </table>
                            </div>

                            <?php 
                            $rawRemark = trim($order['remark'] ?? '');
                            $plainRemark = trim(strip_tags($rawRemark));
                            if ($rawRemark !== '' && ($plainRemark !== '' || strpos($rawRemark, '<img') !== false)): 
                                if (strpos($rawRemark, '<') !== false && strpos($rawRemark, '>') !== false) {
                                    $remarkHtml = $rawRemark;
                                } else {
                                    $remarkHtml = nl2br(htmlspecialchars($rawRemark));
                                }
                            ?>
                                <div class="remarks-card">
                                    <div class="remarks-card-title">Remarks:</div>
                                    <div class="remarks-card-body"><?= $remarkHtml ?></div>
                                </div>
                            <?php endif; ?>

                            <div class="contact-person-strip" style="margin-top: 10px; font-size: 10.5px; color: var(--clr-text-muted); line-height: 1.4;">
                                <div>Contact Person: <strong style="color: var(--theme-primary);"><?= htmlspecialchars($salesPersonName) ?></strong></div>
                                <div>Created By: <strong style="color: var(--clr-text-dark);"><?= htmlspecialchars($editedByName) ?></strong></div>
                            </div>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- 7. FOOTER SECTION -->
            <div class="footer-section">
                <table class="footer-table">
                    <tr>
                        <td class="footer-notes">
                            <?php if (!empty($order['document_footer_details'])): ?>
                                <div style="white-space: pre-line; line-height: 1.5; font-size: 10.5px;">
                                    <?= htmlspecialchars($order['document_footer_details']) ?>
                                </div>
                            <?php else: ?>
                                <strong style="color: #0f172a;">Terms & Conditions:</strong><br>
                                1. Goods once sold will not be taken back.<br>
                                2. Interest @18% p.a. will be charged if payment is not received within due date.<br>
                                3. Our responsibility ceases as soon as the goods leave our premises.<br>
                                4. Above Rates are Ex-Factory rates. G.S.T. & FREIGHT CHARGES EXTRA.<br>
                                <span style="font-style: italic;">*Subject to RAJKOT Jurisdiction only. E.&O.E.*</span>
                            <?php endif; ?>
                        </td>
                        <td class="footer-sign-cell">
                            <div class="company-auth-title">For, <?= htmlspecialchars($order['company_title'] ?: ($order['company_name'] ?: 'ARMOR STEEL INDUSTRIES PRIVATE LIMITED')) ?></div>
                            <div class="sign-line">(Authorised Signatory)</div>
                        </td>
                    </tr>
                </table>
            </div>

        </div>
    </div>

    <?php if ($hasApprovedLetterhead): ?>
    <script>
        function toggleLetterheadMode() {
            var container = document.getElementById('orderPageContainer');
            var txt = document.getElementById('toggleLetterheadTxt');
            if (container.classList.contains('with-letterhead-bg')) {
                container.classList.remove('with-letterhead-bg');
                txt.textContent = 'Show Letterhead';
            } else {
                container.classList.add('with-letterhead-bg');
                txt.textContent = 'Hide Letterhead';
            }
        }
    </script>
    <?php endif; ?>

</body>
</html>
