<?php
// This script should be accessed through the web interface
// Access it via: http://localhost/glpi/plugins/itstats/scripts/fix-save-button.php

// Include GLPI
include_once('../../../inc/includes.php');

// Check if we're logged in
if (!Session::getLoginUserID()) {
   echo "<p style='color: red;'>Please log in to GLPI first</p>";
   echo "<p><a href='../../../index.php'>Go to GLPI login</a></p>";
   exit;
}

echo "<h1>ITStats Plugin - Fix Save Button</h1>";

// Get current user info
$user_id = Session::getLoginUserID();
$profile_id = $_SESSION['glpiactiveprofile']['id'];

echo "<h2>Current User:</h2>";
echo "<p><strong>User ID:</strong> $user_id</p>";
echo "<p><strong>Profile ID:</strong> $profile_id</p>";

// Check profile permissions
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

if (Session::haveRight("profile", CREATE)) {
   echo "<p style='color: green;'>✅ User can CREATE profiles</p>";
} else {
   echo "<p style='color: red;'>❌ User cannot CREATE profiles</p>";
}

if (Session::haveRight("profile", PURGE)) {
   echo "<p style='color: green;'>✅ User can PURGE profiles</p>";
} else {
   echo "<p style='color: red;'>❌ User cannot PURGE profiles</p>";
}

// Fix profile permissions if needed
echo "<h2>Fixing Profile Permissions:</h2>";

try {
   // Give full profile permissions (READ + UPDATE + CREATE + PURGE)
   $new_profile_rights = READ + UPDATE + CREATE + PURGE;
   
   if (isset($profile_rights['profile'])) {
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
   
   echo "<p style='color: green;'>✅ Profile permissions fixed!</p>";
   
} catch (Exception $e) {
   echo "<p style='color: red;'>❌ Error fixing permissions: " . $e->getMessage() . "</p>";
}

// Test the form generation
echo "<h2>Testing Form Generation:</h2>";

try {
   include_once(PLUGIN_ITSTATS_DIR . "/inc/profile.class.php");
   
   $test_profile = new Profile();
   $test_profile->getFromDB($profile_id);
   
   $itstats_profile = new PluginItstatsProfile();
   
   // Test if the form can be generated
   ob_start();
   $itstats_profile->showForm($profile_id);
   $form_output = ob_get_clean();
   
   if (strpos($form_output, 'btn btn-primary') !== false) {
      echo "<p style='color: green;'>✅ Save button is present in form</p>";
   } else {
      echo "<p style='color: red;'>❌ Save button is NOT present in form</p>";
   }
   
   if (strpos($form_output, 'form method="post"') !== false) {
      echo "<p style='color: green;'>✅ Form tag is present</p>";
   } else {
      echo "<p style='color: red;'>❌ Form tag is NOT present</p>";
   }
   
} catch (Exception $e) {
   echo "<p style='color: red;'>❌ Error testing form: " . $e->getMessage() . "</p>";
}

echo "<h2>Next Steps:</h2>";
echo "<p>1. <a href='" . $CFG_GLPI['root_doc'] . "/front/profile.php?id=$profile_id'>Go to Profile page</a></p>";
echo "<p>2. Click on the 'IT Statistics' tab</p>";
echo "<p>3. Try to save permissions - the button should now be clickable</p>";

echo "<p><a href='../../../index.php'>Back to GLPI</a></p>";
?> 