<?php include __DIR__ . '/../config.php';

require_admin();

$passengers = Database::fetchAll(
    "SELECT id, username, real_name, phone, id_card, created_at, status
     FROM users
     WHERE is_admin = 0
     ORDER BY created_at DESC"
);

function maskIdCard(string $id_card): string
{
    if (empty($id_card) || strlen($id_card) < 10) {
        return '-';
    }
    return substr($id_card, 0, 6) . '********' . substr($id_card, -4);
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>乘客列表 - 管理后台</title>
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
                <li><a href="admins.php">管理员列表</a></li>
                <li><a href="passengers.php" class="active">乘客列表</a></li>
                <li><a href="security.php">安全扫描</a></li>
            </ul>
        </aside>

        <main class="admin-main">
            <div class="admin-header">
                <h1 class="admin-title">乘客列表</h1>
            </div>

            <?php if (!empty($passengers)): ?>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>账号</th>
                                <th>真实姓名</th>
                                <th>手机号</th>
                                <th>身份证号</th>
                                <th>注册时间</th>
                                <th>账号状态</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($passengers as $p): ?>
                                <tr>
                                    <td><?php echo h($p['username']); ?></td>
                                    <td><?php echo h($p['real_name'] ?: '-'); ?></td>
                                    <td><?php echo h($p['phone'] ?: '-'); ?></td>
                                    <td><?php echo h(maskIdCard($p['id_card'] ?? '')); ?></td>
                                    <td><?php echo h($p['created_at']); ?></td>
                                    <td>
                                        <?php echo $p['status'] == 1
                                            ? '<span class="badge badge-success">正常</span>'
                                            : '<span class="badge badge-error">禁用</span>'; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-orders">
                    <p>暂无乘客数据</p>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>