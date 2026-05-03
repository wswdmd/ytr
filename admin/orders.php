<?php include __DIR__ . '/../config.php';

require_admin();

$orders = Database::fetchAll(
    "SELECT o.*, u.username, t.train_no
     FROM orders o
     JOIN users u ON o.user_id = u.id
     JOIN trains t ON o.train_id = t.id
     ORDER BY o.create_time DESC"
);

function getStatusBadge(string $status): string
{
    switch ($status) {
        case ORDER_STATUS_PENDING:
            return '<span class="badge badge-pending">待支付</span>';
        case ORDER_STATUS_PAID:
            return '<span class="badge badge-paid">已支付</span>';
        case ORDER_STATUS_REFUNDED:
            return '<span class="badge badge-refunded">已退款</span>';
        default:
            return '<span class="badge">' . h($status) . '</span>';
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>订单管理 - 管理后台</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <a href="../index.php" class="navbar-logo">火车票预订</a>
            <div class="navbar-links">
                <a href="../index.php">返回前台</a>
                <a href="../logout.php">退出</a>
            </div>
        </div>
    </nav>

    <div class="admin-layout">
        <aside class="admin-sidebar">
            <ul class="admin-sidebar-menu">
                <li><a href="index.php">概览</a></li>
                <li><a href="trains.php">车次管理</a></li>
                <li><a href="orders.php" class="active">订单管理</a></li>
                <li><a href="admins.php">管理员列表</a></li>
                <li><a href="passengers.php">乘客列表</a></li>
                <li><a href="security.php">安全扫描</a></li>
            </ul>
        </aside>

        <main class="admin-main">
            <div class="admin-header">
                <h1 class="admin-title">订单管理</h1>
            </div>

            <?php if (!empty($orders)): ?>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>订单号</th>
                                <th>用户</th>
                                <th>车次</th>
                                <th>乘客</th>
                                <th>座位</th>
                                <th>价格</th>
                                <th>状态</th>
                                <th>下单时间</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $o): ?>
                                <tr>
                                    <td><?php echo h($o['order_number']); ?></td>
                                    <td><?php echo h($o['username']); ?></td>
                                    <td><?php echo h($o['train_no']); ?></td>
                                    <td><?php echo h($o['passenger_name']); ?></td>
                                    <td><?php echo h($o['seat_type'] . ' ' . $o['seat_number']); ?></td>
                                    <td>¥<?php echo h(number_format($o['price'], 2)); ?></td>
                                    <td><?php echo getStatusBadge($o['status']); ?></td>
                                    <td><?php echo h($o['create_time']); ?></td>
                                    <td>
                                        <a href="order_detail.php?id=<?php echo $o['id']; ?>" class="btn-text">查看详情</a>
                                        <?php if ($o['status'] === ORDER_STATUS_PAID): ?>
                                            <a href="order_refund.php?id=<?php echo $o['id']; ?>" class="btn-text" onclick="return confirm('确定要为用户 <?php echo h($o['username']); ?> 办理退票吗？')">退票</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-orders">
                    <p>暂无订单数据</p>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
