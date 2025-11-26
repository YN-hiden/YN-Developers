<?php
// Quick fix for the type string issue
// This will display the correct type string

// Count parameters: 38 total
// 1. incident_datetime (s)
// 2. complaint_description (s)
// 3. incident_location (s)
// 4. incident_latitude (d)
// 5. incident_longitude (d)
// 6. incident_address (s)
// 7-9. complainant_first_name, middle, last (sss)
// 10. complainant_age (i)
// 11-13. complainant_gender, phone, address (sss)
// 14-16. victim_first_name, middle, last (sss)
// 17. victim_age (i)
// 18-20. victim_gender, phone, address (sss)
// 21-23. witness_first_name, middle, last (sss)
// 24. witness_age (i)
// 25-27. witness_gender, phone, address (sss)
// 28-30. respondent_first_name, middle, last (sss)
// 31. respondent_age (i)
// 32-34. respondent_gender, phone, address (sss)
// 35. complaint_statement (s)
// 36. reported_by (i)
// 37. is_affirmed (i)
// 38. desk_officer_name (s)

$correctTypeString = "sssddsssssissssissssissssissssissssiis";

echo "<h2>Type String Fix</h2>";
echo "<p>The correct type string for 38 parameters is:</p>";
echo "<pre><code>\$types = \"" . $correctTypeString . "\";</code></pre>";
echo "<p>Number of characters: " . strlen($correctTypeString) . "</p>";

echo "<hr>";
echo "<h3>Instructions:</h3>";
echo "<ol>";
echo "<li>Open <code>blotter.php</code> in your editor</li>";
echo "<li>Find line 240 where the \$types variable is defined</li>";
echo "<li>Replace it with: <code>\$types = \"" . $correctTypeString . "\";</code></li>";
echo "<li>Do the same for <code>blotteradmin.php</code> at the same location</li>";
echo "<li>Save both files and test the form again</li>";
echo "</ol>";
?>

