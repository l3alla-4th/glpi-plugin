<?php

class PluginItstatsStats extends CommonGLPI {
    // Ticket type constants
    const TYPE_EVOLUTION = 1;      // Demande d'evolution
    const TYPE_ASSISTANCE = 2;     // Demande d'assistance
    const TYPE_NON_RENSEIGNE = 4;  // Non renseigné
    const TYPE_INCIDENT = 6;       // Incident
    const TYPE_PROJET = 7;         // Projet

    // Ticket status constants
    const STATUS_NEW = 1;
    const STATUS_ASSIGNED = 2;
    const STATUS_PLANNED = 3;
    const STATUS_PENDING = 4;
    const STATUS_RESOLVED = 5;
    const STATUS_CLOSED = 6;

    // Arrays for type and status mapping
    private static $typeNames = [
        self::TYPE_EVOLUTION => 'Demande d\'evolution',
        self::TYPE_ASSISTANCE => 'Demande d\'assistance',
        self::TYPE_NON_RENSEIGNE => '---',
        self::TYPE_INCIDENT => 'Incident',
        self::TYPE_PROJET => 'Projet'
    ];

    private static $statusNames = [
        self::STATUS_NEW => 'Nouveau',
        self::STATUS_ASSIGNED => 'En cours (attribué)',
        self::STATUS_PLANNED => 'En cours (planifié)',
        self::STATUS_PENDING => 'En attente',
        self::STATUS_RESOLVED => 'Résolu',
        self::STATUS_CLOSED => 'Clôturé'
    ];

    /**
     * Get type name from type ID
     */
    public static function getTypeName($type) {
        return self::$typeNames[$type] ?? 'Autre';
    }

    /**
     * Get status name from status ID
     */
    public static function getStatusName($status) {
        return self::$statusNames[$status] ?? 'Autre';
    }

    /**
     * Get array of open ticket statuses
     */
    public static function getOpenStatuses() {
        return [
            self::STATUS_NEW,
            self::STATUS_ASSIGNED,
            self::STATUS_PLANNED,
            self::STATUS_PENDING
        ];
    }

    /**
     * Get array of closed ticket statuses
     */
    public static function getClosedStatuses() {
        return [
            self::STATUS_RESOLVED,
            self::STATUS_CLOSED
        ];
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
    static function getTicketsByStatus($start_date = '', $end_date = '') {
        global $DB;
        try {
            // Only include open tickets
            $open_statuses = implode(',', self::getOpenStatuses());
            $where = "t.status IN ($open_statuses)";
            
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }
            
            $query = "SELECT t.status, COUNT(t.id) as count FROM glpi_tickets t WHERE $where GROUP BY t.status ORDER BY count DESC";
            $result = $DB->request($query);
            
            $data = [];
            foreach ($result as $row) {
                $data[] = [
                    'status' => self::getStatusName($row['status']),
                    'count' => (int)$row['count'],
                    'status_code' => $row['status']
                ];
            }
            return $data;
        } catch (Exception $e) {
            error_log("GLPI IT Stats Plugin - Error in getTicketsByStatus: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Couleurs GLPI pour les statuts officiels (français)
     */
    private static function getStatusColorGLPI($status) {
        $colors = [
            1 => '#17a2b8', // Nouveau - Bleu
            2 => '#ffc107', // En cours (attribué) - Jaune
            3 => '#6f42c1', // En cours (planifié) - Violet
            4 => '#fd7e14', // En attente - Orange
            5 => '#28a745', // Résolu - Vert
            6 => '#6c757d'  // Clos - Gris
        ];
        return $colors[$status] ?? '#cccccc';
    }
    
    /**
     * Get tickets by technician
     */
    static function getTicketsByTechnician($start_date = '', $end_date = '') {
        global $DB;
        try {
            $where = "t.status IN (1,2,3,4)";
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }
            $query = "SELECT COALESCE(CONCAT(u.firstname, ' ', u.realname), u.name, 'Unknown') as technician_name, COUNT(DISTINCT t.id) as total_tickets FROM glpi_tickets t INNER JOIN glpi_tickets_users tu ON tu.tickets_id = t.id AND tu.type = 2 LEFT JOIN glpi_users u ON tu.users_id = u.id WHERE $where GROUP BY tu.users_id, u.firstname, u.realname, u.name HAVING total_tickets > 0 ORDER BY total_tickets DESC LIMIT 10";
            $result = $DB->request($query);
            $data = [];
            foreach ($result as $row) {
                $data[] = [
                    'technician' => $row['technician_name'],
                    'total_tickets' => (int)$row['total_tickets']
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
            // Log the current database name
            $dbname = '';
            if (method_exists($DB, 'query') && $result = $DB->query('SELECT DATABASE() as dbname')) {
                if ($row = $result->next()) {
                    $dbname = $row['dbname'];
                }
            }
            error_log("DEBUG: Using database: $dbname");

            $start_date = date('Y-m-d', strtotime("-$days days"));
            $end_date = date('Y-m-d');
            error_log("DEBUG: start_date = $start_date, end_date = $end_date");
            
            $query = "
                SELECT 
                    DATE(date) as ticket_date,
                    COUNT(id) as count
                FROM glpi_tickets
                WHERE date BETWEEN ? AND ?
                GROUP BY DATE(date)
                ORDER BY ticket_date ASC
            ";
            
            $params = [$start_date . ' 00:00:00', $end_date . ' 23:59:59'];
            error_log("TicketsOverTime SQL: $query");
            error_log("Params: " . print_r($params, true));
            
            $result = $DB->request($query, $params);
            $data = [];
            
            foreach ($result as $row) {
                error_log("Row: " . print_r($row, true));
                $data[] = [
                    'date' => $row['ticket_date'],
                    'count' => (int)$row['count']
                ];
            }
            error_log("TicketsOverTime DATA: " . print_r($data, true));
            return $data;
            
        } catch (Exception $e) {
            error_log("GLPI IT Stats Plugin - Error in getTicketsOverTime: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get tickets by category
     */
    static function getTicketsByCategory($start_date = '', $end_date = '') {
        global $DB;
        
        try {
            $where = "t.status IN (1,2,3,4)";
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }
            $query = "SELECT COALESCE(c.name, 'Uncategorized') as category, COUNT(t.id) as count FROM glpi_tickets t LEFT JOIN glpi_itilcategories c ON t.itilcategories_id = c.id WHERE $where GROUP BY c.name ORDER BY count DESC";
            $result = $DB->request($query);
            $data = [];
            
            foreach ($result as $row) {
                $data[] = [
                    'category' => $row['category'],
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
    static function getTicketsByPriority($start_date = '', $end_date = '') {
        global $DB;
        $priorities = [1 => 'Very Low', 2 => 'Low', 3 => 'Medium', 4 => 'High', 5 => 'Very High'];
        try {
            $where = "t.status IN (1,2,3,4)";
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }
            $query = "SELECT t.priority, COUNT(t.id) as count FROM glpi_tickets t WHERE $where GROUP BY t.priority ORDER BY count DESC";
            $result = $DB->request($query);
            $data = [];
            foreach ($result as $row) {
                $label = isset($priorities[$row['priority']]) ? $priorities[$row['priority']] : 'Autre';
                $data[] = [
                    'priority' => $label,
                    'count' => (int)$row['count']
                ];
            }
            error_log('DEBUG DATA FINAL: ' . print_r($data, true));
            return $data;
        } catch (Exception $e) {
            error_log("GLPI IT Stats Plugin - Error in getTicketsByPriority: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get total number of tickets
     */
    static function getTotalTickets($start_date = '', $end_date = '') {
        global $DB;
        try {
            $where = "t.status IN (1,2,3,4)";
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }
            $query = "SELECT COUNT(t.id) as total FROM glpi_tickets t WHERE $where";
            $result = $DB->request($query);
            error_log('DEBUG getTotalTickets SQL: ' . $query);
            foreach ($result as $row) {
                error_log('DEBUG getTotalTickets FOREACH ROW: ' . print_r($row, true));
                if (isset($row['total'])) {
                    return (int)$row['total'];
                }
            }
            error_log('DEBUG getTotalTickets RAW RESULT: ' . print_r($result, true));
            return 0;
        } catch (Exception $e) {
            error_log("GLPI IT Stats Plugin - Error in getTotalTickets: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get average processing delay (in hours) for closed tickets
     */
    static function getAverageProcessingDelay($start_date = '', $end_date = '') {
        global $DB;
        try {
            $where = "t.status IN (1,2,3,4) AND t.date IS NOT NULL";
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }
            $query = "SELECT AVG(DATEDIFF(NOW(), t.date)) as avg_days FROM glpi_tickets t WHERE $where";
            $result = $DB->request($query);
            foreach ($result as $row) {
                foreach ($row as $value) {
                    if (is_numeric($value)) {
                        return round($value, 2);
                    }
                }
            }
            return 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * Get tickets by category over time (daily, last $days)
     * Retourne un tableau : [ [date => 'YYYY-MM-DD', 'category' => '...', 'count' => N], ... ]
     */
    static function getTicketsByCategoryOverTime($start_date = '', $end_date = '') {
        global $DB;
        try {
            if (!empty($start_date)) {
                $start_date = $start_date . ' 00:00:00';
            } else {
                $start_date = date('Y-m-d', strtotime('-30 days'));
            }
            if (!empty($end_date)) {
                $end_date = $end_date . ' 23:59:59';
            } else {
                $end_date = date('Y-m-d');
            }
            $query = "
                SELECT 
                    DATE(t.date) as ticket_date,
                    COALESCE(c.name, 'Uncategorized') as category_name,
                    COUNT(t.id) as count
                FROM glpi_tickets t
                LEFT JOIN glpi_itilcategories c ON t.itilcategories_id = c.id
                WHERE t.date BETWEEN ? AND ?
                GROUP BY ticket_date, c.name
                ORDER BY ticket_date ASC, count DESC
            ";
            $params = [$start_date, $end_date];
            $result = $DB->request($query, $params);
            $data = [];
            foreach ($result as $row) {
                $data[] = [
                    'date' => $row['ticket_date'],
                    'category' => $row['category_name'],
                    'count' => (int)$row['count']
                ];
            }
            return $data;
        } catch (Exception $e) {
            error_log("GLPI IT Stats Plugin - Error in getTicketsByCategoryOverTime: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get tickets opened per month for the last $months months
     * Retourne un tableau : [ [month => 'YYYY-MM', count => N], ... ]
     */
    static function getTicketsByMonth($start_date = '', $end_date = '') {
        global $DB;
        try {
            $where = "t.status IN (1,2,3,4)";
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }
            $query = "SELECT DATE_FORMAT(t.date, '%Y-%m') as month, COUNT(t.id) as count FROM glpi_tickets t WHERE $where GROUP BY month ORDER BY month ASC";
            $result = $DB->request($query);
            $data = [];
            foreach ($result as $row) {
                $data[] = [
                    'month' => $row['month'],
                    'count' => (int)$row['count']
                ];
            }
            return $data;
        } catch (Exception $e) {
            error_log("GLPI IT Stats Plugin - Error in getTicketsByMonth: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get tickets closed per month (by date_closed, only status=6)
     * Retourne un tableau : [ [month => 'YYYY-MM', count => N], ... ]
     */
    static function getTicketsClosedByMonth($start_date = '', $end_date = '') {
        global $DB;
        try {
            $where = "t.status = 6 AND t.closedate IS NOT NULL AND DATE_FORMAT(t.date, '%Y-%m') = DATE_FORMAT(t.closedate, '%Y-%m')";
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.closedate >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.closedate <= '$safe_end'";
            }
            $query = "
                SELECT 
                    DATE_FORMAT(t.closedate, '%Y-%m') as month,
                    COUNT(t.id) as count
                FROM glpi_tickets t
                WHERE $where
                GROUP BY month
                ORDER BY month ASC
            ";
            $result = $DB->request($query);
            $data = [];
            foreach ($result as $row) {
                $data[] = [
                    'month' => $row['month'],
                    'count' => (int)$row['count']
                ];
            }
            return $data;
        } catch (Exception $e) {
            error_log("GLPI IT Stats Plugin - Error in getTicketsClosedByMonth: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get closed tickets per opening month
     * Retourne un tableau : [ [month => 'YYYY-MM', count => N], ... ]
     */
    static function getClosedTicketsByOpeningMonth($start_date = '', $end_date = '', $resolved_start = '', $resolved_end = '') {
        global $DB;
        try {
            $where = "((t.status = 6 AND t.closedate IS NOT NULL) OR (t.status = 5 AND (t.closedate IS NOT NULL OR t.solvedate IS NOT NULL)))";
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }
            if (!empty($resolved_start)) {
                $safe_resolved_start = addslashes($resolved_start . ' 00:00:00');
                $where .= " AND ((t.status = 6 AND t.closedate >= '$safe_resolved_start') OR (t.status = 5 AND (t.closedate >= '$safe_resolved_start' OR t.solvedate >= '$safe_resolved_start')))";
            }
            if (!empty($resolved_end)) {
                $safe_resolved_end = addslashes($resolved_end . ' 23:59:59');
                $where .= " AND ((t.status = 6 AND t.closedate <= '$safe_resolved_end') OR (t.status = 5 AND (t.closedate <= '$safe_resolved_end' OR t.solvedate <= '$safe_resolved_end')))";
            }
            $query = "
                SELECT 
                    DATE_FORMAT(t.date, '%Y-%m') as month,
                    COUNT(t.id) as count
                FROM glpi_tickets t
                WHERE $where
                GROUP BY month
                ORDER BY month ASC
            ";
            $result = $DB->request($query);
            $data = [];
            foreach ($result as $row) {
                $data[] = [
                    'month' => $row['month'],
                    'count' => (int)$row['count']
                ];
            }
            return $data;
        } catch (Exception $e) {
            error_log("GLPI IT Stats Plugin - Error in getClosedTicketsByOpeningMonth: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get closed tickets by technician (status=6, closedate not null)
     * Retourne un tableau : [ [technician => 'Nom', count => N], ... ]
     */
    static function getClosedTicketsByTechnician($start_date = '', $end_date = '', $resolved_start = '', $resolved_end = '') {
        global $DB;
        try {
            $where = "t.status = 6 AND t.closedate IS NOT NULL";
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }
            if (!empty($resolved_start)) {
                $safe_resolved_start = addslashes($resolved_start . ' 00:00:00');
                $where .= " AND t.closedate >= '$safe_resolved_start'";
            }
            if (!empty($resolved_end)) {
                $safe_resolved_end = addslashes($resolved_end . ' 23:59:59');
                $where .= " AND t.closedate <= '$safe_resolved_end'";
            }
            $query = "
                SELECT 
                    COALESCE(CONCAT(u.firstname, ' ', u.realname), u.name, 'Unknown') as technician,
                    COUNT(DISTINCT t.id) as count
                FROM glpi_tickets t
                INNER JOIN glpi_tickets_users tu ON tu.tickets_id = t.id AND tu.type = 2
                LEFT JOIN glpi_users u ON tu.users_id = u.id
                WHERE $where
                GROUP BY tu.users_id, u.firstname, u.realname, u.name
                HAVING count > 0
                ORDER BY count DESC
                LIMIT 10
            ";
            $result = $DB->request($query);
            $data = [];
            foreach ($result as $row) {
                $data[] = [
                    'technician' => $row['technician'],
                    'count' => (int)$row['count']
                ];
            }
            return $data;
        } catch (Exception $e) {
            error_log("GLPI IT Stats Plugin - Error in getClosedTicketsByTechnician: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get open tickets by type (status != 6)
     * Retourne un tableau : [ [type => '...', count => N], ... ]
     */
    static function getOpenTicketsByType($start_date = '', $end_date = '') {
        global $DB;
        try {
            $open_statuses = implode(',', self::getOpenStatuses());
            $where = "t.status IN ($open_statuses)";
            
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }
            
            $query = "SELECT t.type, COUNT(t.id) as count FROM glpi_tickets t WHERE $where GROUP BY t.type ORDER BY count DESC";
            $result = $DB->request($query);
            
            $data = [];
            foreach ($result as $row) {
                $data[] = [
                    'type' => self::getTypeName($row['type']),
                    'count' => (int)$row['count']
                ];
            }
            return $data;
        } catch (Exception $e) {
            error_log("GLPI IT Stats Plugin - Error in getOpenTicketsByType: " . $e->getMessage());
            return [];
        }
    }

    static function getClosedOrResolvedTicketsByCategory($start_date = '', $end_date = '', $resolved_start = '', $resolved_end = '') {
        global $DB;
        try {
            $where = "t.status IN (5,6)";
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }
            if (!empty($resolved_start)) {
                $safe_resolved_start = addslashes($resolved_start . ' 00:00:00');
                $where .= " AND t.closedate >= '$safe_resolved_start'";
            }
            if (!empty($resolved_end)) {
                $safe_resolved_end = addslashes($resolved_end . ' 23:59:59');
                $where .= " AND t.closedate <= '$safe_resolved_end'";
            }
            $query = "SELECT COALESCE(c.name, 'Uncategorized') as category, COUNT(t.id) as count FROM glpi_tickets t LEFT JOIN glpi_itilcategories c ON t.itilcategories_id = c.id WHERE $where GROUP BY c.name ORDER BY count DESC";
            $result = $DB->request($query);
            $data = [];
            foreach ($result as $row) {
                $data[] = [
                    'category' => $row['category'],
                    'count' => (int)$row['count']
                ];
            }
            return $data;
        } catch (Exception $e) {
            return [];
        }
    }

    static function getClosedOrResolvedTicketsByType($start_date = '', $end_date = '', $resolved_start = '', $resolved_end = '') {
        global $DB;
        $types = [1 => 'Incident', 2 => 'Demande', 3 => 'Information', 4 => 'Tâche', 5 => 'Projet'];
        try {
            $where = "t.status IN (5,6)";
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }
            if (!empty($resolved_start)) {
                $safe_resolved_start = addslashes($resolved_start . ' 00:00:00');
                $where .= " AND t.closedate >= '$safe_resolved_start'";
            }
            if (!empty($resolved_end)) {
                $safe_resolved_end = addslashes($resolved_end . ' 23:59:59');
                $where .= " AND t.closedate <= '$safe_resolved_end'";
            }
            $query = "SELECT t.type, COUNT(t.id) as count FROM glpi_tickets t WHERE $where GROUP BY t.type ORDER BY count DESC";
            $result = $DB->request($query);
            $data = [];
            foreach ($result as $row) {
                $label = isset($types[$row['type']]) ? $types[$row['type']] : 'Autre';
                $data[] = [
                    'type' => $label,
                    'count' => (int)$row['count']
                ];
            }
            return $data;
        } catch (Exception $e) {
            return [];
        }
    }

    static function getClosedOrResolvedTicketsByPriority($start_date = '', $end_date = '', $resolved_start = '', $resolved_end = '') {
        global $DB;
        $priorities = [1 => 'Very Low', 2 => 'Low', 3 => 'Medium', 4 => 'High', 5 => 'Very High'];
        try {
            $where = "t.status IN (5,6)";
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }
            if (!empty($resolved_start)) {
                $safe_resolved_start = addslashes($resolved_start . ' 00:00:00');
                $where .= " AND t.closedate >= '$safe_resolved_start'";
            }
            if (!empty($resolved_end)) {
                $safe_resolved_end = addslashes($resolved_end . ' 23:59:59');
                $where .= " AND t.closedate <= '$safe_resolved_end'";
            }
            $query = "SELECT t.priority, COUNT(t.id) as count FROM glpi_tickets t WHERE $where GROUP BY t.priority ORDER BY count DESC";
            $result = $DB->request($query);
            $data = [];
            foreach ($result as $row) {
                $label = isset($priorities[$row['priority']]) ? $priorities[$row['priority']] : 'Autre';
                $data[] = [
                    'priority' => $label,
                    'count' => (int)$row['count']
                ];
            }
            return $data;
        } catch (Exception $e) {
            return [];
        }
    }

    static function getClosedOrResolvedTicketsByStatus($start_date = '', $end_date = '', $resolved_start = '', $resolved_end = '') {
        global $DB;
        $statuses = [5 => 'Résolu', 6 => 'Clôturé'];
        try {
            $where = "t.status IN (5,6)";
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }
            if (!empty($resolved_start)) {
                $safe_resolved_start = addslashes($resolved_start . ' 00:00:00');
                $where .= " AND t.closedate >= '$safe_resolved_start'";
            }
            if (!empty($resolved_end)) {
                $safe_resolved_end = addslashes($resolved_end . ' 23:59:59');
                $where .= " AND t.closedate <= '$safe_resolved_end'";
            }
            $query = "SELECT t.status, COUNT(t.id) as count FROM glpi_tickets t WHERE $where GROUP BY t.status ORDER BY count DESC";
            $result = $DB->request($query);
            $data = [];
            foreach ($result as $row) {
                $label = isset($statuses[$row['status']]) ? $statuses[$row['status']] : 'Autre';
                $data[] = [
                    'status' => $label,
                    'count' => (int)$row['count']
                ];
            }
            return $data;
        } catch (Exception $e) {
            return [];
        }
    }

    static function getClosedOrResolvedTicketsCount($start_date = '', $end_date = '', $resolved_start = '', $resolved_end = '') {
        global $DB;
        try {
            $where = "t.status IN (5,6)";
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }
            if (!empty($resolved_start)) {
                $safe_resolved_start = addslashes($resolved_start . ' 00:00:00');
                $where .= " AND t.closedate >= '$safe_resolved_start'";
            }
            if (!empty($resolved_end)) {
                $safe_resolved_end = addslashes($resolved_end . ' 23:59:59');
                $where .= " AND t.closedate <= '$safe_resolved_end'";
            }
            $query = "SELECT COUNT(t.id) as total FROM glpi_tickets t WHERE $where";
            $result = $DB->request($query);
            foreach ($result as $row) {
                if (isset($row['total'])) {
                    return (int)$row['total'];
                }
            }
            return 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    static function getClosedOrResolvedAverageProcessingDelay($start_date = '', $end_date = '', $resolved_start = '', $resolved_end = '') {
        global $DB;
        try {
            $where = "t.status IN (5,6) AND t.closedate IS NOT NULL AND t.date IS NOT NULL";
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }
            if (!empty($resolved_start)) {
                $safe_resolved_start = addslashes($resolved_start . ' 00:00:00');
                $where .= " AND t.closedate >= '$safe_resolved_start'";
            }
            if (!empty($resolved_end)) {
                $safe_resolved_end = addslashes($resolved_end . ' 23:59:59');
                $where .= " AND t.closedate <= '$safe_resolved_end'";
            }
            $query = "SELECT AVG(DATEDIFF(t.closedate, t.date)) as avg_days FROM glpi_tickets t WHERE $where";
            $result = $DB->request($query);
            foreach ($result as $row) {
                foreach ($row as $value) {
                    if (is_numeric($value)) {
                        return round($value, 2);
                    }
                }
            }
            return 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    static function getClosedOrResolvedTicketsByMonth($start_date = '', $end_date = '', $resolved_start = '', $resolved_end = '') {
        global $DB;
        try {
            $where = "((t.status = 6 AND t.closedate IS NOT NULL) OR (t.status = 5 AND (t.closedate IS NOT NULL OR t.solvedate IS NOT NULL)))";
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }
            if (!empty($resolved_start)) {
                $safe_resolved_start = addslashes($resolved_start . ' 00:00:00');
                $where .= " AND ((t.status = 6 AND t.closedate >= '$safe_resolved_start') OR (t.status = 5 AND (t.closedate >= '$safe_resolved_start' OR t.solvedate >= '$safe_resolved_start')))";
            }
            if (!empty($resolved_end)) {
                $safe_resolved_end = addslashes($resolved_end . ' 23:59:59');
                $where .= " AND ((t.status = 6 AND t.closedate <= '$safe_resolved_end') OR (t.status = 5 AND (t.closedate <= '$safe_resolved_end' OR t.solvedate <= '$safe_resolved_end')))";
            }
            $query = "
                SELECT 
                    CASE 
                        WHEN t.status = 6 THEN DATE_FORMAT(t.closedate, '%Y-%m')
                        WHEN t.status = 5 AND t.closedate IS NOT NULL THEN DATE_FORMAT(t.closedate, '%Y-%m')
                        WHEN t.status = 5 AND t.solvedate IS NOT NULL THEN DATE_FORMAT(t.solvedate, '%Y-%m')
                    END as month,
                    COUNT(t.id) as count
                FROM glpi_tickets t
                WHERE $where
                GROUP BY month
                ORDER BY month ASC
            ";
            $result = $DB->request($query);
            $data = [];
            foreach ($result as $row) {
                $data[] = [
                    'month' => $row['month'],
                    'count' => (int)$row['count']
                ];
            }
            return $data;
        } catch (Exception $e) {
            error_log("GLPI IT Stats Plugin - Error in getClosedOrResolvedTicketsByMonth: " . $e->getMessage());
            return [];
        }
    }

    static function getClosedOrResolvedTicketsByTechnician($start_date = '', $end_date = '', $resolved_start = '', $resolved_end = '') {
        global $DB;
        try {
            $where = "t.status IN (5,6) AND t.closedate IS NOT NULL";
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }
            if (!empty($resolved_start)) {
                $safe_resolved_start = addslashes($resolved_start . ' 00:00:00');
                $where .= " AND t.closedate >= '$safe_resolved_start'";
            }
            if (!empty($resolved_end)) {
                $safe_resolved_end = addslashes($resolved_end . ' 23:59:59');
                $where .= " AND t.closedate <= '$safe_resolved_end'";
            }
            $query = "
                SELECT 
                    COALESCE(CONCAT(u.firstname, ' ', u.realname), u.name, 'Unknown') as technician,
                    COUNT(DISTINCT t.id) as count
                FROM glpi_tickets t
                INNER JOIN glpi_tickets_users tu ON tu.tickets_id = t.id AND tu.type = 2
                LEFT JOIN glpi_users u ON tu.users_id = u.id
                WHERE $where
                GROUP BY tu.users_id, u.firstname, u.realname, u.name
                HAVING count > 0
                ORDER BY count DESC
                LIMIT 10
            ";
            $result = $DB->request($query);
            $data = [];
            foreach ($result as $row) {
                $data[] = [
                    'technician' => $row['technician'],
                    'count' => (int)$row['count']
                ];
            }
            return $data;
        } catch (Exception $e) {
            error_log("GLPI IT Stats Plugin - Error in getClosedOrResolvedTicketsByTechnician: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get SLA delays from database
     */
    static function getSLADelays() {
        global $DB;
        try {
            $query = "SELECT * FROM glpi_plugin_itstats_sla_delays LIMIT 1";
            $result = $DB->request($query);
            $data = $result->current();
            
            if ($data) {
                return [
                    'incident' => (int)$data['incident_delay'],
                    'assistance' => (int)$data['assistance_delay'],
                    'evolution' => (int)$data['evolution_delay']
                ];
            } else {
                // Return default values if no data exists
                return [
                    'incident' => 1,
                    'assistance' => 5,
                    'evolution' => 15
                ];
            }
        } catch (Exception $e) {
            // Return default values on error
            return [
                'incident' => 1,
                'assistance' => 5,
                'evolution' => 15
            ];
        }
    }

    /**
     * Save SLA delays to database
     */
    static function saveSLADelays($incident, $assistance, $evolution) {
        global $DB;
        try {
            // Validate inputs
            if ($incident < 1 || $assistance < 1 || $evolution < 1) {
                return ['success' => false, 'message' => 'Les délais doivent être au moins 1 jour.'];
            }

            // Check if record exists
            $checkQuery = "SELECT COUNT(*) as count FROM glpi_plugin_itstats_sla_delays";
            $checkResult = $DB->request($checkQuery);
            $exists = $checkResult->current()['count'] > 0;

            if ($exists) {
                // Update existing record
                $query = "UPDATE glpi_plugin_itstats_sla_delays SET 
                         incident_delay = " . (int)$incident . ",
                         assistance_delay = " . (int)$assistance . ",
                         evolution_delay = " . (int)$evolution . ",
                         updated_at = NOW()";
            } else {
                // Insert new record
                $query = "INSERT INTO glpi_plugin_itstats_sla_delays 
                         (incident_delay, assistance_delay, evolution_delay, created_at, updated_at) 
                         VALUES (" . (int)$incident . ", " . (int)$assistance . ", " . (int)$evolution . ", NOW(), NOW())";
            }

            $DB->query($query);
            return ['success' => true, 'message' => 'Délais SLA sauvegardés avec succès !'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erreur lors de la sauvegarde : ' . $e->getMessage()];
        }
    }

    /**
     * Get tickets by type (Infra vs Applicatif) for resolved tickets
     */
    static function getResolvedTicketsByType($start_date = '', $end_date = '', $resolved_start = '', $resolved_end = '') {
        global $DB;
        try {
            $where = "t.status IN (5,6)";  // Tickets résolus et fermés
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }
            if (!empty($resolved_start)) {
                $safe_resolved_start = addslashes($resolved_start . ' 00:00:00');
                $where .= " AND t.solvedate >= '$safe_resolved_start'";
            }
            if (!empty($resolved_end)) {
                $safe_resolved_end = addslashes($resolved_end . ' 23:59:59');
                $where .= " AND t.solvedate <= '$safe_resolved_end'";
            }

            $query = "SELECT 
                        CASE 
                            WHEN c.name IN ('infra.nador', 'infra. nador', 'infra.jorf', 'infra. jorf', 'infra.siege', 'infra. siege', 'infra.pfc', 'infra. PFC') THEN 'Infra'
                            WHEN c.name IN ('autorisation', 'SAPSD') THEN 'Applicatif'
                            WHEN c.name IS NULL OR c.name = '' THEN 'Applicatif'
                            ELSE 'Applicatif'
                        END as type,
                        COUNT(t.id) as count
                      FROM glpi_tickets t
                      LEFT JOIN glpi_itilcategories c ON t.itilcategories_id = c.id
                      WHERE $where
                      GROUP BY type
                      ORDER BY type";

            $result = $DB->request($query);
            $data = [
                'Infra' => 0,
                'Applicatif' => 0
            ];
            
            foreach ($result as $row) {
                $data[$row['type']] = (int)$row['count'];
            }
            
            return $data;
        } catch (Exception $e) {
            return ['Infra' => 0, 'Applicatif' => 0];
        }
    }

    /**
     * Get open tickets by type (Infra vs Applicatif) for tables
     */
    static function getOpenTicketsByTypeForTables($start_date = '', $end_date = '') {
        global $DB;
        try {
            $where = "t.status IN (1,2,3,4)";  // Seulement les tickets vraiment ouverts
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }

            $query = "SELECT 
                        CASE 
                            WHEN c.name IN ('infra.nador', 'infra. nador', 'infra.jorf', 'infra. jorf', 'infra.siege', 'infra. siege', 'infra.pfc', 'infra. PFC') THEN 'Infra'
                            WHEN c.name IN ('autorisation', 'SAPSD') THEN 'Applicatif'
                            WHEN c.name IS NULL OR c.name = '' THEN 'Applicatif'
                            ELSE 'Applicatif'
                        END as type,
                        COUNT(t.id) as count
                      FROM glpi_tickets t
                      LEFT JOIN glpi_itilcategories c ON t.itilcategories_id = c.id
                      WHERE $where
                      GROUP BY type
                      ORDER BY type";

            // Debug: Log de la requête SQL
            error_log("DEBUG - getOpenTicketsByTypeForTables SQL: " . $query);
            
            $result = $DB->request($query);
            $data = [
                'Infra' => 0,
                'Applicatif' => 0
            ];
            
            foreach ($result as $row) {
                $data[$row['type']] = (int)$row['count'];
            }
            
            // Debug: Log du résultat
            error_log("DEBUG - getOpenTicketsByTypeForTables result: " . print_r($data, true));
            
            return $data;
        } catch (Exception $e) {
            error_log("DEBUG - getOpenTicketsByTypeForTables error: " . $e->getMessage());
            return ['Infra' => 0, 'Applicatif' => 0];
        }
    }

    /**
     * Insert or update ticket subtype data
     */
    static function upsertTicketSubtype($ticket_id, $category_type, $subtype, $ticket_type, $status, $priority, $opening_date, $resolution_date = null, $technician_id = null) {
        global $DB;
        try {
            // Calculer les délais
            $processing_delay_days = null;
            $assistance_delay_days = null;
            $evolution_delay_days = null;
            
            if ($resolution_date && $opening_date) {
                $processing_delay_days = (strtotime($resolution_date) - strtotime($opening_date)) / (24 * 3600);
            }
            
            // Récupérer les délais SLA configurés
            $sla_delays = self::getSLADelays();
            $assistance_delay = $sla_delays['assistance_delay'] ?? 5;
            $evolution_delay = $sla_delays['evolution_delay'] ?? 15;
            
            // Calculer les délais d'assistance et d'évolution
            if ($processing_delay_days !== null) {
                $assistance_delay_days = $processing_delay_days <= $assistance_delay ? $processing_delay_days : null;
                $evolution_delay_days = $processing_delay_days <= $evolution_delay ? $processing_delay_days : null;
            }
            
            $query = "INSERT INTO glpi_plugin_itstats_ticket_subtypes 
                        (ticket_id, category_type, subtype, ticket_type, status, priority, opening_date, resolution_date, processing_delay_days, assistance_delay_days, evolution_delay_days, technician_id) 
                      VALUES 
                        ($ticket_id, '$category_type', '$subtype', '$ticket_type', $status, $priority, '$opening_date', " . 
                        ($resolution_date ? "'$resolution_date'" : "NULL") . ", " .
                        ($processing_delay_days !== null ? $processing_delay_days : "NULL") . ", " .
                        ($assistance_delay_days !== null ? $assistance_delay_days : "NULL") . ", " .
                        ($evolution_delay_days !== null ? $evolution_delay_days : "NULL") . ", " .
                        ($technician_id ? $technician_id : "NULL") . ")
                      ON DUPLICATE KEY UPDATE 
                        category_type = VALUES(category_type),
                        subtype = VALUES(subtype),
                        ticket_type = VALUES(ticket_type),
                        status = VALUES(status),
                        priority = VALUES(priority),
                        opening_date = VALUES(opening_date),
                        resolution_date = VALUES(resolution_date),
                        processing_delay_days = VALUES(processing_delay_days),
                        assistance_delay_days = VALUES(assistance_delay_days),
                        evolution_delay_days = VALUES(evolution_delay_days),
                        technician_id = VALUES(technician_id),
                        updated_at = CURRENT_TIMESTAMP";
            
            $DB->query($query);
            return true;
        } catch (Exception $e) {
            error_log("Error upserting ticket subtype: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get detailed statistics for tables with subtypes
     */
    static function getDetailedTicketStats($start_date = '', $end_date = '', $resolved_start = '', $resolved_end = '') {
        global $DB;
        try {
            $where_conditions = [];
            
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where_conditions[] = "opening_date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where_conditions[] = "opening_date <= '$safe_end'";
            }
            if (!empty($resolved_start)) {
                $safe_resolved_start = addslashes($resolved_start . ' 00:00:00');
                $where_conditions[] = "resolution_date >= '$safe_resolved_start'";
            }
            if (!empty($resolved_end)) {
                $safe_resolved_end = addslashes($resolved_end . ' 23:59:59');
                $where_conditions[] = "resolution_date <= '$safe_resolved_end'";
            }
            
            $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";
            
            // Statistiques pour les tickets ouverts
            $open_query = "SELECT 
                            category_type,
                            COUNT(*) as total_tickets,
                            SUM(CASE WHEN ticket_type = 'Incident' THEN 1 ELSE 0 END) as incident_count,
                            AVG(CASE WHEN ticket_type = 'Incident' THEN 1 ELSE 0 END) * 100 as incident_rate,
                            AVG(processing_delay_days) as avg_processing_days,
                            AVG(CASE WHEN resolution_date IS NOT NULL THEN processing_delay_days END) as avg_resolved_days
                          FROM glpi_plugin_itstats_ticket_subtypes 
                          WHERE status IN (1,2,3,4) $where_clause
                          GROUP BY category_type";
            
            // Statistiques pour les tickets résolus
            $resolved_query = "SELECT 
                                category_type,
                                COUNT(*) as total_resolved,
                                SUM(CASE WHEN ticket_type = 'Incident' THEN 1 ELSE 0 END) as resolved_incident_count,
                                AVG(CASE WHEN ticket_type = 'Incident' THEN 1 ELSE 0 END) * 100 as resolved_incident_rate,
                                AVG(processing_delay_days) as avg_processing_days,
                                AVG(CASE WHEN resolution_date IS NOT NULL THEN processing_delay_days END) as avg_resolved_days
                              FROM glpi_plugin_itstats_ticket_subtypes 
                              WHERE status = 6 $where_clause
                              GROUP BY category_type";
            
            $open_result = $DB->request($open_query);
            $resolved_result = $DB->request($resolved_query);
            
            $stats = [
                'open' => ['Infra' => [], 'Applicatif' => []],
                'resolved' => ['Infra' => [], 'Applicatif' => []]
            ];
            
            foreach ($open_result as $row) {
                $stats['open'][$row['category_type']] = [
                    'total' => (int)$row['total_tickets'],
                    'incident_count' => (int)$row['incident_count'],
                    'incident_rate' => round($row['incident_rate'], 2),
                    'avg_processing_days' => round($row['avg_processing_days'], 2),
                    'avg_resolved_days' => round($row['avg_resolved_days'], 2)
                ];
            }
            
            foreach ($resolved_result as $row) {
                $stats['resolved'][$row['category_type']] = [
                    'total' => (int)$row['total_resolved'],
                    'incident_count' => (int)$row['resolved_incident_count'],
                    'incident_rate' => round($row['resolved_incident_rate'], 2),
                    'avg_processing_days' => round($row['avg_processing_days'], 2),
                    'avg_resolved_days' => round($row['avg_resolved_days'], 2)
                ];
            }
            
            return $stats;
        } catch (Exception $e) {
            error_log("Error getting detailed ticket stats: " . $e->getMessage());
            return [
                'open' => ['Infra' => [], 'Applicatif' => []],
                'resolved' => ['Infra' => [], 'Applicatif' => []]
            ];
        }
    }

    /**
     * Sync all tickets to the subtypes table
     */
    static function syncAllTicketsToSubtypes() {
        global $DB;
        try {
            $query = "SELECT 
                        t.id,
                        t.status,
                        t.priority,
                        t.date as opening_date,
                        t.solvedate as resolution_date,
                        t.users_id_assign as technician_id,
                        t.type as ticket_type_id,
                        c.name as category_name
                      FROM glpi_tickets t
                      LEFT JOIN glpi_itilcategories c ON t.itilcategories_id = c.id
                      WHERE t.id > 0";
            
            $result = $DB->request($query);
            $synced_count = 0;
            
            foreach ($result as $row) {
                // Déterminer le type de catégorie
                $category_type = 'Applicatif'; // Par défaut
                if (in_array($row['category_name'], ['infra.nador', 'infra. nador', 'infra.jorf', 'infra. jorf', 'infra.siege', 'infra. siege', 'infra.pfc', 'infra. PFC'])) {
                    $category_type = 'Infra';
                }
                
                // Déterminer le type de ticket
                $ticket_types = [1 => 'Incident', 2 => 'Demande', 3 => 'Information', 4 => 'Tâche', 5 => 'Projet'];
                $ticket_type = $ticket_types[$row['ticket_type_id']] ?? 'Demande';
                
                $success = self::upsertTicketSubtype(
                    $row['id'],
                    $category_type,
                    $row['category_name'] ?? 'unknown',
                    $ticket_type,
                    $row['status'],
                    $row['priority'],
                    $row['opening_date'],
                    $row['resolution_date'],
                    $row['technician_id']
                );
                
                if ($success) {
                    $synced_count++;
                }
            }
            
            return $synced_count;
        } catch (Exception $e) {
            error_log("Error syncing tickets to subtypes: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get tickets count by subtypes (Infra vs Applicatif) using JOIN with categories
     */
    static function getTicketsBySubtypes($start_date = '', $end_date = '', $status_filter = '') {
        global $DB;
        try {
            $where_conditions = [];
            
            // Date filters
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where_conditions[] = "t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where_conditions[] = "t.date <= '$safe_end'";
            }
            
            // Status filter
            if ($status_filter === 'open') {
                $where_conditions[] = "t.status IN (1,2,3,4)";
            } elseif ($status_filter === 'closed') {
                $where_conditions[] = "t.status IN (5,6)";
            } elseif (!empty($status_filter)) {
                $where_conditions[] = "t.status = $status_filter";
            }
            
            $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";
            
            // Récupérer les délais SLA configurés
            $sla_delays = self::getSLADelays();
            $incident_sla = $sla_delays['incident'] ?? 1; // Changed from incident_delay to incident
            
            $query = "SELECT 
                        CASE 
                            WHEN c.name IN ('infra.nador', 'infra. nador', 'infra.jorf', 'infra. jorf', 'infra.siege', 'infra. siege', 'infra.pfc', 'infra. PFC') THEN 'Infra'
                            WHEN c.name IN ('autorisation', 'SAPSD') THEN 'Applicatif'
                            WHEN c.name IS NULL OR c.name = '' THEN 'Applicatif'
                            ELSE 'Applicatif'
                        END as subtype,
                        COUNT(t.id) as count,
                        SUM(CASE WHEN t.type = 1 THEN 1 ELSE 0 END) as incident_count,
                        SUM(CASE WHEN t.type = 2 THEN 1 ELSE 0 END) as demande_count,
                        SUM(CASE WHEN t.type = 1 AND t.solvedate IS NOT NULL AND DATEDIFF(t.solvedate, t.date) <= $incident_sla THEN 1 ELSE 0 END) as incidents_in_sla,
                        AVG(CASE WHEN t.solvedate IS NOT NULL THEN 
                            DATEDIFF(t.solvedate, t.date) 
                        END) as avg_processing_days
                      FROM glpi_tickets t
                      LEFT JOIN glpi_itilcategories c ON t.itilcategories_id = c.id
                      $where_clause
                      GROUP BY subtype
                      ORDER BY subtype";
            
            $result = $DB->request($query);
            $data = [
                'Infra' => [
                    'total' => 0,
                    'incident_count' => 0,
                    'demande_count' => 0,
                    'incidents_in_sla' => 0,
                    'avg_processing_days' => 0
                ],
                'Applicatif' => [
                    'total' => 0,
                    'incident_count' => 0,
                    'demande_count' => 0,
                    'incidents_in_sla' => 0,
                    'avg_processing_days' => 0
                ]
            ];
            
            foreach ($result as $row) {
                $subtype = $row['subtype'];
                $data[$subtype]['total'] = (int)$row['count'];
                $data[$subtype]['incident_count'] = (int)$row['incident_count'];
                $data[$subtype]['demande_count'] = (int)$row['demande_count'];
                $data[$subtype]['incidents_in_sla'] = (int)$row['incidents_in_sla'];
                $data[$subtype]['avg_processing_days'] = $row['avg_processing_days'] !== null ? round($row['avg_processing_days'], 2) : 0;
            }
            
            return $data;
        } catch (Exception $e) {
            error_log("Error getting tickets by subtypes: " . $e->getMessage());
            return [
                'Infra' => ['total' => 0, 'incident_count' => 0, 'demande_count' => 0, 'incidents_in_sla' => 0, 'avg_processing_days' => 0],
                'Applicatif' => ['total' => 0, 'incident_count' => 0, 'demande_count' => 0, 'incidents_in_sla' => 0, 'avg_processing_days' => 0]
            ];
        }
    }

    /**
     * Get assistance request statistics by subtypes
     */
    static function getAssistanceRequestStats($start_date = '', $end_date = '', $status_filter = '') {
        global $DB;
        try {
            $where_conditions = [];
            
            // Date filters
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where_conditions[] = "t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where_conditions[] = "t.date <= '$safe_end'";
            }
            
            // Status filter
            if ($status_filter === 'open') {
                $where_conditions[] = "t.status IN (1,2,3,4)";
            } elseif ($status_filter === 'closed') {
                $where_conditions[] = "t.status IN (5,6)";
            }
            
            $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";
            
            $query = "SELECT 
                        CASE 
                            WHEN c.name IN ('infra.nador', 'infra. nador', 'infra.jorf', 'infra. jorf', 'infra.siege', 'infra. siege', 'infra.pfc', 'infra. PFC') THEN 'Infra'
                            WHEN c.name IN ('autorisation', 'SAPSD') THEN 'Applicatif'
                            WHEN c.name IS NULL OR c.name = '' THEN 'Applicatif'
                            ELSE 'Applicatif'
                        END as subtype,
                        COUNT(t.id) as total_assistance_requests,
                        AVG(CASE WHEN t.solvedate IS NOT NULL THEN 
                            DATEDIFF(t.solvedate, t.date) 
                        END) as avg_assistance_processing_days,
                        AVG(CASE WHEN t.solvedate IS NOT NULL AND t.date >= DATE_SUB(NOW(), INTERVAL 3 MONTH) THEN 
                            DATEDIFF(t.solvedate, t.date) 
                        END) as avg_assistance_processing_days_3months
                      FROM glpi_tickets t
                      LEFT JOIN glpi_itilcategories c ON t.itilcategories_id = c.id
                      $where_clause
                      AND t.type = 2
                      GROUP BY subtype
                      ORDER BY subtype";
            
            $result = $DB->request($query);
            $data = [
                'Infra' => [
                    'total_assistance_requests' => 0,
                    'avg_assistance_processing_days' => 0,
                    'avg_assistance_processing_days_3months' => 0
                ],
                'Applicatif' => [
                    'total_assistance_requests' => 0,
                    'avg_assistance_processing_days' => 0,
                    'avg_assistance_processing_days_3months' => 0
                ]
            ];
            
            foreach ($result as $row) {
                $subtype = $row['subtype'];
                $data[$subtype]['total_assistance_requests'] = (int)$row['total_assistance_requests'];
                $data[$subtype]['avg_assistance_processing_days'] = $row['avg_assistance_processing_days'] !== null ? round($row['avg_assistance_processing_days'], 2) : 0;
                $data[$subtype]['avg_assistance_processing_days_3months'] = $row['avg_assistance_processing_days_3months'] !== null ? round($row['avg_assistance_processing_days_3months'], 2) : 0;
            }
            
            return $data;
        } catch (Exception $e) {
            error_log("Error getting assistance request stats: " . $e->getMessage());
            return [
                'Infra' => ['total_assistance_requests' => 0, 'avg_assistance_processing_days' => 0, 'avg_assistance_processing_days_3months' => 0],
                'Applicatif' => ['total_assistance_requests' => 0, 'avg_assistance_processing_days' => 0, 'avg_assistance_processing_days_3months' => 0]
            ];
        }
    }

    /**
     * Get average processing days for the last 3 months
     */
    static function getAverageProcessingDays3Months($start_date = '', $end_date = '', $status_filter = '') {
        global $DB;
        try {
            $where_conditions = [];
            
            // Date filters
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where_conditions[] = "t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where_conditions[] = "t.date <= '$safe_end'";
            }
            
            // Status filter
            if ($status_filter === 'open') {
                $where_conditions[] = "t.status IN (1,2,3,4)";
            } elseif ($status_filter === 'closed') {
                $where_conditions[] = "t.status IN (5,6)";
            }
            
            // Only tickets from last 3 months
            $three_months_ago = date('Y-m-d', strtotime('-3 months'));
            $where_conditions[] = "t.date >= '$three_months_ago'";
            
            $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";
            
            $query = "SELECT 
                        CASE 
                            WHEN c.name IN ('infra.nador', 'infra. nador', 'infra.jorf', 'infra. jorf', 'infra.siege', 'infra. siege', 'infra.pfc', 'infra. PFC') THEN 'Infra'
                            WHEN c.name IN ('autorisation', 'SAPSD') THEN 'Applicatif'
                            WHEN c.name IS NULL OR c.name = '' THEN 'Applicatif'
                            ELSE 'Applicatif'
                        END as subtype,
                        AVG(CASE WHEN t.solvedate IS NOT NULL THEN 
                            DATEDIFF(t.solvedate, t.date) 
                        END) as avg_processing_days_3months
                      FROM glpi_tickets t
                      LEFT JOIN glpi_itilcategories c ON t.itilcategories_id = c.id
                      $where_clause
                      GROUP BY subtype
                      ORDER BY subtype";
            
            $result = $DB->request($query);
            $data = [
                'Infra' => 0,
                'Applicatif' => 0
            ];
            
            foreach ($result as $row) {
                $subtype = $row['subtype'];
                $data[$subtype] = $row['avg_processing_days_3months'] !== null ? round($row['avg_processing_days_3months'], 2) : 0;
            }
            
            return $data;
        } catch (Exception $e) {
            error_log("Error getting 3 months average processing days: " . $e->getMessage());
            return [
                'Infra' => 0,
                'Applicatif' => 0
            ];
        }
    }

    /**
     * Get detailed statistics for tables with subtypes using JOIN
     */
    static function getDetailedTicketStatsWithJoin($start_date = '', $end_date = '', $resolved_start = '', $resolved_end = '') {
        global $DB;
        try {
            // Statistiques pour les tickets ouverts
            $open_stats = self::getTicketsBySubtypes($start_date, $end_date, 'open');
            
            // Statistiques pour les tickets fermés
            $closed_stats = self::getTicketsBySubtypes($start_date, $end_date, 'closed');
            
            // Moyennes sur 3 mois pour les tickets ouverts
            $open_3months = self::getAverageProcessingDays3Months($start_date, $end_date, 'open');
            
            // Moyennes sur 3 mois pour les tickets fermés
            $closed_3months = self::getAverageProcessingDays3Months($start_date, $end_date, 'closed');
            
            // Statistiques des demandes d'assistance
            $open_assistance = self::getAssistanceRequestStats($start_date, $end_date, 'open');
            $closed_assistance = self::getAssistanceRequestStats($start_date, $end_date, 'closed');
            
            // Calculer les taux
            foreach (['Infra', 'Applicatif'] as $subtype) {
                if ($open_stats[$subtype]['total'] > 0) {
                    $open_stats[$subtype]['incident_rate'] = round(($open_stats[$subtype]['incident_count'] / $open_stats[$subtype]['total']) * 100, 2);
                } else {
                    $open_stats[$subtype]['incident_rate'] = 0;
                }
                
                if ($closed_stats[$subtype]['total'] > 0) {
                    $closed_stats[$subtype]['incident_rate'] = round(($closed_stats[$subtype]['incident_count'] / $closed_stats[$subtype]['total']) * 100, 2);
                } else {
                    $closed_stats[$subtype]['incident_rate'] = 0;
                }
                
                // Calculer le taux SLA pour les incidents résolus
                if ($closed_stats[$subtype]['incident_count'] > 0) {
                    $closed_stats[$subtype]['sla_rate'] = round(($closed_stats[$subtype]['incidents_in_sla'] / $closed_stats[$subtype]['incident_count']) * 100, 2);
                } else {
                    $closed_stats[$subtype]['sla_rate'] = 0;
                }
                
                // Ajouter les moyennes sur 3 mois
                $open_stats[$subtype]['avg_processing_days_3months'] = $open_3months[$subtype];
                $closed_stats[$subtype]['avg_processing_days_3months'] = $closed_3months[$subtype];
                
                // Ajouter les statistiques des demandes d'assistance
                $open_stats[$subtype]['assistance_requests'] = $open_assistance[$subtype]['total_assistance_requests'];
                $open_stats[$subtype]['assistance_processing_days'] = $open_assistance[$subtype]['avg_assistance_processing_days'];
                $open_stats[$subtype]['assistance_processing_days_3months'] = $open_assistance[$subtype]['avg_assistance_processing_days_3months'];
                
                $closed_stats[$subtype]['assistance_requests'] = $closed_assistance[$subtype]['total_assistance_requests'];
                $closed_stats[$subtype]['assistance_processing_days'] = $closed_assistance[$subtype]['avg_assistance_processing_days'];
                $closed_stats[$subtype]['assistance_processing_days_3months'] = $closed_assistance[$subtype]['avg_assistance_processing_days_3months'];
            }
            
            return [
                'open' => $open_stats,
                'closed' => $closed_stats
            ];
        } catch (Exception $e) {
            error_log("Error getting detailed ticket stats with join: " . $e->getMessage());
            return [
                'open' => ['Infra' => [], 'Applicatif' => []],
                'closed' => ['Infra' => [], 'Applicatif' => []]
            ];
        }
    }

    /**
     * Get detailed technician statistics including ticket types
     */
    static function getTechnicianDetailedStats($start_date = '', $end_date = '') {
        global $DB;
        try {
            $where = "t.status IN (1,2,3,4)";
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }
            
            // Récupérer les délais SLA
            $sla_delays = self::getSLADelays();
            $incident_sla = $sla_delays['incident'] ?? 1;
            $assistance_sla = $sla_delays['assistance'] ?? 1;
            $evolution_sla = $sla_delays['evolution'] ?? 1;
            
            $query = "
                SELECT 
                    COALESCE(CONCAT(u.firstname, ' ', u.realname), u.name, 'Unknown') as technician_name,
                    COUNT(DISTINCT t.id) as total_tickets,
                    SUM(CASE WHEN t.type = " . self::TYPE_INCIDENT . " THEN 1 ELSE 0 END) as incident_count,
                    SUM(CASE WHEN t.type = " . self::TYPE_EVOLUTION . " THEN 1 ELSE 0 END) as evolution_count,
                    SUM(CASE WHEN t.type = " . self::TYPE_ASSISTANCE . " THEN 1 ELSE 0 END) as assistance_count,
                    SUM(CASE WHEN t.type = " . self::TYPE_NON_RENSEIGNE . " THEN 1 ELSE 0 END) as non_renseigne_count,
                    SUM(CASE WHEN t.type = " . self::TYPE_PROJET . " THEN 1 ELSE 0 END) as projet_count,
                    SUM(CASE WHEN t.type = " . self::TYPE_INCIDENT . " AND DATEDIFF(NOW(), t.date) > $incident_sla THEN 1 ELSE 0 END) as incident_sla_exceeded,
                    SUM(CASE WHEN t.type = " . self::TYPE_ASSISTANCE . " AND DATEDIFF(NOW(), t.date) > $assistance_sla THEN 1 ELSE 0 END) as assistance_sla_exceeded,
                    SUM(CASE WHEN t.type = " . self::TYPE_EVOLUTION . " AND DATEDIFF(NOW(), t.date) > $evolution_sla THEN 1 ELSE 0 END) as evolution_sla_exceeded,
                    (
                        SELECT t2.name 
                        FROM glpi_tickets t2 
                        INNER JOIN glpi_tickets_users tu2 ON tu2.tickets_id = t2.id AND tu2.type = 2
                        WHERE tu2.users_id = tu.users_id 
                        AND t2.status IN (1,2,3,4)
                        ORDER BY t2.date ASC 
                        LIMIT 1
                    ) as oldest_ticket_title
                FROM glpi_tickets t
                INNER JOIN glpi_tickets_users tu ON tu.tickets_id = t.id AND tu.type = 2
                LEFT JOIN glpi_users u ON tu.users_id = u.id
                WHERE $where
                GROUP BY tu.users_id, u.firstname, u.realname, u.name
                HAVING total_tickets > 0
                ORDER BY total_tickets DESC
                LIMIT 10
            ";
            
            $result = $DB->request($query);
            $data = [];
            foreach ($result as $row) {
                $data[] = [
                    'technician' => $row['technician_name'],
                    'total_tickets' => (int)$row['total_tickets'],
                    'incident_count' => (int)$row['incident_count'],
                    'evolution_count' => (int)$row['evolution_count'],
                    'assistance_count' => (int)$row['assistance_count'],
                    'non_renseigne_count' => (int)$row['non_renseigne_count'],
                    'projet_count' => (int)$row['projet_count'],
                    'incident_sla_exceeded' => (int)$row['incident_sla_exceeded'],
                    'assistance_sla_exceeded' => (int)$row['assistance_sla_exceeded'],
                    'evolution_sla_exceeded' => (int)$row['evolution_sla_exceeded'],
                    'oldest_ticket_title' => $row['oldest_ticket_title'] ?? 'Aucun ticket'
                ];
            }
            return $data;
        } catch (Exception $e) {
            error_log("GLPI IT Stats Plugin - Error in getTechnicianDetailedStats: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get tickets that have exceeded SLA for a specific technician
     */
    static function getTechnicianSLAExceededTickets($technician_name, $start_date = '', $end_date = '') {
        global $DB;
        try {
            $where = "t.status IN (1,2,3,4)";
            if (!empty($start_date)) {
                $safe_start = addslashes($start_date . ' 00:00:00');
                $where .= " AND t.date >= '$safe_start'";
            }
            if (!empty($end_date)) {
                $safe_end = addslashes($end_date . ' 23:59:59');
                $where .= " AND t.date <= '$safe_end'";
            }
            
            // Récupérer les délais SLA
            $sla_delays = self::getSLADelays();
            $incident_sla = $sla_delays['incident'] ?? 1;
            $assistance_sla = $sla_delays['assistance'] ?? 1;
            $evolution_sla = $sla_delays['evolution'] ?? 1;
            
            $query = "
                SELECT 
                    t.id,
                    t.name as ticket_name,
                    t.type,
                    t.date,
                    t.status,
                    DATEDIFF(NOW(), t.date) as days_open,
                    CASE 
                        WHEN t.type = 1 THEN $incident_sla
                        WHEN t.type = 5 THEN $assistance_sla
                        WHEN t.type = 4 THEN $evolution_sla
                        ELSE 1
                    END as sla_limit,
                    CASE 
                        WHEN t.type = 1 THEN 'Incident'
                        WHEN t.type = 2 THEN 'Demande'
                        WHEN t.type = 3 THEN 'Projet'
                        WHEN t.type = 4 THEN 'Demande Evolution'
                        WHEN t.type = 5 THEN 'Demande Assistance'
                        WHEN t.type = 6 THEN 'Non Renseigne'
                        ELSE 'Autre'
                    END as type_name
                FROM glpi_tickets t
                INNER JOIN glpi_tickets_users tu ON tu.tickets_id = t.id AND tu.type = 2
                LEFT JOIN glpi_users u ON tu.users_id = u.id
                WHERE $where
                AND COALESCE(CONCAT(u.firstname, ' ', u.realname), u.name, 'Unknown') = ?
                AND (
                    (t.type = 1 AND DATEDIFF(NOW(), t.date) > $incident_sla) OR
                    (t.type = 5 AND DATEDIFF(NOW(), t.date) > $assistance_sla) OR
                    (t.type = 4 AND DATEDIFF(NOW(), t.date) > $evolution_sla)
                )
                ORDER BY t.date ASC
            ";
            
            $result = $DB->request($query, [$technician_name]);
            $data = [];
            foreach ($result as $row) {
                $data[] = [
                    'id' => (int)$row['id'],
                    'name' => $row['ticket_name'],
                    'type' => $row['type_name'],
                    'date' => $row['date'],
                    'status' => (int)$row['status'],
                    'days_open' => (int)$row['days_open'],
                    'sla_limit' => (int)$row['sla_limit'],
                    'days_overdue' => (int)$row['days_open'] - (int)$row['sla_limit']
                ];
            }
            return $data;
        } catch (Exception $e) {
            error_log("GLPI IT Stats Plugin - Error in getTechnicianSLAExceededTickets: " . $e->getMessage());
            return [];
        }
    }
}
?>
