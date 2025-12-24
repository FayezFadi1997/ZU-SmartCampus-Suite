<?php
/**
 * Auto Schedule Update Script
 * This script updates doctor statuses based on their schedules
 * Can be run via cron job, called periodically, or via AJAX
 */

require_once 'config/database.php';
require_once 'models/Doctor.php';
require_once 'models/DoctorSchedule.php';

// Set content type for JSON response
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

// Add detailed logging
function logScheduleUpdate($message, $level = 'INFO') {
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[{$timestamp}] [{$level}] Auto-Schedule: {$message}";
    error_log($logMessage);
    
    // Also log to a dedicated schedule log file if possible
    $logFile = __DIR__ . '/logs/schedule_updates.log';
    if (is_dir(dirname($logFile)) || mkdir(dirname($logFile), 0755, true)) {
        file_put_contents($logFile, $logMessage . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}

try {
    logScheduleUpdate("Starting automatic schedule update check");
    
    $doctor = new Doctor();
    $scheduleModel = new DoctorSchedule();
    
    // Get current time info for debugging
    $currentDay = date('w'); // 0 = Sunday, 1 = Monday, etc.
    $currentTime = date('H:i:s');
    $currentDateTime = date('Y-m-d H:i:s');
    
    logScheduleUpdate("Current time: {$currentDateTime}, Day: {$currentDay}, Time: {$currentTime}");
    
    // Get all doctors with auto-schedule enabled
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("SELECT id, name, email, status, auto_schedule_enabled FROM doctors WHERE auto_schedule_enabled = 1");
    $stmt->execute();
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    logScheduleUpdate("Found " . count($doctors) . " doctors with auto-schedule enabled");
    
    $updates = [];
    $errors = [];
    $noChangeNeeded = [];
    
    foreach ($doctors as $doctorInfo) {
        $doctorId = $doctorInfo['id'];
        $currentStatus = $doctorInfo['status'];
        $doctorName = $doctorInfo['name'];
        
        // Get doctor's schedule for debugging
        $doctorSchedule = $scheduleModel->getDoctorSchedule($doctorId);
        $scheduleCount = count($doctorSchedule);
        
        logScheduleUpdate("Checking Dr. {$doctorName} (ID: {$doctorId}) - Current status: {$currentStatus}, Schedule entries: {$scheduleCount}");
        
        // Check if doctor should be online based on schedule
        $shouldBeOnline = $scheduleModel->shouldDoctorBeOnline($doctorId);
        $newStatus = $shouldBeOnline ? 'online' : 'offline';
        
        // Get detailed schedule info for debugging
        $doctorScheduleDetails = $scheduleModel->getDoctorSchedule($doctorId);
        $scheduleDebug = [];
        foreach($doctorScheduleDetails as $sched) {
            if($sched['day_of_week'] == $currentDay) {
                $scheduleDebug[] = "Day {$sched['day_of_week']}: {$sched['start_time']} - {$sched['end_time']} (active: {$sched['is_active']})";
            }
        }
        
        logScheduleUpdate("Dr. {$doctorName} should be: {$newStatus} (currently: {$currentStatus})");
        logScheduleUpdate("Current time: {$currentTime}, Day: {$currentDay}");
        logScheduleUpdate("Today's schedules: " . implode(', ', $scheduleDebug));
        
        // Only update if status needs to change
        if ($currentStatus !== $newStatus) {
            if ($doctor->updateDoctorStatus($doctorId, $newStatus)) {
                $updates[] = [
                    'doctor_id' => $doctorId,
                    'doctor_name' => $doctorName,
                    'old_status' => $currentStatus,
                    'new_status' => $newStatus,
                    'updated_at' => $currentDateTime,
                    'reason' => $shouldBeOnline ? 'Schedule indicates availability' : 'Outside scheduled hours'
                ];
                
                logScheduleUpdate("Successfully updated Dr. {$doctorName} (ID: {$doctorId}) from {$currentStatus} to {$newStatus}");
            } else {
                $errors[] = [
                    'doctor_id' => $doctorId,
                    'doctor_name' => $doctorName,
                    'error' => 'Failed to update status in database',
                    'attempted_status' => $newStatus
                ];
                
                logScheduleUpdate("FAILED to update Dr. {$doctorName} (ID: {$doctorId}) status", 'ERROR');
            }
        } else {
            $noChangeNeeded[] = [
                'doctor_id' => $doctorId,
                'doctor_name' => $doctorName,
                'current_status' => $currentStatus,
                'reason' => 'Status already matches schedule'
            ];
            
            logScheduleUpdate("No change needed for Dr. {$doctorName} - status already correct");
        }
    }
    
    $totalDoctors = count($doctors);
    $totalUpdates = count($updates);
    $totalErrors = count($errors);
    $totalNoChange = count($noChangeNeeded);
    
    logScheduleUpdate("Update completed - Doctors: {$totalDoctors}, Updates: {$totalUpdates}, Errors: {$totalErrors}, No change: {$totalNoChange}");
    
    // Return comprehensive results
    echo json_encode([
        'success' => true,
        'timestamp' => $currentDateTime,
        'current_day' => $currentDay,
        'current_time' => $currentTime,
        'doctors_checked' => $totalDoctors,
        'updates_made' => $totalUpdates,
        'errors' => $totalErrors,
        'no_change_needed' => $totalNoChange,
        'updates' => $updates,
        'error_details' => $errors,
        'no_change_details' => $noChangeNeeded,
        'debug_info' => [
            'server_time' => $currentDateTime,
            'php_timezone' => date_default_timezone_get(),
            'day_of_week' => $currentDay,
            'time_24h' => $currentTime
        ]
    ]);
    
} catch (Exception $e) {
    $errorMessage = $e->getMessage();
    $errorFile = $e->getFile();
    $errorLine = $e->getLine();
    
    logScheduleUpdate("CRITICAL ERROR: {$errorMessage} in {$errorFile} on line {$errorLine}", 'ERROR');
    
    echo json_encode([
        'success' => false,
        'error' => $errorMessage,
        'error_details' => [
            'file' => $errorFile,
            'line' => $errorLine,
            'trace' => $e->getTraceAsString()
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>
