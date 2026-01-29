<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'coordinator') {
    header("Location: ../index.php");
    exit();
}

// ✅ Handle assigning mentor
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $mentor_id = $_POST['mentor_id'];
    $project_id = $_POST['project_id'];
    $coordinator_id = $_SESSION['user_id']; // logged-in coordinator

    $stmt = $conn->prepare("INSERT INTO mentor_assignments (mentor_id, project_id, coordinator_id) 
                            VALUES (?, ?, ?)
                            ON DUPLICATE KEY UPDATE mentor_id=?, coordinator_id=?");
    $stmt->bind_param("iiiii", $mentor_id, $project_id, $coordinator_id, $mentor_id, $coordinator_id);
    $stmt->execute();
    $stmt->close();

    // ✅ Save success message in session
    $_SESSION['success_message'] = "Mentor assigned successfully!";

    // ✅ Redirect to coordinator dashboard
    header("Location: dashboard.php");
    exit();
}

// ✅ Fetch mentors & projects
$mentors = $conn->query("SELECT id, full_name FROM users WHERE role='mentor'");
// Fetch only projects without a mentor assigned
$projects = $conn->query("
    SELECT p.id, p.title 
    FROM projects p
    LEFT JOIN mentor_assignments ma ON p.id = ma.project_id
    WHERE ma.project_id IS NULL
");

// ✅ Fetch existing assignments
$sql = "SELECT p.title AS project_title, 
               u1.full_name AS student_name, 
               u2.full_name AS mentor_name
        FROM mentor_assignments ma
        JOIN projects p ON ma.project_id = p.id
        JOIN users u1 ON p.student_id = u1.id
        JOIN users u2 ON ma.mentor_id = u2.id
        ORDER BY p.title ASC";
$assignments = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Assign Mentors</title>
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
  <!-- Header -->
  <div class="page-header">
    <h2><i class="bi bi-person-badge"></i> Assign Mentors</h2>
    <p class="text-muted">Map mentors to projects and track assignments</p>
  </div>

  <!-- Assignment Form -->
  <div class="card p-4 mb-4">
    <h5 class="mb-3"><i class="bi bi-plus-circle"></i> New Assignment</h5>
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
          <label class="form-label"><i class="bi bi-person"></i> Select Mentor</label>
          <select name="mentor_id" class="form-select" required>
            <option value="">Choose a mentor...</option>
            <?php while ($m = $mentors->fetch_assoc()): ?>
              <option value="<?php echo $m['id']; ?>"><?php echo htmlspecialchars($m['full_name']); ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="col-md-2 d-flex align-items-end">
          <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-check2-circle"></i> Assign
          </button>
        </div>
      </div>
    </form>
  </div>

  <!-- Table of Assignments -->
  <div class="card p-4">
    <h5><i class="bi bi-list-task"></i> Current Mentor Assignments</h5>
    <?php if ($assignments->num_rows > 0): ?>
      <div class="table-responsive mt-3">
        <table class="table table-bordered table-hover align-middle">
          <thead class="table-dark">
            <tr>
              <th><i class="bi bi-folder2-open"></i> Project Title</th>
              <th><i class="bi bi-mortarboard"></i> Student</th>
              <th><i class="bi bi-person-badge-fill"></i> Mentor</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $assignments->fetch_assoc()): ?>
              <tr>
                <td><?php echo htmlspecialchars($row['project_title']); ?></td>
                <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                <td><?php echo htmlspecialchars($row['mentor_name']); ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="alert alert-info mt-3">
        <i class="bi bi-info-circle"></i> No mentor assignments yet.
      </div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>

