<?php

class PluginItstatsMenu extends CommonGLPI {
    
    static function getMenuName() {
        return __('IT Statistics Dashboard', 'itstats');
    }
    
    static function getMenuContent() {
        $menu = [];
        
        // Check if user is logged in AND has permission
        if (Session::getLoginUserID() && Session::haveRight("plugin_itstats", READ)) {
            $menu['title'] = self::getMenuName();
            $menu['page'] = '/plugins/itstats/front/stats.php';
            $menu['icon'] = 'fas fa-chart-line';  // Dashboard-style icon
            $menu['links']['search'] = '/plugins/itstats/front/stats.php';
            
            // Make it available in ALL possible menu types
            $menu['options']['assets'] = true;
            $menu['options']['helpdesk'] = true;
            $menu['options']['tools'] = true;
            $menu['options']['management'] = true;
            $menu['options']['config'] = true;
            $menu['options']['setup'] = true;
            
            // Force display for restricted profiles
            $menu['force_display'] = true;
            
            // Force display in helpdesk interface specifically
            if (isset($_SESSION['glpiactiveprofile']['interface']) && 
                $_SESSION['glpiactiveprofile']['interface'] == 'helpdesk') {
                $menu['force_helpdesk_display'] = true;
            }
        }
        
        return $menu;
    }
}
?>
