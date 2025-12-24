<?php
session_start();
require_once __DIR__ . '/config/database.php';

// Only logged-in doctor or student can delete their account
if (!isset($_SESSION['doctor_id']) && !isset($_SESSION['student_id'])) {
    header('Location: auth.php');
    exit();
}

$db = new Database();
$pdo = $db->getConnection();

try {
    $pdo->beginTransaction();

    if (isset($_SESSION['doctor_id'])) {
        $doctorId = (int)$_SESSION['doctor_id'];
        // Find all requests for this doctor
        $stmt = $pdo->prepare("SELECT id FROM chat_requests WHERE doctor_id = :did");
        $stmt->execute([':did' => $doctorId]);
        $reqs = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($reqs)) {
            // Delete messages for these requests
            $in = implode(',', array_fill(0, count($reqs), '?'));
            $pdo->prepare("DELETE FROM chat_messages WHERE request_id IN ($in)")->execute($reqs);
            // Delete the requests
            $pdo->prepare("DELETE FROM chat_requests WHERE id IN ($in)")->execute($reqs);
        }
        // Delete doctor account
        $pdo->prepare("DELETE FROM doctors WHERE id = :id")->execute([':id' => $doctorId]);
    } else {
        $studentId = (int)$_SESSION['student_id'];
        // Find all requests for this student
        $stmt = $pdo->prepare("SELECT id FROM chat_requests WHERE student_id = :sid");
        $stmt->execute([':sid' => $studentId]);
        $reqs = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($reqs)) {
            // Delete messages for these requests
            $in = implode(',', array_fill(0, count($reqs), '?'));
            $pdo->prepare("DELETE FROM chat_messages WHERE request_id IN ($in)")->execute($reqs);
            // Delete the requests
            $pdo->prepare("DELETE FROM chat_requests WHERE id IN ($in)")->execute($reqs);
        }
        // Delete student account
        $pdo->prepare("DELETE FROM students WHERE id = :id")->execute([':id' => $studentId]);
    }

    $pdo->commit();

    // Logout after delete
    $_SESSION = [];
    session_destroy();
    header('Location: welcome.php');
    exit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    error_log('Delete account error: ' . $e->getMessage());
    http_response_code(500);
    echo "Error deleting account.";
}
?>


