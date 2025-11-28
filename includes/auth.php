<?php
/**
 * Admin Authentication Class
 * Digital Suggestion Box CMS
 */

require_once __DIR__ . '/../config/config.php';

class AdminAuth {
    private $pdo;

    public function __construct($database_connection) {
        $this->pdo = $database_connection;
    }

    /**
     * Login admin user
     */
    public function login($username, $password) {
        try {
            // Get admin by username
            $stmt = $this->pdo->prepare("SELECT id, username, email, password_hash, is_active FROM admins WHERE username = ? AND is_active = 1");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                // Create session
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['login_time'] = time();

                // Update last login
                $this->updateLastLogin($admin['id']);

                // Create session token for additional security
                $this->createSessionToken($admin['id']);

                // Log login activity
                logAdminActivity($admin['id'], 'login', 'Admin logged in');

                return [
                    'success' => true,
                    'message' => 'Login successful',
                    'admin' => [
                        'id' => $admin['id'],
                        'username' => $admin['username'],
                        'email' => $admin['email']
                    ]
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Invalid username or password'
                ];
            }
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Logout admin user
     */
    public function logout() {
        if (isset($_SESSION['admin_id'])) {
            // Log logout activity
            logAdminActivity($_SESSION['admin_id'], 'logout', 'Admin logged out');

            // Remove session token
            $this->removeSessionToken($_SESSION['admin_id']);
        }

        // Destroy session
        session_unset();
        session_destroy();

        return [
            'success' => true,
            'message' => 'Logged out successfully'
        ];
    }

    /**
     * Check if admin is logged in and session is valid
     */
    public function isLoggedIn() {
        if (!isset($_SESSION['admin_id']) || !isset($_SESSION['login_time'])) {
            return false;
        }

        // Check session timeout
        if (time() - $_SESSION['login_time'] > SESSION_TIMEOUT) {
            $this->logout();
            return false;
        }

        // Verify session token
        return $this->verifySessionToken($_SESSION['admin_id']);
    }

    /**
     * Register new admin (for initial setup)
     */
    public function register($username, $email, $password) {
        try {
            // Check if username or email already exists
            $stmt = $this->pdo->prepare("SELECT id FROM admins WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            
            if ($stmt->fetch()) {
                return [
                    'success' => false,
                    'message' => 'Username or email already exists'
                ];
            }

            // Hash password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Insert new admin
            $stmt = $this->pdo->prepare("INSERT INTO admins (username, email, password_hash) VALUES (?, ?, ?)");
            $stmt->execute([$username, $email, $password_hash]);

            return [
                'success' => true,
                'message' => 'Admin registered successfully',
                'admin_id' => $this->pdo->lastInsertId()
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Change admin password
     */
    public function changePassword($admin_id, $current_password, $new_password) {
        try {
            // Verify current password
            $stmt = $this->pdo->prepare("SELECT password_hash FROM admins WHERE id = ?");
            $stmt->execute([$admin_id]);
            $admin = $stmt->fetch();

            if (!$admin || !password_verify($current_password, $admin['password_hash'])) {
                return [
                    'success' => false,
                    'message' => 'Current password is incorrect'
                ];
            }

            // Update password
            $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $this->pdo->prepare("UPDATE admins SET password_hash = ? WHERE id = ?");
            $stmt->execute([$new_password_hash, $admin_id]);

            // Log password change
            logAdminActivity($admin_id, 'password_change', 'Admin changed password');

            return [
                'success' => true,
                'message' => 'Password changed successfully'
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Update last login timestamp
     */
    private function updateLastLogin($admin_id) {
        try {
            $stmt = $this->pdo->prepare("UPDATE admins SET last_login = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$admin_id]);
        } catch (PDOException $e) {
            // Log error but don't break the login process
            error_log("Failed to update last login: " . $e->getMessage());
        }
    }

    /**
     * Create session token for additional security
     */
    private function createSessionToken($admin_id) {
        try {
            // Remove old tokens
            $stmt = $this->pdo->prepare("DELETE FROM admin_sessions WHERE admin_id = ? OR expires_at < NOW()");
            $stmt->execute([$admin_id]);

            // Create new token
            $token = bin2hex(random_bytes(32));
            $expires_at = date('Y-m-d H:i:s', time() + SESSION_TIMEOUT);

            $stmt = $this->pdo->prepare("INSERT INTO admin_sessions (admin_id, session_token, expires_at) VALUES (?, ?, ?)");
            $stmt->execute([$admin_id, $token, $expires_at]);

            $_SESSION['session_token'] = $token;
        } catch (PDOException $e) {
            error_log("Failed to create session token: " . $e->getMessage());
        }
    }

    /**
     * Verify session token
     */
    private function verifySessionToken($admin_id) {
        if (!isset($_SESSION['session_token'])) {
            return false;
        }

        try {
            $stmt = $this->pdo->prepare("SELECT id FROM admin_sessions WHERE admin_id = ? AND session_token = ? AND expires_at > NOW()");
            $stmt->execute([$admin_id, $_SESSION['session_token']]);
            
            return $stmt->fetch() !== false;
        } catch (PDOException $e) {
            error_log("Failed to verify session token: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Remove session token
     */
    private function removeSessionToken($admin_id) {
        try {
            if (isset($_SESSION['session_token'])) {
                $stmt = $this->pdo->prepare("DELETE FROM admin_sessions WHERE admin_id = ? AND session_token = ?");
                $stmt->execute([$admin_id, $_SESSION['session_token']]);
            }
        } catch (PDOException $e) {
            error_log("Failed to remove session token: " . $e->getMessage());
        }
    }

    /**
     * Get admin profile
     */
    public function getAdminProfile($admin_id) {
        try {
            $stmt = $this->pdo->prepare("SELECT id, username, email, created_at, last_login FROM admins WHERE id = ?");
            $stmt->execute([$admin_id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            return false;
        }
    }
}
?>

