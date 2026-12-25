<?php

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

if (isset($_GET['action']) && $_GET['action'] === 'get_reporting_users') {
    header('Content-Type: application/json');
    $currentDesigId = isset($_GET['designation_id']) ? (int)$_GET['designation_id'] : 0;
    $excludeUserId  = isset($_GET['exclude_user_id']) ? (int)$_GET['exclude_user_id'] : 0;

    if ($currentDesigId <= 0) {
        echo json_encode(['status' => false, 'data' => [], 'message' => 'Invalid designation.']);
        exit;
    }

    $currentDesig = db_row("SELECT id, order_by FROM designation WHERE id = $currentDesigId LIMIT 1");
    if (!$currentDesig) {
        echo json_encode(['status' => false, 'data' => [], 'message' => 'Designation not found.']);
        exit;
    }

    $currentOrder = (int)$currentDesig['order_by'];

    // If order_by is 1 (top level), no reporting to
    if ($currentOrder <= 1) {
        echo json_encode([
            'status' => true,
            'show_reporting' => false,
            'ancestors' => [],
            'data' => []
        ]);
        exit;
    }

    // Previous order_by (immediate parent designation selected via Reporting To dropdown)
    $targetOrder = $currentOrder - 1;

    // Higher ancestor designations ABOVE the immediate reporting person (order_by < targetOrder)
    // E.g. For Area Sales Manager (order 3): targetOrder is 2 (General Manager in dropdown), so ancestors is order 1 (Managing Director textbox)
    // For General Manager (order 2): targetOrder is 1 (Managing Director in dropdown), so no textboxes needed!
    $ancestorDesigs = db_rows("SELECT id, name, order_by FROM designation WHERE order_by < $targetOrder AND status = 1 ORDER BY order_by ASC");

    $targetDesigs = db_rows("SELECT id, name FROM designation WHERE order_by = $targetOrder AND status = 1");
    if (empty($targetDesigs)) {
        echo json_encode([
            'status' => true,
            'show_reporting' => true,
            'parent_designation_name' => '',
            'ancestors' => $ancestorDesigs ?: [],
            'data' => [],
            'message' => 'No higher designation found.'
        ]);
        exit;
    }

    $targetDesigIds = array_map(function($d) { return (int)$d['id']; }, $targetDesigs);
    $parentDesigNames = array_map(function($d) { return $d['name']; }, $targetDesigs);
    $parentDesigTitle = implode(' / ', $parentDesigNames);
    $inDesigIds = implode(',', $targetDesigIds);

    $excludeSql = ($excludeUserId > 0) ? " AND id != $excludeUserId" : "";
    $users = db_rows("SELECT id, name FROM users WHERE designation_id IN ($inDesigIds) AND status = 1 $excludeSql ORDER BY name ASC");

    echo json_encode([
        'status' => true,
        'show_reporting' => true,
        'parent_designation_name' => $parentDesigTitle,
        'ancestors' => $ancestorDesigs ?: [],
        'data' => $users ?: []
    ]);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'get_reporting_chain') {
    header('Content-Type: application/json');
    $reportingUserId = isset($_GET['reporting_user_id']) ? (int)$_GET['reporting_user_id'] : 0;

    $chain = []; // [order_by => ['designation_name' => ..., 'user_name' => ...]]

    $currId = $reportingUserId;
    $visited = [];
    while ($currId > 0 && !isset($visited[$currId])) {
        $visited[$currId] = true;
        $u = db_row("SELECT u.id, u.name, u.reporting_to, u.designation_id, d.name AS designation_name, d.order_by 
                     FROM users u 
                     LEFT JOIN designation d ON d.id = u.designation_id 
                     WHERE u.id = $currId LIMIT 1");
        if (!$u) break;

        $chain[] = [
            'user_id' => (int)$u['id'],
            'user_name' => $u['name'],
            'designation_id' => (int)$u['designation_id'],
            'designation_name' => $u['designation_name'] ?? '',
            'order_by' => (int)($u['order_by'] ?? 0)
        ];

        $currId = (int)$u['reporting_to'];
    }

    echo json_encode([
        'status' => true,
        'chain' => $chain
    ]);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'get_hierarchy') {
    header('Content-Type: application/json');
    $rawId = $_GET['id'] ?? '';
    $userId = is_numeric($rawId) ? (int)$rawId : (int)decrypt_id($rawId);

    if ($userId <= 0) {
        echo json_encode(['status' => false, 'message' => 'Invalid user ID.']);
        exit;
    }

    $allUsers = db_rows("SELECT u.id, u.name, u.email, u.mobile_no, u.reporting_to, u.designation_id, 
                                d.name as designation_name, d.order_by,
                                ut.name as user_type_name
                         FROM users u
                         LEFT JOIN designation d ON d.id = u.designation_id
                         LEFT JOIN user_type ut ON (ut.id = u.user_type OR ut.name = u.user_type)
                         WHERE u.user_type NOT IN ('admin', 'superadmin') AND u.status = 1
                         ORDER BY d.order_by ASC, u.name ASC");

    $userMap = [];
    $childrenMap = [];
    foreach ($allUsers as $u) {
        $uId = (int)$u['id'];
        $userMap[$uId] = $u;
        $repId = (int)$u['reporting_to'];
        if (!isset($childrenMap[$repId])) {
            $childrenMap[$repId] = [];
        }
        $childrenMap[$repId][] = $uId;
    }

    if (!isset($userMap[$userId])) {
        echo json_encode(['status' => false, 'message' => 'User not found or inactive.']);
        exit;
    }

    // Build recursive tree from node
    if (!function_exists('buildHierarchyTree')) {
        function buildHierarchyTree($uId, $selectedId, $userMap, $childrenMap) {
            if (!isset($userMap[$uId])) return null;
            $u = $userMap[$uId];
            $node = [
                'id'               => (int)$u['id'],
                'name'             => $u['name'],
                'email'            => $u['email'] ?? '',
                'mobile_no'        => $u['mobile_no'] ?? '',
                'designation_name' => !empty($u['designation_name']) ? $u['designation_name'] : 'N/A',
                'order_by'         => (int)($u['order_by'] ?? 0),
                'user_type_name'   => !empty($u['user_type_name']) ? $u['user_type_name'] : 'Staff',
                'is_selected'      => ($uId === $selectedId),
                'children'         => []
            ];

            if (!empty($childrenMap[$uId])) {
                foreach ($childrenMap[$uId] as $childId) {
                    $childNode = buildHierarchyTree($childId, $selectedId, $userMap, $childrenMap);
                    if ($childNode) {
                        $node['children'][] = $childNode;
                    }
                }
            }
            return $node;
        }
    }

    // Find root ancestor of selected user
    $rootId = $userId;
    $visited = [];
    while (isset($userMap[$rootId]) && (int)$userMap[$rootId]['reporting_to'] > 0 && !isset($visited[$rootId])) {
        $visited[$rootId] = true;
        $parentRepId = (int)$userMap[$rootId]['reporting_to'];
        if (isset($userMap[$parentRepId])) {
            $rootId = $parentRepId;
        } else {
            break;
        }
    }

    $tree = buildHierarchyTree($rootId, $userId, $userMap, $childrenMap);

    echo json_encode([
        'status'        => true,
        'selected_user' => $userMap[$userId],
        'tree'          => $tree
    ]);
    exit;
}

$tbl = 'users';
$canEdit   = hasPermission('team-person', 'updates');
$canDelete = hasPermission('team-person', 'deletes');

$baseConditions = ["u.user_type NOT IN ('admin', 'superadmin')"];


$columns = [
    0 => null,
    1 => 'u.name',
    2 => 'u.username',
    3 => 'ut.name',
    4 => 'd.name',
    5 => 'rep.name',
    6 => 'u.email',
    7 => 'u.mobile_no',
    8 => 'cr.name',
    9 => 's.name',
    10 => 'ci.name',
    11 => 'r.name',
    12 => 'u.status',
    13 => null
];

$joins = "LEFT JOIN roles r ON r.id = u.role_id 
          LEFT JOIN designation d ON d.id = u.designation_id
          LEFT JOIN users rep ON rep.id = u.reporting_to
          LEFT JOIN user_type ut ON (ut.id = u.user_type OR ut.name = u.user_type)
          LEFT JOIN country cr ON cr.id = u.country_id 
          LEFT JOIN state s ON s.id = u.state_id 
          LEFT JOIN city ci ON ci.id = u.city_id";

$select = "u.*, r.name as role_name, d.name as designation_name, rep.name as reporting_user_name, ut.name as user_type_name, cr.name as country_name, s.name as state_name, ci.name as city_name";

handle_datatable([
    'table'                => "$tbl u",
    'joins'                => $joins,
    'select'               => $select,
    'base_conditions'      => $baseConditions,
    'search_columns'       => ['u.name', 'ut.name', 'u.user_type', 'd.name', 'rep.name', 'u.username', 'u.email', 'u.mobile_no', 'r.name'],
    'order_columns'        => $columns,
    'default_order_column' => 'u.id',
    'default_order_dir'    => 'DESC',
    'row_callback'         => function ($row, $srNo) use ($tbl, $canEdit, $canDelete) {
        $encId = encrypt_id($row['id']);

        return [
            $srNo,
            htmlspecialchars($row['name'] ?? ''),
            htmlspecialchars($row['username'] ?? '-'),
            htmlspecialchars(!empty($row['user_type_name']) ? $row['user_type_name'] : ($row['user_type'] ?? '-')),
            htmlspecialchars($row['designation_name'] ?? '-'),
            htmlspecialchars(!empty($row['reporting_user_name']) ? $row['reporting_user_name'] : '-'),
            htmlspecialchars($row['email'] ?? ''),
            htmlspecialchars($row['mobile_no'] ?? ''),
            htmlspecialchars($row['country_name'] ?? '-'),
            htmlspecialchars($row['state_name'] ?? '-'),
            htmlspecialchars($row['city_name'] ?? '-'),
            htmlspecialchars($row['role_name'] ?? '-'),
            dt_status_switch($encId, $row['status'], $tbl, true),
            dt_action_dropdown($encId, $tbl, [
                'can_edit'     => $canEdit,
                'can_delete'   => $canDelete,
                'is_encrypted' => true,
                'edit_url'     => SITE_URL . 'team-person/edit/' . $encId,
                'extra_items'  => '<li>
                    <a class="dropdown-item text-info view_hierarchy_btn" href="javascript:void(0);" data-id="' . $encId . '">
                       <i data-lucide="network" class="fs-14"></i> View Hierarchy
                    </a>
                </li>'
            ])
        ];
    }
]);
