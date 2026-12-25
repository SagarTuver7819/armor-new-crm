<?php
require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

$masterConfig = [
    'tbl'       => 'followup_through',
    'pageNm'    => 'Followup Through',
    'moduleKey' => 'followup-through'
];

require_once BASE_PATH . '/component/master-store.php';

