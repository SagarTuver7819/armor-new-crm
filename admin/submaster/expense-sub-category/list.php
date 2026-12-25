<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

$moduleKey = 'expense-sub-category';
checkPermissionOrDeny($moduleKey, 'views');

$pageNm = 'Expense Sub Category';
$tbl = 'expense_sub_category';
$fields = 'expense_category_id:Expense Category,name:Name,sales_executive_id:Sales Executive,type:Type';
$module = 'expense-sub-category';
$showAdd = hasPermission($moduleKey, 'adds');
$breadcrumbType = 'list';
$addType = 'popup';
include BASE_PATH . '/component/breadcrumb.php';

// Dropdown data: Active Expense Categories
$expenseCategories = db_rows("SELECT id, name FROM expense_category WHERE status = 1 ORDER BY name ASC");

// Dropdown data: Staff Users (Sales Executive where user_type = 1 OR Staff)
$staffUsers = db_rows("SELECT id, name FROM users WHERE status = 1 AND (user_type = 1 OR user_type = '1' OR user_type = 'Staff') ORDER BY name ASC");

// Dropdown data: Expense Types from helper function
$expenseTypes = getExpenseType();
?>

<!-- Expense Sub Category Modal -->
<?php
$modalId = 'ExpenseSubCategoryModal';
$formId = 'expenseSubCategoryForm';
$hideNameField = true;

$modalBodyContent = function() use ($pageNm, $expenseCategories, $staffUsers, $expenseTypes) { ?>
    <!-- 1. Expense Category (Dropdown) -->
    <div class="col-md-12">
        <div class="mb-1">
            <label class="form-label">Expense Category <span class="text-danger">*</span></label>
            <select name="expense_category_id" id="select-expense-category" class="form-select">
                <option value="">Select Expense Category</option>
                <?php foreach ($expenseCategories as $cat): ?>
                    <option value="<?= $cat['id'] ?>">
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <!-- 2. Name (Text Input) -->
    <div class="col-md-12">
        <div class="mb-1">
            <label class="form-label">Name <span class="text-danger">*</span></label>
            <input type="text" name="name" id="name" class="form-control" placeholder="Enter <?= htmlspecialchars($pageNm) ?> Name">
        </div>
    </div>

    <!-- 3. Select Sales Executive (Multiple Select TomSelect) -->
    <div class="col-md-12">
        <div class="mb-1">
            <label class="form-label">Select Sales Executive <span class="text-danger">*</span></label>
            <select name="sales_executive_id[]" id="select-sales-executive" class="form-select" multiple placeholder="Select Sales Executive...">
                <?php foreach ($staffUsers as $staff): ?>
                    <option value="<?= $staff['id'] ?>">
                        <?= htmlspecialchars($staff['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="text-muted d-block mt-1">You can select multiple sales persons (search + click to tick).</small>
        </div>
    </div>

    <!-- 4. Select Type (Dropdown from getExpenseType()) -->
    <div class="col-md-12">
        <div class="mb-1">
            <label class="form-label">Select Type <span class="text-danger">*</span></label>
            <select name="type" id="select-type" class="form-select">
                <option value="">Select Type</option>
                <?php foreach ($expenseTypes as $tKey => $tName): ?>
                    <option value="<?= $tKey ?>">
                        <?= htmlspecialchars($tName) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <!-- 5. General Type Fields: Min Amount & Max Amount -->
    <div class="col-md-12 d-none" id="typeGroupGeneral">
        <div class="row g-2">
            <div class="col-md-6">
                <div class="mb-1">
                    <label class="form-label">Min Amount <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" name="min_amount" id="min_amount" class="form-control" placeholder="Enter Min Amount">
                </div>
            </div>
            <div class="col-md-6">
                <div class="mb-1">
                    <label class="form-label">Max Amount <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" name="max_amount" id="max_amount" class="form-control" placeholder="Enter Max Amount">
                </div>
            </div>
        </div>
    </div>

    <!-- 6. KiloMeter Type Fields: Per KM Rate -->
    <div class="col-md-12 d-none" id="typeGroupKiloMeter">
        <div class="mb-1">
            <label class="form-label">Per KM Rate <span class="text-danger">*</span></label>
            <input type="number" step="0.01" min="0" name="per_km_rate" id="per_km_rate" class="form-control" placeholder="Enter Per KM Rate">
        </div>
    </div>

    <!-- 7. Food Type Fields: Fix Amount -->
    <div class="col-md-12 d-none" id="typeGroupFood">
        <div class="mb-1">
            <label class="form-label">Fix Amount <span class="text-danger">*</span></label>
            <input type="number" step="0.01" min="0" name="fix_amount" id="fix_amount" class="form-control" placeholder="Enter Fix Amount">
        </div>
    </div>

    <!-- 8. Is Image Required (Checkbox) -->
    <div class="col-md-12">
        <div class="form-check mt-2">
            <input class="form-check-input" type="checkbox" name="is_image_required" id="is_image_required" value="1">
            <label class="form-check-label fw-medium text-dark cursor-pointer" for="is_image_required">
                Is Image Required?
            </label>
        </div>
        <small class="text-muted">Tick this if the user must upload a bill/receipt image for this expense.</small>
    </div>
<?php };

include BASE_PATH . '/component/modal.php';
?>

<?php
$ajaxUrl = SITE_URL . 'admin/submaster/expense-sub-category/ajax.php';
$tableHeaders = [
    'Sr No.',
    'Expense Category',
    'Name',
    'Sales Executive',
    'Type',
    'Amount / Rate',
    'Image Required',
    'Status',
    'Action'
];
include BASE_PATH . '/component/datatable.php';
?>

<?php
include BASE_PATH . '/include/footer.php';
?>
<script>
    $(document).ready(function() {

        function getTomSelect(selector, isMultiple = false, placeholder = '') {
            let el = $(selector)[0];
            if (!el) return null;
            if (el.tomselect) return el.tomselect;
            if (typeof TomSelect !== 'undefined') {
                let config = {
                    create: false,
                    allowEmptyOption: true,
                    placeholder: placeholder || undefined
                };
                if (isMultiple) {
                    config.plugins = ['remove_button', 'dropdown_input'];
                    config.maxItems = null;
                    config.persist = false;
                    config.hideSelected = false;
                    config.closeAfterSelect = false;
                }
                return new TomSelect(el, config);
            }
            return null;
        }

        let tsCategory = getTomSelect('#select-expense-category', false, 'Select Expense Category');
        let tsExecutive = getTomSelect('#select-sales-executive', true, 'Select Sales Executive');
        let tsType = getTomSelect('#select-type', false, 'Select Type');

        function setSelectVal(selector, val) {
            let el = $(selector)[0];
            if (el && el.tomselect) {
                if (Array.isArray(val)) {
                    el.tomselect.setValue(val.map(String));
                } else if (val !== null && val !== undefined && val !== '') {
                    el.tomselect.setValue(String(val).split(',').map(s => s.trim()));
                } else {
                    el.tomselect.setValue(el.tomselect.settings.maxItems === 1 ? '' : []);
                }
            } else {
                $(selector).val(val).trigger('change');
            }
        }

        // Toggle Type Specific Amount Fields
        function handleTypeFieldVisibility(selectedType) {
            const typeStr = String(selectedType || '').toLowerCase();

            // Hide and disable all conditional groups first
            $('#typeGroupGeneral').addClass('d-none').find('input').prop('disabled', true);
            $('#typeGroupKiloMeter').addClass('d-none').find('input').prop('disabled', true);
            $('#typeGroupFood').addClass('d-none').find('input').prop('disabled', true);

            // 1 => General, 2 => KiloMeter, 3 => Food
            if (typeStr === '1' || typeStr === 'general') {
                $('#typeGroupGeneral').removeClass('d-none').find('input').prop('disabled', false);
            } else if (typeStr === '2' || typeStr === 'kilometer') {
                $('#typeGroupKiloMeter').removeClass('d-none').find('input').prop('disabled', false);
            } else if (typeStr === '3' || typeStr === 'food') {
                $('#typeGroupFood').removeClass('d-none').find('input').prop('disabled', false);
            }
        }

        $('#select-type').on('change', function() {
            handleTypeFieldVisibility($(this).val());
        });

        let validationRules = {
            expense_category_id: {
                required: true
            },
            name: {
                required: true,
                minlength: 2,
                maxlength: 100
            },
            'sales_executive_id[]': {
                required: true
            },
            type: {
                required: true
            },
            min_amount: {
                required: function() {
                    let t = String($('#select-type').val() || '').toLowerCase();
                    return t === '1' || t === 'general';
                },
                number: true,
                min: 0
            },
            max_amount: {
                required: function() {
                    let t = String($('#select-type').val() || '').toLowerCase();
                    return t === '1' || t === 'general';
                },
                number: true,
                min: 0
            },
            per_km_rate: {
                required: function() {
                    let t = String($('#select-type').val() || '').toLowerCase();
                    return t === '2' || t === 'kilometer';
                },
                number: true,
                min: 0
            },
            fix_amount: {
                required: function() {
                    let t = String($('#select-type').val() || '').toLowerCase();
                    return t === '3' || t === 'food';
                },
                number: true,
                min: 0
            }
        };

        let validationMessages = {
            expense_category_id: {
                required: "Please select expense category"
            },
            name: {
                required: "Please enter name",
                minlength: "Name must be at least 2 characters",
                maxlength: "Name cannot exceed 100 characters"
            },
            'sales_executive_id[]': {
                required: "Please select at least one sales executive"
            },
            type: {
                required: "Please select type"
            },
            min_amount: {
                required: "Please enter min amount"
            },
            max_amount: {
                required: "Please enter max amount"
            },
            per_km_rate: {
                required: "Please enter per KM rate"
            },
            fix_amount: {
                required: "Please enter fix amount"
            }
        };

        initMasterModalCrud({
            modalId: '#ExpenseSubCategoryModal',
            formId: '#expenseSubCategoryForm',
            storeUrl: SITE_URL + 'admin/submaster/expense-sub-category/store.php',
            pageNm: '<?= $pageNm ?>',
            editBtn: '.expense_sub_category_edit',
            rules: validationRules,
            messages: validationMessages,
            onReset: function() {
                setSelectVal('#select-expense-category', '');
                setSelectVal('#select-sales-executive', []);
                setSelectVal('#select-type', '');
                $('#min_amount').val('');
                $('#max_amount').val('');
                $('#per_km_rate').val('');
                $('#fix_amount').val('');
                $('#is_image_required').prop('checked', false);
                handleTypeFieldVisibility('');
            },
            onEditPopulate: function(rec) {
                setSelectVal('#select-expense-category', rec.expense_category_id);
                setSelectVal('#select-sales-executive', rec.sales_executive_id);
                setSelectVal('#select-type', rec.type);

                $('#min_amount').val(rec.min_amount !== null ? rec.min_amount : '');
                $('#max_amount').val(rec.max_amount !== null ? rec.max_amount : '');
                $('#per_km_rate').val(rec.per_km_rate !== null ? rec.per_km_rate : '');
                $('#fix_amount').val(rec.fix_amount !== null ? rec.fix_amount : '');

                let isReq = (rec.is_image_required == 1 || rec.is_image_required === '1');
                $('#is_image_required').prop('checked', isReq);

                handleTypeFieldVisibility(rec.type);
            },
            onSuccess: function() {
                setSelectVal('#select-expense-category', '');
                setSelectVal('#select-sales-executive', []);
                setSelectVal('#select-type', '');
                $('#min_amount').val('');
                $('#max_amount').val('');
                $('#per_km_rate').val('');
                $('#fix_amount').val('');
                $('#is_image_required').prop('checked', false);
                handleTypeFieldVisibility('');
            }
        });
    });
</script>
</body>
</html>
