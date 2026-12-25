<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

$moduleKey = 'manage-expense';
checkPermissionOrDeny($moduleKey, 'views');

$pageNm = 'Manage Expense';
$tbl = 'manage_expense';
$showAdd = hasPermission($moduleKey, 'adds');
$breadcrumbType = 'list';
$addType = 'redirect';
$addUrl = SITE_URL . 'manage-expense/add';
$fields = 'sales_person_name:Sales Person, expense_type:Expense Type, advance_type:Advance Type, expense_category_name:Expense Category, expense_sub_category_name:Expense Sub Category, amount:Amount, remark:Remark';
$module = 'manage-expense';
include BASE_PATH . '/component/breadcrumb.php';

$ajaxUrl = SITE_URL . 'admin/hr/manage-expense/ajax.php';
$tableHeaders = [
    'Sr No.',
    'Sales Person',
    'Expense Type',
    'Category',
    'Sub Category',
    'Amount',
    'Image',
    'Remark',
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
