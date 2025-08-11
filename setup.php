<?php

if (!defined('GLPI_ROOT')) {
   die("Sorry. You can't access directly to this file");
}

define('PLUGIN_ITSTATS_VERSION', '1.0.0');

if (!defined("PLUGIN_ITSTATS_DIR")) {
   define("PLUGIN_ITSTATS_DIR", Plugin::getPhpDir("itstats"));
}

/**
 * Init the hooks of the plugins -Needed **/
function plugin_init_itstats() {
   global $PLUGIN_HOOKS, $CFG_GLPI;

   $PLUGIN_HOOKS['csrf_compliant']['itstats'] = true;

   // Register profile class for permissions management
   $PLUGIN_HOOKS['register_class']['itstats'] = [
      'PluginItstatsProfile' => 'PluginItstatsProfile',
      'PluginItstatsStats' => 'PluginItstatsStats'
   ];
   $PLUGIN_HOOKS['addtabon']['itstats'] = ['Profile' => 'PluginItstatsProfile'];
   $PLUGIN_HOOKS['post_item_update']['itstats'] = ['Profile' => 'PluginItstatsProfile::postUpdateProfile'];
   
   // Force profile tab registration
   if (!isset($PLUGIN_HOOKS['addtabon']['itstats'])) {
      $PLUGIN_HOOKS['addtabon']['itstats'] = ['Profile' => 'PluginItstatsProfile'];
   }

   // Display menu entry in all possible menus for all profiles - NO PERMISSION CHECK
   $PLUGIN_HOOKS['menu_toadd']['itstats'] = ['assets' => 'PluginItstatsMenu'];
   $PLUGIN_HOOKS['menu_toadd']['itstats_helpdesk'] = ['helpdesk' => 'PluginItstatsMenu'];
   $PLUGIN_HOOKS['menu_toadd']['itstats_tools'] = ['tools' => 'PluginItstatsMenu'];
   $PLUGIN_HOOKS['menu_toadd']['itstats_management'] = ['management' => 'PluginItstatsMenu'];
   $PLUGIN_HOOKS['menu_toadd']['itstats_config'] = ['config' => 'PluginItstatsMenu'];
   $PLUGIN_HOOKS['menu_toadd']['itstats_setup'] = ['setup' => 'PluginItstatsMenu'];
}

/**
 * Get the name and the version of the plugin - Needed **/
function plugin_version_itstats() {
   return [
      'name'           => 'IT Team Statistics',
      'version'        => PLUGIN_ITSTATS_VERSION,
      'author'         => 'IT Team',
      'license'        => 'GPLv2+',
      'homepage'       => '',
      'requirements'   => [
         'glpi' => [
            'min' => '10.0',
            'max' => '10.1'
         ]
      ]
   ];
}

function plugin_itstats_check_prerequisites() {
   return true;
}

function plugin_itstats_check_config($verbose = false) {
   return true;
}

/**
 * @return bool
 */
function plugin_itstats_install() {
   global $DB;
   
   include_once(PLUGIN_ITSTATS_DIR . "/inc/profile.class.php");
   
   try {
      // Create SLA delays table
      $query = "CREATE TABLE IF NOT EXISTS `glpi_plugin_itstats_sla_delays` (
         `id` int(11) NOT NULL AUTO_INCREMENT,
         `incident_delay` int(11) NOT NULL DEFAULT 1,
         `assistance_delay` int(11) NOT NULL DEFAULT 5,
         `evolution_delay` int(11) NOT NULL DEFAULT 15,
         `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
         `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
         PRIMARY KEY (`id`)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
      
      $DB->query($query);
      
      // Initialize plugin permissions for all profiles
      PluginItstatsProfile::initProfile();
      
      return true;
   } catch (Exception $e) {
      return false;
   }
}

/**
 * @return bool
 */
function plugin_itstats_uninstall() {
   global $DB;
   
   include_once(PLUGIN_ITSTATS_DIR . "/inc/profile.class.php");
   
   try {
      // Drop SLA delays table
      $query = "DROP TABLE IF EXISTS `glpi_plugin_itstats_sla_delays`";
      $DB->query($query);
      
      // Remove plugin permissions from all profiles
      PluginItstatsProfile::removeRightsFromSession();
      
      return true;
   } catch (Exception $e) {
      return false;
   }
}
?>
