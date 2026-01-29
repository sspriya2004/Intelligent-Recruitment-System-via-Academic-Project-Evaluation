<?php
// Turn off error display to prevent HTML output
ini_set('display_errors', 0);
error_reporting(0);

session_start();
require_once("../config/db.php");

// Set header to return JSON
header('Content-Type: application/json');

// Start output buffering
ob_start();

// Function to send JSON response and exit
function sendJsonResponse($success, $message = '') {
    ob_end_clean();
    echo json_encode(['success' => $success, 'message' => $message]);
    exit();
}

// Check if user is logged in as student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    sendJsonResponse(false, 'Unauthorized access');
}

// Check if required parameters are present
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id']) || !isset($_POST['response'])) {
    sendJsonResponse(false, 'Invalid request');
}

 $message_id = intval($_POST['id']);
 $response = $_POST['response'];
 $student_id = $_SESSION['user_id'];

// Map the response values to match the ENUM values
if ($response === 'interested') {
    $dbResponse = 'accepted';
} elseif ($response === 'not_interested') {
    $dbResponse = 'denied';
} else {
    sendJsonResponse(false, 'Invalid response');
}

// Verify this message belongs to the current student
 $stmt = $conn->prepare("SELECT student_id, recruiter_id FROM recruiter_messages WHERE id = ?");
if (!$stmt) {
    sendJsonResponse(false, 'Database error: ' . $conn->error);
}
 $stmt->bind_param("i", $message_id);
 $stmt->execute();
 $result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendJsonResponse(false, 'Message not found');
    $stmt->close();
}

 $msg = $result->fetch_assoc();
 $stmt->close();

if ($msg['student_id'] != $student_id) {
    sendJsonResponse(false, 'Unauthorized message');
}

// Update the message with student response and mark as read
 $stmt = $conn->prepare("UPDATE recruiter_messages SET student_response = ?, read_status = 1 WHERE id = ?");
if (!$stmt) {
    sendJsonResponse(false, 'Database error: ' . $conn->error);
}
 $stmt->bind_param("si", $dbResponse, $message_id);

if ($stmt->execute()) {
    // If student is interested, add to placement tracking
    if ($dbResponse === 'accepted') {
        // Check if student is already in placement tracking
        $checkStmt = $conn->prepare("SELECT id FROM placements WHERE student_id = ? AND recruiter_id = ? AND status = 'interested'");
        $checkStmt->bind_param("ii", $student_id, $msg['recruiter_id']);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows == 0) {
            // Add to placement tracking
            $insertStmt = $conn->prepare("
                INSERT INTO placements 
                (student_id, recruiter_id, status, created_at) 
                VALUES (?, ?, 'interested', NOW())
            ");
            $insertStmt->bind_param("ii", $student_id, $msg['recruiter_id']);
            $insertStmt->execute();
            $insertStmt->close();
        }
        $checkStmt->close();
    }
    
    sendJsonResponse(true);
} else {
    sendJsonResponse(false, 'Update failed: ' . $stmt->error);
}

 $stmt->close();
?>