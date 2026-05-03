<?php include 'config.php';

require_login();

$train_id = isset($_POST['train_id']) ? (int)$_POST['train_id'] : (int)($_GET['id'] ?? 0);
$travel_date = $_POST['travel_date'] ?? $_GET['date'] ?? '';
$seat_type_param = $_POST['seat_type_id'] ?? $_GET['seat_type'] ?? '';

if (!$train_id || !$travel_date) {
    flash('参数错误：班次或日期不能为空', 'error');
    redirect('buy_new.php');
}

$seat_type_id = 0;
if (is_numeric($seat_type_param)) {
    $seat_type_id = (int)$seat_type_param;
} elseif (!empty($seat_type_param)) {
    $seat_type = Database::fetch(
        "SELECT id FROM seat_types WHERE type_code = ?",
        [$seat_type_param]
    );
    if ($seat_type) {
        $seat_type_id = (int)$seat_type['id'];
    }
}

$train = Database::fetch(
    "SELECT t.*,
     (t.total_seats - COALESCE(
        (SELECT COUNT(*) FROM orders o
         WHERE o.train_id = t.id
         AND o.travel_date = ?
         AND o.status = 'paid'), 0
     )) as available_seats
     FROM trains t WHERE t.id = ?",
    [$travel_date, $train_id]
);

if (!$train) {
    flash('车次不存在或已下架', 'error');
    redirect('search.php');
}

$inventoryList = Database::fetchAll(
    "SELECT ti.*, st.type_name, st.type_code, st.price_multiplier
     FROM ticket_inventory ti
     JOIN seat_types st ON ti.seat_type_id = st.id
     WHERE ti.train_id = ? AND ti.travel_date = ? AND ti.available_tickets > 0
     ORDER BY ti.price DESC",
    [$train_id, $travel_date]
);

$error = '';
$is_quick_buy = isset($_POST['quick_buy']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    CSRF::requireValid();

    $passenger_name = trim($_POST['passenger_name'] ?? '');
    $passenger_id_card = trim($_POST['passenger_id_card'] ?? '');
    $passenger_phone = trim($_POST['passenger_phone'] ?? '');
    $submit_seat_type_id = (int)($_POST['seat_type_id'] ?? 0);

    if (!$submit_seat_type_id) {
        $error = '请选择座位类型';
    } elseif (!$passenger_name) {
        $error = '乘车人姓名不能为空';
    } elseif (!$passenger_id_card) {
        $error = '身份证号不能为空';
    } elseif (!preg_match('/^[1-9]\d{5}(18|19|20)\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])\d{3}[\dXx]$/', $passenger_id_card)) {
        $error = '身份证号格式不正确';
    }

    if (!$error) {
        try {
            Database::beginTransaction();

            $inventory = Database::fetch(
                "SELECT ti.*, st.type_name, st.type_code
                 FROM ticket_inventory ti
                 JOIN seat_types st ON ti.seat_type_id = st.id
                 WHERE ti.train_id = ? AND ti.travel_date = ? AND ti.seat_type_id = ? AND ti.available_tickets > 0
                 FOR UPDATE",
                [$train_id, $travel_date, $submit_seat_type_id]
            );

            if (!$inventory) {
                throw new Exception('该座位类型暂无余票');
            }

            $availableSeatCount = Database::fetch(
                "SELECT COUNT(*) as cnt FROM seats WHERE train_id = ? AND seat_type_id = ? AND status = 1",
                [$train_id, $submit_seat_type_id]
            )['cnt'];

            if ($availableSeatCount == 0) {
                throw new Exception('座位分配失败：系统数据异常，请联系管理员处理');
            }

            $seat = Database::fetch(
                "SELECT s.*, st.type_name
                 FROM seats s
                 JOIN seat_types st ON s.seat_type_id = st.id
                 WHERE s.train_id = ? AND s.seat_type_id = ? AND s.status = 1
                 AND s.id NOT IN (
                     SELECT seat_id FROM orders
                     WHERE train_id = ? AND travel_date = ? AND status = 'paid' AND seat_id IS NOT NULL
                 )
                 LIMIT 1
                 FOR UPDATE",
                [$train_id, $submit_seat_type_id, $train_id, $travel_date]
            );

            if (!$seat) {
                throw new Exception('座位分配失败，请重试');
            }

            Database::update('seats', ['status' => SEAT_STATUS_OCCUPIED], 'id = :id', ['id' => $seat['id']]);

            Database::update('ticket_inventory',
                ['sold_tickets' => $inventory['sold_tickets'] + 1, 'available_tickets' => $inventory['available_tickets'] - 1],
                'id = :id', ['id' => $inventory['id']]
            );

            $order_number = 'ORD' . date('YmdHis') . rand(1000, 9999);

            Database::insert('orders', [
                'order_number' => $order_number,
                'user_id' => Session::getUserId(),
                'train_id' => $train_id,
                'travel_date' => $travel_date,
                'departure_station' => $train['start_station'],
                'arrival_station' => $train['end_station'],
                'passenger_name' => $passenger_name,
                'passenger_id_card' => $passenger_id_card,
                'passenger_phone' => $passenger_phone,
                'seat_id' => $seat['id'],
                'seat_number' => $seat['seat_number'],
                'seat_type' => $seat['type_name'],
                'price' => $inventory['price'],
                'status' => ORDER_STATUS_PAID,
                'payment_time' => date('Y-m-d H:i:s')
            ]);

            Database::commit();

            flash('购票成功！订单号：' . $order_number, 'success');
            redirect('orders.php');

        } catch (Exception $e) {
            Database::rollBack();
            $error = $e->getMessage();
        }
    }
}

$selectedSeatType = $seat_type_id;
$prefilled_name = $_POST['passenger_name'] ?? '';
$prefilled_id_card = $_POST['passenger_id_card'] ?? '';
$prefilled_phone = $_POST['passenger_phone'] ?? '';

$selectedInventory = null;
if ($selectedSeatType > 0 && !empty($inventoryList)) {
    foreach ($inventoryList as $inv) {
        if ($inv['seat_type_id'] == $selectedSeatType) {
            $selectedInventory = $inv;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>购票 - 火车票预订系统</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <a href="index.php" class="navbar-logo">火车票购买</a>
            <div class="navbar-links">
                <a href="index.php">首页</a>
                <a href="search.php">查询车票</a>
                <a href="orders.php">我的订单</a>
                <?php if (is_admin()): ?>
                    <a href="admin/index.php">管理后台</a>
                <?php endif; ?>
                <a href="logout.php">退出</a>
            </div>
        </div>
    </nav>

    <?php if ($error): ?>
        <div class="flash flash-error" style="top:60px"><?php echo h($error); ?></div>
    <?php endif; ?>

    <main class="page-content">
        <div class="container">
            <div class="train-info-card">
                <div class="train-info-grid">
                    <div class="train-info-item">
                        <div class="train-info-label">车次</div>
                        <div class="train-info-value" style="color:var(--color-blue)"><?php echo h($train['train_no']); ?></div>
                    </div>
                    <div class="train-info-item">
                        <div class="train-info-label">出发站</div>
                        <div class="train-info-value"><?php echo h($train['start_station']); ?></div>
                    </div>
                    <div class="train-info-item">
                        <div class="train-info-label">到达站</div>
                        <div class="train-info-value"><?php echo h($train['end_station']); ?></div>
                    </div>
                    <div class="train-info-item">
                        <div class="train-info-label">出发时间</div>
                        <div class="train-info-value"><?php echo h(date('Y-m-d H:i', strtotime($train['start_time']))); ?></div>
                    </div>
                    <div class="train-info-item">
                        <div class="train-info-label">到达时间</div>
                        <div class="train-info-value"><?php echo h(date('H:i', strtotime($train['end_time']))); ?></div>
                    </div>
                    <div class="train-info-item">
                        <div class="train-info-label">历时</div>
                        <div class="train-info-value"><?php echo h(floor($train['duration_minutes'] / 60) . '小时' . ($train['duration_minutes'] % 60) . '分'); ?></div>
                    </div>
                    <div class="train-info-item">
                        <div class="train-info-label">列车类型</div>
                        <div class="train-info-value"><?php echo h($train['train_type']); ?>字头</div>
                    </div>
                    <div class="train-info-item">
                        <div class="train-info-label">余票</div>
                        <div class="train-info-value">
                            <span class="ticket-availability <?php echo $train['available_seats'] > 20 ? 'ticket-plenty' : ($train['available_seats'] > 0 ? 'ticket-limited' : 'ticket-sold-out'); ?>">
                                <?php echo $train['available_seats'] > 0 ? $train['available_seats'] . '张' : '售罄'; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;max-width:900px;margin:0 auto">
                <div class="card">
                    <div class="card-content">
                        <h2 class="card-title" style="text-align:center">填写乘客信息</h2>

                        <form method="post" style="margin-top:24px">
                            <?php echo CSRF::getField(); ?>

                            <input type="hidden" name="train_id" value="<?php echo h($train_id); ?>">
                            <input type="hidden" name="travel_date" value="<?php echo h($travel_date); ?>">
                            <input type="hidden" name="seat_type_id" id="seat_type_id" value="<?php echo $selectedSeatType ?: ''; ?>">

                            <div class="form-group">
                                <label class="form-label" for="passenger_name">乘车人姓名</label>
                                <input type="text" id="passenger_name" name="passenger_name" class="form-input"
                                       value="<?php echo h($prefilled_name); ?>"
                                       placeholder="请输入真实姓名" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="passenger_id_card">身份证号</label>
                                <input type="text" id="passenger_id_card" name="passenger_id_card" class="form-input"
                                       value="<?php echo h($prefilled_id_card); ?>"
                                       placeholder="请输入18位身份证号" required maxlength="18">
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="passenger_phone">手机号（选填）</label>
                                <input type="tel" id="passenger_phone" name="passenger_phone" class="form-input"
                                       value="<?php echo h($prefilled_phone); ?>"
                                       placeholder="用于接收订单通知">
                            </div>

                            <div class="form-group">
                                <label class="form-label">选择座位类型</label>
                                <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:12px;margin-top:8px">
                                    <?php foreach ($inventoryList as $inv): ?>
                                        <label class="seat-type-option <?php echo $selectedSeatType == $inv['seat_type_id'] ? 'selected' : ''; ?>"
                                               data-price="<?php echo $inv['price']; ?>"
                                               data-id="<?php echo $inv['seat_type_id']; ?>">
                                            <input type="radio" name="seat_type_radio"
                                                   value="<?php echo $inv['seat_type_id']; ?>"
                                                   <?php echo $selectedSeatType == $inv['seat_type_id'] ? 'checked' : ''; ?>
                                                   style="display:none">
                                            <div class="seat-type-name"><?php echo h($inv['type_name']); ?></div>
                                            <div class="seat-type-price">¥<?php echo h(number_format($inv['price'], 2)); ?></div>
                                            <div class="seat-type-remaining">余票 <?php echo $inv['available_tickets']; ?></div>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary form-button"
                                    <?php echo empty($inventoryList) || $train['available_seats'] <= 0 ? 'disabled' : ''; ?>
                                    id="submit-btn" onclick="return validateSeatType()">
                                <?php
                                if (empty($inventoryList) || $train['available_seats'] <= 0) {
                                    echo '暂不可购';
                                } elseif ($selectedSeatType > 0) {
                                    echo '确认购票';
                                } else {
                                    echo '请选择座位类型';
                                }
                                ?>
                            </button>
                        </form>

                        <div style="text-align:center;margin-top:16px">
                            <a href="search.php" class="btn btn-text">返回搜索</a>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-content">
                        <h2 class="card-title" style="text-align:center">价格明细</h2>

                        <div style="margin-top:24px">
                            <div class="price-detail-row">
                                <span class="price-detail-label">车次</span>
                                <span class="price-detail-value"><?php echo h($train['train_no']); ?></span>
                            </div>
                            <div class="price-detail-row">
                                <span class="price-detail-label">出发日期</span>
                                <span class="price-detail-value"><?php echo h($travel_date); ?></span>
                            </div>
                            <div class="price-detail-row">
                                <span class="price-detail-label">出发时间</span>
                                <span class="price-detail-value"><?php echo h(date('H:i', strtotime($train['start_time']))); ?></span>
                            </div>
                            <div class="price-detail-row">
                                <span class="price-detail-label">到达时间</span>
                                <span class="price-detail-value"><?php echo h(date('H:i', strtotime($train['end_time']))); ?></span>
                            </div>
                            <div class="price-detail-divider"></div>
                            <div class="price-detail-row" id="seat-type-row" style="<?php echo $selectedInventory ? '' : 'display:none'; ?>">
                                <span class="price-detail-label">座位类型</span>
                                <span class="price-detail-value" id="seat-type-name"><?php echo $selectedInventory ? h($selectedInventory['type_name']) : ''; ?></span>
                            </div>
                            <div class="price-detail-row">
                                <span class="price-detail-label">票价</span>
                                <span class="price-detail-value price-highlight" id="ticket-price">
                                    <?php echo $selectedInventory ? '¥' . h(number_format($selectedInventory['price'], 2)) : '--'; ?>
                                </span>
                            </div>
                            <div class="price-detail-row">
                                <span class="price-detail-label">服务费</span>
                                <span class="price-detail-value">¥0.00</span>
                            </div>
                            <div class="price-detail-divider"></div>
                            <div class="price-detail-row price-total">
                                <span class="price-detail-label">应付金额</span>
                                <span class="price-detail-value" id="total-price">
                                    <?php echo $selectedInventory ? '¥' . h(number_format($selectedInventory['price'], 2)) : '--'; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p class="footer-content">&copy; 2026 火车票购买系统</p>
        </div>
    </footer>

    <style>
        .seat-type-option {
            display: block;
            padding: 12px;
            border: 2px solid #e5e5e5;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
            text-align: center;
        }
        .seat-type-option:hover {
            border-color: var(--color-blue);
        }
        .seat-type-option.selected {
            border-color: var(--color-blue);
            background: rgba(0, 113, 227, 0.05);
        }
        .seat-type-name {
            font-weight: 600;
            font-size: 16px;
            margin-bottom: 4px;
        }
        .seat-type-price {
            color: var(--color-blue);
            font-weight: 600;
            font-size: 18px;
        }
        .seat-type-remaining {
            font-size: 12px;
            color: var(--color-gray);
            margin-top: 4px;
        }
        .price-detail-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
        }
        .price-detail-label {
            color: var(--color-gray);
        }
        .price-detail-value {
            font-weight: 500;
        }
        .price-highlight {
            color: var(--color-blue);
            font-size: 18px;
        }
        .price-detail-divider {
            height: 1px;
            background: #e5e5e5;
            margin: 8px 0;
        }
        .price-total {
            font-size: 18px;
        }
        .price-total .price-detail-value {
            color: var(--color-red);
            font-weight: 700;
            font-size: 22px;
        }
        @media (max-width: 768px) {
            div[style*="grid-template-columns:1fr 1fr"] {
                grid-template-columns: 1fr !important;
            }
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var preSelectedSeatType = <?php echo $selectedSeatType; ?>;
            if (preSelectedSeatType > 0) {
                var option = document.querySelector('.seat-type-option[data-id="' + preSelectedSeatType + '"]');
                if (option) {
                    option.click();
                }
            }

            var form = document.querySelector('form[style*="margin-top"]');
            if (form) {
                form.addEventListener('submit', function(e) {
                    var seatTypeId = document.getElementById('seat_type_id').value;
                    if (!seatTypeId) {
                        e.preventDefault();
                        alert('请选择座位类型');
                        return false;
                    }
                    var btn = document.getElementById('submit-btn');
                    if (btn) {
                        btn.disabled = true;
                        btn.textContent = '正在处理...';
                    }
                    return true;
                });
            }
        });

        document.querySelectorAll('.seat-type-option').forEach(function(option) {
            option.addEventListener('click', function() {
                document.querySelectorAll('.seat-type-option').forEach(o => o.classList.remove('selected'));
                this.classList.add('selected');

                var seatTypeId = this.dataset.id;
                var price = parseFloat(this.dataset.price);

                document.getElementById('seat_type_id').value = seatTypeId;
                document.getElementById('seat-type-row').style.display = 'flex';
                document.getElementById('seat-type-name').textContent = this.querySelector('.seat-type-name').textContent;
                document.getElementById('ticket-price').textContent = '¥' + price.toFixed(2);
                document.getElementById('total-price').textContent = '¥' + price.toFixed(2);

                document.getElementById('submit-btn').disabled = false;
                document.getElementById('submit-btn').textContent = '确认购票';
            });
        });

        function validateSeatType() {
            var seatTypeId = document.getElementById('seat_type_id').value;
            if (!seatTypeId) {
                alert('请选择座位类型');
                return false;
            }
            return true;
        }
    </script>
</body>
</html>
