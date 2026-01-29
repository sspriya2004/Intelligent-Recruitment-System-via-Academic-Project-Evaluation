<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mentor') {
    header("Location: ../index.php");
    exit();
}

$project_id = $_GET['project_id'] ?? null;
$success = null;

// Finalize project only when form is submitted
if ($_SERVER["REQUEST_METHOD"] === "POST" && $project_id) {
    $stmt = $conn->prepare("UPDATE projects SET status='approved' WHERE id=?");
    $stmt->bind_param("i", $project_id);
    $stmt->execute();
    $stmt->close();
    $success = "Project finalized successfully!";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Finalize Project</title>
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
  </style>
</head>
<body>
<?php include("../includes/navbar.php"); ?>

<div class="container mt-4">
  <div class="page-header">
    <h2><i class="bi bi-check2-circle"></i> Finalize Project</h2>
    <p class="text-muted">Approve this project as completed and close the evaluation process</p>
  </div>

  <?php if ($success): ?>
    <div class="alert alert-success text-center">
      <i class="bi bi-check-circle-fill"></i> <?php echo $success; ?>
    </div>
  <?php endif; ?>

  <div class="card p-4 text-center">
    <h5><i class="bi bi-patch-check"></i> Confirm Finalization</h5>
    <p class="text-muted">Once finalized, the project will be marked as <b>Approved</b> and no further changes can be made.</p>
    
    <form method="POST">
      <button type="submit" class="btn btn-success me-2">
        <i class="bi bi-check2-all"></i> Finalize Project
      </button>
      <a href="dashboard.php" class="btn btn-primary">
        <i class="bi bi-arrow-left-circle"></i> Back to Dashboard
      </a>
    </form>
  </div>
</div>
</body>
</html>
