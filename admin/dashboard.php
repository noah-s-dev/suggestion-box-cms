<?php
/**
 * Admin Dashboard
 * Digital Suggestion Box CMS
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/suggestions.php';

// Check authentication
$auth = new AdminAuth($pdo);
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$suggestionManager = new SuggestionManager($pdo);

// Get statistics
$stats_result = $suggestionManager->getStatistics();
$stats = $stats_result['success'] ? $stats_result['statistics'] : [];

// Get recent suggestions
$recent_result = $suggestionManager->getSuggestions(1, ['limit' => 5]);
$recent_suggestions = $recent_result['success'] ? $recent_result['suggestions'] : [];

// Get admin profile
$admin_profile = $auth->getAdminProfile($_SESSION['admin_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo APP_NAME; ?></title>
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
                    <li class="active">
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
                    <li>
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
                <h1><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
                <div class="header-actions">
                    <span class="welcome-text">Welcome back, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>!</span>
                </div>
            </div>

            <div class="dashboard-content">
                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-comments"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $stats['total'] ?? 0; ?></h3>
                            <p>Total Suggestions</p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon pending">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $stats['by_status']['pending'] ?? 0; ?></h3>
                            <p>Pending Review</p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon reviewed">
                            <i class="fas fa-eye"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $stats['by_status']['reviewed'] ?? 0; ?></h3>
                            <p>Reviewed</p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon implemented">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $stats['by_status']['implemented'] ?? 0; ?></h3>
                            <p>Implemented</p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon recent">
                            <i class="fas fa-calendar-week"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $stats['recent'] ?? 0; ?></h3>
                            <p>This Week</p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon anonymous">
                            <i class="fas fa-user-secret"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $stats['anonymous'] ?? 0; ?></h3>
                            <p>Anonymous</p>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="dashboard-section">
                    <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
                    <div class="quick-actions">
                        <a href="suggestions.php" class="action-card">
                            <i class="fas fa-list"></i>
                            <h3>View All Suggestions</h3>
                            <p>Manage and respond to suggestions</p>
                        </a>

                        <a href="suggestions.php?status=pending" class="action-card">
                            <i class="fas fa-clock"></i>
                            <h3>Pending Suggestions</h3>
                            <p>Review suggestions awaiting response</p>
                        </a>

                        <a href="categories.php" class="action-card">
                            <i class="fas fa-tags"></i>
                            <h3>Manage Categories</h3>
                            <p>Add or edit suggestion categories</p>
                        </a>

                        <a href="../index.php" target="_blank" class="action-card">
                            <i class="fas fa-external-link-alt"></i>
                            <h3>View Public Site</h3>
                            <p>See the suggestion submission form</p>
                        </a>
                    </div>
                </div>

                <!-- Recent Suggestions -->
                <div class="dashboard-section">
                    <div class="section-header">
                        <h2><i class="fas fa-history"></i> Recent Suggestions</h2>
                        <a href="suggestions.php" class="btn btn-outline">View All</a>
                    </div>

                    <?php if (!empty($recent_suggestions)): ?>
                        <div class="suggestions-table">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Submitter</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_suggestions as $suggestion): ?>
                                        <tr>
                                            <td>
                                                <div class="suggestion-title">
                                                    <?php echo htmlspecialchars($suggestion['title']); ?>
                                                    <?php if ($suggestion['category_name']): ?>
                                                        <span class="category-badge" style="background-color: <?php echo $suggestion['category_color']; ?>">
                                                            <?php echo htmlspecialchars($suggestion['category_name']); ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($suggestion['is_anonymous']): ?>
                                                    <span class="anonymous-badge">
                                                        <i class="fas fa-user-secret"></i> Anonymous
                                                    </span>
                                                <?php else: ?>
                                                    <?php echo htmlspecialchars($suggestion['submitter_name'] ?: 'N/A'); ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="status-badge <?php echo getStatusBadgeClass($suggestion['status']); ?>">
                                                    <?php echo ucfirst($suggestion['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo formatDate($suggestion['created_at'], 'M j, Y'); ?></td>
                                            <td>
                                                <a href="suggestion-detail.php?id=<?php echo $suggestion['id']; ?>" class="btn btn-sm btn-outline">
                                                    <i class="fas fa-eye"></i> View
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <h3>No suggestions yet</h3>
                            <p>Suggestions will appear here once users start submitting them.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Status Distribution Chart -->
                <div class="dashboard-section">
                    <h2><i class="fas fa-chart-pie"></i> Status Distribution</h2>
                    <div class="chart-container">
                        <div class="status-chart">
                            <?php if (!empty($stats['by_status'])): ?>
                                <?php foreach ($stats['by_status'] as $status => $count): ?>
                                    <div class="status-item">
                                        <div class="status-bar">
                                            <div class="status-fill <?php echo getStatusBadgeClass($status); ?>" 
                                                 style="width: <?php echo $stats['total'] > 0 ? ($count / $stats['total'] * 100) : 0; ?>%"></div>
                                        </div>
                                        <div class="status-label">
                                            <span class="status-name"><?php echo ucfirst($status); ?></span>
                                            <span class="status-count"><?php echo $count; ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="no-data">No data available</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="../assets/js/admin.js"></script>
</body>
</html>

