
<?php
session_start();
require_once("../config/db.php");

// Turn off error display to prevent HTML output
ini_set('display_errors', 0);
error_reporting(0);

// Set header to return JSON
header('Content-Type: application/json');

// Start output buffering
ob_start();

// Function to send JSON response and exit
function sendJsonResponse($success, $data = [], $message = '') {
    ob_end_clean();
    $response = ['success' => $success];
    if (!empty($data)) {
        $response = array_merge($response, $data);
    }
    if (!empty($message)) {
        $response['message'] = $message;
    }
    echo json_encode($response);
    exit();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'recruiter') {
    sendJsonResponse(false, [], 'Unauthorized access');
}

// Check if phone column exists in users table
 $check_phone = $conn->query("SHOW COLUMNS FROM users LIKE 'phone'");
if ($check_phone->num_rows == 0) {
    // Add the missing column
    $conn->query("ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $message_id = $_POST['id'];
    $recruiter_id = $_SESSION['user_id'];
    
    // Verify this message belongs to the current recruiter and student is interested (accepted)
    $stmt = $conn->prepare("
        SELECT rm.student_id, u.email, u.phone 
        FROM recruiter_messages rm 
        JOIN users u ON rm.student_id = u.id 
        WHERE rm.id = ? AND rm.recruiter_id = ? AND rm.student_response = 'accepted'
    ");
    $stmt->bind_param("ii", $message_id, $recruiter_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $msg = $result->fetch_assoc();
        
        // Mark contact as viewed
        $update = $conn->prepare("UPDATE recruiter_messages SET contact_viewed = 1 WHERE id = ?");
        $update->bind_param("i", $message_id);
        $update->execute();
        $update->close();
        
        sendJsonResponse(true, [
            'email' => $msg['email'],
            'phone' => $msg['phone'] ?? null
        ]);
    } else {
        sendJsonResponse(false, [], 'Message not found or student not interested');
    }
    $stmt->close();
} else {
    sendJsonResponse(false, [], 'Invalid request');
}
?>