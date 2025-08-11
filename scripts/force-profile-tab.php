<?php
/**
 * Force profile tab to appear
 */

// Include GLPI
include ('../../../inc/includes.php');

echo "<h2>🔧 Force Profile Tab to Appear</h2>";

// Check if user is admin
if (!Session::haveRight("profile", UPDATE)) {
    echo "❌ You need admin rights to run this script<br>";
    exit;
}

// Force reload plugin hooks
echo "<h3>🔄 Reloading Plugin Hooks:</h3>";

// Clear any cached hooks
if (isset($PLUGIN_HOOKS)) {
    unset($PLUGIN_HOOKS);
}

// Force plugin initialization
$plugin = new Plugin();
$plugin->init();

echo "✅ Plugin hooks reloaded<br>";

// Check if hooks are now loaded
global $PLUGIN_HOOKS;

if (isset($PLUGIN_HOOKS['addtabon']['itstats'])) {
    echo "✅ addtabon hook is loaded:<br>";
    echo "<pre>";
    print_r($PLUGIN_HOOKS['addtabon']['itstats']);
    echo "</pre>";
} else {
    echo "❌ addtabon hook is still not loaded<br>";
}

// Test direct profile tab access
echo "<h3>🧪 Test Direct Profile Access:</h3>";

try {
    // Get a profile
    $profile = new Profile();
    $profile->getFromDB(1); // Get first profile
    
    echo "✅ Profile loaded: " . $profile->getField('name') . "<br>";
    
    // Test our profile class
    $profileClass = new PluginItstatsProfile();
    
    // Test tab name generation
    $tabName = $profileClass->getTabNameForItem($profile);
    echo "✅ Tab name: '$tabName'<br>";
    
    // Test tab content generation
    echo "✅ Testing tab content generation...<br>";
    ob_start();
    $profileClass->displayTabContentForItem($profile);
    $content = ob_get_clean();
    
    if (!empty($content)) {
        echo "✅ Tab content generated successfully<br>";
    } else {
        echo "❌ Tab content is empty<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

// Force cache clear
echo "<h3>🗑️ Clearing Cache:</h3>";

// Clear GLPI cache
$cache_dir = GLPI_CACHE_DIR;
if (is_dir($cache_dir)) {
    $files = glob($cache_dir . '/*');
    foreach ($files as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
    echo "✅ GLPI cache cleared<br>";
} else {
    echo "❌ GLPI cache directory not found<br>";
}

echo "<hr>";
echo "<h3>🔧 Next Steps:</h3>";
echo "1. Go to Administration → Profils<br>";
echo "2. Click on any profile (e.g., Self-Service)<br>";
echo "3. You should now see the 'IT Statistics' tab<br>";
echo "4. If not, try refreshing the page or clearing browser cache<br>";
?> 