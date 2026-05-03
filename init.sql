-- 火车票订票系统数据库
DROP DATABASE IF EXISTS train_ticket;
CREATE DATABASE train_ticket DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci;
USE train_ticket;

-- 用户表
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL UNIQUE COMMENT '用户名',
    password VARCHAR(255) NOT NULL COMMENT '密码',
    real_name VARCHAR(80) COMMENT '真实姓名',
    id_card VARCHAR(18) UNIQUE COMMENT '身份证号',
    phone VARCHAR(20) COMMENT '手机号',
    email VARCHAR(120) COMMENT '邮箱',
    is_admin TINYINT(1) DEFAULT 0 COMMENT '是否管理员',
    status TINYINT(1) DEFAULT 1 COMMENT '账号状态',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 车站表
CREATE TABLE IF NOT EXISTS stations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    station_name VARCHAR(80) NOT NULL UNIQUE COMMENT '车站名称',
    city VARCHAR(80) NOT NULL COMMENT '所在城市',
    province VARCHAR(80) NOT NULL COMMENT '所在省份',
    station_code VARCHAR(20) NOT NULL UNIQUE COMMENT '车站代码'
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 列车表
CREATE TABLE IF NOT EXISTS trains (
    id INT AUTO_INCREMENT PRIMARY KEY,
    train_no VARCHAR(20) NOT NULL UNIQUE COMMENT '列车车次',
    train_type VARCHAR(20) NOT NULL COMMENT '列车类型：高铁G、动车D、普快K、特快T',
    start_station VARCHAR(80) NOT NULL COMMENT '出发站',
    end_station VARCHAR(80) NOT NULL COMMENT '到达站',
    start_time DATETIME NOT NULL COMMENT '出发时间',
    end_time DATETIME NOT NULL COMMENT '到达时间',
    duration_minutes INT NOT NULL COMMENT '行程时长（分钟）',
    price DECIMAL(10,2) NOT NULL COMMENT '基准票价',
    total_seats INT DEFAULT 200 COMMENT '总座位数',
    seats_business INT DEFAULT 0 COMMENT '商务座数量',
    seats_first_class INT DEFAULT 0 COMMENT '一等座数量',
    seats_second_class INT DEFAULT 0 COMMENT '二等座数量',
    seats_sleeper_soft INT DEFAULT 0 COMMENT '软卧数量',
    seats_sleeper_hard INT DEFAULT 0 COMMENT '硬卧数量',
    seats_ordinary INT DEFAULT 0 COMMENT '硬座数量',
    running_days VARCHAR(20) DEFAULT '1234567' COMMENT '运行日',
    status TINYINT(1) DEFAULT 1 COMMENT '状态：1-正常，0-停运',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_route_date (start_station, end_station, start_time, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 座位类型表
CREATE TABLE IF NOT EXISTS seat_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type_code VARCHAR(20) NOT NULL UNIQUE COMMENT '座位类型代码',
    type_name VARCHAR(40) NOT NULL COMMENT '座位类型名称',
    price_multiplier DECIMAL(3,2) DEFAULT 1.00 COMMENT '价格系数',
    description VARCHAR(255) COMMENT '描述'
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 座位表
CREATE TABLE IF NOT EXISTS seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    train_id INT NOT NULL COMMENT '列车ID',
    seat_type_id INT NOT NULL COMMENT '座位类型ID',
    seat_number VARCHAR(10) NOT NULL COMMENT '座位号',
    carriage_number INT NOT NULL COMMENT '车厢号',
    is_window TINYINT(1) DEFAULT 0 COMMENT '是否靠窗',
    is_aisle TINYINT(1) DEFAULT 0 COMMENT '是否靠过道',
    status TINYINT(1) DEFAULT 1 COMMENT '状态',
    FOREIGN KEY (train_id) REFERENCES trains(id),
    FOREIGN KEY (seat_type_id) REFERENCES seat_types(id),
    UNIQUE KEY uk_train_seat (train_id, seat_number),
    INDEX idx_availability (train_id, seat_type_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 订单表
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(64) NOT NULL UNIQUE COMMENT '订单号',
    user_id INT NOT NULL COMMENT '用户ID',
    train_id INT NOT NULL COMMENT '列车ID',
    travel_date DATE NOT NULL COMMENT '乘车日期',
    departure_station VARCHAR(80) NOT NULL COMMENT '出发站',
    arrival_station VARCHAR(80) NOT NULL COMMENT '到达站',
    passenger_name VARCHAR(80) NOT NULL COMMENT '乘客姓名',
    passenger_id_card VARCHAR(18) NOT NULL COMMENT '乘客身份证',
    passenger_phone VARCHAR(20) COMMENT '乘客手机号',
    seat_id INT COMMENT '座位ID',
    seat_number VARCHAR(10) COMMENT '座位号',
    seat_type VARCHAR(20) COMMENT '座位类型',
    price DECIMAL(10,2) NOT NULL COMMENT '实际票价',
    status VARCHAR(20) DEFAULT 'pending' COMMENT '订单状态',
    payment_method VARCHAR(20) COMMENT '支付方式',
    payment_time DATETIME COMMENT '支付时间',
    refund_time DATETIME COMMENT '退款时间',
    create_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    update_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (train_id) REFERENCES trains(id),
    INDEX idx_user_status (user_id, status),
    INDEX idx_train_date (train_id, travel_date),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 车票库存表
CREATE TABLE IF NOT EXISTS ticket_inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    train_id INT NOT NULL COMMENT '列车ID',
    travel_date DATE NOT NULL COMMENT '乘车日期',
    seat_type_id INT NOT NULL COMMENT '座位类型ID',
    total_tickets INT DEFAULT 0 COMMENT '总票数',
    sold_tickets INT DEFAULT 0 COMMENT '已售票数',
    available_tickets INT DEFAULT 0 COMMENT '余票数',
    price DECIMAL(10,2) NOT NULL COMMENT '当日票价',
    UNIQUE KEY uk_train_date_seat (train_id, travel_date, seat_type_id),
    FOREIGN KEY (train_id) REFERENCES trains(id),
    FOREIGN KEY (seat_type_id) REFERENCES seat_types(id),
    INDEX idx_inventory (train_id, travel_date, available_tickets)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 管理员操作日志表
CREATE TABLE IF NOT EXISTS admin_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL COMMENT '管理员ID',
    action VARCHAR(100) NOT NULL COMMENT '操作类型',
    target_table VARCHAR(50) COMMENT '操作目标表',
    target_id INT COMMENT '操作目标ID',
    detail TEXT COMMENT '操作详情',
    ip_address VARCHAR(50) COMMENT 'IP地址',
    create_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 用户登录日志表
CREATE TABLE IF NOT EXISTS login_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT COMMENT '用户ID',
    username VARCHAR(80) NOT NULL COMMENT '用户名',
    login_status TINYINT(1) NOT NULL COMMENT '登录状态',
    ip_address VARCHAR(50) COMMENT 'IP地址',
    user_agent TEXT COMMENT '用户代理信息',
    create_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 乘客信息表
CREATE TABLE IF NOT EXISTS passengers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL COMMENT '用户ID',
    name VARCHAR(80) NOT NULL COMMENT '乘客姓名',
    id_card VARCHAR(18) NOT NULL COMMENT '身份证号',
    phone VARCHAR(20) COMMENT '联系电话',
    relation VARCHAR(20) DEFAULT '本人' COMMENT '与本人关系：本人/父母/子女/配偶/朋友/其他',
    is_default TINYINT(1) DEFAULT 0 COMMENT '是否默认乘客',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_default (user_id, is_default)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 用户收货地址表
CREATE TABLE IF NOT EXISTS user_addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL COMMENT '用户ID',
    receiver_name VARCHAR(80) NOT NULL COMMENT '收货人姓名',
    phone VARCHAR(20) NOT NULL COMMENT '联系电话',
    province VARCHAR(40) NOT NULL COMMENT '省份',
    city VARCHAR(40) NOT NULL COMMENT '城市',
    district VARCHAR(40) COMMENT '区县',
    detail_address VARCHAR(255) NOT NULL COMMENT '详细地址',
    postal_code VARCHAR(10) COMMENT '邮政编码',
    is_default TINYINT(1) DEFAULT 0 COMMENT '是否默认地址',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_default_addr (user_id, is_default)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 插入座位类型数据
INSERT INTO seat_types (type_code, type_name, price_multiplier, description) VALUES
('business', '商务座', 1.80, '最舒适的座位，位于列车两端'),
('first_class', '一等座', 1.50, '宽敞舒适，适合长途旅行'),
('second_class', '二等座', 1.00, '普通座位，经济实惠'),
('sleeper_soft', '软卧', 1.60, '软卧铺位，适合过夜行程'),
('sleeper_hard', '硬卧', 1.20, '硬卧铺位，经济型过夜选择'),
('seat_ordinary', '硬座', 0.80, '普通硬座，最经济的选择');

-- 插入车站数据
INSERT INTO stations (station_name, city, province, station_code) VALUES
('北京南站', '北京', '北京市', 'BJN'),
('上海虹桥站', '上海', '上海市', 'SHH'),
('广州南站', '广州', '广东省', 'GZN'),
('深圳北站', '深圳', '广东省', 'SZB'),
('杭州东站', '杭州', '浙江省', 'HZD'),
('南京南站', '南京', '江苏省', 'NJN'),
('武汉站', '武汉', '湖北省', 'WHZ'),
('成都东站', '成都', '四川省', 'CDD'),
('重庆北站', '重庆', '重庆市', 'CQB'),
('西安北站', '西安', '陕西省', 'XAB');

-- 插入列车数据
INSERT INTO trains (train_no, train_type, start_station, end_station, start_time, end_time, duration_minutes, price, total_seats, seats_business, seats_first_class, seats_second_class, seats_sleeper_soft, seats_sleeper_hard, seats_ordinary, running_days) VALUES
-- 北京南 <-> 上海虹桥 (各4班，共8班)
('G101', 'G', '北京南站', '上海虹桥站', '2026-05-10 07:00:00', '2026-05-10 11:29:00', 209, 662.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G103', 'G', '北京南站', '上海虹桥站', '2026-05-10 09:30:00', '2026-05-10 14:00:00', 210, 662.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G105', 'G', '北京南站', '上海虹桥站', '2026-05-10 14:30:00', '2026-05-10 19:00:00', 210, 662.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G107', 'G', '北京南站', '上海虹桥站', '2026-05-10 18:00:00', '2026-05-10 22:30:00', 210, 662.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G102', 'G', '上海虹桥站', '北京南站', '2026-05-10 07:00:00', '2026-05-10 11:36:00', 216, 662.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G104', 'G', '上海虹桥站', '北京南站', '2026-05-10 10:00:00', '2026-05-10 14:30:00', 210, 662.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G106', 'G', '上海虹桥站', '北京南站', '2026-05-10 15:00:00', '2026-05-10 19:30:00', 210, 662.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G108', 'G', '上海虹桥站', '北京南站', '2026-05-10 19:00:00', '2026-05-10 23:30:00', 210, 662.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
-- 北京南 <-> 广州南 (各3班，共6班)
('G201', 'G', '北京南站', '广州南站', '2026-05-10 08:00:00', '2026-05-10 14:30:00', 390, 862.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G203', 'G', '北京南站', '广州南站', '2026-05-10 12:00:00', '2026-05-10 18:30:00', 390, 862.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G205', 'G', '北京南站', '广州南站', '2026-05-10 16:00:00', '2026-05-10 22:30:00', 390, 862.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G202', 'G', '广州南站', '北京南站', '2026-05-10 08:30:00', '2026-05-10 15:00:00', 390, 862.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G204', 'G', '广州南站', '北京南站', '2026-05-10 13:00:00', '2026-05-10 19:30:00', 390, 862.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G206', 'G', '广州南站', '北京南站', '2026-05-10 17:00:00', '2026-05-10 23:30:00', 390, 862.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
-- 南京南 <-> 杭州东 (各4班，共8班)
('D301', 'D', '南京南站', '杭州东站', '2026-05-10 06:30:00', '2026-05-10 08:15:00', 105, 117.00, 300, 0, 60, 240, 0, 0, 0, '1234567'),
('D303', 'D', '南京南站', '杭州东站', '2026-05-10 10:00:00', '2026-05-10 11:45:00', 105, 117.00, 300, 0, 60, 240, 0, 0, 0, '1234567'),
('D305', 'D', '南京南站', '杭州东站', '2026-05-10 15:30:00', '2026-05-10 17:15:00', 105, 117.00, 300, 0, 60, 240, 0, 0, 0, '1234567'),
('D307', 'D', '南京南站', '杭州东站', '2026-05-10 19:00:00', '2026-05-10 20:45:00', 105, 117.00, 300, 0, 60, 240, 0, 0, 0, '1234567'),
('D302', 'D', '杭州东站', '南京南站', '2026-05-10 06:45:00', '2026-05-10 08:30:00', 105, 117.00, 300, 0, 60, 240, 0, 0, 0, '1234567'),
('D304', 'D', '杭州东站', '南京南站', '2026-05-10 09:30:00', '2026-05-10 11:15:00', 105, 117.00, 300, 0, 60, 240, 0, 0, 0, '1234567'),
('D306', 'D', '杭州东站', '南京南站', '2026-05-10 14:00:00', '2026-05-10 15:45:00', 105, 117.00, 300, 0, 60, 240, 0, 0, 0, '1234567'),
('D308', 'D', '杭州东站', '南京南站', '2026-05-10 18:00:00', '2026-05-10 19:45:00', 105, 117.00, 300, 0, 60, 240, 0, 0, 0, '1234567'),
-- 北京南 <-> 武汉 (各3班，共6班)
('G301', 'G', '北京南站', '武汉站', '2026-05-10 09:00:00', '2026-05-10 13:00:00', 240, 520.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G303', 'G', '北京南站', '武汉站', '2026-05-10 14:30:00', '2026-05-10 18:30:00', 240, 520.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G305', 'G', '北京南站', '武汉站', '2026-05-10 20:00:00', '2026-05-10 23:59:00', 239, 520.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G302', 'G', '武汉站', '北京南站', '2026-05-10 08:00:00', '2026-05-10 12:00:00', 240, 520.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G304', 'G', '武汉站', '北京南站', '2026-05-10 14:00:00', '2026-05-10 18:00:00', 240, 520.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G306', 'G', '武汉站', '北京南站', '2026-05-10 19:00:00', '2026-05-10 23:00:00', 240, 520.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
-- 广州南 <-> 深圳北 (各4班，共8班)
('D401', 'D', '广州南站', '深圳北站', '2026-05-10 07:30:00', '2026-05-10 08:30:00', 60, 74.50, 300, 0, 60, 240, 0, 0, 0, '1234567'),
('D403', 'D', '广州南站', '深圳北站', '2026-05-10 12:00:00', '2026-05-10 13:00:00', 60, 74.50, 300, 0, 60, 240, 0, 0, 0, '1234567'),
('D405', 'D', '广州南站', '深圳北站', '2026-05-10 18:00:00', '2026-05-10 19:00:00', 60, 74.50, 300, 0, 60, 240, 0, 0, 0, '1234567'),
('D407', 'D', '广州南站', '深圳北站', '2026-05-10 21:00:00', '2026-05-10 22:00:00', 60, 74.50, 300, 0, 60, 240, 0, 0, 0, '1234567'),
('D402', 'D', '深圳北站', '广州南站', '2026-05-10 09:00:00', '2026-05-10 10:00:00', 60, 74.50, 300, 0, 60, 240, 0, 0, 0, '1234567'),
('D404', 'D', '深圳北站', '广州南站', '2026-05-10 13:30:00', '2026-05-10 14:30:00', 60, 74.50, 300, 0, 60, 240, 0, 0, 0, '1234567'),
('D406', 'D', '深圳北站', '广州南站', '2026-05-10 19:30:00', '2026-05-10 20:30:00', 60, 74.50, 300, 0, 60, 240, 0, 0, 0, '1234567'),
('D408', 'D', '深圳北站', '广州南站', '2026-05-10 22:30:00', '2026-05-10 23:30:00', 60, 74.50, 300, 0, 60, 240, 0, 0, 0, '1234567'),
-- 成都东 <-> 重庆北 (各3班，共6班)
('G501', 'G', '成都东站', '重庆北站', '2026-05-10 08:00:00', '2026-05-10 10:30:00', 150, 154.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G503', 'G', '成都东站', '重庆北站', '2026-05-10 14:00:00', '2026-05-10 16:30:00', 150, 154.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G505', 'G', '成都东站', '重庆北站', '2026-05-10 19:00:00', '2026-05-10 21:30:00', 150, 154.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G502', 'G', '重庆北站', '成都东站', '2026-05-10 11:00:00', '2026-05-10 13:30:00', 150, 154.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G504', 'G', '重庆北站', '成都东站', '2026-05-10 17:00:00', '2026-05-10 19:30:00', 150, 154.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G506', 'G', '重庆北站', '成都东站', '2026-05-10 21:00:00', '2026-05-10 23:30:00', 150, 154.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
-- 北京南 <-> 西安北 (各2班，共4班) - 普快和特快有硬卧和硬座
('K103', 'K', '北京南站', '西安北站', '2026-05-10 22:00:00', '2026-05-11 06:00:00', 480, 299.00, 400, 0, 0, 0, 0, 200, 200, '1234567'),
('K105', 'K', '北京南站', '西安北站', '2026-05-10 23:00:00', '2026-05-11 08:00:00', 540, 299.00, 400, 0, 0, 0, 0, 200, 200, '1234567'),
('T205', 'T', '西安北站', '北京南站', '2026-05-10 20:00:00', '2026-05-11 08:00:00', 720, 399.00, 400, 0, 0, 0, 0, 200, 200, '1234567'),
('T207', 'T', '西安北站', '北京南站', '2026-05-10 21:30:00', '2026-05-11 10:30:00', 780, 399.00, 400, 0, 0, 0, 0, 200, 200, '1234567'),
-- 上海虹桥 <-> 广州南 (各2班，共4班)
('G801', 'G', '上海虹桥站', '广州南站', '2026-05-10 08:00:00', '2026-05-10 14:00:00', 360, 798.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G803', 'G', '上海虹桥站', '广州南站', '2026-05-10 14:00:00', '2026-05-10 20:00:00', 360, 798.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G802', 'G', '广州南站', '上海虹桥站', '2026-05-10 09:00:00', '2026-05-10 15:00:00', 360, 798.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G804', 'G', '广州南站', '上海虹桥站', '2026-05-10 15:00:00', '2026-05-10 21:00:00', 360, 798.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
-- 上海虹桥 <-> 武汉 (各2班，共4班)
('G901', 'G', '上海虹桥站', '武汉站', '2026-05-10 07:00:00', '2026-05-10 11:30:00', 270, 450.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G903', 'G', '上海虹桥站', '武汉站', '2026-05-10 13:00:00', '2026-05-10 17:30:00', 270, 450.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G902', 'G', '武汉站', '上海虹桥站', '2026-05-10 08:00:00', '2026-05-10 12:30:00', 270, 450.00, 200, 20, 40, 140, 0, 0, 0, '1234567'),
('G904', 'G', '武汉站', '上海虹桥站', '2026-05-10 14:00:00', '2026-05-10 18:30:00', 270, 450.00, 200, 20, 40, 140, 0, 0, 0, '1234567');

-- 插入默认管理员（密码为 admin123）
INSERT INTO users (username, password, real_name, id_card, phone, email, is_admin) VALUES
('admin', 'admin123', '系统管理员', '000000000000000000', '13800138000', 'admin@train.com', 1);

-- 插入测试用户
INSERT INTO users (username, password, real_name, id_card, phone, email, is_admin) VALUES
('test_user', 'test123', '测试用户', '110101199001011234', '13900139000', 'test@train.com', 0),
('zhangsan', 'zs123456', '张三', '310101199505051234', '13700137000', 'zhangsan@train.com', 0);

-- 为每列列车生成座位数据
DELIMITER //
CREATE PROCEDURE generate_seats_for_train(IN train_id INT)
BEGIN
    DECLARE seat_count INT DEFAULT 0;
    DECLARE carriage_num INT;
    DECLARE col_letter VARCHAR(1);
    DECLARE seat_number_str VARCHAR(10);
    DECLARE seat_type_id_val INT;
    DECLARE seats_this_type INT;
    DECLARE is_window_val INT;
    DECLARE is_aisle_val INT;

    -- 商务座
    SELECT id INTO seat_type_id_val FROM seat_types WHERE type_code = 'business';
    SELECT seats_business INTO seats_this_type FROM trains WHERE id = train_id;
    IF seats_this_type > 0 THEN
        SET carriage_num = 1;
        SET seat_count = 0;
        WHILE seat_count < seats_this_type DO
            SET col_letter = CASE MOD(seat_count, 3)
                WHEN 0 THEN 'A'
                WHEN 1 THEN 'C'
                WHEN 2 THEN 'F'
            END;
            SET seat_number_str = CONCAT(LPAD(carriage_num, 2, '0'), col_letter);
            SET is_window_val = IF(col_letter IN ('A', 'F'), 1, 0);
            SET is_aisle_val = IF(col_letter IN ('C'), 1, 0);
            INSERT INTO seats (train_id, seat_type_id, seat_number, carriage_number, is_window, is_aisle) VALUES
            (train_id, seat_type_id_val, seat_number_str, carriage_num, is_window_val, is_aisle_val);
            SET seat_count = seat_count + 1;
            IF MOD(seat_count, 3) = 0 THEN
                SET carriage_num = carriage_num + 1;
            END IF;
        END WHILE;
    END IF;

    -- 一等座
    SELECT id INTO seat_type_id_val FROM seat_types WHERE type_code = 'first_class';
    SELECT seats_first_class INTO seats_this_type FROM trains WHERE id = train_id;
    IF seats_this_type > 0 THEN
        SET carriage_num = 2;
        SET seat_count = 0;
        WHILE seat_count < seats_this_type DO
            SET col_letter = CASE MOD(seat_count, 4)
                WHEN 0 THEN 'A'
                WHEN 1 THEN 'C'
                WHEN 2 THEN 'D'
                WHEN 3 THEN 'F'
            END;
            SET seat_number_str = CONCAT(LPAD(carriage_num, 2, '0'), col_letter);
            SET is_window_val = IF(col_letter IN ('A', 'F'), 1, 0);
            SET is_aisle_val = IF(col_letter IN ('C', 'D'), 1, 0);
            INSERT INTO seats (train_id, seat_type_id, seat_number, carriage_number, is_window, is_aisle) VALUES
            (train_id, seat_type_id_val, seat_number_str, carriage_num, is_window_val, is_aisle_val);
            SET seat_count = seat_count + 1;
            IF MOD(seat_count, 4) = 0 THEN
                SET carriage_num = carriage_num + 1;
            END IF;
        END WHILE;
    END IF;

    -- 二等座
    SELECT id INTO seat_type_id_val FROM seat_types WHERE type_code = 'second_class';
    SELECT seats_second_class INTO seats_this_type FROM trains WHERE id = train_id;
    IF seats_this_type > 0 THEN
        SET carriage_num = 3;
        SET seat_count = 0;
        WHILE seat_count < seats_this_type DO
            SET col_letter = CASE MOD(seat_count, 5)
                WHEN 0 THEN 'A'
                WHEN 1 THEN 'B'
                WHEN 2 THEN 'C'
                WHEN 3 THEN 'D'
                WHEN 4 THEN 'F'
            END;
            SET seat_number_str = CONCAT(LPAD(carriage_num, 2, '0'), col_letter);
            SET is_window_val = IF(col_letter IN ('A', 'F'), 1, 0);
            SET is_aisle_val = IF(col_letter IN ('C', 'D'), 1, 0);
            INSERT INTO seats (train_id, seat_type_id, seat_number, carriage_number, is_window, is_aisle) VALUES
            (train_id, seat_type_id_val, seat_number_str, carriage_num, is_window_val, is_aisle_val);
            SET seat_count = seat_count + 1;
            IF MOD(seat_count, 5) = 0 THEN
                SET carriage_num = carriage_num + 1;
            END IF;
        END WHILE;
    END IF;

    -- 软卧
    SELECT id INTO seat_type_id_val FROM seat_types WHERE type_code = 'sleeper_soft';
    SELECT seats_sleeper_soft INTO seats_this_type FROM trains WHERE id = train_id;
    IF seats_this_type > 0 THEN
        SET carriage_num = 10;
        SET seat_count = 0;
        WHILE seat_count < seats_this_type DO
            SET seat_number_str = CONCAT(LPAD(carriage_num, 2, '0'), 'S', LPAD(seat_count + 1, 2, '0'));
            SET is_window_val = 0;
            SET is_aisle_val = 0;
            INSERT INTO seats (train_id, seat_type_id, seat_number, carriage_number, is_window, is_aisle) VALUES
            (train_id, seat_type_id_val, seat_number_str, carriage_num, is_window_val, is_aisle_val);
            SET seat_count = seat_count + 1;
            IF MOD(seat_count, 4) = 0 THEN
                SET carriage_num = carriage_num + 1;
            END IF;
        END WHILE;
    END IF;

    -- 硬卧
    SELECT id INTO seat_type_id_val FROM seat_types WHERE type_code = 'sleeper_hard';
    SELECT seats_sleeper_hard INTO seats_this_type FROM trains WHERE id = train_id;
    IF seats_this_type > 0 THEN
        SET carriage_num = 20;
        SET seat_count = 0;
        WHILE seat_count < seats_this_type DO
            SET seat_number_str = CONCAT(LPAD(carriage_num, 2, '0'), 'H', LPAD(seat_count + 1, 2, '0'));
            SET is_window_val = 0;
            SET is_aisle_val = 0;
            INSERT INTO seats (train_id, seat_type_id, seat_number, carriage_number, is_window, is_aisle) VALUES
            (train_id, seat_type_id_val, seat_number_str, carriage_num, is_window_val, is_aisle_val);
            SET seat_count = seat_count + 1;
            IF MOD(seat_count, 6) = 0 THEN
                SET carriage_num = carriage_num + 1;
            END IF;
        END WHILE;
    END IF;

    -- 硬座
    SELECT id INTO seat_type_id_val FROM seat_types WHERE type_code = 'seat_ordinary';
    SELECT seats_ordinary INTO seats_this_type FROM trains WHERE id = train_id;
    IF seats_this_type > 0 THEN
        SET carriage_num = 30;
        SET seat_count = 0;
        WHILE seat_count < seats_this_type DO
            SET col_letter = CASE MOD(seat_count, 5)
                WHEN 0 THEN 'A'
                WHEN 1 THEN 'B'
                WHEN 2 THEN 'C'
                WHEN 3 THEN 'D'
                WHEN 4 THEN 'F'
            END;
            SET seat_number_str = CONCAT(LPAD(carriage_num, 2, '0'), col_letter);
            SET is_window_val = IF(col_letter IN ('A', 'F'), 1, 0);
            SET is_aisle_val = IF(col_letter IN ('C', 'D'), 1, 0);
            INSERT INTO seats (train_id, seat_type_id, seat_number, carriage_number, is_window, is_aisle) VALUES
            (train_id, seat_type_id_val, seat_number_str, carriage_num, is_window_val, is_aisle_val);
            SET seat_count = seat_count + 1;
            IF MOD(seat_count, 5) = 0 THEN
                SET carriage_num = carriage_num + 1;
            END IF;
        END WHILE;
    END IF;
END//
DELIMITER ;

-- 为所有列车生成座位
CALL generate_seats_for_train(1);
CALL generate_seats_for_train(2);
CALL generate_seats_for_train(3);
CALL generate_seats_for_train(4);
CALL generate_seats_for_train(5);
CALL generate_seats_for_train(6);
CALL generate_seats_for_train(7);
CALL generate_seats_for_train(8);
CALL generate_seats_for_train(9);
CALL generate_seats_for_train(10);
CALL generate_seats_for_train(11);
CALL generate_seats_for_train(12);
CALL generate_seats_for_train(13);
CALL generate_seats_for_train(14);
CALL generate_seats_for_train(15);
CALL generate_seats_for_train(16);
CALL generate_seats_for_train(17);
CALL generate_seats_for_train(18);
CALL generate_seats_for_train(19);
CALL generate_seats_for_train(20);
CALL generate_seats_for_train(21);
CALL generate_seats_for_train(22);
CALL generate_seats_for_train(23);
CALL generate_seats_for_train(24);
CALL generate_seats_for_train(25);
CALL generate_seats_for_train(26);
CALL generate_seats_for_train(27);
CALL generate_seats_for_train(28);
CALL generate_seats_for_train(29);
CALL generate_seats_for_train(30);
CALL generate_seats_for_train(31);
CALL generate_seats_for_train(32);
CALL generate_seats_for_train(33);
CALL generate_seats_for_train(34);
CALL generate_seats_for_train(35);
CALL generate_seats_for_train(36);
CALL generate_seats_for_train(37);
CALL generate_seats_for_train(38);
CALL generate_seats_for_train(39);
CALL generate_seats_for_train(40);

-- 为未来30天生成车票库存数据
DELIMITER //
CREATE PROCEDURE generate_ticket_inventory()
BEGIN
    DECLARE train_counter INT DEFAULT 1;
    DECLARE current_date_offset INT DEFAULT 0;
    DECLARE current_date_val DATE;
    DECLARE base_price DECIMAL(10,2);
    DECLARE business_price DECIMAL(10,2);
    DECLARE first_price DECIMAL(10,2);
    DECLARE second_price DECIMAL(10,2);
    DECLARE sleeper_soft_price DECIMAL(10,2);
    DECLARE sleeper_hard_price DECIMAL(10,2);
    DECLARE ordinary_price DECIMAL(10,2);
    DECLARE business_seats INT;
    DECLARE first_seats INT;
    DECLARE second_seats INT;
    DECLARE sleeper_soft_seats INT;
    DECLARE sleeper_hard_seats INT;
    DECLARE ordinary_seats INT;

    WHILE current_date_offset < 30 DO
        SET current_date_val = DATE_ADD(CURDATE(), INTERVAL current_date_offset DAY);
        SET train_counter = 1;

        WHILE train_counter <= 40 DO
            SELECT price, seats_business, seats_first_class, seats_second_class, seats_sleeper_soft, seats_sleeper_hard, seats_ordinary
            INTO base_price, business_seats, first_seats, second_seats, sleeper_soft_seats, sleeper_hard_seats, ordinary_seats
            FROM trains WHERE id = train_counter;

            SELECT base_price * price_multiplier INTO business_price FROM seat_types WHERE type_code = 'business';
            SELECT base_price * price_multiplier INTO first_price FROM seat_types WHERE type_code = 'first_class';
            SELECT base_price * price_multiplier INTO second_price FROM seat_types WHERE type_code = 'second_class';
            SELECT base_price * price_multiplier INTO sleeper_soft_price FROM seat_types WHERE type_code = 'sleeper_soft';
            SELECT base_price * price_multiplier INTO sleeper_hard_price FROM seat_types WHERE type_code = 'sleeper_hard';
            SELECT base_price * price_multiplier INTO ordinary_price FROM seat_types WHERE type_code = 'seat_ordinary';

            IF business_seats > 0 THEN
                INSERT INTO ticket_inventory (train_id, travel_date, seat_type_id, total_tickets, sold_tickets, available_tickets, price)
                VALUES (train_counter, current_date_val, 1, business_seats, 0, business_seats, business_price);
            END IF;

            IF first_seats > 0 THEN
                INSERT INTO ticket_inventory (train_id, travel_date, seat_type_id, total_tickets, sold_tickets, available_tickets, price)
                VALUES (train_counter, current_date_val, 2, first_seats, 0, first_seats, first_price);
            END IF;

            IF second_seats > 0 THEN
                INSERT INTO ticket_inventory (train_id, travel_date, seat_type_id, total_tickets, sold_tickets, available_tickets, price)
                VALUES (train_counter, current_date_val, 3, second_seats, 0, second_seats, second_price);
            END IF;

            IF sleeper_soft_seats > 0 THEN
                INSERT INTO ticket_inventory (train_id, travel_date, seat_type_id, total_tickets, sold_tickets, available_tickets, price)
                VALUES (train_counter, current_date_val, 4, sleeper_soft_seats, 0, sleeper_soft_seats, sleeper_soft_price);
            END IF;

            IF sleeper_hard_seats > 0 THEN
                INSERT INTO ticket_inventory (train_id, travel_date, seat_type_id, total_tickets, sold_tickets, available_tickets, price)
                VALUES (train_counter, current_date_val, 5, sleeper_hard_seats, 0, sleeper_hard_seats, sleeper_hard_price);
            END IF;

            IF ordinary_seats > 0 THEN
                INSERT INTO ticket_inventory (train_id, travel_date, seat_type_id, total_tickets, sold_tickets, available_tickets, price)
                VALUES (train_counter, current_date_val, 6, ordinary_seats, 0, ordinary_seats, ordinary_price);
            END IF;

            SET train_counter = train_counter + 1;
        END WHILE;

        SET current_date_offset = current_date_offset + 1;
    END WHILE;
END//
DELIMITER ;

CALL generate_ticket_inventory();

DROP PROCEDURE IF EXISTS generate_seats_for_train;
DROP PROCEDURE IF EXISTS generate_ticket_inventory;
