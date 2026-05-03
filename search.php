<?php include 'config.php';

require_login();

$stations = Database::fetchAll("SELECT station_name FROM stations ORDER BY station_name");

$trains = [];
$start = trim($_GET['start'] ?? '');
$end = trim($_GET['end'] ?? '');
$date = $_GET['date'] ?? date('Y-m-d', strtotime('+1 day'));
$trainType = $_GET['train_type'] ?? '';
$sortBy = $_GET['sort'] ?? 'time';

$searched = isset($_GET['search']) || (isset($_GET['start']) && isset($_GET['end']) && isset($_GET['date']));

if ($searched || (!empty($start) && !empty($end))) {
    $params = [];
    $conditions = ["t.status = 1"];

    if (!empty($date)) {
        $conditions[] = "DATE(t.start_time) = ?";
        $params[] = $date;
    }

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

    if (!empty($trainType) && $trainType !== 'all') {
        $conditions[] = "t.train_type = ?";
        $params[] = $trainType;
    }

    $whereClause = implode(' AND ', $conditions);

    $orderClause = 't.start_time ASC';
    if ($sortBy === 'price_low') {
        $orderClause = 't.price ASC';
    } elseif ($sortBy === 'price_high') {
        $orderClause = 't.price DESC';
    } elseif ($sortBy === 'duration') {
        $orderClause = 't.duration_minutes ASC';
    }

    $sql = "SELECT t.*,
            (t.total_seats - COALESCE(
                (SELECT COUNT(*) FROM orders o
                 WHERE o.train_id = t.id
                 AND o.travel_date = ?
                 AND o.status = 'paid'), 0
            )) as available_seats
            FROM trains t
            WHERE {$whereClause}
            ORDER BY {$orderClause}";

    array_unshift($params, $date);
    $trains = Database::fetchAll($sql, $params);

    foreach ($trains as &$train) {
        $train['inventory'] = Database::fetchAll(
            "SELECT ti.*, st.type_name, st.type_code
             FROM ticket_inventory ti
             JOIN seat_types st ON ti.seat_type_id = st.id
             WHERE ti.train_id = ? AND ti.travel_date = ?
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
    <title>查询车票 - 火车票购买系统</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <a href="index.php" class="navbar-logo">火车票预订</a>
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

    <?php $flash = get_flash(); ?>
    <?php if ($flash): ?>
        <div class="flash flash-<?php echo h($flash['type']); ?>">
            <?php echo h($flash['message']); ?>
        </div>
    <?php endif; ?>

    <main class="page-content">
        <div class="container">
            <h1 style="font-size:32px;font-weight:600;margin-bottom:24px;text-align:center">查询车票</h1>

            <div class="search-form">
                <form method="get" action="search.php" id="search-form">
                    <div class="search-filters">
                        <div class="search-row">
                            <div class="form-group">
                                <label class="form-label" for="start">出发站</label>
                                <input type="text" id="start" name="start" class="form-input"
                                       value="<?php echo h($start); ?>" placeholder="输入或选择车站" autocomplete="off">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="end">到达站</label>
                                <input type="text" id="end" name="end" class="form-input"
                                       value="<?php echo h($end); ?>" placeholder="输入或选择车站" autocomplete="off">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="date">出发日期</label>
                                <input type="date" id="date" name="date" class="form-input"
                                       value="<?php echo h($date); ?>"
                                       min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                            </div>
                        </div>
                        <div class="search-row">
                            <div class="form-group">
                                <label class="form-label" for="train_type">车型筛选</label>
                                <select id="train_type" name="train_type" class="form-input">
                                    <option value="">全部车型</option>
                                    <option value="G" <?php echo $trainType === 'G' ? 'selected' : ''; ?>>高铁 G</option>
                                    <option value="D" <?php echo $trainType === 'D' ? 'selected' : ''; ?>>动车 D</option>
                                    <option value="K" <?php echo $trainType === 'K' ? 'selected' : ''; ?>>普快 K</option>
                                    <option value="T" <?php echo $trainType === 'T' ? 'selected' : ''; ?>>特快 T</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="sort">排序方式</label>
                                <select id="sort" name="sort" class="form-input">
                                    <option value="time" <?php echo $sortBy === 'time' ? 'selected' : ''; ?>>按出发时间</option>
                                    <option value="price_low" <?php echo $sortBy === 'price_low' ? 'selected' : ''; ?>>按票价（从低到高）</option>
                                    <option value="price_high" <?php echo $sortBy === 'price_high' ? 'selected' : ''; ?>>按票价（从高到低）</option>
                                    <option value="duration" <?php echo $sortBy === 'duration' ? 'selected' : ''; ?>>按时长（最短）</option>
                                </select>
                            </div>
                            <div class="form-group" style="display:flex;align-items:flex-end">
                                <button type="submit" name="search" value="1" class="btn btn-primary" style="width:100%">查询车次</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="stations-selector">
                <div class="station-select-wrapper">
                    <label class="form-label">选择出发站</label>
                    <div class="station-select" id="start-select">
                        <button type="button" class="station-select-trigger" onclick="toggleDropdown('start')">
                            <span class="station-select-value" id="start-value">请选择出发站</span>
                            <span class="station-select-arrow">▼</span>
                        </button>
                        <div class="station-select-dropdown" id="start-dropdown">
                            <?php foreach ($stations as $s): ?>
                                <label class="station-option">
                                    <input type="radio" name="start_station" value="<?php echo h($s['station_name']); ?>"
                                           onchange="selectStationValue('start', '<?php echo h($s['station_name']); ?>')">
                                    <span class="station-option-text"><?php echo h($s['station_name']); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="station-select-wrapper">
                    <label class="form-label">选择到达站</label>
                    <div class="station-select" id="end-select">
                        <button type="button" class="station-select-trigger" onclick="toggleDropdown('end')">
                            <span class="station-select-value" id="end-value">请选择到达站</span>
                            <span class="station-select-arrow">▼</span>
                        </button>
                        <div class="station-select-dropdown" id="end-dropdown">
                            <?php foreach ($stations as $s): ?>
                                <label class="station-option">
                                    <input type="radio" name="end_station" value="<?php echo h($s['station_name']); ?>"
                                           onchange="selectStationValue('end', '<?php echo h($s['station_name']); ?>')">
                                    <span class="station-option-text"><?php echo h($s['station_name']); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (!empty($trains)): ?>
                <div class="search-results-header">
                    <div class="results-count">
                        共找到 <strong><?php echo count($trains); ?></strong> 趟列车
                        <?php if (!empty($start) || !empty($end)): ?>
                            <span class="route-info">
                                <?php if (!empty($start) && !empty($end)): ?>
                                    （<?php echo h($start); ?> → <?php echo h($end); ?>）
                                <?php elseif (!empty($start)): ?>
                                    （从 <?php echo h($start); ?> 出发）
                                <?php elseif (!empty($end)): ?>
                                    （到达 <?php echo h($end); ?>）
                                <?php endif; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="results-actions">
                        <a href="search.php?date=<?php echo h($date); ?>" class="btn btn-outline btn-sm">
                            查看全部班次
                        </a>
                    </div>
                    <div class="date-info">
                        出发日期：<?php echo h($date); ?>
                    </div>
                </div>

                <div class="train-list">
                    <?php foreach ($trains as $train): ?>
                        <div class="train-card">
                            <div class="train-card-header">
                                <div class="train-card-main">
                                    <div class="train-no-badge <?php echo strtolower($train['train_type']); ?>"><?php echo h($train['train_type'] . $train['train_no']); ?></div>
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
                                    <div class="detail-item">
                                        <div class="detail-icon">🏷️</div>
                                        <div class="detail-content">
                                            <div class="detail-label">基准票价</div>
                                            <div class="detail-value price">¥<?php echo h(number_format($train['price'], 2)); ?></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="seat-types-section">
                                    <div class="section-title">座位类型及余票</div>
                                    <div class="seat-types-grid">
                                        <?php if (empty($train['inventory'])): ?>
                                            <div class="no-inventory">暂无座位信息</div>
                                        <?php else: ?>
                                            <?php foreach ($train['inventory'] as $inv): ?>
                                                <div class="seat-type-card <?php echo $inv['available_tickets'] <= 0 ? 'sold-out' : ''; ?>"
                                                     data-train-id="<?php echo (int)$train['id']; ?>"
                                                     data-train-no="<?php echo h($train['train_type'] . $train['train_no']); ?>"
                                                     data-date="<?php echo h($date); ?>"
                                                     data-seat-type-id="<?php echo (int)$inv['seat_type_id']; ?>"
                                                     data-seat-type-name="<?php echo h($inv['type_name']); ?>"
                                                     data-seat-type-code="<?php echo h($inv['type_code']); ?>"
                                                     data-price="<?php echo h(number_format($inv['price'], 2)); ?>"
                                                     data-start-station="<?php echo h($train['start_station']); ?>"
                                                     data-end-station="<?php echo h($train['end_station']); ?>"
                                                     data-start-time="<?php echo h(date('H:i', strtotime($train['start_time']))); ?>"
                                                     data-end-time="<?php echo h(date('H:i', strtotime($train['end_time']))); ?>"
                                                     data-duration="<?php echo h(floor($train['duration_minutes'] / 60) . '小时' . ($train['duration_minutes'] % 60) . '分'); ?>">
                                                    <div class="seat-type-header">
                                                        <span class="seat-type-name"><?php echo h($inv['type_name']); ?></span>
                                                        <span class="seat-status <?php echo $inv['available_tickets'] <= 0 ? 'sold-out' : ($inv['available_tickets'] > 20 ? 'plenty' : 'limited'); ?>">
                                                            <?php echo $inv['available_tickets'] <= 0 ? '售罄' : ($inv['available_tickets'] . '张'); ?>
                                                        </span>
                                                    </div>
                                                    <div class="seat-type-price">¥<?php echo h(number_format($inv['price'], 2)); ?></div>
                                                    <?php if ($inv['available_tickets'] > 0): ?>
                                                        <button class="btn btn-primary btn-small buy-btn"
                                                                onclick="showQuickBuyModal(this)"
                                                                data-train-id="<?php echo (int)$train['id']; ?>"
                                                                data-seat-type-id="<?php echo (int)$inv['seat_type_id']; ?>"
                                                                data-seat-type-name="<?php echo h($inv['type_name']); ?>"
                                                                data-price="<?php echo h(number_format($inv['price'], 2)); ?>"
                                                                data-train-no="<?php echo h($train['train_type'] . $train['train_no']); ?>"
                                                                data-date="<?php echo h($date); ?>"
                                                                data-start-station="<?php echo h($train['start_station']); ?>"
                                                                data-end-station="<?php echo h($train['end_station']); ?>"
                                                                data-start-time="<?php echo h(date('H:i', strtotime($train['start_time']))); ?>"
                                                                data-end-time="<?php echo h(date('H:i', strtotime($train['end_time']))); ?>"
                                                                data-duration="<?php echo h(floor($train['duration_minutes'] / 60) . '小时' . ($train['duration_minutes'] % 60) . '分'); ?>">购买</button>
                                                    <?php else: ?>
                                                        <button class="btn btn-small" disabled>暂不可购</button>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

            <?php elseif ($searched): ?>
                <div class="no-results">
                    <div class="no-results-icon">🚄</div>
                    <h2>未找到符合条件的列车</h2>
                    <p>请尝试调整搜索条件或选择其他日期</p>

                    <div class="quick-search">
                        <p class="quick-search-title">热门路线推荐</p>
                        <div class="quick-search-grid">
                            <a href="?start=北京南站&end=上海虹桥站&date=<?php echo date('Y-m-d', strtotime('+1 day')); ?>" class="quick-search-item">
                                <span class="city-from">北京</span>
                                <span class="city-arrow">→</span>
                                <span class="city-to">上海</span>
                            </a>
                            <a href="?start=上海虹桥站&end=北京南站&date=<?php echo date('Y-m-d', strtotime('+1 day')); ?>" class="quick-search-item">
                                <span class="city-from">上海</span>
                                <span class="city-arrow">→</span>
                                <span class="city-to">北京</span>
                            </a>
                            <a href="?start=广州南站&end=深圳北站&date=<?php echo date('Y-m-d', strtotime('+1 day')); ?>" class="quick-search-item">
                                <span class="city-from">广州</span>
                                <span class="city-arrow">→</span>
                                <span class="city-to">深圳</span>
                            </a>
                            <a href="?start=南京南站&end=杭州东站&date=<?php echo date('Y-m-d', strtotime('+1 day')); ?>" class="quick-search-item">
                                <span class="city-from">南京</span>
                                <span class="city-arrow">→</span>
                                <span class="city-to">杭州</span>
                            </a>
                            <a href="?start=北京南站&end=广州南站&date=<?php echo date('Y-m-d', strtotime('+1 day')); ?>" class="quick-search-item">
                                <span class="city-from">北京</span>
                                <span class="city-arrow">→</span>
                                <span class="city-to">广州</span>
                            </a>
                            <a href="?start=成都东站&end=重庆北站&date=<?php echo date('Y-m-d', strtotime('+1 day')); ?>" class="quick-search-item">
                                <span class="city-from">成都</span>
                                <span class="city-arrow">→</span>
                                <span class="city-to">重庆</span>
                            </a>
                        </div>
                    </div>

                    <div class="all-trains-link">
                        <a href="?date=<?php echo date('Y-m-d', strtotime('+1 day')); ?>" class="btn btn-outline">查看所有列车</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="search-hint">
                    <div class="search-hint-icon">🔍</div>
                    <h2>输入出发地和目的地查询车次</h2>
                    <p>支持模糊搜索，输入城市名即可匹配车站</p>

                    <div class="quick-search">
                        <p class="quick-search-title">热门路线</p>
                        <div class="quick-search-grid">
                            <a href="?start=北京南站&end=上海虹桥站&date=<?php echo date('Y-m-d', strtotime('+1 day')); ?>" class="quick-search-item">
                                <span class="city-from">北京</span>
                                <span class="city-arrow">→</span>
                                <span class="city-to">上海</span>
                            </a>
                            <a href="?start=上海虹桥站&end=北京南站&date=<?php echo date('Y-m-d', strtotime('+1 day')); ?>" class="quick-search-item">
                                <span class="city-from">上海</span>
                                <span class="city-arrow">→</span>
                                <span class="city-to">北京</span>
                            </a>
                            <a href="?start=广州南站&end=深圳北站&date=<?php echo date('Y-m-d', strtotime('+1 day')); ?>" class="quick-search-item">
                                <span class="city-from">广州</span>
                                <span class="city-arrow">→</span>
                                <span class="city-to">深圳</span>
                            </a>
                            <a href="?start=南京南站&end=杭州东站&date=<?php echo date('Y-m-d', strtotime('+1 day')); ?>" class="quick-search-item">
                                <span class="city-from">南京</span>
                                <span class="city-arrow">→</span>
                                <span class="city-to">杭州</span>
                            </a>
                            <a href="?start=北京南站&end=广州南站&date=<?php echo date('Y-m-d', strtotime('+1 day')); ?>" class="quick-search-item">
                                <span class="city-from">北京</span>
                                <span class="city-arrow">→</span>
                                <span class="city-to">广州</span>
                            </a>
                            <a href="?start=成都东站&end=重庆北站&date=<?php echo date('Y-m-d', strtotime('+1 day')); ?>" class="quick-search-item">
                                <span class="city-from">成都</span>
                                <span class="city-arrow">→</span>
                                <span class="city-to">重庆</span>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p class="footer-content">&copy; 2026 火车票预订系统</p>
        </div>
    </footer>

    <style>
        .search-filters {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .search-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr auto;
            gap: 12px;
            align-items: end;
        }
        .search-results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            padding: 12px 16px;
            background: var(--color-white);
            border-radius: var(--border-radius-md);
            box-shadow: var(--shadow-card);
        }
        .results-count {
            font-size: 15px;
            color: var(--color-black);
        }
        .results-count strong {
            color: var(--color-blue);
            font-size: 18px;
        }
        .route-info {
            color: var(--color-gray);
            margin-left: 8px;
        }
        .date-info {
            color: var(--color-gray);
            font-size: 14px;
        }
        .train-card {
            background: var(--color-white);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-card);
            margin-bottom: 16px;
            overflow: hidden;
        }
        .train-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 20px;
            background: linear-gradient(135deg, #fafafa 0%, #ffffff 100%);
            border-bottom: 1px solid #f0f0f0;
        }
        .train-card-main {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .train-no-badge {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 700;
            color: white;
        }
        .train-no-badge.g { background: linear-gradient(135deg, #0071e3, #005bb5); }
        .train-no-badge.d { background: linear-gradient(135deg, #34c759, #248a3d); }
        .train-no-badge.k { background: linear-gradient(135deg, #ff9500, #cc7700); }
        .train-no-badge.t { background: linear-gradient(135deg, #ff3b30, #cc2f26); }
        .train-route {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .station {
            font-size: 16px;
            font-weight: 500;
        }
        .arrow {
            display: flex;
            align-items: center;
            gap: 4px;
            color: var(--color-gray);
        }
        .arrow-line {
            width: 30px;
            height: 2px;
            background: linear-gradient(90deg, var(--color-blue) 0%, var(--color-gray) 100%);
        }
        .train-info-tags {
            display: flex;
            gap: 8px;
        }
        .info-tag {
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }
        .tag-plenty { background: rgba(52, 199, 89, 0.12); color: var(--color-green); }
        .tag-limited { background: rgba(255, 149, 0, 0.12); color: var(--color-orange); }
        .tag-soldout { background: rgba(255, 59, 48, 0.12); color: var(--color-red); }
        .tag-price { background: rgba(0, 113, 227, 0.12); color: var(--color-blue); }
        .train-card-body {
            padding: 16px 20px;
        }
        .train-details {
            display: flex;
            gap: 24px;
            margin-bottom: 16px;
            padding-bottom: 16px;
            border-bottom: 1px dashed #e5e5e5;
        }
        .detail-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .detail-icon {
            font-size: 20px;
        }
        .detail-label {
            font-size: 12px;
            color: var(--color-gray);
        }
        .detail-value {
            font-size: 14px;
            font-weight: 500;
        }
        .detail-value.time {
            font-size: 16px;
            font-weight: 600;
        }
        .time-sep {
            color: var(--color-gray);
            margin: 0 4px;
        }
        .detail-value.price {
            color: var(--color-blue);
            font-size: 16px;
            font-weight: 600;
        }
        .seat-types-section {
            margin-top: 12px;
        }
        .section-title {
            font-size: 13px;
            color: var(--color-gray);
            margin-bottom: 12px;
        }
        .seat-types-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 12px;
        }
        .seat-type-card {
            border: 1px solid #e5e5e5;
            border-radius: 8px;
            padding: 12px;
            text-align: center;
            transition: all 0.2s;
        }
        .seat-type-card:hover {
            border-color: var(--color-blue);
            box-shadow: 0 2px 8px rgba(0, 113, 227, 0.1);
        }
        .seat-type-card.sold-out {
            opacity: 0.5;
        }
        .seat-type-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 6px;
        }
        .seat-type-name {
            font-size: 13px;
            font-weight: 500;
        }
        .seat-status {
            font-size: 11px;
            padding: 2px 6px;
            border-radius: 3px;
        }
        .seat-status.plenty { background: rgba(52, 199, 89, 0.12); color: var(--color-green); }
        .seat-status.limited { background: rgba(255, 149, 0, 0.12); color: var(--color-orange); }
        .seat-status.sold-out { background: rgba(255, 59, 48, 0.12); color: var(--color-red); }
        .seat-type-price {
            font-size: 16px;
            font-weight: 700;
            color: var(--color-blue);
            margin-bottom: 8px;
        }
        .buy-btn {
            width: 100%;
        }
        .no-inventory {
            grid-column: 1 / -1;
            text-align: center;
            padding: 20px;
            color: var(--color-gray);
        }
        .no-results, .search-hint {
            text-align: center;
            padding: 60px 20px;
            background: var(--color-white);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-card);
        }
        .no-results-icon, .search-hint-icon {
            font-size: 64px;
            margin-bottom: 16px;
        }
        .no-results h2, .search-hint h2 {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        .no-results p, .search-hint p {
            color: var(--color-gray);
        }
        .quick-search {
            margin-top: 32px;
        }
        .quick-search-title {
            font-size: 14px;
            color: var(--color-gray);
            margin-bottom: 16px;
        }
        .quick-search-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            max-width: 600px;
            margin: 0 auto;
        }
        .quick-search-item {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 16px;
            background: var(--color-light-gray);
            border-radius: var(--border-radius-md);
            color: var(--color-black);
            font-size: 14px;
            transition: all 0.2s;
        }
        .quick-search-item:hover {
            background: var(--color-blue);
            color: white;
            text-decoration: none;
            transform: translateY(-2px);
        }
        .city-arrow {
            color: var(--color-gray);
        }
        .quick-search-item:hover .city-arrow {
            color: white;
        }
        .all-trains-link {
            margin-top: 24px;
        }
        @media (max-width: 768px) {
            .search-row {
                grid-template-columns: 1fr;
            }
            .train-card-header {
                flex-direction: column;
                gap: 12px;
                align-items: flex-start;
            }
            .train-details {
                flex-wrap: wrap;
            }
            .seat-types-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .quick-search-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 480px) {
            .seat-types-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        .stations-selector {
            margin-top: 24px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }
        .station-select-wrapper {
            background: var(--color-white);
            border-radius: var(--border-radius-lg);
            padding: 20px;
            box-shadow: var(--shadow-card);
        }
        .station-select {
            position: relative;
        }
        .station-select-trigger {
            width: 100%;
            padding: 14px 16px;
            background: var(--color-white);
            border: 2px solid #d2d2d7;
            border-radius: var(--border-radius-md);
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            font-family: inherit;
            font-size: 15px;
            transition: all 0.2s;
        }
        .station-select-trigger:hover {
            border-color: var(--color-blue);
        }
        .station-select-trigger.active {
            border-color: var(--color-blue);
            border-bottom-left-radius: 0;
            border-bottom-right-radius: 0;
        }
        .station-select-value {
            color: var(--color-gray);
        }
        .station-select-value.selected {
            color: var(--color-black);
        }
        .station-select-arrow {
            font-size: 10px;
            color: var(--color-gray);
            transition: transform 0.2s;
        }
        .station-select-trigger.active .station-select-arrow {
            transform: rotate(180deg);
        }
        .station-select-dropdown {
            position: absolute;
            top: 100%;
            left: -2px;
            right: -2px;
            background: var(--color-white);
            border: 2px solid var(--color-blue);
            border-top: none;
            border-bottom-left-radius: var(--border-radius-md);
            border-bottom-right-radius: var(--border-radius-md);
            max-height: 280px;
            overflow-y: auto;
            display: none;
            z-index: 100;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
        }
        .station-select-dropdown.open {
            display: block;
        }
        .station-option {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            cursor: pointer;
            transition: background 0.15s;
        }
        .station-option:hover {
            background: var(--color-light-gray);
        }
        .station-option.selected {
            background: rgba(0, 113, 227, 0.1);
        }
        .station-option input[type="radio"] {
            display: none;
        }
        .station-option-text {
            font-size: 15px;
            color: var(--color-black);
        }
        .station-option.selected .station-option-text {
            color: var(--color-blue);
            font-weight: 500;
        }
        .station-option::before {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: transparent;
            margin-right: 12px;
        }
        .station-option.selected::before {
            background: var(--color-blue);
        }

        @media (max-width: 768px) {
            .stations-selector {
                grid-template-columns: 1fr;
            }
            .stations-grid {
                grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            }
        }
    </style>

    <script>
        var currentOpenDropdown = null;
        var selectedStartStation = '<?php echo addslashes($start); ?>';
        var selectedEndStation = '<?php echo addslashes($end); ?>';

        window.addEventListener('DOMContentLoaded', function() {
            if (selectedStartStation) {
                document.getElementById('start-value').textContent = selectedStartStation;
                document.getElementById('start-value').classList.add('selected');
                var startOption = document.querySelector('#start-dropdown input[value="' + selectedStartStation + '"]');
                if (startOption) {
                    startOption.parentElement.classList.add('selected');
                }
            }
            if (selectedEndStation) {
                document.getElementById('end-value').textContent = selectedEndStation;
                document.getElementById('end-value').classList.add('selected');
                var endOption = document.querySelector('#end-dropdown input[value="' + selectedEndStation + '"]');
                if (endOption) {
                    endOption.parentElement.classList.add('selected');
                }
            }
        });

        function toggleDropdown(type) {
            var dropdown = document.getElementById(type + '-dropdown');
            var trigger = dropdown.previousElementSibling;

            if (dropdown.classList.contains('open')) {
                dropdown.classList.remove('open');
                trigger.classList.remove('active');
                currentOpenDropdown = null;
            } else {
                closeAllDropdowns();
                dropdown.classList.add('open');
                trigger.classList.add('active');
                currentOpenDropdown = dropdown;
            }
        }

        function selectStationValue(type, stationName) {
            var dropdown = document.getElementById(type + '-dropdown');
            var valueSpan = document.getElementById(type + '-value');
            var trigger = dropdown.previousElementSibling;

            dropdown.querySelectorAll('.station-option').forEach(function(opt) {
                opt.classList.remove('selected');
            });

            var selectedOption = dropdown.querySelector('input[value="' + stationName + '"]');
            if (selectedOption) {
                selectedOption.parentElement.classList.add('selected');
            }

            valueSpan.textContent = stationName;
            valueSpan.classList.add('selected');

            var inputField = document.getElementById(type);
            if (inputField) {
                inputField.value = stationName;
            }

            dropdown.classList.remove('open');
            trigger.classList.remove('active');
            currentOpenDropdown = null;
        }

        function closeAllDropdowns() {
            document.querySelectorAll('.station-select-dropdown').forEach(function(d) {
                d.classList.remove('open');
            });
            document.querySelectorAll('.station-select-trigger').forEach(function(t) {
                t.classList.remove('active');
            });
        }

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.station-select')) {
                closeAllDropdowns();
            }
        });

        document.querySelectorAll('.station-option').forEach(function(opt) {
            opt.addEventListener('mouseenter', function() {
                this.style.background = '#f5f5f7';
            });
            opt.addEventListener('mouseleave', function() {
                if (!this.classList.contains('selected')) {
                    this.style.background = '';
                }
            });
        });
    </script>
    <div id="quick-buy-modal" class="modal-overlay" style="display:none;">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">快速购票</h2>
                <button class="modal-close" onclick="closeQuickBuyModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="quick-buy-train-info">
                    <div class="quick-buy-train-no" id="modal-train-no"></div>
                    <div class="quick-buy-route">
                        <span id="modal-start-station"></span>
                        <span class="arrow-icon">→</span>
                        <span id="modal-end-station"></span>
                    </div>
                    <div class="quick-buy-time-info">
                        <span id="modal-start-time"></span>
                        <span class="time-sep">|</span>
                        <span id="modal-duration"></span>
                        <span class="time-sep">|</span>
                        <span id="modal-date"></span>
                    </div>
                </div>
                <div class="quick-buy-seat-info">
                    <div class="seat-info-label">座位类型</div>
                    <div class="seat-info-value" id="modal-seat-type"></div>
                    <div class="seat-info-price" id="modal-price"></div>
                </div>
                <form id="quick-buy-form" method="post" action="buy.php">
                    <?php echo CSRF::getField(); ?>
                    <input type="hidden" name="quick_buy" value="1">
                    <input type="hidden" name="train_id" id="modal-train-id" value="">
                    <input type="hidden" name="travel_date" id="modal-travel-date" value="">
                    <input type="hidden" name="seat_type_id" id="modal-seat-type-id" value="">
                    <div class="form-group">
                        <label class="form-label" for="modal-passenger-name">乘车人姓名</label>
                        <input type="text" id="modal-passenger-name" name="passenger_name" class="form-input"
                               placeholder="请输入真实姓名" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="modal-passenger-id">身份证号</label>
                        <input type="text" id="modal-passenger-id" name="passenger_id_card" class="form-input"
                               placeholder="请输入18位身份证号" required maxlength="18">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="modal-passenger-phone">手机号（选填）</label>
                        <input type="tel" id="modal-passenger-phone" name="passenger_phone" class="form-input"
                               placeholder="用于接收订单通知">
                    </div>
                    <div class="quick-buy-total">
                        <span class="total-label">应付金额</span>
                        <span class="total-value" id="modal-total-price"></span>
                    </div>
                    <button type="submit" class="btn btn-primary btn-full" id="quick-buy-submit">
                        确认购票
                    </button>
                </form>
            </div>
        </div>
    </div>

    <style>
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
            z-index: 2000;
            animation: fadeIn 0.2s ease;
        }
        .modal-content {
            background: var(--color-white);
            border-radius: var(--border-radius-lg);
            width: 100%;
            max-width: 420px;
            max-height: 90vh;
            overflow-y: auto;
            animation: slideUp 0.3s ease;
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 24px;
            border-bottom: 1px solid #f0f0f0;
        }
        .modal-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--color-black);
        }
        .modal-close {
            width: 32px;
            height: 32px;
            border: none;
            background: transparent;
            font-size: 24px;
            color: var(--color-gray);
            cursor: pointer;
            border-radius: 50%;
            transition: background 0.2s;
        }
        .modal-close:hover {
            background: var(--color-light-gray);
        }
        .modal-body {
            padding: 24px;
        }
        .quick-buy-train-info {
            background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
            border-radius: var(--border-radius-md);
            padding: 16px;
            margin-bottom: 20px;
            text-align: center;
        }
        .quick-buy-train-no {
            font-size: 18px;
            font-weight: 700;
            color: var(--color-blue);
            margin-bottom: 8px;
        }
        .quick-buy-route {
            font-size: 16px;
            font-weight: 500;
            color: var(--color-black);
            margin-bottom: 8px;
        }
        .arrow-icon {
            margin: 0 8px;
            color: var(--color-blue);
        }
        .quick-buy-time-info {
            font-size: 13px;
            color: var(--color-gray);
        }
        .time-sep {
            margin: 0 6px;
            color: #d2d2d7;
        }
        .quick-buy-seat-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 16px;
            background: rgba(0, 113, 227, 0.05);
            border-radius: var(--border-radius-sm);
            margin-bottom: 20px;
        }
        .seat-info-label {
            font-size: 13px;
            color: var(--color-gray);
        }
        .seat-info-value {
            font-size: 15px;
            font-weight: 600;
            color: var(--color-black);
        }
        .seat-info-price {
            font-size: 18px;
            font-weight: 700;
            color: var(--color-blue);
        }
        .quick-buy-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 0;
            border-top: 1px dashed #e5e5e5;
            margin-bottom: 16px;
        }
        .total-label {
            font-size: 15px;
            font-weight: 500;
            color: var(--color-black);
        }
        .total-value {
            font-size: 22px;
            font-weight: 700;
            color: var(--color-red);
        }
        .btn-full {
            width: 100%;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes slideUp {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
    </style>

    <script>
        function showQuickBuyModal(btn) {
            var trainId = btn.dataset.trainId;
            var seatTypeId = btn.dataset.seatTypeId;
            var travelDate = btn.dataset.date;

            if (!trainId || !seatTypeId || !travelDate) {
                alert('参数错误：班次或场次信息不完整，请刷新页面后重试');
                return false;
            }

            var modal = document.getElementById('quick-buy-modal');
            modal.style.display = 'flex';

            document.getElementById('modal-train-id').value = trainId;
            document.getElementById('modal-travel-date').value = travelDate;
            document.getElementById('modal-seat-type-id').value = seatTypeId;
            document.getElementById('modal-train-no').textContent = btn.dataset.trainNo || '';
            document.getElementById('modal-start-station').textContent = btn.dataset.startStation || '';
            document.getElementById('modal-end-station').textContent = btn.dataset.endStation || '';
            document.getElementById('modal-start-time').textContent = btn.dataset.startTime || '';
            document.getElementById('modal-duration').textContent = btn.dataset.duration || '';
            document.getElementById('modal-date').textContent = travelDate;
            document.getElementById('modal-seat-type').textContent = btn.dataset.seatTypeName || '';
            document.getElementById('modal-price').textContent = '¥' + (btn.dataset.price || '0.00');
            document.getElementById('modal-total-price').textContent = '¥' + (btn.dataset.price || '0.00');

            document.body.style.overflow = 'hidden';
            document.getElementById('modal-passenger-name').focus();
        }

        function closeQuickBuyModal() {
            var modal = document.getElementById('quick-buy-modal');
            modal.style.display = 'none';
            document.body.style.overflow = '';

            document.getElementById('quick-buy-form').reset();
        }

        document.getElementById('quick-buy-modal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeQuickBuyModal();
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeQuickBuyModal();
            }
        });

        document.getElementById('quick-buy-form').addEventListener('submit', function(e) {
            var trainId = document.getElementById('modal-train-id').value;
            var seatTypeId = document.getElementById('modal-seat-type-id').value;
            var travelDate = document.getElementById('modal-travel-date').value;

            if (!trainId || !seatTypeId || !travelDate) {
                e.preventDefault();
                alert('参数错误：班次或场次信息不完整');
                return false;
            }

            var passengerName = document.getElementById('modal-passenger-name').value;
            var passengerId = document.getElementById('modal-passenger-id').value;

            if (!passengerName || !passengerId) {
                e.preventDefault();
                alert('请填写完整的乘客信息');
                return false;
            }

            var submitBtn = document.getElementById('quick-buy-submit');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = '正在提交...';
            }

            return true;
        });
    </script>
</body>
</html>
