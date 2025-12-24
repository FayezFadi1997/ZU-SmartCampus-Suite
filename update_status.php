<?php
session_start();
require_once 'models/Doctor.php';
require_once 'models/DoctorSchedule.php';

// Set content type to JSON
header('Content-Type: application/json');

// Check if doctor is logged in
if (!isset($_SESSION['doctor_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['status'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Status not provided']);
    exit();
}

$new_status = $input['status'];

// Validate status
if (!in_array($new_status, ['online', 'offline'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit();
}

$doctor = new Doctor();
$scheduleModel = new DoctorSchedule();

try {
    // Check if doctor has auto-schedule enabled and if there's a schedule conflict
    $doctor_info = $doctor->getDoctorById($_SESSION['doctor_id']);
    $schedule_warning = '';
    
    if ($doctor_info && $doctor_info['auto_schedule_enabled']) {
        $should_be_online = $scheduleModel->shouldDoctorBeOnline($_SESSION['doctor_id']);
        $expected_status = $should_be_online ? 'online' : 'offline';
        
        if ($new_status !== $expected_status) {
            $schedule_warning = "Note: Your schedule suggests you should be {$expected_status} at this time.";
        }
    }
    
    if ($doctor->updateDoctorStatus($_SESSION['doctor_id'], $new_status)) {
        $response = [
            'success' => true, 
            'message' => 'Status updated successfully',
            'new_status' => $new_status
        ];
        
        if ($schedule_warning) {
            $response['schedule_warning'] = $schedule_warning;
        }
        
        echo json_encode($response);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to update status']);
    }
} catch (Exception $e) {
    error_log("Exception during status update: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
