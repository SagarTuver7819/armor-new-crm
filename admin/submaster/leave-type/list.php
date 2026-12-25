<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

$moduleKey = 'leave-type';
checkPermissionOrDeny($moduleKey, 'views');

$pageNm = 'Leave Type';
$tbl = 'leave_type';
$fields = 'name:Name';
$module = 'leave-type';
$showAdd = hasPermission($moduleKey, 'adds');
$breadcrumbType = 'list';
$addType = 'popup';
include BASE_PATH . '/component/breadcrumb.php';
?>

<!-- Leave Type Modal -->
<?php
$modalId = 'LeaveTypeModal';
$formId = 'leaveTypeForm';
include BASE_PATH . '/component/modal.php';
?>

<?php
$ajaxUrl = SITE_URL . 'admin/submaster/leave-type/ajax.php';
$tableHeaders = ['Sr No.', 'Name', 'Status', 'Action'];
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
                required: "Please enter name",
                minlength: "Name must be at least 2 characters",
                maxlength: "Name cannot exceed 100 characters"
            }
        };

        initMasterModalCrud({
            modalId: '#LeaveTypeModal',
            formId: '#leaveTypeForm',
            storeUrl: SITE_URL + 'admin/submaster/leave-type/store.php',
            pageNm: '<?= $pageNm ?>',
            editBtn: '.leave_type_edit',
            rules: validationRules,
            messages: validationMessages
        });

        // Ensure Drag-and-Drop Sort is initialized on table
        function attachDragSort() {
            let $table = $('.data-table');
            if ($table.length && typeof window.initDataTableDragSort === 'function') {
                window.initDataTableDragSort($table, 'leave_type');
            }
        }

        $(document).on('draw.dt', '.data-table', function() {
            attachDragSort();
        });
        attachDragSort();
    });
</script>
</body>
</html>