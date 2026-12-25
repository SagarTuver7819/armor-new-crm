<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

$moduleKey = 'payment-type';
checkPermissionOrDeny($moduleKey, 'views');

$pageNm = 'Payment Type';
$tbl = 'payment_type';
$showAdd = hasPermission($moduleKey, 'adds');
$breadcrumbType = 'list';
$addType = 'popup';
$fields = 'name:Name';
$module = 'payment-type';
include BASE_PATH . '/component/breadcrumb.php';
?>

<!-- Payment Type Modal -->
<?php
$modalId = 'PaymentTypeModal';
$formId = 'paymentTypeForm';
include BASE_PATH . '/component/modal.php';
?>

<?php
$ajaxUrl = SITE_URL . 'admin/master/payment-type/ajax.php';
$tableHeaders = ['Sr No.', 'Name', 'Status', 'Action'];
include BASE_PATH . '/component/datatable.php';
?>

<?php
include BASE_PATH . '/include/footer.php';
?>
<script>
    $(document).ready(function() {
        initMasterModalCrud({
            modalId: '#PaymentTypeModal',
            formId: '#paymentTypeForm',
            storeUrl: SITE_URL + 'admin/master/payment-type/store.php',
            pageNm: '<?= $pageNm ?>',
            editBtn: '.paymenttype_edit',
            rules: {
                name: {
                    required: true,
                    minlength: 2,
                    maxlength: 100
                }
            },
            messages: {
                name: {
                    required: "Please enter <?= strtolower($pageNm) ?> name",
                    minlength: "Name must be at least 2 characters",
                    maxlength: "Name cannot exceed 100 characters"
                }
            }
        });
    });
</script>
</body>
</html>
