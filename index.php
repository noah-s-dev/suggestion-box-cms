<?php
/**
 * Main Index Page - Suggestion Submission Form
 * Digital Suggestion Box CMS
 */

require_once 'config/config.php';
require_once 'includes/suggestions.php';
require_once 'includes/security.php';

$suggestionManager = new SuggestionManager($pdo);
$message = '';
$message_type = '';

// Check if IP is blacklisted
$ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
if (SecurityValidator::isBlacklisted($ip_address)) {
    http_response_code(403);
    die('Access denied.');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check rate limiting
    $rate_limit = SecurityValidator::checkRateLimit($ip_address, 'submission', 3, 3600); // 3 submissions per hour
    
    if (!$rate_limit['allowed']) {
        $message = $rate_limit['message'];
        $message_type = 'error';
        SecurityValidator::logSecurityEvent('rate_limit_exceeded', 'Suggestion submission rate limit exceeded', $ip_address);
    } else {
        // Verify CSRF token
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            $message = 'Invalid security token. Please try again.';
            $message_type = 'error';
            SecurityValidator::logSecurityEvent('csrf_token_invalid', 'Invalid CSRF token on suggestion submission', $ip_address);
        } else {
            // Verify CAPTCHA
            if (!SecurityValidator::verifyCaptcha($_POST['captcha_answer'] ?? '')) {
                $message = 'Incorrect CAPTCHA answer. Please try again.';
                $message_type = 'error';
            } else {
                // Validate input data
                $validation = SecurityValidator::validateSuggestionData($_POST);
                
                if (!$validation['valid']) {
                    $message = 'Please correct the following errors: ' . implode(', ', $validation['errors']);
                    $message_type = 'error';
                } else {
                    // Check for malicious content
                    $content_check = $validation['data']['title'] . ' ' . $validation['data']['content'];
                    
                    if (SecurityValidator::containsSQLInjection($content_check)) {
                        $message = 'Your submission contains invalid content. Please review and try again.';
                        $message_type = 'error';
                        SecurityValidator::logSecurityEvent('sql_injection_attempt', 'SQL injection detected in suggestion', $ip_address);
                    } elseif (SecurityValidator::containsXSS($content_check)) {
                        $message = 'Your submission contains invalid content. Please review and try again.';
                        $message_type = 'error';
                        SecurityValidator::logSecurityEvent('xss_attempt', 'XSS attempt detected in suggestion', $ip_address);
                    } else {
                        // Submit the suggestion
                        $result = $suggestionManager->submitSuggestion($validation['data']);
                        $message = $result['message'];
                        $message_type = $result['success'] ? 'success' : 'error';
                        
                        // Clear form data on success
                        if ($result['success']) {
                            $_POST = [];
                            SecurityValidator::logSecurityEvent('suggestion_submitted', 'Suggestion submitted successfully', $ip_address);
                        }
                    }
                }
            }
        }
    }
}

// Get categories for dropdown
$categories_result = $suggestionManager->getCategories();
$categories = $categories_result['success'] ? $categories_result['categories'] : [];

// Generate CSRF token and CAPTCHA
$csrf_token = generateCSRFToken();
$captcha = SecurityValidator::generateCaptcha();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Submit Your Suggestion</title>
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <header class="header">
            <div class="header-content">
                <h1><i class="fas fa-lightbulb"></i> <?php echo APP_NAME; ?></h1>
                <p class="subtitle">Share your ideas, feedback, and suggestions with us</p>
            </div>
            <nav class="header-nav">
                <a href="admin/login.php" class="admin-link">
                    <i class="fas fa-user-shield"></i> Admin Login
                </a>
            </nav>
        </header>

        <main class="main-content">
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="suggestion-form-container">
                <div class="form-header">
                    <h2><i class="fas fa-comment-dots"></i> Submit a Suggestion</h2>
                    <p>Help us improve by sharing your ideas and feedback. You can submit anonymously or include your contact information.</p>
                </div>

                <form method="POST" class="suggestion-form" id="suggestionForm">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="form-group">
                        <label for="title" class="required">
                            <i class="fas fa-heading"></i> Title
                        </label>
                        <input 
                            type="text" 
                            id="title" 
                            name="title" 
                            required 
                            maxlength="200"
                            placeholder="Brief title for your suggestion"
                            value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>"
                        >
                        <small class="help-text">A clear, concise title that summarizes your suggestion</small>
                    </div>

                    <div class="form-group">
                        <label for="category_id">
                            <i class="fas fa-tags"></i> Category
                        </label>
                        <select id="category_id" name="category_id">
                            <option value="">Select a category (optional)</option>
                            <?php foreach ($categories as $category): ?>
                                <option 
                                    value="<?php echo $category['id']; ?>"
                                    <?php echo (($_POST['category_id'] ?? '') == $category['id']) ? 'selected' : ''; ?>
                                >
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="content" class="required">
                            <i class="fas fa-edit"></i> Your Suggestion
                        </label>
                        <textarea 
                            id="content" 
                            name="content" 
                            required 
                            rows="6"
                            placeholder="Please provide detailed information about your suggestion, idea, or feedback..."
                        ><?php echo htmlspecialchars($_POST['content'] ?? ''); ?></textarea>
                        <small class="help-text">Be as specific as possible to help us understand your suggestion</small>
                    </div>

                    <div class="form-section">
                        <h3><i class="fas fa-shield-alt"></i> Security Verification</h3>
                        <p class="section-description">
                            Please complete this simple math problem to verify you're human.
                        </p>

                        <div class="form-group">
                            <label for="captcha_answer" class="required">
                                <i class="fas fa-calculator"></i> <?php echo $captcha['question']; ?>
                            </label>
                            <input 
                                type="number" 
                                id="captcha_answer" 
                                name="captcha_answer" 
                                required 
                                placeholder="Enter your answer"
                                min="0"
                                max="20"
                            >
                            <small class="help-text">This helps us prevent spam submissions</small>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3><i class="fas fa-user"></i> Contact Information (Optional)</h3>
                        <p class="section-description">
                            Providing your contact information allows us to follow up with you about your suggestion. 
                            You can also choose to submit anonymously.
                        </p>

                        <div class="form-group">
                            <div class="checkbox-group">
                                <input 
                                    type="checkbox" 
                                    id="is_anonymous" 
                                    name="is_anonymous" 
                                    value="1"
                                    <?php echo (isset($_POST['is_anonymous']) && $_POST['is_anonymous']) ? 'checked' : ''; ?>
                                >
                                <label for="is_anonymous">
                                    <i class="fas fa-user-secret"></i> Submit anonymously
                                </label>
                            </div>
                            <small class="help-text">Check this box if you prefer to remain anonymous</small>
                        </div>

                        <div id="contactFields" class="contact-fields">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="submitter_name">
                                        <i class="fas fa-user"></i> Your Name
                                    </label>
                                    <input 
                                        type="text" 
                                        id="submitter_name" 
                                        name="submitter_name"
                                        maxlength="100"
                                        placeholder="Your full name"
                                        value="<?php echo htmlspecialchars($_POST['submitter_name'] ?? ''); ?>"
                                    >
                                </div>

                                <div class="form-group">
                                    <label for="submitter_email">
                                        <i class="fas fa-envelope"></i> Email Address
                                    </label>
                                    <input 
                                        type="email" 
                                        id="submitter_email" 
                                        name="submitter_email"
                                        maxlength="100"
                                        placeholder="your.email@example.com"
                                        value="<?php echo htmlspecialchars($_POST['submitter_email'] ?? ''); ?>"
                                    >
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Submit Suggestion
                        </button>
                        <button type="reset" class="btn btn-secondary">
                            <i class="fas fa-undo"></i> Clear Form
                        </button>
                    </div>
                </form>
            </div>

            <div class="info-section">
                <div class="info-cards">
                    <div class="info-card">
                        <div class="info-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h3>Privacy Protected</h3>
                        <p>Your information is secure and will only be used to follow up on your suggestion if you choose to provide it.</p>
                    </div>

                    <div class="info-card">
                        <div class="info-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <h3>Quick Response</h3>
                        <p>We review all suggestions regularly and aim to respond to actionable feedback within a reasonable timeframe.</p>
                    </div>

                    <div class="info-card">
                        <div class="info-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h3>Community Driven</h3>
                        <p>Your suggestions help us improve and build better solutions for everyone in our community.</p>
                    </div>
                </div>
            </div>
        </main>

        <footer class="footer">
            <div class="text-center my-2" style="margin-top: 40px; padding: 20px; color: #666;">
                <div>
                    <span>© 2025 .  </span>
                    <span class="text- ">Developed by </span>
                    <a href="https://rivertheme.com" class="fw-bold text-decoration-none" target="_blank" rel="noopener" style="color: #667eea; text-decoration: none; font-weight: bold;">RiverTheme</a>
                </div>
            </div>
        </footer>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>

