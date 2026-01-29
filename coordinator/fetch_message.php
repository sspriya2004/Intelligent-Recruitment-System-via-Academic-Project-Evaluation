<?php
require_once("../config/db.php");

header('Content-Type: application/json');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
    exit();
}

// Assuming recruiter_messages table has recruiter_id, student_id, and message fields
$stmt = $conn->prepare("
    SELECT rm.message, u.full_name AS recruiter_name, u.company_name
    FROM recruiter_messages rm
    JOIN users u ON rm.recruiter_id = u.id
    WHERE rm.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $msg = htmlspecialchars($row['message']);
    echo json_encode(['status' => 'success', 'message' => "<strong>{$row['recruiter_name']}</strong> ({$row['company_name']}):<br>$msg"]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Message not found.']);
}
$stmt->close();
$conn->close();
?>
