<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

$masterConfig = [
    'tbl'       => 'leave_type',
    'pageNm'    => 'Leave Type',
    'moduleKey' => 'leave-type',
    'beforeSave'=> function(&$dataValues, $id) {
        if ($id <= 0) {
            $maxOrder = db_row("SELECT MAX(order_by) AS max_o FROM leave_type");
            $dataValues['order_by'] = ((int)($maxOrder['max_o'] ?? 0)) + 1;
        }
    }
];

require_once BASE_PATH . '/component/master-store.php';