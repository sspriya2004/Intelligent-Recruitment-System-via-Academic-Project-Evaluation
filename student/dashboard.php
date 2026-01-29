<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../index.php");
    exit();
}

 $student_id = $_SESSION['user_id'];

// Fetch unread messages count
 $stmt = $conn->prepare("SELECT COUNT(*) AS unread_count FROM recruiter_messages WHERE student_id=? AND read_status=0");
 $stmt->bind_param("i", $student_id);
 $stmt->execute();
 $unread_count = $stmt->get_result()->fetch_assoc()['unread_count'] ?? 0;
 $stmt->close();

// Count certificates
 $stmt = $conn->prepare("SELECT COUNT(*) AS cert_count FROM certificates WHERE student_id = ? AND (viewed = 0 OR viewed IS NULL)");
 $stmt->bind_param("i", $student_id);
 $stmt->execute();
 $cert_count = $stmt->get_result()->fetch_assoc()['cert_count'] ?? 0;
 $stmt->close();

// Fetch pending tasks count
 $stmt = $conn->prepare("
   SELECT COUNT(*) AS pending_count
   FROM tasks t
   JOIN projects p ON t.project_id = p.id
   WHERE p.student_id = ? AND t.status = 'pending'
");
 $stmt->bind_param("i", $student_id);
 $stmt->execute();
 $pending_count = $stmt->get_result()->fetch_assoc()['pending_count'] ?? 0;
 $stmt->close();

// Fetch all recruiter messages
 $sql = "SELECT rm.id, rm.subject, rm.message, rm.sent_at, rm.read_status, rm.student_response,
              u.full_name AS recruiter_name, u.company_name, u.company_location, u.company_website,
              p.title AS project_title
       FROM recruiter_messages rm
       JOIN users u ON rm.recruiter_id = u.id
       JOIN projects p ON rm.project_id = p.id
       WHERE rm.student_id = ?
       ORDER BY rm.sent_at DESC";
 $stmt = $conn->prepare($sql);
 $stmt->bind_param("i", $student_id);
 $stmt->execute();
 $messages = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { background-color: #f8f9fa; font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; }
.dashboard-header { text-align: center; margin-bottom: 30px; }
.dashboard-header h2 { font-weight: 600; color: #0d6efd; }
.card-option { transition: transform 0.2s, box-shadow 0.2s; position: relative; }
.card-option:hover { transform: translateY(-5px); box-shadow: 0 6px 18px rgba(0,0,0,0.1); }
.card-option i { font-size: 2rem; color: #0d6efd; margin-bottom: 10px; }
.badge-unread { position: absolute; top: 10px; right: 10px; font-size: 0.8rem; }
.messages-section h4 { margin-bottom: 20px; color: #0d6efd; }
.message-card { border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); margin-bottom: 15px; }
.message-card .card-body { padding: 15px; }
.message-card.unread { border-left: 5px solid #0d6efd; }
.response-buttons { float: right; font-size: 0.85rem; }
.response-buttons button { margin-left: 5px; }
</style>
<script>
function respondToMessage(msgId, response, btn) {
    console.log('Sending response for message ID:', msgId, 'Response:', response);
    
    // Show loading state
    const originalText = btn.innerHTML;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...';
    btn.disabled = true;
    
    const formData = new FormData();
    formData.append('id', msgId);
    formData.append('response', response);
    
    fetch('respond_to_message.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        console.log('Response status:', response.status);
        if (!response.ok) {
            throw new Error('Network response was not ok: ' + response.status);
        }
        return response.json();
    })
    .then(data => {
        console.log('Response data:', data);
        if (data.success) {
            // Remove all response buttons
            const buttonsContainer = btn.parentElement;
            const badgeClass = response === 'interested' ? 'success' : 'secondary';
            const badgeText = response === 'interested' ? 'Interested' : 'Not Interested';
            buttonsContainer.innerHTML = '<span class="badge bg-' + badgeClass + '">' + badgeText + '</span>';
            
            // Mark message as read
            document.getElementById('msg-' + msgId).classList.remove('unread');
            
            // Decrease unread badge
            let badge = document.getElementById('unread-badge');
            if(badge) {
                let count = parseInt(badge.innerText) - 1;
                if(count > 0) badge.innerText = count;
                else badge.remove();
            }
        } else {
            // Show error message
            alert('Error: ' + (data.message || 'Failed to process your response'));
            
            // Reset button
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An unexpected error occurred: ' + error.message + '. Please try again.');
        
        // Reset button
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}
</script>
</head>
<body>
<?php include("../includes/navbar.php"); ?>

<div class="container mt-4">
    <div class="dashboard-header">
        <h2>Welcome, <?php echo $_SESSION['full_name']; ?> 👋</h2>
        <p class="text-muted">Manage your projects, track progress, and view messages from recruiters.</p>
    </div>

<div class="row g-4">
    <!-- Cards -->
    <div class="col-md-4">
        <a href="upload_project.php" class="text-decoration-none">
            <div class="card card-option text-center p-4">
                <i class="bi bi-cloud-upload"></i>
                <h5 class="mt-2">Upload New Project</h5>
                <p class="text-muted">Submit your project files for review.</p>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="plagiarism_report.php" class="text-decoration-none">
            <div class="card card-option text-center p-4">
                <i class="bi bi-bar-chart-line"></i>
                <h5 class="mt-2">Plagiarism Reports</h5>
                <p class="text-muted">Check similarity scores for your submissions.</p>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="view_feedback.php" class="text-decoration-none">
            <div class="card card-option text-center p-4">
                <i class="bi bi-pencil-square"></i>
                <h5 class="mt-2">Mentor Feedback</h5>
                <p class="text-muted">View evaluations and mentor comments.</p>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="project_status.php" class="text-decoration-none">
            <div class="card card-option text-center p-4">
                <i class="bi bi-check-circle"></i>
                <h5 class="mt-2">Project Status</h5>
                <p class="text-muted">Track the current stage of your project.</p>
            </div>
        </a>
    </div>
    <div class="col-md-4 position-relative">
        <a href="#messages" class="text-decoration-none">
            <div class="card card-option text-center p-4">
                <i class="bi bi-chat-dots"></i>
                <h5 class="mt-2">Recruiter Messages</h5>
                <p class="text-muted">View messages from companies.</p>
                <?php if($unread_count > 0): ?>
                    <span class="badge bg-danger badge-unread" id="unread-badge"><?php echo $unread_count; ?> New</span>
                <?php endif; ?>
            </div>
        </a>
    </div>
    <div class="col-md-4 position-relative">
        <a href="tasks.php" class="text-decoration-none">
            <div class="card card-option text-center p-4">
                <i class="bi bi-list-task"></i>
                <h5 class="mt-2">Assigned Tasks</h5>
                <p class="text-muted">Check tasks and deadlines from your mentor.</p>
                <?php if($pending_count > 0): ?>
                    <span class="badge bg-danger badge-unread" id="task-badge">
                        <?php echo $pending_count; ?> Pending
                    </span>
                <?php endif; ?>
            </div>
        </a>
    </div>
    <div class="col-md-4 position-relative">
    <a href="certificates.php" class="text-decoration-none">
        <div class="card card-option text-center p-4">
            <i class="bi bi-award"></i>
            <h5 class="mt-2">Certificates</h5>
            <p class="text-muted">View and download your earned certificates.</p>
            <?php if($cert_count > 0): ?>
                <span class="badge bg-danger badge-unread" id="cert-badge"><?php echo $cert_count; ?> New</span>
            <?php endif; ?>
        </div>
    </a>
</div>

</div>

<!-- Recruiter Messages Section -->
<div class="messages-section mt-5" id="messages">
    <h4><i class="bi bi-chat-dots"></i> Messages from Recruiters</h4>
    <?php if ($messages->num_rows > 0): ?>
        <?php while ($msg = $messages->fetch_assoc()): ?>
            <div class="card message-card <?php echo $msg['read_status']==0?'unread':''; ?>" id="msg-<?php echo $msg['id']; ?>">
                <div class="card-body">
                    <h5 class="card-title">
                        <?php echo htmlspecialchars($msg['subject']); ?>
                        <?php if($msg['student_response'] == 'accepted' || $msg['student_response'] == 'denied'): ?>
                            <span class="badge bg-<?php echo $msg['student_response']=='accepted'?'success':'secondary'; ?>">
                                <?php echo $msg['student_response']=='accepted'?'Interested':'Not Interested'; ?>
                            </span>
                        <?php else: ?>
                            <div class="response-buttons">
                                <button class="btn btn-sm btn-success" onclick="respondToMessage(<?php echo $msg['id']; ?>, 'interested', this)">Interested</button>
                                <button class="btn btn-sm btn-secondary" onclick="respondToMessage(<?php echo $msg['id']; ?>, 'not_interested', this)">Not Interested</button>
                            </div>
                        <?php endif; ?>
                    </h5>
                    <h6 class="card-subtitle mb-2 text-muted">
                        From: <?php echo htmlspecialchars($msg['recruiter_name']); ?> |
                        Company: <?php echo htmlspecialchars($msg['company_name'] ?: '-'); ?> |
                        Location: <?php echo htmlspecialchars($msg['company_location'] ?: '-'); ?> |
                        Website: <?php echo $msg['company_website'] ? "<a href='" . htmlspecialchars($msg['company_website']) . "' target='_blank'>" . htmlspecialchars($msg['company_website']) . "</a>" : '-'; ?> |
                        Project: <?php echo htmlspecialchars($msg['project_title']); ?> |
                        Sent: <?php echo date("d M Y, H:i", strtotime($msg['sent_at'])); ?>
                    </h6>
                    <p class="card-text"><?php echo nl2br(htmlspecialchars($msg['message'])); ?></p>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="alert alert-info">No messages from recruiters yet.</div>
    <?php endif; ?>
</div>

</div>

</body>
</html>