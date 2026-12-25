<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

$moduleKey = 'terms-condition';
checkPermissionOrDeny($moduleKey, 'views');

$pageNm = 'Terms & Condition';
$tbl = 'terms_condition';
$fields = 'name:Name,terms_condition:Terms & Condition';
$module = 'terms-condition';
$showAdd = hasPermission($moduleKey, 'adds');
$breadcrumbType = 'list';
$addType = 'popup';
include BASE_PATH . '/component/breadcrumb.php';
?>

<!-- Terms & Condition Modal -->
<?php
$modalId = 'TermsConditionModal';
$formId = 'termsConditionForm';
$modalBodyContent = function() { ?>
    <div class="col-md-12">
        <div class="mb-1">
            <label class="form-label">Terms & Condition</label>
            <div id="terms-editor" class="editor-container"></div>
            <input type="hidden" name="terms_condition" id="terms_condition" value="">
        </div>
    </div>
<?php };
include BASE_PATH . '/component/modal.php';
?>

<?php
$ajaxUrl = SITE_URL . 'admin/submaster/terms-condition/ajax.php';
$tableHeaders = ['Sr No.', 'Name', 'Status', 'Action'];
include BASE_PATH . '/component/datatable.php';
?>

<?php
include BASE_PATH . '/include/footer.php';
?>
<script>
    $(document).ready(function() {

        // Initialize Quill Editor
        let quillToolbarOptions = [
            [{ 'font': [] }, { 'size': [] }],
            ['bold', 'italic', 'underline', 'strike'],
            [{ 'color': [] }, { 'background': [] }],
            [{ 'script': 'super' }, { 'script': 'sub' }],
            [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
            [{ 'list': 'ordered' }, { 'list': 'bullet' }],
            [{ 'indent': '-1' }, { 'indent': '+1' }],
            [{ 'align': [] }],
            ['link', 'clean']
        ];

        let termsQuill = null;
        if (typeof Quill !== 'undefined' && document.querySelector('#terms-editor')) {
            termsQuill = new Quill('#terms-editor', {
                theme: 'snow',
                modules: { toolbar: quillToolbarOptions }
            });
        }

        function setQuillContent(html) {
            if (!termsQuill) return;
            if (!html || html.trim() === '') {
                termsQuill.setContents([]);
                termsQuill.root.innerHTML = '';
            } else {
                termsQuill.clipboard.dangerouslyPasteHTML(html);
            }
        }

        let validationRules = {
            name: {
                required: true,
                minlength: 2,
                maxlength: 100
            }
        };
        let validationMessages = {
            name: {
                required: "Please enter name",
                minlength: "Name must be at least 2 characters",
                maxlength: "Name cannot exceed 100 characters"
            }
        };

        initMasterModalCrud({
            modalId: '#TermsConditionModal',
            formId: '#termsConditionForm',
            storeUrl: SITE_URL + 'admin/submaster/terms-condition/store.php',
            pageNm: '<?= $pageNm ?>',
            editBtn: '.terms_condition_edit',
            rules: validationRules,
            messages: validationMessages,
            beforeSubmit: function($form, form) {
                if (termsQuill) {
                    let htmlContent = termsQuill.root.innerHTML;
                    if (htmlContent === '<p><br></p>') htmlContent = '';
                    $('#terms_condition').val(htmlContent);
                }
            },
            onReset: function() {
                setQuillContent('');
                $('#terms_condition').val('');
            },
            onEditPopulate: function(data) {
                setQuillContent(data.terms_condition || '');
                $('#terms_condition').val(data.terms_condition || '');
            },
            onSuccess: function() {
                setQuillContent('');
                $('#terms_condition').val('');
            }
        });
    });
</script>
</body>
</html>
