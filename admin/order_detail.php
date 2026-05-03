<?php include __DIR__ . '/../config.php';

require_admin();

$order_id = (int)($_GET['id'] ?? 0);

if (!$order_id) {
    flash('参数错误', 'error');
    redirect('orders.php');
}

$order = Database::fetch(
    "SELECT o.*, t.train_no, t.start_time, t.end_time, t.train_type,
            u.username, u.phone as user_phone, u.real_name as user_real_name
     FROM orders o
     JOIN trains t ON o.train_id = t.id
     JOIN users u ON o.user_id = u.id
     WHERE o.id = ?",
    [$order_id]
);

if (!$order) {
    flash('订单不存在', 'error');
    redirect('orders.php');
}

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

function maskIdCard(string $idCard): string
{
    if (strlen($idCard) < 8) {
        return $idCard;
    }
    return substr($idCard, 0, 4) . '********' . substr($idCard, -4);
}

function getPaymentMethodName(string $method): string
{
    $methods = [
        'wechat' => '微信支付',
        'alipay' => '支付宝',
        'bankcard' => '银行卡',
        'none' => '未支付'
    ];
    return $methods[$method] ?? $method;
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
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>订单详情 - 管理后台</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .order-detail-container {
            max-width: 900px;
        }

        .detail-section {
            background: var(--color-white);
            border-radius: var(--border-radius-md);
            box-shadow: var(--shadow-card);
            margin-bottom: var(--spacing-md);
            overflow: hidden;
        }

        .detail-section-header {
            background: #f5f5f7;
            padding: 16px 24px;
            font-weight: 600;
            font-size: 16px;
            color: var(--color-black);
            border-bottom: 1px solid #e5e5e5;
        }

        .detail-section-content {
            padding: 24px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .info-item {
            display: flex;
            flex-direction: column;
        }

        .info-label {
            font-size: 13px;
            color: var(--color-gray);
            margin-bottom: 4px;
        }

        .info-value {
            font-size: 16px;
            color: var(--color-black);
            font-weight: 500;
        }

        .info-value.highlight {
            color: var(--color-blue);
            font-size: 20px;
            font-weight: 600;
        }

        .trip-route {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 40px;
            padding: 20px 0;
        }

        .trip-station {
            text-align: center;
        }

        .trip-station-name {
            font-size: 22px;
            font-weight: 600;
            color: var(--color-black);
        }

        .trip-station-time {
            font-size: 14px;
            color: var(--color-gray);
            margin-top: 4px;
        }

        .trip-arrow {
            font-size: 28px;
            color: var(--color-blue);
        }

        .trip-info-bar {
            display: flex;
            justify-content: center;
            gap: 40px;
            padding: 16px;
            background: var(--color-light-gray);
            border-radius: var(--border-radius-sm);
            margin-top: 16px;
        }

        .trip-info-item {
            text-align: center;
        }

        .trip-info-label {
            font-size: 12px;
            color: var(--color-gray);
        }

        .trip-info-value {
            font-size: 15px;
            font-weight: 600;
            color: var(--color-black);
        }

        .price-breakdown {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .price-item {
            text-align: center;
            padding: 16px;
            background: var(--color-light-gray);
            border-radius: var(--border-radius-sm);
        }

        .price-item.total {
            background: var(--color-blue);
        }

        .price-item.total .price-label,
        .price-item.total .price-value {
            color: var(--color-white);
        }

        .price-label {
            font-size: 13px;
            color: var(--color-gray);
            margin-bottom: 4px;
        }

        .price-value {
            font-size: 20px;
            font-weight: 600;
            color: var(--color-black);
        }

        .action-buttons {
            display: flex;
            gap: 16px;
            justify-content: center;
            margin-top: 24px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 24px;
            color: var(--color-blue);
            font-size: 15px;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .passenger-card {
            display: flex;
            align-items: center;
            gap: 24px;
            padding: 20px;
            background: var(--color-light-gray);
            border-radius: var(--border-radius-sm);
        }

        .passenger-avatar {
            width: 60px;
            height: 60px;
            background: var(--color-blue);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--color-white);
            font-size: 24px;
            font-weight: 600;
        }

        .passenger-info {
            flex: 1;
        }

        .passenger-name {
            font-size: 18px;
            font-weight: 600;
            color: var(--color-black);
        }

        .passenger-details {
            display: flex;
            gap: 24px;
            margin-top: 8px;
            font-size: 14px;
            color: var(--color-gray);
        }

        @media (max-width: 768px) {
            .info-grid {
                grid-template-columns: 1fr;
            }

            .price-breakdown {
                grid-template-columns: 1fr;
            }

            .trip-route {
                flex-direction: column;
                gap: 16px;
            }

            .trip-arrow {
                transform: rotate(90deg);
            }

            .trip-info-bar {
                flex-wrap: wrap;
                gap: 16px;
            }

            .action-buttons {
                flex-direction: column;
            }

            .passenger-card {
                flex-direction: column;
                text-align: center;
            }

            .passenger-details {
                flex-direction: column;
                gap: 8px;
            }
        }
    </style>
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
            <div class="admin-header" style="display:flex;align-items:center;justify-content:space-between">
                <h1 class="admin-title">订单详情</h1>
                <a href="orders.php" class="btn btn-outline btn-small">&larr; 返回列表</a>
            </div>

            <div class="order-detail-container">
                <div class="detail-section">
                    <div class="detail-section-header">订单基础信息</div>
                    <div class="detail-section-content">
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-label">订单号</span>
                                <span class="info-value highlight"><?php echo h($order['order_number']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">订单状态</span>
                                <span class="info-value"><?php echo getStatusBadge($order['status']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">下单时间</span>
                                <span class="info-value"><?php echo h(date('Y-m-d H:i:s', strtotime($order['create_time']))); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">支付方式</span>
                                <span class="info-value"><?php echo h(getPaymentMethodName($order['payment_method'] ?? 'none')); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">支付时间</span>
                                <span class="info-value"><?php echo h($order['payment_time'] ? date('Y-m-d H:i:s', strtotime($order['payment_time'])) : '-'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">退款时间</span>
                                <span class="info-value"><?php echo h($order['refund_time'] ? date('Y-m-d H:i:s', strtotime($order['refund_time'])) : '-'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="detail-section">
                    <div class="detail-section-header">用户信息</div>
                    <div class="detail-section-content">
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-label">用户账号</span>
                                <span class="info-value"><?php echo h($order['username']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">用户姓名</span>
                                <span class="info-value"><?php echo h($order['user_real_name'] ?: '-'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">用户手机</span>
                                <span class="info-value"><?php echo h($order['user_phone'] ?: '-'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="detail-section">
                    <div class="detail-section-header">行程信息</div>
                    <div class="detail-section-content">
                        <div class="trip-route">
                            <div class="trip-station">
                                <div class="trip-station-name"><?php echo h($order['departure_station']); ?></div>
                                <div class="trip-station-time"><?php echo h(date('Y-m-d H:i', strtotime($order['start_time']))); ?></div>
                            </div>
                            <div class="trip-arrow">&rarr;</div>
                            <div class="trip-station">
                                <div class="trip-station-name"><?php echo h($order['arrival_station']); ?></div>
                                <div class="trip-station-time"><?php echo h(date('Y-m-d H:i', strtotime($order['end_time']))); ?></div>
                            </div>
                        </div>
                        <div class="trip-info-bar">
                            <div class="trip-info-item">
                                <div class="trip-info-label">车次</div>
                                <div class="trip-info-value"><?php echo h($order['train_no']); ?></div>
                            </div>
                            <div class="trip-info-item">
                                <div class="trip-info-label">列车类型</div>
                                <div class="trip-info-value"><?php echo h($order['train_type']); ?>字头</div>
                            </div>
                            <div class="trip-info-item">
                                <div class="trip-info-label">座位类型</div>
                                <div class="trip-info-value"><?php echo h(getSeatTypeName($order['seat_type'])); ?></div>
                            </div>
                            <div class="trip-info-item">
                                <div class="trip-info-label">座位号</div>
                                <div class="trip-info-value"><?php echo h($order['seat_number'] ?: '待分配'); ?></div>
                            </div>
                            <div class="trip-info-item">
                                <div class="trip-info-label">乘车日期</div>
                                <div class="trip-info-value"><?php echo h($order['travel_date']); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="detail-section">
                    <div class="detail-section-header">乘客信息</div>
                    <div class="detail-section-content">
                        <div class="passenger-card">
                            <div class="passenger-avatar">
                                <?php echo h(mb_substr($order['passenger_name'], 0, 1)); ?>
                            </div>
                            <div class="passenger-info">
                                <div class="passenger-name"><?php echo h($order['passenger_name']); ?></div>
                                <div class="passenger-details">
                                    <span>身份证号：<?php echo h(maskIdCard($order['passenger_id_card'])); ?></span>
                                    <span>手机号：<?php echo h($order['passenger_phone']); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="detail-section">
                    <div class="detail-section-header">费用信息</div>
                    <div class="detail-section-content">
                        <div class="price-breakdown">
                            <div class="price-item">
                                <div class="price-label">票价</div>
                                <div class="price-value">¥<?php echo h(number_format($order['price'], 2)); ?></div>
                            </div>
                            <div class="price-item">
                                <div class="price-label">服务费</div>
                                <div class="price-value">¥0.00</div>
                            </div>
                            <div class="price-item total">
                                <div class="price-label">实付金额</div>
                                <div class="price-value">¥<?php echo h(number_format($order['price'], 2)); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($order['status'] === ORDER_STATUS_PAID): ?>
                <div class="action-buttons">
                    <a href="order_refund.php?id=<?php echo (int)$order['id']; ?>" class="btn btn-danger" onclick="return confirm('确定要为用户 <?php echo h($order['username']); ?> 办理退票吗？')">办理退票</a>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>