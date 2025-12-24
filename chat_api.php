<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/models/Chat.php';

$chat = new Chat();

function requireStudent() {
    if (!isset($_SESSION['student_id'])) { http_response_code(401); echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit(); }
}
function requireDoctor() {
    if (!isset($_SESSION['doctor_id'])) { http_response_code(401); echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit(); }
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'request':
            requireStudent();
            $doctorId = intval($_POST['doctor_id'] ?? 0);
            if ($doctorId <= 0) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'doctor_id required']); exit(); }
            
            // Check if there's already an accepted chat between this student and doctor
            $existingAccepted = $chat->getAcceptedRequestBetween($_SESSION['student_id'], $doctorId);
            if ($existingAccepted) {
                echo json_encode([
                    'success' => false, 
                    'message' => 'You already have an active chat with this doctor',
                    'existing_chat' => true,
                    'request_id' => $existingAccepted['id']
                ]);
                break;
            }
            
            // Check if there's already a pending request
            $existingPending = $chat->getPendingRequestBetween($_SESSION['student_id'], $doctorId);
            if ($existingPending) {
                echo json_encode([
                    'success' => false, 
                    'message' => 'You already have a pending request with this doctor',
                    'existing_pending' => true,
                    'request_id' => $existingPending['id']
                ]);
                break;
            }
            
            $rid = $chat->createRequest($_SESSION['student_id'], $doctorId);
            echo json_encode(['success'=> (bool)$rid, 'request_id'=> $rid]);
            break;
        case 'list_doctor_requests':
            requireDoctor();
            $status = $_GET['status'] ?? 'pending';
            $rows = $chat->getRequestsForDoctor($_SESSION['doctor_id'], $status);
            echo json_encode(['success'=>true,'data'=>$rows]);
            break;
        case 'accept':
            requireDoctor();
            $rid = intval($_POST['request_id'] ?? 0);
            $ok = $chat->updateRequestStatus($rid, $_SESSION['doctor_id'], 'accepted');
            echo json_encode(['success'=>$ok, 'request_id'=>$rid]);
            break;
        case 'decline':
            requireDoctor();
            $rid = intval($_POST['request_id'] ?? 0);
            $ok = $chat->updateRequestStatus($rid, $_SESSION['doctor_id'], 'declined');
            echo json_encode(['success'=>$ok]);
            break;
        case 'send_message':
            $rid = intval($_POST['request_id'] ?? 0);
            $msg = trim($_POST['message'] ?? '');
            if ($rid <= 0 || $msg === '') { http_response_code(400); echo json_encode(['success'=>false]); exit(); }
            if (isset($_SESSION['student_id'])) {
                $ok = $chat->sendMessage($rid, 'student', $_SESSION['student_id'], $msg);
            } elseif (isset($_SESSION['doctor_id'])) {
                $ok = $chat->sendMessage($rid, 'doctor', $_SESSION['doctor_id'], $msg);
            } else { requireStudent(); }
            echo json_encode(['success'=>$ok]);
            break;
        case 'get_messages':
            $rid = intval($_GET['request_id'] ?? 0);
            $after = intval($_GET['after_id'] ?? 0);
            $rows = $chat->getMessages($rid, $after);
            echo json_encode(['success'=>true,'data'=>$rows]);
            break;
        case 'check_accepted':
            requireStudent();
            $doctorId = intval($_GET['doctor_id'] ?? 0);
            if ($doctorId <= 0) { http_response_code(400); echo json_encode(['success'=>false]); exit(); }
            $row = $chat->getAcceptedRequestBetween($_SESSION['student_id'], $doctorId);
            if ($row) { echo json_encode(['success'=>true,'accepted'=>true,'request_id'=>$row['id']]); }
            else { echo json_encode(['success'=>true,'accepted'=>false]); }
            break;
        case 'cancel_request':
            requireStudent();
            $rid = intval($_POST['request_id'] ?? 0);
            if ($rid <= 0) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'request_id required']); exit(); }
            
            // Verify the request belongs to this student and is pending
            $request = $chat->getRequestById($rid);
            if (!$request || $request['student_id'] != $_SESSION['student_id']) {
                http_response_code(403); 
                echo json_encode(['success'=>false,'message'=>'Unauthorized to cancel this request']); 
                exit(); 
            }
            
            if ($request['status'] !== 'pending') {
                echo json_encode(['success'=>false,'message'=>'Can only cancel pending requests']);
                break;
            }
            
            $ok = $chat->deleteChatByStudent($rid, $_SESSION['student_id']);
            echo json_encode(['success'=>$ok, 'message' => $ok ? 'Request cancelled successfully' : 'Failed to cancel request']);
            break;
            
        case 'delete_chat':
            $rid = intval($_POST['request_id'] ?? 0);
            if ($rid <= 0) { http_response_code(400); echo json_encode(['success'=>false]); exit(); }
            $ok = false;
            if (isset($_SESSION['doctor_id'])) {
                $ok = $chat->deleteChatByDoctor($rid, $_SESSION['doctor_id']);
            } elseif (isset($_SESSION['student_id'])) {
                $ok = $chat->deleteChatByStudent($rid, $_SESSION['student_id']);
            } else { http_response_code(401); echo json_encode(['success'=>false]); exit(); }
            echo json_encode(['success'=>$ok, 'message' => $ok ? 'Chat deleted successfully' : 'Failed to delete chat']);
            break;
        default:
            http_response_code(400);
            echo json_encode(['success'=>false,'message'=>'Invalid action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Server error']);
}
?>


