<?php
session_start();
require_once 'models/Doctor.php';

// Set content type to JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Function to validate API key
function validateApiKey($apiKey) {
    if (empty($apiKey)) {
        error_log("IoT API: Empty API key received");
        return false;
    }
    
    error_log("IoT API: Validating API key: " . $apiKey);
    
    try {
        $doctor = new Doctor();
        $doctors = $doctor->getAllDoctors();
        
        error_log("IoT API: Checking against " . count($doctors) . " doctors");
        
        foreach ($doctors as $doctor_data) {
            $expectedKey = md5($doctor_data['email'] . $doctor_data['id'] . 'iot_secret');
            error_log("IoT API: Doctor ID " . $doctor_data['id'] . " (" . $doctor_data['email'] . ") - Expected key: " . $expectedKey);
            
            if ($apiKey === $expectedKey) {
                error_log("IoT API: API key matched for doctor ID " . $doctor_data['id']);
                return $doctor_data;
            }
        }
        
        error_log("IoT API: No matching API key found");
        return false;
    } catch (Exception $e) {
        error_log("API key validation error: " . $e->getMessage());
        return false;
    }
}

// Function to get API key from request
function getApiKey() {
    // Check Authorization header
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
    } else {
        // Fallback for servers without getallheaders()
        $headers = [];
        foreach ($_SERVER as $name => $value) {
            if (substr($name, 0, 5) == 'HTTP_') {
                $headers[str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))))] = $value;
            }
        }
    }
    
    // Make headers case-insensitive
    $headers = array_change_key_case($headers, CASE_LOWER);
    
    error_log("IoT API: All headers: " . json_encode($headers));
    
    // Check Authorization header
    if (isset($headers['authorization'])) {
        $auth = $headers['authorization'];
        if (strpos($auth, 'Bearer ') === 0) {
            return substr($auth, 7);
        }
    }
    
    // Check X-API-Key header (case insensitive)
    if (isset($headers['x-api-key'])) {
        return $headers['x-api-key'];
    }
    
    // Check POST data
    if (isset($_POST['api_key'])) {
        return $_POST['api_key'];
    }
    
    // Check GET parameter
    if (isset($_GET['api_key'])) {
        return $_GET['api_key'];
    }
    
    // Check JSON body
    $rawInput = file_get_contents('php://input');
    if (!empty($rawInput)) {
        $input = json_decode($rawInput, true);
        if (isset($input['api_key'])) {
            return $input['api_key'];
        }
    }
    
    return null;
}

// Log all request details for debugging
error_log("IoT API: === NEW REQUEST ===");
error_log("IoT API: Method: " . $_SERVER['REQUEST_METHOD']);
error_log("IoT API: Headers: " . json_encode(getallheaders()));
error_log("IoT API: Raw input: " . file_get_contents('php://input'));

// Get API key and validate
$apiKey = getApiKey();
error_log("IoT API: Received API key from request: " . ($apiKey ? $apiKey : 'NULL'));
$doctor_data = validateApiKey($apiKey);

if (!$doctor_data) {
    error_log("IoT API: API key validation failed");
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid or missing API key',
        'error_code' => 'INVALID_API_KEY',
        'debug' => [
            'received_key' => $apiKey,
            'method' => $_SERVER['REQUEST_METHOD']
        ]
    ]);
    exit();
}

error_log("IoT API: API key validated for doctor ID: " . $doctor_data['id']);

$doctor_id = $doctor_data['id'];

// Handle different request methods
switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        // Get current status
        try {
            $doctor = new Doctor();
            $current_doctor = $doctor->getDoctorById($doctor_id);
            
            if ($current_doctor) {
                echo json_encode([
                    'success' => true,
                    'data' => [
                        'doctor_id' => $current_doctor['id'],
                        'name' => $current_doctor['name'],
                        'email' => $current_doctor['email'],
                        'status' => $current_doctor['status'],
                        'officeno' => $current_doctor['officeno'],
                        'specialization' => $current_doctor['specialization'],
                        'last_updated' => date('Y-m-d H:i:s')
                    ]
                ]);
            } else {
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'message' => 'Doctor not found'
                ]);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Server error',
                'error' => $e->getMessage()
            ]);
        }
        break;
        
    case 'POST':
        // Update status
        $rawInput = file_get_contents('php://input');
        error_log("IoT API POST: Raw input: " . $rawInput);
        
        $input = json_decode($rawInput, true);
        error_log("IoT API POST: Decoded input: " . json_encode($input));
        
        if (!isset($input['status']) || !in_array($input['status'], ['online', 'offline'])) {
            error_log("IoT API POST: Invalid status received: " . ($input['status'] ?? 'NULL'));
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Invalid status. Must be "online" or "offline"',
                'error_code' => 'INVALID_STATUS',
                'received' => $input
            ]);
            exit();
        }
        
        $new_status = $input['status'];
        error_log("IoT API POST: Updating doctor $doctor_id to status: $new_status");
        
        try {
            $doctor = new Doctor();
            
            if ($doctor->updateDoctorStatus($doctor_id, $new_status)) {
                $updated_doctor = $doctor->getDoctorById($doctor_id);
                error_log("IoT API POST: Status updated successfully for doctor $doctor_id");
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Status updated successfully',
                    'data' => [
                        'doctor_id' => $updated_doctor['id'],
                        'name' => $updated_doctor['name'],
                        'status' => $updated_doctor['status'],
                        'updated_at' => date('Y-m-d H:i:s')
                    ]
                ]);
            } else {
                error_log("IoT API POST: Failed to update status for doctor $doctor_id");
                http_response_code(500);
                echo json_encode([
                    'success' => false,
                    'message' => 'Failed to update status'
                ]);
            }
        } catch (Exception $e) {
            error_log("IoT API POST: Exception: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Server error',
                'error' => $e->getMessage()
            ]);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed',
            'error_code' => 'METHOD_NOT_ALLOWED'
        ]);
        break;
}
?>
