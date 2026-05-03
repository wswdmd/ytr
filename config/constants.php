<?php

define('ORDER_STATUS_PENDING', 'pending');
define('ORDER_STATUS_PAID', 'paid');
define('ORDER_STATUS_REFUNDED', 'refunded');

define('USER_STATUS_ACTIVE', 1);
define('USER_STATUS_INACTIVE', 0);

define('TRAIN_STATUS_RUNNING', 1);
define('TRAIN_STATUS_STOPPED', 0);

define('SEAT_STATUS_AVAILABLE', 1);
define('SEAT_STATUS_OCCUPIED', 0);

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'train_ticket');
define('DB_USER', 'train_ticket');
define('DB_PASS', '123456');
define('DB_CHARSET', 'utf8mb4');

define('SESSION_LIFETIME', 1800);
define('SESSION_NAME', 'TRAIN_SESSION');

define('CSRF_TOKEN_NAME', 'csrf_token');
define('CSRF_TOKEN_LENGTH', 32);

define('PASSWORD_COST', 12);
