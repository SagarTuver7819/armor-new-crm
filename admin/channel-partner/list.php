<?php
require_once __DIR__ . '/../../conn/db.php';
require_once __DIR__ . '/../../conn/dbqry.php';
require_once __DIR__ . '/../../conn/helper.php';
include BASE_PATH . '/include/header.php';

checkPermissionOrDeny('channel-partner', 'views');

$pageNm = 'Channel Partner';
$tbl = 'customer';
$showAdd = false;
$showImport = false;
$moduleKey = 'channel-partner';
$breadcrumbType = 'list';
$addType = 'none';
$fields = 'firm_name:Customer Company Name, person_name:Company Owner Name, mobile_no:Mobile No, email:Email, client_code:Client Code';
$module = 'channel-partner';
include BASE_PATH . '/component/breadcrumb.php';

$ajaxUrl = SITE_URL . 'admin/channel-partner/ajax.php';
$tableHeaders = [
    'Sr No.',
    'Customer Company Name',
    'Company Owner Name',
    'Assigned Sales Person',
    'Mobile No',
    'City',
    'Zone',
    'Client Code',
    'Status',
    'Actions'
];
include BASE_PATH . '/component/datatable.php';
?>

<?php
include BASE_PATH . '/include/footer.php';
?>
