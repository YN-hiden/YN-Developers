<?php
// Fix for gender column size issue
// This script will check and fix the gender column sizes

// Database connection
$servername = "localhost";
$username = "root";
$password = ""; // Default XAMPP password is usually empty
$dbname = "p2";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Gender Column Size Fix</h2>";
    echo "<p>Checking current column sizes...</p>";
    
    // Check current column definitions
    $result = $conn->query("DESCRIBE complaints");
    echo "<h3>Current Column Definitions:</h3>";
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    $genderColumns = [];
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>" . htmlspecialchars($value) . "</td>";
        }
        echo "</tr>";
        
        // Check if this is a gender column
        if (strpos($row['Field'], 'gender') !== false) {
            $genderColumns[] = $row;
        }
    }
    echo "</table>";
    
    // Check gender columns specifically
    echo "<h3>Gender Columns Analysis:</h3>";
    foreach ($genderColumns as $col) {
        echo "<p><strong>" . $col['Field'] . ":</strong> " . $col['Type'] . "</p>";
        
        // Check if column is too small
        if (strpos($col['Type'], 'varchar(1)') !== false || strpos($col['Type'], 'char(1)') !== false) {
            echo "<p style='color: red;'>❌ Column is too small! Need to expand to VARCHAR(10) or ENUM</p>";
        } else {
            echo "<p style='color: green;'>✅ Column size looks good</p>";
        }
    }
    
    // Fix gender columns if needed
    $needsFix = false;
    foreach ($genderColumns as $col) {
        if (strpos($col['Type'], 'varchar(1)') !== false || strpos($col['Type'], 'char(1)') !== false) {
            $needsFix = true;
            break;
        }
    }
    
    if ($needsFix) {
        echo "<h3>Fixing Gender Columns...</h3>";
        
        // Fix complainant_gender
        try {
            $conn->exec("ALTER TABLE complaints MODIFY COLUMN complainant_gender VARCHAR(10)");
            echo "<p style='color: green;'>✅ Fixed complainant_gender</p>";
        } catch (Exception $e) {
            echo "<p style='color: orange;'>⚠️ complainant_gender: " . $e->getMessage() . "</p>";
        }
        
        // Fix victim_gender
        try {
            $conn->exec("ALTER TABLE complaints MODIFY COLUMN victim_gender VARCHAR(10)");
            echo "<p style='color: green;'>✅ Fixed victim_gender</p>";
        } catch (Exception $e) {
            echo "<p style='color: orange;'>⚠️ victim_gender: " . $e->getMessage() . "</p>";
        }
        
        // Fix witness_gender
        try {
            $conn->exec("ALTER TABLE complaints MODIFY COLUMN witness_gender VARCHAR(10)");
            echo "<p style='color: green;'>✅ Fixed witness_gender</p>";
        } catch (Exception $e) {
            echo "<p style='color: orange;'>⚠️ witness_gender: " . $e->getMessage() . "</p>";
        }
        
        // Fix respondent_gender
        try {
            $conn->exec("ALTER TABLE complaints MODIFY COLUMN respondent_gender VARCHAR(10)");
            echo "<p style='color: green;'>✅ Fixed respondent_gender</p>";
        } catch (Exception $e) {
            echo "<p style='color: orange;'>⚠️ respondent_gender: " . $e->getMessage() . "</p>";
        }
        
        echo "<p style='color: green; font-weight: bold;'>🎉 Gender columns fixed!</p>";
    } else {
        echo "<p style='color: green;'>✅ All gender columns are already properly sized</p>";
    }
    
    // Show updated structure
    echo "<h3>Updated Gender Columns:</h3>";
    $result = $conn->query("DESCRIBE complaints");
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        if (strpos($row['Field'], 'gender') !== false) {
            echo "<tr style='background-color: #e8f5e8;'>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars($value) . "</td>";
            }
            echo "</tr>";
        }
    }
    echo "</table>";
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    echo "<p>Please check your database connection settings.</p>";
}

echo "<hr>";
echo "<p><a href='blotter.php'>← Back to Blotter Form</a></p>";
echo "<p><a href='blotteradmin.php'>← Back to Admin Blotter Form</a></p>";
?>
