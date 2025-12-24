<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/models/BusStop.php';

$action = $_GET['action'] ?? 'list';

try {
    $bus = new BusStop();
    
    switch ($action) {
        case 'list':
            $stops = $bus->getActiveStops();
            echo json_encode(['success'=>true,'data'=>$stops]);
            break;
            
        case 'route':
            $stopId = intval($_GET['stop_id'] ?? 0);
            if ($stopId <= 0) {
                http_response_code(400);
                echo json_encode(['success'=>false,'message'=>'Invalid stop ID']);
                exit();
            }
            
            $route = $bus->getRouteFromStop($stopId);
            echo json_encode(['success'=>true,'data'=>$route]);
            break;
            
        case 'final':
            $final = $bus->getFinalDestination();
            echo json_encode(['success'=>true,'data'=>$final]);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success'=>false,'message'=>'Invalid action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Server error']);
}
?>


