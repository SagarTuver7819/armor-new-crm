<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

checkPermissionOrDeny('designation', 'views');

$pageNm = 'Designation';
$tbl = 'designation';
$showAdd = hasPermission('designation', 'adds');
$breadcrumbType = 'list';
$addType = 'popup';
$fields = 'name:Name';
$module = ' designation';
include BASE_PATH . '/component/breadcrumb.php';

$modalId = 'DesignationModal';
$formId = 'designationForm';
include BASE_PATH . '/component/modal.php';
?>

<?php
$ajaxUrl = SITE_URL . 'admin/master/designation/ajax.php';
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
                required: "Please enter designation name",
                minlength: "Designation name must be at least 2 characters",
                maxlength: "Designation name cannot exceed 100 characters"
            }
        };

        initMasterModalCrud({
            modalId: '#DesignationModal',
            formId: '#designationForm',
            storeUrl: SITE_URL + 'admin/master/designation/store.php',
            pageNm: '<?= $pageNm ?>',
            editBtn: '.designation_edit',
            rules: validationRules,
            messages: validationMessages
        });
    });
</script>
</body>
</html>
