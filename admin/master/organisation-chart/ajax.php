<?php

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

if ($action === 'get_full_chart') {
    // 1. Fetch Admin user as topmost root
    $adminUser = db_row("SELECT u.id, u.name, u.email, u.mobile_no, 'Admin' AS designation_name, 0 AS order_by, 'Admin' AS user_type_name
                         FROM users u
                         WHERE u.user_type IN ('admin', 'superadmin')
                         ORDER BY u.id ASC LIMIT 1");

    // 2. Fetch all active staff / team members
    $allUsers = db_rows("SELECT u.id, u.name, u.email, u.mobile_no, u.reporting_to, u.designation_id, 
                                d.name as designation_name, d.order_by,
                                ut.name as user_type_name
                         FROM users u
                         LEFT JOIN designation d ON d.id = u.designation_id
                         LEFT JOIN user_type ut ON (ut.id = u.user_type OR ut.name = u.user_type)
                         WHERE u.user_type NOT IN ('admin', 'superadmin') AND u.status = 1
                         ORDER BY d.order_by ASC, u.name ASC");

    if (empty($allUsers) && empty($adminUser)) {
        echo json_encode(['status' => false, 'trees' => [], 'message' => 'No active users found.']);
        exit;
    }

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

    function buildNodeTree($uId, &$userMap, &$childrenMap) {
        if (!isset($userMap[$uId])) return null;
        $u = $userMap[$uId];
        $node = [
            'id'               => (int)$u['id'],
            'name'             => $u['name'],
            'email'            => $u['email'] ?? '',
            'mobile_no'        => $u['mobile_no'] ?? '',
            'designation_name' => !empty($u['designation_name']) ? $u['designation_name'] : (!empty($u['user_type_name']) ? $u['user_type_name'] : 'N/A'),
            'user_type_name'   => $u['user_type_name'] ?? '',
            'order_by'         => (int)($u['order_by'] ?? 0),
            'level'            => 'staff',
            'children'         => []
        ];

        if (!empty($childrenMap[$uId])) {
            foreach ($childrenMap[$uId] as $childId) {
                $childNode = buildNodeTree($childId, $userMap, $childrenMap);
                if ($childNode) {
                    $node['children'][] = $childNode;
                }
            }
        }
        return $node;
    }

    // Top-level MDs (roots of staff)
    $mdChildren = [];
    foreach ($allUsers as $u) {
        $repId = (int)$u['reporting_to'];
        if ($repId === 0 || !isset($userMap[$repId])) {
            $tree = buildNodeTree((int)$u['id'], $userMap, $childrenMap);
            if ($tree) {
                $mdChildren[] = $tree;
            }
        }
    }

    // 3. Resolve Company Logo & Name for the root node (Armor Fire)
    $compRow = db_row("SELECT name, header_image FROM company WHERE status = 1 ORDER BY id ASC LIMIT 1");
    $companySetting = db_row("SELECT company_name, dashboard_logo FROM company_setting ORDER BY id ASC LIMIT 1");
    $companyName = !empty($companySetting['company_name']) ? $companySetting['company_name'] : (!empty($compRow['name']) ? $compRow['name'] : 'Armor Fire');
    $companyLogoUrl = SITE_URL . 'assets/image/crm_logo.png';
    if (!empty($companySetting['dashboard_logo']) && file_exists(BASE_PATH . '/uploads/system/' . $companySetting['dashboard_logo'])) {
        $companyLogoUrl = SITE_URL . 'uploads/system/' . $companySetting['dashboard_logo'];
    } else {
        $superBranding = db_row("SELECT header_logo FROM users WHERE user_type IN ('admin', 'superadmin') AND header_logo IS NOT NULL ORDER BY id ASC LIMIT 1");
        if (!empty($superBranding['header_logo']) && file_exists(BASE_PATH . '/uploads/system/' . $superBranding['header_logo'])) {
            $companyLogoUrl = SITE_URL . 'uploads/system/' . $superBranding['header_logo'];
        }
    }

    $rootTree = [
        [
            'id'               => 0,
            'name'             => 'Armor Fire',
            'logo_url'         => $companyLogoUrl,
            'email'            => '',
            'mobile_no'        => '',
            'designation_name' => 'Headquarters',
            'order_by'         => 0,
            'is_company_root'  => true,
            'children'         => $mdChildren
        ]
    ];

    // 4. Group into Organizational Levels (for Visual Swimlane Grid View)
    // Level 0: Company Root
    $levels = [];
    $levels[0] = [
        'level_title' => 'Headquarters & Leadership',
        'level_badge' => 'Level 1',
        'role_class'  => 'role-admin',
        'members'     => [
            [
                'id'               => 0,
                'name'             => $companyName,
                'logo_url'         => $companyLogoUrl,
                'designation_name' => 'Company Headquarters',
                'reporting_name'   => '',
                'is_company_root'  => true,
                'children_count'   => count($mdChildren)
            ]
        ]
    ];

    // Build flat hierarchy levels by traversing user tree depths
    function populateLevels($node, $currentLevel, &$levels, $parentName = '') {
        if (!isset($levels[$currentLevel])) {
            $title = 'Management Level ' . $currentLevel;
            $badge = 'Level ' . ($currentLevel + 1);
            $roleClass = 'role-default';
            if ($currentLevel === 1) {
                $title = 'Executive Directors';
                $badge = 'Directors';
                $roleClass = 'role-md';
            } elseif ($currentLevel === 2) {
                $title = 'General Managers';
                $badge = 'Management';
                $roleClass = 'role-gm';
            } elseif ($currentLevel === 3) {
                $title = 'Area Sales Managers';
                $badge = 'Regional Leads';
                $roleClass = 'role-asm';
            } elseif ($currentLevel >= 4) {
                $title = 'Sales Executives & Staff';
                $badge = 'Field Team';
                $roleClass = 'role-sales';
            }

            $levels[$currentLevel] = [
                'level_title' => $title,
                'level_badge' => $badge,
                'role_class'  => $roleClass,
                'members'     => []
            ];
        }

        $nodeCopy = [
            'id'               => $node['id'],
            'name'             => $node['name'],
            'email'            => $node['email'] ?? '',
            'mobile_no'        => $node['mobile_no'] ?? '',
            'designation_name' => $node['designation_name'],
            'order_by'         => $node['order_by'],
            'reporting_name'   => $parentName,
            'children_count'   => !empty($node['children']) ? count($node['children']) : 0
        ];
        $levels[$currentLevel]['members'][] = $nodeCopy;

        if (!empty($node['children'])) {
            foreach ($node['children'] as $child) {
                populateLevels($child, $currentLevel + 1, $levels, $node['name']);
            }
        }
    }

    foreach ($mdChildren as $md) {
        populateLevels($md, 1, $levels, $companyName);
    }
    ksort($levels);

    echo json_encode([
        'status'      => true,
        'total_users' => count($allUsers),
        'trees'       => $rootTree,
        'levels'      => array_values($levels)
    ]);
    exit;
}

echo json_encode(['status' => false, 'message' => 'Invalid action.']);
exit;
