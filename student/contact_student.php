<?php
session_start();
require_once("../config/db.php");

// Only allow recruiters
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'recruiter') {
    header("Location: ../index.php");
    exit();
}

// Check if the required columns exist
 $check_columns = $conn->query("SHOW COLUMNS FROM recruiter_messages LIKE 'student_response'");
if ($check_columns->num_rows == 0) {
    $conn->query("ALTER TABLE recruiter_messages ADD COLUMN student_response VARCHAR(20) DEFAULT NULL");
}

 $check_columns = $conn->query("SHOW COLUMNS FROM recruiter_messages LIKE 'contact_viewed'");
if ($check_columns->num_rows == 0) {
    $conn->query("ALTER TABLE recruiter_messages ADD COLUMN contact_viewed TINYINT(1) DEFAULT 0");
}

 $recruiter_id = $_SESSION['user_id'];
 $project_id = $_GET['id'] ?? 0;

// Fetch project details
 $stmt = $conn->prepare("SELECT * FROM projects WHERE id = ?");
 $stmt->bind_param("i", $project_id);
 $stmt->execute();
 $project = $stmt->get_result()->fetch_assoc();
 $stmt->close();

if (!$project) {
    header("Location: browse_project.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = $_POST['subject'] ?? '';
    $message = $_POST['message'] ?? '';
    
    if (!empty($subject) && !empty($message)) {
        // Insert message with student_response explicitly set to NULL
        $stmt = $conn->prepare("
            INSERT INTO recruiter_messages 
            (recruiter_id, student_id, project_id, subject, message, sent_at, read_status, student_response, contact_viewed) 
            VALUES (?, ?, ?, ?, ?, NOW(), 0, NULL, 0)
        ");
        $stmt->bind_param("iisss", $recruiter_id, $project['student_id'], $project_id, $subject, $message);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Message sent successfully!";
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Failed to send message. Please try again.";
        }
        $stmt->close();
    } else {
        $error = "Please fill in all fields.";
    }
}

// Fetch student details
 $stmt = $conn->prepare("SELECT full_name FROM users WHERE id = ?");
 $stmt->bind_param("i", $project['student_id']);
 $stmt->execute();
 $student = $stmt->get_result()->fetch_assoc();
 $stmt->close();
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
    <p class="text-muted">Send a message to the student about their project</p>
  </div>

  <div class="card p-4">
    <h5>Project: <?php echo htmlspecialchars($project['title']); ?></h5>
    <p class="text-muted">Student: <?php echo htmlspecialchars($student['full_name']); ?></p>
    
    <?php if (isset($error)): ?>
      <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST">
      <div class="mb-3">
        <label for="subject" class="form-label">Subject</label>
        <input type="text" class="form-control" id="subject" name="subject" required>
      </div>
      <div class="mb-3">
        <label for="message" class="form-label">Message</label>
        <textarea class="form-control" id="message" name="message" rows="5" required></textarea>
      </div>
      <div class="d-flex justify-content-between">
        <a href="browse_project.php" class="btn btn-secondary">Back</a>
        <button type="submit" class="btn btn-primary">Send Message</button>
      </div>
    </form>
  </div>
</div>
</body>
</html>