<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

$moduleKey = 'todays-followup';
checkPermissionOrDeny($moduleKey, 'views');

$pageNm = "Today's Follow-up";
$module = $moduleKey;
$breadcrumbType = 'list';
include BASE_PATH . '/component/breadcrumb.php';

$salesPersons = db_rows("SELECT DISTINCT u.id, u.name
                         FROM followup f
                         INNER JOIN users u ON u.id = f.sales_person_id
                         WHERE f.sales_person_id > 0
                         ORDER BY u.name ASC") ?: [];
$followupThroughs = db_rows("SELECT id, name FROM followup_through WHERE status = 1 ORDER BY name ASC") ?: [];
$followupStatuses = db_rows("SELECT id, name FROM followup_status WHERE status = 1 ORDER BY name ASC") ?: [];
$followupReasons = db_rows("SELECT id, name FROM followup_reason WHERE status = 1 ORDER BY name ASC") ?: [];
?>

<div class="row g-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0"><?= htmlspecialchars($pageNm, ENT_QUOTES, 'UTF-8') ?></h6>
            </div>
            <div class="card-body">
                <form id="todayFollowupFilters" class="today-followup-filter-grid">
                    <div class="today-followup-filter">
                        <label for="todayFollowupSalesPerson" class="form-label">Sales Person</label>
                        <select id="todayFollowupSalesPerson" class="form-select">
                            <option value="">Select Sales Person</option>
                            <?php foreach ($salesPersons as $salesPerson): ?>
                                <option value="<?= (int)$salesPerson['id'] ?>"><?= htmlspecialchars($salesPerson['name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="today-followup-filter">
                        <label for="todayFollowupCreatedDate" class="form-label">Created Date</label>
                        <input type="date" id="todayFollowupCreatedDate" class="form-control">
                    </div>
                    <div class="today-followup-filter">
                        <label for="todayFollowupDate" class="form-label">Follow-up Date</label>
                        <input type="date" id="todayFollowupDate" class="form-control" value="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="today-followup-filter">
                        <label for="todayFollowupStatus" class="form-label">Status</label>
                        <select id="todayFollowupStatus" class="form-select">
                            <option value="">Select Status</option>
                            <?php foreach ($followupStatuses as $followupStatus): ?>
                                <option value="<?= (int)$followupStatus['id'] ?>"><?= htmlspecialchars($followupStatus['name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="today-followup-filter">
                        <label for="todayFollowupResponseDate" class="form-label">Response Date</label>
                        <input type="date" id="todayFollowupResponseDate" class="form-control">
                    </div>
                    <div class="today-followup-filter-actions">
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <button type="button" class="btn btn-outline-secondary" id="resetTodayFollowupFilters">Reset</button>
                    </div>
                </form>

                <div class="table-responsive">
                    <table id="todayFollowupTable" class="table table-hover table-bordered align-middle mb-0"
                           data-ajaxurl="<?= htmlspecialchars(SITE_URL . 'admin/hr/todays-followup/ajax.php', ENT_QUOTES, 'UTF-8') ?>">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Quotation No.</th>
                                <th>Customer Name</th>
                                <th>Person Name</th>
                                <th>Client Code</th>
                                <th>Mobile No</th>
                                <th>Sales Person Name</th>
                                <th>Created Date and Time</th>
                                <th>Follow-up Date and Time</th>
                                <th>Description</th>
                                <th>Through</th>
                                <th>Type of Follow-up</th>
                                <th>Entry Type</th>
                                <th>Response Date</th>
                                <th>Response</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="todayFollowupResponseModal" tabindex="-1" aria-labelledby="todayFollowupResponseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="todayFollowupResponseForm">
                <input type="hidden" name="action" value="save_today_followup_response">
                <input type="hidden" name="followup_id" id="todayFollowupResponseId">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="todayFollowupResponseModalLabel">Follow-up Response</h5>
                        <div class="small text-muted">Quotation: <span id="todayFollowupDocumentNumber" class="fw-semibold">-</span></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label for="todayFollowupResponse" class="form-label">Response <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="todayFollowupResponse" name="response" rows="3" required></textarea>
                    <label for="todayFollowupResponseAction" class="form-label mt-3">Follow-up Action <span class="text-danger">*</span></label>
                    <select class="form-select" id="todayFollowupResponseAction" name="followup_action">
                        <option value="next_followup" selected>Next Follow-up</option>
                        <option value="end_followup">End Follow-up</option>
                    </select>
                    <div class="today-followup-end-fields">
                        <label for="todayFollowupReason" class="form-label mt-3">Followup Reason <span class="text-danger">*</span></label>
                        <select class="form-select" id="todayFollowupReason" name="followup_reason_id">
                            <option value="">Select Followup Reason</option>
                            <?php foreach ($followupReasons as $reason): ?>
                                <option value="<?= (int)$reason['id'] ?>"><?= htmlspecialchars($reason['name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label for="todayFollowupEndStatus" class="form-label mt-3">Followup Status <span class="text-danger">*</span></label>
                        <select class="form-select" id="todayFollowupEndStatus" name="followup_status_id">
                            <option value="">Select Followup Status</option>
                            <?php foreach ($followupStatuses as $followupStatus): ?>
                                <option value="<?= (int)$followupStatus['id'] ?>"><?= htmlspecialchars($followupStatus['name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveTodayFollowupResponse">Save Response</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="todayNextFollowupModal" tabindex="-1" aria-labelledby="todayNextFollowupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="todayNextFollowupForm">
                <input type="hidden" name="action" value="save_today_next_followup">
                <input type="hidden" name="source_followup_id" id="todayNextSourceFollowupId">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="todayNextFollowupModalLabel">Add Next Follow-up</h5>
                        <div class="small text-muted">Quotation: <span id="todayNextFollowupDocumentNumber" class="fw-semibold">-</span></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label for="todayNextFollowupDescription" class="form-label">Description <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="todayNextFollowupDescription" name="description" rows="3" required></textarea>
                    <label for="todayNextFollowupThrough" class="form-label mt-3">Followup Through <span class="text-danger">*</span></label>
                    <select class="form-select" id="todayNextFollowupThrough" name="followup_through_id" required>
                        <option value="">Select Followup Through</option>
                        <?php foreach ($followupThroughs as $through): ?>
                            <option value="<?= (int)$through['id'] ?>"><?= htmlspecialchars($through['name'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label for="todayNextFollowupDate" class="form-label mt-3">Follow-up Date and Time <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="todayNextFollowupDate" name="followup_date" placeholder="DD-MM-YYYY hh:mm AM/PM" required>
                    <label for="todayNextFollowupStatus" class="form-label mt-3">Followup Status <span class="text-danger">*</span></label>
                    <select class="form-select" id="todayNextFollowupStatus" name="followup_status_id" required>
                        <option value="">Select Followup Status</option>
                        <?php foreach ($followupStatuses as $followupStatus): ?>
                            <option value="<?= (int)$followupStatus['id'] ?>"><?= htmlspecialchars($followupStatus['name'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveTodayNextFollowup">Save Follow-up</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="todayFollowupReasonModal" tabindex="-1" aria-labelledby="todayFollowupReasonModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="todayFollowupReasonModalLabel">Followup Reason</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="todayFollowupReasonText">-</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php include BASE_PATH . '/include/footer.php'; ?>
<script>
    $(function() {
        const tableElement = $('#todayFollowupTable');
        const table = new DataTable(tableElement[0], {
            processing: true,
            serverSide: true,
            pageLength: 50,
            order: [[8, 'desc']],
            ajax: {
                url: tableElement.data('ajaxurl'),
                type: 'POST',
                data: function(data) {
                    data.sales_person_id = $('#todayFollowupSalesPerson').val();
                    data.created_date = $('#todayFollowupCreatedDate').val();
                    data.followup_date = $('#todayFollowupDate').val();
                    data.followup_status_id = $('#todayFollowupStatus').val();
                    data.response_date = $('#todayFollowupResponseDate').val();
                }
            },
            columns: [
                { data: 0 },
                { data: 1 },
                { data: 2 },
                { data: 3 },
                { data: 4 },
                { data: 5 },
                { data: 6 },
                { data: 7 },
                { data: 8 },
                { data: 9 },
                { data: 10 },
                { data: 11 },
                { data: 12 },
                { data: 13 },
                { data: 14 }
            ],
            language: {
                emptyTable: 'No follow-ups found for the selected filters.'
            },
            drawCallback: function() {
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            }
        });

        $('#todayFollowupFilters').on('submit', function(event) {
            event.preventDefault();
            table.ajax.reload();
        });

        $('#resetTodayFollowupFilters').on('click', function() {
            $('#todayFollowupFilters')[0].reset();
            $('#todayFollowupDate').val('<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>');
            table.ajax.reload();
        });

        const responseModalElement = document.getElementById('todayFollowupResponseModal');
        const responseModal = bootstrap.Modal.getOrCreateInstance(responseModalElement);
        const nextFollowupModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('todayNextFollowupModal'));
        const reasonModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('todayFollowupReasonModal'));
        let currentResponseDocumentNumber = '-';
        let todayNextDatePicker = null;

        if (typeof flatpickr !== 'undefined') {
            todayNextDatePicker = flatpickr('#todayNextFollowupDate', {
                enableTime: true,
                dateFormat: 'd-m-Y h:i K',
                time_24hr: false,
                allowInput: true,
                defaultDate: new Date(Date.now() + 60 * 60 * 1000),
                appendTo: document.getElementById('todayNextFollowupModal')
            });
        }

        function toggleTodayFollowupEndFields() {
            const isEndFollowup = $('#todayFollowupResponseAction').val() === 'end_followup';
            $('.today-followup-end-fields').toggleClass('d-none', !isEndFollowup);
            $('#todayFollowupReason, #todayFollowupEndStatus').prop('required', isEndFollowup);
        }

        tableElement.on('click', '.btn-today-followup-response', function() {
            $('#todayFollowupResponseForm')[0].reset();
            $('#todayFollowupResponseId').val($(this).data('followup-id'));
            currentResponseDocumentNumber = $(this).data('document-number') || '-';
            $('#todayFollowupDocumentNumber').text(currentResponseDocumentNumber);
            $('#todayFollowupResponseAction').val('next_followup');
            toggleTodayFollowupEndFields();
            responseModal.show();
        });

        $('#todayFollowupResponseAction').on('change', toggleTodayFollowupEndFields);

        $('#todayFollowupResponseForm').on('submit', function(event) {
            event.preventDefault();
            const submitButton = $('#saveTodayFollowupResponse');
            submitButton.prop('disabled', true);

            $.ajax({
                url: tableElement.data('ajaxurl'),
                type: 'POST',
                data: $(this).serialize(),
                dataType: 'json'
            }).done(function(response) {
                if (!response.status) {
                    if (typeof showToast === 'function') {
                        showToast(response.message || 'Failed to save response.', 'error');
                    } else {
                        alert(response.message || 'Failed to save response.');
                    }
                    return;
                }

                responseModal.hide();
                if (typeof showToast === 'function') {
                    showToast(response.message || 'Response saved successfully.', 'success');
                }

                if ($('#todayFollowupResponseAction').val() === 'next_followup') {
                    $('#todayNextFollowupForm')[0].reset();
                    $('#todayNextSourceFollowupId').val($('#todayFollowupResponseId').val());
                    $('#todayNextFollowupDocumentNumber').text(currentResponseDocumentNumber);
                    const nextDate = new Date(Date.now() + 60 * 60 * 1000);
                    if (todayNextDatePicker) {
                        todayNextDatePicker.setDate(nextDate);
                    } else {
                        $('#todayNextFollowupDate').val('');
                    }
                    nextFollowupModal.show();
                } else {
                    table.ajax.reload(null, false);
                }
            }).fail(function(xhr) {
                const message = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : 'Server error while saving response.';
                if (typeof showToast === 'function') {
                    showToast(message, 'error');
                } else {
                    alert(message);
                }
            }).always(function() {
                submitButton.prop('disabled', false);
            });
        });

        tableElement.on('click', '.btn-today-followup-reason', function() {
            $('#todayFollowupReasonText').text($(this).data('reason') || 'No follow-up reason recorded.');
            reasonModal.show();
        });

        $('#todayNextFollowupForm').on('submit', function(event) {
            event.preventDefault();
            const submitButton = $('#saveTodayNextFollowup');
            submitButton.prop('disabled', true);

            $.ajax({
                url: tableElement.data('ajaxurl'),
                type: 'POST',
                data: $(this).serialize(),
                dataType: 'json'
            }).done(function(response) {
                if (!response.status) {
                    if (typeof showToast === 'function') {
                        showToast(response.message || 'Failed to save follow-up.', 'error');
                    } else {
                        alert(response.message || 'Failed to save follow-up.');
                    }
                    return;
                }

                nextFollowupModal.hide();
                table.ajax.reload(null, false);
                if (typeof showToast === 'function') {
                    showToast(response.message || 'Follow-up saved successfully.', 'success');
                }
            }).fail(function(xhr) {
                const message = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : 'Server error while saving follow-up.';
                if (typeof showToast === 'function') {
                    showToast(message, 'error');
                } else {
                    alert(message);
                }
            }).always(function() {
                submitButton.prop('disabled', false);
            });
        });
    });
</script>
</body>
</html>
