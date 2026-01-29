<?php
session_start();
require_once("../config/db.php");

// Only allow recruiters
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'recruiter') {
    header("Location: ../index.php");
    exit();
}

// Default filter values
$domain = $_GET['domain'] ?? '';
$student = $_GET['student'] ?? '';
$min_score = $_GET['min_score'] ?? '';
$max_score = $_GET['max_score'] ?? '';

// Build query with filters
$sql = "SELECT p.id, p.title, p.domain, u.full_name AS student_name, p.plagiarism_score, e.score AS mentor_score, p.status
        FROM projects p
        JOIN users u ON p.student_id = u.id
        LEFT JOIN evaluations e ON p.id = e.project_id
        WHERE 1";

$params = [];
$types = "";

if ($domain) {
    $sql .= " AND p.domain LIKE ?";
    $params[] = "%$domain%";
    $types .= "s";
}

if ($student) {
    $sql .= " AND u.full_name LIKE ?";
    $params[] = "%$student%";
    $types .= "s";
}

if ($min_score !== '') {
    $sql .= " AND e.score >= ?";
    $params[] = $min_score;
    $types .= "i";
}

if ($max_score !== '') {
    $sql .= " AND e.score <= ?";
    $params[] = $max_score;
    $types .= "i";
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $conn->prepare($sql);
if(!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Filter Projects - Recruiter</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { background-color: #f8f9fa; font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; }
.page-header { text-align: center; margin-bottom: 30px; }
.page-header h2 { color: #0d6efd; font-weight: 600; }
.card { border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
.table-hover tbody tr:hover { background-color: #f1f5ff; }
.badge-status { text-transform: capitalize; }
</style>
</head>
<body>
<?php include("../includes/navbar.php"); ?>

<div class="container mt-4">
  <div class="page-header">
    <h2><i class="bi bi-funnel"></i> Filter Student Projects</h2>
    <p class="text-muted">Refine projects by domain, student name, or evaluation score</p>
  </div>

  <!-- Filter Form -->
  <div class="card p-4 mb-4">
    <form method="GET" class="row g-3">
      <div class="col-md-3">
        <input type="text" name="domain" class="form-control" placeholder="Domain" value="<?php echo htmlspecialchars($domain); ?>">
      </div>
      <div class="col-md-3">
        <input type="text" name="student" class="form-control" placeholder="Student Name" value="<?php echo htmlspecialchars($student); ?>">
      </div>
      <div class="col-md-2">
        <input type="number" name="min_score" class="form-control" placeholder="Min Score" value="<?php echo htmlspecialchars($min_score); ?>">
      </div>
      <div class="col-md-2">
        <input type="number" name="max_score" class="form-control" placeholder="Max Score" value="<?php echo htmlspecialchars($max_score); ?>">
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-filter"></i> Apply</button>
      </div>
    </form>
  </div>

  <!-- Filtered Projects Table -->
  <div class="card p-4">
    <?php if($result->num_rows > 0): ?>
    <div class="table-responsive mt-3">
      <table class="table table-hover align-middle">
        <thead class="table-dark">
          <tr>
            <th>Title</th>
            <th>Student</th>
            <th>Domain</th>
            <th>Mentor Score</th>
            <th>Plagiarism</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php while($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?php echo htmlspecialchars($row['title']); ?></td>
            <td><?php echo htmlspecialchars($row['student_name']); ?></td>
            <td><?php echo htmlspecialchars($row['domain']); ?></td>
            <td>
              <?php 
              if($row['mentor_score'] !== null) {
                $score = $row['mentor_score'];
                $color = $score>=80?'success':($score>=50?'warning text-dark':'danger');
                echo "<span class='badge bg-$color'>$score/100</span>";
              } else {
                echo "<span class='badge bg-secondary'>Pending</span>";
              }
              ?>
            </td>
            <td>
              <?php 
              if($row['plagiarism_score'] !== null) {
                $p = round($row['plagiarism_score'],2);
                $color = $p>60?'danger':($p>30?'warning text-dark':'success');
                echo "<span class='badge bg-$color'>$p%</span>";
              } else {
                echo "<span class='badge bg-secondary'>Not Checked</span>";
              }
              ?>
            </td>
            <td>
              <span class="badge bg-<?php echo $row['status']=='approved'?'success':($row['status']=='pending'?'warning text-dark':'secondary'); ?> badge-status">
                <?php echo $row['status'] ?: 'Pending'; ?>
              </span>
            </td>
            <td>
              <a href="project_details.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary">
                <i class="bi bi-eye"></i> View
              </a>
              <a href="contact_student.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-success">
                <i class="bi bi-envelope"></i> Contact
              </a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
      <div class="alert alert-info mt-3"><i class="bi bi-info-circle"></i> No projects match your filters.</div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
