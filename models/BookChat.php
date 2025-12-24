<?php
require_once __DIR__ . '/../config/database.php';

class BookChat {
    private $conn;
    private $table_name = "book_chats";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Send a message
    public function sendMessage($book_id, $sender_id, $receiver_id, $message) {
        try {
            $query = "INSERT INTO " . $this->table_name . " (book_id, sender_id, receiver_id, message) VALUES (?, ?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$book_id, $sender_id, $receiver_id, $message]);
        } catch (PDOException $e) {
            error_log("Error sending message: " . $e->getMessage());
            return false;
        }
    }

    // Get messages for a book between two students
    public function getMessages($book_id, $student1_id, $student2_id, $since_id = 0) {
        try {
            $query = "SELECT bc.*, s.name as sender_name 
                     FROM " . $this->table_name . " bc 
                     LEFT JOIN students s ON bc.sender_id = s.id 
                     WHERE bc.book_id = ? 
                     AND ((bc.sender_id = ? AND bc.receiver_id = ?) OR (bc.sender_id = ? AND bc.receiver_id = ?))
                     AND bc.id > ?
                     ORDER BY bc.created_at ASC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$book_id, $student1_id, $student2_id, $student2_id, $student1_id, $since_id]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting messages: " . $e->getMessage());
            return [];
        }
    }

    // Get all conversations for a student
    public function getConversations($student_id) {
        try {
            $query = "SELECT DISTINCT 
                        bc.book_id,
                        bd.title as book_title,
                        bd.author as book_author,
                        bd.course_name,
                        CASE 
                            WHEN bc.sender_id = ? THEN bc.receiver_id 
                            ELSE bc.sender_id 
                        END as other_student_id,
                        s.name as other_student_name,
                        (SELECT message FROM " . $this->table_name . " bc2 
                         WHERE bc2.book_id = bc.book_id 
                         AND ((bc2.sender_id = ? AND bc2.receiver_id = other_student_id) 
                              OR (bc2.sender_id = other_student_id AND bc2.receiver_id = ?))
                         ORDER BY bc2.created_at DESC LIMIT 1) as last_message,
                        (SELECT created_at FROM " . $this->table_name . " bc3 
                         WHERE bc3.book_id = bc.book_id 
                         AND ((bc3.sender_id = ? AND bc3.receiver_id = other_student_id) 
                              OR (bc3.sender_id = other_student_id AND bc3.receiver_id = ?))
                         ORDER BY bc3.created_at DESC LIMIT 1) as last_message_time,
                        (SELECT COUNT(*) FROM " . $this->table_name . " bc4 
                         WHERE bc4.book_id = bc.book_id 
                         AND bc4.sender_id = other_student_id 
                         AND bc4.receiver_id = ? 
                         AND bc4.is_read = 0) as unread_count
                     FROM " . $this->table_name . " bc
                     LEFT JOIN book_donations bd ON bc.book_id = bd.id
                     LEFT JOIN students s ON (CASE WHEN bc.sender_id = ? THEN bc.receiver_id ELSE bc.sender_id END) = s.id
                     WHERE bc.sender_id = ? OR bc.receiver_id = ?
                     ORDER BY last_message_time DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$student_id, $student_id, $student_id, $student_id, $student_id, $student_id, $student_id, $student_id, $student_id]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting conversations: " . $e->getMessage());
            return [];
        }
    }

    // Mark messages as read
    public function markAsRead($book_id, $sender_id, $receiver_id) {
        try {
            $query = "UPDATE " . $this->table_name . " SET is_read = 1 
                     WHERE book_id = ? AND sender_id = ? AND receiver_id = ? AND is_read = 0";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$book_id, $sender_id, $receiver_id]);
        } catch (PDOException $e) {
            error_log("Error marking messages as read: " . $e->getMessage());
            return false;
        }
    }

    // Get unread message count for a student
    public function getUnreadCount($student_id) {
        try {
            $query = "SELECT COUNT(*) as unread_count FROM " . $this->table_name . " 
                     WHERE receiver_id = ? AND is_read = 0";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$student_id]);
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['unread_count'] ?? 0;
        } catch (PDOException $e) {
            error_log("Error getting unread count: " . $e->getMessage());
            return 0;
        }
    }

    // Delete messages for a book
    public function deleteMessages($book_id) {
        try {
            $query = "DELETE FROM " . $this->table_name . " WHERE book_id = ?";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$book_id]);
        } catch (PDOException $e) {
            error_log("Error deleting messages: " . $e->getMessage());
            return false;
        }
    }

    // Check if conversation exists between two students for a book
    public function conversationExists($book_id, $student1_id, $student2_id) {
        try {
            $query = "SELECT COUNT(*) as count FROM " . $this->table_name . " 
                     WHERE book_id = ? 
                     AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$book_id, $student1_id, $student2_id, $student2_id, $student1_id]);
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (PDOException $e) {
            error_log("Error checking conversation: " . $e->getMessage());
            return false;
        }
    }

    // Get conversation details
    public function getConversationDetails($book_id, $student1_id, $student2_id) {
        try {
            $query = "SELECT 
                        bd.title as book_title,
                        bd.author as book_author,
                        bd.course_name,
                        bd.image_path,
                        s1.name as student1_name,
                        s2.name as student2_name,
                        bd.student_id as book_owner_id
                     FROM book_donations bd
                     LEFT JOIN students s1 ON s1.id = ?
                     LEFT JOIN students s2 ON s2.id = ?
                     WHERE bd.id = ?";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$student1_id, $student2_id, $book_id]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting conversation details: " . $e->getMessage());
            return false;
        }
    }
}
