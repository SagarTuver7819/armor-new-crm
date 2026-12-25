<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

$tbl = 'product';
$canEdit   = hasPermission('product', 'updates');
$canDelete = hasPermission('product', 'deletes');

$searchColumns = [
    'p.name', 
    'cat.name', 
    'sub.name', 
    'u_sales.name', 
    'u_cust.name',
    'p.hsn_code',
    "(CASE WHEN p.type = 1 THEN 'With Variant' WHEN p.type = 2 THEN 'Without Variant' ELSE '' END)",
    "(SELECT GROUP_CONCAT(pv.product_code SEPARATOR ' ') FROM product_variant pv WHERE pv.product_id = p.id)"
];

$columns = [
    0 => null,
    1 => 'p.type',
    2 => 'p.name',
    3 => null,
    4 => 'cat.name',
    5 => 'sub.name',
    6 => 'u_sales.name',
    7 => 'p.image',
    8 => 'p.status',
    9 => null
];

$joins = "LEFT JOIN category cat ON cat.id = p.category_id 
          LEFT JOIN sub_category sub ON sub.id = p.sub_category_id 
          LEFT JOIN unit u_sales ON u_sales.id = p.sales_unit_id 
          LEFT JOIN unit u_cust ON u_cust.id = p.customer_unit_id 
          LEFT JOIN tax t ON t.id = p.tax_id";

$select = "p.*, cat.name AS category_name, sub.name AS sub_category_name, 
           u_sales.name AS sales_unit_name, u_cust.name AS customer_unit_name, 
           t.name AS tax_name, t.value AS tax_value";

handle_datatable([
    'table'                => "$tbl p",
    'joins'                => $joins,
    'select'               => $select,
    'search_columns'       => $searchColumns,
    'order_columns'        => $columns,
    'default_order_column' => 'p.id',
    'default_order_dir'    => 'DESC',
    'row_callback'         => function ($row, $srNo) use ($tbl, $canEdit, $canDelete) {
        $encId = encrypt_id($row['id']);

        // Image display
        if (!empty($row['image']) && file_exists(BASE_PATH . '/uploads/product/' . $row['image'])) {
            $imgUrl = SITE_URL . 'uploads/product/' . $row['image'];
            $imageHtml = '<a href="' . $imgUrl . '" target="_blank">
                <img src="' . $imgUrl . '" alt="' . htmlspecialchars($row['name']) . '" class="table-img-thumb">
            </a>';
        } else {
            $imageHtml = '<div class="table-img-placeholder bg-light rounded text-muted">
                <i data-lucide="image" class="fs-16"></i>
            </div>';
        }

        $types = [
            '1' => 'With Variant',
            '2' => 'Without Variant'
        ];
        $typeBadge = '<span class="badge bg-primary">' . ($types[$row['type']] ?? '-') . '</span>';

        // Fetch variants for this product to display "Product Code - Price"
        $prodId = (int)$row['id'];
        $variants = db_rows("SELECT pv.product_code, pv.price, v.name AS variant_name 
                             FROM product_variant pv 
                             LEFT JOIN variant v ON v.id = pv.variant_id 
                             WHERE pv.product_id = $prodId 
                             ORDER BY pv.id ASC");

        $codePriceHtml = '-';
        if (!empty($variants)) {
            $lines = [];
            foreach ($variants as $v) {
                $code = trim($v['product_code'] ?? '');
                $price = (float)($v['price'] ?? 0);
                $formattedPrice = (string)(int)round($price);
                $vName = trim($v['variant_name'] ?? '');

                if ($code !== '') {
                    $itemText = htmlspecialchars($code) . ' - ₹' . $formattedPrice;
                    if ($vName !== '') {
                        $itemText = '<span class="text-muted fw-semibold me-1">[' . htmlspecialchars($vName) . ']</span> ' . $itemText;
                    }
                    $lines[] = '<div>' . $itemText . '</div>';
                }
            }
            if (!empty($lines)) {
                $codePriceHtml = implode('', $lines);
            }
        }

        // Format Order Unit:
        // Sales Order Unit : Nos
        // Customer Order Unit : Nos
        $salesUnit = !empty($row['sales_unit_name']) ? htmlspecialchars($row['sales_unit_name']) : '-';
        $custUnit  = !empty($row['customer_unit_name']) ? htmlspecialchars($row['customer_unit_name']) : '-';
        $orderUnitHtml = '<div class="lh-sm">' .
            '<div>Sales Order Unit : ' . $salesUnit . '</div>' .
            '<div>Customer Order Unit : ' . $custUnit . '</div>' .
            '</div>';

        $rowItem = [$srNo];
        $rowItem[] = $typeBadge;
        $rowItem[] = htmlspecialchars($row['name'] ?? '');
        $rowItem[] = $codePriceHtml;
        $rowItem[] = htmlspecialchars($row['category_name'] ?? '-');
        $rowItem[] = htmlspecialchars($row['sub_category_name'] ?? '-');
        $rowItem[] = $orderUnitHtml;
        $rowItem[] = $imageHtml;
        $rowItem[] = dt_status_switch($encId, $row['status'], $tbl, true);
        $rowItem[] = dt_action_dropdown($encId, $tbl, [
            'can_edit'     => $canEdit,
            'can_delete'   => $canDelete,
            'is_encrypted' => true,
            'edit_url'     => SITE_URL . 'product/edit/' . $encId
        ]);

        return $rowItem;
    }
]);
