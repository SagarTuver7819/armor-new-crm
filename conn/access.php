<?php

/**
 * Access control: one Admin with full access, everyone else through role_permissions.
 * Loaded by conn/helper.php, so every file that includes the helper is guarded.
 *
 * 'superadmin' is the old name of the Admin account and is still accepted so
 * the code keeps working before and after migration 20261225 is run.
 */
const ADMIN_USER_TYPES = ['admin', 'superadmin'];

/** Columns that must never leave the server through print / excel export. */
const PRIVATE_COLUMNS = ['password', 'app_key', 'app_key_expires_at', 'indiamart_api_key'];

/**
 * Logged-in user, read fresh from the DB once per request, so that a role
 * change or deactivation applies immediately without logging in again.
 */
function getCurrentUser(): ?array
{
    static $user = false;
    if ($user === false) {
        $userId = getCurrentUserId();
        $user = $userId > 0
            ? db_row("SELECT id, role_id, customer_id, user_type, status FROM users WHERE id = $userId AND status = 1 LIMIT 1")
            : null;
    }
    return $user ?: null;
}

function isAdminType($userType): bool
{
    return in_array((string)$userType, ADMIN_USER_TYPES, true);
}

/** Is the logged-in user the Admin? */
function isAdmin(): bool
{
    $user = getCurrentUser();
    return $user !== null && isAdminType($user['user_type']);
}

/** Is the given user ID the Admin account? */
function isAdminUserId(int $id): bool
{
    $row = db_row("SELECT user_type FROM users WHERE id = $id LIMIT 1");
    return $row && isAdminType($row['user_type']);
}

/** True when the user has at least one of the actions on at least one of the modules. */
function hasAnyPermission(array $modules, array $actions): bool
{
    foreach ($modules as $module) {
        foreach ($actions as $action) {
            if (hasPermission($module, $action)) {
                return true;
            }
        }
    }
    return false;
}

/** Stop an AJAX request. The extra keys keep DataTables happy. */
function denyJson(string $message, int $httpCode = 200): void
{
    http_response_code($httpCode);
    header('Content-Type: application/json');
    echo json_encode([
        'status'          => false,
        'message'         => $message,
        'draw'            => (int)($_POST['draw'] ?? 0),
        'recordsTotal'    => 0,
        'recordsFiltered' => 0,
        'data'            => []
    ]);
    exit;
}

/** Stop an AJAX request unless one of $modules grants one of $actions. */
function requirePermissionJson($modules, $actions): void
{
    if (!hasAnyPermission((array)$modules, (array)$actions)) {
        denyJson('Permission denied. You do not have permission for this action.');
    }
}

/**
 * Tables that the shared handlers (delete / status / position / print / excel)
 * may touch, and the module(s) whose permission is required. Anything else is refused.
 */
function tableModules(string $tbl): array
{
    $special = [
        'users'                    => ['team-person'],
        'roles'                    => ['teamrole'],
        'customer'                 => ['customer', 'channel-partner'],
        'channel_partner_customer' => ['channel-partner-customer'],
        'orders'                   => ['all-orders', 'channel-partner-order'],
    ];
    if (isset($special[$tbl])) {
        return $special[$tbl];
    }

    $sameName = [
        'banner', 'brand', 'category', 'city', 'company', 'company_type', 'complain', 'complain_category',
        'complain_sub_category', 'country', 'customer_type', 'department', 'designation',
        'dispatch_order_status', 'document_list', 'document_type', 'expense_category',
        'expense_sub_category', 'followup_reason', 'followup_status', 'followup_through',
        'industry_type', 'leave_request', 'leave_type', 'manage_expense', 'module', 'news',
        'payment_type', 'product', 'quotation', 'source_of_inquiry', 'state', 'sub_category', 'tax',
        'terms_condition', 'transport_by', 'transporter_detail', 'unit', 'user_type', 'variant',
        'visit_purpose', 'zone'
    ];
    return in_array($tbl, $sameName, true) ? [str_replace('_', '-', $tbl)] : [];
}

/** Module(s) that a single record belongs to; orders and customers are shared by two modules. */
function recordModules(string $tbl, int $id): array
{
    if ($tbl === 'orders') {
        $row = db_row("SELECT o.is_channel_partner AS o_cp, c.is_channel_partner AS c_cp FROM orders o LEFT JOIN customer c ON c.id = o.customer_id WHERE o.id = $id LIMIT 1");
        $isCp = $row && (!empty($row['o_cp']) || !empty($row['c_cp']));
        return $isCp ? ['all-orders', 'channel-partner-order'] : ['all-orders'];
    }
    if ($tbl === 'customer') {
        $row = db_row("SELECT is_channel_partner FROM customer WHERE id = $id LIMIT 1");
        return ($row && !empty($row['is_channel_partner'])) ? ['customer', 'channel-partner'] : ['customer'];
    }
    return tableModules($tbl);
}

/** Guard for the shared delete / status actions. */
function requireRecordPermission(string $tbl, int $id, string $action): void
{
    requirePermissionJson(recordModules($tbl, $id), $action);

    if ($tbl === 'users') {
        if (isAdminUserId($id)) {
            denyJson('The Admin user cannot be changed from here.');
        }
        if ($id === getCurrentUserId()) {
            denyJson('You cannot delete or deactivate your own user.');
        }
    }
    if ($tbl === 'roles') {
        $me = getCurrentUser();
        if (!isAdmin() && $id === (int)$me['role_id']) {
            denyJson('You cannot delete or deactivate your own role.');
        }
    }
}

/**
 * Guard for the shared print / excel handlers. Returns the module to use.
 * The table decides the permission, never the module name sent by the browser.
 */
function requireExportPermission(string $tbl, string $module, string $fields, string $action): string
{
    $allowed = tableModules($tbl);
    $module = str_replace('_', '-', $module);
    if (!in_array($module, $allowed, true)) {
        $module = $allowed[0] ?? '';
    }
    if ($module === '' || !hasPermission($module, $action)) {
        http_response_code(403);
        die('Permission denied.');
    }
    foreach (array_filter(array_map('trim', explode(',', $fields))) as $field) {
        $column = trim(explode(':', $field, 2)[0]);
        $parts = explode('.', $column);
        if (!preg_match('/^\w+(\.\w+)?$/', $column) || in_array(strtolower(end($parts)), PRIVATE_COLUMNS, true)) {
            http_response_code(400);
            die('Invalid field.');
        }
    }
    return $module;
}

/**
 * Runs for every request to admin/** and component/common.php:
 *  - nobody gets in without an active login
 *  - ajax / store / print files need a permission on the module of their folder
 * Pages (list.php, form.php ...) show their own "Access Denied" card through
 * checkPermissionOrDeny(), and individual write actions check adds / updates / deletes.
 */
function guardRequest(): void
{
    if (PHP_SAPI === 'cli') {
        return;
    }
    $base = strtolower(str_replace('\\', '/', (string)realpath(BASE_PATH))) . '/';
    $script = strtolower(str_replace('\\', '/', (string)realpath($_SERVER['SCRIPT_FILENAME'] ?? '')));
    if (!str_starts_with($script, $base)) {
        return;
    }
    $path = substr($script, strlen($base));
    if (!str_starts_with($path, 'admin/') && $path !== 'component/common.php') {
        return;
    }

    $file = basename($path);
    $isPage = in_array($file, ['list.php', 'form.php', 'index.php', 'setting.php', 'print.php'], true);

    if (getCurrentUser() === null) {
        if ($isPage) {
            header('Location: ' . SITE_URL . 'login');
            exit;
        }
        denyJson('Your session has expired. Please login again.', 401);
    }

    if (!in_array($file, ['ajax.php', 'ajax_action.php', 'store.php', 'print.php'], true)) {
        return;
    }

    $folder = basename(dirname($path));
    $modules = [$folder];
    if ($path === 'admin/channel-partner/customer/' . $file) {
        $modules = ['channel-partner-customer'];
    } elseif ($folder === 'company-logo-setup') {
        $modules = ['company'];
    } elseif ($path === 'admin/order-history/all-orders/ajax_action.php') {
        $modules[] = 'pending-receive-payment'; // that page receives payments through this file
    }

    if ($file === 'print.php') {
        if (!hasAnyPermission($modules, ['print'])) {
            http_response_code(403);
            die('Access Denied. You do not have permission to print this record.');
        }
        return;
    }

    if ($file === 'ajax.php') {
        $actions = ['views'];
    } elseif ($file === 'store.php' && !str_starts_with((string)($_GET['action'] ?? ''), 'get_')) {
        $actions = ['adds', 'updates'];
    } else {
        $actions = ['views', 'adds', 'updates']; // dropdown data for lists and forms
    }
    requirePermissionJson($modules, $actions);
}

guardRequest();
