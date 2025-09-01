<?php
namespace App\Models;

use Core\Classes\Model;
use Core\Classes\Database;

/**
 * User Model
 */
class User extends Model
{
    protected string $table = 'users';
    protected array $fillable = [
        'name', 'email', 'password', 'user_type', 'status', 
        'phone', 'avatar', 'last_login_at', 'last_login_ip'
    ];
    protected array $hidden = ['password'];
    protected array $casts = [
        'id' => 'integer',
        'user_type' => 'integer',
        'status' => 'integer',
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    public function getByEmail(string $email): ?array
    {
        return $this->where('email', $email)->first();
    }

    public function getActiveUsers(): array
    {
        return $this->where('status', USER_STATUS_ACTIVE)->get();
    }

    public function getUsersByType(int $userType): array
    {
        return $this->where('user_type', $userType)
                   ->where('status', USER_STATUS_ACTIVE)
                   ->get();
    }

    public function hasPermission(int $userId, string $permission): bool
    {
        $sql = "
            SELECT COUNT(*) as count
            FROM user_permissions up
            JOIN permissions p ON up.permission_id = p.id
            WHERE up.user_id = :user_id AND p.name = :permission
            UNION
            SELECT COUNT(*) as count
            FROM user_roles ur
            JOIN role_permissions rp ON ur.role_id = rp.role_id
            JOIN permissions p ON rp.permission_id = p.id
            WHERE ur.user_id = :user_id AND p.name = :permission
        ";
        
        $result = $this->db->raw($sql, [
            'user_id' => $userId,
            'permission' => $permission
        ]);
        
        return array_sum(array_column($result, 'count')) > 0;
    }

    public function assignRole(int $userId, int $roleId): bool
    {
        try {
            $this->db->table('user_roles')->insert([
                'user_id' => $userId,
                'role_id' => $roleId,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function removeRole(int $userId, int $roleId): bool
    {
        $affected = $this->db->table('user_roles')
                            ->where('user_id', $userId)
                            ->where('role_id', $roleId)
                            ->delete();
        
        return $affected > 0;
    }

    public function getRoles(int $userId): array
    {
        $sql = "
            SELECT r.* 
            FROM roles r
            JOIN user_roles ur ON r.id = ur.role_id
            WHERE ur.user_id = :user_id
        ";
        
        return $this->db->raw($sql, ['user_id' => $userId]);
    }

    public function getPermissions(int $userId): array
    {
        $sql = "
            SELECT DISTINCT p.*
            FROM permissions p
            LEFT JOIN user_permissions up ON p.id = up.permission_id AND up.user_id = :user_id
            LEFT JOIN role_permissions rp ON p.id = rp.permission_id
            LEFT JOIN user_roles ur ON rp.role_id = ur.role_id AND ur.user_id = :user_id
            WHERE up.user_id IS NOT NULL OR ur.user_id IS NOT NULL
        ";
        
        return $this->db->raw($sql, ['user_id' => $userId]);
    }

    public function updateProfile(int $userId, array $data): bool
    {
        $allowedFields = ['name', 'phone', 'avatar'];
        $updateData = array_intersect_key($data, array_flip($allowedFields));
        
        if (empty($updateData)) {
            return false;
        }
        
        return $this->update($userId, $updateData);
    }

    public function changePassword(int $userId, string $newPassword): bool
    {
        return $this->update($userId, [
            'password' => password_hash($newPassword, PASSWORD_DEFAULT)
        ]);
    }

    public function markEmailAsVerified(int $userId): bool
    {
        return $this->update($userId, [
            'email_verified_at' => date('Y-m-d H:i:s')
        ]);
    }

    public function isEmailVerified(int $userId): bool
    {
        $user = $this->find($userId);
        return $user && $user['email_verified_at'] !== null;
    }

    public function updateLastLogin(int $userId): bool
    {
        return $this->update($userId, [
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => $_SERVER['REMOTE_ADDR'] ?? ''
        ]);
    }

    public function search(string $query): array
    {
        return parent::search($query, ['name', 'email']);
    }
}
?>