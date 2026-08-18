<?php
// Check current structure of activities table
require_once 'config.php';

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Current Activities Table Structure:</h2>\n";
    echo "<table border='1' style='border-collapse: collapse; padding: 8px;'>\n";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>\n";
    
    $stmt = $pdo->query("DESCRIBE activities");
    $columns = [];
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $columns[] = $row['Field'];
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Default'] ?? 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($row['Extra']) . "</td>";
        echo "</tr>\n";
    }
    echo "</table>\n\n";
    
    echo "<h2>Columns Found:</h2>\n";
    echo "<ul>\n";
    foreach ($columns as $column) {
        echo "<li>" . htmlspecialchars($column) . "</li>\n";
    }
    echo "</ul>\n\n";
    
    // Check which columns need to be added
    $needed_columns = ['activity_type', 'event_level', 'achievement_level'];
    $missing_columns = [];
    
    foreach ($needed_columns as $needed) {
        if (!in_array($needed, $columns)) {
            $missing_columns[] = $needed;
        }
    }
    
    echo "<h2>Analysis:</h2>\n";
    if (empty($missing_columns)) {
        echo "<p style='color: green;'><strong>✅ All required columns already exist!</strong></p>\n";
    } else {
        echo "<p style='color: orange;'><strong>⚠️ Missing columns that need to be added:</strong></p>\n";
        echo "<ul>\n";
        foreach ($missing_columns as $missing) {
            echo "<li>" . htmlspecialchars($missing) . "</li>\n";
        }
        echo "</ul>\n";
        
        echo "<h2>SQL to Add Missing Columns:</h2>\n";
        echo "<pre style='background: #f0f0f0; padding: 10px; border: 1px solid #ccc;'>\n";
        
        if (in_array('activity_type', $missing_columns)) {
            echo "ALTER TABLE activities ADD COLUMN activity_type VARCHAR(50) NULL AFTER category;\n";
        }
        if (in_array('event_level', $missing_columns)) {
            $after_column = in_array('activity_type', $columns) ? 'activity_type' : 'category';
            echo "ALTER TABLE activities ADD COLUMN event_level VARCHAR(50) NULL AFTER $after_column;\n";
        }
        if (in_array('achievement_level', $missing_columns)) {
            $after_column = in_array('event_level', $columns) ? 'event_level' : (in_array('activity_type', $columns) ? 'activity_type' : 'category');
            echo "ALTER TABLE activities ADD COLUMN achievement_level VARCHAR(50) NULL AFTER $after_column;\n";
        }
        echo "</pre>\n";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'><strong>Database Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>\n";
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>\n";
}
?>