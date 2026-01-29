<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mentor') {
    header("Location: ../index.php");
    exit();
}

$mentor_id = $_SESSION['user_id'];
$project_id = $_GET['project_id'] ?? null;

// ✅ Fetch project name
$project_name = "";
if ($project_id) {
    $stmt = $conn->prepare("SELECT title FROM projects WHERE id = ?");
    $stmt->bind_param("i", $project_id);
    $stmt->execute();
    $stmt->bind_result($project_name);
    $stmt->fetch();
    $stmt->close();
}

// ✅ Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $task_name = trim($_POST['task_name']);
    $deadline = $_POST['deadline'];

    $stmt = $conn->prepare("INSERT INTO tasks (project_id, mentor_id, task_name, deadline) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $project_id, $mentor_id, $task_name, $deadline);
    $stmt->execute();
    $stmt->close();

    // ✅ Set flash message with project name
    $_SESSION['success_message'] = "Task has been successfully assigned to <b>$project_name</b>";

    // ✅ Redirect to mentor dashboard
    header("Location: dashboard.php");
    exit();
}

// ✅ Fetch existing tasks for this project
$result = $conn->query("SELECT * FROM tasks WHERE project_id = $project_id");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Assign Tasks</title>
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
      margin-bottom: 20px;
    }
    .table td, .table th {
      vertical-align: middle;
      text-align: center;
    }
  </style>
</head>
<body>
<?php include("../includes/navbar.php"); ?>

<div class="container mt-4">
  <div class="page-header">
    <h2><i class="bi bi-list-task"></i> Assign Tasks for <?php echo htmlspecialchars($project_name); ?></h2>
    <p class="text-muted">Add new tasks and manage existing ones for this project</p>
  </div>

  <!-- Task Form -->
  <div class="card p-4">
    <h5 class="mb-3"><i class="bi bi-plus-circle"></i> Add New Task</h5>
    <form method="POST">
      <div class="mb-3">
        <label class="form-label">Task Name</label>
        <input type="text" name="task_name" class="form-control" placeholder="Enter task name" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Deadline</label>
        <input type="date" name="deadline" class="form-control" required>
      </div>
      <button type="submit" class="btn btn-primary">
        <i class="bi bi-check2-circle"></i> Add Task
      </button>
    </form>
  </div>

  <!-- Existing Tasks -->
  <div class="card p-4">
    <h5 class="mb-3"><i class="bi bi-clipboard-data"></i> Existing Tasks</h5>
    <?php if ($result->num_rows > 0): ?>
      <div class="table-responsive">
        <table class="table table-hover table-striped align-middle">
          <thead class="table-primary">
            <tr>
              <th>Task</th>
              <th>Status</th>
              <th>Deadline</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
              <tr>
                <td class="text-start"><?php echo htmlspecialchars($row['task_name']); ?></td>
                <td>
                  <?php 
                    if ($row['status'] === "completed") {
                      echo "<span class='badge bg-success'>Completed</span>";
                    } else {
                      $today = date("Y-m-d");
                      if (!empty($row['deadline']) && $row['deadline'] < $today) {
                        echo "<span class='badge bg-danger'>Overdue</span>";
                      } else {
                        echo "<span class='badge bg-warning text-dark'>Pending</span>";
                      }
                    }
                  ?>
                </td>
                <td>
                  <?php 
                    if (!empty($row['deadline'])) {
                      $deadline = date("d M Y", strtotime($row['deadline']));
                      $today = date("Y-m-d");
                      if ($row['deadline'] < $today && $row['status'] !== "completed") {
                        echo "<span class='text-danger fw-bold'>$deadline</span>";
                      } else {
                        echo "<span class='text-success fw-bold'>$deadline</span>";
                      }
                    } else {
                      echo "<span class='badge bg-secondary'>Not Set</span>";
                    }
                  ?>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="alert alert-info text-center">No tasks have been created for this project yet.</div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
