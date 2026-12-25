<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

checkPermissionOrDeny('variant', 'views');

$pageNm = 'Variant';
$tbl = 'variant';
$showAdd = hasPermission('variant', 'adds');
$breadcrumbType = 'list';
$addType = 'popup';
$fields = 'name:Name';
$module = ' variant';
include BASE_PATH . '/component/breadcrumb.php';

$modalId = 'VariantModal';
$formId = 'variantForm';
include BASE_PATH . '/component/modal.php';
?>

<?php
$ajaxUrl = SITE_URL . 'admin/master/variant/ajax.php';
$tableHeaders = [
    'Sr No.',
    'Size Name',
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
        let validationRules = {
            name: {
                required: true,
                minlength: 1,
                maxlength: 100
            }
        };
        let validationMessages = {
            name: {
                required: "Please enter size name",
                minlength: "Size name cannot be empty",
                maxlength: "Size name cannot exceed 100 characters"
            }
        };

        initMasterModalCrud({
            modalId: '#VariantModal',
            formId: '#variantForm',
            storeUrl: SITE_URL + 'admin/master/variant/store.php',
            pageNm: '<?= $pageNm ?>',
            editBtn: '.variant_edit',
            rules: validationRules,
            messages: validationMessages
        });
    });
</script>
</body>
</html>

