<?php
// This script should be accessed through the web interface
// Access it via: http://localhost/glpi/plugins/itstats/scripts/fix-profile-permissions.php

// Include GLPI
include_once('../../../inc/includes.php');

// Check if we're logged in
if (!Session::getLoginUserID()) {
   echo "<p style='color: red;'>Please log in to GLPI first</p>";
   echo "<p><a href='../../../index.php'>Go to GLPI login</a></p>";
   exit;
}

echo "<h1>ITStats Plugin - Fix Profile Permissions</h1>";

// Get current user info
$user_id = Session::getLoginUserID();
$profile_id = $_SESSION['glpiactiveprofile']['id'];

echo "<h2>Current User:</h2>";
echo "<p><strong>User ID:</strong> $user_id</p>";
echo "<p><strong>Profile ID:</strong> $profile_id</p>";

// Check current profile permissions
$current_rights = ProfileRight::getProfileRights($profile_id, ['profile']);
echo "<p><strong>Current profile permissions:</strong> " . ($current_rights['profile'] ?? 'None') . "</p>";

// Fix profile permissions
echo "<h2>Fixing Profile Permissions:</h2>";

try {
   // Give full profile permissions (READ + UPDATE + CREATE + PURGE)
   $new_profile_rights = READ + UPDATE + CREATE + PURGE;
   
   if (isset($current_rights['profile'])) {
      // Update existing rights
      ProfileRight::updateProfileRights($profile_id, ['profile' => $new_profile_rights]);
      echo "<p style='color: green;'>✅ Updated profile permissions to: $new_profile_rights</p>";
   } else {
      // Add new rights
      ProfileRight::addProfileRights(['profile' => $new_profile_rights], $profile_id);
      echo "<p style='color: green;'>✅ Added profile permissions: $new_profile_rights</p>";
   }
   
   // Update session
   $_SESSION['glpiactiveprofile']['profile'] = $new_profile_rights;
   
   echo "<p style='color: green;'>✅ Profile permissions fixed successfully!</p>";
   echo "<p style='color: green;'>✅ Session updated</p>";
   
   // Verify the fix
   echo "<h2>Verification:</h2>";
   $updated_rights = ProfileRight::getProfileRights($profile_id, ['profile']);
   echo "<p><strong>Updated profile permissions:</strong> " . ($updated_rights['profile'] ?? 'None') . "</p>";
   
   if (Session::haveRight("profile", READ)) {
      echo "<p style='color: green;'>✅ User can now READ profiles</p>";
   } else {
      echo "<p style='color: red;'>❌ User still cannot READ profiles</p>";
   }
   
   if (Session::haveRight("profile", UPDATE)) {
      echo "<p style='color: green;'>✅ User can now UPDATE profiles</p>";
   } else {
      echo "<p style='color: red;'>❌ User still cannot UPDATE profiles</p>";
   }
   
   echo "<h2>Next Steps:</h2>";
   echo "<p>1. <a href='../../../index.php'>Go back to GLPI</a></p>";
   echo "<p>2. Check if the 'Profiles' menu appears in Setup → Users</p>";
   echo "<p>3. If it appears, you can now configure plugin permissions</p>";
   
} catch (Exception $e) {
   echo "<p style='color: red;'>❌ Error fixing permissions: " . $e->getMessage() . "</p>";
}

echo "<p><a href='../../../index.php'>Back to GLPI</a></p>";
?> 