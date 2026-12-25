<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

$moduleKey = 'document-list';
checkPermissionOrDeny($moduleKey, 'views');

$pageNm = 'Document List';
$tbl = 'document_list';
$showAdd = hasPermission($moduleKey, 'adds');
$breadcrumbType = 'list';
$addType = 'redirect';
$addUrl = SITE_URL . 'document-list/add';
$fields = 'state_name:State, document_type_name:Document Type, customer_type_name:Customer Type, sales_type_name:Sales Type, document_name:Document Name';
$module = 'document-list';
include BASE_PATH . '/component/breadcrumb.php';

$ajaxUrl = SITE_URL . 'admin/utility/document-list/ajax.php';
$tableHeaders = [
    'Sr No.',
    'State',
    'Document Type',
    'Customer Type',
    'Sales Type',
    'Document Name',
    'Image',
    'Status',
    'Actions'
];
include BASE_PATH . '/component/datatable.php';
?>

<?php
include BASE_PATH . '/include/footer.php';
?>
</body>
</html>
