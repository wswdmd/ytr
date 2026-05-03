<?php include __DIR__ . '/../config.php';

require_admin();

$train_id = (int)($_GET['id'] ?? 0);

if (!$train_id) {
    flash('参数错误', 'error');
    redirect('trains.php');
}

$train = Database::fetch("SELECT * FROM trains WHERE id = ?", [$train_id]);

if (!$train) {
    flash('车次不存在', 'error');
    redirect('trains.php');
}

$basePrice = $train['price'];

$seatTypes = [
    ['code' => 'business', 'column' => 'seats_business', 'type_id' => 1],
    ['code' => 'first_class', 'column' => 'seats_first_class', 'type_id' => 2],
    ['code' => 'second_class', 'column' => 'seats_second_class', 'type_id' => 3],
    ['code' => 'sleeper_soft', 'column' => 'seats_sleeper_soft', 'type_id' => 4],
    ['code' => 'sleeper_hard', 'column' => 'seats_sleeper_hard', 'type_id' => 5],
    ['code' => 'seat_ordinary', 'column' => 'seats_ordinary', 'type_id' => 6],
];

try {
    $pdo = Database::getInstance();
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $stmt1 = $pdo->prepare("DELETE FROM seats WHERE train_id = ?");
    $stmt1->execute([$train_id]);
    $stmt2 = $pdo->prepare("DELETE FROM ticket_inventory WHERE train_id = ?");
    $stmt2->execute([$train_id]);
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    $stmt3 = $pdo->prepare("SELECT COUNT(*) FROM seats WHERE train_id = ?");
    $stmt3->execute([$train_id]);
    $remainingSeats = $stmt3->fetchColumn();
    if ($remainingSeats > 0) {
        $stmt4 = $pdo->prepare("DELETE FROM seats WHERE train_id = ?");
        $stmt4->execute([$train_id]);
    }

    Database::beginTransaction();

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

    Database::commit();

    flash('座位和余票数据已重新生成', 'success');
} catch (Exception $e) {
    Database::rollBack();
    flash('生成失败：' . $e->getMessage(), 'error');
}

redirect('edit_train.php?id=' . $train_id);
