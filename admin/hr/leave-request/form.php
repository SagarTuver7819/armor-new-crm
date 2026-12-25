<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

$pageNm = 'Leave Request';
$tbl = 'leave_request';
$moduleKey = 'leave-request';

$id = isset($_GET['id']) ? decrypt_id($_GET['id']) : 0;
$isEdit = $id > 0;

$leave = [
    'id'              => 0,
    'leave_type_id'   => '',
    'sales_person_id' => '',
    'leave_details'   => '',
    'latitude'        => '',
    'longitude'       => '',
    'image'           => '',
    'from_date'       => '',
    'from_time'       => '',
    'to_date'         => '',
    'to_time'         => '',
    'leave_category'  => ''
];

if ($isEdit) {
    checkPermissionOrDeny($moduleKey, 'updates');
    $leaveData = db_row("SELECT * FROM $tbl WHERE id = $id LIMIT 1");
    if (!$leaveData) {
        die($pageNm . ' not found.');
    }
    $leave = array_merge($leave, $leaveData);
} else {
    checkPermissionOrDeny($moduleKey, 'adds');
}

include BASE_PATH . '/include/header.php';

$breadcrumbType = 'form';
$parentUrl = SITE_URL . 'leave-request';
include BASE_PATH . '/component/breadcrumb.php';

// Dropdown data: Active Leave Types from Master module
$leaveTypes = db_rows("SELECT id, name FROM leave_type WHERE status = 1 ORDER BY name ASC");

// Dropdown data: Staff Users (Sales Person where user_type = 1 OR Staff)
$staffUsers = db_rows("SELECT id, name, username FROM users WHERE status = 1 AND (user_type = 1 OR user_type = '1' OR user_type = 'Staff') ORDER BY name ASC");

// Leave Category options
$leaveCategories = getLeaveCategory();
?>

<div class="row g-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><?= $isEdit ? 'Edit ' . $pageNm : 'Add ' . $pageNm ?></h6>
            </div>
            <div class="card-body">
                <form id="leaveRequestForm" method="POST" action="<?= SITE_URL ?>admin/hr/leave-request/store.php" enctype="multipart/form-data" autocomplete="off">
                    <input type="hidden" name="id" id="leave_id" value="<?= (int)$leave['id'] ?>">
                    <input type="hidden" name="remove_image" id="remove_image" value="0">

                    <!-- Row 1: Leave Type (4 cols), Select Sales Person (4 cols), Leave Details textarea (4 cols, 2 rows height) -->
                    <div class="row g-3">
                        
                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Leave Type <span class="text-danger">*</span></label>
                                <select name="leave_type_id" id="select-leave-type" class="form-select" required>
                                    <option value="">Select Leave Type</option>
                                    <?php foreach ($leaveTypes as $lt): ?>
                                        <option value="<?= $lt['id'] ?>" <?= ((string)$lt['id'] === (string)$leave['leave_type_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($lt['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        
                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Select Sales Person <span class="text-danger">*</span></label>
                                <select name="sales_person_id" id="select-sales-person" class="form-select" required>
                                    <option value="">Select Sales Person</option>
                                    <?php foreach ($staffUsers as $su): ?>
                                        <option value="<?= $su['id'] ?>" <?= ((string)$su['id'] === (string)$leave['sales_person_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($su['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        
                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Latitude</label>
                                <input type="text" name="latitude" id="latitude" class="form-control" placeholder="e.g. 22.3038945" value="<?= htmlspecialchars($leave['latitude'] ?? '') ?>">
                                <small class="text-muted d-block mt-1">Format: -90.0 to 90.0 (e.g. 22.303895)</small>
                            </div>
                        </div>

                        
                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Longitude</label>
                                <input type="text" name="longitude" id="longitude" class="form-control" placeholder="e.g. 70.8021598" value="<?= htmlspecialchars($leave['longitude'] ?? '') ?>">
                                <small class="text-muted d-block mt-1">Format: -180.0 to 180.0 (e.g. 70.802160)</small>
                            </div>
                        </div>
                        
                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">From Date <span class="text-danger">*</span></label>
                                <input type="text" name="from_date" id="from_date" class="form-control bg-light" 
                                       value="<?= !empty($leave['from_date']) ? date('d-m-Y', strtotime($leave['from_date'])) : '' ?>" 
                                       placeholder="dd-mm-yyyy" readonly required>
                            </div>
                        </div>

                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">From Time</label>
                                <input type="time" name="from_time" id="from_time" class="form-control" 
                                       value="<?= !empty($leave['from_time']) ? date('H:i', strtotime($leave['from_time'])) : '' ?>">
                            </div>
                        </div>

                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">To Date <span class="text-danger">*</span></label>
                                <input type="text" name="to_date" id="to_date" class="form-control bg-light" 
                                       value="<?= !empty($leave['to_date']) ? date('d-m-Y', strtotime($leave['to_date'])) : '' ?>" 
                                       placeholder="dd-mm-yyyy" readonly required>
                            </div>
                        </div>

                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">To Time</label>
                                <input type="time" name="to_time" id="to_time" class="form-control" 
                                       value="<?= !empty($leave['to_time']) ? date('H:i', strtotime($leave['to_time'])) : '' ?>">
                            </div>
                        </div>

                        <div class="col-lg-4 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Leave Category</label>
                                <select name="leave_category" id="select-leave-category" class="form-select">
                                    <option value="">Select Leave Category</option>
                                    <?php foreach ($leaveCategories as $key => $cat): ?>
                                        <option value="<?= $key ?>" <?= ((string)$leave['leave_category'] === (string)$key || (string)$leave['leave_category'] === (string)$cat) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-4 col-md-6 col-sm-12">
                            <label class="form-label">Leave Details <span class="text-danger">*</span></label>
                            <textarea name="leave_details" id="leave_details" class="form-control flex-grow-1" rows="4" 
                                    placeholder="Enter Leave Details" required style="resize: vertical; min-height: 105px;"><?= htmlspecialchars($leave['leave_details'] ?? '') ?></textarea>
                        </div>

                        <div class="col-lg-4 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Select Image</label>
                                <div class="input-group">
                                    <input type="text" class="form-control bg-light" id="imageFileNameDisplay"
                                           value="<?= !empty($leave['image']) ? htmlspecialchars($leave['image']) : '' ?>"
                                           placeholder="No File Selected" readonly>
                                    <input type="file" name="image" id="leaveImageInput" class="d-none" accept="image/png, image/jpeg, image/jpg, image/webp">
                                    <button class="btn btn-select-file" type="button" id="selectFileBtn">
                                        SELECT FILE
                                    </button>
                                </div>
                                <?php 
                                    $hasExistingFile = !empty($leave['image']) && file_exists(BASE_PATH . '/uploads/leave_request/' . $leave['image']);
                                    $existingFileUrl = $hasExistingFile ? SITE_URL . 'uploads/leave_request/' . $leave['image'] : '';
                                ?>
                                <div id="imagePreviewContainer" class="mt-2 <?= $hasExistingFile ? '' : 'd-none' ?>">
                                    <div class="d-inline-flex align-items-center gap-2 border rounded p-2 bg-light">
                                        <img id="imagePreview" src="<?= $existingFileUrl ?>" alt="Preview" class="rounded border" style="width: 60px; height: 60px; object-fit: cover;">
                                        <button type="button" class="btn btn-sm btn-outline-danger p-1" id="removeImageBtn" title="Remove file">
                                            <i data-lucide="x" style="width: 16px; height: 16px;"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 d-flex justify-content-end align-items-center gap-2 pt-3 border-top mt-3">
                            <button type="submit" class="btn btn-primary px-4 fw-semibold" id="submitBtn">
                                <span id="submitText"><?= $isEdit ? 'Update' : 'Submit' ?></span>
                                <span id="submitLoader" class="spinner-border spinner-border-sm d-none ms-1"></span>
                            </button>
                        </div>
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

    // Initialize TomSelect on Leave Type, Sales Person, and Leave Category
    function setupTomSelect(selector) {
        let el = $(selector)[0];
        if (typeof TomSelect !== 'undefined' && el && !el.tomselect) {
            new TomSelect(el, {
                create: false,
                allowEmptyOption: true,
                sortField: [{ field: '$order' }, { field: 'text', direction: 'asc' }]
            });
        }
    }

    setupTomSelect('#select-leave-type');
    setupTomSelect('#select-sales-person');
    setupTomSelect('#select-leave-category');

    // Initialize Flatpickr for From Date and To Date
    let toPicker = flatpickr('#to_date', {
        dateFormat: "d-m-Y",
        allowInput: false
    });

    let fromPicker = flatpickr('#from_date', {
        dateFormat: "d-m-Y",
        allowInput: false,
        onChange: function(selectedDates) {
            if (selectedDates.length && toPicker) {
                toPicker.set('minDate', selectedDates[0]);
                let curTo = toPicker.selectedDates[0];
                if (curTo && curTo < selectedDates[0]) {
                    toPicker.setDate(selectedDates[0]);
                }
            }
        }
    });

    // If edit mode has existing from_date, set minDate on toPicker
    <?php if (!empty($leave['from_date'])): ?>
        toPicker.set('minDate', "<?= date('d-m-Y', strtotime($leave['from_date'])) ?>");
    <?php endif; ?>

    // Try fetching device coordinates if empty and supported
    <?php if (!$isEdit && empty($leave['latitude'])): ?>
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(position) {
            if ($('#latitude').val() === '') {
                $('#latitude').val(position.coords.latitude.toFixed(7));
            }
            if ($('#longitude').val() === '') {
                $('#longitude').val(position.coords.longitude.toFixed(7));
            }
        }, function(error) {
            // Geolocation silent fallback
        }, { timeout: 8000 });
    }
    <?php endif; ?>

    // File selection trigger
    $(document).on('click', '#selectFileBtn', function(e) {
        e.preventDefault();
        $('#leaveImageInput').click();
    });

    $('#leaveImageInput').on('change', function(e) {
        let file = e.target.files[0];
        if (file) {
            let validExts = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
            let fileExt = file.name.split('.').pop().toLowerCase();
            let isAllowed = validExts.includes(file.type) || ['jpg', 'jpeg', 'png', 'webp'].includes(fileExt);

            if (!isAllowed) {
                showToast('Please select a valid image (JPEG, PNG, WEBP)', 'error');
                $(this).val('');
                return;
            }

            $('#imageFileNameDisplay').val(file.name);
            $('#remove_image').val('0');

            let reader = new FileReader();
            reader.onload = function(evt) {
                $('#imagePreview').attr('src', evt.target.result);
                $('#imagePreviewContainer').removeClass('d-none');
            };
            reader.readAsDataURL(file);
        }
    });

    // Remove image handler
    $(document).on('click', '#removeImageBtn', function(e) {
        e.preventDefault();
        $('#leaveImageInput').val('');
        $('#imageFileNameDisplay').val('');
        $('#remove_image').val('1');
        $('#imagePreviewContainer').addClass('d-none');
        $('#imagePreview').attr('src', '');
    });

    // Custom Latitude and Longitude validation methods
    $.validator.addMethod("validLatitude", function(value, element) {
        if (this.optional(element) || value.trim() === '') return true;
        let regex = /^-?([0-8]?[0-9](\.[0-9]+)?|90(\.0+)?)$/;
        if (!regex.test(value.trim())) return false;
        let num = parseFloat(value);
        return !isNaN(num) && num >= -90 && num <= 90;
    }, "Please enter a valid Latitude between -90 and 90");

    $.validator.addMethod("validLongitude", function(value, element) {
        if (this.optional(element) || value.trim() === '') return true;
        let regex = /^-?(1[0-7][0-9](\.[0-9]+)?|[0-9]?[0-9](\.[0-9]+)?|180(\.0+)?)$/;
        if (!regex.test(value.trim())) return false;
        let num = parseFloat(value);
        return !isNaN(num) && num >= -180 && num <= 180;
    }, "Please enter a valid Longitude between -180 and 180");

    // Form validation and AJAX submission
    $('#leaveRequestForm').validate({
        rules: {
            leave_type_id: { required: true },
            sales_person_id: { required: true },
            leave_details: { required: true },
            latitude: { validLatitude: true },
            longitude: { validLongitude: true },
            from_date: { required: true },
            to_date: { required: true }
        },
        messages: {
            leave_type_id: { required: 'Please select Leave Type' },
            sales_person_id: { required: 'Please select Sales Person' },
            leave_details: { required: 'Please enter Leave Details' },
            latitude: { validLatitude: 'Please enter a valid Latitude (-90 to 90)' },
            longitude: { validLongitude: 'Please enter a valid Longitude (-180 to 180)' },
            from_date: { required: 'Please select From Date' },
            to_date: { required: 'Please select To Date' }
        },
        errorElement: 'span',
        errorClass: 'validation-error text-danger',
        errorPlacement: function(error, element) {
            error.addClass('d-block mt-1 fs-12');
            if (element.hasClass('form-select') && element[0].tomselect) {
                error.insertAfter($(element[0].tomselect.wrapper));
            } else if (element.closest('.input-group').length) {
                error.insertAfter(element.closest('.input-group'));
            } else {
                error.insertAfter(element);
            }
        },
        submitHandler: function(form) {
            let formData = new FormData(form);
            let btn = $('#submitBtn');
            let loader = $('#submitLoader');
            let text = $('#submitText');
            let origText = text.text();

            $.ajax({
                url: form.action,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                beforeSend: function() {
                    btn.prop('disabled', true);
                    loader.removeClass('d-none');
                    text.text('Saving...');
                },
                success: function(res) {
                    if (res && res.status === true) {
                        showToast(res.message, 'success');
                        setTimeout(function() {
                            window.location.href = SITE_URL + 'leave-request';
                        }, 800);
                    } else {
                        showToast((res && res.message) ? res.message : 'Error occurred', 'error');
                        btn.prop('disabled', false);
                        loader.addClass('d-none');
                        text.text(origText);
                    }
                },
                error: function(xhr) {
                    console.error(xhr.responseText);
                    showToast('Something went wrong. Please try again.', 'error');
                    btn.prop('disabled', false);
                    loader.addClass('d-none');
                    text.text(origText);
                }
            });
            return false;
        }
    });
});
</script>
</body>
</html>
