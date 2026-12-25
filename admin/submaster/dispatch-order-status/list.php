<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

$moduleKey = 'dispatch-order-status';
checkPermissionOrDeny($moduleKey, 'views');

$pageNm = 'Dispatch Order Status';
$tbl = 'dispatch_order_status';
$fields = 'name:Name';
$module = 'dispatch-order-status';
$showAdd = hasPermission($moduleKey, 'adds');
$breadcrumbType = 'list';
$addType = 'popup';
include BASE_PATH . '/component/breadcrumb.php';

$modalId = 'DispatchOrderStatusModal';
$formId = 'dispatchOrderStatusForm';
include BASE_PATH . '/component/modal.php';
?>

<?php
$ajaxUrl = SITE_URL . 'admin/submaster/dispatch-order-status/ajax.php';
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
            modalId: '#DispatchOrderStatusModal',
            formId: '#dispatchOrderStatusForm',
            storeUrl: SITE_URL + 'admin/submaster/dispatch-order-status/store.php',
            pageNm: '<?= $pageNm ?>',
            editBtn: '.dispatch_order_status_edit',
            rules: validationRules,
            messages: validationMessages
        });
    });
</script>
</body>
</html>