<?php
include ('../../../inc/includes.php');

Session::checkRight("plugin_itstats", READ);

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$start_date = $_GET['start_date'] ?? null;
$end_date = $_GET['end_date'] ?? null;

switch ($action) {
    case 'status':
        echo json_encode(PluginItstatsStats::getTicketsByStatus($start_date, $end_date));
        break;
        
    case 'technician':
        echo json_encode(PluginItstatsStats::getTicketsByTechnician($start_date, $end_date));
        break;
        
    case 'time':
        $days = $_GET['days'] ?? 30;
        echo json_encode(PluginItstatsStats::getTicketsOverTime($days));
        break;
        
    case 'category':
        echo json_encode(PluginItstatsStats::getTicketsByCategory($start_date, $end_date));
        break;
        
    case 'priority':
        echo json_encode(PluginItstatsStats::getTicketsByPriority($start_date, $end_date));
        break;
        
    default:
        echo json_encode(['error' => 'Invalid action']);
}
?>
