<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

checkPermissionOrDeny('customer', 'views');

$pageNm = 'Customer';
$tbl = 'customer';
$showAdd = hasPermission('customer', 'adds');
$breadcrumbType = 'list';
$addType = 'redirect';
$addUrl = SITE_URL . 'customer/add';
$fields = 'country_id:Country, state_id:State, city_id:City, pincode:Pincode, client_code:Client Code, sales_officer_id:Assigned Sales Person, firm_name:Customer Company Name, company_establish_date:Company establish date, person_name:Company Owner Name, owner_dob:Owner\'s DOB, marriage_anniversary_date:Date of Marriage Anniversary, gst_no:GST No, mobile_no:Mobile No, email:Email, category_id:Category, turnover:Turnover, turnover_year:Turnover Year, zone_id:Zone';
$module = 'customer';
include BASE_PATH . '/component/breadcrumb.php';

$ajaxUrl = SITE_URL . 'admin/sales-marketing/customer/ajax.php';
$tableHeaders = [
    'No.',
    'Country / State / City',
    'Pincode',
    'Client Code',
    'Assigned Sales Person',
    'Customer Company Name',
    'Company establish date',
    'Company Owner Name',
    "Owner's DOB",
    'Date of Marriage Anniversary',
    'GST No',
    'Mobile No',
    'Email',
    'Category',
    'Turnover',
    'Turnover Year',
    'Zone',
    'Image Path',
    'Customer Create Date',
    'Status',
    'Actions'
];
$tableClass = 'customer-horizontal-scroll-table';
$tableContainerClass = 'customer-horizontal-scroll-container';
include BASE_PATH . '/component/datatable.php';

$followupThroughs = db_rows("SELECT id, name FROM followup_through WHERE status = 1 ORDER BY name ASC") ?: [];
$followupStatuses = db_rows("SELECT id, name, color FROM followup_status WHERE status = 1 ORDER BY name ASC") ?: [];
$followupReasons = db_rows("SELECT id, name FROM followup_reason WHERE status = 1 ORDER BY name ASC") ?: [];
?>

<!-- View Follow-up History Modal -->
<div class="modal fade" id="customerFollowupModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="customerFollowupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="modal-title mb-1" id="customerFollowupModalLabel">Follow-up History</h5>
                    <div class="d-flex flex-wrap align-items-center gap-3 mt-1 small">
                        <div><span class="text-muted">Customer:</span> <span id="customerFollowupName" class="fw-semibold text-dark">-</span></div>
                        <div><span class="text-muted">Sales Person:</span> <span id="customerFollowupSalesPerson" class="fw-semibold text-dark">-</span></div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-primary" id="btnOpenAddCustomerFollowupFromHistory">
                        <i data-lucide="plus" class="fs-14"></i> Add Follow-up
                    </button>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body">
                <div class="table-responsive customer-followup-scroll-container">
                    <table class="table table-bordered table-hover align-middle mb-0" id="customerFollowupHistoryTable">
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
                        <tbody id="customerFollowupHistoryBody">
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
<div class="modal fade" id="addCustomerFollowupModal" data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="addCustomerFollowupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-1" id="addCustomerFollowupModalLabel">Add Follow-up</h5>
                    <div class="small text-muted">Customer: <span id="addFollowupCustomerName" class="fw-semibold">-</span></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addCustomerFollowupForm" autocomplete="off">
                <input type="hidden" name="action" value="save_customer_followup">
                <input type="hidden" name="customer_id" id="addFollowupCustomerId" value="">
                <input type="hidden" name="followup_id" id="addFollowupId" value="">
                <input type="hidden" name="followup_type" id="addFollowupType" value="customer">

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
                    <button type="button" class="btn btn-secondary" id="btnCancelCustomerFollowupModal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitCustomerFollowup">
                        <span class="spinner-border spinner-border-sm d-none me-1" id="submitCustomerFollowupSpinner" role="status" aria-hidden="true"></span>
                        <span id="btnSubmitCustomerFollowupText">Save Follow-up</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Follow-up Response Modal -->
<div class="modal fade" id="customerFollowupResponseModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="customerFollowupResponseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-1" id="customerFollowupResponseModalLabel">Follow-up Response</h5>
                    <div class="small text-muted">Customer: <span id="responseCustomerName" class="fw-semibold">-</span></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="customerFollowupResponseForm" autocomplete="off">
                <input type="hidden" name="action" value="save_customer_followup_response">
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
                                <option value="next_followup" selected>Next Followup</option>
                                <option value="end_followup">End Followup</option>
                            </select>
                        </div>

                        <div class="col-12 end-followup-fields d-none">
                            <label for="response_followup_reason_id" class="form-label">Followup Reason <span class="text-danger">*</span></label>
                            <select class="form-select" id="response_followup_reason_id" name="followup_reason_id">
                                <option value="">Select Followup Reason</option>
                                <?php foreach ($followupReasons as $reason): ?>
                                    <option value="<?= (int)$reason['id'] ?>"><?= htmlspecialchars($reason['name'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12 end-followup-fields d-none">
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
                    <button type="button" class="btn btn-secondary" id="btnCancelCustomerResponseModal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitCustomerResponse">
                        <span class="spinner-border spinner-border-sm d-none me-1" id="submitCustomerResponseSpinner" role="status" aria-hidden="true"></span>
                        Save Response
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="customerFollowupReasonDetailsModal" tabindex="-1" aria-labelledby="customerFollowupReasonDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="customerFollowupReasonDetailsModalLabel">Followup Reason</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="customerFollowupReasonDetailsText">-</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php
include BASE_PATH . '/include/footer.php';
?>
<style>
.customer-password-modal {
    width: min(32rem, calc(100% - 2rem));
    padding: 1.5rem;
}

.customer-password-modal .swal2-title {
    margin: 0 0 1rem;
    color: #555;
    font-size: 1.875rem;
    font-weight: 700;
}

.customer-password-modal .swal2-html-container {
    margin: 0;
}

.customer-password-fields {
    display: flex;
    width: min(100%, 17.625rem);
    margin: 0 auto;
    flex-direction: column;
    gap: 0.875rem;
}

.customer-password-fields .form-control {
    width: 100%;
    height: 3.25rem;
    margin: 0;
}

.customer-password-field {
    position: relative;
    width: 100%;
}

.customer-password-field .form-control {
    height: 3.25rem;
    padding-right: 3.25rem;
    border-color: #d9dee7;
    border-radius: 0.375rem !important;
    background-color: #f0f3f9;
}

.customer-password-field .toggle-password-btn {
    position: absolute;
    top: 50%;
    right: 0.25rem;
    z-index: 3;
    display: flex;
    width: 2.5rem;
    height: 2.5rem;
    align-items: center;
    justify-content: center;
    padding: 0;
    transform: translateY(-50%);
    border: 0;
    color: #64748b;
    background: transparent;
}

.customer-password-field .toggle-password-btn:hover {
    color: #b6171c;
    background: transparent;
}

.customer-password-hint {
    display: block;
    margin-top: 0.35rem;
    color: #666;
    font-size: 0.875rem;
}

.customer-password-modal .swal2-actions {
    gap: 0.625rem;
    margin-top: 1.5rem;
}

.customer-password-modal .swal2-confirm,
.customer-password-modal .swal2-cancel {
    min-height: 2.75rem;
    margin: 0;
    padding: 0.625rem 1.125rem;
    border-radius: 0.25rem;
    font-weight: 600;
}

.customer-password-modal .swal2-confirm {
    background-color: #b6171c;
}

.customer-password-modal .swal2-cancel {
    background-color: #6c757d;
}
</style>
<script>
$(document).ready(function () {
    $(document).on('click', '.btn-add-system-user', function () {
        let customerId = $(this).data('id');
        let customerName = $(this).data('name') || 'this customer';
        let isChannelPartner = $(this).attr('data-is-channel-partner') === '1';
        let userType = isChannelPartner ? 'Channel Partner' : 'Customer';

        if (!customerId) {
            showToast('Invalid customer ID.', 'error');
            return;
        }

        Swal.fire({
            title: 'Add System User?',
            html: 'Are you sure you want to add <strong>' + customerName + '</strong> as a system user (Team Person)?<br><br><small class="text-muted">User Type: ' + userType + ' | Role: ' + userType + ' | Password: Mobile No</small>',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#b6171c',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, create user!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '<?= SITE_URL ?>admin/sales-marketing/customer/ajax.php',
                    type: 'POST',
                    data: {
                        action: 'add_system_user',
                        customer_id: customerId
                    },
                    dataType: 'json',
                    beforeSend: function () {
                        Swal.fire({
                            title: 'Creating user...',
                            allowOutsideClick: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });
                    },
                    success: function (res) {
                        if (res.status === true) {
                            Swal.fire({
                                title: 'Success!',
                                html: res.message,
                                icon: 'success',
                                confirmButtonColor: '#b6171c'
                            });
                        } else {
                            Swal.fire({
                                title: 'Failed!',
                                html: res.message,
                                icon: 'error',
                                confirmButtonColor: '#dc3545'
                            });
                        }
                    },
                    error: function (xhr) {
                        console.log(xhr.responseText);
                        Swal.fire({
                            title: 'Error!',
                            text: 'Something went wrong while creating the user.',
                            icon: 'error',
                            confirmButtonColor: '#dc3545'
                        });
                    }
                });
            }
        });
    });

    $(document).on('click', '.btn-change-system-user-password', function () {
        let customerId = $(this).data('id');
        if (!customerId) {
            showToast('Invalid customer ID.', 'error');
            return;
        }

        Swal.fire({
            title: 'Change Password',
            html: '<div class="customer-password-fields">' +
                '<div class="customer-password-field">' +
                '<input id="new-system-user-password" type="password" class="form-control" placeholder="New password" aria-label="New password" autocomplete="new-password">' +
                '<button class="btn btn-outline-secondary toggle-password-btn" type="button" data-target="#new-system-user-password" aria-label="Show password"><i data-lucide="eye" class="fs-18"></i></button>' +
                '</div>' +
                '<div class="customer-password-field">' +
                '<input id="confirm-system-user-password" type="password" class="form-control" placeholder="Confirm password" aria-label="Confirm password" autocomplete="new-password">' +
                '<button class="btn btn-outline-secondary toggle-password-btn" type="button" data-target="#confirm-system-user-password" aria-label="Show confirm password"><i data-lucide="eye" class="fs-18"></i></button>' +
                '</div>' +
                '</div><small class="customer-password-hint">8-12 characters with uppercase, lowercase, and a number.</small>',
            showCancelButton: true,
            customClass: {
                popup: 'customer-password-modal'
            },
            didOpen: () => {
                if (window.lucide) {
                    lucide.createIcons();
                }
            },
            confirmButtonText: 'Update Password',
            cancelButtonText: 'Cancel',
            preConfirm: () => {
                let newPassword = $('#new-system-user-password').val();
                let confirmPassword = $('#confirm-system-user-password').val();
                if (!/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,12}$/.test(newPassword)) {
                    Swal.showValidationMessage('Password must be 8-12 characters and contain uppercase, lowercase, and a number.');
                    return false;
                }
                if (newPassword !== confirmPassword) {
                    Swal.showValidationMessage('Passwords do not match.');
                    return false;
                }
                return { new_password: newPassword, confirm_password: confirmPassword };
            }
        }).then((result) => {
            if (!result.isConfirmed) {
                return;
            }

            $.ajax({
                url: '<?= SITE_URL ?>admin/sales-marketing/customer/ajax.php',
                type: 'POST',
                data: {
                    action: 'change_system_user_password',
                    customer_id: customerId,
                    new_password: result.value.new_password,
                    confirm_password: result.value.confirm_password
                },
                dataType: 'json',
                beforeSend: function () {
                    Swal.fire({
                        title: 'Updating password...',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });
                },
                success: function (res) {
                    Swal.fire({
                        title: res.status ? 'Success!' : 'Failed!',
                        text: res.message,
                        icon: res.status ? 'success' : 'error',
                        confirmButtonColor: res.status ? '#b6171c' : '#dc3545'
                    });
                },
                error: function (xhr) {
                    console.log(xhr.responseText);
                    Swal.fire({
                        title: 'Error!',
                        text: 'Something went wrong while updating the password.',
                        icon: 'error',
                        confirmButtonColor: '#dc3545'
                    });
                }
            });
        });
    });

    // ========================================================
    // CUSTOMER FOLLOW-UP LOGIC
    // ========================================================
    const ajaxCustomerActionUrl = '<?= SITE_URL ?>admin/sales-marketing/customer/ajax.php';
    let currentCustomerId = '';
    let currentCustomerName = '';
    let currentFollowupType = 'customer'; // 'customer' or 'payment'
    let customerFollowupsCache = [];
    let customerFollowupPicker = null;

    if (typeof flatpickr !== 'undefined') {
        customerFollowupPicker = flatpickr('#followup_date', {
            enableTime: true,
            dateFormat: 'd-m-Y h:i K',
            time_24hr: false,
            allowInput: true,
            defaultDate: new Date(),
            appendTo: document.getElementById('addCustomerFollowupModal')
        });
    }

    function applyCustomerFollowupStatusBadges() {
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

    function setCustomerFollowupHistoryScrollHeight() {
        const container = $('.customer-followup-scroll-container');
        const historyRows = $('#customerFollowupHistoryBody tr');
        const headerHeight = $('#customerFollowupHistoryTable thead').outerHeight() || 0;
        const visibleRowsHeight = historyRows.slice(0, 5).toArray().reduce(function(total, row) {
            return total + ($(row).outerHeight() || 0);
        }, 0);
        const maxHeight = headerHeight + visibleRowsHeight;
        container.css('max-height', maxHeight > 0 ? maxHeight + 'px' : '');
    }

    function escapeHtmlCustomer(text) {
        if (!text && text !== 0) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function setCustomerDropdownVal(selector, val) {
        const el = document.querySelector(selector);
        if (!el) return;
        const strVal = (val !== null && val !== undefined && val !== '') ? String(val) : '';
        if (el.tomselect) {
            el.tomselect.setValue(strVal);
        } else {
            $(el).val(strVal).trigger('change');
        }
    }

    function openCustomerFollowupFormModal(customerId, customerName, itemData = null) {
        currentCustomerId = customerId;
        currentCustomerName = customerName;
        $('#addFollowupCustomerId').val(customerId);
        $('#addFollowupCustomerName').text(customerName || '-');
        $('#addFollowupType').val(currentFollowupType);

        const typeLabel = (currentFollowupType === 'payment') ? 'Payment Follow-up' : 'Follow-up';

        if (itemData) {
            $('#addCustomerFollowupModalLabel').text('Edit ' + typeLabel);
            $('#btnSubmitCustomerFollowupText').text('Update ' + typeLabel);
            $('#addFollowupId').val(itemData.id);
            $('#followup_description').val(itemData.description || '');

            setCustomerDropdownVal('#followup_through_id', itemData.followup_through_id);

            if (customerFollowupPicker) {
                if (itemData.raw_followup_date) {
                    customerFollowupPicker.setDate(new Date(itemData.raw_followup_date.replace(/-/g, '/')));
                } else {
                    customerFollowupPicker.setDate(new Date());
                }
            } else {
                $('#followup_date').val(itemData.followup_date || '<?= date('d-m-Y h:i A') ?>');
            }

            setCustomerDropdownVal('#followup_status_id', itemData.followup_status_id);
        } else {
            $('#addCustomerFollowupModalLabel').text('Add ' + typeLabel);
            $('#btnSubmitCustomerFollowupText').text('Save ' + typeLabel);
            $('#addCustomerFollowupForm')[0].reset();
            $('#addFollowupId').val('');
            $('#addFollowupType').val(currentFollowupType);
            $('#followup_description').val('');
            setCustomerDropdownVal('#followup_through_id', '');
            setCustomerDropdownVal('#followup_status_id', '');
            if (customerFollowupPicker) {
                customerFollowupPicker.setDate(new Date());
            } else {
                $('#followup_date').val('<?= date('d-m-Y h:i A') ?>');
            }
        }

        const addModalEl = document.getElementById('addCustomerFollowupModal');
        const addModal = bootstrap.Modal.getInstance(addModalEl) || new bootstrap.Modal(addModalEl);
        addModal.show();

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }

    function openCustomerResponseModal(followupId, existingResponse = '', existingAction = 'next_followup') {
        $('#responseFollowupId').val(followupId);
        const typeLabel = (currentFollowupType === 'payment') ? 'Payment Follow-up' : 'Follow-up';
        $('#customerFollowupResponseModalLabel').text(typeLabel + ' Response');
        $('#responseCustomerName').text(currentCustomerName || '-');
        $('#response_description').val(existingResponse || '');
        $('#followup_action').val(existingAction || 'next_followup');
        $('#response_followup_reason_id').val('');
        $('#response_followup_status_id').val('');
        toggleCustomerEndFollowupFields();

        const respModalEl = document.getElementById('customerFollowupResponseModal');
        const respModal = bootstrap.Modal.getInstance(respModalEl) || new bootstrap.Modal(respModalEl);
        respModal.show();
    }

    function toggleCustomerEndFollowupFields() {
        const showFields = $('#followup_action').val() === 'end_followup';
        $('.end-followup-fields').toggleClass('d-none', !showFields);
        $('#response_followup_reason_id, #response_followup_status_id').prop('required', showFields);
    }

    function loadCustomerFollowupHistory(customerId, customerName, followupType = 'customer') {
        currentCustomerId = customerId;
        currentCustomerName = customerName;
        currentFollowupType = followupType;

        const typeLabel = (followupType === 'payment') ? 'Payment Follow-up' : 'Follow-up';
        $('#customerFollowupModalLabel').text(typeLabel + ' History');
        $('#btnOpenAddCustomerFollowupFromHistory').html('<i data-lucide="plus" class="fs-14"></i> Add ' + typeLabel);
        $('#customerFollowupName').text(customerName || '-');
        $('#customerFollowupSalesPerson').text('-');

        const tbody = $('#customerFollowupHistoryBody');
        $('.customer-followup-scroll-container').css('max-height', '');
        tbody.html('<tr><td colspan="7" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2" role="status"></div>Loading ' + typeLabel.toLowerCase() + ' history...</td></tr>');

        const modalEl = document.getElementById('customerFollowupModal');
        const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.show();

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

        $.ajax({
            url: ajaxCustomerActionUrl,
            type: 'GET',
            data: {
                action: 'get_customer_followups',
                customer_id: customerId,
                followup_type: followupType
            },
            dataType: 'json',
            success: function(res) {
                if (res && res.customer_meta) {
                    $('#customerFollowupName').text(res.customer_meta.customer_name || '-');
                    $('#customerFollowupSalesPerson').text(res.customer_meta.sales_person_name || '-');
                }
                if (res && res.status && Array.isArray(res.data) && res.data.length > 0) {
                    customerFollowupsCache = res.data;
                    let rowsHtml = '';
                    res.data.forEach(function(item, idx) {
                        const hasResponse = Boolean(item.response && item.response.trim() !== '');
                        const statusColor = item.status_color || '#6c757d';
                        const statusBadge = '<span class="badge followup-status-badge" data-color="' + escapeHtmlCustomer(statusColor) + '">' + escapeHtmlCustomer(item.status_name) + '</span>';

                        let responseDisplay = '';
                        if (item.response && item.response.trim() !== '') {
                            let actionTag = '';
                            const respDateHtml = item.response_date ? '<span class="text-muted ms-1 fs-12 fw-normal">(' + escapeHtmlCustomer(item.response_date) + ')</span>' : '';
                            if (item.followup_action === 'next_followup') {
                                actionTag = '<div class="mt-1 d-flex flex-wrap align-items-center gap-1"><span class="badge bg-info-subtle text-info border border-info-subtle">Next Followup</span>' + respDateHtml + '</div>';
                            } else if (item.followup_action === 'end_followup') {
                                actionTag = '<div class="mt-1 d-flex flex-wrap align-items-center gap-1"><span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">End Followup</span><button type="button" class="btn btn-sm btn-icon btn-light text-primary btn-customer-followup-reason" data-index="' + idx + '" title="View Followup Reason" aria-label="View Followup Reason"><i data-lucide="info" class="fs-14"></i></button>' + respDateHtml + '</div>';
                            } else if (respDateHtml) {
                                actionTag = '<div class="mt-1">' + respDateHtml + '</div>';
                            }
                            responseDisplay = '<div><div class="fw-medium text-dark">' + escapeHtmlCustomer(item.response) + '</div>' + actionTag + '</div>';
                        } else {
                            responseDisplay = '<button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 btn-customer-response-followup rounded-2" data-index="' + idx + '" title="Add Response">Response</button>';
                        }

                        rowsHtml += '<tr>' +
                            '<td class="text-nowrap fw-medium">' + escapeHtmlCustomer(item.created_at || '-') + '</td>' +
                            '<td class="text-nowrap fw-medium">' + escapeHtmlCustomer(item.followup_date) + '</td>' +
                            '<td>' + escapeHtmlCustomer(item.through_name) + '</td>' +
                            '<td>' + statusBadge + '</td>' +
                            '<td>' + escapeHtmlCustomer(item.description || '-') + '</td>' +
                            '<td>' + responseDisplay + '</td>' +
                            '<td class="text-center">' +
                            '<div class="d-flex align-items-center justify-content-center gap-1">' +
                            (hasResponse ? '' : '<button type="button" class="btn btn-sm btn-icon btn-light text-primary btn-customer-edit-followup" data-index="' + idx + '" title="Edit Follow-up"><i data-lucide="edit" class="fs-15"></i></button>') +
                            '<button type="button" class="btn btn-sm btn-icon btn-light text-danger btn-customer-delete-followup" data-id="' + item.id + '" title="Delete Follow-up">' +
                            '<i data-lucide="trash-2" class="fs-15"></i>' +
                            '</button>' +
                            '</div>' +
                            '</td>' +
                            '</tr>';
                    });
                    tbody.html(rowsHtml);
                    applyCustomerFollowupStatusBadges();
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }
                    window.requestAnimationFrame(function() {
                        window.requestAnimationFrame(setCustomerFollowupHistoryScrollHeight);
                    });
                } else {
                    customerFollowupsCache = [];
                    tbody.html('<tr><td colspan="7" class="text-center py-4 text-muted"><i data-lucide="clipboard-list" class="d-block mx-auto mb-2 icon-28"></i>No follow-up records found.</td></tr>');
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }
                }
            },
            error: function() {
                customerFollowupsCache = [];
                tbody.html('<tr><td colspan="7" class="text-center py-4 text-danger">Failed to load follow-up records. Please try again.</td></tr>');
            }
        });
    }

    // Click Follow-up in dropdown action menu
    $(document).on('click', '.btn-customer-followup', function() {
        const cId = $(this).data('id');
        const cName = $(this).data('name');
        loadCustomerFollowupHistory(cId, cName, 'customer');
    });

    // Click Payment Follow-up in dropdown action menu
    $(document).on('click', '.btn-customer-payment-followup', function() {
        const cId = $(this).data('id');
        const cName = $(this).data('name');
        loadCustomerFollowupHistory(cId, cName, 'payment');
    });

    $(document).on('click', '.btn-customer-followup-reason', function() {
        const item = customerFollowupsCache[$(this).data('index')];
        if (!item) return;

        $('#customerFollowupReasonDetailsText').text(item.followup_reason_name || 'No follow-up reason recorded.');
        const reasonModalEl = document.getElementById('customerFollowupReasonDetailsModal');
        const reasonModal = bootstrap.Modal.getInstance(reasonModalEl) || new bootstrap.Modal(reasonModalEl);
        reasonModal.show();
    });

    // Open Add Follow-up from inside History modal
    $('#btnOpenAddCustomerFollowupFromHistory').on('click', function() {
        const historyModalEl = document.getElementById('customerFollowupModal');
        const historyModal = bootstrap.Modal.getInstance(historyModalEl);
        if (historyModal) {
            historyModal.hide();
        }
        openCustomerFollowupFormModal(currentCustomerId, currentCustomerName, null);
    });

    // Click Response button inside history list
    $(document).on('click', '.btn-customer-response-followup', function() {
        const idx = $(this).data('index');
        const item = customerFollowupsCache[idx];
        if (item) {
            const historyModalEl = document.getElementById('customerFollowupModal');
            const historyModal = bootstrap.Modal.getInstance(historyModalEl);
            if (historyModal) {
                historyModal.hide();
            }
            openCustomerResponseModal(item.id, item.response, item.followup_action);
        }
    });

    // Click Edit button inside history list
    $(document).on('click', '.btn-customer-edit-followup', function() {
        const idx = $(this).data('index');
        const item = customerFollowupsCache[idx];
        if (item) {
            const historyModalEl = document.getElementById('customerFollowupModal');
            const historyModal = bootstrap.Modal.getInstance(historyModalEl);
            if (historyModal) {
                historyModal.hide();
            }
            openCustomerFollowupFormModal(currentCustomerId, currentCustomerName, item);
        }
    });

    // Click Delete button inside history list
    $(document).on('click', '.btn-customer-delete-followup', function() {
        const fId = $(this).data('id');
        if (!fId) return;

        if (!confirm('Are you sure you want to delete this follow-up record?')) {
            return;
        }

        $.ajax({
            url: ajaxCustomerActionUrl,
            type: 'POST',
            data: {
                action: 'delete_customer_followup',
                followup_id: fId
            },
            dataType: 'json',
            success: function(res) {
                if (res && res.status) {
                    if (typeof showToast === 'function') {
                        showToast(res.message || 'Follow-up deleted successfully.', 'success');
                    }
                    loadCustomerFollowupHistory(currentCustomerId, currentCustomerName, currentFollowupType);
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
    $('#btnCancelCustomerFollowupModal').on('click', function() {
        const addModalEl = document.getElementById('addCustomerFollowupModal');
        const addModal = bootstrap.Modal.getInstance(addModalEl);
        if (addModal) {
            addModal.hide();
        }
        if (currentCustomerId) {
            loadCustomerFollowupHistory(currentCustomerId, currentCustomerName, currentFollowupType);
        }
    });

    // Cancel Button in Response modal -> back to history modal
    $('#btnCancelCustomerResponseModal').on('click', function() {
        const respModalEl = document.getElementById('customerFollowupResponseModal');
        const respModal = bootstrap.Modal.getInstance(respModalEl);
        if (respModal) {
            respModal.hide();
        }
        if (currentCustomerId) {
            loadCustomerFollowupHistory(currentCustomerId, currentCustomerName, currentFollowupType);
        }
    });

    // Submit Add/Edit Follow-up Form
    $('#addCustomerFollowupForm').on('submit', function(e) {
        e.preventDefault();

        const btnSubmit = $('#btnSubmitCustomerFollowup');
        const spinner = $('#submitCustomerFollowupSpinner');

        btnSubmit.prop('disabled', true);
        spinner.removeClass('d-none');

        const formData = $(this).serialize();

        $.ajax({
            url: ajaxCustomerActionUrl,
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

                    const addModalEl = document.getElementById('addCustomerFollowupModal');
                    const addModal = bootstrap.Modal.getInstance(addModalEl);
                    if (addModal) {
                        addModal.hide();
                    }

                    if (currentCustomerId) {
                        loadCustomerFollowupHistory(currentCustomerId, currentCustomerName, currentFollowupType);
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
    $('#followup_action').on('change', toggleCustomerEndFollowupFields);

    $('#customerFollowupResponseForm').on('submit', function(e) {
        e.preventDefault();

        const btnSubmit = $('#btnSubmitCustomerResponse');
        const spinner = $('#submitCustomerResponseSpinner');

        btnSubmit.prop('disabled', true);
        spinner.removeClass('d-none');

        const formData = $(this).serialize();

        $.ajax({
            url: ajaxCustomerActionUrl,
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

                    const respModalEl = document.getElementById('customerFollowupResponseModal');
                    const respModal = bootstrap.Modal.getInstance(respModalEl);
                    if (respModal) {
                        respModal.hide();
                    }

                    if (res.followup_action === 'next_followup') {
                        openCustomerFollowupFormModal(currentCustomerId, currentCustomerName, null);
                    } else {
                        if (currentCustomerId) {
                            loadCustomerFollowupHistory(currentCustomerId, currentCustomerName, currentFollowupType);
                        }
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

    // Customer Image Preview Click Handler
    $(document).on('click', '.btn-preview-customer-img', function(e) {
        e.preventDefault();
        const url = $(this).data('url');
        const name = $(this).data('name') || 'Customer Image';

        $('#customerImgPreviewTitle').text(name);
        $('#customerImgPreviewContainer').html('<img src="' + url + '" class="img-fluid rounded shadow customer-preview-img" alt="Customer Image">');

        const previewModal = new bootstrap.Modal(document.getElementById('customerImagePreviewModal'));
        previewModal.show();
    });
});
</script>

<!-- Modal: Customer Image Preview -->
<div class="modal fade" id="customerImagePreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-light py-2 px-3 border-bottom">
                <h6 class="modal-title mb-0 fw-semibold text-dark d-flex align-items-center gap-2">
                    <i data-lucide="image" class="fs-15 text-primary"></i>
                    <span id="customerImgPreviewTitle">Customer Image</span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 text-center bg-light min-h-500">
                <div id="customerImgPreviewContainer" class="w-100 h-100 d-flex justify-content-center align-items-center">
                    <!-- Populated dynamically via JS -->
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
