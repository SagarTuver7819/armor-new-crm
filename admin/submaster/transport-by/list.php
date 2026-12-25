<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

$moduleKey = 'transport-by';
checkPermissionOrDeny($moduleKey, 'views');

$pageNm = 'Transport By';
$tbl = 'transport_by';
$fields = 'name:Name';
$module = 'transport-by';
$showAdd = hasPermission($moduleKey, 'adds');
$breadcrumbType = 'list';
$addType = 'popup';
include BASE_PATH . '/component/breadcrumb.php';
?>

<!-- Transport By Modal -->
<?php
$modalId = 'TransportByModal';
$formId = 'transportByForm';
include BASE_PATH . '/component/modal.php';
?>

<?php
$ajaxUrl = SITE_URL . 'admin/submaster/transport-by/ajax.php';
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
            modalId: '#TransportByModal',
            formId: '#transportByForm',
            storeUrl: SITE_URL + 'admin/submaster/transport-by/store.php',
            pageNm: '<?= $pageNm ?>',
            editBtn: '.transport_by_edit',
            rules: validationRules,
            messages: validationMessages
        });
    });
</script>
</body>
</html>