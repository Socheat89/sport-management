<?php
require_once __DIR__ . '/Database.php';

class User {
    private $db;
    private $lastError = '';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    private function ensureTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `users` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `username` VARCHAR(50) NOT NULL UNIQUE,
            `password` VARCHAR(255) NOT NULL,
            `role` ENUM('super_admin', 'admin', 'pos') NOT NULL DEFAULT 'pos',
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `sidebar_permissions` TEXT DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $this->db->query($sql);

        // Add column if not exists
        $alterSql = "ALTER TABLE users ADD COLUMN IF NOT EXISTS sidebar_permissions TEXT DEFAULT NULL";
        $this->db->query($alterSql);
        
        $alterSql2 = "ALTER TABLE users ADD COLUMN IF NOT EXISTS table_list_filter VARCHAR(20) DEFAULT 'all'";
        $this->db->query($alterSql2);
        
        $alterSql3 = "ALTER TABLE users ADD COLUMN IF NOT EXISTS table_list_sort VARCHAR(20) DEFAULT 'month_desc'";
        $this->db->query($alterSql3);
    }

    /**
     * Return default sidebar permissions for a given role.
     *
     * @param string $role
     * @return array
     */
    private function getDefaultPermissions($role) {
        $defaults = [
            'super_admin' => [
                'dashboard' => true,
                'users' => true,
                'settings' => true,
                'reports' => true,
            ],
            'admin' => [
                'dashboard' => true,
                'users' => true,
                'settings' => false,
                'reports' => true,
            ],
            'pos' => [
                'dashboard' => true,
                'sales' => true,
                'inventory' => true,
                'reports' => false,
            ],
        ];

        return isset($defaults[$role]) ? $defaults[$role] : $defaults['pos'];
    }

    public function create($username, $password, $role = 'pos', $sidebar_permissions = null) {
        $this->ensureTable();
        // Check if username already exists
        $stmt = $this->db->prepare("SELECT id FROM users WHERE username = ?");
        if (!$stmt) return false;
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $stmt->close();
            $this->lastError = 'Username already exists';
            return false;
        }
        $stmt->close();

        $hashed = password_hash($password, PASSWORD_DEFAULT);
        if ($sidebar_permissions === null) {
            $sidebar_permissions = $this->getDefaultPermissions($role);
        }
        $permsJson = json_encode($sidebar_permissions);
        $stmt = $this->db->prepare("INSERT INTO users (username, password, role, sidebar_permissions) VALUES (?, ?, ?, ?)");
        if (!$stmt) return false;
        $stmt->bind_param('ssss', $username, $hashed, $role, $permsJson);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function authenticate($username, $password) {
        $this->ensureTable();
        $stmt = $this->db->prepare("SELECT id, password, role, is_active, sidebar_permissions FROM users WHERE username = ?");
        if (!$stmt) return null;
        $id = null; $hashed = null; $role = null; $is_active = null; $perms = null;
        $stmt->bind_result($id, $hashed, $role, $is_active, $perms);
        $stmt->bind_param('s', $username);
        $stmt->execute();
        if ($stmt->fetch() && $is_active) {
            // ensure $hashed is a string before passing to password_verify
            if (is_string($hashed) && password_verify($password, $hashed)) {
                $permissions = is_string($perms) ? (json_decode($perms, true) ?? []) : [];
                // Set default permissions if empty for pos role
                if ($role === 'pos' && empty($permissions)) {
                    $permissions = $this->getDefaultPermissions($role);
                    $this->updatePermissions($id, $permissions);
                }
                $stmt->close();
                return ['id' => $id, 'username' => $username, 'role' => $role, 'sidebar_permissions' => $permissions];
            }
        }
        $stmt->close();
        return null;
    }

    public function getAll() {
        $this->ensureTable();
        $res = $this->db->query("SELECT id, username, role, is_active, created_at FROM users ORDER BY created_at DESC");
        if (!$res) return [];
        $users = [];
        while ($row = $res->fetch_assoc()) {
            $users[] = $row;
        }
        return $users;
    }

    public function getByRole($role) {
        $this->ensureTable();
        $stmt = $this->db->prepare("SELECT id, username, role, is_active, created_at FROM users WHERE role = ? AND is_active = 1 ORDER BY username ASC");
        if (!$stmt) return [];
        $stmt->bind_param('s', $role);
        $stmt->execute();
        $res = $stmt->get_result();
        $users = [];
        while ($row = $res->fetch_assoc()) {
            $users[] = $row;
        }
        $stmt->close();
        return $users;
    }

    public function updatePermissions($id, $permissions) {
        $this->ensureTable();
        $permsJson = json_encode($permissions);
        $stmt = $this->db->prepare("UPDATE users SET sidebar_permissions = ? WHERE id = ?");
        if (!$stmt) return false;
        $stmt->bind_param('si', $permsJson, $id);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function updateRole($id, $role) {
        $this->ensureTable();
        $stmt = $this->db->prepare("UPDATE users SET role = ? WHERE id = ?");
        if (!$stmt) return false;
        $stmt->bind_param('si', $role, $id);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function toggleActive($id) {
        $this->ensureTable();
        $stmt = $this->db->prepare("UPDATE users SET is_active = 1 - is_active WHERE id = ?");
        if (!$stmt) return false;
        $stmt->bind_param('i', $id);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function delete($id) {
        $this->ensureTable();
        $stmt = $this->db->prepare("DELETE FROM users WHERE id = ?");
        if (!$stmt) return false;
        $stmt->bind_param('i', $id);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function getById($id) {
        $this->ensureTable();
        $stmt = $this->db->prepare("SELECT id, username, role, is_active, sidebar_permissions FROM users WHERE id = ?");
        if (!$stmt) return null;
        $stmt->bind_param('i', $id);
        $user_id = null; $username = null; $role = null; $is_active = null; $perms = null;
        $stmt->bind_result($user_id, $username, $role, $is_active, $perms);
        $stmt->execute();
        if ($stmt->fetch()) {
            $permissions = is_string($perms) ? (json_decode($perms, true) ?? []) : [];
            $stmt->close();
            return ['id' => $user_id, 'username' => $username, 'role' => $role, 'is_active' => $is_active, 'sidebar_permissions' => $permissions];
        }
        $stmt->close();
        return null;
    }

    public function getTableListPreferences($userId) {
        $this->ensureTable();
        $stmt = $this->db->prepare("SELECT table_list_filter, table_list_sort FROM users WHERE id = ?");
        if (!$stmt) return ['filter' => 'all', 'sort' => 'month_desc'];
        $filter = null; $sort = null;
        $stmt->bind_result($filter, $sort);
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        if ($stmt->fetch()) {
            $stmt->close();
            return [
                'filter' => $filter ?: 'all',
                'sort' => $sort ?: 'month_desc'
            ];
        }
        $stmt->close();
        return ['filter' => 'all', 'sort' => 'month_desc'];
    }

    public function updateTableListPreferences($userId, $filter, $sort) {
        $this->ensureTable();
        $stmt = $this->db->prepare("UPDATE users SET table_list_filter = ?, table_list_sort = ? WHERE id = ?");
        if (!$stmt) return false;
        $stmt->bind_param('ssi', $filter, $sort, $userId);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }
}
?>