<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

checkPermissionOrDeny('channel-partner-customer', 'views');

$pageNm = 'Channel Partner Customer';
$tbl = 'channel_partner_customer';
$showAdd = hasPermission('channel-partner-customer', 'adds');
$showImport = false;
$moduleKey = 'channel-partner-customer';
$breadcrumbType = 'list';
$addUrl = SITE_URL . 'channel-partner-customer/add';
$addType = 'redirect';
$fields = 'customer_name:Customer Name, person_name:Person Name, mobile_no:Mobile No, email:Email, gst_no:GST No';
$module = 'channel-partner-customer';
include BASE_PATH . '/component/breadcrumb.php';

$ajaxUrl = SITE_URL . 'admin/channel-partner/customer/ajax.php';
$tableHeaders = [
    'Sr No.',
    'Channel Partner',
    'Customer Name',
    'Person Name',
    'Mobile No',
    'Email',
    'GST',
    'City',
    'State',
    'Status',
    'Actions'
];
include BASE_PATH . '/component/datatable.php';
?>

<?php
include BASE_PATH . '/include/footer.php';
?>
