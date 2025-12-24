<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class EmailService {
    private $conn;
    private $settings;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->loadSettings();
    }
    
    private function loadSettings() {
        try {
            $stmt = $this->conn->query("SELECT setting_key, setting_value FROM email_settings");
            $this->settings = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $this->settings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (PDOException $e) {
            error_log('EmailService loadSettings error: ' . $e->getMessage());
            // Default settings if table doesn't exist
            $this->settings = [
                'smtp_host' => 'smtp.gmail.com',
                'smtp_port' => '587',
                'smtp_encryption' => 'tls',
                'from_email' => 'noreply@zu.edu.jo',
                'from_name' => 'ZU SmartCampus Suite',
                'email_enabled' => '1'
            ];
        }
    }
    
    public function sendOTP($email, $otpCode, $purpose = 'register') {
        if (!$this->isEmailEnabled()) {
            error_log('Email service is disabled');
            return ['sent' => false, 'reason' => 'disabled'];
        }
        
        $subject = $this->getOTPSubject($purpose);
        $message = $this->getOTPMessage($otpCode, $purpose);
        
        return $this->sendEmail($email, $subject, $message, 'otp');
    }
    
    public function sendWelcomeEmail($email, $name, $userType = 'student') {
        if (!$this->isEmailEnabled()) {
            return false;
        }
        
        $subject = "Welcome to ZU SmartCampus Suite!";
        $message = $this->getWelcomeMessage($name, $userType);
        
        return $this->sendEmail($email, $subject, $message, 'welcome');
    }
    
    public function sendPasswordResetEmail($email, $resetLink) {
        if (!$this->isEmailEnabled()) {
            return false;
        }
        
        $subject = "Password Reset - ZU SmartCampus Suite";
        $message = $this->getPasswordResetMessage($resetLink);
        
        return $this->sendEmail($email, $subject, $message, 'reset');
    }
    
    private function sendEmail($to, $subject, $message, $type = 'notification') {
        // Log email attempt
        $logId = $this->logEmail($to, $subject, $type);
        
        try {
            // Check if we're in development mode (no SMTP configured)
            if ($this->isDevMode()) {
                error_log("📧 [DEV MODE] Email to: $to | Subject: $subject");
                error_log("⚠️ SMTP not configured. Please add smtp_username and smtp_password to email_settings table.");
                $this->updateEmailLog($logId, 'dev_mode', 'Development mode - SMTP not configured');
                return ['sent' => false, 'reason' => 'dev_mode'];
            }
            
            // Use PHPMailer for SMTP email sending
            $mail = new PHPMailer(true);
            
            // Server settings
            $mail->isSMTP();
            $mail->Host       = $this->settings['smtp_host'] ?? 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = $this->settings['smtp_username'];
            $mail->Password   = $this->settings['smtp_password'];
            
            // Enhanced encryption handling for better Outlook compatibility
            $encryption = $this->settings['smtp_encryption'] ?? 'tls';
            if ($encryption === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } else {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            }
            
            $mail->Port       = (int)($this->settings['smtp_port'] ?? 587);
            
            // Outlook-specific optimizations
            if (strpos($mail->Host, 'outlook') !== false || strpos($mail->Host, 'office365') !== false) {
                $mail->SMTPOptions = array(
                    'ssl' => array(
                        'verify_peer' => false,
                        'verify_peer_name' => false,
                        'allow_self_signed' => true
                    )
                );
                // Set longer timeout for Outlook servers
                $mail->Timeout = 60;
                $mail->SMTPKeepAlive = true;
            }
            
            // Enable verbose debug output (optional - can be disabled in production)
            $mail->SMTPDebug  = 0; // 0 = off, 1 = client, 2 = client and server
            
            // Recipients
            $fromEmail = $this->settings['from_email'] ?? 'noreply@zu.edu.jo';
            $fromName = $this->settings['from_name'] ?? 'ZU SmartCampus Suite';
            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress($to);
            
            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $message;
            $mail->AltBody = strip_tags($message);
            
            // Send email
            $mail->send();
            
            $this->updateEmailLog($logId, 'sent');
            error_log("✅ Email sent successfully to: $to");
            return ['sent' => true];
            
        } catch (Exception $e) {
            $errorMsg = $e->getMessage();
            error_log("❌ Email sending error: " . $errorMsg);
            $this->updateEmailLog($logId, 'failed', $errorMsg);
            return ['sent' => false, 'reason' => 'error', 'error' => $errorMsg];
        }
    }
    
    private function isDevMode() {
        // Check if we're on localhost
        $isLocalhost = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1', '::1']);
        // Check if SMTP is configured
        $smtpConfigured = !empty($this->settings['smtp_username']) && !empty($this->settings['smtp_password']);
        
        return $isLocalhost && !$smtpConfigured;
    }
    
    private function buildHeaders() {
        $fromEmail = $this->settings['from_email'] ?? 'noreply@zu.edu.jo';
        $fromName = $this->settings['from_name'] ?? 'ZU SmartCampus Suite';
        
        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $fromName . ' <' . $fromEmail . '>',
            'Reply-To: ' . $fromEmail,
            'X-Mailer: ZU SmartCampus Suite',
            'X-Priority: 1',
            'Importance: High'
        ];
        
        return implode("\r\n", $headers);
    }
    
    private function getOTPSubject($purpose) {
        switch ($purpose) {
            case 'register':
                return 'Verify Your ZU SmartCampus Account';
            case 'reset':
                return 'Password Reset Verification - ZU SmartCampus';
            case 'login':
                return 'Login Verification - ZU SmartCampus';
            default:
                return 'Verification Code - ZU SmartCampus Suite';
        }
    }
    
    private function getOTPMessage($otpCode, $purpose) {
        $purposeText = [
            'register' => 'complete your account registration',
            'reset' => 'reset your password',
            'login' => 'verify your login',
            'verify' => 'verify your identity'
        ];
        
        $action = $purposeText[$purpose] ?? 'verify your account';
        
        return $this->getEmailTemplate([
            'title' => 'Verification Code',
            'greeting' => 'Hello!',
            'main_message' => "Your verification code to {$action} is:",
            'otp_code' => $otpCode,
            'instructions' => 'Enter this code in the verification form to continue. This code will expire in 10 minutes.',
            'security_note' => 'If you didn\'t request this code, please ignore this email or contact support if you have concerns.',
            'footer' => 'This is an automated message from ZU SmartCampus Suite. Please do not reply to this email.'
        ]);
    }
    
    private function getWelcomeMessage($name, $userType) {
        $features = $userType === 'doctor' ? 
            'manage your availability, handle student chat requests, set your schedule, and use IoT device integration' :
            'chat with doctors, share books with other students, find campus bus routes, and access academic resources';
            
        return $this->getEmailTemplate([
            'title' => 'Welcome to ZU SmartCampus Suite!',
            'greeting' => "Welcome, {$name}!",
            'main_message' => "Your account has been successfully created. You can now access all the features of ZU SmartCampus Suite.",
            'features' => "As a {$userType}, you can: {$features}.",
            'cta_text' => 'Get Started',
            'cta_link' => 'http://localhost/php project/index.php',
            'footer' => 'Thank you for joining ZU SmartCampus Suite. We\'re here to enhance your university experience!'
        ]);
    }
    
    private function getPasswordResetMessage($resetLink) {
        return $this->getEmailTemplate([
            'title' => 'Password Reset Request',
            'greeting' => 'Hello!',
            'main_message' => 'You have requested to reset your password for your ZU SmartCampus Suite account.',
            'instructions' => 'Click the button below to reset your password. This link will expire in 1 hour.',
            'cta_text' => 'Reset Password',
            'cta_link' => $resetLink,
            'security_note' => 'If you didn\'t request this password reset, please ignore this email. Your password will remain unchanged.',
            'footer' => 'For security reasons, this link will expire in 1 hour.'
        ]);
    }
    
    private function getEmailTemplate($data) {
        $otpCode = $data['otp_code'] ?? '';
        $ctaButton = '';
        
        if (isset($data['cta_link']) && isset($data['cta_text'])) {
            $ctaButton = "
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='{$data['cta_link']}' style='
                        display: inline-block;
                        padding: 15px 30px;
                        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                        color: white;
                        text-decoration: none;
                        border-radius: 25px;
                        font-weight: 600;
                        font-size: 16px;
                        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
                    '>{$data['cta_text']}</a>
                </div>";
        }
        
        $otpDisplay = $otpCode ? "
            <div style='
                text-align: center;
                margin: 30px 0;
                padding: 20px;
                background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
                border-radius: 15px;
                border: 2px dashed #667eea;
            '>
                <div style='
                    font-size: 36px;
                    font-weight: 700;
                    color: #667eea;
                    letter-spacing: 8px;
                    font-family: monospace;
                    margin: 10px 0;
                '>{$otpCode}</div>
                <div style='color: #666; font-size: 14px; margin-top: 10px;'>
                    Enter this 6-digit code
                </div>
            </div>" : '';
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>{$data['title']}</title>
        </head>
        <body style='
            margin: 0;
            padding: 0;
            font-family: \"Poppins\", Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        '>
            <div style='
                max-width: 600px;
                margin: 0 auto;
                padding: 40px 20px;
            '>
                <!-- Header -->
                <div style='
                    text-align: center;
                    margin-bottom: 30px;
                '>
                    <div style='
                        background: rgba(255, 255, 255, 0.1);
                        backdrop-filter: blur(10px);
                        border-radius: 20px;
                        padding: 20px;
                        border: 1px solid rgba(255, 255, 255, 0.2);
                    '>
                        <h1 style='
                            color: white;
                            margin: 0;
                            font-size: 28px;
                            font-weight: 700;
                            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
                        '>
                            <span style='font-size: 32px; margin-right: 10px;'>🎓</span>
                            ZU SmartCampus Suite
                        </h1>
                    </div>
                </div>
                
                <!-- Main Content -->
                <div style='
                    background: rgba(255, 255, 255, 0.95);
                    border-radius: 20px;
                    padding: 40px;
                    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
                    backdrop-filter: blur(10px);
                    border: 1px solid rgba(255, 255, 255, 0.2);
                '>
                    <h2 style='
                        color: #2c3e50;
                        margin: 0 0 20px 0;
                        font-size: 24px;
                        font-weight: 600;
                    '>{$data['title']}</h2>
                    
                    <p style='
                        color: #2c3e50;
                        font-size: 16px;
                        line-height: 1.6;
                        margin: 0 0 20px 0;
                    '>{$data['greeting']}</p>
                    
                    <p style='
                        color: #2c3e50;
                        font-size: 16px;
                        line-height: 1.6;
                        margin: 0 0 20px 0;
                    '>{$data['main_message']}</p>
                    
                    {$otpDisplay}
                    {$ctaButton}
                    
                    " . (isset($data['features']) ? "
                    <div style='
                        background: #f8f9fa;
                        border-radius: 10px;
                        padding: 20px;
                        margin: 20px 0;
                        border-left: 4px solid #667eea;
                    '>
                        <p style='
                            color: #2c3e50;
                            font-size: 14px;
                            line-height: 1.6;
                            margin: 0;
                        '>{$data['features']}</p>
                    </div>" : "") . "
                    
                    " . (isset($data['instructions']) ? "
                    <p style='
                        color: #666;
                        font-size: 14px;
                        line-height: 1.6;
                        margin: 20px 0;
                    '>{$data['instructions']}</p>" : "") . "
                    
                    " . (isset($data['security_note']) ? "
                    <div style='
                        background: #fff3cd;
                        border: 1px solid #ffeaa7;
                        border-radius: 10px;
                        padding: 15px;
                        margin: 20px 0;
                    '>
                        <p style='
                            color: #856404;
                            font-size: 14px;
                            line-height: 1.6;
                            margin: 0;
                        '>
                            <strong>🔒 Security Note:</strong> {$data['security_note']}
                        </p>
                    </div>" : "") . "
                </div>
                
                <!-- Footer -->
                <div style='
                    text-align: center;
                    margin-top: 30px;
                    padding: 20px;
                    background: rgba(255, 255, 255, 0.1);
                    border-radius: 15px;
                    backdrop-filter: blur(10px);
                    border: 1px solid rgba(255, 255, 255, 0.2);
                '>
                    <p style='
                        color: rgba(255, 255, 255, 0.9);
                        font-size: 12px;
                        line-height: 1.6;
                        margin: 0;
                    '>{$data['footer']}</p>
                    
                    <div style='margin-top: 15px;'>
                        <p style='
                            color: rgba(255, 255, 255, 0.7);
                            font-size: 11px;
                            margin: 0;
                        '>
                            © " . date('Y') . " ZU SmartCampus Suite - Zarqa University<br>
                            Developed by Ahmad Ameen Alkouz
                        </p>
                    </div>
                </div>
            </div>
        </body>
        </html>";
    }
    
    private function logEmail($to, $subject, $type) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO email_logs (to_email, subject, message_type, status) 
                VALUES (?, ?, ?, 'pending')
            ");
            $stmt->execute([$to, $subject, $type]);
            return $this->conn->lastInsertId();
        } catch (PDOException $e) {
            error_log('Email logging error: ' . $e->getMessage());
            return null;
        }
    }
    
    private function updateEmailLog($logId, $status, $errorMessage = null) {
        if (!$logId) return;
        
        try {
            $stmt = $this->conn->prepare("
                UPDATE email_logs 
                SET status = ?, error_message = ?, sent_at = ? 
                WHERE id = ?
            ");
            $sentAt = $status === 'sent' ? date('Y-m-d H:i:s') : null;
            $stmt->execute([$status, $errorMessage, $sentAt, $logId]);
        } catch (PDOException $e) {
            error_log('Email log update error: ' . $e->getMessage());
        }
    }
    
    private function isEmailEnabled() {
        return ($this->settings['email_enabled'] ?? '1') === '1';
    }
    
    public function getSetting($key, $default = null) {
        return $this->settings[$key] ?? $default;
    }
    
    public function updateSetting($key, $value) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO email_settings (setting_key, setting_value) 
                VALUES (?, ?) 
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
            ");
            $stmt->execute([$key, $value]);
            $this->settings[$key] = $value;
            return true;
        } catch (PDOException $e) {
            error_log('Email setting update error: ' . $e->getMessage());
            return false;
        }
    }
}
?>
