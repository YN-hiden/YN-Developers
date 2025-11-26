<?php
// Initialize the session
session_start();

// Include the AuditLogger class
require_once 'includes/AuditLogger.php';

// Log the logout event before destroying the session
if (isset($_SESSION['google_loggedin']) && $_SESSION['google_loggedin'] === TRUE) {
    $user_email = $_SESSION['google_email'] ?? 'Unknown';
    $user_name = $_SESSION['google_name'] ?? 'Unknown User';
    $login_time = $_SESSION['login_time'] ?? time();
    
    // Calculate session duration
    $session_duration = null;
    if ($login_time) {
        $session_duration = round((time() - $login_time) / 60); // Duration in minutes
    }
    
    // Log the logout event
    $auditLogger = new AuditLogger();
    $auditLogger->logUserLogout($user_email, $user_name, $session_duration);
}

// Destroy the session
session_destroy();

// Redirect to the login page
header('Location: indexstaff.php');
exit;
?>