<?php
// This script should be accessed through the web interface
// Access it via: http://localhost/glpi/plugins/itstats/scripts/test-form.php

// Include GLPI
include_once('../../../inc/includes.php');

// Check if we're logged in
if (!Session::getLoginUserID()) {
   echo "<p style='color: red;'>Please log in to GLPI first</p>";
   echo "<p><a href='../../../index.php'>Go to GLPI login</a></p>";
   exit;
}

echo "<h1>ITStats Plugin - Test Form</h1>";

// Get current user info
$user_id = Session::getLoginUserID();
$profile_id = $_SESSION['glpiactiveprofile']['id'];

echo "<h2>Current User:</h2>";
echo "<p><strong>User ID:</strong> $user_id</p>";
echo "<p><strong>Profile ID:</strong> $profile_id</p>";

// Test the form generation
echo "<h2>Form Test:</h2>";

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
   echo "<div style='border: 1px solid #ccc; padding: 10px; background: #f9f9f9;'>";
   echo htmlspecialchars($form_output);
   echo "</div>";
   
   // Check for specific elements
   echo "<h3>Form Analysis:</h3>";
   
   if (strpos($form_output, 'form method="post"') !== false) {
      echo "<p style='color: green;'>✅ Form tag is present</p>";
   } else {
      echo "<p style='color: red;'>❌ Form tag is NOT present</p>";
   }
   
   if (strpos($form_output, 'btn btn-primary') !== false) {
      echo "<p style='color: green;'>✅ Save button is present</p>";
   } else {
      echo "<p style='color: red;'>❌ Save button is NOT present</p>";
   }
   
   if (strpos($form_output, 'plugin_itstats') !== false) {
      echo "<p style='color: green;'>✅ Plugin permissions checkbox is present</p>";
   } else {
      echo "<p style='color: red;'>❌ Plugin permissions checkbox is NOT present</p>";
   }
   
   if (strpos($form_output, 'IT Statistics') !== false) {
      echo "<p style='color: green;'>✅ IT Statistics title is present</p>";
   } else {
      echo "<p style='color: red;'>❌ IT Statistics title is NOT present</p>";
   }
   
} catch (Exception $e) {
   echo "<p style='color: red;'>❌ Error testing form: " . $e->getMessage() . "</p>";
}

echo "<h2>Next Steps:</h2>";
echo "<p>1. <a href='" . $CFG_GLPI['root_doc'] . "/front/profile.php?id=$profile_id'>Go to Profile page</a></p>";
echo "<p>2. Click on the 'IT Statistics' tab</p>";
echo "<p>3. The form should now be properly generated with a working save button</p>";

echo "<p><a href='../../../index.php'>Back to GLPI</a></p>";
?> 