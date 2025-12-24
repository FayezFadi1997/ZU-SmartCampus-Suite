<?php
session_start();
require_once 'models/BookChat.php';
require_once 'models/BookDonation.php';

header('Content-Type: application/json');

// Check if student is logged in
if (!isset($_SESSION['student_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$bookChat = new BookChat();
$bookDonation = new BookDonation();
$student_id = $_SESSION['student_id'];

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'send_message':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            exit();
        }
        
        $book_id = $_POST['book_id'] ?? 0;
        $receiver_id = $_POST['receiver_id'] ?? 0;
        $message = trim($_POST['message'] ?? '');
        
        if (empty($message) || $book_id <= 0 || $receiver_id <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid input']);
            exit();
        }
        
        // Verify book exists and is not owned by sender
        $book = $bookDonation->getBookById($book_id);
        if (!$book) {
            http_response_code(404);
            echo json_encode(['error' => 'Book not found']);
            exit();
        }
        
        if ($bookChat->sendMessage($book_id, $student_id, $receiver_id, $message)) {
            echo json_encode(['success' => true, 'message' => 'Message sent']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to send message']);
        }
        break;
        
    case 'get_messages':
        $book_id = $_GET['book_id'] ?? 0;
        $other_student_id = $_GET['other_student_id'] ?? 0;
        $since_id = $_GET['since_id'] ?? 0;
        
        if ($book_id <= 0 || $other_student_id <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid input']);
            exit();
        }
        
        $messages = $bookChat->getMessages($book_id, $student_id, $other_student_id, $since_id);
        
        // Mark messages as read
        $bookChat->markAsRead($book_id, $other_student_id, $student_id);
        
        echo json_encode(['messages' => $messages]);
        break;
        
    case 'get_conversations':
        $conversations = $bookChat->getConversations($student_id);
        echo json_encode(['conversations' => $conversations]);
        break;
        
    case 'mark_read':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            exit();
        }
        
        $book_id = $_POST['book_id'] ?? 0;
        $sender_id = $_POST['sender_id'] ?? 0;
        
        if ($book_id <= 0 || $sender_id <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid input']);
            exit();
        }
        
        if ($bookChat->markAsRead($book_id, $sender_id, $student_id)) {
            echo json_encode(['success' => true]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to mark as read']);
        }
        break;
        
    case 'get_unread_count':
        $count = $bookChat->getUnreadCount($student_id);
        echo json_encode(['unread_count' => $count]);
        break;
        
    case 'conversation_exists':
        $book_id = $_GET['book_id'] ?? 0;
        $other_student_id = $_GET['other_student_id'] ?? 0;
        
        if ($book_id <= 0 || $other_student_id <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid input']);
            exit();
        }
        
        $exists = $bookChat->conversationExists($book_id, $student_id, $other_student_id);
        echo json_encode(['exists' => $exists]);
        break;
        
    case 'get_conversation_details':
        $book_id = $_GET['book_id'] ?? 0;
        $other_student_id = $_GET['other_student_id'] ?? 0;
        
        if ($book_id <= 0 || $other_student_id <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid input']);
            exit();
        }
        
        $details = $bookChat->getConversationDetails($book_id, $student_id, $other_student_id);
        echo json_encode(['details' => $details]);
        break;
        
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
        break;
}
?>
