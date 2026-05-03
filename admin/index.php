<?php include __DIR__ . '/../config.php';

require_admin();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>管理后台 - 火车票预订系统</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <a href="../index.php" class="navbar-logo">火车票购买</a>
            <div class="navbar-links">
                <a href="../index.php">返回前台</a>
                <a href="../logout.php">退出</a>
            </div>
        </div>
    </nav>

    <div class="admin-layout">
        <aside class="admin-sidebar">
            <ul class="admin-sidebar-menu">
                <li><a href="index.php" class="active">概览</a></li>
                <li><a href="trains.php">车次管理</a></li>
                <li><a href="orders.php">订单管理</a></li>
                <li><a href="admins.php">管理员列表</a></li>
                <li><a href="passengers.php">乘客列表</a></li>
                <li><a href="security.php">安全扫描</a></li>
            </ul>
        </aside>

        <main class="admin-main">
            <div class="admin-header">
                <h1 class="admin-title">管理后台概览</h1>
            </div>

            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">🚄</div>
                    <h3 class="feature-title">车次管理</h3>
                    <p class="feature-text">管理系统中的列车车次信息</p>
                    <a href="trains.php" class="btn btn-outline" style="margin-top:16px">管理车次</a>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">📋</div>
                    <h3 class="feature-title">订单管理</h3>
                    <p class="feature-text">查看和管理所有用户订单</p>
                    <a href="orders.php" class="btn btn-outline" style="margin-top:16px">管理订单</a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
