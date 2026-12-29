<?php
require_once __DIR__ . '/conn/db.php';
require_once __DIR__ . '/conn/dbqry.php';

// Login Logo: Check company_setting first (uploads/system), then Admin fallback
$loginLogoSrc = SITE_URL . 'assets/image/crm_logo.png';
$settingLogoRow = db_row("SELECT login_logo, dashboard_logo, favicon FROM company_setting ORDER BY id ASC LIMIT 1");
if (!empty($settingLogoRow['login_logo'])) {
    if (file_exists(BASE_PATH . '/uploads/system/' . $settingLogoRow['login_logo'])) {
        $loginLogoSrc = SITE_URL . 'uploads/system/' . $settingLogoRow['login_logo'];
    } elseif (file_exists(BASE_PATH . '/uploads/company/' . $settingLogoRow['login_logo'])) {
        $loginLogoSrc = SITE_URL . 'uploads/company/' . $settingLogoRow['login_logo'];
    }
} elseif (!empty($settingLogoRow['dashboard_logo'])) {
    if (file_exists(BASE_PATH . '/uploads/system/' . $settingLogoRow['dashboard_logo'])) {
        $loginLogoSrc = SITE_URL . 'uploads/system/' . $settingLogoRow['dashboard_logo'];
    } elseif (file_exists(BASE_PATH . '/uploads/company/' . $settingLogoRow['dashboard_logo'])) {
        $loginLogoSrc = SITE_URL . 'uploads/company/' . $settingLogoRow['dashboard_logo'];
    }
} else {
    $loginBranding = db_row("SELECT login_logo FROM users WHERE user_type IN ('admin', 'superadmin') AND login_logo IS NOT NULL ORDER BY id ASC LIMIT 1");
    if (!empty($loginBranding['login_logo']) && file_exists(BASE_PATH . '/uploads/system/' . $loginBranding['login_logo'])) {
        $loginLogoSrc = SITE_URL . 'uploads/system/' . $loginBranding['login_logo'];
    }
}

$faviconSrc = $loginLogoSrc;
if (!empty($settingLogoRow['favicon'])) {
    foreach (['system', 'company'] as $dir) {
        if (file_exists(BASE_PATH . "/uploads/$dir/" . $settingLogoRow['favicon'])) {
            $faviconSrc = SITE_URL . "uploads/$dir/" . $settingLogoRow['favicon'];
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login | Armor CRM</title>
  <link rel="icon" href="<?= htmlspecialchars($faviconSrc) ?>">
  <link href="<?= SITE_URL ?>assets/libs/sansation/sansation.css" rel="stylesheet">
  <link href="<?= SITE_URL ?>assets/libs/goldman/goldman.css?v=<?= @filemtime(BASE_PATH . '/assets/libs/goldman/goldman.css') ?>" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= SITE_URL ?>assets/css/login.css?v=<?= filemtime(BASE_PATH . '/assets/css/login.css') ?>">
</head>
<body>
<div class="bg-scene" aria-hidden="true">
        <div class="bg-orb one"></div>
        <div class="bg-orb two"></div>
        <div class="bg-orb three"></div>

        <i class="bg-icon slate gear-xl ri-settings-5-line"></i>
        <i class="bg-icon gear-md ri-settings-3-line"></i>
        <i class="bg-icon slate gear-sm ri-settings-5-line"></i>
        <i class="bg-icon flame-a ri-fire-line"></i>
        <i class="bg-icon flame-b ri-fire-line"></i>
        <i class="bg-icon slate drop-a ri-drop-line"></i>
        <i class="bg-icon slate drop-b ri-drop-line"></i>
        <i class="bg-icon shield ri-shield-flash-line"></i>
        <span class="bg-icon hydrant">
            <svg viewBox="0 0 70 96" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round">
                <rect x="31" y="4" width="8" height="6" rx="1"/>
                <path d="M18 26 Q35 4 52 26 Z"/>
                <rect x="20" y="26" width="30" height="56" rx="4"/>
                <rect x="6" y="40" width="14" height="14" rx="3"/>
                <rect x="50" y="40" width="14" height="14" rx="3"/>
                <circle cx="35" cy="47" r="4"/>
                <rect x="12" y="82" width="46" height="10" rx="3"/>
            </svg>
        </span>
        <span class="bg-icon extinguisher">
            <svg viewBox="0 0 46 92" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                <rect x="8" y="24" width="30" height="64" rx="13"/>
                <rect x="16" y="12" width="14" height="12" rx="2"/>
                <path d="M30 14 L42 8"/>
                <path d="M16 16 Q2 26 8 44"/>
                <rect x="14" y="44" width="18" height="18" rx="3"/>
            </svg>
        </span>
        <span class="bg-icon slate nut">
            <svg viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="3">
                <polygon points="20,2 36,11 36,29 20,38 4,29 4,11"/>
                <circle cx="20" cy="20" r="7"/>
            </svg>
        </span>

        <div class="factory">
            <span class="smoke"></span><span class="smoke s2"></span><span class="smoke s3"></span>
            <svg class="furnace" viewBox="0 0 170 130">
                <defs>
                    <linearGradient id="fireGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0" stop-color="#fde047"/>
                        <stop offset="0.55" stop-color="#f97316"/>
                        <stop offset="1" stop-color="#b91c1c"/>
                    </linearGradient>
                    <linearGradient id="moltenGrad" x1="0" y1="0" x2="1" y2="0">
                        <stop offset="0" stop-color="#fde68a"/>
                        <stop offset="1" stop-color="#f97316"/>
                    </linearGradient>
                </defs>
                <rect x="22" y="0" width="18" height="44" rx="2" fill="#64748b"/>
                <rect x="20" y="6" width="22" height="5" rx="1" fill="#475569"/>
                <rect x="6" y="38" width="104" height="88" rx="12" fill="#334155"/>
                <rect x="2" y="34" width="112" height="10" rx="4" fill="#475569"/>
                <path d="M6 58 H110 M6 80 H110 M6 104 H110" stroke="rgba(255,255,255,0.06)" stroke-width="2"/>
                <rect x="24" y="62" width="62" height="40" rx="8" fill="#1e293b"/>
                <rect class="mouth" x="29" y="67" width="52" height="30" rx="6" fill="url(#fireGrad)"/>
                <circle cx="98" cy="54" r="5" fill="#e2e8f0" stroke="#64748b" stroke-width="2"/>
                <path d="M108 72 L162 80 L162 88 L108 86 Z" fill="#475569"/>
                <path d="M110 76 L160 83 L160 86 L110 82 Z" fill="url(#moltenGrad)"/>
                <line x1="160" y1="88" x2="160" y2="128" stroke="rgba(249,115,22,0.25)" stroke-width="10" stroke-linecap="round"/>
                <line class="stream" x1="160" y1="88" x2="160" y2="128" stroke="#f97316" stroke-width="5" stroke-linecap="round"/>
            </svg>
            <span class="spark"></span><span class="spark k2"></span><span class="spark k3"></span><span class="spark k4"></span>

            <div class="belt"></div>
            <div class="lane">
                                <span class="item hot" style="--d: -0s">
                                        <svg viewBox="0 0 38 44">
                        <circle cx="19" cy="7" r="6" fill="none" stroke="#475569" stroke-width="2"/>
                        <rect x="18" y="12" width="2" height="9" fill="#475569"/>
                        <rect class="metal" x="1" y="24" width="7" height="18" rx="1.5" fill="#94a3b8" stroke="#64748b"/>
                        <rect class="metal" x="7" y="28" width="24" height="10" fill="#94a3b8" stroke="#64748b"/>
                        <rect class="metal" x="30" y="24" width="7" height="18" rx="1.5" fill="#94a3b8" stroke="#64748b"/>
                        <ellipse class="metal" cx="19" cy="31" rx="8" ry="11" fill="#94a3b8" stroke="#64748b"/>
                    </svg>
                                    </span>
                                <span class="item hot" style="--d: -3s">
                                        <svg viewBox="0 0 38 44">
                        <path class="metal" d="M10 13 Q19 1 28 13 Z" fill="#94a3b8" stroke="#64748b"/>
                        <rect class="metal" x="11" y="13" width="16" height="25" rx="2" fill="#94a3b8" stroke="#64748b"/>
                        <rect class="metal" x="4" y="19" width="7" height="8" rx="1.5" fill="#94a3b8" stroke="#64748b"/>
                        <rect class="metal" x="27" y="19" width="7" height="8" rx="1.5" fill="#94a3b8" stroke="#64748b"/>
                        <rect class="metal" x="8" y="38" width="22" height="6" rx="1.5" fill="#94a3b8" stroke="#64748b"/>
                    </svg>
                                    </span>
                                <span class="item" style="--d: -6s">
                                        <svg viewBox="0 0 38 44">
                        <path d="M15 9 Q6 14 9 26" fill="none" stroke="#1f2937" stroke-width="2" stroke-linecap="round"/>
                        <rect x="15" y="4" width="8" height="7" rx="1" fill="#334155"/>
                        <path d="M23 6 L31 2" stroke="#334155" stroke-width="2" stroke-linecap="round"/>
                        <rect x="11" y="10" width="16" height="34" rx="7" fill="#dc2626" stroke="#b91c1c"/>
                        <rect x="14" y="21" width="10" height="9" rx="1.5" fill="#fff" opacity="0.85"/>
                    </svg>
                                    </span>
                                <span class="item hot" style="--d: -9s">
                                        <svg viewBox="0 0 38 44">
                        <circle cx="19" cy="7" r="6" fill="none" stroke="#475569" stroke-width="2"/>
                        <rect x="18" y="12" width="2" height="9" fill="#475569"/>
                        <rect class="metal" x="1" y="24" width="7" height="18" rx="1.5" fill="#94a3b8" stroke="#64748b"/>
                        <rect class="metal" x="7" y="28" width="24" height="10" fill="#94a3b8" stroke="#64748b"/>
                        <rect class="metal" x="30" y="24" width="7" height="18" rx="1.5" fill="#94a3b8" stroke="#64748b"/>
                        <ellipse class="metal" cx="19" cy="31" rx="8" ry="11" fill="#94a3b8" stroke="#64748b"/>
                    </svg>
                                    </span>
                                <span class="item" style="--d: -12s">
                                        <svg viewBox="0 0 38 44">
                        <rect x="3" y="16" width="32" height="27" rx="2" fill="#d6a36a" stroke="#b07d45"/>
                        <rect x="16" y="16" width="6" height="27" fill="#f5deb3" opacity="0.7"/>
                        <path d="M3 16 L9 10 H29 L35 16" fill="#e2b77f" stroke="#b07d45"/>
                    </svg>
                                    </span>
                                <span class="item hot" style="--d: -15s">
                                        <svg viewBox="0 0 38 44">
                        <path class="metal" d="M10 13 Q19 1 28 13 Z" fill="#94a3b8" stroke="#64748b"/>
                        <rect class="metal" x="11" y="13" width="16" height="25" rx="2" fill="#94a3b8" stroke="#64748b"/>
                        <rect class="metal" x="4" y="19" width="7" height="8" rx="1.5" fill="#94a3b8" stroke="#64748b"/>
                        <rect class="metal" x="27" y="19" width="7" height="8" rx="1.5" fill="#94a3b8" stroke="#64748b"/>
                        <rect class="metal" x="8" y="38" width="22" height="6" rx="1.5" fill="#94a3b8" stroke="#64748b"/>
                    </svg>
                                    </span>
                            </div>

            <div class="qc-gate">
                <svg viewBox="0 0 66 96" width="66" height="96">
                    <path d="M6 96 V20 Q6 12 14 12 H52 Q60 12 60 20 V96" fill="none" stroke="#475569" stroke-width="6" stroke-linecap="round"/>
                    <rect x="18" y="0" width="30" height="14" rx="7" fill="#16a34a"/>
                    <text x="33" y="10.5" text-anchor="middle" font-size="9" font-weight="800" fill="#fff" font-family="Manrope, sans-serif">QC</text>
                    <circle class="lamp" cx="56" cy="5" r="3" fill="#22c55e"/>
                </svg>
                <span class="beam"></span>
            </div>

            <svg class="dispatch" viewBox="0 0 92 80">
                <rect x="1" y="41" width="40" height="38" rx="2" fill="#d6a36a" stroke="#b07d45"/>
                <rect x="18" y="41" width="6" height="38" fill="#f5deb3" opacity="0.7"/>
                <rect x="45" y="41" width="40" height="38" rx="2" fill="#d6a36a" stroke="#b07d45"/>
                <rect x="62" y="41" width="6" height="38" fill="#f5deb3" opacity="0.7"/>
                <rect x="23" y="3" width="40" height="38" rx="2" fill="#e2b77f" stroke="#b07d45"/>
                <rect x="40" y="3" width="6" height="38" fill="#f5deb3" opacity="0.7"/>
                <rect x="6" y="56" width="30" height="9" rx="2" fill="#fff" opacity="0.8"/>
                <text x="21" y="63" text-anchor="middle" font-size="6" font-weight="800" fill="#b91c1c" font-family="Manrope, sans-serif">DISPATCH</text>
            </svg>
        </div>
    </div>
<div class="login-container">
  <div class="corner-top-left"></div>
  <div class="corner-bottom-right"></div>
  <div class="command-hub-badge">Command Hub</div>

  <div class="logo-section">
    <span class="since-text">SINCE 2010</span>
    <img id="loginLogoImg" src="<?= htmlspecialchars($loginLogoSrc) ?>" alt="Logo">
  </div>

  <div class="title-section">
    <h1>CRM Portal</h1>
    <p>Engineered for Safety | Precision CRM Node</p>
  </div>

  <div class="armor-alert" id="loginAlert" role="alert"></div>

  <form class="login-form" id="loginForm" method="post" novalidate>
    <div class="form-group">
      <i class="ri-shield-user-line"></i>
      <input type="text" name="login" id="login" class="form-input" placeholder="Credential ID" aria-label="Email or username" autocomplete="username" required>
    </div>

    <div class="form-group">
      <i class="ri-lock-password-line"></i>
      <input type="password" name="password" id="password" class="form-input" placeholder="Encryption Key" aria-label="Password" autocomplete="current-password" required>
      <button type="button" class="toggle-password" id="togglePassword" aria-label="Show password"><i class="ri-eye-line"></i></button>
    </div>

    <button type="submit" class="login-btn" id="loginBtn">
      Validate &amp; Initiate Session
      <i class="ri-flashlight-fill"></i>
    </button>
  </form>

  <div class="footer-section">
    <p class="developed-by">Designed &amp; Developed By</p>
    <p class="company-name">
      <a href="https://www.oceaninfotech.co.in/" target="_blank" rel="noopener noreferrer">OCEAN INFOTECH</a>
    </p>
  </div>
</div>

<div class="login-loader" id="loginLoader" role="status" aria-live="polite" aria-hidden="true">
	<div class="loader-emblem">
		<span class="loader-ring"></span>
		<span class="loader-ring inner"></span>
		<span class="loader-ring dash"></span>
		<div class="loader-core">
			<img id="loaderLogoImg" src="<?= htmlspecialchars($loginLogoSrc) ?>" alt="">
		</div>
		<span class="loader-ember"></span><span class="loader-ember e2"></span><span class="loader-ember e3"></span><span class="loader-ember e4"></span>
	</div>
	<div>
		<div class="loader-title">Initiating Secure Session</div>
		<div class="loader-step" id="loaderStep">Verifying credentials…</div>
	</div>
	<div class="loader-bar"></div>
	<div class="loader-brand">Armor Fire · CRM Portal</div>
</div>

<script>
(function () {
  const SITE_URL = <?= json_encode(SITE_URL) ?>;
  const defaultLogo = <?= json_encode($loginLogoSrc) ?>;
  const form = document.getElementById('loginForm');
  const login = document.getElementById('login');
  const password = document.getElementById('password');
  const btn = document.getElementById('loginBtn');
  const alertBox = document.getElementById('loginAlert');
  const loader = document.getElementById('loginLoader');
  const stepEl = document.getElementById('loaderStep');
  const steps = [
    'Verifying credentials…',
    'Checking role & permissions…',
    'Loading CRM modules…',
    'Preparing your dashboard…'
  ];
  let stepTimer = null;

  function showError(message, field) {
    alertBox.textContent = message;
    alertBox.classList.add('show');
    if (field) field.focus();
  }

  function setLoading(on) {
    btn.disabled = on;
    loader.classList.toggle('show', on);
    loader.setAttribute('aria-hidden', on ? 'false' : 'true');
    clearInterval(stepTimer);
    if (!on) return;
    let i = 0;
    stepEl.textContent = steps[0];
    stepTimer = setInterval(function () {
      i = (i + 1) % steps.length;
      stepEl.style.opacity = 0;
      setTimeout(function () {
        stepEl.textContent = steps[i];
        stepEl.style.opacity = 1;
      }, 200);
    }, 900);
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (btn.disabled) return;
    alertBox.classList.remove('show');

    if (!login.value.trim()) return showError('Please enter your email or username.', login);
    if (!password.value.trim()) return showError('Please enter your password.', password);

    setLoading(true);
    fetch(SITE_URL + 'loginaction.php', { method: 'POST', body: new FormData(form) })
      .then(res => res.json())
      .then(res => {
        if (res.status === true) {
          // Keep the loader visible until the next page opens
          setTimeout(() => { window.location.href = res.redirect; }, 500);
        } else {
          setLoading(false);
          showError(res.message);
        }
      })
      .catch(err => {
        console.error(err);
        setLoading(false);
        showError('Something went wrong. Please try again.');
      });
  });

  // Reset the loader when returning with the browser Back button
  window.addEventListener('pageshow', e => { if (e.persisted) setLoading(false); });

  document.getElementById('togglePassword').addEventListener('click', function () {
    const show = password.type === 'password';
    password.type = show ? 'text' : 'password';
    this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    this.firstElementChild.className = show ? 'ri-eye-off-line' : 'ri-eye-line';
  });

  // Company logo detection based on the entered email/username
  let debounceTimer = null;
  let lastValue = '';

  function setLogo(src) {
    document.getElementById('loginLogoImg').src = src;
    document.getElementById('loaderLogoImg').src = src;
  }

  function checkLogo() {
    const value = login.value.trim();
    if (value === lastValue) return;
    lastValue = value;
    if (value.length < 3) return setLogo(defaultLogo);

    fetch(SITE_URL + 'get_login_logo.php?login=' + encodeURIComponent(value))
      .then(res => res.json())
      .then(data => {
        if (value === lastValue) setLogo(data && data.status === true && data.logo ? data.logo : defaultLogo);
      })
      .catch(() => setLogo(defaultLogo));
  }

  login.addEventListener('input', function () {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(checkLogo, 400);
  });
  login.addEventListener('blur', function () {
    clearTimeout(debounceTimer);
    checkLogo();
  });
  setTimeout(checkLogo, 300); // browser autofill
})();
</script>
</body>
</html>
