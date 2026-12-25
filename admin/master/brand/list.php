<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

$moduleKey = 'brand';
checkPermissionOrDeny($moduleKey, 'views');

$pageNm = 'Brand';
$tbl = 'brand';
$showAdd = hasPermission($moduleKey, 'adds');
$breadcrumbType = 'list';
$addType = 'popup';
$fields = 'name:Name';
$module = ' brand';
include BASE_PATH . '/component/breadcrumb.php';

$modalId = 'BrandModal';
$formId = 'brandForm';
include BASE_PATH . '/component/modal.php';
?>

<?php
$ajaxUrl = SITE_URL . 'admin/master/brand/ajax.php';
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
            modalId: '#BrandModal',
            formId: '#brandForm',
            storeUrl: SITE_URL + 'admin/master/brand/store.php',
            pageNm: '<?= $pageNm ?>',
            editBtn: '.brand_edit',
            rules: validationRules,
            messages: validationMessages
        });
    });
</script>
</body>
</html>
