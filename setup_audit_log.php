<?php


/**
 * Audit Log Setup Script
 * 
 * This script creates the audit_log table in the database.
 * Run this script once to set up the audit logging system.
 */

// Database connection details
$db_server = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "p2";

try {
    $conn = new mysqli($db_server, $db_user, $db_pass, $db_name);
    
    if ($conn->connect_error) {
        die("Database connection failed: " . $conn->connect_error);
    }
    
    // Read the SQL schema file, fallback to inline schema if missing
    $sql_file = 'database/audit_log_schema.sql';
    if (file_exists($sql_file)) {
        $sql = file_get_contents($sql_file);
    } else {
        $sql = <<<SQL
CREATE TABLE IF NOT EXISTS audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    timestamp DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    user_email VARCHAR(255) NOT NULL,
    user_name VARCHAR(255) NOT NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_timestamp (timestamp),
    INDEX idx_user_email (user_email),
    INDEX idx_action (action)
);
SQL;
    }
    
    // Execute the SQL
    if ($conn->multi_query($sql)) {
        echo "<h2>Audit Log Setup Successful!</h2>";
        echo "<p>The audit_log table has been created successfully.</p>";
        echo "<p>You can now use the audit logging system in your application.</p>";
        echo "<p><a href='audit_logs.php'>View Audit Logs</a> (Admin only)</p>";
    } else {
        echo "<h2>Error Setting Up Audit Log</h2>";
        echo "<p>Error: " . $conn->error . "</p>";
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo "<h2>Error Setting Up Audit Log</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
}
?>
