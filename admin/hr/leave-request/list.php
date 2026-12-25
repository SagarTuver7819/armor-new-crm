<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

$moduleKey = 'leave-request';
checkPermissionOrDeny($moduleKey, 'views');

$pageNm = 'Leave Request';
$tbl = 'leave_request';
$showAdd = hasPermission($moduleKey, 'adds');
$breadcrumbType = 'list';
$addType = 'redirect';
$addUrl = SITE_URL . 'leave-request/add';
$fields = 'sales_person_name:Sales Person, leave_type_name:Leave Type, leave_category:Leave Category, from_date:From Date, to_date:To Date';
$module = 'leave-request';
include BASE_PATH . '/component/breadcrumb.php';

$ajaxUrl = SITE_URL . 'admin/hr/leave-request/ajax.php';
$tableHeaders = [
    'Sr No.',
    'Sales Person',
    'Leave Type',
    'Leave Category',
    'From Date & Time',
    'To Date & Time',
    'Image',
    'Status',
    'Action'
];
include BASE_PATH . '/component/datatable.php';
?>

<?php
include BASE_PATH . '/include/footer.php';
?>
</body>
</html>
