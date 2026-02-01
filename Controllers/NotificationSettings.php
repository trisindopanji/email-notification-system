<?php

namespace App\Controllers;

use App\Models\NotificationSettingModel;
use App\Models\DepartmentModel;
use App\Models\UserModel;
use App\Models\RoleModel;

class NotificationSettings extends BaseController
{
    protected $notificationSettingModel;
    protected $departmentModel;
    protected $userModel;
    protected $roleModel;

    public function __construct()
    {
        $this->notificationSettingModel = new NotificationSettingModel();
        $this->departmentModel = new DepartmentModel();
        $this->userModel = new UserModel();
        $this->roleModel = new RoleModel();
    }

    public function index()
    {
        $settings = $this->notificationSettingModel->findAll();
        
        // Group by category
        $grouped = [
            'milestone' => [],
            'wo' => [],
            'progress' => [],
            'material' => [],
            'user' => [],
            'project' => [],
            'security' => []
        ];
        
        foreach ($settings as $setting) {
            if (str_starts_with($setting['notification_type'], 'milestone_')) {
                $grouped['milestone'][] = $setting;
            } elseif (str_starts_with($setting['notification_type'], 'wo_')) {
                $grouped['wo'][] = $setting;
            } elseif (str_starts_with($setting['notification_type'], 'progress_')) {
                $grouped['progress'][] = $setting;
            } elseif (str_starts_with($setting['notification_type'], 'material_')) {
                $grouped['material'][] = $setting;
            } elseif (str_starts_with($setting['notification_type'], 'project_')) {
                $grouped['project'][] = $setting;
            } elseif (str_starts_with($setting['notification_type'], 'failed_login_')) {
                $grouped['security'][] = $setting;
            } else {
                $grouped['user'][] = $setting;
            }
        }
        
        // Load departments (not deleted)
        $departments = $this->departmentModel
            ->where('is_deleted !=', 'Y')
            ->orWhere('is_deleted IS NULL')
            ->findAll();
        
        // Load active roles
        $roles = $this->roleModel
            ->where('is_active', 'Y')
            ->findAll();
        
        // Load active users (not deleted)
        $users = $this->userModel->select('users.*, departments.dept_name, role.role_name')
            ->join('departments', 'departments.id = users.department_id', 'left')
            ->join('role', 'role.id = users.role', 'left')
            ->where('users.is_active', 'Y')
            ->where('users.is_deleted !=', 'Y')
            ->orWhere('users.is_deleted IS NULL')
            ->findAll();
        
        // Prepare data for JavaScript
        $departmentsJson = json_encode(array_map(function($dept) {
            return [
                'id' => $dept['id'],
                'code' => $dept['dept_code'],
                'name' => $dept['dept_name']
            ];
        }, $departments));
        
        $rolesJson = json_encode(array_map(function($role) {
            return [
                'id' => $role['id'],
                'name' => $role['role_name']
            ];
        }, $roles));
        
        $usersJson = json_encode(array_map(function($user) {
            return [
                'id' => $user['id'],
                'username' => $user['username'],
                'name' => $user['full_name'],
                'dept' => $user['dept_name'] ?? 'No Department',
                'role' => $user['role'],
                'role_name' => $user['role_name'] ?? 'No Role'
            ];
        }, $users));
        
        // Email template examples
        $emailTemplates = [
            'milestone_approved' => $this->getMilestoneEmailExample(),
            'wo_approved' => $this->getWorkOrderEmailExample(),
            'user_created' => $this->getUserCreatedEmailExample(),
            'password_reset' => $this->getPasswordResetEmailExample(),
            'project_created' => $this->getProjectCreatedEmailExample(),
            'failed_login_alert' => $this->getFailedLoginEmailExample()
        ];
        
        return view('notification-settings/index', [
            'settings' => $grouped,
            'departments' => $departments,
            'roles' => $roles,
            'users' => $users,
            'departmentsJson' => $departmentsJson,
            'rolesJson' => $rolesJson,
            'usersJson' => $usersJson,
            'emailTemplates' => $emailTemplates
        ]);
    }
    
    private function getMilestoneEmailExample()
    {
        return '
        <table style="border-collapse: collapse; width: 100%;">
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Milestone:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">Foundation Work</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Project:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">Office Building Construction</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Status:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">Approved</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Due Date:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">2026-02-15</td>
            </tr>
        </table>
        ';
    }
    
    private function getWorkOrderEmailExample()
    {
        return '
        <table style="border-collapse: collapse; width: 100%;">
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>WO Number:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">WO-2026-001</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Description:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">Electrical Installation Phase 1</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Status:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">Approved</td>
            </tr>
        </table>
        ';
    }
    
    private function getUserCreatedEmailExample()
    {
        return '
        <table style="border-collapse: collapse; width: 100%;">
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Full Name:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">John Doe</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Username:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">john.doe</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Email:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">john.doe@company.com</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Department:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">Engineering</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Password:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">
                    <div style="background: #2d2d2d; padding: 8px 12px; border: 1px solid #555; border-radius: 3px;">
                        <span style="color: #2d2d2d; font-family: Consolas, monospace; font-size: 14px;">TempPass123</span>
                    </div>
                    <small style="color: #666;"><em>👆 Highlight text to reveal password</em></small>
                </td>
            </tr>
        </table>
        ';
    }
    
    private function getPasswordResetEmailExample()
    {
        return '
        <table style="border-collapse: collapse; width: 100%;">
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>User:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">Jane Smith</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Username:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">jane.smith</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>New Password:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">
                    <div style="background: #2d2d2d; padding: 8px 12px; border: 1px solid #555; border-radius: 3px;">
                        <span style="color: #2d2d2d; font-family: Consolas, monospace; font-size: 14px;">NewPass456</span>
                    </div>
                    <small style="color: #666;"><em>👆 Highlight text to reveal password</em></small>
                </td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Reset By:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">Admin User</td>
            </tr>
        </table>
        ';
    }
    
    private function getProjectCreatedEmailExample()
    {
        return '
        <table style="width: 100%; border-collapse: collapse; margin: 15px 0;">
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa; width: 30%;"><strong>Project Number:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;"><strong style="color: #206bc4;">P2413</strong></td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Project Name:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">GI 70 kV Sumedang</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Customer:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">PT PLN (Persero)</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Type:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">New Installation</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Status:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">Created</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Start Date:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">2026-02-01</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Due Date:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;"><strong style="color: #d63939;">2026-06-30</strong></td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>PM:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">Zainul Hasan</td>
            </tr>
        </table>
        
        <div style="background: #cfe2ff; border-left: 4px solid #0d6efd; padding: 12px; margin: 15px 0;">
            <h4 style="margin: 0 0 8px 0; color: #084298;">Next Action Required - PPIC Department</h4>
            <ol style="margin: 8px 0 0 20px; padding: 0; line-height: 1.8;">
                <li>Review project details and ensure all information is complete</li>
                <li>Create milestones for this project based on project type and requirements</li>
                <li>Set lead time for each milestone according to production capacity</li>
                <li>Coordinate with Engineering department for technical requirements</li>
                <li>Update project status to Active once milestones are confirmed</li>
            </ol>
            <p style="margin: 10px 0 0 0; padding: 8px; background: #e7f3ff; border-radius: 4px; font-size: 13px;">
                <strong>Note:</strong> Milestone planning must be completed within 2 business days
            </p>
        </div>
        ';
    }
    
    private function getFailedLoginEmailExample()
    {
        return '
        <div style="margin-bottom: 15px;">
            <strong style="color: #dc3545;">WARNING:</strong> 
            <strong>3</strong> failed login attempts detected for username: 
            <strong>john.doe</strong>
        </div>
        
        <h4 style="margin: 20px 0 10px 0;">Attack Summary:</h4>
        <table style="border-collapse: collapse; width: 100%; margin-bottom: 15px;">
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa; width: 35%;"><strong>Username:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">john.doe</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>IP Address:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">192.168.1.100</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Computer Name:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">DESKTOP-XYZ123</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Browser:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">Chrome</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 6px; background: #f8f9fa;"><strong>Latest Attempt:</strong></td>
                <td style="border: 1px solid #ddd; padding: 6px;">29 Jan 2026 14:30:45</td>
            </tr>
        </table>
        
        <div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 12px; margin: 15px 0;">
            <strong>⚠️ Recommended Actions:</strong>
            <ul style="margin: 10px 0; padding-left: 20px;">
                <li>Verify if this is a legitimate user attempting to login</li>
                <li>Consider blocking the IP address if suspicious</li>
                <li>Contact the user to verify their account security</li>
            </ul>
        </div>
        ';
    }

    public function save()
    {
        log_message('debug', 'NotificationSettings::save called');
        log_message('debug', 'isAJAX: ' . ($this->request->isAJAX() ? 'yes' : 'no'));
        log_message('debug', 'Request headers: ' . json_encode($this->request->headers()));
        
        if (!$this->request->isAJAX()) {
            log_message('error', 'NotificationSettings::save - Not AJAX request');
            return redirect()->back()->with('error', 'Invalid request');
        }

        try {
            $id = $this->request->getPost('id');
            
            if (!$id) {
                return $this->response->setJSON([
                    'status' => 'error',
                    'message' => 'Setting ID is required'
                ]);
            }
            
            // Build update data from POST
            $updateData = [];
            
            // Check each field
            if ($this->request->getPost('is_email') !== null) {
                $updateData['is_email'] = $this->request->getPost('is_email');
            }
            
            if ($this->request->getPost('is_system') !== null) {
                $updateData['is_system'] = $this->request->getPost('is_system');
            }
            
            if ($this->request->getPost('is_active') !== null) {
                $updateData['is_active'] = $this->request->getPost('is_active');
            }
            
            if ($this->request->getPost('notify_roles') !== null) {
                $updateData['notify_roles'] = $this->request->getPost('notify_roles');
            }
            
            if ($this->request->getPost('days_before_due') !== null) {
                $daysValue = $this->request->getPost('days_before_due');
                $updateData['days_before_due'] = $daysValue === '' ? null : (int)$daysValue;
            }
            
            if (empty($updateData)) {
                return $this->response->setJSON([
                    'status' => 'error',
                    'message' => 'No data to update'
                ]);
            }
            
            // Update the setting
            $result = $this->notificationSettingModel->update($id, $updateData);
            
            if ($result) {
                return $this->response->setJSON([
                    'status' => 'success',
                    'message' => 'Notification setting updated successfully'
                ]);
            } else {
                return $this->response->setJSON([
                    'status' => 'error',
                    'message' => 'Failed to update setting'
                ]);
            }
            
        } catch (\Exception $e) {
            log_message('error', 'NotificationSettings save error: ' . $e->getMessage());
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }
}
