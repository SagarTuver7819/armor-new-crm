<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

checkPermissionOrDeny('complain', 'views');

$pageNm = 'Manage Complain';
$tbl = 'complain';
$showAdd = hasPermission('complain', 'adds');
$breadcrumbType = 'list';
$addType = 'redirect';
$addUrl = SITE_URL . 'complain/add';
$fields = 'source_name:Source, category_name:Category, company_name:Company Name, contact_person:Contact Person, city_name:City';
$module = 'complain';
include BASE_PATH . '/component/breadcrumb.php';

$ajaxUrl = SITE_URL . 'admin/sales-marketing/complain/ajax.php';
$tableHeaders = [
    'Sr No.',
    'Complain No.',
    'Date',
    'Source',
    'Category',
    'Company / Customer',
    'Contact Person',
    'City',
    'Assigned To',
    'Status',
    'Actions'
];
include BASE_PATH . '/component/datatable.php';
?>

<?php
include BASE_PATH . '/include/footer.php';
?>
