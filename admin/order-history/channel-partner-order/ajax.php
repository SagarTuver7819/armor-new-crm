<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';
require_once __DIR__ . '/../../../component/datatable_ajax.php';

$tbl = 'orders';
$canEdit   = hasPermission('channel-partner-order', 'updates');
$canDelete = hasPermission('channel-partner-order', 'deletes');

// Master Dispatch Order Statuses
$dispatchStatuses = db_rows("SELECT id, name FROM dispatch_order_status WHERE status = 1 ORDER BY id ASC");

$searchColumns = ['o.order_no', 'uc.name', 'q.quotation_no', 'o.order_date', 'dos.name', 'c.firm_name', 'c.person_name', 'c.client_code', 'u.name', 'ct.name', 'o.lr_number'];
$columns = [
    0 => null,
    1 => 'o.order_no',
    2 => 'uc.name',
    3 => 'q.quotation_no',
    4 => 'o.order_date',
    5 => 'o.status',
    6 => 'dos.name',
    7 => 'c.firm_name',
    8 => 'c.person_name',
    9 => 'c.client_code',
    10 => 'u.name',
    11 => 'ct.name',
    12 => 'o.grand_total',
    13 => 'o.lr_number',
    14 => null,
    15 => null
];

$joins = "LEFT JOIN customer c ON c.id = o.customer_id
          LEFT JOIN customer_type ct ON ct.id = o.customer_type_id
          LEFT JOIN users u ON u.id = o.sales_executive_id
          LEFT JOIN users uc ON uc.id = o.created_by
          LEFT JOIN quotation q ON q.id = o.quotation_id
          LEFT JOIN dispatch_order_status dos ON dos.id = o.dispatch_order_status_id
          LEFT JOIN (
              SELECT op.order_id, 
                     COALESCE(SUM(op.payment_amount), 0) AS total_paid,
                     SUBSTRING_INDEX(GROUP_CONCAT(pt.name ORDER BY op.id DESC), ',', 1) AS last_payment_type,
                     MAX(op.created_at) AS last_payment_date
              FROM order_payments op
              LEFT JOIN payment_type pt ON pt.id = op.payment_type_id
              GROUP BY op.order_id
          ) p ON p.order_id = o.id";

$select = "o.*, c.firm_name, c.person_name, c.client_code, ct.name AS customer_type_name, u.name AS sales_executive_name, uc.name AS approved_by_name, q.quotation_no,
           dos.name AS dispatch_status_name,
           COALESCE(p.total_paid, 0) AS total_paid,
           p.last_payment_type,
           p.last_payment_date";

handle_datatable([
    'table'                => "$tbl o",
    'joins'                => $joins,
    'select'               => $select,
    'base_conditions'      => ['(o.is_channel_partner = 1 OR c.is_channel_partner = 1)'],
    'search_columns'       => $searchColumns,
    'order_columns'        => $columns,
    'default_order_column' => 'o.id',
    'default_order_dir'    => 'DESC',
    'row_callback'         => function ($row, $srNo) use ($tbl, $canEdit, $canDelete, $dispatchStatuses) {
        $encId = encrypt_id($row['id']);
        $custName = !empty($row['firm_name']) ? $row['firm_name'] : ($row['person_name'] ?? '-');
        $oDate = !empty($row['order_date']) ? date('d-m-Y', strtotime($row['order_date'])) : '-';

        $grandTotal = round((float)($row['grand_total'] ?? 0));
        $totalPaid = round((float)($row['total_paid'] ?? 0));
        $isFullyPaid = ($grandTotal > 0 && $totalPaid >= $grandTotal);

        if ($isFullyPaid) {
            $formattedPaid = number_format($totalPaid, 2);
            $payType = !empty($row['last_payment_type']) ? $row['last_payment_type'] : 'Cash';
            $payDate = !empty($row['last_payment_date']) ? date('d-m-Y', strtotime($row['last_payment_date'])) : date('d-m-Y');
            $paymentActionHtml = '<li>
                <span class="dropdown-item text-muted disabled d-flex align-items-center gap-1" style="pointer-events: none; opacity: 0.85; cursor: default;">
                   <i data-lucide="check-circle-2" class="fs-14 text-secondary" style="width: 14px; height: 14px;"></i>
                   <span>Payment Received (' . $formattedPaid . ' | By ' . htmlspecialchars($payType) . ' | ' . $payDate . ')</span>
                </span>
            </li>';
        } else {
            $paymentActionHtml = '<li>
                <a class="dropdown-item text-success btn-payment-received" href="javascript:void(0);" 
                   data-id="' . $encId . '" 
                   data-orderno="' . htmlspecialchars($row['order_no'] ?? '') . '"
                   data-customerid="' . (int)($row['customer_id'] ?? 0) . '"
                   data-customer="' . htmlspecialchars($custName) . '"
                   data-amount="' . $grandTotal . '">
                   <i data-lucide="banknote" class="fs-14"></i> Payment Received
                </a>
            </li>';
        }

        // Dispatch Order Dropdown (Theme Bootstrap dropdown styled like badges/buttons)
        $currentDispatchId = (int)($row['dispatch_order_status_id'] ?? 0);
        $currentDispatchName = 'Select Status';
        $btnClass = 'btn-outline-secondary';

        if (!empty($dispatchStatuses)) {
            foreach ($dispatchStatuses as $st) {
                if ((int)$st['id'] === $currentDispatchId) {
                    $currentDispatchName = $st['name'];
                    $btnClass = 'btn-primary';
                    break;
                }
            }
        }

        $dispatchDropdown = '<div class="dropdown d-inline-block">
            <button class="btn btn-sm ' . $btnClass . ' dropdown-toggle dispatch-status-btn d-flex align-items-center gap-1" 
                    type="button" 
                    data-bs-toggle="dropdown" 
                    aria-expanded="false" 
                    data-id="' . $encId . '" 
                    style="font-size: 12px; padding: 3px 8px;">
                <span class="dispatch-btn-text">' . htmlspecialchars($currentDispatchName) . '</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="font-size: 12px; min-width: 150px;">
                <li>
                    <a class="dropdown-item select-dispatch-opt ' . ($currentDispatchId === 0 ? 'active fw-bold text-muted' : 'text-muted') . '" 
                       href="javascript:void(0);" 
                       data-id="' . $encId . '" 
                       data-status-id="" 
                       data-status-name="Select Status">
                        Select Status
                    </a>
                </li>';

        if (!empty($dispatchStatuses)) {
            foreach ($dispatchStatuses as $st) {
                $isActive = ((int)$st['id'] === $currentDispatchId);
                $activeClass = $isActive ? 'active fw-bold' : '';
                $checkIcon = $isActive ? '<i data-lucide="check" class="fs-12 ms-auto"></i>' : '';
                $dispatchDropdown .= '<li>
                    <a class="dropdown-item select-dispatch-opt d-flex align-items-center justify-content-between ' . $activeClass . '" 
                       href="javascript:void(0);" 
                       data-id="' . $encId . '" 
                       data-status-id="' . (int)$st['id'] . '" 
                       data-status-name="' . htmlspecialchars($st['name']) . '">
                        <span>' . htmlspecialchars($st['name']) . '</span>
                        ' . $checkIcon . '
                    </a>
                </li>';
            }
        }
        $dispatchDropdown .= '</ul></div>';

        // Quotation link
        $quotationHtml = '-';
        if (!empty($row['quotation_id'])) {
            $encQuotId = encrypt_id($row['quotation_id']);
            $quotNo = !empty($row['quotation_no']) ? htmlspecialchars($row['quotation_no']) : 'View PDF';
            $quotationHtml = '<a href="' . SITE_URL . 'quotation/print/' . $encQuotId . '" target="_blank" class="fw-bold text-primary text-decoration-none d-inline-flex align-items-center gap-1" title="Print Quotation PDF">
                <span>' . $quotNo . '</span>
            </a>';
        } elseif (!empty($row['quotation_no'])) {
            $quotationHtml = htmlspecialchars($row['quotation_no']);
        }

        $orderNoHtml = htmlspecialchars($row['order_no'] ?? '-');
        if (!empty($row['is_channel_partner'])) {
            $orderNoHtml .= '<br><span class="badge bg-info-subtle text-info fw-semibold font-10">CHANNEL PARTNER</span>';
        }

        $lrNumberHtml = !empty($row['lr_number']) ? htmlspecialchars($row['lr_number']) : '-';

        $lrAttachmentHtml = '-';
        if (!empty($row['lr_attachment'])) {
            $lrUrl = SITE_URL . 'uploads/order_attachments/' . $row['lr_attachment'];
            $lrAttachmentHtml = '<div class="d-inline-flex align-items-center gap-2">
                <a href="' . $lrUrl . '" download class="text-danger" title="Download LR">
                    <i data-lucide="download" class="fs-15"></i>
                </a>
                <a href="javascript:void(0);" class="text-dark btn-view-att" data-url="' . $lrUrl . '" data-name="LR Attachment" data-ispdf="1" title="View LR">
                    <i data-lucide="eye" class="fs-15"></i>
                </a>
            </div>';
        }

        return [
            $srNo,
            $orderNoHtml,
            htmlspecialchars($row['approved_by_name'] ?? '-'),
            $quotationHtml,
            $oDate,
            dt_status_switch($encId, $row['status'], $tbl, true),
            $dispatchDropdown,
            '<strong>' . htmlspecialchars($row['firm_name'] ?? '-') . '</strong>',
            htmlspecialchars($row['person_name'] ?? '-'),
            htmlspecialchars($row['client_code'] ?: '-'),
            htmlspecialchars($row['sales_executive_name'] ?? '-'),
            htmlspecialchars($row['customer_type_name'] ?? '-'),
            '₹' . number_format((float)($row['grand_total'] ?? 0), 2),
            $lrNumberHtml,
            $lrAttachmentHtml,
            dt_action_dropdown($encId, $tbl, [
                'can_edit'     => ($isFullyPaid ? false : $canEdit),
                'can_delete'   => ($isFullyPaid ? false : $canDelete),
                'is_encrypted' => true,
                'edit_url'     => SITE_URL . 'channel-partner-order/edit/' . $encId,
                'extra_items'  => (!hasPermission('channel-partner-order', 'print') ? '' : '<li>
                    <a class="dropdown-item text-secondary" href="' . SITE_URL . 'channel-partner-order/print/' . $encId . '" target="_blank">
                        <i data-lucide="printer" class="fs-14"></i> Print / PDF
                    </a>
                </li>') . '
                <li>
                    <a class="dropdown-item text-primary" href="' . SITE_URL . 'channel-partner-order/repeat/' . $encId . '">
                       <i data-lucide="copy" class="fs-14"></i> Repeat Order
                    </a>
                </li>
                <li>
                    <a class="dropdown-item text-info btn-order-attachments" href="javascript:void(0);" data-id="' . $encId . '" data-orderno="' . htmlspecialchars($row['order_no'] ?? '') . '">
                       <i data-lucide="paperclip" class="fs-14"></i> PDF Attachment
                    </a>
                </li>' . $paymentActionHtml
            ])
        ];
    }
]);
