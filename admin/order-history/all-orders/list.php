<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

checkPermissionOrDeny('all-orders', 'views');

$pageNm = 'All Orders';
$tbl = 'orders';
$showAdd = hasPermission('all-orders', 'adds');
$breadcrumbType = 'list';
$addType = 'redirect';
$addUrl = SITE_URL . 'all-orders/add';
$fields = 'order_no:Order No, customer_name:Customer, order_date:Date, grand_total:Amount';
$module = 'all-orders';
include BASE_PATH . '/component/breadcrumb.php';

$paymentTypes = db_rows("SELECT id, name FROM payment_type WHERE status = 1 ORDER BY name ASC");

$ajaxUrl = SITE_URL . 'admin/order-history/all-orders/ajax.php';
$tableHeaders = [
    'No.',
    'Order No.',
    'Approved By',
    'Quotation No.',
    'Order Date',
    'Status',
    'Dispatch Order Status',
    'Company Name',
    'Customer Name',
    'Client Code',
    'Sales Person Name',
    'Order Type',
    'Order Amount',
    'LR Number',
    'LR Attachment',
    'Actions'
];
$tableClass = 'order-horizontal-scroll-table';
$tableContainerClass = 'order-horizontal-scroll-container';
include BASE_PATH . '/component/datatable.php';
?>

<!-- Modal: View PDF Attachment Information -->
<div class="modal fade" id="attachmentModal" tabindex="-1" aria-labelledby="attachmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-sm border-0">
            <!-- Modal Header matching CRM Theme -->
            <div class="modal-header bg-light py-2 px-3 border-bottom align-items-center">
                <h6 class="modal-title d-flex align-items-center fw-bold mb-0 text-dark" id="attachmentModalLabel">
                    <i data-lucide="paperclip" class="fs-16 me-2 text-primary"></i>
                    <span>View PDF Attachment Information</span>
                </h6>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-icon btn-light btn-refresh-attachments text-secondary" title="Refresh">
                        <i data-lucide="refresh-cw" class="fs-14"></i>
                    </button>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <div class="modal-body p-3">
                <input type="hidden" id="modalOrderId" value="">

                <!-- Upload Section matching CRM Theme -->
                <div class="card bg-light border p-3 mb-3 shadow-none">
                    <div class="fw-semibold text-dark mb-1">Add Attachment</div>
                    <label class="form-label text-muted small mb-2">Select PDF File</label>

                    <form id="attachmentUploadForm" enctype="multipart/form-data">
                        <input type="file" id="attachmentFileInput" name="attachment_file" class="d-none" accept=".pdf,application/pdf">
                        <div class="input-group">
                            <input type="text" id="attachmentFileDisplay" class="form-control bg-white" placeholder="No File Selected" readonly>
                            <button class="btn btn-danger px-3 d-flex align-items-center gap-1" type="button" id="btnSelectAttachmentFile">
                                <i data-lucide="upload" class="fs-14"></i>
                                <span>SELECT FILE</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Attachments Table -->
                <div class="table-responsive border rounded" style="max-height: 320px; overflow-y: auto;">
                    <table class="table table-hover table-bordered mb-0 align-middle" id="attachmentTable">
                        <thead class="table-light">
                            <tr>
                                <th class="fw-semibold py-2">PDF Name</th>
                                <th class="text-center fw-semibold py-2" style="width: 100px;">Download</th>
                                <th class="text-center fw-semibold py-2" style="width: 75px;">View</th>
                                <th class="text-center fw-semibold py-2" style="width: 85px;">Delete</th>
                            </tr>
                        </thead>
                        <tbody id="attachmentTableBody">
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">
                                    <span class="spinner-border spinner-border-sm me-2" role="status"></span> Loading attachments...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Submit Button matching CRM Theme -->
                <div class="text-center mt-3">
                    <button type="button" class="btn btn-primary px-4 d-inline-flex align-items-center gap-1" id="btnSubmitAttachment">
                        <i data-lucide="check" class="fs-14"></i>
                        <span>SUBMIT</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Preview Attachment (Image / PDF Viewer) -->
<div class="modal fade" id="previewAttachmentModal" tabindex="-1" aria-hidden="true" style="z-index: 1065;">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-light py-2 px-3 border-bottom">
                <h6 class="modal-title mb-0 fw-semibold text-dark d-flex align-items-center gap-2" id="previewModalTitle">
                    <i data-lucide="file-text" class="fs-15 text-primary"></i>
                    <span>Preview Attachment</span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-2 text-center bg-light" style="min-height: 500px;">
                <div id="previewContainer" class="w-100 h-100 d-flex justify-content-center align-items-center">
                    <!-- Populated dynamically via JS -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Payment Received -->
<div class="modal fade" id="paymentReceivedModal" tabindex="-1" aria-labelledby="paymentReceivedModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-sm border-0">
            <!-- Modal Header matching CRM Theme -->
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

                    <!-- Payment Type * (Loaded from master payment_type) -->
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

<?php
include BASE_PATH . '/include/footer.php';
?>

<script>
    $(document).ready(function() {
        const ajaxActionUrl = '<?= SITE_URL ?>admin/order-history/all-orders/ajax_action.php';
        let currentOrderId = '';
        let selectedFile = null;

        // Open Attachment Modal
        $(document).on('click', '.btn-order-attachments', function(e) {
            e.preventDefault();
            currentOrderId = $(this).data('id');
            const orderNo = $(this).data('orderno') || '';

            $('#modalOrderId').val(currentOrderId);
            $('#attachmentModalLabel span').text('View PDF Attachment Information' + (orderNo ? ' - ' + orderNo : ''));
            resetUploadForm();

            const myModal = new bootstrap.Modal(document.getElementById('attachmentModal'));
            myModal.show();

            loadAttachments(currentOrderId);
        });

        // File input trigger
        $('#btnSelectAttachmentFile').on('click', function() {
            $('#attachmentFileInput').trigger('click');
        });

        $('#attachmentFileInput').on('change', function(e) {
            if (e.target.files && e.target.files.length > 0) {
                const file = e.target.files[0];
                const ext = file.name.split('.').pop().toLowerCase();
                if (ext !== 'pdf') {
                    if (typeof showToast === 'function') {
                        showToast('Only PDF files are allowed.', 'error');
                    } else {
                        alert('Only PDF files are allowed.');
                    }
                    $(this).val('');
                    selectedFile = null;
                    $('#attachmentFileDisplay').val('');
                    return;
                }
                selectedFile = file;
                $('#attachmentFileDisplay').val(selectedFile.name);
            } else {
                selectedFile = null;
                $('#attachmentFileDisplay').val('');
            }
        });

        // Reset upload form
        function resetUploadForm() {
            selectedFile = null;
            $('#attachmentFileInput').val('');
            $('#attachmentFileDisplay').val('');
            $('#btnSubmitAttachment').prop('disabled', false).html('SUBMIT');
        }

        // Refresh Button in Modal Header
        $('.btn-refresh-attachments').on('click', function() {
            if (currentOrderId) {
                loadAttachments(currentOrderId);
            }
        });

        // Load attachments list
        function loadAttachments(orderId) {
            $('#attachmentTableBody').html(`
            <tr>
                <td colspan="4" class="text-center py-4 text-muted">
                    <span class="spinner-border spinner-border-sm me-2" role="status"></span> Loading attachments...
                </td>
            </tr>
        `);

            $.ajax({
                url: ajaxActionUrl,
                type: 'GET',
                data: {
                    action: 'get_attachments',
                    order_id: orderId
                },
                dataType: 'json',
                success: function(res) {
                    if (res.status && Array.isArray(res.data) && res.data.length > 0) {
                        let html = '';
                        res.data.forEach(function(item) {
                            html += `
                            <tr>
                                <td class="align-middle text-break text-dark fw-medium">
                                    <div class="d-flex align-items-center gap-2">
                                        <i data-lucide="${item.is_pdf ? 'file-text' : 'image'}" class="fs-16 ${item.is_pdf ? 'text-danger' : 'text-info'}"></i>
                                        <span>${escapeHtml(item.file_name)}</span>
                                    </div>
                                </td>
                                <td class="text-center align-middle">
                                    <a href="${item.url}" download="${escapeHtml(item.file_name)}" class="btn btn-sm btn-icon btn-light text-warning" title="Download">
                                        <i data-lucide="download" class="fs-15"></i>
                                    </a>
                                </td>
                                <td class="text-center align-middle">
                                    <a href="javascript:void(0);" class="btn-view-att btn btn-sm btn-icon btn-light text-primary" 
                                       data-url="${item.url}" 
                                       data-name="${escapeHtml(item.file_name)}"
                                       data-ispdf="${item.is_pdf ? '1' : '0'}"
                                       title="View">
                                        <i data-lucide="eye" class="fs-15"></i>
                                    </a>
                                </td>
                                <td class="text-center align-middle">
                                    <button type="button" class="btn btn-sm btn-icon btn-light text-danger btn-delete-att" 
                                            data-id="${item.id}" 
                                            title="Delete">
                                        <i data-lucide="trash-2" class="fs-15"></i>
                                    </button>
                                </td>
                            </tr>
                        `;
                        });
                        $('#attachmentTableBody').html(html);
                    } else {
                        $('#attachmentTableBody').html(`
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">
                                <i data-lucide="file-text" class="d-block mx-auto mb-1 text-secondary" style="width: 28px; height: 28px;"></i>
                                No attachments uploaded yet.
                            </td>
                        </tr>
                    `);
                    }

                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }
                },
                error: function() {
                    $('#attachmentTableBody').html(`
                    <tr>
                        <td colspan="4" class="text-center py-3 text-danger">
                            Failed to load attachments. Please try again.
                        </td>
                    </tr>
                `);
                }
            });
        }

        // Submit / Upload Attachment
        $('#btnSubmitAttachment').on('click', function() {
            if (!selectedFile) {
                if (typeof showToast === 'function') {
                    showToast('Please select a file first.', 'error');
                } else {
                    alert('Please select a file first.');
                }
                return;
            }

            const formData = new FormData();
            formData.append('action', 'upload_attachment');
            formData.append('order_id', currentOrderId);
            formData.append('attachment_file', selectedFile);

            const $btn = $(this);
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Uploading...');

            $.ajax({
                url: ajaxActionUrl,
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                dataType: 'json',
                success: function(res) {
                    $btn.prop('disabled', false).html('SUBMIT');
                    if (res.status) {
                        if (typeof showToast === 'function') {
                            showToast(res.message, 'success');
                        }
                        resetUploadForm();
                        loadAttachments(currentOrderId);
                    } else {
                        if (typeof showToast === 'function') {
                            showToast(res.message, 'error');
                        } else {
                            alert(res.message);
                        }
                    }
                },
                error: function() {
                    $btn.prop('disabled', false).html('SUBMIT');
                    if (typeof showToast === 'function') {
                        showToast('An error occurred during upload.', 'error');
                    } else {
                        alert('An error occurred during upload.');
                    }
                }
            });
        });

        // View Attachment Click
        $(document).on('click', '.btn-view-att', function(e) {
            e.preventDefault();
            const url = $(this).data('url');
            const name = $(this).data('name');
            const isPdf = $(this).data('ispdf') === 1 || $(this).data('ispdf') === '1';

            $('#previewModalTitle').text(name);

            if (isPdf) {
                $('#previewContainer').html(`
                <iframe src="${url}#toolbar=1" style="width: 100%; height: 75vh; border: none; border-radius: 4px; background: #fff;"></iframe>
            `);
            } else {
                $('#previewContainer').html(`
                <img src="${url}" class="img-fluid rounded shadow" style="max-height: 75vh; object-fit: contain;">
            `);
            }

            const previewModal = new bootstrap.Modal(document.getElementById('previewAttachmentModal'));
            previewModal.show();

            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });

        // Delete Attachment Click
        $(document).on('click', '.btn-delete-att', function(e) {
            e.preventDefault();
            const attId = $(this).data('id');

            Swal.fire({
                title: 'Delete Attachment?',
                text: 'Are you sure you want to delete this attachment?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef5350',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: ajaxActionUrl,
                        type: 'POST',
                        data: {
                            action: 'delete_attachment',
                            attachment_id: attId
                        },
                        dataType: 'json',
                        success: function(res) {
                            if (res.status) {
                                if (typeof showToast === 'function') {
                                    showToast(res.message, 'success');
                                }
                                loadAttachments(currentOrderId);
                            } else {
                                if (typeof showToast === 'function') {
                                    showToast(res.message, 'error');
                                } else {
                                    alert(res.message);
                                }
                            }
                        },
                        error: function() {
                            if (typeof showToast === 'function') {
                                showToast('Error deleting attachment.', 'error');
                            } else {
                                alert('Error deleting attachment.');
                            }
                        }
                    });
                }
            });
        });

        // Load Master Payment Types into dropdown
        function loadPaymentTypes(selectedType = '') {
            const $select = $('#payPaymentType');

            $.ajax({
                url: ajaxActionUrl,
                type: 'GET',
                data: {
                    action: 'get_payment_types'
                },
                dataType: 'json',
                success: function(res) {
                    if (res.status && Array.isArray(res.data) && res.data.length > 0) {
                        let options = '<option value="">--- Select Payment Type ---</option>';
                        res.data.forEach(function(pt) {
                            const isSel = (String(pt.id) === String(selectedType)) ? 'selected' : '';
                            options += `<option value="${pt.id}" ${isSel}>${escapeHtml(pt.name)}</option>`;
                        });
                        $select.html(options);
                    }
                }
            });
        }

        let currentOrderPendingAmount = 0;

        // Open Payment Received Modal
        $(document).on('click', '.btn-payment-received', function(e) {
            e.preventDefault();
            const orderId = $(this).data('id');
            const customerName = $(this).data('customer') || '';
            const customerId = $(this).data('customerid') || 0;
            const orderNo = $(this).data('orderno') || '';
            const fallbackOrderAmount = Math.round(parseFloat($(this).data('amount')) || 0);

            $('#payOrderId').val(orderId);
            $('#payCustomerId').val(customerId);
            $('#payCustomerName').val(customerName);
            $('#payOrderNo').val(orderNo);
            $('#payOrderAmount').val(fallbackOrderAmount > 0 ? fallbackOrderAmount : '0');
            $('#payTotalPaidAmount').val('Loading...');
            $('#payPendingAmount').val('Loading...');
            $('#payReceivedAmount').val('').attr('max', fallbackOrderAmount);
            $('#payMaxAllowedVal').text(fallbackOrderAmount);
            $('#payPaymentType').val('');
            $('#payRemark').val('Payment received from ' + customerName + ' against Order ' + orderNo);
            currentOrderPendingAmount = fallbackOrderAmount;

            loadPaymentTypes();

            const payModal = new bootstrap.Modal(document.getElementById('paymentReceivedModal'));
            payModal.show();

            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            // Fetch live payment summary (total order, paid, pending)
            $.ajax({
                url: ajaxActionUrl,
                type: 'GET',
                data: {
                    action: 'get_order_payment_summary',
                    order_id: orderId
                },
                dataType: 'json',
                success: function(res) {
                    if (res.status) {
                        const totalAmt = parseInt(res.order_amount, 10) || 0;
                        const totalPaid = parseInt(res.total_paid, 10) || 0;
                        const pendingAmt = parseInt(res.pending_amount, 10) || 0;

                        currentOrderPendingAmount = pendingAmt;

                        $('#payOrderAmount').val(totalAmt);
                        $('#payTotalPaidAmount').val(totalPaid);
                        $('#payPendingAmount').val(pendingAmt);
                        $('#payMaxAllowedVal').text(pendingAmt);
                        $('#payReceivedAmount').attr('max', pendingAmt);

                        if (pendingAmt <= 0) {
                            $('#payReceivedAmount').val('0').prop('disabled', true);
                            $('#btnSavePayment').prop('disabled', true).html('<i data-lucide="check-circle" class="fs-14"></i> <span>FULLY PAID</span>');
                            if (typeof showToast === 'function') {
                                showToast('This order has already been fully paid!', 'info');
                            }
                        } else {
                            $('#payReceivedAmount').val(pendingAmt).prop('disabled', false);
                            $('#btnSavePayment').prop('disabled', false).html('<i data-lucide="save" class="fs-14"></i> <span>SAVE PAYMENT</span>');
                        }

                        if (typeof lucide !== 'undefined') {
                            lucide.createIcons();
                        }
                    }
                }
            });
        });

        // Prevent typing amount greater than pending amount
        $('#payReceivedAmount').on('input', function() {
            const val = parseInt($(this).val(), 10);
            if (!isNaN(val) && currentOrderPendingAmount > 0 && val > currentOrderPendingAmount) {
                $(this).val(currentOrderPendingAmount);
                if (typeof showToast === 'function') {
                    showToast('Payment amount cannot exceed pending amount of ₹' + currentOrderPendingAmount, 'error');
                }
            }
        });

        // Submit Payment Received Form
        $('#paymentReceivedForm').on('submit', function(e) {
            e.preventDefault();

            const rawAmount = $('#payReceivedAmount').val();
            if (rawAmount.includes('.')) {
                if (typeof showToast === 'function') {
                    showToast('Decimal values are not allowed in payment amount.', 'error');
                } else {
                    alert('Decimal values are not allowed in payment amount.');
                }
                return;
            }

            const amountVal = parseInt(rawAmount, 10);
            if (isNaN(amountVal) || amountVal <= 0) {
                if (typeof showToast === 'function') {
                    showToast('Please enter a valid whole received amount.', 'error');
                } else {
                    alert('Please enter a valid whole received amount.');
                }
                return;
            }

            if (currentOrderPendingAmount > 0 && amountVal > currentOrderPendingAmount) {
                if (typeof showToast === 'function') {
                    showToast('Payment amount cannot be more than pending amount (₹' + currentOrderPendingAmount + ').', 'error');
                } else {
                    alert('Payment amount cannot be more than pending amount (₹' + currentOrderPendingAmount + ').');
                }
                $('#payReceivedAmount').val(currentOrderPendingAmount);
                return;
            }

            const payType = $('#payPaymentType').val();
            if (!payType) {
                if (typeof showToast === 'function') {
                    showToast('Please select payment type.', 'error');
                } else {
                    alert('Please select payment type.');
                }
                return;
            }

            const $btn = $('#btnSavePayment');
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');

            const formData = $(this).serialize() + '&action=save_order_payment';

            $.ajax({
                url: ajaxActionUrl,
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(res) {
                    $btn.prop('disabled', false).html('<i data-lucide="save" class="fs-14"></i> <span>SAVE PAYMENT</span>');
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }

                    if (res.status) {
                        const payModalEl = document.getElementById('paymentReceivedModal');
                        const payModal = bootstrap.Modal.getInstance(payModalEl);
                        if (payModal) {
                            payModal.hide();
                        }

                        if (typeof showToast === 'function') {
                            showToast(res.message, 'success');
                        } else {
                            alert(res.message);
                        }

                        if ($.fn.DataTable.isDataTable('.data-table')) {
                            $('.data-table').DataTable().ajax.reload(null, false);
                        }
                    } else {
                        if (typeof showToast === 'function') {
                            showToast(res.message, 'error');
                        } else {
                            alert(res.message);
                        }
                    }
                },
                error: function() {
                    $btn.prop('disabled', false).html('<i data-lucide="save" class="fs-14"></i> <span>SAVE PAYMENT</span>');
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }
                    if (typeof showToast === 'function') {
                        showToast('Failed to save payment. Please try again.', 'error');
                    } else {
                        alert('Failed to save payment. Please try again.');
                    }
                }
            });
        });

        // Change Dispatch Order Status via Theme Dropdown
        $(document).on('click', '.select-dispatch-opt', function(e) {
            e.preventDefault();
            const $item = $(this);
            const orderId = $item.data('id');
            const newStatusId = $item.data('status-id');
            const newStatusName = $item.data('status-name');

            const $dropdown = $item.closest('.dropdown');
            const $btn = $dropdown.find('.dispatch-status-btn');
            const $btnText = $btn.find('.dispatch-btn-text');

            const originalText = $btnText.text();
            $btnText.text('Updating...');
            $btn.prop('disabled', true);

            $.ajax({
                url: ajaxActionUrl,
                type: 'POST',
                data: {
                    action: 'update_dispatch_status',
                    order_id: orderId,
                    dispatch_order_status_id: newStatusId
                },
                dataType: 'json',
                success: function(res) {
                    $btn.prop('disabled', false);
                    if (res.status) {
                        $btnText.text(newStatusName);

                        // Update button styling based on whether a status is chosen
                        if (newStatusId) {
                            $btn.removeClass('btn-outline-secondary').addClass('btn-primary');
                        } else {
                            $btn.removeClass('btn-primary').addClass('btn-outline-secondary');
                        }

                        // Update active state in dropdown list
                        $dropdown.find('.select-dispatch-opt').removeClass('active fw-bold text-muted');
                        $dropdown.find('.select-dispatch-opt i[data-lucide="check"]').remove();
                        $item.addClass('active fw-bold');
                        if (newStatusId) {
                            $item.append('<i data-lucide="check" class="fs-12 ms-auto"></i>');
                        } else {
                            $item.addClass('text-muted');
                        }

                        if (typeof lucide !== 'undefined') {
                            lucide.createIcons();
                        }

                        if (typeof showToast === 'function') {
                            showToast(res.message, 'success');
                        } else {
                            alert(res.message);
                        }
                    } else {
                        $btnText.text(originalText);
                        if (typeof showToast === 'function') {
                            showToast(res.message || 'Error updating dispatch status', 'error');
                        } else {
                            alert(res.message || 'Error updating dispatch status');
                        }
                    }
                },
                error: function() {
                    $btn.prop('disabled', false);
                    $btnText.text(originalText);
                    if (typeof showToast === 'function') {
                        showToast('Server error while updating dispatch status.', 'error');
                    } else {
                        alert('Server error while updating dispatch status.');
                    }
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