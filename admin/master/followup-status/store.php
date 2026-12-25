<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

$masterConfig = [
    'tbl'       => 'followup_status',
    'pageNm'    => 'Followup Status',
    'moduleKey' => 'followup-status',
    'fields'    => [
        'color' => 'string'
    ],
    'beforeSave' => function(&$dataValues, $id) {
        if (empty($dataValues['color'])) {
            $dataValues['color'] = '#0d6efd';
        }
        return true;
    }
];

require_once BASE_PATH . '/component/master-store.php';

