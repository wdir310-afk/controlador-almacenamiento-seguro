<?php
namespace App\Utils;

use PDO;

class QuotaManager {
    private $db;
    private $user_id;

    public function __construct(PDO $db, int $user_id) {
        $this->db = $db;
        $this->user_id = $user_id;
    }

    public function getAssignedQuotaInBytes(): int {
        $stmt = $this->db->prepare("
            SELECT 
                u.quota_mb AS user_quota,
                g.quota_mb AS group_quota,
                (SELECT c.global_quota_mb FROM configuraciones c WHERE c.id = 1) AS global_quota
            FROM usuarios u
            LEFT JOIN grupos g ON u.group_id = g.id
            WHERE u.id = :user_id
        ");
        $stmt->bindParam(':user_id', $this->user_id);
        $stmt->execute();
        $quotas = $stmt->fetch(PDO::FETCH_ASSOC);

        $quota_mb = 10;

        if (isset($quotas['user_quota'])) {
            $quota_mb = (int) $quotas['user_quota'];
        } elseif (isset($quotas['group_quota'])) {
            $quota_mb = (int) $quotas['group_quota'];
        } elseif (isset($quotas['global_quota'])) {
            $quota_mb = (int) $quotas['global_quota'];
        }

        return $quota_mb * 1024 * 1024;
    }

    public function getCurrentUsageInBytes(): int {
        $stmt = $this->db->prepare("SELECT SUM(file_size) AS total_usage FROM archivos WHERE user_id = :user_id");
        $stmt->bindParam(':user_id', $this->user_id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return (int) ($result['total_usage'] ?? 0);
    }

    public function canUpload(int $new_file_size): bool {
        $assigned_quota = $this->getAssignedQuotaInBytes();
        $current_usage = $this->getCurrentUsageInBytes();

        return ($current_usage + $new_file_size) <= $assigned_quota;
    }

    public function getFormattedQuota(): string {
        $bytes = $this->getAssignedQuotaInBytes();
        return round($bytes / 1024 / 1024, 2) . " MB";
    }
}