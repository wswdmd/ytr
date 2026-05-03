<?php include __DIR__ . '/../config.php';

require_admin();

$today = date('Y-m-d');
$endDate = date('Y-m-d', strtotime('+30 days'));

echo "开始批量更新余票数据...\n";
echo "日期范围: {$today} 至 {$endDate}\n\n";

$trains = Database::fetchAll("SELECT * FROM trains WHERE status = 1");

$updated = 0;
$errors = 0;

foreach ($trains as $train) {
    echo "处理车次: {$train['train_no']} (ID: {$train['id']})... ";
    
    try {
        $basePrice = $train['price'];
        
        $seatTypes = [
            ['column' => 'seats_business', 'type_id' => 1],
            ['column' => 'seats_first_class', 'type_id' => 2],
            ['column' => 'seats_second_class', 'type_id' => 3],
            ['column' => 'seats_sleeper_soft', 'type_id' => 4],
            ['column' => 'seats_sleeper_hard', 'type_id' => 5],
            ['column' => 'seats_ordinary', 'type_id' => 6],
        ];
        
        $dayOffset = 0;
        $currentDate = $today;
        
        while ($currentDate <= $endDate) {
            foreach ($seatTypes as $st) {
                $count = (int)$train[$st['column']];
                if ($count <= 0) continue;
                
                $typeInfo = Database::fetch("SELECT * FROM seat_types WHERE id = ?", [$st['type_id']]);
                if (!$typeInfo) continue;
                
                $price = $basePrice * $typeInfo['price_multiplier'];
                
                $existing = Database::fetch(
                    "SELECT * FROM ticket_inventory WHERE train_id = ? AND travel_date = ? AND seat_type_id = ?",
                    [$train['id'], $currentDate, $st['type_id']]
                );
                
                if ($existing) {
                    $soldCount = (int)$existing['sold_tickets'];
                    $availableCount = max(0, $count - $soldCount);
                    Database::query(
                        "UPDATE ticket_inventory SET total_tickets = ?, available_tickets = ?, price = ? 
                         WHERE train_id = ? AND travel_date = ? AND seat_type_id = ?",
                        [$count, $availableCount, $price, $train['id'], $currentDate, $st['type_id']]
                    );
                } else {
                    $soldCount = (int)Database::fetch(
                        "SELECT COUNT(*) as cnt FROM orders o
                         JOIN seats s ON o.seat_id = s.id
                         WHERE o.train_id = ? AND o.travel_date = ? AND s.seat_type_id = ? AND o.status = 'paid'",
                        [$train['id'], $currentDate, $st['type_id']]
                    )['cnt'];
                    $availableCount = max(0, $count - $soldCount);
                    Database::insert('ticket_inventory', [
                        'train_id' => $train['id'],
                        'travel_date' => $currentDate,
                        'seat_type_id' => $st['type_id'],
                        'total_tickets' => $count,
                        'sold_tickets' => $soldCount,
                        'available_tickets' => $availableCount,
                        'price' => $price
                    ]);
                }
            }
            
            $dayOffset++;
            $currentDate = date('Y-m-d', strtotime("+$dayOffset days"));
        }
        
        echo "完成\n";
        $updated++;
        
    } catch (Exception $e) {
        echo "失败: " . $e->getMessage() . "\n";
        $errors++;
    }
}

echo "\n========================================\n";
echo "批量更新完成！\n";
echo "成功: {$updated} 个车次\n";
echo "失败: {$errors} 个车次\n";
echo "========================================\n";
echo "<p><a href='trains.php'>返回车次管理</a></p>";
