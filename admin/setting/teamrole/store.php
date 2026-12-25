<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

// Custom action: Save role permissions
if (isset($_POST['action']) && $_POST['action'] == 'add_permission') {
    header('Content-Type: application/json');
    try {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $permissions = $_POST['permissions'] ?? [];

        requirePermissionJson('teamrole', 'updates');
        if (!isAdmin() && $id === (int)getCurrentUser()['role_id']) {
            denyJson('You cannot change the permissions of your own role.');
        }
        if (!db_row("SELECT id FROM roles WHERE id = $id LIMIT 1")) {
            denyJson('Invalid role.');
        }

        if (empty($permissions)) {
            echo json_encode([
                'status'  => false,
                'message' => 'Please select at least one permission.'
            ]);
            exit;
        }

        foreach ($permissions as $moduleId => $permissionIds) {
            $moduleId = (int)$moduleId;
            $views    = (int)($permissionIds['views'] ?? 0);
            $adds     = (int)($permissionIds['adds'] ?? 0);
            $updates  = (int)($permissionIds['updates'] ?? 0);
            $deletes  = (int)($permissionIds['deletes'] ?? 0);
            $print    = (int)($permissionIds['print'] ?? 0);
            $excel    = (int)($permissionIds['excel'] ?? 0);

            $perSql = "SELECT id FROM role_permissions WHERE role_id = $id AND module_id = $moduleId LIMIT 1";
            $perQry = db_row($perSql);
            if (!empty($perQry)) {
                $sql = "UPDATE role_permissions SET views = $views, adds = $adds, updates = $updates, deletes = $deletes, print = $print, excel = $excel, updated_at = NOW() WHERE id = " . $perQry['id'];
            } else {
                $sql = "INSERT INTO role_permissions (role_id, module_id, views, adds, updates, deletes, print, excel, created_at, updated_at) VALUES ($id, $moduleId, $views, $adds, $updates, $deletes, $print, $excel, NOW(), NOW())";
            }
            db_query($sql);
        }

        echo json_encode([
            'status'  => true,
            'message' => 'Permissions saved successfully.'
        ]);
    } catch (Throwable $e) {
        echo json_encode([
            'status'  => false,
            'message' => 'Something went wrong.'
        ]);
    }
    exit;
}

$masterConfig = [
    'tbl'          => 'roles',
    'pageNm'       => 'Team Role',
    'moduleKey'    => 'teamrole',
    'hasCompany'   => false,
    'fields'       => [],
    'uniqueFields' => ['name']
];

require_once BASE_PATH . '/component/master-store.php';
