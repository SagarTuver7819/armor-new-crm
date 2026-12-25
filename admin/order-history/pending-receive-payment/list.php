<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

checkPermissionOrDeny('pending-receive-payment', 'views');

$pageNm = 'Pending / Receive Payment';
$breadcrumbType = 'list';
$showAdd = false;
$showSettingsOption = false; // Disable settings dropdown (Print / Excel)
$module = 'pending-receive-payment';
include BASE_PATH . '/component/breadcrumb.php';

// Fetch customers list for dropdown
$customers = db_rows("SELECT c.id, c.firm_name, c.person_name, c.client_code,
                             COUNT(o.id) AS total_orders
                      FROM customer c
                      LEFT JOIN orders o ON o.customer_id = c.id
                      WHERE c.status = 1
                      GROUP BY c.id
                      ORDER BY c.firm_name ASC, c.person_name ASC");

$paymentTypes = db_rows("SELECT id, name FROM payment_type WHERE status = 1 ORDER BY name ASC");
?>

<div class="row g-3">
    <!-- Filter Card: Customer Dropdown -->
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body p-3">
                <div class="row align-items-center g-2">
                    <div class="col-md-5 col-sm-12">
                        <label class="form-label fw-bold text-dark mb-1">
                            <i data-lucide="user-check" class="fs-15 me-1 text-primary"></i>
                            Select Customer
                        </label>
                        <select id="selectCustomer" class="form-select">
                            <option value="">Select Customer</option>
                            <?php foreach ($customers as $cust): ?>
                                <?php
                                $displayName = !empty($cust['firm_name']) ? $cust['firm_name'] : $cust['person_name'];
                                if (!empty($cust['client_code'])) {
                                    $displayName .= ' [' . $cust['client_code'] . ']';
                                }
                                if ((int)$cust['total_orders'] > 0) {
                                    $displayName .= ' (' . $cust['total_orders'] . ' Orders)';
                                }
                                ?>
                                <option value="<?= (int)$cust['id'] ?>" data-name="<?= htmlspecialchars(!empty($cust['firm_name']) ? $cust['firm_name'] : $cust['person_name']) ?>">
                                    <?= htmlspecialchars($displayName) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-7 col-sm-12 text-md-end text-sm-start mt-md-4 mt-2">
                        <span class="text-muted small">Select a customer above to view all their orders, payment received, and pending balances.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Results Section (Matches user's exact screenshot design) -->
    <div class="col-12" id="customerOrdersContainer">
        <!-- Summary Banner / Customer header (Matches Screenshot: 2. Against Armor Order — Payment Receive) -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <i data-lucide="file-text" class="fs-16 text-primary"></i>
                    <h6 class="mb-0 fw-bold text-dark fs-15">
                        2. Against Armor Order — <span class="text-primary">Payment Receive</span>
                    </h6>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="badge bg-light text-dark border px-3 py-2 fs-13">
                        Total Orders: <strong id="lblTotalOrders">0</strong>
                    </span>
                    <span class="badge bg-success-subtle text-success border border-success px-3 py-2 fs-13">
                        Total Received: <strong id="lblTotalReceived">₹0.00</strong>
                    </span>
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-3 py-2 fs-13">
                        Total Pending: <strong id="lblTotalPending">₹0.00</strong>
                    </span>
                </div>
            </div>
            <div class="card-body p-3">
                <!-- Customer Name line exactly as shown in screenshot -->
                <div class="mb-3 pb-2 border-bottom">
                    <span class="fw-bold text-dark fs-14">Customer:</span>
                    <span class="fw-bold text-dark fs-14 ms-1 text-uppercase" id="lblCustomerName">All Customers (Pending Payments)</span>
                </div>

                <!-- Orders Table matching the user's screenshot layout -->
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0" id="ordersPaymentTable">
                        <thead class="table-light">
                            <tr>
                                <th class="text-start py-2 px-3 fw-semibold text-white bg-primary fs-13" id="thCustomerCol">Customer</th>
                                <th class="text-start py-2 px-3 fw-semibold text-white bg-primary fs-13">Order No</th>
                                <th class="text-start py-2 px-3 fw-semibold text-white bg-primary fs-13">Date</th>
                                <th class="text-start py-2 px-3 fw-semibold text-white bg-primary fs-13">Order Amount</th>
                                <th class="text-start py-2 px-3 fw-semibold text-white bg-primary fs-13">Payment Status</th>
                                <th class="text-start py-2 px-3 fw-semibold text-white bg-primary fs-13">Receive</th>
                                <th class="text-start py-2 px-3 fw-semibold text-white bg-primary fs-13">Pending Payment</th>
                            </tr>
                        </thead>
                        <tbody id="ordersPaymentTbody">
                            <!-- Populated dynamically via AJAX -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Payment Received (Same reusable modal from orders) -->
<div class="modal fade" id="paymentReceivedModal" tabindex="-1" aria-labelledby="paymentReceivedModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-sm border-0">
            <div class="modal-header bg-light py-2 px-3 border-bottom align-items-center">
                <h6 class="modal-title d-flex align-items-center fw-bold mb-0 text-dark" id="paymentReceivedModalLabel">
                    <i data-lucide="banknote" class="fs-16 me-2 text-success"></i>
                    <span>Payment Received</span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-3">
                <form id="paymentReceivedForm">
                    <input type="hidden" name="order_id" id="payOrderId" value="">
                    <input type="hidden" name="customer_id" id="payCustomerId" value="">

                    <!-- Party / Customer Name -->
                    <div class="mb-3">
                        <label class="form-label text-muted small mb-1">Party / Customer Name</label>
                        <input type="text" name="customer_name" id="payCustomerName" class="form-control bg-light" readonly>
                    </div>

                    <!-- Against Order Number -->
                    <div class="mb-3">
                        <label class="form-label text-muted small mb-1">Against Order Number</label>
                        <input type="text" name="order_no" id="payOrderNo" class="form-control bg-light" readonly>
                    </div>

                    <!-- Order Amount -->
                    <div class="mb-3">
                        <label class="form-label text-muted small mb-1">Order Amount</label>
                        <input type="text" name="order_amount" id="payOrderAmount" class="form-control bg-light" readonly>
                        <input type="hidden" id="payTotalPaidAmount" value="0">
                        <input type="hidden" id="payPendingAmount" value="0">
                    </div>

                    <!-- Payment Received Amount * -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-semibold text-dark mb-0">Payment Received Amount <span class="text-danger">*</span></label>
                            <span class="text-muted small" id="payMaxAllowedNotice">Max: <span class="fw-bold text-danger" id="payMaxAllowedVal">0</span></span>
                        </div>
                        <input type="number" step="1" min="1" name="payment_received_amount" id="payReceivedAmount" class="form-control" required placeholder="Enter amount" onkeydown="if(event.key === '.' || event.key === ','){ event.preventDefault(); }">
                    </div>

                    <!-- Payment Type * -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark mb-1">Payment Type <span class="text-danger">*</span></label>
                        <select name="payment_type_id" id="payPaymentType" class="form-select" required>
                            <option value="">--- Select Payment Type ---</option>
                            <?php foreach ($paymentTypes as $pt): ?>
                                <option value="<?= (int)$pt['id'] ?>">
                                    <?= htmlspecialchars($pt['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Remark -->
                    <div class="mb-3">
                        <label class="form-label text-muted small mb-1">Remark</label>
                        <textarea name="remark" id="payRemark" rows="3" class="form-control" placeholder="Remark"></textarea>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <button type="button" class="btn btn-light px-3" data-bs-dismiss="modal">
                            CANCEL
                        </button>
                        <button type="submit" class="btn btn-primary px-3 d-inline-flex align-items-center gap-1" id="btnSavePayment">
                            <i data-lucide="save" class="fs-14"></i>
                            <span>SAVE PAYMENT</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include BASE_PATH . '/include/footer.php'; ?>

<script>
    $(document).ready(function() {
        const ordersAjaxUrl = '<?= SITE_URL ?>admin/order-history/pending-receive-payment/ajax.php';
        const orderActionUrl = '<?= SITE_URL ?>admin/order-history/all-orders/ajax_action.php';

        let custTomSelect = null;
        const custEl = document.getElementById('selectCustomer');

        if (custEl) {
            if (custEl.tomselect) {
                custTomSelect = custEl.tomselect;
            } else if (typeof TomSelect !== 'undefined') {
                try {
                    custTomSelect = new TomSelect(custEl, {
                        create: false,
                        plugins: ['dropdown_input'],
                        allowEmptyOption: true,
                        sortField: [{
                            field: '$order'
                        }, {
                            field: '$score'
                        }]
                    });
                } catch (err) {
                    custTomSelect = custEl.tomselect || null;
                }
            }

            if (custTomSelect) {
                custTomSelect.on('change', function(value) {
                    handleCustomerSelected(value);
                });
            }
        }

        // jQuery change fallback for native or TomSelect
        $('#selectCustomer').on('change', function() {
            handleCustomerSelected($(this).val());
        });

        function handleCustomerSelected(custId) {
            loadCustomerOrders(custId || '');
        }

        function loadCustomerOrders(customerId) {
            const isAll = !customerId;
            const totalCols = isAll ? 7 : 6;

            if (isAll) {
                $('#thCustomerCol').show();
            } else {
                $('#thCustomerCol').hide();
            }

            $('#ordersPaymentTbody').html(`<tr><td colspan="${totalCols}" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2 text-primary"></div>Loading orders...</td></tr>`);

            $.ajax({
                url: ordersAjaxUrl,
                type: 'GET',
                data: {
                    action: 'get_customer_orders',
                    customer_id: customerId || ''
                },
                dataType: 'json',
                success: function(res) {
                    if (!res.status) {
                        $('#ordersPaymentTbody').html(`<tr><td colspan="${totalCols}" class="text-center py-4 text-danger">${res.message || 'Error fetching data.'}</td></tr>`);
                        return;
                    }

                    $('#lblCustomerName').text(res.customer.name || (isAll ? 'All Customers (Pending Payments)' : '-'));
                    $('#lblTotalOrders').text(res.summary.total_orders);
                    $('#lblTotalReceived').text('₹' + res.summary.total_received_formatted);
                    $('#lblTotalPending').text('₹' + res.summary.total_pending_formatted);

                    if (!res.orders || res.orders.length === 0) {
                        const emptyMsg = isAll ? 'No pending payment orders found across any customer.' : 'No orders found for this customer.';
                        $('#ordersPaymentTbody').html(`<tr><td colspan="${totalCols}" class="text-center py-4 text-muted">${emptyMsg}</td></tr>`);
                        return;
                    }

                    let html = '';
                    res.orders.forEach(function(ord) {
                        // Payment Status Badge using standard Theme Bootstrap classes
                        let statusBadge = '';
                        if (ord.is_paid) {
                            statusBadge = `<span class="badge bg-success-subtle text-success border border-success fw-bold px-2 py-1">RECEIVED ${ord.order_amount_formatted}</span>`;
                        } else if (ord.is_partial) {
                            statusBadge = `<span class="badge bg-warning-subtle text-warning-emphasis border border-warning fw-bold px-2 py-1">PARTIAL RECEIVED ${ord.received_amount_formatted}</span>`;
                        } else {
                            statusBadge = `<span class="badge bg-danger-subtle text-danger border border-danger fw-bold px-2 py-1">PENDING</span>`;
                        }

                        // Receive Column:
                        // If fully paid: "-"
                        // If pending / partial: Clickable "Receive Payment" button
                        let receiveCol = '';
                        if (ord.is_paid) {
                            receiveCol = '<span class="text-muted fw-bold">-</span>';
                        } else {
                            const targetCustId = ord.customer_id || res.customer.id;
                            const targetCustName = ord.customer_name || res.customer.name;
                            receiveCol = `<button type="button" class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1 btn-pay-now"
                                        data-id="${ord.enc_id}"
                                        data-orderno="${escapeHtml(ord.order_no)}"
                                        data-customerid="${targetCustId}"
                                        data-customer="${escapeHtml(targetCustName)}"
                                        data-amount="${ord.order_amount}"
                                        data-pending="${ord.pending_amount}">
                                        <i data-lucide="banknote" class="fs-12"></i>
                                        <span>Receive Payment</span>
                                      </button>`;
                        }

                        // Pending Payment column
                        let pendingCol = '';
                        if (ord.pending_amount > 0) {
                            pendingCol = `<span class="fw-bold text-danger">₹${ord.pending_amount_formatted}</span>`;
                        } else {
                            pendingCol = `<span class="text-success fw-semibold">₹0.00</span>`;
                        }

                        const custCell = isAll ? `<td class="text-start py-2 px-3 fw-semibold text-dark">${escapeHtml(ord.customer_name || '-')}</td>` : '';

                        html += `<tr>
                        ${custCell}
                        <td class="text-start py-2 px-3 fw-bold text-dark">${escapeHtml(ord.order_no)}</td>
                        <td class="text-start py-2 px-3 text-secondary">${escapeHtml(ord.date)}</td>
                        <td class="text-start py-2 px-3 text-dark fw-semibold">${ord.order_amount_formatted}</td>
                        <td class="text-start py-2 px-3">${statusBadge}</td>
                        <td class="text-start py-2 px-3">${receiveCol}</td>
                        <td class="text-start py-2 px-3">${pendingCol}</td>
                    </tr>`;
                    });

                    $('#ordersPaymentTbody').html(html);
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', status, error, xhr.responseText);
                    $('#ordersPaymentTbody').html(`<tr><td colspan="${totalCols}" class="text-center py-4 text-danger">Server error while loading orders (${status} - ${error}).</td></tr>`);
                }
            });
        }

        // Load all pending payment orders by default on page load
        loadCustomerOrders('');

        // Load Master Payment Types into dropdown and sync with TomSelect
        function loadPaymentTypes(selectedType = '') {
            const selectEl = document.getElementById('payPaymentType');
            if (!selectEl) return;

            $.ajax({
                url: orderActionUrl,
                type: 'GET',
                data: {
                    action: 'get_payment_types'
                },
                dataType: 'json',
                success: function(res) {
                    if (res.status && Array.isArray(res.data) && res.data.length > 0) {
                        if (selectEl.tomselect) {
                            const ts = selectEl.tomselect;
                            ts.clear();
                            ts.clearOptions();
                            ts.addOption({
                                value: '',
                                text: '--- Select Payment Type ---',
                                $order: 1
                            });
                            let order = 2;
                            res.data.forEach(function(pt) {
                                ts.addOption({
                                    value: String(pt.id),
                                    text: pt.name,
                                    $order: order++
                                });
                            });
                            ts.refreshOptions(false);
                            if (selectedType) {
                                ts.setValue(String(selectedType));
                            } else {
                                ts.setValue('');
                            }
                        } else {
                            let options = '<option value="">--- Select Payment Type ---</option>';
                            res.data.forEach(function(pt) {
                                const isSel = (String(pt.id) === String(selectedType)) ? 'selected' : '';
                                options += `<option value="${pt.id}" ${isSel}>${escapeHtml(pt.name)}</option>`;
                            });
                            $(selectEl).html(options);
                        }
                    }
                }
            });
        }

        let currentOrderPendingAmount = 0;

        // Trigger Payment Modal
        $(document).on('click', '.btn-pay-now', function(e) {
            e.preventDefault();
            const orderId = $(this).data('id');
            const orderNo = $(this).data('orderno') || '';
            const customerId = $(this).data('customerid') || '';
            const customerName = $(this).data('customer') || '';
            const amount = $(this).data('amount') || 0;

            $('#payOrderId').val(orderId);
            $('#payCustomerId').val(customerId);
            $('#payCustomerName').val(customerName);
            $('#payOrderNo').val(orderNo);
            $('#payOrderAmount').val(amount);
            $('#payReceivedAmount').val('');
            $('#payRemark').val('');

            loadPaymentTypes();

            // Fetch up-to-date summary
            $.ajax({
                url: orderActionUrl,
                type: 'GET',
                data: {
                    action: 'get_order_payment_summary',
                    order_id: orderId
                },
                dataType: 'json',
                success: function(summary) {
                    if (summary.status) {
                        currentOrderPendingAmount = parseInt(summary.pending_amount, 10) || 0;
                        $('#payTotalPaidAmount').val(summary.total_paid);
                        $('#payPendingAmount').val(summary.pending_amount);
                        $('#payMaxAllowedVal').text(currentOrderPendingAmount);
                        $('#payReceivedAmount').attr('max', currentOrderPendingAmount);

                        if (currentOrderPendingAmount <= 0) {
                            alert('This order is already fully paid.');
                            return;
                        }

                        const modalEl = document.getElementById('paymentReceivedModal');
                        const myModal = new bootstrap.Modal(modalEl);
                        myModal.show();

                        // Re-sync payment types on modal shown
                        $(modalEl).one('shown.bs.modal', function() {
                            loadPaymentTypes();
                            $('#payReceivedAmount').focus();
                        });
                    } else {
                        alert(summary.message || 'Error retrieving payment details');
                    }
                },
                error: function() {
                    alert('Could not connect to server.');
                }
            });
        });

        // Enforce max amount on payment input
        $('#payReceivedAmount').on('input', function() {
            let val = parseInt($(this).val(), 10) || 0;
            if (currentOrderPendingAmount > 0 && val > currentOrderPendingAmount) {
                $(this).val(currentOrderPendingAmount);
                if (typeof showToast === 'function') {
                    showToast(`Payment cannot exceed pending amount of ${currentOrderPendingAmount}`, 'warning');
                }
            }
        });

        // Submit Payment Form
        $('#paymentReceivedForm').on('submit', function(e) {
            e.preventDefault();

            const receivedVal = parseInt($('#payReceivedAmount').val(), 10) || 0;
            if (receivedVal <= 0) {
                alert('Please enter a valid payment amount.');
                return;
            }

            if (currentOrderPendingAmount > 0 && receivedVal > currentOrderPendingAmount) {
                alert(`Payment amount cannot exceed pending amount of ${currentOrderPendingAmount}.`);
                return;
            }

            const $btn = $('#btnSavePayment');
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');

            const formData = new FormData(this);
            formData.append('action', 'save_order_payment');

            $.ajax({
                url: orderActionUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(res) {
                    $btn.prop('disabled', false).html('<i data-lucide="save" class="fs-14"></i><span>SAVE PAYMENT</span>');
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }

                    if (res.status) {
                        const modalEl = document.getElementById('paymentReceivedModal');
                        const modalInstance = bootstrap.Modal.getInstance(modalEl);
                        if (modalInstance) {
                            modalInstance.hide();
                        }

                        if (typeof showToast === 'function') {
                            showToast(res.message, 'success');
                        } else {
                            alert(res.message);
                        }

                        // Reload customer orders table
                        const currentCustId = $('#selectCustomer').val();
                        if (currentCustId) {
                            loadCustomerOrders(currentCustId);
                        }
                    } else {
                        if (typeof showToast === 'function') {
                            showToast(res.message || 'Error saving payment', 'error');
                        } else {
                            alert(res.message || 'Error saving payment');
                        }
                    }
                },
                error: function() {
                    $btn.prop('disabled', false).html('<i data-lucide="save" class="fs-14"></i><span>SAVE PAYMENT</span>');
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }
                    alert('Server error occurred while saving payment.');
                }
            });
        });

        function escapeHtml(text) {
            if (!text) return '';
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }
    });
</script>