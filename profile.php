<?php include 'config.php';

require_login();

$user_id = Session::getUserId();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

$user = Database::fetch(
    "SELECT id, username, real_name, id_card, phone, email, is_admin, status, created_at FROM users WHERE id = ?",
    [$user_id]
);

$passengers = Database::fetchAll(
    "SELECT * FROM passengers WHERE user_id = ? ORDER BY is_default DESC, created_at DESC",
    [$user_id]
);

$order_stats = Database::fetch(
    "SELECT
        COUNT(*) as total_orders,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_orders,
        COUNT(CASE WHEN status = 'paid' THEN 1 END) as paid_orders,
        COUNT(CASE WHEN status = 'refunded' THEN 1 END) as refunded_orders
     FROM orders WHERE user_id = ?",
    [$user_id]
);

$addresses = Database::fetchAll(
    "SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC",
    [$user_id]
);

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::requireValid();

    switch ($action) {
        case 'update_profile':
            $real_name = trim($_POST['real_name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $email = trim($_POST['email'] ?? '');

            if (empty($real_name)) {
                $errors['real_name'] = '真实姓名不能为空';
            }

            if (!empty($phone) && !preg_match('/^1[3-9]\d{9}$/', $phone)) {
                $errors['phone'] = '手机号格式不正确';
            }

            if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = '邮箱格式不正确';
            }

            if (empty($errors)) {
                Database::execute(
                    "UPDATE users SET real_name = ?, phone = ?, email = ? WHERE id = ?",
                    [$real_name, $phone, $email, $user_id]
                );
                Session::set('real_name', $real_name);
                $success = '个人信息更新成功';
                $user = Database::fetch(
                    "SELECT id, username, real_name, id_card, phone, email, is_admin, status, created_at FROM users WHERE id = ?",
                    [$user_id]
                );
            }
            break;

        case 'add_passenger':
            $name = trim($_POST['name'] ?? '');
            $id_card = trim($_POST['id_card'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $relation = trim($_POST['relation'] ?? '本人');
            $is_default = isset($_POST['is_default']) ? 1 : 0;

            if (empty($name)) {
                $errors['passenger_name'] = '乘客姓名不能为空';
            }

            if (empty($id_card)) {
                $errors['passenger_id_card'] = '身份证号不能为空';
            } elseif (!preg_match('/^[1-9]\d{5}(18|19|20)\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])\d{3}[\dXx]$/', $id_card)) {
                $errors['passenger_id_card'] = '身份证号格式不正确';
            }

            if (!empty($phone) && !preg_match('/^1[3-9]\d{9}$/', $phone)) {
                $errors['passenger_phone'] = '手机号格式不正确';
            }

            if (empty($errors)) {
                if ($is_default) {
                    Database::execute("UPDATE passengers SET is_default = 0 WHERE user_id = ?", [$user_id]);
                }
                Database::execute(
                    "INSERT INTO passengers (user_id, name, id_card, phone, relation, is_default) VALUES (?, ?, ?, ?, ?, ?)",
                    [$user_id, $name, $id_card, $phone, $relation, $is_default]
                );
                $success = '乘客添加成功';
                $passengers = Database::fetchAll(
                    "SELECT * FROM passengers WHERE user_id = ? ORDER BY is_default DESC, created_at DESC",
                    [$user_id]
                );
            }
            break;

        case 'edit_passenger':
            $passenger_id = (int)($_POST['passenger_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $id_card = trim($_POST['id_card'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $relation = trim($_POST['relation'] ?? '本人');
            $is_default = isset($_POST['is_default']) ? 1 : 0;

            if (empty($name)) {
                $errors['passenger_name'] = '乘客姓名不能为空';
            }

            if (empty($id_card)) {
                $errors['passenger_id_card'] = '身份证号不能为空';
            } elseif (!preg_match('/^[1-9]\d{5}(18|19|20)\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])\d{3}[\dXx]$/', $id_card)) {
                $errors['passenger_id_card'] = '身份证号格式不正确';
            }

            if (!empty($phone) && !preg_match('/^1[3-9]\d{9}$/', $phone)) {
                $errors['passenger_phone'] = '手机号格式不正确';
            }

            if (empty($errors)) {
                if ($is_default) {
                    Database::execute("UPDATE passengers SET is_default = 0 WHERE user_id = ?", [$user_id]);
                }
                Database::execute(
                    "UPDATE passengers SET name = ?, id_card = ?, phone = ?, relation = ?, is_default = ? WHERE id = ? AND user_id = ?",
                    [$name, $id_card, $phone, $relation, $is_default, $passenger_id, $user_id]
                );
                $success = '乘客信息更新成功';
                $passengers = Database::fetchAll(
                    "SELECT * FROM passengers WHERE user_id = ? ORDER BY is_default DESC, created_at DESC",
                    [$user_id]
                );
            }
            break;

        case 'delete_passenger':
            $passenger_id = (int)($_POST['passenger_id'] ?? 0);
            Database::execute("DELETE FROM passengers WHERE id = ? AND user_id = ?", [$passenger_id, $user_id]);
            $success = '乘客信息已删除';
            $passengers = Database::fetchAll(
                "SELECT * FROM passengers WHERE user_id = ? ORDER BY is_default DESC, created_at DESC",
                [$user_id]
            );
            break;

        case 'set_default_passenger':
            $passenger_id = (int)($_POST['passenger_id'] ?? 0);
            Database::execute("UPDATE passengers SET is_default = 0 WHERE user_id = ?", [$user_id]);
            Database::execute("UPDATE passengers SET is_default = 1 WHERE id = ? AND user_id = ?", [$passenger_id, $user_id]);
            $success = '已设置为默认乘客';
            $passengers = Database::fetchAll(
                "SELECT * FROM passengers WHERE user_id = ? ORDER BY is_default DESC, created_at DESC",
                [$user_id]
            );
            break;

        case 'update_password':
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';

            if (empty($current_password) || !password_verify($current_password, $user['password'])) {
                $errors['current_password'] = '当前密码错误';
            }

            if (strlen($new_password) < 6) {
                $errors['new_password'] = '新密码至少6位';
            }

            if ($new_password !== $confirm_password) {
                $errors['confirm_password'] = '两次密码不一致';
            }

            if (empty($errors)) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                Database::execute("UPDATE users SET password = ? WHERE id = ?", [$hashed_password, $user_id]);
                $success = '密码修改成功';
            }
            break;

        case 'add_address':
            $receiver_name = trim($_POST['receiver_name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $province = trim($_POST['province'] ?? '');
            $city = trim($_POST['city'] ?? '');
            $district = trim($_POST['district'] ?? '');
            $detail_address = trim($_POST['detail_address'] ?? '');
            $postal_code = trim($_POST['postal_code'] ?? '');
            $is_default = isset($_POST['is_default']) ? 1 : 0;

            if (empty($receiver_name)) {
                $errors['receiver_name'] = '收货人姓名不能为空';
            }

            if (empty($phone)) {
                $errors['address_phone'] = '联系电话不能为空';
            } elseif (!preg_match('/^1[3-9]\d{9}$/', $phone)) {
                $errors['address_phone'] = '手机号格式不正确';
            }

            if (empty($province) || empty($city) || empty($detail_address)) {
                $errors['address'] = '请填写完整的收货地址';
            }

            if (empty($errors)) {
                if ($is_default) {
                    Database::execute("UPDATE user_addresses SET is_default = 0 WHERE user_id = ?", [$user_id]);
                }
                Database::execute(
                    "INSERT INTO user_addresses (user_id, receiver_name, phone, province, city, district, detail_address, postal_code, is_default) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [$user_id, $receiver_name, $phone, $province, $city, $district, $detail_address, $postal_code, $is_default]
                );
                $success = '收货地址添加成功';
                $addresses = Database::fetchAll(
                    "SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC",
                    [$user_id]
                );
            }
            break;

        case 'delete_address':
            $address_id = (int)($_POST['address_id'] ?? 0);
            Database::execute("DELETE FROM user_addresses WHERE id = ? AND user_id = ?", [$address_id, $user_id]);
            $success = '收货地址已删除';
            $addresses = Database::fetchAll(
                "SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC",
                [$user_id]
            );
            break;
    }
}

function maskIdCard(string $id_card): string
{
    if (strlen($id_card) === 18) {
        return substr($id_card, 0, 6) . '********' . substr($id_card, -4);
    }
    return $id_card;
}

function getRelationName(string $relation): string
{
    $relations = [
        '本人' => '本人',
        '父母' => '父母',
        '子女' => '子女',
        '配偶' => '配偶',
        '朋友' => '朋友',
        '其他' => '其他'
    ];
    return $relations[$relation] ?? $relation;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>个人信息 - 火车票预订系统</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .profile-page {
            padding-top: 100px;
            padding-bottom: 60px;
            min-height: 100vh;
            background: var(--color-light-gray);
        }

        .profile-container {
            max-width: 900px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .profile-header {
            margin-bottom: 32px;
        }

        .profile-title {
            font-size: 32px;
            font-weight: 600;
            color: var(--color-black);
        }

        .profile-subtitle {
            color: var(--color-gray);
            margin-top: 8px;
        }

        .profile-section {
            background: var(--color-white);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-card);
            margin-bottom: 24px;
            overflow: hidden;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 24px;
            border-bottom: 1px solid #f0f0f0;
            background: #fafafa;
        }

        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--color-black);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title-icon {
            font-size: 20px;
        }

        .section-body {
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
            gap: 6px;
        }

        .info-item.full-width {
            grid-column: 1 / -1;
        }

        .info-label {
            font-size: 13px;
            color: var(--color-gray);
            text-transform: uppercase;
            letter-spacing: 0.02em;
        }

        .info-value {
            font-size: 16px;
            color: var(--color-black);
            font-weight: 500;
        }

        .verification-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: var(--border-radius-full);
            font-size: 13px;
            font-weight: 500;
        }

        .verification-verified {
            background: rgba(52, 199, 89, 0.12);
            color: var(--color-green);
        }

        .verification-unverified {
            background: rgba(255, 149, 0, 0.12);
            color: var(--color-orange);
        }

        .passenger-table {
            width: 100%;
        }

        .passenger-table th {
            background: #f5f5f7;
            padding: 14px 16px;
            text-align: left;
            font-weight: 600;
            color: var(--color-black);
            font-size: 13px;
        }

        .passenger-table td {
            padding: 16px;
            border-bottom: 1px solid #f5f5f7;
        }

        .passenger-name {
            font-weight: 600;
            color: var(--color-black);
        }

        .passenger-id-card {
            font-family: monospace;
            color: var(--color-gray);
            font-size: 14px;
        }

        .passenger-phone {
            color: var(--color-gray);
        }

        .passenger-relation {
            display: inline-block;
            padding: 2px 10px;
            background: var(--color-light-gray);
            border-radius: var(--border-radius-full);
            font-size: 12px;
            color: var(--color-black);
        }

        .default-badge {
            display: inline-flex;
            align-items: center;
            padding: 2px 10px;
            background: var(--color-blue);
            color: var(--color-white);
            border-radius: var(--border-radius-full);
            font-size: 12px;
            font-weight: 500;
        }

        .passenger-actions {
            display: flex;
            gap: 8px;
        }

        .passenger-actions .btn {
            padding: 6px 12px;
            font-size: 13px;
            min-width: auto;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
        }

        .stat-card {
            background: var(--color-light-gray);
            border-radius: var(--border-radius-md);
            padding: 20px;
            text-align: center;
        }

        .stat-card-value {
            font-size: 28px;
            font-weight: 700;
            color: var(--color-blue);
        }

        .stat-card-label {
            font-size: 13px;
            color: var(--color-gray);
            margin-top: 4px;
        }

        .stat-card.pending .stat-card-value {
            color: var(--color-orange);
        }

        .stat-card.paid .stat-card-value {
            color: var(--color-green);
        }

        .stat-card.refunded .stat-card-value {
            color: var(--color-red);
        }

        .address-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .address-card {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 16px 20px;
            background: var(--color-light-gray);
            border-radius: var(--border-radius-md);
        }

        .address-info {
            flex: 1;
        }

        .address-receiver {
            font-weight: 600;
            color: var(--color-black);
            margin-bottom: 4px;
        }

        .address-phone {
            color: var(--color-gray);
            font-size: 14px;
            margin-bottom: 6px;
        }

        .address-detail {
            color: var(--color-black);
            font-size: 14px;
        }

        .address-default {
            display: inline-block;
            padding: 2px 10px;
            background: var(--color-blue);
            color: var(--color-white);
            border-radius: var(--border-radius-full);
            font-size: 12px;
            font-weight: 500;
            margin-left: 8px;
        }

        .address-actions {
            display: flex;
            gap: 8px;
        }

        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            padding: 20px;
        }

        .modal {
            background: var(--color-white);
            border-radius: var(--border-radius-lg);
            width: 100%;
            max-width: 480px;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            padding: 20px 24px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-title {
            font-size: 18px;
            font-weight: 600;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: var(--color-gray);
            padding: 0;
            line-height: 1;
        }

        .modal-close:hover {
            color: var(--color-black);
        }

        .modal-body {
            padding: 24px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .form-row.three-col {
            grid-template-columns: 1fr 1fr 1fr;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 8px;
        }

        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .checkbox-group label {
            font-size: 14px;
            color: var(--color-black);
            cursor: pointer;
        }

        .btn-group {
            display: flex;
            gap: 12px;
            margin-top: 24px;
        }

        .btn-group .btn {
            flex: 1;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--color-gray);
        }

        .empty-state-icon {
            font-size: 48px;
            margin-bottom: 12px;
        }

        .empty-state-text {
            font-size: 15px;
            margin-bottom: 16px;
        }

        .password-section {
            max-width: 400px;
        }

        @media (max-width: 768px) {
            .info-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .passenger-table {
                display: block;
                overflow-x: auto;
            }

            .form-row, .form-row.three-col {
                grid-template-columns: 1fr;
            }

            .modal {
                max-width: 100%;
                margin: 0;
                border-radius: var(--border-radius-lg) var(--border-radius-lg) 0 0;
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
            }

            .modal-overlay {
                align-items: flex-end;
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <a href="index.php" class="navbar-logo">火车票预订</a>
            <div class="navbar-links">
                <a href="index.php">首页</a>
                <a href="search.php">查询车票</a>
                <a href="orders.php">我的订单</a>
                <a href="profile.php" class="active">个人信息</a>
                <?php if (is_admin()): ?>
                    <a href="admin/index.php">管理后台</a>
                <?php endif; ?>
                <a href="logout.php">退出</a>
            </div>
        </div>
    </nav>

    <?php if ($success): ?>
        <div class="flash flash-success" style="top: 70px;"><?php echo h($success); ?></div>
    <?php endif; ?>

    <main class="profile-page">
        <div class="profile-container">
            <div class="profile-header">
                <h1 class="profile-title">个人信息</h1>
                <p class="profile-subtitle">管理您的账户信息、乘客信息和收货地址</p>
            </div>

            <div class="profile-section">
                <div class="section-header">
                    <div class="section-title">
                        <span class="section-title-icon">👤</span>
                        用户基础信息
                    </div>
                    <button class="btn btn-outline btn-small" onclick="openModal('editProfileModal')">编辑资料</button>
                </div>
                <div class="section-body">
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">用户名 / 账号</span>
                            <span class="info-value"><?php echo h($user['username']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">真实姓名</span>
                            <span class="info-value"><?php echo h($user['real_name'] ?: '未填写'); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">手机号码</span>
                            <span class="info-value"><?php echo h($user['phone'] ?: '未绑定'); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">邮箱</span>
                            <span class="info-value"><?php echo h($user['email'] ?: '未填写'); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">注册时间</span>
                            <span class="info-value"><?php echo h(date('Y-m-d H:i', strtotime($user['created_at']))); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">实名认证状态</span>
                            <span class="info-value">
                                <?php if (!empty($user['id_card'])): ?>
                                    <span class="verification-status verification-verified">✓ 已认证</span>
                                <?php else: ?>
                                    <span class="verification-status verification-unverified">未认证</span>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="profile-section">
                <div class="section-header">
                    <div class="section-title">
                        <span class="section-title-icon">👥</span>
                        乘客身份信息
                    </div>
                    <button class="btn btn-primary btn-small" onclick="openModal('addPassengerModal')">新增乘客</button>
                </div>
                <div class="section-body">
                    <?php if (empty($passengers)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">🎫</div>
                            <p class="empty-state-text">暂无乘客信息，请添加常用乘客方便购票</p>
                            <button class="btn btn-primary" onclick="openModal('addPassengerModal')">添加乘客</button>
                        </div>
                    <?php else: ?>
                        <table class="passenger-table">
                            <thead>
                                <tr>
                                    <th>乘客姓名</th>
                                    <th>身份证号</th>
                                    <th>联系电话</th>
                                    <th>与本人关系</th>
                                    <th>默认</th>
                                    <th>操作</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($passengers as $p): ?>
                                    <tr>
                                        <td>
                                            <span class="passenger-name"><?php echo h($p['name']); ?></span>
                                        </td>
                                        <td>
                                            <span class="passenger-id-card"><?php echo h(maskIdCard($p['id_card'])); ?></span>
                                        </td>
                                        <td>
                                            <span class="passenger-phone"><?php echo h($p['phone'] ?: '-'); ?></span>
                                        </td>
                                        <td>
                                            <span class="passenger-relation"><?php echo h(getRelationName($p['relation'])); ?></span>
                                        </td>
                                        <td>
                                            <?php if ($p['is_default']): ?>
                                                <span class="default-badge">默认</span>
                                            <?php else: ?>
                                                <form method="post" style="display:inline;">
                                                    <?php echo CSRF::getField(); ?>
                                                    <input type="hidden" name="action" value="set_default_passenger">
                                                    <input type="hidden" name="passenger_id" value="<?php echo (int)$p['id']; ?>">
                                                    <button type="submit" class="btn btn-text btn-small">设为默认</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="passenger-actions">
                                                <button class="btn btn-outline btn-small"
                                                        onclick='editPassenger(<?php echo json_encode($p); ?>)'>编辑</button>
                                                <form method="post" style="display:inline;"
                                                      onsubmit="return confirm('确定要删除该乘客信息吗？')">
                                                    <?php echo CSRF::getField(); ?>
                                                    <input type="hidden" name="action" value="delete_passenger">
                                                    <input type="hidden" name="passenger_id" value="<?php echo (int)$p['id']; ?>">
                                                    <button type="submit" class="btn btn-danger btn-small">删除</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <div class="profile-section">
                <div class="section-header">
                    <div class="section-title">
                        <span class="section-title-icon">📊</span>
                        订单统计
                    </div>
                </div>
                <div class="section-body">
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-card-value"><?php echo (int)$order_stats['total_orders']; ?></div>
                            <div class="stat-card-label">全部订单</div>
                        </div>
                        <div class="stat-card pending">
                            <div class="stat-card-value"><?php echo (int)$order_stats['pending_orders']; ?></div>
                            <div class="stat-card-label">待支付</div>
                        </div>
                        <div class="stat-card paid">
                            <div class="stat-card-value"><?php echo (int)$order_stats['paid_orders']; ?></div>
                            <div class="stat-card-label">已完成</div>
                        </div>
                        <div class="stat-card refunded">
                            <div class="stat-card-value"><?php echo (int)$order_stats['refunded_orders']; ?></div>
                            <div class="stat-card-label">已退票</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="profile-section">
                <div class="section-header">
                    <div class="section-title">
                        <span class="section-title-icon">🔐</span>
                        账号安全
                    </div>
                </div>
                <div class="section-body">
                    <button class="btn btn-outline" onclick="openModal('passwordModal')">修改密码</button>
                </div>
            </div>

            <div class="profile-section">
                <div class="section-header">
                    <div class="section-title">
                        <span class="section-title-icon">📦</span>
                        收货地址
                    </div>
                    <button class="btn btn-primary btn-small" onclick="openModal('addAddressModal')">新增地址</button>
                </div>
                <div class="section-body">
                    <?php if (empty($addresses)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">📍</div>
                            <p class="empty-state-text">暂无收货地址，添加地址可方便收取车票</p>
                            <button class="btn btn-primary" onclick="openModal('addAddressModal')">添加地址</button>
                        </div>
                    <?php else: ?>
                        <div class="address-list">
                            <?php foreach ($addresses as $addr): ?>
                                <div class="address-card">
                                    <div class="address-info">
                                        <div class="address-receiver">
                                            <?php echo h($addr['receiver_name']); ?>
                                            <?php if ($addr['is_default']): ?>
                                                <span class="address-default">默认</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="address-phone"><?php echo h($addr['phone']); ?></div>
                                        <div class="address-detail">
                                            <?php echo h($addr['province'] . ' ' . $addr['city'] . ' ' . ($addr['district'] ?? '') . ' ' . $addr['detail_address']); ?>
                                            <?php if ($addr['postal_code']): ?>
                                                （<?php echo h($addr['postal_code']); ?>）
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="address-actions">
                                        <form method="post"
                                              onsubmit="return confirm('确定要删除该收货地址吗？')">
                                            <?php echo CSRF::getField(); ?>
                                            <input type="hidden" name="action" value="delete_address">
                                            <input type="hidden" name="address_id" value="<?php echo (int)$addr['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-small">删除</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div style="text-align: center; margin-top: 40px;">
                <a href="logout.php" class="btn btn-danger"
                   onclick="return confirm('确定要退出登录吗？')">退出登录</a>
            </div>
        </div>
    </main>

    <div id="editProfileModal" class="modal-overlay" style="display: none;">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">编辑个人资料</h3>
                <button class="modal-close" onclick="closeModal('editProfileModal')">&times;</button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <?php echo CSRF::getField(); ?>
                    <input type="hidden" name="action" value="update_profile">

                    <div class="form-group">
                        <label class="form-label">真实姓名</label>
                        <input type="text" name="real_name" class="form-input"
                               value="<?php echo h($user['real_name'] ?? ''); ?>"
                               placeholder="请输入真实姓名" required>
                        <?php if (isset($errors['real_name']) && $action === 'update_profile'): ?>
                            <div class="form-error"><?php echo h($errors['real_name']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">手机号码</label>
                        <input type="tel" name="phone" class="form-input"
                               value="<?php echo h($user['phone'] ?? ''); ?>"
                               placeholder="请输入手机号">
                        <?php if (isset($errors['phone']) && $action === 'update_profile'): ?>
                            <div class="form-error"><?php echo h($errors['phone']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">邮箱</label>
                        <input type="email" name="email" class="form-input"
                               value="<?php echo h($user['email'] ?? ''); ?>"
                               placeholder="请输入邮箱">
                        <?php if (isset($errors['email']) && $action === 'update_profile'): ?>
                            <div class="form-error"><?php echo h($errors['email']); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="modal-body" style="border-top: 1px solid #f0f0f0; padding-top: 20px;">
                    <div class="btn-group">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('editProfileModal')">取消</button>
                        <button type="submit" class="btn btn-primary">保存</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div id="addPassengerModal" class="modal-overlay" style="display: none;">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">新增乘客</h3>
                <button class="modal-close" onclick="closeModal('addPassengerModal')">&times;</button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <?php echo CSRF::getField(); ?>
                    <input type="hidden" name="action" value="add_passenger">

                    <div class="form-group">
                        <label class="form-label">乘客姓名</label>
                        <input type="text" name="name" class="form-input"
                               placeholder="请输入乘客真实姓名" required>
                        <?php if (isset($errors['passenger_name']) && $action === 'add_passenger'): ?>
                            <div class="form-error"><?php echo h($errors['passenger_name']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">身份证号</label>
                        <input type="text" name="id_card" class="form-input"
                               placeholder="请输入18位身份证号" maxlength="18" required>
                        <?php if (isset($errors['passenger_id_card']) && $action === 'add_passenger'): ?>
                            <div class="form-error"><?php echo h($errors['passenger_id_card']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">联系电话</label>
                        <input type="tel" name="phone" class="form-input"
                               placeholder="请输入手机号">
                        <?php if (isset($errors['passenger_phone']) && $action === 'add_passenger'): ?>
                            <div class="form-error"><?php echo h($errors['passenger_phone']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">与本人关系</label>
                        <select name="relation" class="form-input">
                            <option value="本人">本人</option>
                            <option value="父母">父母</option>
                            <option value="子女">子女</option>
                            <option value="配偶">配偶</option>
                            <option value="朋友">朋友</option>
                            <option value="其他">其他</option>
                        </select>
                    </div>

                    <div class="checkbox-group">
                        <input type="checkbox" name="is_default" id="is_default_new" value="1">
                        <label for="is_default_new">设为默认乘客（购票时自动填充）</label>
                    </div>
                </div>
                <div class="modal-body" style="border-top: 1px solid #f0f0f0; padding-top: 20px;">
                    <div class="btn-group">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('addPassengerModal')">取消</button>
                        <button type="submit" class="btn btn-primary">添加</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div id="editPassengerModal" class="modal-overlay" style="display: none;">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">编辑乘客</h3>
                <button class="modal-close" onclick="closeModal('editPassengerModal')">&times;</button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <?php echo CSRF::getField(); ?>
                    <input type="hidden" name="action" value="edit_passenger">
                    <input type="hidden" name="passenger_id" id="edit_passenger_id">

                    <div class="form-group">
                        <label class="form-label">乘客姓名</label>
                        <input type="text" name="name" id="edit_passenger_name" class="form-input"
                               placeholder="请输入乘客真实姓名" required>
                        <?php if (isset($errors['passenger_name']) && $action === 'edit_passenger'): ?>
                            <div class="form-error"><?php echo h($errors['passenger_name']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">身份证号</label>
                        <input type="text" name="id_card" id="edit_passenger_id_card" class="form-input"
                               placeholder="请输入18位身份证号" maxlength="18" required>
                        <?php if (isset($errors['passenger_id_card']) && $action === 'edit_passenger'): ?>
                            <div class="form-error"><?php echo h($errors['passenger_id_card']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">联系电话</label>
                        <input type="tel" name="phone" id="edit_passenger_phone" class="form-input"
                               placeholder="请输入手机号">
                        <?php if (isset($errors['passenger_phone']) && $action === 'edit_passenger'): ?>
                            <div class="form-error"><?php echo h($errors['passenger_phone']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">与本人关系</label>
                        <select name="relation" id="edit_passenger_relation" class="form-input">
                            <option value="本人">本人</option>
                            <option value="父母">父母</option>
                            <option value="子女">子女</option>
                            <option value="配偶">配偶</option>
                            <option value="朋友">朋友</option>
                            <option value="其他">其他</option>
                        </select>
                    </div>

                    <div class="checkbox-group">
                        <input type="checkbox" name="is_default" id="edit_passenger_default" value="1">
                        <label for="edit_passenger_default">设为默认乘客（购票时自动填充）</label>
                    </div>
                </div>
                <div class="modal-body" style="border-top: 1px solid #f0f0f0; padding-top: 20px;">
                    <div class="btn-group">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('editPassengerModal')">取消</button>
                        <button type="submit" class="btn btn-primary">保存</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div id="passwordModal" class="modal-overlay" style="display: none;">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">修改密码</h3>
                <button class="modal-close" onclick="closeModal('passwordModal')">&times;</button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <?php echo CSRF::getField(); ?>
                    <input type="hidden" name="action" value="update_password">

                    <div class="form-group">
                        <label class="form-label">当前密码</label>
                        <input type="password" name="current_password" class="form-input"
                               placeholder="请输入当前密码" required>
                        <?php if (isset($errors['current_password']) && $action === 'update_password'): ?>
                            <div class="form-error"><?php echo h($errors['current_password']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">新密码</label>
                        <input type="password" name="new_password" class="form-input"
                               placeholder="请输入新密码（至少6位）" required>
                        <?php if (isset($errors['new_password']) && $action === 'update_password'): ?>
                            <div class="form-error"><?php echo h($errors['new_password']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">确认新密码</label>
                        <input type="password" name="confirm_password" class="form-input"
                               placeholder="请再次输入新密码" required>
                        <?php if (isset($errors['confirm_password']) && $action === 'update_password'): ?>
                            <div class="form-error"><?php echo h($errors['confirm_password']); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="modal-body" style="border-top: 1px solid #f0f0f0; padding-top: 20px;">
                    <div class="btn-group">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('passwordModal')">取消</button>
                        <button type="submit" class="btn btn-primary">修改</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div id="addAddressModal" class="modal-overlay" style="display: none;">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">新增收货地址</h3>
                <button class="modal-close" onclick="closeModal('addAddressModal')">&times;</button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <?php echo CSRF::getField(); ?>
                    <input type="hidden" name="action" value="add_address">

                    <div class="form-group">
                        <label class="form-label">收货人姓名</label>
                        <input type="text" name="receiver_name" class="form-input"
                               placeholder="请输入收货人姓名" required>
                        <?php if (isset($errors['receiver_name']) && $action === 'add_address'): ?>
                            <div class="form-error"><?php echo h($errors['receiver_name']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">联系电话</label>
                        <input type="tel" name="phone" class="form-input"
                               placeholder="请输入手机号" required>
                        <?php if (isset($errors['address_phone']) && $action === 'add_address'): ?>
                            <div class="form-error"><?php echo h($errors['address_phone']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-row three-col">
                        <div class="form-group">
                            <label class="form-label">省份</label>
                            <input type="text" name="province" class="form-input"
                                   placeholder="省/市" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">城市</label>
                            <input type="text" name="city" class="form-input"
                                   placeholder="市/区" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">区县</label>
                            <input type="text" name="district" class="form-input"
                                   placeholder="区">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">详细地址</label>
                        <input type="text" name="detail_address" class="form-input"
                               placeholder="街道、门牌号等" required>
                        <?php if (isset($errors['address']) && $action === 'add_address'): ?>
                            <div class="form-error"><?php echo h($errors['address']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">邮政编码（可选）</label>
                        <input type="text" name="postal_code" class="form-input"
                               placeholder="请输入邮政编码" maxlength="10">
                    </div>

                    <div class="checkbox-group">
                        <input type="checkbox" name="is_default" id="is_default_addr" value="1">
                        <label for="is_default_addr">设为默认地址</label>
                    </div>
                </div>
                <div class="modal-body" style="border-top: 1px solid #f0f0f0; padding-top: 20px;">
                    <div class="btn-group">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('addAddressModal')">取消</button>
                        <button type="submit" class="btn btn-primary">添加</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <footer class="footer">
        <div class="container">
            <p class="footer-content">&copy; 2026 火车票购买系统</p>
        </div>
    </footer>

    <script>
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            document.body.style.overflow = '';
        }

        document.querySelectorAll('.modal-overlay').forEach(function(overlay) {
            overlay.addEventListener('click', function(e) {
                if (e.target === overlay) {
                    overlay.style.display = 'none';
                    document.body.style.overflow = '';
                }
            });
        });

        function editPassenger(passenger) {
            document.getElementById('edit_passenger_id').value = passenger.id;
            document.getElementById('edit_passenger_name').value = passenger.name;
            document.getElementById('edit_passenger_id_card').value = passenger.id_card;
            document.getElementById('edit_passenger_phone').value = passenger.phone || '';
            document.getElementById('edit_passenger_relation').value = passenger.relation || '本人';
            document.getElementById('edit_passenger_default').checked = passenger.is_default == 1;
            openModal('editPassengerModal');
        }

        <?php if (!empty($errors) || $success): ?>
        window.addEventListener('load', function() {
            <?php if ($action === 'update_profile' && !empty($errors)): ?>
            openModal('editProfileModal');
            <?php elseif ($action === 'add_passenger' && !empty($errors)): ?>
            openModal('addPassengerModal');
            <?php elseif ($action === 'edit_passenger' && !empty($errors)): ?>
            openModal('editPassengerModal');
            <?php elseif ($action === 'update_password' && !empty($errors)): ?>
            openModal('passwordModal');
            <?php elseif ($action === 'add_address' && !empty($errors)): ?>
            openModal('addAddressModal');
            <?php endif; ?>
        });
        <?php endif; ?>
    </script>
</body>
</html>
