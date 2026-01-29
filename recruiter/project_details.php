<?php
session_start();
require_once("../config/db.php");

// Only allow recruiters
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'recruiter') {
    header("Location: ../index.php");
    exit();
}

$project_id = $_GET['id'] ?? 0;

// Fetch project details
$stmt = $conn->prepare("
    SELECT p.*, u.full_name AS student_name, u.email AS student_email
    FROM projects p
    JOIN users u ON p.student_id = u.id
    WHERE p.id = ?
");
$stmt->bind_param("i", $project_id);
$stmt->execute();
$result = $stmt->get_result();
$project = $result->fetch_assoc();

// Fetch evaluations for the project
$evaluations = $conn->query("
    SELECT e.score, e.feedback, e.evaluated_at, u.full_name AS mentor_name
    FROM evaluations e
    JOIN users u ON e.mentor_id = u.id
    WHERE e.project_id = $project_id
    ORDER BY e.evaluated_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Project Details</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { background-color: #f8f9fa; font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; }
.page-header { text-align: center; margin-bottom: 30px; }
.page-header h2 { color: #0d6efd; font-weight: 600; }
.card { border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
.table-hover tbody tr:hover { background-color: #f1f5ff; }
.feedback-text { font-style: italic; text-align: left; }
</style>
</head>
<body>
<?php include("../includes/navbar.php"); ?>

<div class="container mt-4">
  <div class="page-header">
    <h2><i class="bi bi-folder2-open"></i> Project Details</h2>
    <p class="text-muted">Detailed view of project, student, and mentor evaluations</p>
  </div>

  <div class="card p-4 mb-4">
    <h5><i class="bi bi-file-earmark-text"></i> <?php echo htmlspecialchars($project['title']); ?></h5>
    <ul class="list-group mt-3">
      <li class="list-group-item"><strong>Student:</strong> <?php echo htmlspecialchars($project['student_name']); ?> (<?php echo htmlspecialchars($project['student_email']); ?>)</li>
      <li class="list-group-item"><strong>Domain:</strong> <?php echo htmlspecialchars($project['domain']); ?></li>
      <li class="list-group-item"><strong>Description:</strong> <?php echo htmlspecialchars($project['description']); ?></li>
      <li class="list-group-item"><strong>Deadline:</strong> <?php echo date("d M Y", strtotime($project['deadline'])); ?></li>
      <li class="list-group-item"><strong>Status:</strong> 
        <span class="badge bg-<?php echo $project['status']=='approved'?'success':($project['status']=='pending'?'warning text-dark':'secondary'); ?>">
          <?php echo $project['status'] ?: 'Pending'; ?>
        </span>
      </li>
      <li class="list-group-item"><strong>Plagiarism Score:</strong> 
        <?php 
        if($project['plagiarism_score'] !== null) {
            $p = round($project['plagiarism_score'],2);
            $color = $p>60?'danger':($p>30?'warning text-dark':'success');
            echo "<span class='badge bg-$color'>$p%</span>";
        } else {
            echo "<span class='badge bg-secondary'>Not Checked</span>";
        }
        ?>
      </li>
      <li class="list-group-item"><strong>Project File:</strong> 
        <?php if($project['file_path']): ?>
          <a href="../uploads/<?php echo $project['file_path']; ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i> Download</a>
        <?php else: ?>
          <span class="text-muted">No file uploaded</span>
        <?php endif; ?>
      </li>
    </ul>
  </div>

  <div class="card p-4">
    <h5><i class="bi bi-person-badge"></i> Mentor Evaluations</h5>
    <?php if($evaluations->num_rows > 0): ?>
    <div class="table-responsive mt-3">
      <table class="table table-hover align-middle">
        <thead class="table-dark">
          <tr>
            <th>Mentor</th>
            <th>Score</th>
            <th>Feedback</th>
            <th>Evaluated On</th>
          </tr>
        </thead>
        <tbody>
          <?php while($row = $evaluations->fetch_assoc()): ?>
          <tr>
            <td><?php echo htmlspecialchars($row['mentor_name']); ?></td>
            <td>
              <?php 
              $score = $row['score'];
              $color = $score>=80?'success':($score>=50?'warning text-dark':'danger');
              echo "<span class='badge bg-$color'>$score/100</span>";
              ?>
            </td>
            <td class="feedback-text"><?php echo $row['feedback'] ?: "<span class='text-muted'>No feedback</span>"; ?></td>
            <td><?php echo date("d M Y", strtotime($row['evaluated_at'])); ?></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
      <div class="alert alert-info mt-3"><i class="bi bi-info-circle"></i> No evaluations yet.</div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
