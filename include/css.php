<?php
require_once __DIR__ . '/../conn/db.php';
require_once __DIR__ . '/../conn/dbqry.php';

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// 1. Resolve Header Company Logo & Favicon if not already computed
if (!isset($headerCompanyLogo) || !isset($headerFavicon)) {
  $defaultCompanyLogo = SITE_URL . 'assets/image/crm_logo.png';
  $superBranding = db_row("SELECT header_logo, favicon FROM users WHERE user_type IN ('admin', 'superadmin') AND (header_logo IS NOT NULL OR favicon IS NOT NULL) ORDER BY id ASC LIMIT 1");
  if (!empty($superBranding['header_logo']) && file_exists(BASE_PATH . '/uploads/system/' . $superBranding['header_logo'])) {
    $defaultCompanyLogo = SITE_URL . 'uploads/system/' . $superBranding['header_logo'];
  }
  
  $defaultFavicon = $defaultCompanyLogo;
  if (!empty($superBranding['favicon']) && file_exists(BASE_PATH . '/uploads/system/' . $superBranding['favicon'])) {
    $defaultFavicon = SITE_URL . 'uploads/system/' . $superBranding['favicon'];
  }

  $calcLogo = $defaultCompanyLogo;
  $calcFavicon = $defaultFavicon;

  $resolveAsset = function($fileName) {
    if (empty($fileName)) return null;
    if (file_exists(BASE_PATH . '/uploads/system/' . $fileName)) {
      return SITE_URL . 'uploads/system/' . $fileName;
    }
    if (file_exists(BASE_PATH . '/uploads/company/' . $fileName)) {
      return SITE_URL . 'uploads/company/' . $fileName;
    }
    return null;
  };

  $settingFavRow = db_row("SELECT dashboard_logo, login_logo, favicon FROM company_setting ORDER BY id ASC LIMIT 1");
  $dashResolved = $resolveAsset($settingFavRow['dashboard_logo'] ?? '');
  $loginResolved = $resolveAsset($settingFavRow['login_logo'] ?? '');
  $faviconSettingResolved = $resolveAsset($settingFavRow['favicon'] ?? '');

  if (!empty($dashResolved)) {
    $calcLogo = $dashResolved;
  } elseif (!empty($loginResolved)) {
    $calcLogo = $loginResolved;
  } else {
    $compFavRow = db_row("SELECT header_image FROM company WHERE status = 1 ORDER BY id ASC LIMIT 1");
    $compHdr = $resolveAsset($compFavRow['header_image'] ?? '');
    if (!empty($compHdr)) {
      $calcLogo = $compHdr;
    }
  }

  if (!empty($faviconSettingResolved)) {
    $calcFavicon = $faviconSettingResolved;
  } elseif ($calcLogo !== $defaultCompanyLogo) {
    $calcFavicon = $calcLogo;
  } else {
    $calcFavicon = $defaultFavicon;
  }

  if (!isset($headerCompanyLogo)) {
    $headerCompanyLogo = $calcLogo;
  }
  if (!isset($headerFavicon)) {
    $headerFavicon = $calcFavicon;
  }
}

// 2. Fixed brand color (same as Armor ERP)
[$bR, $bG, $bB] = sscanf(APP_PRIMARY_COLOR, '#%02x%02x%02x');
$themeBrandColor = ['r' => $bR, 'g' => $bG, 'b' => $bB, 'hex' => APP_PRIMARY_COLOR, 'rgb' => "$bR, $bG, $bB"];
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light" data-sidebar-size="expanded" dir="ltr">
<meta http-equiv="content-type" content="text/html;charset=UTF-8" />

<head>
  <meta charset="UTF-8" />
  <meta name="hosting-provider" content="Netlify">
  <meta name="netlify-deploy" content="https://netlify.new/?utm_campaign=ai-legible&amp;utm_source=meta&amp;utm_medium=referral&amp;utm_id=4be51903-81f3-4958-9ebf-ad2cac13c711">
  <link rel="icon" type="image/svg+xml" href="<?= $headerFavicon ?>" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
  <title>Armor CRM</title>
  <meta name="description"
    content="Armore CRM">
  <meta name="keywords" content="Armore CRM">
  <meta name="author" content="Armore">

  <!-- Immediate Client-Side Theme Preload Script to Prevent Any Refresh Flash -->
  <script>
    (function() {
      try {
        // 1. Instantly apply dark / light mode before page starts rendering
        var savedTheme = localStorage.getItem('theme');
        var smartTheme = localStorage.getItem('smartTheme');
        var effectiveTheme = savedTheme || 'light';
        if (smartTheme === 'time') {
          var hr = new Date().getHours();
          effectiveTheme = (hr >= 6 && hr < 18) ? 'light' : 'dark';
        }
        if (effectiveTheme === 'dark') {
          document.documentElement.setAttribute('data-bs-theme', 'dark');
        } else {
          document.documentElement.setAttribute('data-bs-theme', 'light');
        }

        var savedSidebarTheme = localStorage.getItem('sidebarTheme');
        if (savedSidebarTheme && savedSidebarTheme !== 'default') {
          document.documentElement.setAttribute('data-sidebar-theme', savedSidebarTheme);
        }
        var savedHeaderTheme = localStorage.getItem('headerTheme');
        if (savedHeaderTheme && savedHeaderTheme !== 'default') {
          document.documentElement.setAttribute('data-header-theme', savedHeaderTheme);
        }
        var savedPreset = localStorage.getItem('themePreset');
        if (savedPreset && savedPreset !== 'default') {
          document.documentElement.setAttribute('data-theme-preset', savedPreset);
        }

        // 2. Fixed brand color, also read by the print pages
        localStorage.setItem('armor_last_logo_color', <?= json_encode(json_encode(['rgb' => ['r' => $bR, 'g' => $bG, 'b' => $bB], 'hex' => APP_PRIMARY_COLOR])) ?>);
      } catch (err) {}
    })();
  </script>

  <link href="<?= SITE_URL ?>assets/libs/sansation/sansation.css"
    rel="stylesheet">
  <!-- System font: Goldman (same as Armor ERP), Sansation as fallback -->
  <link rel="stylesheet" href="<?= SITE_URL ?>assets/libs/goldman/goldman.css?v=<?= @filemtime(BASE_PATH . '/assets/libs/goldman/goldman.css') ?>">
  <link rel="stylesheet" href="<?= SITE_URL ?>assets/css/index.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>assets/css/data-tables.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>assets/css/form-select.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>assets/css/flatpickr.css">
  <link rel="stylesheet" href="<?= SITE_URL ?>assets/css/app.css?v=<?= filemtime(BASE_PATH . '/assets/css/app.css') ?>">
  <link rel="stylesheet" href="<?= SITE_URL ?>assets/css/custom.css?v=<?= file_exists(BASE_PATH . '/assets/css/custom.css') ? filemtime(BASE_PATH . '/assets/css/custom.css') : time() ?>">
  <link rel="stylesheet" href="<?= SITE_URL ?>assets/css/erp-theme.css?v=<?= @filemtime(BASE_PATH . '/assets/css/erp-theme.css') ?>">
<?php if (!empty($themeBrandColor['hex'])): 
  $bHex = $themeBrandColor['hex'];
  $bRgb = $themeBrandColor['rgb'];
  $r = $themeBrandColor['r'];
  $g = $themeBrandColor['g'];
  $b = $themeBrandColor['b'];
?>
  <!-- Dynamic Theme Color based on Header Logo (Server-Rendered for 0ms delay) -->
  <style id="dynamic-logo-theme-vars">
    :root,
    [data-bs-theme=light] {
      --bs-primary: <?= $bHex ?> !important;
      --bs-primary-rgb: <?= $bRgb ?> !important;
      --bs-link-color: <?= $bHex ?> !important;
      --bs-link-hover-color: rgb(<?= round($r * 0.85) ?>, <?= round($g * 0.85) ?>, <?= round($b * 0.85) ?>) !important;
      --bs-primary-bg-subtle: rgba(<?= $bRgb ?>, 0.12) !important;
      --bs-primary-border-subtle: rgba(<?= $bRgb ?>, 0.35) !important;
      --bs-focus-ring-color: rgba(<?= $bRgb ?>, 0.25) !important;
    }
    [data-bs-theme=dark] {
      --bs-primary: <?= $bHex ?> !important;
      --bs-primary-rgb: <?= $bRgb ?> !important;
      --bs-link-color: <?= $bHex ?> !important;
      --bs-primary-bg-subtle: rgba(<?= $bRgb ?>, 0.2) !important;
      --bs-primary-border-subtle: rgba(<?= $bRgb ?>, 0.45) !important;
    }
    .btn-primary {
      --bs-btn-bg: <?= $bHex ?> !important;
      --bs-btn-border-color: <?= $bHex ?> !important;
      --bs-btn-hover-bg: rgb(<?= round($r * 0.85) ?>, <?= round($g * 0.85) ?>, <?= round($b * 0.85) ?>) !important;
      --bs-btn-hover-border-color: rgb(<?= round($r * 0.8) ?>, <?= round($g * 0.8) ?>, <?= round($b * 0.8) ?>) !important;
      --bs-btn-active-bg: rgb(<?= round($r * 0.75) ?>, <?= round($g * 0.75) ?>, <?= round($b * 0.75) ?>) !important;
      --bs-btn-disabled-bg: <?= $bHex ?> !important;
      --bs-btn-disabled-border-color: <?= $bHex ?> !important;
    }
    .btn-outline-primary {
      --bs-btn-color: <?= $bHex ?> !important;
      --bs-btn-border-color: <?= $bHex ?> !important;
      --bs-btn-hover-bg: <?= $bHex ?> !important;
      --bs-btn-hover-border-color: <?= $bHex ?> !important;
      --bs-btn-active-bg: <?= $bHex ?> !important;
      --bs-btn-active-border-color: <?= $bHex ?> !important;
    }
    .text-primary {
      color: <?= $bHex ?> !important;
    }
    .bg-primary {
      background-color: <?= $bHex ?> !important;
    }
    .border-primary {
      border-color: <?= $bHex ?> !important;
    }
    .horizontal-menu .nav-item .nav-link.active,
    .horizontal-menu .nav-item .nav-link[aria-expanded=true] {
      color: #fff !important;
      background-color: <?= $bHex ?> !important;
    }
    .horizontal-menu .nav-item .nav-link.active .nav-text,
    .horizontal-menu .nav-item .nav-link[aria-expanded=true] .nav-text {
      color: #fff !important;
    }
    .horizontal-menu .nav-item .nav-link.active i,
    .horizontal-menu .nav-item .nav-link.active [data-lucide],
    .horizontal-menu .nav-item .nav-link[aria-expanded=true] i,
    .horizontal-menu .nav-item .nav-link[aria-expanded=true] [data-lucide] {
      color: #fff !important;
    }
    .form-check-input:checked {
      background-color: <?= $bHex ?> !important;
      border-color: <?= $bHex ?> !important;
    }
    .form-check-input:focus {
      border-color: <?= $bHex ?> !important;
      box-shadow: 0 0 0 0.25rem rgba(<?= $bRgb ?>, 0.25) !important;
    }
    .page-item.active .page-link {
      background-color: <?= $bHex ?> !important;
      border-color: <?= $bHex ?> !important;
    }
    .module-card.selected-highlight {
      background-color: <?= $bHex ?> !important;
      border-color: <?= $bHex ?> !important;
      box-shadow: 0 3px 8px rgba(<?= $bRgb ?>, 0.4) !important;
    }
  </style>
<?php endif; ?>
</head>