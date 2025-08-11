<?php
/**
 * Check current user permissions
 */

// Include GLPI
include ('../../../inc/includes.php');

echo "<h2>🔍 Check User Permissions</h2>";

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
    
    echo "<h3>🔑 All Profile Rights:</h3>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Right</th><th>Value</th><th>Description</th></tr>";
    
    foreach ($_SESSION['glpiactiveprofile'] as $right => $value) {
        if (is_numeric($value)) {
            $description = "";
            switch ($right) {
                case 'plugin_itstats':
                    $description = "IT Statistics Plugin Access";
                    break;
                case 'profile':
                    $description = "Profile Management";
                    break;
                case 'user':
                    $description = "User Management";
                    break;
                case 'ticket':
                    $description = "Ticket Management";
                    break;
                case 'computer':
                    $description = "Computer Management";
                    break;
                default:
                    $description = "Other Right";
            }
            echo "<tr><td>$right</td><td>$value</td><td>$description</td></tr>";
        }
    }
    echo "</table>";
} else {
    echo "❌ No active profile found<br>";
}

// Check database for profile rights
echo "<h3>🗄️ Database Profile Rights:</h3>";
global $DB;

$query = "SELECT pr.name, pr.rights, p.name as profile_name 
          FROM glpi_profilerights pr 
          JOIN glpi_profiles p ON pr.profiles_id = p.id 
          WHERE p.id = " . $_SESSION['glpiactiveprofile']['id'] . "
          ORDER BY pr.name";

$result = $DB->query($query);

if ($result) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Right Name</th><th>Value</th><th>Profile</th></tr>";
    
    while ($row = $DB->fetchAssoc($result)) {
        echo "<tr><td>" . $row['name'] . "</td><td>" . $row['rights'] . "</td><td>" . $row['profile_name'] . "</td></tr>";
    }
    echo "</table>";
} else {
    echo "❌ Error querying database<br>";
}

// Check what menus this profile can see
echo "<h3>📱 Available Menus for this Profile:</h3>";
$interfaces = ['assets', 'helpdesk', 'tools', 'management', 'config', 'setup'];

foreach ($interfaces as $interface) {
    echo "📱 Interface '$interface': ";
    
    // Check if this profile has access to this interface
    $hasAccess = false;
    
    // Check specific rights for each interface
    switch ($interface) {
        case 'helpdesk':
            $hasAccess = isset($_SESSION['glpiactiveprofile']['ticket']) && $_SESSION['glpiactiveprofile']['ticket'] > 0;
            break;
        case 'assets':
            $hasAccess = isset($_SESSION['glpiactiveprofile']['computer']) && $_SESSION['glpiactiveprofile']['computer'] > 0;
            break;
        case 'tools':
            $hasAccess = isset($_SESSION['glpiactiveprofile']['profile']) && $_SESSION['glpiactiveprofile']['profile'] > 0;
            break;
        case 'management':
            $hasAccess = isset($_SESSION['glpiactiveprofile']['user']) && $_SESSION['glpiactiveprofile']['user'] > 0;
            break;
        case 'config':
        case 'setup':
            $hasAccess = isset($_SESSION['glpiactiveprofile']['config']) && $_SESSION['glpiactiveprofile']['config'] > 0;
            break;
    }
    
    echo $hasAccess ? "✅ Access" : "❌ No Access";
    echo "<br>";
}

echo "<hr>";
echo "<h3>🔧 Recommendations:</h3>";
echo "1. Check if the profile has the right permissions<br>";
echo "2. Verify interface access<br>";
echo "3. Check if plugin permissions are set<br>";
?> 