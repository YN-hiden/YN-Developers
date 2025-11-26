<?php
// Comprehensive fix for gender column data truncation issue
// This script will fix the database schema and add proper validation

// Database connection settings
$servername = "localhost";
$username = "root";
$password = ""; // Default XAMPP password
$dbname = "p2";

echo "<h2>Gender Column Data Truncation Fix</h2>";
echo "<p>This script will fix the gender column issue that's causing data truncation errors.</p>";

try {
    // Try different connection methods
    $conn = null;
    
    // Method 1: PDO
    try {
        $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        echo "<p style='color: green;'>✅ Connected to database using PDO</p>";
    } catch (PDOException $e) {
        echo "<p style='color: orange;'>⚠️ PDO connection failed: " . $e->getMessage() . "</p>";
    }
    
    // Method 2: MySQLi
    if (!$conn) {
        try {
            $conn = new mysqli($servername, $username, $password, $dbname);
            if ($conn->connect_error) {
                throw new Exception("Connection failed: " . $conn->connect_error);
            }
            echo "<p style='color: green;'>✅ Connected to database using MySQLi</p>";
        } catch (Exception $e) {
            echo "<p style='color: orange;'>⚠️ MySQLi connection failed: " . $e->getMessage() . "</p>";
        }
    }
    
    if (!$conn) {
        echo "<p style='color: red;'>❌ Could not connect to database. Please ensure:</p>";
        echo "<ul>";
        echo "<li>XAMPP is running</li>";
        echo "<li>MySQL service is started</li>";
        echo "<li>Database 'p2' exists</li>";
        echo "<li>Username 'root' has access</li>";
        echo "</ul>";
        echo "<p><strong>Manual Fix Instructions:</strong></p>";
        echo "<ol>";
        echo "<li>Open phpMyAdmin (http://localhost/phpmyadmin)</li>";
        echo "<li>Select database 'p2'</li>";
        echo "<li>Go to SQL tab</li>";
        echo "<li>Run this SQL command:</li>";
        echo "</ol>";
        echo "<pre style='background: #f5f5f5; padding: 10px; border: 1px solid #ddd;'>";
        echo "ALTER TABLE complaints MODIFY COLUMN complainant_gender ENUM('Male','Female') DEFAULT NULL;\n";
        echo "ALTER TABLE complaints MODIFY COLUMN victim_gender ENUM('Male','Female') DEFAULT NULL;\n";
        echo "ALTER TABLE complaints MODIFY COLUMN witness_gender ENUM('Male','Female') DEFAULT NULL;\n";
        echo "ALTER TABLE complaints MODIFY COLUMN respondent_gender ENUM('Male','Female') DEFAULT NULL;";
        echo "</pre>";
        exit;
    }
    
    // Check current column definitions
    echo "<h3>Current Gender Column Definitions:</h3>";
    
    if ($conn instanceof PDO) {
        $result = $conn->query("DESCRIBE complaints");
        $columns = $result->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $result = $conn->query("DESCRIBE complaints");
        $columns = [];
        while ($row = $result->fetch_assoc()) {
            $columns[] = $row;
        }
    }
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0; width: 100%;'>";
    echo "<tr style='background-color: #f0f0f0;'><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    $genderColumns = [];
    foreach ($columns as $row) {
        if (strpos($row['Field'], 'gender') !== false) {
            $genderColumns[] = $row;
            echo "<tr style='background-color: #fff3cd;'>";
        } else {
            echo "<tr>";
        }
        
        foreach ($row as $value) {
            echo "<td>" . htmlspecialchars($value) . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
    
    // Analyze gender columns
    echo "<h3>Gender Columns Analysis:</h3>";
    $needsFix = false;
    
    foreach ($genderColumns as $col) {
        echo "<p><strong>" . $col['Field'] . ":</strong> " . $col['Type'] . "</p>";
        
        // Check if column needs fixing
        if (strpos($col['Type'], 'varchar(1)') !== false || 
            strpos($col['Type'], 'char(1)') !== false ||
            strpos($col['Type'], 'varchar(2)') !== false ||
            strpos($col['Type'], 'char(2)') !== false ||
            strpos($col['Type'], 'varchar(3)') !== false ||
            strpos($col['Type'], 'char(3)') !== false) {
            echo "<p style='color: red;'>❌ Column is too small! Need to expand to ENUM('Male','Female')</p>";
            $needsFix = true;
        } elseif (strpos($col['Type'], "enum('Male','Female')") !== false) {
            echo "<p style='color: green;'>✅ Column is properly configured</p>";
        } else {
            echo "<p style='color: orange;'>⚠️ Column type is: " . $col['Type'] . " - may need adjustment</p>";
            $needsFix = true;
        }
    }
    
    // Fix gender columns if needed
    if ($needsFix) {
        echo "<h3>Fixing Gender Columns...</h3>";
        
        $fixQueries = [
            "ALTER TABLE complaints MODIFY COLUMN complainant_gender ENUM('Male','Female') DEFAULT NULL",
            "ALTER TABLE complaints MODIFY COLUMN victim_gender ENUM('Male','Female') DEFAULT NULL",
            "ALTER TABLE complaints MODIFY COLUMN witness_gender ENUM('Male','Female') DEFAULT NULL",
            "ALTER TABLE complaints MODIFY COLUMN respondent_gender ENUM('Male','Female') DEFAULT NULL"
        ];
        
        foreach ($fixQueries as $query) {
            $columnName = preg_match('/MODIFY COLUMN (\w+)/', $query, $matches) ? $matches[1] : 'unknown';
            
            try {
                if ($conn instanceof PDO) {
                    $conn->exec($query);
                } else {
                    $conn->query($query);
                }
                echo "<p style='color: green;'>✅ Fixed " . $columnName . "</p>";
            } catch (Exception $e) {
                echo "<p style='color: red;'>❌ Failed to fix " . $columnName . ": " . $e->getMessage() . "</p>";
            }
        }
        
        echo "<p style='color: green; font-weight: bold;'>🎉 Gender columns fix completed!</p>";
    } else {
        echo "<p style='color: green;'>✅ All gender columns are already properly configured</p>";
    }
    
    // Show updated structure
    echo "<h3>Updated Gender Columns:</h3>";
    
    if ($conn instanceof PDO) {
        $result = $conn->query("DESCRIBE complaints");
        $columns = $result->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $result = $conn->query("DESCRIBE complaints");
        $columns = [];
        while ($row = $result->fetch_assoc()) {
            $columns[] = $row;
        }
    }
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0; width: 100%;'>";
    echo "<tr style='background-color: #f0f0f0;'><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    foreach ($columns as $row) {
        if (strpos($row['Field'], 'gender') !== false) {
            echo "<tr style='background-color: #d4edda;'>";
        } else {
            echo "<tr>";
        }
        
        foreach ($row as $value) {
            echo "<td>" . htmlspecialchars($value) . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>Next Steps:</h3>";
    echo "<ol>";
    echo "<li>Test the blotter form submission</li>";
    echo "<li>Verify that gender fields accept 'Male' and 'Female' values</li>";
    echo "<li>Check that no more data truncation errors occur</li>";
    echo "</ol>";
    
} catch(Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='blotteradmin.php'>← Back to Admin Blotter Form</a></p>";
echo "<p><a href='blotter.php'>← Back to Regular Blotter Form</a></p>";
?>
