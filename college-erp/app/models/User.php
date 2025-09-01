<?php

namespace App\Models;

use Core\Classes\Model;

class User extends Model
{
    protected $table = 'users';
    
    protected $fillable = [
        'username', 'email', 'password', 'role', 'status',
        'first_name', 'last_name', 'phone', 'avatar'
    ];
    
    protected $hidden = [
        'password', 'remember_token', 'two_factor_code'
    ];
    
    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'password_changed_at' => 'datetime',
        'locked_until' => 'datetime',
        'two_factor_enabled' => 'boolean',
        'two_factor_expires_at' => 'datetime',
        'two_factor_verified_at' => 'datetime',
    ];
    
    protected $rules = [
        'username' => 'required|min:3|max:50|unique:users,username',
        'email' => 'required|email|max:255|unique:users,email',
        'password' => 'required|min:8|password',
        'role' => 'required|in:super_admin,admin,principal,hod,teacher,staff,student,parent,accountant,librarian,hostel_warden,transport_manager',
        'first_name' => 'required|max:100',
        'last_name' => 'required|max:100',
        'phone' => 'phone',
    ];
    
    public function getFullNameAttribute()
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }
    
    public function getAvatarUrlAttribute()
    {
        return $this->avatar ? asset($this->avatar) : asset('images/default-avatar.png');
    }
    
    public function isActive()
    {
        return $this->status === STATUS_ACTIVE;
    }
    
    public function isAdmin()
    {
        return in_array($this->role, [ROLE_SUPER_ADMIN, ROLE_ADMIN]);
    }
    
    public function isSuperAdmin()
    {
        return $this->role === ROLE_SUPER_ADMIN;
    }
    
    public function isStudent()
    {
        return $this->role === ROLE_STUDENT;
    }
    
    public function isFaculty()
    {
        return in_array($this->role, [ROLE_TEACHER, ROLE_STAFF, ROLE_HOD, ROLE_PRINCIPAL]);
    }
    
    public function isParent()
    {
        return $this->role === ROLE_PARENT;
    }
    
    public function hasRole($roles)
    {
        $roles = is_array($roles) ? $roles : [$roles];
        return in_array($this->role, $roles);
    }
    
    public function student()
    {
        if ($this->role === ROLE_STUDENT) {
            return Student::where('user_id', $this->id)->first();
        }
        return null;
    }
    
    public function faculty()
    {
        if ($this->isFaculty()) {
            return Faculty::where('user_id', $this->id)->first();
        }
        return null;
    }
    
    public function permissions()
    {
        $db = $this->db;
        return $db->select("
            SELECT p.name, p.resource 
            FROM permissions p
            INNER JOIN role_permissions rp ON p.id = rp.permission_id
            INNER JOIN roles r ON rp.role_id = r.id
            WHERE r.name = :role
        ", [':role' => $this->role]);
    }
    
    public function can($permission, $resource = null)
    {
        if ($this->role === ROLE_SUPER_ADMIN) {
            return true;
        }
        
        $permissions = $this->permissions();
        
        foreach ($permissions as $perm) {
            if ($perm['name'] === $permission) {
                if ($resource === null || $perm['resource'] === $resource) {
                    return true;
                }
            }
        }
        
        return false;
    }
    
    public function loginAttempts()
    {
        return $this->db->select(
            "SELECT * FROM login_attempts WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 10",
            [':user_id' => $this->id]
        );
    }
    
    public function sessions()
    {
        return $this->db->select(
            "SELECT * FROM user_sessions WHERE user_id = :user_id AND is_active = 1 ORDER BY last_activity DESC",
            [':user_id' => $this->id]
        );
    }
    
    public function activities()
    {
        return $this->db->select(
            "SELECT * FROM user_activities WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 50",
            [':user_id' => $this->id]
        );
    }
    
    public function notifications()
    {
        return $this->db->select(
            "SELECT * FROM notifications WHERE user_id = :user_id ORDER BY created_at DESC",
            [':user_id' => $this->id]
        );
    }
    
    public function unreadNotifications()
    {
        return $this->db->select(
            "SELECT * FROM notifications WHERE user_id = :user_id AND read_at IS NULL ORDER BY created_at DESC",
            [':user_id' => $this->id]
        );
    }
    
    public function markNotificationAsRead($notificationId)
    {
        return $this->db->update(
            'notifications',
            ['read_at' => date('Y-m-d H:i:s')],
            'id = :id AND user_id = :user_id',
            [':id' => $notificationId, ':user_id' => $this->id]
        );
    }
    
    public function markAllNotificationsAsRead()
    {
        return $this->db->update(
            'notifications',
            ['read_at' => date('Y-m-d H:i:s')],
            'user_id = :user_id AND read_at IS NULL',
            [':user_id' => $this->id]
        );
    }
    
    public static function findByEmail($email)
    {
        return static::where('email', $email)->first();
    }
    
    public static function findByUsername($username)
    {
        return static::where('username', $username)->first();
    }
    
    public static function findByEmailOrUsername($identifier)
    {
        $instance = new static();
        $result = $instance->db->selectOne(
            "SELECT * FROM users WHERE email = :identifier OR username = :identifier LIMIT 1",
            [':identifier' => $identifier]
        );
        
        return $result ? $instance->newFromBuilder($result) : null;
    }
    
    public function updatePassword($password)
    {
        return $this->update([
            'password' => password_hash($password, PASSWORD_ARGON2ID),
            'password_changed_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    public function updateLastLogin($ip = null)
    {
        return $this->update([
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => $ip ?: ($_SERVER['REMOTE_ADDR'] ?? null)
        ]);
    }
    
    public function lock($duration = 1800)
    {
        return $this->update([
            'locked_until' => date('Y-m-d H:i:s', time() + $duration)
        ]);
    }
    
    public function unlock()
    {
        return $this->update(['locked_until' => null]);
    }
    
    public function isLocked()
    {
        return $this->locked_until && strtotime($this->locked_until) > time();
    }
    
    public function suspend($reason = null)
    {
        $this->update(['status' => STATUS_SUSPENDED]);
        
        // Log suspension
        $this->db->insert('user_suspensions', [
            'user_id' => $this->id,
            'reason' => $reason,
            'suspended_at' => date('Y-m-d H:i:s'),
            'suspended_by' => auth()->id()
        ]);
        
        return true;
    }
    
    public function activate()
    {
        return $this->update(['status' => STATUS_ACTIVE]);
    }
    
    public function deactivate()
    {
        return $this->update(['status' => STATUS_INACTIVE]);
    }
    
    public function verifyEmail()
    {
        return $this->update(['email_verified_at' => date('Y-m-d H:i:s')]);
    }
    
    public function isEmailVerified()
    {
        return !is_null($this->email_verified_at);
    }
    
    public function enableTwoFactor()
    {
        return $this->update(['two_factor_enabled' => true]);
    }
    
    public function disableTwoFactor()
    {
        return $this->update([
            'two_factor_enabled' => false,
            'two_factor_code' => null,
            'two_factor_expires_at' => null
        ]);
    }
    
    public function generateTwoFactorCode()
    {
        $code = sprintf('%06d', mt_rand(0, 999999));
        $hashedCode = hash('sha256', $code);
        
        $this->update([
            'two_factor_code' => $hashedCode,
            'two_factor_expires_at' => date('Y-m-d H:i:s', time() + 300) // 5 minutes
        ]);
        
        return $code;
    }
    
    public function verifyTwoFactorCode($code)
    {
        $hashedCode = hash('sha256', $code);
        
        if ($this->two_factor_code === $hashedCode && 
            strtotime($this->two_factor_expires_at) > time()) {
            
            $this->update([
                'two_factor_code' => null,
                'two_factor_expires_at' => null,
                'two_factor_verified_at' => date('Y-m-d H:i:s')
            ]);
            
            return true;
        }
        
        return false;
    }
}