<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/EmailService.php';

class Otp {
    private $conn;
    private $emailService;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->emailService = new EmailService();
    }

    public function generateCode(string $email, string $purpose = 'register', int $ttlMinutes = 10, int $maxAttempts = 5) {
        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiry = date('Y-m-d H:i:s', time() + ($ttlMinutes * 60));
        
        try {
            // Ensure only one active OTP per email+purpose
            $del = $this->conn->prepare("DELETE FROM otps WHERE email = :email AND purpose = :purpose AND consumed_at IS NULL");
            $del->bindParam(':email', $email);
            $del->bindParam(':purpose', $purpose);
            $del->execute();

            $ins = $this->conn->prepare("INSERT INTO otps (email, code, purpose, attempts, max_attempts, expires_at, ip, user_agent) VALUES (:email, :code, :purpose, 0, :max_attempts, :expires_at, :ip, :ua)");
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
            $ins->bindParam(':email', $email);
            $ins->bindParam(':code', $code);
            $ins->bindParam(':purpose', $purpose);
            $ins->bindParam(':max_attempts', $maxAttempts, PDO::PARAM_INT);
            $ins->bindParam(':expires_at', $expiry);
            $ins->bindParam(':ip', $ip);
            $ins->bindParam(':ua', $ua);
            $ins->execute();
            
            // Try to send OTP via email
            $emailResult = ['sent' => false, 'reason' => 'unknown'];
            try {
                $emailResult = $this->emailService->sendOTP($email, $code, $purpose);
                if (!$emailResult['sent']) {
                    error_log("⚠️ Email not sent - OTP CODE for $email: $code (Purpose: $purpose) - Reason: " . ($emailResult['reason'] ?? 'unknown'));
                }
            } catch (Exception $e) {
                // Email service failed, log OTP for development
                error_log("⚠️ Email service error - OTP CODE for $email: $code (Purpose: $purpose)");
                error_log("Email error: " . $e->getMessage());
                $emailResult = ['sent' => false, 'reason' => 'exception', 'error' => $e->getMessage()];
            }
            
            return ['code' => $code, 'email_sent' => $emailResult['sent'], 'email_reason' => $emailResult['reason'] ?? 'unknown'];
        } catch (PDOException $e) {
            error_log('OTP generateCode error: ' . $e->getMessage());
            return false;
        }
    }

    public function verifyCode(string $email, string $code, string $purpose = 'register') {
        try {
            $code = trim($code);
            
            $sel = $this->conn->prepare("SELECT * FROM otps WHERE email = :email AND purpose = :purpose AND consumed_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1");
            $sel->bindParam(':email', $email);
            $sel->bindParam(':purpose', $purpose);
            $sel->execute();
            $row = $sel->fetch(PDO::FETCH_ASSOC);
            
            if (!$row) {
                return false;
            }

            if ($row['attempts'] >= $row['max_attempts']) {
                $lock = $this->conn->prepare("UPDATE otps SET consumed_at = NOW() WHERE id = :id");
                $lock->bindParam(':id', $row['id'], PDO::PARAM_INT);
                $lock->execute();
                return false;
            }

            if (hash_equals($row['code'], $code)) {
                $cons = $this->conn->prepare("UPDATE otps SET consumed_at = NOW() WHERE id = :id");
                $cons->bindParam(':id', $row['id'], PDO::PARAM_INT);
                $cons->execute();
                return true;
            }
            
            $inc = $this->conn->prepare("UPDATE otps SET attempts = attempts + 1 WHERE id = :id");
            $inc->bindParam(':id', $row['id'], PDO::PARAM_INT);
            $inc->execute();
            return false;
        } catch (PDOException $e) {
            error_log('OTP verifyCode error: ' . $e->getMessage());
            return false;
        }
    }
    
    public function generateAndSendOTP(string $email, string $purpose = 'register', int $ttlMinutes = 30) {
        $result = $this->generateCode($email, $purpose, $ttlMinutes);
        if ($result && isset($result['code'])) {
            $response = [
                'success' => true,
                'expires_in_minutes' => $ttlMinutes
            ];
            
            // If email was sent successfully
            if ($result['email_sent']) {
                $response['message'] = 'OTP sent successfully to your email address.';
            } else {
                // Email failed - show the code and reason
                $response['message'] = '⚠️ Email service not configured. Use the code below:';
                $response['show_code'] = true;
                $response['code'] = $result['code'];
                $response['email_reason'] = $result['email_reason'];
            }
            
            return $response;
        } else {
            return [
                'success' => false,
                'message' => 'Failed to generate OTP. Please try again.'
            ];
        }
    }
    
    public function resendOTP(string $email, string $purpose = 'register') {
        // Check if there's a recent OTP (within last 2 minutes) to prevent spam
        try {
            $stmt = $this->conn->prepare("
                SELECT COUNT(*) as recent_count 
                FROM otps 
                WHERE email = :email 
                AND purpose = :purpose 
                AND created_at > DATE_SUB(NOW(), INTERVAL 2 MINUTE)
            ");
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':purpose', $purpose);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result['recent_count'] > 0) {
                return [
                    'success' => false,
                    'message' => 'Please wait 2 minutes before requesting a new OTP.'
                ];
            }
            
            return $this->generateAndSendOTP($email, $purpose);
            
        } catch (PDOException $e) {
            error_log('OTP resend error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to resend OTP. Please try again.'
            ];
        }
    }
    
    public function getOTPStatus(string $email, string $purpose = 'register') {
        try {
            $stmt = $this->conn->prepare("
                SELECT 
                    code,
                    attempts,
                    max_attempts,
                    expires_at,
                    TIMESTAMPDIFF(MINUTE, NOW(), expires_at) as minutes_remaining,
                    (max_attempts - attempts) as attempts_remaining
                FROM otps 
                WHERE email = :email 
                AND purpose = :purpose 
                AND consumed_at IS NULL 
                AND expires_at > NOW() 
                ORDER BY id DESC 
                LIMIT 1
            ");
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':purpose', $purpose);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result) {
                return [
                    'exists' => true,
                    'minutes_remaining' => max(0, $result['minutes_remaining']),
                    'attempts_remaining' => max(0, $result['attempts_remaining']),
                    'is_locked' => $result['attempts_remaining'] <= 0
                ];
            } else {
                return [
                    'exists' => false,
                    'minutes_remaining' => 0,
                    'attempts_remaining' => 0,
                    'is_locked' => false
                ];
            }
            
        } catch (PDOException $e) {
            error_log('OTP status check error: ' . $e->getMessage());
            return [
                'exists' => false,
                'minutes_remaining' => 0,
                'attempts_remaining' => 0,
                'is_locked' => false
            ];
        }
    }
    
    public function cleanupExpiredOTPs() {
        try {
            $stmt = $this->conn->prepare("DELETE FROM otps WHERE expires_at < NOW()");
            $stmt->execute();
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log('OTP cleanup error: ' . $e->getMessage());
            return 0;
        }
    }
}
?>


