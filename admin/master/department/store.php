<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

$masterConfig = [
    'tbl'          => 'department',
    'pageNm'       => 'Department',
    'moduleKey'    => 'department',
    'fields'       => [
        'code' => 'string'
    ],
    'uniqueFields' => ['name'],
    'hasCompany'   => false,
    'beforeSave'   => function(&$dataValues, $id) {
        if (!empty($dataValues['code'])) {
            $codeEsc = $dataValues['code'];
            $idWhere = ($id > 0) ? " AND id != $id" : "";
            $chk = db_row("SELECT id FROM department WHERE code = '$codeEsc' $idWhere LIMIT 1");
            if (!empty($chk)) {
                echo json_encode(['status' => false, 'message' => 'Department code already exists.']);
                return false;
            }
        }
        return true;
    }
];

require_once BASE_PATH . '/component/master-store.php';
