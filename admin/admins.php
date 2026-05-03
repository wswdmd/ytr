<?php include __DIR__ . '/../config.php';

require_admin();

$admins = Database::fetchAll(
    "SELECT u.id, u.username, u.real_name, u.created_at,
            (SELECT ll.create_time FROM login_logs ll WHERE ll.user_id = u.id AND ll.login_status = 1 ORDER BY ll.create_time DESC LIMIT 1) as last_login_time
     FROM users u
     WHERE u.is_admin = 1
     ORDER BY u.created_at DESC"
);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>管理员列表 - 管理后台</title>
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
                <h1 class="admin-title">管理员列表</h1>
            </div>

            <?php if (!empty($admins)): ?>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>账号</th>
                                <th>姓名</th>
                                <th>创建时间</th>
                                <th>最后登录时间</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($admins as $admin): ?>
                                <tr>
                                    <td><?php echo h($admin['username']); ?></td>
                                    <td><?php echo h($admin['real_name'] ?: '-'); ?></td>
                                    <td><?php echo h($admin['created_at']); ?></td>
                                    <td><?php echo h($admin['last_login_time'] ?: '从未登录'); ?></td>
                                    <td><a href="admin_detail.php?id=<?php echo $admin['id']; ?>" class="btn-text">查看详情</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-orders">
                    <p>暂无管理员数据</p>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>