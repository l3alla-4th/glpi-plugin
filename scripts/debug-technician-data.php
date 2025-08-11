<?php
// Debug script to check technician data
include('../../../inc/includes.php');

echo "<h2>🔍 Debug: Tickets by Technician Data</h2>";

// Check if we can access the database
global $DB;

echo "<h3>1. Database Connection Test</h3>";
try {
    $test_query = "SELECT COUNT(*) as count FROM glpi_tickets";
    $result = $DB->request($test_query);
    $row = $result->current();
    echo "✅ Database connected. Total tickets: " . $row['count'] . "<br>";
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
    exit;
}

echo "<h3>2. Check Ticket Assignment Methods</h3>";

// Check different assignment fields in GLPI
$assignment_fields = [
    'users_id_assign' => 'Direct user assignment',
    'groups_id_assign' => 'Group assignment', 
    'users_id_recipient' => 'Ticket requester'
];

foreach ($assignment_fields as $field => $description) {
    try {
        $query = "SELECT COUNT(*) as count FROM glpi_tickets WHERE $field IS NOT NULL AND $field > 0";
        $result = $DB->request($query);
        $row = $result->current();
        echo "- $description ($field): " . $row['count'] . " tickets<br>";
    } catch (Exception $e) {
        echo "- $description ($field): Error - " . $e->getMessage() . "<br>";
    }
}

echo "<h3>3. Check User Table Structure</h3>";
try {
    $query = "DESCRIBE glpi_users";
    $result = $DB->request($query);
    echo "User table fields:<br>";
    foreach ($result as $row) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ")<br>";
    }
} catch (Exception $e) {
    echo "❌ Error checking user table: " . $e->getMessage() . "<br>";
}

echo "<h3>4. Sample Ticket Data</h3>";
try {
    $query = "
        SELECT 
            t.id,
            t.name,
            t.users_id_assign,
            t.groups_id_assign,
            t.status,
            u.name as user_name,
            u.firstname,
            u.realname
        FROM glpi_tickets t
        LEFT JOIN glpi_users u ON t.users_id_assign = u.id
        WHERE t.users_id_assign IS NOT NULL
        LIMIT 10
    ";
    
    $result = $DB->request($query);
    
    if (count($result) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Ticket ID</th><th>Ticket Name</th><th>Assigned User ID</th><th>User Name</th><th>First Name</th><th>Real Name</th><th>Status</th></tr>";
        
        foreach ($result as $row) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . substr($row['name'], 0, 30) . "...</td>";
            echo "<td>" . $row['users_id_assign'] . "</td>";
            echo "<td>" . ($row['user_name'] ?? 'NULL') . "</td>";
            echo "<td>" . ($row['firstname'] ?? 'NULL') . "</td>";
            echo "<td>" . ($row['realname'] ?? 'NULL') . "</td>";
            echo "<td>" . $row['status'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "❌ No tickets with assigned users found<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error getting sample data: " . $e->getMessage() . "<br>";
}

echo "<h3>5. Test Current Query</h3>";
try {
    // Test the exact query from the plugin
    $query = "
        SELECT 
            COALESCE(CONCAT(u.firstname, ' ', u.realname), u.name, 'Unknown') as technician_name,
            COUNT(t.id) as total_tickets,
            SUM(CASE WHEN t.status IN (5,6) THEN 1 ELSE 0 END) as solved_tickets,
            AVG(CASE 
                WHEN t.solvedate IS NOT NULL AND t.date IS NOT NULL 
                THEN TIMESTAMPDIFF(HOUR, t.date, t.solvedate) 
                ELSE NULL 
            END) as avg_resolution_time
        FROM glpi_tickets t
        LEFT JOIN glpi_users u ON t.users_id_assign = u.id
        WHERE t.users_id_assign IS NOT NULL
        GROUP BY t.users_id_assign, u.firstname, u.realname, u.name
        HAVING total_tickets > 0
        ORDER BY total_tickets DESC
        LIMIT 10
    ";
    
    $result = $DB->request($query);
    
    echo "<strong>Query Results:</strong><br>";
    if (count($result) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Technician</th><th>Total Tickets</th><th>Solved Tickets</th><th>Avg Resolution Time</th></tr>";
        
        foreach ($result as $row) {
            echo "<tr>";
            echo "<td>" . $row['technician_name'] . "</td>";
            echo "<td>" . $row['total_tickets'] . "</td>";
            echo "<td>" . $row['solved_tickets'] . "</td>";
            echo "<td>" . round($row['avg_resolution_time'] ?? 0, 2) . " hours</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "❌ No results from current query<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error with current query: " . $e->getMessage() . "<br>";
}

echo "<h3>6. Alternative Query (Group Assignment)</h3>";
try {
    // Try group-based assignment
    $query = "
        SELECT 
            g.name as group_name,
            COUNT(t.id) as total_tickets,
            SUM(CASE WHEN t.status IN (5,6) THEN 1 ELSE 0 END) as solved_tickets
        FROM glpi_tickets t
        LEFT JOIN glpi_groups g ON t.groups_id_assign = g.id
        WHERE t.groups_id_assign IS NOT NULL
        GROUP BY t.groups_id_assign, g.name
        HAVING total_tickets > 0
        ORDER BY total_tickets DESC
        LIMIT 10
    ";
    
    $result = $DB->request($query);
    
    echo "<strong>Group Assignment Results:</strong><br>";
    if (count($result) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Group</th><th>Total Tickets</th><th>Solved Tickets</th></tr>";
        
        foreach ($result as $row) {
            echo "<tr>";
            echo "<td>" . $row['group_name'] . "</td>";
            echo "<td>" . $row['total_tickets'] . "</td>";
            echo "<td>" . $row['solved_tickets'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "❌ No group assignments found<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error with group query: " . $e->getMessage() . "<br>";
}

echo "<h3>7. Recommendations</h3>";
echo "<p>Based on the results above:</p>";
echo "<ul>";
echo "<li>If 'Direct user assignment' shows 0 tickets, your GLPI might use group assignments instead</li>";
echo "<li>If 'Group assignment' shows tickets, we need to modify the chart to show groups</li>";
echo "<li>If both show 0, tickets might not be assigned to anyone yet</li>";
echo "<li>Check if your GLPI version uses different field names</li>";
echo "</ul>";
?>
