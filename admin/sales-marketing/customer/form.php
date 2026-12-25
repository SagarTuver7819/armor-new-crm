<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

$pageNm = 'Customer';
$tbl = 'customer';

$id = isset($_GET['id']) ? decrypt_id($_GET['id']) : 0;
$isEdit = $id > 0;

$customer = [
    'id'                    => 0,
    'customer_type_id'      => '',
    'sales_officer_id'      => '',
    'firm_name'             => '',
    'person_name'           => '',
    'gst_no'                => '',
    'mobile_no'             => '',
    'email'                 => '',
    'turnover'              => '',
    'turnover_year'         => '',
    'address'               => '',
    'billing_address'       => '',
    'shipping_address'      => '',
    'contact_detail'        => '',
    'category_id'           => '',
    'client_code'           => '',
    'country_id'            => '',
    'state_id'              => '',
    'city_id'               => '',
    'route_id'              => '',
    'zone_id'               => '',
    'booking_place'         => '',
    'pincode'               => '',
    'is_channel_partner'    => 0,
    'transport_by_id'       => '',
    'transporter_detail_id' => '',
    'remark'                => '',
    'company_type_id'       => '',
    'pan_no'                => '',
    'latitude'              => '',
    'longitude'             => '',
    'cash_discount'         => '0',
    'additional_discount'   => '0',
    'whatsapp_no'           => '',
    'cc_email'              => '',
    'industry_type_id'      => '',
    'purchasing_from'       => '',
    'address_line_2'        => '',
    'balance_type'          => '',
    'opening_balance'       => '0',
    'image'                 => '',
];

if ($isEdit) {
    $customerData = db_row("SELECT * FROM $tbl WHERE id = $id LIMIT 1");
    if (!$customerData) {
        die($pageNm . ' not found.');
    }
    $customer = array_merge($customer, $customerData);
}

// Master Dropdowns
$customerTypes = db_rows("SELECT id, name FROM customer_type WHERE status = 1 ORDER BY id ASC");
$companyTypes  = db_rows("SELECT id, name FROM company_type WHERE status = 1 ORDER BY name ASC");
$industryTypes = db_rows("SELECT id, name FROM industry_type WHERE status = 1 ORDER BY name ASC");
$categories    = db_rows("SELECT id, name FROM category WHERE status = 1 ORDER BY id ASC");
$zones         = db_rows("SELECT id, name FROM zone WHERE status = 1 ORDER BY id ASC");
$countries     = db_rows("SELECT id, name FROM country WHERE status = 1 ORDER BY id ASC");
$transportBys  = db_rows("SELECT id, name FROM transport_by WHERE status = 1 ORDER BY id ASC");

// Static Route Data
$routes = [
    '1' => 'Kalavad Road',
    '2' => 'Yagnik Road',
    '3' => 'Palace Road',
];


// Sales Person Dropdown: Users whose role or designation is 'Sales Person'
$salesPersons = db_rows("SELECT u.id, u.name 
    FROM users u 
    LEFT JOIN designation d ON d.id = u.designation_id 
    WHERE u.status = 1 
      AND d.name LIKE '%Sales Person%'
    ORDER BY u.id ASC");
include BASE_PATH . '/include/header.php';

$requiredAction = $isEdit ? 'updates' : 'adds';
checkPermissionOrDeny('customer', $requiredAction);

$breadcrumbType = 'form';
$parentUrl = SITE_URL . 'customer';
include BASE_PATH . '/component/breadcrumb.php';
?>

<div class="row g-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><?= $isEdit ? 'Edit ' . $pageNm : 'Add ' . $pageNm ?></h6>
            </div>
            <div class="card-body">
                <form id="customerForm" method="POST" enctype="multipart/form-data" autocomplete="off">
                    <?php if ($isEdit): ?>
                        <input type="hidden" name="id" id="id" value="<?= (int)$customer['id'] ?>">
                    <?php endif; ?>
                    <input type="hidden" name="remove_image" id="remove_image" value="0">

                    <!-- Row 1: Customer Type, Sales Officer, Firm Name, Person Name -->
                    <div class="row g-3">
                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Customer Type <span class="text-danger">*</span></label>
                                <select name="customer_type_id" id="select-customer-type" class="form-select">
                                    <option value="">Select Customer Type</option>
                                    <?php foreach ($customerTypes as $type): ?>
                                        <option value="<?= $type['id'] ?>" <?= ((int)$type['id'] === (int)$customer['customer_type_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($type['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Sales Officer <span class="text-danger">*</span></label>
                                <select name="sales_officer_id" id="select-sales-officer" class="form-select">
                                    <option value="">Select Sales Officer</option>
                                    <?php foreach ($salesPersons as $sp): ?>
                                        <option value="<?= $sp['id'] ?>" <?= ((int)$sp['id'] === (int)$customer['sales_officer_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($sp['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Firm Name <span class="text-danger">*</span></label>
                                <input type="text" name="firm_name" id="firm_name" class="form-control" placeholder="Enter Firm Name"
                                    value="<?= htmlspecialchars($customer['firm_name'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Person Name <span class="text-danger">*</span></label>
                                <input type="text" name="person_name" id="person_name" class="form-control" placeholder="Enter Person Name"
                                    value="<?= htmlspecialchars($customer['person_name'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">GST No</label>
                                <input type="text" name="gst_no" id="gst_no" class="form-control text-uppercase" placeholder="Enter GST No"
                                    maxlength="15" value="<?= htmlspecialchars($customer['gst_no'] ?? '') ?>">
                                <small class="text-muted d-block mt-1">Format: 22AAAAA0000A1Z5</small>
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Mobile No <span class="text-danger">*</span></label>
                                <input type="text" name="mobile_no" id="mobile_no" class="form-control" placeholder="Enter Mobile No"
                                    maxlength="10" value="<?= htmlspecialchars($customer['mobile_no'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" id="email" class="form-control" placeholder="Enter Email"
                                    value="<?= htmlspecialchars($customer['email'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Category</label>
                                <select name="category_id" id="select-category" class="form-select">
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>" <?= ((int)$cat['id'] === (int)$customer['category_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Client Code</label>
                                <input type="text" name="client_code" id="client_code" class="form-control" maxlength="10" placeholder="Enter Client Code"
                                    value="<?= htmlspecialchars($customer['client_code'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Turnover</label>
                                <input type="text" name="turnover" id="turnover" class="form-control" placeholder="Enter Turnover"
                                    value="<?= htmlspecialchars($customer['turnover'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Turnover Year</label>
                                <input type="text" name="turnover_year" id="turnover_year" class="form-control" placeholder="e.g. 2024-2025"
                                    value="<?= htmlspecialchars($customer['turnover_year'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Booking Place</label>
                                <input type="text" name="booking_place" id="booking_place" class="form-control" placeholder="Enter Booking Place"
                                    value="<?= htmlspecialchars($customer['booking_place'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Country</label>
                                <select name="country_id" id="select-country" class="form-select country_base_state">
                                    <option value="">Select Country</option>
                                    <?php foreach ($countries as $c): ?>
                                        <option value="<?= $c['id'] ?>" <?= ((int)$c['id'] === (int)$customer['country_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($c['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">State</label>
                                <select name="state_id" id="select-state" class="form-select state_base_city">
                                    <option value="">Select State</option>
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">City</label>
                                <select name="city_id" id="select-city" class="form-select city_base_state">
                                    <option value="">Select City</option>
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Route</label>
                                <select name="route_id" id="select-route" class="form-select">
                                    <option value="">Select Route</option>
                                    <?php foreach ($routes as $rKey => $rLabel): ?>
                                        <option value="<?= htmlspecialchars($rKey) ?>" <?= ((string)$customer['route_id'] === (string)$rKey) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($rLabel) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Zone</label>
                                <select name="zone_id" id="select-zone" class="form-select">
                                    <option value="">Select Zone</option>
                                    <?php foreach ($zones as $z): ?>
                                        <option value="<?= $z['id'] ?>" <?= ((int)$z['id'] === (int)$customer['zone_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($z['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Pincode</label>
                                <input type="text" name="pincode" id="pincode" class="form-control" placeholder="Enter Pincode"
                                    maxlength="10" value="<?= htmlspecialchars($customer['pincode'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Transport By</label>
                                <select name="transport_by_id" id="select-transport-by" class="form-select">
                                    <option value="">Select Transport By</option>
                                    <?php foreach ($transportBys as $tb): ?>
                                        <option value="<?= $tb['id'] ?>" <?= ((int)$tb['id'] === (int)$customer['transport_by_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($tb['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Transporter Detail</label>
                                <select name="transporter_detail_id" id="select-transporter-detail" class="form-select">
                                    <option value="">Select Transporter Detail</option>
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Address</label>
                                <textarea name="address" id="address" class="form-control" rows="3" placeholder="Enter Address"><?= htmlspecialchars($customer['address'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Remark</label>
                                <textarea name="remark" id="remark" class="form-control" rows="3" placeholder="Enter Remark"><?= htmlspecialchars($customer['remark'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Billing Address</label>
                                <textarea name="billing_address" id="billing_address" class="form-control" rows="3" placeholder="Enter Billing Address"><?= htmlspecialchars($customer['billing_address'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Image</label>
                                <div class="input-group">
                                    <input type="text" class="form-control bg-light" id="customerImageDisplay" 
                                        value="<?= !empty($customer['image']) ? htmlspecialchars($customer['image']) : '' ?>" 
                                        placeholder="No File Selected" readonly>
                                    <input type="file" name="image" id="customerImageInput" class="d-none" accept="image/png, image/jpeg, image/jpg, image/webp">
                                    <button class="btn btn-select-file" type="button" id="selectCustomerImageBtn">
                                        SELECT FILE
                                    </button>
                                </div>
                                <?php 
                                    $hasCustomerImg = !empty($customer['image']) && file_exists(BASE_PATH . '/uploads/customer/' . $customer['image']);
                                    $customerImgUrl = $hasCustomerImg ? SITE_URL . 'uploads/customer/' . $customer['image'] : '';
                                ?>
                                <div id="customerImagePreviewContainer" class="image-preview-wrapper mt-2 <?= $hasCustomerImg ? '' : 'd-none' ?>">
                                    <img id="customerImagePreview" src="<?= $customerImgUrl ?>" alt="Preview" class="image-preview-thumb">
                                    <button type="button" class="btn btn-sm btn-danger btn-remove-preview" id="removeCustomerImageBtn" title="Remove image">
                                        <i data-lucide="x" class="fs-12"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-6 col-sm-12 d-flex align-items-center">
                            <div class="form-check mt-3">
                                <input class="form-check-input" type="checkbox" name="is_channel_partner" id="is_channel_partner" value="1" <?= (!empty($customer['is_channel_partner'])) ? 'checked' : '' ?>>
                                <label class="form-check-label fw-medium ms-1" for="is_channel_partner">
                                    Is this Channel Partner?
                                </label>
                            </div>
                        </div>
                    </div>
                    <hr/>
                     <div class="row g-3">
                        <div class="col-lg-6 col-md-12 col-sm-12">
                            <!-- Shipping Address (Add More Section) -->
                            <?php
                                $savedShippingAddresses = [];
                                if (!empty($customer['shipping_address'])) {
                                    $decoded = json_decode($customer['shipping_address'], true);
                                    if (is_array($decoded)) {
                                        $savedShippingAddresses = $decoded;
                                    } else {
                                        $savedShippingAddresses = [$customer['shipping_address']];
                                    }
                                }
                                if (empty($savedShippingAddresses)) {
                                    $savedShippingAddresses = [''];
                                }
                            ?>
                            <div class="card border shadow-none mt-3 mb-3">
                                <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
                                    <span class="fw-semibold text-dark">
                                        <i data-lucide="truck" class="fs-16 me-1 align-middle"></i> Shipping Addresses
                                    </span>
                                    <button type="button" class="btn btn-sm btn-primary" id="addMoreShippingBtn">
                                        <i data-lucide="plus" class="fs-14 me-1"></i> Add More
                                    </button>
                                </div>
                                <div class="card-body p-3">
                                    <div id="shippingAddressContainer" class="d-flex flex-column gap-2">
                                        <?php foreach ($savedShippingAddresses as $index => $shipAddr): ?>
                                            <div class="shipping-address-row d-flex align-items-start gap-2">
                                                <div class="flex-grow-1">
                                                    <textarea name="shipping_address[]" class="form-control" rows="2" placeholder="Enter Shipping Address"><?= htmlspecialchars($shipAddr) ?></textarea>
                                                </div>
                                                <button type="button" class="btn btn-outline-danger btn-icon remove-shipping-btn" title="Remove address" style="<?= count($savedShippingAddresses) === 1 && empty($shipAddr) ? 'display: none;' : '' ?>">
                                                    <i data-lucide="trash-2" class="fs-16"></i>
                                                </button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6 col-md-12 col-sm-12">
                            <!-- Contact Details (Add More Section) -->
                            <?php
                                $savedContactDetails = [];
                                if (!empty($customer['contact_detail'])) {
                                    $decodedContacts = json_decode($customer['contact_detail'], true);
                                    if (is_array($decodedContacts)) {
                                        $savedContactDetails = $decodedContacts;
                                    }
                                }
                                if (empty($savedContactDetails)) {
                                    $savedContactDetails = [['phone_no' => '', 'contact_person' => '']];
                                }
                            ?>
                            <div class="card border shadow-none mt-3 mb-3">
                                <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
                                    <span class="fw-semibold text-dark">
                                        <i data-lucide="phone-call" class="fs-16 me-1 align-middle"></i> Contact Details
                                    </span>
                                    <button type="button" class="btn btn-sm btn-primary" id="addMoreContactBtn">
                                        <i data-lucide="plus" class="fs-14 me-1"></i> Add More
                                    </button>
                                </div>
                                <div class="card-body p-3">
                                    <div id="contactDetailContainer" class="d-flex flex-column gap-2">
                                        <div class="row g-2 align-items-center">
                                            <div class="col-md-5 col-sm-12">
                                                <label>Phone No</label>
                                            </div>
                                            <div class="col-md-6 col-sm-12">
                                                <label>Contact Person Name</label>
                                            </div>
                                        </div>
                                        <?php foreach ($savedContactDetails as $cIndex => $cItem): 
                                            $cPhone = is_array($cItem) ? ($cItem['phone_no'] ?? '') : '';
                                            $cPerson = is_array($cItem) ? ($cItem['contact_person'] ?? '') : '';
                                            $isSingleEmpty = count($savedContactDetails) === 1 && empty($cPhone) && empty($cPerson);
                                        ?>
                                            <div class="contact-detail-row row g-2 align-items-center">
                                                <div class="col-md-5 col-sm-12">
                                                    <input type="text" name="contact_phone_no[]" class="form-control contact-phone-input" placeholder="Enter Phone No" maxlength="10" value="<?= htmlspecialchars($cPhone) ?>">
                                                </div>
                                                <div class="col-md-6 col-sm-12">
                                                    <input type="text" name="contact_person_name[]" class="form-control contact-person-input" placeholder="Enter Contact Person Name" maxlength="50" value="<?= htmlspecialchars($cPerson) ?>">
                                                </div>
                                                <div class="col-md-1 col-sm-12 d-flex align-items-center">
                                                    <button type="button" class="btn btn-outline-danger btn-icon remove-contact-btn" title="Remove contact" style="<?= $isSingleEmpty ? 'display: none;' : '' ?>">
                                                        <i data-lucide="trash-2" class="fs-16"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <hr/>

                    <!-- Additional Details Section -->
                      <div class="card border shadow-none mt-3 mb-3">
                            <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
                                <span class="fw-semibold text-dark">
                                    <i data-lucide="info" class="fs-16 me-1 align-middle"></i> Extra Information
                                </span>
                            </div>
                            <div class="card-body p-3">
                                <div class="row g-3">
                                    <div class="col-lg-3 col-md-6 col-sm-12">
                                        <div class="mb-1">
                                            <label class="form-label">Company Type</label>
                                            <select name="company_type_id" id="select-company-type" class="form-select">
                                                <option value="">Select Company Type</option>
                                                <?php foreach ($companyTypes as $ct): ?>
                                                    <option value="<?= $ct['id'] ?>" <?= ((int)$ct['id'] === (int)$customer['company_type_id']) ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($ct['name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-sm-12">
                                        <div class="mb-1">
                                            <label class="form-label">PAN Number</label>
                                            <input type="text" name="pan_no" id="pan_no" class="form-control text-uppercase" placeholder="Enter PAN Number" maxlength="10" value="<?= htmlspecialchars($customer['pan_no'] ?? '') ?>">
                                        </div>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-sm-12">
                                        <div class="mb-1">
                                            <label class="form-label">Latitude</label>
                                            <input type="text" name="latitude" id="latitude" class="form-control" placeholder="e.g. 22.3038945" value="<?= htmlspecialchars($customer['latitude'] ?? '') ?>">
                                            <small class="text-muted d-block mt-1">Format: -90.0 to 90.0 (e.g. 22.303895)</small>
                                        </div>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-sm-12">
                                        <div class="mb-1">
                                            <label class="form-label">Longitude</label>
                                            <input type="text" name="longitude" id="longitude" class="form-control" placeholder="e.g. 70.8021598" value="<?= htmlspecialchars($customer['longitude'] ?? '') ?>">
                                            <small class="text-muted d-block mt-1">Format: -180.0 to 180.0 (e.g. 70.802160)</small>
                                        </div>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-sm-12">
                                        <div class="mb-1">
                                            <label class="form-label">Cash Discount (in %)</label>
                                            <input type="number" step="0.01" name="cash_discount" id="cash_discount" class="form-control" placeholder="0" value="<?= htmlspecialchars($customer['cash_discount'] ?? '0') ?>">
                                        </div>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-sm-12">
                                        <div class="mb-1">
                                            <label class="form-label">Additional Discount (in %)</label>
                                            <input type="number" step="0.01" name="additional_discount" id="additional_discount" class="form-control" placeholder="0" value="<?= htmlspecialchars($customer['additional_discount'] ?? '0') ?>">
                                        </div>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-sm-12">
                                        <div class="mb-1">
                                            <label class="form-label">Whatsapp</label>
                                            <input type="text" name="whatsapp_no" id="whatsapp_no" class="form-control" placeholder="Enter Whatsapp Number" maxlength="10" value="<?= htmlspecialchars($customer['whatsapp_no'] ?? '') ?>">
                                        </div>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-sm-12">
                                        <div class="mb-1">
                                            <label class="form-label">CC Email</label>
                                            <input type="email" name="cc_email" id="cc_email" class="form-control" placeholder="Enter CC Email" value="<?= htmlspecialchars($customer['cc_email'] ?? '') ?>">
                                        </div>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-sm-12">
                                        <div class="mb-1">
                                            <label class="form-label">Type of Industry</label>
                                            <select name="industry_type_id" id="select-industry-type" class="form-select">
                                                <option value="">Select Type of Industry</option>
                                                <?php foreach ($industryTypes as $it): ?>
                                                    <option value="<?= $it['id'] ?>" <?= ((int)$it['id'] === (int)$customer['industry_type_id']) ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($it['name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-sm-12">
                                        <div class="mb-1">
                                            <label class="form-label">Purchasing From</label>
                                            <input type="text" name="purchasing_from" id="purchasing_from" class="form-control" placeholder="Enter Purchasing From" value="<?= htmlspecialchars($customer['purchasing_from'] ?? '') ?>">
                                        </div>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-sm-12">
                                        <div class="mb-1">
                                            <label class="form-label">Select Type</label>
                                            <select name="balance_type" id="select-balance-type" class="form-select">
                                                <option value="">Select Type</option>
                                                <option value="Credit" <?= ($customer['balance_type'] === 'Credit') ? 'selected' : '' ?>>Credit</option>
                                                <option value="Debit" <?= ($customer['balance_type'] === 'Debit') ? 'selected' : '' ?>>Debit</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-sm-12">
                                        <div class="mb-1">
                                            <label class="form-label">Opening Balance</label>
                                            <input type="number" step="0.01" name="opening_balance" id="opening_balance" class="form-control" placeholder="0" value="<?= htmlspecialchars($customer['opening_balance'] ?? '0') ?>">
                                        </div>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-sm-12">
                                        <div class="mb-1">
                                            <label class="form-label">Address Line 2</label>
                                            <textarea name="address_line_2" id="address_line_2" class="form-control" rows="3" placeholder="Enter Address Line 2"><?= htmlspecialchars($customer['address_line_2'] ?? '') ?></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    <!-- Submit Button -->
                    <div class="mt-4 d-flex justify-content-end align-items-center">
                        <a href="<?= SITE_URL ?>customer" class="btn btn-light me-2">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4" id="submitBtn">
                            <span id="submitText"><?= $isEdit ? 'Update' : 'Submit' ?></span>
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
            return null;
        }

        initTomSelect('#select-customer-type');
        initTomSelect('#select-sales-officer');
        initTomSelect('#select-category');
        initTomSelect('#select-route');
        initTomSelect('#select-zone');
        initTomSelect('#select-country');
        initTomSelect('#select-state');
        initTomSelect('#select-city');
        initTomSelect('#select-transport-by');
        initTomSelect('#select-transporter-detail');
        initTomSelect('#select-company-type');
        initTomSelect('#select-industry-type');
        initTomSelect('#select-balance-type');

        // Dynamic Transporter Details based on Transport By
        function loadTransporterDetails(transportById, selectedDetailId, callback) {
            let select = $('#select-transporter-detail')[0];
            if (!transportById) {
                if (select && select.tomselect) {
                    select.tomselect.clear();
                    select.tomselect.clearOptions();
                    select.tomselect.addOption({ value: '', text: 'Select Transporter Detail', $order: 1 });
                    select.tomselect.setValue('');
                } else {
                    $('#select-transporter-detail').html('<option value="">Select Transporter Detail</option>');
                }
                if (typeof callback === 'function') callback();
                return;
            }

            $.ajax({
                url: SITE_URL + 'admin/sales-marketing/customer/store.php',
                type: 'GET',
                data: {
                    action: 'get_transporter_details',
                    transport_by_id: transportById
                },
                dataType: 'json',
                success: function(response) {
                    if (response.status === true) {
                        if (select && select.tomselect) {
                            select.tomselect.clear();
                            select.tomselect.clearOptions();
                            select.tomselect.addOption({ value: '', text: 'Select Transporter Detail', $order: 1 });
                            let tOrder = 2;
                            $.each(response.data, function(key, val) {
                                select.tomselect.addOption({ value: String(val.id), text: val.name, $order: tOrder++ });
                            });
                            if (selectedDetailId) {
                                select.tomselect.setValue(String(selectedDetailId));
                            } else {
                                select.tomselect.setValue('');
                            }
                            select.tomselect.refreshOptions(false);
                        } else {
                            let opt = '<option value="">Select Transporter Detail</option>';
                            $.each(response.data, function(key, val) {
                                let sel = (selectedDetailId && selectedDetailId == val.id) ? ' selected' : '';
                                opt += '<option value="' + val.id + '"' + sel + '>' + val.name + '</option>';
                            });
                            $('#select-transporter-detail').html(opt);
                        }
                        if (typeof callback === 'function') callback();
                    }
                }
            });
        }

        $(document).on('change', '#select-transport-by', function() {
            let tbId = $(this).val();
            loadTransporterDetails(tbId, null);
        });

        // State wise client code generation
        let isInitialEditLoad = <?= $isEdit ? 'true' : 'false' ?>;
        $(document).on('change', '#select-state', function() {
            let stateId = $(this).val();
            if (!stateId) {
                return;
            }

            // If editing and initial load, don't overwrite existing client code
            if (isInitialEditLoad) {
                isInitialEditLoad = false;
                return;
            }

            $.ajax({
                url: SITE_URL + 'admin/sales-marketing/customer/store.php',
                type: 'GET',
                data: {
                    action: 'get_next_client_code',
                    state_id: stateId
                },
                dataType: 'json',
                success: function(res) {
                    if (res.status === true && res.client_code) {
                        $('#client_code').val(res.client_code).trigger('input');
                        if ($('#client_code').valid) {
                            $('#client_code').valid();
                        }
                    }
                }
            });
        });

        // Image picker handlers
        $('#selectCustomerImageBtn').on('click', function() {
            $('#customerImageInput').trigger('click');
        });

        $('#customerImageInput').on('change', function(e) {
            let file = e.target.files[0];
            if (file) {
                let validExtensions = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
                if (!validExtensions.includes(file.type)) {
                    showToast('Please select a valid image (JPEG, PNG, WEBP)', 'error');
                    $(this).val('');
                    return;
                }
                if (file.size > 5 * 1024 * 1024) {
                    showToast('Image size cannot exceed 5MB', 'error');
                    $(this).val('');
                    return;
                }

                $('#customerImageDisplay').val(file.name);
                $('#remove_image').val('0');

                let reader = new FileReader();
                reader.onload = function(evt) {
                    $('#customerImagePreview').attr('src', evt.target.result);
                    $('#customerImagePreviewContainer').removeClass('d-none');
                    if (window.lucide) lucide.createIcons();
                };
                reader.readAsDataURL(file);
            }
        });

        $('#removeCustomerImageBtn').on('click', function() {
            $('#customerImageInput').val('');
            $('#customerImageDisplay').val('');
            $('#customerImagePreview').attr('src', '');
            $('#customerImagePreviewContainer').addClass('d-none');
            $('#remove_image').val('1');
        });

        // Function to validate all current shipping address rows
        function validateShippingAddresses() {
            let hasError = false;
            let rows = $('.shipping-address-row');
            
            rows.each(function(index) {
                let textarea = $(this).find('textarea[name="shipping_address[]"]');
                let val = textarea.val().trim();
                let errorSpan = $(this).find('.shipping-error-msg');
                
                if (val === '') {
                    textarea.addClass('is-invalid');
                    if (errorSpan.length === 0) {
                        textarea.after('<span class="text-danger fs-12 shipping-error-msg d-block mt-1">Please enter shipping address</span>');
                    }
                    if (!hasError) {
                        textarea.focus();
                    }
                    hasError = true;
                } else {
                    textarea.removeClass('is-invalid');
                    errorSpan.remove();
                }
            });
            
            return !hasError;
        }

        // Clear error on input
        $(document).on('input', 'textarea[name="shipping_address[]"]', function() {
            if ($(this).val().trim() !== '') {
                $(this).removeClass('is-invalid');
                $(this).closest('.shipping-address-row').find('.shipping-error-msg').remove();
            }
        });

        // Add More Shipping Address Row
        $('#addMoreShippingBtn').on('click', function() {
            // Check if any existing row is blank
            let canAdd = true;
            $('.shipping-address-row').each(function() {
                let textarea = $(this).find('textarea[name="shipping_address[]"]');
                let val = textarea.val().trim();
                let errorSpan = $(this).find('.shipping-error-msg');

                if (val === '') {
                    textarea.addClass('is-invalid');
                    if (errorSpan.length === 0) {
                        textarea.after('<span class="text-danger fs-12 shipping-error-msg d-block mt-1">Please enter shipping address</span>');
                    }
                    textarea.focus();
                    canAdd = false;
                    return false; // Break loop
                } else {
                    textarea.removeClass('is-invalid');
                    errorSpan.remove();
                }
            });

            if (!canAdd) {
                if (typeof showToast === 'function') {
                    showToast('Please enter shipping address', 'error');
                }
                return;
            }

            let rowHtml = `
                <div class="shipping-address-row d-flex align-items-start gap-2">
                    <div class="flex-grow-1">
                        <textarea name="shipping_address[]" class="form-control" rows="2" placeholder="Enter Shipping Address"></textarea>
                    </div>
                    <button type="button" class="btn btn-outline-danger btn-icon remove-shipping-btn" title="Remove address">
                        <i data-lucide="trash-2" class="fs-16"></i>
                    </button>
                </div>
            `;
            $('#shippingAddressContainer').append(rowHtml);
            if (window.lucide) {
                lucide.createIcons();
            }
            $('.remove-shipping-btn').show();
        });

        // Remove Shipping Address Row
        $(document).on('click', '.remove-shipping-btn', function() {
            let totalRows = $('.shipping-address-row').length;
            if (totalRows > 1) {
                $(this).closest('.shipping-address-row').remove();
                if ($('.shipping-address-row').length === 1) {
                    let firstVal = $('.shipping-address-row').first().find('textarea').val().trim();
                    if (firstVal === '') {
                        $('.remove-shipping-btn').hide();
                    }
                }
            } else {
                let textarea = $(this).closest('.shipping-address-row').find('textarea');
                textarea.val('').removeClass('is-invalid');
                $(this).closest('.shipping-address-row').find('.shipping-error-msg').remove();
                $(this).hide();
            }
        });

        // Function to validate unique phone numbers in contact details
        function validateUniqueContactPhones() {
            let phoneMap = {};
            let hasDuplicate = false;
            let firstDuplicateInput = null;

            // Clear previous duplicate error messages
            $('.contact-phone-duplicate-error').remove();
            $('.contact-phone-input').removeClass('is-invalid');

            $('.contact-detail-row').each(function() {
                let input = $(this).find('.contact-phone-input');
                let phone = input.val().trim();

                if (phone !== '') {
                    if (phoneMap[phone]) {
                        hasDuplicate = true;
                        input.addClass('is-invalid');
                        phoneMap[phone].input.addClass('is-invalid');

                        if (input.closest('.col-md-5').find('.contact-phone-duplicate-error').length === 0) {
                            input.after('<span class="text-danger fs-12 contact-phone-duplicate-error d-block mt-1">This phone number is already added</span>');
                        }
                        if (phoneMap[phone].input.closest('.col-md-5').find('.contact-phone-duplicate-error').length === 0) {
                            phoneMap[phone].input.after('<span class="text-danger fs-12 contact-phone-duplicate-error d-block mt-1">This phone number is already added</span>');
                        }

                        if (!firstDuplicateInput) {
                            firstDuplicateInput = input;
                        }
                    } else {
                        phoneMap[phone] = { input: input };
                    }
                }
            });

            if (hasDuplicate && firstDuplicateInput) {
                firstDuplicateInput.focus();
            }

            return !hasDuplicate;
        }

        // Add More Contact Details Row
        $('#addMoreContactBtn').on('click', function() {
            // First check duplicate phone numbers
            if (!validateUniqueContactPhones()) {
                if (typeof showToast === 'function') {
                    showToast('Duplicate phone number found in contact details. Phone numbers must be unique.', 'error');
                }
                return;
            }

            let canAdd = true;
            $('.contact-detail-row').each(function() {
                let phone = $(this).find('.contact-phone-input').val().trim();
                let person = $(this).find('.contact-person-input').val().trim();

                if (phone === '' && person === '') {
                    $(this).find('.contact-phone-input').focus();
                    canAdd = false;
                    return false;
                }
            });

            if (!canAdd) {
                if (typeof showToast === 'function') {
                    showToast('Please enter contact details before adding more', 'error');
                }
                return;
            }

            let rowHtml = `
                <div class="contact-detail-row row g-2 align-items-center">
                    <div class="col-md-5 col-sm-12">
                        <input type="text" name="contact_phone_no[]" class="form-control contact-phone-input" placeholder="Enter Phone No" maxlength="10">
                    </div>
                    <div class="col-md-6 col-sm-12">
                        <input type="text" name="contact_person_name[]" class="form-control contact-person-input" placeholder="Enter Contact Person Name" maxlength="50">
                    </div>
                    <div class="col-md-1 col-sm-12 d-flex align-items-center">
                        <button type="button" class="btn btn-outline-danger btn-icon remove-contact-btn" title="Remove contact">
                            <i data-lucide="trash-2" class="fs-16"></i>
                        </button>
                    </div>
                </div>
            `;
            $('#contactDetailContainer').append(rowHtml);
            if (window.lucide) {
                lucide.createIcons();
            }
            $('.remove-contact-btn').show();
        });

        // Remove Contact Details Row
        $(document).on('click', '.remove-contact-btn', function() {
            let totalRows = $('.contact-detail-row').length;
            if (totalRows > 1) {
                $(this).closest('.contact-detail-row').remove();
                if ($('.contact-detail-row').length === 1) {
                    let firstRow = $('.contact-detail-row').first();
                    let firstPhone = firstRow.find('.contact-phone-input').val().trim();
                    let firstPerson = firstRow.find('.contact-person-input').val().trim();
                    if (firstPhone === '' && firstPerson === '') {
                        $('.remove-contact-btn').hide();
                    }
                }
                validateUniqueContactPhones();
            } else {
                let row = $(this).closest('.contact-detail-row');
                row.find('.contact-phone-input').val('');
                row.find('.contact-person-input').val('');
                $(this).hide();
                validateUniqueContactPhones();
            }
        });

        // Restrict Mobile Number, Contact Phone No and WhatsApp to digits only & check duplicates on change
        $(document).on('input', '#mobile_no, .contact-phone-input, #whatsapp_no', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
            if ($(this).hasClass('contact-phone-input')) {
                validateUniqueContactPhones();
            }
        });

        // Preselect and load dynamic state/city and transporter details if editing
        <?php if ($isEdit && !empty($customer['transport_by_id'])): ?>
            let editTransportById = '<?= $customer['transport_by_id'] ?>';
            let editTransporterDetailId = '<?= $customer['transporter_detail_id'] ?>';
            loadTransporterDetails(editTransportById, editTransporterDetailId);
        <?php endif; ?>

        <?php if ($isEdit && !empty($customer['country_id'])): ?>
            let editCountryId = '<?= $customer['country_id'] ?>';
            let editStateId = '<?= $customer['state_id'] ?>';
            let editCityId = '<?= $customer['city_id'] ?>';

            let countryEl = $('#select-country')[0];
            if (countryEl && countryEl.tomselect) {
                countryEl.tomselect.setValue(editCountryId);
            } else {
                $('#select-country').val(editCountryId);
            }

            loadStatesByCountry(editCountryId, editStateId, function() {
                if (editStateId) {
                    loadCitiesByState(editStateId, editCityId);
                }
            });
        <?php endif; ?>

        // Custom validation methods
        $.validator.addMethod("gstFormat", function(value, element) {
            if (this.optional(element) || value.trim() === '') {
                return true;
            }
            return /^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/i.test(value.trim());
        }, "Please enter a valid 15-character GST number (e.g. 22AAAAA0000A1Z5).");

        // Latitude validation (-90 to +90)
        $.validator.addMethod("validLatitude", function(value, element) {
            if (this.optional(element) || value.trim() === '') {
                return true;
            }
            let trimmed = value.trim();
            // Regex to allow numbers with optional minus sign and decimals
            if (!/^-?([0-8]?[0-9](\.[0-9]+)?|90(\.0+)?)$/.test(trimmed)) {
                return false;
            }
            let num = parseFloat(trimmed);
            return !isNaN(num) && num >= -90 && num <= 90;
        }, "Please enter a valid Latitude between -90 and 90");

        // Longitude validation (-180 to +180)
        $.validator.addMethod("validLongitude", function(value, element) {
            if (this.optional(element) || value.trim() === '') {
                return true;
            }
            let trimmed = value.trim();
            // Regex to allow numbers with optional minus sign and decimals
            if (!/^-?((1[0-7][0-9]|[0-9]?[0-9])(\.[0-9]+)?|180(\.0+)?)$/.test(trimmed)) {
                return false;
            }
            let num = parseFloat(trimmed);
            return !isNaN(num) && num >= -180 && num <= 180;
        }, "Please enter a valid Longitude between -180 and 180");

        let currentCustomerId = '<?= (int)$customer['id'] ?>';

        // Form Validation & Ajax Submission
        $("#customerForm").validate({
            rules: {
                customer_type_id: {
                    required: true
                },
                sales_officer_id: {
                    required: true
                },
                firm_name: {
                    required: true,
                    minlength: 2,
                    maxlength: 150
                },
                person_name: {
                    required: true,
                    minlength: 2,
                    maxlength: 100
                },
                mobile_no: {
                    required: true,
                    number: true,
                    minlength: 10,
                    maxlength: 10
                },
                email: {
                    required: true,
                    email: true
                },
                gst_no: {
                    gstFormat: true,
                    remote: {
                        url: SITE_URL + "admin/sales-marketing/customer/store.php?action=check_gst",
                        type: "GET",
                        data: {
                            id: function() {
                                return currentCustomerId;
                            }
                        }
                    }
                },
                client_code: {
                    maxlength: 10,
                    remote: {
                        url: SITE_URL + "admin/sales-marketing/customer/store.php?action=check_client_code",
                        type: "GET",
                        data: {
                            id: function() {
                                return currentCustomerId;
                            }
                        }
                    }
                },
                latitude: {
                    validLatitude: true
                },
                longitude: {
                    validLongitude: true
                }
            },
            messages: {
                customer_type_id: {
                    required: "Please select customer type"
                },
                sales_officer_id: {
                    required: "Please select sales officer"
                },
                firm_name: {
                    required: "Please enter firm name",
                    minlength: "Firm name must be at least 2 characters",
                    maxlength: "Firm name cannot exceed 150 characters"
                },
                person_name: {
                    required: "Please enter person name",
                    minlength: "Person name must be at least 2 characters",
                    maxlength: "Person name cannot exceed 100 characters"
                },
                mobile_no: {
                    required: "Please enter mobile number",
                    number: "Please enter a valid mobile number",
                    minlength: "Mobile number must be 10 digits",
                    maxlength: "Mobile number must be 10 digits"
                },
                email: {
                    required: "Please enter email address",
                    email: "Please enter a valid email address"
                },
                gst_no: {
                    gstFormat: "Please enter a valid 15-character GST number (e.g. 22AAAAA0000A1Z5)",
                    remote: "GST number is already registered. Please enter a unique GST."
                },
                client_code: {
                    maxlength: "Client code cannot exceed 10 characters",
                    remote: "Client code already exists. Please enter a unique code."
                },
                latitude: {
                    validLatitude: "Please enter a valid Latitude between -90 and 90"
                },
                longitude: {
                    validLongitude: "Please enter a valid Longitude between -180 and 180"
                }
            },
            errorElement: "span",
            errorClass: "validation-error text-danger",
            ignore: ':hidden:not(#select-customer-type, #select-sales-officer, #select-category, #select-route, #select-zone, #select-country, #select-state, #select-city, #select-transport-by, #select-transporter-detail)',
            errorPlacement: function(error, element) {
                if (element.hasClass('form-select') && element[0].tomselect) {
                    error.insertAfter($(element[0].tomselect.wrapper));
                } else if (element.closest('.input-group').length) {
                    error.insertAfter(element.closest('.input-group'));
                } else {
                    error.insertAfter(element);
                }
            },
            submitHandler: function(form) {
                // If there are multiple shipping rows, or if single row has any whitespace/content attempt, validate that none are blank
                let totalShipRows = $('.shipping-address-row').length;
                let firstVal = $('.shipping-address-row').first().find('textarea').val().trim();
                
                // If more than 1 row exists, or if 1 row has input that might be partial or invalid, validate
                if (totalShipRows > 1) {
                    if (!validateShippingAddresses()) {
                        showToast('Please enter shipping address', 'error');
                        return false;
                    }
                }

                // Validate unique phone numbers in contact details
                if (!validateUniqueContactPhones()) {
                    showToast('Duplicate phone number found in contact details. Phone numbers must be unique.', 'error');
                    return false;
                }

                let formData = new FormData(form);
                let $button = $("#submitBtn");
                let $text = $("#submitText");
                let $loader = $("#submitLoader");
                let originalText = "<?= $isEdit ? 'Update' : 'Submit' ?>";

                $.ajax({
                    url: SITE_URL + "admin/sales-marketing/customer/store.php",
                    type: "POST",
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: "json",
                    beforeSend: function() {
                        $button.prop("disabled", true);
                        $text.text("Saving...");
                        $loader.removeClass("d-none");
                    },
                    success: function(response) {
                        if (response.status === true) {
                            showToast(response.message, "success");
                            setTimeout(function() {
                                window.location.href = '<?= SITE_URL ?>customer';
                            }, 1000);
                        } else {
                            showToast(response.message, "error");
                        }
                    },
                    error: function(xhr) {
                        console.log(xhr.responseText);
                        showToast("Something went wrong. Please try again.", "error");
                    },
                    complete: function() {
                        $button.prop("disabled", false);
                        $text.text(originalText);
                        $loader.addClass("d-none");
                    }
                });
                return false;
            }
        });
    });
</script>
</body>
</html>
