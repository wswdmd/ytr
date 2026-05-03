<?php include __DIR__ . '/../config.php';

require_admin();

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
         WHERE o.id = ? AND o.status = ?",
        [$order_id, ORDER_STATUS_PAID]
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

    flash('退票成功，订单号：' . h($order['order_number']), 'success');

} catch (Exception $e) {
    Database::rollBack();
    flash('退票失败：' . $e->getMessage(), 'error');
}

redirect('orders.php');