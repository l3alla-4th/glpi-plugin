<?php
// This script should be accessed through the web interface
// Access it via: http://localhost/glpi/plugins/itstats/scripts/test-new-button.php

// Include GLPI
include_once('../../../inc/includes.php');

// Check if we're logged in
if (!Session::getLoginUserID()) {
   echo "<p style='color: red;'>Please log in to GLPI first</p>";
   echo "<p><a href='../../../index.php'>Go to GLPI login</a></p>";
   exit;
}

echo "<h1>ITStats Plugin - Test New Save Button</h1>";

// Get current user info
$user_id = Session::getLoginUserID();
$profile_id = $_SESSION['glpiactiveprofile']['id'];

echo "<h2>Current User:</h2>";
echo "<p><strong>User ID:</strong> $user_id</p>";
echo "<p><strong>Profile ID:</strong> $profile_id</p>";

// Test the new form generation
echo "<h2>New Form Test:</h2>";

try {
   include_once(PLUGIN_ITSTATS_DIR . "/inc/profile.class.php");
   
   $test_profile = new Profile();
   $test_profile->getFromDB($profile_id);
   
   $itstats_profile = new PluginItstatsProfile();
   
   // Test if the form can be generated
   ob_start();
   $itstats_profile->showForm($profile_id);
   $form_output = ob_get_clean();
   
   echo "<h3>Generated Form:</h3>";
   echo "<div style='border: 1px solid #ccc; padding: 10px; background: #f9f9f9; max-height: 400px; overflow-y: auto;'>";
   echo htmlspecialchars($form_output);
   echo "</div>";
   
   // Check for specific elements
   echo "<h3>Form Analysis:</h3>";
   
   if (strpos($form_output, 'form method="post"') !== false) {
      echo "<p style='color: green;'>✅ Form tag is present</p>";
   } else {
      echo "<p style='color: red;'>❌ Form tag is NOT present</p>";
   }
   
   if (strpos($form_output, 'Save IT Statistics Permissions') !== false) {
      echo "<p style='color: green;'>✅ New save button text is present</p>";
   } else {
      echo "<p style='color: red;'>❌ New save button text is NOT present</p>";
   }
   
   if (strpos($form_output, '_profile[plugin_itstats]') !== false) {
      echo "<p style='color: green;'>✅ Hidden field for plugin permissions is present</p>";
   } else {
      echo "<p style='color: red;'>❌ Hidden field for plugin permissions is NOT present</p>";
   }
   
   if (strpos($form_output, 'fas fa-save') !== false) {
      echo "<p style='color: green;'>✅ Save icon is present</p>";
   } else {
      echo "<p style='color: red;'>❌ Save icon is NOT present</p>";
   }
   
   if (strpos($form_output, 'btn btn-primary') !== false) {
      echo "<p style='color: green;'>✅ Button has correct CSS class</p>";
   } else {
      echo "<p style='color: red;'>❌ Button does NOT have correct CSS class</p>";
   }
   
} catch (Exception $e) {
   echo "<p style='color: red;'>❌ Error testing form: " . $e->getMessage() . "</p>";
}

// Test the hook functionality
echo "<h2>Hook Test:</h2>";

try {
   // Simulate POST data
   $_POST['_profile']['plugin_itstats'] = '1';
   $_POST['id'] = $profile_id;
   
   // Call the hook manually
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

echo "<h2>Next Steps:</h2>";
echo "<p>1. <a href='" . $CFG_GLPI['root_doc'] . "/front/profile.php?id=$profile_id'>Go to Profile page</a></p>";
echo "<p>2. Click on the 'IT Statistics' tab</p>";
echo "<p>3. You should see the new save button with icon and better styling</p>";
echo "<p>4. Click the save button to test if it works</p>";

echo "<p><a href='../../../index.php'>Back to GLPI</a></p>";
?> 