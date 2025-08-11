<?php
// This script should be accessed through the web interface
// Access it via: http://localhost/glpi/plugins/itstats/scripts/test-save-button.php

// Include GLPI
include_once('../../../inc/includes.php');

// Check if we're logged in
if (!Session::getLoginUserID()) {
   echo "<p style='color: red;'>Please log in to GLPI first</p>";
   echo "<p><a href='../../../index.php'>Go to GLPI login</a></p>";
   exit;
}

echo "<h1>ITStats Plugin - Test Save Button</h1>";

// Get current user info
$user_id = Session::getLoginUserID();
$profile_id = $_SESSION['glpiactiveprofile']['id'];

echo "<h2>Current User:</h2>";
echo "<p><strong>User ID:</strong> $user_id</p>";
echo "<p><strong>Profile ID:</strong> $profile_id</p>";

// Check current permissions
echo "<h2>Current Permissions:</h2>";
$current_rights = ProfileRight::getProfileRights($profile_id, ['plugin_itstats']);
echo "<p><strong>Current plugin_itstats permissions:</strong> " . ($current_rights['plugin_itstats'] ?? 'None') . "</p>";

// Create a simple test form
echo "<h2>Test Form:</h2>";
echo "<form method='post' action='" . $CFG_GLPI['root_doc'] . "/front/profile.php'>";
echo "<input type='hidden' name='id' value='$profile_id'>";
echo "<input type='hidden' name='_profile[plugin_itstats]' value='on'>";
echo "<input type='hidden' name='_profile[plugin_itstats_w]' value='on'>";
echo "<input type='hidden' name='_profile[plugin_itstats_c]' value='on'>";
echo "<input type='hidden' name='_profile[plugin_itstats_d]' value='on'>";
echo "<input type='hidden' name='update' value='1'>";
echo "<button type='submit' style='background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; margin: 10px;'>Test Save Permissions</button>";
echo "</form>";

// Create a form to remove permissions
echo "<form method='post' action='" . $CFG_GLPI['root_doc'] . "/front/profile.php'>";
echo "<input type='hidden' name='id' value='$profile_id'>";
echo "<input type='hidden' name='update' value='1'>";
echo "<button type='submit' style='background: #dc3545; color: white; padding: 10px 20px; border: none; border-radius: 5px; margin: 10px;'>Remove Permissions</button>";
echo "</form>";

// Check if the hook is working
echo "<h2>Hook Test:</h2>";

// Simulate POST data
$_POST['_profile']['plugin_itstats'] = 'on';
$_POST['_profile']['plugin_itstats_w'] = 'on';
$_POST['_profile']['plugin_itstats_c'] = 'on';
$_POST['_profile']['plugin_itstats_d'] = 'on';

// Test the hook manually
try {
   include_once(PLUGIN_ITSTATS_DIR . "/inc/profile.class.php");
   $test_profile = new Profile();
   $test_profile->getFromDB($profile_id);
   
   echo "<p>Testing postUpdateProfile hook...</p>";
   PluginItstatsProfile::postUpdateProfile($test_profile);
   
   // Check if permissions were updated
   $updated_rights = ProfileRight::getProfileRights($profile_id, ['plugin_itstats']);
   echo "<p><strong>Updated permissions:</strong> " . ($updated_rights['plugin_itstats'] ?? 'None') . "</p>";
   
   if (($updated_rights['plugin_itstats'] ?? 0) > 0) {
      echo "<p style='color: green;'>✅ Hook is working! Permissions were updated.</p>";
   } else {
      echo "<p style='color: red;'>❌ Hook is not working. Permissions were not updated.</p>";
   }
   
} catch (Exception $e) {
   echo "<p style='color: red;'>❌ Error testing hook: " . $e->getMessage() . "</p>";
}

echo "<h2>Instructions:</h2>";
echo "<p>1. Click the 'Test Save Permissions' button to test if the save works</p>";
echo "<p>2. Check if you see a success message</p>";
echo "<p>3. If it doesn't work, run the debug script: <a href='debug-save-button.php'>Debug Save Button</a></p>";

echo "<p><a href='../../../index.php'>Back to GLPI</a></p>";
?> 