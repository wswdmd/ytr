<?php

class Validator
{
    private $errors = [];

    public function required(string $field, string $value, string $message = null): Validator
    {
        if (empty(trim($value))) {
            $this->errors[$field][] = $message ?? "{$field}不能为空";
        }
        return $this;
    }

    public function minLength(string $field, string $value, int $length, string $message = null): Validator
    {
        if (mb_strlen($value) < $length) {
            $this->errors[$field][] = $message ?? "{$field}长度不能少于{$length}个字符";
        }
        return $this;
    }

    public function maxLength(string $field, string $value, int $length, string $message = null): Validator
    {
        if (mb_strlen($value) > $length) {
            $this->errors[$field][] = $message ?? "{$field}长度不能超过{$length}个字符";
        }
        return $this;
    }

    public function email(string $field, string $value, string $message = null): Validator
    {
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field][] = $message ?? "{$field}格式不正确";
        }
        return $this;
    }

    public function phone(string $field, string $value, string $message = null): Validator
    {
        if (!preg_match('/^1[3-9]\d{9}$/', $value)) {
            $this->errors[$field][] = $message ?? "{$field}格式不正确";
        }
        return $this;
    }

    public function idCard(string $field, string $value, string $message = null): Validator
    {
        if (!preg_match('/^[1-9]\d{5}(18|19|20)\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])\d{3}[\dXx]$/', $value)) {
            $this->errors[$field][] = $message ?? "{$field}格式不正确";
        }
        return $this;
    }

    public function pattern(string $field, string $value, string $pattern, string $message = null): Validator
    {
        if (!preg_match($pattern, $value)) {
            $this->errors[$field][] = $message ?? "{$field}格式不正确";
        }
        return $this;
    }

    public function equals(string $field, string $value, string $compareField, string $compareValue, string $message = null): Validator
    {
        if ($value !== $compareValue) {
            $this->errors[$field][] = $message ?? "{$field}与{$compareField}不一致";
        }
        return $this;
    }

    public function in(string $field, string $value, array $allowed, string $message = null): Validator
    {
        if (!in_array($value, $allowed)) {
            $this->errors[$field][] = $message ?? "{$field}值不允许";
        }
        return $this;
    }

    public function isUnique(string $field, string $value, string $table, string $column, int $excludeId = null, string $message = null): Validator
    {
        $sql = "SELECT COUNT(*) FROM {$table} WHERE {$column} = ?";
        $params = [$value];

        if ($excludeId !== null) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        $count = Database::fetch($sql, $params);
        if ($count && $count['COUNT(*)'] > 0) {
            $this->errors[$field][] = $message ?? "{$field}已被使用";
        }
        return $this;
    }

    public function exists(string $field, string $value, string $table, string $column, string $message = null): Validator
    {
        $sql = "SELECT COUNT(*) FROM {$table} WHERE {$column} = ?";
        $count = Database::fetch($sql, [$value]);
        if (!$count || $count['COUNT(*)'] == 0) {
            $this->errors[$field][] = $message ?? "{$field}不存在";
        }
        return $this;
    }

    public function numeric(string $field, $value, string $message = null): Validator
    {
        if (!is_numeric($value)) {
            $this->errors[$field][] = $message ?? "{$field}必须是数字";
        }
        return $this;
    }

    public function positive(string $field, $value, string $message = null): Validator
    {
        if (!is_numeric($value) || $value <= 0) {
            $this->errors[$field][] = $message ?? "{$field}必须是正数";
        }
        return $this;
    }

    public function date(string $field, string $value, string $message = null): Validator
    {
        $d = DateTime::createFromFormat('Y-m-d', $value);
        if (!($d && $d->format('Y-m-d') === $value)) {
            $this->errors[$field][] = $message ?? "{$field}日期格式不正确";
        }
        return $this;
    }

    public function datetime(string $field, string $value, string $message = null): Validator
    {
        $d = DateTime::createFromFormat('Y-m-d H:i:s', $value);
        if (!($d && $d->format('Y-m-d H:i:s') === $value)) {
            $this->errors[$field][] = $message ?? "{$field}日期时间格式不正确";
        }
        return $this;
    }

    public function futureDate(string $field, string $value, string $message = null): Validator
    {
        $inputDate = strtotime($value);
        $today = strtotime(date('Y-m-d'));

        if ($inputDate === false || $inputDate < $today) {
            $this->errors[$field][] = $message ?? "{$field}必须是未来的日期";
        }
        return $this;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function hasErrors(): bool
    {
        return !empty($this->errors);
    }

    public function getFirstError(string $field): string
    {
        return $this->errors[$field][0] ?? '';
    }

    public function getFirstErrorMessage(): string
    {
        foreach ($this->errors as $fieldErrors) {
            return $fieldErrors[0];
        }
        return '';
    }
}
