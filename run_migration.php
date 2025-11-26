<?php
// Database Migration Script for Map Coordinates
// This script will add the required columns to the complaints table

// Database connection
$servername = "localhost";
$username = "root";
$password = ""; // Default XAMPP password is usually empty
$dbname = "p2";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Database Migration: Adding Map Coordinates</h2>";
    echo "<p>Connecting to database...</p>";
    
    // Check if columns already exist
    $checkColumns = $conn->query("SHOW COLUMNS FROM complaints LIKE 'incident_latitude'");
    if ($checkColumns->rowCount() > 0) {
        echo "<p style='color: orange;'>⚠️ Columns already exist. Migration not needed.</p>";
        echo "<p>Current table structure:</p>";
        
        $result = $conn->query("DESCRIBE complaints");
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars($value) . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>Adding new columns to complaints table...</p>";
        
        // Add the new columns
        $sql = "ALTER TABLE `complaints` 
                ADD COLUMN `incident_latitude` DECIMAL(10, 8) NULL AFTER `incident_location`,
                ADD COLUMN `incident_longitude` DECIMAL(11, 8) NULL AFTER `incident_latitude`,
                ADD COLUMN `incident_address` TEXT NULL AFTER `incident_longitude`";
        
        $conn->exec($sql);
        echo "<p style='color: green;'>✅ Successfully added incident_latitude, incident_longitude, and incident_address columns</p>";
        
        // Add indexes for better performance
        $indexSql = "ALTER TABLE `complaints`
                     ADD INDEX `idx_incident_coordinates` (`incident_latitude`, `incident_longitude`)";
        
        $conn->exec($indexSql);
        echo "<p style='color: green;'>✅ Successfully added coordinate indexes</p>";
        
        echo "<p style='color: green; font-weight: bold;'>🎉 Migration completed successfully!</p>";
        echo "<p>You can now use the map functionality in your blotter forms.</p>";
        
        // Show updated table structure
        echo "<p>Updated table structure:</p>";
        $result = $conn->query("DESCRIBE complaints");
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars($value) . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    echo "<p>Please check your database connection settings.</p>";
}

echo "<hr>";
echo "<p><a href='blotter.php'>← Back to Blotter Form</a></p>";
echo "<p><a href='blotteradmin.php'>← Back to Admin Blotter Form</a></p>";
?>
