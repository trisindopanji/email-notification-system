-- =====================================================
-- EMAIL NOTIFICATION SYSTEM - Database Schema
-- CodeIgniter 4 Notification Management
-- Author: Panji
-- Version: 1.0.0
-- Date: 2026-01-31
-- =====================================================

-- =====================================================
-- Table: notifications
-- Description: In-app notifications storage
-- =====================================================

CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL COMMENT 'Recipient user ID',
  `notification_type` enum(
    'milestone_created','milestone_approved','milestone_rejected','milestone_due_soon',
    'wo_created','wo_approved','wo_rejected',
    'progress_submitted','progress_approved','progress_rejected',
    'material_request','material_approved',
    'user_created','password_reset','failed_login_alert',
    'project_created','project_status_changed','project_milestone_added',
    'test'
  ) NOT NULL COMMENT 'Type of notification',
  `title` varchar(255) NOT NULL COMMENT 'Notification title',
  `message` text NOT NULL COMMENT 'Notification message',
  `reference_type` varchar(50) DEFAULT NULL COMMENT 'Reference entity type (milestone, wo, etc)',
  `reference_id` int unsigned DEFAULT NULL COMMENT 'Reference entity ID',
  `is_read` char(1) DEFAULT 'N' COMMENT 'Y=Read, N=Unread',
  `sent_via_email` char(1) DEFAULT 'N' COMMENT 'Y=Email sent, N=Not sent',
  `email_sent_date` datetime DEFAULT NULL COMMENT 'Email sending timestamp',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `read_at` datetime DEFAULT NULL COMMENT 'Read timestamp',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `notification_type` (`notification_type`),
  KEY `is_read` (`is_read`),
  KEY `reference` (`reference_type`,`reference_id`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='In-app notifications';

-- =====================================================
-- Table: notification_settings
-- Description: Notification type configuration
-- =====================================================

CREATE TABLE IF NOT EXISTS `notification_settings` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `notification_type` enum(
    'milestone_created','milestone_approved','milestone_rejected','milestone_due_soon',
    'wo_created','wo_approved','wo_rejected',
    'progress_submitted','progress_approved','progress_rejected',
    'material_request','material_approved',
    'user_created','password_reset','failed_login_alert',
    'project_created','project_status_changed','project_milestone_added',
    'test'
  ) NOT NULL COMMENT 'Type of notification',
  `days_before_due` int DEFAULT NULL COMMENT 'Days before due date to send notification',
  `notify_roles` text COMMENT 'Comma-separated role IDs to notify',
  `is_email` char(1) DEFAULT 'Y' COMMENT 'Y=Send email, N=No email',
  `is_system` char(1) DEFAULT 'Y' COMMENT 'Y=Show in-app, N=No in-app',
  `is_active` char(1) DEFAULT 'Y' COMMENT 'Y=Active, N=Inactive',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notification_type` (`notification_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Notification settings and preferences';

-- =====================================================
-- Default Notification Settings
-- =====================================================

INSERT INTO `notification_settings` (`notification_type`, `days_before_due`, `notify_roles`, `is_email`, `is_system`, `is_active`) VALUES
('milestone_created', NULL, '1,2', 'Y', 'Y', 'Y'),
('milestone_approved', NULL, NULL, 'Y', 'Y', 'Y'),
('milestone_rejected', NULL, NULL, 'Y', 'Y', 'Y'),
('milestone_due_soon', 3, '1,2,3', 'Y', 'Y', 'Y'),
('wo_created', NULL, '1,2', 'Y', 'Y', 'Y'),
('wo_approved', NULL, NULL, 'Y', 'Y', 'Y'),
('wo_rejected', NULL, NULL, 'Y', 'Y', 'Y'),
('progress_submitted', NULL, '1,2', 'Y', 'Y', 'Y'),
('progress_approved', NULL, NULL, 'Y', 'Y', 'Y'),
('progress_rejected', NULL, NULL, 'Y', 'Y', 'Y'),
('material_request', NULL, '1,2,4', 'Y', 'Y', 'Y'),
('material_approved', NULL, NULL, 'Y', 'Y', 'Y'),
('user_created', NULL, NULL, 'Y', 'N', 'Y'),
('password_reset', NULL, NULL, 'Y', 'N', 'Y'),
('failed_login_alert', NULL, NULL, 'Y', 'N', 'Y'),
('project_created', NULL, '1,2', 'Y', 'Y', 'Y'),
('project_status_changed', NULL, '1,2', 'Y', 'Y', 'Y'),
('project_milestone_added', NULL, '1,2,3', 'Y', 'Y', 'Y'),
('test', NULL, NULL, 'N', 'Y', 'Y');

-- =====================================================
-- Indexes for Performance
-- =====================================================

-- Unread notifications index
CREATE INDEX idx_unread_notifications ON notifications(user_id, is_read, created_at DESC);

-- Email sent tracking
CREATE INDEX idx_email_sent ON notifications(sent_via_email, email_sent_date);

-- Reference lookup
CREATE INDEX idx_notification_reference ON notifications(reference_type, reference_id);

-- =====================================================
-- Views for Reporting
-- =====================================================

-- View: Unread notifications count per user
CREATE OR REPLACE VIEW v_unread_count AS
SELECT 
    user_id,
    COUNT(*) AS unread_count,
    MAX(created_at) AS latest_notification
FROM notifications
WHERE is_read = 'N'
GROUP BY user_id;

-- View: Notification statistics
CREATE OR REPLACE VIEW v_notification_stats AS
SELECT 
    notification_type,
    COUNT(*) AS total_sent,
    SUM(CASE WHEN is_read = 'Y' THEN 1 ELSE 0 END) AS read_count,
    SUM(CASE WHEN is_read = 'N' THEN 1 ELSE 0 END) AS unread_count,
    SUM(CASE WHEN sent_via_email = 'Y' THEN 1 ELSE 0 END) AS email_sent_count,
    AVG(TIMESTAMPDIFF(MINUTE, created_at, read_at)) AS avg_read_time_minutes
FROM notifications
GROUP BY notification_type;

-- =====================================================
-- Cleanup Procedures
-- =====================================================

DELIMITER $$

CREATE PROCEDURE IF NOT EXISTS sp_cleanup_old_notifications(IN months_old INT)
BEGIN
    -- Delete read notifications older than specified months
    DELETE FROM notifications 
    WHERE is_read = 'Y' 
      AND read_at < DATE_SUB(NOW(), INTERVAL months_old MONTH);
    
    SELECT ROW_COUNT() AS notifications_deleted;
END$$

DELIMITER ;

-- Usage: CALL sp_cleanup_old_notifications(6); -- Clean read notifications older than 6 months

-- =====================================================
-- Triggers
-- =====================================================

-- Auto-set read_at timestamp when marked as read
DELIMITER $$

CREATE TRIGGER IF NOT EXISTS tr_set_read_at
BEFORE UPDATE ON notifications
FOR EACH ROW
BEGIN
    IF NEW.is_read = 'Y' AND OLD.is_read = 'N' THEN
        SET NEW.read_at = NOW();
    END IF;
END$$

DELIMITER ;

-- =====================================================
-- End of Database Schema
-- =====================================================
