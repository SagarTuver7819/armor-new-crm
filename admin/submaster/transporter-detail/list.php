<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

$moduleKey = 'transporter-detail';
checkPermissionOrDeny($moduleKey, 'views');

$pageNm = 'Transporter Detail';
$tbl = 'transporter_detail';
$fields = 'transport_by_id:Transport By,name:Transport Name';
$module = 'transporter-detail';
$showAdd = hasPermission($moduleKey, 'adds');
$breadcrumbType = 'list';
$addType = 'popup';
include BASE_PATH . '/component/breadcrumb.php';

$transportByList = db_rows("SELECT id, name FROM transport_by WHERE status = 1 ORDER BY name ASC");
?>

<!-- Transporter Detail Modal -->
<?php
$modalId = 'TransporterDetailModal';
$formId = 'transporterDetailForm';
$hideNameField = true;
$modalBodyContent = function() use ($pageNm, $transportByList) { ?>
    <div class="col-md-12">
        <div class="mb-1">
            <label class="form-label">Transport By <span class="text-danger">*</span></label>
            <select name="transport_by_id" id="select-transport-by" class="form-select">
                <option value="">Select Transport By</option>
                <?php foreach ($transportByList as $tb): ?>
                    <option value="<?= $tb['id'] ?>">
                        <?= htmlspecialchars($tb['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="col-md-12">
        <div class="mb-1">
            <label class="form-label">Transport Name <span class="text-danger">*</span></label>
            <input type="text" name="name" id="name" class="form-control" placeholder="Enter <?= $pageNm ?> Name">
        </div>
    </div>
<?php };
include BASE_PATH . '/component/modal.php';
?>

<?php
$ajaxUrl = SITE_URL . 'admin/submaster/transporter-detail/ajax.php';
$tableHeaders = [
    'Sr No.',
    'Transport By',
    'Transport Name',
    'Status',
    'Action'
];
include BASE_PATH . '/component/datatable.php';
?>

<?php
include BASE_PATH . '/include/footer.php';
?>
<script>
    $(document).ready(function() {

        function getTomSelect(selector) {
            let el = $(selector)[0];
            if (!el) return null;
            if (el.tomselect) return el.tomselect;
            if (typeof TomSelect !== 'undefined') {
                return new TomSelect(el, {
                    create: false,
                    allowEmptyOption: true,
                    sortField: [{ field: '$order' }]
                });
            }
            return null;
        }

        let tsTransportBy = getTomSelect('#select-transport-by');

        function setSelectVal(selector, val) {
            let el = $(selector)[0];
            if (el && el.tomselect) {
                el.tomselect.setValue(val ? String(val) : '');
            } else {
                $(selector).val(val ? String(val) : '').trigger('change');
            }
        }

        let validationRules = {
            transport_by_id: {
                required: true
            },
            name: {
                required: true,
                minlength: 2,
                maxlength: 100
            }
        };
        let validationMessages = {
            transport_by_id: {
                required: "Please select transport by"
            },
            name: {
                required: "Please enter transport name",
                minlength: "Name must be at least 2 characters",
                maxlength: "Name cannot exceed 100 characters"
            }
        };

        initMasterModalCrud({
            modalId: '#TransporterDetailModal',
            formId: '#transporterDetailForm',
            storeUrl: SITE_URL + 'admin/submaster/transporter-detail/store.php',
            pageNm: '<?= $pageNm ?>',
            editBtn: '.transporter_detail_edit',
            rules: validationRules,
            messages: validationMessages,
            onReset: function() {
                setSelectVal('#select-transport-by', '');
            },
            onEditPopulate: function(data) {
                setSelectVal('#select-transport-by', data.transport_by_id);
            }
        });
    });
</script>
</body>
</html>
