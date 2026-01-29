<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'coordinator') {
    header("Location: ../index.php");
    exit();
}

// Helper function to check if a column exists in a table
function column_exists($conn, $table, $column) {
    $safe_table = $conn->real_escape_string($table);
    $safe_col = $conn->real_escape_string($column);
    $res = $conn->query("SHOW COLUMNS FROM `{$safe_table}` LIKE '{$safe_col}'");
    return ($res && $res->num_rows > 0);
}

// Determine which datetime column exists in recruiter_messages
 $msg_date_col = null;
foreach (['created_at', 'created_on', 'message_date', 'sent_at', 'sent_on'] as $c) {
    if (column_exists($conn, 'recruiter_messages', $c)) {
        $msg_date_col = $c;
        break;
    }
}

// Fetch summary stats
 $totalProjects = $conn->query("SELECT COUNT(*) AS cnt FROM projects")->fetch_assoc()['cnt'];
 $approved = $conn->query("SELECT COUNT(*) AS cnt FROM projects WHERE status='approved'")->fetch_assoc()['cnt'];
 $pending = $conn->query("SELECT COUNT(*) AS cnt FROM projects WHERE status='submitted'")->fetch_assoc()['cnt'];
 $evaluated = $conn->query("SELECT COUNT(*) AS cnt FROM projects WHERE status='evaluated'")->fetch_assoc()['cnt'];

// Fetch placement stats from recruiter_messages table
 $totalMessages = $conn->query("SELECT COUNT(*) AS cnt FROM recruiter_messages")->fetch_assoc()['cnt'];
 $interestedStudents = $conn->query("SELECT COUNT(DISTINCT student_id) AS cnt FROM recruiter_messages WHERE student_response='accepted'")->fetch_assoc()['cnt'];
 $declinedStudents = $conn->query("SELECT COUNT(DISTINCT student_id) AS cnt FROM recruiter_messages WHERE student_response='declined'")->fetch_assoc()['cnt'];

// Calculate response rate
 $responseRate = $totalMessages > 0 ? round((($interestedStudents + $declinedStudents) / $totalMessages) * 100, 1) : 0;

// Build the date part of the query dynamically
 $date_select = $msg_date_col ? "rm.{$msg_date_col} AS created_at" : "'N/A' AS created_at";

// Fetch recently interested students
 $recentlyInterested = $conn->query("
    SELECT rm.id, rm.student_id, {$date_select}, u.full_name AS student_name, ur.company_name
    FROM recruiter_messages rm
    JOIN users u ON rm.student_id = u.id
    JOIN users ur ON rm.recruiter_id = ur.id
    WHERE rm.student_response = 'accepted'
    ORDER BY " . ($msg_date_col ? "rm.{$msg_date_col}" : "rm.id") . " DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Coordinator Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      background: #f4f6f9;
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
    }
    .page-header {
      text-align: center;
      margin-bottom: 40px;
    }
    .page-header h2 {
      font-weight: 700;
      color: #0d6efd;
    }
    .card-stat {
      border-radius: 16px;
      padding: 25px;
      color: #fff;
      text-align: center;
      position: relative;
      overflow: hidden;
      box-shadow: 0 6px 18px rgba(0,0,0,0.1);
      transition: all 0.3s ease;
    }
    .card-stat:hover {
      transform: translateY(-8px);
      box-shadow: 0 12px 28px rgba(0,0,0,0.15);
    }
    .stat-icon {
      font-size: 2.5rem;
      margin-bottom: 12px;
      background: rgba(255, 255, 255, 0.25);
      padding: 15px;
      border-radius: 50%;
      display: inline-block;
    }
    .stat-number {
      font-size: 2rem;
      font-weight: 700;
    }
    .stat-text {
      font-size: 1rem;
      font-weight: 500;
      opacity: 0.9;
    }
    .gradient-blue { background: linear-gradient(135deg, #4facfe, #00f2fe); }
    .gradient-orange { background: linear-gradient(135deg, #f7971e, #ffd200); }
    .gradient-green { background: linear-gradient(135deg, #11998e, #38ef7d); }
    .gradient-purple { background: linear-gradient(135deg, #6a11cb, #2575fc); }
    .gradient-red { background: linear-gradient(135deg, #eb3349, #f45c43); }
    .gradient-teal { background: linear-gradient(135deg, #0ba360, #3cba92); }
    .gradient-indigo { background: linear-gradient(135deg, #5e72e4, #825ee4); }

    /* Action buttons */
    .btn-group a {
      min-width: 200px;
      padding: 14px 18px;
      font-weight: 600;
      border-radius: 12px;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .btn-group a:hover {
      transform: translateY(-4px);
      box-shadow: 0 6px 16px rgba(0,0,0,0.15);
    }
    
    /* Placement insights */
    .placement-card {
      border-radius: 16px;
      box-shadow: 0 6px 18px rgba(0,0,0,0.1);
      margin-bottom: 20px;
    }
    .placement-card .card-header {
      background: linear-gradient(135deg, #0d6efd, #6610f2);
      color: white;
      border-radius: 16px 16px 0 0 !important;
      font-weight: 600;
    }
    .recent-hire-item {
      padding: 12px 15px;
      border-bottom: 1px solid #eee;
      cursor: pointer;
    }
    .recent-hire-item:last-child {
      border-bottom: none;
    }
    .recent-hire-item:hover {
      background-color: #f8f9fa;
    }
  </style>
</head>
<body>

<?php if (isset($_SESSION['success_message'])): ?>
  <div class="alert alert-success text-center" id="successAlert">
      <?php echo $_SESSION['success_message']; ?>
  </div>
  <?php unset($_SESSION['success_message']); ?>
<?php endif; ?>

<script>
  setTimeout(() => {
    let alert = document.getElementById("successAlert");
    if (alert) {
      alert.style.transition = "opacity 0.5s ease";
      alert.style.opacity = "0";
      setTimeout(() => alert.remove(), 500);
    }
  }, 3000);
</script>

<?php include("../includes/navbar.php"); ?>

<div class="container mt-4">
  <!-- Header -->
  <div class="page-header">
    <h2><i class="bi bi-speedometer2"></i> Coordinator Dashboard</h2>
    <p class="text-muted">Manage mentors, monitor projects, and view analytics</p>
  </div>

  <!-- Stats Cards -->
  <div class="row g-4">
    <div class="col-md-3">
      <div class="card-stat gradient-blue">
        <i class="bi bi-folder-fill stat-icon"></i>
        <div class="stat-number"><?php echo $totalProjects; ?></div>
        <div class="stat-text">Total Projects</div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card-stat gradient-orange">
        <i class="bi bi-hourglass-split stat-icon"></i>
        <div class="stat-number"><?php echo $pending; ?></div>
        <div class="stat-text">Pending Review</div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card-stat gradient-purple">
        <i class="bi bi-clipboard-check stat-icon"></i>
        <div class="stat-number"><?php echo $evaluated; ?></div>
        <div class="stat-text">Evaluated</div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card-stat gradient-green">
        <i class="bi bi-check-circle-fill stat-icon"></i>
        <div class="stat-number"><?php echo $approved; ?></div>
        <div class="stat-text">Approved</div>
      </div>
    </div>
  </div>

<!-- Placement Insights Section -->
<div class="row mt-5">
    <div class="col-12">
        <h3 class="mb-4"><i class="bi bi-briefcase-fill"></i> Placement Insights</h3>
        
        <div class="row g-4">
            <div class="col-md-3">
                <div class="card-stat gradient-indigo">
                    <i class="bi bi-envelope-fill stat-icon"></i>
                    <div class="stat-number"><?php echo $totalMessages; ?></div>
                    <div class="stat-text">Total Messages</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card-stat gradient-green">
                    <i class="bi bi-hand-thumbs-up-fill stat-icon"></i>
                    <div class="stat-number"><?php echo $interestedStudents; ?></div>
                    <div class="stat-text">Interested Students</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card-stat gradient-red">
                    <i class="bi bi-hand-thumbs-down-fill stat-icon"></i>
                    <div class="stat-number"><?php echo $declinedStudents; ?></div>
                    <div class="stat-text">Declined Students</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card-stat gradient-purple">
                    <i class="bi bi-graph-up-arrow stat-icon"></i>
                    <div class="stat-number"><?php echo $responseRate; ?>%</div>
                    <div class="stat-text">Response Rate</div>
                </div>
            </div>
        </div>
        
        <!-- Recently Interested Students -->
        <div class="placement-card mt-4">
            <div class="card-header">
                <i class="bi bi-people-fill"></i> Recently Interested Students
            </div>
            <div class="card-body p-0">
                <?php if($recentlyInterested->num_rows > 0): ?>
                    <?php while($interest = $recentlyInterested->fetch_assoc()): ?>
                        <div class="recent-hire-item student-interest" 
                             data-message-id="<?php echo $interest['id']; ?>">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?php echo htmlspecialchars($interest['student_name']); ?></strong>
                                    <div class="text-muted small">
                                        Interested in opportunities from <?php echo htmlspecialchars($interest['company_name']); ?>
                                    </div>
                                </div>
                                <div class="text-muted small">
                                    <?php 
                                    if ($interest['created_at'] != 'N/A') {
                                        echo date("d M Y", strtotime($interest['created_at']));
                                    } else {
                                        echo "N/A";
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="p-4 text-center text-muted">
                        No students have shown interest yet.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Message Modal -->
<div class="modal fade" id="messageModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title"><i class="bi bi-envelope-open"></i> Recruiter Message</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="messageContent">
        Loading message...
      </div>
    </div>
  </div>
</div>

<script>
document.querySelectorAll('.student-interest').forEach(box => {
  box.addEventListener('click', function() {
    const messageId = this.dataset.messageId;
    const modalBody = document.getElementById('messageContent');
    modalBody.innerHTML = 'Loading message...';

    fetch('fetch_message.php?id=' + messageId)
      .then(response => response.json())
      .then(data => {
        if (data.status === 'success') {
          modalBody.innerHTML = `<p>${data.message}</p>`;
        } else {
          modalBody.innerHTML = `<p class='text-danger'>${data.message}</p>`;
        }
        const modal = new bootstrap.Modal(document.getElementById('messageModal'));
        modal.show();
      })
      .catch(err => {
        modalBody.innerHTML = '<p class="text-danger">Error loading message.</p>';
        const modal = new bootstrap.Modal(document.getElementById('messageModal'));
        modal.show();
      });
  });
});
</script>

  <!-- Actions -->
  <div class="mt-5 text-center">
    <div class="btn-group gap-3 flex-wrap">
      <a href="assign_mentors.php" class="btn btn-primary">
        <i class="bi bi-person-badge"></i> Assign Mentors
      </a>
      <a href="set_timeline.php" class="btn btn-secondary">
        <i class="bi bi-calendar-event"></i> Set Timeline
      </a>
      <a href="monitor_progress.php" class="btn btn-info text-white">
        <i class="bi bi-graph-up"></i> Monitor Progress
      </a>
      <a href="analytics.php" class="btn btn-success">
        <i class="bi bi-bar-chart-line"></i> Analytics
      </a>
      <a href="placement_report.php" class="btn btn-warning">
        <i class="bi bi-file-earmark-text"></i> Placement Report
      </a>
    </div>
  </div>
</div>
</body>
</html>