<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

checkPermissionOrDeny('organisation-chart', 'views');

$pageNm = 'Organisation Chart';
$breadcrumbType = 'list';
$showAdd = false;
$showSettingsOption = false; // Hide breadcrumb settings cog icon
include BASE_PATH . '/component/breadcrumb.php';

// Fetch Company Details for Header Branding in Chart & Print
$chartCompany = db_row("SELECT name, email, mobile_no, address, header_image FROM company WHERE status = 1 ORDER BY id ASC LIMIT 1");
$companySetting = db_row("SELECT company_name, dashboard_logo FROM company_setting ORDER BY id ASC LIMIT 1");
$companyName = !empty($companySetting['company_name']) ? $companySetting['company_name'] : (!empty($chartCompany['name']) ? $chartCompany['name'] : 'Organisation Hierarchy');
$chartLogoUrl = $headerCompanyLogo ?? (SITE_URL . 'assets/image/crm_logo.png');
?>

<div class="row g-3">
    <div class="col-12">
        <div class="card shadow-sm border-0 org-print-card">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between flex-wrap gap-2 org-card-header-actions">
                <div class="d-flex align-items-center">
                    <div class="avatar-sm bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 36px; height: 36px;">
                        <i data-lucide="network" class="fs-18"></i>
                    </div>
                    <div>
                        <h6 class="fs-15 mb-0 fw-semibold">Company Organisation Structure</h6>
                        <p class="text-muted fs-12 mb-0" id="orgChartSummary">Loading company organization chart...</p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnRefreshChart" title="Refresh Chart">
                        <i data-lucide="refresh-cw" class="fs-14 align-middle me-1"></i> Refresh
                    </button>
                    <button type="button" class="btn btn-primary btn-sm" id="btnPrintChart" title="Print Organisation Chart">
                        <i data-lucide="printer" class="fs-14 align-middle me-1"></i> Print Chart
                    </button>
                </div>
            </div>
            
            <div class="card-body p-4 bg-light-subtle position-relative" style="min-height: 550px;">
                <!-- Company Logo pinned at Top-Right inside the Tree View Card -->
                <div class="position-absolute top-0 end-0 p-3 z-3 org-chart-body-logo">
                    <div class="bg-white p-2 rounded-3 shadow-sm border d-flex align-items-center justify-content-center">
                        <img src="<?= htmlspecialchars($chartLogoUrl) ?>" alt="Armor Fire" style="max-height: 48px; max-width: 160px; object-fit: contain;">
                    </div>
                </div>

                <!-- Loader -->
                <div id="orgChartLoader" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status" style="width: 2.5rem; height: 2.5rem;">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="text-muted small mt-2 mb-0">Loading organizational chart...</p>
                </div>

                <!-- Empty State -->
                <div id="orgChartEmpty" class="text-center py-5 d-none">
                    <i data-lucide="info" class="fs-32 text-muted mb-2"></i>
                    <p class="text-muted mb-0">No organizational structure found.</p>
                </div>

                <!-- Pure Tree View Container (Matching Team Person Style) -->
                <div id="orgChartWrapper" class="d-none org-chart-wrapper">
                    <div class="org-chart-tree d-flex justify-content-center">
                        <ul id="orgChartContainer"></ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include BASE_PATH . '/include/footer.php';
?>
<script>
    $(document).ready(function() {
        function getRoleClass(node) {
            if (node.is_company_root) {
                return 'role-company';
            }
            if (node.is_admin || node.order_by === 0 || (node.designation_name && node.designation_name.toLowerCase().includes('admin'))) {
                return 'role-admin';
            }
            let ord = parseInt(node.order_by);
            if (ord === 1) return 'role-md';
            if (ord === 2) return 'role-gm';
            if (ord === 3) return 'role-asm';
            if (ord === 4) return 'role-sales';

            let dname = (node.designation_name || '').toLowerCase();
            if (dname.includes('managing') || dname.includes('director')) return 'role-md';
            if (dname.includes('general')) return 'role-gm';
            if (dname.includes('area')) return 'role-asm';
            if (dname.includes('sales')) return 'role-sales';
            return 'role-default';
        }

        function renderChartNode(node) {
            if (!node) return '';
            
            let roleClass = getRoleClass(node);
            let displayDesig = node.is_company_root ? 'Headquarters' : (node.designation_name || 'Staff');
            let displayName = node.is_company_root ? 'Armor Fire' : (node.name || '-');
            
            let html = '<li>';
            html += '<div class="node-card ' + roleClass + '">';
            html += '  <div class="node-name">' + displayName + '</div>';
            html += '  <div class="node-desig" title="' + displayDesig + '">' + displayDesig + '</div>';
            html += '</div>';

            if (node.children && node.children.length > 0) {
                html += '<ul>';
                node.children.forEach(function(child) {
                    html += renderChartNode(child);
                });
                html += '</ul>';
            }
            html += '</li>';
            return html;
        }

        function loadOrganisationChart() {
            $('#orgChartLoader').removeClass('d-none');
            $('#orgChartWrapper').addClass('d-none');
            $('#orgChartEmpty').addClass('d-none');
            $('#orgChartContainer').empty();

            $.ajax({
                url: SITE_URL + 'admin/master/organisation-chart/ajax.php',
                type: 'GET',
                data: {
                    action: 'get_full_chart'
                },
                dataType: 'json',
                success: function(res) {
                    $('#orgChartLoader').addClass('d-none');
                    if (res.status && res.trees && res.trees.length > 0) {
                        $('#orgChartSummary').text('Total team members: ' + (res.total_users || 0));

                        let treeHtml = '';
                        res.trees.forEach(function(treeRoot) {
                            treeHtml += renderChartNode(treeRoot);
                        });
                        $('#orgChartContainer').html(treeHtml);
                        $('#orgChartWrapper').removeClass('d-none');

                        if (typeof lucide !== 'undefined' && lucide.createIcons) {
                            lucide.createIcons();
                        }
                    } else {
                        $('#orgChartSummary').text('No team members found.');
                        $('#orgChartEmpty').removeClass('d-none');
                    }
                },
                error: function() {
                    $('#orgChartLoader').addClass('d-none');
                    $('#orgChartEmpty').removeClass('d-none');
                    showToast('Failed to load organisation chart.', 'error');
                }
            });
        }

        $('#btnRefreshChart').on('click', function() {
            loadOrganisationChart();
        });

        $('#btnPrintChart').on('click', function() {
            window.print();
        });

        loadOrganisationChart();
    });
</script>
</body>

</html>
