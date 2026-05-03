<?php include 'config.php';

require_login();

$stations = Database::fetchAll("SELECT station_name FROM stations ORDER BY station_name");

$trains = [];
$start = trim($_GET['start'] ?? '');
$end = trim($_GET['end'] ?? '');
$date = $_GET['date'] ?? date('Y-m-d', strtotime('+1 day'));

$searched = isset($_GET['search']) || (!empty($start) && !empty($end));

if ($searched || (!empty($start) && !empty($end))) {
    $params = [];
    $conditions = ["t.status = 1"];

    if (!empty($start)) {
        $startEscaped = addcslashes($start, '%_\\');
        $conditions[] = "(t.start_station LIKE ? OR t.start_station = ?)";
        $params[] = '%' . $startEscaped . '%';
        $params[] = $start;
    }

    if (!empty($end)) {
        $endEscaped = addcslashes($end, '%_\\');
        $conditions[] = "(t.end_station LIKE ? OR t.end_station = ?)";
        $params[] = '%' . $endEscaped . '%';
        $params[] = $end;
    }

    $dateCondition = !empty($date) ? "DATE(t.start_time) = ?" : "DATE(t.start_time) >= CURDATE()";
    if (!empty($date)) {
        $params[] = $date;
    }

    $conditions[] = $dateCondition;

    $whereClause = implode(' AND ', $conditions);

    $sql = "SELECT t.*,
            (t.total_seats - COALESCE(
                (SELECT COUNT(*) FROM orders o
                 WHERE o.train_id = t.id
                 AND o.travel_date = ?
                 AND o.status = 'paid'), 0
            )) as available_seats
            FROM trains t
            WHERE {$whereClause}
            ORDER BY t.start_time ASC";

    array_unshift($params, $date);
    $trains = Database::fetchAll($sql, $params);

    foreach ($trains as &$train) {
        $train['inventory'] = Database::fetchAll(
            "SELECT ti.*, st.type_name, st.type_code
             FROM ticket_inventory ti
             JOIN seat_types st ON ti.seat_type_id = st.id
             WHERE ti.train_id = ? AND ti.travel_date = ? AND ti.available_tickets > 0
             ORDER BY ti.price DESC",
            [$train['id'], $date]
        );

        $totalAvailable = 0;
        $minPrice = PHP_INT_MAX;
        foreach ($train['inventory'] as $inv) {
            if ($inv['available_tickets'] > 0) {
                $totalAvailable += $inv['available_tickets'];
                if ($inv['price'] < $minPrice) {
                    $minPrice = $inv['price'];
                }
            }
        }
        $train['total_available'] = $totalAvailable;
        $train['min_price'] = $totalAvailable > 0 ? $minPrice : 0;
    }
    unset($train);
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>购买车票 - 火车票预订系统</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <a href="index.php" class="navbar-logo">火车票购买</a>
            <div class="navbar-links">
                <a href="index.php">首页</a>
                <a href="search.php">查询车票</a>
                <a href="buy.php" class="active">购买车票</a>
                <a href="orders.php">我的订单</a>
                <?php if (is_admin()): ?>
                    <a href="admin/index.php">管理后台</a>
                <?php endif; ?>
                <a href="logout.php">退出</a>
            </div>
        </div>
    </nav>

    <?php $flash = get_flash(); ?>
    <?php if ($flash): ?>
        <div class="flash flash-<?php echo h($flash['type']); ?>">
            <?php echo h($flash['message']); ?>
        </div>
    <?php endif; ?>

    <main class="page-content">
        <div class="container">
            <h1 style="font-size:32px;font-weight:600;margin-bottom:24px;text-align:center">购买车票</h1>

            <div class="search-form">
                <form method="get" action="search.php" id="search-form">
                    <div class="search-filters">
                        <div class="search-row">
                            <div class="form-group">
                                <label class="form-label" for="start">出发站</label>
                                <input type="text" id="start" name="start" class="form-input"
                                       value="<?php echo h($start); ?>" placeholder="输入出发站">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="end">到达站</label>
                                <input type="text" id="end" name="end" class="form-input"
                                       value="<?php echo h($end); ?>" placeholder="输入到达站">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="date">出发日期</label>
                                <input type="date" id="date" name="date" class="form-input"
                                       value="<?php echo h($date); ?>"
                                       min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                            </div>
                        </div>
                        <div class="search-row">
                            <div class="form-group" style="flex:1">
                                <button type="submit" name="search" value="1" class="btn btn-primary" style="width:100%">查询车次</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="stations-selector">
                <div class="station-select-wrapper">
                    <label class="form-label">快速选择出发站</label>
                    <div class="stations-grid">
                        <?php foreach ($stations as $s): ?>
                            <button type="button" class="station-btn" onclick="document.getElementById('start').value='<?php echo h($s['station_name']); ?>'">
                                <span class="station-icon">🚉</span>
                                <span class="station-name"><?php echo h($s['station_name']); ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="station-select-wrapper">
                    <label class="form-label">快速选择到达站</label>
                    <div class="stations-grid">
                        <?php foreach ($stations as $s): ?>
                            <button type="button" class="station-btn" onclick="document.getElementById('end').value='<?php echo h($s['station_name']); ?>'">
                                <span class="station-icon">🚉</span>
                                <span class="station-name"><?php echo h($s['station_name']); ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <?php if (!empty($trains)): ?>
                <div class="search-results-header">
                    <div class="results-count">
                        共找到 <strong><?php echo count($trains); ?></strong> 趟列车
                        <?php if (!empty($start) && !empty($end)): ?>
                            <span class="route-info">（<?php echo h($start); ?> → <?php echo h($end); ?>）</span>
                        <?php endif; ?>
                    </div>
                    <div class="date-info">出发日期：<?php echo h($date); ?></div>
                </div>

                <div class="train-list">
                    <?php foreach ($trains as $train): ?>
                        <div class="train-card">
                            <div class="train-card-header">
                                <div class="train-card-main">
                                    <div class="train-no-badge <?php echo strtolower($train['train_type']); ?>">
                                        <?php echo h($train['train_type'] . $train['train_no']); ?>
                                    </div>
                                    <div class="train-route">
                                        <span class="station departure"><?php echo h($train['start_station']); ?></span>
                                        <span class="arrow">
                                            <span class="arrow-line"></span>
                                            <span class="arrow-dot"></span>
                                        </span>
                                        <span class="station arrival"><?php echo h($train['end_station']); ?></span>
                                    </div>
                                </div>
                                <div class="train-info-tags">
                                    <?php if ($train['total_available'] > 50): ?>
                                        <span class="info-tag tag-plenty">余票充足</span>
                                    <?php elseif ($train['total_available'] > 0): ?>
                                        <span class="info-tag tag-limited">余票紧张</span>
                                    <?php else: ?>
                                        <span class="info-tag tag-soldout">已售罄</span>
                                    <?php endif; ?>
                                    <?php if ($train['min_price'] > 0): ?>
                                        <span class="info-tag tag-price">¥<?php echo h(number_format($train['min_price'], 0)); ?>起</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="train-card-body">
                                <div class="train-details">
                                    <div class="detail-item">
                                        <div class="detail-icon">🕐</div>
                                        <div class="detail-content">
                                            <div class="detail-label">出发/到达</div>
                                            <div class="detail-value">
                                                <span class="time depart"><?php echo h(date('H:i', strtotime($train['start_time']))); ?></span>
                                                <span class="time-sep">→</span>
                                                <span class="time arrive"><?php echo h(date('H:i', strtotime($train['end_time']))); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-icon">⏱️</div>
                                        <div class="detail-content">
                                            <div class="detail-label">历时</div>
                                            <div class="detail-value duration"><?php echo h(floor($train['duration_minutes'] / 60) . '小时' . ($train['duration_minutes'] % 60) . '分'); ?></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="seat-types-section">
                                    <div class="section-title">选择座位类型购买</div>
                                    <div class="seat-types-grid">
                                        <?php foreach ($train['inventory'] as $inv): ?>
                                            <div class="seat-type-card">
                                                <div class="seat-type-name"><?php echo h($inv['type_name']); ?></div>
                                                <div class="seat-type-price">¥<?php echo h(number_format($inv['price'], 2)); ?></div>
                                                <div class="seat-type-available">剩余 <?php echo h($inv['available_tickets']); ?> 张</div>
                                                <a href="buy.php?id=<?php echo h($train['id']); ?>&date=<?php echo h($date); ?>&seat_type=<?php echo h($inv['type_code']); ?>"
                                                   class="btn btn-primary btn-sm">
                                                    立即购买
                                                </a>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php elseif ($searched): ?>
                <div class="empty-state">
                    <div class="empty-icon">🚄</div>
                    <h3>未找到符合条件的车次</h3>
                    <p>请尝试调整出发地、目的地或日期</p>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">🎫</div>
                    <h3>选择车次开始购票</h3>
                    <p>请选择出发站、到达站和日期，然后点击查询</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <style>
        .page-content {
            padding: 80px 20px 40px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .search-form {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            margin-bottom: 24px;
        }
        .search-filters {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .search-row {
            display: flex;
            gap: 16px;
        }
        .search-row .form-group {
            flex: 1;
        }
        .form-label {
            display: block;
            font-size: 14px;
            font-weight: 500;
            color: #1d1d1f;
            margin-bottom: 6px;
        }
        .form-input {
            width: 100%;
            height: 44px;
            padding: 0 16px;
            font-size: 15px;
            border: 1px solid #d2d2d7;
            border-radius: 8px;
            background: white;
            transition: all 0.2s;
        }
        .form-input:focus {
            outline: none;
            border-color: #0071e3;
            box-shadow: 0 0 0 3px rgba(0,113,227,0.15);
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 24px;
            font-size: 15px;
            font-weight: 500;
            border-radius: 22px;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
        }
        .btn-primary {
            background: #0071e3;
            color: white;
        }
        .btn-primary:hover {
            background: #0077ED;
        }
        .btn-sm {
            padding: 8px 16px;
            font-size: 14px;
        }
        .stations-selector {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 24px;
        }
        .station-select-wrapper {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        }
        .stations-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 8px;
            max-height: 200px;
            overflow-y: auto;
        }
        .station-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            padding: 10px 8px;
            background: #f5f5f7;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
            font-family: inherit;
        }
        .station-btn:hover {
            background: #0071e3;
            color: white;
        }
        .station-icon {
            font-size: 20px;
        }
        .station-name {
            font-size: 12px;
            font-weight: 500;
        }
        .search-results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding: 16px 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        .results-count {
            font-size: 16px;
            font-weight: 500;
            color: #1d1d1f;
        }
        .route-info {
            color: #86868b;
            margin-left: 8px;
        }
        .date-info {
            font-size: 14px;
            color: #86868b;
        }
        .train-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .train-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            overflow: hidden;
        }
        .train-card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 20px;
            border-bottom: 1px solid #f5f5f7;
        }
        .train-card-main {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .train-no-badge {
            display: inline-block;
            padding: 4px 12px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 4px;
        }
        .train-no-badge.g {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .train-no-badge.d {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
        }
        .train-no-badge.k {
            background: linear-gradient(135deg, #fc4a1a 0%, #f7b733 100%);
            color: white;
        }
        .train-no-badge.t {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a5a 100%);
            color: white;
        }
        .train-route {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .train-route .station {
            font-size: 18px;
            font-weight: 600;
            color: #1d1d1f;
        }
        .arrow {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .arrow-line {
            width: 40px;
            height: 2px;
            background: #0071e3;
        }
        .arrow-dot {
            position: absolute;
            top: -4px;
            left: 50%;
            transform: translateX(-50%);
            width: 8px;
            height: 8px;
            background: #0071e3;
            border-radius: 50%;
        }
        .train-info-tags {
            display: flex;
            gap: 8px;
        }
        .info-tag {
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 500;
            border-radius: 12px;
        }
        .tag-plenty {
            background: rgba(52, 199, 89, 0.12);
            color: #34c759;
        }
        .tag-limited {
            background: rgba(255, 149, 0, 0.12);
            color: #ff9500;
        }
        .tag-soldout {
            background: rgba(255, 59, 48, 0.12);
            color: #ff3b30;
        }
        .tag-price {
            background: rgba(0, 113, 227, 0.12);
            color: #0071e3;
        }
        .train-card-body {
            padding: 20px;
        }
        .train-details {
            display: flex;
            gap: 40px;
            margin-bottom: 20px;
        }
        .detail-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .detail-icon {
            font-size: 20px;
        }
        .detail-content {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .detail-label {
            font-size: 12px;
            color: #86868b;
        }
        .detail-value {
            font-size: 15px;
            font-weight: 500;
            color: #1d1d1f;
        }
        .detail-value.time {
            font-size: 20px;
        }
        .time-sep {
            margin: 0 8px;
            color: #86868b;
        }
        .seat-types-section {
            margin-top: 16px;
        }
        .section-title {
            font-size: 14px;
            font-weight: 600;
            color: #1d1d1f;
            margin-bottom: 12px;
        }
        .seat-types-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 12px;
        }
        .seat-type-card {
            background: #f8f8f8;
            border-radius: 8px;
            padding: 16px;
            text-align: center;
            transition: all 0.2s;
        }
        .seat-type-card:hover {
            background: #f0f0f0;
            transform: translateY(-2px);
        }
        .seat-type-name {
            font-size: 14px;
            font-weight: 600;
            color: #1d1d1f;
            margin-bottom: 4px;
        }
        .seat-type-price {
            font-size: 18px;
            font-weight: 600;
            color: #0071e3;
            margin-bottom: 4px;
        }
        .seat-type-available {
            font-size: 12px;
            color: #86868b;
            margin-bottom: 12px;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        }
        .empty-icon {
            font-size: 64px;
            margin-bottom: 16px;
        }
        .empty-state h3 {
            font-size: 20px;
            font-weight: 600;
            color: #1d1d1f;
            margin-bottom: 8px;
        }
        .empty-state p {
            font-size: 14px;
            color: #86868b;
        }
        @media (max-width: 768px) {
            .search-row {
                flex-direction: column;
            }
            .stations-selector {
                grid-template-columns: 1fr;
            }
            .train-details {
                flex-direction: column;
                gap: 16px;
            }
            .seat-types-grid {
                grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            }
        }
    </style>
</body>
</html>