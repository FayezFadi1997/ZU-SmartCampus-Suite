<?php
session_start();

// Simple cropped photo upload handler
header('Content-Type: application/json');

if (!isset($_SESSION['doctor_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] != "POST" || !isset($_POST['action']) || $_POST['action'] != 'update_photo') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

if (!isset($_FILES['profile_photo']) || $_FILES['profile_photo']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
    exit();
}

try {
    require_once 'models/Doctor.php';
    
    $upload_dir = 'uploads/doctors/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $new_filename = 'doctor_' . $_SESSION['doctor_id'] . '_' . time() . '.jpg';
    $upload_path = $upload_dir . $new_filename;
    
    if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $upload_path)) {
        $doctor = new Doctor();
        
        // Get current doctor info to delete old photo
        $doctor_info = $doctor->getDoctorById($_SESSION['doctor_id']);
        
        // Delete old photo if it exists and is not a default avatar
        if (!empty($doctor_info['photo']) && !str_contains($doctor_info['photo'], 'assets/avatars/')) {
            if (file_exists($doctor_info['photo'])) {
                unlink($doctor_info['photo']);
            }
        }
        
        // Update photo path in database
        if ($doctor->updateDoctorPhoto($_SESSION['doctor_id'], $upload_path)) {
            echo json_encode([
                'success' => true, 
                'message' => 'Profile picture updated successfully!',
                'photo_path' => $upload_path,
                'timestamp' => time()
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database update failed']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'File upload failed']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
