<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../index.php");
    exit();
}

$student_id = $_SESSION['user_id'];

// ✅ Update task status if student marks it completed
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['task_id'])) {
    $task_id = intval($_POST['task_id']);
    
    $stmt = $conn->prepare("UPDATE tasks 
                            SET status='completed' 
                            WHERE id=? 
                              AND project_id IN (SELECT id FROM projects WHERE student_id=?)");
    $stmt->bind_param("ii", $task_id, $student_id);
    $stmt->execute();
    $stmt->close();

    // ✅ Redirect to dashboard with success flag
    header("Location: dashboard.php?task_completed=1");
    exit();
}

// ✅ Fetch tasks for student’s projects
$sql = "SELECT t.id, t.task_name, t.status, t.deadline, p.title AS project_title
        FROM tasks t
        JOIN projects p ON t.project_id = p.id
        WHERE p.student_id=?
        ORDER BY t.deadline ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$tasks = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>My Tasks</title>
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
    .btn-sm {
      font-size: 0.8rem;
    }
  </style>
</head>
<body>

<?php include("../includes/navbar.php"); ?>

<div class="container mt-4">
  <div class="page-header">
    <h2><i class="bi bi-list-task"></i> My Project Tasks</h2>
    <p class="text-muted">View and update the status of your assigned project tasks</p>
  </div>

  <div class="card p-3">
    <?php if ($tasks->num_rows > 0): ?>
      <div class="table-responsive">
        <table class="table table-hover table-striped align-middle">
          <thead class="table-primary">
            <tr>
              <th>Project</th>
              <th>Task</th>
              <th>Status</th>
              <th>Deadline</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $tasks->fetch_assoc()): ?>
              <tr>
                <td class="text-start"><?php echo htmlspecialchars($row['project_title']); ?></td>
                <td><?php echo htmlspecialchars($row['task_name']); ?></td>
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
                <td>
                  <?php if ($row['status'] !== "completed"): ?>
                    <form method="POST" style="display:inline;">
                      <input type="hidden" name="task_id" value="<?php echo $row['id']; ?>">
                      <button type="submit" class="btn btn-sm btn-success">
                        <i class="bi bi-check2-circle"></i> Mark Completed
                      </button>
                    </form>
                  <?php else: ?>
                    ✅ <span class="text-muted">Done</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="alert alert-info text-center">No tasks have been assigned to you yet.</div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
