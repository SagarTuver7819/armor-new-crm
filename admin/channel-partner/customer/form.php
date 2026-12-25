<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

$pageNm = 'Channel Partner Customer';
$tbl = 'channel_partner_customer';

$id = isset($_GET['id']) ? decrypt_id($_GET['id']) : 0;
$isEdit = $id > 0;

$data = [
    'id'                 => 0,
    'channel_partner_id' => '',
    'customer_name'      => '',
    'person_name'        => '',
    'mobile_no'          => '',
    'email'              => '',
    'gst_no'             => '',
    'address'            => '',
    'country_id'         => '',
    'state_id'           => '',
    'city_id'            => '',
    'pincode'            => ''
];

if ($isEdit) {
    checkPermissionOrDeny('channel-partner-customer', 'updates');
    $row = db_row("SELECT * FROM $tbl WHERE id = $id LIMIT 1");
    if (!$row) {
        die($pageNm . ' not found.');
    }
    $data = array_merge($data, $row);
} else {
    checkPermissionOrDeny('channel-partner-customer', 'adds');
}

// Fetch Channel Partners: customer WHERE is_channel_partner = 1 AND status = 1
$channelPartners = db_rows("SELECT id, firm_name, person_name FROM customer WHERE is_channel_partner = 1 AND status = 1 ORDER BY firm_name ASC, person_name ASC");

// Fetch Countries
$countries = db_rows("SELECT id, name FROM country WHERE status = 1 ORDER BY name ASC");

// Countries loaded - no default country selected

// States based on country
$states = [];
if (!empty($data['country_id'])) {
    $cId = (int)$data['country_id'];
    $states = db_rows("SELECT id, name FROM state WHERE country_id = $cId AND status = 1 ORDER BY name ASC");
}

// Cities based on state
$cities = [];
if (!empty($data['state_id'])) {
    $sId = (int)$data['state_id'];
    $cities = db_rows("SELECT id, name FROM city WHERE state_id = $sId AND status = 1 ORDER BY name ASC");
}

include BASE_PATH . '/include/header.php';

$breadcrumbType = 'form';
$parentUrl = SITE_URL . 'channel-partner-customer';
include BASE_PATH . '/component/breadcrumb.php';
?>

<div class="row g-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0"><?= $pageNm ?></h6>
            </div>
            <div class="card-body">
                <form id="cpCustomerForm" method="POST" autocomplete="off">
                    <?php if ($isEdit): ?>
                        <input type="hidden" name="id" id="id" value="<?= (int)$data['id'] ?>">
                    <?php endif; ?>

                    <!-- Row 1: Select Channel Partner & Customer Name -->
                    <div class="row g-3 mb-3">
                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <label class="form-label fw-semibold">Select Channel Partner <span class="text-danger">*</span></label>
                            <select name="channel_partner_id" id="select-channel-partner" class="form-select">
                                <option value="">Select Channel Partner</option>
                                <?php foreach ($channelPartners as $cp): ?>
                                    <?php 
                                        $cpLabel = $cp['firm_name'];
                                        if (!empty($cp['person_name']) && $cp['firm_name'] !== $cp['person_name']) {
                                            $cpLabel .= ' (' . $cp['person_name'] . ')';
                                        }
                                    ?>
                                    <option value="<?= $cp['id'] ?>" <?= ((int)$cp['id'] === (int)$data['channel_partner_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cpLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <label class="form-label fw-semibold">Customer Name <span class="text-danger">*</span></label>
                            <input type="text" name="customer_name" id="customer_name" class="form-control" placeholder="Enter Customer Name"
                                value="<?= htmlspecialchars($data['customer_name'] ?? '') ?>">
                        </div>
                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <label class="form-label fw-semibold">Person Name <span class="text-danger">*</span></label>
                            <input type="text" name="person_name" id="person_name" class="form-control" placeholder="Enter Person Name"
                                value="<?= htmlspecialchars($data['person_name'] ?? '') ?>">
                        </div>
                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <label class="form-label fw-semibold">Mobile No <span class="text-danger">*</span></label>
                            <input type="text" name="mobile_no" id="mobile_no" class="form-control" placeholder="Enter Mobile No"
                                maxlength="10" value="<?= htmlspecialchars($data['mobile_no'] ?? '') ?>">
                        </div>
                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email" name="email" id="email" class="form-control" placeholder="Enter Email"
                                value="<?= htmlspecialchars($data['email'] ?? '') ?>">
                        </div>
                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <label class="form-label fw-semibold">GST</label>
                            <input type="text" name="gst_no" id="gst_no" class="form-control text-uppercase" placeholder="Enter GST"
                                maxlength="15" value="<?= htmlspecialchars($data['gst_no'] ?? '') ?>">
                        </div>
                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <label class="form-label fw-semibold">Country <span class="text-danger">*</span></label>
                            <select name="country_id" id="select-country" class="form-select country_base_state">
                                <option value="">Select Country</option>
                                <?php foreach ($countries as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= ((int)$c['id'] === (int)$data['country_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <label class="form-label fw-semibold">State <span class="text-danger">*</span></label>
                            <select name="state_id" id="select-state" class="form-select state_base_city">
                                <option value="">Select State</option>
                                <?php foreach ($states as $st): ?>
                                    <option value="<?= $st['id'] ?>" <?= ((int)$st['id'] === (int)$data['state_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($st['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <label class="form-label fw-semibold">City <span class="text-danger">*</span></label>
                            <select name="city_id" id="select-city" class="form-select city_base_state">
                                <option value="">Select City</option>
                                <?php foreach ($cities as $ci): ?>
                                    <option value="<?= $ci['id'] ?>" <?= ((int)$ci['id'] === (int)$data['city_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($ci['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <label class="form-label fw-semibold">Pincode</label>
                            <input type="text" name="pincode" id="pincode" class="form-control" placeholder="Enter Pincode"
                                maxlength="10" value="<?= htmlspecialchars($data['pincode'] ?? '') ?>">
                        </div>
                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <label class="form-label fw-semibold">Address</label>
                            <textarea name="address" id="address" class="form-control" rows="3" placeholder="Enter Address"><?= htmlspecialchars($data['address'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end align-items-center gap-2 pt-3 border-top">
                        <a href="<?= SITE_URL ?>channel-partner-customer" class="btn btn-light px-4">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4" id="submitBtn">
                            <span id="submitText"><?= $isEdit ? 'Update' : 'Submit' ?></span>
                            <span id="submitLoader" class="spinner-border spinner-border-sm d-none ms-1"></span>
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
        function initTomSelect(selector, placeholderText) {
            let el = $(selector)[0];
            if (typeof TomSelect !== 'undefined' && el && !el.tomselect) {
                let options = {
                    create: false,
                    plugins: ['dropdown_input'],
                    sortField: [{ field: '$order' }, { field: '$score' }]
                };
                if (placeholderText) {
                    options.placeholder = placeholderText;
                }
                let ts = new TomSelect(el, options);
                if (!$(el).val()) {
                    ts.clear(true);
                    ts.inputState();
                }
                return ts;
            }
            return null;
        }

        let tsCP      = initTomSelect('#select-channel-partner', 'Select Channel Partner');
        let tsCountry = initTomSelect('#select-country', 'Select Country');
        let tsState   = initTomSelect('#select-state', 'Select State');
        let tsCity    = initTomSelect('#select-city', 'Select City');

        // Only allow digits in Mobile No & Pincode
        $(document).on('input', '#mobile_no, #pincode', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        // Preselect and load dynamic state/city if country is selected
        let initialCountryId = '<?= (int)($data['country_id'] ?? 0) ?>';
        let initialStateId   = '<?= (int)($data['state_id'] ?? 0) ?>';
        let initialCityId    = '<?= (int)($data['city_id'] ?? 0) ?>';

        if (initialCountryId && initialStateId) {
            loadStatesByCountry(initialCountryId, initialStateId, function() {
                if (initialStateId) {
                    loadCitiesByState(initialStateId, initialCityId, function() {
                        $('.is-invalid').removeClass('is-invalid');
                        $('.validation-error').remove();
                    });
                } else {
                    $('.is-invalid').removeClass('is-invalid');
                    $('.validation-error').remove();
                }
            });
        } else {
            // Ensure placeholders show cleanly on initial load
            if (tsState) {
                tsState.settings.placeholder = 'Select State';
                tsState.clear(true);
                tsState.inputState();
            }
            if (tsCity) {
                tsCity.settings.placeholder = 'Select City';
                tsCity.clear(true);
                tsCity.inputState();
            }
        }

        // Custom validation methods
        $.validator.addMethod("gstFormat", function(value, element) {
            if (this.optional(element) || value.trim() === '') {
                return true;
            }
            return /^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/i.test(value.trim());
        }, "Please enter a valid 15-character GST number (e.g. 22AAAAA0000A1Z5).");

        let currentRecordId = '<?= (int)$data['id'] ?>';

        let formValidator = $("#cpCustomerForm").validate({
            rules: {
                channel_partner_id: {
                    required: true
                },
                customer_name: {
                    required: true,
                    minlength: 2,
                    maxlength: 150,
                    remote: {
                        url: SITE_URL + "admin/channel-partner/customer/store.php?action=check_customer_name",
                        type: "GET",
                        data: {
                            id: function() {
                                return currentRecordId;
                            },
                            channel_partner_id: function() {
                                return $('#select-channel-partner').val();
                            }
                        }
                    }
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
                    email: true,
                    remote: {
                        url: SITE_URL + "admin/channel-partner/customer/store.php?action=check_email",
                        type: "GET",
                        data: {
                            id: function() {
                                return currentRecordId;
                            }
                        }
                    }
                },
                country_id: {
                    required: true
                },
                state_id: {
                    required: true
                },
                city_id: {
                    required: true
                },
                gst_no: {
                    gstFormat: true,
                    remote: {
                        url: SITE_URL + "admin/channel-partner/customer/store.php?action=check_gst",
                        type: "GET",
                        data: {
                            id: function() {
                                return currentRecordId;
                            }
                        }
                    }
                }
            },
            messages: {
                channel_partner_id: {
                    required: "Please select Channel Partner"
                },
                customer_name: {
                    required: "Please enter customer name",
                    minlength: "Customer name must be at least 2 characters",
                    maxlength: "Customer name cannot exceed 150 characters",
                    remote: "This customer name already exists for the selected Channel Partner"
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
                    email: "Please enter a valid email address",
                    remote: "Email address already registered. Please enter a unique email."
                },
                country_id: {
                    required: "Please select Country"
                },
                state_id: {
                    required: "Please select State"
                },
                city_id: {
                    required: "Please select City"
                },
                gst_no: {
                    gstFormat: "Please enter a valid 15-character GST number (e.g. 22AAAAA0000A1Z5)",
                    remote: "GST number already registered. Please enter a unique GST."
                }
            },
            errorElement: "span",
            errorClass: "validation-error text-danger fs-12 d-block mt-1",
            ignore: ':hidden:not(#select-channel-partner, #select-country, #select-state, #select-city)',
            errorPlacement: function(error, element) {
                if (element.hasClass('form-select') && element[0].tomselect) {
                    error.insertAfter($(element[0].tomselect.wrapper));
                } else if (element.closest('.input-group').length) {
                    error.insertAfter(element.closest('.input-group'));
                } else {
                    error.insertAfter(element);
                }
            },
            highlight: function(element) {
                // Do not add red border (is-invalid) - only keep error message below
            },
            unhighlight: function(element) {
                $(element).removeClass('is-invalid');
                if ($(element).hasClass('form-select') && element.tomselect) {
                    $(element.tomselect.wrapper).removeClass('is-invalid');
                }
            },
            submitHandler: function(form) {
                let formData = new FormData(form);
                let $btn = $('#submitBtn');
                let $text = $('#submitText');
                let $loader = $('#submitLoader');

                $btn.prop('disabled', true);
                $loader.removeClass('d-none');
                $text.text('Saving...');

                $.ajax({
                    url: SITE_URL + 'admin/channel-partner/customer/store.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === true) {
                            showToast(response.message, 'success');
                            setTimeout(function() {
                                window.location.href = response.redirect || (SITE_URL + 'channel-partner-customer');
                            }, 1000);
                        } else {
                            showToast(response.message || 'Something went wrong.', 'error');
                            $btn.prop('disabled', false);
                            $loader.addClass('d-none');
                            $text.text('<?= $isEdit ? "Update" : "Submit" ?>');
                        }
                    },
                    error: function(xhr) {
                        let errMsg = 'Something went wrong. Please try again.';
                        try {
                            let res = JSON.parse(xhr.responseText);
                            if (res.message) errMsg = res.message;
                        } catch (e) {}
                        showToast(errMsg, 'error');
                        $btn.prop('disabled', false);
                        $loader.addClass('d-none');
                        $text.text('<?= $isEdit ? "Update" : "Submit" ?>');
                    }
                });

                return false;
            }
        });

        // Only clear validation error on user selecting a valid value in tomselect
        $(document).on('change', '#select-channel-partner, #select-country, #select-state, #select-city', function() {
            let val = $(this).val();
            if (val) {
                let ts = this.tomselect;
                if (ts) {
                    $(ts.wrapper).removeClass('is-invalid');
                    $(ts.wrapper).next('.validation-error').remove();
                }
            }
        });
    });
</script>

