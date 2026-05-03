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

try {
    Database::beginTransaction();

    Database::delete('orders', 'train_id = ?', [$train_id]);

    Database::delete('seats', 'train_id = ?', [$train_id]);

    Database::delete('trains', 'id = ?', [$train_id]);

    Database::commit();

    flash('车次删除成功', 'success');

} catch (Exception $e) {
    Database::rollBack();
    flash('删除失败：' . $e->getMessage(), 'error');
}

redirect('trains.php');
