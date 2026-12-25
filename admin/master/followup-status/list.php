<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

$moduleKey = 'followup-status';
checkPermissionOrDeny($moduleKey, 'views');

$pageNm = 'Followup Status';
$tbl = 'followup_status';
$showAdd = hasPermission($moduleKey, 'adds');
$breadcrumbType = 'list';
$addType = 'popup';
$fields = 'name:Name, color:Color';
$module = 'followup-status';
include BASE_PATH . '/component/breadcrumb.php';

$modalId = 'StatusModal';
$formId = 'statusForm';

$modalBodyContent = function () use ($pageNm) { ?>
    <div class="col-md-12">
        <div class="mb-1">
            <label class="form-label">Color <span class="text-danger">*</span></label>
            <input type="color" name="color" id="color" class="form-control" value="#084bafff" placeholder="#0d6efd">
        </div>
    </div>
<?php };

include BASE_PATH . '/component/modal.php';
?>

<?php
$ajaxUrl = SITE_URL . 'admin/master/followup-status/ajax.php';
$tableHeaders = ['Sr No.', 'Name', 'Color', 'Status', 'Action'];
include BASE_PATH . '/component/datatable.php';
?>

<?php
include BASE_PATH . '/include/footer.php';
?>
<script>
    $(document).ready(function() {
        // Apply background color to dots dynamically when datatable redraws
        function applyColorDots() {
            $('.followup-color-dot[data-color]').each(function() {
                let clr = $(this).attr('data-color');
                if (clr) {
                    $(this).css('background-color', clr);
                }
            });
        }

        $(document).on('draw.dt', function() {
            applyColorDots();
        });
        applyColorDots();

        // Sync color picker and hex text input
        $(document).on('input change', '#color_picker', function() {
            $('#color').val($(this).val()).trigger('input');
        });

        $(document).on('input', '#color', function() {
            let val = $(this).val().trim();
            if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
                $('#color_picker').val(val);
            }
        });

        // Ensure default color when opening Add modal
        $(document).on('click', '[data-bs-target="#StatusModal"], .open_modal', function() {
            setTimeout(function() {
                if (!$('#id').val()) {
                    $('#color').val('#0d6efd');
                    $('#color_picker').val('#0d6efd');
                }
            }, 50);
        });

        let validationRules = {
            name: {
                required: true,
                minlength: 2,
                maxlength: 100
            },
            color: {
                required: true,
                maxlength: 20
            }
        };
        let validationMessages = {
            name: {
                required: "Please enter <?= strtolower($pageNm) ?> name",
                minlength: "Name must be at least 2 characters",
                maxlength: "Name cannot exceed 100 characters"
            },
            color: {
                required: "Please select or enter color"
            }
        };

        initMasterModalCrud({
            modalId: '#StatusModal',
            formId: '#statusForm',
            storeUrl: SITE_URL + 'admin/master/followup-status/store.php',
            pageNm: '<?= $pageNm ?>',
            editBtn: '.followupstatus_edit',
            rules: validationRules,
            messages: validationMessages,
            onReset: function($form, $modal) {
                $('#color').val('#0d6efd');
                $('#color_picker').val('#0d6efd');
            },
            onEdit: function(data) {
                if (data && data.color) {
                    $('#color').val(data.color);
                    if (/^#[0-9A-Fa-f]{6}$/.test(data.color)) {
                        $('#color_picker').val(data.color);
                    }
                } else {
                    $('#color').val('#0d6efd');
                    $('#color_picker').val('#0d6efd');
                }
            }
        });
    });
</script>
</body>

</html>