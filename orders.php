<?php include 'config.php';

require_login();

$status_filter = $_GET['status'] ?? 'all';

$sql = "SELECT o.*, t.train_no, t.start_time, t.end_time, t.train_type
        FROM orders o
        JOIN trains t ON o.train_id = t.id
        WHERE o.user_id = ?";
$params = [Session::getUserId()];

if ($status_filter !== 'all') {
    $sql .= " AND o.status = ?";
    $params[] = $status_filter;
}
$sql .= " ORDER BY o.create_time DESC";

$orders = Database::fetchAll($sql, $params);

$stats = Database::fetch(
    "SELECT 
        COUNT(*) as total_orders,
        SUM(CASE WHEN status = ? THEN price ELSE 0 END) as total_spent,
        COUNT(CASE WHEN status = ? THEN 1 END) as paid_orders
     FROM orders WHERE user_id = ?",
    [ORDER_STATUS_PAID, ORDER_STATUS_PAID, Session::getUserId()]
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

function getStatusText(string $status): string
{
    switch ($status) {
        case ORDER_STATUS_PENDING:
            return '待支付';
        case ORDER_STATUS_PAID:
            return '已支付';
        case ORDER_STATUS_REFUNDED:
            return '已退款';
        default:
            return $status;
    }
}

function getSeatTypeName(string $type): string
{
    $types = [
        'business' => '商务座',
        'first_class' => '一等座',
        'second_class' => '二等座',
        'sleeper_soft' => '软卧',
        'sleeper_hard' => '硬卧',
        'seat_ordinary' => '硬座'
    ];
    return $types[$type] ?? $type;
}

function getTrainTypeBadge(string $type): string
{
    $badges = [
        'G' => '<span class="train-type-badge train-g">G</span>',
        'D' => '<span class="train-type-badge train-d">D</span>',
        'K' => '<span class="train-type-badge train-k">K</span>',
        'T' => '<span class="train-type-badge train-t">T</span>',
    ];
    return $badges[$type] ?? '<span class="train-type-badge">' . h($type) . '</span>';
}

function formatDuration(string $start, string $end): string
{
    $start_ts = strtotime($start);
    $end_ts = strtotime($end);
    $diff = $end_ts - $start_ts;
    $hours = floor($diff / 3600);
    $mins = floor(($diff % 3600) / 60);
    return $hours . '小时' . $mins . '分';
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>我的订单 - 火车票预订系统</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .orders-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 16px;
        }

        .orders-title {
            font-size: 32px;
            font-weight: 600;
        }

        .stats-bar {
            display: flex;
            gap: 32px;
            background: var(--color-white);
            padding: 20px 32px;
            border-radius: var(--border-radius-md);
            box-shadow: var(--shadow-card);
            margin-bottom: 24px;
        }

        .stat-item {
            text-align: center;
        }

        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: var(--color-blue);
        }

        .stat-label {
            font-size: 13px;
            color: var(--color-gray);
            margin-top: 4px;
        }

        .filter-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }

        .filter-tab {
            padding: 10px 20px;
            border-radius: var(--border-radius-full);
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s;
            background: var(--color-white);
            color: var(--color-gray);
            border: 1px solid #e5e5e5;
        }

        .filter-tab:hover {
            border-color: var(--color-blue);
            color: var(--color-blue);
            text-decoration: none;
        }

        .filter-tab.active {
            background: var(--color-blue);
            color: var(--color-white);
            border-color: var(--color-blue);
        }

        .order-card {
            background: var(--color-white);
            border-radius: var(--border-radius-md);
            box-shadow: var(--shadow-card);
            margin-bottom: 16px;
            overflow: hidden;
            transition: box-shadow 0.2s;
        }

        .order-card:hover {
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        .order-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 24px;
            border-bottom: 1px solid #f0f0f0;
            background: #fafafa;
        }

        .order-number {
            font-weight: 600;
            color: var(--color-black);
            font-size: 15px;
        }

        .order-time {
            font-size: 13px;
            color: var(--color-gray);
        }

        .order-card-body {
            padding: 24px;
        }

        .trip-route {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .trip-endpoints {
            display: flex;
            align-items: center;
            gap: 20px;
            flex: 1;
        }

        .trip-point {
            text-align: center;
            min-width: 100px;
        }

        .trip-point-name {
            font-size: 18px;
            font-weight: 600;
            color: var(--color-black);
        }

        .trip-point-time {
            font-size: 13px;
            color: var(--color-gray);
            margin-top: 4px;
        }

        .trip-arrow {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 0 20px;
        }

        .trip-arrow-line {
            width: 100%;
            height: 2px;
            background: linear-gradient(90deg, var(--color-blue) 0%, #e5e5e5 100%);
            position: relative;
        }

        .trip-arrow-icon {
            position: absolute;
            right: -8px;
            top: -6px;
            color: var(--color-blue);
            font-size: 16px;
        }

        .trip-duration {
            font-size: 12px;
            color: var(--color-gray);
            margin-top: 8px;
        }

        .trip-meta {
            display: flex;
            gap: 24px;
            flex-wrap: wrap;
        }

        .trip-meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: var(--color-gray);
        }

        .trip-meta-item strong {
            color: var(--color-black);
        }

        .train-type-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 24px;
            height: 24px;
            border-radius: 4px;
            font-size: 14px;
            font-weight: 700;
            color: white;
        }

        .train-g { background: #007AFF; }
        .train-d { background: #34C759; }
        .train-k { background: #FF9500; }
        .train-t { background: #AF52DE; }

        .order-card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 24px;
            border-top: 1px solid #f0f0f0;
            background: #fafafa;
        }

        .order-price {
            font-size: 22px;
            font-weight: 700;
            color: var(--color-red);
        }

        .order-price small {
            font-size: 14px;
            font-weight: normal;
            color: var(--color-gray);
        }

        .order-actions {
            display: flex;
            gap: 12px;
        }

        .order-status-section {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .no-orders {
            text-align: center;
            padding: 80px 20px;
            color: var(--color-gray);
        }

        .no-orders-icon {
            font-size: 64px;
            margin-bottom: 16px;
        }

        .no-orders h3 {
            font-size: 20px;
            color: var(--color-black);
            margin-bottom: 8px;
        }

        .no-orders p {
            font-size: 15px;
            margin-bottom: 24px;
        }

        @media (max-width: 768px) {
            .stats-bar {
                flex-wrap: wrap;
                gap: 16px;
                padding: 16px;
            }

            .stat-item {
                flex: 1 1 80px;
            }

            .stat-value {
                font-size: 22px;
            }

            .trip-route {
                flex-direction: column;
                gap: 16px;
            }

            .trip-endpoints {
                width: 100%;
            }

            .trip-arrow {
                width: 100%;
                padding: 12px 0;
            }

            .trip-arrow-line {
                background: linear-gradient(180deg, var(--color-blue) 0%, #e5e5e5 100%);
            }

            .trip-arrow-icon {
                right: auto;
                top: auto;
                bottom: -8px;
                transform: rotate(90deg);
            }

            .order-card-footer {
                flex-direction: column;
                gap: 16px;
            }

            .order-actions {
                width: 100%;
            }

            .order-actions .btn {
                flex: 1;
            }

            .filter-tabs {
                overflow-x: auto;
                flex-wrap: nowrap;
                padding-bottom: 8px;
            }

            .filter-tab {
                white-space: nowrap;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <a href="index.php" class="navbar-logo">火车票预订</a>
            <div class="navbar-links">
                <a href="index.php">首页</a>
                <a href="search.php">查询车票</a>
                <a href="orders.php" class="active">我的订单</a>
                <a href="profile.php">个人信息</a>
                <?php if (is_admin()): ?>
                    <a href="admin/index.php">管理后台</a>
                <?php endif; ?>
                <a href="logout.php">退出</a>
            </div>
        </div>
    </nav>

    <?php $flash = get_flash(); ?>
    <?php if ($flash): ?>
        <div class="flash flash-<?php echo h($flash['type']); ?>">
            <?php echo h($flash['message']); ?>
        </div>
    <?php endif; ?>

    <main class="page-content">
        <div class="container">
            <div class="orders-header">
                <h1 class="orders-title">我的订单</h1>
            </div>

            <div class="stats-bar">
                <div class="stat-item">
                    <div class="stat-value"><?php echo (int)$stats['total_orders']; ?></div>
                    <div class="stat-label">全部订单</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?php echo (int)$stats['paid_orders']; ?></div>
                    <div class="stat-label">已支付</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value">¥<?php echo number_format($stats['total_spent'] ?? 0, 2); ?></div>
                    <div class="stat-label">累计消费</div>
                </div>
            </div>

            <div class="filter-tabs">
                <a href="orders.php" class="filter-tab <?php echo $status_filter === 'all' ? 'active' : ''; ?>">全部</a>
                <a href="orders.php?status=pending" class="filter-tab <?php echo $status_filter === 'pending' ? 'active' : ''; ?>">待支付</a>
                <a href="orders.php?status=paid" class="filter-tab <?php echo $status_filter === 'paid' ? 'active' : ''; ?>">已支付</a>
                <a href="orders.php?status=refunded" class="filter-tab <?php echo $status_filter === 'refunded' ? 'active' : ''; ?>">已退款</a>
            </div>

            <?php if (!empty($orders)): ?>
                <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <div class="order-card-header">
                            <div>
                                <span class="order-number"><?php echo h($order['order_number']); ?></span>
                                <span style="margin-left: 12px; color: var(--color-gray); font-size: 13px;">
                                    <?php echo h(date('Y-m-d H:i', strtotime($order['create_time']))); ?>
                                </span>
                            </div>
                            <?php echo getStatusBadge($order['status']); ?>
                        </div>
                        <div class="order-card-body">
                            <div class="trip-route">
                                <div class="trip-endpoints">
                                    <div class="trip-point">
                                        <div class="trip-point-name"><?php echo h($order['departure_station']); ?></div>
                                        <div class="trip-point-time"><?php echo h(date('H:i', strtotime($order['start_time']))); ?></div>
                                    </div>
                                    <div class="trip-arrow">
                                        <div class="trip-arrow-line">
                                            <span class="trip-arrow-icon">▶</span>
                                        </div>
                                        <div class="trip-duration">约<?php echo formatDuration($order['start_time'], $order['end_time']); ?></div>
                                    </div>
                                    <div class="trip-point">
                                        <div class="trip-point-name"><?php echo h($order['arrival_station']); ?></div>
                                        <div class="trip-point-time"><?php echo h(date('H:i', strtotime($order['end_time']))); ?></div>
                                    </div>
                                </div>
                            </div>
                            <div class="trip-meta">
                                <div class="trip-meta-item">
                                    <?php echo getTrainTypeBadge($order['train_type']); ?>
                                    <span><?php echo h($order['train_no']); ?></span>
                                </div>
                                <div class="trip-meta-item">
                                    <span>乘车日期：</span>
                                    <strong><?php echo h($order['travel_date']); ?></strong>
                                </div>
                                <div class="trip-meta-item">
                                    <span>座位：</span>
                                    <strong><?php echo h(getSeatTypeName($order['seat_type']) . ' ' . ($order['seat_number'] ?: '待分配')); ?></strong>
                                </div>
                            </div>
                        </div>
                        <div class="order-card-footer">
                            <div class="order-price">
                                ¥<?php echo h(number_format($order['price'], 2)); ?>
                                <small>（含服务费）</small>
                            </div>
                            <div class="order-actions">
                                <a href="order_detail.php?id=<?php echo (int)$order['id']; ?>" class="btn btn-outline btn-small">查看详情</a>
                                <?php if ($order['status'] == ORDER_STATUS_PAID): ?>
                                    <a href="refund.php?id=<?php echo (int)$order['id']; ?>"
                                       class="btn btn-danger btn-small"
                                       onclick="return confirm('确定要退票吗？退票后将扣除一定手续费。')">
                                        申请退票
                                    </a>
                                <?php endif; ?>
                                <?php if ($order['status'] == ORDER_STATUS_PENDING): ?>
                                    <a href="#" class="btn btn-primary btn-small">立即支付</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-orders">
                    <div class="no-orders-icon">🎫</div>
                    <h3>暂无订单记录</h3>
                    <p>您还没有购买任何车票，快去查询预订吧</p>
                    <a href="search.php" class="btn btn-primary">查询车票</a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p class="footer-content">&copy; 2026 火车票购买系统</p>
        </div>
    </footer>
</body>
</html>
