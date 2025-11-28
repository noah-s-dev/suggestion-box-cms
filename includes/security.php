<?php
/**
 * Security Validation Class
 * Digital Suggestion Box CMS
 */

class SecurityValidator {
    
    /**
     * Validate and sanitize suggestion submission data
     */
    public static function validateSuggestionData($data) {
        $errors = [];
        $sanitized = [];
        
        // Title validation
        if (empty($data['title'])) {
            $errors['title'] = 'Title is required';
        } else {
            $title = self::sanitizeText($data['title']);
            if (strlen($title) < 3) {
                $errors['title'] = 'Title must be at least 3 characters long';
            } elseif (strlen($title) > 200) {
                $errors['title'] = 'Title must not exceed 200 characters';
            } elseif (self::containsProfanity($title)) {
                $errors['title'] = 'Title contains inappropriate content';
            } else {
                $sanitized['title'] = $title;
            }
        }
        
        // Content validation
        if (empty($data['content'])) {
            $errors['content'] = 'Content is required';
        } else {
            $content = self::sanitizeText($data['content']);
            if (strlen($content) < 10) {
                $errors['content'] = 'Content must be at least 10 characters long';
            } elseif (strlen($content) > 5000) {
                $errors['content'] = 'Content must not exceed 5000 characters';
            } elseif (self::containsProfanity($content)) {
                $errors['content'] = 'Content contains inappropriate content';
            } else {
                $sanitized['content'] = $content;
            }
        }
        
        // Name validation (if provided)
        if (!empty($data['submitter_name'])) {
            $name = self::sanitizeText($data['submitter_name']);
            if (strlen($name) > 100) {
                $errors['submitter_name'] = 'Name must not exceed 100 characters';
            } elseif (!self::isValidName($name)) {
                $errors['submitter_name'] = 'Please enter a valid name';
            } else {
                $sanitized['submitter_name'] = $name;
            }
        }
        
        // Email validation (if provided)
        if (!empty($data['submitter_email'])) {
            $email = filter_var($data['submitter_email'], FILTER_SANITIZE_EMAIL);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['submitter_email'] = 'Please enter a valid email address';
            } elseif (strlen($email) > 100) {
                $errors['submitter_email'] = 'Email must not exceed 100 characters';
            } else {
                $sanitized['submitter_email'] = $email;
            }
        }
        
        // Category validation
        if (!empty($data['category_id'])) {
            $category_id = filter_var($data['category_id'], FILTER_VALIDATE_INT);
            if ($category_id === false || $category_id < 1) {
                $errors['category_id'] = 'Invalid category selected';
            } else {
                $sanitized['category_id'] = $category_id;
            }
        }
        
        // Anonymous flag
        $sanitized['is_anonymous'] = !empty($data['is_anonymous']);
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'data' => $sanitized
        ];
    }
    
    /**
     * Validate admin login data
     */
    public static function validateLoginData($data) {
        $errors = [];
        $sanitized = [];
        
        // Username validation
        if (empty($data['username'])) {
            $errors['username'] = 'Username is required';
        } else {
            $username = self::sanitizeText($data['username']);
            if (strlen($username) < 3) {
                $errors['username'] = 'Username must be at least 3 characters long';
            } elseif (strlen($username) > 50) {
                $errors['username'] = 'Username must not exceed 50 characters';
            } elseif (!self::isValidUsername($username)) {
                $errors['username'] = 'Username contains invalid characters';
            } else {
                $sanitized['username'] = $username;
            }
        }
        
        // Password validation
        if (empty($data['password'])) {
            $errors['password'] = 'Password is required';
        } else {
            $password = $data['password']; // Don't sanitize passwords
            if (strlen($password) < 6) {
                $errors['password'] = 'Password must be at least 6 characters long';
            } elseif (strlen($password) > 255) {
                $errors['password'] = 'Password is too long';
            } else {
                $sanitized['password'] = $password;
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'data' => $sanitized
        ];
    }
    
    /**
     * Sanitize text input
     */
    public static function sanitizeText($text) {
        // Remove null bytes
        $text = str_replace("\0", '', $text);
        
        // Trim whitespace
        $text = trim($text);
        
        // Remove excessive whitespace
        $text = preg_replace('/\s+/', ' ', $text);
        
        // HTML encode special characters
        $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        
        return $text;
    }
    
    /**
     * Check if text contains profanity
     */
    public static function containsProfanity($text) {
        // Basic profanity filter - in production, use a more comprehensive solution
        $profanity_words = [
            'spam', 'scam', 'hack', 'exploit', 'malware', 'virus',
            // Add more words as needed
        ];
        
        $text_lower = strtolower($text);
        foreach ($profanity_words as $word) {
            if (strpos($text_lower, $word) !== false) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Validate name format
     */
    public static function isValidName($name) {
        // Allow letters, spaces, hyphens, apostrophes
        return preg_match('/^[a-zA-Z\s\-\'\.]+$/', $name);
    }
    
    /**
     * Validate username format
     */
    public static function isValidUsername($username) {
        // Allow letters, numbers, underscores, hyphens
        return preg_match('/^[a-zA-Z0-9_\-]+$/', $username);
    }
    
    /**
     * Check for SQL injection patterns
     */
    public static function containsSQLInjection($text) {
        $sql_patterns = [
            '/(\bUNION\b|\bSELECT\b|\bINSERT\b|\bUPDATE\b|\bDELETE\b|\bDROP\b)/i',
            '/(\bOR\b|\bAND\b)\s+\d+\s*=\s*\d+/i',
            '/[\'";]/',
            '/--/',
            '/\/\*.*\*\//',
        ];
        
        foreach ($sql_patterns as $pattern) {
            if (preg_match($pattern, $text)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Check for XSS patterns
     */
    public static function containsXSS($text) {
        $xss_patterns = [
            '/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/mi',
            '/javascript:/i',
            '/on\w+\s*=/i',
            '/<iframe\b/i',
            '/<object\b/i',
            '/<embed\b/i',
            '/<form\b/i',
        ];
        
        foreach ($xss_patterns as $pattern) {
            if (preg_match($pattern, $text)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Rate limiting check
     */
    public static function checkRateLimit($ip_address, $action = 'submission', $limit = 5, $window = 3600) {
        global $pdo;
        
        try {
            // Clean old entries
            $stmt = $pdo->prepare("DELETE FROM rate_limits WHERE created_at < DATE_SUB(NOW(), INTERVAL ? SECOND)");
            $stmt->execute([$window]);
            
            // Count recent attempts
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM rate_limits WHERE ip_address = ? AND action = ? AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)");
            $stmt->execute([$ip_address, $action, $window]);
            $result = $stmt->fetch();
            
            $count = $result['count'] ?? 0;
            
            if ($count >= $limit) {
                return [
                    'allowed' => false,
                    'message' => "Rate limit exceeded. Please wait before trying again.",
                    'retry_after' => $window
                ];
            }
            
            // Log this attempt
            $stmt = $pdo->prepare("INSERT INTO rate_limits (ip_address, action) VALUES (?, ?)");
            $stmt->execute([$ip_address, $action]);
            
            return [
                'allowed' => true,
                'remaining' => $limit - $count - 1
            ];
            
        } catch (PDOException $e) {
            // If rate limiting fails, allow the request but log the error
            error_log("Rate limiting error: " . $e->getMessage());
            return ['allowed' => true];
        }
    }
    
    /**
     * Generate simple CAPTCHA
     */
    public static function generateCaptcha() {
        $num1 = rand(1, 10);
        $num2 = rand(1, 10);
        $answer = $num1 + $num2;
        
        $_SESSION['captcha_answer'] = $answer;
        
        return [
            'question' => "What is $num1 + $num2?",
            'answer' => $answer
        ];
    }
    
    /**
     * Verify CAPTCHA answer
     */
    public static function verifyCaptcha($user_answer) {
        if (!isset($_SESSION['captcha_answer'])) {
            return false;
        }
        
        $correct_answer = $_SESSION['captcha_answer'];
        unset($_SESSION['captcha_answer']); // Use once
        
        return (int)$user_answer === $correct_answer;
    }
    
    /**
     * Check if IP is blacklisted
     */
    public static function isBlacklisted($ip_address) {
        global $pdo;
        
        try {
            $stmt = $pdo->prepare("SELECT id FROM ip_blacklist WHERE ip_address = ? AND is_active = 1");
            $stmt->execute([$ip_address]);
            return $stmt->fetch() !== false;
        } catch (PDOException $e) {
            error_log("Blacklist check error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Log security event
     */
    public static function logSecurityEvent($event_type, $details, $ip_address = null) {
        global $pdo;
        
        if ($ip_address === null) {
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
        }
        
        try {
            $stmt = $pdo->prepare("INSERT INTO security_logs (event_type, details, ip_address) VALUES (?, ?, ?)");
            $stmt->execute([$event_type, $details, $ip_address]);
        } catch (PDOException $e) {
            error_log("Security logging error: " . $e->getMessage());
        }
    }
    
    /**
     * Validate file upload
     */
    public static function validateFileUpload($file) {
        $errors = [];
        
        if (!isset($file['error']) || is_array($file['error'])) {
            $errors[] = 'Invalid file upload';
            return ['valid' => false, 'errors' => $errors];
        }
        
        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_NO_FILE:
                $errors[] = 'No file was uploaded';
                break;
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $errors[] = 'File is too large';
                break;
            default:
                $errors[] = 'Unknown upload error';
                break;
        }
        
        if ($file['size'] > MAX_FILE_SIZE) {
            $errors[] = 'File exceeds maximum size limit';
        }
        
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($file_extension, ALLOWED_FILE_TYPES)) {
            $errors[] = 'File type not allowed';
        }
        
        // Check MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        $allowed_mime_types = [
            'image/jpeg', 'image/png', 'image/gif',
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ];
        
        if (!in_array($mime_type, $allowed_mime_types)) {
            $errors[] = 'Invalid file type';
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
}
?>

