<?php
session_start();
require_once("../config/db.php");

// Only allow recruiters
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'recruiter') {
    header("Location: ../index.php");
    exit();
}

// Fix auto-increment if needed
function fixAutoIncrement($conn, $table) {
    $result = $conn->query("SELECT MAX(id) as max_id FROM $table");
    $row = $result->fetch_assoc();
    $max_id = $row['max_id'] ?? 0;
    $next_id = $max_id + 1;
    $conn->query("ALTER TABLE $table AUTO_INCREMENT = $next_id");
}

fixAutoIncrement($conn, 'recruiter_messages');

 $project_id = $_GET['id'] ?? 0;

// Fetch student info for the project
 $stmt = $conn->prepare("
    SELECT u.id AS student_id, u.full_name, u.email, p.title AS project_title
    FROM projects p
    JOIN users u ON p.student_id = u.id
    WHERE p.id = ?
");
 $stmt->bind_param("i", $project_id);
 $stmt->execute();
 $result = $stmt->get_result();
 $student = $result->fetch_assoc();

// Handle form submission
 $success = $error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);

    if (empty($subject) || empty($message)) {
        $error = "Both subject and message are required.";
    } else {
        try {
            $stmt = $conn->prepare("
                INSERT INTO recruiter_messages 
                (recruiter_id, student_id, project_id, subject, message) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->bind_param(
                "iiiss",
                $_SESSION['user_id'], 
                $student['student_id'], 
                $project_id, 
                $subject, 
                $message
            );

            if ($stmt->execute()) {
                $success = "Message successfully sent to the student.";
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Failed to send the message. Please try again.";
            }
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            // Handle duplicate entry error
            if ($e->getCode() == 1062) {
                // Reset auto-increment and retry
                fixAutoIncrement($conn, 'recruiter_messages');
                
                // Retry the insert
                $stmt = $conn->prepare("
                    INSERT INTO recruiter_messages 
                    (recruiter_id, student_id, project_id, subject, message) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->bind_param(
                    "iiiss",
                    $_SESSION['user_id'], 
                    $student['student_id'], 
                    $project_id, 
                    $subject, 
                    $message
                );

                if ($stmt->execute()) {
                    $success = "Message successfully sent to the student.";
                    header("Location: dashboard.php");
                    exit();
                } else {
                    $error = "Failed to send the message after retry. Please try again.";
                }
                $stmt->close();
            } else {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Contact Student - Recruiter</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { background-color: #f8f9fa; font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; }
.page-header { text-align: center; margin-bottom: 30px; }
.page-header h2 { color: #0d6efd; font-weight: 600; }
.card { border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
</style>
</head>
<body>
<?php include("../includes/navbar.php"); ?>

<div class="container mt-4">
  <div class="page-header">
    <h2><i class="bi bi-envelope"></i> Contact Student</h2>
    <p class="text-muted">Send a message regarding the project: <strong><?php echo htmlspecialchars($student['project_title']); ?></strong></p>
  </div>

  <div class="card p-4 mb-4">
    <?php if ($success): ?>
      <div class="alert alert-success"><?php echo $success; ?></div>
    <?php elseif ($error): ?>
      <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="mb-3">
        <label class="form-label"><i class="bi bi-person-circle"></i> Student</label>
        <input type="text" class="form-control" value="<?php echo htmlspecialchars($student['full_name']); ?>" disabled>
      </div>
      <div class="mb-3">
        <label class="form-label"><i class="bi bi-envelope"></i> Email</label>
        <input type="email" class="form-control" value="<?php echo htmlspecialchars($student['email']); ?>" disabled>
      </div>
      <div class="mb-3">
        <label class="form-label"><i class="bi bi-pencil-square"></i> Subject</label>
        <input type="text" name="subject" class="form-control" placeholder="Enter subject" required>
      </div>
      <div class="mb-3">
        <label class="form-label"><i class="bi bi-chat-left-text"></i> Message</label>
        <textarea name="message" class="form-control" rows="5" placeholder="Write your message..." required></textarea>
      </div>
      <button type="submit" class="btn btn-primary w-100"><i class="bi bi-send"></i> Send Message</button>
    </form>
  </div>
</div>
</body>
</html>