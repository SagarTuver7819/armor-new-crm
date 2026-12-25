<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

$moduleKey = 'source-of-inquiry';
checkPermissionOrDeny($moduleKey, 'views');

$pageNm = 'Source Of Inquiry';
$tbl = 'source_of_inquiry';
$fields = 'name:Name';
$module = 'source-of-inquiry';
$showAdd = hasPermission($moduleKey, 'adds');
$breadcrumbType = 'list';
$addType = 'popup';
include BASE_PATH . '/component/breadcrumb.php';
?>

<!-- Source Of Inquiry Modal -->
<?php
$modalId = 'SourceOfInquiryModal';
$formId = 'sourceOfInquiryForm';
include BASE_PATH . '/component/modal.php';
?>

<?php
$ajaxUrl = SITE_URL . 'admin/submaster/source-of-inquiry/ajax.php';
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
            modalId: '#SourceOfInquiryModal',
            formId: '#sourceOfInquiryForm',
            storeUrl: SITE_URL + 'admin/submaster/source-of-inquiry/store.php',
            pageNm: '<?= $pageNm ?>',
            editBtn: '.source_of_inquiry_edit',
            rules: validationRules,
            messages: validationMessages
        });
    });
</script>
</body>
</html>