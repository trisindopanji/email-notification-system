<?php

namespace App\Libraries;

use App\Models\NotificationModel;
use App\Models\ActivityLogModel;
use App\Models\UserModel;
use App\Models\NotificationSettingModel;

/**
 * NotificationService
 * 
 * Centralized notification management for PTMS-XDSI
 * Handles: Email notifications, In-app notifications, Activity logging
 * 
 * Usage:
 *   $notif = new NotificationService();
 *   $notif->send([
 *       'type' => 'milestone_approved',
 *       'user_id' => 123,
 *       'title' => 'Milestone Approved',
 *       'message' => 'Your milestone has been approved',
 *       'reference_type' => 'milestone',
 *       'reference_id' => 456
 *   ]);
 */
class NotificationService
{
    protected $notificationModel;
    protected $activityLogModel;
    protected $userModel;
    protected $settingModel;
    protected $emailService;

    // Notification types - sesuai ENUM di database
    const TYPE_MILESTONE_CREATED = 'milestone_created';
    const TYPE_MILESTONE_APPROVED = 'milestone_approved';
    const TYPE_MILESTONE_REJECTED = 'milestone_rejected';
    const TYPE_MILESTONE_DUE_SOON = 'milestone_due_soon';
    const TYPE_WO_CREATED = 'wo_created';
    const TYPE_WO_APPROVED = 'wo_approved';
    const TYPE_WO_REJECTED = 'wo_rejected';
    const TYPE_PROGRESS_SUBMITTED = 'progress_submitted';
    const TYPE_PROGRESS_APPROVED = 'progress_approved';
    const TYPE_PROGRESS_REJECTED = 'progress_rejected';
    const TYPE_MATERIAL_REQUEST = 'material_request';
    const TYPE_MATERIAL_APPROVED = 'material_approved';
    const TYPE_USER_CREATED = 'user_created';
    const TYPE_PASSWORD_RESET = 'password_reset';
    const TYPE_FAILED_LOGIN_ALERT = 'failed_login_alert';
    
    // Project-specific types
    const TYPE_PROJECT_CREATED = 'project_created';
    const TYPE_PROJECT_STATUS_CHANGED = 'project_status_changed';
    const TYPE_PROJECT_MILESTONE_ADDED = 'project_milestone_added';

    public function __construct()
    {
        $this->notificationModel = new NotificationModel();
        $this->activityLogModel = new ActivityLogModel();
        $this->userModel = new UserModel();
        $this->settingModel = new NotificationSettingModel();
        $this->emailService = \Config\Services::email();
    }

    /**
     * Send notification (in-app + email + activity log)
     * 
     * @param array $data [
     *   'type' => string (notification type),
     *   'user_id' => int|array (single user or multiple),
     *   'title' => string,
     *   'message' => string,
     *   'reference_type' => string (optional: 'milestone', 'work_order', 'progress', etc),
     *   'reference_id' => int (optional),
     *   'email_data' => array (optional: additional data for email template),
     *   'activity_data' => array (optional: for activity log)
     * ]
     * @return bool
     */
    public function send(array $data): bool
    {
        try {
            // Validate required fields
            if (!isset($data['type']) || !isset($data['user_id']) || !isset($data['title'])) {
                log_message('error', 'NotificationService: Missing required fields');
                return false;
            }

            // Get notification settings
            $settings = $this->settingModel->where('notification_type', $data['type'])->first();
            
            // Handle multiple users
            $userIds = is_array($data['user_id']) ? $data['user_id'] : [$data['user_id']];

            foreach ($userIds as $userId) {
                // 1. Create in-app notification
                if (!$settings || $settings['is_system'] === 'Y') {
                    $this->createInAppNotification($userId, $data);
                }

                // 2. Send email notification (if enabled and not explicitly disabled)
                $sendEmail = isset($data['send_email']) ? $data['send_email'] : true;
                if ($sendEmail && (!$settings || $settings['is_email'] === 'Y')) {
                    $this->sendEmailNotification($userId, $data);
                }
            }

            // 3. Log activity (single entry for all users)
            if (isset($data['activity_data'])) {
                $this->logActivity($data['activity_data']);
            }

            return true;

        } catch (\Exception $e) {
            log_message('error', 'NotificationService error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Create in-app notification
     */
    protected function createInAppNotification(int $userId, array $data): bool
    {
        $notificationData = [
            'user_id' => $userId,
            'notification_type' => $data['type'],
            'title' => $data['title'],
            'message' => $data['message'],
            'reference_type' => $data['reference_type'] ?? null,
            'reference_id' => $data['reference_id'] ?? null,
            'is_read' => 'N',
            'sent_via_email' => 'N'
        ];

        return $this->notificationModel->insert($notificationData);
    }

    /**
     * Send email notification
     */
    protected function sendEmailNotification(int $userId, array $data): bool
    {
        try {
            // Get user email
            $user = $this->userModel->find($userId);
            if (!$user || !$user['email']) {
                return false;
            }

            // Build email content based on notification type
            $emailContent = $this->buildEmailContent($data['type'], array_merge($data, ['user' => $user]));

            $this->emailService->clear();
            $this->emailService->setFrom('noreply@xdsakti.com', 'PTMS XDSI System');
            $this->emailService->setTo($user['email']);
            $this->emailService->setSubject($data['title']);
            $this->emailService->setMessage($emailContent);
            $this->emailService->setMailType('html');

            if ($this->emailService->send()) {
                // Update notification record
                $notification = $this->notificationModel
                    ->where('user_id', $userId)
                    ->where('notification_type', $data['type'])
                    ->orderBy('id', 'DESC')
                    ->first();

                if ($notification) {
                    $this->notificationModel->update($notification['id'], [
                        'sent_via_email' => 'Y',
                        'email_sent_date' => date('Y-m-d H:i:s')
                    ]);
                }

                return true;
            }

            return false;

        } catch (\Exception $e) {
            log_message('error', 'Email notification failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Build email content based on notification type
     */
    protected function buildEmailContent(string $type, array $data): string
    {
        $baseStyle = '
        <html>
        <head><meta charset="UTF-8"></head>
        <body style="font-family: Segoe UI, Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 20px;">
            <h3 style="color: #007bff;">' . esc($data['title']) . '</h3>
            <p>' . esc($data['message']) . '</p>
        ';

        $footer = '
            <hr>
            <small style="color: #666;"><em>Email ini dikirim secara otomatis dari sistem PTMS - XDSI</em></small>
        </body>
        </html>';

        // Template khusus per notification type
        switch ($type) {
            case self::TYPE_MILESTONE_APPROVED:
            case self::TYPE_MILESTONE_REJECTED:
                return $this->buildMilestoneEmailTemplate($data) . $footer;

            case self::TYPE_WO_APPROVED:
            case self::TYPE_WO_REJECTED:
                return $this->buildWorkOrderEmailTemplate($data) . $footer;

            case self::TYPE_PROGRESS_APPROVED:
            case self::TYPE_PROGRESS_REJECTED:
                return $this->buildProgressEmailTemplate($data) . $footer;

            case self::TYPE_USER_CREATED:
                return $this->buildUserCreatedEmailTemplate($data) . $footer;

            case self::TYPE_PASSWORD_RESET:
                return $this->buildPasswordResetEmailTemplate($data) . $footer;

            case self::TYPE_FAILED_LOGIN_ALERT:
                return $this->buildFailedLoginAlertEmailTemplate($data) . $footer;

            case self::TYPE_PROJECT_CREATED:
                return $this->buildProjectCreatedEmailTemplate($data) . $footer;

            case self::TYPE_PROJECT_STATUS_CHANGED:
                return $this->buildProjectStatusChangedEmailTemplate($data) . $footer;

            case self::TYPE_PROJECT_MILESTONE_ADDED:
                return $this->buildProjectMilestoneAddedEmailTemplate($data) . $footer;

            default:
                return $baseStyle . $footer;
        }
    }

    /**
     * Build milestone email template
     */
    protected function buildMilestoneEmailTemplate(array $data): string
    {
        $emailData = $data['email_data'] ?? [];
        
        return '
        <html>
        <head><meta charset="UTF-8"></head>
        <body style="font-family: Segoe UI, Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 20px;">
            <h3 style="color: #007bff;">' . esc($data['title']) . '</h3>
            <p>' . esc($data['message']) . '</p>
            
            <table style="border-collapse: collapse; width: 100%;">
                <tr>
                    <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Milestone:</strong></td>
                    <td style="border: 1px solid #ddd; padding: 6px;">' . esc($emailData['milestone_name'] ?? '-') . '</td>
                </tr>
                <tr>
                    <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Project:</strong></td>
                    <td style="border: 1px solid #ddd; padding: 6px;">' . esc($emailData['project_name'] ?? '-') . '</td>
                </tr>
                <tr>
                    <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Status:</strong></td>
                    <td style="border: 1px solid #ddd; padding: 6px;">' . esc($emailData['status'] ?? '-') . '</td>
                </tr>
                <tr>
                    <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Due Date:</strong></td>
                    <td style="border: 1px solid #ddd; padding: 6px;">' . esc($emailData['due_date'] ?? '-') . '</td>
                </tr>
            </table>
            
            <br><div style="background: #e7f3ff; padding: 10px; border-left: 4px solid #007bff;">
                <strong>📝 Action Required:</strong> Please review the milestone details in the system.
            </div>
        ';
    }

    /**
     * Build work order email template
     */
    protected function buildWorkOrderEmailTemplate(array $data): string
    {
        $emailData = $data['email_data'] ?? [];
        
        return '
        <html>
        <head><meta charset="UTF-8"></head>
        <body style="font-family: Segoe UI, Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 20px;">
            <h3 style="color: #007bff;">' . esc($data['title']) . '</h3>
            <p>' . esc($data['message']) . '</p>
            
            <table style="border-collapse: collapse; width: 100%;">
                <tr>
                    <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>WO Number:</strong></td>
                    <td style="border: 1px solid #ddd; padding: 6px;">' . esc($emailData['wo_number'] ?? '-') . '</td>
                </tr>
                <tr>
                    <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Description:</strong></td>
                    <td style="border: 1px solid #ddd; padding: 6px;">' . esc($emailData['description'] ?? '-') . '</td>
                </tr>
                <tr>
                    <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Status:</strong></td>
                    <td style="border: 1px solid #ddd; padding: 6px;">' . esc($emailData['status'] ?? '-') . '</td>
                </tr>
            </table>
        ';
    }

    /**
     * Build progress email template
     */
    protected function buildProgressEmailTemplate(array $data): string
    {
        $emailData = $data['email_data'] ?? [];
        
        return '
        <html>
        <head><meta charset="UTF-8"></head>
        <body style="font-family: Segoe UI, Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 20px;">
            <h3 style="color: #007bff;">' . esc($data['title']) . '</h3>
            <p>' . esc($data['message']) . '</p>
            
            <table style="border-collapse: collapse; width: 100%;">
                <tr>
                    <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Progress:</strong></td>
                    <td style="border: 1px solid #ddd; padding: 6px;">' . esc($emailData['progress_percentage'] ?? '-') . '%</td>
                </tr>
                <tr>
                    <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Submitted By:</strong></td>
                    <td style="border: 1px solid #ddd; padding: 6px;">' . esc($emailData['submitted_by'] ?? '-') . '</td>
                </tr>
                <tr>
                    <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Status:</strong></td>
                    <td style="border: 1px solid #ddd; padding: 6px;">' . esc($emailData['status'] ?? '-') . '</td>
                </tr>
            </table>
        ';
    }

    /**
     * Build user created email template
     */
    protected function buildUserCreatedEmailTemplate(array $data): string
    {
        $emailData = $data['email_data'] ?? [];
        $emailData['access_url'] = $emailData['access_url'] ?? base_url();
        
        // Render email template
        $template = view('emails/templates/new_user_credentials', $emailData);
        return view('emails/layouts/base_email', [
            'content' => $template,
            'header_title' => 'Welcome to PTMS',
            'subject' => $data['title'] ?? 'Welcome to PTMS',
            'footer_note' => 'Email ini dikirim secara otomatis dari sistem PTMS - XDSI'
        ]);
    }

    /**
     * Build password reset email template
     */
    protected function buildPasswordResetEmailTemplate(array $data): string
    {
        $emailData = $data['email_data'] ?? [];
        $emailData['login_url'] = $emailData['login_url'] ?? base_url();
        
        // Render email template
        $template = view('emails/templates/password_reset', $emailData);
        return view('emails/layouts/base_email', [
            'content' => $template,
            'header_title' => 'Password Reset',
            'subject' => $data['title'] ?? 'Password Reset Notification',
            'footer_note' => 'Email ini dikirim secara otomatis dari sistem PTMS - XDSI'
        ]);
    }

    /**
     * Build failed login alert email template
     */
    protected function buildFailedLoginAlertEmailTemplate(array $data): string
    {
        $emailData = $data['email_data'] ?? [];
        $emailData['login_logs_url'] = $emailData['login_logs_url'] ?? base_url('login-logs');
        
        // Render email template
        $template = view('emails/templates/failed_login_alert', $emailData);
        return view('emails/layouts/base_email', [
            'content' => $template,
            'header_title' => 'Security Alert',
            'subject' => $data['title'] ?? 'Security Alert',
            'footer_note' => 'This is an automated security alert. Do not reply to this email.'
        ]);
    }

    /**
     * Log activity to activity_logs table
     */
    protected function logActivity(array $data): bool
    {
        $request = \Config\Services::request();
        
        $activityData = [
            'user_id' => $data['user_id'] ?? session()->get('user_id'),
            'action' => $data['action'] ?? 'notification',
            'module' => $data['module'] ?? 'notification',
            'record_id' => $data['record_id'] ?? null,
            'description' => $data['description'] ?? '',
            'old_values' => isset($data['old_values']) ? json_encode($data['old_values']) : null,
            'new_values' => isset($data['new_values']) ? json_encode($data['new_values']) : null,
            'ip_address' => $request->getIPAddress(),
            'user_agent' => $request->getUserAgent()->getAgentString(),
            'created_at' => date('Y-m-d H:i:s')
        ];

        return $this->activityLogModel->insert($activityData);
    }

    /**
     * Get unread notifications count for user
     */
    public function getUnreadCount(int $userId): int
    {
        return $this->notificationModel
            ->where('user_id', $userId)
            ->where('is_read', 'N')
            ->countAllResults();
    }

    /**
     * Mark notification as read
     */
    public function markAsRead(int $notificationId): bool
    {
        return $this->notificationModel->update($notificationId, [
            'is_read' => 'Y',
            'read_at' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * Mark all notifications as read for user
     */
    public function markAllAsRead(int $userId): bool
    {
        return $this->notificationModel
            ->where('user_id', $userId)
            ->where('is_read', 'N')
            ->set(['is_read' => 'Y', 'read_at' => date('Y-m-d H:i:s')])
            ->update();
    }

    /**
     * Get user notifications with pagination
     */
    public function getUserNotifications(int $userId, int $limit = 10, int $offset = 0): array
    {
        return $this->notificationModel
            ->where('user_id', $userId)
            ->orderBy('id', 'DESC')
            ->limit($limit, $offset)
            ->findAll();
    }

    /**
     * Send notification to multiple users by role
     */
    public function sendByRole(string $role, array $data): bool
    {
        $users = $this->userModel->where('role', $role)->findAll();
        $userIds = array_column($users, 'id');

        if (empty($userIds)) {
            return false;
        }

        $data['user_id'] = $userIds;
        return $this->send($data);
    }

    /**
     * Send notification to department
     */
    public function sendByDepartment(int $deptId, array $data): bool
    {
        $users = $this->userModel->where('department_id', $deptId)->findAll();
        $userIds = array_column($users, 'id');

        if (empty($userIds)) {
            return false;
        }

        $data['user_id'] = $userIds;
        return $this->send($data);
    }

    /**
     * Build project created email template
     */
    protected function buildProjectCreatedEmailTemplate(array $data): string
    {
        $emailData = $data['email_data'] ?? [];
        
        return '
        <html>
        <head><meta charset="UTF-8"></head>
        <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
            <div style="max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
                <h2 style="color: #206bc4; border-bottom: 2px solid #206bc4; padding-bottom: 10px;">
                    New Project Created
                </h2>
                
                <p>Dear <strong>' . esc($data['user_name'] ?? 'Team') . '</strong>,</p>
                
                <p>A new project has been created in PTMS system and requires your attention:</p>
                
                <table style="width: 100%; border-collapse: collapse; margin: 20px 0;">
                    <tr>
                        <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa; width: 35%;"><strong>Project Number</strong></td>
                        <td style="border: 1px solid #ddd; padding: 6px;"><strong style="color: #206bc4;">' . esc($emailData['project_number'] ?? '-') . '</strong></td>
                    </tr>
                    <tr>
                        <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Project Name</strong></td>
                        <td style="border: 1px solid #ddd; padding: 6px;">' . esc($emailData['project_name'] ?? '-') . '</td>
                    </tr>
                    <tr>
                        <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Customer</strong></td>
                        <td style="border: 1px solid #ddd; padding: 6px;">' . esc($emailData['customer'] ?? '-') . '</td>
                    </tr>
                    <tr>
                        <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Project Type</strong></td>
                        <td style="border: 1px solid #ddd; padding: 6px;">' . esc($emailData['project_type'] ?? '-') . '</td>
                    </tr>
                    <tr>
                        <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Status</strong></td>
                        <td style="border: 1px solid #ddd; padding: 6px;">' . esc($emailData['status'] ?? 'Draft') . '</td>
                    </tr>
                    <tr>
                        <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Start Date</strong></td>
                        <td style="border: 1px solid #ddd; padding: 6px;">' . esc($emailData['start_date'] ?? '-') . '</td>
                    </tr>
                    <tr>
                        <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Due Date</strong></td>
                        <td style="border: 1px solid #ddd; padding: 6px;"><strong style="color: #d63939;">' . esc($emailData['due_date'] ?? '-') . '</strong></td>
                    </tr>
                    <tr>
                        <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Project Manager</strong></td>
                        <td style="border: 1px solid #ddd; padding: 6px;">' . esc($emailData['pm_name'] ?? '-') . '</td>
                    </tr>
                </table>
                
                ' . (!empty($emailData['description']) ? '
                <div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 10px; margin: 15px 0;">
                    <strong>Description:</strong><br>
                    ' . nl2br(esc($emailData['description'])) . '
                </div>
                ' : '') . '
                
                <div style="background: #cfe2ff; border-left: 4px solid #0d6efd; padding: 12px; margin: 20px 0;">
                    <h4 style="margin: 0 0 8px 0; color: #084298;">Next Action Required - PPIC Department</h4>
                    <p style="margin: 0 0 8px 0;"><strong>Please proceed with the following steps:</strong></p>
                    <ol style="margin: 8px 0 0 20px; padding: 0; line-height: 1.8;">
                        <li>Review project details and ensure all information is complete</li>
                        <li>Create milestones for this project based on project type and requirements</li>
                        <li>Set lead time for each milestone according to production capacity</li>
                        <li>Coordinate with Engineering department for technical requirements</li>
                        <li>Update project status to "Active" once milestones are confirmed</li>
                    </ol>
                </div>
                
                <div style="background: #f8f9fa; padding: 12px; border-radius: 5px; margin-top: 15px;">
                    <p style="margin: 0; font-size: 13px; color: #666;">
                        <strong>Important Notes:</strong><br>
                        • This project is currently in <strong>' . esc($emailData['status'] ?? 'Draft') . '</strong> status<br>
                        • Milestone planning should be completed within <strong>2 business days</strong><br>
                        • Contact Project Manager for any clarifications<br>
                        • System will send reminder notifications for pending tasks
                    </p>
                </div>
            </div>
        ';
    }

    /**
     * Build project status changed email template
     */
    protected function buildProjectStatusChangedEmailTemplate(array $data): string
    {
        $emailData = $data['email_data'] ?? [];
        
        return '
        <html>
        <head><meta charset="UTF-8"></head>
        <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
            <div style="max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
                <h2 style="color: #206bc4; border-bottom: 2px solid #206bc4; padding-bottom: 10px;">
                    <span style="font-size: 24px;">🔄</span> Project Status Updated
                </h2>
                
                <p>Dear <strong>' . esc($data['user_name'] ?? 'Team') . '</strong>,</p>
                
                <p>Project status has been changed:</p>
                
                <table style="width: 100%; border-collapse: collapse; margin: 20px 0; background: #f8f9fa;">
                    <tr>
                        <td style="padding: 12px; border-bottom: 1px solid #dee2e6; width: 35%; font-weight: bold; background: #e9ecef;">
                            Project
                        </td>
                        <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">
                            <strong>' . esc($emailData['project_name'] ?? '-') . '</strong>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 12px; border-bottom: 1px solid #dee2e6; font-weight: bold; background: #e9ecef;">
                            Previous Status
                        </td>
                        <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">
                            <span style="background: #e9ecef; padding: 4px 8px; border-radius: 4px;">
                                ' . esc($emailData['old_status'] ?? '-') . '
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 12px; font-weight: bold; background: #e9ecef;">
                            New Status
                        </td>
                        <td style="padding: 12px;">
                            <strong style="color: #2fb344; font-size: 16px;">
                                ' . esc($emailData['new_status'] ?? '-') . '
                            </strong>
                        </td>
                    </tr>
                </table>
                
                <div style="text-align: center; margin: 30px 0;">
                    <a href="' . base_url('projects/detail/' . ($emailData['project_id'] ?? '')) . '" 
                       style="display: inline-block; background: #206bc4; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; font-weight: bold;">
                        View Project
                    </a>
                </div>
            </div>
        ';
    }

    /**
     * Build project milestone added email template
     */
    protected function buildProjectMilestoneAddedEmailTemplate(array $data): string
    {
        $emailData = $data['email_data'] ?? [];
        
        return '
        <html>
        <head><meta charset="UTF-8"></head>
        <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
            <div style="max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
                <h2 style="color: #206bc4; border-bottom: 2px solid #206bc4; padding-bottom: 10px;">
                    <span style="font-size: 24px;">✨</span> New Milestone Added
                </h2>
                
                <p>Dear <strong>' . esc($data['user_name'] ?? 'Team') . '</strong>,</p>
                
                <p>A new milestone has been added to the project:</p>
                
                <table style="width: 100%; border-collapse: collapse; margin: 20px 0; background: #f8f9fa;">
                    <tr>
                        <td style="padding: 12px; border-bottom: 1px solid #dee2e6; width: 35%; font-weight: bold; background: #e9ecef;">
                            Project
                        </td>
                        <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">
                            <strong>' . esc($emailData['project_name'] ?? '-') . '</strong>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 12px; border-bottom: 1px solid #dee2e6; font-weight: bold; background: #e9ecef;">
                            Milestone
                        </td>
                        <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">
                            ' . esc($emailData['milestone_name'] ?? '-') . '
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 12px; font-weight: bold; background: #e9ecef;">
                            Due Date
                        </td>
                        <td style="padding: 12px;">
                            <strong style="color: #d63939;">' . esc($emailData['due_date'] ?? '-') . '</strong>
                        </td>
                    </tr>
                </table>
                
                <div style="text-align: center; margin: 30px 0;">
                    <a href="' . base_url('projects/detail/' . ($emailData['project_id'] ?? '')) . '" 
                       style="display: inline-block; background: #206bc4; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; font-weight: bold;">
                        View Milestone
                    </a>
                </div>
            </div>
        ';
    }

    /**
     * Resolve user IDs from notification settings notify_roles
     * Supports format: ROLE:id, DEPT:id, USER:id
     * 
     * @param array $notifyRoles Array of role specifications
     * @return array User IDs to notify
     */
    public function resolveUsersFromRoles(array $notifyRoles): array
    {
        $userIds = [];
        $db = \Config\Database::connect();

        foreach ($notifyRoles as $roleSpec) {
            if (strpos($roleSpec, 'ROLE:') === 0) {
                // Get all users with this role
                $roleId = str_replace('ROLE:', '', $roleSpec);
                $users = $db->table('user')
                    ->select('id')
                    ->where('role', $roleId)
                    ->where('is_active', 'Y')
                    ->get()
                    ->getResultArray();
                
                foreach ($users as $user) {
                    $userIds[] = $user['id'];
                }
            } 
            elseif (strpos($roleSpec, 'DEPT:') === 0) {
                // Get all users in this department
                $deptId = str_replace('DEPT:', '', $roleSpec);
                $users = $db->table('user')
                    ->select('id')
                    ->where('dept_id', $deptId)
                    ->where('is_active', 'Y')
                    ->get()
                    ->getResultArray();
                
                foreach ($users as $user) {
                    $userIds[] = $user['id'];
                }
            } 
            elseif (strpos($roleSpec, 'USER:') === 0) {
                // Specific user
                $userId = str_replace('USER:', '', $roleSpec);
                $userIds[] = (int) $userId;
            }
        }

        // Return unique user IDs
        return array_unique($userIds);
    }

    /**
     * Send notification by type (auto-resolve users from settings)
     * 
     * @param string $type Notification type
     * @param array $data Additional data (title, message, email_data, etc)
     * @return bool
     */
    public function sendByType(string $type, array $data): bool
    {
        try {
            // Get notification settings
            $settings = $this->settingModel->where('notification_type', $type)->first();
            
            if (!$settings || $settings['is_active'] !== 'Y') {
                log_message('info', "Notification type '{$type}' is not active or not configured");
                return false;
            }

            // Parse notify_roles
            $notifyRoles = json_decode($settings['notify_roles'] ?? '[]', true);
            if (empty($notifyRoles)) {
                log_message('warning', "Notification type '{$type}' has no recipients configured");
                return false;
            }

            // Resolve users
            $userIds = $this->resolveUsersFromRoles($notifyRoles);
            
            if (empty($userIds)) {
                log_message('warning', "No active users found for notification type '{$type}'");
                return false;
            }

            // Send to all resolved users
            $data['type'] = $type;
            $data['user_id'] = $userIds;

            return $this->send($data);

        } catch (\Exception $e) {
            log_message('error', 'sendByType error: ' . $e->getMessage());
            return false;
        }
    }
}
