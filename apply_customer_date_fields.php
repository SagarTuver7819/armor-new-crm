<?php
/**
 * One-time live DB update for the new optional Customer date fields.
 * Open this URL only while logged in as Admin, then delete this file.
 *
 * Adds these customer columns when they are missing:
 * - company_establish_date
 * - owner_dob
 * - marriage_anniversary_date
 */
require_once __DIR__ . '/conn/db.php';
require_once __DIR__ . '/conn/dbqry.php';
require_once __DIR__ . '/conn/helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (getCurrentUser() === null) {
    header('Location: ' . SITE_URL . 'login');
    exit;
}

if (!isAdmin()) {
    http_response_code(403);
    die('Access denied. Login as Admin and open this URL again.');
}

function customer_column_exists(string $column): bool
{
    $columnEsc = db_escape($column);
    $row = db_row("SELECT COUNT(*) AS cnt
                   FROM information_schema.COLUMNS
                   WHERE TABLE_SCHEMA = DATABASE()
                     AND TABLE_NAME = 'customer'
                     AND COLUMN_NAME = '$columnEsc'");
    return (int)($row['cnt'] ?? 0) > 0;
}

$columns = [
    [
        'name'  => 'company_establish_date',
        'after' => 'firm_name',
        'label' => 'Company establish date',
    ],
    [
        'name'  => 'owner_dob',
        'after' => 'person_name',
        'label' => "Owner's DOB",
    ],
    [
        'name'  => 'marriage_anniversary_date',
        'after' => 'owner_dob',
        'label' => 'Date of Marriage Anniversary',
    ],
];

$results = [];
$failed = false;

foreach ($columns as $column) {
    $name = $column['name'];
    if (customer_column_exists($name)) {
        $results[] = [
            'ok'      => true,
            'message' => $column['label'] . ' column already exists.',
        ];
        continue;
    }

    $afterSql = '';
    if (customer_column_exists($column['after'])) {
        $afterSql = ' AFTER `' . $column['after'] . '`';
    }

    $sql = "ALTER TABLE `customer`
            ADD COLUMN `$name` DATE NULL DEFAULT NULL$afterSql";
    if (!mysqli_query($conn, $sql)) {
        $failed = true;
        $results[] = [
            'ok'      => false,
            'message' => $column['label'] . ' could not be added: ' . mysqli_error($conn),
        ];
        continue;
    }

    $results[] = [
        'ok'      => true,
        'message' => $column['label'] . ' column added.',
    ];
}

$allPresent = customer_column_exists('company_establish_date')
    && customer_column_exists('owner_dob')
    && customer_column_exists('marriage_anniversary_date');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Customer date fields update</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f6f7f9; margin: 0; padding: 32px; color: #222; }
        .box { max-width: 720px; margin: 0 auto; background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 24px; }
        h1 { font-size: 22px; margin: 0 0 8px; }
        p { margin: 0 0 16px; color: #555; }
        li { margin: 8px 0; }
        .ok { color: #157347; }
        .bad { color: #b42318; }
        .note { margin-top: 18px; padding: 12px; background: #fff7e6; border: 1px solid #f0d7a3; border-radius: 8px; }
    </style>
</head>
<body>
    <div class="box">
        <h1>Customer date fields update</h1>
        <p>This page adds the optional Customer date columns on the current database.</p>
        <ul>
            <?php foreach ($results as $result): ?>
                <li class="<?= $result['ok'] ? 'ok' : 'bad' ?>"><?= htmlspecialchars($result['message']) ?></li>
            <?php endforeach; ?>
        </ul>
        <?php if ($allPresent && !$failed): ?>
            <div class="note">All 3 columns are ready. Delete <strong>apply_customer_date_fields.php</strong> from the server after this check.</div>
        <?php else: ?>
            <div class="note">The update did not finish. Keep this file and run the URL again after fixing the error above.</div>
        <?php endif; ?>
    </div>
</body>
</html>
