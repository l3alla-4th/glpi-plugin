<?php
/**
 * Check if the plugin is properly registered in GLPI
 */

// Include GLPI
include ('../../../inc/includes.php');

echo "<h2>🔍 Check Plugin Registration</h2>";

// Check if plugin is in database
global $DB;

echo "<h3>📋 Plugin in Database:</h3>";
$query = "SELECT * FROM glpi_plugins WHERE directory = 'itstats'";
$result = $DB->query($query);

if ($result && $DB->numrows($result) > 0) {
    $plugin_data = $DB->fetchAssoc($result);
    echo "✅ Plugin found in database<br>";
    echo "Name: " . $plugin_data['name'] . "<br>";
    echo "State: " . $plugin_data['state'] . " (1=active, 0=inactive)<br>";
    echo "Version: " . $plugin_data['version'] . "<br>";
} else {
    echo "❌ Plugin NOT found in database<br>";
}

// Check if plugin is active
echo "<h3>🔧 Plugin Status:</h3>";
$plugin = new Plugin();
if ($plugin->isActivated('itstats')) {
    echo "✅ Plugin is ACTIVE<br>";
} else {
    echo "❌ Plugin is NOT ACTIVE<br>";
}

// Check if profile class is registered
echo "<h3>📋 Profile Class Registration:</h3>";
global $PLUGIN_HOOKS;

if (isset($PLUGIN_HOOKS['register_class']['itstats'])) {
    echo "✅ Plugin classes registered:<br>";
    echo "<pre>";
    print_r($PLUGIN_HOOKS['register_class']['itstats']);
    echo "</pre>";
} else {
    echo "❌ No classes registered for itstats plugin<br>";
}

// Check if profile tab is registered
echo "<h3>📋 Profile Tab Registration:</h3>";
if (isset($PLUGIN_HOOKS['addtabon']['itstats'])) {
    echo "✅ Profile tabs registered:<br>";
    echo "<pre>";
    print_r($PLUGIN_HOOKS['addtabon']['itstats']);
    echo "</pre>";
} else {
    echo "❌ No profile tabs registered for itstats plugin<br>";
}

// Check all hooks for itstats
echo "<h3>🔗 All Hooks for itstats:</h3>";
foreach ($PLUGIN_HOOKS as $hook_type => $plugins) {
    if (isset($plugins['itstats'])) {
        echo "📌 Hook '$hook_type':<br>";
        echo "<pre>";
        print_r($plugins['itstats']);
        echo "</pre>";
    }
}

echo "<hr>";
echo "<h3>🔧 Recommendations:</h3>";
echo "1. If plugin is not active, activate it in Administration → Plugins<br>";
echo "2. If profile tab is missing, check the profile.class.php file<br>";
echo "3. Clear GLPI cache after making changes<br>";
?> 