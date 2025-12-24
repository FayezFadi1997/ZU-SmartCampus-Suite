<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// Handle OPTIONS request for CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'get_courses':
        getCourses($db);
        break;
    case 'get_timetable':
        getTimetable($db);
        break;
    case 'generate_schedules':
        generateSchedules($db);
        break;
    case 'save_schedule':
        saveSchedule($db);
        break;
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
        break;
}

function getCourses($db) {
    try {
        $query = "SELECT * FROM courses ORDER BY course_name";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $courses = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'data' => $courses
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

function getTimetable($db) {
    try {
        $query = "SELECT t.*, c.course_name 
                  FROM timetable t 
                  LEFT JOIN courses c ON t.course_code = c.course_code 
                  WHERE t.status = 'مفتوحة' 
                  ORDER BY t.course_code, t.section";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $timetable = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'data' => $timetable
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

function generateSchedules($db) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $selectedCourses = $input['courses'] ?? [];
        $maxSubjects = (int)($input['max_subjects'] ?? 5);
        $maxResults = (int)($input['max_results'] ?? 100);
        
        if (empty($selectedCourses)) {
            echo json_encode(['error' => 'No courses selected']);
            return;
        }
        
        // Get timetable data for selected courses
        $placeholders = str_repeat('?,', count($selectedCourses) - 1) . '?';
        $query = "SELECT t.*, c.course_name, c.hours as course_hours 
                  FROM timetable t 
                  LEFT JOIN courses c ON t.course_code = c.course_code 
                  WHERE t.course_code IN ($placeholders) AND t.status = 'مفتوحة' 
                  ORDER BY t.course_code, t.section";
        
        $stmt = $db->prepare($query);
        $stmt->execute($selectedCourses);
        $timetableData = $stmt->fetchAll();
        
        // Group by course code
        $timetableGrouped = [];
        foreach ($timetableData as $entry) {
            $timetableGrouped[$entry['course_code']][] = $entry;
        }
        
        // Generate schedule combinations
        $combinations = generateScheduleCombinations($timetableGrouped, $selectedCourses, $maxSubjects, $maxResults);
        
        echo json_encode([
            'success' => true,
            'count' => count($combinations),
            'schedules' => $combinations
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

function generateScheduleCombinations($timetableGrouped, $selectedCourses, $maxSubjects, $maxResults) {
    $combinations = [];
    $coursesToProcess = array_slice($selectedCourses, 0, $maxSubjects);
    
    function backtrack($index, $currentSchedule, $coursesToProcess, $timetableGrouped, &$combinations, $maxResults) {
        if (count($combinations) >= $maxResults) {
            return; // Stop if we have enough results
        }
        
        if ($index === count($coursesToProcess)) {
            if (!empty($currentSchedule)) {
                $combinations[] = array_values($currentSchedule);
            }
            return;
        }
        
        $courseCode = $coursesToProcess[$index];
        $sections = $timetableGrouped[$courseCode] ?? [];
        
        // Try each section of this course
        foreach ($sections as $section) {
            // Check for conflicts with current schedule
            $hasConflict = false;
            foreach ($currentSchedule as $scheduledSection) {
                if (hasTimeConflict($section, $scheduledSection)) {
                    $hasConflict = true;
                    break;
                }
            }
            
            if (!$hasConflict) {
                $currentSchedule[] = $section;
                backtrack($index + 1, $currentSchedule, $coursesToProcess, $timetableGrouped, $combinations, $maxResults);
                array_pop($currentSchedule);
            }
        }
        
        // Also try skipping this course if we have enough courses
        if (count($currentSchedule) >= min($maxSubjects - (count($coursesToProcess) - $index - 1), $maxSubjects)) {
            backtrack($index + 1, $currentSchedule, $coursesToProcess, $timetableGrouped, $combinations, $maxResults);
        }
    }
    
    backtrack(0, [], $coursesToProcess, $timetableGrouped, $combinations, $maxResults);
    return $combinations;
}

function hasTimeConflict($section1, $section2) {
    $time1 = parseTimeRange($section1['time_range']);
    $time2 = parseTimeRange($section2['time_range']);
    
    if (!$time1 || !$time2) return false;
    
    $days1 = parseDays($section1['days']);
    $days2 = parseDays($section2['days']);
    
    // Check if they share any days
    $sharedDays = array_intersect($days1, $days2);
    if (empty($sharedDays)) return false;
    
    // Check time overlap
    return !($time1['end'] <= $time2['start'] || $time2['end'] <= $time1['start']);
}

function parseTimeRange($timeRange) {
    if (!$timeRange) return null;
    
    // Handle Arabic AM/PM
    $timeRange = str_replace(['ص', 'م'], ['AM', 'PM'], $timeRange);
    
    $parts = explode('-', $timeRange);
    if (count($parts) !== 2) return null;
    
    $startTime = parseTime(trim($parts[0]));
    $endTime = parseTime(trim($parts[1]));
    
    return ($startTime !== null && $endTime !== null) ? 
           ['start' => $startTime, 'end' => $endTime] : null;
}

function parseTime($timeStr) {
    if (preg_match('/(\d{1,2}):(\d{2})\s*(AM|PM)?/i', $timeStr, $matches)) {
        $hours = (int)$matches[1];
        $minutes = (int)$matches[2];
        $ampm = $matches[3] ?? '';
        
        if ($ampm) {
            if (strtoupper($ampm) === 'PM' && $hours !== 12) $hours += 12;
            if (strtoupper($ampm) === 'AM' && $hours === 12) $hours = 0;
        }
        
        return $hours * 60 + $minutes; // Return minutes from midnight
    }
    return null;
}

function parseDays($daysStr) {
    if (!$daysStr) return [];
    return array_filter(explode(' ', trim($daysStr)));
}

function saveSchedule($db) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $studentId = $input['student_id'] ?? null;
        $schedule = $input['schedule'] ?? [];
        $scheduleName = $input['schedule_name'] ?? 'جدولي الدراسي';
        
        if (!$studentId || empty($schedule)) {
            echo json_encode(['error' => 'Missing required data']);
            return;
        }
        
        // Create saved_schedules table if it doesn't exist
        $createTableQuery = "CREATE TABLE IF NOT EXISTS saved_schedules (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id VARCHAR(20) NOT NULL,
            schedule_name VARCHAR(255) NOT NULL,
            schedule_data JSON NOT NULL,
            total_hours INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_student_id (student_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $db->exec($createTableQuery);
        
        // Calculate total hours
        $totalHours = 0;
        foreach ($schedule as $section) {
            $totalHours += $section['hours'] ?? $section['course_hours'] ?? 3;
        }
        
        // Save the schedule
        $insertQuery = "INSERT INTO saved_schedules (student_id, schedule_name, schedule_data, total_hours) 
                        VALUES (?, ?, ?, ?)";
        $stmt = $db->prepare($insertQuery);
        $stmt->execute([$studentId, $scheduleName, json_encode($schedule), $totalHours]);
        
        echo json_encode([
            'success' => true,
            'schedule_id' => $db->lastInsertId(),
            'message' => 'تم حفظ الجدول بنجاح'
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}
?>
