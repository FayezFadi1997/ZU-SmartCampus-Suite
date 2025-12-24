<?php
require_once __DIR__ . '/../config/database.php';

class DoctorSchedule {
    private $conn;
    private $table_name = "doctor_schedules";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Get doctor's weekly schedule
    public function getDoctorSchedule($doctor_id) {
        try {
            $query = "SELECT * FROM " . $this->table_name . " 
                     WHERE doctor_id = ? AND is_active = 1 
                     ORDER BY day_of_week, start_time";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$doctor_id]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting doctor schedule: " . $e->getMessage());
            return [];
        }
    }

    // Save or update doctor's schedule for a specific day
    public function saveScheduleDay($doctor_id, $day_of_week, $start_time, $end_time) {
        try {
            // Check if schedule exists for this day
            $check_query = "SELECT id FROM " . $this->table_name . " 
                           WHERE doctor_id = ? AND day_of_week = ?";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->execute([$doctor_id, $day_of_week]);
            
            if ($check_stmt->rowCount() > 0) {
                // Update existing schedule
                $query = "UPDATE " . $this->table_name . " 
                         SET start_time = ?, end_time = ?, is_active = 1, updated_at = NOW() 
                         WHERE doctor_id = ? AND day_of_week = ?";
                $stmt = $this->conn->prepare($query);
                return $stmt->execute([$start_time, $end_time, $doctor_id, $day_of_week]);
            } else {
                // Insert new schedule
                $query = "INSERT INTO " . $this->table_name . " 
                         (doctor_id, day_of_week, start_time, end_time) 
                         VALUES (?, ?, ?, ?)";
                $stmt = $this->conn->prepare($query);
                return $stmt->execute([$doctor_id, $day_of_week, $start_time, $end_time]);
            }
        } catch (PDOException $e) {
            error_log("Error saving schedule: " . $e->getMessage());
            return false;
        }
    }

    // Delete schedule for a specific day
    public function deleteScheduleDay($doctor_id, $day_of_week) {
        try {
            $query = "UPDATE " . $this->table_name . " 
                     SET is_active = 0 
                     WHERE doctor_id = ? AND day_of_week = ?";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$doctor_id, $day_of_week]);
        } catch (PDOException $e) {
            error_log("Error deleting schedule: " . $e->getMessage());
            return false;
        }
    }

    // Check if doctor should be online based on current time
    public function shouldDoctorBeOnline($doctor_id) {
        try {
            $current_day = date('w'); // 0 = Sunday, 1 = Monday, etc.
            $current_time = date('H:i:s');
            
            $query = "SELECT * FROM " . $this->table_name . " 
                     WHERE doctor_id = ? AND day_of_week = ? AND is_active = 1";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$doctor_id, $current_day]);
            
            $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($schedules as $schedule) {
                $start_time = $schedule['start_time'];
                $end_time = $schedule['end_time'];
                
                // Convert times to comparable format (seconds since midnight)
                $current_seconds = strtotime("1970-01-01 $current_time UTC");
                $start_seconds = strtotime("1970-01-01 $start_time UTC");
                $end_seconds = strtotime("1970-01-01 $end_time UTC");
                
                // Check if current time is within the schedule
                if ($current_seconds >= $start_seconds && $current_seconds <= $end_seconds) {
                    return true;
                }
            }
            
            return false;
            
        } catch (PDOException $e) {
            error_log("Error checking doctor schedule: " . $e->getMessage());
            return false;
        }
    }

    // Get all doctors who should be online now
    public function getDoctorsWhoShouldBeOnline() {
        try {
            $current_day = date('w');
            $current_time = date('H:i:s');
            
            $query = "SELECT DISTINCT ds.doctor_id 
                     FROM " . $this->table_name . " ds
                     JOIN doctors d ON ds.doctor_id = d.id
                     WHERE ds.day_of_week = ? AND ds.is_active = 1 
                     AND d.auto_schedule_enabled = 1
                     AND ? BETWEEN ds.start_time AND ds.end_time";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$current_day, $current_time]);
            
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {
            error_log("Error getting doctors who should be online: " . $e->getMessage());
            return [];
        }
    }

    // Get all doctors who should be offline now
    public function getDoctorsWhoShouldBeOffline() {
        try {
            $current_day = date('w');
            $current_time = date('H:i:s');
            
            $query = "SELECT d.id 
                     FROM doctors d
                     LEFT JOIN " . $this->table_name . " ds ON d.id = ds.doctor_id 
                         AND ds.day_of_week = ? AND ds.is_active = 1 
                         AND ? BETWEEN ds.start_time AND ds.end_time
                     WHERE d.auto_schedule_enabled = 1 
                     AND ds.doctor_id IS NULL";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$current_day, $current_time]);
            
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {
            error_log("Error getting doctors who should be offline: " . $e->getMessage());
            return [];
        }
    }

    // Enable/disable auto-schedule for doctor
    public function setAutoSchedule($doctor_id, $enabled) {
        try {
            $query = "UPDATE doctors SET auto_schedule_enabled = ? WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$enabled ? 1 : 0, $doctor_id]);
        } catch (PDOException $e) {
            error_log("Error setting auto schedule: " . $e->getMessage());
            return false;
        }
    }

    // Get day name from number
    public function getDayName($day_number) {
        $days = [
            0 => 'Sunday',
            1 => 'Monday', 
            2 => 'Tuesday',
            3 => 'Wednesday',
            4 => 'Thursday',
            5 => 'Friday',
            6 => 'Saturday'
        ];
        return $days[$day_number] ?? 'Unknown';
    }

    // Format time for display
    public function formatTime($time) {
        return date('g:i A', strtotime($time));
    }
}
