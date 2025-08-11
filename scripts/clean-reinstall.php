<?php
// This script should be accessed through the web interface
// Access it via: http://localhost/glpi/plugins/itstats/scripts/clean-reinstall.php

// Include GLPI
include_once('../../../inc/includes.php');

// Check if we're logged in
if (!Session::getLoginUserID()) {
   echo "<p style='color: red;'>Please log in to GLPI first</p>";
   echo "<p><a href='../../../index.php'>Go to GLPI login</a></p>";
   exit;
}

echo "<h1>ITStats Plugin - Clean Reinstall</h1>";

// Get current user info
$user_id = Session::getLoginUserID();
$profile_id = $_SESSION['glpiactiveprofile']['id'];

echo "<h2>Current User:</h2>";
echo "<p><strong>User ID:</strong> $user_id</p>";
echo "<p><strong>Profile ID:</strong> $profile_id</p>";

// Step 1: Clean up plugin permissions
echo "<h2>Step 1: Cleaning Plugin Permissions</h2>";

try {
   global $DB;
   
   // Remove all plugin permissions from database
   $profileRight = new ProfileRight();
   $rights = ['plugin_itstats', 'plugin_itstats_config', 'plugin_itstats_export'];
   
   foreach ($rights as $right) {
      $profileRight->deleteByCriteria(['name' => $right]);
      echo "<p style='color: green;'>✅ Removed permission: $right</p>";
   }
   
   // Remove from session
   foreach ($rights as $right) {
      if (isset($_SESSION['glpiactiveprofile'][$right])) {
         unset($_SESSION['glpiactiveprofile'][$right]);
      }
   }
   echo "<p style='color: green;'>✅ Cleaned session permissions</p>";
   
} catch (Exception $e) {
   echo "<p style='color: red;'>❌ Error cleaning permissions: " . $e->getMessage() . "</p>";
}

// Step 2: Drop plugin tables
echo "<h2>Step 2: Dropping Plugin Tables</h2>";

try {
   global $DB;
   
   // Drop SLA delays table
   $query = "DROP TABLE IF EXISTS `glpi_plugin_itstats_sla_delays`";
   $DB->query($query);
   echo "<p style='color: green;'>✅ Dropped glpi_plugin_itstats_sla_delays table</p>";
   
   // Drop any other plugin tables if they exist
   $tables = ['glpi_plugin_itstats_profiles', 'glpi_plugin_itstats_ticket_subtypes'];
   foreach ($tables as $table) {
      $query = "DROP TABLE IF EXISTS `$table`";
      $DB->query($query);
      echo "<p style='color: green;'>✅ Dropped $table table (if existed)</p>";
   }
   
} catch (Exception $e) {
   echo "<p style='color: red;'>❌ Error dropping tables: " . $e->getMessage() . "</p>";
}

// Step 3: Remove plugin from GLPI plugins table
echo "<h2>Step 3: Removing Plugin from GLPI</h2>";

try {
   global $DB;
   
   // Remove plugin from glpi_plugins table
   $query = "DELETE FROM `glpi_plugins` WHERE `directory` = 'itstats'";
   $DB->query($query);
   echo "<p style='color: green;'>✅ Removed plugin from glpi_plugins table</p>";
   
} catch (Exception $e) {
   echo "<p style='color: red;'>❌ Error removing from plugins table: " . $e->getMessage() . "</p>";
}

// Step 4: Clear any cached data
echo "<h2>Step 4: Clearing Cache</h2>";

if (function_exists('opcache_reset')) {
   opcache_reset();
   echo "<p style='color: green;'>✅ OPcache cleared</p>";
} else {
   echo "<p style='color: orange;'>⚠️ OPcache not available</p>";
}

echo "<h2>Cleanup Complete!</h2>";
echo "<p style='color: green;'>✅ Plugin has been completely removed from GLPI</p>";

echo "<h2>Next Steps:</h2>";
echo "<p>1. <a href='" . $CFG_GLPI['root_doc'] . "/index.php'>Go back to GLPI</a></p>";
echo "<p>2. Go to <strong>Setup → Plugins</strong></p>";
echo "<p>3. You should see 'IT Team Statistics' in the list of available plugins</p>";
echo "<p>4. Click <strong>Install</strong> to reinstall the plugin</p>";
echo "<p>5. After installation, go to <strong>Setup → Users → Profiles</strong></p>";
echo "<p>6. Edit your profile and check if the 'IT Statistics' tab appears</p>";

echo "<p><a href='../../../index.php'>Back to GLPI</a></p>";
?> 