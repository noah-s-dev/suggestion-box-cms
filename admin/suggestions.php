<?php
/**
 * Admin Suggestions Management Page
 * Digital Suggestion Box CMS
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Database connection
try {
    $pdo = new PDO('mysql:host=localhost;dbname=suggestion_box_cms;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$message = '';
$message_type = '';

// Handle status updates
if ($_POST && isset($_POST['action']) && isset($_POST['suggestion_id'])) {
    $suggestion_id = (int)$_POST['suggestion_id'];
    $action = $_POST['action'];
    
    try {
        switch ($action) {
            case 'approve':
                $stmt = $pdo->prepare("UPDATE suggestions SET status = 'reviewed' WHERE id = ?");
                $stmt->execute([$suggestion_id]);
                $message = "Suggestion marked as reviewed successfully!";
                $message_type = "success";
                break;
                
            case 'implement':
                $stmt = $pdo->prepare("UPDATE suggestions SET status = 'implemented' WHERE id = ?");
                $stmt->execute([$suggestion_id]);
                $message = "Suggestion marked as implemented successfully!";
                $message_type = "success";
                break;
                
            case 'reject':
                $stmt = $pdo->prepare("UPDATE suggestions SET status = 'rejected' WHERE id = ?");
                $stmt->execute([$suggestion_id]);
                $message = "Suggestion rejected successfully!";
                $message_type = "success";
                break;
                
            case 'delete':
                $stmt = $pdo->prepare("DELETE FROM suggestions WHERE id = ?");
                $stmt->execute([$suggestion_id]);
                $message = "Suggestion deleted successfully!";
                $message_type = "success";
                break;
        }
    } catch (Exception $e) {
        $message = "Error: " . $e->getMessage();
        $message_type = "error";
    }
}

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$category_filter = $_GET['category'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
$where_conditions = [];
$params = [];

if ($status_filter !== 'all') {
    $where_conditions[] = "s.status = ?";
    $params[] = $status_filter;
}

if ($category_filter !== 'all') {
    $where_conditions[] = "s.category_id = ?";
    $params[] = $category_filter;
}

if ($search) {
    $where_conditions[] = "(s.title LIKE ? OR s.content LIKE ? OR s.submitter_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get suggestions
try {
    $query = "SELECT s.*, c.name as category_name, c.color as category_color 
              FROM suggestions s 
              LEFT JOIN categories c ON s.category_id = c.id 
              $where_clause 
              ORDER BY s.created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $suggestions = $stmt->fetchAll();
    
    // Get categories for filter
    $stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
    $categories = $stmt->fetchAll();
    
} catch (Exception $e) {
    $suggestions = [];
    $categories = [];
    $message = "Error loading suggestions: " . $e->getMessage();
    $message_type = "error";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Suggestions - Admin Panel</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f8f9fa; }
        .container { max-width: 1400px; margin: 0 auto; padding: 20px; }
        
        /* Header */
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 25px; border-radius: 15px; margin-bottom: 25px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .header h1 { font-size: 2.2em; margin-bottom: 10px; }
        .back-btn { float: right; margin-top: -35px; }
        .back-btn a { color: white; text-decoration: none; background: rgba(255,255,255,0.2); padding: 10px 20px; border-radius: 25px; transition: all 0.3s; }
        .back-btn a:hover { background: rgba(255,255,255,0.3); transform: translateY(-2px); }
        
        /* Filters */
        .filters { background: white; padding: 20px; border-radius: 15px; margin-bottom: 25px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); }
        .filter-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .filter-group label { display: block; margin-bottom: 8px; font-weight: bold; color: #333; }
        .filter-group select, .filter-group input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px; }
        .filter-actions { text-align: center; }
        .btn { padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; transition: all 0.3s; text-decoration: none; display: inline-block; }
        .btn-primary { background: #667eea; color: white; }
        .btn-primary:hover { background: #5a6fd8; transform: translateY(-2px); }
        .btn-secondary { background: #6c757d; color: white; margin-left: 10px; }
        .btn-secondary:hover { background: #5a6268; transform: translateY(-2px); }
        
        /* Message */
        .message { padding: 15px; margin-bottom: 20px; border-radius: 10px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        
        /* Suggestions List */
        .suggestions { background: white; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); overflow: hidden; }
        .suggestion-item { border-bottom: 1px solid #eee; padding: 20px; transition: all 0.3s; }
        .suggestion-item:hover { background: #f8f9fa; }
        .suggestion-item:last-child { border-bottom: none; }
        .suggestion-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px; }
        .suggestion-title { font-size: 1.3em; font-weight: bold; color: #333; margin-bottom: 10px; }
        .suggestion-content { color: #666; line-height: 1.6; margin-bottom: 15px; }
        .suggestion-meta { display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 15px; }
        .meta-item { display: flex; align-items: center; gap: 5px; color: #666; font-size: 0.9em; }
        .category-badge { padding: 5px 12px; border-radius: 20px; color: white; font-size: 0.8em; font-weight: bold; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.8em; font-weight: bold; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-reviewed { background: #d1ecf1; color: #0c5460; }
        .status-implemented { background: #d4edda; color: #155724; }
        .status-rejected { background: #f8d7da; color: #721c24; }
        .suggestion-actions { display: flex; gap: 10px; flex-wrap: wrap; }
        .btn-sm { padding: 8px 15px; font-size: 12px; }
        .btn-success { background: #28a745; color: white; }
        .btn-info { background: #17a2b8; color: white; }
        .btn-warning { background: #ffc107; color: #212529; }
        .btn-danger { background: #dc3545; color: white; }
        
        /* Empty State */
        .empty-state { text-align: center; padding: 60px 20px; color: #666; }
        .empty-state i { font-size: 4em; color: #ddd; margin-bottom: 20px; }
        
        /* Responsive */
        @media (max-width: 768px) {
            .container { padding: 15px; }
            .filter-row { grid-template-columns: 1fr; }
            .suggestion-header { flex-direction: column; gap: 15px; }
            .suggestion-actions { justify-content: center; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-comments"></i> Manage Suggestions</h1>
            <p>Review, approve, and manage user suggestions</p>
            <div class="back-btn">
                <a href="../dashboard.php"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
            </div>
        </div>
        
        <!-- Message -->
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Filters -->
        <div class="filters">
            <form method="GET" action="">
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="status">Status:</label>
                        <select name="status" id="status">
                            <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Statuses</option>
                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="reviewed" <?php echo $status_filter === 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                            <option value="implemented" <?php echo $status_filter === 'implemented' ? 'selected' : ''; ?>>Implemented</option>
                            <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="category">Category:</label>
                        <select name="category" id="category">
                            <option value="all" <?php echo $category_filter === 'all' ? 'selected' : ''; ?>>All Categories</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>" <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="search">Search:</label>
                        <input type="text" name="search" id="search" placeholder="Search in title, content, or submitter name..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Apply Filters
                    </button>
                    <a href="suggestions.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Clear Filters
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Suggestions List -->
        <div class="suggestions">
            <?php if (empty($suggestions)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>No suggestions found</h3>
                    <p>No suggestions match your current filters. Try adjusting your search criteria or check back later.</p>
                </div>
            <?php else: ?>
                <?php foreach ($suggestions as $suggestion): ?>
                    <div class="suggestion-item">
                        <div class="suggestion-header">
                            <div class="suggestion-title"><?php echo htmlspecialchars($suggestion['title']); ?></div>
                            <div class="suggestion-meta">
                                <?php if ($suggestion['category_name']): ?>
                                    <span class="category-badge" style="background-color: <?php echo $suggestion['category_color'] ?: '#6c757d'; ?>">
                                        <i class="fas fa-tag"></i> <?php echo htmlspecialchars($suggestion['category_name']); ?>
                                    </span>
                                <?php endif; ?>
                                <span class="status-badge status-<?php echo $suggestion['status']; ?>">
                                    <?php echo ucfirst($suggestion['status']); ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="suggestion-content">
                            <?php echo nl2br(htmlspecialchars($suggestion['content'])); ?>
                        </div>
                        
                        <div class="suggestion-meta">
                            <?php if ($suggestion['submitter_name']): ?>
                                <div class="meta-item">
                                    <i class="fas fa-user"></i>
                                    <span>Submitted by: <?php echo htmlspecialchars($suggestion['submitter_name']); ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($suggestion['submitter_email']): ?>
                                <div class="meta-item">
                                    <i class="fas fa-envelope"></i>
                                    <span><?php echo htmlspecialchars($suggestion['submitter_email']); ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <div class="meta-item">
                                <i class="fas fa-calendar"></i>
                                <span>Submitted: <?php echo date('M j, Y \a\t g:i A', strtotime($suggestion['created_at'])); ?></span>
                            </div>
                            
                            <?php if ($suggestion['is_anonymous']): ?>
                                <div class="meta-item">
                                    <i class="fas fa-user-secret"></i>
                                    <span>Anonymous submission</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="suggestion-actions">
                            <?php if ($suggestion['status'] === 'pending'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="suggestion_id" value="<?php echo $suggestion['id']; ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Mark this suggestion as reviewed?')">
                                        <i class="fas fa-check"></i> Mark Reviewed
                                    </button>
                                </form>
                                
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="suggestion_id" value="<?php echo $suggestion['id']; ?>">
                                    <input type="hidden" name="action" value="implement">
                                    <button type="submit" class="btn btn-sm btn-info" onclick="return confirm('Mark this suggestion as implemented?')">
                                        <i class="fas fa-check-double"></i> Mark Implemented
                                    </button>
                                </form>
                                
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="suggestion_id" value="<?php echo $suggestion['id']; ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="btn btn-sm btn-warning" onclick="return confirm('Reject this suggestion?')">
                                        <i class="fas fa-times"></i> Reject
                                    </button>
                                </form>
                            <?php elseif ($suggestion['status'] === 'reviewed'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="suggestion_id" value="<?php echo $suggestion['id']; ?>">
                                    <input type="hidden" name="action" value="implement">
                                    <button type="submit" class="btn btn-sm btn-info" onclick="return confirm('Mark this suggestion as implemented?')">
                                        <i class="fas fa-check-double"></i> Mark Implemented
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this suggestion? This action cannot be undone.')">
                                <input type="hidden" name="suggestion_id" value="<?php echo $suggestion['id']; ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" class="btn btn-sm btn-danger">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

