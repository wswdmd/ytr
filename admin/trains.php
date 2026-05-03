<?php include __DIR__ . '/../config.php';

require_admin();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>车次管理 - 管理后台</title>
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
                <li><a href="trains.php" class="active">车次管理</a></li>
                <li><a href="orders.php">订单管理</a></li>
                <li><a href="admins.php">管理员列表</a></li>
                <li><a href="passengers.php">乘客列表</a></li>
                <li><a href="security.php">安全扫描</a></li>
            </ul>
        </aside>

        <main class="admin-main">
            <div class="admin-header">
                <h1 class="admin-title">车次管理</h1>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;max-width:600px">
                <a href="trains_g.php" class="card" style="text-align:center;padding:48px 24px;text-decoration:none">
                    <div style="font-size:48px;margin-bottom:16px">🚄</div>
                    <h2 style="font-size:24px;color:#333;margin:0">高铁 G</h2>
                    <p style="color:#666;margin-top:8px">管理高铁车次</p>
                </a>
                <a href="trains_d.php" class="card" style="text-align:center;padding:48px 24px;text-decoration:none">
                    <div style="font-size:48px;margin-bottom:16px">🚅</div>
                    <h2 style="font-size:24px;color:#333;margin:0">动车 D</h2>
                    <p style="color:#666;margin-top:8px">管理动车车次</p>
                </a>
            </div>
        </main>
    </div>
</body>
</html>