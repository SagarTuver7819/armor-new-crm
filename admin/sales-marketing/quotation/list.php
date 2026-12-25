<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

checkPermissionOrDeny('quotation', 'views');

$pageNm = 'Quotation';
$tbl = 'quotation';
$showAdd = hasPermission('quotation', 'adds');
$breadcrumbType = 'list';
$addType = 'redirect';
$addUrl = SITE_URL . 'quotation/add';
$fields = 'quotation_no:Quotation No, customer_name:Customer, quotation_date:Date, grand_total:Amount';
$module = 'quotation';
include BASE_PATH . '/component/breadcrumb.php';

$ajaxUrl = SITE_URL . 'admin/sales-marketing/quotation/ajax.php';
$tableHeaders = [
    'Sr No.',
    'Followup',
    'Quotation No.',
    'Inquiry No.',
    'Quotation Date',
    'Status',
    'Approved By',
    'Customer Company Name',
    'Company Owner Name',
    'Client Code',
    'Sales Executive',
    'Grand Total',
    'Lost Reason',
    'Attachment',
    'Actions'
];
include BASE_PATH . '/component/datatable.php';

$followupThroughs = db_rows("SELECT id, name FROM followup_through WHERE status = 1 ORDER BY name ASC") ?: [];
$followupStatuses = db_rows("SELECT id, name, color FROM followup_status WHERE status = 1 ORDER BY name ASC") ?: [];
$followupReasons = db_rows("SELECT id, name FROM followup_reason WHERE status = 1 ORDER BY name ASC") ?: [];
?>

<!-- View Follow-up History Modal -->
<div class="modal fade" id="quotationFollowupModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="quotationFollowupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="modal-title mb-1" id="quotationFollowupModalLabel">Follow-up History</h5>
                    <div class="d-flex flex-wrap align-items-center gap-3 mt-1 small">
                        <div><span class="text-muted">Quotation:</span> <span id="quotationFollowupNumber" class="fw-semibold text-dark">-</span></div>
                        <div><span class="text-muted">Customer:</span> <span id="quotationFollowupCustomer" class="fw-semibold text-dark">-</span></div>
                        <div><span class="text-muted">Sales Person:</span> <span id="quotationFollowupSalesPerson" class="fw-semibold text-dark">-</span></div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-primary" id="btnOpenAddFollowupFromHistory">
                        <i data-lucide="plus" class="fs-14"></i> Add Follow-up
                    </button>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body">
                <div class="table-responsive quotation-followup-scroll-container">
                    <table class="table table-bordered table-hover align-middle mb-0" id="quotationFollowupHistoryTable">
                        <thead class="table-light">
                            <tr>
                                <th class="text-nowrap">Create</th>
                                <th class="text-nowrap">Followup Date</th>
                                <th>Followup Through</th>
                                <th>Followup Status</th>
                                <th>Description</th>
                                <th>Response</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="quotationFollowupHistoryBody">
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    <i data-lucide="clipboard-list" class="d-block mx-auto mb-2 icon-28"></i>
                                    No follow-up records found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Add / Edit Follow-up Modal -->
<div class="modal fade" id="addQuotationFollowupModal" data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="addQuotationFollowupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-1" id="addQuotationFollowupModalLabel">Add Follow-up</h5>
                    <div class="small text-muted">Quotation: <span id="addFollowupQuotationNo" class="fw-semibold">-</span></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addQuotationFollowupForm" autocomplete="off">
                <input type="hidden" name="action" value="save_quotation_followup">
                <input type="hidden" name="quotation_id" id="addFollowupQuotationId" value="">
                <input type="hidden" name="followup_id" id="addFollowupId" value="">

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="followup_description" class="form-label">Description <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="followup_description" name="description" rows="3" placeholder="Enter Description" required></textarea>
                        </div>

                        <div class="col-md-4">
                            <label for="followup_through_id" class="form-label">Followup Through <span class="text-danger">*</span></label>
                            <select class="form-select" id="followup_through_id" name="followup_through_id" required>
                                <option value="">Select Followup Through</option>
                                <?php foreach ($followupThroughs as $ft): ?>
                                    <option value="<?= $ft['id'] ?>"><?= htmlspecialchars($ft['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="followup_date" class="form-label">Follow Up Date and Time <span class="text-danger">*</span></label>
                            <input type="text" class="form-control bg-white" id="followup_date" name="followup_date" placeholder="DD-MM-YYYY h:mm A" required>
                        </div>

                        <div class="col-md-4">
                            <label for="followup_status_id" class="form-label">Followup Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="followup_status_id" name="followup_status_id" required>
                                <option value="">Select Followup Status</option>
                                <?php foreach ($followupStatuses as $fs): ?>
                                    <option value="<?= $fs['id'] ?>"><?= htmlspecialchars($fs['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="btnCancelFollowupModal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitFollowup">
                        <span class="spinner-border spinner-border-sm d-none me-1" id="submitFollowupSpinner" role="status" aria-hidden="true"></span>
                        <span id="btnSubmitFollowupText">Save Follow-up</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Follow-up Response Modal -->
<div class="modal fade" id="followupResponseModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="followupResponseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-1" id="followupResponseModalLabel">Follow-up Response</h5>
                    <div class="small text-muted">Quotation: <span id="responseQuotationNo" class="fw-semibold">-</span></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="followupResponseForm" autocomplete="off">
                <input type="hidden" name="action" value="save_followup_response">
                <input type="hidden" name="followup_id" id="responseFollowupId" value="">

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="response_description" class="form-label">Description <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="response_description" name="response_description" rows="3" placeholder="Enter Description" required></textarea>
                        </div>

                        <div class="col-12">
                            <label for="followup_action" class="form-label">Follow-up Action <span class="text-danger">*</span></label>
                            <select class="form-select" id="followup_action" name="followup_action" required>
                                <option value="end_followup">End Followup</option>
                                <option value="next_followup">Next Followup</option>
                            </select>
                        </div>

                        <div class="col-12 end-followup-fields">
                            <label for="response_followup_reason_id" class="form-label">Followup Reason <span class="text-danger">*</span></label>
                            <select class="form-select" id="response_followup_reason_id" name="followup_reason_id">
                                <option value="">Select Followup Reason</option>
                                <?php foreach ($followupReasons as $reason): ?>
                                    <option value="<?= (int)$reason['id'] ?>"><?= htmlspecialchars($reason['name'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12 end-followup-fields">
                            <label for="response_followup_status_id" class="form-label">Followup Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="response_followup_status_id" name="followup_status_id">
                                <option value="">Select Followup Status</option>
                                <?php foreach ($followupStatuses as $status): ?>
                                    <option value="<?= (int)$status['id'] ?>"><?= htmlspecialchars($status['name'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="btnCancelResponseModal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitResponse">
                        <span class="spinner-border spinner-border-sm d-none me-1" id="submitResponseSpinner" role="status" aria-hidden="true"></span>
                        Save Response
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="followupReasonDetailsModal" tabindex="-1" aria-labelledby="followupReasonDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="followupReasonDetailsModalLabel">Followup Reason</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="followupReasonDetailsText">-</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Reason for Lost Modal -->
<div class="modal fade" id="quotationLostModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="quotationLostModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="quotationLostModalLabel">Reason for Lost</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quotationLostForm" autocomplete="off">
                <input type="hidden" name="action" value="save_quotation_lost">
                <input type="hidden" name="quotation_id" id="lostQuotationId" value="">

                <div class="modal-body">
                    <div class="mb-3">
                        <label for="lost_reason" class="form-label text-dark fw-medium">Reason for Lost <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="lost_reason" name="lost_reason" rows="4" placeholder="Enter reason for lost..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">close</button>
                    <button type="submit" class="btn btn-primary text-white fw-semibold" id="btnSubmitLost">
                        <span class="spinner-border spinner-border-sm d-none me-1" id="submitLostSpinner" role="status" aria-hidden="true"></span>
                        Save
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
include BASE_PATH . '/include/footer.php';
?>
<script>
    $(function() {
        const ajaxActionUrl = '<?= SITE_URL ?>admin/sales-marketing/quotation/ajax_action.php';
        let currentQuotationId = '';
        let currentQuotationNo = '';
        let followupsCache = [];
        let followupPicker = null;

        if (typeof flatpickr !== 'undefined') {
            followupPicker = flatpickr('#followup_date', {
                enableTime: true,
                dateFormat: 'd-m-Y h:i K',
                time_24hr: false,
                allowInput: true,
                defaultDate: new Date(),
                appendTo: document.getElementById('addQuotationFollowupModal')
            });
        }

        function applyFollowupStatusBadges() {
            $('.followup-status-badge[data-color]').each(function() {
                const clr = $(this).attr('data-color') || '#198754';
                $(this).css({
                    'color': clr,
                    'border-color': clr,
                    'border-width': '1px',
                    'border-style': 'solid',
                    'background-color': 'transparent'
                });
            });
        }

        function setFollowupHistoryScrollHeight() {
            const container = $('.quotation-followup-scroll-container');
            const historyRows = $('#quotationFollowupHistoryBody tr');
            const headerHeight = $('#quotationFollowupHistoryTable thead').outerHeight() || 0;
            const visibleRowsHeight = historyRows.slice(0, 5).toArray().reduce(function(total, row) {
                return total + ($(row).outerHeight() || 0);
            }, 0);
            const maxHeight = headerHeight + visibleRowsHeight;

            container.css('max-height', maxHeight > 0 ? maxHeight + 'px' : '');
        }

        function escapeHtml(text) {
            if (!text && text !== 0) return '';
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function setDropdownVal(selector, val) {
            const el = document.querySelector(selector);
            if (!el) return;
            const strVal = (val !== null && val !== undefined && val !== '') ? String(val) : '';
            if (el.tomselect) {
                el.tomselect.setValue(strVal);
            } else {
                $(el).val(strVal).trigger('change');
            }
        }

        // Open Add/Edit Follow-up Modal
        function openFollowupFormModal(quotationId, quotationNo, itemData = null) {
            currentQuotationId = quotationId;
            currentQuotationNo = quotationNo;
            $('#addFollowupQuotationId').val(quotationId);
            $('#addFollowupQuotationNo').text(quotationNo || '-');

            if (itemData) {
                // Edit Mode
                $('#addQuotationFollowupModalLabel').text('Edit Follow-up');
                $('#btnSubmitFollowupText').text('Update Follow-up');
                $('#addFollowupId').val(itemData.id);
                $('#followup_description').val(itemData.description || '');

                // Set Followup Through
                setDropdownVal('#followup_through_id', itemData.followup_through_id);

                // Date & Time
                if (followupPicker) {
                    if (itemData.raw_followup_date) {
                        followupPicker.setDate(new Date(itemData.raw_followup_date.replace(/-/g, '/')));
                    } else {
                        followupPicker.setDate(new Date());
                    }
                } else {
                    $('#followup_date').val(itemData.followup_date || '<?= date('d-m-Y h:i A') ?>');
                }

                // Set Followup Status
                setDropdownVal('#followup_status_id', itemData.followup_status_id);
            } else {
                // Add Mode
                $('#addQuotationFollowupModalLabel').text('Add Follow-up');
                $('#btnSubmitFollowupText').text('Save Follow-up');
                $('#addQuotationFollowupForm')[0].reset();
                $('#addFollowupId').val('');
                $('#followup_description').val('');
                setDropdownVal('#followup_through_id', '');
                setDropdownVal('#followup_status_id', '');
                if (followupPicker) {
                    followupPicker.setDate(new Date());
                } else {
                    $('#followup_date').val('<?= date('d-m-Y h:i A') ?>');
                }
            }

            const addModalEl = document.getElementById('addQuotationFollowupModal');
            const addModal = bootstrap.Modal.getInstance(addModalEl) || new bootstrap.Modal(addModalEl);
            addModal.show();

            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        // Open Response Modal
        function openResponseModal(followupId, existingResponse = '', existingAction = 'end_followup') {
            $('#responseFollowupId').val(followupId);
            $('#responseQuotationNo').text(currentQuotationNo || '-');
            $('#response_description').val(existingResponse || '');
            $('#followup_action').val(existingAction || 'end_followup');
            $('#response_followup_reason_id').val('');
            $('#response_followup_status_id').val('');
            toggleEndFollowupFields();

            const respModalEl = document.getElementById('followupResponseModal');
            const respModal = bootstrap.Modal.getInstance(respModalEl) || new bootstrap.Modal(respModalEl);
            respModal.show();
        }

        function toggleEndFollowupFields() {
            const showFields = $('#followup_action').val() === 'end_followup';
            $('.end-followup-fields').toggleClass('d-none', !showFields);
            $('#response_followup_reason_id, #response_followup_status_id').prop('required', showFields);
        }

        // Load Follow-up History
        function loadFollowupHistory(quotationId, quotationNo) {
            currentQuotationId = quotationId;
            currentQuotationNo = quotationNo;
            $('#quotationFollowupNumber').text(quotationNo || '-');
            $('#quotationFollowupCustomer').text('-');
            $('#quotationFollowupSalesPerson').text('-');

            const tbody = $('#quotationFollowupHistoryBody');
            $('.quotation-followup-scroll-container').css('max-height', '');
            tbody.html('<tr><td colspan="7" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2" role="status"></div>Loading follow-up history...</td></tr>');

            const modalEl = document.getElementById('quotationFollowupModal');
            const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();

            $.ajax({
                url: ajaxActionUrl,
                type: 'GET',
                data: {
                    action: 'get_quotation_followups',
                    quotation_id: quotationId
                },
                dataType: 'json',
                success: function(res) {
                    if (res && res.quotation_meta) {
                        $('#quotationFollowupCustomer').text(res.quotation_meta.customer_name || '-');
                        $('#quotationFollowupSalesPerson').text(res.quotation_meta.sales_person_name || '-');
                    }
                    if (res && res.status && Array.isArray(res.data) && res.data.length > 0) {
                        followupsCache = res.data;
                        let rowsHtml = '';
                        console.log(res.data);
                        res.data.forEach(function(item, idx) {
                            const hasResponse = Boolean(item.response && item.response.trim() !== '');
                            const statusColor = item.status_color || '#6c757d';
                            const statusBadge = '<span class="badge followup-status-badge" data-color="' + escapeHtml(statusColor) + '">' + escapeHtml(item.status_name) + '</span>';

                            let responseDisplay = '';
                            if (item.response && item.response.trim() !== '') {
                                let actionTag = '';
                                const respDateHtml = item.response_date ? '<span class="text-muted ms-1 fs-12 fw-normal">(' + escapeHtml(item.response_date) + ')</span>' : '';
                                if (item.followup_action === 'next_followup') {
                                    actionTag = '<div class="mt-1 d-flex flex-wrap align-items-center gap-1"><span class="badge bg-info-subtle text-info border border-info-subtle">Next Followup</span>' + respDateHtml + '</div>';
                                } else if (item.followup_action === 'end_followup') {
                                    actionTag = '<div class="mt-1 d-flex flex-wrap align-items-center gap-1"><span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">End Followup</span><button type="button" class="btn btn-sm btn-icon btn-light text-primary btn-followup-reason" data-index="' + idx + '" title="View Followup Reason" aria-label="View Followup Reason"><i data-lucide="info" class="fs-14"></i></button>' + respDateHtml + '</div>';
                                } else if (respDateHtml) {
                                    actionTag = '<div class="mt-1">' + respDateHtml + '</div>';
                                }
                                responseDisplay = '<div><div class="fw-medium text-dark">' + escapeHtml(item.response) + '</div>' + actionTag + '</div>';
                            } else {
                                responseDisplay = '<button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 btn-response-followup rounded-2" data-index="' + idx + '" title="Add Response">Response</button>';
                            }

                            rowsHtml += '<tr>' +
                                '<td class="text-nowrap fw-medium">' + escapeHtml(item.created_at || '-') + '</td>' +
                                '<td class="text-nowrap fw-medium">' + escapeHtml(item.followup_date) + '</td>' +
                                '<td>' + escapeHtml(item.through_name) + '</td>' +
                                '<td>' + statusBadge + '</td>' +
                                '<td>' + escapeHtml(item.description || '-') + '</td>' +
                                '<td>' + responseDisplay + '</td>' +
                                '<td class="text-center">' +
                                '<div class="d-flex align-items-center justify-content-center gap-1">' +
                                (hasResponse ? '' : '<button type="button" class="btn btn-sm btn-icon btn-light text-primary btn-edit-followup" data-index="' + idx + '" title="Edit Follow-up"><i data-lucide="edit" class="fs-15"></i></button>') +
                                '<button type="button" class="btn btn-sm btn-icon btn-light text-danger btn-delete-followup" data-id="' + item.id + '" title="Delete Follow-up">' +
                                '<i data-lucide="trash-2" class="fs-15"></i>' +
                                '</button>' +
                                '</div>' +
                                '</td>' +
                                '</tr>';
                        });
                        tbody.html(rowsHtml);
                        applyFollowupStatusBadges();
                        if (typeof lucide !== 'undefined') {
                            lucide.createIcons();
                        }
                        window.requestAnimationFrame(function() {
                            window.requestAnimationFrame(setFollowupHistoryScrollHeight);
                        });
                    } else {
                        followupsCache = [];
                        tbody.html('<tr><td colspan="7" class="text-center py-4 text-muted"><i data-lucide="clipboard-list" class="d-block mx-auto mb-2 icon-28"></i>No follow-up records found.</td></tr>');
                        if (typeof lucide !== 'undefined') {
                            lucide.createIcons();
                        }
                    }
                },
                error: function() {
                    followupsCache = [];
                    tbody.html('<tr><td colspan="7" class="text-center py-4 text-danger">Failed to load follow-up records. Please try again.</td></tr>');
                }
            });
        }

        // Click "View Follow-up" button in table row
        $(document).on('click', '.btn-quotation-followup', function() {
            const qId = $(this).data('quotation-id');
            const qNo = $(this).data('quotation-no');
            loadFollowupHistory(qId, qNo);
        });

        $(document).on('click', '.btn-followup-reason', function() {
            const item = followupsCache[$(this).data('index')];
            if (!item) {
                return;
            }

            $('#followupReasonDetailsText').text(item.followup_reason_name || 'No follow-up reason recorded.');
            const reasonModalEl = document.getElementById('followupReasonDetailsModal');
            const reasonModal = bootstrap.Modal.getInstance(reasonModalEl) || new bootstrap.Modal(reasonModalEl);
            reasonModal.show();
        });

        // Open Add Follow-up from inside History modal
        $('#btnOpenAddFollowupFromHistory').on('click', function() {
            const historyModalEl = document.getElementById('quotationFollowupModal');
            const historyModal = bootstrap.Modal.getInstance(historyModalEl);
            if (historyModal) {
                historyModal.hide();
            }
            openFollowupFormModal(currentQuotationId, currentQuotationNo, null);
        });

        // Click Response button inside history list
        $(document).on('click', '.btn-response-followup', function() {
            const idx = $(this).data('index');
            const item = followupsCache[idx];
            if (item) {
                const historyModalEl = document.getElementById('quotationFollowupModal');
                const historyModal = bootstrap.Modal.getInstance(historyModalEl);
                if (historyModal) {
                    historyModal.hide();
                }
                openResponseModal(item.id, item.response, item.followup_action);
            }
        });

        // Click Edit button inside history list
        $(document).on('click', '.btn-edit-followup', function() {
            const idx = $(this).data('index');
            const item = followupsCache[idx];
            if (item) {
                const historyModalEl = document.getElementById('quotationFollowupModal');
                const historyModal = bootstrap.Modal.getInstance(historyModalEl);
                if (historyModal) {
                    historyModal.hide();
                }
                openFollowupFormModal(currentQuotationId, currentQuotationNo, item);
            }
        });

        // Click Delete button inside history list
        $(document).on('click', '.btn-delete-followup', function() {
            const fId = $(this).data('id');
            if (!fId) return;

            if (!confirm('Are you sure you want to delete this follow-up record?')) {
                return;
            }

            $.ajax({
                url: ajaxActionUrl,
                type: 'POST',
                data: {
                    action: 'delete_quotation_followup',
                    followup_id: fId
                },
                dataType: 'json',
                success: function(res) {
                    if (res && res.status) {
                        if (typeof showToast === 'function') {
                            showToast(res.message || 'Follow-up deleted successfully.', 'success');
                        }
                        loadFollowupHistory(currentQuotationId, currentQuotationNo);
                    } else {
                        const msg = (res && res.message) ? res.message : 'Failed to delete follow-up.';
                        if (typeof showToast === 'function') {
                            showToast(msg, 'error');
                        } else {
                            alert(msg);
                        }
                    }
                },
                error: function() {
                    if (typeof showToast === 'function') {
                        showToast('Server error while deleting follow-up.', 'error');
                    } else {
                        alert('Server error while deleting follow-up.');
                    }
                }
            });
        });

        // Cancel Button in Add/Edit modal -> back to history modal
        $('#btnCancelFollowupModal').on('click', function() {
            const addModalEl = document.getElementById('addQuotationFollowupModal');
            const addModal = bootstrap.Modal.getInstance(addModalEl);
            if (addModal) {
                addModal.hide();
            }
            if (currentQuotationId) {
                loadFollowupHistory(currentQuotationId, currentQuotationNo);
            }
        });

        // Cancel Button in Response modal -> back to history modal
        $('#btnCancelResponseModal').on('click', function() {
            const respModalEl = document.getElementById('followupResponseModal');
            const respModal = bootstrap.Modal.getInstance(respModalEl);
            if (respModal) {
                respModal.hide();
            }
            if (currentQuotationId) {
                loadFollowupHistory(currentQuotationId, currentQuotationNo);
            }
        });

        // Submit Add/Edit Follow-up Form
        $('#addQuotationFollowupForm').on('submit', function(e) {
            e.preventDefault();

            const btnSubmit = $('#btnSubmitFollowup');
            const spinner = $('#submitFollowupSpinner');

            btnSubmit.prop('disabled', true);
            spinner.removeClass('d-none');

            const formData = $(this).serialize();

            $.ajax({
                url: ajaxActionUrl,
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(res) {
                    btnSubmit.prop('disabled', false);
                    spinner.addClass('d-none');

                    if (res && res.status) {
                        if (typeof showToast === 'function') {
                            showToast(res.message || 'Follow-up saved successfully.', 'success');
                        } else {
                            alert(res.message || 'Follow-up saved successfully.');
                        }

                        const addModalEl = document.getElementById('addQuotationFollowupModal');
                        const addModal = bootstrap.Modal.getInstance(addModalEl);
                        if (addModal) {
                            addModal.hide();
                        }

                        // Re-open history modal with updated list
                        if (currentQuotationId) {
                            loadFollowupHistory(currentQuotationId, currentQuotationNo);
                        }

                        if ($.fn.DataTable && $.fn.DataTable.isDataTable('.data-table')) {
                            $('.data-table').DataTable().ajax.reload(null, false);
                        }
                    } else {
                        const msg = (res && res.message) ? res.message : 'Failed to save follow-up.';
                        if (typeof showToast === 'function') {
                            showToast(msg, 'error');
                        } else {
                            alert(msg);
                        }
                    }
                },
                error: function() {
                    btnSubmit.prop('disabled', false);
                    spinner.addClass('d-none');
                    if (typeof showToast === 'function') {
                        showToast('Server error while saving follow-up.', 'error');
                    } else {
                        alert('Server error while saving follow-up.');
                    }
                }
            });
        });

        // Submit Response Form
        $('#followup_action').on('change', toggleEndFollowupFields);

        $('#followupResponseForm').on('submit', function(e) {
            e.preventDefault();

            const btnSubmit = $('#btnSubmitResponse');
            const spinner = $('#submitResponseSpinner');

            btnSubmit.prop('disabled', true);
            spinner.removeClass('d-none');

            const formData = $(this).serialize();

            $.ajax({
                url: ajaxActionUrl,
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(res) {
                    btnSubmit.prop('disabled', false);
                    spinner.addClass('d-none');

                    if (res && res.status) {
                        if (typeof showToast === 'function') {
                            showToast(res.message || 'Response saved successfully.', 'success');
                        } else {
                            alert(res.message || 'Response saved successfully.');
                        }

                        const respModalEl = document.getElementById('followupResponseModal');
                        const respModal = bootstrap.Modal.getInstance(respModalEl);
                        if (respModal) {
                            respModal.hide();
                        }

                        // Check chosen action:
                        // If 'next_followup', immediately open Add Follow-up modal
                        // If 'end_followup', simply refresh and stay on history modal
                        if (res.followup_action === 'next_followup') {
                            openFollowupFormModal(currentQuotationId, currentQuotationNo, null);
                        } else {
                            if (currentQuotationId) {
                                loadFollowupHistory(currentQuotationId, currentQuotationNo);
                            }
                        }

                        if ($.fn.DataTable && $.fn.DataTable.isDataTable('.data-table')) {
                            $('.data-table').DataTable().ajax.reload(null, false);
                        }
                    } else {
                        const msg = (res && res.message) ? res.message : 'Failed to save response.';
                        if (typeof showToast === 'function') {
                            showToast(msg, 'error');
                        } else {
                            alert(msg);
                        }
                    }
                },
                error: function() {
                    btnSubmit.prop('disabled', false);
                    spinner.addClass('d-none');
                    if (typeof showToast === 'function') {
                        showToast('Server error while saving response.', 'error');
                    } else {
                        alert('Server error while saving response.');
                    }
                }
            });
        });

        // Open Reason for Lost Modal
        $(document).on('click', '.btn-quotation-lost', function() {
            const qId = $(this).data('quotation-id');
            const qNo = $(this).data('quotation-no');

            $('#lostQuotationId').val(qId);
            $('#lost_reason').val('');

            const lostModalEl = document.getElementById('quotationLostModal');
            const lostModal = bootstrap.Modal.getInstance(lostModalEl) || new bootstrap.Modal(lostModalEl);
            lostModal.show();
        });

        // Submit Reason for Lost Form
        $('#quotationLostForm').on('submit', function(e) {
            e.preventDefault();

            const btnSubmit = $('#btnSubmitLost');
            const spinner = $('#submitLostSpinner');

            btnSubmit.prop('disabled', true);
            spinner.removeClass('d-none');

            const formData = $(this).serialize();

            $.ajax({
                url: ajaxActionUrl,
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(res) {
                    btnSubmit.prop('disabled', false);
                    spinner.addClass('d-none');

                    if (res && res.status) {
                        if (typeof showToast === 'function') {
                            showToast(res.message || 'Quotation marked as Lost.', 'success');
                        } else {
                            alert(res.message || 'Quotation marked as Lost.');
                        }

                        const lostModalEl = document.getElementById('quotationLostModal');
                        const lostModal = bootstrap.Modal.getInstance(lostModalEl);
                        if (lostModal) {
                            lostModal.hide();
                        }

                        if ($.fn.DataTable && $.fn.DataTable.isDataTable('.data-table')) {
                            $('.data-table').DataTable().ajax.reload(null, false);
                        }
                    } else {
                        const msg = (res && res.message) ? res.message : 'Failed to mark as lost.';
                        if (typeof showToast === 'function') {
                            showToast(msg, 'error');
                        } else {
                            alert(msg);
                        }
                    }
                },
                error: function() {
                    btnSubmit.prop('disabled', false);
                    spinner.addClass('d-none');
                    if (typeof showToast === 'function') {
                        showToast('Server error while saving lost reason.', 'error');
                    } else {
                        alert('Server error while saving lost reason.');
                    }
                }
            });
        });

        // View Quotation Attachment Modal Handler
        $(document).on('click', '.btn-view-quot-attachment', function(e) {
            e.preventDefault();
            const url = $(this).data('url');
            const name = $(this).data('name');
            const isPdf = $(this).data('ispdf') === 1 || $(this).data('ispdf') === '1';

            $('#quotPreviewModalTitle').text(name);

            if (isPdf) {
                $('#quotPreviewContainer').html(`
                    <iframe src="${url}#toolbar=1" class="quot-preview-iframe"></iframe>
                `);
            } else {
                $('#quotPreviewContainer').html(`
                    <img src="${url}" class="img-fluid rounded shadow quot-preview-img">
                `);
            }

            const previewModal = new bootstrap.Modal(document.getElementById('quotationAttachmentPreviewModal'));
            previewModal.show();
        });
    });
</script>

<!-- Modal: Preview Quotation Attachment (Image / PDF Viewer) -->
<div class="modal fade" id="quotationAttachmentPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-light py-2 px-3 border-bottom">
                <h6 class="modal-title mb-0 fw-semibold text-dark d-flex align-items-center gap-2">
                    <i data-lucide="file-text" class="fs-15 text-primary"></i>
                    <span id="quotPreviewModalTitle">Preview Attachment</span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-2 text-center bg-light quot-preview-modal-body">
                <div id="quotPreviewContainer" class="w-100 h-100 d-flex justify-content-center align-items-center">
                    <!-- Populated dynamically via JS -->
                </div>
            </div>
        </div>
    </div>
</div>
</body>

</html>