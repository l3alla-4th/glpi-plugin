<?php
/**
 * Manage plugin permissions directly in database
 */

// Include GLPI
include ('../../../inc/includes.php');

echo "<h2>🔧 Manage Plugin Permissions Directly</h2>";

// Check if user is admin
if (!Session::haveRight("profile", UPDATE)) {
    echo "❌ You need admin rights to run this script<br>";
    exit;
}

global $DB;

// Get all profiles
echo "<h3>📋 Available Profiles:</h3>";
$query = "SELECT id, name FROM glpi_profiles ORDER BY name";
$result = $DB->query($query);

if ($result) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Profile Name</th><th>Current Permission</th><th>Actions</th></tr>";
    
    while ($row = $DB->fetchAssoc($result)) {
        $profile_id = $row['id'];
        $profile_name = $row['name'];
        
        // Check current permission
        $perm_query = "SELECT rights FROM glpi_profilerights WHERE profiles_id = $profile_id AND name = 'plugin_itstats'";
        $perm_result = $DB->query($perm_query);
        $current_permission = "None";
        
        if ($perm_result && $DB->numrows($perm_result) > 0) {
            $perm_row = $DB->fetchAssoc($perm_result);
            $current_permission = $perm_row['rights'];
        }
        
        echo "<tr>";
        echo "<td>$profile_id</td>";
        echo "<td>$profile_name</td>";
        echo "<td>$current_permission</td>";
        echo "<td>";
        echo "<a href='?action=add&profile_id=$profile_id' style='background: #28a745; color: white; padding: 5px 10px; text-decoration: none; margin: 2px;'>Add Permission</a>";
        echo "<a href='?action=remove&profile_id=$profile_id' style='background: #dc3545; color: white; padding: 5px 10px; text-decoration: none; margin: 2px;'>Remove Permission</a>";
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ Error loading profiles<br>";
}

// Handle actions
if (isset($_GET['action']) && isset($_GET['profile_id'])) {
    $action = $_GET['action'];
    $profile_id = (int)$_GET['profile_id'];
    
    echo "<h3>🔧 Processing Action:</h3>";
    
    if ($action == 'add') {
        // Add permission
        $check_query = "SELECT * FROM glpi_profilerights WHERE profiles_id = $profile_id AND name = 'plugin_itstats'";
        $check_result = $DB->query($check_query);
        
        if ($check_result && $DB->numrows($check_result) > 0) {
            // Update existing
            $update_query = "UPDATE glpi_profilerights SET rights = 1 WHERE profiles_id = $profile_id AND name = 'plugin_itstats'";
            if ($DB->query($update_query)) {
                echo "✅ Permission updated for profile ID $profile_id<br>";
            } else {
                echo "❌ Error updating permission<br>";
            }
        } else {
            // Add new
            $insert_query = "INSERT INTO glpi_profilerights (profiles_id, name, rights) VALUES ($profile_id, 'plugin_itstats', 1)";
            if ($DB->query($insert_query)) {
                echo "✅ Permission added for profile ID $profile_id<br>";
            } else {
                echo "❌ Error adding permission: " . $DB->error() . "<br>";
            }
        }
    } elseif ($action == 'remove') {
        // Remove permission
        $delete_query = "DELETE FROM glpi_profilerights WHERE profiles_id = $profile_id AND name = 'plugin_itstats'";
        if ($DB->query($delete_query)) {
            echo "✅ Permission removed for profile ID $profile_id<br>";
        } else {
            echo "❌ Error removing permission<br>";
        }
    }
    
    echo "<br><a href='?'>← Back to profile list</a><br>";
}

echo "<hr>";
echo "<h3>🔧 Quick Actions:</h3>";
echo "<a href='?action=add_all' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; margin: 5px;'>Add Permission to ALL Profiles</a>";
echo "<a href='?action=remove_all' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; margin: 5px;'>Remove Permission from ALL Profiles</a>";

// Handle bulk actions
if (isset($_GET['action']) && $_GET['action'] == 'add_all') {
    echo "<h3>🔧 Adding Permission to All Profiles:</h3>";
    
    $profiles_query = "SELECT id FROM glpi_profiles";
    $profiles_result = $DB->query($profiles_query);
    
    $added = 0;
    while ($row = $DB->fetchAssoc($profiles_result)) {
        $profile_id = $row['id'];
        
        $check_query = "SELECT * FROM glpi_profilerights WHERE profiles_id = $profile_id AND name = 'plugin_itstats'";
        $check_result = $DB->query($check_query);
        
        if ($check_result && $DB->numrows($check_result) == 0) {
            $insert_query = "INSERT INTO glpi_profilerights (profiles_id, name, rights) VALUES ($profile_id, 'plugin_itstats', 1)";
            if ($DB->query($insert_query)) {
                $added++;
            }
        }
    }
    
    echo "✅ Added permission to $added profiles<br>";
    echo "<br><a href='?'>← Back to profile list</a><br>";
}

if (isset($_GET['action']) && $_GET['action'] == 'remove_all') {
    echo "<h3>🔧 Removing Permission from All Profiles:</h3>";
    
    $delete_query = "DELETE FROM glpi_profilerights WHERE name = 'plugin_itstats'";
    if ($DB->query($delete_query)) {
        echo "✅ Removed permission from all profiles<br>";
    } else {
        echo "❌ Error removing permissions<br>";
    }
    
    echo "<br><a href='?'>← Back to profile list</a><br>";
}

echo "<hr>";
echo "<h3>📝 Instructions:</h3>";
echo "1. Use the table above to manage permissions for each profile<br>";
echo "2. 'Add Permission' gives READ access to the plugin<br>";
echo "3. 'Remove Permission' removes access to the plugin<br>";
echo "4. Use 'Add Permission to ALL Profiles' to give everyone access<br>";
echo "5. After making changes, users need to log out and log back in<br>";
?> 