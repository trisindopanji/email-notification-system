<?php

namespace App\Models;

use CodeIgniter\Model;

class NotificationSettingModel extends Model
{
    protected $table            = 'notification_settings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'notification_type',
        'days_before_due',
        'notify_roles',
        'is_email',
        'is_system',
        'is_active'
    ];

    // Dates
    protected $useTimestamps = false;
    protected $dateFormat    = 'datetime';
    protected $createdField  = '';
    protected $updatedField  = '';
    protected $deletedField  = '';

    // Validation
    protected $validationRules      = [
        'notification_type' => 'required|in_list[milestone_created,milestone_approved,milestone_rejected,milestone_due_soon,wo_created,wo_approved,wo_rejected,progress_submitted,progress_approved,progress_rejected,material_request,material_approved,user_created,password_reset]',
        'is_email' => 'in_list[Y,N]',
        'is_system' => 'in_list[Y,N]',
        'is_active' => 'in_list[Y,N]'
    ];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = [];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];

    /**
     * Get active notification settings
     */
    public function getActiveSettings()
    {
        return $this->where('is_active', 'Y')->findAll();
    }

    /**
     * Get settings by notification type
     */
    public function getByType(string $notificationType)
    {
        return $this->where('notification_type', $notificationType)->first();
    }

    /**
     * Check if email notification is enabled for type
     */
    public function isEmailEnabled(string $notificationType): bool
    {
        $setting = $this->getByType($notificationType);
        return $setting && $setting['is_email'] === 'Y' && $setting['is_active'] === 'Y';
    }

    /**
     * Check if system notification is enabled for type
     */
    public function isSystemEnabled(string $notificationType): bool
    {
        $setting = $this->getByType($notificationType);
        return $setting && $setting['is_system'] === 'Y' && $setting['is_active'] === 'Y';
    }

    /**
     * Get roles to notify for specific type
     */
    public function getRolesToNotify(string $notificationType): array
    {
        $setting = $this->getByType($notificationType);
        
        if (!$setting || empty($setting['notify_roles'])) {
            return [];
        }

        $roles = json_decode($setting['notify_roles'], true);
        return is_array($roles) ? $roles : [];
    }

    /**
     * Update notification setting
     */
    public function updateSetting(string $notificationType, array $data): bool
    {
        $setting = $this->getByType($notificationType);
        
        if ($setting) {
            return $this->update($setting['id'], $data);
        }
        
        $data['notification_type'] = $notificationType;
        return $this->insert($data);
    }

    /**
     * Toggle email notification
     */
    public function toggleEmail(string $notificationType): bool
    {
        $setting = $this->getByType($notificationType);
        
        if (!$setting) {
            return false;
        }

        $newValue = $setting['is_email'] === 'Y' ? 'N' : 'Y';
        return $this->update($setting['id'], ['is_email' => $newValue]);
    }

    /**
     * Toggle system notification
     */
    public function toggleSystem(string $notificationType): bool
    {
        $setting = $this->getByType($notificationType);
        
        if (!$setting) {
            return false;
        }

        $newValue = $setting['is_system'] === 'Y' ? 'N' : 'Y';
        return $this->update($setting['id'], ['is_system' => $newValue]);
    }
}
