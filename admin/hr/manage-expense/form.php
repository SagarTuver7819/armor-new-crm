<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

$pageNm = 'Manage Expense';
$tbl = 'manage_expense';
$moduleKey = 'manage-expense';

$id = isset($_GET['id']) ? decrypt_id($_GET['id']) : 0;
$isEdit = $id > 0;

$expense = [
    'id'                      => 0,
    'sales_person_id'         => '',
    'expense_type'            => 'Regular',
    'advance_type'            => '',
    'expense_category_id'     => '',
    'expense_sub_category_id' => '',
    'amount'                  => '',
    'image'                   => '',
    'remark'                  => ''
];

if ($isEdit) {
    checkPermissionOrDeny($moduleKey, 'updates');
    $expenseData = db_row("SELECT * FROM $tbl WHERE id = $id LIMIT 1");
    if (!$expenseData) {
        die($pageNm . ' not found.');
    }
    $expense = array_merge($expense, $expenseData);
} else {
    checkPermissionOrDeny($moduleKey, 'adds');
}

include BASE_PATH . '/include/header.php';

$breadcrumbType = 'form';
$parentUrl = SITE_URL . 'manage-expense';
include BASE_PATH . '/component/breadcrumb.php';

// Dropdown data: Active Staff Users (Sales Person)
$staffUsers = db_rows("SELECT id, name FROM users WHERE status = 1 AND (user_type = 1 OR user_type = '1' OR user_type = 'Staff') ORDER BY name ASC");

// Dropdown data: Advance Expense Types
$advanceExpenseTypes = getAdvanceExpenseTypes();

// Dropdown data: Active Expense Categories
$expenseCategories = db_rows("SELECT id, name FROM expense_category WHERE status = 1 ORDER BY name ASC");

// Pre-load Sub Categories if editing
$preloadedSubCategories = [];
if (!empty($expense['expense_category_id'])) {
    $catId = (int)$expense['expense_category_id'];
    $salesPersonId = (int)($expense['sales_person_id'] ?? 0);
    $subSql = "SELECT id, name, type, min_amount, max_amount, per_km_rate, fix_amount, is_image_required, sales_executive_id 
               FROM expense_sub_category 
               WHERE expense_category_id = $catId AND status = 1 
               ORDER BY name ASC";
    $allSubs = db_rows($subSql) ?: [];
    foreach ($allSubs as $s) {
        if ($salesPersonId > 0 && !empty($s['sales_executive_id'])) {
            $execIds = array_map('trim', explode(',', (string)$s['sales_executive_id']));
            if (in_array((string)$salesPersonId, $execIds, true)) {
                $preloadedSubCategories[] = $s;
            }
        }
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
                <form id="manageExpenseForm" method="POST" action="<?= SITE_URL ?>admin/hr/manage-expense/store.php" enctype="multipart/form-data" autocomplete="off">
                    <input type="hidden" name="id" id="expense_id" value="<?= (int)$expense['id'] ?>">
                    <input type="hidden" name="remove_image" id="remove_image" value="0">

                    <div class="row g-3">
                        <!-- 1. Sales Person -->
                        <div class="col-lg-4 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Sales Person <span class="text-danger">*</span></label>
                                <select name="sales_person_id" id="select-sales-person" class="form-select" required>
                                    <option value="">Select Sales Person</option>
                                    <?php foreach ($staffUsers as $su): ?>
                                        <option value="<?= $su['id'] ?>" <?= ((string)$su['id'] === (string)$expense['sales_person_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($su['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- 2. Expense Type -->
                        <div class="col-lg-4 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Expense Type <span class="text-danger">*</span></label>
                                <select name="expense_type" id="select-expense-type" class="form-select" required>
                                    <option value="Regular" <?= ($expense['expense_type'] === 'Regular') ? 'selected' : '' ?>>Regular</option>
                                    <option value="Advance" <?= ($expense['expense_type'] === 'Advance') ? 'selected' : '' ?>>Advance</option>
                                </select>
                            </div>
                        </div>

                        <!-- 3. Advance Type (Visible when Expense Type is Advance) -->
                        <div class="col-lg-4 col-md-6 col-sm-12 <?= ($expense['expense_type'] === 'Advance') ? '' : 'd-none' ?>" id="advanceTypeCol">
                            <div class="mb-1">
                                <label class="form-label">Advance Type <span class="text-danger">*</span></label>
                                <select name="advance_type" id="select-advance-type" class="form-select">
                                    <option value="">Select Advance Type</option>
                                    <?php foreach ($advanceExpenseTypes as $advKey => $advLabel): ?>
                                        <option value="<?= $advKey ?>" <?= ((string)$expense['advance_type'] === (string)$advKey || (string)$expense['advance_type'] === $advLabel) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($advLabel) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- 4. Expense Category -->
                        <div class="col-lg-4 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Expence Category <span class="text-danger">*</span></label>
                                <select name="expense_category_id" id="select-expense-category" class="form-select" required>
                                    <option value="">Select Expence Category</option>
                                    <?php foreach ($expenseCategories as $ec): ?>
                                        <option value="<?= $ec['id'] ?>" <?= ((string)$ec['id'] === (string)$expense['expense_category_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($ec['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- 5. Expense Sub Category (Populated via AJAX from Expense Category) -->
                        <div class="col-lg-4 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Expence Sub Category <span class="text-danger">*</span></label>
                                <select name="expense_sub_category_id" id="select-expense-sub-category" class="form-select" required>
                                    <option value="">Select Expence Sub Category</option>
                                    <?php foreach ($preloadedSubCategories as $psc): ?>
                                        <option value="<?= $psc['id'] ?>" 
                                                data-type="<?= $psc['type'] ?>"
                                                data-min="<?= $psc['min_amount'] ?>"
                                                data-max="<?= $psc['max_amount'] ?>"
                                                data-per-km="<?= $psc['per_km_rate'] ?>"
                                                data-fix="<?= $psc['fix_amount'] ?>"
                                                data-is-img-req="<?= $psc['is_image_required'] ?>"
                                                <?= ((string)$psc['id'] === (string)$expense['expense_sub_category_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($psc['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted d-block mt-1" id="subCategoryHint"></small>
                            </div>
                        </div>

                        <!-- 6. Amount -->
                        <div class="col-lg-4 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Amount <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" name="amount" id="amount" class="form-control" 
                                       placeholder="Enter Amount" value="<?= htmlspecialchars($expense['amount'] !== '' ? $expense['amount'] : '') ?>" required>
                            </div>
                        </div>

                        <!-- 7. Select Image (Custom File Upload matching design) -->
                        <div class="col-lg-4 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Select Image <span class="text-danger d-none" id="imageRequiredAsterisk">*</span></label>
                                <div class="input-group">
                                    <input type="text" class="form-control bg-light" id="imageFileNameDisplay"
                                           value="<?= !empty($expense['image']) ? htmlspecialchars($expense['image']) : '' ?>"
                                           placeholder="No File Selected" readonly>
                                    <input type="file" name="image" id="expenseImageInput" class="d-none" accept="image/png, image/jpeg, image/jpg, image/webp">
                                    <button class="btn btn-select-file" type="button" id="selectFileBtn">
                                        SELECT FILE
                                    </button>
                                </div>
                                <?php 
                                    $hasExistingFile = !empty($expense['image']) && file_exists(BASE_PATH . '/uploads/expense/' . $expense['image']);
                                    $existingFileUrl = $hasExistingFile ? SITE_URL . 'uploads/expense/' . $expense['image'] : '';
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

                        <!-- 8. Remark (Textarea) -->
                        <div class="col-lg-8 col-md-6 col-sm-12">
                            <div class="mb-1">
                                <label class="form-label">Remark</label>
                                <textarea name="remark" id="remark" class="form-control" rows="2" 
                                          placeholder="Enter Remark" style="resize: vertical; min-height: 42px;"><?= htmlspecialchars($expense['remark'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <!-- Form Actions: SUBMIT & BACK buttons (matching design screenshot) -->
                        <div class="col-12 d-flex justify-content-end align-items-center gap-2 pt-3 border-top mt-2">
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

    // Helper: Initialize TomSelect instance
    function setupTomSelect(selector, placeholder = '') {
        let el = $(selector)[0];
        if (typeof TomSelect !== 'undefined' && el && !el.tomselect) {
            return new TomSelect(el, {
                create: false,
                allowEmptyOption: true,
                placeholder: placeholder || undefined,
                sortField: [{ field: '$order' }, { field: 'text', direction: 'asc' }]
            });
        }
        return el ? el.tomselect : null;
    }

    let tsPerson = setupTomSelect('#select-sales-person', 'Select Sales Person');
    let tsExpenseType = setupTomSelect('#select-expense-type', 'Select Expense Type');
    let tsAdvanceType = setupTomSelect('#select-advance-type', 'Select Advance Type');
    let tsCategory = setupTomSelect('#select-expense-category', 'Select Expence Category');
    let tsSubCategory = setupTomSelect('#select-expense-sub-category', 'Select Expence Sub Category');

    // 1. Handle Expense Type Toggle (Regular vs Advance)
    function handleExpenseTypeChange(typeVal) {
        let col = $('#advanceTypeCol');
        let sel = $('#select-advance-type');

        if (typeVal === 'Advance') {
            col.removeClass('d-none');
            sel.prop('disabled', false).prop('required', true);
        } else {
            col.addClass('d-none');
            sel.prop('disabled', true).prop('required', false);
            if (tsAdvanceType) {
                tsAdvanceType.setValue('');
            }
        }
    }

    $('#select-expense-type').on('change', function() {
        handleExpenseTypeChange($(this).val());
    });

    // Run on load
    handleExpenseTypeChange($('#select-expense-type').val());

    // 2. Cascade: When Expence Category changes, load Expence Sub Categories
    function loadSubCategories(categoryId, maintainSelectedId = null) {
        if (!tsSubCategory) return;

        tsSubCategory.clear();
        tsSubCategory.clearOptions();
        $('#subCategoryHint').text('');
        $('#imageRequiredAsterisk').addClass('d-none');

        if (!categoryId) {
            return;
        }

        let salesPersonId = $('#select-sales-person').val() || 0;

        $.ajax({
            url: SITE_URL + 'component/common.php',
            type: 'GET',
            data: {
                action: 'category_base_expense_sub_category',
                expense_category_id: categoryId,
                sales_person_id: salesPersonId
            },
            dataType: 'json',
            success: function(res) {
                if (res && res.status && Array.isArray(res.data)) {
                    res.data.forEach(function(item) {
                        tsSubCategory.addOption({
                            value: String(item.id),
                            text: item.name,
                            type: item.type,
                            min_amount: item.min_amount,
                            max_amount: item.max_amount,
                            per_km_rate: item.per_km_rate,
                            fix_amount: item.fix_amount,
                            is_image_required: item.is_image_required
                        });
                    });

                    if (maintainSelectedId) {
                        tsSubCategory.setValue(String(maintainSelectedId));
                        updateSubCategoryMeta(maintainSelectedId);
                    }
                }
            }
        });
    }

    $('#select-expense-category').on('change', function() {
        let catId = $(this).val();
        $('#amount').val('');
        loadSubCategories(catId);
    });

    // When sales person changes, optionally re-filter sub categories
    $('#select-sales-person').on('change', function() {
        let catId = $('#select-expense-category').val();
        let curSub = tsSubCategory ? tsSubCategory.getValue() : null;
        if (catId) {
            loadSubCategories(catId, curSub);
        }
    });

    // 3. Sub Category Meta info (Min/Max limit hint, auto fill fix amount, image required)
    function updateSubCategoryMeta(subCatId) {
        if (!tsSubCategory || !subCatId) return;

        let opt = tsSubCategory.options[String(subCatId)];
        if (!opt) return;

        let typeStr = String(opt.type || '').toLowerCase();
        let hint = '';

        // Auto-fill or suggest amount
        if (typeStr === '3' || typeStr === 'food') {
            if (opt.fix_amount && parseFloat(opt.fix_amount) > 0) {
                $('#amount').val(parseFloat(opt.fix_amount));
                hint = 'Fixed Food Amount: ₹ ' + parseFloat(opt.fix_amount).toFixed(2);
            }
        } else if (typeStr === '1' || typeStr === 'general') {
            let min = opt.min_amount ? parseFloat(opt.min_amount) : null;
            let max = opt.max_amount ? parseFloat(opt.max_amount) : null;
            if (min !== null && max !== null) {
                hint = 'Allowed Range: ₹ ' + min.toFixed(2) + ' to ₹ ' + max.toFixed(2);
            }
        } else if (typeStr === '2' || typeStr === 'kilometer') {
            if (opt.per_km_rate) {
                hint = 'Per KM Rate: ₹ ' + parseFloat(opt.per_km_rate).toFixed(2);
            }
        }

        $('#subCategoryHint').text(hint);

        // Image required indicator
        if (opt.is_image_required == 1 || opt.is_image_required === '1') {
            $('#imageRequiredAsterisk').removeClass('d-none');
        } else {
            $('#imageRequiredAsterisk').addClass('d-none');
        }
    }

    $('#select-expense-sub-category').on('change', function() {
        updateSubCategoryMeta($(this).val());
    });

    // Run on initial page load if editing
    <?php if (!empty($expense['expense_sub_category_id'])): ?>
        updateSubCategoryMeta('<?= (int)$expense['expense_sub_category_id'] ?>');
    <?php endif; ?>

    // 4. File selection trigger
    $(document).on('click', '#selectFileBtn', function(e) {
        e.preventDefault();
        $('#expenseImageInput').click();
    });

    $('#expenseImageInput').on('change', function(e) {
        let file = e.target.files[0];
        if (file) {
            let validExts = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
            let fileExt = file.name.split('.').pop().toLowerCase();
            let isAllowed = validExts.includes(file.type) || ['jpg', 'jpeg', 'png', 'webp'].includes(fileExt);

            if (!isAllowed) {
                showToast('Please select a valid image (JPEG, JPG, PNG, WEBP). PDF or other files are not allowed.', 'error');
                $(this).val('');
                return;
            }

            $('#imageFileNameDisplay').val(file.name);
            $('#remove_image').val('0');

            let reader = new FileReader();
            reader.onload = function(evt) {
                $('#imagePreviewContainer').removeClass('d-none');
                $('#imagePreviewContainer').html(`
                    <div class="d-inline-flex align-items-center gap-2 border rounded p-2 bg-light">
                        <img id="imagePreview" src="${evt.target.result}" alt="Preview" class="rounded border" style="width: 60px; height: 60px; object-fit: cover;">
                        <button type="button" class="btn btn-sm btn-outline-danger p-1" id="removeImageBtn" title="Remove file">
                            <i data-lucide="x" style="width: 16px; height: 16px;"></i>
                        </button>
                    </div>
                `);
                if (window.lucide) lucide.createIcons();
            };
            reader.readAsDataURL(file);
        }
    });

    // Remove image handler
    $(document).on('click', '#removeImageBtn', function(e) {
        e.preventDefault();
        $('#expenseImageInput').val('');
        $('#imageFileNameDisplay').val('');
        $('#remove_image').val('1');
        $('#imagePreviewContainer').addClass('d-none');
    });

    // 5. Form Validation & Submission
    $('#manageExpenseForm').validate({
        rules: {
            sales_person_id: { required: true },
            expense_type: { required: true },
            advance_type: {
                required: function() {
                    return $('#select-expense-type').val() === 'Advance';
                }
            },
            expense_category_id: { required: true },
            expense_sub_category_id: { required: true },
            amount: {
                required: true,
                number: true,
                min: 0.01
            }
        },
        messages: {
            sales_person_id: { required: 'Please select Sales Person' },
            expense_type: { required: 'Please select Expense Type' },
            advance_type: { required: 'Please select Advance Type' },
            expense_category_id: { required: 'Please select Expence Category' },
            expense_sub_category_id: { required: 'Please select Expence Sub Category' },
            amount: {
                required: 'Please enter Amount',
                number: 'Please enter a valid Amount',
                min: 'Amount must be greater than 0'
            }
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
                            window.location.href = res.redirect || (SITE_URL + 'manage-expense');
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
