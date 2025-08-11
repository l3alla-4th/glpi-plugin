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
     * UNIVERSAL technician detection - tries all methods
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
            
            // Method 1: Try tickets_users table (most common in newer GLPI)
            $data = self::getTechnicianDataFromTicketsUsers($where, $params);
            
            // Method 2: If no data, try direct user assignment
            if (empty($data)) {
                $data = self::getTechnicianDataFromDirectAssignment($where, $params);
            }
            
            // Method 3: If still no data, try group assignments
            if (empty($data)) {
                $data = self::getTechnicianDataFromGroups($where, $params);
            }
            
            // Method 4: If still nothing, show ticket creators/requesters
            if (empty($data)) {
                $data = self::getTechnicianDataFromRequesters($where, $params);
            }
            
            // Method 5: Last resort - show all tickets as one entry
            if (empty($data)) {
                $data = self::getTechnicianDataFallback($where, $params);
            }
            
            return $data;
            
        } catch (Exception $e) {
            error_log("GLPI IT Stats Plugin - Error in getTicketsByTechnician: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Method 1: Get data from tickets_users table
     */
    private static function getTechnicianDataFromTicketsUsers($where, $params) {
        global $DB;
        
        try {
            // Check if table exists
            $table_check = $DB->request("SHOW TABLES LIKE 'glpi_tickets_users'");
            if (count($table_check) == 0) {
                return [];
            }
            
            $date_join = '';
            if (!empty($where)) {
                $date_join = 'INNER JOIN glpi_tickets t ON tu.tickets_id = t.id';
                $where_clause = 'WHERE ' . implode(' AND ', $where);
            } else {
                $where_clause = '';
            }
            
            $query = "
                SELECT 
                    COALESCE(
                        CASE 
                            WHEN u.firstname IS NOT NULL AND u.realname IS NOT NULL 
                            THEN CONCAT(u.firstname, ' ', u.realname)
                            WHEN u.realname IS NOT NULL 
                            THEN u.realname
                            ELSE u.name
                        END, 
                        'Unknown User'
                    ) as technician_name,
                    COUNT(tu.tickets_id) as total_tickets,
                    SUM(CASE WHEN t2.status IN (5,6) THEN 1 ELSE 0 END) as solved_tickets,
                    0 as avg_resolution_time
                FROM glpi_tickets_users tu
                LEFT JOIN glpi_users u ON tu.users_id = u.id
                LEFT JOIN glpi_tickets t2 ON tu.tickets_id = t2.id
                $date_join
                WHERE tu.type = 2
                $where_clause
                GROUP BY tu.users_id, u.firstname, u.realname, u.name
                HAVING total_tickets > 0
                ORDER BY total_tickets DESC
                LIMIT 10
            ";
            
            $result = $DB->request($query, $params);
            $data = [];
            
            foreach ($result as $row) {
                $data[] = [
                    'technician' => $row['technician_name'] . ' (Assigned)',
                    'total_tickets' => (int)$row['total_tickets'],
                    'solved_tickets' => (int)$row['solved_tickets'],
                    'avg_resolution_time' => 0
                ];
            }
            
            return $data;
            
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Method 2: Get data from direct user assignment
     */
    private static function getTechnicianDataFromDirectAssignment($where, $params) {
        global $DB;
        
        try {
            $user_where = $where;
            $user_where[] = "t.users_id_assign IS NOT NULL AND t.users_id_assign > 0";
            $where_clause = 'WHERE ' . implode(' AND ', $user_where);
            
            $query = "
                SELECT 
                    COALESCE(
                        CASE 
                            WHEN u.firstname IS NOT NULL AND u.realname IS NOT NULL 
                            THEN CONCAT(u.firstname, ' ', u.realname)
                            WHEN u.realname IS NOT NULL 
                            THEN u.realname
                            ELSE u.name
                        END, 
                        'Unknown User'
                    ) as technician_name,
                    COUNT(t.id) as total_tickets,
                    SUM(CASE WHEN t.status IN (5,6) THEN 1 ELSE 0 END) as solved_tickets,
                    AVG(CASE 
                        WHEN t.solvedate IS NOT NULL AND t.date IS NOT NULL 
                        THEN TIMESTAMPDIFF(HOUR, t.date, t.solvedate) 
                        ELSE NULL 
                    END) as avg_resolution_time
                FROM glpi_tickets t
                LEFT JOIN glpi_users u ON t.users_id_assign = u.id
                $where_clause
                GROUP BY t.users_id_assign, u.firstname, u.realname, u.name
                HAVING total_tickets > 0
                ORDER BY total_tickets DESC
                LIMIT 10
            ";
            
            $result = $DB->request($query, $params);
            $data = [];
            
            foreach ($result as $row) {
                $data[] = [
                    'technician' => $row['technician_name'],
                    'total_tickets' => (int)$row['total_tickets'],
                    'solved_tickets' => (int)$row['solved_tickets'],
                    'avg_resolution_time' => round($row['avg_resolution_time'] ?: 0, 2)
                ];
            }
            
            return $data;
            
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Method 3: Get data from group assignments
     */
    private static function getTechnicianDataFromGroups($where, $params) {
        global $DB;
        
        try {
            $group_where = $where;
            $group_where[] = "t.groups_id_assign IS NOT NULL AND t.groups_id_assign > 0";
            $where_clause = 'WHERE ' . implode(' AND ', $group_where);
            
            $query = "
                SELECT 
                    COALESCE(g.name, 'Unknown Group') as technician_name,
                    COUNT(t.id) as total_tickets,
                    SUM(CASE WHEN t.status IN (5,6) THEN 1 ELSE 0 END) as solved_tickets,
                    0 as avg_resolution_time
                FROM glpi_tickets t
                LEFT JOIN glpi_groups g ON t.groups_id_assign = g.id
                $where_clause
                GROUP BY t.groups_id_assign, g.name
                HAVING total_tickets > 0
                ORDER BY total_tickets DESC
                LIMIT 10
            ";
            
            $result = $DB->request($query, $params);
            $data = [];
            
            foreach ($result as $row) {
                $data[] = [
                    'technician' => $row['technician_name'] . ' (Group)',
                    'total_tickets' => (int)$row['total_tickets'],
                    'solved_tickets' => (int)$row['solved_tickets'],
                    'avg_resolution_time' => 0
                ];
            }
            
            return $data;
            
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Method 4: Get data from ticket requesters
     */
    private static function getTechnicianDataFromRequesters($where, $params) {
        global $DB;
        
        try {
            $requester_where = $where;
            $requester_where[] = "t.users_id_recipient IS NOT NULL AND t.users_id_recipient > 0";
            $where_clause = 'WHERE ' . implode(' AND ', $requester_where);
            
            $query = "
                SELECT 
                    COALESCE(
                        CASE 
                            WHEN u.firstname IS NOT NULL AND u.realname IS NOT NULL 
                            THEN CONCAT(u.firstname, ' ', u.realname)
                            WHEN u.realname IS NOT NULL 
                            THEN u.realname
                            ELSE u.name
                        END, 
                        'Unknown User'
                    ) as technician_name,
                    COUNT(t.id) as total_tickets,
                    SUM(CASE WHEN t.status IN (5,6) THEN 1 ELSE 0 END) as solved_tickets,
                    0 as avg_resolution_time
                FROM glpi_tickets t
                LEFT JOIN glpi_users u ON t.users_id_recipient = u.id
                $where_clause
                GROUP BY t.users_id_recipient, u.firstname, u.realname, u.name
                HAVING total_tickets > 0
                ORDER BY total_tickets DESC
                LIMIT 10
            ";
            
            $result = $DB->request($query, $params);
            $data = [];
            
            foreach ($result as $row) {
                $data[] = [
                    'technician' => $row['technician_name'] . ' (Requester)',
                    'total_tickets' => (int)$row['total_tickets'],
                    'solved_tickets' => (int)$row['solved_tickets'],
                    'avg_resolution_time' => 0
                ];
            }
            
            return $data;
            
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Method 5: Fallback - show total tickets
     */
    private static function getTechnicianDataFallback($where, $params) {
        global $DB;
        
        try {
            $where_clause = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);
            
            $query = "
                SELECT 
                    'All Tickets (No Assignment Data)' as technician_name,
                    COUNT(t.id) as total_tickets,
                    SUM(CASE WHEN t.status IN (5,6) THEN 1 ELSE 0 END) as solved_tickets,
                    0 as avg_resolution_time
                FROM glpi_tickets t
                $where_clause
                HAVING total_tickets > 0
            ";
            
            $result = $DB->request($query, $params);
            $data = [];
            
            foreach ($result as $row) {
                $data[] = [
                    'technician' => $row['technician_name'],
                    'total_tickets' => (int)$row['total_tickets'],
                    'solved_tickets' => (int)$row['solved_tickets'],
                    'avg_resolution_time' => 0
                ];
            }
            
            return $data;
            
        } catch (Exception $e) {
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
