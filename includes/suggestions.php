<?php
/**
 * Suggestion Management Class
 * Digital Suggestion Box CMS
 */

require_once __DIR__ . '/../config/config.php';

class SuggestionManager {
    private $pdo;

    public function __construct($database_connection) {
        $this->pdo = $database_connection;
    }

    /**
     * Submit a new suggestion
     */
    public function submitSuggestion($data) {
        try {
            // Validate required fields
            if (empty($data['title']) || empty($data['content'])) {
                return [
                    'success' => false,
                    'message' => 'Title and content are required'
                ];
            }

            // Sanitize input
            $title = sanitizeInput($data['title']);
            $content = sanitizeInput($data['content']);
            $submitter_name = !empty($data['submitter_name']) ? sanitizeInput($data['submitter_name']) : null;
            $submitter_email = !empty($data['submitter_email']) ? sanitizeInput($data['submitter_email']) : null;
            $is_anonymous = isset($data['is_anonymous']) ? (bool)$data['is_anonymous'] : false;
            $category_id = !empty($data['category_id']) ? (int)$data['category_id'] : null;
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';

            // If anonymous, clear name and email
            if ($is_anonymous) {
                $submitter_name = null;
                $submitter_email = null;
            }

            // Insert suggestion
            $stmt = $this->pdo->prepare("
                INSERT INTO suggestions (title, content, submitter_name, submitter_email, is_anonymous, category_id, ip_address) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $title, 
                $content, 
                $submitter_name, 
                $submitter_email, 
                $is_anonymous, 
                $category_id, 
                $ip_address
            ]);

            $suggestion_id = $this->pdo->lastInsertId();

            return [
                'success' => true,
                'message' => 'Suggestion submitted successfully',
                'suggestion_id' => $suggestion_id
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get suggestions with pagination and filtering
     */
    public function getSuggestions($page = 1, $filters = []) {
        try {
            $limit = SUGGESTIONS_PER_PAGE;
            $offset = ($page - 1) * $limit;

            // Build WHERE clause
            $where_conditions = [];
            $params = [];

            if (!empty($filters['status'])) {
                $where_conditions[] = "s.status = ?";
                $params[] = $filters['status'];
            }

            if (!empty($filters['category_id'])) {
                $where_conditions[] = "s.category_id = ?";
                $params[] = $filters['category_id'];
            }

            if (!empty($filters['priority'])) {
                $where_conditions[] = "s.priority = ?";
                $params[] = $filters['priority'];
            }

            if (!empty($filters['search'])) {
                $where_conditions[] = "(s.title LIKE ? OR s.content LIKE ?)";
                $search_term = '%' . $filters['search'] . '%';
                $params[] = $search_term;
                $params[] = $search_term;
            }

            $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

            // Get total count
            $count_sql = "
                SELECT COUNT(*) as total 
                FROM suggestions s 
                LEFT JOIN categories c ON s.category_id = c.id 
                $where_clause
            ";
            $count_stmt = $this->pdo->prepare($count_sql);
            $count_stmt->execute($params);
            $total_count = $count_stmt->fetch()['total'];

            // Get suggestions
            $sql = "
                SELECT 
                    s.id,
                    s.title,
                    s.content,
                    s.submitter_name,
                    s.submitter_email,
                    s.is_anonymous,
                    s.status,
                    s.priority,
                    s.admin_response,
                    s.created_at,
                    s.updated_at,
                    c.name as category_name,
                    c.color as category_color,
                    a.username as admin_username
                FROM suggestions s
                LEFT JOIN categories c ON s.category_id = c.id
                LEFT JOIN admins a ON s.admin_id = a.id
                $where_clause
                ORDER BY s.created_at DESC
                LIMIT ? OFFSET ?
            ";

            $params[] = $limit;
            $params[] = $offset;

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $suggestions = $stmt->fetchAll();

            return [
                'success' => true,
                'suggestions' => $suggestions,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => ceil($total_count / $limit),
                    'total_count' => $total_count,
                    'per_page' => $limit
                ]
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get single suggestion by ID
     */
    public function getSuggestion($id) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    s.*,
                    c.name as category_name,
                    c.color as category_color,
                    a.username as admin_username
                FROM suggestions s
                LEFT JOIN categories c ON s.category_id = c.id
                LEFT JOIN admins a ON s.admin_id = a.id
                WHERE s.id = ?
            ");
            $stmt->execute([$id]);
            $suggestion = $stmt->fetch();

            if ($suggestion) {
                return [
                    'success' => true,
                    'suggestion' => $suggestion
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Suggestion not found'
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
     * Update suggestion status and admin response
     */
    public function updateSuggestion($id, $data, $admin_id) {
        try {
            $update_fields = [];
            $params = [];

            if (isset($data['status'])) {
                $update_fields[] = "status = ?";
                $params[] = $data['status'];
            }

            if (isset($data['priority'])) {
                $update_fields[] = "priority = ?";
                $params[] = $data['priority'];
            }

            if (isset($data['category_id'])) {
                $update_fields[] = "category_id = ?";
                $params[] = $data['category_id'];
            }

            if (isset($data['admin_response'])) {
                $update_fields[] = "admin_response = ?";
                $params[] = sanitizeInput($data['admin_response']);
            }

            if (!empty($update_fields)) {
                $update_fields[] = "admin_id = ?";
                $update_fields[] = "updated_at = CURRENT_TIMESTAMP";
                $params[] = $admin_id;
                $params[] = $id;

                $sql = "UPDATE suggestions SET " . implode(', ', $update_fields) . " WHERE id = ?";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute($params);

                // Log admin activity
                logAdminActivity($admin_id, 'update_suggestion', "Updated suggestion ID: $id");

                return [
                    'success' => true,
                    'message' => 'Suggestion updated successfully'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'No fields to update'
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
     * Delete suggestion
     */
    public function deleteSuggestion($id, $admin_id) {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM suggestions WHERE id = ?");
            $stmt->execute([$id]);

            if ($stmt->rowCount() > 0) {
                // Log admin activity
                logAdminActivity($admin_id, 'delete_suggestion', "Deleted suggestion ID: $id");

                return [
                    'success' => true,
                    'message' => 'Suggestion deleted successfully'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Suggestion not found'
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
     * Get suggestion statistics
     */
    public function getStatistics() {
        try {
            $stats = [];

            // Total suggestions
            $stmt = $this->pdo->query("SELECT COUNT(*) as total FROM suggestions");
            $stats['total'] = $stmt->fetch()['total'];

            // By status
            $stmt = $this->pdo->query("
                SELECT status, COUNT(*) as count 
                FROM suggestions 
                GROUP BY status
            ");
            $status_counts = $stmt->fetchAll();
            $stats['by_status'] = [];
            foreach ($status_counts as $row) {
                $stats['by_status'][$row['status']] = $row['count'];
            }

            // By priority
            $stmt = $this->pdo->query("
                SELECT priority, COUNT(*) as count 
                FROM suggestions 
                GROUP BY priority
            ");
            $priority_counts = $stmt->fetchAll();
            $stats['by_priority'] = [];
            foreach ($priority_counts as $row) {
                $stats['by_priority'][$row['priority']] = $row['count'];
            }

            // Recent submissions (last 7 days)
            $stmt = $this->pdo->query("
                SELECT COUNT(*) as count 
                FROM suggestions 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            ");
            $stats['recent'] = $stmt->fetch()['count'];

            // Anonymous vs named
            $stmt = $this->pdo->query("
                SELECT is_anonymous, COUNT(*) as count 
                FROM suggestions 
                GROUP BY is_anonymous
            ");
            $anonymous_counts = $stmt->fetchAll();
            $stats['anonymous'] = 0;
            $stats['named'] = 0;
            foreach ($anonymous_counts as $row) {
                if ($row['is_anonymous']) {
                    $stats['anonymous'] = $row['count'];
                } else {
                    $stats['named'] = $row['count'];
                }
            }

            return [
                'success' => true,
                'statistics' => $stats
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get categories
     */
    public function getCategories() {
        try {
            $stmt = $this->pdo->query("
                SELECT c.*, COUNT(s.id) as suggestion_count 
                FROM categories c 
                LEFT JOIN suggestions s ON c.id = s.category_id 
                GROUP BY c.id 
                ORDER BY c.name
            ");
            $categories = $stmt->fetchAll();

            return [
                'success' => true,
                'categories' => $categories
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Add new category
     */
    public function addCategory($name, $description = '', $color = '#007bff') {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO categories (name, description, color) VALUES (?, ?, ?)");
            $stmt->execute([sanitizeInput($name), sanitizeInput($description), $color]);

            return [
                'success' => true,
                'message' => 'Category added successfully',
                'category_id' => $this->pdo->lastInsertId()
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }
}
?>

