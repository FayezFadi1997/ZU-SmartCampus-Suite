<?php
session_start();

// Set timezone to match your local time (Jordan/Amman)
date_default_timezone_set('Asia/Amman');

// Handle language switching directly in auth.php
if (isset($_GET['lang'])) {
    $_SESSION['lang'] = $_GET['lang'] === 'ar' ? 'ar' : 'en';
    // Redirect to remove the parameter from URL
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit();
}

// Handle theme switching directly in auth.php
if (isset($_GET['toggle_theme'])) {
    $_SESSION['theme'] = ($_SESSION['theme'] ?? 'light') === 'light' ? 'dark' : 'light';
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit();
}

require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/models/Doctor.php';
require_once __DIR__ . '/models/Student.php';
require_once __DIR__ . '/models/Otp.php';

// Helper function for OTP sending
function sendOTP($email, $purpose) {
    $otp = new Otp();
    return $otp->generateAndSendOTP($email, $purpose);
}

// Helper function for OTP verification
function verifyOTP($email, $code, $purpose) {
    $otp = new Otp();
    $verified = $otp->verifyCode($email, $code, $purpose);
    
    if ($verified) {
        return [
            'success' => true,
            'message' => 'OTP verified successfully!'
        ];
    } else {
        return [
            'success' => false,
            'message' => 'Invalid or expired OTP code. Please try again.'
        ];
    }
}

// Test database connection
try {
    $testDb = new Database();
    $testConn = $testDb->getConnection();
    if ($testConn) {
        error_log("Auth.php: Database connection successful");
    } else {
        error_log("Auth.php: Database connection failed");
    }
} catch (Exception $e) {
    error_log("Auth.php: Database connection error: " . $e->getMessage());
}

// If already authenticated, send to home
if (isset($_SESSION['doctor_id']) || isset($_SESSION['student_id'])) {
    header('Location: index.php');
    exit();
}

$error_message = '';
$success_message = '';
$db_status = '';

// Check database connection status for display
try {
    $testDb = new Database();
    $testConn = $testDb->getConnection();
    if ($testConn) {
        $db_status = '<div class="alert alert-success" style="margin-bottom: 10px; font-size: 12px;">✅ Database Connected Successfully</div>';
        
        // Test if we can query the doctors and students tables
        try {
            $stmt = $testConn->query("SELECT COUNT(*) as count FROM doctors");
            $doctorCount = $stmt->fetch()['count'];
            
            $stmt = $testConn->query("SELECT COUNT(*) as count FROM students");
            $studentCount = $stmt->fetch()['count'];
            
            $db_status .= '<div class="alert alert-success" style="margin-bottom: 10px; font-size: 12px;">📊 Database Stats: ' . $doctorCount . ' lecturers, ' . $studentCount . ' students registered</div>';
        } catch (Exception $e) {
            $db_status .= '<div class="alert alert-danger" style="margin-bottom: 10px; font-size: 12px;">⚠️ Database tables issue: ' . $e->getMessage() . '</div>';
        }
    } else {
        $db_status = '<div class="alert alert-danger" style="margin-bottom: 10px; font-size: 12px;">❌ Database Connection Failed</div>';
    }
} catch (Exception $e) {
    $db_status = '<div class="alert alert-danger" style="margin-bottom: 10px; font-size: 12px;">❌ Database Error: ' . $e->getMessage() . '</div>';
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'doctor_login':
                $doctor = new Doctor();
                $result = $doctor->authenticate($_POST['email'], $_POST['password']);
                if ($result) {
                    $_SESSION['doctor_id'] = $result['id'];
                    $_SESSION['doctor_name'] = $result['name'];
                    $_SESSION['doctor_email'] = $result['email'];
                    header('Location: index.php');
                    exit();
                } else {
                    $error_message = t('auth.invalid_credentials');
                }
                break;
                
            case 'student_login':
                $student = new Student();
                $result = $student->authenticate($_POST['email'], $_POST['password']);
                if ($result) {
                    $_SESSION['student_id'] = $result['id'];
                    $_SESSION['student_name'] = $result['name'];
                    $_SESSION['student_email'] = $result['email'];
                    header('Location: index.php');
                    exit();
                } else {
                    $error_message = t('auth.invalid_credentials');
                }
                break;
                
            case 'doctor_register':
                // Validate password confirmation
                if ($_POST['password'] !== $_POST['confirm_password']) {
                    $error_message = 'Passwords do not match. Please try again.';
                    break;
                }
                
                $doctor = new Doctor();
                $existingDoctor = $doctor->getDoctorByEmail($_POST['email']);
                if ($existingDoctor) {
                    $error_message = 'Email address is already registered.';
                    break;
                }
                
                $_SESSION['pending_registration'] = [
                    'type' => 'doctor',
                    'name' => $_POST['name'],
                    'email' => $_POST['email'],
                    'password' => $_POST['password'],
                    'officeno' => $_POST['officeno'],
                    'specialization' => $_POST['specialization'],
                    'gender' => $_POST['gender']
                ];
                
                if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $upload_dir = 'uploads/temp/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    $photo = $upload_dir . uniqid() . '_' . $_FILES['photo']['name'];
                    move_uploaded_file($_FILES['photo']['tmp_name'], $photo);
                    $_SESSION['pending_registration']['photo'] = $photo;
                }
                
                $result = sendOTP($_POST['email'], 'doctor_register');
                
                if ($result['success']) {
                    $_SESSION['pending_email'] = $_POST['email'];
                    $_SESSION['otp_purpose'] = 'doctor_register';
                    
                    if (isset($result['show_code']) && $result['show_code']) {
                        $success_message = '⚠️ <strong>Email Not Configured</strong><br>';
                        $success_message .= 'Your OTP Code: <strong style="font-size: 24px; color: #667eea;">' . $result['code'] . '</strong><br>';
                        $success_message .= '<small>Note: Configure SMTP settings to receive codes via email.</small>';
                    } else {
                        $success_message = '✅ Registration initiated! Please check your email for the verification code.';
                    }
                    
                    $_SESSION['show_otp_form'] = true;
                } else {
                    $error_message = $result['message'];
                }
                break;
                
            case 'student_register':
                // Validate password confirmation
                if ($_POST['password'] !== $_POST['confirm_password']) {
                    $error_message = 'Passwords do not match. Please try again.';
                    break;
                }
                
                $student = new Student();
                $existingStudent = $student->getStudentByEmail($_POST['email']);
                if ($existingStudent) {
                    $error_message = 'Email address is already registered.';
                    break;
                }
                
                $_SESSION['pending_registration'] = [
                    'type' => 'student',
                    'name' => $_POST['name'],
                    'email' => $_POST['email'],
                    'password' => $_POST['password'],
                    'student_id' => $_POST['student_id'],
                    'department' => $_POST['department'],
                    'gender' => $_POST['gender']
                ];
                
                if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $upload_dir = 'uploads/temp/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    $photo = $upload_dir . uniqid() . '_' . $_FILES['photo']['name'];
                    move_uploaded_file($_FILES['photo']['tmp_name'], $photo);
                    $_SESSION['pending_registration']['photo'] = $photo;
                }
                
                $result = sendOTP($_POST['email'], 'student_register');
                
                if ($result['success']) {
                    $_SESSION['pending_email'] = $_POST['email'];
                    $_SESSION['otp_purpose'] = 'student_register';
                    
                    if (isset($result['show_code']) && $result['show_code']) {
                        $success_message = '⚠️ <strong>Email Not Configured</strong><br>';
                        $success_message .= 'Your OTP Code: <strong style="font-size: 24px; color: #667eea;">' . $result['code'] . '</strong><br>';
                        $success_message .= '<small>Note: Configure SMTP settings to receive codes via email.</small>';
                    } else {
                        $success_message = '✅ Registration initiated! Please check your email for the verification code.';
                    }
                    
                    $_SESSION['show_otp_form'] = true;
                } else {
                    $error_message = $result['message'];
                }
                break;
                
            case 'verify_otp':
                if (isset($_SESSION['pending_email']) && isset($_SESSION['otp_purpose'])) {
                    $email = $_SESSION['pending_email'];
                    $otp_code = trim($_POST['otp_code'] ?? '');
                    $purpose = $_SESSION['otp_purpose'];
                    
                    if (empty($otp_code) || !preg_match('/^\d{6}$/', $otp_code)) {
                        $error_message = 'Please enter a valid 6-digit OTP code.';
                        break;
                    }
                    
                    $result = verifyOTP($email, $otp_code, $purpose);
                    
                    if ($result['success']) {
                        if (isset($_SESSION['pending_registration'])) {
                            $regData = $_SESSION['pending_registration'];
                            
                            if ($regData['type'] === 'doctor') {
                                $doctor = new Doctor();
                                $doctorResult = $doctor->registerDoctor(
                                    $regData['name'],
                                    $regData['email'],
                                    $regData['password'],
                                    $regData['officeno'],
                                    $regData['specialization'],
                                    $regData['gender'],
                                    $regData['photo'] ?? null
                                );
                                
                                if ($doctorResult) {
                                    unset($_SESSION['pending_registration']);
                                    unset($_SESSION['pending_email']);
                                    unset($_SESSION['otp_purpose']);
                                    unset($_SESSION['show_otp_form']);
                                    
                                    $success_message = 'Lecturer registration completed successfully! You can now login.';
                                } else {
                                    $error_message = 'Registration failed. Please try again.';
                                }
                            } elseif ($regData['type'] === 'student') {
                                $student = new Student();
                                
                                $studentResult = $student->registerStudent(
                                    $regData['name'],
                                    $regData['email'],
                                    $regData['password'],
                                    $regData['student_id'],
                                    $regData['department'],
                                    $regData['gender'],
                                    $regData['photo'] ?? null
                                );
                                
                                if ($studentResult) {
                                    unset($_SESSION['pending_registration']);
                                    unset($_SESSION['pending_email']);
                                    unset($_SESSION['otp_purpose']);
                                    unset($_SESSION['show_otp_form']);
                                    
                                    $success_message = 'Student registration completed successfully! You can now login.';
                                } else {
                                    $error_message = 'Registration failed. Please try again.';
                                }
                            }
                        }
                    } else {
                        $error_message = $result['message'];
                    }
                } else {
                    $error_message = 'Invalid OTP verification request.';
                }
                break;
                
            case 'resend_otp':
                if (isset($_SESSION['pending_email']) && isset($_SESSION['otp_purpose'])) {
                    $email = $_SESSION['pending_email'];
                    $purpose = $_SESSION['otp_purpose'];
                    
                    $otp = new Otp();
                    $result = $otp->resendOTP($email, $purpose);
                    
                    if ($result['success']) {
                        if (isset($result['show_code']) && $result['show_code']) {
                            $success_message = '⚠️ <strong>Email Not Configured</strong><br>';
                            $success_message .= 'Your NEW OTP Code: <strong style="font-size: 24px; color: #667eea;">' . $result['code'] . '</strong><br>';
                            $success_message .= '<small>Note: Configure SMTP settings to receive codes via email.</small>';
                        } else {
                            $success_message = '✅ New verification code sent! Please check your email.';
                        }
                    } else {
                        $error_message = $result['message'];
                    }
                } else {
                    $error_message = 'Invalid resend request. Please start registration again.';
                }
                break;
                
            case 'cancel_otp':
                // Clean up temporary photo if exists
                if (isset($_SESSION['pending_registration']['photo'])) {
                    $photoPath = $_SESSION['pending_registration']['photo'];
                    if (file_exists($photoPath)) {
                        unlink($photoPath);
                    }
                }
                
                unset($_SESSION['pending_registration']);
                unset($_SESSION['pending_email']);
                unset($_SESSION['otp_purpose']);
                unset($_SESSION['show_otp_form']);
                
                $success_message = 'Registration cancelled successfully.';
                break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $_SESSION['lang'] ?? 'en'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo t('nav.login'); ?> / <?php echo t('nav.register'); ?> - <?php echo t('app.name'); ?></title>
    <link rel="icon" type="image/jpeg" href="assets/website icon/light mode.jpeg">
    <link rel="apple-touch-icon" href="assets/website icon/light mode.jpeg">
    <?php include __DIR__ . '/ui_toggles.php'; ?>
    <link rel="stylesheet" href="assets/unified.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200;300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@200;300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Theme Manager - Load early to prevent flash -->
    <script src="assets/theme-manager.js"></script>
    
    <!-- Initialize theme and language immediately -->
    <script>
        // Set theme immediately
        const theme = '<?php echo $_SESSION['theme'] ?? 'light'; ?>';
        if (theme === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
        
        // Set language and direction immediately
        const lang = '<?php echo $_SESSION['lang'] ?? 'en'; ?>';
        document.documentElement.setAttribute('lang', lang);
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap');
        
        /* === THEME: Blue & White (Light) / Black & Blue (Dark) === */
        :root {
            --accent-blue: #0d6efd;
            --accent-blue-hover: #0b5ed7;
            --transition-fast: 180ms;
            --radius: 12px;

            /* Light mode - Soft and comfortable */
            --bg: #f8f9fa;
            --surface: #ffffff;
            --text: #1a202c;
            --muted: #64748b;
            --card-shadow: 0 4px 12px rgba(0,0,0,0.08);
            --button-text: #ffffff;
            --border-color: rgba(0,0,0,0.1);
        }

        [data-theme="dark"] {
            --bg: #1a1d23;
            --surface: #252932;
            --text: #e2e8f0;
            --muted: #94a3b8;
            --card-shadow: 0 4px 12px rgba(0,0,0,0.3);
            --button-text: #ffffff;
            --border-color: rgba(255,255,255,0.12);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: var(--bg);
            color: var(--text);
            font-family: "Poppins", sans-serif;
            transition: background var(--transition-fast) ease, color var(--transition-fast) ease;
            font-weight: 300;
            font-size: 15px;
            line-height: 1.7;
            overflow-x: hidden;
            min-height: 100vh;
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: antialiased;
        }

        /* Force LTR layout for all languages to prevent 3D card issues */
        html, body {
            direction: ltr !important;
        }

        /* Arabic Font Improvements */
        [lang="ar"] {
            font-family: 'Cairo', 'Tajawal', 'Amiri', 'Noto Sans Arabic', Arial, sans-serif !important;
        }

        [lang="ar"] * {
            font-family: 'Cairo', 'Tajawal', 'Amiri', 'Noto Sans Arabic', Arial, sans-serif !important;
        }

        [lang="ar"] h1, [lang="ar"] h2, [lang="ar"] h3, [lang="ar"] h4, [lang="ar"] h5, [lang="ar"] h6 {
            font-weight: 700;
        }

        [lang="ar"] .btn, [lang="ar"] button {
            font-weight: 600;
        }

        [lang="ar"] label {
            font-weight: 500;
        }

        /* Force Arabic fonts for all elements when Arabic is selected */
        html[lang="ar"] body,
        html[lang="ar"] body *,
        html[dir="rtl"] body,
        html[dir="rtl"] body * {
            font-family: 'Cairo', 'Tajawal', 'Amiri', 'Noto Sans Arabic', Arial, sans-serif !important;
        }

        .section {
            position: relative;
            width: 100%;
            display: block;
        }
        
        .full-height {
            min-height: 100vh;
        }

        /* 3D Flip Toggle */
        [type="checkbox"]:checked,
        [type="checkbox"]:not(:checked) {
            position: absolute;
            left: -9999px;
        }
        
        .checkbox:checked + label,
        .checkbox:not(:checked) + label {
            position: relative;
            display: block;
            text-align: center;
            width: 60px;
            height: 16px;
            border-radius: 8px;
            padding: 0;
            margin: 10px auto;
            cursor: pointer;
            background-color: var(--accent-blue);
        }
        
        .checkbox:checked + label:before,
        .checkbox:not(:checked) + label:before {
            position: absolute;
            display: block;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            color: var(--accent-blue);
            background-color: var(--text);
            font-family: 'Font Awesome 6 Free';
            content: '\f007';
            z-index: 20;
            top: -10px;
            left: -10px;
            line-height: 36px;
            text-align: center;
            font-size: 18px;
            font-weight: 900;
            transition: all 0.5s ease;
        }
        
        .checkbox:checked + label:before {
            transform: translateX(44px) rotate(-270deg);
            content: '\f234';
        }

        /* 3D Card Styles */
        .card-3d-wrap {
            position: relative;
            width: 440px;
            max-width: 100%;
            height: 720px;
            -webkit-transform-style: preserve-3d;
            transform-style: preserve-3d;
            perspective: 800px;
            margin-top: 60px;
        }
        
        .card-3d-wrapper {
            width: 100%;
            height: 100%;
            position: absolute;    
            top: 0;
            left: 0;  
            -webkit-transform-style: preserve-3d;
            transform-style: preserve-3d;
            transition: all 600ms ease-out; 
        }
        
        .card-front, .card-back {
            width: 100%;
            height: 100%;
            background: var(--bg);
            border: 3px solid var(--accent-blue);
            border-radius: 16px;
            padding: 2rem;
            color: var(--text);
            position: absolute;
            left: 0;
            top: 0;
            -webkit-transform-style: preserve-3d;
            transform-style: preserve-3d;
            -webkit-backface-visibility: hidden;
            -moz-backface-visibility: hidden;
            -o-backface-visibility: hidden;
            backface-visibility: hidden;
            box-shadow: 0 10px 30px rgba(13,110,253,0.15);
            overflow-y: auto;
            box-sizing: border-box;
        }
        
        .card-back {
            transform: rotateY(180deg);
        }
        
        .checkbox:checked ~ .card-3d-wrap .card-3d-wrapper {
            transform: rotateY(180deg);
        }







        
        .center-wrap {
            position: absolute;
            width: 100%;
            padding: 0 35px;
            top: 50%;
            left: 0;
            transform: translate3d(0, -50%, 35px) perspective(100px);
            z-index: 20;
            display: block;
        }

        /* Form Styles */
        .form-group { 
            position: relative;
            display: block;
            margin: 0;
            padding: 0;
        }
        
        .form-style {
            padding: 13px 20px;
            height: 48px;
            width: 100%;
            font-weight: 500;
            border-radius: 8px;
            font-size: 14px;
            line-height: 22px;
            letter-spacing: 0.5px;
            outline: none;
            color: var(--text-color);
            background-color: var(--bg-color);
            border: 1px solid var(--border-color);
            -webkit-transition: all 200ms linear;
            transition: all 200ms linear;
            box-shadow: 0 4px 8px rgba(79, 112, 156, 0.1);
        }
        
        .form-style:focus,
        .form-style:active {
            border: 1px solid var(--accent-color);
            outline: none;
            box-shadow: 0 4px 12px rgba(79, 112, 156, 0.2);
        }
        

        .form-style::placeholder {
            color: var(--text-color);
            opacity: 0.6;
        }

        .form-group input::placeholder,
        .form-group select {
            color: var(--text-color);
            opacity: 0.6;
        }

        /* Dark Mode Placeholder/Hint Text */
        [data-theme="dark"] .form-style::placeholder {
            color: #213555;
            opacity: 0.8;
        }

        [data-theme="dark"] .form-group input::placeholder {
            color: #213555;
            opacity: 0.8;
        }

        [data-theme="dark"] .form-group select {
            color: #213555;
        }

        /* Dark Mode Input Text Color */
        [data-theme="dark"] .form-style {
            color: #213555;
        }

        [data-theme="dark"] .form-group input {
            color: #213555;
        }

        [data-theme="dark"] .form-group select option {
            color: #213555;
        }

        /* Button Styles */
        .btn {
            background: var(--accent-blue);
            color: var(--button-text);
            border: none;
            border-radius: 10px;
            padding: 0.75rem 1.25rem;
            cursor: pointer;
            transition: all var(--transition-fast) ease;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            box-shadow: 0 6px 16px rgba(13,110,253,0.18);
        }
        
        .btn:hover {
            background: var(--accent-blue-hover);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(13,110,253,0.25);
        }


        /* Enhanced Logo */
        .logo {
            position: fixed;
            top: 20px;
            left: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            background: var(--bg);
            border-radius: 20px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            box-shadow: 0 6px 20px rgba(13, 110, 253, 0.2);
            width: 75px;
            height: 75px;
            border: 3px solid var(--accent-blue);
            backdrop-filter: blur(10px);
            overflow: hidden;
            z-index: 1000;
        }
        
        .logo::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1), transparent);
            border-radius: 18px;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .logo:hover::before {
            opacity: 1;
        }
        
        .logo:hover {
            transform: translateY(-4px) scale(1.08) rotate(2deg);
            background: var(--surface);
            box-shadow: 0 10px 30px rgba(13, 110, 253, 0.3);
            text-decoration: none;
            border-color: var(--accent-blue);
        }
        
        .logo img {
            position: relative;
            height: 100%;
            width: 100%;
            border-radius: 20px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));
            z-index: 2;
            object-fit: cover;
        }
        
        .logo:hover img {
            filter: brightness(1.15) contrast(1.1) drop-shadow(0 4px 8px rgba(0, 0, 0, 0.2));
            transform: scale(1.05) rotate(-2deg);
        }

        /* Theme-based logo visibility */
        .logo-light {
            display: block;
        }

        .logo-dark {
            display: none;
        }

        [data-theme="dark"] .logo-light {
            display: none;
        }

        [data-theme="dark"] .logo-dark {
            display: block;
        }


        /* Back Button */
        .back-button {
            position: absolute;
            top: 30px;
            right: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 60px;
            height: 60px;
            padding: 8px;
            background: var(--bg);
            color: var(--text);
            text-decoration: none;
            border-radius: 15px;
            font-weight: 500;
            font-size: 16px;
            transition: all var(--transition-fast) ease;
            z-index: 100;
            box-shadow: 0 4px 12px rgba(13, 110, 253, 0.2);
            border: 3px solid var(--accent-blue);
        }
        
        .back-button:hover {
            background: var(--surface);
            transform: translateY(-3px);
            box-shadow: 0 6px 18px rgba(13, 110, 253, 0.3);
            text-decoration: none;
            border-color: var(--accent-blue);
        }
        
        .back-button img {
            transition: all 0.3s ease;
        }

        .back-button:hover img {
            transform: scale(1.1);
        }

        /* Image Upload and Crop Styles */
        .image-upload-container {
            position: relative;
            margin: 10px 0;
        }

        .image-upload-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 20px;
            border: 2px dashed var(--border-color);
            border-radius: 8px;
            background: var(--bg-color);
            color: var(--text-color);
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }

        .image-upload-btn:hover {
            border-color: var(--accent-color);
            background: var(--accent-color);
            color: var(--bg-color);
        }

        .image-upload-btn i {
            font-size: 18px;
        }

        .image-preview {
            margin-top: 15px;
            text-align: center;
        }

        .crop-container {
            position: relative;
            max-width: 300px;
            margin: 0 auto;
            display: none;
        }

        .crop-image {
            max-width: 100%;
            height: auto;
        }

        .crop-controls {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 10px;
        }

        .crop-btn {
            padding: 8px 16px;
            background: var(--accent-color);
            color: var(--bg-color);
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s ease;
        }

        .crop-btn:hover {
            opacity: 0.8;
        }

        .cropped-preview {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--accent-color);
            margin: 8px auto;
            display: none;
        }

        /* Website Name in Auth Forms */
        .website-name-auth {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text);
            text-align: center;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        /* Sign Up Text Custom Colors */
        .signup-text-custom {
            color: var(--text);
        }

        /* Links */
        a {
            color: var(--text);
            text-decoration: none;
            transition: all var(--transition-fast) ease;
        }

        a:hover {
            color: var(--accent-blue);
            text-decoration: underline;
        }

        /* Headings */
        h1, h2, h3, h4, h5, h6 {
            color: var(--text);
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        .row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -15px;
        }
        
        .col-12 {
            flex: 0 0 100%;
            max-width: 100%;
            padding: 0 15px;
        }
        
        .text-center {
            text-align: center;
        }
        
        .align-self-center {
            align-self: center;
        }
        
        .justify-content-center {
            justify-content: center;
        }
        
        .py-5 {
            padding-top: 3rem;
            padding-bottom: 3rem;
        }
        
        .pb-5 {
            padding-bottom: 3rem;
        }
        
        .pt-5 {
            padding-top: 3rem;
        }
        
        .pt-sm-2 {
            padding-top: 1rem;
        }
        
        .mb-0 {
            margin-bottom: 0;
        }
        
        .pb-3 {
            padding-bottom: 1rem;
        }
        
        .mb-4 {
            margin-bottom: 1.5rem;
        }
        
        .mt-2 {
            margin-top: 0.5rem;
        }
        
        .mt-4 {
            margin-top: 1.5rem;
        }
        
        .mx-auto {
            margin-left: auto;
            margin-right: auto;
        }

        /* Alert Messages */
        .alert {
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 12px;
            font-weight: 500;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            animation: slideDown 0.3s ease;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .alert-success {
            background: linear-gradient(135deg, rgba(79, 112, 156, 0.15), rgba(216, 196, 182, 0.15));
            color: var(--text-color);
            border: 2px solid var(--accent-color);
            backdrop-filter: blur(10px);
        }
        
        .alert-danger {
            background: linear-gradient(135deg, rgba(220, 53, 69, 0.15), rgba(255, 107, 53, 0.15));
            color: var(--text-color);
            border: 2px solid #dc3545;
            backdrop-filter: blur(10px);
        }
        
        .alert strong {
            font-weight: 700;
        }
        
        .alert small {
            display: block;
            margin-top: 10px;
            opacity: 0.8;
            font-size: 0.9em;
        }

        /* Role Toggle Buttons */
        .role-toggle {
            display: flex;
            justify-content: center;
            margin-bottom: 20px;
            gap: 10px;
        }
        
        .role-btn {
            padding: 10px 24px;
            border: 2px solid var(--accent-blue);
            background: transparent;
            color: var(--accent-blue);
            border-radius: 25px;
            cursor: pointer;
            transition: all var(--transition-fast) ease;
            font-weight: 600;
            font-size: 14px;
        }
        
        .role-btn.active,
        .role-btn:hover {
            background: var(--accent-blue);
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(13,110,253,0.2);
        }

        /* OTP Form Styles */
        .otp-container {
            background: var(--card-bg);
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(79, 112, 156, 0.2);
            max-width: 400px;
            margin: 0 auto;
        }
        
        .otp-input {
            text-align: center;
            font-size: 24px;
            letter-spacing: 0.5rem;
            font-weight: bold;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .card-3d-wrap {
                width: 100%;
                height: 650px;
                margin-top: 30px;
            }
            
            .center-wrap {
                padding: 0 25px;
            }
            
            .logo {
                top: 15px;
                right: 15px;
                padding: 0;
                width: 60px;
                height: 60px;
                border-radius: 16px;
            }
            
            .logo img {
                height: 100%;
                width: 100%;
                border-radius: 16px;
                object-fit: cover;
            }
            
            .back-button {
                top: 15px;
                left: 15px;
                width: 50px;
                height: 50px;
                padding: 6px;
                font-size: 14px;
            }
        }

        /* Mobile Optimization */
        @media (max-width: 768px) {
            body {
                -webkit-overflow-scrolling: touch;
                -webkit-tap-highlight-color: transparent;
                padding: 1rem 0.5rem;
            }

            .auth-container {
                padding: 1.5rem;
                margin: 1rem auto;
                max-width: 95%;
                min-height: auto;
            }

            .auth-header h1 {
                font-size: 1.8rem;
                margin-bottom: 0.5rem;
            }

            .auth-header p {
                font-size: 0.9rem;
                margin-bottom: 1.5rem;
            }

            .form-tabs {
                margin-bottom: 1.5rem;
            }

            .tab-button {
                padding: 0.8rem 1rem;
                font-size: 0.9rem;
                min-width: 120px;
            }

            .form-group {
                margin-bottom: 1rem;
            }

            .form-group label {
                font-size: 0.9rem;
                margin-bottom: 0.5rem;
            }

            .form-group input,
            .form-group select {
                font-size: 16px; /* Prevents zoom on iOS */
                padding: 0.8rem;
                border-radius: 8px;
            }

            .btn {
                padding: 0.8rem 1.5rem;
                font-size: 0.95rem;
                width: 100%;
                justify-content: center;
                margin-bottom: 0.8rem;
            }

            .btn-primary {
                margin-bottom: 1rem;
            }

            .form-links {
                flex-direction: column;
                gap: 0.8rem;
                text-align: center;
            }

            .form-links a {
                font-size: 0.9rem;
                padding: 0.5rem;
            }

            .language-toggle {
                position: fixed;
                top: 1rem;
                right: 1rem;
                z-index: 1000;
            }

            .language-toggle button {
                padding: 0.6rem 0.8rem;
                font-size: 0.8rem;
                min-width: 44px;
            }

            .theme-toggle {
                position: fixed;
                top: 1rem;
                left: 1rem;
                z-index: 1000;
            }

            .theme-toggle button {
                width: 44px;
                height: 44px;
                font-size: 1.2rem;
            }

            .alert {
                padding: 0.8rem;
                font-size: 0.9rem;
                margin-bottom: 1rem;
            }

            .otp-container {
                padding: 1.5rem;
            }

            .otp-header h2 {
                font-size: 1.5rem;
                margin-bottom: 0.8rem;
            }

            .otp-input {
                font-size: 18px;
                padding: 0.8rem;
                text-align: center;
                width: 100%;
                max-width: 200px;
                margin: 0 auto 1rem;
                display: block;
            }

            .otp-actions {
                flex-direction: column;
                gap: 0.8rem;
            }

            .otp-actions .btn {
                width: 100%;
            }

            /* Form validation styles */
            .form-group.error input {
                border-color: #dc3545;
                box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
            }

            .form-group.success input {
                border-color: #28a745;
                box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
            }

            /* Loading states */
            .btn.loading {
                opacity: 0.7;
                pointer-events: none;
            }

            .btn.loading::after {
                content: '';
                width: 16px;
                height: 16px;
                margin-left: 8px;
                border: 2px solid transparent;
                border-top: 2px solid currentColor;
                border-radius: 50%;
                animation: spin 1s linear infinite;
                display: inline-block;
            }

            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
        }

        /* Extra small screens */
        @media (max-width: 480px) {
            body {
                padding: 0.5rem 0.25rem;
            }

            .auth-container {
                padding: 1rem;
                margin: 0.5rem auto;
            }

            .auth-header h1 {
                font-size: 1.6rem;
            }

            .tab-button {
                padding: 0.7rem 0.8rem;
                font-size: 0.85rem;
                min-width: 100px;
            }

            .form-group input,
            .form-group select {
                padding: 0.7rem;
            }

            .btn {
                padding: 0.7rem 1rem;
                font-size: 0.9rem;
            }

            .language-toggle button,
            .theme-toggle button {
                padding: 0.5rem;
                font-size: 0.9rem;
            }

            .otp-container {
                padding: 1rem;
            }

            .otp-header h2 {
                font-size: 1.3rem;
            }
        }
    </style>
</head>
<body>

    <!-- Back Button -->
    <a href="welcome.php" class="back-button">
        <img src="assets/animated logo/Home Icon Loading.gif" alt="Home" style="width: 100%; height: 100%; object-fit: cover; border-radius: 8px;">
    </a>

    <!-- Logo -->
    <a href="welcome.php" class="logo" title="ZU SmartCampus Suite">
        <img src="assets/website icon/light mode.jpeg" alt="ZU SmartCampus Suite" class="logo-light">
        <img src="assets/website icon/dark mode.jpeg" alt="ZU SmartCampus Suite" class="logo-dark">
    </a>

    <div class="section">
        <div class="container">
            <div class="row full-height justify-content-center">
                <div class="col-12 text-center align-self-center py-5">
                    <div class="section pb-5 pt-5 pt-sm-2 text-center">
                        
                        <!-- Alert Messages -->
                        <?php if (!empty($success_message)): ?>
                            <div class="alert alert-success"><?php echo $success_message; ?></div>
                        <?php endif; ?>
                        <?php if (!empty($error_message)): ?>
                            <div class="alert alert-danger"><?php echo $error_message; ?></div>
                        <?php endif; ?>

                        <!-- OTP Verification Form -->
                        <?php if (isset($_SESSION['show_otp_form']) && $_SESSION['show_otp_form']): ?>
                            <div class="otp-container" style="max-width: 500px; margin: 0 auto; padding: 30px; background: var(--card-bg); border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
                                <h4 class="mb-4" style="color: var(--text-color); font-weight: 600;">Email Verification</h4>
                                <p class="mb-4" style="color: var(--text-color); opacity: 0.8;">Please enter the 6-digit verification code sent to your email:</p>
                                <form method="POST" action="auth.php" id="otpForm">
                                    <input type="hidden" name="action" value="verify_otp">
                                    <div class="form-group mb-4">
                                        <input type="text" name="otp_code" id="otpInput" class="form-style otp-input" placeholder="000000" required maxlength="6" pattern="\d{6}" autocomplete="off" style="text-align: center; font-size: 24px; letter-spacing: 8px; font-weight: 600;">
                                    </div>
                                    <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                                        <button type="submit" class="btn" style="flex: 1; min-width: 120px;">Verify Code</button>
                                    </div>
                                </form>
                                
                                <!-- Resend and Cancel buttons in separate forms -->
                                <div style="display: flex; gap: 10px; justify-content: center; margin-top: 15px; flex-wrap: wrap;">
                                    <form method="POST" action="auth.php" style="margin: 0;">
                                        <input type="hidden" name="action" value="resend_otp">
                                        <button type="submit" class="btn" style="background: #4F709C; color: white; min-width: 140px;">Resend Code</button>
                                    </form>
                                    <form method="POST" action="auth.php" style="margin: 0;">
                                        <input type="hidden" name="action" value="cancel_otp">
                                        <button type="submit" class="btn" style="background: #dc3545; color: white; min-width: 120px;">Cancel</button>
                                    </form>
                                </div>
                                
                                <p style="color: var(--text-color); opacity: 0.6; font-size: 12px; margin-top: 20px; text-align: center;">
                                    Code expires in 30 minutes. Didn't receive it? Click Resend Code.
                                </p>
                            </div>
                        <?php else: ?>
                            <h6 class="mb-0 pb-3"><span><?php echo t('auth.signin'); ?> </span><span style="color: var(--muted);"><?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? 'أو' : 'Or'; ?></span><span class="signup-text-custom"> <?php echo t('auth.signup'); ?></span></h6>
                            <input class="checkbox" type="checkbox" id="reg-log" name="reg-log"/>
                            <label for="reg-log"></label>
                            <div class="card-3d-wrap mx-auto">
                                <div class="card-3d-wrapper">
                                    <!-- Login Card (Front) -->
                                    <div class="card-front">
                                        <div class="center-wrap">
                                            <div class="section text-center">
                                                <!-- Website Name in Sign In Box -->
                                                <h3 class="mb-3 website-name-auth">
                                                    <?php echo t('app.name'); ?>
                                                </h3>
                                                <h4 class="mb-4 pb-3"><?php echo t('auth.signin'); ?></h4>
                                                
                                                <!-- Role Toggle for Login -->
                                                <div class="role-toggle">
                                                    <button type="button" class="role-btn active" id="loginDoctorBtn" onclick="showLoginForm('doctor')"><?php echo t('auth.lecturer'); ?></button>
                                                    <button type="button" class="role-btn" id="loginStudentBtn" onclick="showLoginForm('student')"><?php echo t('auth.student'); ?></button>
                                                </div>
                                                
                                                <!-- Doctor Login Form -->
                                                <form method="POST" action="auth.php" id="doctorLoginForm">
                                                    <input type="hidden" name="action" value="doctor_login">
                                                    <div class="form-group">
                                                        <input type="email" name="email" class="form-style" placeholder="<?php echo t('auth.email'); ?>" required autocomplete="off">
                                                    </div>	
                                                    <div class="form-group mt-2">
                                                        <input type="password" name="password" class="form-style" placeholder="<?php echo t('auth.password'); ?>" required autocomplete="off">
                                                    </div>
                                                    <button type="submit" class="btn mt-4"><?php echo t('auth.signin_as'); ?> <?php echo t('auth.lecturer'); ?></button>
                                                </form>
                                                
                                                <!-- Student Login Form -->
                                                <form method="POST" action="auth.php" id="studentLoginForm" style="display: none;">
                                                    <input type="hidden" name="action" value="student_login">
                                                    <div class="form-group">
                                                        <input type="email" name="email" class="form-style" placeholder="<?php echo t('auth.email'); ?>" required autocomplete="off">
                                                    </div>	
                                                    <div class="form-group mt-2">
                                                        <input type="password" name="password" class="form-style" placeholder="<?php echo t('auth.password'); ?>" required autocomplete="off">
                                                    </div>
                                                    <button type="submit" class="btn mt-4"><?php echo t('auth.signin_as'); ?> <?php echo t('auth.student'); ?></button>
                                                </form>
                                                
                                                <p class="mb-0 mt-4 text-center"><a href="reset_password.php" class="link"><?php echo t('auth.forgot'); ?></a></p>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Registration Card (Back) -->
                                    <div class="card-back">
                                        <div class="center-wrap">
                                            <div class="section text-center">
                                                <!-- Website Name in Sign Up Box -->
                                                <h3 class="mb-3 website-name-auth">
                                                    <?php echo t('app.name'); ?>
                                                </h3>
                                                <h4 class="mb-4 pb-3 signup-text-custom"><?php echo t('auth.signup'); ?></h4>
                                                
                                                <!-- Role Toggle for Registration -->
                                                <div class="role-toggle">
                                                    <button type="button" class="role-btn active" id="regDoctorBtn" onclick="showRegForm('doctor')"><?php echo t('auth.lecturer'); ?></button>
                                                    <button type="button" class="role-btn" id="regStudentBtn" onclick="showRegForm('student')"><?php echo t('auth.student'); ?></button>
                                                </div>
                                                
                                                <!-- Doctor Registration Form -->
                                                <form method="POST" action="auth.php" enctype="multipart/form-data" id="doctorRegForm">
                                                    <input type="hidden" name="action" value="doctor_register">
                                                    <div class="form-group">
                                                        <input type="text" name="name" class="form-style" placeholder="<?php echo t('auth.full_name'); ?>" required autocomplete="off">
                                                    </div>	
                                                    <div class="form-group mt-2">
                                                        <input type="email" name="email" class="form-style" placeholder="<?php echo t('auth.email'); ?>" required autocomplete="off">
                                                    </div>	
                                                    <div class="form-group mt-2">
                                                        <input type="password" name="password" class="form-style" placeholder="<?php echo t('auth.password'); ?>" required autocomplete="off" id="doctorPassword">
                                                    </div>
                                                    <div class="form-group mt-2">
                                                        <input type="password" name="confirm_password" class="form-style" placeholder="<?php echo t('auth.confirm_password'); ?>" required autocomplete="off" id="doctorConfirmPassword">
                                                    </div>
                                                    <div class="form-group mt-2">
                                                        <input type="text" name="officeno" class="form-style" placeholder="<?php echo t('auth.office_number'); ?>" required autocomplete="off">
                                                    </div>
                                                    <div class="form-group mt-2">
                                                        <select name="specialization" class="form-style" required>
                                                            <option value=""><?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? 'اختر القسم' : 'Select Department'; ?></option>
                                                            <option value="Computer Science"><?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? 'علوم الحاسوب' : 'Computer Science'; ?></option>
                                                            <option value="Software Engineering"><?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? 'هندسة البرمجيات' : 'Software Engineering'; ?></option>
                                                            <option value="Artificial Intelligence"><?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? 'الذكاء الاصطناعي' : 'Artificial Intelligence'; ?></option>
                                                            <option value="Cyber Security"><?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? 'الأمن السيبراني' : 'Cyber Security'; ?></option>
                                                        </select>
                                                    </div>
                                                    <div class="form-group mt-2">
                                                        <select name="gender" class="form-style" required>
                                                            <option value=""><?php echo t('auth.select_gender'); ?></option>
                                                            <option value="male"><?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? 'ذكر' : 'Male'; ?></option>
                                                            <option value="female"><?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? 'أنثى' : 'Female'; ?></option>
                                                        </select>
                                                    </div>
                                                    
                                                    <!-- Image Upload Section -->
                                                    <div class="image-upload-container">
                                                        <div class="image-upload-btn" onclick="document.getElementById('doctorPhoto').click()">
                                                            <i class="fas fa-camera"></i>
                                                            <span><?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? 'تحميل صورة الملف الشخصي' : 'Upload Profile Photo'; ?></span>
                                                        </div>
                                                        <input type="file" id="doctorPhoto" name="photo" accept="image/*" style="display: none;" onchange="handleImageUpload(this, 'doctor')">
                                                        
                                                        <div class="image-preview" id="doctorImagePreview">
                                                            <img id="doctorCroppedPreview" class="cropped-preview" alt="Profile Preview">
                                                        </div>
                                                        <input type="hidden" id="doctorCroppedImage" name="cropped_photo">
                                                    </div>
                                                    
                                                    <button type="submit" class="btn mt-4"><?php echo t('auth.create_doctor_account'); ?></button>
                                                </form>
                                                
                                                <!-- Student Registration Form -->
                                                <form method="POST" action="auth.php" enctype="multipart/form-data" id="studentRegForm" style="display: none;">
                                                    <input type="hidden" name="action" value="student_register">
                                                    <div class="form-group">
                                                        <input type="text" name="name" class="form-style" placeholder="<?php echo t('auth.full_name'); ?>" required autocomplete="off">
                                                    </div>	
                                                    <div class="form-group mt-2">
                                                        <input type="email" name="email" class="form-style" placeholder="<?php echo t('auth.email'); ?>" required autocomplete="off">
                                                    </div>	
                                                    <div class="form-group mt-2">
                                                        <input type="password" name="password" class="form-style" placeholder="<?php echo t('auth.password'); ?>" required autocomplete="off" id="studentPassword">
                                                    </div>
                                                    <div class="form-group mt-2">
                                                        <input type="password" name="confirm_password" class="form-style" placeholder="<?php echo t('auth.confirm_password'); ?>" required autocomplete="off" id="studentConfirmPassword">
                                                    </div>
                                                    <div class="form-group mt-2">
                                                        <input type="text" name="student_id" class="form-style" placeholder="<?php echo t('auth.student_id'); ?>" required autocomplete="off" pattern="[0-9]{1,10}" title="<?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? 'يجب أن يحتوي الرقم الجامعي على 10 أرقام على الأكثر' : 'Student ID must contain at most 10 digits'; ?>" inputmode="numeric">
                                                    </div>
                                                    <div class="form-group mt-2">
                                                        <select name="department" class="form-style" required>
                                                            <option value=""><?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? 'اختر القسم' : 'Select Department'; ?></option>
                                                            <option value="Computer Science"><?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? 'علوم الحاسوب' : 'Computer Science'; ?></option>
                                                            <option value="Software Engineering"><?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? 'هندسة البرمجيات' : 'Software Engineering'; ?></option>
                                                            <option value="Artificial Intelligence"><?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? 'الذكاء الاصطناعي' : 'Artificial Intelligence'; ?></option>
                                                            <option value="Cyber Security"><?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? 'الأمن السيبراني' : 'Cyber Security'; ?></option>
                                                        </select>
                                                    </div>
                                                    <div class="form-group mt-2">
                                                        <select name="gender" class="form-style" required>
                                                            <option value=""><?php echo t('auth.select_gender'); ?></option>
                                                            <option value="male"><?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? 'ذكر' : 'Male'; ?></option>
                                                            <option value="female"><?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? 'أنثى' : 'Female'; ?></option>
                                                        </select>
                                                    </div>
                                                    
                                                    <!-- Image Upload Section -->
                                                    <div class="image-upload-container">
                                                        <div class="image-upload-btn" onclick="document.getElementById('studentPhoto').click()">
                                                            <i class="fas fa-camera"></i>
                                                            <span><?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? 'تحميل صورة الملف الشخصي' : 'Upload Profile Photo'; ?></span>
                                                        </div>
                                                        <input type="file" id="studentPhoto" name="photo" accept="image/*" style="display: none;" onchange="handleImageUpload(this, 'student')">
                                                        
                                                        <div class="image-preview" id="studentImagePreview">
                                                            <img id="studentCroppedPreview" class="cropped-preview" alt="Profile Preview">
                                                        </div>
                                                        <input type="hidden" id="studentCroppedImage" name="cropped_photo">
                                                    </div>
                                                    
                                                    <button type="submit" class="btn mt-4"><?php echo t('auth.create_student_account'); ?></button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Form switching for login
        function showLoginForm(role) {
            document.getElementById('doctorLoginForm').style.display = role === 'doctor' ? 'block' : 'none';
            document.getElementById('studentLoginForm').style.display = role === 'student' ? 'block' : 'none';
            
            document.getElementById('loginDoctorBtn').classList.toggle('active', role === 'doctor');
            document.getElementById('loginStudentBtn').classList.toggle('active', role === 'student');
        }
        
        // Form switching for registration
        function showRegForm(role) {
            document.getElementById('doctorRegForm').style.display = role === 'doctor' ? 'block' : 'none';
            document.getElementById('studentRegForm').style.display = role === 'student' ? 'block' : 'none';
            
            document.getElementById('regDoctorBtn').classList.toggle('active', role === 'doctor');
            document.getElementById('regStudentBtn').classList.toggle('active', role === 'student');
        }
        
        // Simple image upload handler
        function handleImageUpload(input, role) {
            const file = input.files[0];
            if (!file) return;

            // Validate file type
            const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                alert('Please select a valid image file (JPEG, PNG, GIF, or WebP).');
                input.value = '';
                return;
            }

            // Validate file size (max 5MB)
            if (file.size > 5 * 1024 * 1024) {
                alert('Please select an image smaller than 5MB.');
                input.value = '';
                return;
            }

            // Show preview
            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = document.getElementById(role + 'CroppedPreview');
                if (preview) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
            };
            reader.readAsDataURL(file);
        }

        // Success message function
        function showSuccessMessage(message) {
            // Create success message element
            const successDiv = document.createElement('div');
            successDiv.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: #2ECC71;
                color: #ffffff;
                padding: 1rem 1.5rem;
                border-radius: 8px;
                box-shadow: 0 8px 24px rgba(46, 204, 113, 0.3);
                z-index: 10000;
                font-weight: 600;
                font-size: 1rem;
                display: flex;
                align-items: center;
                gap: 0.5rem;
                animation: slideInRight 0.3s ease;
                border: 1px solid #27AE60;
                min-width: 300px;
            `;
            successDiv.innerHTML = `
                <i class="fas fa-check-circle" style="font-size: 1.2rem;"></i> 
                <div>
                    <div style="font-weight: 600;">${message}</div>
                    <div style="font-size: 0.85rem; opacity: 0.9; margin-top: 2px;">You can now continue with registration</div>
                </div>
            `;
            
            // Add animation keyframes
            if (!document.getElementById('successAnimationStyle')) {
                const style = document.createElement('style');
                style.id = 'successAnimationStyle';
                style.textContent = `
                    @keyframes slideInRight {
                        from { transform: translateX(100%); opacity: 0; }
                        to { transform: translateX(0); opacity: 1; }
                    }
                    @keyframes slideOutRight {
                        from { transform: translateX(0); opacity: 1; }
                        to { transform: translateX(100%); opacity: 0; }
                    }
                `;
                document.head.appendChild(style);
            }
            
            document.body.appendChild(successDiv);
            
            // Remove after 4 seconds (longer for better visibility)
            setTimeout(() => {
                successDiv.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => {
                    if (successDiv.parentNode) {
                        successDiv.parentNode.removeChild(successDiv);
                    }
                }, 300);
            }, 4000);
        }

        // OTP input formatting
        const otpInput = document.querySelector('.otp-input');
        if (otpInput) {
            otpInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length > 6) {
                    value = value.substring(0, 6);
                }
                e.target.value = value;
            });
        }
        
        // Password validation functions
        function validatePasswordMatch(role) {
            const password = document.getElementById(role + 'Password');
            const confirmPassword = document.getElementById(role + 'ConfirmPassword');
            
            if (!password || !confirmPassword) return;
            
            const passwordValue = password.value;
            const confirmPasswordValue = confirmPassword.value;
            
            // Remove any existing validation messages
            const existingMessage = confirmPassword.parentNode.querySelector('.password-validation-message');
            if (existingMessage) {
                existingMessage.remove();
            }
            
            if (confirmPasswordValue && passwordValue !== confirmPasswordValue) {
                // Passwords don't match
                confirmPassword.style.borderColor = '#dc3545';
                confirmPassword.style.backgroundColor = 'rgba(220, 53, 69, 0.1)';
                
                // Add error message
                const errorMessage = document.createElement('div');
                errorMessage.className = 'password-validation-message';
                errorMessage.style.cssText = `
                    color: #dc3545;
                    font-size: 0.85rem;
                    margin-top: 0.25rem;
                    padding: 0.25rem 0.5rem;
                    background: rgba(220, 53, 69, 0.1);
                    border-radius: 4px;
                    border-left: 3px solid #dc3545;
                `;
                errorMessage.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Passwords do not match';
                confirmPassword.parentNode.appendChild(errorMessage);
                
                return false;
            } else if (confirmPasswordValue && passwordValue === confirmPasswordValue) {
                // Passwords match
                confirmPassword.style.borderColor = '#2ECC71';
                confirmPassword.style.backgroundColor = 'rgba(46, 204, 113, 0.1)';
                
                // Add success message
                const successMessage = document.createElement('div');
                successMessage.className = 'password-validation-message';
                successMessage.style.cssText = `
                    color: #2ECC71;
                    font-size: 0.85rem;
                    margin-top: 0.25rem;
                    padding: 0.25rem 0.5rem;
                    background: rgba(46, 204, 113, 0.1);
                    border-radius: 4px;
                    border-left: 3px solid #2ECC71;
                `;
                successMessage.innerHTML = '<i class="fas fa-check-circle"></i> Passwords match';
                confirmPassword.parentNode.appendChild(successMessage);
                
                return true;
            } else {
                // Reset to normal state
                confirmPassword.style.borderColor = '';
                confirmPassword.style.backgroundColor = '';
                return true;
            }
        }
        
        // Add form validation before submission
        function validateFormBeforeSubmit(role) {
            const isPasswordValid = validatePasswordMatch(role);
            if (!isPasswordValid) {
                // Show error alert
                const errorDiv = document.createElement('div');
                errorDiv.className = 'alert alert-danger';
                errorDiv.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    z-index: 10000;
                    min-width: 300px;
                    animation: slideInRight 0.3s ease;
                `;
                errorDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Please make sure passwords match before submitting.';
                document.body.appendChild(errorDiv);
                
                setTimeout(() => {
                    if (errorDiv.parentNode) {
                        errorDiv.parentNode.removeChild(errorDiv);
                    }
                }, 3000);
                
                return false;
            }
            return true;
        }

        // Initialize forms
        document.addEventListener('DOMContentLoaded', function() {
            showLoginForm('doctor');
            showRegForm('doctor');
            
            // Add event listeners for password validation
            const doctorPassword = document.getElementById('doctorPassword');
            const doctorConfirmPassword = document.getElementById('doctorConfirmPassword');
            const studentPassword = document.getElementById('studentPassword');
            const studentConfirmPassword = document.getElementById('studentConfirmPassword');
            
            if (doctorPassword && doctorConfirmPassword) {
                doctorPassword.addEventListener('input', () => validatePasswordMatch('doctor'));
                doctorConfirmPassword.addEventListener('input', () => validatePasswordMatch('doctor'));
            }
            
            if (studentPassword && studentConfirmPassword) {
                studentPassword.addEventListener('input', () => validatePasswordMatch('student'));
                studentConfirmPassword.addEventListener('input', () => validatePasswordMatch('student'));
            }
            
            // Add student ID validation - only allow numbers
            const studentIdInputs = document.querySelectorAll('input[name="student_id"]');
            studentIdInputs.forEach(input => {
                input.addEventListener('input', function(e) {
                    // Remove any non-numeric characters
                    this.value = this.value.replace(/[^0-9]/g, '');
                });
                
                input.addEventListener('blur', function(e) {
                    // Validate minimum length on blur
                    if (this.value.length > 0 && this.value.length < 10) {
                        this.style.borderColor = '#dc3545';
                        this.style.backgroundColor = 'rgba(220, 53, 69, 0.1)';
                    } else if (this.value.length >= 10) {
                        this.style.borderColor = '#2ECC71';
                        this.style.backgroundColor = 'rgba(46, 204, 113, 0.1)';
                    }
                });
            });
            
            // Add form submission validation
            const doctorForm = document.getElementById('doctorRegForm');
            const studentForm = document.getElementById('studentRegForm');
            
            if (doctorForm) {
                doctorForm.addEventListener('submit', function(e) {
                    if (!validateFormBeforeSubmit('doctor')) {
                        e.preventDefault();
                    }
                });
            }
            
            if (studentForm) {
                studentForm.addEventListener('submit', function(e) {
                    if (!validateFormBeforeSubmit('student')) {
                        e.preventDefault();
                    }
                });
            }
        });

        // Initialize theme manager if available
        document.addEventListener('DOMContentLoaded', function() {
            if (window.themeManager) {
                window.themeManager.initTheme();
            }
            
            // OTP Input handling
            const otpInput = document.getElementById('otpInput');
            if (otpInput) {
                // Auto-focus the OTP input
                otpInput.focus();
                
                // Only allow digits
                otpInput.addEventListener('input', function(e) {
                    this.value = this.value.replace(/[^0-9]/g, '');
                });
                
                // Auto-submit when 6 digits are entered
                otpInput.addEventListener('input', function(e) {
                    if (this.value.length === 6) {
                        // Optionally auto-submit
                        // document.getElementById('otpForm').submit();
                    }
                });
            }
        });

        // Theme System
        (function() {
            const root = document.documentElement;
            const THEME_KEY = 'site-theme';

            function applyTheme(name, setUserFlag = false) {
                if (name === 'dark') {
                    root.setAttribute('data-theme', 'dark');
                } else {
                    root.removeAttribute('data-theme');
                }
                if (setUserFlag) {
                    root.setAttribute('data-user-theme', 'true');
                }
            }

            function initTheme() {
                const saved = localStorage.getItem(THEME_KEY);
                if (saved === 'dark' || saved === 'light') {
                    applyTheme(saved, true);
                    return;
                }
                const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                applyTheme(prefersDark ? 'dark' : 'light', false);
            }

            window.toggleTheme = function() {
                const isDark = root.getAttribute('data-theme') === 'dark';
                const next = isDark ? 'light' : 'dark';
                applyTheme(next, true);
                localStorage.setItem(THEME_KEY, next);
            };

            initTheme();

            if (window.matchMedia) {
                const mq = window.matchMedia('(prefers-color-scheme: dark)');
                const listener = function(e) {
                    if (!root.hasAttribute('data-user-theme')) {
                        applyTheme(e.matches ? 'dark' : 'light', false);
                    }
                };
                if (mq.addEventListener) {
                    mq.addEventListener('change', listener);
                } else if (mq.addListener) {
                    mq.addListener(listener);
                }
            }
        })();
    </script>

</body>
</html>
