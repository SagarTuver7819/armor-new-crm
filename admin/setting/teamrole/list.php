<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

checkPermissionOrDeny('teamrole', 'views');

$pageNm = 'Team Role';
$tbl = 'roles';
$showAdd = hasPermission('teamrole', 'adds');
$breadcrumbType = 'list';
$addType = 'popup';
$fields = 'name:Name';
$module = 'teamrole';
include BASE_PATH . '/component/breadcrumb.php';

$modalId = 'TeamRoleModal';
$formId = 'TeamRole';
include BASE_PATH . '/component/modal.php';

$ajaxUrl = SITE_URL . 'admin/setting/teamrole/ajax.php';
$tableHeaders = [
    'Sr No.',
    'Name',
    'Status',
    'Action'
];
include BASE_PATH . '/component/datatable.php';

include BASE_PATH . '/include/footer.php';
?>
<script>
    $(document).ready(function() {
        initMasterModalCrud({
            modalId: '#TeamRoleModal',
            formId: '#TeamRole',
            storeUrl: SITE_URL + 'admin/setting/teamrole/store.php',
            pageNm: '<?= $pageNm ?>',
            editBtn: '.team_role_edit',
            rules: {
                name: {
                    required: true,
                    minlength: 2,
                    maxlength: 100
                }
            },
            messages: {
                name: {
                    required: "Please enter role name",
                    minlength: "Team Role name must be at least 2 characters",
                    maxlength: "Team Role name cannot exceed 100 characters"
                }
            }
        });
    });
</script>
</body>
</html>