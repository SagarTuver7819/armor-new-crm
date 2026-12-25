<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

$moduleKey = 'followup-through';
checkPermissionOrDeny($moduleKey, 'views');

$pageNm = 'Followup Through';
$tbl = 'followup_through';
$showAdd = hasPermission($moduleKey, 'adds');
$breadcrumbType = 'list';
$addType = 'popup';
$fields = 'name:Name';
$module = 'followup-through';
include BASE_PATH . '/component/breadcrumb.php';

$modalId = 'ThroughModal';
$formId = 'throughForm';
include BASE_PATH . '/component/modal.php';
?>

<?php
$ajaxUrl = SITE_URL . 'admin/master/followup-through/ajax.php';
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
                required: "Please enter <?= strtolower($pageNm) ?> name",
                minlength: "Name must be at least 2 characters",
                maxlength: "Name cannot exceed 100 characters"
            }
        };

        initMasterModalCrud({
            modalId: '#ThroughModal',
            formId: '#throughForm',
            storeUrl: SITE_URL + 'admin/master/followup-through/store.php',
            pageNm: '<?= $pageNm ?>',
            editBtn: '.followupthrough_edit',
            rules: validationRules,
            messages: validationMessages
        });
    });
</script>
</body>

</html>