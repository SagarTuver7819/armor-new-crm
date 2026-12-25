<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

$masterConfig = [
    'tbl'          => 'news',
    'pageNm'       => 'News',
    'moduleKey'    => 'news',
    'nameField'    => 'name',
    'nameLabel'    => 'Name',
    'uniqueFields' => ['name'],
    'fields'       => [
        'description' => 'string'
    ],
    'hasImage'     => true,
    'imageField'   => 'image',
    'uploadFolder' => 'news',
    'beforeSave'   => function (&$dataValues, $id) use (&$response) {
        // Enforce required image
        $hasNewUpload = isset($_FILES['image']) && !empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK;
        $isRemoved = isset($_POST['remove_image']) && (int)$_POST['remove_image'] === 1;

        if ($id <= 0) {
            // New record: must have an uploaded image
            if (!$hasNewUpload) {
                $response['message'] = 'Please select image.';
                return false;
            }
            // For new records, assign next order_by
            $maxOrder = db_row("SELECT MAX(order_by) AS max_o FROM news");
            $dataValues['order_by'] = ((int)($maxOrder['max_o'] ?? 0)) + 1;
        } else {
            // Edit record: cannot remove without uploading a new image
            if ($isRemoved && !$hasNewUpload) {
                $response['message'] = 'Please select image.';
                return false;
            }
            // If existing record has no image and no new image uploaded
            $existing = db_row("SELECT image FROM news WHERE id = $id LIMIT 1");
            if (empty($existing['image']) && !$hasNewUpload) {
                $response['message'] = 'Please select image.';
                return false;
            }
        }
    }
];

require_once BASE_PATH . '/component/master-store.php';
