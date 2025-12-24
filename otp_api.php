<?php
session_start();
header('Content-Type: application/json');
require_once 'models/Otp.php';

// Prevent any HTML output that could break JSON
ob_start();
error_reporting(0);
ini_set('display_errors', 0);

try {
    // Clear any output buffer and set content type to JSON
    ob_clean();
    
    // Check if request is POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit();
    }
    
    $action = $_POST['action'] ?? '';
    $email = trim($_POST['email'] ?? '');
    $purpose = $_POST['purpose'] ?? 'register';
    
    if (empty($email)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Email is required']);
        exit();
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        exit();
    }
    
    $otp = new Otp();
    
    switch ($action) {
        case 'generate_otp':
            $result = $otp->generateAndSendOTP($email, $purpose);
            echo json_encode($result);
            break;
            
        case 'resend_otp':
            $result = $otp->resendOTP($email, $purpose);
            echo json_encode($result);
            break;
            
        case 'verify_otp':
            $code = trim($_POST['code'] ?? '');
            if (empty($code)) {
                echo json_encode(['success' => false, 'message' => 'Verification code is required']);
                break;
            }
            
            if (strlen($code) !== 6 || !ctype_digit($code)) {
                echo json_encode(['success' => false, 'message' => 'Please enter a valid 6-digit code']);
                break;
            }
            
            $verified = $otp->verifyCode($email, $code, $purpose);
            if ($verified) {
                echo json_encode([
                    'success' => true, 
                    'message' => 'Code verified successfully',
                    'redirect' => $_POST['redirect'] ?? 'index.php'
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid or expired verification code']);
            }
            break;
            
        case 'check_status':
            $status = $otp->getOTPStatus($email, $purpose);
            echo json_encode([
                'success' => true,
                'status' => $status
            ]);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
    
} catch (Exception $e) {
    error_log('OTP API error: ' . $e->getMessage());
    
    // Final cleanup before JSON output
    ob_clean();
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while processing your request. Please try again.',
        'error' => $e->getMessage()
    ]);
}
?>
