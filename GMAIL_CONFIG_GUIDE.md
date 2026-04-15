# Gmail 邮件配置指南

## 如何配置 Gmail 发送密码重置邮件

为了使 `forgot_password.php` 能够成功发送邮件到 Gmail 账户，请按照以下步骤操作：

### 1. 生成 Gmail 应用密码

由于 Gmail 默认安全设置不允许第三方应用直接访问，您需要生成一个应用专用密码：

1. 访问您的 [Google 账户设置](https://myaccount.google.com/)
2. 点击左侧菜单中的 "安全性"
3. 在 "登录 Google" 部分找到 "两步验证"
4. 如果尚未启用，请先启用两步验证
5. 在 "两步验证" 页面下找到 "应用密码"
6. 选择应用类型为 "其他" 并命名（例如 "Attendance System"）
7. 点击生成，系统会提供一个 16 位的密码

### 2. 配置邮件设置

编辑 `includes/mail_config.php` 文件，填入您的 Gmail 地址和应用密码：

```php
define('MAIL_USERNAME', 'your-email@gmail.com');  // 替换为您的 Gmail 地址
define('MAIL_PASSWORD', 'your-app-password');     // 替换为您生成的应用密码
```

### 3. 高级邮件配置（可选）

如果您想使用更可靠的邮件发送功能，建议安装 PHPMailer：

1. 使用 Composer 安装 PHPMailer：
   ```
   composer require phpmailer/phpmailer
   ```

2. 或者手动下载 PHPMailer 库：
   - 下载 PHPMailer 从 https://github.com/PHPMailer/PHPMailer
   - 解压到项目目录

### 4. 测试邮件功能

您可以使用我们创建的测试脚本来检查邮件功能：

1. 访问 `http://localhost/12/test_email.php` 
2. 点击 "Click here to send test email" 链接
3. 检查目标邮箱是否收到测试邮件

### 5. 常见问题解决

#### 问题：邮件发送失败
- 检查 Gmail 应用密码是否正确
- 确认两步验证已启用
- 检查防火墙或 ISP 是否阻止了 SMTP 端口

#### 问题：邮件进入垃圾箱
- 检查邮件内容是否符合 Gmail 的垃圾邮件过滤规则
- 确保发件人地址与 Gmail 账户匹配

#### 问题：本地服务器无法发送邮件
- XAMPP/WAMP 等本地服务器默认可能未配置邮件功能
- 使用 PHPMailer 和 SMTP 是最可靠的解决方案

### 6. 重要提示

- 绝对不要在公共存储库中提交包含真实凭据的配置文件
- 应用密码比常规密码更安全，因为它们可以单独撤销且仅限特定应用使用
- 如果使用生产服务器，请确保使用 HTTPS 来保护表单数据传输

完成这些步骤后，您的 `forgot_password.php` 页面应该能够成功向指定的 Gmail 地址发送密码重置链接。