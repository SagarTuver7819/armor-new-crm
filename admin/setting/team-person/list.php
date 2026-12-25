<?php
require_once __DIR__ . '/../../../conn/db.php';
include BASE_PATH . '/include/header.php';

checkPermissionOrDeny('team-person', 'views');

$pageNm = 'Team Person';
$showAdd = hasPermission('team-person', 'adds');
$addType = 'redirect';
$addUrl  = SITE_URL . 'team-person/add';
$breadcrumbType = 'list';
$fields = 'name:Name';
$module = 'team-person';
$tbl = 'users';
include BASE_PATH . '/component/breadcrumb.php';
?>
<?php
$ajaxUrl = SITE_URL . 'admin/setting/team-person/ajax.php';
$tableHeaders = [
    'Sr No.',
    'Name',
    'Username',
    'User Type',
    'Designation',
    'Reporting To',
    'Email',
    'Mobile No',
    'Country',
    'State',
    'City',
    'Role',
    'Status',
    'Actions'
];
include BASE_PATH . '/component/datatable.php';
?>

<!-- Hierarchy Modal Popup -->
<div class="modal fade" id="HierarchyModal" tabindex="-1" aria-labelledby="HierarchyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2 px-3 border-bottom">
                <div class="d-flex align-items-center">
                    <div class="avatar-xs bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 30px; height: 30px;">
                        <i data-lucide="network" class="fs-15"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fs-14 mb-0" id="HierarchyModalLabel">Organization Hierarchy Tree</h6>
                        <p class="text-muted fs-11 mb-0" id="hierarchySubtitle">Reporting hierarchy overview</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 bg-light-subtle">
                <!-- Loader -->
                <div id="hierarchyLoader" class="text-center py-4">
                    <div class="spinner-border spinner-border-sm text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="text-muted small mt-2 mb-0">Loading hierarchy tree...</p>
                </div>

                <!-- Tree View Container -->
                <div id="hierarchyTreeWrapper" class="d-none org-tree-wrapper">
                    <div class="org-tree d-flex justify-content-center">
                        <ul id="orgTreeRoot"></ul>
                    </div>
                </div>

                <!-- Empty Message -->
                <div id="hierarchyEmpty" class="text-center py-4 d-none">
                    <i data-lucide="info" class="fs-24 text-muted mb-2"></i>
                    <p class="text-muted small mb-0">No hierarchy data found for this person.</p>
                </div>
            </div>
            <div class="modal-footer bg-light py-1 px-3">
                <button type="button" class="btn btn-secondary btn-sm py-1 px-3 fs-12" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php
include BASE_PATH . '/include/footer.php';
?>
<script>
    $(document).ready(function() {
        function renderTreeNode(node) {
            if (!node) return '';
            let isSelectedClass = node.is_selected ? 'selected-user' : '';
            let selectedTag = node.is_selected ? '<span class="selected-tag">Current</span>' : '';
            
            let html = '<li>';
            html += '<div class="node-card ' + isSelectedClass + '">';
            html += selectedTag;
            html += '  <div class="node-name">' + (node.name || '-') + '</div>';
            html += '  <div class="node-desig" title="' + (node.designation_name || 'N/A') + '">' + (node.designation_name || 'N/A') + '</div>';
            html += '</div>';

            if (node.children && node.children.length > 0) {
                html += '<ul>';
                node.children.forEach(function(child) {
                    html += renderTreeNode(child);
                });
                html += '</ul>';
            }
            html += '</li>';
            return html;
        }

        $(document).on('click', '.view_hierarchy_btn', function() {
            let encId = $(this).data('id');
            if (!encId) return;

            let modal = new bootstrap.Modal(document.getElementById('HierarchyModal'));
            modal.show();

            $('#hierarchyLoader').removeClass('d-none');
            $('#hierarchyTreeWrapper').addClass('d-none');
            $('#hierarchyEmpty').addClass('d-none');
            $('#orgTreeRoot').empty();

            $.ajax({
                url: SITE_URL + 'admin/setting/team-person/ajax.php',
                type: 'GET',
                data: {
                    action: 'get_hierarchy',
                    id: encId
                },
                dataType: 'json',
                success: function(res) {
                    $('#hierarchyLoader').addClass('d-none');
                    if (res.status && res.tree) {
                        let selectedUser = res.selected_user;
                        if (selectedUser) {
                            $('#hierarchySubtitle').text('Reporting structure of ' + selectedUser.name);
                        } else {
                            $('#hierarchySubtitle').text('Reporting hierarchy overview');
                        }

                        let treeHtml = renderTreeNode(res.tree);
                        $('#orgTreeRoot').html(treeHtml);
                        $('#hierarchyTreeWrapper').removeClass('d-none');

                        if (typeof lucide !== 'undefined' && lucide.createIcons) {
                            lucide.createIcons();
                        }
                    } else {
                        $('#hierarchyEmpty').removeClass('d-none');
                    }
                },
                error: function() {
                    $('#hierarchyLoader').addClass('d-none');
                    $('#hierarchyEmpty').removeClass('d-none');
                    showToast('Failed to load hierarchy.', 'error');
                }
            });
        });
    });
</script>
</body>

</html>
