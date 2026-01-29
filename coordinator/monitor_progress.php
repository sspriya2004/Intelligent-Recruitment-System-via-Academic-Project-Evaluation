<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'coordinator') {
    header("Location: ../index.php");
    exit();
}

$sql = "SELECT p.title, p.status, u.full_name AS student, m.full_name AS mentor, p.deadline
        FROM projects p
        LEFT JOIN users u ON p.student_id = u.id
        LEFT JOIN mentor_assignments ma ON p.id = ma.project_id
        LEFT JOIN users m ON ma.mentor_id = m.id
        ORDER BY p.deadline ASC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Monitor Progress</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      background-color: #f8f9fa;
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
    }
    .page-header {
      text-align: center;
      margin-bottom: 30px;
    }
    .page-header h2 {
      font-weight: 600;
      color: #0d6efd;
    }
    .card {
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }
    .table-hover tbody tr:hover {
      background-color: #f1f5ff;
    }
  </style>
</head>
<body>
<?php include("../includes/navbar.php"); ?>

<div class="container mt-4">
  <!-- Header -->
  <div class="page-header">
    <h2><i class="bi bi-graph-up-arrow"></i> Project Progress</h2>
    <p class="text-muted">Track the status and deadlines of all projects in real-time</p>
  </div>

  <!-- Table -->
  <div class="card p-4">
    <h5><i class="bi bi-list-task"></i> Ongoing Projects</h5>
    <div class="table-responsive mt-3">
      <table class="table table-bordered table-hover align-middle">
        <thead class="table-dark text-center">
          <tr>
            <th><i class="bi bi-folder2-open"></i> Project</th>
            <th><i class="bi bi-mortarboard"></i> Student</th>
            <th><i class="bi bi-person-badge"></i> Mentor</th>
            <th><i class="bi bi-flag"></i> Status</th>
            <th><i class="bi bi-calendar-date"></i> Deadline</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
              <td><?php echo htmlspecialchars($row['title']); ?></td>
              <td><?php echo htmlspecialchars($row['student']); ?></td>
              <td><?php echo $row['mentor'] ?: "Not Assigned"; ?></td>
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
                  if (!empty($row['deadline'])) {
                      $today = date("Y-m-d");
                      $color = ($row['deadline'] < $today) ? "text-danger fw-bold" : "text-success fw-bold";
                      echo "<span class='$color'><i class='bi bi-calendar3'></i> " . $row['deadline'] . "</span>";
                  } else {
                      echo "<span class='text-muted'>Not set</span>";
                  }
                ?>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body>
</html>

