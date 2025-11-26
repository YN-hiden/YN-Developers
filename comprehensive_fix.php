<?php
// Comprehensive Database Fix Script
// This will fix all column size issues and ensure the database is ready

// Database connection
$servername = "localhost";
$username = "root";
$password = ""; // Default XAMPP password is usually empty
$dbname = "p2";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Comprehensive Database Fix</h2>";
    echo "<p>Fixing all potential column size issues...</p>";
    
    // First, let's see what we're working with
    echo "<h3>Current Table Structure:</h3>";
    $result = $conn->query("DESCRIBE complaints");
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0; font-size: 12px;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>" . htmlspecialchars($value) . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>Applying Fixes...</h3>";
    
    // Fix all gender columns
    $genderColumns = ['complainant_gender', 'victim_gender', 'witness_gender', 'respondent_gender'];
    foreach ($genderColumns as $column) {
        try {
            $conn->exec("ALTER TABLE complaints MODIFY COLUMN $column VARCHAR(20)");
            echo "<p style='color: green;'>✅ Fixed $column</p>";
        } catch (Exception $e) {
            echo "<p style='color: orange;'>⚠️ $column: " . $e->getMessage() . "</p>";
        }
    }
    
    // Fix phone columns (in case they're too small)
    $phoneColumns = ['complainant_phone', 'victim_phone', 'witness_phone', 'respondent_phone'];
    foreach ($phoneColumns as $column) {
        try {
            $conn->exec("ALTER TABLE complaints MODIFY COLUMN $column VARCHAR(20)");
            echo "<p style='color: green;'>✅ Fixed $column</p>";
        } catch (Exception $e) {
            echo "<p style='color: orange;'>⚠️ $column: " . $e->getMessage() . "</p>";
        }
    }
    
    // Fix name columns (in case they're too small)
    $nameColumns = [
        'complainant_first_name', 'complainant_middle_name', 'complainant_last_name',
        'victim_first_name', 'victim_middle_name', 'victim_last_name',
        'witness_first_name', 'witness_middle_name', 'witness_last_name',
        'respondent_first_name', 'respondent_middle_name', 'respondent_last_name'
    ];
    foreach ($nameColumns as $column) {
        try {
            $conn->exec("ALTER TABLE complaints MODIFY COLUMN $column VARCHAR(100)");
            echo "<p style='color: green;'>✅ Fixed $column</p>";
        } catch (Exception $e) {
            echo "<p style='color: orange;'>⚠️ $column: " . $e->getMessage() . "</p>";
        }
    }
    
    // Fix address columns
    $addressColumns = ['complainant_address', 'victim_address', 'witness_address', 'respondent_address'];
    foreach ($addressColumns as $column) {
        try {
            $conn->exec("ALTER TABLE complaints MODIFY COLUMN $column TEXT");
            echo "<p style='color: green;'>✅ Fixed $column</p>";
        } catch (Exception $e) {
            echo "<p style='color: orange;'>⚠️ $column: " . $e->getMessage() . "</p>";
        }
    }
    
    // Fix other important columns
    try {
        $conn->exec("ALTER TABLE complaints MODIFY COLUMN complaint_description TEXT");
        echo "<p style='color: green;'>✅ Fixed complaint_description</p>";
    } catch (Exception $e) {
        echo "<p style='color: orange;'>⚠️ complaint_description: " . $e->getMessage() . "</p>";
    }
    
    try {
        $conn->exec("ALTER TABLE complaints MODIFY COLUMN complaint_statement TEXT");
        echo "<p style='color: green;'>✅ Fixed complaint_statement</p>";
    } catch (Exception $e) {
        echo "<p style='color: orange;'>⚠️ complaint_statement: " . $e->getMessage() . "</p>";
    }
    
    try {
        $conn->exec("ALTER TABLE complaints MODIFY COLUMN incident_location TEXT");
        echo "<p style='color: green;'>✅ Fixed incident_location</p>";
    } catch (Exception $e) {
        echo "<p style='color: orange;'>⚠️ incident_location: " . $e->getMessage() . "</p>";
    }
    
    try {
        $conn->exec("ALTER TABLE complaints MODIFY COLUMN incident_address TEXT");
        echo "<p style='color: green;'>✅ Fixed incident_address</p>";
    } catch (Exception $e) {
        echo "<p style='color: orange;'>⚠️ incident_address: " . $e->getMessage() . "</p>";
    }
    
    try {
        $conn->exec("ALTER TABLE complaints MODIFY COLUMN desk_officer_name VARCHAR(100)");
        echo "<p style='color: green;'>✅ Fixed desk_officer_name</p>";
    } catch (Exception $e) {
        echo "<p style='color: orange;'>⚠️ desk_officer_name: " . $e->getMessage() . "</p>";
    }
    
    echo "<h3>Final Table Structure:</h3>";
    $result = $conn->query("DESCRIBE complaints");
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0; font-size: 12px;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>" . htmlspecialchars($value) . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<p style='color: green; font-weight: bold; font-size: 18px;'>🎉 Database fixes completed!</p>";
    echo "<p>All columns should now be properly sized to handle the form data.</p>";
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    echo "<p>Please check your database connection settings.</p>";
}

echo "<hr>";
echo "<p><a href='blotter.php'>← Test Blotter Form</a></p>";
echo "<p><a href='blotteradmin.php'>← Test Admin Blotter Form</a></p>";
?>
