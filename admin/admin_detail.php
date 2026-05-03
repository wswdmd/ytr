<?php include __DIR__ . '/../config.php';

require_admin();

$admin_id = (int)($_GET['id'] ?? 0);

if (empty($admin_id)) {
    flash('参数错误', 'error');
    redirect('admins.php');
}

$admin = Database::fetch(
    "SELECT u.*,
            (SELECT ll.create_time FROM login_logs ll WHERE ll.user_id = u.id AND ll.login_status = 1 ORDER BY ll.create_time DESC LIMIT 1) as last_login_time
     FROM users u
     WHERE u.id = ? AND u.is_admin = 1",
    [$admin_id]
);

if (!$admin) {
    flash('管理员不存在', 'error');
    redirect('admins.php');
}

$login_logs = Database::fetchAll(
    "SELECT ll.* FROM login_logs ll WHERE ll.user_id = ? ORDER BY ll.create_time DESC LIMIT 20",
    [$admin_id]
);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>管理员详情 - <?php echo h($admin['username']); ?></title>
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
                <li><a href="orders.php">订单管理</a></li>
                <li><a href="admins.php" class="active">管理员列表</a></li>
                <li><a href="passengers.php">乘客列表</a></li>
                <li><a href="security.php">安全扫描</a></li>
            </ul>
        </aside>

        <main class="admin-main">
            <div class="admin-header">
                <h1 class="admin-title">管理员详情</h1>
                <a href="admins.php" class="btn btn-outline btn-small">返回列表</a>
            </div>

            <div class="train-info-card">
                <div class="train-info-grid">
                    <div class="train-info-item">
                        <div class="train-info-label">账号</div>
                        <div class="train-info-value"><?php echo h($admin['username']); ?></div>
                    </div>
                    <div class="train-info-item">
                        <div class="train-info-label">姓名</div>
                        <div class="train-info-value"><?php echo h($admin['real_name'] ?: '-'); ?></div>
                    </div>
                    <div class="train-info-item">
                        <div class="train-info-label">手机号</div>
                        <div class="train-info-value"><?php echo h($admin['phone'] ?: '-'); ?></div>
                    </div>
                    <div class="train-info-item">
                        <div class="train-info-label">邮箱</div>
                        <div class="train-info-value"><?php echo h($admin['email'] ?: '-'); ?></div>
                    </div>
                    <div class="train-info-item">
                        <div class="train-info-label">创建时间</div>
                        <div class="train-info-value"><?php echo h($admin['created_at']); ?></div>
                    </div>
                    <div class="train-info-item">
                        <div class="train-info-label">最后登录时间</div>
                        <div class="train-info-value"><?php echo h($admin['last_login_time'] ?: '从未登录'); ?></div>
                    </div>
                    <div class="train-info-item">
                        <div class="train-info-label">账号状态</div>
                        <div class="train-info-value">
                            <?php echo $admin['status'] == 1
                                ? '<span class="badge badge-success">正常</span>'
                                : '<span class="badge badge-error">禁用</span>'; ?>
                        </div>
                    </div>
                </div>
            </div>

            <h2 style="font-size: 20px; margin: 24px 0 16px;">登录日志</h2>
            <?php if (!empty($login_logs)): ?>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>登录状态</th>
                                <th>IP地址</th>
                                <th>登录时间</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($login_logs as $log): ?>
                                <tr>
                                    <td>
                                        <?php echo $log['login_status'] == 1
                                            ? '<span class="badge badge-success">成功</span>'
                                            : '<span class="badge badge-error">失败</span>'; ?>
                                    </td>
                                    <td><?php echo h($log['ip_address'] ?: '-'); ?></td>
                                    <td><?php echo h($log['create_time']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-orders">
                    <p>暂无登录日志</p>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>