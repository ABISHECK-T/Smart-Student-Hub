<?php
require_once 'config/db.php';

echo "<h2>Database Schema Check</h2>";

try {
    $result = $pdo->query('DESCRIBE activities');
    echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while($row = $result->fetch()) {
        echo "<tr>";
        foreach($row as $value) {
            echo "<td>" . ($value ?? 'NULL') . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>Sample Query Test</h3>";
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM activities");
    $count = $stmt->fetch()['total'];
    echo "Total activities: $count<br>";
    
    // Test if new columns exist
    $stmt = $pdo->query("SELECT activity_type, event_level, achievement_level FROM activities LIMIT 1");
    echo "<p style='color: green;'>✅ New columns exist and are working!</p>";
    
} catch(Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>