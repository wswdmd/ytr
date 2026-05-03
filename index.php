<?php include 'config.php';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>火车票购买系统</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <a href="index.php" class="navbar-logo" >火车票购买</a>
            <div class="navbar-links">
                <?php if (is_logged_in()): ?>
                    <a href="search.php">查询车票</a>
                    <?php if (!is_admin()): ?>
                        <a href="buy_new.php">购买车票</a>
                    <?php endif; ?>
                    <a href="orders.php">我的订单</a>
                    <a href="profile.php">个人信息</a>
                    <?php if (is_admin()): ?>
                        <a href="admin/index.php">管理后台</a>
                    <?php endif; ?>
                    <a href="logout.php">退出</a>
                <?php else: ?>
                    <a href="login.php">登录</a>
                    <a href="register.php">注册</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <?php $flash = get_flash(); ?>
    <?php if ($flash): ?>
        <div class="flash flash-<?php echo h($flash['type']); ?>">
            <?php echo h($flash['message']); ?>
        </div>
    <?php endif; ?>

    <div class="hero">
        <h1 class="hero-title">火车票预订系统</h1>
        <p class="hero-subtitle">快速、便捷、安全的火车票预订服务</p>
        <div class="hero-cta">
            <?php if (is_logged_in()): ?>
                <a href="search.php" class="btn btn-primary">查询车票</a>
                <a href="buy_new.php" class="btn btn-secondary">购买车票</a>
                <a href="orders.php" class="btn btn-secondary">我的订单</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-primary">立即登录</a>
                <a href="register.php" class="btn btn-secondary">注册账户</a>
            <?php endif; ?>
        </div>
    </div>

    <section class="features">
        <div class="container">
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">🚄</div>
                    <h3 class="feature-title">快速查询</h3>
                    <p class="feature-text">实时查询列车信息，快速找到合适的车次</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🎫</div>
                    <h3 class="feature-title">在线预订</h3>
                    <p class="feature-text">简单几步即可完成车票预订，省时省力</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">📋</div>
                    <h3 class="feature-title">订单管理</h3>
                    <p class="feature-text">随时查看和管理您的订单，方便快捷</p>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <p class="footer-content">&copy; 2026 火车票购买系统</p>
        </div>
    </footer>
</body>
</html>
