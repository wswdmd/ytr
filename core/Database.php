<?php

class Database
{
    private static $instance = null;
    private static $allowedTables = [
        'users', 'trains', 'stations', 'orders', 'order_details',
        'passengers', 'seats', 'ticket_inventory', 'price_rules',
        'admin_users', 'audit_log', 'session'
    ];
    private static $allowedColumns = [
        'id', 'username', 'password', 'real_name', 'id_card', 'phone', 'email',
        'train_no', 'train_type', 'start_station', 'end_station', 'start_time',
        'end_time', 'duration_minutes', 'total_seats', 'price', 'status',
        'seat_type', 'car_number', 'seat_number', 'is_available',
        'order_no', 'user_id', 'passenger_id', 'travel_date', 'departure_time',
        'arrival_time', 'seat_id', 'seat_class', 'seat_status',
        'name', 'gender', 'birth_date', 'id_card_number', 'phone_number',
        'created_at', 'updated_at', 'is_admin', 'last_login', 'login_attempts',
        'locked_until', 'csrf_token', 'user_agent', 'ip_address',
        'action', 'entity_type', 'entity_id', 'old_value', 'new_value',
        'train_id', 'seat_type_id', 'total_tickets', 'sold_tickets', 'available_tickets',
        'order_number', 'passenger_name', 'passenger_id_card', 'passenger_phone',
        'departure_station', 'arrival_station', 'payment_method', 'payment_time',
        'refund_time', 'update_time', 'create_time', 'is_window', 'is_aisle',
        'carriage_number', 'price_multiplier', 'type_code', 'type_name',
        'description', 'station_name', 'city', 'province', 'station_code',
        'running_days', 'seats_business', 'seats_first_class', 'seats_second_class',
        'seats_sleeper_soft', 'seats_sleeper_hard', 'seats_ordinary', 'relation',
        'is_default', 'receiver_name', 'detail_address', 'postal_code', 'district'
    ];

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $config = require __DIR__ . '/../config/database.php';

            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $config['host'],
                $config['port'],
                $config['dbname'],
                $config['charset']
            );

            self::$instance = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                $config['options']
            );
        }

        return self::$instance;
    }

    public static function validateTableName(string $table): bool
    {
        return in_array($table, self::$allowedTables, true);
    }

    public static function validateColumnName(string $column): bool
    {
        return in_array($column, self::$allowedColumns, true) && preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $column);
    }

    public static function sanitizeIdentifier(string $identifier): string
    {
        return '`' . str_replace('`', '', $identifier) . '`';
    }

    public static function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }

    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function fetch(string $sql, array $params = []): array
    {
        $result = self::query($sql, $params)->fetch();
        return $result ?: [];
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function insert(string $table, array $data): int
    {
        if (!self::validateTableName($table)) {
            throw new InvalidArgumentException("Invalid table name: {$table}");
        }

        $columns = array_keys($data);
        $invalidColumns = array_filter($columns, function($col) { return !self::validateColumnName($col); });
        if (!empty($invalidColumns)) {
            throw new InvalidArgumentException("Invalid column names: " . implode(', ', $invalidColumns));
        }

        $sanitizedColumns = array_map([self::class, 'sanitizeIdentifier'], $columns);
        $columnStr = implode(', ', $sanitizedColumns);
        $placeholders = ':' . implode(', :', $columns);

        $sql = "INSERT INTO {$table} ({$columnStr}) VALUES ({$placeholders})";
        self::query($sql, $data);

        return (int) self::getInstance()->lastInsertId();
    }

    public static function replace(string $table, array $data): int
    {
        if (!self::validateTableName($table)) {
            throw new InvalidArgumentException("Invalid table name: {$table}");
        }

        $columns = array_keys($data);
        $invalidColumns = array_filter($columns, function($col) { return !self::validateColumnName($col); });
        if (!empty($invalidColumns)) {
            throw new InvalidArgumentException("Invalid column names: " . implode(', ', $invalidColumns));
        }

        $sanitizedColumns = array_map([self::class, 'sanitizeIdentifier'], $columns);
        $columnStr = implode(', ', $sanitizedColumns);
        $placeholders = ':' . implode(', :', $columns);

        $sql = "REPLACE INTO {$table} ({$columnStr}) VALUES ({$placeholders})";
        self::query($sql, $data);

        return (int) self::getInstance()->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        if (!self::validateTableName($table)) {
            throw new InvalidArgumentException("Invalid table name: {$table}");
        }

        $columns = array_keys($data);
        $invalidColumns = array_filter($columns, function($col) { return !self::validateColumnName($col); });
        if (!empty($invalidColumns)) {
            throw new InvalidArgumentException("Invalid column names: " . implode(', ', $invalidColumns));
        }

        $set = [];
        foreach ($columns as $column) {
            $set[] = self::sanitizeIdentifier($column) . " = :{$column}";
        }
        $setStr = implode(', ', $set);

        $params = $data;
        if (!empty($whereParams)) {
            if (strpos($where, '?') !== false) {
                $whereParts = explode('?', $where);
                $newWhere = '';
                foreach ($whereParts as $i => $part) {
                    $newWhere .= $part;
                    if ($i < count($whereParts) - 1) {
                        $paramName = '_where_param_' . $i;
                        $newWhere .= ':' . $paramName;
                        $params[$paramName] = $whereParams[$i];
                    }
                }
                $where = $newWhere;
            } else {
                $params = array_merge($data, $whereParams);
            }
        }

        $sql = "UPDATE {$table} SET {$setStr} WHERE {$where}";
        $stmt = self::query($sql, $params);

        return $stmt->rowCount();
    }

    public static function delete(string $table, string $where, array $params = []): int
    {
        if (!self::validateTableName($table)) {
            throw new InvalidArgumentException("Invalid table name: {$table}");
        }

        $sql = "DELETE FROM {$table} WHERE {$where}";
        $stmt = self::query($sql, $params);
        return $stmt->rowCount();
    }

    public static function beginTransaction(): bool
    {
        return self::getInstance()->beginTransaction();
    }

    public static function commit(): bool
    {
        return self::getInstance()->commit();
    }

    public static function rollBack(): bool
    {
        return self::getInstance()->rollBack();
    }

    public static function getForUpdate(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::getInstance()->prepare($sql . ' FOR UPDATE');
        $stmt->execute($params);
        return $stmt;
    }

    private function __construct() {}
    private function __clone() {}
}
