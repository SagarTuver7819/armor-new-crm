<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../conn/db.php';
require_once __DIR__ . '/../../../conn/dbqry.php';
require_once __DIR__ . '/../../../conn/helper.php';

header('Content-Type: application/json');

$action = $_REQUEST['action'] ?? '';

if ($action === 'get_customer_orders') {
    $customerId = isset($_REQUEST['customer_id']) ? (int)$_REQUEST['customer_id'] : 0;

    $where = "1=1";
    $customerDisplayName = 'All Customers (Pending Payments)';
    $clientCode = '';

    if ($customerId > 0) {
        $customer = db_row("SELECT id, firm_name, person_name, client_code FROM customer WHERE id = $customerId LIMIT 1");
        if (!$customer) {
            echo json_encode(['status' => false, 'message' => 'Customer not found.', 'data' => []]);
            exit;
        }
        $customerDisplayName = !empty($customer['firm_name']) ? $customer['firm_name'] : $customer['person_name'];
        $clientCode = $customer['client_code'] ?? '';
        $where = "o.customer_id = $customerId";
    }

    // Fetch orders with payment totals and customer firm name
    $sql = "SELECT o.id, o.order_no, o.order_date, o.grand_total, o.customer_id,
                   c.firm_name, c.person_name, c.client_code AS cust_code,
                   COALESCE(p.total_paid, 0) AS total_paid,
                   p.last_payment_date,
                   p.last_payment_type
            FROM orders o
            LEFT JOIN customer c ON c.id = o.customer_id
            LEFT JOIN (
                SELECT op.order_id,
                       COALESCE(SUM(op.payment_amount), 0) AS total_paid,
                       MAX(op.created_at) AS last_payment_date,
                       SUBSTRING_INDEX(GROUP_CONCAT(pt.name ORDER BY op.id DESC), ',', 1) AS last_payment_type
                FROM order_payments op
                LEFT JOIN payment_type pt ON pt.id = op.payment_type_id
                GROUP BY op.order_id
            ) p ON p.order_id = o.id
            WHERE $where
            ORDER BY o.order_date DESC, o.id DESC";

    $orders = db_rows($sql);

    $totalOrderAmountAll = 0;
    $totalReceivedAll = 0;
    $totalPendingAll = 0;

    $formattedList = [];
    foreach ($orders as $ord) {
        $orderAmt = round((float)($ord['grand_total'] ?? 0));
        $receivedAmt = round((float)($ord['total_paid'] ?? 0));
        $pendingAmt = max(0, $orderAmt - $receivedAmt);

        // When viewing default (all customers), only include orders that have pending payment
        if ($customerId <= 0 && $pendingAmt <= 0) {
            continue;
        }

        $totalOrderAmountAll += $orderAmt;
        $totalReceivedAll += $receivedAmt;
        $totalPendingAll += $pendingAmt;

        $isPaid = ($orderAmt > 0 && $receivedAmt >= $orderAmt);
        $isPartial = ($receivedAmt > 0 && $receivedAmt < $orderAmt);

        $oDate = !empty($ord['order_date']) ? date('d-m-Y', strtotime($ord['order_date'])) : '-';
        $custName = !empty($ord['firm_name']) ? $ord['firm_name'] : ($ord['person_name'] ?? '-');

        $formattedList[] = [
            'id' => (int)$ord['id'],
            'enc_id' => encrypt_id($ord['id']),
            'customer_id' => (int)($ord['customer_id'] ?? 0),
            'customer_name' => $custName,
            'client_code' => $ord['cust_code'] ?? '',
            'order_no' => $ord['order_no'] ?? '-',
            'date' => $oDate,
            'order_amount' => $orderAmt,
            'order_amount_formatted' => number_format($orderAmt, 2),
            'received_amount' => $receivedAmt,
            'received_amount_formatted' => number_format($receivedAmt, 2),
            'pending_amount' => $pendingAmt,
            'pending_amount_formatted' => number_format($pendingAmt, 2),
            'is_paid' => $isPaid,
            'is_partial' => $isPartial,
            'last_payment_date' => !empty($ord['last_payment_date']) ? date('d-m-Y', strtotime($ord['last_payment_date'])) : '',
            'last_payment_type' => $ord['last_payment_type'] ?? ''
        ];
    }

    echo json_encode([
        'status' => true,
        'customer_id' => $customerId,
        'is_all_pending' => ($customerId <= 0),
        'customer' => [
            'id' => $customerId,
            'name' => $customerDisplayName,
            'client_code' => $clientCode
        ],
        'summary' => [
            'total_orders' => count($formattedList),
            'total_order_amount' => $totalOrderAmountAll,
            'total_order_amount_formatted' => number_format($totalOrderAmountAll, 2),
            'total_received' => $totalReceivedAll,
            'total_received_formatted' => number_format($totalReceivedAll, 2),
            'total_pending' => $totalPendingAll,
            'total_pending_formatted' => number_format($totalPendingAll, 2),
        ],
        'orders' => $formattedList
    ]);
    exit;
}

echo json_encode(['status' => false, 'message' => 'Invalid action']);
exit;
