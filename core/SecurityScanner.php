<?php

class SecurityScanner
{
    private $results = [];
    private $scanPath;
    private $vulnerabilities = [];

    public function __construct(string $scanPath = null)
    {
        $this->scanPath = $scanPath ?? dirname(__DIR__);
        $this->vulnerabilities = [
            'sql_injection' => [
                'name' => 'SQL注入漏洞',
                'severity' => 'high',
                'patterns' => [
                    '/\$_(GET|POST|REQUEST)\s*\[\s*[\'"]([^\'"]+)[\'"]\s*\]\s*.*?\s*(SELECT|INSERT|UPDATE|DELETE|DROP|UNION)/i',
                    '/query\s*\(\s*["\'].*?\$/i',
                    '/exec\s*\(\s*["\'].*?\$/i',
                    '/mysqli_query\s*\(\s*\$[^,]+,\s*["\'].*?\$/i',
                ],
                'recommendation' => '使用参数化查询或预处理语句'
            ],
            'xss' => [
                'name' => 'XSS跨站脚本漏洞',
                'severity' => 'high',
                'patterns' => [
                    '/echo\s+\$_(GET|POST|REQUEST)\s*\[\s*[\'"][^\'"]+[\'"]\s*\]/',
                    '/echo\s+[^;]*?\.(GET|POST|REQUEST)\s*\[\s*[\'"][^\'"]+[\'"]\s*\]/',
                    '/print\s+\$_(GET|POST|REQUEST)/',
                ],
                'recommendation' => '使用htmlspecialchars()或htmlentities()进行输出编码'
            ],
            'csrf' => [
                'name' => 'CSRF跨站请求伪造',
                'severity' => 'medium',
                'patterns' => [
                    '/if\s*\(\s*!\s*isset\s*\(\s*\$_(GET|POST)\s*\[\s*[\'"]?csrf_token[\'"]?\s*\]\s*\)/i',
                ],
                'recommendation' => '实现CSRF token验证机制'
            ],
            'file_inclusion' => [
                'name' => '文件包含漏洞',
                'severity' => 'high',
                'patterns' => [
                    '/include\s*\(\s*\$_(GET|POST|REQUEST)/i',
                    '/require\s*\(\s*\$_(GET|POST|REQUEST)/i',
                    '/include_once\s*\(\s*\$_(GET|POST|REQUEST)/i',
                    '/require_once\s*\(\s*\$_(GET|POST|REQUEST)/i',
                ],
                'recommendation' => '避免使用用户输入直接包含文件，使用白名单验证'
            ],
            'command_injection' => [
                'name' => '命令注入漏洞',
                'severity' => 'critical',
                'patterns' => [
                    '/system\s*\(\s*["\'].*?\$/i',
                    '/exec\s*\(\s*["\'].*?\$/i',
                    '/shell_exec\s*\(\s*["\'].*?\$/i',
                    '/passthru\s*\(\s*["\'].*?\$/i',
                    '/popen\s*\(\s*["\'].*?\$/i',
                ],
                'recommendation' => '避免使用用户输入执行系统命令，使用白名单验证'
            ],
            'path_traversal' => [
                'name' => '路径遍历漏洞',
                'severity' => 'high',
                'patterns' => [
                    '/readfile\s*\(\s*\$_(GET|POST|REQUEST)/i',
                    '/file_get_contents\s*\(\s*\$_(GET|POST|REQUEST)/i',
                    '/fopen\s*\(\s*\$_(GET|POST|REQUEST)/i',
                ],
                'recommendation' => '对用户输入进行严格验证，使用basename()和realpath()'
            ],
            'weak_password' => [
                'name' => '弱密码风险',
                'severity' => 'medium',
                'patterns' => [
                    '/password_hash\s*\(\s*\$password\s*,\s*PASSWORD_DEFAULT/i',
                ],
                'recommendation' => '确保使用强密码策略，建议使用bcrypt或argon2'
            ],
            'session_fixation' => [
                'name' => '会话固定漏洞',
                'severity' => 'medium',
                'patterns' => [
                    '/session_regenerate_id\s*\(\s*false\s*\)/i',
                ],
                'recommendation' => '在用户登录后调用session_regenerate_id(true)'
            ],
            'debug_mode' => [
                'name' => '调试模式开启风险',
                'severity' => 'low',
                'patterns' => [
                    '/ini_set\s*\(\s*["\']display_errors["\']\s*,\s*["\']1["\']\s*\)/i',
                    '/error_reporting\s*\(\s*(E_ALL|~0)\s*\)/i',
                ],
                'recommendation' => '生产环境应关闭错误显示'
            ],
            'https_missing' => [
                'name' => '缺少HTTPS',
                'severity' => 'medium',
                'patterns' => [
                    '/\$_(SERVER|ENV)\s*\[\s*["\']HTTPS["\']\s*\]\s*!==\s*["\']on["\']/i',
                ],
                'recommendation' => '生产环境应强制使用HTTPS'
            ]
        ];
    }

    public function scan(): array
    {
        $this->results = [];
        $this->scanDirectory($this->scanPath);
        return $this->results;
    }

    private function scanDirectory(string $dir): void
    {
        $files = scandir($dir);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..' || $file === '.trae') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $file;
            if (is_dir($path)) {
                $this->scanDirectory($path);
            } elseif (is_file($path) && pathinfo($path, PATHINFO_EXTENSION) === 'php') {
                $this->scanFile($path);
            }
        }
    }

    private function scanFile(string $filePath): void
    {
        $content = file_get_contents($filePath);
        $relativePath = str_replace($this->scanPath . DIRECTORY_SEPARATOR, '', $filePath);

        foreach ($this->vulnerabilities as $type => $vuln) {
            foreach ($vuln['patterns'] as $pattern) {
                if (preg_match_all($pattern, $content, $matches, PREG_OFFSET_CAPTURE)) {
                    foreach ($matches[0] as $match) {
                        $lineNumber = $this->getLineNumber($content, $match[1]);
                        $codeSnippet = $this->getCodeSnippet($content, $match[1], $lineNumber);

                        $this->results[] = [
                            'file' => $relativePath,
                            'line' => $lineNumber,
                            'type' => $type,
                            'name' => $vuln['name'],
                            'severity' => $vuln['severity'],
                            'code' => $codeSnippet,
                            'recommendation' => $vuln['recommendation']
                        ];
                    }
                }
            }
        }
    }

    private function getLineNumber(string $content, int $offset): int
    {
        return substr_count(substr($content, 0, $offset), "\n") + 1;
    }

    private function getCodeSnippet(string $content, int $offset, int $lineNumber, int $context = 2): string
    {
        $lines = explode("\n", $content);
        $start = max(0, $lineNumber - $context - 1);
        $end = min(count($lines), $lineNumber + $context);

        $snippet = [];
        for ($i = $start; $i < $end; $i++) {
            $prefix = ($i + 1 === $lineNumber) ? '>> ' : '   ';
            $snippet[] = $prefix . ($i + 1) . ': ' . $lines[$i];
        }

        return implode("\n", $snippet);
    }

    public function getSummary(): array
    {
        $summary = [
            'total' => count($this->results),
            'critical' => 0,
            'high' => 0,
            'medium' => 0,
            'low' => 0,
            'by_type' => []
        ];

        foreach ($this->results as $result) {
            $summary[$result['severity']]++;
            if (!isset($summary['by_type'][$result['type']])) {
                $summary['by_type'][$result['type']] = [
                    'name' => $result['name'],
                    'count' => 0
                ];
            }
            $summary['by_type'][$result['type']]['count']++;
        }

        return $summary;
    }

    public function getSecurityScore(): int
    {
        if (empty($this->results)) {
            return 100;
        }

        $deductions = 0;
        foreach ($this->results as $result) {
            switch ($result['severity']) {
                case 'critical':
                    $deductions += 20;
                    break;
                case 'high':
                    $deductions += 10;
                    break;
                case 'medium':
                    $deductions += 5;
                    break;
                case 'low':
                    $deductions += 2;
                    break;
            }
        }

        return max(0, 100 - $deductions);
    }

    public function getRecommendations(): array
    {
        $recommendations = [];
        foreach ($this->results as $result) {
            if (!isset($recommendations[$result['type']])) {
                $recommendations[$result['type']] = [
                    'name' => $result['name'],
                    'recommendation' => $result['recommendation'],
                    'count' => 0
                ];
            }
            $recommendations[$result['type']]['count']++;
        }
        return $recommendations;
    }
}