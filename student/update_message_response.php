<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo "unauthorized";
    exit();
}

if (isset($_POST['id']) && isset($_POST['response'])) {
    $msg_id = intval($_POST['id']);
    $response = $_POST['response'];

    if (!in_array($response, ['accepted', 'denied'])) {
        echo "invalid";
        exit();
    }

    $stmt = $conn->prepare("UPDATE recruiter_messages SET student_response=? WHERE id=? AND student_id=?");
    $stmt->bind_param("sii", $response, $msg_id, $_SESSION['user_id']);
    if ($stmt->execute()) {
        echo "success";
    } else {
        echo "error";
    }
    $stmt->close();
}
?>
