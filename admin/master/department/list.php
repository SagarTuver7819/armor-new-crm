<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

checkPermissionOrDeny('department', 'views');

$pageNm = 'Department';
$tbl = 'department';
$showAdd = hasPermission('department', 'adds');
$breadcrumbType = 'list';
$addType = 'popup';
$fields = 'name:Name, code: Code';
$module = ' department';
include BASE_PATH . '/component/breadcrumb.php';

$modalId = 'DepartmentModal';
$formId = 'departmentForm';
$modalBodyContent = function() use ($pageNm) { ?>
    <div class="col-md-12">
        <div class="mb-1">
            <label class="form-label">Code</label>
            <input type="text" name="code" id="code" class="form-control" placeholder="Enter <?= $pageNm ?> Code">
        </div>
    </div>
<?php };
include BASE_PATH . '/component/modal.php';
?>

<?php
$ajaxUrl = SITE_URL . 'admin/master/department/ajax.php';
$tableHeaders = ['Sr No.', 'Department Name', 'Code', 'Status', 'Action'];
include BASE_PATH . '/component/datatable.php';
?>

<?php
include BASE_PATH . '/include/footer.php';
?>
<script>
    $(document).ready(function() {
        let validationRules = {
            name: {
                required: true,
                minlength: 2,
                maxlength: 100
            }
        };
        let validationMessages = {
            name: {
                required: "Please enter department name",
                minlength: "Department name must be at least 2 characters",
                maxlength: "Department name cannot exceed 100 characters"
            }
        };

        initMasterModalCrud({
            modalId: '#DepartmentModal',
            formId: '#departmentForm',
            storeUrl: SITE_URL + 'admin/master/department/store.php',
            pageNm: '<?= $pageNm ?>',
            editBtn: '.department_edit',
            rules: validationRules,
            messages: validationMessages,
            onReset: function() {
                $('#code').val('');
            },
            onEditPopulate: function(rec) {
                $('#code').val(rec.code || '');
            }
        });
    });
</script>
</body>
</html>
