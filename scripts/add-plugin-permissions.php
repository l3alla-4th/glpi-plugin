<?php
/**
 * Add plugin permissions to Self-Service profile
 */

// Include GLPI
include ('../../../inc/includes.php');

echo "<h2>🔧 Add Plugin Permissions to Self-Service Profile</h2>";

// Check if user is admin
if (!Session::haveRight("profile", UPDATE)) {
    echo "❌ You need admin rights to run this script<br>";
    exit;
}

global $DB;

// Get Self-Service profile ID
$query = "SELECT id FROM glpi_profiles WHERE name = 'Self-Service'";
$result = $DB->query($query);

if ($result && $DB->numrows($result) > 0) {
    $profile_data = $DB->fetchAssoc($result);
    $profile_id = $profile_data['id'];
    
    echo "✅ Found Self-Service profile (ID: $profile_id)<br>";
    
    // Check if plugin_itstats right already exists
    $check_query = "SELECT * FROM glpi_profilerights WHERE profiles_id = $profile_id AND name = 'plugin_itstats'";
    $check_result = $DB->query($check_query);
    
    if ($check_result && $DB->numrows($check_result) > 0) {
        echo "✅ Plugin permissions already exist for Self-Service profile<br>";
        
        // Update existing permission
        $update_query = "UPDATE glpi_profilerights SET rights = 1 WHERE profiles_id = $profile_id AND name = 'plugin_itstats'";
        if ($DB->query($update_query)) {
            echo "✅ Updated plugin permissions (READ access)<br>";
        } else {
            echo "❌ Error updating permissions<br>";
        }
    } else {
        echo "📝 Adding plugin permissions to Self-Service profile...<br>";
        
        // Add new permission
        $insert_query = "INSERT INTO glpi_profilerights (profiles_id, name, rights) VALUES ($profile_id, 'plugin_itstats', 1)";
        if ($DB->query($insert_query)) {
            echo "✅ Added plugin permissions (READ access)<br>";
        } else {
            echo "❌ Error adding permissions: " . $DB->error() . "<br>";
        }
    }
    
    // Verify the permission was added
    echo "<h3>🔍 Verification:</h3>";
    $verify_query = "SELECT * FROM glpi_profilerights WHERE profiles_id = $profile_id AND name = 'plugin_itstats'";
    $verify_result = $DB->query($verify_query);
    
    if ($verify_result && $DB->numrows($verify_result) > 0) {
        $right_data = $DB->fetchAssoc($verify_result);
        echo "✅ Permission verified:<br>";
        echo "Profile ID: " . $right_data['profiles_id'] . "<br>";
        echo "Right: " . $right_data['name'] . "<br>";
        echo "Value: " . $right_data['rights'] . " (1 = READ access)<br>";
    } else {
        echo "❌ Permission not found after adding<br>";
    }
    
} else {
    echo "❌ Self-Service profile not found<br>";
}

echo "<hr>";
echo "<h3>🔧 Next Steps:</h3>";
echo "1. Clear your browser cache<br>";
echo "2. Log out and log back in as post-only user<br>";
echo "3. The plugin should now be visible in the menu<br>";
echo "4. If not, check the plugin registration script<br>";
?> 