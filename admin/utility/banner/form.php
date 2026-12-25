<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

$pageNm = 'Banner';
$tbl = 'banner';
$moduleKey = 'banner';

$id = isset($_GET['id']) ? decrypt_id($_GET['id']) : 0;
$isEdit = $id > 0;

$banner = [
    'id'    => 0,
    'image' => '',
    'class' => '',
    'area'  => ''
];

if ($isEdit) {
    checkPermissionOrDeny($moduleKey, 'updates');
    $bannerData = db_row("SELECT * FROM $tbl WHERE id = $id LIMIT 1");
    if (!$bannerData) {
        die($pageNm . ' not found.');
    }
    $banner = array_merge($banner, $bannerData);
} else {
    checkPermissionOrDeny($moduleKey, 'adds');
}

include BASE_PATH . '/include/header.php';

$breadcrumbType = 'form';
$parentUrl = SITE_URL . 'banner';
include BASE_PATH . '/component/breadcrumb.php';

// Dropdown data: Active States
$states = db_rows("SELECT id, name FROM state WHERE status = 1 ORDER BY name ASC");

// Parse selected states (stored in 'class' column as comma-separated IDs)
$selectedStates = [];
if (!empty($banner['class'])) {
    $selectedStates = array_map('trim', explode(',', (string)$banner['class']));
}

// Parse selected cities (stored in 'area' column as comma-separated IDs)
$selectedCities = [];
if (!empty($banner['area'])) {
    $selectedCities = array_map('trim', explode(',', (string)$banner['area']));
}

// Pre-load cities for edit mode (cities belonging to selected states)
$editCities = [];
if (!empty($selectedStates)) {
    $stateIdsEsc = implode(',', array_filter(array_map('intval', $selectedStates)));
    if (!empty($stateIdsEsc)) {
        $editCities = db_rows("SELECT id, name, state_id FROM city WHERE state_id IN ($stateIdsEsc) AND status = 1 ORDER BY name ASC");
    }
}
?>

<div class="row g-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><?= $isEdit ? 'Edit ' . $pageNm : 'Add ' . $pageNm ?></h6>
            </div>
            <div class="card-body">
                <form id="bannerForm" method="POST" action="<?= SITE_URL ?>admin/utility/banner/store.php" enctype="multipart/form-data" autocomplete="off">
                    <input type="hidden" name="id" id="banner_id" value="<?= (int)$banner['id'] ?>">
                    <input type="hidden" name="remove_image" id="remove_image" value="0">

                    <div class="row g-3">
                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Class <span class="text-danger">*</span></label>
                                <select name="class[]" id="select-class" class="form-select" multiple placeholder="Select states...">
                                    <?php foreach ($states as $st): ?>
                                        <option value="<?= $st['id'] ?>" <?= in_array((string)$st['id'], $selectedStates, true) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($st['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Area <span class="text-danger">*</span></label>
                                <select name="area[]" id="select-area" class="form-select" multiple placeholder="Select cities...">
                                    <?php foreach ($editCities as $ct): ?>
                                        <option value="<?= $ct['id'] ?>" data-state-id="<?= $ct['state_id'] ?>" <?= in_array((string)$ct['id'], $selectedCities, true) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($ct['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Select Image <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="text" class="form-control bg-light" id="imageFileNameDisplay"
                                           value="<?= !empty($banner['image']) ? htmlspecialchars($banner['image']) : '' ?>"
                                           placeholder="No File Selected" readonly>
                                    <input type="file" name="image" id="bannerImageInput" class="d-none" accept="image/png, image/jpeg, image/jpg, image/webp">
                                    <button class="btn btn-select-file" type="button" id="selectFileBtn">
                                        SELECT FILE
                                    </button>
                                </div>
                                <?php 
                                    $hasExistingFile = !empty($banner['image']) && file_exists(BASE_PATH . '/uploads/banner/' . $banner['image']);
                                    $existingFileUrl = $hasExistingFile ? SITE_URL . 'uploads/banner/' . $banner['image'] : '';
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

                        <!-- Submit / Cancel Buttons -->
                        <div class="col-12 d-flex justify-content-end align-items-center gap-2 pt-3 border-top mt-3">
                            <a href="<?= SITE_URL ?>banner" class="btn btn-light px-4">Cancel</a>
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

    // Get TomSelect instances (initialized via forms-advanced.js with remove_button and dropdown_input)
    let classTom = ($('#select-class')[0] && $('#select-class')[0].tomselect) ? $('#select-class')[0].tomselect : null;
    let areaTom  = ($('#select-area')[0] && $('#select-area')[0].tomselect) ? $('#select-area')[0].tomselect : null;

    // Fallback if not initialized yet
    if (!classTom && $('#select-class').length && typeof TomSelect !== 'undefined') {
        classTom = new TomSelect('#select-class', {
            plugins: ['remove_button', 'dropdown_input'],
            create: false,
            maxItems: null,
            persist: false,
            hideSelected: false,
            closeAfterSelect: false
        });
    }
    if (!areaTom && $('#select-area').length && typeof TomSelect !== 'undefined') {
        areaTom = new TomSelect('#select-area', {
            plugins: ['remove_button', 'dropdown_input'],
            create: false,
            maxItems: null,
            persist: false,
            hideSelected: false,
            closeAfterSelect: false
        });
    }

    if (classTom) {
        classTom.on('change', function() {
            $('#select-class').valid();
        });
        classTom.on('item_remove', function() {
            $('#select-class').valid();
        });
    }
    if (areaTom) {
        areaTom.on('change', function() {
            $('#select-area').valid();
        });
        areaTom.on('item_remove', function() {
            $('#select-area').valid();
        });
    }

    // Function to load cities dynamically based on selected states in Class
    function loadCitiesForSelectedStates(maintainSelection = true) {
        if (!classTom || !areaTom) return;

        let selectedStateIds = classTom.getValue(); // Array of selected state IDs
        if (!Array.isArray(selectedStateIds)) {
            selectedStateIds = selectedStateIds ? [selectedStateIds] : [];
        }
        selectedStateIds = selectedStateIds.filter(function(v) { return v !== ''; });

        let currentSelectedCities = areaTom.getValue();
        if (!Array.isArray(currentSelectedCities)) {
            currentSelectedCities = currentSelectedCities ? [currentSelectedCities] : [];
        }

        if (selectedStateIds.length === 0) {
            areaTom.clear();
            areaTom.clearOptions();
            $('#select-area').valid();
            return;
        }

        $.ajax({
            url: SITE_URL + 'component/common.php',
            type: 'GET',
            data: {
                action: 'state_base_city',
                state_id: selectedStateIds.join(',')
            },
            dataType: 'json',
            success: function(res) {
                let newCities = (res && res.status && Array.isArray(res.data)) ? res.data : [];
                
                // Clear existing options
                areaTom.clearOptions();

                // Re-add options for selected states
                newCities.forEach(function(city) {
                    areaTom.addOption({
                        value: String(city.id),
                        text: city.name,
                        state_id: city.state_id
                    });
                });

                // Preserve selections that belong to the new city set
                if (maintainSelection && currentSelectedCities.length > 0) {
                    let validNewCityIds = newCities.map(function(c) { return String(c.id); });
                    let filtered = currentSelectedCities.filter(function(cid) {
                        return validNewCityIds.includes(String(cid));
                    });
                    areaTom.setValue(filtered, true);
                } else {
                    areaTom.clear(true);
                }

                areaTom.refreshOptions(false);
                $('#select-area').valid();
            },
            error: function(xhr) {
                console.error('Error loading cities:', xhr.responseText);
            }
        });
    }

    // When Class (states) selection changes, update Area (cities)
    if (classTom) {
        classTom.on('change', function() {
            loadCitiesForSelectedStates(true);
        });
    }

    // Image upload trigger
    $(document).on('click', '#selectFileBtn', function(e) {
        e.preventDefault();
        $('#bannerImageInput').click();
    });

    $('#bannerImageInput').on('change', function(e) {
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
            if (file.size > 5 * 1024 * 1024) {
                showToast('Image file size cannot exceed 5MB', 'error');
                $(this).val('');
                return;
            }

            $('#imageFileNameDisplay').val(file.name);
            $('#remove_image').val('0');
            $('#bannerImageInput').valid();

            let reader = new FileReader();
            reader.onload = function(evt) {
                $('#imagePreview').attr('src', evt.target.result);
                $('#imagePreviewContainer').removeClass('d-none');
            };
            reader.readAsDataURL(file);
        }
    });

    // Remove Image
    $(document).on('click', '#removeImageBtn', function() {
        $('#bannerImageInput').val('');
        $('#imageFileNameDisplay').val('No File Selected');
        $('#remove_image').val('1');
        $('#imagePreview').attr('src', '');
        $('#imagePreviewContainer').addClass('d-none');
        $('#bannerImageInput').valid();
    });

    // Form Validation and Ajax Submission
    $('#bannerForm').validate({
        rules: {
            'class[]': { required: true },
            'area[]':  { required: true },
            image: {
                required: function() {
                    let displayVal = $('#imageFileNameDisplay').val().trim();
                    let removeVal = $('#remove_image').val();
                    let fileSelected = $('#bannerImageInput')[0].files.length > 0;
                    if (fileSelected) return false;
                    if (displayVal !== '' && displayVal !== 'No File Selected' && removeVal !== '1') {
                        return false;
                    }
                    return true;
                }
            }
        },
        messages: {
            'class[]': { required: 'Please select class (state)' },
            'area[]':  { required: 'Please select area (city)' },
            image:     { required: 'Please select image' }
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
        unhighlight: function(element) {
            $(element).removeClass('is-invalid');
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
                            window.location.href = SITE_URL + 'banner';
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
