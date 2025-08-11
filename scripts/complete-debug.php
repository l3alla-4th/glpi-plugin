<?php
// Complete debugging script for technician chart
include('../../../inc/includes.php');

echo "<h1>🔍 Complete Technician Chart Debug</h1>";

global $DB;

// Step 1: Basic database check
echo "<h2>Step 1: Database Structure Analysis</h2>";

try {
    // Check tickets table structure
    echo "<h3>Tickets Table Structure:</h3>";
    $result = $DB->request("DESCRIBE glpi_tickets");
    $ticket_fields = [];
    foreach ($result as $row) {
        $ticket_fields[] = $row['Field'];
        if (strpos($row['Field'], 'user') !== false || strpos($row['Field'], 'assign') !== false) {
            echo "🔍 <strong>" . $row['Field'] . "</strong> - " . $row['Type'] . "<br>";
        }
    }
    
    echo "<h3>All Assignment-Related Fields:</h3>";
    foreach ($ticket_fields as $field) {
        if (strpos($field, 'user') !== false || strpos($field, 'assign') !== false || strpos($field, 'group') !== false) {
            echo "- $field<br>";
        }
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

// Step 2: Count tickets by different assignment methods
echo "<h2>Step 2: Assignment Method Analysis</h2>";

$assignment_checks = [
    'users_id_assign' => 'Individual User Assignment',
    'groups_id_assign' => 'Group Assignment',
    'users_id_recipient' => 'Ticket Requester',
    'users_id_lastupdater' => 'Last Updater'
];

foreach ($assignment_checks as $field => $description) {
    try {
        $query = "SELECT COUNT(*) as count FROM glpi_tickets WHERE $field IS NOT NULL AND $field > 0";
        $result = $DB->request($query);
        $row = $result->current();
        $count = $row['count'];
        
        if ($count > 0) {
            echo "✅ <strong>$description</strong>: $count tickets<br>";
            
            // Show sample data for this field
            $sample_query = "
                SELECT t.id, t.name, t.$field, t.status 
                FROM glpi_tickets t 
                WHERE t.$field IS NOT NULL AND t.$field > 0 
                LIMIT 5
            ";
            $sample_result = $DB->request($sample_query);
            
            echo "<div style='margin-left: 20px; font-size: 0.9em;'>";
            echo "Sample tickets:<br>";
            foreach ($sample_result as $sample) {
                echo "- Ticket #{$sample['id']}: {$field}={$sample[$field]}, Status={$sample['status']}<br>";
            }
            echo "</div><br>";
        } else {
            echo "❌ <strong>$description</strong>: 0 tickets<br>";
        }
        
    } catch (Exception $e) {
        echo "❌ <strong>$description</strong>: Error - " . $e->getMessage() . "<br>";
    }
}

// Step 3: Check ticket_users table (many-to-many relationship)
echo "<h2>Step 3: Ticket-User Relationship Table</h2>";

try {
    $query = "SHOW TABLES LIKE 'glpi_tickets_users'";
    $result = $DB->request($query);
    
    if (count($result) > 0) {
        echo "✅ Found glpi_tickets_users table<br>";
        
        // Check structure
        $structure_query = "DESCRIBE glpi_tickets_users";
        $structure_result = $DB->request($structure_query);
        
        echo "Table structure:<br>";
        foreach ($structure_result as $row) {
            echo "- " . $row['Field'] . " (" . $row['Type'] . ")<br>";
        }
        
        // Count relationships
        $count_query = "SELECT COUNT(*) as count FROM glpi_tickets_users";
        $count_result = $DB->request($count_query);
        $count_row = $count_result->current();
        
        echo "Total ticket-user relationships: " . $count_row['count'] . "<br>";
        
        if ($count_row['count'] > 0) {
            // Check different types of relationships
            $type_query = "
                SELECT type, COUNT(*) as count 
                FROM glpi_tickets_users 
                GROUP BY type
            ";
            $type_result = $DB->request($type_query);
            
            echo "Relationship types:<br>";
            foreach ($type_result as $type_row) {
                $type_name = '';
                switch ($type_row['type']) {
                    case 1: $type_name = 'Requester'; break;
                    case 2: $type_name = 'Assigned'; break;
                    case 3: $type_name = 'Observer'; break;
                    default: $type_name = 'Unknown (' . $type_row['type'] . ')'; break;
                }
                echo "- Type {$type_row['type']} ($type_name): {$type_row['count']} relationships<br>";
            }
            
            // Sample assigned users
            $assigned_query = "
                SELECT tu.tickets_id, tu.users_id, u.name, u.firstname, u.realname, t.name as ticket_name
                FROM glpi_tickets_users tu
                LEFT JOIN glpi_users u ON tu.users_id = u.id
                LEFT JOIN glpi_tickets t ON tu.tickets_id = t.id
                WHERE tu.type = 2
                LIMIT 10
            ";
            
            $assigned_result = $DB->request($assigned_query);
            
            if (count($assigned_result) > 0) {
                echo "<br><strong>Sample Assigned Users:</strong><br>";
                echo "<table border='1' style='border-collapse: collapse;'>";
                echo "<tr><th>Ticket ID</th><th>User ID</th><th>User Name</th><th>First Name</th><th>Real Name</th><th>Ticket Name</th></tr>";
                
                foreach ($assigned_result as $row) {
                    echo "<tr>";
                    echo "<td>" . $row['tickets_id'] . "</td>";
                    echo "<td>" . $row['users_id'] . "</td>";
                    echo "<td>" . ($row['name'] ?? 'NULL') . "</td>";
                    echo "<td>" . ($row['firstname'] ?? 'NULL') . "</td>";
                    echo "<td>" . ($row['realname'] ?? 'NULL') . "</td>";
                    echo "<td>" . substr($row['ticket_name'] ?? '', 0, 30) . "...</td>";
                    echo "</tr>";
                }
                echo "</table>";
            }
        }
        
    } else {
        echo "❌ No glpi_tickets_users table found<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error checking ticket-user relationships: " . $e->getMessage() . "<br>";
}

// Step 4: Test all possible queries
echo "<h2>Step 4: Testing Different Query Approaches</h2>";

// Query 1: Direct user assignment
echo "<h3>Query 1: Direct User Assignment</h3>";
try {
    $query1 = "
        SELECT 
            COALESCE(CONCAT(u.firstname, ' ', u.realname), u.name, 'Unknown') as technician_name,
            COUNT(t.id) as total_tickets
        FROM glpi_tickets t
        LEFT JOIN glpi_users u ON t.users_id_assign = u.id
        WHERE t.users_id_assign IS NOT NULL AND t.users_id_assign > 0
        GROUP BY t.users_id_assign, u.firstname, u.realname, u.name
        ORDER BY total_tickets DESC
        LIMIT 5
    ";
    
    $result1 = $DB->request($query1);
    
    if (count($result1) > 0) {
        echo "✅ Found " . count($result1) . " technicians<br>";
        foreach ($result1 as $row) {
            echo "- {$row['technician_name']}: {$row['total_tickets']} tickets<br>";
        }
    } else {
        echo "❌ No results<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

// Query 2: Ticket-User relationship table
echo "<h3>Query 2: Ticket-User Relationship (Type 2 = Assigned)</h3>";
try {
    $query2 = "
        SELECT 
            COALESCE(CONCAT(u.firstname, ' ', u.realname), u.name, 'Unknown') as technician_name,
            COUNT(tu.tickets_id) as total_tickets
        FROM glpi_tickets_users tu
        LEFT JOIN glpi_users u ON tu.users_id = u.id
        LEFT JOIN glpi_tickets t ON tu.tickets_id = t.id
        WHERE tu.type = 2
        GROUP BY tu.users_id, u.firstname, u.realname, u.name
        ORDER BY total_tickets DESC
        LIMIT 5
    ";
    
    $result2 = $DB->request($query2);
    
    if (count($result2) > 0) {
        echo "✅ Found " . count($result2) . " technicians<br>";
        foreach ($result2 as $row) {
            echo "- {$row['technician_name']}: {$row['total_tickets']} tickets<br>";
        }
    } else {
        echo "❌ No results<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

// Query 3: Group assignments
echo "<h3>Query 3: Group Assignments</h3>";
try {
    $query3 = "
        SELECT 
            COALESCE(g.name, 'Unknown Group') as group_name,
            COUNT(t.id) as total_tickets
        FROM glpi_tickets t
        LEFT JOIN glpi_groups g ON t.groups_id_assign = g.id
        WHERE t.groups_id_assign IS NOT NULL AND t.groups_id_assign > 0
        GROUP BY t.groups_id_assign, g.name
        ORDER BY total_tickets DESC
        LIMIT 5
    ";
    
    $result3 = $DB->request($query3);
    
    if (count($result3) > 0) {
        echo "✅ Found " . count($result3) . " groups<br>";
        foreach ($result3 as $row) {
            echo "- {$row['group_name']}: {$row['total_tickets']} tickets<br>";
        }
    } else {
        echo "❌ No results<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

// Step 5: Create test data if nothing exists
echo "<h2>Step 5: Create Test Data</h2>";

try {
    $total_tickets_query = "SELECT COUNT(*) as count FROM glpi_tickets";
    $total_result = $DB->request($total_tickets_query);
    $total_row = $total_result->current();
    $total_tickets = $total_row['count'];
    
    echo "Total tickets in system: $total_tickets<br>";
    
    if ($total_tickets > 0) {
        echo "<form method='post' action='" . $_SERVER['PHP_SELF'] . "'>";
        echo "<p>Would you like to create test assignments for existing tickets?</p>";
        echo "<input type='submit' name='create_test_assignments' value='Create Test Assignments' class='submit'>";
        echo "</form>";
        
        if (isset($_POST['create_test_assignments'])) {
            echo "<h3>Creating Test Assignments...</h3>";
            
            // Get some users
            $users_query = "SELECT id, name FROM glpi_users WHERE is_active = 1 LIMIT 5";
            $users_result = $DB->request($users_query);
            $users = [];
            
            foreach ($users_result as $user) {
                $users[] = $user['id'];
            }
            
            if (!empty($users)) {
                // Assign first 10 tickets to random users
                $tickets_query = "SELECT id FROM glpi_tickets WHERE users_id_assign IS NULL LIMIT 10";
                $tickets_result = $DB->request($tickets_query);
                
                $updated = 0;
                foreach ($tickets_result as $ticket) {
                    $random_user = $users[array_rand($users)];
                    $update_query = "UPDATE glpi_tickets SET users_id_assign = $random_user WHERE id = " . $ticket['id'];
                    
                    if ($DB->query($update_query)) {
                        $updated++;
                    }
                }
                
                echo "✅ Updated $updated tickets with test assignments<br>";
                echo "<p><strong>Now refresh your dashboard to see the technician chart!</strong></p>";
            } else {
                echo "❌ No active users found to assign tickets to<br>";
            }
        }
    } else {
        echo "❌ No tickets found in the system<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

echo "<h2>Summary & Recommendations</h2>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px;'>";
echo "<p><strong>Based on the analysis above:</strong></p>";
echo "<ul>";
echo "<li>If Query 1 shows results: Your GLPI uses direct user assignment - the chart should work</li>";
echo "<li>If Query 2 shows results: Your GLPI uses the tickets_users relationship table - we need to modify the plugin</li>";
echo "<li>If Query 3 shows results: Your GLPI uses group assignments - we can show groups instead of individuals</li>";
echo "<li>If none show results: No tickets are assigned yet - you can create test assignments above</li>";
echo "</ul>";
echo "</div>";
?>
