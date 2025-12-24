<?php
/*
 * ZU SmartCampus Suite - Simple ESP32 API
 * Simplified API endpoint for ESP32 dual LED status control
 * 
 * This API allows ESP32 to:
 * 1. GET current doctor status from database
 * 2. POST new status to database
 * 
 * Usage:
 * GET  /esp32_simple_api.php?doctor_id=1 - Get current status
 * POST /esp32_simple_api.php - Update status with JSON: {"doctor_id": 1, "status": "online"}
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Database configuration
require_once 'config/database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception("Database connection failed");
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database connection error: ' . $e->getMessage()
    ]);
    exit();
}

// Handle different request methods
switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        handleGetRequest($conn);
        break;
        
    case 'POST':
        handlePostRequest($conn);
        break;
        
    default:
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed'
        ]);
        break;
}

function handleGetRequest($conn) {
    // Get doctor ID from query parameter (default to 1 if not specified)
    $doctor_id = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 1;
    
    try {
        $stmt = $conn->prepare("SELECT id, name, email, status, specialization FROM doctors WHERE id = ?");
        $stmt->execute([$doctor_id]);
        $doctor = $stmt->fetch();
        
        if ($doctor) {
            echo json_encode([
                'success' => true,
                'data' => [
                    'doctor_id' => $doctor['id'],
                    'name' => $doctor['name'],
                    'email' => $doctor['email'],
                    'status' => $doctor['status'],
                    'specialization' => $doctor['specialization'],
                    'timestamp' => date('Y-m-d H:i:s')
                ]
            ]);
        } else {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Doctor not found with ID: ' . $doctor_id
            ]);
        }
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
}

function handlePostRequest($conn) {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate input
    if (!isset($input['doctor_id']) || !isset($input['status'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Missing required fields: doctor_id and status'
        ]);
        return;
    }
    
    $doctor_id = (int)$input['doctor_id'];
    $status = $input['status'];
    
    // Validate status
    if (!in_array($status, ['online', 'offline'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid status. Must be "online" or "offline"'
        ]);
        return;
    }
    
    try {
        // Check if doctor exists
        $stmt = $conn->prepare("SELECT id, name FROM doctors WHERE id = ?");
        $stmt->execute([$doctor_id]);
        $doctor = $stmt->fetch();
        
        if (!$doctor) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Doctor not found with ID: ' . $doctor_id
            ]);
            return;
        }
        
        // Update doctor status
        $stmt = $conn->prepare("UPDATE doctors SET status = ? WHERE id = ?");
        $result = $stmt->execute([$status, $doctor_id]);
        
        if ($result) {
            // Get updated doctor info
            $stmt = $conn->prepare("SELECT id, name, email, status FROM doctors WHERE id = ?");
            $stmt->execute([$doctor_id]);
            $updated_doctor = $stmt->fetch();
            
            echo json_encode([
                'success' => true,
                'message' => 'Status updated successfully',
                'data' => [
                    'doctor_id' => $updated_doctor['id'],
                    'name' => $updated_doctor['name'],
                    'email' => $updated_doctor['email'],
                    'status' => $updated_doctor['status'],
                    'updated_at' => date('Y-m-d H:i:s')
                ]
            ]);
            
            // Log the status change
            error_log("ESP32 API: Doctor ID {$doctor_id} status changed to {$status}");
            
        } else {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Failed to update status'
            ]);
        }
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
}

// Helper function to log API calls
function logApiCall($method, $data = null) {
    $log_entry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'method' => $method,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'data' => $data
    ];
    
    error_log("ESP32 API Call: " . json_encode($log_entry));
}

?>
