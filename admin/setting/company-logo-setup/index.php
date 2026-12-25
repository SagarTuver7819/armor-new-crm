<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

$pageNm = 'Company Logo Setup';
$tbl = 'company_setting';

// Check permissions: allows admin or users with company permission
$isAdmin = isAdmin();
if (!$isAdmin && !hasPermission('company', 'views') && !hasPermission('company', 'updates')) {
    header("Location: " . SITE_URL . "login");
    exit;
}

// Fetch company settings details from company_setting table
$companySetting = db_row("SELECT * FROM company_setting ORDER BY id ASC LIMIT 1");
if (!$companySetting) {
    $companySetting = [
        'id'                      => 0,
        'company_name'            => '',
        'login_logo'              => '',
        'dashboard_logo'          => '',
        'approved_letterhead'     => '',
        'document_header_details' => '',
        'document_footer_details' => '',
        'bank_details'            => '',
    ];
}

// Fallback logic for logos
$defaultFallbackLogo = SITE_URL . 'assets/image/crm_logo.png';

// Helper to resolve companySetting image URL from uploads/system or uploads/company
function getSettingImageUrl($fileName) {
    if (empty($fileName)) return null;
    if (file_exists(BASE_PATH . '/uploads/system/' . $fileName)) {
        return SITE_URL . 'uploads/system/' . $fileName;
    }
    if (file_exists(BASE_PATH . '/uploads/company/' . $fileName)) {
        return SITE_URL . 'uploads/company/' . $fileName;
    }
    return null;
}

$loginLogoResolved = getSettingImageUrl($companySetting['login_logo'] ?? '');
$hasLoginLogo = !empty($loginLogoResolved);
$loginLogoUrl = $hasLoginLogo ? $loginLogoResolved : $defaultFallbackLogo;

$dashboardLogoResolved = getSettingImageUrl($companySetting['dashboard_logo'] ?? '');
$hasDashboardLogo = !empty($dashboardLogoResolved);
$dashboardLogoUrl = $hasDashboardLogo ? $dashboardLogoResolved : $defaultFallbackLogo;

$faviconResolved = getSettingImageUrl($companySetting['favicon'] ?? '');
$hasFavicon = !empty($faviconResolved);
$faviconUrl = $hasFavicon ? $faviconResolved : ($hasDashboardLogo ? $dashboardLogoUrl : $defaultFallbackLogo);

$letterheadResolved = getSettingImageUrl($companySetting['approved_letterhead'] ?? '');
$hasLetterhead = !empty($letterheadResolved);
$letterheadUrl = $hasLetterhead ? $letterheadResolved : '';

include BASE_PATH . '/include/header.php';

$breadcrumbType = 'form';
$customName = 'Company Logo Setup';
$parentUrl = SITE_URL;
include BASE_PATH . '/component/breadcrumb.php';
?>



<div class="setup-page-container">

    <!-- Form -->
    <form id="companyLogoSetupForm" enctype="multipart/form-data">

        <!-- Top Header Card -->
        <div class="setup-header-card">
            <div class="setup-header-icon">
                <i data-lucide="image"></i>
            </div>
            <div>
                <h1 class="setup-header-title">Company Logo Setup</h1>
                <p class="setup-header-subtitle">Login/Dashboard logos, approved letterhead, and document header & footer for all PDF prints.</p>
            </div>
        </div>

        <!-- 1. Company Name -->
        <div class="setup-card">
            <label class="setup-label" for="company_name">Company Name</label>
            <input type="text" 
                   name="company_name" 
                   id="company_name" 
                   class="setup-input w-100" 
                   placeholder="Enter Company Name" 
                   value="<?= htmlspecialchars($companySetting['company_name'] ?? '') ?>" 
                   required>
        </div>

        <!-- 2. Triple Logos Row: Login Page Logo, Dashboard Logo & Favicon -->
        <div class="row g-4 mb-4">
            
            <!-- 1: Login Page Logo -->
            <div class="col-lg-4 col-md-6">
                <div class="setup-card h-100">
                    <div class="setup-card-title">
                        <span class="icon-badge icon-badge-red">
                            <i data-lucide="log-in" style="width: 15px; height: 15px;"></i>
                        </span>
                        <span>Login Page Logo</span>
                    </div>
                    <div class="setup-card-desc">Shown on login / sign-in screen</div>

                    <!-- Preview -->
                    <div class="setup-preview-box" id="loginLogoPreviewWrapper">
                        <img src="<?= htmlspecialchars($loginLogoUrl) ?>" 
                             alt="Login Page Logo" 
                             id="loginLogoImg" 
                             class="setup-preview-img <?= $hasLoginLogo ? '' : 'setup-default-preview' ?>">
                    </div>

                    <!-- Upload Input -->
                    <label class="setup-label">Upload Login Logo</label>
                    <input type="file" 
                           name="login_logo" 
                           id="loginLogoFile" 
                           class="setup-file-input" 
                           accept="image/png, image/jpeg, image/jpg, image/webp, image/svg+xml, image/gif">
                    <div class="setup-note">JPG, PNG, GIF, WEBP, SVG — Max 2 MB</div>

                    <!-- Remove checkbox -->
                    <label class="setup-checkbox-label">
                        <input type="checkbox" 
                               name="remove_login_logo" 
                               id="removeLoginLogoChk" 
                               value="1" 
                               class="form-check-input mt-0">
                        <span>Remove login logo (use default)</span>
                    </label>
                </div>
            </div>

            <!-- 2: Dashboard Logo -->
            <div class="col-lg-4 col-md-6">
                <div class="setup-card h-100">
                    <div class="setup-card-title">
                        <span class="icon-badge icon-badge-red">
                            <i data-lucide="layout-dashboard" style="width: 15px; height: 15px;"></i>
                        </span>
                        <span>Dashboard Logo</span>
                    </div>
                    <div class="setup-card-desc">Shown in top header after login</div>

                    <!-- Preview -->
                    <div class="setup-preview-box" id="dashboardLogoPreviewWrapper">
                        <img src="<?= htmlspecialchars($dashboardLogoUrl) ?>" 
                             alt="Dashboard Logo" 
                             id="dashboardLogoImg" 
                             class="setup-preview-img <?= $hasDashboardLogo ? '' : 'setup-default-preview' ?>">
                    </div>

                    <!-- Upload Input -->
                    <label class="setup-label">Upload Dashboard Logo</label>
                    <input type="file" 
                           name="header_logo" 
                           id="dashboardLogoFile" 
                           class="setup-file-input" 
                           accept="image/png, image/jpeg, image/jpg, image/webp, image/svg+xml, image/gif">
                    <div class="setup-note">JPG, PNG, GIF, WEBP, SVG — Max 2 MB</div>

                    <!-- Remove checkbox -->
                    <label class="setup-checkbox-label">
                        <input type="checkbox" 
                               name="remove_dashboard_logo" 
                               id="removeDashboardLogoChk" 
                               value="1" 
                               class="form-check-input mt-0">
                        <span>Remove dashboard logo (use default)</span>
                    </label>
                </div>
            </div>

            <!-- 3: Favicon Logo -->
            <div class="col-lg-4 col-md-12">
                <div class="setup-card h-100">
                    <div class="setup-card-title">
                        <span class="icon-badge icon-badge-red">
                            <i data-lucide="bookmark" style="width: 15px; height: 15px;"></i>
                        </span>
                        <span>Favicon Icon</span>
                    </div>
                    <div class="setup-card-desc">Shown on browser tabs and bookmarks</div>

                    <!-- Preview -->
                    <div class="setup-preview-box" id="faviconPreviewWrapper">
                        <img src="<?= htmlspecialchars($faviconUrl) ?>" 
                             alt="Favicon Icon" 
                             id="faviconImg" 
                             class="setup-preview-img <?= $hasFavicon ? '' : 'setup-default-preview' ?>" 
                             style="max-height: 48px; max-width: 48px;">
                    </div>

                    <!-- Upload Input -->
                    <label class="setup-label">Upload Favicon Icon</label>
                    <input type="file" 
                           name="favicon" 
                           id="faviconFile" 
                           class="setup-file-input" 
                           accept="image/png, image/jpeg, image/jpg, image/webp, image/svg+xml, image/x-icon, image/vnd.microsoft.icon">
                    <div class="setup-note">PNG, ICO, SVG, WEBP — Recommended 32x32 or 64x64</div>

                    <!-- Remove checkbox -->
                    <label class="setup-checkbox-label">
                        <input type="checkbox" 
                               name="remove_favicon" 
                               id="removeFaviconChk" 
                               value="1" 
                               class="form-check-input mt-0">
                        <span>Remove favicon (use default)</span>
                    </label>
                </div>
            </div>

        </div>

        <!-- 5. Bank Details -->
        <div class="setup-card">
            <div class="setup-card-title">
                <span class="icon-badge icon-badge-rose">
                    <i data-lucide="credit-card" style="width: 15px; height: 15px;"></i>
                </span>
                <span>Bank Details</span>
            </div>
            <div class="setup-card-desc">Company bank account information for quotations, invoices and prints</div>

            <div>
                <label class="setup-label">Bank Information (Rich Text)</label>
                <div id="bank-editor" class="setup-editor-container">
                    <?= $companySetting['bank_details'] ?? '' ?>
                </div>
                <input type="hidden" name="bank_details" id="bank_details" value="<?= htmlspecialchars($companySetting['bank_details'] ?? '') ?>">
                <div class="setup-note">Format with bold labels, account number, IFSC code, branch, etc.</div>
            </div>
        </div>

        <!-- 3. Approved Letterhead -->
        <div class="setup-card">
            <div class="setup-card-title">
                <span class="icon-badge icon-badge-rose">
                    <i data-lucide="file-check" style="width: 15px; height: 15px;"></i>
                </span>
                <span>Approved Letterhead</span>
            </div>
            <div class="setup-card-desc">From Letterhead_Approved_Final — used on all print / PDF documents</div>

            <!-- Letterhead Preview Box -->
            <div class="setup-letterhead-box" id="letterheadPreviewWrapper">
                <?php if ($hasLetterhead): ?>
                    <img src="<?= htmlspecialchars($letterheadUrl) ?>" 
                         alt="Approved Letterhead Preview" 
                         id="letterheadImg" 
                         class="setup-letterhead-img">
                <?php else: ?>
                    <div class="setup-empty-preview" id="letterheadEmptyTxt">
                        <i data-lucide="file-text" style="width: 48px; height: 48px; stroke-width: 1.5; margin-bottom: 8px; color: #cbd5e1;"></i>
                        <div>No approved letterhead uploaded yet</div>
                        <small class="text-muted">Upload an A4 PNG/JPG letterhead to replace default header & footer in printouts.</small>
                    </div>
                    <img src="" alt="Approved Letterhead" id="letterheadImg" class="setup-letterhead-img d-none">
                <?php endif; ?>
            </div>

            <!-- Upload Input -->
            <label class="setup-label">Upload Letterhead Image</label>
            <input type="file" 
                   name="approved_letterhead" 
                   id="letterheadFile" 
                   class="setup-file-input" 
                   accept="image/png, image/jpeg, image/jpg, image/webp">
            <div class="setup-note">Full A4 PNG/JPG (transparent body preferred) — Max 5 MB. Applies to Offer / Appointment / Experience / Application / KPI / Canteen prints.</div>

            <!-- Remove checkbox -->
            <label class="setup-checkbox-label">
                <input type="checkbox" 
                       name="remove_letterhead" 
                       id="removeLetterheadChk" 
                       value="1" 
                       class="form-check-input mt-0">
                <span>Remove letterhead (fall back to logo + header/footer text)</span>
            </label>
        </div>

        <!-- 4. Document Header & Footer (fallback) -->
        <div class="setup-card">
            <div class="setup-card-title">
                <span class="icon-badge icon-badge-rose">
                    <i data-lucide="file-text" style="width: 15px; height: 15px;"></i>
                </span>
                <span>Document Header & Footer (fallback)</span>
            </div>
            <div class="setup-card-desc">Used only when letterhead image is not set</div>

            <!-- Header Details Textarea -->
            <div class="mb-4">
                <label class="setup-label" for="document_header_details">Header Details</label>
                <textarea name="document_header_details" 
                          id="document_header_details" 
                          rows="4" 
                          class="setup-textarea" 
                          placeholder="e.g.&#10;Plot / Address line&#10;City, State, PIN&#10;Phone • Email • GSTIN"><?= htmlspecialchars($companySetting['document_header_details'] ?? '') ?></textarea>
                <div class="setup-note">Appears under company name + logo when letterhead is off.</div>
            </div>

            <!-- Footer Details Textarea -->
            <div>
                <label class="setup-label" for="document_footer_details">Footer Details</label>
                <textarea name="document_footer_details" 
                          id="document_footer_details" 
                          rows="4" 
                          class="setup-textarea" 
                          placeholder="e.g.&#10;Registered Office: ...&#10;CIN / GST / Website"><?= htmlspecialchars($companySetting['document_footer_details'] ?? '') ?></textarea>
                <div class="setup-note">Appears at the bottom when letterhead is off.</div>
            </div>
        </div>

        <!-- Action Buttons: Save Settings & Cancel -->
        <div class="setup-actions">
            <button type="submit" class="btn-save-settings" id="btnSaveSettings">
                <i data-lucide="save" style="width: 16px; height: 16px;"></i>
                <span id="btnSaveText">Save Settings</span>
                <span id="btnSaveSpinner" class="spinner-border spinner-border-sm d-none"></span>
            </button>
            <a href="<?= SITE_URL ?>" class="btn-cancel-settings">Cancel</a>
        </div>

    </form>

</div>

<?php
include BASE_PATH . '/include/footer.php';
?>

<script>
$(document).ready(function() {
    // Re-initialize Lucide icons
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    const defaultFallbackLogo = "<?= $defaultFallbackLogo ?>";

    // 1. Live preview for Login Logo
    $('#loginLogoFile').on('change', function(e) {
        const file = this.files && this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(evt) {
                $('#loginLogoImg').attr('src', evt.target.result);
                $('#removeLoginLogoChk').prop('checked', false);
            };
            reader.readAsDataURL(file);
        }
    });

    $('#removeLoginLogoChk').on('change', function() {
        if ($(this).is(':checked')) {
            $('#loginLogoFile').val('');
            $('#loginLogoImg').attr('src', defaultFallbackLogo);
        }
    });

    // 2. Live preview for Dashboard Logo
    $('#dashboardLogoFile').on('change', function(e) {
        const file = this.files && this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(evt) {
                $('#dashboardLogoImg').attr('src', evt.target.result);
                $('#removeDashboardLogoChk').prop('checked', false);
            };
            reader.readAsDataURL(file);
        }
    });

    $('#removeDashboardLogoChk').on('change', function() {
        if ($(this).is(':checked')) {
            $('#dashboardLogoFile').val('');
            $('#dashboardLogoImg').attr('src', defaultFallbackLogo);
        }
    });

    // 3. Live preview for Favicon
    $('#faviconFile').on('change', function(e) {
        const file = this.files && this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(evt) {
                $('#faviconImg').attr('src', evt.target.result);
                $('#removeFaviconChk').prop('checked', false);
            };
            reader.readAsDataURL(file);
        }
    });

    $('#removeFaviconChk').on('change', function() {
        if ($(this).is(':checked')) {
            $('#faviconFile').val('');
            $('#faviconImg').attr('src', defaultFallbackLogo);
        }
    });

    // 4. Live preview for Letterhead
    $('#letterheadFile').on('change', function(e) {
        const file = this.files && this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(evt) {
                $('#letterheadEmptyTxt').addClass('d-none');
                $('#letterheadImg').attr('src', evt.target.result).removeClass('d-none');
                $('#removeLetterheadChk').prop('checked', false);
            };
            reader.readAsDataURL(file);
        }
    });

    $('#removeLetterheadChk').on('change', function() {
        if ($(this).is(':checked')) {
            $('#letterheadFile').val('');
            $('#letterheadImg').attr('src', '').addClass('d-none');
            $('#letterheadEmptyTxt').removeClass('d-none');
        }
    });

    // Setup Quill Editor for Bank Details
    let quillToolbarOptions = [
        [{ 'font': [] }, { 'size': [] }],
        ['bold', 'italic', 'underline', 'strike'],
        [{ 'color': [] }, { 'background': [] }],
        [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
        [{ 'list': 'ordered' }, { 'list': 'bullet' }],
        [{ 'align': [] }],
        ['clean']
    ];

    let bankQuill = null;
    let bankEditorEl = document.querySelector('#bank-editor');
    if (typeof Quill !== 'undefined' && bankEditorEl) {
        bankQuill = new Quill('#bank-editor', {
            theme: 'snow',
            modules: { toolbar: quillToolbarOptions }
        });
    }

    // 5. Form Submission via AJAX
    $('#companyLogoSetupForm').on('submit', function(e) {
        e.preventDefault();

        // Populate Quill HTML into hidden #bank_details
        if (bankQuill) {
            let html = bankQuill.root.innerHTML;
            if (bankQuill.getText().trim().length === 0 && !html.includes('<img')) {
                html = '';
            }
            $('#bank_details').val(html);
        }

        const $submitBtn = $('#btnSaveSettings');
        const $submitText = $('#btnSaveText');
        const $spinner = $('#btnSaveSpinner');

        $submitBtn.prop('disabled', true);
        $submitText.text('Saving...');
        $spinner.removeClass('d-none');

        const formData = new FormData(this);

        $.ajax({
            url: '<?= SITE_URL ?>admin/setting/company-logo-setup/store.php',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            dataType: 'json',
            success: function(res) {
                $submitBtn.prop('disabled', false);
                $submitText.text('Save Settings');
                $spinner.addClass('d-none');

                if (res.status) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: res.message || 'Settings saved successfully!',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            window.location.reload();
                        });
                    } else {
                        alert(res.message);
                        window.location.reload();
                    }
                } else {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: res.message || 'Failed to save settings.'
                        });
                    } else {
                        alert(res.message || 'Error occurred.');
                    }
                }
            },
            error: function(xhr, status, error) {
                $submitBtn.prop('disabled', false);
                $submitText.text('Save Settings');
                $spinner.addClass('d-none');

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Server communication error. Please try again.'
                    });
                } else {
                    alert('Server error: ' + error);
                }
            }
        });
    });
});
</script>
</body>
</html>
