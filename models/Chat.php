<?php
require_once __DIR__ . '/../config/database.php';

class Chat {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function createRequest($studentId, $doctorId) {
        try {
            $stmt = $this->conn->prepare("INSERT INTO chat_requests (student_id, doctor_id) VALUES (:student_id, :doctor_id)");
            $stmt->bindParam(':student_id', $studentId, PDO::PARAM_INT);
            $stmt->bindParam(':doctor_id', $doctorId, PDO::PARAM_INT);
            if ($stmt->execute()) {
                return $this->conn->lastInsertId();
            }
        } catch (PDOException $e) {
            error_log('Chat createRequest error: ' . $e->getMessage());
        }
        return false;
    }

    public function getRequestsForDoctor($doctorId, $status = 'pending') {
        try {
            $stmt = $this->conn->prepare("SELECT cr.*, s.name AS student_name, s.email AS student_email
                                          FROM chat_requests cr
                                          JOIN students s ON s.id = cr.student_id
                                          WHERE cr.doctor_id = :doctor_id AND cr.status = :status
                                          ORDER BY cr.created_at DESC");
            $stmt->bindParam(':doctor_id', $doctorId, PDO::PARAM_INT);
            $stmt->bindParam(':status', $status, PDO::PARAM_STR);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Chat getRequestsForDoctor error: ' . $e->getMessage());
            return [];
        }
    }

    public function getAcceptedChatsForDoctor($doctorId) {
        try {
            $stmt = $this->conn->prepare("SELECT cr.*, s.name AS student_name
                                          FROM chat_requests cr
                                          JOIN students s ON s.id = cr.student_id
                                          WHERE cr.doctor_id = :doctor_id AND cr.status = 'accepted'
                                          ORDER BY cr.created_at DESC");
            $stmt->bindParam(':doctor_id', $doctorId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Chat getAcceptedChatsForDoctor error: ' . $e->getMessage());
            return [];
        }
    }

    public function deleteChatByDoctor($requestId, $doctorId) {
        try {
            $this->conn->beginTransaction();
            $check = $this->conn->prepare("SELECT id FROM chat_requests WHERE id = :id AND doctor_id = :did");
            $check->bindParam(':id', $requestId, PDO::PARAM_INT);
            $check->bindParam(':did', $doctorId, PDO::PARAM_INT);
            $check->execute();
            if ($check->rowCount() === 0) { $this->conn->rollBack(); return false; }

            $delMsg = $this->conn->prepare("DELETE FROM chat_messages WHERE request_id = :rid");
            $delMsg->bindParam(':rid', $requestId, PDO::PARAM_INT);
            $delMsg->execute();

            $delReq = $this->conn->prepare("DELETE FROM chat_requests WHERE id = :id AND doctor_id = :did");
            $delReq->bindParam(':id', $requestId, PDO::PARAM_INT);
            $delReq->bindParam(':did', $doctorId, PDO::PARAM_INT);
            $ok = $delReq->execute();
            $this->conn->commit();
            return $ok;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log('Chat deleteChatByDoctor error: ' . $e->getMessage());
            return false;
        }
    }

    public function deleteChatByStudent($requestId, $studentId) {
        try {
            $this->conn->beginTransaction();
            $check = $this->conn->prepare("SELECT id FROM chat_requests WHERE id = :id AND student_id = :sid");
            $check->bindParam(':id', $requestId, PDO::PARAM_INT);
            $check->bindParam(':sid', $studentId, PDO::PARAM_INT);
            $check->execute();
            if ($check->rowCount() === 0) { $this->conn->rollBack(); return false; }

            $delMsg = $this->conn->prepare("DELETE FROM chat_messages WHERE request_id = :rid");
            $delMsg->bindParam(':rid', $requestId, PDO::PARAM_INT);
            $delMsg->execute();

            $delReq = $this->conn->prepare("DELETE FROM chat_requests WHERE id = :id AND student_id = :sid");
            $delReq->bindParam(':id', $requestId, PDO::PARAM_INT);
            $delReq->bindParam(':sid', $studentId, PDO::PARAM_INT);
            $ok = $delReq->execute();
            $this->conn->commit();
            return $ok;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log('Chat deleteChatByStudent error: ' . $e->getMessage());
            return false;
        }
    }

    public function updateRequestStatus($requestId, $doctorId, $status) {
        try {
            $stmt = $this->conn->prepare("UPDATE chat_requests SET status = :status WHERE id = :id AND doctor_id = :doctor_id");
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':id', $requestId, PDO::PARAM_INT);
            $stmt->bindParam(':doctor_id', $doctorId, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('Chat updateRequestStatus error: ' . $e->getMessage());
            return false;
        }
    }

    public function getAcceptedRequestBetween($studentId, $doctorId) {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM chat_requests WHERE student_id = :sid AND doctor_id = :did AND status = 'accepted' ORDER BY created_at DESC LIMIT 1");
            $stmt->bindParam(':sid', $studentId, PDO::PARAM_INT);
            $stmt->bindParam(':did', $doctorId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Chat getAcceptedRequestBetween error: ' . $e->getMessage());
            return false;
        }
    }

    public function getPendingRequestBetween($studentId, $doctorId) {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM chat_requests WHERE student_id = :sid AND doctor_id = :did AND status = 'pending' ORDER BY created_at DESC LIMIT 1");
            $stmt->bindParam(':sid', $studentId, PDO::PARAM_INT);
            $stmt->bindParam(':did', $doctorId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Chat getPendingRequestBetween error: ' . $e->getMessage());
            return false;
        }
    }

    public function getRequestById($requestId) {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM chat_requests WHERE id = :id");
            $stmt->bindParam(':id', $requestId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Chat getRequestById error: ' . $e->getMessage());
            return false;
        }
    }

    public function sendMessage($requestId, $senderType, $senderId, $message) {
        try {
            $stmt = $this->conn->prepare("INSERT INTO chat_messages (request_id, sender_type, sender_id, message) VALUES (:rid, :stype, :sid, :msg)");
            $stmt->bindParam(':rid', $requestId, PDO::PARAM_INT);
            $stmt->bindParam(':stype', $senderType);
            $stmt->bindParam(':sid', $senderId, PDO::PARAM_INT);
            $stmt->bindParam(':msg', $message);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('Chat sendMessage error: ' . $e->getMessage());
            return false;
        }
    }

    public function getMessages($requestId, $afterId = 0, $limit = null) {
        try {
            if ($afterId > 0) {
                $sql = "SELECT * FROM chat_messages WHERE request_id = :rid AND id > :after ORDER BY id DESC";
                if ($limit) $sql .= " LIMIT :limit";
                $stmt = $this->conn->prepare($sql);
                $stmt->bindParam(':after', $afterId, PDO::PARAM_INT);
            } else {
                $sql = "SELECT * FROM chat_messages WHERE request_id = :rid ORDER BY id DESC";
                if ($limit) $sql .= " LIMIT :limit";
                $stmt = $this->conn->prepare($sql);
            }
            $stmt->bindParam(':rid', $requestId, PDO::PARAM_INT);
            if ($limit) $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Chat getMessages error: ' . $e->getMessage());
            return [];
        }
    }

    public function getRequestsForStudent($studentId, $status = 'pending') {
        try {
            $stmt = $this->conn->prepare("SELECT cr.*, d.name AS doctor_name, d.email AS doctor_email, d.specialization
                                          FROM chat_requests cr
                                          JOIN doctors d ON d.id = cr.doctor_id
                                          WHERE cr.student_id = :student_id AND cr.status = :status
                                          ORDER BY cr.created_at DESC");
            $stmt->bindParam(':student_id', $studentId, PDO::PARAM_INT);
            $stmt->bindParam(':status', $status, PDO::PARAM_STR);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Chat getRequestsForStudent error: ' . $e->getMessage());
            return [];
        }
    }

    public function getAcceptedChatsForStudent($studentId) {
        try {
            $stmt = $this->conn->prepare("SELECT cr.*, d.name AS doctor_name, d.specialization
                                          FROM chat_requests cr
                                          JOIN doctors d ON d.id = cr.doctor_id
                                          WHERE cr.student_id = :student_id AND cr.status = 'accepted'
                                          ORDER BY cr.created_at DESC");
            $stmt->bindParam(':student_id', $studentId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Chat getAcceptedChatsForStudent error: ' . $e->getMessage());
            return [];
        }
    }

    public function getAllRequestsForStudent($studentId) {
        try {
            $stmt = $this->conn->prepare("SELECT cr.*, d.name AS doctor_name, d.email AS doctor_email, d.specialization
                                          FROM chat_requests cr
                                          JOIN doctors d ON d.id = cr.doctor_id
                                          WHERE cr.student_id = :student_id
                                          ORDER BY cr.created_at DESC");
            $stmt->bindParam(':student_id', $studentId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Chat getAllRequestsForStudent error: ' . $e->getMessage());
            return [];
        }
    }

    public function getPendingRequestsCount($doctorId) {
        try {
            $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM chat_requests WHERE doctor_id = :doctor_id AND status = 'pending'");
            $stmt->bindParam(':doctor_id', $doctorId, PDO::PARAM_INT);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] ?? 0;
        } catch (PDOException $e) {
            error_log('Chat getPendingRequestsCount error: ' . $e->getMessage());
            return 0;
        }
    }
}
