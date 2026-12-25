<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$response = ['status' => false, 'message' => 'Invalid action'];

// 1. Get Complain Subcategories by Complain Category ID
if ($action === 'get_complain_subcategories') {
    $category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
    $items = [];
    if ($category_id > 0) {
        $items = db_rows("SELECT id, name FROM complain_sub_category WHERE complain_category_id = $category_id AND status = 1 ORDER BY name ASC");
    }
    echo json_encode(['status' => true, 'data' => $items ?: []]);
    exit;
}

// 2. Get Customers by Customer Type ID
if ($action === 'get_customers_by_type') {
    $customer_type_id = isset($_GET['customer_type_id']) ? (int)$_GET['customer_type_id'] : 0;
    $where = "status = 1";
    if ($customer_type_id > 0) {
        $where .= " AND COALESCE(customer_type_id, 0) IN (0, $customer_type_id)";
    }
    $customers = db_rows("SELECT id, firm_name, person_name FROM customer WHERE $where ORDER BY firm_name ASC");
    $data = [];
    foreach ($customers as $c) {
        $displayName = !empty($c['firm_name']) ? $c['firm_name'] : $c['person_name'];
        if (!empty($c['person_name']) && $c['firm_name'] !== $c['person_name']) {
            $displayName .= ' (' . $c['person_name'] . ')';
        }
        $data[] = [
            'id' => $c['id'],
            'name' => $displayName
        ];
    }
    echo json_encode(['status' => true, 'data' => $data]);
    exit;
}

// 3. Get Customer Details (Address, Contact Person, Country, State, City, Zone, Remark)
if ($action === 'get_customer_details') {
    $customer_id = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;
    if ($customer_id <= 0) {
        echo json_encode(['status' => false, 'message' => 'Invalid customer ID']);
        exit;
    }
    
    $sql = "SELECT c.id, c.firm_name, c.person_name, c.address, c.remark, 
                   c.country_id, c.state_id, c.city_id, c.zone_id,
                   co.name as country_name, s.name as state_name, ci.name as city_name, z.name as zone_name
            FROM customer c
            LEFT JOIN country co ON co.id = c.country_id
            LEFT JOIN state s ON s.id = c.state_id
            LEFT JOIN city ci ON ci.id = c.city_id
            LEFT JOIN zone z ON z.id = c.zone_id
            WHERE c.id = $customer_id LIMIT 1";
    $customer = db_row($sql);
    
    if (!$customer) {
        echo json_encode(['status' => false, 'message' => 'Customer not found']);
        exit;
    }
    
    echo json_encode([
        'status' => true,
        'data' => [
            'address'        => $customer['address'] ?? '',
            'contact_person' => $customer['person_name'] ?? '',
            'country_id'     => (int)($customer['country_id'] ?? 0),
            'state_id'       => (int)($customer['state_id'] ?? 0),
            'city_id'        => (int)($customer['city_id'] ?? 0),
            'zone_id'        => (int)($customer['zone_id'] ?? 0),
            'country_name'   => $customer['country_name'] ?? '',
            'state_name'     => $customer['state_name'] ?? '',
            'city_name'      => $customer['city_name'] ?? '',
            'zone_name'      => $customer['zone_name'] ?? '',
            'remark'         => $customer['remark'] ?? ''
        ]
    ]);
    exit;
}

// 4. Get States by Country ID
if ($action === 'get_states_by_country') {
    $country_id = isset($_GET['country_id']) ? (int)$_GET['country_id'] : 0;
    $states = [];
    if ($country_id > 0) {
        $states = db_rows("SELECT id, name FROM state WHERE country_id = $country_id AND status = 1 ORDER BY name ASC");
    }
    echo json_encode(['status' => true, 'data' => $states ?: []]);
    exit;
}

// 5. Get Cities by State ID
if ($action === 'get_cities_by_state') {
    $state_id = isset($_GET['state_id']) ? (int)$_GET['state_id'] : 0;
    $cities = [];
    if ($state_id > 0) {
        $cities = db_rows("SELECT id, name FROM city WHERE state_id = $state_id AND status = 1 ORDER BY name ASC");
    }
    echo json_encode(['status' => true, 'data' => $cities ?: []]);
    exit;
}

// 5. Get Products by Product Subcategory ID
if ($action === 'get_products_by_sub_category') {
    $sub_category_id = isset($_GET['sub_category_id']) ? (int)$_GET['sub_category_id'] : 0;
    $where = "status = 1";
    if ($sub_category_id > 0) {
        $where .= " AND sub_category_id = $sub_category_id";
    }
    $products = db_rows("SELECT id, name FROM product WHERE $where ORDER BY name ASC");
    echo json_encode(['status' => true, 'data' => $products ?: []]);
    exit;
}

// 6. Delete a specific Complain Image
if ($action === 'delete_complain_image') {
    requirePermissionJson('complain', 'updates');
    $imageId = isset($_POST['image_id']) ? (int)$_POST['image_id'] : 0;
    if ($imageId <= 0) {
        echo json_encode(['status' => false, 'message' => 'Invalid image ID.']);
        exit;
    }
    $imgRow = db_row("SELECT id, image_name FROM complain_images WHERE id = $imageId LIMIT 1");
    if ($imgRow) {
        $filePath = BASE_PATH . '/uploads/complain/' . $imgRow['image_name'];
        if (file_exists($filePath)) {
            @unlink($filePath);
        }
        db_query("DELETE FROM complain_images WHERE id = $imageId");
        echo json_encode(['status' => true, 'message' => 'Image removed successfully.']);
        exit;
    }
    echo json_encode(['status' => false, 'message' => 'Image not found.']);
    exit;
}

// 7. Generate Next Complain Number
if ($action === 'get_next_complain_no') {
    $complainNo = generate_complain_no();
    echo json_encode(['status' => true, 'complain_no' => $complainNo]);
    exit;
}

echo json_encode($response);
exit;

