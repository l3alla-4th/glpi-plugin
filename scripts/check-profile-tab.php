<?php
/**
 * Check why profile tab is not showing up
 */

// Include GLPI
include ('../../../inc/includes.php');

echo "<h2>🔍 Check Profile Tab Registration</h2>";

// Check if user is admin
if (!Session::haveRight("profile", READ)) {
    echo "❌ You need admin rights to run this script<br>";
    exit;
}

// Check if plugin is active
echo "<h3>🔧 Plugin Status:</h3>";
$plugin = new Plugin();
if ($plugin->isActivated('itstats')) {
    echo "✅ Plugin itstats is ACTIVE<br>";
} else {
    echo "❌ Plugin itstats is NOT ACTIVE<br>";
    echo "Go to Administration → Plugins and activate it<br>";
    exit;
}

// Check if profile class exists
echo "<h3>📋 Profile Class Check:</h3>";
if (class_exists('PluginItstatsProfile')) {
    echo "✅ PluginItstatsProfile class exists<br>";
} else {
    echo "❌ PluginItstatsProfile class does NOT exist<br>";
    exit;
}

// Check if profile class methods exist
$profile = new PluginItstatsProfile();
if (method_exists($profile, 'getTabNameForItem')) {
    echo "✅ getTabNameForItem method exists<br>";
} else {
    echo "❌ getTabNameForItem method does NOT exist<br>";
}

if (method_exists($profile, 'displayTabContentForItem')) {
    echo "✅ displayTabContentForItem method exists<br>";
} else {
    echo "❌ displayTabContentForItem method does NOT exist<br>";
}

// Check GLPI hooks
echo "<h3>🔗 GLPI Hooks Check:</h3>";
global $PLUGIN_HOOKS;

if (isset($PLUGIN_HOOKS['register_class']['itstats'])) {
    echo "✅ register_class hook exists:<br>";
    echo "<pre>";
    print_r($PLUGIN_HOOKS['register_class']['itstats']);
    echo "</pre>";
} else {
    echo "❌ register_class hook does NOT exist<br>";
}

if (isset($PLUGIN_HOOKS['addtabon']['itstats'])) {
    echo "✅ addtabon hook exists:<br>";
    echo "<pre>";
    print_r($PLUGIN_HOOKS['addtabon']['itstats']);
    echo "</pre>";
} else {
    echo "❌ addtabon hook does NOT exist<br>";
}

// Test profile tab generation
echo "<h3>🧪 Test Profile Tab Generation:</h3>";
try {
    $testProfile = new Profile();
    $testProfile->getFromDB(1); // Get first profile
    
    $profileClass = new PluginItstatsProfile();
    $tabName = $profileClass->getTabNameForItem($testProfile);
    
    echo "✅ Tab name generated: '$tabName'<br>";
    
    if (!empty($tabName)) {
        echo "✅ Tab name is not empty - should show in interface<br>";
    } else {
        echo "❌ Tab name is empty - won't show in interface<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error testing profile tab: " . $e->getMessage() . "<br>";
}

// Check if plugin is properly loaded
echo "<h3>📦 Plugin Loading Check:</h3>";
$plugin_dir = GLPI_PLUGIN_DOC_DIR . '/itstats';
if (is_dir($plugin_dir)) {
    echo "✅ Plugin directory exists: $plugin_dir<br>";
} else {
    echo "❌ Plugin directory does NOT exist: $plugin_dir<br>";
}

$profile_file = $plugin_dir . '/inc/profile.class.php';
if (file_exists($profile_file)) {
    echo "✅ Profile class file exists: $profile_file<br>";
} else {
    echo "❌ Profile class file does NOT exist: $profile_file<br>";
}

echo "<hr>";
echo "<h3>🔧 Recommendations:</h3>";
echo "1. Make sure the plugin is activated in Administration → Plugins<br>";
echo "2. Clear browser cache and GLPI cache<br>";
echo "3. Restart Apache to reload plugins<br>";
echo "4. Check if there are any PHP errors in the logs<br>";
?> 