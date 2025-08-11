<?php
// This script should be accessed through the web interface
// Access it via: http://localhost/glpi/plugins/itstats/scripts/debug-save-button.php

// Include GLPI
include_once('../../../inc/includes.php');

// Check if we're logged in
if (!Session::getLoginUserID()) {
   echo "<p style='color: red;'>Please log in to GLPI first</p>";
   echo "<p><a href='../../../index.php'>Go to GLPI login</a></p>";
   exit;
}

echo "<h1>ITStats Plugin - Debug Save Button</h1>";

// Get current user info
$user_id = Session::getLoginUserID();
$profile_id = $_SESSION['glpiactiveprofile']['id'];

echo "<h2>Current User:</h2>";
echo "<p><strong>User ID:</strong> $user_id</p>";
echo "<p><strong>Profile ID:</strong> $profile_id</p>";

// Check if user has profile permissions
echo "<h2>Profile Permissions Check:</h2>";
$profile_rights = ProfileRight::getProfileRights($profile_id, ['profile']);
echo "<p><strong>Profile permissions:</strong> " . ($profile_rights['profile'] ?? 'None') . "</p>";

if (Session::haveRight("profile", READ)) {
   echo "<p style='color: green;'>✅ User can READ profiles</p>";
} else {
   echo "<p style='color: red;'>❌ User cannot READ profiles</p>";
}

if (Session::haveRight("profile", UPDATE)) {
   echo "<p style='color: green;'>✅ User can UPDATE profiles</p>";
} else {
   echo "<p style='color: red;'>❌ User cannot UPDATE profiles</p>";
}

// Check plugin permissions
echo "<h2>Plugin Permissions Check:</h2>";
$plugin_rights = ProfileRight::getProfileRights($profile_id, ['plugin_itstats']);
echo "<p><strong>Plugin permissions:</strong> " . ($plugin_rights['plugin_itstats'] ?? 'None') . "</p>";

// Test the form generation
echo "<h2>Form Generation Test:</h2>";

try {
   // Create a test profile instance
   $test_profile = new Profile();
   $test_profile->getFromDB($profile_id);
   
   echo "<p><strong>Profile name:</strong> " . $test_profile->getField('name') . "</p>";
   echo "<p><strong>Form URL:</strong> " . $test_profile->getFormURL() . "</p>";
   
   // Test the PluginItstatsProfile class
   include_once(PLUGIN_ITSTATS_DIR . "/inc/profile.class.php");
   $itstats_profile = new PluginItstatsProfile();
   
   echo "<p><strong>PluginItstatsProfile class loaded:</strong> ✅</p>";
   
   // Test getAllRights method
   $rights = $itstats_profile->getAllRights();
   echo "<p><strong>All rights:</strong> " . print_r($rights, true) . "</p>";
   
   // Test if the hook is registered
   echo "<h2>Hook Registration Check:</h2>";
   global $PLUGIN_HOOKS;
   
   if (isset($PLUGIN_HOOKS['post_item_update']['itstats'])) {
      echo "<p style='color: green;'>✅ post_item_update hook is registered</p>";
      echo "<p><strong>Hook callback:</strong> " . print_r($PLUGIN_HOOKS['post_item_update']['itstats'], true) . "</p>";
   } else {
      echo "<p style='color: red;'>❌ post_item_update hook is NOT registered</p>";
   }
   
   if (isset($PLUGIN_HOOKS['change_profile']['itstats'])) {
      echo "<p style='color: green;'>✅ change_profile hook is registered</p>";
   } else {
      echo "<p style='color: red;'>❌ change_profile hook is NOT registered</p>";
   }
   
   // Check if the class is registered
   if (isset($PLUGIN_HOOKS['register_class']['itstats'])) {
      echo "<p style='color: green;'>✅ PluginItstatsProfile class is registered</p>";
   } else {
      echo "<p style='color: red;'>❌ PluginItstatsProfile class is NOT registered</p>";
   }
   
} catch (Exception $e) {
   echo "<p style='color: red;'>❌ Error testing form generation: " . $e->getMessage() . "</p>";
}

// Test POST data simulation
echo "<h2>POST Data Simulation Test:</h2>";

// Simulate what the form would send
$_POST['_profile']['plugin_itstats'] = 'on';
$_POST['_profile']['plugin_itstats_w'] = 'on';
$_POST['_profile']['plugin_itstats_c'] = 'on';
$_POST['_profile']['plugin_itstats_d'] = 'on';

echo "<p><strong>Simulated POST data:</strong> " . print_r($_POST, true) . "</p>";

// Test the postUpdateProfile method
echo "<h2>postUpdateProfile Method Test:</h2>";

try {
   $test_profile = new Profile();
   $test_profile->getFromDB($profile_id);
   
   // Call the postUpdateProfile method
   PluginItstatsProfile::postUpdateProfile($test_profile);
   
   echo "<p style='color: green;'>✅ postUpdateProfile method executed successfully</p>";
   
   // Check if permissions were updated
   $updated_rights = ProfileRight::getProfileRights($profile_id, ['plugin_itstats']);
   echo "<p><strong>Updated plugin permissions:</strong> " . ($updated_rights['plugin_itstats'] ?? 'None') . "</p>";
   
} catch (Exception $e) {
   echo "<p style='color: red;'>❌ Error in postUpdateProfile: " . $e->getMessage() . "</p>";
}

// Check error logs
echo "<h2>Error Log Check:</h2>";
$log_file = ini_get('error_log');
if ($log_file && file_exists($log_file)) {
   echo "<p><strong>Error log file:</strong> $log_file</p>";
   $log_content = file_get_contents($log_file);
   if (strpos($log_content, 'ITStats Profile') !== false) {
      echo "<p style='color: green;'>✅ Found ITStats Profile log entries</p>";
      $lines = explode("\n", $log_content);
      $itstats_lines = array_filter($lines, function($line) {
         return strpos($line, 'ITStats Profile') !== false;
      });
      echo "<p><strong>Recent ITStats log entries:</strong></p>";
      echo "<pre>" . implode("\n", array_slice($itstats_lines, -5)) . "</pre>";
   } else {
      echo "<p style='color: orange;'>⚠️ No ITStats Profile log entries found</p>";
   }
} else {
   echo "<p style='color: orange;'>⚠️ Error log file not found or not configured</p>";
}

// Test direct form submission
echo "<h2>Direct Form Test:</h2>";
echo "<form method='post' action='" . $CFG_GLPI['root_doc'] . "/front/profile.php'>";
echo "<input type='hidden' name='id' value='$profile_id'>";
echo "<input type='hidden' name='_profile[plugin_itstats]' value='on'>";
echo "<input type='hidden' name='_profile[plugin_itstats_w]' value='on'>";
echo "<input type='hidden' name='_profile[plugin_itstats_c]' value='on'>";
echo "<input type='hidden' name='_profile[plugin_itstats_d]' value='on'>";
echo "<input type='hidden' name='update' value='1'>";
echo "<button type='submit' style='background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px;'>Test Direct Form Submission</button>";
echo "</form>";

echo "<h2>Next Steps:</h2>";
echo "<p>1. <a href='" . $CFG_GLPI['root_doc'] . "/front/profile.php?id=$profile_id'>Go to Profile page</a></p>";
echo "<p>2. Check if the IT Statistics tab appears</p>";
echo "<p>3. Try to save permissions and check for errors</p>";

echo "<p><a href='../../../index.php'>Back to GLPI</a></p>";
?> 