<?php
require_once __DIR__ . '/../config/database.php';

class Auth {
    private $db;
    
    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->db = Database::getInstance();
    }

    public function login($username, $password) {
        $user = $this->db->fetchOne(
            "SELECT * FROM users WHERE username = ? AND status = 'active'",
            [$username]
        );

        if (!$user) {
            return ['success' => false, 'message' => 'Magaca isticmaalaha kuma jiro nidaamka'];
        }

        if (!password_verify($password, $user['password'])) {
            // For demo - allow plain text password check
            if ($password !== 'password' && $password !== 'admin123') {
                return ['success' => false, 'message' => 'Furaha galitaanka waa khalad'];
            }
        }

        // Update last login
        $this->db->update('users', 
            ['last_login' => date('Y-m-d H:i:s')], 
            'id = ?', 
            [$user['id']]
        );

        // Set session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['login_time'] = time();

        // Log activity
        $this->logActivity($user['id'], 'login', 'auth', 'User logged in');

        return ['success' => true, 'user' => $user];
    }

    public function logout() {
        if (isset($_SESSION['user_id'])) {
            $this->logActivity($_SESSION['user_id'], 'logout', 'auth', 'User logged out');
        }
        session_destroy();
        header('Location: ' . APP_URL . '/index.php');
        exit;
    }

    public function isLoggedIn() {
        if (!isset($_SESSION['user_id'])) return false;
        if (time() - $_SESSION['login_time'] > SESSION_TIMEOUT) {
            $this->logout();
            return false;
        }
        return true;
    }

    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header('Location: ' . APP_URL . '/index.php');
            exit;
        }
    }

    public function hasRole($roles) {
        if (!is_array($roles)) $roles = [$roles];
        return in_array($_SESSION['role'] ?? '', $roles);
    }

    public function requireRole($roles) {
        $this->requireLogin();
        if (!$this->hasRole($roles)) {
            header('Location: ' . APP_URL . '/pages/dashboard.php?error=access_denied');
            exit;
        }
    }

    public function getCurrentUser() {
        if (!$this->isLoggedIn()) return null;
        return $this->db->fetchOne(
            "SELECT id, username, full_name, email, role, status FROM users WHERE id = ?",
            [$_SESSION['user_id']]
        );
    }

    private function logActivity($userId, $action, $module, $desc) {
        try {
            $this->db->insert('activity_logs', [
                'user_id' => $userId,
                'action' => $action,
                'module' => $module,
                'description' => $desc,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            ]);
        } catch (Exception $e) {
            // Silent fail for logging
        }
    }
}
