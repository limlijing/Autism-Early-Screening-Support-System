# AESS Auth 模块 → Laravel 迁移说明（完整版）

Auth 模块已经**全部**换成 Laravel，旧的原生 PHP 文件（`auth/`、`includes/`、`setup_admin.php`）和 PHPMailer 已删除。

## UI 保持不变（已验证）

所有页面都是直接从旧的 `auth/*.php` 的 HTML 生成 Blade，只替换了动态部分（链接、表单 action、`@csrf`、错误信息）。
用浏览器把旧页面和新页面截图逐像素对比，**22 个页面 / 状态全部一致**：

- 页面：Choose Mode、Parent Sign In、Admin Sign In、Register、Check Email、Email Verified、Forgot Password（Parent / NGO）、Set New Password（有效 / 无效链接）、Welcome
- 状态：注册报错、邮箱已注册、登录报错（邮箱格式错 / 空白）、Admin 登录失败 / 空白、忘记密码（格式错 / 已发送 / NGO 不可用）、新密码不一致、新密码设置成功

CSS 和图片原封不动放在 `public/aess/auth/css/`（和旧 `auth/css/` 完全相同）。

## 旧文件 → 新实现

| 旧文件 | 路由 | 控制器 | 视图 |
|---|---|---|---|
| `choosemode.php` | `GET /choose-mode`（`/` 会跳过来） | `AuthController@showChooseMode` | `auth/choose-mode` |
| `register.php` | `GET/POST /register` | `AuthController@register` | `auth/register` |
| `check_email.php` | `GET /check-email`，`POST /email/resend` | `AuthController@showCheckEmail`，`EmailVerificationController@resend` | `auth/check-email` |
| `verify_email.php` | `GET /email/verify/{token}` | `EmailVerificationController@verify` | `auth/email-verification-result`（失败时） |
| `email_verified.php` | `GET /email/verified` | `EmailVerificationController@showVerified` | `auth/email-verified` |
| `parentlogin.php` | `GET/POST /parent/login` | `AuthController@login` | `auth/parent-login` |
| `welcome.php` | `GET /parent/welcome` | `AuthController@showWelcome` | `auth/parent-welcome` |
| `admin_login.php` | `GET/POST /admin/login` | `AdminAuthController@login` | `auth/admin-login` |
| `resetpassword.php` | `GET/POST /forgot-password?role=parent|ngo` | `PasswordResetController@sendLink` | `auth/forgot-password` |
| `newpassword.php` | `GET /reset-password/{token}?email=…`，`POST /reset-password` | `PasswordResetController@update` | `auth/reset-password` |
| 登出 | `POST /logout` | `AuthController@logout` | — |
| `setup_admin.php` | `php artisan aess:create-admin <username>` | `CreateAdmin` 命令 | — |
| `includes/mail.php`（PHPMailer） | Laravel Mail：`app/Mail/*`、`resources/views/emails/*` | | |
| `$_SESSION["user_type"]` | `auth` + `role:parent` / `role:admin` 中间件（`EnsureRole`） | | |

## 行为上的变化（UI 不变，逻辑更完整）

- **Parent 登录现在真的查数据库**（旧版没有验证密码）。错误密码显示 “Invalid email or password.”。
- 邮箱未验证的家长登录 → 跳到 Check Email 页，可以点 Resend Email 重发（旧版按钮不能用）。
- 第一次登录进 Welcome，之后直接进 Dashboard（记录在 `parents.welcome_completed`，旧版用 session）。
- 连续 5 次登录失败会限流 1 分钟；登录后 regenerate session；停用账号（`is_active = 0`）不能登录。
- 忘记密码使用 Laravel Password Broker，链接 30 分钟有效、只能用一次，不会泄露邮箱是否存在。

## 安装步骤

1. 备份项目和数据库。
2. 用这个压缩包的内容覆盖项目根目录（压缩包里**没有** `.env` 和 `vendor/`，不会覆盖你的配置）。
3. 删除项目里旧的：`auth/`、`includes/`、`setup_admin.php`、`AESS-Laravel-Email-Views/`、`AESS-REGISTER-SETUP.txt`、`README-INSTALL.txt`、`resources/views/welcome.blade.php`
4. 修改 `.env`：
   ```
   MAIL_MAILER=smtp
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_SCHEME=null
   MAIL_USERNAME=你的Gmail地址        ← 现在是 null，必须填，否则寄不出邮件
   MAIL_PASSWORD="16位应用专用密码（去掉空格）"
   MAIL_FROM_ADDRESS="你的Gmail地址"
   MAIL_FROM_NAME="AESS Support"
   ```
   然后删掉 `AESS_GMAIL_EMAIL` 和 `AESS_GMAIL_APP_PASSWORD` 两行（已经不用了）。
5. 运行：
   ```
   composer install
   php artisan optimize:clear
   php artisan migrate
   php artisan aess:create-admin admin1
   php artisan test
   php artisan serve
   ```
   打开 http://127.0.0.1:8000 。

## 数据库迁移注意

- **不要**运行 `migrate:fresh` / `migrate:refresh` / `db:wipe`。
- 所有建表迁移都有 `hasTable` 保护，已存在的表不会被改动，也不会报 “table already exists”。
- `2026_12_09_000006_backfill_users_email_verified_at`：旧版验证邮箱只写了 `email_verifications.verified_at`，Laravel 看的是 `users.email_verified_at`。这个迁移会把已验证家长的日期复制过去，否则他们会被要求重新验证。
- `password_reset_tokens` 表会换成 Laravel 的结构 `(email, token, created_at)`，只会让还没用过的旧重置链接失效。
- 如果旧账号登录总是提示密码错误，检查 `users.is_active` 是否为 1（`UPDATE users SET is_active = 1 WHERE ...`）。

## 测试

`tests/Feature/AuthFlowTest.php` 有 23 个测试，覆盖注册、邮件验证、重发、家长登录 / Welcome / 登出、限流、Admin 登录、角色权限、忘记密码、重置密码。
改了 auth 相关代码后跑 `php artisan test`。

## Parent Mode（全部已迁移）

`routine/parent/*.php` 全部换成 Laravel，UI 不变（截图逐像素对比过），资料从 **session 假资料** 改成 **存进数据库**，显示的是当前登录的家长。

| 旧文件 | 路由 | 控制器 |
|---|---|---|
| `routine/index.php`（Who is using the app?） | `GET /parent/mode` | `ParentController@chooseMode` |
| `parent/home.php` | `GET /parent/home` | `ParentController@home` |
| `parent/profile.php` | `GET/POST /parent/profile` | `ParentController@profile / updateProfile` |
| `parent/routine.php` | `GET /parent/routine` | `RoutineController@index` |
| `parent/daily.php` | `GET /parent/routine/daily?d=` | `RoutineController@daily` |
| `parent/customise.php` | `GET/POST /parent/routine/customise?d=` | `RoutineController@customise / saveCustomise` |
| `parent/add_activity.php` | `GET /parent/routine/activities/create?d=`，`POST /parent/routine/activities` | `RoutineController@createActivity / storeActivity` |
| `parent/requests.php` | `GET/POST /parent/routine/requests?tab=` | `RoutineController@requests / answerRequest` |
| `parent/progress.php` | `GET /parent/routine/progress?view=` | `RoutineController@progress` |
| `parent/children.php` | `GET/POST /parent/children` | `ChildrenController@index / action` |
| `parent/child_form.php` | `GET/POST /parent/children/create`，`GET/POST /parent/children/{id}/edit` | `ChildrenController@create / store / edit / update` |
| `includes/functions.php` | — | `app/Services/ParentModeService.php` |
| `includes/parent_header.php` + `parent_footer.php` | — | `resources/views/parent/layout.blade.php` |

数据存在哪里：
- 孩子 → `children`（家长 = `parent_id`），照片存在 `public/aess/routine/images/`
- 每日活动 → `routines`（每个孩子每天一条）+ `activities`（`sort_order` 是顺序）
- 孩子的请求 → `change_requests`（Pending / New / Approved / Dismissed / Seen）
- “Active child” 记在 session 里，没选的话默认第一个孩子

新迁移 `2026_12_09_000007_parent_mode_children_columns`：`children.mykad_number` 改成可以留空（表单没有 MyKad 栏位），并新增 `children.stars`。

和原版的差别（刻意的）：
- 右上角加了 **Sign Out**；Profile 去掉 “demo password is parent123”；选择页去掉 “Reset demo data”。
- 家长没有孩子时，Daily Routine 的页面会跳到 My Children，提示 “Please add a child profile first.”（原版永远有假的 Lily）。
- 一个家长只能看到和修改自己的孩子。

**还没迁移：Child Mode（`routine/child/*`）**。目前是 “Child Mode is coming soon” 页（`parent.child-mode`）。Child Mode 迁移时：孩子完成活动 → 更新 `activities.status` 和 `children.stars`；孩子发请求 → 插入 `change_requests`（`Change Activity` 用 `Pending`，`Give Up`/`Help` 用 `New`），家长端会自动显示。

## 和其他模块的衔接（不属于 auth 模块）

- 登录成功后跳到 `parent.home`（`/parent/home`）和 `admin.dashboard`（`/admin/dashboard`），Welcome 页的按钮跳到 `parent.child-profile.create`。这三个路由目前是占位页（`resources/views/placeholder.blade.php`，带登出按钮），在 `routes/web.php` 里标了 `TODO`。负责 Routine / Child Profile / NGO 模块的组员迁移到 Laravel 时，把页面挂在同名路由下，放进 `role:parent` / `role:admin` 中间件组里即可。
- `routine/` 和 `ngo_analysed/` 还是原生 PHP，用它们自己的 `$_SESSION`，不认识 Laravel 的登录状态。在 Laravel 里取当前用户用 `auth()->user()`，家长资料 `auth()->user()->parentProfile`，管理员 `auth()->user()->administrator`。

## 安全提醒

之前上传的压缩包里有 `.env`（数据库密码、Gmail App Password）。如果这个压缩包发给过别人，建议重新生成 Gmail App Password 并改 MySQL 密码。
