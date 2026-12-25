<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
require_once __DIR__ . '/../conn/db.php';
if (empty($_SESSION)) {
  header("Location: " . SITE_URL . "login");
  exit;
}
require_once __DIR__ . '/../conn/dbqry.php';
require_once __DIR__ . '/../conn/helper.php';

$msql = "SELECT * FROM module WHERE status = 1 ORDER BY order_by ASC, id ASC";
$mres = db_rows($msql);

// Validate active user session against database
$headerUserId = (int)($_SESSION['user_id'] ?? 0);
$headerUser = null;
if ($headerUserId > 0) {
  $headerUser = db_row("SELECT id, name, username, email, user_type, status, profile_img FROM users WHERE id = $headerUserId LIMIT 1");
}

// If user does not exist in DB anymore or status is inactive, destroy session immediately
if (!$headerUser || (isset($headerUser['status']) && (int)$headerUser['status'] !== 1)) {
  session_unset();
  session_destroy();
  header("Location: " . SITE_URL . "login");
  exit;
}

$headerCompanySetting = db_row("SELECT dashboard_logo, login_logo, favicon FROM company_setting ORDER BY id ASC LIMIT 1");
$headerCompany = db_row("SELECT id, name, status, header_image FROM company WHERE status = 1 ORDER BY id ASC LIMIT 1");

// User Profile Image (with default fallback)
$defaultUserAvatar = SITE_URL . 'assets/images/user-8.jpg';
$headerUserProfileImg = $defaultUserAvatar;
if (!empty($headerUser['profile_img']) && file_exists(BASE_PATH . '/uploads/profile/' . $headerUser['profile_img'])) {
  $headerUserProfileImg = SITE_URL . 'uploads/profile/' . $headerUser['profile_img'];
}

// Fetch Admin Branding (System logos fallback)
$adminBranding = db_row("SELECT header_logo, favicon FROM users WHERE user_type IN ('admin', 'superadmin') AND (header_logo IS NOT NULL OR favicon IS NOT NULL) ORDER BY id ASC LIMIT 1");

// Company Header Logo (with default fallback)
$defaultCompanyLogo = SITE_URL . 'assets/image/crm_logo.png';
if (!empty($adminBranding['header_logo']) && file_exists(BASE_PATH . '/uploads/system/' . $adminBranding['header_logo'])) {
  $defaultCompanyLogo = SITE_URL . 'uploads/system/' . $adminBranding['header_logo'];
}

// Helper function to resolve logo path from uploads/system or uploads/company
$resolveLogoUrl = function($fileName) {
  if (empty($fileName)) return null;
  if (file_exists(BASE_PATH . '/uploads/system/' . $fileName)) {
    return SITE_URL . 'uploads/system/' . $fileName;
  }
  if (file_exists(BASE_PATH . '/uploads/company/' . $fileName)) {
    return SITE_URL . 'uploads/company/' . $fileName;
  }
  return null;
};

$headerCompanyLogo = $defaultCompanyLogo;
$dashLogoResolved = $resolveLogoUrl($headerCompanySetting['dashboard_logo'] ?? '');
$loginLogoResolved = $resolveLogoUrl($headerCompanySetting['login_logo'] ?? '');
$compHeaderResolved = $resolveLogoUrl($headerCompany['header_image'] ?? '');

if (!empty($dashLogoResolved)) {
  $headerCompanyLogo = $dashLogoResolved;
} elseif (!empty($compHeaderResolved)) {
  $headerCompanyLogo = $compHeaderResolved;
} elseif (!empty($loginLogoResolved)) {
  $headerCompanyLogo = $loginLogoResolved;
} else {
  $headerCompanyLogo = $defaultCompanyLogo;
}

// Company Favicon (with default fallback)
$defaultFavicon = $defaultCompanyLogo;
if (!empty($adminBranding['favicon']) && file_exists(BASE_PATH . '/uploads/system/' . $adminBranding['favicon'])) {
  $defaultFavicon = SITE_URL . 'uploads/system/' . $adminBranding['favicon'];
}

$headerFavicon = $defaultFavicon;
$faviconResolved = $resolveLogoUrl($headerCompanySetting['favicon'] ?? '');

if (!empty($faviconResolved)) {
  $headerFavicon = $faviconResolved;
} elseif (!empty($dashLogoResolved)) {
  $headerFavicon = $dashLogoResolved;
} elseif (!empty($compHeaderResolved)) {
  $headerFavicon = $compHeaderResolved;
} else {
  $headerFavicon = $defaultFavicon;
}

$isAdmin = isAdmin();
$allowedModules = null; 

if (!$isAdmin) {
  $rolePermissions = getUserRolePermissions();

  $allowedModules = [];
  foreach ($rolePermissions as $mId => $perm) {
    if (!empty($perm['views'])) {
      $allowedModules[] = (int)$mId;
    }
  }
}

$menuTree = [];

foreach ($mres as $menu) {
  if ((int)$menu['parent_id'] === 0) {
    if (!$isAdmin && $allowedModules !== null) {
      $parentAllowed = in_array((int)$menu['id'], $allowedModules, true);
      if (!$parentAllowed) {
        $hasAllowedChild = false;
        foreach ($mres as $child) {
          if ((int)$child['parent_id'] === (int)$menu['id'] && in_array((int)$child['id'], $allowedModules, true)) {
            $hasAllowedChild = true;
            break;
          }
        }
        if (!$hasAllowedChild) {
          continue; 
        }
      }
    }
    $menuTree[$menu['id']] = [
      'id'       => $menu['id'],
      'name'     => $menu['name'],
      'icon'     => $menu['icon'],
      'route'    => $menu['route'],
      'sub_menu' => []
    ];
  }
}

foreach ($mres as $menu) {
  if ((int)$menu['parent_id'] !== 0) {
    $parentId = (int)$menu['parent_id'];
    if (!isset($menuTree[$parentId])) {
      continue; 
    }
    if (!$isAdmin && $allowedModules !== null) {
      if (!in_array((int)$menu['id'], $allowedModules, true)) {
        continue;
      }
    }
    $menuTree[$parentId]['sub_menu'][] = $menu;
  }
}

foreach ($menuTree as $key => $item) {
  if (!$isAdmin && $allowedModules !== null) {
    $isDirectlyAllowed = in_array((int)$item['id'], $allowedModules, true);
    if (!$isDirectlyAllowed && empty($item['sub_menu'])) {
      unset($menuTree[$key]);
    }
  }
}

// Prepare searchable menu list for Header Search
$searchableMenus = [];
foreach ($menuTree as $mItem) {
  if (!empty($mItem['sub_menu'])) {
    foreach ($mItem['sub_menu'] as $sub) {
      $searchableMenus[] = [
        'name'   => $sub['name'],
        'parent' => $mItem['name'],
        'route'  => SITE_URL . ltrim($sub['route'], '/'),
        'icon'   => $sub['icon'] ?? $mItem['icon'] ?? 'circle'
      ];
    }
  } else {
    $searchableMenus[] = [
      'name'   => $mItem['name'],
      'parent' => '',
      'route'  => SITE_URL . ltrim($mItem['route'], '/'),
      'icon'   => $mItem['icon'] ?? 'circle'
    ];
  }
}

if ($isAdmin) {
  $superMenus = [
    ['name' => 'Module', 'parent' => '', 'route' => SITE_URL . 'module', 'icon' => 'box'],
  ];
  foreach ($superMenus as $sm) {
    $searchableMenus[] = $sm;
  }
}

$headerDisplayName = !empty($headerUser['name']) ? $headerUser['name'] : ($_SESSION['name'] ?? ($_SESSION['username'] ?? 'User'));

include BASE_PATH . '/include/css.php';
?>
<script>
  window.HEADER_SEARCH_MENUS = <?= json_encode($searchableMenus, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>

<body class="<?= !empty($isWorkspacePage) ? 'workspace-landing-body' : '' ?>">
  <div class="main-wrapper">
    <div class="content-wrapper">

      <header class="header">
        <div class="d-flex align-items-center">
          <button
            id="sidebar-toggler"
            class="btn btn-icon btn-light me-3 d-lg-none"
            type="button">
            <i data-lucide="menu"></i>
          </button>

          <a href="<?= SITE_URL ?>"><img src="<?= $headerCompanyLogo ?>" alt="Logo" class="logo"></a>
        </div>

        <!-- Header Middle: Search Bar & Live User/Date/Time Info -->
        <div class="header-center-section d-flex align-items-center flex-grow-1 mx-3 gap-3">
          <!-- Menu Search Box -->
          <div class="header-search-wrapper position-relative">
            <div class="input-group header-search-input-group">
              <span class="input-group-text bg-transparent border-end-0 text-muted ps-3 pe-2">
                <i data-lucide="search" class="fs-16"></i>
              </span>
              <input 
                type="text" 
                id="headerMenuSearchInput" 
                class="form-control border-start-0 border-end-0 ps-1 pe-2 shadow-none" 
                placeholder="Search menu (type 3+ chars)..." 
                autocomplete="off">
              <span class="input-group-text bg-transparent border-start-0 text-muted pe-3 ps-1 header-search-clear-btn" id="headerSearchClearBtn">
                <i data-lucide="x" class="fs-15"></i>
              </span>
            </div>

            <!-- Search Results Dropdown -->
            <div id="headerSearchResults" class="header-search-dropdown shadow-lg border rounded-3 p-2 bg-white">
              <!-- Dynamic items injected here via JS -->
            </div>
          </div>

          <!-- Time, Day and Logged-in User (same as Armor ERP) -->
          <div class="header-user-meta ms-auto d-none d-md-flex align-items-center">
            <div class="erp-meta-pill">
              <span class="erp-meta-item">
                <span class="erp-meta-ico erp-meta-time"><i data-lucide="clock"></i></span>
                <span class="erp-meta-txt"><span class="erp-meta-label">Time : </span><b id="headerLiveClock"><?= date('h:i:s A') ?></b></span>
              </span>
              <span class="erp-meta-item erp-meta-hide-md">
                <span class="erp-meta-ico erp-meta-day"><i data-lucide="calendar"></i></span>
                <span class="erp-meta-txt"><span class="erp-meta-label">Day : </span><b id="headerLiveDate"><?= date('l, d M Y') ?></b></span>
              </span>
              <span class="erp-meta-item">
                <span class="erp-meta-ico erp-meta-user"><i data-lucide="user-check"></i></span>
                <span class="erp-meta-txt"><span class="erp-meta-label">Logged in as : </span><b title="<?= htmlspecialchars($headerDisplayName) ?>"><?= htmlspecialchars($headerDisplayName) ?></b></span>
              </span>
            </div>
          </div>
        </div>

        <div class="d-flex align-items-center gap-3">
          <button id="theme-switcher" class="btn btn-icon btn-light rounded-circle">
            <i data-lucide="moon" class="fs-20"></i>
          </button>

          <div class="dropdown dropup">
            <button class="btn btn-light rounded-circle p-0 avatar avatar-md" data-bs-toggle="dropdown">
              <a href="<?= SITE_URL ?>"><img src="<?= $headerUserProfileImg ?>" alt="User" class="rounded-circle w-100 h-100" style="object-fit: cover;"></a>
            </button>
            <ul class="dropdown-menu setting_dropdown w-100 shadow-lg border mb-2 pb-0 pt-2 rounded-3">
              <li><a class='dropdown-item' href='javascript:void(0)'><i data-lucide="user" class="me-2 fs-16"></i>Current User : <?php echo $_SESSION['username'] ?? '' ?></a></li>
              <li><a class='dropdown-item' href='<?= SITE_URL ?>'><i data-lucide="star" class="me-2 fs-16"></i>Special Permission</a></li>
              <li><a class='dropdown-item' href='<?= SITE_URL ?>profile'><i data-lucide="user" class="me-2 fs-16"></i> Profile</a></li>
              <li><a class='dropdown-item' href='<?= SITE_URL ?>company-logo-setup'><i data-lucide="image" class="me-2 fs-16"></i> Company Setup</a></li>
              <li><a class="dropdown-item" href="<?= SITE_URL ?>"><i data-lucide="phone" class="me-2 fs-16"></i> Web Apis</a></li>
              <li><a class="dropdown-item" href="<?= SITE_URL ?>"><i data-lucide="server" class="me-2 fs-16"></i> Application Info</a></li>
              <li><a class='dropdown-item' href='<?= SITE_URL ?>'><i data-lucide="info" class="me-2 fs-16"></i> Blocked IP</a></li>
              <li><a class="dropdown-item" href="<?= SITE_URL ?>"><i data-lucide="database" class="me-2 fs-16"></i> Database Backup</a></li>
              <li><a class='dropdown-item' href='<?= SITE_URL ?>'><i data-lucide="key" class="me-2 fs-16"></i> Encrypted Key</a></li>
              <li>
                <hr class="dropdown-divider">
              </li>
              <li><a class="dropdown-item text-danger" href="<?= SITE_URL ?>logout"><i data-lucide="log-out" class="me-2 fs-16"></i> Logout</a>
              </li>
            </ul>
          </div>
        </div>
      </header>

      <!-- Mobile Menu -->
      <div class="offcanvas offcanvas-start" tabindex="-1" id="mobileMenu"
        aria-labelledby="mobileMenuLabel">
        <div class="offcanvas-header border-bottom">
            <a href="<?= SITE_URL ?>"><img src="<?= $headerCompanyLogo ?>" alt="Logo" class="logo"></a>
          <button type="button"
            class="btn-close"
            data-bs-dismiss="offcanvas"
            aria-label="Close">
          </button>
        </div>
        <div class="offcanvas-body p-0">
          <div class="list-group list-group-flush">
            <?php foreach ($menuTree as $menu): ?>
              <?php if (!empty($menu['sub_menu'])): ?>
                <div>
                  <button class="list-group-item list-group-item-action w-100 d-flex justify-content-between align-items-center py-3"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#mobiledashboardMenu<?= $menu['id'] ?>">
                    <span><?= htmlspecialchars($menu['name']) ?></span>
                    <i data-lucide="chevron-down"></i>
                  </button>
                  <div class="collapse" id="mobiledashboardMenu<?= $menu['id'] ?>">
                    <?php foreach ($menu['sub_menu'] as $subMenu): ?>
                      <a href="<?= SITE_URL . '' . $subMenu['route'] ?>" class="list-group-item list-group-item-action ps-5"><?= htmlspecialchars($subMenu['name']) ?></a>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php else: ?>
                <a href="<?= SITE_URL . '' . $menu['route'] ?>" class="list-group-item list-group-item-action py-3"><?= htmlspecialchars($menu['name']) ?></a>
              <?php endif; ?>
            <?php endforeach; ?>
            <?php
            if (isAdmin()) 
            {
            ?>
              <a href="<?= SITE_URL ?>module" class="list-group-item list-group-item-action py-3">Module</a>
            <?php 
            } ?>
          </div>
        </div>
      </div>
      <?php if (empty($isWorkspacePage)): ?>
      <div class="horizontal-menu bg-white border-bottom shadow-sm d-none d-lg-block mb-3">
        <div class="container-fluid">
          <nav class="navbar navbar-expand-lg navbar-light p-0">
            <div class="collapse navbar-collapse" id="horizontalMenuCollapse">
              <ul class="navbar-nav justify-content-center w-100 gap-2">

                <?php foreach ($menuTree as $menu): ?>
                  <?php if (!empty($menu['sub_menu'])): ?>
                    <li class="nav-item dropdown">
                      <a
                        class="nav-link dropdown-toggle d-flex align-items-center gap-2"
                        href="#"
                        id="menuDropdown<?= $menu['id'] ?>"
                        role="button"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">
                        <span class="nav-text">
                          <?= htmlspecialchars($menu['name']) ?>
                        </span>
                      </a>
                      <ul
                        class="dropdown-menu shadow-lg border-0 mt-0 sidebar-submenu"
                        aria-labelledby="menuDropdown<?= $menu['id'] ?>">
                        <?php foreach ($menu['sub_menu'] as $subMenu): ?>
                          <li>
                            <a
                              class="dropdown-item sub-link"
                              href="<?= SITE_URL . '' . $subMenu['route'] ?>">
                              <?= htmlspecialchars($subMenu['name']) ?>
                            </a>
                          </li>
                        <?php endforeach; ?>
                      </ul>
                    </li>
                  <?php else: ?>
                    <li class="nav-item">
                      <a class="nav-link" href="<?= SITE_URL . '' . $menu['route'] ?>">
                        <span class="nav-text">
                          <?= htmlspecialchars($menu['name']) ?>
                        </span>
                      </a>
                    </li>
                  <?php endif; ?>
                <?php endforeach; ?>
                <?php 
                  if (isAdmin()) 
                  {
                     ?>
                    <li class="nav-item">
                      <a class="nav-link" href="<?= SITE_URL ?>module">
                        <span class="nav-text">Module</span>
                      </a>
                    </li>
                     <?php 
                  }
                ?>
                
              </ul>
            </div>
          </nav>
        </div>
      </div>
      <?php endif; // End check for !empty($isWorkspacePage) ?>

      <main class="page-content">