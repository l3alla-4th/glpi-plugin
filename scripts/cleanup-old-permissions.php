<?php
// This script should be accessed through the web interface
// Access it via: http://localhost/glpi/plugins/itstats/scripts/cleanup-old-permissions.php

// Include GLPI
include_once('../../../inc/includes.php');

// Check if we're logged in
if (!Session::getLoginUserID()) {
   echo "<p style='color: red;'>Please log in to GLPI first</p>";
   echo "<p><a href='../../../index.php'>Go to GLPI login</a></p>";
   exit;
}

echo "<h1>ITStats Plugin - Cleanup Old Permissions</h1>";

// Get current user info
$user_id = Session::getLoginUserID();
$profile_id = $_SESSION['glpiactiveprofile']['id'];

echo "<h2>Current User:</h2>";
echo "<p><strong>User ID:</strong> $user_id</p>";
echo "<p><strong>Profile ID:</strong> $profile_id</p>";

// Clean up old permissions
echo "<h2>Cleaning Up Old Permissions:</h2>";

try {
   global $DB;
   
   // Remove old plugin permissions
   $old_rights = ['plugin_itstats_config', 'plugin_itstats_export'];
   $profileRight = new ProfileRight();
   
   foreach ($old_rights as $right) {
      $profileRight->deleteByCriteria(['name' => $right]);
      echo "<p style='color: green;'>✅ Removed old permission: $right</p>";
   }
   
   // Ensure plugin_itstats permission exists with full rights
   $current_rights = ProfileRight::getProfileRights($profile_id, ['plugin_itstats']);
   $new_rights = READ + UPDATE + CREATE + PURGE;
   
   if (isset($current_rights['plugin_itstats'])) {
      // Update existing rights
      ProfileRight::updateProfileRights($profile_id, ['plugin_itstats' => $new_rights]);
      echo "<p style='color: green;'>✅ Updated plugin_itstats permissions to: $new_rights</p>";
   } else {
      // Add new rights
      ProfileRight::addProfileRights(['plugin_itstats' => $new_rights], $profile_id);
      echo "<p style='color: green;'>✅ Added plugin_itstats permissions: $new_rights</p>";
   }
   
   // Update session
   $_SESSION['glpiactiveprofile']['plugin_itstats'] = $new_rights;
   
   // Remove old permissions from session
   unset($_SESSION['glpiactiveprofile']['plugin_itstats_config']);
   unset($_SESSION['glpiactiveprofile']['plugin_itstats_export']);
   
   echo "<p style='color: green;'>✅ Cleanup completed successfully!</p>";
   echo "<p style='color: green;'>✅ Session updated</p>";
   
   // Verify the cleanup
   echo "<h2>Verification:</h2>";
   $updated_rights = ProfileRight::getProfileRights($profile_id, ['plugin_itstats']);
   echo "<p><strong>Current plugin_itstats permissions:</strong> " . ($updated_rights['plugin_itstats'] ?? 'None') . "</p>";
   
   if (Session::haveRight("plugin_itstats", READ)) {
      echo "<p style='color: green;'>✅ User can access IT Statistics</p>";
   } else {
      echo "<p style='color: red;'>❌ User cannot access IT Statistics</p>";
   }
   
   if (Session::haveRight("plugin_itstats", UPDATE)) {
      echo "<p style='color: green;'>✅ User can configure IT Statistics</p>";
   } else {
      echo "<p style='color: red;'>❌ User cannot configure IT Statistics</p>";
   }
   
   echo "<h2>Next Steps:</h2>";
   echo "<p>1. <a href='../../../index.php'>Go back to GLPI</a></p>";
   echo "<p>2. Test the IT Statistics plugin</p>";
   echo "<p>3. All functionality is now controlled by a single permission</p>";
   
} catch (Exception $e) {
   echo "<p style='color: red;'>❌ Error during cleanup: " . $e->getMessage() . "</p>";
}

echo "<p><a href='../../../index.php'>Back to GLPI</a></p>";
?> 