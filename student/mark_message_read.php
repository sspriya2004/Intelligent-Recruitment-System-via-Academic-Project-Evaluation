<?php
// mark_message_read.php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo 'error';
    exit();
}

$student_id = (int)$_SESSION['user_id'];
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if (!$id) {
    echo 'error';
    exit();
}

// Verify ownership
$stmt = $conn->prepare("SELECT id FROM recruiter_messages WHERE id = ? AND student_id = ?");
$stmt->bind_param("ii", $id, $student_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
    echo 'error';
    $stmt->close();
    exit();
}
$stmt->close();

$upd = $conn->prepare("UPDATE recruiter_messages SET read_status = 1 WHERE id = ? AND student_id = ?");
$upd->bind_param("ii", $id, $student_id);
$ok = $upd->execute();
$upd->close();

echo $ok ? 'success' : 'error';
exit();
