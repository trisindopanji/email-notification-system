# 📧 Email Notification System for CodeIgniter 4

**[English](#english)** | **[Bahasa Indonesia](#bahasa-indonesia)**

---

## English

[![CodeIgniter 4](https://img.shields.io/badge/CodeIgniter-4.x-red.svg)](https://codeigniter.com/)
[![PHP Version](https://img.shields.io/badge/PHP-8.0%2B-blue.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

> **Flexible Email Notification System with Separate Templates, Role-based Settings, and Easy Customization**

A powerful and flexible email notification system for CodeIgniter 4 that separates email templates from business logic, making it easy for developers to customize email designs without touching the code.

### 👤 Author

**Panji R. Trisindo**  
📧 Email: [panji.trisindo@gmail.com](mailto:panji.trisindo@gmail.com)  
🐙 GitHub: [@trisindopanji](https://github.com/trisindopanji)  
🌐 Portfolio: [github.com/trisindopanji](https://github.com/trisindopanji)  
☕ Ko-fi: [Support my work](https://ko-fi.com/trisindopanji)

[![Ko-fi](https://img.shields.io/badge/Ko--fi-Support%20Me-FF5E5B?logo=ko-fi&logoColor=white)](https://ko-fi.com/trisindopanji)

### 🔗 Related Projects

Check out my other CodeIgniter 4 modules:
- 🔔 [Desktop Notification System](https://github.com/trisindopanji/desktop-notification-system) - Browser push notifications with real-time polling
- 🔐 [Session Login Manager](https://github.com/trisindopanji/session-login-manager) - Advanced session & login management

---

## ✨ Key Features

### 🎯 Core Features

- **📧 Centralized Notification Service** - Single service for all notifications
- **🎨 Separate Email Templates** - HTML templates independent from logic
- **⚙️ Notification Settings** - Database-driven notification control
- **👥 Role-based Notifications** - Send to specific user roles
- **📅 Scheduled Notifications** - Days-before-due notifications
- **📊 Notification Types** - Predefined types (milestone, WO, progress, etc.)
- **✉️ Multiple Channels** - Email + In-app notifications
- **🔔 Activity Logging** - Track all notification activities

### 🛠️ Developer-Friendly

- **Easy Template Customization** - Just edit HTML files
- **No Code Changes Needed** - Templates are separate
- **Multiple Notification Types** - Pre-configured for common use cases
- **Flexible API** - Simple send() method
- **Auto Email/In-app** - Based on settings
- **Template Variables** - Dynamic content injection

---

## 📋 Requirements

- PHP 8.0 or higher
- CodeIgniter 4.x
- MySQL 5.7+ / MariaDB 10.2+
- Email library configured
- SMTP server access

---

## 🚀 Installation

### Step 1: Database Setup

```sql
-- See database.sql for complete schema
-- Creates: notifications, notification_settings tables
```

### Step 2: Copy Files

```bash
# Library
cp Libraries/NotificationService.php app/Libraries/

# Models
cp Models/NotificationModel.php app/Models/
cp Models/NotificationSettingModel.php app/Models/

# Controllers
cp Controllers/NotificationSettings.php app/Controllers/

# Email Templates
cp -r email-templates/ app/Views/
```

### Step 3: Configure Email

Edit `app/Config/Email.php`:

```php
public $fromEmail = 'noreply@yourapp.com';
public $fromName = 'Your App Name';

// SMTP Configuration
public $protocol = 'smtp';
public $SMTPHost = 'smtp.gmail.com';
public $SMTPPort = 587;
public $SMTPUser = 'your-email@gmail.com';
public $SMTPPass = 'your-app-password';
public $SMTPCrypto = 'tls';
```

### Step 4: Routes (Optional)

Add to `app/Config/Routes.php`:

```php
$routes->get('/notification-settings', 'NotificationSettings::index');
$routes->post('/notification-settings/save', 'NotificationSettings::save');
```

---

## 📖 Usage

### Basic Usage

```php
use App\Libraries\NotificationService;

$notificationService = new NotificationService();

// Send notification
$notificationService->send([
    'type' => 'milestone_approved',
    'user_id' => 123,
    'title' => 'Milestone Approved',
    'message' => 'Your milestone has been approved by manager',
    'reference_type' => 'milestone',
    'reference_id' => 456
]);
```

### Multiple Recipients

```php
// Send to multiple users
$notificationService->send([
    'type' => 'wo_created',
    'user_id' => [1, 2, 3], // Array of user IDs
    'title' => 'New Work Order',
    'message' => 'A new work order has been created'
]);
```

### Role-based Notification

```php
// Will automatically send to users with specified roles
// Based on notification_settings.notify_roles
$notificationService->send([
    'type' => 'progress_submitted',
    'user_id' => $projectManagerIds,
    'title' => 'Progress Update',
    'message' => 'New progress has been submitted'
]);
```

### Disable Email (In-app Only)

```php
$notificationService->send([
    'type' => 'test',
    'user_id' => 1,
    'title' => 'Test Notification',
    'message' => 'This is in-app only',
    'send_email' => false  // No email, only in-app
]);
```

---

## 🎨 Email Templates

### Template Structure

Templates are located in `app/Views/email-templates/`:

```
email-templates/
├── base.php              # Base template with header/footer
├── milestone_approved.php
├── milestone_rejected.php
├── wo_created.php
├── progress_submitted.php
├── material_request.php
├── password_reset.php
└── failed_login_alert.php
```

### Creating Custom Template

Create `app/Views/email-templates/your_template.php`:

```php
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #007bff; color: white; padding: 20px; }
        .content { padding: 20px; background: #f8f9fa; }
        .button { background: #28a745; color: white; padding: 10px 20px; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2><?= esc($title) ?></h2>
        </div>
        <div class="content">
            <p><?= esc($message) ?></p>
            
            <!-- Your custom content here -->
            <p><strong>Project:</strong> <?= esc($data['project_name'] ?? 'N/A') ?></p>
            
            <p>
                <a href="<?= $data['action_url'] ?? '#' ?>" class="button">
                    View Details
                </a>
            </p>
        </div>
    </div>
</body>
</html>
```

### Template Variables

Available variables in all templates:

- `$title` - Notification title
- `$message` - Notification message
- `$user` - User object (full_name, email, etc.)
- `$data` - Custom data array passed to send()

### Example: Custom Data

```php
$notificationService->send([
    'type' => 'custom_notification',
    'user_id' => 1,
    'title' => 'Project Update',
    'message' => 'Project status has changed',
    'email_data' => [
        'project_name' => 'ABC Project',
        'old_status' => 'In Progress',
        'new_status' => 'Completed',
        'action_url' => base_url('/projects/123')
    ]
]);
```

---

## ⚙️ Notification Settings

### Database Configuration

Each notification type can be configured via `notification_settings` table:

```sql
INSERT INTO notification_settings (
    notification_type, 
    days_before_due, 
    notify_roles, 
    is_email, 
    is_system, 
    is_active
) VALUES (
    'milestone_due_soon',
    3,                    -- Send 3 days before due date
    '1,2,3',             -- Role IDs to notify
    'Y',                 -- Send email
    'Y',                 -- Show in-app
    'Y'                  -- Active
);
```

### Settings Dashboard

Access: `http://yourapp.com/notification-settings`

Features:
- Enable/disable email per type
- Enable/disable in-app notification
- Set days before due for reminders
- Select which roles to notify
- Activate/deactivate notification types

---

## 📊 Notification Types

### Pre-configured Types

1. **Milestone Notifications**
   - `milestone_created`
   - `milestone_approved`
   - `milestone_rejected`
   - `milestone_due_soon`

2. **Work Order Notifications**
   - `wo_created`
   - `wo_approved`
   - `wo_rejected`

3. **Progress Notifications**
   - `progress_submitted`
   - `progress_approved`
   - `progress_rejected`

4. **Material Notifications**
   - `material_request`
   - `material_approved`

5. **User/Auth Notifications**
   - `user_created`
   - `password_reset`
   - `failed_login_alert`

6. **Project Notifications**
   - `project_created`
   - `project_status_changed`
   - `project_milestone_added`

### Adding Custom Type

**Step 1:** Add to ENUM in database

```sql
ALTER TABLE notification_settings 
MODIFY notification_type ENUM(
    ...,
    'your_custom_type'
);
```

**Step 2:** Add constant in NotificationService

```php
const TYPE_YOUR_CUSTOM = 'your_custom_type';
```

**Step 3:** Create email template

Create `app/Views/email-templates/your_custom_type.php`

**Step 4:** Insert setting

```sql
INSERT INTO notification_settings (notification_type, is_email, is_system, is_active)
VALUES ('your_custom_type', 'Y', 'Y', 'Y');
```

---

## 🔧 API Reference

### NotificationService Methods

#### send(array $data)

Send notification (email + in-app).

```php
$notificationService->send([
    'type' => 'string',           // Required
    'user_id' => int|array,       // Required
    'title' => 'string',          // Required
    'message' => 'string',        // Required
    'reference_type' => 'string', // Optional
    'reference_id' => int,        // Optional
    'email_data' => array,        // Optional
    'send_email' => bool          // Optional (default: true)
]);
```

#### Response

Returns `bool` - `true` on success, `false` on failure

---

## 📧 SMTP Configuration Examples

### Gmail

```php
public $SMTPHost = 'smtp.gmail.com';
public $SMTPPort = 587;
public $SMTPUser = 'your-email@gmail.com';
public $SMTPPass = 'your-app-password'; // Use App Password, not regular password
public $SMTPCrypto = 'tls';
```

### Office 365

```php
public $SMTPHost = 'smtp.office365.com';
public $SMTPPort = 587;
public $SMTPUser = 'your-email@outlook.com';
public $SMTPPass = 'your-password';
public $SMTPCrypto = 'tls';
```

### SendGrid

```php
public $SMTPHost = 'smtp.sendgrid.net';
public $SMTPPort = 587;
public $SMTPUser = 'apikey';
public $SMTPPass = 'your-sendgrid-api-key';
public $SMTPCrypto = 'tls';
```

---

## 🎯 Best Practices

1. **Template Design**
   - Keep templates simple and responsive
   - Test on multiple email clients
   - Use inline CSS for compatibility
   - Provide plain text alternative

2. **Performance**
   - Use queue for bulk notifications
   - Limit notification frequency
   - Clean old notifications regularly

3. **Security**
   - Validate email addresses
   - Sanitize user input
   - Use SMTP with authentication
   - Enable TLS/SSL

4. **User Experience**
   - Clear, concise messages
   - Include action buttons
   - Provide unsubscribe option
   - Respect user preferences

---

## 🐛 Troubleshooting

### Email Not Sending

1. Check SMTP credentials
2. Verify firewall/port settings
3. Check email logs in `writable/logs/`
4. Test with simple email first
5. Verify SSL certificate

### Template Not Found

1. Check file path: `app/Views/email-templates/`
2. Verify file naming matches notification type
3. Check file permissions

---

## � Contact & Support

**Author:** Panji R. Trisindo  
**Email:** panji.trisindo@gmail.com  
**GitHub:** [@trisindopanji](https://github.com/trisindopanji)

- **Issues**: [GitHub Issues](https://github.com/trisindopanji/email-notification-system/issues)
- **Discussions**: [GitHub Discussions](https://github.com/trisindopanji/email-notification-system/discussions)

---

## 📝 License

MIT License - see [LICENSE](LICENSE) file for details.

---

## 🌟 Star History

If this project helped you, please give it a ⭐!

[![Star History Chart](https://api.star-history.com/svg?repos=trisindopanji/email-notification-system&type=Date)](https://github.com/trisindopanji/email-notification-system)

---

<div align="center">

**Made with ﷽ by Panji R. Trisindo**

[⬆ Back to Top](#english)

</div>

---
---

## Bahasa Indonesia

[![CodeIgniter 4](https://img.shields.io/badge/CodeIgniter-4.x-red.svg)](https://codeigniter.com/)
[![PHP Version](https://img.shields.io/badge/PHP-8.0%2B-blue.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

> **Sistem Notifikasi Email yang Fleksibel dengan Template Terpisah, Pengaturan Berbasis Role, dan Kustomisasi Mudah**

Sistem notifikasi email yang powerful dan fleksibel untuk CodeIgniter 4 yang memisahkan template email dari business logic, memudahkan developer untuk kustomisasi desain email tanpa menyentuh kode.

### 👤 Pembuat

**Panji R. Trisindo**  
📧 Email: [panji.trisindo@gmail.com](mailto:panji.trisindo@gmail.com)  
🐙 GitHub: [@trisindopanji](https://github.com/trisindopanji)  
🌐 Portfolio: [github.com/trisindopanji](https://github.com/trisindopanji)  
☕ Ko-fi: [Dukung karya saya](https://ko-fi.com/trisindopanji)

[![Ko-fi](https://img.shields.io/badge/Ko--fi-Dukung%20Saya-FF5E5B?logo=ko-fi&logoColor=white)](https://ko-fi.com/trisindopanji)

### 🔗 Proyek Terkait

Lihat modul CodeIgniter 4 saya yang lain:
- 🔔 [Desktop Notification System](https://github.com/trisindopanji/desktop-notification-system) - Notifikasi browser push dengan polling real-time
- 🔐 [Session Login Manager](https://github.com/trisindopanji/session-login-manager) - Manajemen session & login lanjutan

## ✨ Fitur Utama

### 📬 Sistem Email
- **Template HTML** yang profesional dan responsive
- **Konfigurasi SMTP** dengan dukungan SSL/TLS
- **Queue system** untuk pengiriman massal
- **Error handling & logging** komprehensif

### 🎨 Template Management
- **Template milestone_approved**: Notifikasi approval milestone
- **Template password_reset**: Email reset password dengan token
- **Template wo_created**: Notifikasi pembuatan work order
- **Mudah diperluas** dengan template baru

### ⚙️ Pengaturan Notifikasi
- **Role-based settings**: Pengaturan per role user
- **Toggle email/in-app**: Pilih channel notifikasi
- **Active/inactive**: Enable/disable notifikasi tertentu
- **Interface pengaturan** yang user-friendly

### 🔔 Multi-Channel
- **Email notifications**: Via SMTP
- **In-app notifications**: Notifikasi dalam aplikasi
- **Desktop notifications**: Integrasi dengan browser push
- **Kombinasi channels**: Kirim ke multiple channels

---

## 📋 Daftar Isi
1. [Fitur](#fitur)
2. [Requirements](#requirements-1)
3. [Instalasi](#instalasi)
4. [Setup Database](#setup-database)
5. [Konfigurasi](#konfigurasi)
6. [Cara Penggunaan](#cara-penggunaan)
7. [Template Email](#template-email)
8. [Referensi API](#referensi-api)
9. [Troubleshooting](#troubleshooting-1)
10. [Kontribusi](#kontribusi)
11. [Lisensi](#lisensi-1)

---

## 📦 Requirements

- **PHP**: >= 7.4
- **CodeIgniter**: 4.x
- **Database**: MySQL 5.7+ / MariaDB 10.3+
- **SMTP Server**: Gmail, SendGrid, Mailgun, atau SMTP server lainnya
- **Extensions**:
  - `php-mbstring`
  - `php-intl`
  - `php-json`

---

## 🚀 Instalasi

### Langkah 1: Copy Files

```bash
# Copy controllers
cp Controllers/*.php aplikasi-ci4-anda/app/Controllers/

# Copy models
cp Models/*.php aplikasi-ci4-anda/app/Models/

# Copy libraries
cp Libraries/*.php aplikasi-ci4-anda/app/Libraries/

# Copy views
cp -r Views/* aplikasi-ci4-anda/app/Views/

# Copy email templates
cp -r email-templates aplikasi-ci4-anda/app/Views/
```

### Langkah 2: Setup Database

Import `database.sql` ke database Anda:

```bash
mysql -u username -p nama_database < database.sql
```

Atau copy-paste SQL ke phpMyAdmin/MySQL client.

### Langkah 3: Konfigurasi Environment

Copy `.env.example` ke `.env` dan sesuaikan:

```bash
cp .env.example .env
```

Edit `.env`:

```ini
#--------------------------------------------------------------------
# EMAIL
#--------------------------------------------------------------------
email.fromEmail = "noreply@yourdomain.com"
email.fromName = "Your App Name"
email.SMTPHost = "smtp.gmail.com"
email.SMTPUser = "your-email@gmail.com"
email.SMTPPass = "your-app-password"
email.SMTPPort = 587
email.SMTPCrypto = "tls"
```

### Langkah 4: Konfigurasi Routes

Tambahkan ke `app/Config/Routes.php`:

```php
// Notification Settings
$routes->get('/notification-settings', 'NotificationSettings::index');
$routes->post('/notification-settings/update', 'NotificationSettings::update');
```

### Langkah 5: Test Instalasi

```bash
# Start development server
php spark serve

# Buka browser
http://localhost:8080/notification-settings
```

---

## 📧 Konfigurasi SMTP

### Gmail

```ini
email.SMTPHost = "smtp.gmail.com"
email.SMTPUser = "youremail@gmail.com"
email.SMTPPass = "your-16-digit-app-password"  # Bukan password Gmail!
email.SMTPPort = 587
email.SMTPCrypto = "tls"
```

**Cara buat App Password Gmail:**
1. Buka Google Account → Security
2. Enable 2-Step Verification
3. Buka App Passwords
4. Generate password untuk "Mail"
5. Copy 16-digit password

### SendGrid

```ini
email.SMTPHost = "smtp.sendgrid.net"
email.SMTPUser = "apikey"  # Literal string "apikey"
email.SMTPPass = "your-sendgrid-api-key"
email.SMTPPort = 587
email.SMTPCrypto = "tls"
```

### Mailgun

```ini
email.SMTPHost = "smtp.mailgun.org"
email.SMTPUser = "postmaster@yourdomain.mailgun.org"
email.SMTPPass = "your-mailgun-smtp-password"
email.SMTPPort = 587
email.SMTPCrypto = "tls"
```

---

## 📝 Cara Penggunaan

### Kirim Notifikasi Email

#### Cara 1: Via NotificationService Library

```php
use App\Libraries\NotificationService;

// Di controller Anda
$notificationService = new NotificationService();

// Kirim notifikasi milestone approved
$notificationService->sendNotification(
    userId: 5,
    notificationType: 'milestone_approved',
    title: 'Milestone Disetujui',
    message: 'Milestone Anda telah disetujui oleh PM',
    referenceType: 'milestone',
    referenceId: 123,
    additionalData: [
        'milestone_name' => 'Fase 1 Selesai',
        'approved_by' => 'John Doe',
        'approved_at' => date('Y-m-d H:i:s')
    ]
);
```

#### Cara 2: Direct Email Service

```php
$email = \Config\Services::email();

$email->setFrom('noreply@yourdomain.com', 'Your App');
$email->setTo('user@example.com');
$email->setSubject('Milestone Disetujui');

// Load HTML template
$message = view('email-templates/milestone_approved', [
    'milestone_name' => 'Fase 1 Selesai',
    'approved_by' => 'John Doe'
]);

$email->setMessage($message);

if ($email->send()) {
    echo 'Email terkirim!';
} else {
    echo $email->printDebugger(['headers']);
}
```

---

## 🐛 Troubleshooting

### Email Tidak Terkirim

**Masalah**: Email tidak sampai ke inbox

**Solusi**:
1. Cek SMTP credentials di `.env`
2. Enable "Less secure app access" (Gmail)
3. Gunakan App Password untuk Gmail
4. Cek spam folder
5. Verifikasi SMTP port (587 untuk TLS, 465 untuk SSL)
6. Enable debug mode:
   ```php
   $email->setMailType('html');
   $email->send(false); // False untuk debugging
   echo $email->printDebugger(['headers']);
   ```

### Template Tidak Load

**Masalah**: Template email tidak ditemukan

**Solusi**:
1. Pastikan path benar: `app/Views/email-templates/`
2. Cek nama file (case-sensitive)
3. Verifikasi file permissions
4. Clear cache: `php spark cache:clear`

---

## 🤝 Kontribusi

Kontribusi sangat diterima! Silakan baca [CONTRIBUTING.md](CONTRIBUTING.md) untuk detail.

1. Fork repository
2. Buat feature branch (`git checkout -b feature/FiturKeren`)
3. Commit perubahan (`git commit -m 'Tambah FiturKeren'`)
4. Push ke branch (`git push origin feature/FiturKeren`)
5. Buat Pull Request

---

## 📄 Lisensi

Project ini dilisensikan dengan MIT License - lihat file [LICENSE](LICENSE) untuk detail.

---

## 📞 Kontak & Dukungan

**Pembuat:** Panji R. Trisindo  
**Email:** panji.trisindo@gmail.com  
**GitHub:** [@trisindopanji](https://github.com/trisindopanji)

- **Issues**: [GitHub Issues](https://github.com/trisindopanji/email-notification-system/issues)
- **Discussions**: [GitHub Discussions](https://github.com/trisindopanji/email-notification-system/discussions)

---

## 🌟 Star History

Jika project ini membantu Anda, berikan ⭐ ya!

[![Star History Chart](https://api.star-history.com/svg?repos=trisindopanji/email-notification-system&type=Date)](https://github.com/trisindopanji/email-notification-system)

---

<div align="center">

**Dibuat dengan ❤️ oleh Panji R. Trisindo**

[⬆ Kembali ke Atas](#bahasa-indonesia)

</div>
