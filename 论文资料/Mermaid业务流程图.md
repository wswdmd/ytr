# 火车票购买系统 - Mermaid业务流程图

本文件包含用Mermaid语法绘制的业务流程图，可直接复制到支持Mermaid的编辑器（如Typora、VS Code、GitHub等）中使用。

---

## 1. 系统总体架构图

```mermaid
graph TB
    User[用户浏览器] -->|HTTP/HTTPS| Web[Web服务器<br/>Apache/Nginx]
    Web -->|PHP解析| App[PHP应用层<br/>业务逻辑处理]
    App -->|SQL查询| DB[(MySQL数据库)]
    
    subgraph PHP应用层
        Core[核心类层<br/>Database/Session/CSRF/Validator]
        UserModule[用户端模块]
        AdminModule[管理端模块]
    end
    
    App --> Core
    Core --> UserModule
    Core --> AdminModule
```

---

## 2. 用户注册流程图

```mermaid
flowchart TD
    Start([开始]) --> Visit[访问注册页面]
    Visit --> Input[填写注册信息<br/>用户名/密码/姓名/身份证号]
    Input --> Submit[提交注册表单]
    Submit --> CSRF{CSRF Token<br/>验证}
    
    CSRF -->|失败| Error1[显示Token错误<br/>返回重新填写]
    Error1 --> Input
    
    CSRF -->|成功| Validate{表单数据<br/>验证}
    
    Validate -->|失败| Error2[显示验证错误<br/>返回修改]
    Error2 --> Input
    
    Validate -->|成功| CheckUser{检查用户名<br/>是否已存在}
    
    CheckUser -->|已存在| Error3[提示用户名已存在<br/>返回修改]
    Error3 --> Input
    
    CheckUser -->|不存在| Encrypt[密码bcrypt加密]
    Encrypt --> Insert[插入用户数据到数据库]
    Insert --> Flash[设置成功提示消息]
    Flash --> Redirect[跳转到登录页面]
    Redirect --> End([结束])
```

---

## 3. 用户登录流程图

```mermaid
flowchart TD
    Start([开始]) --> Visit[访问登录页面]
    Visit --> Input[输入用户名和密码]
    Input --> Submit[提交登录表单]
    Submit --> CSRF{CSRF Token<br/>验证}
    
    CSRF -->|失败| Error1[显示Token错误]
    Error1 --> Input
    
    CSRF -->|成功| Query[根据用户名查询用户]
    Query --> Exist{用户是否存在}
    
    Exist -->|不存在| Error2[提示用户名或密码错误]
    Error2 --> Input
    
    Exist -->|存在| Verify{密码验证<br/>password_verify}
    
    Verify -->|失败| Error2
    
    Verify -->|成功| CheckStatus{检查账号状态}
    
    CheckStatus -->|已禁用| Error3[提示账号已被禁用]
    Error3 --> Input
    
    CheckStatus -->|正常| Regenerate[重新生成会话ID<br/>session_regenerate_id]
    Regenerate --> SetSession[设置会话数据<br/>用户ID/用户名/is_admin]
    SetSession --> Flash[设置登录成功提示]
    Flash --> Redirect[跳转到首页或原页面]
    Redirect --> End([结束])
```

---

## 4. 车票查询流程图

```mermaid
flowchart TD
    Start([开始]) --> CheckLogin{检查用户<br/>是否登录}
    
    CheckLogin -->|未登录| LoginRedirect[跳转到登录页面]
    LoginRedirect --> End([结束])
    
    CheckLogin -->|已登录| ShowForm[显示查询表单]
    ShowForm --> Input[输入查询条件<br/>出发站/到达站/日期]
    Input --> Submit[提交查询]
    Submit --> Validate{验证查询条件}
    
    Validate -->|无效| Error1[提示输入错误]
    Error1 --> Input
    
    Validate -->|有效| Query[查询符合条件的车次]
    Query --> CheckResult{查询结果}
    
    CheckResult -->|无数据| NoData[显示暂无车次提示]
    NoData --> Input
    
    CheckResult -->|有数据| GetInventory[查询车票库存信息]
    GetInventory --> Display[展示车次列表<br/>车次/时间/票价/余票]
    Display --> Select{用户选择车次}
    
    Select -->|继续购票| GoBuy[跳转到购票页面]
    Select -->|重新查询| Input
    
    GoBuy --> End
    NoData --> End
```

---

## 5. 购票核心流程图（重点）

```mermaid
flowchart TD
    Start([开始]) --> CheckLogin{检查登录状态}
    
    CheckLogin -->|未登录| Login[跳转到登录]
    Login --> End([结束])
    
    CheckLogin -->|已登录| SelectTrain[选择车次]
    SelectTrain --> SelectSeat[选择座位类型]
    SelectSeat --> CheckStock{检查余票}
    
    CheckStock -->|无余票| Error1[提示票已售罄]
    Error1 --> SelectTrain
    
    CheckStock -->|有余票| InputPassenger[填写乘客信息]
    InputPassenger --> ValidatePassenger{验证乘客信息}
    
    ValidatePassenger -->|失败| Error2[提示信息错误]
    Error2 --> InputPassenger
    
    ValidatePassenger -->|成功| ConfirmOrder[确认订单信息]
    ConfirmOrder --> SubmitOrder[提交订单]
    SubmitOrder --> BeginTrans[开始数据库事务]
    
    BeginTrans --> CreateOrder[创建订单记录]
    CreateOrder --> LockSeat[锁定座位<br/>FOR UPDATE]
    LockSeat --> DeductStock[扣减车票库存]
    DeductStock --> CreateDetail[创建订单详情]
    
    CreateDetail --> Commit{事务提交}
    
    Commit -->|失败| Rollback[回滚事务]
    Rollback --> Error3[提示购票失败]
    Error3 --> SelectTrain
    
    Commit -->|成功| Success[显示购票成功]
    Success --> ShowOrder[显示订单详情]
    ShowOrder --> End
```

---

## 6. 退票流程图

```mermaid
flowchart TD
    Start([开始]) --> CheckLogin{检查登录}
    
    CheckLogin -->|未登录| Login[跳转登录]
    Login --> End([结束])
    
    CheckLogin -->|已登录| ShowOrders[显示订单列表]
    ShowOrders --> SelectOrder[选择要退的订单]
    SelectOrder --> CheckStatus{检查订单状态}
    
    CheckStatus -->|非已支付| Error1[提示不可退票]
    Error1 --> ShowOrders
    
    CheckStatus -->|已支付| Confirm[用户确认退票]
    Confirm --> BeginTrans[开始事务]
    BeginTrans --> UpdateStatus[更新订单状态为已退票]
    UpdateStatus --> ReleaseSeat[释放座位]
    ReleaseSeat --> AddStock[增加车票库存]
    AddStock --> RecordTime[记录退票时间]
    
    RecordTime --> Commit{事务提交}
    
    Commit -->|失败| Rollback[回滚事务]
    Rollback --> Error2[提示退票失败]
    Error2 --> ShowOrders
    
    Commit -->|成功| Success[显示退票成功]
    Success --> End
```

---

## 7. 管理员车次管理流程图

```mermaid
flowchart TD
    Start([开始]) --> AdminLogin{管理员登录验证}
    
    AdminLogin -->|未登录| Login[跳转登录页]
    Login --> End([结束])
    
    AdminLogin -->|已登录| ShowMenu[显示管理菜单]
    ShowMenu --> Choose{选择操作}
    
    Choose -->|查看车次| ListTrains[显示车次列表]
    ListTrains --> Filter[筛选/排序]
    Filter --> ShowDetail[查看车次详情]
    
    Choose -->|添加车次| ShowAddForm[显示添加表单]
    ShowAddForm --> InputTrain[填写车次信息]
    InputTrain --> Validate{验证信息}
    
    Validate -->|失败| Error1[提示错误]
    Error1 --> InputTrain
    
    Validate -->|成功| InsertTrain[插入车次数据]
    InsertTrain --> GenSeats[生成座位数据]
    GenSeats --> GenInventory[生成库存数据]
    
    Choose -->|编辑车次| SelectEdit[选择要编辑的车次]
    SelectEdit --> ShowEditForm[显示编辑表单]
    ShowEditForm --> UpdateTrain[更新车次信息]
    
    Choose -->|删除车次| SelectDel[选择要删除的车次]
    SelectDel --> ConfirmDel[确认删除]
    ConfirmDel --> DeleteTrain[删除车次及相关数据]
    
    GenInventory --> Success[操作成功提示]
    UpdateTrain --> Success
    DeleteTrain --> Success
    ShowDetail --> Back[返回列表]
    
    Success --> Back
    Back --> ShowMenu
```

---

## 8. 数据库E-R图（实体关系图）

```mermaid
erDiagram
    USERS ||--o{ ORDERS : "下订单"
    TRAINS ||--o{ ORDERS : "被预订"
    TRAINS ||--|{ SEATS : "拥有"
    TRAINS ||--|{ TICKET_INVENTORY : "有库存"
    ORDERS ||--|{ ORDER_DETAILS : "包含"
    SEAT_TYPES ||--o{ SEATS : "分类"
    STATIONS ||--o{ TRAINS : "出发站"
    STATIONS ||--o{ TRAINS : "到达站"
    
    USERS {
        int id PK "用户ID"
        string username UK "用户名"
        string password "密码(bcrypt)"
        string real_name "真实姓名"
        string id_card UK "身份证号"
        string phone "手机号"
        string email "邮箱"
        boolean is_admin "是否管理员"
        int status "账号状态"
        datetime created_at "创建时间"
    }
    
    STATIONS {
        int id PK "车站ID"
        string station_name UK "车站名称"
        string city "所在城市"
        string province "省份"
        string station_code UK "车站代码"
    }
    
    TRAINS {
        int id PK "车次ID"
        string train_no UK "车次号"
        string train_type "车次类型"
        string start_station FK "出发站"
        string end_station FK "到达站"
        datetime start_time "出发时间"
        datetime end_time "到达时间"
        int duration_minutes "时长(分钟)"
        decimal price "基准票价"
        int total_seats "总座位数"
        int seats_business "商务座数"
        int seats_first_class "一等座数"
        int seats_second_class "二等座数"
        int seats_sleeper_soft "软卧数"
        int seats_sleeper_hard "硬卧数"
        int seats_ordinary "硬座数"
        string running_days "运行日期"
        int status "状态"
    }
    
    SEATS {
        int id PK "座位ID"
        int train_id FK "车次ID"
        int seat_type_id FK "座位类型ID"
        int car_number "车厢号"
        string seat_number "座位号"
        boolean is_window "是否靠窗"
        boolean is_aisle "是否靠过道"
        boolean is_available "是否可用"
    }
    
    SEAT_TYPES {
        int id PK "类型ID"
        string type_code UK "类型代码"
        string type_name "类型名称"
        decimal price_multiplier "价格倍率"
        string description "说明"
    }
    
    ORDERS {
        int id PK "订单ID"
        string order_no UK "订单号"
        int user_id FK "用户ID"
        int train_id FK "车次ID"
        date travel_date "出行日期"
        decimal total_amount "总金额"
        string status "订单状态"
        datetime created_at "创建时间"
        datetime payment_time "支付时间"
        datetime refund_time "退票时间"
    }
    
    ORDER_DETAILS {
        int id PK "详情ID"
        int order_id FK "订单ID"
        int seat_id FK "座位ID"
        string passenger_name "乘客姓名"
        string passenger_id_card "身份证号"
        string passenger_phone "手机号"
    }
    
    TICKET_INVENTORY {
        int id PK "库存ID"
        int train_id FK "车次ID"
        int seat_type_id FK "座位类型ID"
        date travel_date "出行日期"
        int total_tickets "总票数"
        int sold_tickets "已售"
        int available_tickets "可用"
    }
```

---

## 9. 系统模块结构图

```mermaid
graph TB
    subgraph 火车票购买系统
        subgraph 用户端模块
            A1[用户注册登录]
            A2[个人信息管理]
            A3[车票查询]
            A4[车票购买]
            A5[订单管理]
            A6[退票功能]
        end
        
        subgraph 管理端模块
            B1[管理员登录]
            B2[车次管理]
            B3[订单管理]
            B4[用户管理]
            B5[安全扫描]
        end
        
        subgraph 核心类层
            C1[Database<br/>数据库操作]
            C2[Session<br/>会话管理]
            C3[CSRF<br/>跨站防护]
            C4[Validator<br/>表单验证]
            C5[SecurityScanner<br/>安全扫描]
        end
        
        subgraph 数据层
            D1[(users表)]
            D2[(trains表)]
            D3[(stations表)]
            D4[(orders表)]
            D5[(seats表)]
            D6[(其他表)]
        end
    end
    
    A1 --> C1
    A1 --> C2
    A1 --> C3
    A1 --> C4
    
    A3 --> C1
    
    A4 --> C1
    A4 --> C3
    A4 --> C4
    
    B2 --> C1
    B2 --> C3
    
    C1 --> D1
    C1 --> D2
    C1 --> D3
    C1 --> D4
    C1 --> D5
    C1 --> D6
```

---

## 10. 时序图：购票交互流程

```mermaid
sequenceDiagram
    participant U as 用户
    participant P as PHP页面
    participant C as 核心类
    participant D as 数据库
    
    U->>P: 1. 选择车次提交
    P->>C: 2. CSRF::requireValid()
    C->>C: 3. 验证Token
    alt Token有效
        C-->>P: 4. 通过
        P->>P: 5. 验证输入数据
        P->>C: 6. Database::beginTransaction()
        C->>D: 7. 开始事务
        P->>C: 8. Database::insert(orders)
        C->>D: 9. 插入订单
        P->>C: 10. Database::getForUpdate(seats)
        C->>D: 11. 锁定座位
        P->>C: 12. Database::update(inventory)
        C->>D: 13. 扣减库存
        P->>C: 14. Database::commit()
        C->>D: 15. 提交事务
        P-->>U: 16. 显示购票成功
    else Token无效
        C-->>P: 17. 失败
        P-->>U: 18. 显示错误
    end
```

---

## 📝 使用说明

### 在Markdown编辑器中使用：
1. 直接复制上面的代码块
2. 粘贴到支持Mermaid的编辑器（Typora、VS Code + Mermaid插件、Notion、GitHub等）
3. 图表会自动渲染

### 导出图片：
- **Typora**：右键图表 → "导出为" → 选择PNG/SVG
- **VS Code**：使用Mermaid Preview插件导出
- **在线工具**：访问 https://mermaid.live/ 粘贴代码导出

### 论文中使用建议：
1. **第4章系统设计**：使用图1（架构图）、图8（E-R图）、图9（模块结构图）
2. **第5章系统实现**：使用图2-7（业务流程图）、图10（时序图）
3. **重点推荐**：购票流程图（图5）一定要放在论文里！
