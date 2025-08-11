<?php
// Specific debug for ticket assignments
include('../../../inc/includes.php');

echo "<h1>🎯 Ticket Assignment Debug</h1>";
echo "<p>You mentioned tickets ARE assigned to technicians, so let's find exactly how...</p>";

global $DB;

// Step 1: Show actual ticket data with assignments
echo "<h2>Step 1: Sample Assigned Tickets</h2>";

try {
    $query = "
        SELECT 
            t.id,
            t.name,
            t.status,
            t.users_id_assign,
            t.groups_id_assign,
            t.users_id_recipient,
            t.users_id_lastupdater,
            t.date,
            t.solvedate
        FROM glpi_tickets t
        WHERE (
            t.users_id_assign IS NOT NULL OR 
            t.groups_id_assign IS NOT NULL OR
            t.users_id_recipient IS NOT NULL
        )
        ORDER BY t.id DESC
        LIMIT 10
    ";
    
    $result = $DB->request($query);
    
    if (count($result) > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f0f0f0;'>";
        echo "<th>ID</th><th>Name</th><th>Status</th><th>users_id_assign</th><th>groups_id_assign</th><th>users_id_recipient</th><th>Date</th></tr>";
        
        foreach ($result as $row) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . substr($row['name'], 0, 30) . "...</td>";
            echo "<td>" . $row['status'] . "</td>";
            echo "<td style='background: " . ($row['users_id_assign'] ? '#d4edda' : '#f8d7da') . ";'>" . ($row['users_id_assign'] ?: 'NULL') . "</td>";
            echo "<td style='background: " . ($row['groups_id_assign'] ? '#d4edda' : '#f8d7da') . ";'>" . ($row['groups_id_assign'] ?: 'NULL') . "</td>";
            echo "<td style='background: " . ($row['users_id_recipient'] ? '#d4edda' : '#f8d7da') . ";'>" . ($row['users_id_recipient'] ?: 'NULL') . "</td>";
            echo "<td>" . $row['date'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<p><strong>Legend:</strong> Green = Has value, Red = NULL/Empty</p>";
        
    } else {
        echo "❌ No tickets found with any assignments<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

// Step 2: Count by assignment type
echo "<h2>Step 2: Assignment Type Counts</h2>";

$assignment_types = [
    'users_id_assign' => 'Direct User Assignment',
    'groups_id_assign' => 'Group Assignment',
    'users_id_recipient' => 'Ticket Requester'
];

foreach ($assignment_types as $field => $description) {
    try {
        $count_query = "SELECT COUNT(*) as count FROM glpi_tickets WHERE $field IS NOT NULL AND $field > 0";
        $count_result = $DB->request($count_query);
        $count_row = $count_result->current();
        
        echo "<div style='padding: 10px; margin: 5px; background: " . ($count_row['count'] > 0 ? '#d4edda' : '#f8d7da') . ";'>";
        echo "<strong>$description ($field):</strong> " . $count_row['count'] . " tickets";
        echo "</div>";
        
    } catch (Exception $e) {
        echo "<div style='padding: 10px; margin: 5px; background: #f8d7da;'>";
        echo "<strong>$description:</strong> Error - " . $e->getMessage();
        echo "</div>";
    }
}

// Step 3: Test the exact query from our plugin
echo "<h2>Step 3: Test Our Plugin Query</h2>";

try {
    echo "<h3>Testing Direct Assignment Query:</h3>";
    
    $plugin_query = "
        SELECT 
            t.users_id_assign,
            COALESCE(CONCAT(u.firstname, ' ', u.realname), u.name, 'Unknown') as technician_name,
            COUNT(t.id) as total_tickets,
            SUM(CASE WHEN t.status IN (5,6) THEN 1 ELSE 0 END) as solved_tickets
        FROM glpi_tickets t
        LEFT JOIN glpi_users u ON t.users_id_assign = u.id
        WHERE t.users_id_assign IS NOT NULL AND t.users_id_assign > 0
        GROUP BY t.users_id_assign, u.firstname, u.realname, u.name
        HAVING total_tickets > 0
        ORDER BY total_tickets DESC
        LIMIT 10
    ";
    
    echo "<div style='background: #f8f9fa; padding: 10px; font-family: monospace; font-size: 12px;'>";
    echo htmlspecialchars($plugin_query);
    echo "</div>";
    
    $plugin_result = $DB->request($plugin_query);
    
    if (count($plugin_result) > 0) {
        echo "✅ <strong>SUCCESS!</strong> Found " . count($plugin_result) . " technicians:<br>";
        
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr style='background: #f0f0f0;'><th>User ID</th><th>Technician Name</th><th>Total Tickets</th><th>Solved Tickets</th></tr>";
        
        foreach ($plugin_result as $row) {
            echo "<tr>";
            echo "<td>" . $row['users_id_assign'] . "</td>";
            echo "<td>" . $row['technician_name'] . "</td>";
            echo "<td>" . $row['total_tickets'] . "</td>";
            echo "<td>" . $row['solved_tickets'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<p style='color: green;'><strong>This data should appear in your chart!</strong></p>";
        
    } else {
        echo "❌ <strong>PROBLEM:</strong> Query returns no results<br>";
        
        // Let's debug why
        echo "<h4>Debugging the issue:</h4>";
        
        // Check if the WHERE clause is the problem
        $debug_query1 = "SELECT COUNT(*) as count FROM glpi_tickets WHERE users_id_assign IS NOT NULL";
        $debug_result1 = $DB->request($debug_query1);
        $debug_row1 = $debug_result1->current();
        echo "- Tickets with users_id_assign IS NOT NULL: " . $debug_row1['count'] . "<br>";
        
        $debug_query2 = "SELECT COUNT(*) as count FROM glpi_tickets WHERE users_id_assign > 0";
        $debug_result2 = $DB->request($debug_query2);
        $debug_row2 = $debug_result2->current();
        echo "- Tickets with users_id_assign > 0: " . $debug_row2['count'] . "<br>";
        
        $debug_query3 = "SELECT COUNT(*) as count FROM glpi_tickets WHERE users_id_assign IS NOT NULL AND users_id_assign > 0";
        $debug_result3 = $DB->request($debug_query3);
        $debug_row3 = $debug_result3->current();
        echo "- Tickets with both conditions: " . $debug_row3['count'] . "<br>";
        
        if ($debug_row3['count'] > 0) {
            echo "<p style='color: orange;'>The issue might be with the JOIN or GROUP BY clause...</p>";
            
            // Test without JOIN
            $simple_query = "
                SELECT 
                    users_id_assign,
                    COUNT(*) as total_tickets
                FROM glpi_tickets 
                WHERE users_id_assign IS NOT NULL AND users_id_assign > 0
                GROUP BY users_id_assign
                ORDER BY total_tickets DESC
                LIMIT 5
            ";
            
            echo "<h4>Testing without JOIN:</h4>";
            $simple_result = $DB->request($simple_query);
            
            if (count($simple_result) > 0) {
                echo "<table border='1' style='border-collapse: collapse;'>";
                echo "<tr><th>User ID</th><th>Total Tickets</th></tr>";
                foreach ($simple_result as $row) {
                    echo "<tr><td>" . $row['users_id_assign'] . "</td><td>" . $row['total_tickets'] . "</td></tr>";
                }
                echo "</table>";
                echo "<p style='color: orange;'>The issue is with the user JOIN! Let's check the users table...</p>";
                
                // Check users table
                foreach ($simple_result as $row) {
                    $user_check = "SELECT id, name, firstname, realname FROM glpi_users WHERE id = " . $row['users_id_assign'];
                    $user_result = $DB->request($user_check);
                    
                    if (count($user_result) > 0) {
                        $user = $user_result->current();
                        echo "- User ID " . $row['users_id_assign'] . ": name='" . ($user['name'] ?: 'NULL') . "', firstname='" . ($user['firstname'] ?: 'NULL') . "', realname='" . ($user['realname'] ?: 'NULL') . "'<br>";
                    } else {
                        echo "- User ID " . $row['users_id_assign'] . ": <strong style='color: red;'>NOT FOUND in users table!</strong><br>";
                    }
                }
            }
        }
    }
    
} catch (Exception $e) {
    echo "❌ Error testing plugin query: " . $e->getMessage() . "<br>";
}

// Step 4: Check tickets_users table
echo "<h2>Step 4: Check tickets_users Relationship Table</h2>";

try {
    $table_check = $DB->request("SHOW TABLES LIKE 'glpi_tickets_users'");
    
    if (count($table_check) > 0) {
        echo "✅ tickets_users table exists<br>";
        
        // Count assigned relationships
        $assigned_count_query = "SELECT COUNT(*) as count FROM glpi_tickets_users WHERE type = 2";
        $assigned_count_result = $DB->request($assigned_count_query);
        $assigned_count_row = $assigned_count_result->current();
        
        echo "Assigned relationships (type=2): " . $assigned_count_row['count'] . "<br>";
        
        if ($assigned_count_row['count'] > 0) {
            echo "<h4>Sample assigned relationships:</h4>";
            
            $sample_query = "
                SELECT 
                    tu.tickets_id,
                    tu.users_id,
                    tu.type,
                    u.name,
                    u.firstname,
                    u.realname,
                    t.name as ticket_name
                FROM glpi_tickets_users tu
                LEFT JOIN glpi_users u ON tu.users_id = u.id
                LEFT JOIN glpi_tickets t ON tu.tickets_id = t.id
                WHERE tu.type = 2
                LIMIT 5
            ";
            
            $sample_result = $DB->request($sample_query);
            
            echo "<table border='1' style='border-collapse: collapse;'>";
            echo "<tr><th>Ticket ID</th><th>User ID</th><th>User Name</th><th>First Name</th><th>Real Name</th><th>Ticket Name</th></tr>";
            
            foreach ($sample_result as $row) {
                echo "<tr>";
                echo "<td>" . $row['tickets_id'] . "</td>";
                echo "<td>" . $row['users_id'] . "</td>";
                echo "<td>" . ($row['name'] ?: 'NULL') . "</td>";
                echo "<td>" . ($row['firstname'] ?: 'NULL') . "</td>";
                echo "<td>" . ($row['realname'] ?: 'NULL') . "</td>";
                echo "<td>" . substr($row['ticket_name'] ?: '', 0, 30) . "...</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            // Test tickets_users query
            echo "<h4>Testing tickets_users query:</h4>";
            
            $tu_query = "
                SELECT 
                    COALESCE(CONCAT(u.firstname, ' ', u.realname), u.name, 'Unknown') as technician_name,
                    COUNT(tu.tickets_id) as total_tickets
                FROM glpi_tickets_users tu
                LEFT JOIN glpi_users u ON tu.users_id = u.id
                WHERE tu.type = 2
                GROUP BY tu.users_id, u.firstname, u.realname, u.name
                ORDER BY total_tickets DESC
                LIMIT 5
            ";
            
            $tu_result = $DB->request($tu_query);
            
            if (count($tu_result) > 0) {
                echo "✅ tickets_users query works!<br>";
                foreach ($tu_result as $row) {
                    echo "- " . $row['technician_name'] . ": " . $row['total_tickets'] . " tickets<br>";
                }
            } else {
                echo "❌ tickets_users query returns no results<br>";
            }
        }
        
    } else {
        echo "❌ No tickets_users table found<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error checking tickets_users: " . $e->getMessage() . "<br>";
}

echo "<h2>🎯 Conclusion & Next Steps</h2>";
echo "<div style='background: #e7f3ff; padding: 15px; border-radius: 5px;'>";
echo "<p><strong>Based on the analysis above, we can determine:</strong></p>";
echo "<ol>";
echo "<li>Which assignment method your GLPI actually uses</li>";
echo "<li>Why the current query isn't working</li>";
echo "<li>What the correct query should be</li>";
echo "</ol>";
echo "<p>Please share the results of this debug script, and I'll create the exact fix for your setup!</p>";
echo "</div>";
?>
