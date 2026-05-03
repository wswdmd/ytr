<?php include __DIR__ . '/../config.php';

require_admin();

$trains = Database::fetchAll("SELECT * FROM trains WHERE train_type = 'G' ORDER BY start_time ASC");
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>高铁 G 管理 - 管理后台</title>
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
                <li><a href="trains_g.php" class="active">高铁 G</a></li>
                <li><a href="trains_d.php">动车 D</a></li>
                <li><a href="orders.php">订单管理</a></li>
                <li><a href="admins.php">管理员列表</a></li>
                <li><a href="passengers.php">乘客列表</a></li>
                <li><a href="security.php">安全扫描</a></li>
            </ul>
        </aside>

        <main class="admin-main">
            <div class="admin-header">
                <h1 class="admin-title">高铁 G 管理</h1>
            </div>

            <div style="margin-bottom:24px">
                <a href="add_train.php" class="btn btn-primary">添加高铁</a>
                <a href="trains.php" class="btn btn-secondary" style="margin-left:8px">返回车次管理</a>
            </div>

            <?php if (!empty($trains)): ?>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>车次号</th>
                                <th>类型</th>
                                <th>出发站</th>
                                <th>到达站</th>
                                <th>出发时间</th>
                                <th>票价</th>
                                <th>状态</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($trains as $t): ?>
                                <tr>
                                    <td><?php echo h($t['train_no']); ?></td>
                                    <td><?php echo h($t['train_type']); ?></td>
                                    <td><?php echo h($t['start_station']); ?></td>
                                    <td><?php echo h($t['end_station']); ?></td>
                                    <td><?php echo h($t['start_time']); ?></td>
                                    <td>¥<?php echo h(number_format($t['price'], 2)); ?></td>
                                    <td>
                                        <span class="badge <?php echo $t['status'] == 1 ? 'badge-success' : 'badge-error'; ?>">
                                            <?php echo $t['status'] == 1 ? '正常' : '停运'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="edit_train.php?id=<?php echo (int)$t['id']; ?>"
                                           class="btn btn-secondary btn-small"
                                           style="margin-right:8px">
                                            编辑
                                        </a>
                                        <a href="regenerate_train_inventory.php?id=<?php echo (int)$t['id']; ?>"
                                           class="btn btn-small"
                                           style="background:#ff9500;color:white;border:none;margin-right:8px"
                                           onclick="return confirm('确定要重新生成该车次的座位和余票数据吗？')">
                                            重刷余票
                                        </a>
                                        <a href="delete_train.php?id=<?php echo (int)$t['id']; ?>"
                                           class="btn btn-danger btn-small"
                                           onclick="return confirm('确定要删除此车次吗？')">
                                            删除
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-orders">
                    <p>暂无高铁数据</p>
                    <a href="add_train.php" class="btn btn-primary" style="margin-top:16px">添加高铁</a>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>