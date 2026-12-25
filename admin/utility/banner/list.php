<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

$moduleKey = 'banner';
checkPermissionOrDeny($moduleKey, 'views');

$pageNm = 'Banner';
$tbl = 'banner';
$showAdd = hasPermission($moduleKey, 'adds');
$breadcrumbType = 'list';
$addType = 'redirect';
$addUrl = SITE_URL . 'banner/add';
$fields = 'class:Class, area:Area';
$module = 'banner';
include BASE_PATH . '/component/breadcrumb.php';

$ajaxUrl = SITE_URL . 'admin/utility/banner/ajax.php';
$tableHeaders = [
    'Sr No.',
    'Image',
    'Class',
    'Area',
    'Status',
    'Action'
];
include BASE_PATH . '/component/datatable.php';
?>

<?php
include BASE_PATH . '/include/footer.php';
?>

<script>
$(document).ready(function() {
    // Ensure Drag-and-Drop Sort is initialized on table
    function attachDragSort() {
        let $table = $('.data-table');
        if ($table.length && typeof window.initDataTableDragSort === 'function') {
            window.initDataTableDragSort($table, 'banner');
        }
    }

    $(document).on('draw.dt', '.data-table', function() {
        attachDragSort();
    });
    attachDragSort();
});
</script>
</body>
</html>
