<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

$moduleKey = 'document-type';
checkPermissionOrDeny($moduleKey, 'views');

$pageNm = 'Document Type';
$tbl = 'document_type';
$showAdd = hasPermission($moduleKey, 'adds');
$breadcrumbType = 'list';
$addType = 'popup';
$fields = 'name:Name';
$module = 'document-type';
include BASE_PATH . '/component/breadcrumb.php';

$modalId = 'DocumentTypeModal';
$formId = 'documentTypeForm';
include BASE_PATH . '/component/modal.php';
?>

<?php
$ajaxUrl = SITE_URL . 'admin/utility/document-type/ajax.php';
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
            modalId: '#DocumentTypeModal',
            formId: '#documentTypeForm',
            storeUrl: SITE_URL + 'admin/utility/document-type/store.php',
            pageNm: '<?= $pageNm ?>',
            editBtn: '.document_type_edit',
            rules: validationRules,
            messages: validationMessages
        });
    });
</script>
</body>
</html>
