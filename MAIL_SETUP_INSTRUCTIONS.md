# 邮件功能安装说明

## 安装 PHPMailer（推荐）

为了确保邮件功能可靠工作，特别是用于 Gmail，强烈建议安装 PHPMailer。

### 方法一：使用 Composer（推荐）

如果你的系统上安装了 Composer，请在项目根目录执行：

```bash
composer require phpmailer/phpmailer
```

### 方法二：手动安装

1. 访问 PHPMailer 的 GitHub 仓库：https://github.com/PHPMailer/PHPMailer
2. 下载最新版本的 ZIP 文件
3. 解压缩并将文件夹重命名为 `vendor`
4. 将 `vendor` 文件夹放在项目根目录（与 `forgot_password.php` 同级）

## 配置邮件设置

### 1. 更新邮件配置

编辑 `includes/mail_config.php` 文件，输入你的邮件信息：

```php
define('MAIL_USERNAME', 'your-email@gmail.com');  // 你的 Gmail 地址
define('MAIL_PASSWORD', 'your-app-password');     // 你的应用密码
```

### 2. Gmail 设置要求

对于 Gmail 用户，你需要：

1. 启用两步验证
2. 生成应用密码：
   - 访问 Google 账户设置
   - 进入安全性
   - 找到 "应用密码"
   - 生成一个新的应用密码用于 "其他" 应用

## 测试邮件功能

完成配置后，你可以使用测试脚本验证邮件功能：

1. 访问 `http://localhost/12/test_email.php`
2. 点击页面上的测试邮件发送按钮
3. 检查指定邮箱是否收到测试邮件

## 故障排除

### 问题：邮件未发送
- 确保 PHPMailer 已正确安装
- 检查网络连接和防火墙设置
- 验证邮件凭据是否正确

### 问题：Gmail 拒绝连接
- 确认使用的是应用密码而非账户密码
- 检查 Gmail 账户的安全设置
- 确保使用端口 587 和 TLS 加密

### 问题：邮件进入垃圾箱
- 检查邮件内容是否触发垃圾邮件过滤器
- 确保发件人地址与认证地址一致

## 安全注意事项

- 不要在版本控制中提交包含敏感凭据的配置文件
- 定期更换应用密码
- 使用 HTTPS 保护登录表单传输