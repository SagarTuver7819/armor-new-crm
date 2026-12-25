<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

if (!hasPermission('future-followup', 'views')) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'You do not have permission to view future follow-ups.']);
    exit;
}

if (($_POST['action'] ?? '') === 'save_future_followup_response') {
    requirePermissionJson('future-followup', 'updates');
    header('Content-Type: application/json');

    $followupId = filter_var($_POST['followup_id'] ?? '', FILTER_VALIDATE_INT);
    $response = trim((string)($_POST['response'] ?? ''));
    $followupAction = (string)($_POST['followup_action'] ?? '');
    $reasonId = filter_var($_POST['followup_reason_id'] ?? '', FILTER_VALIDATE_INT);
    $statusId = filter_var($_POST['followup_status_id'] ?? '', FILTER_VALIDATE_INT);

    if (!$followupId || $followupId < 1 || $response === '' || !in_array($followupAction, ['end_followup', 'next_followup'], true)) {
        http_response_code(400);
        echo json_encode(['status' => false, 'message' => 'Please provide a valid response and follow-up action.']);
        exit;
    }

    $followup = db_row("SELECT id FROM followup
                        WHERE id = $followupId AND status = 1
                        LIMIT 1");
    if (!$followup) {
        http_response_code(404);
        echo json_encode(['status' => false, 'message' => 'This follow-up is no longer available.']);
        exit;
    }

    $endFollowupFieldsSql = '';
    if ($followupAction === 'end_followup') {
        if (!$reasonId || $reasonId < 1 || !$statusId || $statusId < 1) {
            http_response_code(400);
            echo json_encode(['status' => false, 'message' => 'Select follow-up reason and status to end this follow-up.']);
            exit;
        }

        $reason = db_row("SELECT id FROM followup_reason WHERE id = $reasonId AND status = 1 LIMIT 1");
        $status = db_row("SELECT id FROM followup_status WHERE id = $statusId AND status = 1 LIMIT 1");
        if (!$reason || !$status) {
            http_response_code(400);
            echo json_encode(['status' => false, 'message' => 'Selected follow-up reason or status is invalid.']);
            exit;
        }

        $endFollowupFieldsSql = ", followup_reason_id = $reasonId, followup_status_id = $statusId";
    }

    $responseSql = "'" . db_escape($response) . "'";
    $actionSql = "'" . db_escape($followupAction) . "'";
    $userId = (int)($_SESSION['user_id'] ?? 0);
    $saved = db_query("UPDATE followup
                       SET response = $responseSql,
                           response_date = NOW(),
                           followup_action = $actionSql,
                           updated_by = $userId,
                           updated_at = NOW()
                           $endFollowupFieldsSql
                       WHERE id = $followupId AND status = 1");

    if (!$saved) {
        http_response_code(500);
        echo json_encode(['status' => false, 'message' => 'Failed to save follow-up response.']);
        exit;
    }

    echo json_encode(['status' => true, 'message' => 'Response saved successfully.']);
    exit;
}

if (($_POST['action'] ?? '') === 'save_future_next_followup') {
    requirePermissionJson('future-followup', 'adds');
    header('Content-Type: application/json');

    $sourceFollowupId = filter_var($_POST['source_followup_id'] ?? '', FILTER_VALIDATE_INT);
    $description = trim((string)($_POST['description'] ?? ''));
    $throughId = filter_var($_POST['followup_through_id'] ?? '', FILTER_VALIDATE_INT);
    $statusId = filter_var($_POST['followup_status_id'] ?? '', FILTER_VALIDATE_INT);
    $rawDate = trim((string)($_POST['followup_date'] ?? ''));
    $followupDate = null;
    if ($rawDate !== '') {
        $formats = ['d-m-Y h:i A', 'd-m-Y H:i', 'd-m-Y h:i:s A', 'Y-m-d\TH:i', 'Y-m-d H:i:s', 'Y-m-d H:i'];
        foreach ($formats as $fmt) {
            $parsed = DateTime::createFromFormat($fmt, $rawDate);
            if ($parsed !== false) {
                $followupDate = $parsed;
                break;
            }
        }
        if (!$followupDate) {
            $ts = strtotime($rawDate);
            if ($ts !== false) {
                $followupDate = (new DateTime())->setTimestamp($ts);
            }
        }
    }

    if (
        !$sourceFollowupId || $sourceFollowupId < 1 || $description === '' ||
        !$throughId || $throughId < 1 || !$statusId || $statusId < 1 ||
        !$followupDate
    ) {
        http_response_code(400);
        echo json_encode(['status' => false, 'message' => 'Complete all required follow-up fields with valid values.']);
        exit;
    }

    $source = db_row("SELECT quotation_id, customer_id, sales_person_id, followup_type, entry_type
                      FROM followup
                      WHERE id = $sourceFollowupId AND status = 1
                        AND followup_action = 'next_followup'
                        AND response IS NOT NULL AND TRIM(response) <> ''
                      LIMIT 1");
    if (!$source) {
        http_response_code(409);
        echo json_encode(['status' => false, 'message' => 'The source follow-up is unavailable or is not marked for next follow-up.']);
        exit;
    }

    $descriptionSql = "'" . db_escape($description) . "'";
    $followupDateSql = "'" . db_escape($followupDate->format('Y-m-d H:i:s')) . "'";
    $followupTypeSql = "'" . db_escape((string)$source['followup_type']) . "'";
    $entryTypeSql = "'" . db_escape((string)$source['entry_type']) . "'";
    $quotationId = (int)$source['quotation_id'];
    $customerId = (int)$source['customer_id'];
    $salesPersonId = (int)$source['sales_person_id'];
    $userId = (int)($_SESSION['user_id'] ?? 0);

    $saved = db_query("INSERT INTO followup (
                           quotation_id, customer_id, sales_person_id, description,
                           followup_through_id, followup_date, followup_status_id,
                           followup_type, entry_type, status, created_by, updated_by
                       ) VALUES (
                           $quotationId, $customerId, $salesPersonId, $descriptionSql,
                           $throughId, $followupDateSql, $statusId,
                           $followupTypeSql, $entryTypeSql, 1, $userId, $userId
                       )");

    if (!$saved) {
        http_response_code(500);
        echo json_encode(['status' => false, 'message' => 'Failed to save next follow-up.']);
        exit;
    }

    echo json_encode(['status' => true, 'message' => 'Next follow-up saved successfully.']);
    exit;
}

function futureFollowupDateFilter(string $field, string $input, array &$conditions): void
{
    if ($input === '') {
        return;
    }

    $date = DateTime::createFromFormat('!Y-m-d', $input);
    if (!$date || $date->format('Y-m-d') !== $input) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Invalid date filter.']);
        exit;
    }

    $conditions[] = "DATE($field) = '" . db_escape($input) . "'";
}

$baseConditions = [
    'f.status = 1',
    'f.followup_date >= DATE_ADD(CURDATE(), INTERVAL 1 DAY)',
    '(f.response IS NULL OR TRIM(f.response) = \'\')'
];
$salesPersonValue = trim((string)($_POST['sales_person_id'] ?? ''));
$followupStatusValue = trim((string)($_POST['followup_status_id'] ?? ''));
$salesPersonId = $salesPersonValue === '' ? 0 : filter_var($salesPersonValue, FILTER_VALIDATE_INT);
$followupStatusId = $followupStatusValue === '' ? 0 : filter_var($followupStatusValue, FILTER_VALIDATE_INT);

if ($salesPersonId === false || $followupStatusId === false || $salesPersonId < 0 || $followupStatusId < 0) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid follow-up filter.']);
    exit;
}

if ($salesPersonId !== null && $salesPersonId > 0) {
    $baseConditions[] = 'f.sales_person_id = ' . (int)$salesPersonId;
}
if ($followupStatusId !== null && $followupStatusId > 0) {
    $baseConditions[] = 'f.followup_status_id = ' . (int)$followupStatusId;
}

futureFollowupDateFilter('f.created_at', trim((string)($_POST['created_date'] ?? '')), $baseConditions);
futureFollowupDateFilter('f.followup_date', trim((string)($_POST['followup_date'] ?? '')), $baseConditions);
futureFollowupDateFilter('f.response_date', trim((string)($_POST['response_date'] ?? '')), $baseConditions);

$columns = [
    0 => null,
    1 => 'q.quotation_no',
    2 => 'c.firm_name',
    3 => 'c.person_name',
    4 => 'c.client_code',
    5 => 'c.mobile_no',
    6 => 'u.name',
    7 => 'f.created_at',
    8 => 'f.followup_date',
    9 => 'f.description',
    10 => 'ft.name',
    11 => 'f.followup_type',
    12 => 'f.entry_type',
    13 => 'f.response_date',
    14 => 'f.response'
];

handle_datatable([
    'table' => 'followup f',
    'select' => "f.*, c.firm_name, c.person_name, c.client_code, c.mobile_no,
                 u.name AS sales_person_name, ft.name AS through_name, q.quotation_no,
                 fr.name AS followup_reason_name",
    'joins' => 'LEFT JOIN customer c ON c.id = f.customer_id
                LEFT JOIN users u ON u.id = f.sales_person_id
                LEFT JOIN followup_through ft ON ft.id = f.followup_through_id
                LEFT JOIN followup_reason fr ON fr.id = f.followup_reason_id
                LEFT JOIN quotation q ON q.id = f.quotation_id',
    'base_conditions' => $baseConditions,
    'search_columns' => [
        'q.quotation_no',
        'c.firm_name',
        'c.person_name',
        'c.client_code',
        'c.mobile_no',
        'u.name',
        'f.description',
        'ft.name',
        'f.followup_type',
        'f.entry_type',
        'f.response'
    ],
    'order_columns' => $columns,
    'default_order_column' => 'f.followup_date',
    'default_order_dir' => 'DESC',
    'row_callback' => function ($row, $srNo) {
        $escape = static function ($value) {
            $value = $value === null || $value === '' ? '-' : $value;
            return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
        };
        $quotationNo = $row['quotation_no'] ?: '-';
        $typeLabel = ucwords(str_replace(['_', '-'], ' ', (string)($row['followup_type'] ?? '-')));
        $entryType = strtolower((string)($row['entry_type'] ?? ''));
        $entryLabel = $entryType === 'adminpanel'
            ? 'Admin Panel'
            : ucwords(str_replace(['_', '-'], ' ', $entryType ?: '-'));
        $response = trim((string)($row['response'] ?? ''));
        if ($response !== '') {
            $actionBadge = '';
            if (($row['followup_action'] ?? '') === 'next_followup') {
                $actionBadge = '<span class="badge bg-info-subtle text-info border border-info-subtle">Next Followup</span>';
            } elseif (($row['followup_action'] ?? '') === 'end_followup') {
                $reason = trim((string)($row['followup_reason_name'] ?? ''));
                $actionBadge = '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">End Followup</span>' .
                    '<button type="button" class="btn btn-sm btn-icon btn-light text-primary btn-today-followup-reason" data-reason="' .
                    htmlspecialchars($reason, ENT_QUOTES, 'UTF-8') . '" title="View Followup Reason" aria-label="View Followup Reason"><i data-lucide="info" class="fs-14"></i></button>';
            }
            $responseCell = '<div><div class="fw-medium text-dark">' . $escape($response) . '</div>' .
                ($actionBadge !== '' ? '<div class="mt-1 d-flex flex-wrap align-items-center gap-1">' . $actionBadge . '</div>' : '') .
                '</div>';
        } else {
            $responseCell = '<button type="button" class="btn btn-sm btn-outline-secondary btn-today-followup-response" data-followup-id="' . (int)$row['id'] . '" data-document-number="' . $escape($quotationNo) . '">Response</button>';
        }

        return [
            $srNo,
            $escape($quotationNo),
            $escape($row['firm_name'] ?? '-'),
            $escape($row['person_name'] ?? '-'),
            $escape($row['client_code'] ?? '-'),
            $escape($row['mobile_no'] ?? '-'),
            $escape($row['sales_person_name'] ?? '-'),
            !empty($row['created_at']) ? date('d-m-Y h:i A', strtotime($row['created_at'])) : '-',
            !empty($row['followup_date']) ? date('d-m-Y h:i A', strtotime($row['followup_date'])) : '-',
            $escape($row['description'] ?? '-'),
            $escape($row['through_name'] ?? '-'),
            $escape($typeLabel),
            $escape($entryLabel),
            !empty($row['response_date']) ? date('d-m-Y', strtotime($row['response_date'])) : '-',
            $responseCell
        ];
    }
]);
