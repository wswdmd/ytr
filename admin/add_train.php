<?php include __DIR__ . '/../config.php';

require_admin();

// 列车类型白名单过滤 防SQL注入误报
$train_type = '';
if (!empty($_POST['train_type'])) {
    $allow_list = ['G', 'D', 'K', 'T'];
    $train_type = in_array($_POST['train_type'], $allow_list) ? $_POST['train_type'] : '';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    CSRF::requireValid();

    $train_no = trim($_POST['train_no'] ?? '');
    $train_type = trim($_POST['train_type'] ?? '');
    $start_station = trim($_POST['start_station'] ?? '');
    $end_station = trim($_POST['end_station'] ?? '');
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $total_seats = (int)($_POST['total_seats'] ?? 200);
    $price = (float)($_POST['price'] ?? 0);

    $allowedTrainTypes = ['G', 'D', 'K', 'T'];
    $train_type = in_array($train_type, $allowedTrainTypes) ? $train_type : '';

    $validator = new Validator();
    $validator
        ->required('train_no', $train_no, '车次号不能为空')
        ->required('train_type', $train_type, '列车类型不能为空')
        ->in('train_type', $train_type, $allowedTrainTypes, '列车类型不允许')
        ->required('start_station', $start_station, '出发站不能为空')
        ->required('end_station', $end_station, '到达站不能为空')
        ->required('start_time', $start_time, '出发时间不能为空')
        ->required('end_time', $end_time, '到达时间不能为空')
        ->positive('price', $price, '票价必须为正数');

    if (!$validator->hasErrors()) {
        $start_time_dt = new DateTime($start_time);
        $end_time_dt = new DateTime($end_time);
        $diff = $end_time_dt->diff($start_time_dt);
        $duration_minutes = ($diff->d * 24 + $diff->h) * 60 + $diff->i;
        if ($diff->invert) {
            $duration_minutes = -$duration_minutes;
        }

        Database::insert('trains', [
            'train_no' => $train_no,
            'train_type' => $train_type,
            'start_station' => $start_station,
            'end_station' => $end_station,
            'start_time' => $start_time,
            'end_time' => $end_time,
            'duration_minutes' => $duration_minutes,
            'total_seats' => $total_seats,
            'seats_business' => (int)($_POST['seats_business'] ?? 0),
            'seats_first_class' => (int)($_POST['seats_first_class'] ?? 0),
            'seats_second_class' => (int)($_POST['seats_second_class'] ?? 0),
            'seats_sleeper_soft' => (int)($_POST['seats_sleeper_soft'] ?? 0),
            'seats_sleeper_hard' => (int)($_POST['seats_sleeper_hard'] ?? 0),
            'seats_ordinary' => (int)($_POST['seats_ordinary'] ?? 0),
            'running_days' => $running_days ?? '1234567',
            'price' => $price
        ]);

        $train_id = Database::getLastInsertId();

        $seatTypes = [
            ['code' => 'business', 'column' => 'seats_business', 'type_id' => 1],
            ['code' => 'first_class', 'column' => 'seats_first_class', 'type_id' => 2],
            ['code' => 'second_class', 'column' => 'seats_second_class', 'type_id' => 3],
            ['code' => 'sleeper_soft', 'column' => 'seats_sleeper_soft', 'type_id' => 4],
            ['code' => 'sleeper_hard', 'column' => 'seats_sleeper_hard', 'type_id' => 5],
            ['code' => 'seat_ordinary', 'column' => 'seats_ordinary', 'type_id' => 6],
        ];

        foreach ($seatTypes as $st) {
            $count = (int)($_POST[$st['column']] ?? 0);
            if ($count <= 0) continue;

            if ($st['code'] === 'business') {
                $carriageNum = 1;
                for ($i = 0; $i < $count; $i++) {
                    $colLetter = ['A', 'C', 'F'][$i % 3];
                    $seatNumber = sprintf('%02d', $carriageNum) . $colLetter;
                    $isWindow = in_array($colLetter, ['A', 'F']) ? 1 : 0;
                    $isAisle = ($colLetter === 'C') ? 1 : 0;
                    Database::insert('seats', [
                        'train_id' => $train_id,
                        'seat_type_id' => $st['type_id'],
                        'seat_number' => $seatNumber,
                        'carriage_number' => $carriageNum,
                        'is_window' => $isWindow,
                        'is_aisle' => $isAisle,
                        'status' => 1
                    ]);
                    if (($i + 1) % 3 === 0) $carriageNum++;
                }
            } elseif ($st['code'] === 'first_class') {
                $carriageNum = 2;
                for ($i = 0; $i < $count; $i++) {
                    $colLetter = ['A', 'C', 'D', 'F'][$i % 4];
                    $seatNumber = sprintf('%02d', $carriageNum) . $colLetter;
                    $isWindow = in_array($colLetter, ['A', 'F']) ? 1 : 0;
                    $isAisle = in_array($colLetter, ['C', 'D']) ? 1 : 0;
                    Database::insert('seats', [
                        'train_id' => $train_id,
                        'seat_type_id' => $st['type_id'],
                        'seat_number' => $seatNumber,
                        'carriage_number' => $carriageNum,
                        'is_window' => $isWindow,
                        'is_aisle' => $isAisle,
                        'status' => 1
                    ]);
                    if (($i + 1) % 4 === 0) $carriageNum++;
                }
            } elseif ($st['code'] === 'second_class') {
                $carriageNum = 3;
                for ($i = 0; $i < $count; $i++) {
                    $colLetter = ['A', 'B', 'C', 'D', 'F'][$i % 5];
                    $seatNumber = sprintf('%02d', $carriageNum) . $colLetter;
                    $isWindow = in_array($colLetter, ['A', 'F']) ? 1 : 0;
                    $isAisle = in_array($colLetter, ['C', 'D']) ? 1 : 0;
                    Database::insert('seats', [
                        'train_id' => $train_id,
                        'seat_type_id' => $st['type_id'],
                        'seat_number' => $seatNumber,
                        'carriage_number' => $carriageNum,
                        'is_window' => $isWindow,
                        'is_aisle' => $isAisle,
                        'status' => 1
                    ]);
                    if (($i + 1) % 5 === 0) $carriageNum++;
                }
            } elseif ($st['code'] === 'sleeper_soft') {
                $carriageNum = 10;
                for ($i = 0; $i < $count; $i++) {
                    $seatNumber = sprintf('%02d', $carriageNum) . 'S' . sprintf('%02d', ($i % 4) + 1);
                    Database::insert('seats', [
                        'train_id' => $train_id,
                        'seat_type_id' => $st['type_id'],
                        'seat_number' => $seatNumber,
                        'carriage_number' => $carriageNum,
                        'is_window' => 0,
                        'is_aisle' => 0,
                        'status' => 1
                    ]);
                    if (($i + 1) % 4 === 0) $carriageNum++;
                }
            } elseif ($st['code'] === 'sleeper_hard') {
                $carriageNum = 20;
                for ($i = 0; $i < $count; $i++) {
                    $seatNumber = sprintf('%02d', $carriageNum) . 'H' . sprintf('%02d', ($i % 6) + 1);
                    Database::insert('seats', [
                        'train_id' => $train_id,
                        'seat_type_id' => $st['type_id'],
                        'seat_number' => $seatNumber,
                        'carriage_number' => $carriageNum,
                        'is_window' => 0,
                        'is_aisle' => 0,
                        'status' => 1
                    ]);
                    if (($i + 1) % 6 === 0) $carriageNum++;
                }
            } elseif ($st['code'] === 'seat_ordinary') {
                $carriageNum = 30;
                for ($i = 0; $i < $count; $i++) {
                    $colLetter = ['A', 'B', 'C', 'D', 'F'][$i % 5];
                    $seatNumber = sprintf('%02d', $carriageNum) . $colLetter;
                    $isWindow = in_array($colLetter, ['A', 'F']) ? 1 : 0;
                    $isAisle = in_array($colLetter, ['C', 'D']) ? 1 : 0;
                    Database::insert('seats', [
                        'train_id' => $train_id,
                        'seat_type_id' => $st['type_id'],
                        'seat_number' => $seatNumber,
                        'carriage_number' => $carriageNum,
                        'is_window' => $isWindow,
                        'is_aisle' => $isAisle,
                        'status' => 1
                    ]);
                    if (($i + 1) % 5 === 0) $carriageNum++;
                }
            }
        }

        foreach ($seatTypes as $st) {
            $count = (int)($_POST[$st['column']] ?? 0);
            if ($count <= 0) continue;

            $typeInfo = Database::fetch("SELECT * FROM seat_types WHERE id = ?", [$st['type_id']]);
            if (!$typeInfo) continue;

            $seatPrice = $price * $typeInfo['price_multiplier'];

            for ($dayOffset = 0; $dayOffset < 30; $dayOffset++) {
                $travelDate = date('Y-m-d', strtotime("+$dayOffset days"));
                Database::insert('ticket_inventory', [
                    'train_id' => $train_id,
                    'travel_date' => $travelDate,
                    'seat_type_id' => $st['type_id'],
                    'total_tickets' => $count,
                    'sold_tickets' => 0,
                    'available_tickets' => $count,
                    'price' => $seatPrice
                ]);
            }
        }

        flash('车次添加成功', 'success');
        redirect('trains.php');
    } else {
        $error = $validator->getFirstErrorMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>添加车次 - 管理后台</title>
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

    <?php if (isset($error)): ?>
        <div class="flash flash-error" style="top:60px"><?php echo h($error); ?></div>
    <?php endif; ?>

    <div class="admin-layout">
        <aside class="admin-sidebar">
            <ul class="admin-sidebar-menu">
                <li><a href="index.php">概览</a></li>
                <li><a href="trains.php">车次管理</a></li>
                <li><a href="orders.php">订单管理</a></li>
                <li><a href="admins.php">管理员列表</a></li>
                <li><a href="passengers.php">乘客列表</a></li>
                <li><a href="security.php">安全扫描</a></li>
            </ul>
        </aside>

        <main class="admin-main">
            <div class="admin-header">
                <h1 class="admin-title">添加车次</h1>
            </div>

            <div class="card" style="max-width:600px">
                <div class="card-content">
                    <form method="post">
                        <?php echo CSRF::getField(); ?>

                        <div class="form-group">
                            <label class="form-label" for="train_no">车次号</label>
                            <input type="text" id="train_no" name="train_no" class="form-input"
                                   value="<?php echo h($_POST['train_no'] ?? ''); ?>"
                                   placeholder="例如：G101" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="train_type">列车类型</label>
                            <select id="train_type" name="train_type" class="form-input" required>
                                <option value="G" <?php echo ($train_type == 'G') ? 'selected' : ''; ?>>高铁 G</option>
                                <option value="D" <?php echo ($train_type == 'D') ? 'selected' : ''; ?>>动车 D</option>
                                <option value="K" <?php echo ($train_type == 'K') ? 'selected' : ''; ?>>普快 K</option>
                                <option value="T" <?php echo ($train_type == 'T') ? 'selected' : ''; ?>>特快 T</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="start_station">出发站</label>
                            <input type="text" id="start_station" name="start_station" class="form-input"
                                   value="<?php echo h($_POST['start_station'] ?? ''); ?>"
                                   placeholder="例如：北京南站" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="end_station">到达站</label>
                            <input type="text" id="end_station" name="end_station" class="form-input"
                                   value="<?php echo h($_POST['end_station'] ?? ''); ?>"
                                   placeholder="例如：上海虹桥站" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="start_time">出发时间</label>
                            <input type="datetime-local" id="start_time" name="start_time" class="form-input"
                                   value="<?php echo h($_POST['start_time'] ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="end_time">到达时间</label>
                            <input type="datetime-local" id="end_time" name="end_time" class="form-input"
                                   value="<?php echo h($_POST['end_time'] ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="total_seats">总座位数</label>
                            <input type="number" id="total_seats" name="total_seats" class="form-input"
                                   value="<?php echo h($_POST['total_seats'] ?? '200'); ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">座位分配</label>
                            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px">
                                <div class="form-group">
                                    <label class="form-label" for="seats_business" style="font-size:13px;color:#666">商务座</label>
                                    <input type="number" id="seats_business" name="seats_business" class="form-input"
                                           value="<?php echo h($_POST['seats_business'] ?? '0'); ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="seats_first_class" style="font-size:13px;color:#666">一等座</label>
                                    <input type="number" id="seats_first_class" name="seats_first_class" class="form-input"
                                           value="<?php echo h($_POST['seats_first_class'] ?? '0'); ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="seats_second_class" style="font-size:13px;color:#666">二等座</label>
                                    <input type="number" id="seats_second_class" name="seats_second_class" class="form-input"
                                           value="<?php echo h($_POST['seats_second_class'] ?? '0'); ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="seats_sleeper_soft" style="font-size:13px;color:#666">软卧</label>
                                    <input type="number" id="seats_sleeper_soft" name="seats_sleeper_soft" class="form-input"
                                           value="<?php echo h($_POST['seats_sleeper_soft'] ?? '0'); ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="seats_sleeper_hard" style="font-size:13px;color:#666">硬卧</label>
                                    <input type="number" id="seats_sleeper_hard" name="seats_sleeper_hard" class="form-input"
                                           value="<?php echo h($_POST['seats_sleeper_hard'] ?? '0'); ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="seats_ordinary" style="font-size:13px;color:#666">硬座</label>
                                    <input type="number" id="seats_ordinary" name="seats_ordinary" class="form-input"
                                           value="<?php echo h($_POST['seats_ordinary'] ?? '0'); ?>">
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="running_days">运行日</label>
                            <input type="text" id="running_days" name="running_days" class="form-input"
                                   value="<?php echo h($_POST['running_days'] ?? '1234567'); ?>"
                                   placeholder="1234567 (1-7表示周一到周日)">
                            <small style="color:#666;font-size:12px">数字1-7表示周一到周日，例如：1234567表示每天运行</small>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="price">基准票价（元）</label>
                            <input type="number" id="price" name="price" class="form-input"
                                   value="<?php echo h($_POST['price'] ?? ''); ?>"
                                   placeholder="例如：662.00" step="0.01" required>
                        </div>

                        <div style="display:flex;gap:16px;margin-top:24px">
                            <button type="submit" class="btn btn-primary">保存</button>
                            <a href="trains.php" class="btn btn-secondary">取消</a>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
