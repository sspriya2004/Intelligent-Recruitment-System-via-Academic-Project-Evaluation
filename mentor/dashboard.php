<?php
session_start();
require_once("../config/db.php");

// Only allow mentors
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mentor') {
    header("Location: ../index.php");
    exit();
}

$mentor_id = $_SESSION['user_id'];

// Fetch projects assigned to this mentor
$sql = "SELECT p.id, p.title, p.domain, p.status, u.full_name AS student_name
        FROM mentor_assignments ma
        JOIN projects p ON ma.project_id = p.id
        JOIN users u ON p.student_id = u.id
        WHERE ma.mentor_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $mentor_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Mentor Dashboard</title>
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
      vertical-align: middle;
      text-align: center;
    }
    .btn-sm i {
      margin-right: 4px;
    }
  </style>
</head>
<body>

  <?php if (isset($_SESSION['success_message'])): ?>
  <div class="alert alert-success alert-dismissible fade show" role="alert" id="flash-msg">
    <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
  </div>
  <script>
    setTimeout(() => {
      const el = document.getElementById("flash-msg");
      if (el) {
        el.style.transition = "opacity 0.5s ease";
        el.style.opacity = "0";
        setTimeout(() => el.remove(), 500);
      }
    }, 3000); // vanish after 3 seconds
  </script>
<?php endif; ?>


<?php include("../includes/navbar.php"); ?>

<div class="container mt-4">
  <div class="page-header">
    <h2><i class="bi bi-briefcase"></i> Your Assigned Projects</h2>
    <p class="text-muted">Manage tasks, submissions, and evaluations for your assigned projects</p>
  </div>

  <div class="card p-3">
    <?php if ($result->num_rows > 0): ?>
      <div class="table-responsive">
        <table class="table table-hover table-striped align-middle">
          <thead class="table-primary">
            <tr>
              <th>Project Title</th>
              <th>Domain</th>
              <th>Student</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
              <tr>
                <td class="text-start"><?php echo htmlspecialchars($row['title']); ?></td>
                <td><?php echo htmlspecialchars($row['domain']); ?></td>
                <td><?php echo htmlspecialchars($row['student_name']); ?></td>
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
                  <a href="assign_tasks.php?project_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning">
                    <i class="bi bi-list-task"></i> Tasks
                  </a>
                  <a href="view_submissions.php?project_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info text-white">
                    <i class="bi bi-folder-symlink"></i> Submissions
                  </a>
                  <a href="evaluate_project.php?project_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-success">
                    <i class="bi bi-clipboard-check"></i> Evaluate
                  </a>
                  <a href="finalize_project.php?project_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary">
                    <i class="bi bi-check-circle"></i> Finalize
                  </a>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="alert alert-info text-center">No projects assigned yet.</div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>

