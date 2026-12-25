<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
include BASE_PATH . '/include/header.php';

$moduleKey = 'news';
checkPermissionOrDeny($moduleKey, 'views');

$pageNm = 'News';
$tbl = 'news';
$showAdd = hasPermission($moduleKey, 'adds');
$breadcrumbType = 'list';
$addType = 'popup';
$fields = 'name:Name';
$module = 'news';
include BASE_PATH . '/component/breadcrumb.php';
?>

<!-- News Modal with Quill Editor and Image Upload -->
<?php
$modalId = 'NewsModal';
$formId = 'newsForm';
$formEnctype = 'multipart/form-data';
$modalDialogClass = 'modal-lg';
$hasImageUpload = true;
$hideNameField = true;

$modalBodyContent = function() use ($pageNm) { ?>
    <!-- Name -->
    <div class="col-md-12">
        <div class="mb-1">
            <label class="form-label fw-semibold">Name <span class="text-danger">*</span></label>
            <input type="text" name="name" id="name" class="form-control" placeholder="Enter <?= $pageNm ?> Name">
        </div>
    </div>

    <!-- Select Image -->
    <div class="col-md-12">
        <div class="mb-1">
            <label class="form-label fw-semibold">Select Image <span class="text-danger">*</span></label>
            <div class="input-group">
                <input type="text" class="form-control bg-light" id="imageFileNameDisplay" placeholder="No File Selected" readonly>
                <input type="file" name="image" id="newsImageInput" class="d-none" accept="image/png, image/jpeg, image/jpg, image/webp">
                <button class="btn btn-select-file" type="button" id="selectNewsFileBtn">
                    SELECT FILE
                </button>
            </div>
            <div id="imagePreviewContainer" class="image-preview-wrapper d-none mt-2">
                <img id="imagePreview" src="" alt="Preview" class="image-preview-thumb">
                <button type="button" class="btn btn-sm btn-danger btn-remove-preview" id="removeNewsImageBtn" title="Remove selected image">
                    <i data-lucide="x" class="fs-12"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Description with Rich Text Editor -->
    <div class="col-md-12">
        <div class="mb-1">
            <label class="form-label fw-semibold">Description</label>
            <div id="news-editor" style="min-height: 180px;" class="bg-white"></div>
            <input type="hidden" name="description" id="news_description" value="">
        </div>
    </div>
<?php };
include BASE_PATH . '/component/modal.php';
?>

<?php
$ajaxUrl = SITE_URL . 'admin/utility/news/ajax.php';
$tableHeaders = [
    'Sr No.',
    'Image',
    'Name',
    'Description',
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
    if (window.lucide) {
        lucide.createIcons();
    }

    // Initialize Quill Editor for News Description
    let quillToolbarOptions = [
        [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
        [{ 'font': [] }, { 'size': [] }],
        ['bold', 'italic', 'underline', 'strike'],
        [{ 'color': [] }, { 'background': [] }],
        [{ 'list': 'ordered' }, { 'list': 'bullet' }],
        [{ 'align': [] }],
        ['link', 'clean']
    ];

    let newsQuill = null;
    let editorEl = document.querySelector('#news-editor');
    if (typeof Quill !== 'undefined' && editorEl) {
        newsQuill = Quill.find(editorEl) || new Quill(editorEl, {
            theme: 'snow',
            modules: { toolbar: quillToolbarOptions },
            placeholder: 'Enter news description here...'
        });
    }

    function setQuillContent(html) {
        if (!newsQuill) return;
        if (!html || html.trim() === '') {
            newsQuill.setContents([]);
            newsQuill.root.innerHTML = '';
        } else {
            newsQuill.clipboard.dangerouslyPasteHTML(html);
        }
    }

    function syncQuillToInput() {
        if (newsQuill) {
            let html = newsQuill.root.innerHTML;
            if (html === '<p><br></p>' || html.trim() === '') {
                html = '';
            }
            $('#news_description').val(html);
        }
    }

    // Image file selection & preview handling
    $(document).on('click', '#selectNewsFileBtn', function(e) {
        e.preventDefault();
        $('#newsImageInput').click();
    });

    $('#newsImageInput').on('change', function() {
        let file = this.files[0];
        if (file) {
            let validExts = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
            let fileExt = file.name.split('.').pop().toLowerCase();
            let isAllowed = validExts.includes(file.type) || ['jpg', 'jpeg', 'png', 'webp'].includes(fileExt);

            if (!isAllowed) {
                showToast('Please select a valid image (JPEG, PNG, WEBP)', 'error');
                $(this).val('');
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                showToast('Image size cannot exceed 5MB', 'error');
                $(this).val('');
                return;
            }

            $('#imageFileNameDisplay').val(file.name);
            $('#remove_image').val('0');

            let reader = new FileReader();
            reader.onload = function(e) {
                $('#imagePreview').attr('src', e.target.result);
                $('#imagePreviewContainer').removeClass('d-none');
                if (window.lucide) lucide.createIcons();
            };
            reader.readAsDataURL(file);
            $('#newsImageInput').valid();
        } else {
            $('#imageFileNameDisplay').val('No File Selected');
            $('#imagePreviewContainer').addClass('d-none');
            $('#newsImageInput').valid();
        }
    });

    $(document).on('click', '#removeNewsImageBtn', function() {
        $('#newsImageInput').val('');
        $('#remove_image').val('1');
        $('#imageFileNameDisplay').val('No File Selected');
        $('#imagePreview').attr('src', '');
        $('#imagePreviewContainer').addClass('d-none');
        $('#newsImageInput').valid();
    });

    // Form Validation Rules
    let validationRules = {
        name: {
            required: true,
            minlength: 2,
            maxlength: 255,
            remote: {
                url: SITE_URL + 'admin/utility/news/store.php',
                type: 'POST',
                data: {
                    action: 'check_unique',
                    field: 'name',
                    id: function() {
                        return $('#id').val() || 0;
                    }
                }
            }
        },
        image: {
            required: function() {
                let displayVal = $('#imageFileNameDisplay').val().trim();
                let removeVal = $('#remove_image').val();
                let fileSelected = $('#newsImageInput')[0].files.length > 0;
                if (fileSelected) return false;
                if (displayVal !== '' && displayVal !== 'No File Selected' && removeVal !== '1') {
                    return false;
                }
                return true;
            }
        }
    };
    let validationMessages = {
        name: {
            required: "Please enter news name",
            minlength: "Name must be at least 2 characters",
            maxlength: "Name cannot exceed 255 characters",
            remote: "News with this name already exists"
        },
        image: {
            required: "Please select image"
        }
    };

    // Initialize Master Modal CRUD handler
    initMasterModalCrud({
        modalId: '#NewsModal',
        formId: '#newsForm',
        storeUrl: SITE_URL + 'admin/utility/news/store.php',
        pageNm: '<?= $pageNm ?>',
        editBtn: '.news_edit',
        rules: validationRules,
        messages: validationMessages,
        ignore: ':hidden:not(#newsImageInput)',
        beforeSubmit: function($form, form) {
            syncQuillToInput();
        },
        onReset: function() {
            setQuillContent('');
            $('#news_description').val('');
            $('#remove_image').val('0');
            $('#newsImageInput').val('');
            $('#imageFileNameDisplay').val('No File Selected');
            $('#imagePreview').attr('src', '');
            $('#imagePreviewContainer').addClass('d-none');
        },
        onEditPopulate: function(rec) {
            $('#remove_image').val('0');
            $('#name').val(rec.name || '');

            setQuillContent(rec.description || '');
            $('#news_description').val(rec.description || '');

            if (rec.image && rec.image_url) {
                $('#imageFileNameDisplay').val(rec.image);
                $('#imagePreview').attr('src', rec.image_url);
                $('#imagePreviewContainer').removeClass('d-none');
            } else {
                $('#imageFileNameDisplay').val('No File Selected');
                $('#imagePreview').attr('src', '');
                $('#imagePreviewContainer').addClass('d-none');
            }
            $('#newsImageInput').val('');
            if (window.lucide) lucide.createIcons();
        },
        onSuccess: function() {
            setQuillContent('');
            $('#news_description').val('');
            $('#newsImageInput').val('');
            $('#imageFileNameDisplay').val('No File Selected');
            $('#imagePreviewContainer').addClass('d-none');
        }
    });

    // Ensure Drag-and-Drop Sort is initialized on table
    function attachDragSort() {
        let $table = $('.data-table');
        if ($table.length && typeof window.initDataTableDragSort === 'function') {
            window.initDataTableDragSort($table, 'news');
        }
    }

    $(document).on('draw.dt', '.data-table', function() {
        attachDragSort();
    });
    attachDragSort();
});
</script>
</body>
</html>
