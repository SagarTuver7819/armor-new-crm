<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$isWorkspacePage = true;
require_once __DIR__ . '/conn/db.php';
include 'include/header.php';

// Fetch Company Name from company table or fallback
$companyRow = db_row("SELECT name FROM company WHERE status = 1 ORDER BY id ASC LIMIT 1");
$companyDisplayName = !empty($companyRow['name']) ? strtoupper($companyRow['name']) : 'ARMOR STEEL INDUSTRIES PVT LTD';

// Icon and Color palette mapping for modules
$paletteList = [
    'w-icon-bg-blue',
    'w-icon-bg-rose',
    'w-icon-bg-teal',
    'w-icon-bg-amber',
    'w-icon-bg-indigo',
    'w-icon-bg-slate',
    'w-icon-bg-red',
    'w-icon-bg-orange',
    'w-icon-bg-purple',
    'w-icon-bg-cyan',
    'w-icon-bg-emerald',
    'w-icon-bg-dark'
];

// Resolve module icon directly from DB, fallback to name-based logic if empty
function getModuleLucideIcon($name, $currentIcon = '') {
    $currentIcon = trim($currentIcon);
    if (!empty($currentIcon) && $currentIcon !== 'ds' && $currentIcon !== 'circle') {
        return $currentIcon;
    }
    $lower = strtolower($name);
    if (strpos($lower, 'customer') !== false || strpos($lower, 'client') !== false) return 'users';
    if (strpos($lower, 'quotation') !== false) return 'file-text';
    if (strpos($lower, 'order') !== false) return 'shopping-bag';
    if (strpos($lower, 'vendor') !== false || strpos($lower, 'supplier') !== false) return 'truck';
    if (strpos($lower, 'purchase') !== false) return 'shopping-cart';
    if (strpos($lower, 'product') !== false || strpos($lower, 'item') !== false) return 'box';
    if (strpos($lower, 'hr') !== false || strpos($lower, 'team') !== false || strpos($lower, 'person') !== false) return 'users';
    if (strpos($lower, 'leave') !== false) return 'calendar-off';
    if (strpos($lower, 'expense') !== false || strpos($lower, 'payment') !== false) return 'receipt';
    if (strpos($lower, 'follow') !== false) return 'calendar-clock';
    if (strpos($lower, 'complain') !== false) return 'alert-circle';
    if (strpos($lower, 'report') !== false || strpos($lower, 'analytics') !== false) return 'bar-chart-3';
    if (strpos($lower, 'setting') !== false) return 'settings';
    if (strpos($lower, 'chat') !== false) return 'message-square';
    if (strpos($lower, 'utility') !== false) return 'wrench';
    if (strpos($lower, 'master') !== false) return 'database';
    if (strpos($lower, 'print') !== false) return 'printer';
    if (strpos($lower, 'channel') !== false) return 'network';
    return 'grid';
}

// Helper to create clean URL slug from module name
function makeModuleSlug($name) {
    $slug = strtolower(trim($name));
    $slug = str_replace('&', ' ', $slug);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    return trim($slug, '-');
}

// Special badge or subtext counts
$todayFollowupCount = (int)(db_row("SELECT COUNT(*) as cnt FROM followup WHERE DATE(followup_date) = CURDATE()")['cnt'] ?? 0);
$openComplainCount = (int)(db_row("SELECT COUNT(*) as cnt FROM complain WHERE status = 1")['cnt'] ?? 0);

// Check if user clicked on a module to see its sub-modules (by clean slug or menu_id)
$requestedSlug = isset($_GET['module_slug']) ? trim($_GET['module_slug']) : '';
$selectedMenuId = isset($_GET['menu_id']) ? (int)$_GET['menu_id'] : 0;
$activeParentModule = null;

if (!empty($requestedSlug)) {
    foreach ($menuTree as $mItem) {
        if (!empty($mItem['sub_menu']) && makeModuleSlug($mItem['name']) === $requestedSlug) {
            $activeParentModule = $mItem;
            break;
        }
    }
} elseif ($selectedMenuId > 0 && isset($menuTree[$selectedMenuId]) && !empty($menuTree[$selectedMenuId]['sub_menu'])) {
    $activeParentModule = $menuTree[$selectedMenuId];
}

// Organize Main Menu into Quick Modules and Reports
$quickModules = [];
$reportModules = [];
$paletteIndex = 0;

foreach ($menuTree as $mItem) {
    $mName = $mItem['name'];
    $mId   = $mItem['id'];
    $mIcon = getModuleLucideIcon($mName, $mItem['icon'] ?? '');
    $hasSub = !empty($mItem['sub_menu']);
    
    // Target route: if it has sub-items, click opens clean URL (e.g. SITE_URL . 'master')
    if ($hasSub) {
        $slug = makeModuleSlug($mName);
        $targetRoute = SITE_URL . $slug;
    } elseif (!empty($mItem['route']) && $mItem['route'] !== '/') {
        $targetRoute = SITE_URL . ltrim($mItem['route'], '/');
    } else {
        $targetRoute = SITE_URL . 'dashboard';
    }

    $colorClass = $paletteList[$paletteIndex % count($paletteList)];
    $paletteIndex++;

    $cardData = [
        'id'       => $mId,
        'name'     => $mName,
        'icon'     => $mIcon,
        'route'    => $targetRoute,
        'color'    => $colorClass,
        'has_sub'  => $hasSub,
        'sub_menu' => $mItem['sub_menu'] ?? []
    ];

    $lowerName = strtolower($mName);
    if (strpos($lowerName, 'report') !== false || strpos($lowerName, 'analysis') !== false) {
        $reportModules[] = $cardData;
    } else {
        $quickModules[] = $cardData;
    }
}
?>

<div class="workspace-dashboard-wrapper">
    <!-- Header: Company Name & Workspace Dashboard Title -->
    <div class="workspace-header">
        <?php if ($activeParentModule): ?>
            <a href="<?= SITE_URL ?>" class="workspace-back-btn">
                <i data-lucide="arrow-left" class="fs-16"></i>
                <span>Back</span>
            </a>
        <?php endif; ?>
        <h1 class="workspace-title"><?= htmlspecialchars($companyDisplayName) ?></h1>
        <p class="workspace-subtitle"><?= $activeParentModule ? htmlspecialchars(strtoupper($activeParentModule['name'])) . ' MODULES' : 'WORKSPACE DASHBOARD' ?></p>
    </div>

    <?php if ($activeParentModule): ?>
        <!-- SUB-MENU BOX GRID VIEW -->
        <div class="workspace-section">
            <div class="workspace-section-header">
                <h6 class="workspace-section-title"><?= htmlspecialchars(strtoupper($activeParentModule['name'])) ?> SUB-MODULES</h6>
                <div class="workspace-section-line"></div>
            </div>

            <div class="workspace-cards-grid">
                <?php 
                $subPaletteIndex = 0;
                foreach ($activeParentModule['sub_menu'] as $sub): 
                    $subRoute = !empty($sub['route']) && $sub['route'] !== '/' ? SITE_URL . ltrim($sub['route'], '/') : '#';
                    $subIcon = getModuleLucideIcon($sub['name'], $sub['icon'] ?? '');
                    $subColor = $paletteList[$subPaletteIndex % count($paletteList)];
                    $subPaletteIndex++;
                ?>
                    <a href="<?= $subRoute ?>" class="workspace-module-card" title="<?= htmlspecialchars($sub['name']) ?>">
                        <div class="workspace-module-icon-box <?= $subColor ?>">
                            <i data-lucide="<?= $subIcon ?>" class="fs-24"></i>
                        </div>
                        <span class="workspace-module-name"><?= htmlspecialchars($sub['name']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

    <?php else: ?>
        <!-- MAIN MENU BOX VIEW -->

        <!-- Section 1: Quick Modules -->
        <?php if (!empty($quickModules)): ?>
        <div class="workspace-section">
            <div class="workspace-section-header">
                <h6 class="workspace-section-title"><i data-lucide="layout-grid"></i>QUICK MODULES</h6>
                <div class="workspace-section-line"></div>
            </div>

            <div class="workspace-cards-grid">
                <?php foreach ($quickModules as $mod): ?>
                    <?php
                    $cardBadge = '';
                    $cardSubtext = '';
                    
                    $lower = strtolower($mod['name']);
                    if (strpos($lower, 'complain') !== false && $openComplainCount > 0) {
                        $cardBadge = '<span class="workspace-module-badge">' . $openComplainCount . '</span>';
                        $cardSubtext = '<span class="workspace-module-subtext">Open pending</span>';
                    } elseif (strpos($lower, 'follow') !== false && $todayFollowupCount > 0) {
                        $cardBadge = '<span class="workspace-module-badge">' . $todayFollowupCount . '</span>';
                        $cardSubtext = '<span class="workspace-module-subtext">Today due</span>';
                    }
                    ?>

                    <a href="<?= $mod['route'] ?>" class="workspace-module-card" title="<?= htmlspecialchars($mod['name']) ?>">
                        <?= $cardBadge ?>
                        <div class="workspace-module-icon-box <?= $mod['color'] ?>">
                            <i data-lucide="<?= $mod['icon'] ?>" class="fs-24"></i>
                        </div>
                        <span class="workspace-module-name"><?= htmlspecialchars($mod['name']) ?></span>
                        <?= $cardSubtext ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Section 2: Reports & Analytics -->
        <?php if (!empty($reportModules)): ?>
        <div class="workspace-section">
            <div class="workspace-section-header">
                <h6 class="workspace-section-title"><i data-lucide="pie-chart"></i>REPORTS &amp; ANALYTICS</h6>
                <div class="workspace-section-line"></div>
            </div>

            <div class="workspace-cards-grid">
                <?php foreach ($reportModules as $mod): ?>
                    <a href="<?= $mod['route'] ?>" class="workspace-module-card" title="<?= htmlspecialchars($mod['name']) ?>">
                        <div class="workspace-module-icon-box <?= $mod['color'] ?>">
                            <i data-lucide="<?= $mod['icon'] ?>" class="fs-24"></i>
                        </div>
                        <span class="workspace-module-name"><?= htmlspecialchars($mod['name']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

    <?php endif; ?>
</div>

<?php
include 'include/footer.php';
?>
