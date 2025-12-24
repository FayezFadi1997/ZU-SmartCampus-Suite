<?php
session_start();
require_once 'config/database.php';

// Set JSON header
header('Content-Type: application/json');

// Check if doctor is logged in
if (!isset($_SESSION['doctor_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access. Please log in as a doctor.'
    ]);
    exit();
}

// Get the request data
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!isset($data['command'])) {
    echo json_encode([
        'success' => false,
        'message' => 'No command provided.'
    ]);
    exit();
}

$command = strtolower(trim($data['command']));
$doctor_id = $_SESSION['doctor_id'];

// Test command
if ($command === 'test') {
    echo json_encode([
        'success' => true,
        'message' => 'AI Agent is working correctly! You can now use commands to manage your profile.'
    ]);
    exit();
}

// Process AI commands
try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Chat requests commands
    if (strpos($command, 'chat') !== false || strpos($command, 'request') !== false) {
        if (strpos($command, 'show') !== false || strpos($command, 'view') !== false || strpos($command, 'list') !== false) {
            require_once 'models/Chat.php';
            $chatModel = new Chat();
            $pending = $chatModel->getPendingRequestsForDoctor($doctor_id);
            
            if (empty($pending)) {
                echo json_encode([
                    'success' => true,
                    'message' => 'You have no pending chat requests at the moment.'
                ]);
            } else {
                $message = "Pending Chat Requests (" . count($pending) . "):\n\n";
                foreach ($pending as $req) {
                    $message .= "• Request from " . htmlspecialchars($req['student_name']) . "\n";
                    $message .= "  Student ID: " . htmlspecialchars($req['student_id']) . "\n\n";
                }
                echo json_encode([
                    'success' => true,
                    'message' => $message
                ]);
            }
            exit();
        }
        
        if (strpos($command, 'active') !== false) {
            require_once 'models/Chat.php';
            $chatModel = new Chat();
            $accepted = $chatModel->getAcceptedChatsForDoctor($doctor_id);
            
            if (empty($accepted)) {
                echo json_encode([
                    'success' => true,
                    'message' => 'You have no active chats at the moment.'
                ]);
            } else {
                $message = "Active Chats (" . count($accepted) . "):\n\n";
                foreach ($accepted as $chat) {
                    $message .= "• Chat with " . htmlspecialchars($chat['student_name']) . "\n";
                }
                echo json_encode([
                    'success' => true,
                    'message' => $message
                ]);
            }
            exit();
        }
    }
    
    // Status commands
    if (strpos($command, 'online') !== false || strpos($command, 'available') !== false) {
        $stmt = $pdo->prepare("UPDATE doctors SET status = 'online' WHERE id = ?");
        $stmt->execute([$doctor_id]);
        
        echo json_encode([
            'success' => true,
            'message' => '✅ Your status has been set to Online. You are now available for consultations.',
            'action' => 'status_update'
        ]);
        exit();
    }
    
    if (strpos($command, 'offline') !== false || strpos($command, 'unavailable') !== false) {
        $stmt = $pdo->prepare("UPDATE doctors SET status = 'offline' WHERE id = ?");
        $stmt->execute([$doctor_id]);
        
        echo json_encode([
            'success' => true,
            'message' => '✅ Your status has been set to Offline. You are now unavailable for consultations.',
            'action' => 'status_update'
        ]);
        exit();
    }

    
    // Schedule commands
    if (strpos($command, 'schedule') !== false) {
        // Show schedule
        if (strpos($command, 'show') !== false || strpos($command, 'view') !== false || strpos($command, 'weekly') !== false) {
            require_once 'models/DoctorSchedule.php';
            $scheduleModel = new DoctorSchedule();
            $schedule = $scheduleModel->getDoctorSchedule($doctor_id);
            
            if (empty($schedule)) {
                echo json_encode([
                    'success' => true,
                    'message' => 'You have no schedule set yet. Use the schedule form to add your availability.'
                ]);
            } else {
                $days = ['sunday' => 'Sunday', 'monday' => 'Monday', 'tuesday' => 'Tuesday', 
                         'wednesday' => 'Wednesday', 'thursday' => 'Thursday', 'friday' => 'Friday', 'saturday' => 'Saturday'];
                $message = "📅 Your Weekly Schedule:\n\n";
                foreach ($days as $key => $name) {
                    if (isset($schedule[$key]) && $schedule[$key]['start_time'] && $schedule[$key]['end_time']) {
                        $message .= "• $name: " . $schedule[$key]['start_time'] . " - " . $schedule[$key]['end_time'] . "\n";
                    }
                }
                echo json_encode([
                    'success' => true,
                    'message' => $message
                ]);
            }
            exit();
        }
        
        // Enable auto-schedule
        if (strpos($command, 'enable') !== false || strpos($command, 'activate') !== false || strpos($command, 'turn on') !== false) {
            $stmt = $pdo->prepare("UPDATE doctors SET auto_schedule_enabled = 1 WHERE id = ?");
            $stmt->execute([$doctor_id]);
            
            echo json_encode([
                'success' => true,
                'message' => '✅ Auto-schedule has been enabled. Your status will now update automatically based on your schedule.',
                'action' => 'schedule_update'
            ]);
            exit();
        }
        
        // Disable auto-schedule
        if (strpos($command, 'disable') !== false || strpos($command, 'deactivate') !== false || strpos($command, 'turn off') !== false) {
            $stmt = $pdo->prepare("UPDATE doctors SET auto_schedule_enabled = 0 WHERE id = ?");
            $stmt->execute([$doctor_id]);
            
            echo json_encode([
                'success' => true,
                'message' => '✅ Auto-schedule has been disabled. You will need to manually update your status.',
                'action' => 'schedule_update'
            ]);
            exit();
        }
    }
    
    // Help command
    if (strpos($command, 'help') !== false || $command === '?') {
        echo json_encode([
            'success' => true,
            'message' => "🤖 Available AI Commands:\n\n" .
                        "📊 Status Management:\n" .
                        "• 'Go online' - Set status to available\n" .
                        "• 'Go offline' - Set status to unavailable\n\n" .
                        "📅 Schedule Management:\n" .
                        "• 'Show my schedule' - View weekly schedule\n" .
                        "• 'Enable schedule' - Activate auto-schedule\n" .
                        "• 'Disable schedule' - Deactivate auto-schedule\n\n" .
                        "💬 Chat Management:\n" .
                        "• 'Show chat requests' - View pending requests\n" .
                        "• 'View active chats' - See current conversations\n\n" .
                        "🔧 Other:\n" .
                        "• 'Test' - Test AI connection\n" .
                        "• 'Help' - Show this message"
        ]);
        exit();
    }
    
    // Default response for unrecognized commands
    echo json_encode([
        'success' => false,
        'message' => "❌ I didn't understand that command.\n\n" .
                    "Try these simple commands:\n" .
                    "• 'Go online' or 'Go offline'\n" .
                    "• 'Show my schedule'\n" .
                    "• 'Show chat requests'\n" .
                    "• 'Enable schedule' or 'Disable schedule'\n" .
                    "• Type 'Help' for all commands"
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage()
    ]);
}
?>
