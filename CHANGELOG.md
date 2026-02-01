# Changelog

All notable changes to Email Notification System will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [Unreleased]

### Planned Features
- Additional email templates
- Email scheduling improvements
- Multi-language support (i18n)
- Email attachments support
- Template preview feature
- Email queue system

---

## [1.0.0] - 2026-02-01

### 🎉 Initial Release

Flexible email notification system for CodeIgniter 4 with separate templates and role-based settings.

### Added

- Centralized NotificationService library
- Separate HTML email templates
- Database-driven notification settings
- Role-based notification delivery
- Support for multiple notification types:
  - Milestone notifications (created, approved, rejected, due soon)
  - Work Order notifications (created, approved, rejected)
  - Progress notifications (submitted, approved, rejected)
  - Material request notifications
  - User management notifications
  - Test notifications
- Email template variables for dynamic content
- Automatic email/in-app notification based on user settings
- Activity logging for all notifications
- Notification settings controller for user preferences
- SMTP email configuration support
- Beautiful HTML email templates
- Complete database schema with views and procedures
- Comprehensive documentation

### Database

- `notifications` table for in-app notifications
- `notification_settings` table for user preferences
- Views for reporting (unread count, statistics)
- Stored procedures for cleanup
- Triggers for automatic timestamp updates

### Security Features

- Input validation and sanitization
- SQL injection prevention
- XSS protection in email templates
- CSRF token integration
- Secure SMTP configuration

---

## Version History

| Version | Date | Description |
|---------|------|-------------|
| 1.0.0 | 2026-02-01 | Initial release |

---

<div align="center">

**[Back to Top](#changelog)**

Made with ﷽ by Panji R. Trisindo

</div>
