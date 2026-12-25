<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

$pageNm = 'Product';
$tbl = 'product';

$id = isset($_GET['id']) ? decrypt_id($_GET['id']) : 0;
$isEdit = $id > 0;

$product = [
    'id'               => 0,
    'type'             => '',
    'category_id'      => '',
    'sub_category_id'  => '',
    'name'             => '',
    'tax_id'           => '',
    'sales_unit_id'    => '',
    'customer_unit_id' => '',
    'display_unit'     => '',
    'hsn_code'         => '',
    'image'            => '',
    'description'      => '',
];

if ($isEdit) {
    $productData = db_row("SELECT * FROM $tbl WHERE id = $id LIMIT 1");
    if (!$productData) {
        die($pageNm . ' not found.');
    }
    $product = $productData;
}

include BASE_PATH . '/include/header.php';

$requiredAction = $isEdit ? 'updates' : 'adds';
checkPermissionOrDeny('product', $requiredAction);

$breadcrumbType = 'form';
$parentUrl = SITE_URL . 'product';
include BASE_PATH . '/component/breadcrumb.php';

// Static Array for Select Type
$types = [
    '1' => 'With Variant',
    '2' => 'Without Variant'
];

$categories = db_rows("SELECT id, name FROM category WHERE status = 1 ORDER BY name ASC");
$taxes      = db_rows("SELECT id, name, value FROM tax WHERE status = 1 ORDER BY name ASC");
$units      = db_rows("SELECT id, name FROM unit WHERE status = 1 ORDER BY name ASC");
$variants   = db_rows("SELECT id, name FROM variant WHERE status = 1 ORDER BY name ASC");

$productVariants = [];
if ($isEdit) {
    $productVariants = db_rows("SELECT * FROM product_variant WHERE product_id = $id ORDER BY id ASC");
    if (!empty($productVariants)) {
        foreach ($productVariants as &$pv) {
            $pv['inner_qty'] = ($pv['inner_qty'] !== null && $pv['inner_qty'] !== '') ? (int)round((float)$pv['inner_qty']) : '';
            $pv['outer_qty'] = ($pv['outer_qty'] !== null && $pv['outer_qty'] !== '') ? (int)round((float)$pv['outer_qty']) : '';
            $pv['min_stock_qty'] = ($pv['min_stock_qty'] !== null && $pv['min_stock_qty'] !== '') ? (int)round((float)$pv['min_stock_qty']) : '';
            $pv['max_stock_qty'] = ($pv['max_stock_qty'] !== null && $pv['max_stock_qty'] !== '') ? (int)round((float)$pv['max_stock_qty']) : '';
            $pv['stock'] = ($pv['stock'] !== null && $pv['stock'] !== '') ? (int)round((float)$pv['stock']) : '';
            $pv['opening_stock'] = ($pv['opening_stock'] !== null && $pv['opening_stock'] !== '') ? (int)round((float)$pv['opening_stock']) : '';
        }
        unset($pv);
    }
}

$subCategories = [];
if (!empty($product['category_id'])) {
    $catId = (int)$product['category_id'];
    $subCategories = db_rows("SELECT id, name FROM sub_category WHERE category_id = $catId AND status = 1 ORDER BY name ASC");
}
?>
<div class="row g-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0"><?= $pageNm ?></h6>
            </div>
            <div class="card-body">
                <form id="productForm" method="POST" enctype="multipart/form-data">
                    <?php if ($isEdit): ?>
                        <input type="hidden" name="id" id="id" value="<?= (int)$product['id'] ?>">
                    <?php endif; ?>
                    <input type="hidden" name="remove_image" id="remove_image" value="0">

                    <div class="row g-3">
                        <div class="col-md-2">
                            <div class="mb-1">
                                <label class="form-label">Select Type <span class="text-danger">*</span></label>
                                <select name="type" id="select-type" class="form-select">
                                    <option value="">Select Type</option>
                                    <?php foreach ($types as $key => $label): ?>
                                        <option value="<?= $key ?>" <?= ($product['type'] == $key) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($label) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-md-2">
                            <div class="mb-1">
                                <label class="form-label">Category <span class="text-danger">*</span></label>
                                <select name="category_id" id="select-category" class="form-select">
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>" <?= ((int)$product['category_id'] === (int)$cat['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-md-2">
                            <div class="mb-1">
                                <label class="form-label">Sub Category <span class="text-danger">*</span></label>
                                <select name="sub_category_id" id="select-sub-category" class="form-select">
                                    <option value="">Select Sub Category</option>
                                    <?php foreach ($subCategories as $sub): ?>
                                        <option value="<?= $sub['id'] ?>" <?= ((int)$product['sub_category_id'] === (int)$sub['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($sub['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-md-2">
                            <div class="mb-1">
                                <label class="form-label">Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" class="form-control" placeholder="Enter Product Name" value="<?= htmlspecialchars($product['name']) ?>" maxlength="50">
                            </div>
                        </div>

                        <div class="col-md-2">
                            <div class="mb-1">
                                <label class="form-label">GST <span class="text-danger">*</span></label>
                                <select name="tax_id" id="select-tax" class="form-select">
                                    <option value="">Select GST</option>
                                    <?php foreach ($taxes as $tax): ?>
                                        <?php 
                                            $valText = (float)$tax['value'] == (int)$tax['value'] ? (int)$tax['value'] : (float)$tax['value'];
                                            $label = htmlspecialchars($tax['name']) . ' (' . $valText . '%)';
                                        ?>
                                        <option value="<?= $tax['id'] ?>" <?= ((int)$product['tax_id'] === (int)$tax['id']) ? 'selected' : '' ?>>
                                            <?= $label ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-md-2">
                            <div class="mb-1">
                                <label class="form-label">Sales Order Unit</label>
                                <select name="sales_unit_id" id="select-sales-unit" class="form-select">
                                    <option value="">Select Sales Order Unit</option>
                                    <?php foreach ($units as $u): ?>
                                        <option value="<?= $u['id'] ?>" <?= ((int)$product['sales_unit_id'] === (int)$u['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($u['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-md-2">
                            <div class="mb-1">
                                <label class="form-label">Customer Order Unit</label>
                                <select name="customer_unit_id" id="select-customer-unit" class="form-select">
                                    <option value="">Select Customer Order Unit</option>
                                    <?php foreach ($units as $u): ?>
                                        <option value="<?= $u['id'] ?>" <?= ((int)$product['customer_unit_id'] === (int)$u['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($u['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-md-2">
                            <div class="mb-1">
                                <label class="form-label">Display Unit</label>
                                <select name="display_unit" id="select-display-unit" class="form-select">
                                    <option value="">Select Unit</option>
                                    <?php foreach ($units as $u): ?>
                                        <option value="<?= $u['id'] ?>" <?= ((string)$product['display_unit'] === (string)$u['id'] || $product['display_unit'] === $u['name']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($u['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-md-2">
                            <div class="mb-1">
                                <label class="form-label">HSN Code</label>
                                <input type="text" name="hsn_code" id="hsn_code" class="form-control" placeholder="Enter HSN Code" value="<?= htmlspecialchars($product['hsn_code']) ?>">
                            </div>
                        </div>

                        <div class="col-md-2">
                            <div class="mb-1">
                                <label class="form-label">Select Image</label>
                                <div class="input-group">
                                    <input type="text" class="form-control bg-light" id="imageFileNameDisplay" 
                                        value="<?= !empty($product['image']) ? htmlspecialchars($product['image']) : '' ?>" 
                                        placeholder="No File Selected" readonly>
                                    <input type="file" name="image" id="productImageInput" class="d-none" accept="image/png, image/jpeg, image/jpg, image/webp">
                                    <button class="btn btn-select-file" type="button" id="selectFileBtn">
                                        SELECT FILE
                                    </button>
                                </div>
                                <?php 
                                    $hasExistingImage = !empty($product['image']) && file_exists(BASE_PATH . '/uploads/product/' . $product['image']);
                                    $existingImageUrl = $hasExistingImage ? SITE_URL . 'uploads/product/' . $product['image'] : '';
                                ?>
                                <div id="imagePreviewContainer" class="image-preview-wrapper <?= $hasExistingImage ? '' : 'd-none' ?>">
                                    <img id="imagePreview" src="<?= $existingImageUrl ?>" alt="Preview" class="image-preview-thumb">
                                    <button type="button" class="btn btn-sm btn-danger btn-remove-preview" id="removeImageBtn" title="Remove image">
                                        <i data-lucide="x" class="fs-12"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="mb-1">
                                <label class="form-label">Description</label>
                                <div id="snow-editor" class="editor-container">
                                    <?= $product['description'] ?>
                                </div>
                                <input type="hidden" name="description" id="description" value="<?= htmlspecialchars($product['description']) ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Variant Details Section -->
                      <div class="row g-3">
                        <div class="col-12">
                            <!-- Shipping Address (Add More Section) -->
                            <?php
                                $savedShippingAddresses = [];
                                if (!empty($customer['shipping_address'])) {
                                    $decoded = json_decode($customer['shipping_address'], true);
                                    if (is_array($decoded)) {
                                        $savedShippingAddresses = $decoded;
                                    } else {
                                        $savedShippingAddresses = [$customer['shipping_address']];
                                    }
                                }
                                if (empty($savedShippingAddresses)) {
                                    $savedShippingAddresses = [''];
                                }
                            ?>
                            <div class="card border shadow-none mt-3 mb-3" id="variant-section-wrapper">
                                <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
                                    <span class="fw-semibold text-dark">
                                        <i data-lucide="truck" class="fs-16 me-1 align-middle"></i> Variant & Price Details
                                    </span>
                                    <button type="button" class="btn btn-sm btn-primary" id="addMoreVariantBtn">
                                        <i data-lucide="plus" class="fs-14 me-1"></i> Add More
                                    </button>
                                </div>
                                <div class="card-body p-3">
                                    <div class="mt-4">
                                        <div class="table-responsive border rounded bg-white product-variant-table-wrapper">
                                            <table class="table table-bordered align-middle mb-0 text-center" id="variantTable">
                                                <thead>
                                                    <tr>
                                                        <th class="col-action">Action</th>
                                                        <th class="col-variant">Variant <span class="text-danger">*</span></th>
                                                        <th class="col-product-code">Product Code <span class="text-danger">*</span></th>
                                                        <th class="col-product-weight">Product Weight</th>
                                                        <th class="col-price">Price (MRP) <span class="text-danger">*</span></th>
                                                        <th class="col-qty">Inner Qty (NOS)</th>
                                                        <th class="col-unit">Inner Unit</th>
                                                        <th class="col-qty">Outer Qty (NOS)</th>
                                                        <th class="col-unit">Outer Unit</th>
                                                        <th class="col-stock">Min Stock Qty (NOS)</th>
                                                        <th class="col-stock">Max Stock Qty (NOS)</th>
                                                        <th class="col-stock-sm">Stock (NOS)</th>
                                                        <th class="col-stock">Opening Stock (NOS)</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="variantTableBody">
                                                    <!-- Dynamic Rows Added by JS -->
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <button type="submit"
                            class="btn btn-primary"
                            id="submitBtn">
                            <span id="submitText"> <?= $isEdit ? 'Update' : 'Submit' ?></span>
                            <span id="submitLoader"
                                class="spinner-border spinner-border-sm d-none">
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
include BASE_PATH . '/include/footer.php';
?>

<script>
    $(document).ready(function() {
        let isAdmin = <?= isAdmin() ? 'true' : 'false' ?>;

        // Initialize Lucide icons
        if (window.lucide) {
            lucide.createIcons();
        }

        // Initialize Quill Editor
        let quill = null;
        if (typeof Quill !== 'undefined' && $('#snow-editor').length) {
            quill = Quill.find(document.getElementById('snow-editor'));
            if (!quill) {
                quill = new Quill('#snow-editor', {
                    theme: 'snow',
                    modules: {
                        toolbar: [
                            [{ 'font': [] }, { 'size': [] }],
                            ['bold', 'italic', 'underline', 'strike'],
                            [{ 'color': [] }, { 'background': [] }],
                            [{ 'script': 'super' }, { 'script': 'sub' }],
                            [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
                            [{ 'list': 'ordered' }, { 'list': 'bullet' }],
                            [{ 'indent': '-1' }, { 'indent': '+1' }],
                            [{ 'direction': 'rtl' }],
                            [{ 'align': [] }],
                            ['link', 'image', 'video'],
                            ['clean']
                        ]
                    }
                });
            }
        }

        // Initialize TomSelect on dropdowns
        let tsInstances = {};
        function initTomSelect(selector) {
            let el = $(selector)[0];
            if (el && typeof TomSelect !== 'undefined' && !el.tomselect) {
                let ph = el.getAttribute('placeholder') || $(el).find('option[value=""]').first().text() || undefined;
                tsInstances[selector] = new TomSelect(el, {
                    create: false,
                    allowEmptyOption: false,
                    placeholder: ph
                });
            }
        }

        initTomSelect('#select-type');
        initTomSelect('#select-category');
        initTomSelect('#select-sub-category');
        initTomSelect('#select-tax');
        initTomSelect('#select-sales-unit');
        initTomSelect('#select-customer-unit');
        initTomSelect('#select-display-unit');

        // Variants data for dropdown
        let variantOptions = <?= json_encode($variants ?: []) ?>;
        let unitOptions = <?= json_encode($units ?: []) ?>;

        let variantRowIndex = 0;

        function buildVariantRow(index, data, isWithVariant) {
            data = data || {};
            let vOptionsHtml = '<option value="">Select Variant</option>';
            variantOptions.forEach(function(v) {
                let selected = (data.variant_id && String(data.variant_id) === String(v.id)) ? 'selected' : '';
                vOptionsHtml += '<option value="' + v.id + '" ' + selected + '>' + $('<div>').text(v.name).html() + '</option>';
            });

            let innerUnitOptionsHtml = '<option value="">Select Unit</option>';
            let outerUnitOptionsHtml = '<option value="">Select Unit</option>';
            unitOptions.forEach(function(u) {
                let innerSelected = (data.inner_unit_id && String(data.inner_unit_id) === String(u.id)) ? 'selected' : '';
                innerUnitOptionsHtml += '<option value="' + u.id + '" ' + innerSelected + '>' + $('<div>').text(u.name).html() + '</option>';

                let outerSelected = (data.outer_unit_id && String(data.outer_unit_id) === String(u.id)) ? 'selected' : '';
                outerUnitOptionsHtml += '<option value="' + u.id + '" ' + outerSelected + '>' + $('<div>').text(u.name).html() + '</option>';
            });

            let rowHtml = '<tr class="variant-row" data-index="' + index + '">';
            // Action (Delete) - hidden if without variant
            rowHtml += '  <td class="text-center col-action' + (!isWithVariant ? ' d-none' : '') + '">';
            rowHtml += '    <button type="button" class="btn btn-sm btn-outline-danger btn-remove-variant remove-variant-row" title="Remove">';
            rowHtml += '      <i data-lucide="trash-2" class="fs-14"></i>';
            rowHtml += '    </button>';
            rowHtml += '  </td>';

            // Variant Select - hidden if without variant
            rowHtml += '  <td class="col-variant' + (!isWithVariant ? ' d-none' : '') + '">';
            rowHtml += '    <select name="variants[' + index + '][variant_id]" class="form-select form-select-sm table-select variant-select"' + (isWithVariant ? ' required' : '') + ' placeholder="Select Variant">';
            rowHtml +=        vOptionsHtml;
            rowHtml += '    </select>';
            rowHtml += '  </td>';

            // Product Code
            rowHtml += '  <td>';
            rowHtml += '    <input type="text" name="variants[' + index + '][product_code]" class="form-control form-control-sm text-center variant-product-code" placeholder="Product Code" value="' + (data.product_code || '') + '">';
            rowHtml += '  </td>';
            // Product Weight
            rowHtml += '  <td>';
            rowHtml += '    <input type="text" name="variants[' + index + '][product_weight]" class="form-control form-control-sm text-center" placeholder="Weight" value="' + (data.product_weight || '') + '">';
            rowHtml += '  </td>';
            // Price (MRP)
            rowHtml += '  <td>';
            rowHtml += '    <input type="number" step="0.01" name="variants[' + index + '][price]" class="form-control form-control-sm text-end variant-price" placeholder="MRP" value="' + (data.price || '') + '">';
            rowHtml += '  </td>';
            // Inner Qty (NOS)
            rowHtml += '  <td>';
            rowHtml += '    <input type="number" step="1" min="0" name="variants[' + index + '][inner_qty]" class="form-control form-control-sm text-end integer-only-input" placeholder="Inner Qty" value="' + (data.inner_qty !== undefined && data.inner_qty !== null ? data.inner_qty : '') + '">';
            rowHtml += '  </td>';
            // Inner Unit
            rowHtml += '  <td>';
            rowHtml += '    <select name="variants[' + index + '][inner_unit_id]" class="form-select form-select-sm table-select" placeholder="Select Unit">';
            rowHtml +=        innerUnitOptionsHtml;
            rowHtml += '    </select>';
            rowHtml += '  </td>';
            // Outer Qty (NOS)
            rowHtml += '  <td>';
            rowHtml += '    <input type="number" step="1" min="0" name="variants[' + index + '][outer_qty]" class="form-control form-control-sm text-end integer-only-input" placeholder="Outer Qty" value="' + (data.outer_qty !== undefined && data.outer_qty !== null ? data.outer_qty : '') + '">';
            rowHtml += '  </td>';
            // Outer Unit
            rowHtml += '  <td>';
            rowHtml += '    <select name="variants[' + index + '][outer_unit_id]" class="form-select form-select-sm table-select" placeholder="Select Unit">';
            rowHtml +=        outerUnitOptionsHtml;
            rowHtml += '    </select>';
            rowHtml += '  </td>';
            // Min Stock Qty (NOS)
            rowHtml += '  <td>';
            rowHtml += '    <input type="number" step="1" min="0" name="variants[' + index + '][min_stock_qty]" class="form-control form-control-sm text-end integer-only-input" placeholder="Min Stock" value="' + (data.min_stock_qty !== undefined && data.min_stock_qty !== null ? data.min_stock_qty : '') + '">';
            rowHtml += '  </td>';
            // Max Stock Qty (NOS)
            rowHtml += '  <td>';
            rowHtml += '    <input type="number" step="1" min="0" name="variants[' + index + '][max_stock_qty]" class="form-control form-control-sm text-end integer-only-input" placeholder="Max Stock" value="' + (data.max_stock_qty !== undefined && data.max_stock_qty !== null ? data.max_stock_qty : '') + '">';
            rowHtml += '  </td>';
            // Stock (NOS)
            rowHtml += '  <td>';
            rowHtml += '    <input type="number" step="1" min="0" name="variants[' + index + '][stock]" class="form-control form-control-sm text-end integer-only-input" placeholder="Stock" value="' + (data.stock !== undefined && data.stock !== null ? data.stock : '') + '">';
            rowHtml += '  </td>';
            // Opening Stock (NOS)
            rowHtml += '  <td>';
            rowHtml += '    <input type="number" step="1" min="0" name="variants[' + index + '][opening_stock]" class="form-control form-control-sm text-end integer-only-input" placeholder="Opening Stock" value="' + (data.opening_stock !== undefined && data.opening_stock !== null ? data.opening_stock : '') + '">';
            rowHtml += '  </td>';
            rowHtml += '</tr>';

            return rowHtml;
        }

        let isRefreshingVariants = false;

        function getSelectedVariantIds(excludeEl) {
            let selectedIds = [];
            $('.variant-select').each(function() {
                if (excludeEl && this === excludeEl) return;
                let val = $(this).val();
                if (val && String(val) !== '') {
                    selectedIds.push(String(val));
                }
            });
            return selectedIds;
        }

        function refreshAllVariantDropdowns() {
            let isWithVariant = ($('#select-type').val() === '1');
            if (!isWithVariant || isRefreshingVariants) return;

            isRefreshingVariants = true;

            $('.variant-select').each(function() {
                let selectEl = this;
                let currentVal = $(selectEl).val();
                let selectedElsewhere = getSelectedVariantIds(selectEl);

                if (selectEl.tomselect) {
                    let ts = selectEl.tomselect;
                    let existingOptions = Object.keys(ts.options);

                    variantOptions.forEach(function(v) {
                        let vIdStr = String(v.id);
                        let isTaken = selectedElsewhere.includes(vIdStr);

                        if (isTaken && vIdStr !== String(currentVal)) {
                            ts.removeOption(vIdStr);
                        } else if (!existingOptions.includes(vIdStr)) {
                            ts.addOption({ value: vIdStr, text: v.name });
                        }
                    });
                    ts.refreshOptions(false);
                }
            });

            isRefreshingVariants = false;
        }

        function initRowDropdowns(rowElement) {
            if (typeof TomSelect === 'undefined') return;
            $(rowElement).find('.table-select').each(function() {
                let el = this;
                if (!el.tomselect) {
                    let ph = el.getAttribute('placeholder') || 'Select';
                    let ts = new TomSelect(el, {
                        create: false,
                        allowEmptyOption: false,
                        placeholder: ph
                    });

                    if ($(el).hasClass('variant-select')) {
                        ts.on('change', function() {
                            $(ts.control).removeClass('is-invalid');
                            refreshAllVariantDropdowns();
                        });
                    }
                }
            });
        }

        function addVariantRow(data, isWithVariant) {
            let rowHtml = buildVariantRow(variantRowIndex++, data, isWithVariant);
            let $row = $(rowHtml);
            $('#variantTableBody').append($row);

            initRowDropdowns($row);

            if (isWithVariant) {
                refreshAllVariantDropdowns();
            }

            if (window.lucide) {
                lucide.createIcons();
            }
        }

        function validateVariantRows(onlyLastRow) {
            let isWithVariant = ($('#select-type').val() === '1');
            let rows = $('#variantTableBody tr');
            if (rows.length === 0) return true;

            let rowsToCheck = onlyLastRow ? [rows.last()[0]] : rows.toArray();
            let isValid = true;
            let firstInvalidEl = null;

            for (let i = 0; i < rowsToCheck.length; i++) {
                let $row = $(rowsToCheck[i]);
                let variantSelect = $row.find('.variant-select')[0];
                let productCodeInput = $row.find('.variant-product-code');
                let priceInput = $row.find('.variant-price');

                // 1. Variant required if "With Variant"
                if (isWithVariant) {
                    let vVal = variantSelect ? $(variantSelect).val() : '';
                    if (!vVal || String(vVal).trim() === '') {
                        isValid = false;
                        if (variantSelect && variantSelect.tomselect) {
                            $(variantSelect.tomselect.control).addClass('is-invalid');
                        }
                        if (!firstInvalidEl) firstInvalidEl = variantSelect;
                    } else if (variantSelect && variantSelect.tomselect) {
                        $(variantSelect.tomselect.control).removeClass('is-invalid');
                    }
                }

                // 2. Product Code required
                let codeVal = productCodeInput.val() ? productCodeInput.val().trim() : '';
                if (codeVal === '') {
                    isValid = false;
                    productCodeInput.addClass('is-invalid');
                    if (!firstInvalidEl) firstInvalidEl = productCodeInput[0];
                } else {
                    productCodeInput.removeClass('is-invalid');
                }

                // 3. Price required & valid
                let priceVal = priceInput.val() ? priceInput.val().trim() : '';
                if (priceVal === '' || isNaN(priceVal) || parseFloat(priceVal) < 0) {
                    isValid = false;
                    priceInput.addClass('is-invalid');
                    if (!firstInvalidEl) firstInvalidEl = priceInput[0];
                } else {
                    priceInput.removeClass('is-invalid');
                }

                if (onlyLastRow && !isValid) break;
            }

            if (!isValid) {
                let msg = isWithVariant 
                    ? 'Please fill Variant, Product Code and Price before proceeding.' 
                    : 'Please fill Product Code and Price before proceeding.';
                showToast(msg, 'warning');
                if (firstInvalidEl) {
                    firstInvalidEl.focus();
                }
            }

            return isValid;
        }

        // Clear invalid styling when user types or changes value
        $(document).on('input change', '.variant-product-code, .variant-price', function() {
            if ($(this).val().trim() !== '') {
                $(this).removeClass('is-invalid');
            }
        });

        // Prevent decimal/point (.), minus (-), plus (+) and exponential (e) in integer-only fields
        $(document).on('keydown', '.integer-only-input', function(e) {
            // Block '.', ',', 'e', 'E', '+', '-'
            if (e.key === '.' || e.key === ',' || e.key === 'e' || e.key === 'E' || e.key === '+' || e.key === '-') {
                e.preventDefault();
                return false;
            }
        });

        // Strip non-digit characters on input/paste
        $(document).on('input paste', '.integer-only-input', function() {
            let el = this;
            setTimeout(function() {
                let val = $(el).val();
                if (val !== undefined && val !== null && val !== '') {
                    let cleaned = String(val).replace(/[^0-9]/g, '');
                    if (val !== cleaned) {
                        $(el).val(cleaned);
                    }
                }
            }, 0);
        });

        $('#addMoreVariantBtn').on('click', function() {
            let isWithVariant = ($('#select-type').val() === '1');
            if (isWithVariant) {
                let selectedCount = getSelectedVariantIds().length;
                if (selectedCount >= variantOptions.length) {
                    showToast('All available variants have already been added.', 'warning');
                    return;
                }
            }

            // Check if preceding/current row data is filled
            if (!validateVariantRows(true)) {
                return;
            }

            addVariantRow({}, true);
        });

        $(document).on('click', '.remove-variant-row', function() {
            let currentType = $('#select-type').val();
            if (currentType === '2') {
                return; // cannot delete in without variant
            }
            if ($('#variantTableBody tr').length <= 1) {
                showToast('At least one variant row is required.', 'warning');
                return;
            }
            // Destroy TomSelect instances within the row before removing
            $(this).closest('tr').find('.table-select').each(function() {
                if (this.tomselect) {
                    this.tomselect.destroy();
                }
            });
            $(this).closest('tr').remove();

            // Refresh available options in remaining rows
            refreshAllVariantDropdowns();
        });

        // Existing product variants for edit mode
        let existingVariants = <?= json_encode($productVariants ?: []) ?>;

        // Toggle Variant Section on Type change
        function handleTypeChange(isInitialLoad) {
            let selectedType = $('#select-type').val();

            // Destroy existing row TomSelects before clearing
            $('#variantTableBody .table-tomselect').each(function() {
                if (this.tomselect) {
                    this.tomselect.destroy();
                }
            });
            $('#variantTableBody').empty();

            if (selectedType === '1') {
                // With Variant: Show Add More button, Show Action & Variant column
                $('#variantSectionTitle').text('Variant Details');
                $('#addMoreVariantBtn').show();
                $('.col-action, .col-variant').show();
                $('#variant-section-wrapper').slideDown(200);

                if (isInitialLoad && existingVariants && existingVariants.length > 0) {
                    existingVariants.forEach(function(vData) {
                        addVariantRow(vData, true);
                    });
                } else {
                    addVariantRow({}, true);
                }
            } else if (selectedType === '2') {
                // Without Variant: Hide Add More button, Hide Action & Variant column, Show exactly 1 row (non-deletable)
                $('#variantSectionTitle').text('Product Pricing & Stock Details');
                $('#addMoreVariantBtn').hide();
                $('.col-action, .col-variant').hide();
                $('#variant-section-wrapper').slideDown(200);

                let firstRowData = (isInitialLoad && existingVariants && existingVariants.length > 0) ? existingVariants[0] : {};
                addVariantRow(firstRowData, false);
            } else {
                // Nothing selected
                $('#variant-section-wrapper').slideUp(200);
            }
        }

        $('#select-type').on('change', function() {
            handleTypeChange(false);
        });
        handleTypeChange(true);

        // File upload custom trigger
        $('#selectFileBtn').on('click', function() {
            $('#productImageInput').trigger('click');
        });

        $('#productImageInput').on('change', function(e) {
            let file = e.target.files[0];
            if (file) {
                let validExtensions = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
                if (!validExtensions.includes(file.type)) {
                    showToast('Please select a valid image (JPEG, PNG, WEBP)', 'error');
                    $(this).val('');
                    return;
                }
                if (file.size > 5 * 1024 * 1024) {
                    showToast('Image size cannot exceed 5MB', 'error');
                    $(this).val('');
                    return;
                }

                $('#imageFileNameDisplay').val(file.name);
                $('#remove_image').val('0');

                let reader = new FileReader();
                reader.onload = function(evt) {
                    $('#imagePreview').attr('src', evt.target.result);
                    $('#imagePreviewContainer').removeClass('d-none');
                    if (window.lucide) lucide.createIcons();
                };
                reader.readAsDataURL(file);
            }
        });

        $('#removeImageBtn').on('click', function() {
            $('#productImageInput').val('');
            $('#imageFileNameDisplay').val('');
            $('#imagePreview').attr('src', '');
            $('#imagePreviewContainer').addClass('d-none');
            $('#remove_image').val('1');
        });

        // Dynamic Subcategories loading based on Category selection
        $('#select-category').on('change', function() {
            let categoryId = $(this).val();
            let subSelect = $('#select-sub-category')[0];

            if (subSelect && subSelect.tomselect) {
                let ts = subSelect.tomselect;
                ts.settings.placeholder = 'Select Sub Category';
                ts.clear(true);
                ts.clearOptions();
                ts.inputState();
                ts.refreshOptions(false);
            } else {
                $('#select-sub-category').html('<option value="">Select Sub Category</option>');
            }

            if (!categoryId) return;

            $.ajax({
                url: SITE_URL + 'admin/master/product/store.php',
                type: 'GET',
                data: {
                    action: 'get_subcategories',
                    category_id: categoryId
                },
                dataType: 'json',
                success: function(res) {
                    if (res.status && res.data) {
                        if (subSelect && subSelect.tomselect) {
                            let ts = subSelect.tomselect;
                            ts.clear(true);
                            ts.clearOptions();
                            $.each(res.data, function(idx, item) {
                                ts.addOption({ value: String(item.id), text: item.name });
                            });
                            ts.settings.placeholder = 'Select Sub Category';
                            ts.inputState();
                            ts.refreshOptions(false);
                        } else {
                            let options = '<option value="">Select Sub Category</option>';
                            $.each(res.data, function(idx, item) {
                                options += '<option value="' + item.id + '">' + item.name + '</option>';
                            });
                            $('#select-sub-category').html(options);
                        }
                    }
                }
            });
        });

        // Helper function to update TomSelect dropdown with placeholder
        function updateDropdownOptions(el, placeholderText, items, labelFormatter) {
            if (el && el.tomselect) {
                let ts = el.tomselect;
                ts.settings.placeholder = placeholderText;
                ts.clear(true);
                ts.clearOptions();
                if (items && items.length) {
                    $.each(items, function(i, item) {
                        let text = labelFormatter ? labelFormatter(item) : item.name;
                        ts.addOption({ value: String(item.id), text: text });
                    });
                }
                ts.inputState();
                ts.refreshOptions(false);
            } else {
                let options = '<option value="">' + placeholderText + '</option>';
                if (items && items.length) {
                    $.each(items, function(i, item) {
                        let text = labelFormatter ? labelFormatter(item) : item.name;
                        options += '<option value="' + item.id + '">' + text + '</option>';
                    });
                }
                $(el).html(options);
            }
        }

        // jQuery Validation Rules
        let validationRules = {
            type: { required: true },
            category_id: { required: true },
            sub_category_id: { required: true },
            name: { required: true, minlength: 2, maxlength: 70 },
            tax_id: { required: true }
        };

        let validationMessages = {
            type: { required: "Please select type" },
            category_id: { required: "Please select category" },
            sub_category_id: { required: "Please select sub category" },
            name: { 
                required: "Please enter product name", 
                minlength: "Product name must be at least 2 characters",
                maxlength: "Product name cannot exceed 70 characters"
            },
            tax_id: { required: "Please select GST" }
        };

        $("#productForm").validate({
            rules: validationRules,
            messages: validationMessages,
            errorElement: "span",
            errorClass: "validation-error text-danger",
            ignore: ':hidden:not(#description, #productImageInput, .variant-select)',
            errorPlacement: function(error, element) {
                if (element.hasClass('form-select') && element[0].tomselect) {
                    error.insertAfter($(element[0].tomselect.wrapper));
                } else if (element.attr('name') === 'image') {
                    error.insertAfter(element.closest('.input-group'));
                } else {
                    error.insertAfter(element);
                }
            },
            submitHandler: function(form) {
                // Validate all variant table rows before submit
                if (!validateVariantRows(false)) {
                    return false;
                }

                // Populate description from Quill
                if (quill) {
                    let html = quill.root.innerHTML;
                    if (quill.getText().trim().length === 0 && !html.includes('<img')) {
                        html = '';
                    }
                    $('#description').val(html);
                }

                let formData = new FormData(form);
                let $btns = $("#submitBtn");
                let $loaders = $("#submitLoader, .submit-loader");
                let $texts = $("#submitText, .submitText");
                let originalText = "<?= $isEdit ? 'Update' : 'Submit' ?>";

                $.ajax({
                    url: SITE_URL + "admin/master/product/store.php",
                    type: "POST",
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: "json",
                    beforeSend: function() {
                        $btns.prop("disabled", true);
                        $texts.text("Saving...");
                        $loaders.removeClass("d-none");
                    },
                    success: function(response) {
                        if (response.status === true) {
                            showToast(response.message, "success");
                            setTimeout(function() {
                                window.location.href = SITE_URL + 'product';
                            }, 1000);
                        } else {
                            showToast(response.message, "error");
                        }
                    },
                    error: function(xhr) {
                        console.log(xhr.responseText);
                        showToast("Something went wrong. Please try again.", "error");
                    },
                    complete: function() {
                        $btns.prop("disabled", false);
                        $texts.text(originalText);
                        $loaders.addClass("d-none");
                    }
                });
                return false;
            }
        });
    });
</script>
</body>
</html>
