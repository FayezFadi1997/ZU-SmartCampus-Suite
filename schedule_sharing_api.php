<?php
require_once 'config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'upload_schedule':
            uploadSchedule($db);
            break;
            
        case 'get_schedules':
            getSchedules($db);
            break;
            
        case 'get_schedule_details':
            getScheduleDetails($db);
            break;
            
        case 'rate_schedule':
            rateSchedule($db);
            break;
            
        case 'add_comment':
            addComment($db);
            break;
            
        case 'get_comments':
            getComments($db);
            break;
            
        case 'get_ratings':
            getRatings($db);
            break;
            
        case 'delete_schedule':
            deleteSchedule($db);
            break;
            
        case 'get_my_schedules':
            getMySchedules($db);
            break;
            
        case 'get_user_rating':
            getUserRating($db);
            break;
            
        case 'upload_pdf_schedule':
            uploadPdfSchedule($db);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}

function uploadSchedule($db) {
    $required_fields = ['student_name', 'student_email', 'title', 'schedule_data'];
    
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
            return;
        }
    }
    
    $student_id = $_POST['student_id'] ?? 0;
    $student_name = trim($_POST['student_name']);
    $student_email = trim($_POST['student_email']);
    $title = trim($_POST['title']);
    $description = trim($_POST['description'] ?? '');
    $schedule_data = $_POST['schedule_data'];
    $total_hours = intval($_POST['total_hours'] ?? 0);
    $semester = trim($_POST['semester'] ?? 'Current');
    
    // Validate email
    if (!filter_var($student_email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        return;
    }
    
    // Validate JSON data
    $schedule_json = json_decode($schedule_data, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid schedule data format']);
        return;
    }
    
    $query = "INSERT INTO shared_schedules (student_id, student_name, student_email, title, description, schedule_data, total_hours, semester) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $db->prepare($query);
    
    if ($stmt->execute([$student_id, $student_name, $student_email, $title, $description, $schedule_data, $total_hours, $semester])) {
        $schedule_id = $db->lastInsertId();
        echo json_encode([
            'success' => true, 
            'message' => 'Schedule uploaded successfully',
            'schedule_id' => $schedule_id
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to upload schedule']);
    }
}

function getSchedules($db) {
    try {
        $page = intval($_GET['page'] ?? 1);
        $limit = intval($_GET['limit'] ?? 10);
        $sort = $_GET['sort'] ?? 'created_at';
        $order = $_GET['order'] ?? 'DESC';
        
        $allowed_sorts = ['created_at', 'average_rating', 'total_ratings', 'view_count', 'title'];
        $allowed_orders = ['ASC', 'DESC'];
        
        if (!in_array($sort, $allowed_sorts)) $sort = 'created_at';
        if (!in_array($order, $allowed_orders)) $order = 'DESC';
        
        // Ensure limit and page are integers to prevent SQL injection
        $limit = intval($limit);
        $page = intval($page);
        if ($limit <= 0) $limit = 10;
        if ($limit > 100) $limit = 100; // Prevent excessive queries
        if ($page <= 0) $page = 1;
        
        $offset = ($page - 1) * $limit;
    
        // Get total count
        $count_query = "SELECT COUNT(*) as total FROM shared_schedules WHERE is_active = TRUE";
        $count_stmt = $db->prepare($count_query);
        $count_stmt->execute();
        $total = $count_stmt->fetch()['total'];
    
        // Get schedules with stats - using direct query instead of view for compatibility
        $query = "SELECT 
            ss.id,
            ss.title,
            ss.student_name,
            ss.created_at,
            ss.view_count,
            ss.total_hours,
            ss.semester,
            ss.description,
            COUNT(DISTINCT sr.id) as total_ratings,
            COALESCE(AVG(sr.rating), 0) as average_rating,
            COUNT(DISTINCT sc.id) as total_comments
        FROM shared_schedules ss
        LEFT JOIN schedule_ratings sr ON ss.id = sr.schedule_id
        LEFT JOIN schedule_comments sc ON ss.id = sc.schedule_id AND sc.is_deleted = FALSE
        WHERE ss.is_active = TRUE
        GROUP BY ss.id, ss.title, ss.student_name, ss.created_at, ss.view_count, ss.total_hours, ss.semester, ss.description
        ORDER BY $sort $order 
        LIMIT $limit OFFSET $offset";
        
        $stmt = $db->prepare($query);
        $stmt->execute();
        $schedules = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'data' => $schedules,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => ceil($total / $limit),
                'total_items' => $total,
                'items_per_page' => $limit
            ]
        ]);
    } catch (Exception $e) {
        error_log('Error in getSchedules: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function getScheduleDetails($db) {
    $schedule_id = intval($_GET['schedule_id'] ?? 0);
    
    if ($schedule_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid schedule ID']);
        return;
    }
    
    // Increment view count
    $update_query = "UPDATE shared_schedules SET view_count = view_count + 1 WHERE id = ?";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->execute([$schedule_id]);
    
    // Get schedule details with schedule type
    $query = "SELECT ss.*, 
                     COUNT(DISTINCT sr.id) as total_ratings,
                     COALESCE(AVG(sr.rating), 0) as average_rating,
                     COUNT(DISTINCT sc.id) as total_comments
              FROM shared_schedules ss
              LEFT JOIN schedule_ratings sr ON ss.id = sr.schedule_id
              LEFT JOIN schedule_comments sc ON ss.id = sc.schedule_id AND sc.is_deleted = FALSE
              WHERE ss.id = ? AND ss.is_active = TRUE
              GROUP BY ss.id";
    $stmt = $db->prepare($query);
    $stmt->execute([$schedule_id]);
    $schedule = $stmt->fetch();
    
    if (!$schedule) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Schedule not found']);
        return;
    }
    
    // Get full schedule data
    $data_query = "SELECT schedule_data FROM shared_schedules WHERE id = ?";
    $data_stmt = $db->prepare($data_query);
    $data_stmt->execute([$schedule_id]);
    $schedule_data = $data_stmt->fetch()['schedule_data'];
    
    $schedule['schedule_data'] = json_decode($schedule_data, true);
    
    echo json_encode(['success' => true, 'data' => $schedule]);
}

function rateSchedule($db) {
    $required_fields = ['schedule_id', 'student_name', 'rating'];
    
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
            return;
        }
    }
    
    $schedule_id = intval($_POST['schedule_id']);
    $student_id = intval($_POST['student_id'] ?? 0);
    $student_name = trim($_POST['student_name']);
    $student_email = trim($_POST['student_email'] ?? '');
    $rating = intval($_POST['rating']);
    $comment = trim($_POST['comment'] ?? ''); // Comment is optional
    
    // Validate rating
    if ($rating < 1 || $rating > 5) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Rating must be between 1 and 5']);
        return;
    }
    
    // Validate email only if provided
    if (!empty($student_email) && !filter_var($student_email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        return;
    }
    
    // Use anonymous email if not provided
    if (empty($student_email)) {
        $student_email = 'anonymous_' . time() . '@anonymous.local';
    }
    
    // Check if schedule exists
    $check_query = "SELECT id FROM shared_schedules WHERE id = ? AND is_active = TRUE";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute([$schedule_id]);
    
    if (!$check_stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Schedule not found']);
        return;
    }
    
    // For anonymous users, check by name instead of email to prevent duplicates
    if (strpos($student_email, 'anonymous_') === 0) {
        // Check if this name already rated this schedule
        $check_query = "SELECT id FROM schedule_ratings WHERE schedule_id = ? AND student_name = ? AND student_email LIKE 'anonymous_%'";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([$schedule_id, $student_name]);
        
        if ($check_stmt->fetch()) {
            // Update existing anonymous rating
            $query = "UPDATE schedule_ratings SET rating = ?, comment = ?, updated_at = CURRENT_TIMESTAMP 
                      WHERE schedule_id = ? AND student_name = ? AND student_email LIKE 'anonymous_%'";
            $stmt = $db->prepare($query);
            $success = $stmt->execute([$rating, $comment, $schedule_id, $student_name]);
        } else {
            // Insert new anonymous rating
            $query = "INSERT INTO schedule_ratings (schedule_id, student_id, student_name, student_email, rating, comment) 
                      VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $db->prepare($query);
            $success = $stmt->execute([$schedule_id, $student_id, $student_name, $student_email, $rating, $comment]);
        }
    } else {
        // Insert or update rating for users with email
        $query = "INSERT INTO schedule_ratings (schedule_id, student_id, student_name, student_email, rating, comment) 
                  VALUES (?, ?, ?, ?, ?, ?) 
                  ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), updated_at = CURRENT_TIMESTAMP";
        $stmt = $db->prepare($query);
        $success = $stmt->execute([$schedule_id, $student_id, $student_name, $student_email, $rating, $comment]);
    }
    
    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Rating submitted successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to submit rating']);
    }
}

function addComment($db) {
    $required_fields = ['schedule_id', 'student_name', 'comment'];
    
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
            return;
        }
    }
    
    $schedule_id = intval($_POST['schedule_id']);
    $student_id = intval($_POST['student_id'] ?? 0);
    $student_name = trim($_POST['student_name']);
    $student_email = trim($_POST['student_email'] ?? '');
    $comment = trim($_POST['comment']);
    
    // Validate email only if provided
    if (!empty($student_email) && !filter_var($student_email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        return;
    }
    
    // Use anonymous email if not provided
    if (empty($student_email)) {
        $student_email = 'anonymous_' . time() . '@anonymous.local';
    }
    
    // Check if schedule exists
    $check_query = "SELECT id FROM shared_schedules WHERE id = ? AND is_active = TRUE";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute([$schedule_id]);
    
    if (!$check_stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Schedule not found']);
        return;
    }
    
    $query = "INSERT INTO schedule_comments (schedule_id, student_id, student_name, student_email, comment) 
              VALUES (?, ?, ?, ?, ?)";
    
    $stmt = $db->prepare($query);
    
    if ($stmt->execute([$schedule_id, $student_id, $student_name, $student_email, $comment])) {
        echo json_encode(['success' => true, 'message' => 'Comment added successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to add comment']);
    }
}

function getComments($db) {
    $schedule_id = intval($_GET['schedule_id'] ?? 0);
    $page = intval($_GET['page'] ?? 1);
    $limit = intval($_GET['limit'] ?? 20);
    
    if ($schedule_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid schedule ID']);
        return;
    }
    
    // Ensure limit and offset are safe integers
    if ($limit <= 0) $limit = 20;
    if ($limit > 100) $limit = 100;
    if ($page <= 0) $page = 1;
    
    $offset = ($page - 1) * $limit;
    
    $query = "SELECT * FROM schedule_comments 
              WHERE schedule_id = ? AND is_deleted = FALSE 
              ORDER BY created_at ASC 
              LIMIT $limit OFFSET $offset";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$schedule_id]);
    $comments = $stmt->fetchAll();
    
    echo json_encode(['success' => true, 'data' => $comments]);
}

function getRatings($db) {
    $schedule_id = intval($_GET['schedule_id'] ?? 0);
    
    if ($schedule_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid schedule ID']);
        return;
    }
    
    $query = "SELECT * FROM schedule_ratings 
              WHERE schedule_id = ? 
              ORDER BY created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$schedule_id]);
    $ratings = $stmt->fetchAll();
    
    echo json_encode(['success' => true, 'data' => $ratings]);
}

function deleteSchedule($db) {
    $schedule_id = intval($_POST['schedule_id'] ?? 0);
    $student_email = trim($_POST['student_email'] ?? '');
    
    if ($schedule_id <= 0 || empty($student_email)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        return;
    }
    
    // Check if user owns the schedule
    $check_query = "SELECT id FROM shared_schedules WHERE id = ? AND student_email = ?";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute([$schedule_id, $student_email]);
    
    if (!$check_stmt->fetch()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized to delete this schedule']);
        return;
    }
    
    // Soft delete
    $query = "UPDATE shared_schedules SET is_active = FALSE WHERE id = ?";
    $stmt = $db->prepare($query);
    
    if ($stmt->execute([$schedule_id])) {
        echo json_encode(['success' => true, 'message' => 'Schedule deleted successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to delete schedule']);
    }
}

function getMySchedules($db) {
    try {
        // Check if user is logged in
        session_start();
        $user_email = '';
        
        if (isset($_SESSION['student_id'])) {
            $user_email = $_SESSION['student_email'] ?? '';
        } elseif (isset($_SESSION['doctor_id'])) {
            $user_email = $_SESSION['doctor_email'] ?? '';
        }
        
        if (empty($user_email)) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'User not logged in']);
            return;
        }
        
        $page = intval($_GET['page'] ?? 1);
        $limit = intval($_GET['limit'] ?? 10);
        $sort = $_GET['sort'] ?? 'created_at';
        $order = $_GET['order'] ?? 'DESC';
        
        $allowed_sorts = ['created_at', 'average_rating', 'total_ratings', 'view_count', 'title'];
        $allowed_orders = ['ASC', 'DESC'];
        
        if (!in_array($sort, $allowed_sorts)) $sort = 'created_at';
        if (!in_array($order, $allowed_orders)) $order = 'DESC';
        
        // Ensure limit and page are integers to prevent SQL injection
        $limit = intval($limit);
        $page = intval($page);
        if ($limit <= 0) $limit = 10;
        if ($limit > 100) $limit = 100;
        if ($page <= 0) $page = 1;
        
        $offset = ($page - 1) * $limit;
        
        // Get total count for user's schedules
        $count_query = "SELECT COUNT(*) as total FROM shared_schedules WHERE student_email = ? AND is_active = TRUE";
        $count_stmt = $db->prepare($count_query);
        $count_stmt->execute([$user_email]);
        $total = $count_stmt->fetch()['total'];
        
        // Get user's schedules with stats
        $query = "SELECT 
            ss.id,
            ss.title,
            ss.student_name,
            ss.created_at,
            ss.view_count,
            ss.total_hours,
            ss.semester,
            ss.description,
            COUNT(DISTINCT sr.id) as total_ratings,
            COALESCE(AVG(sr.rating), 0) as average_rating,
            COUNT(DISTINCT sc.id) as total_comments
        FROM shared_schedules ss
        LEFT JOIN schedule_ratings sr ON ss.id = sr.schedule_id
        LEFT JOIN schedule_comments sc ON ss.id = sc.schedule_id AND sc.is_deleted = FALSE
        WHERE ss.student_email = ? AND ss.is_active = TRUE
        GROUP BY ss.id, ss.title, ss.student_name, ss.created_at, ss.view_count, ss.total_hours, ss.semester, ss.description
        ORDER BY $sort $order 
        LIMIT $limit OFFSET $offset";
        
        $stmt = $db->prepare($query);
        $stmt->execute([$user_email]);
        $schedules = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'data' => $schedules,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => ceil($total / $limit),
                'total_items' => $total,
                'items_per_page' => $limit
            ]
        ]);
    } catch (Exception $e) {
        error_log('Error in getMySchedules: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function getUserRating($db) {
    try {
        $schedule_id = intval($_GET['schedule_id'] ?? 0);
        
        if ($schedule_id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid schedule ID']);
            return;
        }
        
        // Get user identifier
        session_start();
        $user_email = '';
        $user_name = '';
        
        if (isset($_SESSION['student_id'])) {
            $user_email = $_SESSION['student_email'] ?? '';
            $user_name = $_SESSION['student_name'] ?? '';
        } elseif (isset($_SESSION['doctor_id'])) {
            $user_email = $_SESSION['doctor_email'] ?? '';
            $user_name = $_SESSION['doctor_name'] ?? '';
        }
        
        // For anonymous users, try to identify by name from request
        if (empty($user_email)) {
            $user_name = trim($_GET['user_name'] ?? '');
            if (empty($user_name)) {
                echo json_encode(['success' => true, 'data' => null]);
                return;
            }
        }
        
        // Get user's existing rating for this schedule
        if (!empty($user_email)) {
            // For logged-in users, search by email
            $query = "SELECT * FROM schedule_ratings WHERE schedule_id = ? AND student_email = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$schedule_id, $user_email]);
        } else {
            // For anonymous users, search by name and anonymous email pattern
            $query = "SELECT * FROM schedule_ratings WHERE schedule_id = ? AND student_name = ? AND student_email LIKE 'anonymous_%'";
            $stmt = $db->prepare($query);
            $stmt->execute([$schedule_id, $user_name]);
        }
        
        $rating = $stmt->fetch();
        
        if ($rating) {
            echo json_encode([
                'success' => true,
                'data' => [
                    'id' => $rating['id'],
                    'rating' => $rating['rating'],
                    'comment' => $rating['comment'],
                    'created_at' => $rating['created_at'],
                    'updated_at' => $rating['updated_at']
                ]
            ]);
        } else {
            echo json_encode(['success' => true, 'data' => null]);
        }
    } catch (Exception $e) {
        error_log('Error in getUserRating: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function uploadPdfSchedule($db) {
    try {
        // Validate required fields
        $required_fields = ['student_name', 'title'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
                return;
            }
        }
        
        // Check if file was uploaded
        if (!isset($_FILES['pdf_file']) || $_FILES['pdf_file']['error'] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'No PDF file uploaded or upload error']);
            return;
        }
        
        $file = $_FILES['pdf_file'];
        
        // Validate file type
        $allowed_types = ['application/pdf'];
        $file_type = $file['type'];
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($file_type, $allowed_types) || $file_extension !== 'pdf') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Only PDF files are allowed']);
            return;
        }
        
        // Validate file size (max 20MB)
        $max_size = 20 * 1024 * 1024; // 20MB
        if ($file['size'] > $max_size) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'File size must be less than 20MB']);
            return;
        }
        
        // Create uploads directory if it doesn't exist
        $upload_dir = 'uploads/schedules/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        // Generate unique filename
        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $unique_filename = 'schedule_' . uniqid() . '_' . time() . '.' . $file_extension;
        $file_path = $upload_dir . $unique_filename;
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $file_path)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to save uploaded file']);
            return;
        }
        
        // Get form data
        $student_id = intval($_POST['student_id'] ?? 0);
        $student_name = trim($_POST['student_name']);
        $student_email = trim($_POST['student_email'] ?? '');
        $title = trim($_POST['title']);
        $description = trim($_POST['description'] ?? '');
        $semester = trim($_POST['semester'] ?? 'Current');
        $total_hours = intval($_POST['total_hours'] ?? 0);
        
        // Validate email if provided
        if (!empty($student_email) && !filter_var($student_email, FILTER_VALIDATE_EMAIL)) {
            // Clean up uploaded file
            unlink($file_path);
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid email format']);
            return;
        }
        
        // Use anonymous email if not provided
        if (empty($student_email)) {
            $student_email = 'anonymous_' . time() . '@anonymous.local';
        }
        
        // Insert into database
        $query = "INSERT INTO shared_schedules 
                  (student_id, student_name, student_email, title, description, pdf_file_path, schedule_type, total_hours, semester) 
                  VALUES (?, ?, ?, ?, ?, ?, 'pdf_upload', ?, ?)";
        
        $stmt = $db->prepare($query);
        $success = $stmt->execute([
            $student_id,
            $student_name,
            $student_email,
            $title,
            $description,
            $file_path,
            $total_hours,
            $semester
        ]);
        
        if ($success) {
            $schedule_id = $db->lastInsertId();
            echo json_encode([
                'success' => true,
                'message' => 'PDF schedule uploaded successfully',
                'schedule_id' => $schedule_id
            ]);
        } else {
            // Clean up uploaded file if database insert failed
            unlink($file_path);
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to save schedule to database']);
        }
        
    } catch (Exception $e) {
        // Clean up uploaded file if there was an error
        if (isset($file_path) && file_exists($file_path)) {
            unlink($file_path);
        }
        error_log('Error in uploadPdfSchedule: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
    }
}

?>
