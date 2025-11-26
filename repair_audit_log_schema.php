<?php
// Repairs audit_log table schema issues (e.g., missing AUTO_INCREMENT on id)
// Visit: http://localhost/p2-local/repair_audit_log_schema.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

$db_server = 'localhost';
$db_user   = 'root';
$db_pass   = '';
$db_name   = 'p2';

header('Content-Type: text/plain; charset=utf-8');

try {
    $mysqli = new mysqli($db_server, $db_user, $db_pass, $db_name);
    if ($mysqli->connect_error) {
        exit('Connection failed: ' . $mysqli->connect_error);
    }
    $mysqli->set_charset('utf8mb4');

    echo "Connected to $db_name\n";

    // Ensure table exists
    $res = $mysqli->query("SHOW TABLES LIKE 'audit_log'");
    if (!$res || $res->num_rows === 0) {
        exit("Table 'audit_log' does not exist. Run setup_audit_log.php first.\n");
    }

    // Fetch current column definition for ids
    $sql = "SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_KEY, EXTRA 
            FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'audit_log' AND COLUMN_NAME = 'id'";
    $col = $mysqli->query($sql)->fetch_assoc();
    if (!$col) {
        exit("Column 'id' not found on audit_log.\n");
    }

    $needsAlter = (strpos(strtolower($col['EXTRA']), 'auto_increment') === false) || ($col['COLUMN_KEY'] !== 'PRI');

    if ($needsAlter) {
        echo "Altering audit_log.id to INT AUTO_INCREMENT PRIMARY KEY...\n";
        $alter = "ALTER TABLE audit_log MODIFY id INT NOT NULL AUTO_INCREMENT, ADD PRIMARY KEY (id)";
        if ($mysqli->query($alter) === true) {
            echo "Schema updated successfully.\n";
        } else {
            echo "Failed to alter table: " . $mysqli->error . "\n";
        }
    } else {
        echo "audit_log.id already AUTO_INCREMENT PRIMARY KEY. No changes required.\n";
    }

    $mysqli->close();
} catch (Throwable $e) {
    echo 'Error: ' . $e->getMessage();
}


