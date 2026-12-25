<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

$moduleKey = 'complain-sub-category';
checkPermissionOrDeny($moduleKey, 'views');

$pageNm = 'Complain Sub Category';
$tbl = 'complain_sub_category';
$fields = 'complain_category_id:Complain Category,name:Name';
$module = 'complain-sub-category';
$showAdd = hasPermission($moduleKey, 'adds');
$breadcrumbType = 'list';
$addType = 'popup';
include BASE_PATH . '/component/breadcrumb.php';

$categories = db_rows("SELECT id, name FROM complain_category WHERE status = 1 ORDER BY name ASC");
?>

<!-- Complain Sub Category Modal -->
<?php
$modalId = 'ComplainSubCategoryModal';
$formId = 'complainSubCategoryForm';
$hideNameField = true;
$modalBodyContent = function() use ($pageNm, $categories) { ?>
    <div class="col-md-12">
        <div class="mb-1">
            <label class="form-label">Complain Category <span class="text-danger">*</span></label>
            <select name="complain_category_id" id="select-complain-category" class="form-select">
                <option value="">Select Category</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>">
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="col-md-12">
        <div class="mb-1">
            <label class="form-label">Complain Sub Category <span class="text-danger">*</span></label>
            <input type="text" name="name" id="name" class="form-control" placeholder="Enter <?= $pageNm ?> Name">
        </div>
    </div>
<?php };
include BASE_PATH . '/component/modal.php';
?>

<?php
$ajaxUrl = SITE_URL . 'admin/submaster/complain-sub-category/ajax.php';
$tableHeaders = [
    'Sr No.',
    'Complain Category',
    'Name',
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

        function getTomSelect(selector) {
            let el = $(selector)[0];
            if (!el) return null;
            if (el.tomselect) return el.tomselect;
            if (typeof TomSelect !== 'undefined') {
                return new TomSelect(el, {
                    create: false,
                    allowEmptyOption: true,
                    sortField: [{ field: '$order' }]
                });
            }
            return null;
        }

        let tsComplainCategory = getTomSelect('#select-complain-category');

        function setSelectVal(selector, val) {
            let el = $(selector)[0];
            if (el && el.tomselect) {
                el.tomselect.setValue(val ? String(val) : '');
            } else {
                $(selector).val(val ? String(val) : '').trigger('change');
            }
        }

        let validationRules = {
            complain_category_id: {
                required: true
            },
            name: {
                required: true,
                minlength: 2,
                maxlength: 100
            }
        };
        let validationMessages = {
            complain_category_id: {
                required: "Please select complain/request category"
            },
            name: {
                required: "Please enter name",
                minlength: "Name must be at least 2 characters",
                maxlength: "Name cannot exceed 100 characters"
            }
        };

        initMasterModalCrud({
            modalId: '#ComplainSubCategoryModal',
            formId: '#complainSubCategoryForm',
            storeUrl: SITE_URL + 'admin/submaster/complain-sub-category/store.php',
            pageNm: '<?= $pageNm ?>',
            editBtn: '.complain_sub_category_edit',
            rules: validationRules,
            messages: validationMessages,
            onReset: function() {
                setSelectVal('#select-complain-category', '');
            },
            onEditPopulate: function(data) {
                setSelectVal('#select-complain-category', data.complain_category_id);
            }
        });
    });
</script>
</body>
</html>
