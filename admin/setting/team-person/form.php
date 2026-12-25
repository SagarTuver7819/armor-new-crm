<?php

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

$pageNm = 'Team Person';
$tbl = 'users';

$id = isset($_GET['id']) ? decrypt_id($_GET['id']) : 0;
$isEdit = $id > 0;
$user = [
    'id' => 0,
    'name' => '',
    'mobile_no' => '',
    'username' => '',
    'email' => '',
    'address' => '',
    'country_id' => '',
    'state_id' => '',
    'city_id' => '',
    'role_id' => '',
    'designation_id' => '',
    'reporting_to' => '',
    'user_type' => '',
];

if ($isEdit) {
    $userData = db_row("SELECT * FROM $tbl WHERE id = $id AND user_type NOT IN ('admin', 'superadmin') LIMIT 1");
    if (!$userData) {
        die($pageNm . ' not found.');
    }
    $user = $userData;
}

$sql_roles = "SELECT id, name FROM roles WHERE status = 1 ORDER BY name ASC";
$roles = db_rows($sql_roles);

$sql_user_types = "SELECT id, name FROM user_type WHERE status = 1 ORDER BY name ASC";
$userTypes = db_rows($sql_user_types);

$sql_designations = "SELECT id, name, order_by FROM designation WHERE status = 1 ORDER BY order_by ASC";
$designations = db_rows($sql_designations);

$sql_country = "SELECT * FROM country WHERE status = 1 ORDER BY name ASC";
$countries = db_rows($sql_country);

include BASE_PATH . '/include/header.php';

$requiredAction = $isEdit ? 'updates' : 'adds';
checkPermissionOrDeny('team-person', $requiredAction);

$breadcrumbType = 'form';
$isEdit = $isEdit ? true : false;
$parentUrl = SITE_URL . 'team-person';
include BASE_PATH . '/component/breadcrumb.php';
?>
<div class="row g-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0"><?= $pageNm ?></h6>
            </div>
            <div class="card-body">
                <form id="teamPersonForm">
                    <?php if ($isEdit): ?>
                        <input type="hidden" name="id" value="<?= (int)$user['id'] ?>" id="id">
                    <?php endif; ?>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <div class="mb-1">
                                <label class="form-label">User Type <span class="text-danger">*</span></label>
                                <select name="user_type" id="select-user-type" class="form-select user_type">
                                    <option value="">Select User Type</option>
                                    <?php foreach ($userTypes as $ut): ?>
                                        <option value="<?= (int)$ut['id'] ?>" 
                                            data-id="<?= (int)$ut['id'] ?>" 
                                            <?= ((string)$ut['id'] === (string)($user['user_type'] ?? '') || strtolower($ut['name']) === strtolower($user['user_type'] ?? '')) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($ut['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3" id="designation-wrapper" style="display: none;">
                            <div class="mb-1">
                                <label class="form-label">Designation <span class="text-danger">*</span></label>
                                <select name="designation_id" id="select-designation" class="form-select designation_id">
                                    <option value="">Select Designation</option>
                                    <?php foreach ($designations as $desig): ?>
                                        <option data-order="<?= $desig['order_by'] ?>" value="<?= $desig['id'] ?>" <?= ((int)$desig['id'] === (int)($user['designation_id'] ?? 0)) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($desig['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3" id="reporting-to-wrapper" style="display: none;">
                            <div class="mb-1">
                                <label class="form-label" id="reporting-to-label">Reporting To <span class="text-danger">*</span></label>
                                <select name="reporting_to" id="select-reporting-to" class="form-select reporting_to">
                                    <option value="">Select Reporting Person</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-1">
                                <label class="form-label">Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" class="form-control" placeholder="Enter Name" 
                                    value="<?= htmlspecialchars($user['name'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-1">
                                <label class="form-label">Mobile No <span class="text-danger">*</span></label>
                                <input type="text" name="mobile_no" id="mobile_no" class="form-control" placeholder="Enter Mobile No" 
                                    value="<?= htmlspecialchars($user['mobile_no'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-1">
                                <label class="form-label">Username <span class="text-danger">*</span></label>
                                <input type="text" name="username" id="username" class="form-control" placeholder="Enter Username" 
                                    value="<?= htmlspecialchars($user['username'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-1">
                                <label class="form-label">Password <?= !$isEdit ? '<span class="text-danger">*</span>' : '' ?></label>
                                <div class="input-group">
                                    <input type="password" name="password" id="password" class="form-control" placeholder="Enter Password">
                                    <button class="btn btn-outline-secondary toggle-password-btn" type="button" id="togglePasswordBtn" style="border-color: #dee2e6;">
                                        <i data-lucide="eye" id="togglePasswordIcon" class="fs-18"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-1">
                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="text" name="email" id="email" class="form-control" placeholder="Enter Email" 
                                    value="<?= htmlspecialchars($user['email'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-1">
                                <label class="form-label">Role <span class="text-danger">*</span></label>
                                <select name="role_id" id="select-role" class="form-select role_id">
                                    <option value="">Select Role</option>
                                    <?php foreach ($roles as $r): ?>
                                        <option value="<?= $r['id'] ?>" <?= ((int)$r['id'] === (int)$user['role_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($r['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-1">
                                <label class="form-label">Country <span class="text-danger">*</span></label>
                                <select name="country_id" id="select-single" class="form-select country_base_state">
                                    <option value="">Select a Country</option>
                                    <?php foreach ($countries as $val) { ?>
                                        <option value="<?= $val['id'] ?>" <?= ((int)$val['id'] === (int)$user['country_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($val['name']) ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-1">
                                <label class="form-label">State <span class="text-danger">*</span></label>
                                <select name="state_id" id="select-state" class="form-select state_base_city">
                                    <option value="">Select a State</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-1">
                                <label class="form-label">City <span class="text-danger">*</span></label>
                                <select name="city_id" id="select-city" class="form-select city_base_state">
                                    <option value="">Select City</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-1">
                                <label class="form-label">Address</label>
                                <textarea name="address" id="address" class="form-control" rows="2" placeholder="Enter Address"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit"
                            class="btn btn-primary"
                            id="submitBtn">
                            <span id="submitText"><?= $isEdit ? 'Update' : 'Submit' ?></span>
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
    function getTomSelectInstance(selector, placeholder = 'Select') {
        let el = $(selector)[0];
        if (!el) return null;
        if (el.tomselect) return el.tomselect;
        return new TomSelect(el, {
            create: false,
            placeholder: placeholder,
            allowEmptyOption: true,
            sortField: [
                { field: '$order' }
            ]
        });
    }

    function setSelectValue(selector, val) {
        let el = $(selector)[0];
        if (el && el.tomselect) {
            el.tomselect.setValue(val ? String(val) : '');
        } else {
            $(selector).val(val ? String(val) : '').trigger('change');
        }
    }

    $(document).ready(function() {
        let isEdit = <?= $isEdit ? 'true' : 'false' ?>;

        let tomRole = getTomSelectInstance('#select-role', 'Select Role');
        let tomUserType = getTomSelectInstance('#select-user-type', 'Select User Type');
        let tomDesignation = getTomSelectInstance('#select-designation', 'Select Designation');
        let tomReportingTo = getTomSelectInstance('#select-reporting-to', 'Select Reporting Person');

        let editUserId = <?= (int)($user['id'] ?? 0) ?>;
        let editReportingTo = '<?= (string)($user['reporting_to'] ?? '') ?>';

        let currentAncestors = [];

        function renderParentAuthorityBoxes(ancestors) {
            $('.parent-authority-col').remove();
            if (!ancestors || ancestors.length === 0) {
                return;
            }

            ancestors.forEach(function(item) {
                let html = '<div class="col-md-3 parent-authority-col" data-order="' + item.order_by + '" data-desig-id="' + item.id + '" style="display: none;">';
                html += '  <div class="mb-1">';
                html += '    <label class="form-label">' + item.name + '</label>';
                html += '    <input type="text" class="form-control bg-light parent-authority-input" placeholder="' + item.name + '" readonly value="-">';
                html += '  </div>';
                html += '</div>';
                $('#reporting-to-wrapper').before(html);
            });
        }

        function updateHierarchyChain(reportingUserId) {
            let $cols = $('.parent-authority-col');

            if (!reportingUserId || String(reportingUserId).trim() === '') {
                $cols.hide();
                $cols.find('input').val('-');
                return;
            }

            if ($cols.length === 0) {
                return;
            }

            // Reset inputs to '-'
            $cols.find('input').val('-');

            $.ajax({
                url: SITE_URL + 'admin/setting/team-person/ajax.php',
                type: 'GET',
                data: {
                    action: 'get_reporting_chain',
                    reporting_user_id: reportingUserId
                },
                dataType: 'json',
                success: function(res) {
                    if (res.status && res.chain && res.chain.length > 0) {
                        res.chain.forEach(function(node) {
                            let $col = $('.parent-authority-col[data-order="' + node.order_by + '"]');
                            if ($col.length === 0) {
                                $col = $('.parent-authority-col[data-desig-id="' + node.designation_id + '"]');
                            }
                            if ($col.length > 0) {
                                $col.find('input').val(node.user_name);
                            }
                        });
                        $cols.show();
                    } else {
                        $cols.hide();
                    }
                },
                error: function() {
                    $cols.hide();
                }
            });
        }

        function loadReportingUsers(designationId, selectedVal = null, callback = null) {
            if (!designationId) {
                $('#reporting-to-wrapper').hide();
                $('.parent-authority-col').remove();
                currentAncestors = [];
                if (tomReportingTo) tomReportingTo.clearOptions();
                return;
            }

            $.ajax({
                url: SITE_URL + 'admin/setting/team-person/ajax.php',
                type: 'GET',
                data: {
                    action: 'get_reporting_users',
                    designation_id: designationId,
                    exclude_user_id: editUserId
                },
                dataType: 'json',
                success: function(res) {
                    if (res.status && res.show_reporting) {
                        $('#reporting-to-wrapper').show();

                        // Render textboxes for parent designations (e.g. Managing Director, General Manager)
                        currentAncestors = res.ancestors || [];
                        renderParentAuthorityBoxes(currentAncestors);

                        let dynamicLabel = res.parent_designation_name ? ('Reporting To ' + res.parent_designation_name) : 'Reporting To';
                        $('#reporting-to-label').text(dynamicLabel);

                        let dynamicPlaceholder = res.parent_designation_name ? ('Select ' + res.parent_designation_name) : 'Select Reporting Person';

                        if (tomReportingTo) {
                            tomReportingTo.clear();
                            tomReportingTo.clearOptions();

                            // Update input placeholder in TomSelect
                            if (tomReportingTo.input) {
                                $(tomReportingTo.input).attr('placeholder', dynamicPlaceholder);
                            }
                            if (tomReportingTo.control_input) {
                                $(tomReportingTo.control_input).attr('placeholder', dynamicPlaceholder);
                            }
                            tomReportingTo.settings.placeholder = dynamicPlaceholder;

                            tomReportingTo.addOption({ value: '', text: dynamicPlaceholder });
                            if (res.data && res.data.length > 0) {
                                res.data.forEach(function(item) {
                                    tomReportingTo.addOption({ value: String(item.id), text: item.name });
                                });
                            }
                            if (selectedVal) {
                                tomReportingTo.setValue(String(selectedVal));
                                updateHierarchyChain(selectedVal);
                            } else {
                                tomReportingTo.setValue('');
                                updateHierarchyChain('');
                            }
                            tomReportingTo.refreshOptions(false);
                        } else {
                            let $sel = $('#select-reporting-to');
                            $sel.html('<option value="">' + dynamicPlaceholder + '</option>');
                            if (res.data && res.data.length > 0) {
                                res.data.forEach(function(item) {
                                    let selAttr = (selectedVal && String(item.id) === String(selectedVal)) ? 'selected' : '';
                                    $sel.append('<option value="' + item.id + '" ' + selAttr + '>' + item.name + '</option>');
                                });
                            }
                            updateHierarchyChain(selectedVal || '');
                        }
                    } else {
                        $('#reporting-to-wrapper').hide();
                        $('.parent-authority-col').remove();
                        currentAncestors = [];
                        if (tomReportingTo) {
                            tomReportingTo.setValue('');
                            tomReportingTo.clearOptions();
                        } else {
                            $('#select-reporting-to').val('');
                        }
                    }
                    if (typeof callback === 'function') callback();
                },
                error: function() {
                    $('#reporting-to-wrapper').hide();
                    $('.parent-authority-col').remove();
                    currentAncestors = [];
                }
            });
        }

        function toggleDesignationVisibility() {
            let $selectedOpt = $('#select-user-type option:selected');
            let userVal = $('#select-user-type').val();
            let dataId = $selectedOpt.data('id');

            // Show designation if user_type id is 1 OR user_type value/name is 1 or Staff
            let isUserTypeOne = (dataId == 1 || userVal == '1' || (userVal && userVal.toLowerCase() === 'staff'));

            if (isUserTypeOne) {
                $('#designation-wrapper').show();
                let curDesig = $('#select-designation').val();
                if (curDesig) {
                    loadReportingUsers(curDesig, editReportingTo);
                }
            } else {
                $('#designation-wrapper').hide();
                $('#reporting-to-wrapper').hide();
                $('#reporting-to-label').text('Reporting To');
                $('.parent-authority-col').remove();
                if (tomDesignation) {
                    tomDesignation.setValue('');
                } else {
                    $('#select-designation').val('');
                }
                if (tomReportingTo) {
                    tomReportingTo.setValue('');
                } else {
                    $('#select-reporting-to').val('');
                }
                $('#select-designation, #select-reporting-to').removeClass('text-danger');
                $('#designation-wrapper span.text-danger, #reporting-to-wrapper span.text-danger').remove();
            }
        }

        $(document).on('change', '#select-user-type', function() {
            toggleDesignationVisibility();
        });

        $(document).on('change', '#select-designation', function() {
            let desigId = $(this).val();
            editReportingTo = ''; // Reset on manual designation change
            loadReportingUsers(desigId, null);
        });

        $(document).on('change', '#select-reporting-to', function() {
            let repId = $(this).val();
            updateHierarchyChain(repId);
        });

        // Initialize visibility on page load (edit or add)
        toggleDesignationVisibility();
        if ($('#select-designation').val() && $('#designation-wrapper').is(':visible')) {
            loadReportingUsers($('#select-designation').val(), editReportingTo);
        }

        <?php if ($isEdit && !empty($user['country_id'])): ?>
            let editCountryId = '<?= $user['country_id'] ?>';
            let editStateId = '<?= $user['state_id'] ?>';
            let editCityId = '<?= $user['city_id'] ?>';

            setSelectValue('#select-single', editCountryId);

            loadStatesByCountry(editCountryId, editStateId, function() {
                if (editStateId) {
                    loadCitiesByState(editStateId, editCityId);
                }
            });
        <?php endif; ?>

        $(document).on('change', '#select-single', function() {
            let countryId = $(this).val();
            loadStatesByCountry(countryId, null);
        });

        $(document).on('change', '#select-state', function() {
            let stateId = $(this).val();
            loadCitiesByState(stateId, null);
        });

        $.validator.addMethod("strongPassword", function(value, element) {
            if (this.optional(element)) {
                return true;
            }
            return /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,12}$/.test(value);
        }, "Password must contain at least 1 uppercase letter, 1 lowercase letter, 1 number, and be between 8 and 12 characters.");

        $("#teamPersonForm").validate({
            rules: {
                name: {
                    required: true,
                    minlength: 2,
                    maxlength: 100
                },
                username: {
                    required: true,
                    minlength: 3,
                    maxlength: 100
                },
                email: {
                    required: true,
                    email: true,
                },
                password: {
                    required: <?= $isEdit ? 'false' : 'true' ?>,
                    minlength: 8,
                    maxlength: 12,
                    strongPassword: true,
                },
                mobile_no: {
                    required: true,
                    minlength: 10,
                    maxlength: 10,
                    number: true,
                },
                role_id: {
                    required: true,
                },
                user_type: {
                    required: true,
                },
                designation_id: {
                    required: function() {
                        return $('#designation-wrapper').is(':visible');
                    },
                },
                reporting_to: {
                    required: function() {
                        return $('#reporting-to-wrapper').is(':visible');
                    },
                },
                country_id: {
                    required: true,
                },
                state_id: {
                    required: true,
                },
                city_id: {
                    required: true,
                }
            },
            messages: {
                name: {
                    required: "Please enter name",
                    minlength: "Name must be at least 2 characters",
                    maxlength: "Name cannot exceed 100 characters"
                },
                username: {
                    required: "Please enter username",
                    minlength: "Username must be at least 3 characters",
                    maxlength: "Username cannot exceed 100 characters"
                },
                email: {
                    required: "Please enter email",
                    email: "Please enter valid email",
                },
                password: {
                    required: "Please enter password",
                    minlength: "Password must be at least 8 characters",
                    maxlength: "Password cannot exceed 12 characters",
                    strongPassword: "Password must contain at least 1 uppercase, 1 lowercase, and 1 number",
                },
                mobile_no: {
                    required: "Please enter mobile number",
                    minlength: "Mobile number must be 10 digits",
                    maxlength: "Mobile number must be 10 digits",
                    number: "Please enter valid mobile number",
                },
                role_id: {
                    required: "Please select a role",
                },
                user_type: {
                    required: "Please select user type",
                },
                designation_id: {
                    required: "Please select designation",
                },
                reporting_to: {
                    required: "Please select reporting to person",
                },
                country_id: {
                    required: "Please select country",
                },
                state_id: {
                    required: "Please select state",
                },
                city_id: {
                    required: "Please select city",
                },
            },
            ignore: function(index, el) {
                if ($(el).is('#select-designation') && !$('#designation-wrapper').is(':visible')) {
                    return true;
                }
                if ($(el).is('#select-reporting-to') && !$('#reporting-to-wrapper').is(':visible')) {
                    return true;
                }
                let allowedHidden = ['#select-role', '#select-user-type', '#select-designation', '#select-reporting-to', '#select-single', '#select-state', '#select-city'];
                for (let i = 0; i < allowedHidden.length; i++) {
                    if ($(el).is(allowedHidden[i])) {
                        return false;
                    }
                }
                return $(el).is(':hidden');
            },
            errorPlacement: function(error, element) {
                if (element.hasClass('form-select') && element[0].tomselect) {
                    error.insertAfter($(element[0].tomselect.wrapper));
                } else if (element.closest('.input-group').length) {
                    error.insertAfter(element.closest('.input-group'));
                } else {
                    error.insertAfter(element);
                }
            },
            errorElement: "span",
            errorClass: "validation-error text-danger",
            submitHandler: function(form) {
                let $form = $(form);
                let $button = $("#submitBtn");
                let $text = $("#submitText");
                let $loader = $("#submitLoader");
                $.ajax({
                    url: SITE_URL + "admin/setting/team-person/store.php",
                    type: "POST",
                    data: $form.serialize(),
                    dataType: "json",
                    beforeSend: function() {
                        $button.prop("disabled", true);
                        $text.text("Saving...");
                        $loader.removeClass("d-none");
                    },
                    success: function(response) {
                        if (response.status === true) {
                            showToast(response.message, "success");
                            $form[0].reset();
                            $form.validate().resetForm();
                            setTimeout(function() {
                                window.location.href = '<?= SITE_URL ?>team-person';
                            }, 1000);
                        } else {
                            showToast(response.message, "error");
                        }
                    },
                    error: function(xhr) {
                        showToast("Something went wrong. Please try again.", "error");
                    },
                    complete: function() {
                        $button.prop("disabled", false);
                        $text.text(isEdit ? "Update" : "Submit");
                        $loader.addClass("d-none");
                    }
                });
                return false;
            }
        });
    });
</script>
</body>

</html>