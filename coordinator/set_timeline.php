<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'coordinator') {
    header("Location: ../index.php");
    exit();
}

// ✅ Handle deadline update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $project_id = $_POST['project_id'];
    $deadline = $_POST['deadline'];

    $stmt = $conn->prepare("UPDATE projects SET deadline=? WHERE id=?");
    $stmt->bind_param("si", $deadline, $project_id);
    $stmt->execute();
    $stmt->close();

    // ✅ Save success message in session
    $_SESSION['success_message'] = "Deadline set successfully!";

    // ✅ Redirect to coordinator dashboard
    header("Location: dashboard.php");
    exit();
}

// ✅ Fetch only projects without deadlines
$projects = $conn->query("
    SELECT id, title 
    FROM projects 
    WHERE deadline IS NULL
");

// ✅ Fetch projects with deadlines (for table)
$sql = "SELECT p.title AS project_title, 
               u.full_name AS student_name,
               m.full_name AS mentor_name,
               p.deadline
        FROM projects p
        JOIN users u ON p.student_id = u.id
        LEFT JOIN mentor_assignments ma ON p.id = ma.project_id
        LEFT JOIN users m ON ma.mentor_id = m.id
        WHERE p.deadline IS NOT NULL
        ORDER BY p.deadline ASC";
$deadlines = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Set Timeline</title>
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
    .table thead th {
      text-align: center;
    }
    .table-hover tbody tr:hover {
      background-color: #f1f5ff;
    }
  </style>
</head>
<body>
<?php include("../includes/navbar.php"); ?>

<div class="container mt-4">
  <!-- Page Header -->
  <div class="page-header">
    <h2><i class="bi bi-calendar-check"></i> Set Project Deadlines</h2>
    <p class="text-muted">Define deadlines for student projects and track their progress</p>
  </div>

  <!-- Form -->
  <div class="card p-4 mb-4">
    <h5><i class="bi bi-plus-circle"></i> Add / Update Deadline</h5>
    <form method="POST">
      <div class="row g-3">
        <div class="col-md-5">
          <label class="form-label"><i class="bi bi-folder"></i> Select Project</label>
          <select name="project_id" class="form-select" required>
            <option value="">Choose a project...</option>
            <?php while ($p = $projects->fetch_assoc()): ?>
              <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['title']); ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="col-md-5">
          <label class="form-label"><i class="bi bi-calendar-event"></i> Deadline</label>
          <input type="date" name="deadline" class="form-control" required>
        </div>
        <div class="col-md-2 d-flex align-items-end">
          <button type="submit" class="btn btn-secondary w-100">
            <i class="bi bi-check2-circle"></i> Set
          </button>
        </div>
      </div>
    </form>
  </div>

  <!-- Deadlines Table -->
  <div class="card p-4">
    <h5><i class="bi bi-clock-history"></i> Projects with Deadlines</h5>
    <?php if ($deadlines->num_rows > 0): ?>
      <div class="table-responsive mt-3">
        <table class="table table-bordered table-hover align-middle">
          <thead class="table-dark">
            <tr>
              <th><i class="bi bi-folder2-open"></i> Project Title</th>
              <th><i class="bi bi-mortarboard"></i> Student</th>
              <th><i class="bi bi-person-badge"></i> Mentor</th>
              <th><i class="bi bi-calendar-date"></i> Deadline</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $deadlines->fetch_assoc()): ?>
              <tr>
                <td><?php echo htmlspecialchars($row['project_title']); ?></td>
                <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                <td><?php echo $row['mentor_name'] ?: "Not Assigned"; ?></td>
                <td>
                  <?php
                    if ($row['deadline']) {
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
    <?php else: ?>
      <div class="alert alert-info mt-3">
        <i class="bi bi-info-circle"></i> No deadlines have been set yet.
      </div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
