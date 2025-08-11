<?php
// This script should be accessed through the web interface
// Access it via: http://localhost/glpi/plugins/itstats/scripts/check-plugin-location.php

// Include GLPI
include_once('../../../inc/includes.php');

// Check if we're logged in
if (!Session::getLoginUserID()) {
   echo "<p style='color: red;'>Please log in to GLPI first</p>";
   echo "<p><a href='../../../index.php'>Go to GLPI login</a></p>";
   exit;
}

echo "<h1>ITStats Plugin - Check Plugin Location</h1>";

// Get current user info
$user_id = Session::getLoginUserID();
$profile_id = $_SESSION['glpiactiveprofile']['id'];

echo "<h2>Current User:</h2>";
echo "<p><strong>User ID:</strong> $user_id</p>";
echo "<p><strong>Profile ID:</strong> $profile_id</p>";

// Check plugin permissions
echo "<h2>Plugin Permissions Check:</h2>";
$plugin_rights = ProfileRight::getProfileRights($profile_id, ['plugin_itstats']);
echo "<p><strong>Plugin permissions:</strong> " . ($plugin_rights['plugin_itstats'] ?? 'None') . "</p>";

if (Session::haveRight("plugin_itstats", READ)) {
   echo "<p style='color: green;'>✅ User can access IT Statistics</p>";
} else {
   echo "<p style='color: red;'>❌ User cannot access IT Statistics</p>";
}

// Check where the plugin is registered in menus
echo "<h2>Menu Registration Check:</h2>";
global $PLUGIN_HOOKS;

if (isset($PLUGIN_HOOKS['menu_toadd']['itstats'])) {
   echo "<p style='color: green;'>✅ Plugin is registered in menu_toadd</p>";
   echo "<p><strong>Menu location:</strong> " . print_r($PLUGIN_HOOKS['menu_toadd']['itstats'], true) . "</p>";
   
   foreach ($PLUGIN_HOOKS['menu_toadd']['itstats'] as $menu_type => $menu_class) {
      echo "<p><strong>Menu type:</strong> $menu_type</p>";
      echo "<p><strong>Menu class:</strong> $menu_class</p>";
      
      // Translate menu type to French
      $menu_names = [
         'assets' => 'Parc',
         'tools' => 'Outils',
         'helpdesk' => 'Assistance',
         'management' => 'Gestion',
         'config' => 'Configuration',
         'setup' => 'Configuration'
      ];
      
      $menu_name = $menu_names[$menu_type] ?? $menu_type;
      echo "<p style='color: blue;'>📍 Plugin should appear in: <strong>$menu_name</strong></p>";
   }
} else {
   echo "<p style='color: red;'>❌ Plugin is NOT registered in menu_toadd</p>";
}

// Check if the menu class exists
echo "<h2>Menu Class Check:</h2>";
try {
   include_once(PLUGIN_ITSTATS_DIR . "/inc/menu.class.php");
   
   if (class_exists('PluginItstatsMenu')) {
      echo "<p style='color: green;'>✅ PluginItstatsMenu class exists</p>";
      
      // Test the menu class
      $menu = new PluginItstatsMenu();
      echo "<p style='color: green;'>✅ PluginItstatsMenu class can be instantiated</p>";
      
   } else {
      echo "<p style='color: red;'>❌ PluginItstatsMenu class does NOT exist</p>";
   }
} catch (Exception $e) {
   echo "<p style='color: red;'>❌ Error loading menu class: " . $e->getMessage() . "</p>";
}

// Check all available menu types in GLPI
echo "<h2>Available Menu Types in GLPI:</h2>";
if (isset($PLUGIN_HOOKS['menu_toadd'])) {
   foreach ($PLUGIN_HOOKS['menu_toadd'] as $plugin => $menus) {
      if ($plugin !== 'itstats') {
         echo "<p><strong>$plugin:</strong> " . print_r($menus, true) . "</p>";
      }
   }
}

// Test direct access to the plugin
echo "<h2>Direct Access Test:</h2>";
$plugin_url = $CFG_GLPI['root_doc'] . "/plugins/itstats/front/stats.php";
echo "<p><a href='$plugin_url' target='_blank'>Click here to test direct access to IT Statistics</a></p>";

// Check if plugin is in Tools menu
echo "<h2>Tools Menu Check:</h2>";
$tools_url = $CFG_GLPI['root_doc'] . "/front/tools.php";
echo "<p><a href='$tools_url' target='_blank'>Click here to check Tools menu</a></p>";

// Check if plugin is in Assets menu
echo "<h2>Assets Menu Check:</h2>";
$assets_url = $CFG_GLPI['root_doc'] . "/front/assets.php";
echo "<p><a href='$assets_url' target='_blank'>Click here to check Assets menu</a></p>";

echo "<h2>Instructions:</h2>";
echo "<p>1. Check the menu type above to see where the plugin should appear</p>";
echo "<p>2. Click the links above to check different menus</p>";
echo "<p>3. Look for 'IT Statistics' in the appropriate menu</p>";

echo "<p><a href='../../../index.php'>Back to GLPI</a></p>";
?> 