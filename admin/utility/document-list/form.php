<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

$pageNm = 'Document List';
$tbl = 'document_list';
$moduleKey = 'document-list';

// Ensure columns support multiple comma-separated IDs
static $schemaChecked = false;
if (!$schemaChecked) {
    @db_query("ALTER TABLE `document_list` MODIFY `customer_type_id` VARCHAR(255) NOT NULL DEFAULT '', MODIFY `sales_type_id` VARCHAR(255) NOT NULL DEFAULT ''");
    $schemaChecked = true;
}

$id = isset($_GET['id']) ? decrypt_id($_GET['id']) : 0;
$isEdit = $id > 0;

$document = [
    'id'               => 0,
    'state_id'         => '',
    'document_type_id' => '',
    'customer_type_id' => '',
    'sales_type_id'    => '',
    'document_name'    => '',
    'image'            => ''
];

if ($isEdit) {
    checkPermissionOrDeny($moduleKey, 'updates');
    $docData = db_row("SELECT * FROM $tbl WHERE id = $id LIMIT 1");
    if (!$docData) {
        die($pageNm . ' not found.');
    }
    $document = array_merge($document, $docData);
} else {
    checkPermissionOrDeny($moduleKey, 'adds');
}

include BASE_PATH . '/include/header.php';

$breadcrumbType = 'form';
$parentUrl = SITE_URL . 'document-list';
include BASE_PATH . '/component/breadcrumb.php';

// Dropdown data
// 1. All states
$states = db_rows("SELECT id, name FROM state WHERE status = 1 ORDER BY name ASC");

// 2. Document types from master module
$documentTypes = db_rows("SELECT id, name FROM document_type WHERE status = 1 ORDER BY name ASC");

// 3. Customer types
$customerTypes = db_rows("SELECT id, name FROM customer_type WHERE status = 1 ORDER BY name ASC");

// 4. Sales types from designation table
$salesTypes = db_rows("SELECT id, name FROM designation WHERE status = 1 ORDER BY order_by ASC, name ASC");
?>

<div class="row g-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><?= $isEdit ? 'Edit ' . $pageNm : 'Add ' . $pageNm ?></h6>
            </div>
            <div class="card-body">
                <form id="documentListForm" method="POST" action="<?= SITE_URL ?>admin/utility/document-list/store.php" enctype="multipart/form-data" autocomplete="off">
                    <input type="hidden" name="id" id="doc_id" value="<?= (int)$document['id'] ?>">
                    <input type="hidden" name="remove_image" id="remove_image" value="0">

                    <div class="row g-3">
                        
                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">State <span class="text-danger">*</span></label>
                                <select name="state_id" id="select-state" class="form-select">
                                    <option value="">Select State</option>
                                    <?php foreach ($states as $st): ?>
                                        <option value="<?= $st['id'] ?>" <?= ((int)$st['id'] === (int)$document['state_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($st['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Document Type <span class="text-danger">*</span></label>
                                <select name="document_type_id" id="select-document-type" class="form-select">
                                    <option value="">Select Document Type</option>
                                    <?php foreach ($documentTypes as $dt): ?>
                                        <option value="<?= $dt['id'] ?>" <?= ((int)$dt['id'] === (int)$document['document_type_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($dt['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Customer Type <span class="text-danger">*</span></label>
                                <?php 
                                    $selectedCustTypes = [];
                                    if (!empty($document['customer_type_id'])) {
                                        $selectedCustTypes = array_map('trim', explode(',', (string)$document['customer_type_id']));
                                    }
                                ?>
                                <select id="select-customer-type" name="customer_type_id[]" class="form-select" multiple placeholder="Select customer types...">
                                    <?php foreach ($customerTypes as $ct): ?>
                                        <option value="<?= $ct['id'] ?>" <?= in_array((string)$ct['id'], $selectedCustTypes, true) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($ct['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Sales Type <span class="text-danger">*</span></label>
                                <?php 
                                    $selectedSalesTypes = [];
                                    if (!empty($document['sales_type_id'])) {
                                        $selectedSalesTypes = array_map('trim', explode(',', (string)$document['sales_type_id']));
                                    }
                                ?>
                                <select name="sales_type_id[]" id="select-sales-type" class="form-select" multiple placeholder="Select sales types...">
                                    <?php foreach ($salesTypes as $des): ?>
                                        <option value="<?= $des['id'] ?>" <?= in_array((string)$des['id'], $selectedSalesTypes, true) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($des['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Document Name <span class="text-danger">*</span></label>
                                <input type="text" name="document_name" id="document_name" class="form-control" 
                                       value="<?= htmlspecialchars($document['document_name']) ?>" placeholder="Enter Document Name">
                            </div>
                        </div>

                        <div class="col-lg-3 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Select Image <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="text" class="form-control bg-light" id="imageFileNameDisplay" 
                                           value="<?= !empty($document['image']) ? htmlspecialchars($document['image']) : '' ?>" 
                                           placeholder="No File Selected" readonly>
                                    <input type="file" name="image" id="documentImageInput" class="d-none" accept="image/png, image/jpeg, image/jpg, image/webp, application/pdf">
                                    <button class="btn btn-select-file" type="button" id="selectFileBtn">
                                        SELECT FILE
                                    </button>
                                </div>
                                <?php 
                                    $hasExistingFile = !empty($document['image']) && file_exists(BASE_PATH . '/uploads/document_list/' . $document['image']);
                                    $existingFileUrl = $hasExistingFile ? SITE_URL . 'uploads/document_list/' . $document['image'] : '';
                                    $isPdf = $hasExistingFile && (pathinfo($document['image'], PATHINFO_EXTENSION) === 'pdf');
                                ?>
                                <div id="imagePreviewContainer" class="mt-2 <?= $hasExistingFile ? '' : 'd-none' ?>">
                                    <div class="d-inline-flex align-items-center gap-2 border rounded p-2 bg-light">
                                        <?php if ($isPdf): ?>
                                            <div id="pdfIconPreview" class="d-flex align-items-center gap-2 text-danger fw-semibold">
                                                <i data-lucide="file-text" style="width: 28px; height: 28px;"></i>
                                                <a href="<?= $existingFileUrl ?>" target="_blank" id="pdfLink" class="text-decoration-underline text-danger fs-13">View PDF</a>
                                            </div>
                                        <?php else: ?>
                                            <img id="imagePreview" src="<?= $existingFileUrl ?>" alt="Preview" class="rounded border" style="width: 60px; height: 60px; object-fit: cover;">
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger p-1" id="removeImageBtn" title="Remove file">
                                            <i data-lucide="x" style="width: 16px; height: 16px;"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Submit / Cancel Buttons -->
                        <div class="col-12 d-flex justify-content-end align-items-center gap-2 pt-3 border-top mt-3">
                            <a href="<?= SITE_URL ?>document-list" class="btn btn-light px-4">Cancel</a>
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

    // Initialize TomSelect on selects
    function setupTomSelect(selector, isMultiple = false) {
        let el = $(selector)[0];
        if (typeof TomSelect !== 'undefined' && el && !el.tomselect) {
            let config = {
                create: false
            };
            if (isMultiple) {
                config.plugins = ['remove_button', 'no_active_items'];
                config.sortField = { field: "text", direction: "asc" };
                config.hideSelected = false;
                config.closeAfterSelect = false;
            } else {
                config.plugins = ['dropdown_input'];
                config.allowEmptyOption = true;
                config.sortField = [{ field: '$order' }, { field: '$score' }];
            }
            let ts = new TomSelect(el, config);

            if (isMultiple) {
                // Hook onOptionSelect to toggle: if option is already selected, unselect it
                ts.hook('instead', 'onOptionSelect', function(evt, option) {
                    let val = option ? option.dataset.value : null;
                    if (val !== null && typeof val !== 'undefined') {
                        if (this.items.includes(val)) {
                            this.removeItem(val);
                            this.refreshOptions(false);
                            this.inputState();
                            $(el).valid();
                            return;
                        }
                    }
                    // If not selected, add item
                    this.addItem(val);
                    this.refreshOptions(false);
                    this.inputState();
                    $(el).valid();
                });
            }

            ts.on('change', function() {
                $(el).valid();
            });
            ts.on('item_remove', function() {
                $(el).valid();
            });
            return ts;
        }
        return null;
    }

    setupTomSelect('#select-state');
    setupTomSelect('#select-document-type');
    setupTomSelect('#select-customer-type', true);
    setupTomSelect('#select-sales-type', true);

    // Trigger file browser (both button click and label click supported)
    $(document).on('click', '#selectFileBtn', function(e) {
        e.preventDefault();
        $('#documentImageInput').click();
    });

    $('#documentImageInput').on('change', function(e) {
        let file = e.target.files[0];
        if (file) {
            let validExts = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'application/pdf'];
            let fileExt = file.name.split('.').pop().toLowerCase();
            let isAllowed = validExts.includes(file.type) || ['jpg', 'jpeg', 'png', 'webp', 'pdf'].includes(fileExt);

            if (!isAllowed) {
                showToast('Please select a valid image (JPEG, PNG, WEBP) or PDF file', 'error');
                $(this).val('');
                return;
            }
            if (file.size > 10 * 1024 * 1024) {
                showToast('File size cannot exceed 10MB', 'error');
                $(this).val('');
                return;
            }

            $('#imageFileNameDisplay').val(file.name);
            $('#remove_image').val('0');
            $('#documentImageInput').valid();

            let isPdf = file.type === 'application/pdf' || fileExt === 'pdf';
            if (isPdf) {
                $('#imagePreviewContainer').html(`
                    <div class="d-inline-flex align-items-center gap-2 border rounded p-2 bg-light">
                        <div class="d-flex align-items-center gap-2 text-danger fw-semibold">
                            <i data-lucide="file-text" style="width: 28px; height: 28px;"></i>
                            <span class="fs-13">${file.name}</span>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-danger p-1" id="removeImageBtn" title="Remove file">
                            <i data-lucide="x" style="width: 16px; height: 16px;"></i>
                        </button>
                    </div>
                `).removeClass('d-none');
            } else {
                let reader = new FileReader();
                reader.onload = function(evt) {
                    $('#imagePreviewContainer').html(`
                        <div class="d-inline-flex align-items-center gap-2 border rounded p-2 bg-light">
                            <img src="${evt.target.result}" alt="Preview" class="rounded border" style="width: 60px; height: 60px; object-fit: cover;">
                            <button type="button" class="btn btn-sm btn-outline-danger p-1" id="removeImageBtn" title="Remove file">
                                <i data-lucide="x" style="width: 16px; height: 16px;"></i>
                            </button>
                        </div>
                    `).removeClass('d-none');
                };
                reader.readAsDataURL(file);
            }
            if (window.lucide) lucide.createIcons();
        }
    });

    $(document).on('click', '#removeImageBtn', function() {
        $('#documentImageInput').val('');
        $('#imageFileNameDisplay').val('');
        $('#remove_image').val('1');
        $('#imagePreviewContainer').addClass('d-none').empty();
        $('#documentImageInput').valid();
    });

    // jQuery Validation
    $('#documentListForm').validate({
        ignore: ':hidden:not(#select-state, #select-document-type, #select-customer-type, #select-sales-type, #documentImageInput)',
        rules: {
            state_id: { required: true },
            document_type_id: { required: true },
            'customer_type_id[]': { required: true },
            'sales_type_id[]': { required: true },
            document_name: { required: true, minlength: 2, maxlength: 255 },
            image: {
                required: function() {
                    let displayVal = $('#imageFileNameDisplay').val().trim();
                    let removeVal = $('#remove_image').val();
                    let fileSelected = $('#documentImageInput')[0].files.length > 0;
                    if (fileSelected) return false;
                    if (displayVal !== '' && displayVal !== 'No File Selected' && removeVal !== '1') {
                        return false;
                    }
                    return true;
                }
            }
        },
        messages: {
            state_id: { required: 'Please select state' },
            document_type_id: { required: 'Please select document type' },
            'customer_type_id[]': { required: 'Please select customer type' },
            'sales_type_id[]': { required: 'Please select sales type' },
            document_name: { required: 'Please enter document name' },
            image: { required: 'Please select image' }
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
        highlight: function(element) {
            // Keep clean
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
                            window.location.href = SITE_URL + 'document-list';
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
