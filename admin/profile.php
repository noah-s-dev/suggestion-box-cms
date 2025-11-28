<?php
/**
 * Admin Profile Page
 * Digital Suggestion Box CMS
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

// Check authentication
$auth = new AdminAuth($pdo);
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$message = '';
$message_type = '';

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid security token. Please try again.';
        $message_type = 'error';
    } else {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $message = 'All password fields are required.';
            $message_type = 'error';
        } elseif ($new_password !== $confirm_password) {
            $message = 'New passwords do not match.';
            $message_type = 'error';
        } elseif (strlen($new_password) < 8) {
            $message = 'New password must be at least 8 characters long.';
            $message_type = 'error';
        } else {
            $result = $auth->changePassword($_SESSION['admin_id'], $current_password, $new_password);
            $message = $result['message'];
            $message_type = $result['success'] ? 'success' : 'error';
        }
    }
}

// Get admin profile
$admin_profile = $auth->getAdminProfile($_SESSION['admin_id']);

// Generate CSRF token
$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile - <?php echo APP_NAME; ?></title>
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="../assets/css/admin.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="admin-body">
    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-cogs"></i> Admin Panel</h2>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li>
                        <a href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li>
                        <a href="suggestions.php">
                            <i class="fas fa-comments"></i> Manage Suggestions
                        </a>
                    </li>
                    <li>
                        <a href="categories.php">
                            <i class="fas fa-tags"></i> Categories
                        </a>
                    </li>
                    <li class="active">
                        <a href="profile.php">
                            <i class="fas fa-user"></i> Profile
                        </a>
                    </li>
                    <li>
                        <a href="../index.php" target="_blank">
                            <i class="fas fa-external-link-alt"></i> View Site
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="sidebar-footer">
                <div class="admin-info">
                    <i class="fas fa-user-circle"></i>
                    <span><?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                </div>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="admin-main">
            <div class="admin-header">
                <h1><i class="fas fa-user"></i> Admin Profile</h1>
            </div>

            <div class="dashboard-content">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="profile-grid">
                    <!-- Profile Information -->
                    <div class="dashboard-section">
                        <h2><i class="fas fa-info-circle"></i> Profile Information</h2>
                        
                        <?php if ($admin_profile): ?>
                            <div class="profile-info">
                                <div class="info-item">
                                    <label>Username:</label>
                                    <span><?php echo htmlspecialchars($admin_profile['username']); ?></span>
                                </div>
                                
                                <div class="info-item">
                                    <label>Email:</label>
                                    <span><?php echo htmlspecialchars($admin_profile['email']); ?></span>
                                </div>
                                
                                <div class="info-item">
                                    <label>Account Created:</label>
                                    <span><?php echo formatDate($admin_profile['created_at'], 'F j, Y g:i A'); ?></span>
                                </div>
                                
                                <div class="info-item">
                                    <label>Last Login:</label>
                                    <span>
                                        <?php if ($admin_profile['last_login']): ?>
                                            <?php echo formatDate($admin_profile['last_login'], 'F j, Y g:i A'); ?>
                                        <?php else: ?>
                                            Never
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Change Password -->
                    <div class="dashboard-section">
                        <h2><i class="fas fa-lock"></i> Change Password</h2>
                        
                        <form method="POST" class="password-form">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            
                            <div class="form-group">
                                <label for="current_password" class="required">
                                    <i class="fas fa-key"></i> Current Password
                                </label>
                                <input 
                                    type="password" 
                                    id="current_password" 
                                    name="current_password" 
                                    required 
                                    autocomplete="current-password"
                                >
                            </div>
                            
                            <div class="form-group">
                                <label for="new_password" class="required">
                                    <i class="fas fa-lock"></i> New Password
                                </label>
                                <input 
                                    type="password" 
                                    id="new_password" 
                                    name="new_password" 
                                    required 
                                    minlength="8"
                                    autocomplete="new-password"
                                >
                                <small class="help-text">Password must be at least 8 characters long</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password" class="required">
                                    <i class="fas fa-lock"></i> Confirm New Password
                                </label>
                                <input 
                                    type="password" 
                                    id="confirm_password" 
                                    name="confirm_password" 
                                    required 
                                    minlength="8"
                                    autocomplete="new-password"
                                >
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Change Password
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Security Information -->
                    <div class="dashboard-section">
                        <h2><i class="fas fa-shield-alt"></i> Security Information</h2>
                        
                        <div class="security-info">
                            <div class="security-item">
                                <div class="security-icon">
                                    <i class="fas fa-check-circle text-success"></i>
                                </div>
                                <div class="security-content">
                                    <h4>Session Security</h4>
                                    <p>Your session is protected with secure tokens and automatic timeout.</p>
                                </div>
                            </div>
                            
                            <div class="security-item">
                                <div class="security-icon">
                                    <i class="fas fa-check-circle text-success"></i>
                                </div>
                                <div class="security-content">
                                    <h4>Password Protection</h4>
                                    <p>Your password is securely hashed and cannot be recovered by administrators.</p>
                                </div>
                            </div>
                            
                            <div class="security-item">
                                <div class="security-icon">
                                    <i class="fas fa-check-circle text-success"></i>
                                </div>
                                <div class="security-content">
                                    <h4>Activity Logging</h4>
                                    <p>All administrative actions are logged for security and audit purposes.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="dashboard-section">
                        <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
                        
                        <div class="quick-actions">
                            <a href="dashboard.php" class="action-card">
                                <i class="fas fa-tachometer-alt"></i>
                                <h3>Dashboard</h3>
                                <p>View system overview</p>
                            </a>
                            
                            <a href="suggestions.php" class="action-card">
                                <i class="fas fa-comments"></i>
                                <h3>Suggestions</h3>
                                <p>Manage submissions</p>
                            </a>
                            
                            <a href="../index.php" target="_blank" class="action-card">
                                <i class="fas fa-external-link-alt"></i>
                                <h3>Public Site</h3>
                                <p>View suggestion form</p>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="../assets/js/admin.js"></script>
    <script>
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (newPassword !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
        
        // Password strength indicator
        document.getElementById('new_password').addEventListener('input', function() {
            const password = this.value;
            const strength = calculatePasswordStrength(password);
            
            // Remove existing strength indicator
            const existingIndicator = this.parentNode.querySelector('.password-strength');
            if (existingIndicator) {
                existingIndicator.remove();
            }
            
            // Add new strength indicator
            if (password.length > 0) {
                const indicator = document.createElement('div');
                indicator.className = `password-strength strength-${strength.level}`;
                indicator.innerHTML = `
                    <div class="strength-bar">
                        <div class="strength-fill" style="width: ${strength.percentage}%"></div>
                    </div>
                    <span class="strength-text">${strength.text}</span>
                `;
                this.parentNode.appendChild(indicator);
            }
        });
        
        function calculatePasswordStrength(password) {
            let score = 0;
            
            if (password.length >= 8) score += 25;
            if (password.length >= 12) score += 25;
            if (/[a-z]/.test(password)) score += 10;
            if (/[A-Z]/.test(password)) score += 10;
            if (/[0-9]/.test(password)) score += 10;
            if (/[^A-Za-z0-9]/.test(password)) score += 20;
            
            let level, text;
            if (score < 30) {
                level = 'weak';
                text = 'Weak';
            } else if (score < 60) {
                level = 'fair';
                text = 'Fair';
            } else if (score < 90) {
                level = 'good';
                text = 'Good';
            } else {
                level = 'strong';
                text = 'Strong';
            }
            
            return { level, text, percentage: Math.min(score, 100) };
        }
    </script>
</body>
</html>

