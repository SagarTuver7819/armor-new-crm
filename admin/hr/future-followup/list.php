<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

$moduleKey = 'future-followup';
checkPermissionOrDeny($moduleKey, 'views');

$pageNm = "Future Follow-up";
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
                <form id="futureFollowupFilters" class="today-followup-filter-grid">
                    <div class="today-followup-filter">
                        <label for="futureFollowupSalesPerson" class="form-label">Sales Person</label>
                        <select id="futureFollowupSalesPerson" class="form-select">
                            <option value="">Select Sales Person</option>
                            <?php foreach ($salesPersons as $salesPerson): ?>
                                <option value="<?= (int)$salesPerson['id'] ?>"><?= htmlspecialchars($salesPerson['name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="today-followup-filter">
                        <label for="futureFollowupCreatedDate" class="form-label">Created Date</label>
                        <input type="date" id="futureFollowupCreatedDate" class="form-control">
                    </div>
                    <div class="today-followup-filter">
                        <label for="futureFollowupDate" class="form-label">Future Follow-up Date</label>
                        <input type="date" id="futureFollowupDate" class="form-control">
                    </div>
                    <div class="today-followup-filter">
                        <label for="futureFollowupStatus" class="form-label">Status</label>
                        <select id="futureFollowupStatus" class="form-select">
                            <option value="">Select Status</option>
                            <?php foreach ($followupStatuses as $followupStatus): ?>
                                <option value="<?= (int)$followupStatus['id'] ?>"><?= htmlspecialchars($followupStatus['name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="today-followup-filter">
                        <label for="futureFollowupResponseDate" class="form-label">Response Date</label>
                        <input type="date" id="futureFollowupResponseDate" class="form-control">
                    </div>
                    <div class="today-followup-filter-actions">
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <button type="button" class="btn btn-outline-secondary" id="resetFutureFollowupFilters">Reset</button>
                    </div>
                </form>

                <div class="table-responsive">
                    <table id="futureFollowupTable" class="table table-hover table-bordered align-middle mb-0"
                        data-ajaxurl="<?= htmlspecialchars(SITE_URL . 'admin/hr/future-followup/ajax.php', ENT_QUOTES, 'UTF-8') ?>">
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

<div class="modal fade" id="futureFollowupResponseModal" tabindex="-1" aria-labelledby="futureFollowupResponseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="futureFollowupResponseForm">
                <input type="hidden" name="action" value="save_future_followup_response">
                <input type="hidden" name="followup_id" id="futureFollowupResponseId">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="futureFollowupResponseModalLabel">Follow-up Response</h5>
                        <div class="small text-muted">Quotation: <span id="futureFollowupDocumentNumber" class="fw-semibold">-</span></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label for="futureFollowupResponse" class="form-label">Response <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="futureFollowupResponse" name="response" rows="3" required></textarea>
                    <label for="futureFollowupResponseAction" class="form-label mt-3">Follow-up Action <span class="text-danger">*</span></label>
                    <select class="form-select" id="futureFollowupResponseAction" name="followup_action">
                        <option value="next_followup" selected>Next Follow-up</option>
                        <option value="end_followup">End Follow-up</option>
                    </select>
                    <div class="today-followup-end-fields">
                        <label for="futureFollowupReason" class="form-label mt-3">Followup Reason <span class="text-danger">*</span></label>
                        <select class="form-select" id="futureFollowupReason" name="followup_reason_id">
                            <option value="">Select Followup Reason</option>
                            <?php foreach ($followupReasons as $reason): ?>
                                <option value="<?= (int)$reason['id'] ?>"><?= htmlspecialchars($reason['name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label for="futureFollowupEndStatus" class="form-label mt-3">Followup Status <span class="text-danger">*</span></label>
                        <select class="form-select" id="futureFollowupEndStatus" name="followup_status_id">
                            <option value="">Select Followup Status</option>
                            <?php foreach ($followupStatuses as $followupStatus): ?>
                                <option value="<?= (int)$followupStatus['id'] ?>"><?= htmlspecialchars($followupStatus['name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveFutureFollowupResponse">Save Response</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="futureNextFollowupModal" tabindex="-1" aria-labelledby="futureNextFollowupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="futureNextFollowupForm">
                <input type="hidden" name="action" value="save_future_next_followup">
                <input type="hidden" name="source_followup_id" id="futureNextSourceFollowupId">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="futureNextFollowupModalLabel">Add Next Follow-up</h5>
                        <div class="small text-muted">Quotation: <span id="futureNextFollowupDocumentNumber" class="fw-semibold">-</span></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label for="futureNextFollowupDescription" class="form-label">Description <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="futureNextFollowupDescription" name="description" rows="3" required></textarea>
                    <label for="futureNextFollowupThrough" class="form-label mt-3">Followup Through <span class="text-danger">*</span></label>
                    <select class="form-select" id="futureNextFollowupThrough" name="followup_through_id" required>
                        <option value="">Select Followup Through</option>
                        <?php foreach ($followupThroughs as $through): ?>
                            <option value="<?= (int)$through['id'] ?>"><?= htmlspecialchars($through['name'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label for="futureNextFollowupDate" class="form-label mt-3">Follow-up Date and Time <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="futureNextFollowupDate" name="followup_date" placeholder="DD-MM-YYYY hh:mm AM/PM" required>
                    <label for="futureNextFollowupStatus" class="form-label mt-3">Followup Status <span class="text-danger">*</span></label>
                    <select class="form-select" id="futureNextFollowupStatus" name="followup_status_id" required>
                        <option value="">Select Followup Status</option>
                        <?php foreach ($followupStatuses as $followupStatus): ?>
                            <option value="<?= (int)$followupStatus['id'] ?>"><?= htmlspecialchars($followupStatus['name'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveFutureNextFollowup">Save Follow-up</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="futureFollowupReasonModal" tabindex="-1" aria-labelledby="futureFollowupReasonModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="futureFollowupReasonModalLabel">Followup Reason</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="futureFollowupReasonText">-</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php include BASE_PATH . '/include/footer.php'; ?>
<script>
    $(function() {
        const tableElement = $('#futureFollowupTable');
        const table = new DataTable(tableElement[0], {
            processing: true,
            serverSide: true,
            pageLength: 50,
            order: [
                [8, 'desc']
            ],
            ajax: {
                url: tableElement.data('ajaxurl'),
                type: 'POST',
                data: function(data) {
                    data.sales_person_id = $('#futureFollowupSalesPerson').val();
                    data.created_date = $('#futureFollowupCreatedDate').val();
                    data.followup_date = $('#futureFollowupDate').val();
                    data.followup_status_id = $('#futureFollowupStatus').val();
                    data.response_date = $('#futureFollowupResponseDate').val();
                }
            },
            columns: [{
                    data: 0
                },
                {
                    data: 1
                },
                {
                    data: 2
                },
                {
                    data: 3
                },
                {
                    data: 4
                },
                {
                    data: 5
                },
                {
                    data: 6
                },
                {
                    data: 7
                },
                {
                    data: 8
                },
                {
                    data: 9
                },
                {
                    data: 10
                },
                {
                    data: 11
                },
                {
                    data: 12
                },
                {
                    data: 13
                },
                {
                    data: 14
                }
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

        $('#futureFollowupFilters').on('submit', function(event) {
            event.preventDefault();
            table.ajax.reload();
        });

        $('#resetFutureFollowupFilters').on('click', function() {
            $('#futureFollowupFilters')[0].reset();
            table.ajax.reload();
        });

        const responseModalElement = document.getElementById('futureFollowupResponseModal');
        const responseModal = bootstrap.Modal.getOrCreateInstance(responseModalElement);
        const nextFollowupModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('futureNextFollowupModal'));
        const reasonModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('futureFollowupReasonModal'));
        let currentResponseDocumentNumber = '-';
        let futureNextDatePicker = null;

        if (typeof flatpickr !== 'undefined') {
            futureNextDatePicker = flatpickr('#futureNextFollowupDate', {
                enableTime: true,
                dateFormat: 'd-m-Y h:i K',
                time_24hr: false,
                allowInput: true,
                defaultDate: new Date(Date.now() + 60 * 60 * 1000),
                appendTo: document.getElementById('futureNextFollowupModal')
            });
        }

        function toggleFutureFollowupEndFields() {
            const isEndFollowup = $('#futureFollowupResponseAction').val() === 'end_followup';
            $('.today-followup-end-fields').toggleClass('d-none', !isEndFollowup);
            $('#futureFollowupReason, #futureFollowupEndStatus').prop('required', isEndFollowup);
        }

        tableElement.on('click', '.btn-today-followup-response', function() {
            $('#futureFollowupResponseForm')[0].reset();
            $('#futureFollowupResponseId').val($(this).data('followup-id'));
            currentResponseDocumentNumber = $(this).data('document-number') || '-';
            $('#futureFollowupDocumentNumber').text(currentResponseDocumentNumber);
            $('#futureFollowupResponseAction').val('next_followup');
            toggleFutureFollowupEndFields();
            responseModal.show();
        });

        $('#futureFollowupResponseAction').on('change', toggleFutureFollowupEndFields);

        $('#futureFollowupResponseForm').on('submit', function(event) {
            event.preventDefault();
            const submitButton = $('#saveFutureFollowupResponse');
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

                if ($('#futureFollowupResponseAction').val() === 'next_followup') {
                    $('#futureNextFollowupForm')[0].reset();
                    $('#futureNextSourceFollowupId').val($('#futureFollowupResponseId').val());
                    $('#futureNextFollowupDocumentNumber').text(currentResponseDocumentNumber);
                    const nextDate = new Date(Date.now() + 60 * 60 * 1000);
                    if (futureNextDatePicker) {
                        futureNextDatePicker.setDate(nextDate);
                    } else {
                        $('#futureNextFollowupDate').val('');
                    }
                    nextFollowupModal.show();
                } else {
                    table.ajax.reload(null, false);
                }
            }).fail(function(xhr) {
                const message = xhr.responseJSON && xhr.responseJSON.message ?
                    xhr.responseJSON.message :
                    'Server error while saving response.';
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
            $('#futureFollowupReasonText').text($(this).data('reason') || 'No follow-up reason recorded.');
            reasonModal.show();
        });

        $('#futureNextFollowupForm').on('submit', function(event) {
            event.preventDefault();
            const submitButton = $('#saveFutureNextFollowup');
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
                const message = xhr.responseJSON && xhr.responseJSON.message ?
                    xhr.responseJSON.message :
                    'Server error while saving follow-up.';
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