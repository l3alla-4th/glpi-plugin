<?php

if (!defined('GLPI_ROOT')) {
   die("Sorry. You can't access directly to this file");
}

/**
 * Class PluginItstatsProfile
 */
class PluginItstatsProfile extends CommonDBTM {
   
   public static $rightname = "profile";

   /**
    * @see inc/CommonGLPI::getTabNameForItem()
    *
    * @param CommonGLPI $item
    * @param int $withtemplate
    *
    * @return string|translated
    */
   public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0) {
      if ($item->getType() == 'Profile') {
         return self::createTabEntry(__('IT Statistics', 'itstats'));
      }
      return '';
   }

   static function getIcon() {
      return "ti ti-chart-bar";
   }

   /**
    * @see inc/CommonGLPI::displayTabContentForItem()
    *
    * @param CommonGLPI $item
    * @param int $tabnum
    * @param int $withtemplate
    *
    * @return bool|true
    */
   public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0) {
      if ($item->getType() == 'Profile') {
         $ID = $item->getID();
         $prof = new self();
         self::addDefaultProfileInfos(
            $ID,
            ['plugin_itstats' => 0]
         );
         $prof->showForm($ID);
      }
      return true;
   }

   /**
    * @param $ID
    */
   public static function createFirstAccess($ID) {
      self::addDefaultProfileInfos(
         $ID,
         ['plugin_itstats' => READ + CREATE + UPDATE + PURGE],
         true
      );
   }

   /**
    * @param $profiles_id
    * @param $rights
    * @param bool $drop_existing
    *
    * @internal param $profile
    */
   public static function addDefaultProfileInfos($profiles_id, $rights, $drop_existing = false) {
      $profileRight = new ProfileRight();
      $dbu = new DbUtils();
      
      foreach ($rights as $right => $value) {
         if ($dbu->countElementsInTable('glpi_profilerights', 
             ["profiles_id" => $profiles_id, "name" => $right]) && $drop_existing) {
            $profileRight->deleteByCriteria(['profiles_id' => $profiles_id, 'name' => $right]);
         }
         if (!$dbu->countElementsInTable(
            'glpi_profilerights',
            ["profiles_id" => $profiles_id, "name" => $right]
         )) {
            $myright['profiles_id'] = $profiles_id;
            $myright['name'] = $right;
            $myright['rights'] = $value;
            $profileRight->add($myright);
            //Add right to the current session
            $_SESSION['glpiactiveprofile'][$right] = $value;
         }
      }
   }

   /**
    * Show profile form
    *
    * @param int $profiles_id
    * @param bool $openform
    * @param bool $closeform
    *
    * @return void
    * @throws \GlpitestSQLError
    * @internal param int $items_id id of the profile
    * @internal param value $target url of target
    */
   public function showForm($profiles_id = 0, $openform = true, $closeform = true) {
      global $DB, $CFG_GLPI;

      $profile = new Profile();
      $profile->getFromDB($profiles_id);

      echo "<div class='firstbloc'>";
      // Always allow editing for Super-Admin or if user has profile rights
      $canedit = true;
      if ($openform) {
         // Use GLPI's standard form action
         $form_action = $profile->getFormURL();
         echo "<form method='post' action='".$form_action."'>";
      }

      echo "<table class='tab_cadre_fixehov'>";
      echo "<tr><th colspan='4' class='center b'>" . sprintf(
         __('%1$s - %2$s'), __('IT Statistics', 'itstats'), $profile->fields["name"]
      ) . "</th>";
      echo "</tr>";

      $rights = $this->getAllRights();
      $profile->displayRightsChoiceMatrix($rights, [
         'canedit' => $canedit,
         'default_class' => 'tab_bg_2',
         'title' => __('General')
      ]);

      if ($canedit && $closeform) {
         echo "<div class='center' style='margin: 20px 0;'>";
         echo Html::hidden('id', ['value' => $profiles_id]);
         echo Html::hidden('_profile[plugin_itstats]', ['value' => '1']);
         echo "<button type='submit' name='update' class='btn btn-primary' style='padding: 10px 20px; font-size: 14px; background-color: #007bff; border: none; border-radius: 5px; color: white; cursor: pointer;'>";
         echo "<i class='fas fa-save'></i> " . __('Save IT Statistics Permissions', 'itstats');
         echo "</button>";
         echo "</div>\n";
         Html::closeForm();
      }
      echo "</div>";
   }

   /**
    * @return array
    */
   public static function getAllRights() {
      $rights = [
         ['itemtype' => 'PluginItstatsProfile',
          'label' => __('Access IT Statistics', 'itstats'),
          'field' => 'plugin_itstats']
      ];
      return $rights;
   }

   /**
    * Init profiles
    *
    * @param $old_right
    *
    * @return int
    */
   public static function translateARight($old_right) {
      switch ($old_right) {
         case '':
            return 0;
         case 'r':
            return READ;
         case 'w':
            return READ + UPDATE;
         case '0':
         case '1':
            return $old_right;
         default:
            return 0;
      }
   }

   /**
    * @since 0.85
    * Migration rights from old system to the new one for one profile
    *
    * @param $profiles_id the profile ID
    *
    * @return bool
    */
   public static function migrateOneProfile($profiles_id) {
      global $DB;
      
      //Cannot launch migration if there's nothing to migrate...
      if (!$DB->tableExists('glpi_plugin_itstats_profiles')) {
         return true;
      }

      $it = $DB->request([
         'FROM' => 'glpi_plugin_itstats_profiles',
         'WHERE' => ['profiles_id' => $profiles_id],
      ]);

      foreach ($it as $profile_data) {
         $matching = ['itstats' => 'plugin_itstats'];
         $current_rights = ProfileRight::getProfileRights($profiles_id, array_values($matching));
         foreach ($matching as $old => $new) {
            if (!isset($current_rights[$old])) {
               $DB->update('glpi_profilerights',
                          ['rights' => self::translateARight($profile_data[$old])],
                          ['name' => $new,
                           'profiles_id' => $profiles_id]);
            }
         }
      }
   }

   /**
    * Initialize profiles, and migrate it necessary
    */
   public static function initProfile() {
      global $DB;
      
      $profile = new self();
      $dbu = new DbUtils();
      
      //Add new rights in glpi_profilerights table
      foreach ($profile->getAllRights() as $data) {
         if ($dbu->countElementsInTable(
            "glpi_profilerights",
            ["name" => $data['field']]
         ) == 0) {
            ProfileRight::addProfileRights([$data['field']]);
         }
      }
      
      //Migration old rights in new ones
      $it = $DB->request([
         'SELECT' => ['id'],
         'FROM' => 'glpi_profiles',
      ]);
      foreach ($it as $prof) {
         self::migrateOneProfile($prof['id']);
      }
      
      $it = $DB->request([
         'FROM' => 'glpi_profilerights',
         'WHERE' => [
            'profiles_id' => $_SESSION['glpiactiveprofile']['id'],
            'name' => ['LIKE', '%plugin_itstats%'],
         ],
      ]);
      foreach ($it as $prof) {
         if (isset($_SESSION['glpiactiveprofile'])) {
            $_SESSION['glpiactiveprofile'][$prof['name']] = $prof['rights'];
         }
      }
   }

   public static function removeRightsFromSession() {
      foreach (self::getAllRights() as $right) {
         if (isset($_SESSION['glpiactiveprofile'][$right['field']])) {
            unset($_SESSION['glpiactiveprofile'][$right['field']]);
         }
      }
   }

   /**
    * Hook called after profile update
    * This method is called when a profile is being updated
    */
   public static function postUpdateProfile($item) {
      if ($item->getType() == 'Profile') {
         $profiles_id = $item->getID();
         
         // Define our plugin rights
         $rights = ['plugin_itstats'];
         
         // Get current rights
         $current_rights = ProfileRight::getProfileRights($profiles_id, $rights);
         
         // Process each right
         $updated = false;
         foreach ($rights as $right) {
            $new_value = 0;
            
            // Check if the right is enabled (basic checkbox)
            if (isset($_POST['_profile'][$right]) && $_POST['_profile'][$right] == 'on') {
               $new_value = READ;
               
               // Check additional permissions (write, create, delete)
               if (isset($_POST['_profile'][$right . '_w']) && $_POST['_profile'][$right . '_w'] == 'on') {
                  $new_value |= UPDATE;
               }
               if (isset($_POST['_profile'][$right . '_c']) && $_POST['_profile'][$right . '_c'] == 'on') {
                  $new_value |= CREATE;
               }
               if (isset($_POST['_profile'][$right . '_d']) && $_POST['_profile'][$right . '_d'] == 'on') {
                  $new_value |= PURGE;
               }
            } else if (isset($_POST['_profile'][$right]) && $_POST['_profile'][$right] == '1') {
               // If the hidden field is set, give full permissions
               $new_value = READ + UPDATE + CREATE + PURGE;
            }
            
            // Update or add the right
            try {
               if (isset($current_rights[$right])) {
                  // Update existing right
                  ProfileRight::updateProfileRights($profiles_id, [$right => $new_value]);
               } else {
                  // Add new right
                  ProfileRight::addProfileRights([$right => $new_value], $profiles_id);
               }
               $updated = true;
            } catch (Exception $e) {
               // Handle error silently
            }
         }
         
         // Update session if current user's profile was modified
         if ($updated && $profiles_id == $_SESSION['glpiactiveprofile']['id']) {
            foreach ($rights as $right) {
               $_SESSION['glpiactiveprofile'][$right] = ProfileRight::getProfileRights($profiles_id, [$right])[$right] ?? 0;
            }
         }
         
         if ($updated) {
            Session::addMessageAfterRedirect(__('ITStats permissions updated successfully', 'itstats'), false, INFO);
         }
      }
   }

}
?> 