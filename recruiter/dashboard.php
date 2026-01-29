<?php
session_start();
require_once("../config/db.php");

// Only allow recruiters
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'recruiter') {
    header("Location: ../index.php");
    exit();
}

$recruiter_id = $_SESSION['user_id'];

// Ensure required columns exist
$check_columns = $conn->query("SHOW COLUMNS FROM recruiter_messages LIKE 'contact_viewed'");
if ($check_columns->num_rows == 0) {
    $conn->query("ALTER TABLE recruiter_messages ADD COLUMN contact_viewed TINYINT(1) DEFAULT 0");
}

$check_phone = $conn->query("SHOW COLUMNS FROM users LIKE 'phone'");
if ($check_phone->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL");
}

// Recruiter info
$stmt = $conn->prepare("
    SELECT full_name, email, domain, company_name, company_location, company_website, created_at 
    FROM users 
    WHERE id = ?
");
$stmt->bind_param("i", $recruiter_id);
$stmt->execute();
$result = $stmt->get_result();
$recruiter = $result->fetch_assoc();
$stmt->close();

// Messages sent by recruiter
$sql = "
    SELECT rm.id, rm.subject, rm.message, rm.sent_at, rm.read_status, rm.student_response, rm.contact_viewed,
           rm.student_id, u.full_name AS student_name, u.email AS student_email, u.phone AS student_phone, p.title AS project_title
    FROM recruiter_messages rm
    JOIN users u ON rm.student_id = u.id
    JOIN projects p ON rm.project_id = p.id
    WHERE rm.recruiter_id = ?
    ORDER BY rm.sent_at DESC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $recruiter_id);
$stmt->execute();
$messages = $stmt->get_result();
$stmt->close();

$company_name = $recruiter['company_name'] ?: '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Recruiter Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { background-color: #f8f9fa; font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; }
.page-header { text-align: center; margin-bottom: 30px; }
.page-header h2 { color: #0d6efd; font-weight: 600; }
.card { border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
.message-card.unread { border-left: 5px solid #0d6efd; }
.badge-status { text-transform: capitalize; }
.contact-info { background-color: #f8f9fa; padding: 10px; border-radius: 8px; margin-top: 10px; }
.view-contact-btn, .hire-btn { float: right; font-size: 0.85rem; margin-left: 5px; }
</style>
<script>
function markAsRead(msgId, btn) {
    fetch('mark_message_read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'id=' + msgId
    })
    .then(response => response.text())
    .then(data => {
        if (data === 'success') {
            btn.remove();
            document.getElementById('msg-' + msgId).classList.remove('unread');
        }
    });
}

function viewContactInfo(msgId, btn) {
    const originalText = btn.innerHTML;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Loading...';
    btn.disabled = true;

    const formData = new FormData();
    formData.append('id', msgId);

    fetch('view_contact_info.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const contactDiv = document.createElement('div');
            contactDiv.className = 'contact-info';
            contactDiv.innerHTML = `
                <strong>Contact Information:</strong><br>
                <i class="bi bi-envelope"></i> Email: ${data.email}<br>
                <i class="bi bi-telephone"></i> Phone: ${data.phone || 'Not provided'}
            `;
            btn.replaceWith(contactDiv);
            document.getElementById('contact-viewed-' + msgId).innerHTML = 
                '<span class="badge bg-success">Contact Viewed</span>';
        } else {
            alert('Error: ' + (data.message || 'Failed to view contact information'));
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    })
    .catch(error => {
        alert('An unexpected error occurred: ' + error.message);
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}

function hireStudent(msgId, studentId, btn) {
    if (!confirm('Are you sure you want to hire this student?')) return;

    const originalText = btn.innerHTML;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...';
    btn.disabled = true;

    const formData = new FormData();
    formData.append('id', msgId);
    formData.append('student_id', studentId);
    formData.append('company', '<?php echo urlencode($company_name); ?>');

    fetch('hire_student.php', {
        method: 'POST',
        body: formData
    })
    .then(async response => {
        const text = await response.text(); // always read text first
        let data = null;

        // try to parse JSON safely
        try {
            data = text ? JSON.parse(text) : null;
        } catch (err) {
            console.error('Failed to parse JSON from hire_student.php. Raw response:', text);
            throw new Error('Invalid server response. (expected JSON).');
        }

        if (!response.ok) {
            // If server responded non-200 but sent JSON with a message, show it
            const msg = (data && data.message) ? data.message : ('Server error: ' + response.status);
            throw new Error(msg);
        }

        return data;
    })
    .then(data => {
        if (data && data.success) {
            const actionDiv = document.getElementById('contact-viewed-' + msgId);
            actionDiv.innerHTML = '<span class="badge bg-success">Hired</span>';
            alert(data.message || 'Student has been hired successfully!');
        } else {
            const msg = (data && data.message) ? data.message : 'Failed to hire student';
            throw new Error(msg);
        }
    })
    .catch(error => {
        console.error('Error in hireStudent:', error);
        alert('An unexpected error occurred: ' + (error.message || error) + '. Please try again.');
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}
</script>
</head>
<body>
<?php include("../includes/navbar.php"); ?>

<div class="container mt-4">
  <div class="page-header">
    <h2><i class="bi bi-building"></i> Recruiter Dashboard</h2>
    <p class="text-muted">Manage your company profile and messages sent to students</p>
  </div>

  <div class="card p-4 mb-4">
    <h5><i class="bi bi-person-badge-fill"></i> <?php echo htmlspecialchars($recruiter['full_name']); ?></h5>
    <ul class="list-group mt-3">
      <li class="list-group-item"><i class="bi bi-envelope"></i> Email: <?php echo htmlspecialchars($recruiter['email']); ?></li>
      <li class="list-group-item"><i class="bi bi-building"></i> Company: <?php echo htmlspecialchars($recruiter['company_name'] ?: '-'); ?></li>
      <li class="list-group-item"><i class="bi bi-geo-alt"></i> Location: <?php echo htmlspecialchars($recruiter['company_location'] ?: '-'); ?></li>
      <li class="list-group-item"><i class="bi bi-globe"></i> Website: 
        <?php if($recruiter['company_website']): ?>
            <a href="<?php echo htmlspecialchars($recruiter['company_website']); ?>" target="_blank">
                <?php echo htmlspecialchars($recruiter['company_website']); ?>
            </a>
        <?php else: ?>
            -
        <?php endif; ?>
      </li>
      <li class="list-group-item"><i class="bi bi-calendar-event"></i> Joined: <?php echo date("d M Y", strtotime($recruiter['created_at'])); ?></li>
    </ul>
    <a href="browse_project.php" class="btn btn-primary mt-3"><i class="bi bi-search"></i> Browse All Projects</a>
  </div>

  <div class="card p-4">
    <h5><i class="bi bi-envelope-open"></i> Messages Sent to Students</h5>
    <?php if($messages->num_rows > 0): ?>
      <div class="table-responsive mt-3">
        <table class="table table-hover align-middle">
          <thead class="table-dark">
            <tr>
              <th>Subject</th>
              <th>Student</th>
              <th>Project</th>
              <th>Sent At</th>
              <th>Read Status</th>
              <th>Student Response</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php while($msg = $messages->fetch_assoc()): ?>
              <tr class="<?php echo $msg['read_status']==0?'table-warning':''; ?>">
                <td><?php echo htmlspecialchars($msg['subject']); ?></td>
                <td><?php echo htmlspecialchars($msg['student_name']); ?></td>
                <td><?php echo htmlspecialchars($msg['project_title']); ?></td>
                <td><?php echo date("d M Y, H:i", strtotime($msg['sent_at'])); ?></td>
                <td>
                  <span class="badge bg-<?php echo $msg['read_status']==1?'success':'secondary'; ?>">
                    <?php echo $msg['read_status']==1?'Read':'Unread'; ?>
                  </span>
                </td>
                <td>
                  <span class="badge bg-<?php echo $msg['student_response']=='accepted'?'success':($msg['student_response']=='denied'?'secondary':'light text-dark'); ?>">
                    <?php echo $msg['student_response']=='accepted'?'Interested':($msg['student_response']=='denied'?'Not Interested':'No Response'); ?>
                  </span>
                </td>
                <td>
                  <div id="contact-viewed-<?php echo $msg['id']; ?>">
                    <?php if($msg['student_response'] == 'accepted'): ?>
                      <?php
                      $stmt = $conn->prepare("SELECT id FROM placements WHERE student_id = ? AND company = ?");
                      $stmt->bind_param("is", $msg['student_id'], $company_name);
                      $stmt->execute();
                      $is_hired = $stmt->get_result()->num_rows > 0;
                      $stmt->close();
                      ?>

                      <?php if($is_hired): ?>
                        <span class="badge bg-success">Hired</span>
                      <?php else: ?>
                        <?php if($msg['contact_viewed'] == 0): ?>
                          <button class="btn btn-sm btn-info view-contact-btn" onclick="viewContactInfo(<?php echo $msg['id']; ?>, this)">
                            <i class="bi bi-eye"></i> View Contact Info
                          </button>
                        <?php endif; ?>
                        <button class="btn btn-sm btn-success hire-btn" onclick="hireStudent(<?php echo $msg['id']; ?>, <?php echo $msg['student_id']; ?>, this)">
                          <i class="bi bi-person-check"></i> Hire
                        </button>
                      <?php endif; ?>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="alert alert-info mt-3"><i class="bi bi-info-circle"></i> No messages sent to students yet.</div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
