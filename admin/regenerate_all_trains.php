<?php include __DIR__ . '/../config.php';

require_admin();

echo "<h1>批量重新生成所有车次的座位和余票数据</h1>";
echo "<p style='color:#666'>此操作将为所有车次重新生成座位和未来30天的余票数据</p>";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm']) && $_POST['confirm'] == '1') {
    echo "<h2>正在处理...</h2>";

    $trains = Database::fetchAll("SELECT * FROM trains WHERE status = 1");

    $processed = 0;
    $errors = 0;

    foreach ($trains as $train) {
        $train_id = $train['id'];
        echo "<h3>处理车次: {$train['train_no']} (ID: {$train_id})...</h3>";

        try {
            $basePrice = $train['price'];

            $seatTypes = [
                ['code' => 'business', 'column' => 'seats_business', 'type_id' => 1],
                ['code' => 'first_class', 'column' => 'seats_first_class', 'type_id' => 2],
                ['code' => 'second_class', 'column' => 'seats_second_class', 'type_id' => 3],
                ['code' => 'sleeper_soft', 'column' => 'seats_sleeper_soft', 'type_id' => 4],
                ['code' => 'sleeper_hard', 'column' => 'seats_sleeper_hard', 'type_id' => 5],
                ['code' => 'seat_ordinary', 'column' => 'seats_ordinary', 'type_id' => 6],
            ];

            $pdo = Database::getInstance();
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            $stmt1 = $pdo->prepare("DELETE FROM seats WHERE train_id = ?");
            $stmt1->execute([$train_id]);
            $stmt2 = $pdo->prepare("DELETE FROM ticket_inventory WHERE train_id = ?");
            $stmt2->execute([$train_id]);
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

            $soldCounts = [];
            for ($dayOffset = 0; $dayOffset < 30; $dayOffset++) {
                $travelDate = date('Y-m-d', strtotime("+$dayOffset days"));
                foreach ($seatTypes as $st) {
                    $count = (int)$train[$st['column']];
                    if ($count <= 0) continue;

                    $soldCount = (int)Database::fetch(
                        "SELECT COUNT(*) as cnt FROM orders o
                         WHERE o.train_id = ? AND o.travel_date = ? AND o.seat_type = ? AND o.status = 'paid'",
                        [$train_id, $travelDate, $st['code']]
                    )['cnt'];

                    $soldCounts[$travelDate][$st['type_id']] = $soldCount;
                }
            }

            foreach ($seatTypes as $st) {
                $count = (int)$train[$st['column']];
                if ($count <= 0) continue;

                if ($st['code'] === 'business') {
                    $carriageNum = 1;
                    for ($i = 0; $i < $count; $i++) {
                        $colLetter = ['A', 'C', 'F'][$i % 3];
                        $seatNumber = sprintf('%02d', $carriageNum) . $colLetter;
                        $isWindow = in_array($colLetter, ['A', 'F']) ? 1 : 0;
                        $isAisle = ($colLetter === 'C') ? 1 : 0;
                        Database::replace('seats', [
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
                        Database::replace('seats', [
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
                        Database::replace('seats', [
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
                        Database::replace('seats', [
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
                        Database::replace('seats', [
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
                        Database::replace('seats', [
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

            for ($dayOffset = 0; $dayOffset < 30; $dayOffset++) {
                $travelDate = date('Y-m-d', strtotime("+$dayOffset days"));

                foreach ($seatTypes as $st) {
                    $count = (int)$train[$st['column']];
                    if ($count <= 0) continue;

                    $typeInfo = Database::fetch("SELECT * FROM seat_types WHERE id = ?", [$st['type_id']]);
                    if (!$typeInfo) continue;

                    $price = $basePrice * $typeInfo['price_multiplier'];
                    $soldCount = $soldCounts[$travelDate][$st['type_id']] ?? 0;
                    $availableCount = max(0, $count - $soldCount);

                    Database::insert('ticket_inventory', [
                        'train_id' => $train_id,
                        'travel_date' => $travelDate,
                        'seat_type_id' => $st['type_id'],
                        'total_tickets' => $count,
                        'sold_tickets' => $soldCount,
                        'available_tickets' => $availableCount,
                        'price' => $price
                    ]);
                }
            }

            echo "<p style='color:green'>✅ {$train['train_no']} 处理完成</p>";
            $processed++;

        } catch (Exception $e) {
            echo "<p style='color:red'>❌ {$train['train_no']} 处理失败: " . $e->getMessage() . "</p>";
            $errors++;
        }

        flush();
        ob_flush();
    }

    echo "<h2 style='color:green'>批量重新生成完成！</h2>";
    echo "<p>成功处理: {$processed} 个车次</p>";
    if ($errors > 0) {
        echo "<p style='color:red'>失败: {$errors} 个车次</p>";
    }
    echo "<p><a href='trains.php' class='btn btn-primary'>返回车次管理</a></p>";

} else {
    ?>
    <div style="background:#fff3cd;border:1px solid #ffc107;border-radius:8px;padding:20px;margin:20px 0;">
        <h3 style="color:#856404;margin-top:0">⚠️ 警告</h3>
        <p>此操作将执行以下操作：</p>
        <ul>
            <li>删除所有车次现有的座位数据并重新生成</li>
            <li>删除所有车次现有的余票库存数据并重新生成</li>
            <li>为每个车次生成未来30天的余票数据</li>
        </ul>
        <p><strong>注意：</strong>此操作不会删除已支付的订单记录，订单关联的座位会被正确保留。</p>
    </div>

    <form method="post">
        <input type="hidden" name="confirm" value="1">
        <button type="submit" style="padding:12px 24px;background:#dc3545;color:white;border:none;border-radius:5px;font-size:16px;cursor:pointer">
            确认重新生成所有数据
        </button>
        <a href="trains.php" style="padding:12px 24px;background:#6c757d;color:white;border:none;border-radius:5px;font-size:16px;text-decoration:none;margin-left:10px">
            取消
        </a>
    </form>
    <?php
}
?>

<p style="margin-top:30px">
    <a href="trains.php">← 返回车次管理</a>
</p>