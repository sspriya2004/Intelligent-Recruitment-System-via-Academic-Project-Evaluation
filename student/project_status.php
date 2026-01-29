<?php
session_start();
require_once("../config/db.php");

// Only allow students
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../index.php");
    exit();
}

 $student_id = $_SESSION['user_id'];

// Fetch student's projects, mentor assignment, and evaluation
 $sql = "SELECT 
            p.id, p.title, p.domain, p.status, p.plagiarism_score, p.created_at, p.deadline, p.report_generated,
            u.full_name AS mentor_name,
            e.score AS mentor_score
        FROM projects p
        LEFT JOIN mentor_assignments ma ON p.id = ma.project_id
        LEFT JOIN users u ON ma.mentor_id = u.id
        LEFT JOIN evaluations e ON p.id = e.project_id
        WHERE p.student_id = ?
        ORDER BY p.created_at DESC";

 $stmt = $conn->prepare($sql);
 $stmt->bind_param("i", $student_id);
 $stmt->execute();
 $result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Project Status - Student</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      background-color: #f8f9fa;
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
    }
    .page-header {
      text-align: center;
      margin-bottom: 25px;
    }
    .page-header h2 {
      font-weight: 600;
      color: #0d6efd;
    }
    .card {
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }
    .table td, .table th {
      text-align: center;
      vertical-align: middle;
    }
    .action-buttons {
      display: flex;
      gap: 5px;
      justify-content: center;
    }
    .btn-action {
      padding: 0.25rem 0.5rem;
      font-size: 0.875rem;
    }
    .alert-container {
      position: fixed;
      top: 20px;
      right: 20px;
      z-index: 1050;
      max-width: 350px;
    }
  </style>
</head>
<body>

<?php include("../includes/navbar.php"); ?>

<!-- Alert Container -->
<div class="alert-container">
  <?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <i class="bi bi-check-circle-fill"></i> <?php echo $_SESSION['success']; ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['success']); ?>
  <?php endif; ?>
  
  <?php if (isset($_SESSION['info'])): ?>
    <div class="alert alert-info alert-dismissible fade show" role="alert">
      <i class="bi bi-info-circle-fill"></i> <?php echo $_SESSION['info']; ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['info']); ?>
  <?php endif; ?>
</div>

<div class="container mt-4">
  <div class="page-header">
    <h2><i class="bi bi-check-circle"></i> Your Project Status</h2>
    <p class="text-muted">Track your project progress, deadlines, and evaluations</p>
  </div>

  <div class="card p-3">
    <?php if ($result->num_rows > 0): ?>
      <div class="table-responsive">
        <table class="table table-hover table-striped align-middle">
          <thead class="table-primary">
            <tr>
              <th>Project Title</th>
              <th>Domain</th>
              <th>Status</th>
              <th>Plagiarism</th>
              <th>Mentor</th>
              <th>Final Score</th>
              <th>Deadline</th>
              <th>Uploaded On</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
              <tr>
                <td class="text-start"><?php echo htmlspecialchars($row['title']); ?></td>
                <td><?php echo htmlspecialchars($row['domain']); ?></td>
                <td>
                  <?php 
                    $statusColors = [
                        "submitted" => "secondary",
                        "under_review" => "warning",
                        "evaluated" => "info",
                        "approved" => "success"
                    ];
                    $badge = $statusColors[$row['status']] ?? "dark";
                    echo "<span class='badge bg-$badge'>" . ucfirst($row['status']) . "</span>";
                  ?>
                </td>
                <td>
                  <?php 
                    if ($row['plagiarism_score'] !== null) {
                      if ($row['plagiarism_score'] > 60) {
                        echo "<span class='badge bg-danger'>" . round($row['plagiarism_score'], 2) . "%</span>";
                      } elseif ($row['plagiarism_score'] > 30) {
                        echo "<span class='badge bg-warning text-dark'>" . round($row['plagiarism_score'], 2) . "%</span>";
                      } else {
                        echo "<span class='badge bg-success'>" . round($row['plagiarism_score'], 2) . "%</span>";
                      }
                    } else {
                      echo "<span class='badge bg-secondary'>Not Checked</span>";
                    }
                  ?>
                </td>
                <td><?php echo $row['mentor_name'] ?: "<span class='badge bg-secondary'>Not Assigned</span>"; ?></td>
                <td>
                  <?php 
                    if ($row['mentor_score'] !== null) {
                      if ($row['mentor_score'] >= 80) {
                        echo "<span class='badge bg-success'>" . $row['mentor_score'] . "/100</span>";
                      } elseif ($row['mentor_score'] >= 50) {
                        echo "<span class='badge bg-warning text-dark'>" . $row['mentor_score'] . "/100</span>";
                      } else {
                        echo "<span class='badge bg-danger'>" . $row['mentor_score'] . "/100</span>";
                      }
                    } else {
                      echo "<span class='badge bg-secondary'>Pending</span>";
                    }
                  ?>
                </td>
                <td>
                  <?php 
                    if (!empty($row['deadline'])) {
                      $deadline = date("d M Y", strtotime($row['deadline']));
                      $today = date("Y-m-d");
                      if ($row['deadline'] < $today) {
                        echo "<span class='text-danger fw-bold'>$deadline</span>";
                      } else {
                        echo "<span class='text-success fw-bold'>$deadline</span>";
                      }
                    } else {
                      echo "<span class='badge bg-secondary'>Not Set</span>";
                    }
                  ?>
                </td>
                <td><?php echo date("d M Y", strtotime($row['created_at'])); ?></td>
                <td>
                  <div class="action-buttons">
                    <a href="view_feedback.php?project_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary btn-action" title="View Feedback">
                      <i class="bi bi-eye"></i>
                    </a>
                    <?php if ($row['report_generated']): ?>
                      <button class="btn btn-sm btn-success btn-action" disabled title="Report Generated">
                        <i class="bi bi-file-earmark-pdf"></i>
                      </button>
                    <?php else: ?>
                      <a href="generate_report_simple.php?project_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-success btn-action" title="Generate Report">
                        <i class="bi bi-file-earmark-pdf"></i>
                      </a>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="alert alert-info text-center">You haven't uploaded any projects yet.</div>
    <?php endif; ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>