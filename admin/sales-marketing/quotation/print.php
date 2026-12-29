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
    die('<div style="text-align:center; padding: 50px; font-family: sans-serif;"><h3>Invalid Quotation ID</h3><p><a href="javascript:window.close();">Close Window</a></p></div>');
}

// Fetch Quotation Data
$quotation = db_row("SELECT q.*, 
                            u.name AS sales_executive_name,
                            cr.name AS created_by_name,
                            tb.name AS transport_by_name,
                            td.name AS transporter_name
                     FROM quotation q
                     LEFT JOIN users u ON u.id = q.sales_executive_id
                     LEFT JOIN users cr ON cr.id = q.created_by
                     LEFT JOIN transport_by tb ON tb.id = q.transport_by_id
                     LEFT JOIN transporter_detail td ON td.id = q.transporter_detail_id
                     WHERE q.id = $id LIMIT 1");

if (!$quotation) {
    die('<div style="text-align:center; padding: 50px; font-family: sans-serif;"><h3>Quotation not found.</h3></div>');
}

$hasOrderRow = db_row("SELECT id FROM orders WHERE quotation_id = $id LIMIT 1");
$hasOrder = !empty($hasOrderRow['id']);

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

$quotation = array_merge($company, $quotation);

// Fetch Customer & State
$customer = db_row("SELECT c.*, s.name AS state_name 
                    FROM customer c 
                    LEFT JOIN state s ON s.id = c.state_id 
                    WHERE c.id = " . (int)$quotation['customer_id'] . " LIMIT 1");

// Fetch Quotation Items
$items = db_rows("SELECT qi.*, 
                         p.name AS product_name,
                         p.image AS product_image,
                         p.hsn_code AS p_hsn,
                         b.name AS brand_name,
                         u.name AS unit_name,
                         pv.product_code AS pv_product_code,
                         v.name AS variant_name
                  FROM quotation_items qi
                  LEFT JOIN product p ON p.id = qi.product_id
                  LEFT JOIN brand b ON b.id = qi.brand_id
                  LEFT JOIN unit u ON u.id = qi.unit_id
                  LEFT JOIN product_variant pv ON (pv.product_id = qi.product_id AND pv.variant_id = qi.variant_id)
                  LEFT JOIN variant v ON v.id = qi.variant_id
                  WHERE qi.quotation_id = $id
                  ORDER BY qi.id ASC");

// Parse Bank details - strictly prioritizing company_setting table
$bankDetailsRaw = '';
if (!empty($companySetting['bank_details'])) {
    $bankDetailsRaw = trim($companySetting['bank_details']);
} elseif (!empty($quotation['company_bank'])) {
    $bankDetailsRaw = trim($quotation['company_bank']);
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

// Totals come from the saved quotation. A discount on the whole quotation lowers the taxable value of every item,
// so the tax summary is scaled by the same ratio.
$itemsTotal = 0;
foreach ($items as $item) {
    $itemsTotal += (float)$item['taxable_amount'];
}
$finalTaxable = (float)$quotation['total_taxable'];
$totalTax = (float)$quotation['total_tax'];
$discountRatio = $itemsTotal > 0 ? $finalTaxable / $itemsTotal : 1;
$gstOn = !empty($quotation['gst_on_off']);

// Tax summary by HSN and GST rate
$taxSummary = [];
foreach ($items as $item) {
    $hsn = $item['hsn_code'] ?: ($item['p_hsn'] ?: '84818020');
    $taxPercent = $gstOn ? (float)$item['tax_percentage'] : 0;
    $key = $hsn . '|' . $taxPercent;
    $taxSummary[$key] = $taxSummary[$key] ?? ['hsn' => $hsn, 'rate' => $taxPercent, 'taxable' => 0, 'tax' => 0];
    $taxable = (float)$item['taxable_amount'] * $discountRatio;
    $taxSummary[$key]['taxable'] += $taxable;
    $taxSummary[$key]['tax'] += $taxable * $taxPercent / 100;
}

$grandTotal = (float)($quotation['grand_total'] ?? 0);
$grandTotalInWords = numberToWordsIndian($grandTotal);

// Company Header Logo Path
$headerLogoUrl = SITE_URL . 'assets/image/crm_logo1.png';
if (!empty($quotation['company_header'])) {
    if (file_exists(BASE_PATH . '/uploads/system/' . $quotation['company_header'])) {
        $headerLogoUrl = SITE_URL . 'uploads/system/' . $quotation['company_header'];
    } elseif (file_exists(BASE_PATH . '/uploads/company/' . $quotation['company_header'])) {
        $headerLogoUrl = SITE_URL . 'uploads/company/' . $quotation['company_header'];
    }
} elseif (file_exists(BASE_PATH . '/assets/image/crm_logo.png')) {
    $headerLogoUrl = SITE_URL . 'assets/image/crm_logo.png';
}

// Approved Letterhead Path (Full A4 background)
$hasApprovedLetterhead = false;
$approvedLetterheadUrl = '';
if (!empty($quotation['approved_letterhead'])) {
    if (file_exists(BASE_PATH . '/uploads/system/' . $quotation['approved_letterhead'])) {
        $hasApprovedLetterhead = true;
        $approvedLetterheadUrl = SITE_URL . 'uploads/system/' . $quotation['approved_letterhead'];
    } elseif (file_exists(BASE_PATH . '/uploads/company/' . $quotation['approved_letterhead'])) {
        $hasApprovedLetterhead = true;
        $approvedLetterheadUrl = SITE_URL . 'uploads/company/' . $quotation['approved_letterhead'];
    }
}

$quotationNo = $quotation['quotation_no'] ?? '-';
$quotationDate = !empty($quotation['quotation_date']) ? date('d-M-Y', strtotime($quotation['quotation_date'])) : date('d-M-Y');
$buyerFirm = !empty($customer['firm_name']) ? $customer['firm_name'] : ($customer['person_name'] ?? '');
$buyerPerson = $customer['person_name'] ?? '';
$buyerAddress = !empty($quotation['billing_address']) ? $quotation['billing_address'] : ($customer['billing_address'] ?? ($customer['address'] ?? ''));
$buyerCity = $customer['city_name'] ?? '';
$buyerPincode = $customer['pincode'] ?? '';
$buyerEmail = $customer['email'] ?? '';
$buyerGst = $customer['gst_no'] ?? '';
$clientCode = $customer['client_code'] ?? ($customer['id'] ?? '-');
$salesPersonName = $quotation['sales_executive_name'] ?? ($quotation['created_by_name'] ?? 'Admin');
$editedByName = !empty($quotation['created_by_name']) ? $quotation['created_by_name'] : 'Admin';

$shippingAddress = !empty($quotation['shipping_address']) ? $quotation['shipping_address'] : $buyerAddress;
$showDiscount = false;
foreach ($items as $i => $it) {
    $items[$i]['image_url'] = '';
    if (!empty($it['product_image']) && file_exists(BASE_PATH . '/uploads/product/' . $it['product_image'])) {
        $items[$i]['image_url'] = SITE_URL . 'uploads/product/' . $it['product_image'];
            }
    if ((float)$it['discount_percentage'] > 0 || (float)$it['discount_flat'] > 0) {
        $showDiscount = true;
    }
}
$money = fn($n) => number_format((float)$n, 2);
$num = fn($n) => rtrim(rtrim(number_format((float)$n, 2, '.', ''), '0'), '.');
$docTitle = !empty($quotation['quotation_title']) ? $quotation['quotation_title'] : 'RATE CONFIRMATION QUOTATION';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quotation - <?= htmlspecialchars($quotationNo) ?></title>
    <link href="<?= SITE_URL ?>assets/libs/sansation/sansation.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= SITE_URL ?>assets/css/custom.css?v=<?= filemtime(BASE_PATH . '/assets/css/custom.css') ?>">
    <link rel="stylesheet" href="<?= SITE_URL ?>assets/css/quotation-print.css?v=<?= filemtime(BASE_PATH . '/assets/css/quotation-print.css') ?>">
</head>
<body class="print-doc-body">

    <!-- SCREEN ONLY ACTION TOOLBAR -->
    <div class="action-bar">
        <?php if ($hasApprovedLetterhead): ?>
            <button class="btn btn-toggle-lh" id="toggleLetterheadBtn" title="Switch between Letterhead & Plain Layout">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
                <span id="toggleLetterheadTxt">Hide Letterhead</span>
            </button>
        <?php endif; ?>
        <button class="btn btn-print" onclick="window.print();">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
            Print PDF
        </button>
        <a href="mailto:<?= htmlspecialchars($buyerEmail) ?>?subject=Quotation%20<?= urlencode($quotationNo) ?>" class="btn btn-mail">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
            Send Mail
        </a>
        <?php if (!$hasOrder): ?>
        <a href="<?= SITE_URL ?>all-orders/add?quotation_id=<?= encrypt_id($id) ?>" class="btn btn-order" target="_blank">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
            Generate Order
        </a>
        <?php endif; ?>
    </div>

    <!-- One sheet with everything; assets/js/quotation-print.js splits it into pages -->
    <div class="q-doc <?= $hasApprovedLetterhead ? '' : 'q-plain' ?>" id="quotationDoc">
      <div class="q-sheet">
        <?php if ($hasApprovedLetterhead): ?>
            <img class="q-letterhead" src="<?= htmlspecialchars($approvedLetterheadUrl) ?>" alt="">
        <?php endif; ?>
        <div class="q-box">

            <!-- Header for the plain layout (no letterhead) -->
            <div class="brand-header">
                <table class="header-table">
                    <tr>
                        <td style="width: 45%;">
                            <img src="<?= htmlspecialchars($headerLogoUrl) ?>" alt="Company Logo" class="header-logo">
                        </td>
                        <td class="header-contact-cell" style="width: 55%;">
                            <?php if (!empty($quotation['document_header_details'])): ?>
                                <div style="white-space: pre-line; line-height: 1.5; font-size: 11px;">
                                    <?= htmlspecialchars($quotation['document_header_details']) ?>
                                </div>
                            <?php else: ?>
                                <div class="company-mfg-title"><?= htmlspecialchars($quotation['company_name'] ?: 'Mfg. : All Type of Fire Fighting Equipment, Stainless Steel Casting & Valve') ?></div>
                                <div>e-mail: <?= htmlspecialchars($quotation['company_email'] ?: 'sales@armorfire.co.in / mahadevcasting@gmail.com') ?></div>
                                <div>Plot No. 43 To 46/2, R.S. No. 123 P2, I.E Diamond Ind. Area, Vavdi, Rajkot-360004</div>
                                <div>Customer Care: <strong><?= htmlspecialchars($quotation['company_phone'] ?: '+91 9925187072 / +91 9978807072') ?></strong></div>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="q-title"><?= htmlspecialchars($docTitle) ?><span class="q-page-no"></span></div>

            <!-- Customer and quotation details -->
            <div class="q-parties">
                <div class="q-party">
                    <div class="q-label">Buyer (Bill to)</div>
                    <div class="q-name"><?= htmlspecialchars($buyerFirm ?: '-') ?></div>
                    <?php if ($buyerPerson !== '' && $buyerPerson !== $buyerFirm): ?>
                        <div>Attn: <?= htmlspecialchars($buyerPerson) ?></div>
                    <?php endif; ?>
                    <div><?= nl2br(htmlspecialchars($buyerAddress)) ?></div>
                    <?php if ($customerState !== '' || !empty($buyerPincode)): ?>
                        <div><?= htmlspecialchars(implode(' - ', array_filter([$customerState, $buyerPincode]))) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($customer['mobile_no'])): ?><div>Mobile: <?= htmlspecialchars($customer['mobile_no']) ?></div><?php endif; ?>
                    <?php if ($buyerEmail !== ''): ?><div>Email: <?= htmlspecialchars($buyerEmail) ?></div><?php endif; ?>
                    <div><strong>GSTIN/UIN: <?= htmlspecialchars($buyerGst ?: '-') ?></strong></div>
                </div>
                <div class="q-party">
                    <div class="q-label">Consignee (Ship to)</div>
                    <div class="q-name"><?= htmlspecialchars($buyerFirm ?: '-') ?></div>
                    <div><?= nl2br(htmlspecialchars($shippingAddress)) ?></div>
                </div>
                <div>
                    <table class="q-meta">
                        <tr><td>Quotation No.</td><td><?= htmlspecialchars($quotationNo) ?></td></tr>
                        <tr><td>Date</td><td><?= htmlspecialchars($quotationDate) ?></td></tr>
                        <tr><td>Client Code</td><td><?= htmlspecialchars($clientCode) ?></td></tr>
                        <tr><td>Sales Person</td><td><?= htmlspecialchars($salesPersonName) ?></td></tr>
                        <tr><td>Transport By</td><td><?= htmlspecialchars($quotation['transport_by_name'] ?: '-') ?></td></tr>
                        <tr><td>Transporter</td><td><?= htmlspecialchars($quotation['transporter_name'] ?: '-') ?></td></tr>
                        <tr><td>Delivery</td><td><?= htmlspecialchars($quotation['delivery'] ?: '-') ?></td></tr>
                    </table>
                </div>
            </div>

            <!-- Items -->
            <div class="q-items">
                <table>
                    <colgroup>
                        <col style="width: 9mm">
                        <col>
                        <col style="width: 21mm">
                        <col style="width: 21mm">
                        <col style="width: 12mm">
                        <col style="width: 15mm">
                        <?php if ($showDiscount): ?>
                            <col style="width: 20mm">
                            <col style="width: 16mm">
                        <?php endif; ?>
                        <col style="width: 21mm">
                        <col style="width: 28mm">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>Sr.</th>
                            <th>Description of Goods</th>
                            <th>HSN/SAC</th>
                            <th>Brand</th>
                            <th>GST %</th>
                            <th>Qty</th>
                            <?php if ($showDiscount): ?>
                                <th>Price</th>
                                <th>Disc.</th>
                            <?php endif; ?>
                            <th>Rate</th>
                            <th>Amount (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $totalNos = 0; foreach ($items as $i => $it): $totalNos += (float)$it['qty_nos']; ?>
                            <tr class="q-row">
                                <td class="c"><?= $i + 1 ?></td>
                                <td>
                                    <?php if ($it['image_url'] !== ''): ?><img class="q-thumb" src="<?= htmlspecialchars($it['image_url']) ?>" alt=""><?php endif; ?>
                                    <div class="q-desc">
                                        <strong><?= htmlspecialchars($it['product_name'] ?: ($it['description'] ?: 'Product')) ?></strong>
                                        <?php if (!empty($it['variant_name'])): ?><br><?= htmlspecialchars($it['variant_name']) ?><?php endif; ?>
                                    </div>
                                </td>
                                <td class="c"><?= htmlspecialchars($it['hsn_code'] ?: ($it['p_hsn'] ?: '84818020')) ?></td>
                                <td class="c"><?= htmlspecialchars($it['brand_name'] ?: 'ARMOR FIRE') ?></td>
                                <td class="c"><?= $gstOn ? $num($it['tax_percentage']) . '%' : '-' ?></td>
                                <td class="r"><strong><?= $num($it['qty_nos']) ?></strong></td>
                                <?php if ($showDiscount): ?>
                                    <td class="r"><?= $money($it['price']) ?></td>
                                    <td class="r"><?= (float)$it['discount_percentage'] > 0 ? $num($it['discount_percentage']) . '%' : ((float)$it['discount_flat'] > 0 ? $money($it['discount_flat']) : '-') ?></td>
                                <?php endif; ?>
                                <td class="r"><?= $money($it['rate']) ?></td>
                                <td class="r"><strong><?= $money($it['taxable_amount']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="q-fill"><?= str_repeat('<td></td>', $showDiscount ? 10 : 8) ?></tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td></td>
                            <td class="r">Total</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td class="r"><?= $num($totalNos) ?></td>
                            <?php if ($showDiscount): ?><td></td><td></td><?php endif; ?>
                            <td></td>
                            <td class="r"><?= $money($itemsTotal) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Tax summary and totals -->
            <div class="q-split q-end">
                <div>
                    <table class="q-tax">
                        <thead>
                            <tr>
                                <th>HSN/SAC</th>
                                <th>Taxable Value</th>
                                <?php if ($isGujarat): ?>
                                    <th>CGST</th>
                                    <th>SGST</th>
                                <?php else: ?>
                                    <th>IGST</th>
                                <?php endif; ?>
                                <th>Total Tax</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($taxSummary as $t): ?>
                                <tr>
                                    <td class="c"><?= htmlspecialchars($t['hsn']) ?></td>
                                    <td class="r"><?= $money($t['taxable']) ?></td>
                                    <?php if ($isGujarat): ?>
                                        <td class="r"><?= $num($t['rate'] / 2) ?>% : <?= $money($t['tax'] / 2) ?></td>
                                        <td class="r"><?= $num($t['rate'] / 2) ?>% : <?= $money($t['tax'] / 2) ?></td>
                                    <?php else: ?>
                                        <td class="r"><?= $num($t['rate']) ?>% : <?= $money($t['tax']) ?></td>
                                    <?php endif; ?>
                                    <td class="r"><?= $money($t['tax']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td class="r">Total</td>
                                <td class="r"><?= $money($finalTaxable) ?></td>
                                <?php if ($isGujarat): ?>
                                    <td class="r"><?= $money($totalTax / 2) ?></td>
                                    <td class="r"><?= $money($totalTax / 2) ?></td>
                                <?php else: ?>
                                    <td class="r"><?= $money($totalTax) ?></td>
                                <?php endif; ?>
                                <td class="r"><?= $money($totalTax) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="q-totals-cell">
                    <table class="q-totals">
                        <?php
                        $cashDiscount = (float)$quotation['cash_discount_amount'];
                        $extraDiscount = (float)$quotation['additional_discount_amount'];
                        $totalLines = [['Total Amount', $itemsTotal]];
                        if ($cashDiscount > 0) $totalLines[] = ['Less: Cash Discount (' . $num($quotation['cash_discount_percent']) . '%)', -$cashDiscount];
                        if ($extraDiscount > 0) $totalLines[] = ['Less: Additional Discount (' . $num($quotation['additional_discount_percent']) . '%)', -$extraDiscount];
                        if ($cashDiscount > 0 || $extraDiscount > 0) $totalLines[] = ['Taxable Amount', $finalTaxable];
                        if ($isGujarat) {
                            $totalLines[] = ['CGST', $totalTax / 2];
                            $totalLines[] = ['SGST', $totalTax / 2];
                        } else {
                            $totalLines[] = ['IGST', $totalTax];
                        }
                        if ((float)$quotation['tcs_amount'] > 0) $totalLines[] = ['TCS', $quotation['tcs_amount']];
                        $totalLines[] = ['Round Off', $quotation['round_off']];
                        foreach ($totalLines as [$label, $value]):
                        ?>
                            <tr><td><?= htmlspecialchars($label) ?></td><td class="r"><?= $money($value) ?></td></tr>
                        <?php endforeach; ?>
                        <tr class="q-grand"><td>Grand Total</td><td class="r">₹ <?= $money($grandTotal) ?></td></tr>
                    </table>
                </div>
            </div>
            <div class="q-words q-end">Amount Chargeable (in words): <strong>INR <?= htmlspecialchars($grandTotalInWords) ?></strong></div>

            <!-- Terms, bank details and remarks -->
            <?php
            $rawRemark = trim($quotation['remark'] ?? '');
            $plainRemark = trim(strip_tags($rawRemark));
            if ($rawRemark !== '' && ($plainRemark !== '' || strpos($rawRemark, '<img') !== false)):
                // Clean up rich text formatting if from Quill editor
                if (strpos($rawRemark, '<') !== false && strpos($rawRemark, '>') !== false) {
                    $remarkHtml = $rawRemark;
                } else {
                    $remarkHtml = nl2br(htmlspecialchars($rawRemark));
                }
            endif;
            ?>
            <div class="q-notes q-end">
                <div>
                    <div class="q-note">
                        <div class="q-head">Terms &amp; Conditions</div>
                                <ul>
                                <?php 
                                $tcContent = trim($quotation['terms_conditions_content'] ?? '');
                                if (!empty($tcContent)): 
                                    $stripped = strip_tags($tcContent, '<p><li><br>');
                                    $rawPoints = preg_split('/(<p[^>]*>|<\/p>|<li[^>]*>|<\/li>|<br\s*\/?>)/i', $stripped, -1, PREG_SPLIT_NO_EMPTY);
                                    $cleanPoints = [];
                                    foreach ($rawPoints as $pt) {
                                        $pt = trim(html_entity_decode(strip_tags($pt)));
                                        $pt = ltrim($pt, "•· \t\n\r\0\x0B"); // Remove manual bullet character so CSS bullet handles it identically
                                        if ($pt !== '') $cleanPoints[] = $pt;
                                    }
                                    if (empty($cleanPoints)) {
                                        $cleanPoints = [strip_tags($tcContent)];
                                    }
                                    foreach ($cleanPoints as $pt):
                                ?>
                                    <li><?= htmlspecialchars($pt) ?></li>
                                <?php 
                                    endforeach;
                                else: 
                                ?>
                                    <li>All Rates are Ex Factory.</li>
                                    <li>GST Applicable Extra as per norms.</li>
                                    <li>Freight Charges Applicable Extra.</li>
                                    <li>Payment Terms : Advance</li>
                                    <li>All Disputes subject to Rajkot Jurisdiction.</li>
                                <?php endif; ?>
                                </ul>

                        <strong>Quotation Offer Validity: 7 Days (Gun Metal Products valid for 3 days only)</strong>
                    </div>
                    <?php if (!empty($quotation['document_footer_details'])): ?>
                        <div class="q-note" style="white-space: pre-line;"><?= htmlspecialchars($quotation['document_footer_details']) ?></div>
                    <?php endif; ?>
                </div>
                <div>
                    <div class="q-note">
                        <div class="q-head">Company's Bank Details</div>
                                <?php if (!empty($bankDetailsRaw)): ?>
                                    <div class="bank-content-wrap">
                                        <?php 
                                        $renderedBank = $bankDetailsRaw;
                                        // Quill generates <ol><li data-list="bullet"> for bullet points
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
                    <?php if (!empty($remarkHtml)): ?>
                        <div class="q-note"><div class="q-head">Remarks</div><?= $remarkHtml ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="q-sign q-end">
                <div>
                    <div>Contact Person: <strong><?= htmlspecialchars($salesPersonName) ?></strong></div>
                    <div>Prepared By: <strong><?= htmlspecialchars($editedByName) ?></strong></div>
                    <div>E. &amp; O.E.</div>
                </div>
                <div>
                    <strong>For, <?= htmlspecialchars($quotation['company_name'] ?: 'ARMOR STEEL INDUSTRIES PRIVATE LIMITED') ?></strong>
                    <span>Authorised Signatory</span>
                </div>
            </div>
        </div>
      </div>
    </div>

    <script src="<?= SITE_URL ?>assets/js/quotation-print.js?v=<?= filemtime(BASE_PATH . '/assets/js/quotation-print.js') ?>"></script>
</body>
</html>
