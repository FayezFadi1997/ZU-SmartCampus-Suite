<?php
session_start();
require_once 'models/Doctor.php';
require_once 'models/Student.php';
require_once 'models/Validator.php';
require_once 'models/Otp.php';
require_once __DIR__ . '/i18n.php';

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email'] ?? '');
    $user_type = $_POST['user_type'] ?? '';

    $validator = new Validator();
    
    // Validate inputs
    if (!$validator->validateEmail($email)) {
        $error = $validator->getErrors()['email'];
    } else {
        // Check if email exists in the selected user type
        if ($user_type === 'doctor') {
            $doctorModel = new Doctor();
            $userExists = $doctorModel->getDoctorByEmail($email);
        } else {
            $studentModel = new Student();
            $userExists = $studentModel->getStudentByEmail($email);
        }
        
        if (!$userExists) {
            $error = t('reset.no_account_found');
        } else {
            // Generate and send OTP first
            $otp = new Otp();
            $otp->generateCode($email, 'reset');
            $_SESSION['pending_email'] = $email;
            $_SESSION['pending_user_type'] = $user_type;
            $_SESSION['pending_next'] = 'reset_password_apply.php';
            header('Location: verify_otp.php?purpose=reset');
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $_SESSION['lang'] ?? 'en'; ?>"<?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? ' dir="rtl"' : ''; ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('app.name'); ?> - <?php echo t('reset.title'); ?></title>
    <link rel="icon" type="image/jpeg" href="assets/website icon/light mode.jpeg">
    <link rel="apple-touch-icon" href="assets/website icon/light mode.jpeg">
    <?php include __DIR__ . '/ui_toggles.php'; ?>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .reset-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('https://via.placeholder.com/1920x1080');
            background-size: cover;
            background-position: center;
            padding: 2rem;
        }
        
        .reset-form {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 500px;
        }
        
        .reset-form h2 {
            text-align: center;
            color: #1a237e;
            margin-bottom: 2rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
        }
        
        .form-group input {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .submit-button {
            width: 100%;
            padding: 1rem;
            background-color: #1a237e;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1rem;
            transition: background-color 0.3s ease;
        }
        
        .submit-button:hover {
            background-color: #0d1642;
        }
        
        .error-message {
            color: red;
            text-align: center;
            margin-bottom: 1rem;
        }
        
        .success-message {
            color: green;
            text-align: center;
            margin-bottom: 1rem;
        }
        
        .user-type-selector {
            display: flex;
            justify-content: center;
            margin-bottom: 1.5rem;
            gap: 1rem;
        }
        
        .user-type-selector label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <form class="reset-form" method="POST" action="">
            <h2><i class="fas fa-envelope"></i> <?php echo t('reset.title'); ?></h2>
            <p style="text-align: center; color: #666; margin-bottom: 2rem;"><?php echo t('reset.subtitle'); ?></p>
            
            <?php if($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <div class="user-type-selector">
                <label>
                    <input type="radio" name="user_type" value="doctor" checked>
                    <img src="assets/avatars/male-avatar.svg" alt="Lecturer" style="width:20px;height:20px;vertical-align:-4px;"> <?php echo t('auth.lecturer'); ?>
                </label>
                <label>
                    <input type="radio" name="user_type" value="student">
                    <i class="fas fa-user-graduate"></i> <?php echo t('auth.student'); ?>
                </label>
            </div>
            
            <div class="form-group">
                <label for="email"><i class="fas fa-envelope"></i> <?php echo t('auth.email'); ?></label>
                <input type="email" id="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" placeholder="<?php echo t('reset.email_placeholder'); ?>">
            </div>
            
            <button type="submit" class="submit-button">
                <i class="fas fa-paper-plane"></i> <?php echo t('reset.send_code'); ?>
            </button>
            
            <div style="text-align: center; margin-top: 1rem;">
                <a href="auth.php" style="color: #1a237e; text-decoration: none;">
                    <i class="fas fa-arrow-left"></i> <?php echo t('reset.back_to_login'); ?>
                </a>
            </div>
        </form>
    </div>
    
    <script>
        // Toggle password visibility
        document.querySelectorAll('input[type="password"]').forEach(input => {
            const toggle = document.createElement('i');
            toggle.className = 'fas fa-eye toggle-password';
            toggle.style.position = 'absolute';
            toggle.style.right = '10px';
            toggle.style.top = '50%';
            toggle.style.transform = 'translateY(-50%)';
            toggle.style.cursor = 'pointer';
            toggle.style.color = '#666';
            
            input.parentElement.style.position = 'relative';
            input.parentElement.appendChild(toggle);
            
            toggle.addEventListener('click', () => {
                input.type = input.type === 'password' ? 'text' : 'password';
                toggle.className = `fas fa-${input.type === 'password' ? 'eye' : 'eye-slash'} toggle-password`;
            });
        });
    </script>
</body>
</html> 