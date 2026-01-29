<?php
// student_response.php
session_start();
require_once("../config/db.php");

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$student_id = (int)$_SESSION['user_id'];
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$response = isset($_POST['response']) ? trim($_POST['response']) : '';

if (!$id || !in_array($response, ['accepted','denied'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid parameters']);
    exit();
}

// Verify message belongs to this student
$stmt = $conn->prepare("SELECT recruiter_id, project_id FROM recruiter_messages WHERE id = ? AND student_id = ?");
$stmt->bind_param("ii", $id, $student_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Message not found']);
    $stmt->close();
    exit();
}
$row = $result->fetch_assoc();
$recruiter_id = (int)$row['recruiter_id'];
$project_id = (int)$row['project_id'];
$stmt->close();

// Update recruiter_messages: set student_response and mark as read
$update = $conn->prepare("UPDATE recruiter_messages SET student_response = ?, read_status = 1 WHERE id = ? AND student_id = ?");
$update->bind_param("sii", $response, $id, $student_id);
if (!$update->execute()) {
    echo json_encode(['status' => 'error', 'message' => 'Could not update message']);
    $update->close();
    exit();
}
$update->close();

// If accepted, ensure recruiter_projects row exists (so recruiter sees the relation and can "Hire")
if ($response === 'accepted') {
    // Upsert into recruiter_projects (simple approach: check then insert)
    $q = $conn->prepare("SELECT id FROM recruiter_projects WHERE recruiter_id = ? AND project_id = ?");
    $q->bind_param("ii", $recruiter_id, $project_id);
    $q->execute();
    $res = $q->get_result();
    if ($res->num_rows === 0) {
        $q->close();
        $ins = $conn->prepare("INSERT INTO recruiter_projects (recruiter_id, project_id, status) VALUES (?, ?, 'interested')");
        $ins->bind_param("ii", $recruiter_id, $project_id);
        $ins->execute();
        $ins->close();
    } else {
        // if exists, optionally update status to 'interested' if not already
        $qrow = $res->fetch_assoc();
        $q->close();
        $upd = $conn->prepare("UPDATE recruiter_projects SET status = 'interested' WHERE recruiter_id = ? AND project_id = ?");
        $upd->bind_param("ii", $recruiter_id, $project_id);
        $upd->execute();
        $upd->close();
    }
}

// Return success and a little message for UI
$msg = $response === 'accepted' ? 'Accepted — recruiter will be notified and can choose to hire.' : 'Denied.';
echo json_encode(['status' => 'success', 'message' => $msg]);
exit();
