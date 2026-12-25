<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

$tbl = 'quotation';
$canEdit   = hasPermission('quotation', 'updates');
$canDelete = hasPermission('quotation', 'deletes');

$searchColumns = ['q.quotation_no', 'c.firm_name', 'c.person_name', 'c.client_code', 'u.name', 'q.quotation_date', 'uc.name', 'q.lost_reason'];
$columns = [
    0 => null,
    1 => null,
    2 => 'q.quotation_no',
    3 => null,
    4 => 'q.quotation_date',
    5 => 'q.status',
    6 => 'uc.name',
    7 => 'c.firm_name',
    8 => 'c.person_name',
    9 => 'c.client_code',
    10 => 'u.name',
    11 => 'q.grand_total',
    12 => 'q.lost_reason',
    13 => null,
    14 => null
];

$joins = "LEFT JOIN customer c ON c.id = q.customer_id
          LEFT JOIN users u ON u.id = q.sales_executive_id
          LEFT JOIN users uc ON uc.id = q.created_by
          LEFT JOIN (SELECT quotation_id, COUNT(*) AS order_count FROM orders WHERE quotation_id > 0 GROUP BY quotation_id) o ON o.quotation_id = q.id";

$select = "q.*, c.firm_name, c.person_name, c.client_code, u.name AS sales_executive_name, uc.name AS approved_by_name, COALESCE(o.order_count, 0) AS has_order";

handle_datatable([
    'table'                => "$tbl q",
    'joins'                => $joins,
    'select'               => $select,
    'search_columns'       => $searchColumns,
    'order_columns'        => $columns,
    'default_order_column' => 'q.id',
    'default_order_dir'    => 'DESC',
    'row_callback'         => function ($row, $srNo) use ($tbl, $canEdit, $canDelete) {
        $encId = encrypt_id($row['id']);
        $custName = !empty($row['firm_name']) ? $row['firm_name'] : ($row['person_name'] ?? '-');
        $qDate = !empty($row['quotation_date']) ? date('d-m-Y', strtotime($row['quotation_date'])) : '-';
        $statusVal = (int)($row['status'] ?? 1);
        $hasOrder = ($statusVal === 2) || (!empty($row['has_order']) && (int)$row['has_order'] > 0);
        $isLost = ($statusVal === 3);

        if ($hasOrder) {
            $statusBadge = '<span class="badge bg-success-subtle text-success border border-success-subtle fw-semibold px-2 py-1">Order Generated</span>';
        } elseif ($isLost) {
            $lostReasonEsc = htmlspecialchars($row['lost_reason'] ?? '', ENT_QUOTES, 'UTF-8');
            $statusBadge = '<span class="badge bg-danger-subtle text-danger border border-danger-subtle fw-semibold px-2 py-1" title="' . $lostReasonEsc . '">Lost</span>';
        } else {
            $statusBadge = '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle fw-semibold px-2 py-1">Approved</span>';
        }

        $extraItems = '';
        if (!$hasOrder && !$isLost) {
            $extraItems .= '<li>
                <a class="dropdown-item text-success fw-semibold" href="' . SITE_URL . 'all-orders/add?quotation_id=' . $encId . '">
                   <i data-lucide="shopping-cart" class="fs-14"></i> Generate Order
                </a>
            </li>';
            $extraItems .= '<li>
                <a class="dropdown-item text-danger fw-semibold btn-quotation-lost" href="javascript:void(0);" data-quotation-id="' . $encId . '" data-quotation-no="' . htmlspecialchars($row['quotation_no'] ?? '-', ENT_QUOTES, 'UTF-8') . '">
                   <i data-lucide="x-circle" class="fs-14"></i> Lost
                </a>
            </li>';
        }
        $extraItems .= !hasPermission('quotation', 'print') ? '' : '<li>
            <a class="dropdown-item text-secondary" href="' . SITE_URL . 'quotation/print/' . $encId . '" target="_blank">
               <i data-lucide="printer" class="fs-14"></i> Print / PDF
            </a>
        </li>';

        $rowClasses = [];
        if ($hasOrder) {
            $rowClasses[] = 'table-order-generated';
        } elseif ($isLost) {
            $rowClasses[] = 'table-quotation-lost';
        } else {
            $rowClasses[] = 'table-quotation-approved';
        }

        $lostReasonHtml = '-';
        if (!empty($row['lost_reason'])) {
            $lostReasonHtml = htmlspecialchars($row['lost_reason'], ENT_QUOTES, 'UTF-8');
        }

        $attachmentHtml = '-';
        if (!empty($row['attachment'])) {
            $filePath = BASE_PATH . '/uploads/quotation/' . $row['attachment'];
            $fileUrl = SITE_URL . 'uploads/quotation/' . $row['attachment'];
            $ext = strtolower(pathinfo($row['attachment'], PATHINFO_EXTENSION));
            $isPdf = ($ext === 'pdf');

            $attachmentHtml = '<div class="d-inline-flex align-items-center gap-2">
                <a href="' . $fileUrl . '" download="' . htmlspecialchars($row['attachment'], ENT_QUOTES, 'UTF-8') . '" class="text-danger" title="Download">
                    <i data-lucide="download" class="fs-16"></i>
                </a>
                <a href="javascript:void(0);" class="text-dark btn-view-quot-attachment" data-url="' . $fileUrl . '" data-name="' . htmlspecialchars($row['attachment'], ENT_QUOTES, 'UTF-8') . '" data-ispdf="' . ($isPdf ? '1' : '0') . '" title="View Attachment">
                    <i data-lucide="eye" class="fs-16"></i>
                </a>
            </div>';
        }

        $rowArr = [
            $srNo,
            '<button type="button" class="btn btn-sm btn-icon btn-light text-primary btn-quotation-followup" data-quotation-id="' . $encId . '" data-quotation-no="' . htmlspecialchars($row['quotation_no'] ?? '-', ENT_QUOTES, 'UTF-8') . '" title="Follow-up History & Add" aria-label="Follow-up History & Add"><i data-lucide="eye" class="fs-15"></i></button>',
            htmlspecialchars($row['quotation_no'] ?? '-'),
            '<span class="badge bg-secondary-subtle text-secondary fw-semibold">#INQ/0</span>',
            $qDate,
            $statusBadge,
            htmlspecialchars($row['approved_by_name'] ?? '-'),
            htmlspecialchars($row['firm_name'] ?? '-'),
            htmlspecialchars($row['person_name'] ?? '-'),
            htmlspecialchars($row['client_code'] ?? '-'),
            htmlspecialchars($row['sales_executive_name'] ?? '-'),
            '₹' . number_format((float)($row['grand_total'] ?? 0), 2),
            $lostReasonHtml,
            $attachmentHtml,
            dt_action_dropdown($encId, $tbl, [
                'can_edit'     => !$hasOrder && !$isLost && $canEdit,
                'can_delete'   => !$hasOrder && !$isLost && $canDelete,
                'is_encrypted' => true,
                'edit_url'     => SITE_URL . 'quotation/edit/' . $encId,
                'extra_items'  => $extraItems
            ])
        ];

        if (!empty($rowClasses)) {
            $rowArr['DT_RowClass'] = implode(' ', $rowClasses);
            $rowArr['DT_RowAttr'] = ['data-has-order' => '1'];
        }

        return $rowArr;
    }
]);
