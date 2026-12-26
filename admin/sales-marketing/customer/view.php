<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

$pageNm = 'Customer';
$tbl = 'customer';

$id = isset($_GET['id']) ? decrypt_id($_GET['id']) : 0;
if ($id <= 0) {
    die($pageNm . ' not found.');
}

$customer = db_row("SELECT c.*,
        u.name AS sales_officer_name,
        cn.name AS country_name,
        s.name AS state_name,
        ci.name AS city_name,
        z.name AS zone_name,
        cat.name AS category_name,
        tb.name AS transport_by_name,
        td.name AS transporter_detail_name
    FROM customer c
    LEFT JOIN users u ON u.id = c.sales_officer_id
    LEFT JOIN country cn ON cn.id = c.country_id
    LEFT JOIN state s ON s.id = c.state_id
    LEFT JOIN city ci ON ci.id = c.city_id
    LEFT JOIN zone z ON z.id = c.zone_id
    LEFT JOIN category cat ON cat.id = c.category_id
    LEFT JOIN transport_by tb ON tb.id = c.transport_by_id
    LEFT JOIN transporter_detail td ON td.id = c.transporter_detail_id
    WHERE c.id = $id
    LIMIT 1");

if (!$customer) {
    die($pageNm . ' not found.');
}

function customer_view_text($value): string
{
    $value = trim((string)($value ?? ''));
    return $value !== '' ? htmlspecialchars($value) : '-';
}

function customer_view_date($value): string
{
    if (empty($value) || $value === '0000-00-00') {
        return '-';
    }
    $ts = strtotime($value);
    return $ts ? date('d-m-Y', $ts) : '-';
}

function customer_view_item(string $label, string $valueHtml, bool $multiline = false, string $colClass = 'col-lg-2 col-md-6 col-sm-12'): void
{
    echo '<div class="' . htmlspecialchars($colClass) . '">';
    echo '<span class="customer-view-label">' . htmlspecialchars($label) . '</span>';
    echo '<div class="customer-view-value' . ($multiline ? ' is-multiline' : '') . '">' . $valueHtml . '</div>';
    echo '</div>';
}

$savedShippingAddresses = [];
if (!empty($customer['shipping_address'])) {
    $decoded = json_decode($customer['shipping_address'], true);
    if (is_array($decoded)) {
        $savedShippingAddresses = $decoded;
    } else {
        $savedShippingAddresses = [$customer['shipping_address']];
    }
}

$savedContactDetails = [];
if (!empty($customer['contact_detail'])) {
    $decodedContacts = json_decode($customer['contact_detail'], true);
    if (is_array($decodedContacts)) {
        $savedContactDetails = $decodedContacts;
    }
}

$hasCustomerImg = !empty($customer['image']) && file_exists(BASE_PATH . '/uploads/customer/' . $customer['image']);
$customerImgUrl = $hasCustomerImg ? SITE_URL . 'uploads/customer/' . $customer['image'] : '';
$canEdit = hasPermission('customer', 'updates');
$encId = encrypt_id($customer['id']);
$statusLabel = ((int)($customer['status'] ?? 0) === 1) ? 'Active' : 'Inactive';
$statusClass = ((int)($customer['status'] ?? 0) === 1) ? 'bg-success' : 'bg-secondary';

include BASE_PATH . '/include/header.php';

checkPermissionOrDeny('customer', 'views');

$breadcrumbType = 'form';
$parentUrl = SITE_URL . 'customer';
$customName = 'View ' . $pageNm;
include BASE_PATH . '/component/breadcrumb.php';
?>

<div class="row g-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">View <?= htmlspecialchars($pageNm) ?></h6>
                <?php if ($canEdit): ?>
                    <a href="<?= SITE_URL ?>customer/edit/<?= htmlspecialchars($encId) ?>" class="btn btn-sm btn-primary">
                        <i data-lucide="edit" class="fs-14 me-1"></i> Edit
                    </a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="customer-view-hero mb-4">
                    <?php if ($hasCustomerImg): ?>
                        <img src="<?= htmlspecialchars($customerImgUrl) ?>" alt="Customer" class="customer-view-hero-img">
                    <?php else: ?>
                        <div class="customer-view-hero-placeholder">
                            <i data-lucide="user" class="fs-24"></i>
                        </div>
                    <?php endif; ?>
                    <div class="flex-grow-1">
                        <h5 class="mb-1"><?= customer_view_text($customer['firm_name'] ?? '') ?></h5>
                        <div class="text-muted">
                            <?= customer_view_text($customer['client_code'] ?? '') ?>
                            <span class="mx-1">|</span>
                            <?= customer_view_text($customer['person_name'] ?? '') ?>
                        </div>
                    </div>
                    <span class="badge <?= $statusClass ?>"><?= htmlspecialchars($statusLabel) ?></span>
                </div>

                <div class="row g-3">
                    <?php
                    customer_view_item('Country', customer_view_text($customer['country_name'] ?? ''));
                    customer_view_item('State', customer_view_text($customer['state_name'] ?? ''));
                    customer_view_item('City', customer_view_text($customer['city_name'] ?? ''));
                    customer_view_item('Pincode', customer_view_text($customer['pincode'] ?? ''));
                    customer_view_item('Client Code', customer_view_text($customer['client_code'] ?? ''));
                    customer_view_item('Assigned Sales Person', customer_view_text($customer['sales_officer_name'] ?? ''));
                    customer_view_item('Customer Company Name', customer_view_text($customer['firm_name'] ?? ''));
                    customer_view_item('Company establish date', customer_view_date($customer['company_establish_date'] ?? ''));
                    customer_view_item('Company Owner Name', customer_view_text($customer['person_name'] ?? ''));
                    customer_view_item("Owner's DOB", customer_view_date($customer['owner_dob'] ?? ''));
                    customer_view_item('Date of Marriage Anniversary', customer_view_date($customer['marriage_anniversary_date'] ?? ''));
                    customer_view_item('GST No', customer_view_text($customer['gst_no'] ?? ''));
                    customer_view_item('Mobile No', customer_view_text($customer['mobile_no'] ?? ''));
                    customer_view_item('Email', customer_view_text($customer['email'] ?? ''));
                    customer_view_item('Category', customer_view_text($customer['category_name'] ?? ''));
                    customer_view_item('Turnover', customer_view_text($customer['turnover'] ?? ''));
                    customer_view_item('Turnover Year', customer_view_text($customer['turnover_year'] ?? ''));
                    customer_view_item('Zone', customer_view_text($customer['zone_name'] ?? ''));
                    customer_view_item('Transport By', customer_view_text($customer['transport_by_name'] ?? ''));
                    customer_view_item('Transporter Detail', customer_view_text($customer['transporter_detail_name'] ?? ''));
                    customer_view_item('Address', customer_view_text($customer['address'] ?? ''), true);
                    customer_view_item('Remark', customer_view_text($customer['remark'] ?? ''), true);
                    customer_view_item('Billing Address', customer_view_text($customer['billing_address'] ?? ''), true);
                    customer_view_item('Is this Channel Partner?', !empty($customer['is_channel_partner']) ? 'Yes' : 'No');
                    ?>
                </div>

                <hr/>
                <div class="row g-3">
                    <div class="col-lg-6 col-md-12 col-sm-12">
                        <div class="card border shadow-none mt-3 mb-3">
                            <div class="card-header bg-light py-2">
                                <span class="fw-semibold text-dark">
                                    <i data-lucide="truck" class="fs-16 me-1 align-middle"></i> Shipping Addresses
                                </span>
                            </div>
                            <div class="card-body p-3">
                                <?php if (empty($savedShippingAddresses)): ?>
                                    <div class="text-muted">-</div>
                                <?php else: ?>
                                    <div class="d-flex flex-column gap-2">
                                        <?php foreach ($savedShippingAddresses as $shipAddr): ?>
                                            <div class="customer-view-value is-multiline"><?= customer_view_text($shipAddr) ?></div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6 col-md-12 col-sm-12">
                        <div class="card border shadow-none mt-3 mb-3">
                            <div class="card-header bg-light py-2">
                                <span class="fw-semibold text-dark">
                                    <i data-lucide="phone-call" class="fs-16 me-1 align-middle"></i> Contact Details
                                </span>
                            </div>
                            <div class="card-body p-3">
                                <?php if (empty($savedContactDetails)): ?>
                                    <div class="text-muted">-</div>
                                <?php else: ?>
                                    <div class="row g-2 mb-2">
                                        <div class="col-md-5"><span class="customer-view-label mb-0">Phone No</span></div>
                                        <div class="col-md-7"><span class="customer-view-label mb-0">Contact Person Name</span></div>
                                    </div>
                                    <div class="d-flex flex-column gap-2">
                                        <?php foreach ($savedContactDetails as $cItem):
                                            $cPhone = is_array($cItem) ? ($cItem['phone_no'] ?? '') : '';
                                            $cPerson = is_array($cItem) ? ($cItem['contact_person'] ?? '') : '';
                                        ?>
                                            <div class="row g-2">
                                                <div class="col-md-5">
                                                    <div class="customer-view-value"><?= customer_view_text($cPhone) ?></div>
                                                </div>
                                                <div class="col-md-7">
                                                    <div class="customer-view-value"><?= customer_view_text($cPerson) ?></div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border shadow-none mt-3 mb-3">
                    <div class="card-header bg-light py-2">
                        <span class="fw-semibold text-dark">
                            <i data-lucide="info" class="fs-16 me-1 align-middle"></i> Extra Information
                        </span>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-3">
                            <?php
                            $extraCol = 'col-lg-3 col-md-6 col-sm-12';
                            customer_view_item('PAN Number', customer_view_text($customer['pan_no'] ?? ''), false, $extraCol);
                            customer_view_item('Latitude', customer_view_text($customer['latitude'] ?? ''), false, $extraCol);
                            customer_view_item('Longitude', customer_view_text($customer['longitude'] ?? ''), false, $extraCol);
                            customer_view_item('Cash Discount (in %)', customer_view_text($customer['cash_discount'] ?? '0'), false, $extraCol);
                            customer_view_item('Additional Discount (in %)', customer_view_text($customer['additional_discount'] ?? '0'), false, $extraCol);
                            customer_view_item('Whatsapp', customer_view_text($customer['whatsapp_no'] ?? ''), false, $extraCol);
                            customer_view_item('CC Email', customer_view_text($customer['cc_email'] ?? ''), false, $extraCol);
                            customer_view_item('Purchasing From', customer_view_text($customer['purchasing_from'] ?? ''), false, $extraCol);
                            customer_view_item('Select Type', customer_view_text($customer['balance_type'] ?? ''), false, $extraCol);
                            customer_view_item('Opening Balance', customer_view_text($customer['opening_balance'] ?? '0'), false, $extraCol);
                            ?>
                            <div class="col-lg-3 col-md-6 col-sm-12">
                                <span class="customer-view-label">Address Line 2</span>
                                <div class="customer-view-value is-multiline"><?= customer_view_text($customer['address_line_2'] ?? '') ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-end align-items-center">
                    <a href="<?= SITE_URL ?>customer" class="btn btn-light me-2">Back</a>
                    <?php if ($canEdit): ?>
                        <a href="<?= SITE_URL ?>customer/edit/<?= htmlspecialchars($encId) ?>" class="btn btn-primary px-4">Edit</a>
                    <?php endif; ?>
                </div>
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
    });
</script>
</body>
</html>
