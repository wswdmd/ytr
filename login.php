<?php include 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    CSRF::requireValid();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $user = Database::fetch(
        "SELECT id, username, password, real_name, is_admin, status FROM users WHERE username = ?",
        [$username]
    );

    if ($user && password_verify($password, $user['password'])) {
        if ($user['status'] == USER_STATUS_INACTIVE) {
            flash('账号已被禁用', 'error');
        } else {
            session_regenerate_id(true);
            Session::set('user_id', $user['id']);
            Session::set('username', $user['username']);
            Session::set('real_name', $user['real_name']);
            Session::set('is_admin', (bool)$user['is_admin']);

            flash('登录成功', 'success');
            redirect('index.php');
        }
    } else {
        flash('用户名或密码错误', 'error');
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>登录</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="form-page">
        <div class="form-card">
            <h1 class="form-title">登录</h1>

            <?php $flash = get_flash(); ?>
            <?php if ($flash): ?>
                <div class="flash flash-<?php echo h($flash['type']); ?>">
                    <?php echo h($flash['message']); ?>
                </div>
            <?php endif; ?>

            <form method="post">
                <?php echo CSRF::getField(); ?>

                <div class="form-group">
                    <label class="form-label" for="username">用户名</label>
                    <input type="text" id="username" name="username" class="form-input"
                           value="<?php echo h($username ?? ''); ?>"
                           placeholder="请输入用户名" required autofocus>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">密码</label>
                    <input type="password" id="password" name="password" class="form-input"
                           placeholder="请输入密码" required>
                </div>

                <button type="submit" class="btn btn-primary form-button">登录</button>
            </form>

            <div class="form-footer">
                没有账号？<a href="register.php">立即注册</a>
            </div>
        </div>
    </div>
</body>
</html>
