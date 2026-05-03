<?php include __DIR__ . '/../config.php';

require_admin();

require_once __DIR__ . '/../core/SecurityScanner.php';

$scanner = new SecurityScanner();
$results = $scanner->scan();
$summary = $scanner->getSummary();
$score = $scanner->getSecurityScore();
$recommendations = $scanner->getRecommendations();

$severityLabels = [
    'critical' => '严重',
    'high' => '高危',
    'medium' => '中危',
    'low' => '低危'
];

$severityColors = [
    'critical' => '#dc3545',
    'high' => '#fd7e14',
    'medium' => '#ffc107',
    'low' => '#17a2b8'
];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>安全漏洞扫描 - 管理后台</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .security-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        .security-score {
            font-size: 48px;
            font-weight: bold;
            padding: 20px 40px;
            border-radius: 12px;
            text-align: center;
        }
        .score-excellent { background: #d4edda; color: #155724; }
        .score-good { background: #fff3cd; color: #856404; }
        .score-warning { background: #f8d7da; color: #721c24; }
        .score-danger { background: #f8d7da; color: #721c24; }

        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .summary-card {
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        .summary-card.critical { background: #f8d7da; border: 2px solid #dc3545; }
        .summary-card.high { background: #fff3cd; border: 2px solid #fd7e14; }
        .summary-card.medium { background: #fff3cd; border: 2px solid #ffc107; }
        .summary-card.low { background: #d1ecf1; border: 2px solid #17a2b8; }
        .summary-card .number {
            font-size: 32px;
            font-weight: bold;
        }
        .summary-card .label {
            font-size: 14px;
            margin-top: 8px;
        }

        .vulnerability-list {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .vulnerability-item {
            padding: 16px 20px;
            border-bottom: 1px solid #eee;
        }
        .vulnerability-item:last-child {
            border-bottom: none;
        }
        .vuln-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }
        .vuln-title {
            font-weight: bold;
            font-size: 16px;
        }
        .vuln-badge {
            padding: 4px 12px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            color: #fff;
        }
        .vuln-location {
            color: #666;
            font-size: 14px;
            margin-bottom: 8px;
        }
        .vuln-code {
            background: #f4f4f4;
            padding: 12px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            overflow-x: auto;
            margin-bottom: 8px;
            white-space: pre;
        }
        .vuln-recommendation {
            color: #28a745;
            font-size: 14px;
        }
        .recommendation-box {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 24px;
        }
        .recommendation-box h3 {
            margin-top: 0;
            color: #0c5460;
        }
        .recommendation-item {
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid #bee5eb;
        }
        .recommendation-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        .recommendation-item strong {
            color: #155724;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <a href="../index.php" class="navbar-logo">火车票购买</a>
            <div class="navbar-links">
                <a href="../index.php">返回前台</a>
                <a href="../logout.php">退出</a>
            </div>
        </div>
    </nav>

    <div class="admin-layout">
        <aside class="admin-sidebar">
            <ul class="admin-sidebar-menu">
                <li><a href="index.php">概览</a></li>
                <li><a href="trains.php">车次管理</a></li>
                <li><a href="orders.php">订单管理</a></li>
                <li><a href="admins.php">管理员列表</a></li>
                <li><a href="passengers.php">乘客列表</a></li>
                <li><a href="security.php" class="active">安全扫描</a></li>
            </ul>
        </aside>

        <main class="admin-main">
            <div class="admin-header">
                <h1 class="admin-title">安全漏洞扫描</h1>
            </div>

            <div class="security-header">
                <div>
                    <h2>系统安全评分</h2>
                    <p style="color: #666; margin-top: 8px;">基于代码静态分析的安全评分</p>
                </div>
                <div class="security-score <?php
                    if ($score >= 90) echo 'score-excellent';
                    elseif ($score >= 70) echo 'score-good';
                    elseif ($score >= 50) echo 'score-warning';
                    else echo 'score-danger';
                ?>">
                    <?php echo $score; ?><span style="font-size: 24px;">/100</span>
                </div>
            </div>

            <div class="summary-cards">
                <div class="summary-card critical">
                    <div class="number" style="color: #dc3545;"><?php echo $summary['critical']; ?></div>
                    <div class="label">严重漏洞</div>
                </div>
                <div class="summary-card high">
                    <div class="number" style="color: #fd7e14;"><?php echo $summary['high']; ?></div>
                    <div class="label">高危漏洞</div>
                </div>
                <div class="summary-card medium">
                    <div class="number" style="color: #856404;"><?php echo $summary['medium']; ?></div>
                    <div class="label">中危漏洞</div>
                </div>
                <div class="summary-card low">
                    <div class="number" style="color: #17a2b8;"><?php echo $summary['low']; ?></div>
                    <div class="label">低危风险</div>
                </div>
            </div>

            <?php if (!empty($recommendations)): ?>
            <div class="recommendation-box">
                <h3>修复建议汇总</h3>
                <?php foreach ($recommendations as $rec): ?>
                <div class="recommendation-item">
                    <strong><?php echo h($rec['name']); ?></strong> (发现 <?php echo $rec['count']; ?> 处)
                    <br>
                    <span style="color: #0c5460;"><?php echo h($rec['recommendation']); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <?php if (empty($results)): ?>
            <div style="background: #d4edda; padding: 40px; border-radius: 8px; text-align: center;">
                <div style="font-size: 48px; margin-bottom: 16px;">✓</div>
                <h2 style="color: #155724; margin: 0;">未发现明显安全漏洞</h2>
                <p style="color: #155724; margin-top: 8px;">您的代码通过了基础安全扫描</p>
            </div>
            <?php else: ?>
            <h2 style="margin-bottom: 16px;">发现的安全问题 (共 <?php echo count($results); ?> 处)</h2>
            <div class="vulnerability-list">
                <?php foreach ($results as $vuln): ?>
                <div class="vulnerability-item">
                    <div class="vuln-header">
                        <span class="vuln-title"><?php echo h($vuln['name']); ?></span>
                        <span class="vuln-badge" style="background: <?php echo $severityColors[$vuln['severity']]; ?>;">
                            <?php echo $severityLabels[$vuln['severity']]; ?>
                        </span>
                    </div>
                    <div class="vuln-location">
                        文件: <code><?php echo h($vuln['file']); ?></code> &nbsp;|&nbsp; 行号: <?php echo $vuln['line']; ?>
                    </div>
                    <pre class="vuln-code"><?php echo h($vuln['code']); ?></pre>
                    <div class="vuln-recommendation">
                        <strong>建议:</strong> <?php echo h($vuln['recommendation']); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>