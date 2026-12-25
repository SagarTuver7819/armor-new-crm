<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

$pageNm = 'Complain';
$tbl = 'complain';

$id = isset($_GET['id']) ? decrypt_id($_GET['id']) : 0;
$isEdit = $id > 0;

$complain = [
    'id'                       => 0,
    'complain_no'              => '',
    'source_of_complain_id'    => '',
    'complain_category_id'     => '',
    'complain_sub_category_id' => '',
    'customer_type_id'         => '',
    'customer_id'              => '',
    'address'                  => '',
    'contact_person'           => '',
    'country_id'               => '',
    'state_id'                 => '',
    'city_id'                  => '',
    'zone_id'                  => '',
    'remark'                   => '',
    'complain_created_by'      => getCurrentUserId(),
    'complain_assigned_to'     => '',
    'complain_date'            => date('d-m-Y'),
    'product_sub_category_id'  => '',
    'product_id'               => '',
    'requirement_detail_note'  => ''
];

$existingImages = [];

if ($isEdit) {
    checkPermissionOrDeny('complain', 'updates');
    $compData = db_row("SELECT * FROM $tbl WHERE id = $id LIMIT 1");
    if (!$compData) {
        die($pageNm . ' not found.');
    }
    $complain = array_merge($complain, $compData);
    if (!empty($complain['complain_date'])) {
        $complain['complain_date'] = date('d-m-Y', strtotime($complain['complain_date']));
    }
    $existingImages = db_rows("SELECT id, image_name FROM complain_images WHERE complain_id = $id ORDER BY id ASC");
} else {
    checkPermissionOrDeny('complain', 'adds');
    $complain['complain_no'] = generate_complain_no();
}

// Master Dropdown Data
$sourcesOfInquiry = db_rows("SELECT id, name FROM source_of_inquiry WHERE status = 1 ORDER BY order_by ASC, name ASC");
$complainCategories = db_rows("SELECT id, name FROM complain_category WHERE status = 1 ORDER BY name ASC");
$customerTypes = db_rows("SELECT id, name FROM customer_type WHERE status = 1 ORDER BY name ASC");

// Countries
$countries = db_rows("SELECT id, name FROM country WHERE status = 1 ORDER BY name ASC");

// Sales Persons (Users)
$salesPersons = db_rows("SELECT id, name FROM users WHERE status = 1 ORDER BY name ASC");

// States
$states = [];
$defaultCountryId = !empty($complain['country_id']) ? (int)$complain['country_id'] : 0;
if ($defaultCountryId > 0) {
    $states = db_rows("SELECT id, name FROM state WHERE country_id = $defaultCountryId AND status = 1 ORDER BY name ASC");
} else {
    $states = db_rows("SELECT id, name FROM state WHERE status = 1 ORDER BY name ASC");
}

// Zones
$zones = db_rows("SELECT id, name FROM zone WHERE status = 1 ORDER BY name ASC");

// Product Subcategories
$productSubCategories = db_rows("SELECT id, name FROM sub_category WHERE status = 1 ORDER BY name ASC");

// Preloaded for edit mode
$complainSubCategories = [];
if (!empty($complain['complain_category_id'])) {
    $catId = (int)$complain['complain_category_id'];
    $complainSubCategories = db_rows("SELECT id, name FROM complain_sub_category WHERE complain_category_id = $catId AND status = 1 ORDER BY name ASC");
}

$customers = [];
if (!empty($complain['customer_type_id'])) {
    $ctId = (int)$complain['customer_type_id'];
    $customers = db_rows("SELECT id, firm_name, person_name FROM customer WHERE COALESCE(customer_type_id, 0) IN (0, $ctId) AND status = 1 ORDER BY firm_name ASC");
}

$cities = [];
if (!empty($complain['state_id'])) {
    $stId = (int)$complain['state_id'];
    $cities = db_rows("SELECT id, name FROM city WHERE state_id = $stId AND status = 1 ORDER BY name ASC");
}

$products = [];
if (!empty($complain['product_sub_category_id'])) {
    $pscId = (int)$complain['product_sub_category_id'];
    $products = db_rows("SELECT id, name FROM product WHERE sub_category_id = $pscId AND status = 1 ORDER BY name ASC");
}

include BASE_PATH . '/include/header.php';

$breadcrumbType = 'form';
$parentUrl = SITE_URL . 'complain';
include BASE_PATH . '/component/breadcrumb.php';
?>

<div class="row g-4">
    <div class="col-12">
        <form id="complainForm" method="POST" action="<?= SITE_URL ?>admin/sales-marketing/complain/store.php" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= $id ?>">

            <div class="row g-4">
                <!-- Left Section: Complain Details -->
                <div class="col-lg-12 col-md-12">
                    <div class="card border shadow-sm h-100">
                        <div class="card-header bg-white py-3 border-bottom">
                            <h6 class="card-title mb-0 fw-bold text-dark"><?= $pageNm; ?></h6>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <!-- Complain No -->
                                <div class="col-md-3 col-md-3 col-sm-12">
                                    <label class="form-label fw-semibold">Complain No. <span class="text-danger">*</span></label>
                                    <input type="text" name="complain_no" id="complain_no" class="form-control bg-light" 
                                           value="<?= htmlspecialchars($complain['complain_no']) ?>" readonly required>
                                </div>

                                <!-- Source of complain -->
                                <div class="col-md-3 col-md-3 col-sm-12">
                                    <label class="form-label fw-semibold">Source of complain <span class="text-danger">*</span></label>
                                    <select name="source_of_complain_id" id="source_of_complain_id" class="form-select" required>
                                        <option value="">Select Source</option>
                                        <?php foreach ($sourcesOfInquiry as $src): ?>
                                            <option value="<?= $src['id'] ?>" <?= ((int)$src['id'] === (int)$complain['source_of_complain_id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($src['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Complain Category -->
                                <div class="col-md-3 col-md-3 col-sm-12">
                                    <label class="form-label fw-semibold">Complain Category <span class="text-danger">*</span></label>
                                    <select name="complain_category_id" id="complain_category_id" class="form-select" required>
                                        <option value="">Select Category</option>
                                        <?php foreach ($complainCategories as $cc): ?>
                                            <option value="<?= $cc['id'] ?>" <?= ((int)$cc['id'] === (int)$complain['complain_category_id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($cc['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Complain SubCategory -->
                                <div class="col-md-3 col-md-3 col-sm-12">
                                    <label class="form-label fw-semibold">Complain SubCategory <span class="text-danger">*</span></label>
                                    <select name="complain_sub_category_id" id="complain_sub_category_id" class="form-select" required>
                                        <option value="">Select Subcategory</option>
                                        <?php foreach ($complainSubCategories as $csc): ?>
                                            <option value="<?= $csc['id'] ?>" <?= ((int)$csc['id'] === (int)$complain['complain_sub_category_id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($csc['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Type Of Customer -->
                                <div class="col-md-3 col-md-3 col-sm-12">
                                    <label class="form-label fw-semibold">Type Of Customer <span class="text-danger">*</span></label>
                                    <select name="customer_type_id" id="customer_type_id" class="form-select" required>
                                        <option value="">Select Customer Type</option>
                                        <?php foreach ($customerTypes as $ct): ?>
                                            <option value="<?= $ct['id'] ?>" <?= ((int)$ct['id'] === (int)$complain['customer_type_id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($ct['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Name of Company / Customer -->
                                <div class="col-md-3 col-md-3 col-sm-12">
                                    <label class="form-label fw-semibold">Name of Company <span class="text-danger">*</span></label>
                                    <select name="customer_id" id="customer_id" class="form-select" required>
                                        <option value="">Select Customer</option>
                                        <?php foreach ($customers as $c): ?>
                                            <?php 
                                                $disp = !empty($c['firm_name']) ? $c['firm_name'] : $c['person_name'];
                                                if (!empty($c['person_name']) && $c['firm_name'] !== $c['person_name']) {
                                                    $disp .= ' (' . $c['person_name'] . ')';
                                                }
                                            ?>
                                            <option value="<?= $c['id'] ?>" <?= ((int)$c['id'] === (int)$complain['customer_id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($disp) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Contact Person -->
                                <div class="col-md-3 col-md-3 col-sm-12">
                                    <label class="form-label fw-semibold">Contact Person <span class="text-danger">*</span></label>
                                    <input type="text" name="contact_person" id="contact_person" class="form-control" value="<?= htmlspecialchars($complain['contact_person']) ?>" placeholder="Contact Person" required>
                                </div>

                                <!-- Country -->
                                <div class="col-md-3 col-md-3 col-sm-12">
                                    <label class="form-label fw-semibold">Country <span class="text-danger">*</span></label>
                                    <select name="country_id" id="country_id" class="form-select" required>
                                        <option value="">Select Country</option>
                                        <?php foreach ($countries as $co): ?>
                                            <option value="<?= $co['id'] ?>" <?= ((int)$co['id'] === (int)$complain['country_id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($co['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- State -->
                                <div class="col-md-3 col-md-3 col-sm-12">
                                    <label class="form-label fw-semibold">State <span class="text-danger">*</span></label>
                                    <select name="state_id" id="state_id" class="form-select" required>
                                        <option value="">Select State</option>
                                        <?php foreach ($states as $st): ?>
                                            <option value="<?= $st['id'] ?>" <?= ((int)$st['id'] === (int)$complain['state_id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($st['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- City -->
                                <div class="col-md-3 col-md-3 col-sm-12">
                                    <label class="form-label fw-semibold">City <span class="text-danger">*</span></label>
                                    <select name="city_id" id="city_id" class="form-select" required>
                                        <option value="">Select City</option>
                                        <?php foreach ($cities as $ci): ?>
                                            <option value="<?= $ci['id'] ?>" <?= ((int)$ci['id'] === (int)$complain['city_id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($ci['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Zone -->
                                <div class="col-md-3 col-md-3 col-sm-12">
                                    <label class="form-label fw-semibold">Zone</label>
                                    <select name="zone_id" id="zone_id" class="form-select">
                                        <option value="">Select Zone</option>
                                        <?php foreach ($zones as $zn): ?>
                                            <option value="<?= $zn['id'] ?>" <?= ((int)$zn['id'] === (int)$complain['zone_id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($zn['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Complain Created by -->
                                <div class="col-md-3 col-md-3 col-sm-12">
                                    <label class="form-label fw-semibold">Complain Created by <span class="text-danger">*</span></label>
                                    <select name="complain_created_by" id="complain_created_by" class="form-select" required>
                                        <option value="">Complain Created by</option>
                                        <?php foreach ($salesPersons as $sp): ?>
                                            <option value="<?= $sp['id'] ?>" <?= ((int)$sp['id'] === (int)$complain['complain_created_by']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($sp['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Complain Assigned to -->
                                <div class="col-md-3 col-md-3 col-sm-12">
                                    <label class="form-label fw-semibold">Complain Assigned to <span class="text-danger">*</span></label>
                                    <select name="complain_assigned_to" id="complain_assigned_to" class="form-select" required>
                                        <option value="">Complain Assigned to</option>
                                        <?php foreach ($salesPersons as $sp): ?>
                                            <option value="<?= $sp['id'] ?>" <?= ((int)$sp['id'] === (int)$complain['complain_assigned_to']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($sp['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Date on which the complain -->
                                <div class="col-md-3 col-md-3 col-sm-12">
                                    <label class="form-label fw-semibold">Date on which the complain <span class="text-danger">*</span></label>
                                    <input type="text" name="complain_date" id="complain_date" class="form-control" value="<?= htmlspecialchars($complain['complain_date']) ?>" placeholder="DD-MM-YYYY" required>
                                </div>

                                <!-- Address -->
                                <div class="col-md-3 col-md-3 col-sm-12">
                                    <label class="form-label fw-semibold">Address <span class="text-danger">*</span></label>
                                    <textarea name="address" id="address" class="form-control" rows="2" placeholder="Customer Address" required><?= htmlspecialchars($complain['address']) ?></textarea>
                                </div>

                                <!-- Remark -->
                                <div class="col-md-3 col-md-3 col-sm-12">
                                    <label class="form-label fw-semibold">Remark <span class="text-danger">*</span></label>
                                    <textarea name="remark" id="remark" class="form-control" rows="2" placeholder="Remark" required><?= htmlspecialchars($complain['remark']) ?></textarea>
                                </div>

                                <!-- Select Image (Multiple - Max 10) -->
                                <div class="col-md-3 col-md-3 col-sm-12">
                                    <label class="form-label fw-semibold">Select Image (Max 10)</label>
                                    <div class="input-group">
                                        <input type="file" name="images[]" id="complain_images" class="form-control d-none" multiple accept="image/*">
                                        <input type="text" id="selected_file_text" class="form-control bg-light" placeholder="No File Selected" readonly>
                                        <button type="button" class="btn btn-danger text-white px-3" id="btn_select_file">
                                            SELECT FILE
                                        </button>
                                    </div>
                                    <small class="text-muted">You can upload a maximum of 10 images (JPG, PNG, WEBP).</small>

                                    <!-- Image Preview Container -->
                                    <div id="image_preview_box" class="d-flex flex-wrap gap-2 mt-2"></div>

                                    <?php if (!empty($existingImages)): ?>
                                        <div class="mt-3" id="existing_images_section">
                                            <span class="d-block fw-semibold mb-1 fs-12 text-secondary">Existing Images (<span id="existing_images_count"><?= count($existingImages) ?></span>/10):</span>
                                            <div class="d-flex flex-wrap gap-2">
                                                <?php foreach ($existingImages as $eImg): ?>
                                                    <div class="position-relative d-inline-block border rounded p-1 existing-img-wrap" id="img_item_<?= $eImg['id'] ?>">
                                                        <a href="<?= SITE_URL ?>uploads/complain/<?= htmlspecialchars($eImg['image_name']) ?>" target="_blank">
                                                            <img src="<?= SITE_URL ?>uploads/complain/<?= htmlspecialchars($eImg['image_name']) ?>" alt="Complain" style="width: 70px; height: 70px; object-fit: cover;" class="rounded">
                                                        </a>
                                                        <button type="button" class="btn btn-danger btn-sm p-0 rounded-circle position-absolute top-0 end-0 translate-middle-y btn-delete-image" data-id="<?= $eImg['id'] ?>" style="width: 22px; height: 22px; line-height: 20px;" title="Delete Image">
                                                            &times;
                                                        </button>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <hr/>
                                <h6 class="card-title mb-0 fw-bold text-dark">Product Complain</h6>

                                <!-- Product Sub Category -->
                                <div class="col-md-3 col-md-3 col-sm-12">
                                    <label class="form-label fw-semibold">Product Sub Category</label>
                                    <select name="product_sub_category_id" id="product_sub_category_id" class="form-select">
                                        <option value="">Select options</option>
                                        <?php foreach ($productSubCategories as $psc): ?>
                                            <option value="<?= $psc['id'] ?>" <?= ((int)$psc['id'] === (int)$complain['product_sub_category_id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($psc['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Product Name -->
                                <div class="col-md-3 col-md-3 col-sm-12">
                                    <label class="form-label fw-semibold">Product Name</label>
                                    <select name="product_id" id="product_id" class="form-select">
                                        <option value="">Select options</option>
                                        <?php foreach ($products as $p): ?>
                                            <option value="<?= $p['id'] ?>" <?= ((int)$p['id'] === (int)$complain['product_id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($p['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Customer Requirement Detail Note -->
                                <div class="col-md-3 col-md-3 col-sm-12">
                                    <label class="form-label fw-semibold">Customer Requirement Detail Note</label>
                                    <textarea name="requirement_detail_note" id="requirement_detail_note" class="form-control" rows="2" placeholder="Enter details here..."><?= htmlspecialchars($complain['requirement_detail_note']) ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Action Buttons -->
                <div class="col-12 text-end">
                    <a href="<?= SITE_URL ?>complain" class="btn btn-secondary px-4 me-2">Cancel</a>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold" id="btnSubmitComplain">
                        Submit 
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php
include BASE_PATH . '/include/footer.php';
?>

<script>
$(document).ready(function() {
    // Flatpickr for complain date
    if (typeof flatpickr !== 'undefined') {
        flatpickr('#complain_date', {
            dateFormat: 'd-m-Y',
            defaultDate: '<?= !empty($complain['complain_date']) ? $complain['complain_date'] : date('d-m-Y') ?>',
            allowInput: true
        });
    }

    // Custom File Select Trigger
    $('#btn_select_file, #selected_file_text').on('click', function() {
        $('#complain_images').trigger('click');
    });

    $('#complain_images').on('change', function(e) {
        let files = e.target.files;
        let previewBox = $('#image_preview_box');
        previewBox.empty();

        let existingCount = $('.existing-img-wrap').length;
        let totalCount = existingCount + files.length;

        if (totalCount > 10) {
            let maxAllowedNew = 10 - existingCount;
            let msg = existingCount > 0 
                ? `You already have ${existingCount} image(s). You can only upload ${maxAllowedNew} more image(s) (Maximum 10 allowed in total).`
                : 'Maximum 10 images allowed.';
            
            Swal.fire({
                icon: 'warning',
                title: 'Limit Exceeded',
                text: msg,
                confirmButtonColor: '#b6171c'
            });

            // Reset file input
            $(this).val('');
            $('#selected_file_text').val('');
            return;
        }

        if (files.length > 0) {
            $('#selected_file_text').val(files.length + ' file(s) selected');
            Array.from(files).forEach(file => {
                if (file.type.startsWith('image/')) {
                    let reader = new FileReader();
                    reader.onload = function(evt) {
                        let imgThumb = $(`
                            <div class="border rounded p-1 bg-white">
                                <img src="${evt.target.result}" style="width: 60px; height: 60px; object-fit: cover;" class="rounded">
                            </div>
                        `);
                        previewBox.append(imgThumb);
                    };
                    reader.readAsDataURL(file);
                }
            });
        } else {
            $('#selected_file_text').val('');
        }
    });

    // Delete Existing Image via AJAX
    $(document).on('click', '.btn-delete-image', function() {
        let btn = $(this);
        let imgId = btn.data('id');
        if (!imgId) return;

        Swal.fire({
            title: 'Delete this image?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '<?= SITE_URL ?>admin/sales-marketing/complain/ajax_action.php',
                    type: 'POST',
                    data: {
                        action: 'delete_complain_image',
                        image_id: imgId
                    },
                    dataType: 'json',
                    success: function(res) {
                        if (res.status) {
                            $('#img_item_' + imgId).fadeOut(300, function() {
                                $(this).remove();
                                let updatedCount = $('.existing-img-wrap').length;
                                $('#existing_images_count').text(updatedCount);
                                if (updatedCount === 0) {
                                    $('#existing_images_section').hide();
                                }
                            });
                            showToast(res.message, 'success');
                        } else {
                            showToast(res.message, 'error');
                        }
                    },
                    error: function() {
                        showToast('Error deleting image.', 'error');
                    }
                });
            }
        });
    });

    // Helper function to safely update TomSelect or Native select dropdown options
    function updateSelectOptions(selector, options, placeholder, selectedValue) {
        let el = $(selector)[0];
        if (!el) return;

        if (el.tomselect) {
            let ts = el.tomselect;
            ts.clear();
            ts.clearOptions();
            if (placeholder) {
                ts.addOption({ value: '', text: placeholder, $order: 1 });
            }
            let order = 2;
            if (options && options.length > 0) {
                options.forEach(function(item) {
                    ts.addOption({
                        value: String(item.id),
                        text: String(item.name),
                        $order: order++
                    });
                });
            }
            if (selectedValue) {
                ts.setValue(String(selectedValue));
            } else {
                ts.setValue('');
            }
            ts.refreshOptions(false);
        } else {
            let $el = $(el);
            $el.empty();
            if (placeholder) {
                $el.append(`<option value="">${placeholder}</option>`);
            }
            if (options && options.length > 0) {
                options.forEach(function(item) {
                    let sel = (selectedValue && String(selectedValue) === String(item.id)) ? 'selected' : '';
                    $el.append(`<option value="${item.id}" ${sel}>${item.name}</option>`);
                });
            }
            if (selectedValue) {
                $el.val(selectedValue);
            }
        }
    }

    // 1. Dependent: Complain Category -> Complain SubCategory
    $(document).on('change', '#complain_category_id', function() {
        let catId = $(this).val();
        if (!catId) {
            updateSelectOptions('#complain_sub_category_id', [], 'Select Subcategory', '');
            return;
        }

        $.ajax({
            url: '<?= SITE_URL ?>admin/sales-marketing/complain/ajax_action.php',
            type: 'GET',
            data: {
                action: 'get_complain_subcategories',
                category_id: catId
            },
            dataType: 'json',
            success: function(res) {
                let list = (res.status && res.data) ? res.data : [];
                updateSelectOptions('#complain_sub_category_id', list, 'Select Subcategory', '');
            },
            error: function() {
                updateSelectOptions('#complain_sub_category_id', [], 'Select Subcategory', '');
            }
        });
    });

    // 2. Dependent: Type of Customer -> Name of Company (Customers List)
    $(document).on('change', '#customer_type_id', function() {
        let typeId = $(this).val();

        // Reset auto-filled customer fields
        $('#address').val('');
        $('#contact_person').val('');
        $('#remark').val('');
        setSelectVal('#country_id', '');
        updateSelectOptions('#state_id', [], 'Select State', '');
        updateSelectOptions('#city_id', [], 'Select City', '');
        setSelectVal('#zone_id', '');

        if (!typeId) {
            updateSelectOptions('#customer_id', [], 'Select Customer', '');
            return;
        }

        $.ajax({
            url: '<?= SITE_URL ?>admin/sales-marketing/complain/ajax_action.php',
            type: 'GET',
            data: {
                action: 'get_customers_by_type',
                customer_type_id: typeId
            },
            dataType: 'json',
            success: function(res) {
                let list = (res.status && res.data) ? res.data : [];
                updateSelectOptions('#customer_id', list, 'Select Customer', '');
            },
            error: function() {
                updateSelectOptions('#customer_id', [], 'Select Customer', '');
            }
        });
    });

    // Helper to safely set select value (TomSelect or native)
    function setSelectVal(selector, val) {
        let el = $(selector)[0];
        if (!el) return;
        if (el.tomselect) {
            el.tomselect.setValue(val ? String(val) : '');
        } else {
            $(el).val(val);
        }
    }

    // 3. Customer Selection -> Auto-populate Address, Contact Person, Country, State, City, Zone, Remark
    $(document).on('change', '#customer_id', function() {
        let custId = $(this).val();
        if (!custId) {
            $('#address').val('');
            $('#contact_person').val('');
            $('#remark').val('');
            setSelectVal('#country_id', '');
            updateSelectOptions('#state_id', [], 'Select State', '');
            updateSelectOptions('#city_id', [], 'Select City', '');
            setSelectVal('#zone_id', '');
            return;
        }

        $.ajax({
            url: '<?= SITE_URL ?>admin/sales-marketing/complain/ajax_action.php',
            type: 'GET',
            data: {
                action: 'get_customer_details',
                customer_id: custId
            },
            dataType: 'json',
            success: function(res) {
                if (res.status && res.data) {
                    let d = res.data;
                    $('#address').val(d.address || '');
                    $('#contact_person').val(d.contact_person || '');
                    $('#remark').val(d.remark || '');
                    if (d.zone_id) {
                        setSelectVal('#zone_id', d.zone_id);
                    }

                    if (d.country_id) {
                        setSelectVal('#country_id', d.country_id);
                        loadStatesForCountry(d.country_id, d.state_id, d.city_id);
                    } else if (d.state_id) {
                        loadCitiesForState(d.state_id, d.city_id);
                    }
                }
            }
        });
    });

    // Load States by Country
    function loadStatesForCountry(countryId, selectedStateId, selectedCityId) {
        if (!countryId) {
            updateSelectOptions('#state_id', [], 'Select State', '');
            updateSelectOptions('#city_id', [], 'Select City', '');
            return;
        }

        $.ajax({
            url: '<?= SITE_URL ?>admin/sales-marketing/complain/ajax_action.php',
            type: 'GET',
            data: {
                action: 'get_states_by_country',
                country_id: countryId
            },
            dataType: 'json',
            success: function(res) {
                let list = (res.status && res.data) ? res.data : [];
                updateSelectOptions('#state_id', list, 'Select State', selectedStateId || '');
                if (selectedStateId) {
                    loadCitiesForState(selectedStateId, selectedCityId || '');
                } else {
                    updateSelectOptions('#city_id', [], 'Select City', '');
                }
            }
        });
    }

    // Manual Country Change -> Reload States & Clear Cities
    $(document).on('change', '#country_id', function() {
        let countryId = $(this).val();
        loadStatesForCountry(countryId, '', '');
    });

    // Load Cities by State
    function loadCitiesForState(stateId, selectedCityId) {
        if (!stateId) {
            updateSelectOptions('#city_id', [], 'Select City', '');
            return;
        }

        $.ajax({
            url: '<?= SITE_URL ?>admin/sales-marketing/complain/ajax_action.php',
            type: 'GET',
            data: {
                action: 'get_cities_by_state',
                state_id: stateId
            },
            dataType: 'json',
            success: function(res) {
                let list = (res.status && res.data) ? res.data : [];
                updateSelectOptions('#city_id', list, 'Select City', selectedCityId || '');
            }
        });
    }

    // Manual State Change -> Reload Cities
    $(document).on('change', '#state_id', function() {
        let stateId = $(this).val();
        loadCitiesForState(stateId, '');
    });

    // 4. Product Subcategory -> Load Products
    $(document).on('change', '#product_sub_category_id', function() {
        let subCatId = $(this).val();
        if (!subCatId) {
            updateSelectOptions('#product_id', [], 'Select options', '');
            return;
        }

        $.ajax({
            url: '<?= SITE_URL ?>admin/sales-marketing/complain/ajax_action.php',
            type: 'GET',
            data: {
                action: 'get_products_by_sub_category',
                sub_category_id: subCatId
            },
            dataType: 'json',
            success: function(res) {
                let list = (res.status && res.data) ? res.data : [];
                updateSelectOptions('#product_id', list, 'Select options', '');
            },
            error: function() {
                updateSelectOptions('#product_id', [], 'Select options', '');
            }
        });
    });

    // Form Validation
    $('#complainForm').validate({
        rules: {
            complain_no: { required: true },
            source_of_complain_id: { required: true },
            complain_category_id: { required: true },
            complain_sub_category_id: { required: true },
            customer_type_id: { required: true },
            customer_id: { required: true },
            address: { required: true },
            contact_person: { required: true },
            country_id: { required: true },
            state_id: { required: true },
            city_id: { required: true },
            remark: { required: true },
            complain_created_by: { required: true },
            complain_assigned_to: { required: true },
            complain_date: { required: true }
        },
        errorElement: 'span',
        errorPlacement: function (error, element) {
            error.addClass('invalid-feedback text-danger');
            element.closest('div').append(error);
        },
        highlight: function (element) {
            //$(element).addClass('is-invalid');
        },
        unhighlight: function (element) {
            $(element).removeClass('is-invalid');
        }
    });
});
</script>
