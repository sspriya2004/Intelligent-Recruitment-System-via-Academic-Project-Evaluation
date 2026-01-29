<?php
session_start();
require_once("../config/db.php");

// Only allow students
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../index.php");
    exit();
}

$student_id = $_SESSION['user_id'];

// Fetch student's projects and plagiarism scores
$sql = "SELECT title, plagiarism_score, status, created_at 
        FROM projects 
        WHERE student_id = ?
        ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Plagiarism Report - Student</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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
    .table thead th {
      text-align: center;
    }
    .table td {
      vertical-align: middle;
      text-align: center;
    }
  </style>
</head>
<body>

<?php include("../includes/navbar.php"); ?>

<div class="container mt-4">
  <div class="page-header">
    <h2><i class="bi bi-bar-chart-line"></i> Plagiarism Reports</h2>
    <p class="text-muted">Check similarity scores for your submitted projects</p>
  </div>

  <div class="card p-3">
    <?php if ($result->num_rows > 0): ?>
      <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
          <thead class="table-primary">
            <tr>
              <th>Project Title</th>
              <th>Plagiarism Score</th>
              <th>Status</th>
              <th>Uploaded On</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
              <tr>
                <td class="text-start"><?php echo htmlspecialchars($row['title']); ?></td>
                <td>
                  <?php 
                  if ($row['plagiarism_score'] !== null) {
                      if ($row['plagiarism_score'] > 60) {
                          echo "<span class='badge bg-danger'>" . $row['plagiarism_score'] . "%</span>";
                      } elseif ($row['plagiarism_score'] > 30) {
                          echo "<span class='badge bg-warning text-dark'>" . $row['plagiarism_score'] . "%</span>";
                      } else {
                          echo "<span class='badge bg-success'>" . $row['plagiarism_score'] . "%</span>";
                      }
                  } else {
                      echo "<span class='badge bg-secondary'>Not checked</span>";
                  }
                  ?>
                </td>
                <td>
                  <?php 
                    $statusColors = [
                      "submitted" => "secondary",
                      "under_review" => "warning",
                      "evaluated" => "info",
                      "approved" => "success"
                    ];
                    $color = $statusColors[$row['status']] ?? "dark";
                    echo "<span class='badge bg-$color'>" . ucfirst($row['status']) . "</span>";
                  ?>
                </td>
                <td><?php echo date("d M Y", strtotime($row['created_at'])); ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="alert alert-info text-center">No projects uploaded yet.</div>
    <?php endif; ?>
  </div>
</div>

<!-- Bootstrap Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
</body>
</html>
