<?php include 'config.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    CSRF::requireValid();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $real_name = trim($_POST['real_name'] ?? '');
    $id_card = trim($_POST['id_card'] ?? '');

    $validator = new Validator();
    $validator
        ->required('username', $username, '用户名不能为空')
        ->minLength('username', $username, 3, '用户名至少3个字符')
        ->maxLength('username', $username, 80, '用户名最多80个字符')
        ->required('password', $password, '密码不能为空')
        ->minLength('password', $password, 6, '密码至少6个字符')
        ->required('password_confirm', $password_confirm, '确认密码不能为空')
        ->equals('password', $password, '确认密码', $password_confirm, '两次密码不一致')
        ->required('real_name', $real_name, '真实姓名不能为空')
        ->required('id_card', $id_card, '身份证号不能为空')
        ->idCard('id_card', $id_card, '身份证号格式不正确');

    if (!$validator->hasErrors()) {
        $checkUser = Database::fetch(
            "SELECT id FROM users WHERE username = ? OR id_card = ?",
            [$username, $id_card]
        );

        if ($checkUser) {
            $errors[] = '用户名或身份证号已存在';
        } else {
            if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', trim($password))) {
                $errors[] = '密码必须至少8位，包含字母和数字';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

                Database::insert('users', [
                    'username' => $username,
                    'password' => $hashedPassword,
                    'real_name' => $real_name,
                    'id_card' => $id_card
                ]);

                flash('注册成功，请登录');
                redirect('login.php');
            }
        }
    } else {
        $errors = $validator->getErrors();
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>注册 - 火车票购买系统</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="form-page">
        <div class="form-card">
            <h1 class="form-title">创建账户</h1>

            <?php if (!empty($errors)): ?>
                <?php foreach ($errors as $field => $fieldErrors): ?>
                    <?php foreach ($fieldErrors as $error): ?>
                        <div class="flash flash-error"><?php echo h($error); ?></div>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            <?php endif; ?>

            <form method="post">
                <?php echo CSRF::getField(); ?>

                <div class="form-group">
                    <label class="form-label" for="username">用户名</label>
                    <input type="text" id="username" name="username" class="form-input"
                           value="<?php echo h($username ?? ''); ?>"
                           placeholder="请输入用户名" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">密码</label>
                    <input type="password" id="password" name="password" class="form-input"
                           placeholder="请输入密码" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password_confirm">确认密码</label>
                    <input type="password" id="password_confirm" name="password_confirm" class="form-input"
                           placeholder="请再次输入密码" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="real_name">真实姓名</label>
                    <input type="text" id="real_name" name="real_name" class="form-input"
                           value="<?php echo h($real_name ?? ''); ?>"
                           placeholder="请输入真实姓名" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="id_card">身份证号</label>
                    <input type="text" id="id_card" name="id_card" class="form-input"
                           value="<?php echo h($id_card ?? ''); ?>"
                           placeholder="请输入18位身份证号" required>
                </div>

                <button type="submit" class="btn btn-primary form-button">注册</button>
            </form>

            <div class="form-footer">
                已有账号？<a href="login.php">立即登录</a>
            </div>
        </div>
    </div>
</body>
</html>
