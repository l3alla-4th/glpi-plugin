<?php

class PluginItstatsStats extends CommonGLPI {
    
    static function getTypeName($nb = 0) {
        return __('IT Team Statistics', 'itstats');
    }
    
    static function getMenuName() {
        return __('IT Statistics', 'itstats');
    }
    
    static function getMenuContent() {
        $menu = [];
        $menu['title'] = self::getMenuName();
        $menu['page'] = '/plugins/itstats/front/stats.php';
        $menu['icon'] = 'fas fa-chart-bar';
        
        return $menu;
    }
    
    /**
     * Get tickets by status for IT team
     */
    static function getTicketsByStatus($start_date = null, $end_date = null) {
        global $DB;
        
        try {
            $where = [];
            $params = [];
            
            if ($start_date && $end_date) {
                $where[] = "t.date BETWEEN ? AND ?";
                $params[] = $start_date . ' 00:00:00';
                $params[] = $end_date . ' 23:59:59';
            }
            
            $where_clause = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);
            
            $query = "
                SELECT 
                    CASE 
                        WHEN t.status = 1 THEN 'New'
                        WHEN t.status = 2 THEN 'Assigned'
                        WHEN t.status = 3 THEN 'Planned'
                        WHEN t.status = 4 THEN 'Waiting'
                        WHEN t.status = 5 THEN 'Solved'
                        WHEN t.status = 6 THEN 'Closed'
                        ELSE 'Unknown'
                    END as status_name,
                    COUNT(t.id) as count,
                    t.status
                FROM glpi_tickets t
                $where_clause
                GROUP BY t.status
                ORDER BY count DESC
            ";
            
            $result = $DB->request($query, $params);
            $data = [];
            
            foreach ($result as $row) {
                $data[] = [
                    'status' => $row['status_name'],
                    'count' => (int)$row['count'],
                    'color' => self::getStatusColor($row['status'])
                ];
            }
            
            return $data;
            
        } catch (Exception $e) {
            error_log("GLPI IT Stats Plugin - Error in getTicketsByStatus: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get status colors
     */
    private static function getStatusColor($status) {
        $colors = [
            1 => '#17a2b8', // New - Info blue
            2 => '#ffc107', // Assigned - Warning yellow  
            3 => '#6f42c1', // Planned - Purple
            4 => '#fd7e14', // Waiting - Orange
            5 => '#28a745', // Solved - Success green
            6 => '#6c757d'  // Closed - Secondary gray
        ];
        
        return $colors[$status] ?? '#cccccc';
    }
    
    /**
     * QUICK FIX: Multiple approaches for technician data
     */
    static function getTicketsByTechnician($start_date = null, $end_date = null) {
        global $DB;
        
        try {
            $where = [];
            $params = [];
            
            if ($start_date && $end_date) {
                $where[] = "t.date BETWEEN ? AND ?";
                $params[] = $start_date . ' 00:00:00';
                $params[] = $end_date . ' 23:59:59';
            }
            
            // APPROACH 1: Simple count by user ID (no JOIN issues)
            $simple_where = $where;
            $simple_where[] = "t.users_id_assign IS NOT NULL";
            $simple_where[] = "t.users_id_assign > 0";
            $simple_where_clause = 'WHERE ' . implode(' AND ', $simple_where);
            
            $simple_query = "
                SELECT 
                    t.users_id_assign,
                    COUNT(t.id) as total_tickets,
                    SUM(CASE WHEN t.status IN (5,6) THEN 1 ELSE 0 END) as solved_tickets
                FROM glpi_tickets t
                $simple_where_clause
                GROUP BY t.users_id_assign
                HAVING total_tickets > 0
                ORDER BY total_tickets DESC
                LIMIT 10
            ";
            
            $simple_result = $DB->request($simple_query, $params);
            $data = [];
            
            // Get user names separately to avoid JOIN issues
            foreach ($simple_result as $row) {
                $user_id = $row['users_id_assign'];
                $technician_name = 'User ID ' . $user_id;
                
                // Try to get user name
                try {
                    $user_query = "SELECT name, firstname, realname FROM glpi_users WHERE id = ?";
                    $user_result = $DB->request($user_query, [$user_id]);
                    
                    if (count($user_result) > 0) {
                        $user = $user_result->current();
                        if ($user['firstname'] && $user['realname']) {
                            $technician_name = $user['firstname'] . ' ' . $user['realname'];
                        } elseif ($user['realname']) {
                            $technician_name = $user['realname'];
                        } elseif ($user['name']) {
                            $technician_name = $user['name'];
                        }
                    }
                } catch (Exception $e) {
                    // Keep default name if user lookup fails
                }
                
                $data[] = [
                    'technician' => $technician_name,
                    'total_tickets' => (int)$row['total_tickets'],
                    'solved_tickets' => (int)$row['solved_tickets'],
                    'avg_resolution_time' => 0
                ];
            }
            
            // APPROACH 2: If no direct assignments, try tickets_users table
            if (empty($data)) {
                try {
                    $tu_where_clause = '';
                    $tu_params = [];
                    
                    if (!empty($where)) {
                        $tu_where_clause = 'AND ' . str_replace('t.', 'ticket.', implode(' AND ', $where));
                        $tu_params = $params;
                    }
                    
                    $tu_query = "
                        SELECT 
                            tu.users_id,
                            COUNT(tu.tickets_id) as total_tickets,
                            SUM(CASE WHEN ticket.status IN (5,6) THEN 1 ELSE 0 END) as solved_tickets
                        FROM glpi_tickets_users tu
                        INNER JOIN glpi_tickets ticket ON tu.tickets_id = ticket.id
                        WHERE tu.type = 2 $tu_where_clause
                        GROUP BY tu.users_id
                        HAVING total_tickets > 0
                        ORDER BY total_tickets DESC
                        LIMIT 10
                    ";
                    
                    $tu_result = $DB->request($tu_query, $tu_params);
                    
                    foreach ($tu_result as $row) {
                        $user_id = $row['users_id'];
                        $technician_name = 'User ID ' . $user_id;
                        
                        // Try to get user name
                        try {
                            $user_query = "SELECT name, firstname, realname FROM glpi_users WHERE id = ?";
                            $user_result = $DB->request($user_query, [$user_id]);
                            
                            if (count($user_result) > 0) {
                                $user = $user_result->current();
                                if ($user['firstname'] && $user['realname']) {
                                    $technician_name = $user['firstname'] . ' ' . $user['realname'];
                                } elseif ($user['realname']) {
                                    $technician_name = $user['realname'];
                                } elseif ($user['name']) {
                                    $technician_name = $user['name'];
                                }
                            }
                        } catch (Exception $e) {
                            // Keep default name if user lookup fails
                        }
                        
                        $data[] = [
                            'technician' => $technician_name . ' (via tickets_users)',
                            'total_tickets' => (int)$row['total_tickets'],
                            'solved_tickets' => (int)$row['solved_tickets'],
                            'avg_resolution_time' => 0
                        ];
                    }
                    
                } catch (Exception $e) {
                    // tickets_users approach failed, continue to next approach
                }
            }
            
            // APPROACH 3: If still no data, try groups
            if (empty($data)) {
                $group_where = $where;
                $group_where[] = "t.groups_id_assign IS NOT NULL";
                $group_where[] = "t.groups_id_assign > 0";
                $group_where_clause = 'WHERE ' . implode(' AND ', $group_where);
                
                $group_query = "
                    SELECT 
                        t.groups_id_assign,
                        COUNT(t.id) as total_tickets,
                        SUM(CASE WHEN t.status IN (5,6) THEN 1 ELSE 0 END) as solved_tickets
                    FROM glpi_tickets t
                    $group_where_clause
                    GROUP BY t.groups_id_assign
                    HAVING total_tickets > 0
                    ORDER BY total_tickets DESC
                    LIMIT 10
                ";
                
                $group_result = $DB->request($group_query, $params);
                
                foreach ($group_result as $row) {
                    $group_id = $row['groups_id_assign'];
                    $group_name = 'Group ID ' . $group_id;
                    
                    // Try to get group name
                    try {
                        $group_query = "SELECT name FROM glpi_groups WHERE id = ?";
                        $group_name_result = $DB->request($group_query, [$group_id]);
                        
                        if (count($group_name_result) > 0) {
                            $group = $group_name_result->current();
                            if ($group['name']) {
                                $group_name = $group['name'];
                            }
                        }
                    } catch (Exception $e) {
                        // Keep default name if group lookup fails
                    }
                    
                    $data[] = [
                        'technician' => $group_name . ' (Group)',
                        'total_tickets' => (int)$row['total_tickets'],
                        'solved_tickets' => (int)$row['solved_tickets'],
                        'avg_resolution_time' => 0
                    ];
                }
            }
            
            return $data;
            
        } catch (Exception $e) {
            error_log("GLPI IT Stats Plugin - Error in getTicketsByTechnician: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get tickets over time (daily)
     */
    static function getTicketsOverTime($days = 30) {
        global $DB;
        
        try {
            $start_date = date('Y-m-d', strtotime("-$days days"));
            $end_date = date('Y-m-d');
            
            $query = "
                SELECT 
                    DATE(date) as ticket_date,
                    COUNT(id) as count
                FROM glpi_tickets
                WHERE date BETWEEN ? AND ?
                GROUP BY DATE(date)
                ORDER BY ticket_date ASC
            ";
            
            $result = $DB->request($query, [$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
            $data = [];
            
            foreach ($result as $row) {
                $data[] = [
                    'date' => $row['ticket_date'],
                    'count' => (int)$row['count']
                ];
            }
            
            return $data;
            
        } catch (Exception $e) {
            error_log("GLPI IT Stats Plugin - Error in getTicketsOverTime: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get tickets by category
     */
    static function getTicketsByCategory($start_date = null, $end_date = null) {
        global $DB;
        
        try {
            $where = [];
            $params = [];
            
            if ($start_date && $end_date) {
                $where[] = "t.date BETWEEN ? AND ?";
                $params[] = $start_date . ' 00:00:00';
                $params[] = $end_date . ' 23:59:59';
            }
            
            $where_clause = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);
            
            $query = "
                SELECT 
                    COALESCE(c.name, 'Uncategorized') as category_name,
                    COUNT(t.id) as count
                FROM glpi_tickets t
                LEFT JOIN glpi_itilcategories c ON t.itilcategories_id = c.id
                $where_clause
                GROUP BY t.itilcategories_id, c.name
                HAVING count > 0
                ORDER BY count DESC
                LIMIT 10
            ";
            
            $result = $DB->request($query, $params);
            $data = [];
            
            foreach ($result as $row) {
                $data[] = [
                    'category' => $row['category_name'],
                    'count' => (int)$row['count']
                ];
            }
            
            return $data;
            
        } catch (Exception $e) {
            error_log("GLPI IT Stats Plugin - Error in getTicketsByCategory: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get priority distribution
     */
    static function getTicketsByPriority($start_date = null, $end_date = null) {
        global $DB;
        
        try {
            $priorities = [
                1 => 'Very Low',
                2 => 'Low', 
                3 => 'Medium',
                4 => 'High',
                5 => 'Very High'
            ];
            
            $where = [];
            $params = [];
            
            if ($start_date && $end_date) {
                $where[] = "date BETWEEN ? AND ?";
                $params[] = $start_date . ' 00:00:00';
                $params[] = $end_date . ' 23:59:59';
            }
            
            $where_clause = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);
            
            $query = "
                SELECT 
                    priority,
                    COUNT(id) as count
                FROM glpi_tickets
                $where_clause
                GROUP BY priority
                HAVING count > 0
                ORDER BY priority ASC
            ";
            
            $result = $DB->request($query, $params);
            $data = [];
            
            foreach ($result as $row) {
                $data[] = [
                    'priority' => $priorities[$row['priority']] ?? 'Unknown',
                    'count' => (int)$row['count']
                ];
            }
            
            return $data;
            
        } catch (Exception $e) {
            error_log("GLPI IT Stats Plugin - Error in getTicketsByPriority: " . $e->getMessage());
            return [];
        }
    }
}
?>
