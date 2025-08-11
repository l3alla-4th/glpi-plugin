<?php
/**
 * Check current permissions and session state
 */

// Include GLPI
include ('../../../inc/includes.php');

echo "<h2>🔍 Check Current Permissions and Session</h2>";

// Check if user is logged in
if (!Session::getLoginUserID()) {
    echo "❌ No user logged in<br>";
    exit;
}

echo "✅ User logged in: " . Session::getLoginUserID() . "<br>";
echo "👤 User name: " . $_SESSION['glpiname'] . "<br>";

// Check current profile
if (isset($_SESSION['glpiactiveprofile'])) {
    echo "<h3>📋 Current Profile:</h3>";
    echo "Name: " . $_SESSION['glpiactiveprofile']['name'] . "<br>";
    echo "ID: " . $_SESSION['glpiactiveprofile']['id'] . "<br>";
    echo "Interface: " . $_SESSION['glpiactiveprofile']['interface'] . "<br>";
    
    // Check plugin_itstats permission in session
    if (isset($_SESSION['glpiactiveprofile']['plugin_itstats'])) {
        echo "🔑 plugin_itstats in session: " . $_SESSION['glpiactiveprofile']['plugin_itstats'] . "<br>";
    } else {
        echo "❌ plugin_itstats NOT in session<br>";
    }
} else {
    echo "❌ No active profile found<br>";
}

// Check database permissions
echo "<h3>🗄️ Database Permissions:</h3>";
global $DB;

$profile_id = $_SESSION['glpiactiveprofile']['id'];
$query = "SELECT rights FROM glpi_profilerights WHERE profiles_id = $profile_id AND name = 'plugin_itstats'";
$result = $DB->query($query);

if ($result && $DB->numrows($result) > 0) {
    $row = $DB->fetchAssoc($result);
    echo "✅ Database permission: " . $row['rights'] . "<br>";
} else {
    echo "❌ No database permission found<br>";
}

// Test permission check
echo "<h3>🧪 Permission Check Test:</h3>";

if (Session::haveRight("plugin_itstats", READ)) {
    echo "✅ Session::haveRight('plugin_itstats', READ) returns TRUE<br>";
} else {
    echo "❌ Session::haveRight('plugin_itstats', READ) returns FALSE<br>";
}

// Check all plugin_itstats permissions in database
echo "<h3>📊 All plugin_itstats Permissions in Database:</h3>";
$all_query = "SELECT p.name as profile_name, pr.rights 
              FROM glpi_profilerights pr 
              JOIN glpi_profiles p ON pr.profiles_id = p.id 
              WHERE pr.name = 'plugin_itstats' 
              ORDER BY p.name";
$all_result = $DB->query($all_query);

if ($all_result && $DB->numrows($all_result) > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Profile</th><th>Rights</th></tr>";
    while ($row = $DB->fetchAssoc($all_result)) {
        echo "<tr><td>" . $row['profile_name'] . "</td><td>" . $row['rights'] . "</td></tr>";
    }
    echo "</table>";
} else {
    echo "❌ No plugin_itstats permissions found in database<br>";
}

// Force session update
echo "<h3>🔄 Force Session Update:</h3>";
echo "<a href='?force_update=1' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none;'>Force Update Session</a>";

if (isset($_GET['force_update'])) {
    // Reload profile rights
    $profile_rights = ProfileRight::getProfileRights($profile_id, ['plugin_itstats']);
    
    if (isset($profile_rights['plugin_itstats'])) {
        $_SESSION['glpiactiveprofile']['plugin_itstats'] = $profile_rights['plugin_itstats'];
        echo "<br>✅ Session updated with permission: " . $profile_rights['plugin_itstats'] . "<br>";
    } else {
        unset($_SESSION['glpiactiveprofile']['plugin_itstats']);
        echo "<br>✅ Session updated - permission removed<br>";
    }
    
    echo "<br><a href='?'>← Back to check</a><br>";
}

echo "<hr>";
echo "<h3>🔧 Recommendations:</h3>";
echo "1. If permission is in database but not in session, use 'Force Update Session'<br>";
echo "2. If permission is in session but should be removed, log out and log back in<br>";
echo "3. Clear browser cache if menu still shows<br>";
echo "4. Check if the plugin code ignores permissions<br>";
?> 