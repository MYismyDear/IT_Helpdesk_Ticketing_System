# 企业级 IT Helpdesk 与设备工单系统

> **Language / 语言**: **简体中文** | [English (README.md)](README.md)

基于 **PHP 8.6.0**、**MySQL 8.0**、**PDO**、**Composer**、**Apache HTTP Server**、**Bootstrap 5** 与 **Chart.js** 构建的企业级 IT 服务台与设备资产工单管理系统。

---

## 系统架构

```mermaid
flowchart TB
    Browser["客户端浏览器 (Bootstrap 5.3 + JS ES6+ + Chart.js 4.4)"]
    Apache["Apache HTTP Server (DocumentRoot: /public, 安全响应头)"]
    Middleware["安全中间件 (CSP Nonce, Session, CSRF, 登录鉴权, RBAC, 限流)"]
    Controllers["控制器与输入校验 (Auth, Tickets, Equipment, Reports, Admin)"]
    Services["业务服务层 (工单流转, 设备资产, SLA 引擎, 通知, 审计, 报表)"]
    Repos["数据仓储层 (PDO 预处理语句, ATTR_EMULATE_PREPARES=false)"]
    MySQL[("MySQL 8.0 (UTC 时区, 18 张关系表)")]
    Storage["受保护存储目录 (/storage/uploads 位于 Web 根目录外, /storage/logs)"]

    Browser -->|HTTP / HTTPS| Apache
    Apache -->|前端控制器 public/index.php| Middleware
    Middleware --> Controllers
    Controllers --> Services
    Services --> Repos
    Repos --> MySQL
    Services --> Storage
```

---

## 技术栈与 PHP 环境要求

- **PHP**：`^8.6`（经 `https://www.php.net/downloads.php` 核验的最新稳定版为 **PHP 8.6.0**）
- **数据库**：MySQL 8.0+（`utf8mb4_unicode_ci`，UTC 时区，`PDO::ATTR_EMULATE_PREPARES = false`）
- **Web 服务器**：Apache HTTP Server 2.4+（启用 `mod_rewrite`、`mod_headers`、`mod_ssl`）
- **前端**：HTML5、CSS3、ES6+、Bootstrap 5.3.3、Bootstrap Icons 1.11.3、Chart.js 4.4.7（全部本地化打包在 `public/assets/vendor/`，无第三方 CDN 依赖）
- **必需 PHP 扩展**：`PDO`、`pdo_mysql`、`mbstring`、`openssl`、`fileinfo`、`session`、`filter`、`sodium`、`intl`、`json`、`curl`、`tokenizer`

---

## 如何开启与关闭项目（Docker Compose — 推荐）

本项目通过 `compose.yaml` 管理两个容器：`it_helpdesk_app`（PHP 8.6 + Apache）和 `it_helpdesk_db`（MySQL 8.0）。

> **注意**：当前 Docker 挂载的项目目录为 `C:\Users\Admin\Downloads\Ticketing System`（请确保 **Docker Desktop** 已启动）。

首先在 PowerShell 终端进入项目根目录：

```powershell
cd "C:\Users\Admin\Downloads\Ticketing System"
```

### 1. 首次启动 / 安装依赖

```powershell
# 构建并后台启动容器
docker compose up -d --build

# 在容器内安装 Composer 依赖
docker compose exec app composer install
```

### 2. 日常关闭与重新开启（最快，保留全部数据）

- **关闭 / 暂停服务**（停止容器，保留容器实例与数据库数据）：
  ```powershell
  docker compose stop
  ```
- **开启 / 恢复服务**：
  ```powershell
  docker compose start
  ```

### 3. 彻底关闭容器与重建启动（仍保留数据库数据）

- **停止并移除容器和网络**（MySQL 数据保存在 `mysql_data` 数据卷中，不会丢失）：
  ```powershell
  docker compose down
  ```
- **重新创建并后台启动服务**：
  ```powershell
  docker compose up -d
  ```
- 若修改了 `docker/php/` 或 `docker/apache/` 配置，需要重新构建镜像后启动：
  ```powershell
  docker compose up -d --build
  ```

### 4. 查看运行状态与访问入口

- 查看容器状态（正常应显示 `it_helpdesk_app` 为 `Up`，`it_helpdesk_db` 为 `healthy`）：
  ```powershell
  docker compose ps
  ```
- 浏览器访问地址：
  - **系统登录页**：http://localhost:8080/login
  - **系统健康检查**：http://localhost:8080/health
- **端口说明**：Web 服务映射本机 `8080` 端口；MySQL 容器映射本机 `127.0.0.1:3307`（容器内部为 `db:3306`），避免与本机 `3306` 冲突。

### 5. 运行自动化测试（PHPUnit）

```powershell
docker compose exec app vendor/bin/phpunit --testdox
```
（完整测试与 20 项安全验证结果见 [`tests/TEST_REPORT.md`](tests/TEST_REPORT.md)，实测通过 **20 tests, 174 assertions**。）

### 6. 清空数据库并恢复初始演示数据（谨慎操作）

如需清空所有工单、设备、用户改动并重新执行建表与种子脚本：

```powershell
docker compose down -v
docker compose up -d
```

> **警告**：`-v` 参数会删除 `mysql_data` 数据卷，仅在确认不需要保留现有数据时使用。

---

## 核心功能模块与安全特性

- **三角色 RBAC 与专属仪表盘**：普通员工（`employee`）、IT 支持人员（`it_support`）、系统管理员（`admin`），基于数据库权限表（`roles`、`permissions`、`role_permissions`）并在每次请求实时校验账号状态与权限。
- **认证与账号安全**：员工自助注册强制绑定 `employee` 角色；`Argon2id` 密码哈希；密码复杂度与最近 5 次密码防复用校验（含当前密码）；IP 与账号维度登录限流及自动锁定；管理员邀请令牌开户；密码重置令牌（SHA-256 哈希存储）；登录后自动执行 `session_regenerate_id(true)` 与 CSRF 令牌轮换。
- **工单全生命周期管理**：自动编号（`TKT-YYYY-NNNNN`）、10 类故障分类、完整状态机（`open -> assigned -> in_progress -> pending -> resolved -> closed -> reopened`）、员工评论与 **IT 专用内部备注**（普通员工不可见）、工单操作历史追踪、私有附件存储与鉴权下载。
- **设备资产与维保记录**：覆盖 10 种设备类型、设备状态/健康度（`Good`、`Needs Inspection`、`Damaged`、`Under Maintenance`、`Retired`）、员工领用分配、保修到期追踪与技术维保记录。
- **工作时间 SLA 与站内通知**：支持按优先级配置响应与解决 SLA 时限，自动跳过周末与节假日（`sla_rules`、`holidays`），自动检测超时与升级，并触发站内实时通知。
- **统计分析与报表导出**：管理员仪表盘含 7 个 Chart.js 可视化图表；支持多条件筛选报表，支持 CSV（含公式注入防护）与原生 PDF（`SimplePdf`）导出，以及集中式安全审计日志（`audit_logs`）。
- **企业级 Web 安全防护**：全站强制动态 CSP Nonce（`script-src 'self' 'nonce-...'`）、CSRF 同步令牌校验、统一输出转义（`Html::e`）、严格的 IDOR 归属校验、最小权限数据库账号（`helpdesk_app`）。

---

## 独立 Apache + MySQL 生产部署说明

若不使用 Docker，而是直接部署到独立的 Apache + PHP 8.6 + MySQL 8.0 服务器：

1. 安装 PHP 8.6.x 并启用上述全部 12 个扩展，同时启用 Apache `mod_rewrite`、`mod_headers`、`mod_ssl`。
2. 创建数据库，依次导入 [`database/schema.sql`](database/schema.sql) 与 [`database/seeds/001_initial_data.sql`](database/seeds/001_initial_data.sql)，并按 [`docker/mysql/init-privileges.sql`](docker/mysql/init-privileges.sql) 创建仅授予 `SELECT, INSERT, UPDATE, DELETE` 的最小权限应用账号。
3. 配置 `.env`：设置 `APP_ENV=production`、`APP_DEBUG=false`、`SESSION_COOKIE_SECURE=true` 及生产库连接信息。
4. 执行 `composer install --no-dev --optimize-autoloader`。
5. 配置 Apache VirtualHost（参考 [`docker/apache/vhost.conf`](docker/apache/vhost.conf)）：
   - 将 `DocumentRoot` 严格指向 `/path/to/project/public`；
   - 对 `/public` 启用 `Options -Indexes -ExecCGI -Includes` 与 `AllowOverride All`；
   - 禁止通过 HTTP 访问 `app/`、`config/`、`database/`、`docker/`、`routes/`、`storage/`、`tests/`、`vendor/` 与 `.env`；
   - 确保 `storage/uploads`、`storage/logs`、`storage/cache` 对 Web 服务用户（如 `www-data`）可写。
6. 在 Apache 或反向代理层启用 HTTPS，以自动激活 `Strict-Transport-Security` 与 `Secure` Cookie 标志。

---

## 日常使用与常见问题（FAQ）

### 1. 如何退出当前登录账户（Admin / IT Support / Employee）
- **网页右上角**：在角色名称与工号右侧点击红色 **`Logout`** 按钮即可安全退出（电脑端与手机端均可见）。
- **左侧边栏底部**：在 `Account` → `My Profile` 下方也有高亮红色 **`Logout`** 按钮（手机/窄屏下可先点击左上角 **`☰`** 展开侧边栏）。
- 为防范 CSRF 攻击，注销必须通过上述按钮提交 `POST /logout`，直接访问 `/logout` 网址不会生效。

### 2. 是否需要运行 XAMPP？如何查看真实数据库？
- **不需要运行 XAMPP**（建议关闭 XAMPP 的 Apache 和 MySQL 以避免干扰）。本系统完全运行在 Docker 容器中（PHP **8.6.0** + Apache + MySQL **8.0**）。
- **XAMPP 的 phpMyAdmin 连接的是本机 `3306` 端口**，而本系统实际连接的数据库在 Docker 容器内（对外映射到 **`127.0.0.1:3307`**），因此在 XAMPP 里看不到本系统的 `users` 账户数据。
- 查看真实数据库的两种方法：
  1. **网页后台**：使用管理员 `admin@company.local` 登录，进入左侧 **`User Management`**（`/admin/users`）。
  2. **数据库工具或命令行**：连接主机 `127.0.0.1`、端口 **`3307`**、数据库 `it_helpdesk`、用户名 `helpdesk_app`（或 `root`），密码见 `.env` 中的 `DB_PASSWORD` / `DB_ROOT_PASSWORD`：
     ```powershell
     docker compose exec -T db mysql -u helpdesk_app -p it_helpdesk -e "SELECT id, employee_id, full_name, email, status FROM users;"
     ```

### 3. 如何让其他设备访问本网站？
- **同一局域网（同一 Wi-Fi / 内网设备）**：
  1. 确保容器已运行（`docker compose ps`）。
  2. 在本机 PowerShell 运行 `ipconfig` 获取当前联网网卡的 **IPv4 地址**（如 `192.168.1.25`）。
  3. 用**管理员身份**运行 PowerShell 放行入站 `8080` 端口（建议仅对专有/域网络放行）：
     ```powershell
     New-NetFirewallRule -DisplayName "IT Helpdesk Web 8080" -Direction Inbound -Protocol TCP -LocalPort 8080 -Action Allow -Profile Private,Domain
     ```
  4. 局域网内其他设备访问 `http://<你的IPv4地址>:8080/login`（注意 HTTP 局域网调试时保持 `.env` 中 `SESSION_SECURE=false`；如需同时更新重置链接地址，可修改 `.env` 中的 `APP_URL` 并执行 `docker compose up -d`）。
- **跨网络 / 外网设备**：可使用 Cloudflare Tunnel（`cloudflared`）、ngrok 等内网穿透工具映射 `http://localhost:8080`，或正式部署至带域名的 HTTPS 服务器（对外开放前务必先修改 `.env` 与演示账号密码）。

### 4. 如何安全移动项目文件夹而不影响 Docker 运行？
- 容器会绑定原文件夹绝对路径与固定容器名（`it_helpdesk_app`、`it_helpdesk_db`），且 Compose 默认用**文件夹名**作为数据库卷前缀：
  1. 先在原目录停止并移除旧容器（**不要加 `-v`**，否则会删除数据库卷）：
     ```powershell
     docker compose down
     ```
  2. 将整个文件夹（含 `.env`、`.htaccess`、`storage/uploads/`）移动到新目录，建议**保留文件夹名称 `Ticketing System` 不变**（若改名会导致 Compose 新建空数据卷，需在启动前使用 `docker compose -p ticketingsystem up -d` 或在 `compose.yaml` 顶部固定 `name:` 才能继续挂载原库）。
  3. 进入新目录重新启动：
     ```powershell
     docker compose up -d
     ```

---

## 开发环境示例账号

> **安全提示**：以下账号仅用于开发与演示，已开启 `must_change_password = 1`（首次登录后强制修改密码）。切勿用于正式生产环境。

| 角色 | 邮箱 | 初始临时密码 |
|---|---|---|
| 系统管理员（Admin） | `admin@company.local` | `Admin@Helpdesk2026!` |
| IT 支持人员（IT Support） | `support@company.local` | `Support@Helpdesk2026!` |
| 普通员工（Employee） | `staff@company.local` | `Staff@Helpdesk2026!` |

---

## 相关文档

- 数据库 E-R 图与表结构说明：[`database/ERD.md`](database/ERD.md)
- 功能与 20 项 OWASP 安全测试报告：[`tests/TEST_REPORT.md`](tests/TEST_REPORT.md)
- 英文版说明文档：[`README.md`](README.md)
