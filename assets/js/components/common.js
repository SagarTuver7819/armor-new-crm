$(document).ready(function () {
    $(document).on('click', '.delete-record', function () {
        let id = $(this).data('id');
        let tbl = $(this).data('tbl');
        if (!id) {
            showToast('Invalid record ID.', 'error');
            return;
        }
        Swal.fire({
            title: 'Are you sure?',
            text: "you want to delete this record?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#0e5a6c',
            cancelButtonColor: '#dc3545',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: SITE_URL + 'component/common.php',
                    type: 'GET',
                    data: {
                        id: id,
                        action: 'delete',
                        tbl: tbl
                    },
                    dataType: 'json',
                    beforeSend: function () {
                        console.log('Deleting record:', id);
                    },
                    success: function (response) {
                        if (response.status === true) {
                            Swal.fire({
                                title: 'Deleted!',
                                text: response.message,
                                icon: 'success',
                                confirmButtonColor: '#0e5a6c'
                            });
                            $('.data-table').DataTable().ajax.reload(null, false);
                        } else {
                            showToast(response.message, 'error');
                        }
                    },
                    error: function (xhr) {
                        console.log(xhr.responseText);
                        showToast('Something went wrong. Please try again.', 'error');
                    }
                });
            }
        });
    });

    $(document).on('change', '.change_status', function () {
        let checkbox = $(this);

        let id = checkbox.data('id');
        let tbl = checkbox.data('tbl');
        let status = checkbox.is(':checked') ? 1 : 0;

        if (!id) {
            showToast('Invalid record ID.', 'error');
            checkbox.prop('checked', !checkbox.is(':checked'));
            return;
        }

        if (!tbl) {
            showToast('Invalid table name.', 'error');
            checkbox.prop('checked', !checkbox.is(':checked'));
            return;
        }

        $.ajax({
            url: SITE_URL + 'component/common.php',
            type: 'POST',
            data: {
                action: 'status',
                id: id,
                tbl: tbl,
                status: status
            },
            dataType: 'json',
            beforeSend: function () {
                checkbox.prop('disabled', true);
            },
            success: function (response) {
                console.log('Status Response:', response);
                if (response.status === true) {
                    showToast(response.message, 'success');
                } else {
                    checkbox.prop('checked', !checkbox.is(':checked'));
                    showToast(response.message, 'error');
                }
            },
            error: function (xhr) {
                console.log('AJAX Status:', xhr.status);
                console.log('Response:', xhr.responseText);
                checkbox.prop('checked', !checkbox.is(':checked'));
                showToast('Something went wrong. Please try again.', 'error');
            },
            complete: function () {
                checkbox.prop('disabled', false);
            }
        });
    });

    window.loadStatesByCountry = function (country_id, selectedStateId, callback) {
        if (!country_id || country_id == 0 || country_id === '0') {
            let select = $('.state_base_city')[0];
            if (select && select.tomselect) {
                select.tomselect.clear();
                select.tomselect.clearOptions();
                select.tomselect.addOption({ value: '', text: 'Select State', $order: 1 });
                select.tomselect.setValue('');
            } else {
                $('.state_base_city').html('<option value="">Select State</option>');
            }
            if (typeof callback === 'function') callback();
            return;
        }

        $.ajax({
            url: SITE_URL + 'component/common.php',
            type: 'GET',
            data: {
                country_id: country_id,
                action: 'country_base_state'
            },
            dataType: 'json',
            beforeSend: function () {
                console.log('Fetching states based on country:', country_id);
            },
            success: function (response) {
                if (response.status === true) {
                    let select = $('.state_base_city')[0];

                    if (select && select.tomselect) {
                        select.tomselect.clear();
                        select.tomselect.clearOptions();
                        select.tomselect.addOption({ value: '', text: 'Select State', $order: 1 });
                        let sOrder = 2;
                        $.each(response.data, function (key, value) {
                            select.tomselect.addOption({ value: String(value.id), text: value.name, $order: sOrder++ });
                        });
                        if (selectedStateId) {
                            select.tomselect.setValue(String(selectedStateId));
                        } else {
                            select.tomselect.setValue('');
                        }
                        select.tomselect.refreshOptions(false);
                    } else {
                        let option = '<option value="">Select State</option>';
                        $.each(response.data, function (key, value) {
                            let selected = (selectedStateId && selectedStateId == value.id) ? ' selected' : '';
                            option += '<option value="' + value.id + '"' + selected + '>' + value.name + '</option>';
                        });
                        $('.state_base_city').html(option);
                        if (selectedStateId) {
                            $('.state_base_city').val(selectedStateId).trigger('change');
                        }
                    }
                    if (typeof callback === 'function') {
                        callback(response.data);
                    }
                } else {
                    showToast(response.message, 'error');
                }
            },
            error: function (xhr) {
                console.log(xhr.responseText);
                showToast('Something went wrong. Please try again.', 'error');
            }
        });
    };

    window.loadCitiesByState = function (state_id, selectedCityId, callback) {
        if (!state_id || state_id == 0 || state_id === '0') {
            let select = $('.city_base_state')[0] || $('#select-city')[0];
            if (select && select.tomselect) {
                select.tomselect.clear();
                select.tomselect.clearOptions();
                select.tomselect.addOption({ value: '', text: 'Select City', $order: 1 });
                select.tomselect.setValue('');
            } else {
                $('.city_base_state, #select-city').html('<option value="">Select City</option>');
            }
            if (typeof callback === 'function') callback();
            return;
        }

        $.ajax({
            url: SITE_URL + 'component/common.php',
            type: 'GET',
            data: {
                state_id: state_id,
                action: 'state_base_city'
            },
            dataType: 'json',
            beforeSend: function () {
                console.log('Fetching cities based on state:', state_id);
            },
            success: function (response) {
                if (response.status === true) {
                    let select = $('.city_base_state')[0] || $('#select-city')[0];

                    if (select && select.tomselect) {
                        select.tomselect.clear();
                        select.tomselect.clearOptions();
                        select.tomselect.addOption({ value: '', text: 'Select City', $order: 1 });
                        let cOrder = 2;
                        $.each(response.data, function (key, value) {
                            select.tomselect.addOption({ value: String(value.id), text: value.name, $order: cOrder++ });
                        });
                        if (selectedCityId) {
                            select.tomselect.setValue(String(selectedCityId));
                        } else {
                            select.tomselect.setValue('');
                        }
                        select.tomselect.refreshOptions(false);
                    } else {
                        let option = '<option value="">Select City</option>';
                        $.each(response.data, function (key, value) {
                            let selected = (selectedCityId && selectedCityId == value.id) ? ' selected' : '';
                            option += '<option value="' + value.id + '"' + selected + '>' + value.name + '</option>';
                        });
                        $('.city_base_state, #select-city').html(option);
                        if (selectedCityId) {
                            $('.city_base_state, #select-city').val(selectedCityId).trigger('change');
                        }
                    }
                    if (typeof callback === 'function') {
                        callback(response.data);
                    }
                } else {
                    showToast(response.message, 'error');
                }
            },
            error: function (xhr) {
                console.log(xhr.responseText);
                showToast('Something went wrong. Please try again.', 'error');
            }
        });
    };

    $(document).on('change', '.country_base_state', function () {
        let country_id = $(this).val();
        loadStatesByCountry(country_id, null);
    });

    $(document).on('change', '.state_base_city', function () {
        let state_id = $(this).val();
        loadCitiesByState(state_id, null);
    });

    // ==========================================
    // Common Print Record Handler
    // ==========================================
    $(document).on('click', '#btnPrintRecord', function () {
        let tbl = $(this).data('tbl') || '';
        let fields = $(this).data('fields') || 'name';
        let pageName = $(this).data('page-name') || '';
        let module = $(this).data('module') || tbl;

        if (!tbl) {
            showToast('Table name not configured for print.', 'error');
            return;
        }

        let searchVal = '';
        if ($.fn.DataTable && $.fn.DataTable.isDataTable('.data-table')) {
            searchVal = $('.data-table').DataTable().search();
        }
        if (!searchVal) {
            let searchInput = $('input[type="search"]').first();
            if (searchInput.length) {
                searchVal = searchInput.val().trim();
            }
        }

        let url = SITE_URL + 'component/common.php?action=print_data'
            + '&tbl=' + encodeURIComponent(tbl)
            + '&fields=' + encodeURIComponent(fields)
            + '&pageNm=' + encodeURIComponent(pageName)
            + '&module=' + encodeURIComponent(module);

        if (searchVal) {
            url += '&search=' + encodeURIComponent(searchVal);
        }

        if ($('#chkWithPrice').is(':checked')) {
            url += '&with_price=1';
        }

        window.open(url, '_blank');
    });

    // ==========================================
    // Common Excel Export Handler
    // ==========================================
    $(document).on('click', '#btnExportExcel', function () {
        let tbl = $(this).data('tbl') || '';
        let fields = $(this).data('fields') || 'name';
        let pageName = $(this).data('page-name') || '';
        let module = $(this).data('module') || tbl;

        if (!tbl) {
            showToast('Table name not configured for excel export.', 'error');
            return;
        }

        let searchVal = '';
        if ($.fn.DataTable && $.fn.DataTable.isDataTable('.data-table')) {
            searchVal = $('.data-table').DataTable().search();
        }
        if (!searchVal) {
            let searchInput = $('input[type="search"]').first();
            if (searchInput.length) {
                searchVal = searchInput.val().trim();
            }
        }

        let url = SITE_URL + 'component/common.php?action=export_excel'
            + '&tbl=' + encodeURIComponent(tbl)
            + '&fields=' + encodeURIComponent(fields)
            + '&pageNm=' + encodeURIComponent(pageName)
            + '&module=' + encodeURIComponent(module);

        if (searchVal) {
            url += '&search=' + encodeURIComponent(searchVal);
        }

        if ($('#chkWithPrice').is(':checked')) {
            url += '&with_price=1';
        }

        window.location.href = url;
    });

    // ==========================================
    // Common Excel Import Handler & Modal
    // ==========================================
    $(document).on('click', '#btnImportExcel', function () {
        let tbl = $(this).data('tbl') || '';
        let pageName = $(this).data('page-name') || 'Order';
        let module = $(this).data('module') || tbl;

        // Ensure modal exists in DOM
        if ($('#commonImportExcelModal').length === 0) {
            let modalHtml = `
            <div class="modal fade" id="commonImportExcelModal" tabindex="-1" aria-labelledby="commonImportExcelModalLabel" aria-hidden="true" style="z-index: 1060;">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content shadow-lg border-0">
                        <div class="modal-header bg-light py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
                            <h6 class="modal-title fw-bold mb-0 text-dark d-flex align-items-center gap-2" id="commonImportExcelModalLabel">
                                <i data-lucide="upload-cloud" class="fs-18 text-primary"></i>
                                <span id="importModalTitleText">Import Excel</span>
                            </h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form id="commonImportExcelForm" enctype="multipart/form-data">
                            <input type="hidden" name="action" id="importActionName" value="import_order_excel">
                            <input type="hidden" name="tbl" id="importTableName" value="orders">
                            <div class="modal-body p-3">
                                <!-- Warning Note -->
                                <div class="alert alert-warning py-2 px-3 mb-3 d-flex align-items-start gap-2 border-warning" style="font-size: 12.5px;">
                                    <i data-lucide="alert-triangle" class="fs-16 text-warning mt-1 flex-shrink-0"></i>
                                    <div>
                                        <strong>Note:</strong> Customer and Sales Person CRM system ma hase toj data upload thase. Jo na hoy to pela add karva padse.
                                    </div>
                                </div>

                                <!-- Sample File Download Box -->
                                <div class="card bg-light border p-2 mb-3">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div class="small text-muted">
                                            <i data-lucide="file-spreadsheet" class="fs-14 me-1 text-success"></i>
                                            Download standard sample format
                                        </div>
                                        <a href="` + SITE_URL + `component/common.php?action=sample_order_excel" class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1" id="btnDownloadSampleExcel">
                                            <i data-lucide="download" class="fs-13"></i>
                                            <span>Download Sample</span>
                                        </a>
                                    </div>
                                </div>

                                <!-- File Input with Theme UI -->
                                <div class="mb-2">
                                    <label class="form-label fw-semibold text-dark small mb-1">Select Excel / CSV File <span class="text-danger">*</span></label>
                                    <input type="file" name="excel_file" id="importExcelFileInput" class="form-control" accept=".xls,.xlsx,.csv" required>
                                    <div class="form-text text-muted" style="font-size: 11px;">Supported formats: .xlsx, .xls, .csv</div>
                                </div>

                                <div id="importErrorAlert" class="alert alert-danger py-2 px-3 mt-2 d-none" style="font-size: 12px; max-height: 180px; overflow-y: auto;"></div>
                            </div>
                            <div class="modal-footer bg-light py-2 px-3 border-top">
                                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary btn-sm px-3 d-inline-flex align-items-center gap-1" id="btnSubmitImportExcel">
                                    <i data-lucide="upload" class="fs-14"></i>
                                    <span class="btn-import-text">UPLOAD & IMPORT</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>`;
            $('body').append(modalHtml);
        }

        $('#importTableName').val(tbl);
        $('#importModalTitleText').text('Import ' + pageName + ' Excel');
        $('#importErrorAlert').addClass('d-none').html('');
        $('#importExcelFileInput').val('');

        let noteHtml = '<strong>Note:</strong> File format must match the sample format. Header columns must match properly.';
        if (tbl === 'orders') {
            $('#importActionName').val('import_order_excel');
            $('#btnDownloadSampleExcel').attr('href', SITE_URL + 'component/common.php?action=sample_order_excel');
            noteHtml = '<strong>Note:</strong> Customer and Sales Person will be auto-created if not found. Products must exist in system to create order line items.';
        } else if (tbl === 'customer' || module === 'customer') {
            $('#importActionName').val('import_customer_excel');
            $('#btnDownloadSampleExcel').attr('href', SITE_URL + 'component/common.php?action=sample_customer_excel');
            noteHtml = '<strong>Note:</strong> Red columns are mandatory: Sales Person, Customer Company Name, Company Owner Name, Mobile No and Email. Dates must be DD-MM-YYYY. Image is optional and is not imported from Excel. After editing the sample in Excel, save it as .xlsx and import that file.';
        }

        $('#commonImportExcelModal .alert-warning div').html(noteHtml);

        if (typeof lucide !== 'undefined' && lucide.createIcons) {
            lucide.createIcons();
        }

        let modalObj = new bootstrap.Modal(document.getElementById('commonImportExcelModal'));
        modalObj.show();
    });

    // Form Submit for Import Excel
    $(document).on('submit', '#commonImportExcelForm', function (e) {
        e.preventDefault();
        let form = this;
        let formData = new FormData(form);
        let $btn = $('#btnSubmitImportExcel');
        let $btnText = $btn.find('.btn-import-text');
        let $errorAlert = $('#importErrorAlert');

        let fileInput = document.getElementById('importExcelFileInput');
        if (!fileInput || !fileInput.files.length) {
            $errorAlert.removeClass('d-none').html('Please select an Excel or CSV file.');
            return;
        }

        $errorAlert.addClass('d-none').html('');
        $btn.prop('disabled', true);
        $btnText.text('Uploading & Processing...');

        $.ajax({
            url: SITE_URL + 'component/common.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (res) {
                $btn.prop('disabled', false);
                $btnText.text('UPLOAD & IMPORT');

                if (res.status === true) {
                    $('#commonImportExcelModal').modal('hide');
                    if (typeof showToast === 'function') {
                        showToast(res.message, 'success');
                    } else {
                        alert(res.message);
                    }
                    if ($.fn.DataTable && $.fn.DataTable.isDataTable('.data-table')) {
                        $('.data-table').DataTable().ajax.reload(null, false);
                    }
                } else {
                    $errorAlert.removeClass('d-none').html(res.message || 'Import failed.');
                }
            },
            error: function (xhr) {
                $btn.prop('disabled', false);
                $btnText.text('UPLOAD & IMPORT');
                $errorAlert.removeClass('d-none').html('Server error during upload: ' + (xhr.responseText || 'Please try again.'));
            }
        });
    });

    // ==========================================
    // Common DataTable In-Place Drag and Drop Ordering
    // ==========================================
    window.initDataTableDragSort = function ($table, tblName) {
        if (!$table || !$table.length) return;
        let tbody = $table.find('tbody')[0];
        if (!tbody || typeof Sortable === 'undefined') return;

        let tableEl = $table[0];
        if (tableEl._dtSortable) {
            tableEl._dtSortable.destroy();
            tableEl._dtSortable = null;
        }

        tableEl._dtSortable = new Sortable(tbody, {
            animation: 150,
            handle: '.row-drag-handle',
            ghostClass: 'bg-light',
            onEnd: function () {
                let order = [];
                $table.find('tbody tr').each(function () {
                    let rowId = $(this).attr('id');
                    if (rowId && rowId.startsWith('row_')) {
                        order.push(rowId.replace('row_', ''));
                    }
                });

                if (order.length === 0) return;

                $.ajax({
                    url: SITE_URL + 'component/common.php',
                    type: 'POST',
                    data: {
                        action: 'update_position',
                        tbl: tblName,
                        order: order
                    },
                    dataType: 'json',
                    success: function (res) {
                        if (res.status) {
                            showToast(res.message, 'success');
                            if ($.fn.DataTable.isDataTable($table)) {
                                $table.DataTable().ajax.reload(null, false);
                            }
                        } else {
                            showToast(res.message || 'Failed to update order.', 'error');
                        }
                    },
                    error: function () {
                        showToast('Something went wrong while reordering.', 'error');
                    }
                });
            }
        });
    };

    // Auto-initialize if table has data-drag-sort attribute
    $(document).on('draw.dt', '.data-table', function () {
        let $tbl = $(this);
        let tblName = $tbl.data('tbl') || $tbl.data('table');
        let hasDragSort = $tbl.data('drag-sort') !== undefined || $tbl.find('.row-drag-handle').length > 0;
        if (hasDragSort && tblName) {
            window.initDataTableDragSort($tbl, tblName);
        }
    });

    // ==========================================
    // Common Password Show / Hide Toggle Handler
    // ==========================================
    $(document).on('click', '.toggle-password-btn', function () {
        let $btn = $(this);
        let targetSelector = $btn.data('target');
        let $input = targetSelector ? $(targetSelector) : $btn.closest('.input-group').find('input[type="password"], input[type="text"]').first();

        if (!$input.length) return;

        let isPassword = $input.attr('type') === 'password';
        $input.attr('type', isPassword ? 'text' : 'password');

        let iconName = isPassword ? 'eye-off' : 'eye';
        $btn.html('<i data-lucide="' + iconName + '" class="fs-18"></i>');

        if (typeof lucide !== 'undefined' && lucide.createIcons) {
            lucide.createIcons();
        }
    });

    // ========================================================
    // Universal Dropdown Search (TomSelect with dropdown_input)
    // Automatically applies to all standard select elements CRM-wide
    // ========================================================
    window.initUniversalTomSelect = function (context) {
        if (typeof TomSelect === 'undefined') return;
        const root = context ? $(context) : $(document);
        root.find('select.form-select, select.form-control, select[data-tomselect]').each(function () {
            const el = this;
            // Skip DataTables internal length/filter dropdowns, pagination, or elements explicitly marked with no-tomselect
            if ($(el).hasClass('no-tomselect') ||
                $(el).hasClass('custom-select') ||
                $(el).closest('.dataTables_length, .dt-length, .dataTables_filter, .dt-search').length > 0 ||
                $(el).attr('name') === 'data-table_length' ||
                el.name && el.name.endsWith('_length')) {
                return;
            }

            if (!el.tomselect) {
                try {
                    new TomSelect(el, {
                        create: false,
                        plugins: ['dropdown_input'],
                        allowEmptyOption: true,
                        sortField: [{ field: '$order' }, { field: '$score' }]
                    });
                } catch (e) {
                    // Ignore if already initialized or error
                }
            }
        });
    };

    // Auto-run on DOM ready
    window.initUniversalTomSelect(document);

    // Re-run on Bootstrap modal shown or dynamic content loaded
    $(document).on('shown.bs.modal', function (e) {
        window.initUniversalTomSelect(e.target);
    });
});

