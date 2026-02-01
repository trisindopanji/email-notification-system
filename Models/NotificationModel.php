<?php

namespace App\Models;

use CodeIgniter\Model;

class NotificationModel extends Model
{
    protected $table            = 'notifications';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'user_id',
        'notification_type',
        'title',
        'message',
        'reference_type',
        'reference_id',
        'is_read',
        'read_at',
        'sent_via_email',
        'email_sent_date',
        'created_at'
    ];

    // Dates
    protected $useTimestamps = false;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
    protected $deletedField  = '';

    // Validation
    protected $validationRules      = [
        'user_id' => 'required|integer',
        'notification_type' => 'required|in_list[milestone_created,milestone_approved,milestone_rejected,milestone_due_soon,wo_created,wo_approved,wo_rejected,progress_submitted,progress_approved,progress_rejected,material_request,material_approved,user_created,password_reset]',
        'title' => 'required|max_length[255]',
        'message' => 'required',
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
     * Get unread notifications for user
     */
    public function getUnreadForUser(int $userId, int $limit = 10)
    {
        return $this->where('user_id', $userId)
            ->where('is_read', 'N')
            ->orderBy('created_at', 'DESC')
            ->limit($limit)
            ->findAll();
    }

    /**
     * Get all notifications for user with pagination
     */
    public function getForUser(int $userId, int $limit = 20, int $offset = 0)
    {
        return $this->where('user_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->limit($limit, $offset)
            ->findAll();
    }

    /**
     * Count unread notifications
     */
    public function countUnread(int $userId): int
    {
        return $this->where('user_id', $userId)
            ->where('is_read', 'N')
            ->countAllResults();
    }

    /**
     * Mark as read
     */
    public function markAsRead(int $notificationId): bool
    {
        return $this->update($notificationId, [
            'is_read' => 'Y',
            'read_date' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * Mark all as read for user
     */
    public function markAllAsRead(int $userId): bool
    {
        return $this->where('user_id', $userId)
            ->where('is_read', 'N')
            ->set([
                'is_read' => 'Y',
                'read_date' => date('Y-m-d H:i:s')
            ])
            ->update();
    }

    /**
     * Delete old read notifications (cleanup)
     */
    public function deleteOldRead(int $daysOld = 30): int
    {
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$daysOld} days"));
        
        return $this->where('is_read', 'Y')
            ->where('read_date <', $cutoffDate)
            ->delete();
    }
}
