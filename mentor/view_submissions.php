<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mentor') {
    header("Location: ../index.php");
    exit();
}

$project_id = $_GET['project_id'] ?? null;

// Fetch project submissions
$stmt = $conn->prepare("SELECT * FROM projects WHERE id = ?");
$stmt->bind_param("i", $project_id);
$stmt->execute();
$project = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>View Submissions</title>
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
    .submission-desc {
      background: #f1f3f5;
      padding: 12px;
      border-radius: 8px;
      font-style: italic;
    }
  </style>
</head>
<body>
<?php include("../includes/navbar.php"); ?>

<div class="container mt-4">
  <div class="page-header">
    <h2><i class="bi bi-folder-symlink"></i> Project Submissions</h2>
    <p class="text-muted">Review project files and details submitted by the student</p>
  </div>

  <div class="card p-4">
    <h5 class="mb-3"><i class="bi bi-journal-code"></i> <?php echo htmlspecialchars($project['title']); ?></h5>

    <p>
      <b><i class="bi bi-file-earmark"></i> File:</b> 
      <a href="../<?php echo $project['file_path']; ?>" target="_blank" class="btn btn-sm btn-outline-primary ms-2">
        <i class="bi bi-download"></i> Download
      </a>
    </p>

    <p>
      <b><i class="bi bi-card-text"></i> Description:</b>
      <div class="submission-desc mt-2">
        <?php echo htmlspecialchars($project['description']); ?>
      </div>
    </p>

    <p>
      <b><i class="bi bi-flag"></i> Status:</b>
      <?php 
        $statusColors = [
          "submitted" => "secondary",
          "under_review" => "warning",
          "evaluated" => "info",
          "approved" => "success"
        ];
        $badge = $statusColors[$project['status']] ?? "dark";
        echo "<span class='badge bg-$badge ms-2'>" . ucfirst($project['status']) . "</span>";
      ?>
    </p>
  </div>
</div>
</body>
</html>
