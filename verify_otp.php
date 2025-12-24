<?php
session_start();
require_once __DIR__ . '/models/Otp.php';
require_once __DIR__ . '/models/Doctor.php';
require_once __DIR__ . '/models/Student.php';

$error = '';
$success = '';
$email = $_SESSION['pending_email'] ?? '';
$next = $_SESSION['pending_next'] ?? 'index.php';
$purpose = isset($_GET['purpose']) && $_GET['purpose'] === 'reset' ? 'reset' : 'register';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    $email = trim($_POST['email'] ?? $email);
    if ($email === '' || $code === '') {
        $error = 'Please enter the code.';
    } else {
        $otp = new Otp();
        if ($otp->verifyCode($email, $code, $purpose)) {
            $success = 'Verified successfully.';
            
            // If this is a registration OTP, redirect to complete registration
            if ($purpose === 'register' && isset($_SESSION['pending_registration'])) {
                unset($_SESSION['pending_email']);
                header('Location: complete_registration.php');
                exit();
            } else {
                // For other purposes, use the original redirect
                unset($_SESSION['pending_email'], $_SESSION['pending_next']);
                header('Location: ' . $next);
                exit();
            }
        } else {
            $error = 'Invalid or expired code.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - ZU SmartCampus Suite</title>
    <link rel="icon" type="image/jpeg" href="assets/website icon/light mode.jpeg">
    <link rel="apple-touch-icon" href="assets/website icon/light mode.jpeg">
    <?php include __DIR__ . '/ui_toggles.php'; ?>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #333;
        }

        .container {
            max-width: 500px;
            width: 100%;
            padding: 20px;
        }

        .card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h2 {
            margin: 0;
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .header p {
            margin: 10px 0 0;
            color: #666;
            font-size: 1rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }

        .form-group input {
            width: 100%;
            padding: 1rem 1.5rem;
            border: 2px solid rgba(102, 126, 234, 0.2);
            border-radius: 15px;
            outline: none;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
            box-sizing: border-box;
        }

        .form-group input:focus {
            border-color: #667eea;
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.3);
            transform: translateY(-2px);
        }

        .otp-input {
            text-align: center;
            font-size: 1.5rem;
            font-weight: 600;
            letter-spacing: 0.5rem;
            font-family: monospace;
        }

        .btn {
            width: 100%;
            padding: 1.2rem;
            border: none;
            border-radius: 15px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            font-weight: 600;
            font-size: 1.1rem;
            font-family: 'Poppins', sans-serif;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .msg {
            margin: 1rem 0;
            padding: 1rem;
            border-radius: 12px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .err {
            background: rgba(231, 76, 60, 0.1);
            color: #e74c3c;
            border: 1px solid rgba(231, 76, 60, 0.3);
        }

        .ok {
            background: rgba(46, 204, 113, 0.1);
            color: #27ae60;
            border: 1px solid rgba(46, 204, 113, 0.3);
        }

        .info {
            background: rgba(52, 152, 219, 0.1);
            color: #3498db;
            border: 1px solid rgba(52, 152, 219, 0.3);
        }

        .resend-section {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
        }

        .resend-btn {
            background: none;
            border: none;
            color: #667eea;
            font-weight: 600;
            cursor: pointer;
            text-decoration: underline;
            font-size: 0.9rem;
            transition: color 0.3s ease;
        }

        .resend-btn:hover {
            color: #5a6fd8;
        }

        .resend-btn:disabled {
            color: #ccc;
            cursor: not-allowed;
            text-decoration: none;
        }

        .timer {
            font-size: 0.9rem;
            color: #666;
            margin-top: 10px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: white;
            text-decoration: none;
            font-weight: 600;
            margin-bottom: 20px;
            padding: 10px 15px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 25px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s ease;
        }

        .back-link:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            
            .card {
                padding: 30px 20px;
            }
            
            .header h2 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="auth.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Login
        </a>
        
        <div class="card">
            <div class="header">
                <h2><i class="fas fa-shield-alt"></i> Verify Your Account</h2>
                <p>We've sent a 6-digit verification code to your email address</p>
            </div>
            
            <?php if($error): ?>
                <div class="msg err">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="msg ok">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <div class="msg info">
                <i class="fas fa-info-circle"></i>
                Check your email inbox and spam folder for the verification code
            </div>
            
            <form method="post" id="otpForm">
                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i> Email Address
                    </label>
                    <input type="email" 
                           id="email" 
                           name="email" 
                           placeholder="Enter your email address" 
                           value="<?php echo htmlspecialchars($email); ?>" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="code">
                        <i class="fas fa-key"></i> Verification Code
                    </label>
                    <input type="text" 
                           id="code" 
                           name="code" 
                           placeholder="000000" 
                           maxlength="6" 
                           class="otp-input"
                           pattern="[0-9]{6}"
                           title="Please enter a 6-digit code"
                           required
                           autocomplete="one-time-code">
                </div>
                
                <button class="btn" type="submit" id="verifyBtn">
                    <i class="fas fa-check"></i>
                    Verify Code
                </button>
            </form>
            
            <div class="resend-section">
                <p>Didn't receive the code?</p>
                <button type="button" class="resend-btn" id="resendBtn" onclick="resendOTP()">
                    <i class="fas fa-redo"></i> Resend Code
                </button>
                <div class="timer" id="timer"></div>
            </div>
        </div>
    </div>

    <script>
        let resendTimer = 0;
        let timerInterval;

        document.addEventListener('DOMContentLoaded', function() {
            // Auto-focus on code input if email is already filled
            const emailInput = document.getElementById('email');
            const codeInput = document.getElementById('code');
            
            if (emailInput.value.trim() !== '') {
                codeInput.focus();
            } else {
                emailInput.focus();
            }
            
            // Format OTP input
            codeInput.addEventListener('input', function(e) {
                // Only allow numbers
                this.value = this.value.replace(/[^0-9]/g, '');
                
                // Auto-submit when 6 digits are entered
                if (this.value.length === 6) {
                    document.getElementById('otpForm').submit();
                }
            });
            
            // Start resend timer
            startResendTimer(120); // 2 minutes
        });

        function startResendTimer(seconds) {
            resendTimer = seconds;
            const resendBtn = document.getElementById('resendBtn');
            const timerDiv = document.getElementById('timer');
            
            resendBtn.disabled = true;
            
            timerInterval = setInterval(function() {
                if (resendTimer <= 0) {
                    clearInterval(timerInterval);
                    resendBtn.disabled = false;
                    timerDiv.textContent = '';
                    resendBtn.innerHTML = '<i class="fas fa-redo"></i> Resend Code';
                } else {
                    const minutes = Math.floor(resendTimer / 60);
                    const seconds = resendTimer % 60;
                    timerDiv.textContent = `Resend available in ${minutes}:${seconds.toString().padStart(2, '0')}`;
                    resendTimer--;
                }
            }, 1000);
        }

        function resendOTP() {
            const email = document.getElementById('email').value.trim();
            const resendBtn = document.getElementById('resendBtn');
            
            if (!email) {
                alert('Please enter your email address first.');
                return;
            }
            
            resendBtn.disabled = true;
            resendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
            
            // Create form data
            const formData = new FormData();
            formData.append('action', 'resend_otp');
            formData.append('email', email);
            formData.append('purpose', '<?php echo $purpose; ?>');
            
            fetch('otp_api.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage('New verification code sent to your email!', 'ok');
                    startResendTimer(120); // 2 minutes
                } else {
                    showMessage(data.message || 'Failed to resend code. Please try again.', 'err');
                    resendBtn.disabled = false;
                    resendBtn.innerHTML = '<i class="fas fa-redo"></i> Resend Code';
                }
            })
            .catch(error => {
                console.error('Resend error:', error);
                showMessage('Network error. Please check your connection and try again.', 'err');
                resendBtn.disabled = false;
                resendBtn.innerHTML = '<i class="fas fa-redo"></i> Resend Code';
            });
        }

        function showMessage(text, type) {
            // Remove existing messages
            const existingMessages = document.querySelectorAll('.msg.dynamic');
            existingMessages.forEach(msg => msg.remove());
            
            // Create new message
            const messageDiv = document.createElement('div');
            messageDiv.className = `msg ${type} dynamic`;
            messageDiv.innerHTML = `
                <i class="fas fa-${type === 'ok' ? 'check-circle' : 'exclamation-triangle'}"></i>
                ${text}
            `;
            
            // Insert after header
            const header = document.querySelector('.header');
            header.insertAdjacentElement('afterend', messageDiv);
            
            // Auto-remove after 5 seconds
            setTimeout(() => {
                if (messageDiv.parentNode) {
                    messageDiv.remove();
                }
            }, 5000);
        }

        // Prevent form submission if code is not 6 digits
        document.getElementById('otpForm').addEventListener('submit', function(e) {
            const code = document.getElementById('code').value.trim();
            if (code.length !== 6) {
                e.preventDefault();
                showMessage('Please enter a complete 6-digit verification code.', 'err');
            }
        });
    </script>
</body>
</html>


