<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

$moduleKey = 'zone';
checkPermissionOrDeny($moduleKey, 'views');

$pageNm = 'Zone';
$tbl = 'zone';
$fields = 'name:Name';
$module = 'zone';
$showAdd = hasPermission($moduleKey, 'adds');
$breadcrumbType = 'list';
$addType = 'popup';
include BASE_PATH . '/component/breadcrumb.php';
?>

<!-- Zone Modal -->
<?php
$modalId = 'ZoneModal';
$formId = 'zoneForm';
$nameLabel = 'Name';
include BASE_PATH . '/component/modal.php';
?>

<?php
$ajaxUrl = SITE_URL . 'admin/submaster/zone/ajax.php';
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
            modalId: '#ZoneModal',
            formId: '#zoneForm',
            storeUrl: SITE_URL + 'admin/submaster/zone/store.php',
            pageNm: '<?= $pageNm ?>',
            editBtn: '.zone_edit',
            rules: validationRules,
            messages: validationMessages
        });
    });
</script>
</body>
</html>
