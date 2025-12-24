<?php
session_start();
require_once 'models/Doctor.php';
require_once 'models/Chat.php';
require_once 'models/DoctorSchedule.php';
require_once 'i18n.php';

// Check if doctor is logged in
if(!isset($_SESSION['doctor_id'])) {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';
$doctor = new Doctor();
$doctor_info = $doctor->getDoctorById($_SESSION['doctor_id']);
$chatModel = new Chat();
$accepted_chats = $chatModel->getAcceptedChatsForDoctor($_SESSION['doctor_id']);
$scheduleModel = new DoctorSchedule();
$doctor_schedule = $scheduleModel->getDoctorSchedule($_SESSION['doctor_id']);

// Handle profile picture update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'update_photo') {
    
    if (isset($_FILES['profile_photo'])) {
        
        if ($_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/doctors/';
            if (!is_dir($upload_dir)) {
                if (!mkdir($upload_dir, 0755, true)) {
                    $error = "Failed to create upload directory.";
                }
            }
            
            if (!isset($error)) {
                // Simplified file validation - just check if it's an image
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                $file_extension = strtolower(pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION));
                
                // If no extension, assume it's a cropped image (JPEG)
                if (empty($file_extension)) {
                    $file_extension = 'jpg';
                }
                
                if (in_array($file_extension, $allowed_extensions)) {
                    // Check file size (10MB limit for cropped images)
                    if ($_FILES['profile_photo']['size'] > 10 * 1024 * 1024) {
                        $error = "File size too large. Maximum size is 10MB.";
                    } else {
                        // Use .jpg extension for all cropped images
                        $new_filename = 'doctor_' . $_SESSION['doctor_id'] . '_' . time() . '.jpg';
                        $upload_path = $upload_dir . $new_filename;
                        
                        if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $upload_path)) {
                            // Verify file was actually created
                            if (file_exists($upload_path)) {
                                
                                // Delete old photo if it exists and is not a default avatar
                                if (!empty($doctor_info['photo']) && !str_contains($doctor_info['photo'], 'assets/avatars/')) {
                                    if (file_exists($doctor_info['photo'])) {
                                        unlink($doctor_info['photo']);
                                    }
                                }
                                
                                // Update photo path in database
                                try {
                                    if ($doctor->updateDoctorPhoto($_SESSION['doctor_id'], $upload_path)) {
                                        $success = "Profile picture updated successfully!";
                                        // Refresh doctor info from database
                                        $doctor_info = $doctor->getDoctorById($_SESSION['doctor_id']);
                                        
                                        // If this is an AJAX request, return JSON response
                                        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                                            header('Content-Type: application/json');
                                            echo json_encode([
                                                'success' => true, 
                                                'message' => 'Profile picture updated successfully!', 
                                                'photo_path' => $upload_path,
                                                'timestamp' => time()
                                            ]);
                                            exit();
                                        }
                                    } else {
                                        $error = "Error updating profile picture in database.";
                                    }
                                } catch (Exception $e) {
                                    $error = "Database error: " . $e->getMessage();
                                }
                            } else {
                                $error = "File upload failed - file not found after upload.";
                            }
                        } else {
                            $error = "Error uploading file. Check directory permissions.";
                        }
                    }
                } else {
                    $error = "Invalid file type. Please upload JPG, JPEG, PNG, or GIF files only.";
                }
            }
        } else {
            // Handle different upload errors
            switch ($_FILES['profile_photo']['error']) {
                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:
                    $error = "File size too large.";
                    break;
                case UPLOAD_ERR_PARTIAL:
                    $error = "File upload was interrupted.";
                    break;
                case UPLOAD_ERR_NO_FILE:
                    $error = "No file was selected.";
                    break;
                case UPLOAD_ERR_NO_TMP_DIR:
                    $error = "Missing temporary folder.";
                    break;
                case UPLOAD_ERR_CANT_WRITE:
                    $error = "Failed to write file to disk.";
                    break;
                default:
                    $error = "Unknown upload error.";
            }
        }
    } else {
        $error = "No file was uploaded.";
    }
    
    // If there's an error and this is an AJAX request, return JSON error
    if (isset($error) && !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $error]);
        exit();
    }
    
    // If this is an AJAX request but no success was set, return generic error
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest' && !isset($success)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Upload processing failed - no result']);
        exit();
    }
}

// Handle status update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['status'])) {
    $new_status = $_POST['status'];
    
    if ($doctor->updateDoctorStatus($_SESSION['doctor_id'], $new_status)) {
        $success = "Status updated successfully!";
        // Refresh doctor info from database
        $doctor_info = $doctor->getDoctorById($_SESSION['doctor_id']);
    } else {
        $error = "Error updating status.";
    }
}

// Handle schedule updates
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    if ($_POST['action'] == 'save_schedule') {
        $day = intval($_POST['day']);
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];
        
        if ($scheduleModel->saveScheduleDay($_SESSION['doctor_id'], $day, $start_time, $end_time)) {
            $success = "Schedule updated successfully!";
            $doctor_schedule = $scheduleModel->getDoctorSchedule($_SESSION['doctor_id']);
        } else {
            $error = "Error updating schedule.";
        }
    } elseif ($_POST['action'] == 'delete_schedule') {
        $day = intval($_POST['day']);
        
        if ($scheduleModel->deleteScheduleDay($_SESSION['doctor_id'], $day)) {
            $success = "Schedule deleted successfully!";
            $doctor_schedule = $scheduleModel->getDoctorSchedule($_SESSION['doctor_id']);
        } else {
            $error = "Error deleting schedule.";
        }
    } elseif ($_POST['action'] == 'toggle_auto_schedule') {
        $enabled = isset($_POST['auto_schedule_enabled']) ? 1 : 0;
        
        if ($scheduleModel->setAutoSchedule($_SESSION['doctor_id'], $enabled)) {
            $success = "Auto-schedule " . ($enabled ? "enabled" : "disabled") . " successfully!";
            $doctor_info = $doctor->getDoctorById($_SESSION['doctor_id']);
        } else {
            $error = "Error updating auto-schedule setting.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('doctor.profile_title'); ?></title>
    <link rel="icon" type="image/jpeg" href="assets/website icon/light mode.jpeg">
    <link rel="apple-touch-icon" href="assets/website icon/light mode.jpeg">
    <?php include __DIR__ . '/ui_toggles.php'; ?>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.12/cropper.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.12/cropper.min.js"></script>
    <script src="assets/theme-manager.js"></script> 
    <style>
        /* Font Integration - Cairo */
        @import url('https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;900&display=swap');

        /* Minimalist Theme - Doctor Profile */
        .doctor-profile-page {
            /* Light Mode - Soft and comfortable */
            --doctor-bg-color: #f8f9fa;
            --doctor-card-bg: #ffffff;
            --doctor-text-color: #1a202c;
            --doctor-muted-text: #64748b;
            --doctor-accent-color: #0d6efd;
            --doctor-border-color: rgba(0,0,0,0.1);
            --doctor-hover-bg: rgba(13, 110, 253, 0.05);
            --doctor-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        [data-theme="dark"] .doctor-profile-page {
            /* Dark Mode - Comfortable dark */
            --doctor-bg-color: #1a1d23;
            --doctor-card-bg: #252932;
            --doctor-text-color: #e2e8f0;
            --doctor-muted-text: #94a3b8;
            --doctor-accent-color: #0d6efd;
            --doctor-border-color: rgba(255,255,255,0.12);
            --doctor-hover-bg: rgba(13, 110, 253, 0.1);
            --doctor-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }

        /* Apply theme to doctor profile page only */
        .doctor-profile-page {
            background: var(--doctor-bg-color);
            color: var(--doctor-text-color);
            font-family: 'Cairo', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
            transition: background 180ms ease, color 180ms ease;
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }

        .profile-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 2.5rem;
            background: var(--doctor-card-bg);
            border-radius: 12px;
            box-shadow: var(--doctor-shadow);
            border: 1px solid var(--doctor-border-color);
            position: relative;
            transition: background 180ms ease, border-color 180ms ease;
        }
        
        .profile-header {
            text-align: center;
            margin-bottom: 2rem;
            padding: 1.5rem 0;
            position: relative;
            border-bottom: 1px solid var(--doctor-border-color);
        }
        
        .profile-header h1 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--doctor-text-color);
            margin-bottom: 0.5rem;
            letter-spacing: -0.01em;
            transition: color 180ms ease;
        }
        
        .profile-header p {
            font-size: 1rem;
            color: var(--doctor-muted-text);
            font-weight: 400;
            margin: 0;
            transition: color 180ms ease;
        }
        
        .profile-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        /* Mobile Responsive Styles */
        @media (max-width: 768px) {
            .profile-container {
                margin: 1rem;
                padding: 2rem;
                border-radius: 16px;
            }
            
            .profile-info {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            
            .profile-header {
                padding: 1.5rem 0;
                margin-bottom: 2rem;
            }
            
            .profile-header h1 {
                font-size: 2rem;
            }
            
            .status-section {
                padding: 2rem;
                margin: 2rem 0;
                max-width: 100%;
            }
            
            .status-section h2 {
                font-size: 1.6rem;
            }
            
            .current-status {
                font-size: 1.2rem;
                padding: 1.2rem 2rem;
            }
            
            .info-card {
                padding: 1.5rem;
            }
            
            .mobile-menu-toggle {
                display: flex;
            }
            
            .nav-links {
                display: none;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: linear-gradient(145deg, rgba(255, 255, 255, 0.95), rgba(248, 250, 252, 0.9));
                backdrop-filter: blur(20px);
                flex-direction: column;
                padding: 1.5rem;
                box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
                border-top: 1px solid rgba(102, 126, 234, 0.2);
                z-index: 1000;
                gap: 0.8rem;
            }
            
            .nav-links.active {
                display: flex;
            }
            
            .nav-links a {
                padding: 1rem 1.5rem;
                text-align: center;
                border-radius: 12px;
                margin: 0;
            }
            
            nav {
                padding: 1rem 1.5rem;
            }
        }
        
        @media (max-width: 480px) {
            .profile-container {
                margin: 0.5rem;
                padding: 1.5rem;
            }
            
            .profile-header h1 {
                font-size: 1.8rem;
            }
            
            .profile-header p {
                font-size: 1rem;
            }
            
            .status-section {
                padding: 1.5rem;
            }
            
            .status-section h2 {
                font-size: 1.4rem;
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .current-status {
                font-size: 1.1rem;
                padding: 1rem 1.5rem;
            }
            
            .info-card {
                padding: 1.2rem;
            }
            
            .info-card i {
                font-size: 2rem;
            }
            
            .form-group input,
            .form-group select,
            .form-group textarea {
                font-size: 16px; /* Prevents zoom on iOS */
            }
        }
        
        .info-card {
            background: var(--doctor-hover-bg);
            padding: 1.5rem;
            border-radius: 8px;
            text-align: center;
            border: 1px solid var(--doctor-border-color);
            transition: all 180ms ease;
            color: var(--doctor-text-color);
        }
        
        .info-card:hover {
            background: var(--doctor-hover-bg);
            border-color: var(--doctor-accent-color);
            transform: translateY(-2px);
        }
        
        .info-card i {
            font-size: 2rem;
            color: var(--doctor-accent-color);
            margin-bottom: 1rem;
            display: block;
            transition: all 180ms ease;
        }
        
        .info-card h3 {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--doctor-text-color);
            margin-bottom: 0.5rem;
            transition: color 180ms ease;
        }
        
        .info-card p {
            font-size: 0.9375rem;
            color: var(--doctor-muted-text);
            font-weight: 400;
            margin: 0;
            transition: color 180ms ease;
        }

        /* Profile Picture Section Styles */
        .profile-picture-card {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            background: var(--card-bg);
            border-radius: 16px;
            padding: 2rem;
            border: 1px solid var(--border-color);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .current-picture, .upload-section {
            text-align: center;
        }

        .current-picture h3, .upload-section h3 {
            color: var(--text-color);
            margin-bottom: 1rem;
            font-size: 1.2rem;
            font-weight: 600;
        }

        .picture-preview {
            margin-bottom: 1rem;
        }

        .file-input-container {
            position: relative;
            margin-bottom: 1rem;
        }

        .file-input-container input[type="file"] {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .file-input-label {
            display: inline-block;
            padding: 1rem 2rem;
            background: var(--accent-color);
            color: var(--bg-color);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            border: 2px solid var(--accent-color);
        }

        .file-input-label:hover {
            background: var(--hover-color);
            color: var(--card-bg);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .file-input-label i {
            margin-right: 0.5rem;
        }

        .file-info {
            margin-bottom: 1.5rem;
        }

        .file-info p {
            color: var(--secondary-text-color);
            font-size: 0.9rem;
            margin: 0.25rem 0;
        }

        .upload-btn {
            background: #22c55e;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 180ms ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .upload-btn:hover {
            background: #16a34a;
            transform: translateY(-2px);
        }

        .upload-btn i {
            font-size: 1rem;
        }

        @media (max-width: 768px) {
            .profile-picture-card {
                grid-template-columns: 1fr;
                gap: 1.5rem;
                padding: 1.5rem;
            }
        }
        
        .status-section {
            text-align: center;
            margin: 2rem 0;
            padding: 2rem;
            background: var(--doctor-card-bg);
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1.5rem;
            box-shadow: var(--doctor-shadow);
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
            border: 1px solid var(--doctor-border-color);
            transition: background 180ms ease, border-color 180ms ease;
            color: var(--doctor-text-color);
        }
        
        .status-section h2 {
            color: var(--doctor-text-color);
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            width: 100%;
            justify-content: center;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--doctor-border-color);
            letter-spacing: -0.01em;
            transition: color 180ms ease, border-color 180ms ease;
        }
        
        .status-section h2 i {
            color: var(--doctor-accent-color);
            font-size: 1.25rem;
        }
        
        .status-buttons {
            display: flex;
            flex-direction: column;
            gap: 1.2rem;
            width: 100%;
        }
        
        .radio-group {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            width: 100%;
            padding: 0;
        }
        
        .radio-option {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            border: 1px solid var(--doctor-border-color);
            background: var(--doctor-hover-bg);
            cursor: pointer;
            transition: all 180ms ease;
        }
        
        .radio-option:hover {
            border-color: var(--doctor-accent-color);
            background: var(--doctor-hover-bg);
        }
        
        .radio-option input[type="radio"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        
        .radio-option label {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-size: 1.1rem;
            font-weight: 500;
            cursor: pointer;
            flex: 1;
            color: var(--doctor-text-color);
        }
        
        .radio-option.online label {
            color: #27ae60;
        }
        
        .radio-option.offline label {
            color: #c0392b;
        }
        
        .radio-option i {
            font-size: 1.2rem;
        }
        
        .submit-button {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            background: var(--doctor-accent-color);
            color: #ffffff;
            font-size: 0.9375rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 180ms ease;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .submit-button:hover {
            background: #0b5ed7;
            transform: translateY(-2px);
        }
        
        .current-status {
            font-size: 1.125rem;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            font-weight: 600;
            width: 100%;
            margin-bottom: 1rem;
            transition: all 180ms ease;
        }
        
        .current-status.online {
            background: rgba(34, 197, 94, 0.1);
            color: #16a34a;
            border: 1px solid rgba(34, 197, 94, 0.3);
        }
        
        .current-status.offline {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .current-status i {
            font-size: 1.1rem;
        }

        .status-info {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            width: 100%;
            align-items: center;
        }
        
        /* Mobile menu toggle */
        .mobile-menu-toggle {
            display: none;
            flex-direction: column;
            gap: 4px;
            background: none;
            border: none;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .mobile-menu-toggle span {
            width: 25px;
            height: 3px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 2px;
            transition: all 0.3s ease;
        }
        
        .mobile-menu-toggle:hover {
            background: rgba(102, 126, 234, 0.1);
        }
        
        .home-link i {
            font-size: 1.1rem;
        }
        
        .return-home {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #eee;
        }
        
        .return-home-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 1rem 2rem;
            background-color: var(--doctor-primary-color);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }
        
        .return-home-button:hover {
            background-color: #1a252f;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        .return-home-button i {
            font-size: 1.2rem;
        }
        
        header {
            background: var(--doctor-card-bg);
            backdrop-filter: blur(25px);
            border-bottom: 1px solid var(--doctor-border-color);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
            transition: all 0.3s ease;
        }
        
        header::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--doctor-accent-gradient);
            background-size: 300% 100%;
            animation: gradientShift 8s ease-in-out infinite;
        }
        
        nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.2rem 2rem;
            max-width: 1400px;
            margin: 0 auto;
            position: relative;
        }

        .logo h1 {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-size: 1.4rem;
            font-weight: 700;
            margin: 0;
            background: none;
            -webkit-background-clip: unset;
            -webkit-text-fill-color: unset;
            background-clip: unset;
            color: #D8C4B6;
            transition: all 0.3s ease;
        }

        /* Dark mode color for Doctor Dashboard header */
        [data-theme="dark"] .doctor-profile-page .logo h1 {
            color: #213555;
        }
        
        .logo h1 i {
            font-size: 1.6rem;
            background: var(--doctor-accent-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: pulse 2s ease-in-out infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }
        
        .logo:hover h1 {
            transform: translateY(-2px);
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 1.2rem;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        
        .nav-links li {
            position: relative;
        }
        
        .nav-links a {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.8rem 1.2rem;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 500;
            font-size: 0.95rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        
        .nav-links a:not(.logout-link) {
            color: var(--doctor-text-color) !important;
            background: var(--doctor-bg-color);
            border: 1px solid var(--doctor-border-color);
            transition: all 0.3s ease;
        }
        
        .nav-links a:not(.logout-link) i {
            color: var(--doctor-text-color) !important;
        }
        
        .nav-links a:not(.logout-link):hover {
            background: var(--doctor-accent-gradient);
            color: var(--doctor-bg-color) !important;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
        }
        
        .nav-links a:not(.logout-link):hover i {
            color: var(--doctor-bg-color) !important;
        }
        
        .nav-links a::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s;
        }
        
        .nav-links a:hover::before {
            left: 100%;
        }
        
        .home-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background-color: var(--doctor-primary-color);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }
        
        .home-link:hover {
            background-color: #1a252f;
            transform: translateY(-2px);
        }
        
        .home-link i {
            font-size: 1rem;
        }

        .logout-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: linear-gradient(145deg, rgba(248, 249, 250, 0.9), rgba(255, 255, 255, 0.8));
            color: #000000 !important;
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-size: 0.9rem;
            border: 2px solid rgba(220, 38, 38, 0.3);
            font-weight: 500;
        }
        
        .logout-link i {
            color: #000000 !important;
        }
        
        .logout-link:hover {
            background: linear-gradient(145deg, #dc2626, #b91c1c);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(220, 38, 38, 0.3);
        }
        
        .logout-link i {
            font-size: 1rem;
        }

        /* Remove old overrides - handled by new nav styling */

        /* Active chats font color - use theme colors */
        .info-card {
            color: var(--doctor-text-color) !important;
        }
        
        .info-card div {
            color: var(--doctor-text-color) !important;
        }
        
        /* Enhanced Open Chat button styling */
        .info-card .home-link {
            background: linear-gradient(135deg, #22c55e, #16a34a) !important;
            color: #ffffff !important;
            padding: 0.8rem 1.5rem !important;
            border-radius: 12px !important;
            font-weight: 600 !important;
            font-size: 0.95rem !important;
            text-decoration: none !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 0.5rem !important;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
            box-shadow: 0 4px 15px rgba(34, 197, 94, 0.3) !important;
            border: none !important;
            position: relative !important;
            overflow: hidden !important;
        }
        
        .info-card .home-link::before {
            content: '' !important;
            position: absolute !important;
            top: 0 !important;
            left: -100% !important;
            width: 100% !important;
            height: 100% !important;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent) !important;
            transition: left 0.6s !important;
        }
        
        .info-card .home-link:hover {
            background: linear-gradient(135deg, #16a34a, #15803d) !important;
            transform: translateY(-3px) scale(1.02) !important;
            box-shadow: 0 8px 25px rgba(34, 197, 94, 0.4) !important;
        }
        
        .info-card .home-link:hover::before {
            left: 100% !important;
        }
        
        .info-card .home-link:active {
            transform: translateY(-1px) scale(0.98) !important;
        }
        
        /* Enhanced Chat dropdown Open button styling */
        #chatDropdown .home-link {
            background: linear-gradient(135deg, #3b82f6, #2563eb) !important;
            color: #ffffff !important;
            padding: 0.5rem 1rem !important;
            border-radius: 8px !important;
            font-weight: 500 !important;
            font-size: 0.85rem !important;
            text-decoration: none !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 0.3rem !important;
            transition: all 0.3s ease !important;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3) !important;
            border: none !important;
        }
        
        #chatDropdown .home-link:hover {
            background: linear-gradient(135deg, #2563eb, #1d4ed8) !important;
            transform: translateY(-2px) !important;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4) !important;
        }
        
        /* Chat dropdown text color */
        #chatDropdown {
            color: var(--doctor-text-color) !important;
            background: var(--doctor-bg-color) !important;
        }
        
        #chatDropdown div {
            color: var(--doctor-text-color) !important;
        }

        /* Chats Menu button text color */
        #chatMenuBtn {
            color: var(--doctor-text-color) !important;
        }

        /* Enhanced AI Agent Styles with Aurora Theme */
        .ai-agent-container {
            background: linear-gradient(145deg, 
                rgba(255, 107, 107, 0.05), 
                rgba(78, 205, 196, 0.05), 
                rgba(69, 183, 209, 0.05), 
                rgba(150, 206, 180, 0.05), 
                rgba(254, 202, 87, 0.05)
            );
            border-radius: 20px;
            padding: 2.5rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }

        .ai-agent-container::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, 
                rgba(255, 107, 107, 0.1) 0%,
                rgba(78, 205, 196, 0.1) 25%,
                rgba(69, 183, 209, 0.1) 50%,
                rgba(150, 206, 180, 0.1) 75%,
                rgba(254, 202, 87, 0.1) 100%
            );
            animation: aurora-float 20s ease-in-out infinite;
            z-index: 0;
        }

        @keyframes aurora-float {
            0%, 100% { transform: rotate(0deg) scale(1); }
            33% { transform: rotate(120deg) scale(1.1); }
            66% { transform: rotate(240deg) scale(0.9); }
        }

        .ai-chat-interface {
            background: var(--doctor-bg-color);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
            position: relative;
            z-index: 1;
            border: 1px solid var(--doctor-border-color);
            transition: all 0.3s ease;
            color: var(--doctor-text-color);
        }

        .ai-chat-interface:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
        }

        .ai-input-section {
            margin-bottom: 1.5rem;
        }

        .input-group {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .ai-input {
            flex: 1;
            padding: 16px 24px;
            border: 2px solid var(--doctor-border-color);
            border-radius: 30px;
            font-size: 1rem;
            outline: none;
            background: var(--doctor-bg-color);
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
            color: var(--doctor-text-color);
        }

        .ai-input:focus {
            border-color: var(--doctor-accent-color);
            box-shadow: 0 0 0 4px rgba(79, 112, 156, 0.2);
            background: var(--doctor-bg-color);
            transform: translateY(-2px);
        }

        .ai-send-btn, .ai-voice-btn {
            width: 55px;
            height: 55px;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .ai-send-btn {
            background: linear-gradient(145deg, #45b7d1, #4ecdc4);
            color: white;
            box-shadow: 0 4px 15px rgba(69, 183, 209, 0.3);
        }

        .ai-send-btn:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 8px 25px rgba(69, 183, 209, 0.4);
        }

        .ai-send-btn:active {
            transform: translateY(-1px) scale(0.98);
        }

        .ai-voice-btn {
            background: linear-gradient(145deg, #ff6b6b, #feca57);
            color: white;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
        }

        .ai-voice-btn:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 8px 25px rgba(255, 107, 107, 0.4);
        }

        .ai-voice-btn.listening {
            background: linear-gradient(145deg, #96ceb4, #4ecdc4);
            animation: pulse-aurora 2s infinite;
        }

        @keyframes pulse-aurora {
            0% { transform: scale(1); box-shadow: 0 4px 15px rgba(150, 206, 180, 0.3); }
            50% { transform: scale(1.1); box-shadow: 0 8px 30px rgba(150, 206, 180, 0.6); }
            100% { transform: scale(1); box-shadow: 0 4px 15px rgba(150, 206, 180, 0.3); }
        }

        .ai-response {
            min-height: 80px;
            padding: 1.5rem;
            background: var(--doctor-bg-color);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            border-left: 4px solid var(--doctor-accent-color);
            font-size: 1rem;
            line-height: 1.6;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            color: #D8C4B6;
        }

        .ai-response::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, #ff6b6b, #4ecdc4, #45b7d1, #96ceb4, #feca57);
            animation: aurora-progress 3s ease-in-out infinite;
        }

        @keyframes aurora-progress {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        .ai-response.success {
            background: linear-gradient(145deg, rgba(150, 206, 180, 0.1), rgba(78, 205, 196, 0.1));
            border-left-color: #96ceb4;
            color: #2c3e50;
        }

        .ai-response.error {
            background: linear-gradient(145deg, rgba(255, 107, 107, 0.1), rgba(254, 202, 87, 0.1));
            border-left-color: #ff6b6b;
            color: #2c3e50;
        }

        /* Ensure AI welcome message uses the correct color */
        .ai-response p {
            color: #D8C4B6 !important;
        }

        .ai-response.processing {
            position: relative;
        }

        .ai-response.processing::after {
            content: '';
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
            border: 2px solid #45b7d1;
            border-top: 2px solid transparent;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: translateY(-50%) rotate(0deg); }
            100% { transform: translateY(-50%) rotate(360deg); }
        }

        .ai-examples {
            background: var(--doctor-bg-color);
            backdrop-filter: blur(15px);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            position: relative;
            z-index: 1;
            border: 1px solid var(--doctor-border-color);
            color: var(--doctor-text-color);
        }

        .ai-examples h4 {
            margin: 0 0 1.5rem 0;
            color: var(--doctor-text-color);
            font-size: 1.2rem;
            font-weight: 600;
        }

        .example-commands {
            display: flex;
            flex-wrap: wrap;
            gap: 0.8rem;
        }

        .example-cmd {
            background: var(--doctor-bg-color);
            backdrop-filter: blur(10px);
            padding: 12px 18px;
            border-radius: 25px;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid var(--doctor-border-color);
            color: var(--doctor-text-color);
            font-weight: 500;
            position: relative;
            overflow: hidden;
        }

        .example-cmd::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
            transition: left 0.5s;
        }

        .example-cmd:hover {
            background: var(--doctor-accent-gradient);
            color: var(--doctor-bg-color);
            transform: translateY(-3px) scale(1.02);
            box-shadow: 0 8px 25px rgba(79, 112, 156, 0.3);
        }

        .example-cmd:hover::before {
            left: 100%;
        }

        /* AI Assistant Header Enhancement */
        .ai-assistant-header {
            text-align: center;
            margin-bottom: 2rem;
            position: relative;
            z-index: 1;
        }

        .ai-assistant-header h2 {
            background: linear-gradient(145deg, #ff6b6b, #4ecdc4, #45b7d1, #96ceb4, #feca57);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .ai-assistant-header p {
            color: #D8C4B6;
            font-size: 1.1rem;
            opacity: 0.8;
            font-weight: 400;
        }

        /* Mobile Responsive Enhancements */
        @media (max-width: 768px) {
            .ai-agent-container {
                padding: 1.5rem;
                margin: 1rem;
            }
            
            .ai-chat-interface {
                padding: 1.5rem;
            }
            
            .input-group {
                gap: 0.8rem;
            }
            
            .ai-send-btn, .ai-voice-btn {
                width: 50px;
                height: 50px;
                font-size: 1.1rem;
            }
            
            .example-commands {
                gap: 0.6rem;
            }
            
            .example-cmd {
                padding: 10px 15px;
                font-size: 0.85rem;
            }
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .mobile-menu-toggle {
            display: none;
        }

        /* Smart Switch Styles */
        .smart-switch-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1.5rem;
            width: 100%;
            padding: 2rem;
            background: var(--doctor-card-bg);
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--doctor-border-color);
            color: var(--doctor-text-color);
        }

        .switch-wrapper {
            display: flex;
            flex-direction: row;
            align-items: center;
            gap: 1.5rem;
        }

        .switch-label {
            display: flex;
            flex-direction: row;
            align-items: center;
            gap: 1.5rem;
            cursor: pointer;
        }

        .switch-text {
            font-size: 1rem;
            font-weight: 600;
            color: var(--doctor-text-color);
            letter-spacing: 0.3px;
        }

        .smart-switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 32px;
        }

        .smart-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: #cbd5e1;
            transition: all 0.3s ease;
            border-radius: 32px;
        }

        [data-theme="dark"] .slider {
            background: #475569;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 3px;
            top: 3px;
            background: white;
            transition: all 0.3s ease;
            border-radius: 50%;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .slider-content {
            display: none;
        }

        input:checked + .slider {
            background: linear-gradient(135deg, #10b981, #059669);
        }

        input:checked + .slider:before {
            transform: translateX(28px);
        }

        .slider:hover {
            opacity: 0.9;
        }

        .switch-status-text {
            font-size: 1.1rem;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border-radius: 20px;
            transition: all 0.3s ease;
            text-align: center;
            min-width: 180px;
        }

        .switch-status-text.online {
            background: linear-gradient(145deg, rgba(46, 204, 113, 0.1), rgba(39, 174, 96, 0.1));
            color: #27ae60;
            border: 2px solid rgba(46, 204, 113, 0.3);
        }

        .switch-status-text.offline {
            background: linear-gradient(145deg, rgba(231, 76, 60, 0.1), rgba(192, 57, 43, 0.1));
            color: #e74c3c;
            border: 2px solid rgba(231, 76, 60, 0.3);
        }

        .status-indicators {
            display: flex;
            flex-direction: column;
            gap: 0.8rem;
            width: 100%;
            max-width: 300px;
        }

        .indicator {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            padding: 0.8rem 1rem;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .online-indicator {
            background: rgba(46, 204, 113, 0.1);
            color: #27ae60;
            border-left: 4px solid #27ae60;
        }

        .offline-indicator {
            background: rgba(231, 76, 60, 0.1);
            color: #e74c3c;
            border-left: 4px solid #e74c3c;
        }

        .indicator i {
            font-size: 1.1rem;
        }

        /* Loading animation for switch */
        .smart-switch.loading .slider {
            animation: pulse 1.5s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        /* Success animation */
        .smart-switch.success .slider {
            animation: successPulse 0.6s ease-in-out;
        }

        @keyframes successPulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        /* Live Time Display Styles */
        .live-time-display {
            background: var(--doctor-bg-color);
            border: 2px solid var(--doctor-border-color);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-around;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            color: var(--doctor-text-color);
        }

        .live-time-display:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(52, 152, 219, 0.15);
        }

        .current-time, .current-date {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
            text-align: center;
        }

        .current-time i, .current-date i {
            font-size: 1.5rem;
            color: var(--doctor-accent-color);
            animation: clockTick 2s infinite;
        }

        .current-date i {
            animation: none;
        }

        @keyframes clockTick {
            0%, 50%, 100% { transform: rotate(0deg); }
            25% { transform: rotate(6deg); }
            75% { transform: rotate(-6deg); }
        }

        #current-time-text {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--doctor-text-color);
            font-family: 'Courier New', monospace;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
            opacity: 1;
            transition: opacity 0.3s ease;
        }

        #current-date-text {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--doctor-secondary-text-color);
            opacity: 1;
            transition: opacity 0.3s ease;
        }

        /* Ensure live time display is visible */
        .live-time-display {
            min-height: 120px;
            display: flex !important;
            visibility: visible !important;
        }

        /* Active Schedule Display Styles */
        .active-schedule-display {
            margin-bottom: 2rem;
        }

        .active-schedule-card {
            background: var(--doctor-bg-color);
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            border: 2px solid var(--doctor-border-color);
            transition: all 0.3s ease;
            color: var(--doctor-text-color);
        }

        .active-schedule-card.currently-active {
            background: linear-gradient(145deg, rgba(46, 204, 113, 0.1), rgba(39, 174, 96, 0.05));
            border: 2px solid rgba(46, 204, 113, 0.3);
            animation: activeSchedulePulse 3s infinite;
        }

        .active-schedule-card.inactive {
            background: linear-gradient(145deg, rgba(149, 165, 166, 0.1), rgba(127, 140, 141, 0.05));
            border: 2px solid rgba(149, 165, 166, 0.3);
        }

        @keyframes activeSchedulePulse {
            0%, 100% { 
                box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
                transform: scale(1);
            }
            50% { 
                box-shadow: 0 12px 35px rgba(46, 204, 113, 0.2);
                transform: scale(1.02);
            }
        }

        .schedule-info {
            display: flex;
            flex-direction: column;
            gap: 0.8rem;
            align-items: center;
            text-align: center;
        }

        .schedule-day {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.2rem;
            color: var(--doctor-text-color);
        }

        .schedule-time {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.1rem;
            color: var(--doctor-text-color);
            font-weight: 500;
        }

        .schedule-status-text {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1rem;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            background: var(--doctor-bg-color);
            color: var(--doctor-text-color);
        }

        .active-schedule-card.currently-active .schedule-status-text {
            background: rgba(46, 204, 113, 0.1);
            color: #27ae60;
        }

        .active-schedule-card.inactive .schedule-status-text {
            background: rgba(149, 165, 166, 0.1);
            color: #7f8c8d;
        }

        /* Mobile Responsive Styles for Live Time */
        @media (max-width: 768px) {
            .live-time-display {
                flex-direction: column;
                gap: 1rem;
                padding: 1rem;
            }
            
            #current-time-text {
                font-size: 1.5rem;
            }
            
            #current-date-text {
                font-size: 1rem;
            }
        }

        @media (max-width: 480px) {
            .live-time-display {
                padding: 0.8rem;
            }
            
            #current-time-text {
                font-size: 1.3rem;
            }
            
            #current-date-text {
                font-size: 0.9rem;
            }
        }

        /* Schedule Management Styles */
        .schedule-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2rem;
            margin: 2rem 0;
        }

        .schedule-day-card {
            background: var(--doctor-bg-color);
            border-radius: 18px;
            padding: 2rem;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--doctor-border-color);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
            color: var(--doctor-text-color);
        }
        
        .schedule-day-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #667eea, #764ba2);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .schedule-day-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.12);
        }
        
        .schedule-day-card:hover::before {
            opacity: 1;
        }

        .day-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #f0f0f0;
        }

        .day-header h3 {
            margin: 0;
            color: var(--doctor-text-color);
            font-size: 1.2rem;
            font-weight: 600;
        }

        .schedule-status {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .schedule-status.active {
            background: rgba(46, 204, 113, 0.1);
            color: #27ae60;
            border: 1px solid rgba(46, 204, 113, 0.3);
        }

        .schedule-status.inactive {
            background: rgba(231, 76, 60, 0.1);
            color: #e74c3c;
            border: 1px solid rgba(231, 76, 60, 0.3);
        }

        .schedule-form {
            margin-top: 1rem;
        }

        .time-inputs {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .time-group {
            flex: 1;
        }

        .time-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--doctor-text-color);
            font-size: 0.9rem;
        }

        .time-group input[type="time"] {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid var(--doctor-border-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: var(--doctor-bg-color);
            color: var(--doctor-text-color);
        }

        .time-group input[type="time"]:focus {
            outline: none;
            border-color: var(--doctor-accent-color);
            box-shadow: 0 0 0 3px rgba(79, 112, 156, 0.1);
        }

        .schedule-actions {
            display: flex;
            gap: 0.8rem;
            margin-top: 1rem;
        }

        .btn-save, .btn-delete {
            padding: 0.8rem 1.2rem;
            border: none;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-save {
            background: linear-gradient(145deg, #2ecc71, #27ae60);
            color: white;
            flex: 1;
        }

        .btn-save:hover {
            background: linear-gradient(145deg, #27ae60, #229954);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(46, 204, 113, 0.3);
        }

        .btn-delete {
            background: linear-gradient(145deg, #e74c3c, #c0392b);
            color: white;
        }

        .btn-delete:hover {
            background: linear-gradient(145deg, #c0392b, #a93226);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(231, 76, 60, 0.3);
        }

        .current-schedule {
            margin-top: 0.8rem;
            padding: 0.5rem;
            background: rgba(52, 152, 219, 0.1);
            border-radius: 6px;
            text-align: center;
        }

        .current-schedule small {
            color: #3498db;
            font-weight: 500;
        }

        /* Schedule Control Panel Styles */
        .schedule-control-panel {
            background: var(--doctor-bg-color);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            border: 1px solid var(--doctor-border-color);
            color: var(--doctor-text-color);
        }

        .control-section {
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #e0e0e0;
        }

        .control-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .control-section h3, .control-section h4 {
            color: var(--doctor-text-color);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .quick-btn {
            padding: 1rem 1.5rem;
            border: none;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            background: linear-gradient(145deg, #3498db, #2980b9);
            color: white;
        }

        .quick-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
        }

        .quick-btn.danger {
            background: linear-gradient(145deg, #e74c3c, #c0392b);
        }

        .quick-btn.danger:hover {
            box-shadow: 0 4px 12px rgba(231, 76, 60, 0.3);
        }

        .bulk-time-controls {
            display: flex;
            align-items: end;
            gap: 1rem;
            flex-wrap: wrap;
            margin-top: 1rem;
        }

        .apply-bulk-btn {
            padding: 0.8rem 1.5rem;
            background: linear-gradient(145deg, #27ae60, #229954);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .apply-bulk-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(39, 174, 96, 0.3);
        }

        /* Enhanced Day Card Styles */
        .day-title {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .day-selector {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .day-title label {
            cursor: pointer;
            margin: 0;
        }

        .schedule-enabled {
            margin-bottom: 1rem;
            padding: 0.8rem;
            background: rgba(52, 152, 219, 0.05);
            border-radius: 8px;
            border-left: 4px solid var(--doctor-primary-color);
        }

        .toggle-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
            cursor: pointer;
        }

        .toggle-label input[type="checkbox"] {
            width: 16px;
            height: 16px;
        }

        .duration-display {
            font-weight: 600;
            color: var(--doctor-primary-color);
            padding: 0.5rem;
            background: rgba(52, 152, 219, 0.1);
            border-radius: 6px;
            display: inline-block;
            min-width: 120px;
            text-align: center;
        }

        .btn-copy {
            background: linear-gradient(145deg, #f39c12, #e67e22);
            color: white;
            padding: 0.8rem 1.2rem;
            border: none;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-copy:hover {
            background: linear-gradient(145deg, #e67e22, #d35400);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(243, 156, 18, 0.3);
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .schedule-grid {
                grid-template-columns: 1fr;
            }
            
            .time-inputs {
                flex-direction: column;
                gap: 0.8rem;
            }
            
            .schedule-actions {
                flex-direction: column;
            }

            .quick-actions {
                grid-template-columns: 1fr;
            }

            .bulk-time-controls {
                flex-direction: column;
                align-items: stretch;
            }

            .schedule-control-panel {
                padding: 1rem;
            }
        }

        /* Photo Cropper Modal Styles - Completely Isolated */
        .cropper-modal {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            z-index: 999999 !important;
            display: none !important;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
        }

        .cropper-modal.show {
            display: block !important;
        }

        .cropper-modal-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            backdrop-filter: blur(10px);
        }

        .cropper-modal-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            border-radius: 12px;
            width: 90vw;
            max-width: 800px;
            max-height: 90vh;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            z-index: 1000000;
        }
        
        /* Ensure cropper modal content is isolated */
        .cropper-modal * {
            box-sizing: border-box;
        }
        
        .cropper-modal .cropper-modal-content * {
            position: relative;
            z-index: auto;
        }

        [data-theme="dark"] .cropper-modal-content {
            background: #2a2a2a;
            color: white;
        }

        .cropper-modal-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        [data-theme="dark"] .cropper-modal-header {
            border-bottom-color: #444;
        }

        .cropper-modal-header h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
            color: #333;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        [data-theme="dark"] .cropper-modal-header h3 {
            color: white;
        }

        .cropper-modal-close {
            background: #f5f5f5;
            border: none;
            width: 32px;
            height: 32px;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #666;
            transition: all 0.2s ease;
        }

        .cropper-modal-close:hover {
            background: #e74c3c;
            color: white;
        }

        [data-theme="dark"] .cropper-modal-close {
            background: #444;
            color: #ccc;
        }

        .cropper-modal-body {
            padding: 20px;
        }

        .cropper-image-wrapper {
            width: 100%;
            height: 400px;
            margin-bottom: 20px;
            border: 2px solid #eee;
            border-radius: 8px;
            overflow: hidden;
            background: #f8f9fa;
            position: relative;
        }

        [data-theme="dark"] .cropper-image-wrapper {
            border-color: #444;
            background: #1a1a1a;
        }

        .cropper-target-image {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }

        .cropper-modal-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .cropper-aspect-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .cropper-aspect-controls label {
            font-weight: 500;
            color: #555;
        }

        [data-theme="dark"] .cropper-aspect-controls label {
            color: #ccc;
        }

        .cropper-aspect-controls select {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            background: white;
            color: #333;
            font-size: 14px;
        }

        [data-theme="dark"] .cropper-aspect-controls select {
            background: #444;
            border-color: #555;
            color: #ccc;
        }

        .cropper-action-buttons {
            display: flex;
            gap: 12px;
        }

        .cropper-cancel-btn,
        .cropper-save-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
            font-size: 14px;
        }

        .cropper-cancel-btn {
            background: #f8f9fa;
            color: #666;
            border: 1px solid #ddd;
        }

        .cropper-cancel-btn:hover {
            background: #e9ecef;
        }

        .cropper-save-btn {
            background: linear-gradient(135deg, #4F709C, #213555);
            color: white;
            box-shadow: 0 2px 8px rgba(79, 112, 156, 0.3);
        }

        .cropper-save-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(79, 112, 156, 0.4);
        }

        .cropper-save-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        [data-theme="dark"] .cropper-cancel-btn {
            background: #444;
            color: #ccc;
            border-color: #555;
        }

        [data-theme="dark"] .cropper-cancel-btn:hover {
            background: #555;
        }

        /* Cropper.js overrides */
        .cropper-modal .cropper-container {
            background: transparent !important;
        }

        .cropper-modal .cropper-view-box {
            outline: 2px solid #4F709C !important;
        }

        .cropper-modal .cropper-dashed {
            border-color: #4F709C !important;
            opacity: 0.7 !important;
        }

        .cropper-modal .cropper-center::before,
        .cropper-modal .cropper-center::after {
            background-color: #4F709C !important;
        }

        @media (max-width: 768px) {
            .cropper-modal-content {
                width: 95vw;
                max-height: 95vh;
            }

            .cropper-image-wrapper {
                height: 300px;
            }

            .cropper-modal-controls {
                flex-direction: column;
                align-items: stretch;
            }

            .cropper-action-buttons {
                justify-content: center;
            }
        }
    </style>
</head>
<body class="doctor-profile-page">
    <?php include 'components/sidebar_include.php'; ?>
    
    <div class="main-content">
        <div class="profile-container">
        <?php if($error): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="error-message" style="background-color: rgba(46, 204, 113, 0.1); color: var(--success-color);">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <div class="profile-header">
            <h1>
                <?php 
                // Determine doctor avatar based on gender for profile header
                $doctorGender = strtolower($doctor_info['gender'] ?? 'male');
                if ($doctorGender === 'female') {
                    echo '<img src="assets/avatars/female-avatar.svg" alt="Female Doctor" style="width: 28px; height: 28px; margin-right: 8px; vertical-align: middle;" title="Female Doctor">';
                } else {
                    echo '<img src="assets/avatars/male-avatar.svg" alt="Male Doctor" style="width: 28px; height: 28px; margin-right: 8px; vertical-align: middle;" title="Male Doctor">';
                }
                ?>
                <?php echo t('doctor.profile_title'); ?>
            </h1>
            <p><?php echo t('doctor.profile_subtitle'); ?></p>
        </div>

        <?php if($doctor_info): ?>
            <div class="profile-info">
                <div class="info-card doctor-main-card" style="grid-column: span 2; text-align: center; background: linear-gradient(145deg, rgba(102, 126, 234, 0.05), rgba(118, 75, 162, 0.05)); border: 2px solid rgba(102, 126, 234, 0.2);">
                    <div class="profile-photo-container" style="margin-bottom: 1.5rem; position: relative;">
                        <?php 
                        // Determine doctor photo path with proper fallback
                        $doctorGender = strtolower($doctor_info['gender'] ?? 'male');
                        $defaultAvatar = $doctorGender === 'female' ? 'assets/avatars/female-avatar.svg' : 'assets/avatars/male-avatar.svg';
                        
                        // Check if doctor has an uploaded photo
                        if (!empty($doctor_info['photo']) && file_exists($doctor_info['photo'])) {
                            $photoPath = $doctor_info['photo'];
                            $isActualPhoto = true;
                        } else {
                            $photoPath = $defaultAvatar;
                            $isActualPhoto = false;
                        }
                        ?>
                        <div style="position: relative; display: inline-block;">
                            <img src="<?php echo htmlspecialchars($photoPath); ?>" 
                                 alt="<?php echo htmlspecialchars($doctor_info['name']); ?>" 
                                 style="width: 140px; height: 140px; border-radius: 50%; <?php echo $isActualPhoto ? 'object-fit: cover; background: #f0f0f0;' : 'object-fit: contain; background: var(--doctor-bg-color); padding: 10px;'; ?> border: 4px solid #667eea; box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3); transition: all 0.3s ease;"
                                 onerror="this.src='<?php echo $defaultAvatar; ?>'; this.style.objectFit='contain'; this.style.background='var(--doctor-bg-color)'; this.style.padding='10px';"
                                 loading="lazy">
                            <div style="position: absolute; bottom: 8px; right: 8px; width: 24px; height: 24px; background: linear-gradient(135deg, #22c55e, #16a34a); border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.2);"></div>
                        </div>
                    </div>
                    <h3 style="margin: 0 0 0.5rem 0; font-size: 1.5rem; font-weight: 700; background: linear-gradient(135deg, #667eea, #764ba2); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;"><?php echo htmlspecialchars($doctor_info['name']); ?></h3>
                    <p style="margin: 0; color: #64748b; font-weight: 600; font-size: 1.1rem;"><?php echo htmlspecialchars($doctor_info['specialization']); ?></p>
                    <div style="margin-top: 1rem; padding: 0.5rem 1rem; background: rgba(102, 126, 234, 0.1); border-radius: 20px; display: inline-block;">
                        <span style="color: #667eea; font-weight: 600; font-size: 0.9rem;">✨ <?php echo t('doctor.verified_doctor'); ?></span>
                    </div>
                </div>
                
                <div class="info-card">
                    <i class="fas fa-envelope"></i>
                    <h3><?php echo t('doctor.email'); ?></h3>
                    <p><?php echo htmlspecialchars($doctor_info['email']); ?></p>
                </div>
                
                <div class="info-card">
                    <i class="fas fa-door-open"></i>
                    <h3><?php echo t('doctor.office_number'); ?></h3>
                    <p><?php echo htmlspecialchars($doctor_info['officeno']); ?></p>
                </div>
                
                <div class="info-card">
                    <i class="fas fa-graduation-cap"></i>
                    <h3><?php echo t('doctor.specialization'); ?></h3>
                    <p><?php echo htmlspecialchars($doctor_info['specialization']); ?></p>
                </div>
            </div>

            <!-- Profile Picture Update Section -->
            <div class="status-section">
                <h2>
                    <i class="fas fa-camera"></i>
                    Profile Picture
                </h2>
                <div class="profile-picture-card">
                    <div class="current-picture">
                        <h3>Current Picture</h3>
                        <div class="picture-preview">
                            <?php 
                            $doctorGender = strtolower($doctor_info['gender'] ?? 'male');
                            $defaultAvatar = $doctorGender === 'female' ? 'assets/avatars/female-avatar.svg' : 'assets/avatars/male-avatar.svg';
                            
                            if (!empty($doctor_info['photo']) && file_exists($doctor_info['photo'])) {
                                $photoPath = $doctor_info['photo'];
                                $isActualPhoto = true;
                            } else {
                                $photoPath = $defaultAvatar;
                                $isActualPhoto = false;
                            }
                            ?>
                            <img src="<?php echo htmlspecialchars($photoPath); ?>" 
                                 alt="Current Profile Picture" 
                                 style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 3px solid var(--accent-color); box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                        </div>
                    </div>
                    
                    <div class="upload-section">
                        <h3>Upload New Picture</h3>
                        <form method="POST" enctype="multipart/form-data" class="photo-upload-form">
                            <input type="hidden" name="action" value="update_photo">
                            
                            <div class="file-input-container">
                                <input type="file" name="profile_photo" id="profile_photo" accept="image/*" required>
                                <label for="profile_photo" class="file-input-label">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    Choose Image
                                </label>
                            </div>
                            
                            <div class="file-info">
                                <p>Supported formats: JPG, JPEG, PNG, GIF</p>
                                <p>Maximum file size: 5MB</p>
                            </div>
                            
                            <button type="submit" class="upload-btn">
                                <i class="fas fa-upload"></i>
                                Update Picture
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="status-section">
                <h2>
                <?php 
                // Determine doctor avatar based on gender for status section
                $doctorGender = strtolower($doctor_info['gender'] ?? 'male');
                if ($doctorGender === 'female') {
                    echo '<img src="assets/avatars/female-avatar.svg" alt="Female Doctor" style="width: 24px; height: 24px; margin-right: 0.5rem; vertical-align: middle;" title="Female Doctor">';
                } else {
                    echo '<img src="assets/avatars/male-avatar.svg" alt="Male Doctor" style="width: 24px; height: 24px; margin-right: 0.5rem; vertical-align: middle;" title="Male Doctor">';
                }
                ?>
                Availability Status</h2>
                <div class="status-info">
                    <div class="current-status <?php echo $doctor_info['status']; ?>" id="currentStatus">
                        <i class="fas fa-circle"></i>
                        Currently <?php echo $doctor_info['status'] === 'online' ? t('status.online') : t('status.offline'); ?>
                    </div>
                    
                    <div class="smart-switch-container">
                        <div class="switch-wrapper">
                            <label class="switch-label">
                                <span class="switch-text">Toggle Availability</span>
                                <div class="smart-switch">
                                    <input type="checkbox" id="statusToggle" <?php echo $doctor_info['status'] === 'online' ? 'checked' : ''; ?>>
                                    <span class="slider">
                                        <span class="slider-content">
                                            <i class="fas fa-power-off"></i>
                                        </span>
                                    </span>
                                </div>
                            </label>
                        </div>
                        <div class="switch-status-text" id="switchStatusText">
                            <?php echo $doctor_info['status'] === 'online' ? t('doctor.you_are_online') : t('doctor.you_are_offline'); ?>
                        </div>
                    </div>
                    
                    <div class="status-indicators">
                        <div class="indicator online-indicator">
                            <i class="fas fa-check-circle"></i>
                            <span><?php echo t('doctor.online_available'); ?></span>
                        </div>
                        <div class="indicator offline-indicator">
                            <i class="fas fa-times-circle"></i>
                            <span><?php echo t('doctor.offline_unavailable'); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="status-section" style="max-width: 800px;">
                <div style="display:flex; justify-content:space-between; align-items:center; width:100%;">
                    <h2 style="margin:0;"><i class="fas fa-comments"></i> Active Chats</h2>
                    <div class="panel-common" style="position:relative;">
                        <button id="chatMenuBtn" class="home-link" style="background: linear-gradient(45deg, var(--brand-1), var(--brand-2)); color:#fff; padding:.5rem 1rem;">Chats Menu</button>
                        <div id="chatDropdown" class="panel-common" style="position:absolute; right:0; top:110%; min-width:240px; display:none; padding:.5rem; background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); border: 1px solid rgba(0, 0, 0, 0.1); box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15); border-radius: 12px;">
                            <?php if(empty($accepted_chats)): ?>
                                <div class="info-card">No active chats</div>
                            <?php else: foreach($accepted_chats as $c): ?>
                                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; padding:6px 4px;">
                                    <div style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:140px;">
                                        <?php echo htmlspecialchars($c['student_name']); ?>
                                    </div>
                                    <div style="display:flex; gap:6px;">
                                        <a href="chat.php?request_id=<?php echo (int)$c['id']; ?>" class="home-link" style="padding:.3rem .6rem; font-size:.85rem;">Open</a>
                                        <button onclick="deleteChat(<?php echo (int)$c['id']; ?>)" class="logout-link" style="padding:.3rem .6rem; font-size:.85rem;">Delete</button>
                                    </div>
                                </div>
                            <?php endforeach; endif; ?>
                        </div>
                    </div>
                </div>
                <div class="status-info" style="width:100%; align-items:stretch;">
                    <?php if(empty($accepted_chats)): ?>
                        <div class="info-card">No active chats yet.</div>
                    <?php else: ?>
                        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; width:100%;">
                            <?php foreach($accepted_chats as $c): ?>
                                <div class="info-card" style="text-align:left;">
                                    <div style="font-weight:600; margin-bottom:6px;">Student: <?php echo htmlspecialchars($c['student_name']); ?></div>
                                    <div style="font-size:.9rem; color:#6b7280; margin-bottom:10px;">Started: <?php echo htmlspecialchars($c['created_at']); ?></div>
                                    <a href="chat.php?request_id=<?php echo (int)$c['id']; ?>" class="home-link" style="background: linear-gradient(45deg, var(--brand-1), var(--brand-2)); color:#fff;">Open Chat</a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i>
                Error loading doctor information.
            </div>
        <?php endif; ?>

        <!-- AI Agent Section -->
        <div class="profile-container" style="margin-top: 2rem;">
            <div class="ai-assistant-header">
                <h2><i class="fas fa-robot" style="margin-right: 0.5rem;"></i> <?php echo t('ai.assistant'); ?></h2>
                <p><?php echo t('ai.intelligent_companion'); ?></p>
            </div>
            
            <div class="ai-agent-container">
                <div class="ai-chat-interface">
                    <div class="ai-input-section">
                        <div class="input-group">
                            <input type="text" id="aiCommandInput" placeholder="<?php echo t('ai.placeholder'); ?>" class="ai-input">
                            <button onclick="sendAICommand()" class="ai-send-btn">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                            <button onclick="startVoiceCommand()" class="ai-voice-btn" id="voiceBtn">
                                <i class="fas fa-microphone"></i>
                            </button>
                        </div>
                    </div>
                    <div id="aiResponse" class="ai-response">
                        <p><i class="fas fa-robot" style="color: #45b7d1; margin-right: 0.5rem;"></i>
                        <?php echo t('ai.welcome_message'); ?></p>
                    </div>
                </div>
                
                <div class="ai-examples">
                    <h4><i class="fas fa-lightbulb" style="margin-right: 0.5rem; color: #feca57;"></i><?php echo t('ai.try_commands'); ?></h4>
                    <div class="example-commands">
                        <span class="example-cmd" onclick="setCommand(this.textContent)"><?php echo t('ai.cmd.set_online_monday'); ?></span>
                        <span class="example-cmd" onclick="setCommand(this.textContent)"><?php echo t('ai.cmd.go_offline'); ?></span>
                        <span class="example-cmd" onclick="setCommand(this.textContent)"><?php echo t('ai.cmd.show_schedule'); ?></span>
                        <span class="example-cmd" onclick="setCommand(this.textContent)"><?php echo t('ai.cmd.clear_tuesday'); ?></span>
                        <span class="example-cmd" onclick="setCommand(this.textContent)"><?php echo t('ai.cmd.enable_auto'); ?></span>
                        <span class="example-cmd" onclick="setCommand(this.textContent)"><?php echo t('ai.cmd.show_requests'); ?></span>
                        <span class="example-cmd" onclick="setCommand(this.textContent)"><?php echo t('ai.cmd.accept_request'); ?></span>
                        <span class="example-cmd" onclick="setCommand(this.textContent)"><?php echo t('ai.cmd.view_chats'); ?></span>
                        <span class="example-cmd" onclick="setCommand(this.textContent)"><?php echo t('ai.cmd.weekday_schedule'); ?></span>
                        <span class="example-cmd" onclick="setCommand(this.textContent)"><?php echo t('ai.cmd.test_assistant'); ?></span>
                        <span class="example-cmd" onclick="testAIConnection()" style="background: linear-gradient(145deg, #2ecc71, #27ae60); color: white;">🔧 <?php echo t('ai.test_connection'); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Schedule Management Section -->
        <div class="profile-container" style="margin-top: 2rem;">
            <div class="profile-header">
                <h2><i class="fas fa-calendar-alt"></i> <?php echo t('doctor.weekly_schedule'); ?></h2>
                <p><?php echo t('doctor.schedule_subtitle'); ?></p>
            </div>

            <!-- Schedule Control Panel -->
            <div class="schedule-control-panel">
                <!-- Active Schedule Display -->
                <div class="control-section">
                    <h3><i class="fas fa-play-circle"></i> <?php echo t('doctor.current_schedule_status'); ?></h3>
                    
                    <!-- Live Time Display -->
                    <div class="live-time-display" id="live-time-display">
                        <div class="current-time">
                            <i class="fas fa-clock"></i>
                            <span id="current-time-text"><?php echo date('g:i:s A'); ?></span>
                        </div>
                        <div class="current-date">
                            <i class="fas fa-calendar"></i>
                            <span id="current-date-text"><?php echo date('l, F j, Y'); ?></span>
                        </div>
                    </div>
                    
                    <div class="active-schedule-display">
                        <?php
                        // Check for currently active schedule
                        $current_day = date('w');
                        $current_time = date('H:i:s');
                        $active_schedule = null;
                        $days_names = [
                            t('days.sunday'), t('days.monday'), t('days.tuesday'), t('days.wednesday'), 
                            t('days.thursday'), t('days.friday'), t('days.saturday')
                        ];
                        
                        foreach($doctor_schedule as $schedule) {
                            if ($schedule['day_of_week'] == $current_day && $schedule['is_active'] == 1) {
                                $start_time = strtotime("1970-01-01 " . $schedule['start_time']);
                                $end_time = strtotime("1970-01-01 " . $schedule['end_time']);
                                $current_time_stamp = strtotime("1970-01-01 " . $current_time);
                                
                                if ($current_time_stamp >= $start_time && $current_time_stamp <= $end_time) {
                                    $active_schedule = $schedule;
                                    break;
                                }
                            }
                        }
                        ?>
                        
                        <?php if ($active_schedule): ?>
                            <div class="active-schedule-card currently-active">
                                <div class="schedule-info">
                                    <div class="schedule-day">
                                        <i class="fas fa-calendar-day"></i>
                                        <strong><?php echo $days_names[$current_day]; ?></strong>
                                    </div>
                                    <div class="schedule-time">
                                        <i class="fas fa-clock"></i>
                                        <?php echo date('g:i A', strtotime($active_schedule['start_time'])); ?> - 
                                        <?php echo date('g:i A', strtotime($active_schedule['end_time'])); ?>
                                    </div>
                                    <div class="schedule-status-text">
                                        <i class="fas fa-circle" style="color: #2ecc71;"></i>
                                        <strong>ACTIVE NOW</strong> - You should be online
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="active-schedule-card inactive">
                                <div class="schedule-info">
                                    <div class="schedule-day">
                                        <i class="fas fa-calendar-day"></i>
                                        <strong><?php echo $days_names[$current_day]; ?></strong>
                                    </div>
                                    <div class="schedule-status-text">
                                        <i class="fas fa-circle" style="color: #95a5a6;"></i>
                                        <strong>NO ACTIVE SCHEDULE</strong> - You should be offline
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Auto-schedule toggle -->
                <div class="control-section">
                    <h3><i class="fas fa-toggle-on"></i> Schedule Control</h3>
                    <form method="POST" style="display: flex; align-items: center; justify-content: center; gap: 1rem; margin-bottom: 1rem;">
                        <input type="hidden" name="action" value="toggle_auto_schedule">
                        <label class="switch-label">
                            <input type="checkbox" name="auto_schedule_enabled" <?php echo ($doctor_info['auto_schedule_enabled'] ?? 0) ? 'checked' : ''; ?> onchange="this.form.submit()">
                            <span class="switch-text"><?php echo t('doctor.auto_schedule'); ?></span>
                        </label>
                        <span style="font-size: 0.9rem; color: #666;">
                            <?php if ($doctor_info['auto_schedule_enabled'] ?? 0): ?>
                                <span style="color: #27ae60; font-weight: 600;">
                                    <i class="fas fa-sync fa-spin" style="margin-right: 0.5rem;"></i>
                                    Enabled - Status will update automatically based on your schedule
                                </span>
                            <?php else: ?>
                                <span style="color: #e74c3c;">
                                    <i class="fas fa-hand-paper" style="margin-right: 0.5rem;"></i>
                                    Disabled - Manual status control only
                                </span>
                            <?php endif; ?>
                        </span>
                    </form>
                </div>

                <!-- Quick Actions -->
                <div class="control-section">
                    <h4><i class="fas fa-magic"></i> Quick Setup</h4>
                    <div class="quick-actions">
                        <button type="button" class="quick-btn" onclick="setWeekdaySchedule()">
                            <i class="fas fa-briefcase"></i> Set Weekdays (Mon-Fri)
                        </button>
                        <button type="button" class="quick-btn" onclick="setWeekendSchedule()">
                            <i class="fas fa-calendar-weekend"></i> Set Weekend Only
                        </button>
                        <button type="button" class="quick-btn" onclick="setFullWeekSchedule()">
                            <i class="fas fa-calendar"></i> Set All Week
                        </button>
                        <button type="button" class="quick-btn danger" onclick="clearAllSchedules()">
                            <i class="fas fa-trash"></i> Clear All
                        </button>
                    </div>
                </div>

                <!-- Bulk Time Settings -->
                <div class="control-section">
                    <h4><i class="fas fa-clock"></i> Bulk Time Settings</h4>
                    <div class="bulk-time-controls">
                        <div class="time-group">
                            <label>Default Start Time:</label>
                            <input type="time" id="bulkStartTime" value="09:00">
                        </div>
                        <div class="time-group">
                            <label>Default End Time:</label>
                            <input type="time" id="bulkEndTime" value="17:00">
                        </div>
                        <button type="button" class="apply-bulk-btn" onclick="applyBulkTimes()">
                            <i class="fas fa-check"></i> Apply to Selected Days
                        </button>
                    </div>
                </div>
            </div>

            <!-- Schedule Grid -->
            <div class="schedule-grid">
                <?php
                $days = [
                    t('days.sunday'), t('days.monday'), t('days.tuesday'), t('days.wednesday'), 
                    t('days.thursday'), t('days.friday'), t('days.saturday')
                ];
                $schedule_by_day = [];
                foreach($doctor_schedule as $schedule) {
                    $schedule_by_day[$schedule['day_of_week']] = $schedule;
                }
                
                for($day = 0; $day < 7; $day++):
                    $has_schedule = isset($schedule_by_day[$day]);
                    $schedule = $has_schedule ? $schedule_by_day[$day] : null;
                ?>
                <div class="schedule-day-card">
                    <div class="day-header">
                        <div class="day-title">
                            <input type="checkbox" class="day-selector" id="day-<?php echo $day; ?>" value="<?php echo $day; ?>">
                            <label for="day-<?php echo $day; ?>">
                                <h3><?php echo $days[$day]; ?></h3>
                            </label>
                        </div>
                        <?php if($has_schedule): ?>
                            <span class="schedule-status active">
                                <i class="fas fa-check-circle"></i> Active
                            </span>
                        <?php else: ?>
                            <span class="schedule-status inactive">
                                <i class="fas fa-times-circle"></i> No Schedule
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="schedule-form">
                        <form method="POST" class="day-form" id="form-<?php echo $day; ?>">
                            <input type="hidden" name="action" value="save_schedule">
                            <input type="hidden" name="day" value="<?php echo $day; ?>">
                            
                            <div class="schedule-enabled">
                                <label class="toggle-label">
                                    <input type="checkbox" class="enable-day" <?php echo $has_schedule ? 'checked' : ''; ?> onchange="toggleDaySchedule(<?php echo $day; ?>)">
                                    <span>Enable this day</span>
                                </label>
                            </div>
                            
                            <div class="time-inputs" id="times-<?php echo $day; ?>" style="<?php echo $has_schedule ? '' : 'display: none;'; ?>">
                                <div class="time-group">
                                    <label>Start Time:</label>
                                    <input type="time" name="start_time" id="start-<?php echo $day; ?>" value="<?php echo $has_schedule ? $schedule['start_time'] : '09:00'; ?>" required>
                                </div>
                                <div class="time-group">
                                    <label>End Time:</label>
                                    <input type="time" name="end_time" id="end-<?php echo $day; ?>" value="<?php echo $has_schedule ? $schedule['end_time'] : '17:00'; ?>" required>
                                </div>
                                <div class="time-group">
                                    <label>Duration:</label>
                                    <span class="duration-display" id="duration-<?php echo $day; ?>">
                                        <?php 
                                        if($has_schedule) {
                                            $start = new DateTime($schedule['start_time']);
                                            $end = new DateTime($schedule['end_time']);
                                            $diff = $start->diff($end);
                                            echo $diff->format('%h hours %i minutes');
                                        } else {
                                            echo '8 hours 0 minutes';
                                        }
                                        ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="schedule-actions" id="actions-<?php echo $day; ?>" style="<?php echo $has_schedule ? '' : 'display: none;'; ?>">
                                <button type="submit" class="btn-save">
                                    <i class="fas fa-save"></i> <?php echo t('doctor.save_schedule'); ?>
                                </button>
                                <button type="button" class="btn-copy" onclick="copySchedule(<?php echo $day; ?>)">
                                    <i class="fas fa-copy"></i> <?php echo t('doctor.copy'); ?>
                                </button>
                                <?php if($has_schedule): ?>
                                    <button type="button" class="btn-delete" onclick="deleteSchedule(<?php echo $day; ?>)">
                                        <i class="fas fa-trash"></i> Remove
                                    </button>
                                <?php endif; ?>
                            </div>
                            
                            <?php if($has_schedule): ?>
                                <div class="current-schedule">
                                    <small>
                                        <i class="fas fa-clock"></i>
                                        <?php echo date('g:i A', strtotime($schedule['start_time'])); ?> - 
                                        <?php echo date('g:i A', strtotime($schedule['end_time'])); ?>
                                        (<?php 
                                            $start = new DateTime($schedule['start_time']);
                                            $end = new DateTime($schedule['end_time']);
                                            $diff = $start->diff($end);
                                            echo $diff->format('%h:%I');
                                        ?> hours)
                                    </small>
                                </div>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
                <?php endfor; ?>
            </div>

            <!-- Current Status Info -->
            <div class="info-card" style="margin-top: 2rem; text-align: center;">
                <h4><i class="fas fa-info-circle"></i> <?php echo t('doctor.schedule_information'); ?></h4>
                <p>
                    <?php if($scheduleModel->shouldDoctorBeOnline($_SESSION['doctor_id'])): ?>
                        <span style="color: #27ae60;"><i class="fas fa-check-circle"></i> <?php echo t('doctor.should_be_online'); ?></span>
                    <?php else: ?>
                        <span style="color: #e74c3c;"><i class="fas fa-times-circle"></i> <?php echo t('doctor.should_be_offline'); ?></span>
                    <?php endif; ?>
                </p>
                <small style="color: #666;">
                    Current time: <?php echo date('l, g:i A'); ?> | 
                    Auto-schedule: <?php echo ($doctor_info['auto_schedule_enabled'] ?? 0) ? 'Enabled' : 'Disabled'; ?>
                </small>
            </div>
        </div>

        <div class="return-home">
            <a href="device_management.php" class="return-home-button" style="background-color: #3498db; margin-right: 1rem;">
                <i class="fas fa-microchip"></i> IoT Device Management
            </a>
            <a href="virtual_switch.php" class="return-home-button" style="background-color: #9b59b6; margin-right: 1rem;">
                <i class="fas fa-desktop"></i> Virtual Smart Switch
            </a>
            <a href="schedule_admin.php" class="return-home-button" style="background-color: #e67e22; margin-right: 1rem;">
                <i class="fas fa-cogs"></i> Schedule Admin
            </a>
            <div class="logo">
                <a href="https://zu.edu.jo" target="_blank" style="text-decoration: none; color: inherit;" class="logo-hover">
                    <h1>
                        <img src="assets/website icon/light mode.jpeg" alt="ZU SmartCampus Suite" class="logo-light" style="height: 32px; margin-right: 8px; vertical-align: middle; border-radius: 8px;">
                        <img src="assets/website icon/dark mode.jpeg" alt="ZU SmartCampus Suite" class="logo-dark" style="height: 32px; margin-right: 8px; vertical-align: middle; border-radius: 8px; display: none;">
                        ZU SmartCampus Suite
                    </h1>
                </a>
            </div>
        </div>
    </div>

    <script>

        function deleteSchedule(day) {
            if(!confirm('Remove schedule for this day?')) return;
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'delete_schedule';
            
            const dayInput = document.createElement('input');
            dayInput.type = 'hidden';
            dayInput.name = 'day';
            dayInput.value = day;
            
            form.appendChild(actionInput);
            form.appendChild(dayInput);
            document.body.appendChild(form);
            form.submit();
        }

        // Enhanced Schedule Control Functions
        function toggleDaySchedule(day) {
            const enableCheckbox = document.querySelector(`#form-${day} .enable-day`);
            const timesDiv = document.getElementById(`times-${day}`);
            const actionsDiv = document.getElementById(`actions-${day}`);
            
            if (enableCheckbox.checked) {
                timesDiv.style.display = 'block';
                actionsDiv.style.display = 'flex';
                updateDuration(day);
            } else {
                timesDiv.style.display = 'none';
                actionsDiv.style.display = 'none';
            }
        }

        function updateDuration(day) {
            const startInput = document.getElementById(`start-${day}`);
            const endInput = document.getElementById(`end-${day}`);
            const durationDisplay = document.getElementById(`duration-${day}`);
            
            if (startInput.value && endInput.value) {
                const start = new Date(`2000-01-01T${startInput.value}:00`);
                const end = new Date(`2000-01-01T${endInput.value}:00`);
                
                if (end > start) {
                    const diffMs = end - start;
                    const hours = Math.floor(diffMs / (1000 * 60 * 60));
                    const minutes = Math.floor((diffMs % (1000 * 60 * 60)) / (1000 * 60));
                    durationDisplay.textContent = `${hours} hours ${minutes} minutes`;
                } else {
                    durationDisplay.textContent = 'Invalid time range';
                }
            }
        }

        function copySchedule(sourceDay) {
            const startTime = document.getElementById(`start-${sourceDay}`).value;
            const endTime = document.getElementById(`end-${sourceDay}`).value;
            
            if (!startTime || !endTime) {
                alert('Please set start and end times first');
                return;
            }
            
            const selectedDays = document.querySelectorAll('.day-selector:checked');
            if (selectedDays.length === 0) {
                alert('Please select days to copy to using the checkboxes');
                return;
            }
            
            selectedDays.forEach(checkbox => {
                const targetDay = checkbox.value;
                if (targetDay != sourceDay) {
                    document.getElementById(`start-${targetDay}`).value = startTime;
                    document.getElementById(`end-${targetDay}`).value = endTime;
                    
                    const enableCheckbox = document.querySelector(`#form-${targetDay} .enable-day`);
                    enableCheckbox.checked = true;
                    toggleDaySchedule(targetDay);
                    updateDuration(targetDay);
                }
            });
            
            // Clear selections
            selectedDays.forEach(checkbox => checkbox.checked = false);
            
            alert('Schedule copied to selected days!');
        }

        function setWeekdaySchedule() {
            const startTime = document.getElementById('bulkStartTime').value;
            const endTime = document.getElementById('bulkEndTime').value;
            
            // Monday (1) to Friday (5)
            for (let day = 1; day <= 5; day++) {
                document.getElementById(`start-${day}`).value = startTime;
                document.getElementById(`end-${day}`).value = endTime;
                
                const enableCheckbox = document.querySelector(`#form-${day} .enable-day`);
                enableCheckbox.checked = true;
                toggleDaySchedule(day);
                updateDuration(day);
            }
            
            alert('Weekday schedule set (Monday-Friday)!');
        }

        function setWeekendSchedule() {
            const startTime = document.getElementById('bulkStartTime').value;
            const endTime = document.getElementById('bulkEndTime').value;
            
            // Saturday (6) and Sunday (0)
            [0, 6].forEach(day => {
                document.getElementById(`start-${day}`).value = startTime;
                document.getElementById(`end-${day}`).value = endTime;
                
                const enableCheckbox = document.querySelector(`#form-${day} .enable-day`);
                enableCheckbox.checked = true;
                toggleDaySchedule(day);
                updateDuration(day);
            });
            
            alert('Weekend schedule set (Saturday-Sunday)!');
        }

        function setFullWeekSchedule() {
            const startTime = document.getElementById('bulkStartTime').value;
            const endTime = document.getElementById('bulkEndTime').value;
            
            // All days (0-6)
            for (let day = 0; day <= 6; day++) {
                document.getElementById(`start-${day}`).value = startTime;
                document.getElementById(`end-${day}`).value = endTime;
                
                const enableCheckbox = document.querySelector(`#form-${day} .enable-day`);
                enableCheckbox.checked = true;
                toggleDaySchedule(day);
                updateDuration(day);
            }
            
            alert('Full week schedule set (All days)!');
        }

        function clearAllSchedules() {
            if (!confirm('This will clear all schedules. Are you sure?')) return;
            
            for (let day = 0; day <= 6; day++) {
                const enableCheckbox = document.querySelector(`#form-${day} .enable-day`);
                enableCheckbox.checked = false;
                toggleDaySchedule(day);
            }
            
            alert('All schedules cleared!');
        }

        function applyBulkTimes() {
            const startTime = document.getElementById('bulkStartTime').value;
            const endTime = document.getElementById('bulkEndTime').value;
            const selectedDays = document.querySelectorAll('.day-selector:checked');
            
            if (selectedDays.length === 0) {
                alert('Please select days to apply times to using the checkboxes');
                return;
            }
            
            selectedDays.forEach(checkbox => {
                const day = checkbox.value;
                document.getElementById(`start-${day}`).value = startTime;
                document.getElementById(`end-${day}`).value = endTime;
                updateDuration(day);
            });
            
            // Clear selections
            selectedDays.forEach(checkbox => checkbox.checked = false);
            
            alert(`Bulk times applied to ${selectedDays.length} selected days!`);
        }

        // Chat menu dropdown and deletion
        (function(){
            const btn = document.getElementById('chatMenuBtn');
            const dd = document.getElementById('chatDropdown');
            if(btn && dd){
                btn.addEventListener('click', function(){
                    dd.style.display = dd.style.display === 'none' ? 'block' : 'none';
                });
                document.addEventListener('click', function(e){
                    if(!dd.contains(e.target) && !btn.contains(e.target)) dd.style.display = 'none';
                });
            }
        })();

        function deleteChat(requestId){
            if(!confirm('Delete this chat?')) return;
            const fd = new FormData();
            fd.append('action','delete_chat');
            fd.append('request_id', requestId);
            fetch('chat_api.php', { method:'POST', body: fd }).then(r=>r.json()).then(res=>{
                if(res.success){ location.reload(); }
            });
        }

        function confirmDeleteAccount(e){
            e.preventDefault();
            if(confirm('This will delete your account and all related chats. Continue?')){
                window.location.href = 'delete_account.php';
            }
        }

        // Add event listeners for duration updates
        document.addEventListener('DOMContentLoaded', function() {
            // Add duration update listeners to all time inputs
            for (let day = 0; day <= 6; day++) {
                const startInput = document.getElementById(`start-${day}`);
                const endInput = document.getElementById(`end-${day}`);
                
                if (startInput && endInput) {
                    startInput.addEventListener('change', () => updateDuration(day));
                    endInput.addEventListener('change', () => updateDuration(day));
                    
                    // Initialize duration display
                    updateDuration(day);
                }
            }
            
            // Initialize existing status toggle functionality
            const statusToggle = document.getElementById('statusToggle');
            const currentStatus = document.getElementById('currentStatus');
            const switchStatusText = document.getElementById('switchStatusText');
            const smartSwitch = document.querySelector('.smart-switch');
            
            if (statusToggle && currentStatus && switchStatusText && smartSwitch) {
                // Translation constants for JavaScript
                const translations = {
                    online: '<?php echo t("status.online"); ?>',
                    offline: '<?php echo t("status.offline"); ?>',
                    you_are_online: '<?php echo t("doctor.you_are_online"); ?>',
                    you_are_offline: '<?php echo t("doctor.you_are_offline"); ?>'
                };

                // Function to update UI elements
                function updateUI(isOnline) {
                    const status = isOnline ? 'online' : 'offline';
                    const statusText = isOnline ? translations.online : translations.offline;
                    const switchText = isOnline ? translations.you_are_online : translations.you_are_offline;
                    
                    // Update current status display
                    currentStatus.className = `current-status ${status}`;
                    currentStatus.innerHTML = `<i class="fas fa-circle"></i> Currently ${statusText}`;
                    
                    // Update switch status text
                    switchStatusText.className = `switch-status-text ${status}`;
                    switchStatusText.textContent = switchText;
                }
                
                // Function to show loading state
                function showLoading() {
                    smartSwitch.classList.add('loading');
                    statusToggle.disabled = true;
                }
                
                // Function to hide loading state
                function hideLoading() {
                    smartSwitch.classList.remove('loading');
                    statusToggle.disabled = false;
                }
                
                // Function to show success animation
                function showSuccess() {
                    smartSwitch.classList.add('success');
                    setTimeout(() => {
                        smartSwitch.classList.remove('success');
                    }, 600);
                }
                
                // Add event listener to the toggle switch
                statusToggle.addEventListener('change', function() {
                    const newStatus = this.checked ? 'online' : 'offline';
                    
                    // Show loading state
                    showLoading();
                    
                    // Make AJAX request to update status
                    fetch('update_status.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            status: newStatus
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        hideLoading();
                        
                        if (data.success) {
                            // Update UI with new status
                            updateUI(newStatus === 'online');
                            showSuccess();
                            
                            // Show success message
                            showMessage(data.message || `Status updated to ${newStatus}`, 'success');
                            
                            // Show schedule warning if present
                            if (data.schedule_warning) {
                                showMessage(data.schedule_warning, 'warning');
                            }
                            
                        } else {
                            // Revert the toggle if update failed
                            this.checked = !this.checked;
                            showMessage(data.message || 'Failed to update status', 'error');
                        }
                    })
                    .catch(error => {
                        hideLoading();
                        // Revert the toggle if request failed
                        this.checked = !this.checked;
                        showMessage('Network error. Please try again.', 'error');
                        console.error('Error:', error);
                    });
                });
                
                // Initialize UI based on current status
                const isCurrentlyOnline = statusToggle.checked;
                updateUI(isCurrentlyOnline);
            }
        });

        // Helper function to show messages
        function showMessage(message, type = 'info') {
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${type}`;
            messageDiv.style.position = 'fixed';
            messageDiv.style.top = '20px';
            messageDiv.style.right = '20px';
            messageDiv.style.zIndex = '9999';
            messageDiv.style.maxWidth = '300px';
            messageDiv.style.padding = '1rem';
            messageDiv.style.borderRadius = '8px';
            messageDiv.style.fontWeight = '500';
            
            const icon = type === 'success' ? 'check-circle' : 
                        type === 'error' ? 'exclamation-circle' : 
                        type === 'warning' ? 'exclamation-triangle' : 'info-circle';
            
            const bgColor = type === 'success' ? 'rgba(46, 204, 113, 0.1)' :
                           type === 'error' ? 'rgba(231, 76, 60, 0.1)' :
                           type === 'warning' ? 'rgba(243, 156, 18, 0.1)' : 'rgba(52, 152, 219, 0.1)';
            
            const textColor = type === 'success' ? '#2ecc71' :
                             type === 'error' ? '#e74c3c' :
                             type === 'warning' ? '#f39c12' : '#3498db';
            
            messageDiv.style.backgroundColor = bgColor;
            messageDiv.style.color = textColor;
            messageDiv.style.border = `1px solid ${textColor}33`;
            
            messageDiv.innerHTML = `<i class="fas fa-${icon}"></i> ${message}`;
            
            document.body.appendChild(messageDiv);
            
            // Remove after 5 seconds
            setTimeout(() => {
                if (messageDiv.parentNode) {
                    messageDiv.parentNode.removeChild(messageDiv);
                }
            }, 5000);
        }

        // Mobile menu toggle function
        function toggleMobileMenu() {
            const navLinks = document.getElementById('navLinks');
            const toggle = document.querySelector('.mobile-menu-toggle');
            
            navLinks.classList.toggle('active');
            toggle.classList.toggle('active');
            
            // Animate hamburger menu
            const spans = toggle.querySelectorAll('span');
            if (toggle.classList.contains('active')) {
                spans[0].style.transform = 'rotate(45deg) translate(5px, 5px)';
                spans[1].style.opacity = '0';
                spans[2].style.transform = 'rotate(-45deg) translate(7px, -6px)';
            } else {
                spans[0].style.transform = 'none';
                spans[1].style.opacity = '1';
                spans[2].style.transform = 'none';
            }
        }

        // Close mobile menu when clicking on a link
        document.addEventListener('DOMContentLoaded', function() {
            const navLinks = document.querySelectorAll('.nav-links a');
            navLinks.forEach(link => {
                link.addEventListener('click', function() {
                    const navLinksContainer = document.getElementById('navLinks');
                    const toggle = document.querySelector('.mobile-menu-toggle');
                    
                    if (navLinksContainer.classList.contains('active')) {
                        toggleMobileMenu();
                    }
                });
            });

            // Close mobile menu when clicking outside
            document.addEventListener('click', function(event) {
                const navLinks = document.getElementById('navLinks');
                const toggle = document.querySelector('.mobile-menu-toggle');
                
                if (!navLinks.contains(event.target) && !toggle.contains(event.target)) {
                    if (navLinks.classList.contains('active')) {
                        toggleMobileMenu();
                    }
                }
            });
        });

        // AI Agent Functions
        let recognition = null;
        let isListening = false;

        function sendAICommand() {
            const input = document.getElementById('aiCommandInput');
            const command = input.value.trim();
            
            if (!command) {
                showAIResponse('Please enter a command.', 'error');
                return;
            }

            showAIResponse('Processing your request...', '');
            console.log('Sending AI command:', command);
            
            fetch('ai_agent.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ command: command })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                
                // Log the raw response for debugging
                return response.text().then(text => {
                    console.log('Raw AI Agent Response:', text);
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        console.error('JSON Parse Error:', e);
                        console.error('Response Text:', text);
                        throw new Error('Invalid JSON response: ' + text.substring(0, 100));
                    }
                });
            })
            .then(data => {
                console.log('AI Response received:', data);
                
                if (data.success) {
                    showAIResponse(data.message, 'success');
                    input.value = '';
                    
                    // Refresh page if status or schedule was updated
                    if (data.action && (data.action.includes('status') || data.action.includes('schedule'))) {
                        setTimeout(() => {
                            location.reload();
                        }, 2000);
                    }
                } else {
                    showAIResponse(data.message || 'Unknown error occurred', 'error');
                }
            })
            .catch(error => {
                console.error('AI Assistant Error:', error);
                showAIResponse('Network Error: ' + error.message, 'error');
            });
        }

        function showAIResponse(message, type) {
            const responseDiv = document.getElementById('aiResponse');
            responseDiv.innerHTML = message;
            responseDiv.className = 'ai-response' + (type ? ' ' + type : '');
            
            // Add typing animation for processing messages
            if (message.includes('Processing') || message.includes('...')) {
                responseDiv.classList.add('processing');
            } else {
                responseDiv.classList.remove('processing');
            }
        }

        function setCommand(command) {
            document.getElementById('aiCommandInput').value = command;
        }

        function testAIConnection() {
            showAIResponse('Testing AI connection...', '');
            console.log('Testing AI connection...');
            
            fetch('ai_agent.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ command: 'test' })
            })
            .then(response => {
                console.log('Response status:', response.status);
                console.log('Response headers:', response.headers);
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                
                return response.text().then(text => {
                    console.log('Raw response:', text);
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        console.error('JSON Parse Error:', e);
                        throw new Error('Invalid JSON response: ' + text.substring(0, 200));
                    }
                });
            })
            .then(data => {
                console.log('Parsed response:', data);
                
                if (data.success) {
                    showAIResponse('✅ AI Connection Test Successful!\n\n' + data.message, 'success');
                } else {
                    showAIResponse('❌ AI Connection Test Failed:\n\n' + (data.message || 'Unknown error'), 'error');
                }
            })
            .catch(error => {
                console.error('AI Connection Test Error:', error);
                showAIResponse('❌ Connection Error:\n\n' + error.message + '\n\nCheck browser console for details.', 'error');
            });
        }

        function startVoiceCommand() {
            if (!('webkitSpeechRecognition' in window) && !('SpeechRecognition' in window)) {
                showAIResponse('Voice recognition is not supported in your browser.', 'error');
                return;
            }

            if (isListening) {
                stopListening();
                return;
            }

            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            recognition = new SpeechRecognition();
            
            recognition.continuous = false;
            recognition.interimResults = false;
            recognition.lang = 'en-US';

            recognition.onstart = function() {
                isListening = true;
                const voiceBtn = document.getElementById('voiceBtn');
                voiceBtn.classList.add('listening');
                voiceBtn.innerHTML = '<i class="fas fa-stop"></i>';
                showAIResponse('Listening... Speak your command now.', '');
            };

            recognition.onresult = function(event) {
                const transcript = event.results[0][0].transcript;
                document.getElementById('aiCommandInput').value = transcript;
                showAIResponse(`I heard: "${transcript}". Processing...`, '');
                setTimeout(() => sendAICommand(), 1000);
            };

            recognition.onerror = function(event) {
                showAIResponse('Voice recognition error. Please try again.', 'error');
                stopListening();
            };

            recognition.onend = function() {
                stopListening();
            };

            recognition.start();
        }

        function stopListening() {
            if (recognition) {
                recognition.stop();
            }
            isListening = false;
            const voiceBtn = document.getElementById('voiceBtn');
            voiceBtn.classList.remove('listening');
            voiceBtn.innerHTML = '<i class="fas fa-microphone"></i>';
        }

        // Allow Enter key to send command
        document.getElementById('aiCommandInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                sendAICommand();
            }
        });
    </script>

    <!-- Include the automatic schedule updater -->
    <script src="js/schedule_updater.js"></script>
    
    <!-- Include Chatbot Widget -->
    <?php include 'chatbot_widget.php'; ?>
    
    <!-- Add schedule status indicator -->
    <div id="schedule-status-indicator" style="position: fixed; bottom: 20px; left: 20px; background: rgba(0,0,0,0.8); color: white; padding: 0.5rem 1rem; border-radius: 20px; font-size: 0.8rem; z-index: 500; display: none;">
        <i class="fas fa-sync-alt fa-spin"></i> Auto-schedule active
        <span id="last-schedule-update"></span>
    </div>

    <script>
        // Show schedule status indicator if auto-schedule is enabled
        document.addEventListener('DOMContentLoaded', function() {
            const autoScheduleEnabled = <?php echo json_encode(($doctor_info['auto_schedule_enabled'] ?? 0) == 1); ?>;
            const indicator = document.getElementById('schedule-status-indicator');
            
            if (autoScheduleEnabled && indicator) {
                indicator.style.display = 'flex';
                indicator.style.alignItems = 'center';
                indicator.style.gap = '0.5rem';
                
                // Update indicator every minute
                setInterval(function() {
                    const now = new Date();
                    const timeStr = now.toLocaleTimeString('en-US', {hour: 'numeric', minute: '2-digit', hour12: true});
                    const lastUpdateSpan = document.getElementById('last-schedule-update');
                    if (lastUpdateSpan) {
                        lastUpdateSpan.textContent = `(Last check: ${timeStr})`;
                    }
                }, 60000);
            }
        });

        // Add real-time schedule checking function
        function checkCurrentScheduleStatus() {
            const currentTime = new Date();
            const currentDay = currentTime.getDay(); // 0 = Sunday, 1 = Monday, etc.
            const currentTimeStr = currentTime.toTimeString().substr(0, 8); // HH:MM:SS format
            
            // Get doctor's schedule from PHP
            const doctorSchedule = <?php echo json_encode($doctor_schedule); ?>;
            
            // Check if doctor should be online based on current time
            let shouldBeOnline = false;
            
            for (let schedule of doctorSchedule) {
                if (parseInt(schedule.day_of_week) === currentDay && 
                    schedule.is_active === '1' &&
                    currentTimeStr >= schedule.start_time && 
                    currentTimeStr <= schedule.end_time) {
                    shouldBeOnline = true;
                    break;
                }
            }
            
            // Update UI to show expected status
            const currentStatus = '<?php echo $doctor_info["status"]; ?>';
            const expectedStatus = shouldBeOnline ? 'online' : 'offline';
            
            // Show warning if status doesn't match schedule
            if (currentStatus !== expectedStatus && <?php echo json_encode(($doctor_info['auto_schedule_enabled'] ?? 0) == 1); ?>) {
                const warningDiv = document.getElementById('schedule-warning');
                if (warningDiv) {
                    warningDiv.innerHTML = `
                        <div style="background: rgba(255, 193, 7, 0.1); border: 1px solid rgba(255, 193, 7, 0.3); padding: 1rem; border-radius: 8px; margin: 1rem 0;">
                            <i class="fas fa-exclamation-triangle" style="color: #ffc107;"></i>
                            <strong>Schedule Notice:</strong> Based on your schedule, you should be <strong>${expectedStatus}</strong> right now.
                            The system will automatically update your status shortly.
                        </div>
                    `;
                } else {
                    // Create warning div if it doesn't exist
                    const newWarning = document.createElement('div');
                    newWarning.id = 'schedule-warning';
                    newWarning.innerHTML = `
                        <div style="background: rgba(255, 193, 7, 0.1); border: 1px solid rgba(255, 193, 7, 0.3); padding: 1rem; border-radius: 8px; margin: 1rem 0;">
                            <i class="fas fa-exclamation-triangle" style="color: #ffc107;"></i>
                            <strong>Schedule Notice:</strong> Based on your schedule, you should be <strong>${expectedStatus}</strong> right now.
                            The system will automatically update your status shortly.
                        </div>
                    `;
                    
                    const statusSection = document.querySelector('.status-section');
                    if (statusSection) {
                        statusSection.appendChild(newWarning);
                    }
                }
            }
        }
        
        // Check schedule status on page load and every 30 seconds
        document.addEventListener('DOMContentLoaded', function() {
            checkCurrentScheduleStatus();
            setInterval(checkCurrentScheduleStatus, 30000);
            
            // Update active schedule display every minute
            updateActiveScheduleDisplay();
            setInterval(updateActiveScheduleDisplay, 60000);
            
            // Monitor for automatic status changes every 15 seconds for more responsiveness
            monitorAutomaticStatusChanges();
            setInterval(monitorAutomaticStatusChanges, 15000);
            
            // Start live time display with delay to ensure DOM is ready
            setTimeout(() => {
                updateLiveTime();
                setInterval(updateLiveTime, 1000); // Update every second
            }, 100);
        });

        function updateLiveTime() {
            try {
                const now = new Date();
                
                // Simple time formatting
                let hours = now.getHours();
                const minutes = now.getMinutes().toString().padStart(2, '0');
                const seconds = now.getSeconds().toString().padStart(2, '0');
                const ampm = hours >= 12 ? 'PM' : 'AM';
                
                hours = hours % 12;
                hours = hours ? hours : 12; // 0 should be 12
                hours = hours.toString().padStart(2, '0');
                
                const timeString = `${hours}:${minutes}:${seconds} ${ampm}`;
                
                // Simple date formatting
                const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                const months = ['January', 'February', 'March', 'April', 'May', 'June', 
                              'July', 'August', 'September', 'October', 'November', 'December'];
                
                const dayName = days[now.getDay()];
                const monthName = months[now.getMonth()];
                const day = now.getDate();
                const year = now.getFullYear();
                
                const dateString = `${dayName}, ${monthName} ${day}, ${year}`;
                
                // Update the display
                const timeElement = document.getElementById('current-time-text');
                const dateElement = document.getElementById('current-date-text');
                
                if (timeElement) {
                    timeElement.textContent = timeString;
                    timeElement.style.opacity = '1';
                }
                
                if (dateElement) {
                    dateElement.textContent = dateString;
                    dateElement.style.opacity = '1';
                }
                
            } catch (error) {
                console.error('Error updating live time:', error);
            }
        }

        function updateActiveScheduleDisplay() {
            // Refresh the active schedule display to show current status
            const activeScheduleDisplay = document.querySelector('.active-schedule-display');
            if (activeScheduleDisplay) {
                fetch('auto_schedule_update.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.updates_made > 0) {
                        // If there were status updates, refresh the page to show new status
                        setTimeout(() => {
                            location.reload();
                        }, 1000);
                    }
                })
                .catch(error => {
                    console.log('Schedule update check failed:', error);
                });
            }
        }

        function monitorAutomaticStatusChanges() {
            // Check if auto-schedule is enabled
            const autoScheduleEnabled = <?php echo json_encode(($doctor_info['auto_schedule_enabled'] ?? 0) == 1); ?>;
            
            if (!autoScheduleEnabled) {
                return; // Don't monitor if auto-schedule is disabled
            }

            // Get current doctor schedule
            const doctorSchedule = <?php echo json_encode($doctor_schedule); ?>;
            const currentStatus = '<?php echo $doctor_info["status"]; ?>';
            
            // Check what status should be based on current time
            const now = new Date();
            const currentDay = now.getDay();
            const currentTime = now.toTimeString().substr(0, 8);
            
            let shouldBeOnline = false;
            let activeScheduleInfo = null;
            
            for (let schedule of doctorSchedule) {
                if (parseInt(schedule.day_of_week) === currentDay && schedule.is_active === '1') {
                    const startTime = new Date(`1970-01-01 ${schedule.start_time}`);
                    const endTime = new Date(`1970-01-01 ${schedule.end_time}`);
                    const currentTimeObj = new Date(`1970-01-01 ${currentTime}`);
                    
                    if (currentTimeObj >= startTime && currentTimeObj <= endTime) {
                        shouldBeOnline = true;
                        activeScheduleInfo = schedule;
                        break;
                    }
                }
            }
            
            const expectedStatus = shouldBeOnline ? 'online' : 'offline';
            
            // Show notification if status should change
            if (currentStatus !== expectedStatus) {
                console.log(`Status mismatch detected: Current=${currentStatus}, Expected=${expectedStatus}`);
                showAutomaticStatusNotification(expectedStatus, activeScheduleInfo);
                
                // Trigger the automatic update immediately
                fetch('auto_schedule_update.php')
                .then(response => response.json())
                .then(data => {
                    console.log('Auto-schedule update response:', data);
                    if (data.success && data.updates_made > 0) {
                        console.log('Automatic status update triggered:', data);
                        // Refresh page after a short delay
                        setTimeout(() => {
                            location.reload();
                        }, 2000);
                    } else if (data.success) {
                        // Try to force the update by calling the update directly
                        console.log('No updates made by auto-schedule, trying direct update...');
                        forceStatusUpdate(expectedStatus);
                    }
                })
                .catch(error => {
                    console.error('Failed to trigger automatic status update:', error);
                    // Try direct update as fallback
                    forceStatusUpdate(expectedStatus);
                });
            }
            
            // Check if we're approaching a schedule change (within 2 minutes)
            checkUpcomingScheduleChanges();
        }

        function forceStatusUpdate(newStatus) {
            console.log('Forcing status update to:', newStatus);
            fetch('update_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    status: newStatus
                })
            })
            .then(response => response.json())
            .then(data => {
                console.log('Force update response:', data);
                if (data.success) {
                    console.log('Status force updated successfully');
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                }
            })
            .catch(error => {
                console.error('Force update failed:', error);
            });
        }

        function checkUpcomingScheduleChanges() {
            const doctorSchedule = <?php echo json_encode($doctor_schedule); ?>;
            const now = new Date();
            const currentDay = now.getDay();
            const currentTime = now.toTimeString().substr(0, 8);
            
            for (let schedule of doctorSchedule) {
                if (parseInt(schedule.day_of_week) === currentDay && schedule.is_active === '1') {
                    const startTime = new Date(`1970-01-01 ${schedule.start_time}`);
                    const endTime = new Date(`1970-01-01 ${schedule.end_time}`);
                    const currentTimeObj = new Date(`1970-01-01 ${currentTime}`);
                    
                    // Check if we're within 2 minutes of start or end time
                    const timeDiffStart = startTime.getTime() - currentTimeObj.getTime();
                    const timeDiffEnd = endTime.getTime() - currentTimeObj.getTime();
                    
                    if ((timeDiffStart > 0 && timeDiffStart <= 120000) || // 2 minutes before start
                        (timeDiffEnd > 0 && timeDiffEnd <= 120000)) {   // 2 minutes before end
                        
                        console.log('Approaching schedule change, increasing monitoring frequency');
                        // Check more frequently when approaching schedule changes
                        setTimeout(() => {
                            monitorAutomaticStatusChanges();
                        }, 5000); // Check again in 5 seconds
                    }
                }
            }
        }

        function showAutomaticStatusNotification(newStatus, scheduleInfo) {
            // Remove any existing notifications
            const existingNotification = document.querySelector('.auto-status-notification');
            if (existingNotification) {
                existingNotification.remove();
            }
            
            const notification = document.createElement('div');
            notification.className = 'auto-status-notification';
            
            let message = '';
            let icon = '';
            let bgColor = '';
            
            if (newStatus === 'online') {
                message = `🟢 Going ONLINE automatically - Your scheduled time has started!`;
                if (scheduleInfo) {
                    const startTime = new Date(`1970-01-01 ${scheduleInfo.start_time}`).toLocaleTimeString('en-US', {
                        hour: 'numeric',
                        minute: '2-digit',
                        hour12: true
                    });
                    const endTime = new Date(`1970-01-01 ${scheduleInfo.end_time}`).toLocaleTimeString('en-US', {
                        hour: 'numeric',
                        minute: '2-digit',
                        hour12: true
                    });
                    message += ` (${startTime} - ${endTime})`;
                }
                icon = 'fas fa-play-circle';
                bgColor = 'rgba(46, 204, 113, 0.95)';
            } else {
                message = `🔴 Going OFFLINE automatically - Your scheduled time has ended!`;
                icon = 'fas fa-stop-circle';
                bgColor = 'rgba(231, 76, 60, 0.95)';
            }
            
            notification.innerHTML = `
                <div style="
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: ${bgColor};
                    color: white;
                    padding: 1.5rem 2rem;
                    border-radius: 12px;
                    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
                    z-index: 10000;
                    max-width: 400px;
                    font-size: 1rem;
                    font-weight: 600;
                    animation: slideInRight 0.5s ease;
                    border-left: 5px solid rgba(255, 255, 255, 0.8);
                ">
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <i class="${icon}" style="font-size: 1.5rem;"></i>
                        <div>
                            <div style="font-size: 1.1rem; margin-bottom: 0.5rem;">AUTO-SCHEDULE ACTIVE</div>
                            <div style="font-size: 0.9rem; opacity: 0.9;">${message}</div>
                        </div>
                    </div>
                </div>
            `;
            
            // Add animation styles if not already present
            if (!document.querySelector('#auto-status-notification-styles')) {
                const styles = document.createElement('style');
                styles.id = 'auto-status-notification-styles';
                styles.textContent = `
                    @keyframes slideInRight {
                        from { transform: translateX(100%); opacity: 0; }
                        to { transform: translateX(0); opacity: 1; }
                    }
                `;
                document.head.appendChild(styles);
            }
            
            document.body.appendChild(notification);
            
            // Auto-remove after 8 seconds
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.style.animation = 'slideInRight 0.5s ease reverse';
                    setTimeout(() => {
                        notification.remove();
                    }, 500);
                }
            }, 8000);
        }
        
        // Mobile menu toggle function
        function toggleMobileMenu() {
            const navLinks = document.getElementById('navLinks');
            const toggle = document.querySelector('.mobile-menu-toggle');
            
            if (navLinks) {
                navLinks.classList.toggle('active');
                
                // Animate hamburger menu
                const spans = toggle.querySelectorAll('span');
                if (navLinks.classList.contains('active')) {
                    spans[0].style.transform = 'rotate(45deg) translate(5px, 5px)';
                    spans[1].style.opacity = '0';
                    spans[2].style.transform = 'rotate(-45deg) translate(7px, -6px)';
                } else {
                    spans[0].style.transform = 'none';
                    spans[1].style.opacity = '1';
                    spans[2].style.transform = 'none';
                }
            }
        }
        
        // Close mobile menu when clicking outside
        document.addEventListener('click', function(event) {
            const navLinks = document.getElementById('navLinks');
            const toggle = document.querySelector('.mobile-menu-toggle');
            const nav = document.querySelector('nav');
            
            if (navLinks && navLinks.classList.contains('active') && 
                !nav.contains(event.target)) {
                toggleMobileMenu();
            }
        });

        // Photo upload and cropping handling
        let cropper = null;
        let selectedFile = null;
        
        document.addEventListener('DOMContentLoaded', function() {
            const photoForm = document.querySelector('.photo-upload-form');
            const fileInput = document.getElementById('profile_photo');
            const uploadBtn = photoForm ? photoForm.querySelector('.upload-btn') : null;
            
            if (fileInput) {
                fileInput.addEventListener('change', function() {
                    const file = this.files[0];
                    if (file) {
                        // Validate file type
                        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                        if (!allowedTypes.includes(file.type)) {
                            alert('Please select a valid image file (JPG, JPEG, PNG, or GIF).');
                            this.value = '';
                            return;
                        }
                        
                        // Validate file size (5MB)
                        if (file.size > 5 * 1024 * 1024) {
                            alert('File size must be less than 5MB.');
                            this.value = '';
                            return;
                        }
                        
                        // Store selected file and open cropper
                        selectedFile = file;
                        openCropper(file);
                        
                        // Update label text
                        const label = document.querySelector('.file-input-label');
                        if (label) {
                            label.innerHTML = '<i class="fas fa-check"></i> ' + file.name;
                        }
                    }
                });
            }
            
            if (photoForm) {
                photoForm.addEventListener('submit', function(e) {
                    e.preventDefault(); // Always prevent default, we'll handle via cropper
                    
                    const file = fileInput.files[0];
                    if (!file) {
                        alert('Please select an image file first.');
                        return;
                    }
                    
                    // Open cropper instead of direct upload
                    openCropper(file);
                });
            }
        });

        // Cropper functions
        function openCropper(file) {
            const modal = document.getElementById('cropperModal');
            const image = document.getElementById('cropperImage');
            
            if (!modal) {
                alert('Cropper modal not found. Please refresh the page.');
                return;
            }
            
            if (!image) {
                alert('Cropper image element not found. Please refresh the page.');
                return;
            }
            
            // Show modal
            modal.style.display = 'block';
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
            
            const reader = new FileReader();
            reader.onload = function(e) {
                image.src = e.target.result;
                
                // Wait for image to load
                image.onload = function() {
                    // Destroy existing cropper
                    if (cropper) {
                        cropper.destroy();
                    }
                    
                    // Initialize cropper
                    setTimeout(() => {
                        try {
                            cropper = new Cropper(image, {
                                aspectRatio: 1,
                                viewMode: 1,
                                dragMode: 'move',
                                autoCropArea: 0.8,
                                restore: false,
                                guides: true,
                                center: true,
                                highlight: false,
                                cropBoxMovable: true,
                                cropBoxResizable: true,
                                toggleDragModeOnDblclick: false,
                                background: true,
                                modal: false,
                                responsive: true,
                                checkCrossOrigin: false,
                                minCropBoxWidth: 50,
                                minCropBoxHeight: 50,
                                ready: function() {
                                    // Cropper ready
                                },
                                error: function(e) {
                                    alert('Cropper initialization error: ' + e.message);
                                }
                            });
                        } catch (error) {
                            alert('Error initializing cropper: ' + error.message);
                        }
                    }, 300);
                };
                
                image.onerror = function() {
                    alert('Failed to load the selected image.');
                };
            };
            
            reader.onerror = function() {
                alert('Failed to read the selected file.');
            };
            
            reader.readAsDataURL(file);
        }

        function closeCropper() {
            const modal = document.getElementById('cropperModal');
            modal.style.display = 'none';
            modal.classList.remove('show');
            document.body.style.overflow = '';
            
            if (cropper) {
                cropper.destroy();
                cropper = null;
            }
            
            // Reset file input
            const fileInput = document.getElementById('profile_photo');
            if (fileInput) {
                fileInput.value = '';
            }
            
            // Reset label
            const label = document.querySelector('.file-input-label');
            if (label) {
                label.innerHTML = '<i class="fas fa-cloud-upload-alt"></i> Choose Image';
            }
            
            selectedFile = null;
        }

        function changeAspectRatio() {
            const aspectRatio = document.getElementById('aspectRatio').value;
            if (cropper) {
                cropper.setAspectRatio(aspectRatio === 'NaN' ? NaN : parseFloat(aspectRatio));
            }
        }

        function cropAndUpload() {
            if (!cropper) {
                alert('No image selected for cropping.');
                return;
            }
            
            const cropBtn = document.getElementById('cropSaveBtn');
            const originalText = cropBtn.innerHTML;
            cropBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
            cropBtn.disabled = true;
            
            // Get cropped canvas with better quality settings
            const canvas = cropper.getCroppedCanvas({
                width: 400,
                height: 400,
                minWidth: 200,
                minHeight: 200,
                maxWidth: 800,
                maxHeight: 800,
                fillColor: '#ffffff',
                imageSmoothingEnabled: true,
                imageSmoothingQuality: 'high'
            });
            
            if (!canvas) {
                alert('Failed to process image. Please try again.');
                cropBtn.innerHTML = originalText;
                cropBtn.disabled = false;
                return;
            }
            
            // Convert canvas to blob
            canvas.toBlob(function(blob) {
                if (!blob) {
                    alert('Failed to process image. Please try again.');
                    cropBtn.innerHTML = originalText;
                    cropBtn.disabled = false;
                    return;
                }
                
                // Create form data with cropped image
                const formData = new FormData();
                formData.append('action', 'update_photo');
                
                // Create a proper file name with timestamp - match working test format
                const fileName = 'cropped_profile_' + Date.now() + '.jpeg';
                formData.append('profile_photo', blob, fileName);
                
                // Upload cropped image
                const uploadUrl = 'upload_cropped_photo.php';
                
                fetch(uploadUrl, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                })
                .then(response => {
                    const contentType = response.headers.get('content-type');
                    
                    if (contentType && contentType.includes('application/json')) {
                        return response.json();
                    } else {
                        return response.text();
                    }
                })
                .then(data => {
                    
                    // Handle JSON response
                    if (typeof data === 'object') {
                        if (data.success) {
                            alert('Profile picture updated successfully!');
                            closeCropper();
                            
                            // Update the profile picture immediately without full reload
                            updateProfilePicture(data.photo_path);
                            
                            // Force reload with cache busting after a short delay
                            setTimeout(() => {
                                window.location.href = window.location.href.split('?')[0] + '?updated=' + Date.now();
                            }, 1000);
                        } else {
                            alert('Upload failed: ' + data.message);
                            cropBtn.innerHTML = originalText;
                            cropBtn.disabled = false;
                        }
                    } else {
                        // Handle text response (fallback)
                        if (data.includes('Profile picture updated successfully') || data.includes('success')) {
                            alert('Profile picture updated successfully!');
                            closeCropper();
                            setTimeout(() => {
                                window.location.href = window.location.href.split('?')[0] + '?updated=' + Date.now();
                            }, 1000);
                        } else {
                            alert('Upload completed. Refreshing page...');
                            closeCropper();
                            setTimeout(() => {
                                window.location.href = window.location.href.split('?')[0] + '?updated=' + Date.now();
                            }, 1000);
                        }
                    }
                })
                .catch(error => {
                    alert('Upload failed: ' + error.message);
                    cropBtn.innerHTML = originalText;
                    cropBtn.disabled = false;
                });
            }, 'image/jpeg', 0.9);
        }

        // Function to update profile picture immediately
        function updateProfilePicture(photoPath) {
            // Add cache busting parameter to force image reload
            const cacheBuster = '?t=' + Date.now();
            const newImageUrl = photoPath + cacheBuster;
            
            // Update all profile picture instances on the page
            const profileImages = document.querySelectorAll('.picture-preview img, .profile-avatar img, .doctor-avatar img');
            profileImages.forEach(img => {
                img.src = newImageUrl;
            });
            
            // Update any other profile picture references
            const avatarImages = document.querySelectorAll('img[src*="doctor_"]');
            avatarImages.forEach(img => {
                if (img.src.includes('doctor_' + <?php echo $_SESSION['doctor_id']; ?>)) {
                    img.src = newImageUrl;
                }
            });
            
        }

    </script>

    <!-- Photo Cropper Modal -->
    <div id="cropperModal" class="cropper-modal" style="display: none;">
        <div class="cropper-modal-overlay" onclick="closeCropper()"></div>
        <div class="cropper-modal-content">
            <div class="cropper-modal-header">
                <h3><i class="fas fa-crop"></i> Crop Your Profile Picture</h3>
                <button class="cropper-modal-close" onclick="closeCropper()" type="button">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="cropper-modal-body">
                <div class="cropper-image-wrapper">
                    <img id="cropperImage" class="cropper-target-image" alt="Image to crop">
                </div>
                
                <div class="cropper-modal-controls">
                    <div class="cropper-aspect-controls">
                        <label for="aspectRatio">Aspect Ratio:</label>
                        <select id="aspectRatio" onchange="changeAspectRatio()">
                            <option value="1">Square (1:1)</option>
                            <option value="1.33">Portrait (3:4)</option>
                            <option value="0.75">Landscape (4:3)</option>
                            <option value="NaN">Free</option>
                        </select>
                    </div>
                    
                    <div class="cropper-action-buttons">
                        <button class="cropper-cancel-btn" onclick="closeCropper()" type="button">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                        <button class="cropper-save-btn" onclick="testCropper()" type="button" style="background: #28a745;">
                            <i class="fas fa-bug"></i> Test Cropper
                        </button>
                        <button class="cropper-save-btn" onclick="testUpload()" type="button" style="background: #17a2b8;">
                            <i class="fas fa-upload"></i> Test Upload
                        </button>
                        <button class="cropper-save-btn" onclick="cropAndUpload()" id="cropSaveBtn" type="button">
                            <i class="fas fa-save"></i> Save Cropped Image
                        </button>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>
</body>
</html> 