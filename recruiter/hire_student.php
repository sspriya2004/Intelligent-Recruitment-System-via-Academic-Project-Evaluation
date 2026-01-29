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
function sendJsonResponse($success, $message = '') {
    ob_end_clean();
    echo json_encode(['success' => $success, 'message' => $message]);
    exit();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'recruiter') {
    sendJsonResponse(false, 'Unauthorized access');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && isset($_POST['student_id']) && isset($_POST['company'])) {
    $message_id = $_POST['id'];
    $student_id = $_POST['student_id'];
    $company = urldecode($_POST['company']);
    $recruiter_id = $_SESSION['user_id'];
    
    // Verify this message belongs to the current recruiter and student is interested (accepted)
    $stmt = $conn->prepare("
        SELECT rm.project_id, p.title 
        FROM recruiter_messages rm 
        JOIN projects p ON rm.project_id = p.id 
        WHERE rm.id = ? AND rm.recruiter_id = ? AND rm.student_response = 'accepted' AND rm.student_id = ?
    ");
    $stmt->bind_param("iii", $message_id, $recruiter_id, $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $msg = $result->fetch_assoc();
        
        // Check if student is already hired by this company
        $check = $conn->prepare("SELECT id FROM placements WHERE student_id = ? AND company = ?");
        $check->bind_param("is", $student_id, $company);
        $check->execute();
        $check_result = $check->get_result();
        
        if ($check_result->num_rows == 0) {
            // Insert new placement record
            $role = "Professional"; // Default role, can be customized later
            $offer_details = "Offer based on project: " . $msg['title'];
            $status = "hired";
            
            $insert = $conn->prepare("
                INSERT INTO placements (student_id, company, role_offered, offer_details, status, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $insert->bind_param("issss", $student_id, $company, $role, $offer_details, $status);
            
            if ($insert->execute()) {
                sendJsonResponse(true);
            } else {
                sendJsonResponse(false, 'Database error: ' . $insert->error);
            }
            $insert->close();
        } else {
            sendJsonResponse(false, 'Student already hired by this company');
        }
        $check->close();
    } else {
        sendJsonResponse(false, 'Message not found or student not interested');
    }
    $stmt->close();
} else {
    sendJsonResponse(false, 'Invalid request');
}
?>