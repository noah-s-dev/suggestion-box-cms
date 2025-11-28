<?php
/**
 * Admin Logout
 * Digital Suggestion Box CMS
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$auth = new AdminAuth($pdo);

// Perform logout
$result = $auth->logout();

// Redirect to login page with message
header('Location: login.php?message=' . urlencode($result['message']));
exit();
?>

