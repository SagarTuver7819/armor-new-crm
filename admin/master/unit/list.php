<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

checkPermissionOrDeny('unit', 'views');

$pageNm = 'Unit';
$tbl = 'unit';
$showAdd = hasPermission('unit', 'adds');
$breadcrumbType = 'list';
$addType = 'popup';
$fields = 'name:Name';
$module = 'unit';
include BASE_PATH . '/component/breadcrumb.php';

$modalId = 'UnitModal';
$formId = 'unitForm';
include BASE_PATH . '/component/modal.php';
?>

<?php
$ajaxUrl = SITE_URL . 'admin/master/unit/ajax.php';
$tableHeaders = [
    'Sr No.',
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
        let validationRules = {
            name: {
                required: true,
                minlength: 1,
                maxlength: 100
            }
        };
        let validationMessages = {
            name: {
                required: "Please enter unit name",
                minlength: "Unit name must be at least 1 character",
                maxlength: "Unit name cannot exceed 100 characters"
            }
        };

        initMasterModalCrud({
            modalId: '#UnitModal',
            formId: '#unitForm',
            storeUrl: SITE_URL + 'admin/master/unit/store.php',
            pageNm: '<?= $pageNm ?>',
            editBtn: '.unit_edit',
            rules: validationRules,
            messages: validationMessages
        });
    });
</script>
</body>
</html>
