<?php
/**
 * Debug script to check menu visibility for post_only users
 */

// Include GLPI
include ('../../../inc/includes.php');

echo "<h2>🔍 Debug Menu Visibility for post_only</h2>";

// Check if user is logged in
if (!Session::getLoginUserID()) {
    echo "❌ No user logged in<br>";
    exit;
}

echo "✅ User logged in: " . Session::getLoginUserID() . "<br>";
echo "👤 User name: " . $_SESSION['glpiname'] . "<br>";

// Check current profile
if (isset($_SESSION['glpiactiveprofile'])) {
    echo "📋 Current profile: " . $_SESSION['glpiactiveprofile']['name'] . " (ID: " . $_SESSION['glpiactiveprofile']['id'] . ")<br>";
    echo "🔧 Interface: " . $_SESSION['glpiactiveprofile']['interface'] . "<br>";
} else {
    echo "❌ No active profile found<br>";
}

// Check what menus are available for this profile
echo "<h3>📋 Available Menus for this Profile:</h3>";

// Check GLPI's menu system
$menu = new PluginItstatsMenu();
$menuContent = $menu->getMenuContent();

echo "<h4>Plugin Menu Content:</h4>";
echo "<pre>";
print_r($menuContent);
echo "</pre>";

// Check GLPI's menu hooks
echo "<h4>GLPI Menu Hooks:</h4>";
global $PLUGIN_HOOKS;
if (isset($PLUGIN_HOOKS['menu_toadd'])) {
    foreach ($PLUGIN_HOOKS['menu_toadd'] as $plugin => $menus) {
        if (strpos($plugin, 'itstats') !== false) {
            echo "🔗 Plugin: $plugin<br>";
            echo "<pre>";
            print_r($menus);
            echo "</pre>";
        }
    }
} else {
    echo "❌ No menu_toadd hooks found<br>";
}

// Check if plugin is active
echo "<h4>Plugin Status:</h4>";
$plugin = new Plugin();
if ($plugin->isActivated('itstats')) {
    echo "✅ Plugin itstats is ACTIVE<br>";
} else {
    echo "❌ Plugin itstats is NOT ACTIVE<br>";
}

// Check user rights
echo "<h4>User Rights:</h4>";
if (isset($_SESSION['glpiactiveprofile'])) {
    foreach ($_SESSION['glpiactiveprofile'] as $right => $value) {
        if (strpos($right, 'itstats') !== false || strpos($right, 'plugin') !== false) {
            echo "🔑 Right: $right = $value<br>";
        }
    }
}

// Check what interface menus are available
echo "<h4>Interface Menu Availability:</h4>";
$interfaces = ['assets', 'helpdesk', 'tools', 'management', 'config', 'setup'];
foreach ($interfaces as $interface) {
    echo "📱 Interface '$interface': ";
    if (isset($PLUGIN_HOOKS['menu_toadd'])) {
        $found = false;
        foreach ($PLUGIN_HOOKS['menu_toadd'] as $plugin => $menus) {
            if (isset($menus[$interface])) {
                $found = true;
                break;
            }
        }
        echo $found ? "✅ Available" : "❌ Not available";
    } else {
        echo "❌ No hooks";
    }
    echo "<br>";
}

// Test direct menu generation
echo "<h4>Direct Menu Test:</h4>";
try {
    $testMenu = new PluginItstatsMenu();
    $content = $testMenu->getMenuContent();
    echo "✅ Menu class works<br>";
    echo "📋 Menu title: " . ($content['title'] ?? 'NOT SET') . "<br>";
    echo "🔗 Menu page: " . ($content['page'] ?? 'NOT SET') . "<br>";
} catch (Exception $e) {
    echo "❌ Menu class error: " . $e->getMessage() . "<br>";
}

echo "<hr>";
echo "<h3>🔧 Recommendations:</h3>";
echo "1. Check if the plugin is properly activated<br>";
echo "2. Clear browser cache and GLPI cache<br>";
echo "3. Check if post_only profile has access to any menus<br>";
echo "4. Verify GLPI version compatibility<br>";
?> 