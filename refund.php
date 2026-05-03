<?php include 'config.php';

require_login();

$order_id = (int)($_GET['id'] ?? 0);

if (!$order_id) {
    flash('参数错误', 'error');
    redirect('orders.php');
}

try {
    Database::beginTransaction();

    $order = Database::fetch(
        "SELECT o.*, t.start_time
         FROM orders o
         JOIN trains t ON o.train_id = t.id
         WHERE o.id = ? AND o.user_id = ? AND o.status = ?",
        [$order_id, Session::getUserId(), ORDER_STATUS_PAID]
    );

    if (!$order) {
        throw new Exception('订单不存在或状态不允许退票');
    }

    Database::update('orders',
        [
            'status' => ORDER_STATUS_REFUNDED,
            'refund_time' => date('Y-m-d H:i:s')
        ],
        'id = :id',
        ['id' => $order_id]
    );

    if ($order['seat_id']) {
        Database::update('seats',
            ['status' => SEAT_STATUS_AVAILABLE],
            'id = :id',
            ['id' => $order['seat_id']]
        );
    }

    $inventory = Database::fetch(
        "SELECT ti.* FROM ticket_inventory ti
         WHERE ti.train_id = ? AND ti.travel_date = ?
         AND ti.seat_type_id = (
             SELECT s.seat_type_id FROM seats s WHERE s.id = ?
         )",
        [$order['train_id'], $order['travel_date'], $order['seat_id']]
    );

    if ($inventory) {
        Database::update('ticket_inventory',
            [
                'sold_tickets' => max(0, $inventory['sold_tickets'] - 1),
                'available_tickets' => $inventory['available_tickets'] + 1
            ],
            'id = :id',
            ['id' => $inventory['id']]
        );
    }

    Database::commit();

    flash('退票成功，款项将在3-7个工作日内退回', 'success');

} catch (Exception $e) {
    Database::rollBack();
    flash('退票失败：' . $e->getMessage(), 'error');
}

redirect('orders.php');
