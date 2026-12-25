<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

header('Content-Type: application/json');
$tbl = 'product';
$pageNm = 'Product';
$response = [
    'status' => false,
    'message' => 'Something went wrong.'
];

$userId = getCurrentUserId();
$isAdmin = isAdmin();

// Action: Fetch all active categories, taxes, units
if (isset($_GET['action']) && $_GET['action'] === 'get_categories') {
    $cats = db_rows("SELECT id, name FROM category WHERE status = 1 ORDER BY name ASC");
    $taxes = db_rows("SELECT id, name, value FROM tax WHERE status = 1 ORDER BY name ASC");
    $units = db_rows("SELECT id, name FROM unit WHERE status = 1 ORDER BY name ASC");

    $response['status'] = true;
    $response['data'] = [
        'categories' => $cats ?: [],
        'taxes'      => $taxes ?: [],
        'units'      => $units ?: []
    ];
    echo json_encode($response);
    exit;
}

// Action: Fetch subcategories by category ID
if (isset($_GET['action']) && $_GET['action'] === 'get_subcategories') {
    $category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
    if ($category_id <= 0) {
        $response['status'] = true;
        $response['data'] = [];
        echo json_encode($response);
        exit;
    }

    $subcats = db_rows("SELECT id, name FROM sub_category WHERE category_id = $category_id AND status = 1 ORDER BY name ASC");
    $response['status'] = true;
    $response['data'] = $subcats ?: [];
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    echo json_encode($response);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$requiredAction = ($id > 0) ? 'updates' : 'adds';
if (!hasPermission('product', $requiredAction)) {
    $response['message'] = 'Permission denied. You do not have permission to ' . (($id > 0) ? 'edit' : 'create') . ' product.';
    echo json_encode($response);
    exit;
}

$type             = isset($_POST['type']) ? (int)$_POST['type'] : 0;
$category_id      = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
$sub_category_id  = isset($_POST['sub_category_id']) ? (int)$_POST['sub_category_id'] : 0;
$name             = trim($_POST['name'] ?? '');
$tax_id           = isset($_POST['tax_id']) ? (int)$_POST['tax_id'] : 0;
$sales_unit_id    = isset($_POST['sales_unit_id']) ? (int)$_POST['sales_unit_id'] : 0;
$customer_unit_id = isset($_POST['customer_unit_id']) ? (int)$_POST['customer_unit_id'] : 0;
$display_unit     = trim($_POST['display_unit'] ?? '');
$hsn_code         = trim($_POST['hsn_code'] ?? '');
$description      = trim($_POST['description'] ?? '');

if ($type <= 0) {
    $response['message'] = 'Please select a Variant.';
    echo json_encode($response);
    exit;
}

if ($category_id <= 0) {
    $response['message'] = 'Please select a category.';
    echo json_encode($response);
    exit;
}

if ($sub_category_id <= 0) {
    $response['message'] = 'Please select a sub category.';
    echo json_encode($response);
    exit;
}

if ($name === '') {
    $response['message'] = 'Product name is required.';
    echo json_encode($response);
    exit;
}

if ($tax_id <= 0) {
    $response['message'] = 'Please select GST (Tax).';
    echo json_encode($response);
    exit;
}

// Uniqueness validation (Same category + Same subcategory + Same product name)
$nameEsc = db_escape($name);
$uniqueSql = "SELECT id FROM $tbl WHERE category_id = $category_id AND sub_category_id = $sub_category_id AND name = '$nameEsc'";
if ($id > 0) {
    $uniqueSql .= " AND id != $id";
}
$uniqueSql .= " LIMIT 1";

$uniqueResult = db_row($uniqueSql);
if (!empty($uniqueResult)) {
    $response['message'] = 'Product already exists with this category and subcategory.';
    echo json_encode($response);
    exit;
}

// Validate Variant Details
$variantsData = $_POST['variants'] ?? [];
if (!is_array($variantsData) || count($variantsData) === 0) {
    $response['message'] = 'At least one variant or price row is required.';
    echo json_encode($response);
    exit;
}

foreach ($variantsData as $rowIdx => $vItem) {
    $vVariantId = isset($vItem['variant_id']) ? (int)$vItem['variant_id'] : 0;
    $vCode      = trim($vItem['product_code'] ?? '');
    $vPriceRaw  = trim($vItem['price'] ?? '');

    if ($type === 1 && $vVariantId <= 0) {
        $response['message'] = 'Please select a variant for row ' . ($rowIdx + 1) . '.';
        echo json_encode($response);
        exit;
    }

    if ($vCode === '') {
        $response['message'] = 'Product Code is required for row ' . ($rowIdx + 1) . '.';
        echo json_encode($response);
        exit;
    }

    if ($vPriceRaw === '' || !is_numeric($vPriceRaw) || (float)$vPriceRaw < 0) {
        $response['message'] = 'Valid Price (MRP) is required for row ' . ($rowIdx + 1) . '.';
        echo json_encode($response);
        exit;
    }
}

// Handle Image Upload
$imageName = null;
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $fileName      = $_FILES['image']['name'];
    $fileSize      = $_FILES['image']['size'];
    $fileNameCmps  = explode(".", $fileName);
    $fileExtension = strtolower(end($fileNameCmps));

    $allowedfileExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($fileExtension, $allowedfileExtensions, true)) {
        $response['message'] = 'Only image files (jpg, jpeg, png, webp) are allowed.';
        echo json_encode($response);
        exit;
    }

    if ($fileSize > 5 * 1024 * 1024) {
        $response['message'] = 'Image size must not exceed 5MB.';
        echo json_encode($response);
        exit;
    }

    $uploadDir = BASE_PATH . '/uploads/product/';
    $newFileName = upload_and_convert_to_webp($_FILES['image'], $uploadDir, 'prod', 85);

    if ($newFileName) {
        $imageName = $newFileName;

        // If editing and old image exists, remove old image
        if ($id > 0) {
            $old = db_row("SELECT image FROM $tbl WHERE id = $id LIMIT 1");
            if (!empty($old['image']) && file_exists($uploadDir . $old['image'])) {
                @unlink($uploadDir . $old['image']);
            }
        }
    } else {
        $response['message'] = 'Error uploading image. Please check directory permissions.';
        echo json_encode($response);
        exit;
    }
}

// Handle image removal if user requested removal during edit
$removeImage = isset($_POST['remove_image']) && $_POST['remove_image'] == '1';
if ($removeImage && $id > 0 && empty($imageName)) {
    $old = db_row("SELECT image FROM $tbl WHERE id = $id LIMIT 1");
    if (!empty($old['image'])) {
        $uploadDir = BASE_PATH . '/uploads/product/';
        if (file_exists($uploadDir . $old['image'])) {
            @unlink($uploadDir . $old['image']);
        }
    }
    $imageUpdateClause = ", image = NULL";
} elseif ($imageName !== null) {
    $imageUpdateClause = ", image = '$imageName'";
} else {
    $imageUpdateClause = "";
}

$displayUnitEsc  = db_escape($display_unit);
$hsnCodeEsc      = db_escape($hsn_code);
$descriptionEsc  = db_escape($description);

if ($id > 0) {
    $sql = "UPDATE $tbl SET 
                type = $type,
                category_id = $category_id,
                sub_category_id = $sub_category_id,
                name = '$nameEsc',
                tax_id = $tax_id,
                sales_unit_id = $sales_unit_id,
                customer_unit_id = $customer_unit_id,
                display_unit = '$displayUnitEsc',
                hsn_code = '$hsnCodeEsc',
                description = '$descriptionEsc',
                updated_by = $userId,
                updated_at = NOW()
                $imageUpdateClause
            WHERE id = $id";
    $msg = $pageNm . ' updated successfully.';
} else {
    $imgVal = ($imageName !== null) ? "'$imageName'" : "NULL";
    $sql = "INSERT INTO $tbl (
                type, category_id, sub_category_id, name, 
                tax_id, sales_unit_id, customer_unit_id, display_unit, hsn_code, 
                image, description, status, created_by, created_at, updated_at
            ) VALUES (
                $type, $category_id, $sub_category_id, '$nameEsc',
                $tax_id, $sales_unit_id, $customer_unit_id, '$displayUnitEsc', '$hsnCodeEsc',
                $imgVal, '$descriptionEsc', 1, $userId, NOW(), NOW()
            )";
    $msg = $pageNm . ' created successfully.';
}

$res = db_query($sql);
if ($res) {
    $productId = ($id > 0) ? $id : db_insert_id();

    // Handle product_variant saving
    $variantsData = $_POST['variants'] ?? [];
    if (!empty($productId)) {
        // If updating, delete existing product variants for this product
        if ($id > 0) {
            db_query("DELETE FROM product_variant WHERE product_id = $productId");
        }

        if (is_array($variantsData) && count($variantsData) > 0) {
            foreach ($variantsData as $vItem) {
                // If without variant, variant_id can be NULL
                $vVariantId = (!empty($vItem['variant_id'])) ? (int)$vItem['variant_id'] : "NULL";
                $vCode      = db_escape(trim($vItem['product_code'] ?? ''));
                $vWeight    = db_escape(trim($vItem['product_weight'] ?? ''));
                $vPrice     = (float)($vItem['price'] ?? 0);
                $vInnerQty  = (int)round((float)($vItem['inner_qty'] ?? 0));
                $vInnerUnit = (!empty($vItem['inner_unit_id'])) ? (int)$vItem['inner_unit_id'] : 0;
                $vOuterQty  = (int)round((float)($vItem['outer_qty'] ?? 0));
                $vOuterUnit = (!empty($vItem['outer_unit_id'])) ? (int)$vItem['outer_unit_id'] : 0;
                $vMinStock  = (int)round((float)($vItem['min_stock_qty'] ?? 0));
                $vMaxStock  = (int)round((float)($vItem['max_stock_qty'] ?? 0));
                $vStock     = (int)round((float)($vItem['stock'] ?? 0));
                $vOpenStock = (int)round((float)($vItem['opening_stock'] ?? 0));

                $insertPvSql = "INSERT INTO product_variant (
                    product_id, variant_id, product_code, product_weight, price,
                    inner_qty, inner_unit_id, outer_qty, outer_unit_id,
                    min_stock_qty, max_stock_qty, stock, opening_stock,
                    status, created_by, created_at, updated_at
                ) VALUES (
                    $productId, $vVariantId, '$vCode', '$vWeight', $vPrice,
                    $vInnerQty, $vInnerUnit, $vOuterQty, $vOuterUnit,
                    $vMinStock, $vMaxStock, $vStock, $vOpenStock,
                    1, $userId, NOW(), NOW()
                )";
                db_query($insertPvSql);
            }
        }
    }

    $response['status'] = true;
    $response['message'] = $msg;
} else {
    $response['message'] = 'Failed to save ' . $pageNm;
}

echo json_encode($response);
exit;
