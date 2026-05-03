<?php include __DIR__ . '/../config.php';

require_admin();

echo "<h1>座位数据修复工具</h1>";

echo "<h2>1. 检查数据不一致问题</h2>";

$trains = Database::fetchAll("SELECT id, train_no, train_type, start_station, end_station FROM trains WHERE status = 1");

$issues = [];
$fixed = 0;

foreach ($trains as $train) {
    $train_id = $train['id'];

    $seatTypes = [
        ['code' => 'business', 'column' => 'seats_business', 'type_id' => 1],
        ['code' => 'first_class', 'column' => 'seats_first_class', 'type_id' => 2],
        ['code' => 'second_class', 'column' => 'seats_second_class', 'type_id' => 3],
        ['code' => 'sleeper_soft', 'column' => 'seats_sleeper_soft', 'type_id' => 4],
        ['code' => 'sleeper_hard', 'column' => 'seats_sleeper_hard', 'type_id' => 5],
        ['code' => 'seat_ordinary', 'column' => 'seats_ordinary', 'type_id' => 6],
    ];

    $trainInfo = Database::fetch("SELECT * FROM trains WHERE id = ?", [$train_id]);

    foreach ($seatTypes as $st) {
        $seatCount = (int)$trainInfo[$st['column']];
        if ($seatCount <= 0) continue;

        $actualSeats = Database::fetch(
            "SELECT COUNT(*) as cnt FROM seats WHERE train_id = ? AND seat_type_id = ?",
            [$train_id, $st['type_id']]
        )['cnt'];

        $hasInventory = Database::fetch(
            "SELECT COUNT(*) as cnt FROM ticket_inventory WHERE train_id = ? AND seat_type_id = ?",
            [$train_id, $st['type_id']]
        )['cnt'];

        if ($hasInventory > 0 && $actualSeats == 0) {
            $issues[] = [
                'train_id' => $train_id,
                'train_no' => $train['train_no'],
                'seat_type' => $st['code'],
                'seat_type_id' => $st['type_id'],
                'inventory_count' => $hasInventory,
                'actual_seats' => $actualSeats
            ];
            echo "<p style='color:red'>❌ 车次 {$train['train_no']} (ID:{$train_id}) - 座位类型 {$st['code']} (type_id:{$st['type_id']}): 库存有 {$hasInventory} 条记录，但座位表中实际座位数为 {$actualSeats}</p>";
        }
    }
}

if (empty($issues)) {
    echo "<p style='color:green'>✅ 未发现数据不一致问题！</p>";
} else {
    echo "<h2>2. 修复数据问题</h2>";
    echo "<p>发现 " . count($issues) . " 个数据不一致问题</p>";

    echo "<form method='post'>";
    echo "<input type='hidden' name='fix' value='1'>";
    echo "<button type='submit' style='padding:10px 20px;background:#0071e3;color:white;border:none;border-radius:5px;cursor:pointer'>执行修复</button>";
    echo "</form>";

    if (isset($_POST['fix'])) {
        echo "<h3>正在修复...</h3>";

        foreach ($issues as $issue) {
            $train_id = $issue['train_id'];
            $seat_type_id = $issue['seat_type_id'];

            $trainInfo = Database::fetch("SELECT * FROM trains WHERE id = ?", [$train_id]);

            $seatTypes = [
                ['code' => 'business', 'column' => 'seats_business', 'type_id' => 1],
                ['code' => 'first_class', 'column' => 'seats_first_class', 'type_id' => 2],
                ['code' => 'second_class', 'column' => 'seats_second_class', 'type_id' => 3],
                ['code' => 'sleeper_soft', 'column' => 'seats_sleeper_soft', 'type_id' => 4],
                ['code' => 'sleeper_hard', 'column' => 'seats_sleeper_hard', 'type_id' => 5],
                ['code' => 'seat_ordinary', 'column' => 'seats_ordinary', 'type_id' => 6],
            ];

            $st = null;
            foreach ($seatTypes as $stItem) {
                if ($stItem['type_id'] == $seat_type_id) {
                    $st = $stItem;
                    break;
                }
            }

            if (!$st) continue;

            $count = (int)$trainInfo[$st['column']];
            if ($count <= 0) continue;

            $seat_type_id_val = $st['type_id'];

            if ($st['code'] === 'business') {
                $carriageNum = 1;
                for ($i = 0; $i < $count; $i++) {
                    $colLetter = ['A', 'C', 'F'][$i % 3];
                    $seatNumber = sprintf('%02d', $carriageNum) . $colLetter;
                    $isWindow = in_array($colLetter, ['A', 'F']) ? 1 : 0;
                    $isAisle = ($colLetter === 'C') ? 1 : 0;
                    Database::replace('seats', [
                        'train_id' => $train_id,
                        'seat_type_id' => $seat_type_id_val,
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
                        'seat_type_id' => $seat_type_id_val,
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
                        'seat_type_id' => $seat_type_id_val,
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
                        'seat_type_id' => $seat_type_id_val,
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
                        'seat_type_id' => $seat_type_id_val,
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
                        'seat_type_id' => $seat_type_id_val,
                        'seat_number' => $seatNumber,
                        'carriage_number' => $carriageNum,
                        'is_window' => $isWindow,
                        'is_aisle' => $isAisle,
                        'status' => 1
                    ]);
                    if (($i + 1) % 5 === 0) $carriageNum++;
                }
            }

            $fixed++;
            echo "<p style='color:green'>✅ 已修复 车次 {$issue['train_no']} - 座位类型 {$issue['seat_type']} (生成了 {$count} 个座位)</p>";
        }

        echo "<h3 style='color:green'>修复完成！共修复 {$fixed} 个问题</h3>";
        echo "<p><a href='trains.php'>返回车次管理</a></p>";
    }
}

echo "<h2>3. 其他工具</h2>";
echo "<ul>";
echo "<li><a href='regenerate_train_inventory.php'>重新生成车次座位和余票数据</a> - 完全重新生成指定车次的座位和库存数据</li>";
echo "<li><a href='batch_update_inventory.php'>批量更新余票数据</a> - 批量更新所有车次的余票数据</li>";
echo "</ul>";
echo "<p><a href='trains.php'>返回车次管理</a></p>";