<?php
require_once __DIR__ . '/core/Database.php';

$pdo = Database::getInstance()->getConnection();

$sql = "DELETE FROM ticket_inventory WHERE train_id NOT IN (SELECT id FROM trains)";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$deleted = $stmt->rowCount();

$remaining = $pdo->query("SELECT COUNT(*) FROM ticket_inventory")->fetchColumn();
$trainsCount = $pdo->query("SELECT COUNT(*) FROM trains")->fetchColumn();

echo "已删除孤立记录数: " . $deleted . "\n";
echo "ticket_inventory 剩余记录数: " . $remaining . "\n";
echo "trains 表记录数: " . $trainsCount . "\n";
