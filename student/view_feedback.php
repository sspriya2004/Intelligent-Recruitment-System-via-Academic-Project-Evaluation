<?php
session_start();
require_once("../config/db.php");

// Only allow students
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../index.php");
    exit();
}

$student_id = $_SESSION['user_id'];

// Fetch student's projects, plagiarism score, and feedback
$sql = "SELECT 
            p.title, 
            p.plagiarism_score, 
            e.score AS mentor_score, 
            e.feedback, 
            e.evaluated_at, 
            u.full_name AS mentor_name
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
  <title>Evaluation & Feedback - Student</title>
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
    .feedback-text {
      text-align: left;
      font-style: italic;
    }
  </style>
</head>
<body>

<?php include("../includes/navbar.php"); ?>

<div class="container mt-4">
  <div class="page-header">
    <h2><i class="bi bi-pencil-square"></i> Project Evaluation Report</h2>
    <p class="text-muted">View mentor scores, comments, and plagiarism results</p>
  </div>

  <div class="card p-3">
    <?php if ($result->num_rows > 0): ?>
      <div class="table-responsive">
        <table class="table table-hover table-striped align-middle">
          <thead class="table-primary">
            <tr>
              <th>Project Title</th>
              <th>Mentor</th>
              <th>Mentor Score</th>
              <th>Mentor Feedback</th>
              <th>Plagiarism Score</th>
              <th>Evaluated On</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
              <tr>
                <td class="text-start"><?php echo htmlspecialchars($row['title']); ?></td>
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
                <td class="feedback-text">
                  <?php echo $row['feedback'] ?: "<span class='text-muted'>No feedback yet</span>"; ?>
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
                <td>
                  <?php echo $row['evaluated_at'] ? date("d M Y", strtotime($row['evaluated_at'])) : "-"; ?>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="alert alert-info text-center">No projects or feedback available yet.</div>
    <?php endif; ?>
  </div>
</div>

</body>
</html>
