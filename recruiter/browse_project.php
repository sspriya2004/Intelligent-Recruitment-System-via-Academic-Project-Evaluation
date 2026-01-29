<?php
session_start();
require_once("../config/db.php");

// Only allow recruiters
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'recruiter') {
    header("Location: ../index.php");
    exit();
}

// Fetch all projects along with student name
 $projects = $conn->query("
    SELECT p.id, p.title, p.domain, u.full_name AS student_name, p.status, p.plagiarism_score
    FROM projects p
    JOIN users u ON p.student_id = u.id
    ORDER BY p.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Browse Projects - Recruiter</title>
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
    <h2><i class="bi bi-search"></i> Browse Student Projects</h2>
    <p class="text-muted">View all student projects and explore potential candidates</p>
  </div>

  <div class="card p-4 mb-4">
    <form method="GET" class="row g-3">
      <div class="col-md-4">
        <input type="text" name="search" class="form-control" placeholder="Search by project title or student">
      </div>
      <div class="col-md-4">
        <input type="text" name="domain" class="form-control" placeholder="Filter by domain">
      </div>
      <div class="col-md-4">
        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-filter"></i> Filter</button>
      </div>
    </form>
  </div>

  <div class="card p-4">
    <h5><i class="bi bi-folder2-open"></i> Projects List</h5>
    <?php
    // Apply filters if set
    $filter_sql = "SELECT p.id, p.title, p.domain, u.full_name AS student_name, p.status, p.plagiarism_score
                   FROM projects p
                   JOIN users u ON p.student_id = u.id
                   WHERE 1";

    $params = [];
    $types = "";

    if(!empty($_GET['search'])) {
        $filter_sql .= " AND (p.title LIKE ? OR u.full_name LIKE ?)";
        $search_param = "%".$_GET['search']."%";
        $params[] = $search_param;
        $params[] = $search_param;
        $types .= "ss";
    }

    if(!empty($_GET['domain'])) {
        $filter_sql .= " AND p.domain LIKE ?";
        $params[] = "%".$_GET['domain']."%";
        $types .= "s";
    }

    $filter_sql .= " ORDER BY p.created_at DESC";
    $stmt = $conn->prepare($filter_sql);

    if(!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    ?>

    <?php if($result->num_rows > 0): ?>
    <div class="table-responsive mt-3">
      <table class="table table-hover align-middle">
        <thead class="table-dark">
          <tr>
            <th>Title</th>
            <th>Student</th>
            <th>Domain</th>
            <th>Plagiarism Score</th>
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
              if($row['plagiarism_score'] !== null){
                  $score = round($row['plagiarism_score'],2);
                  $color = $score>60 ? 'danger' : ($score>30 ? 'warning text-dark' : 'success');
                  echo "<span class='badge bg-$color'>$score%</span>";
              } else {
                  echo "<span class='badge bg-secondary'>Not Checked</span>";
              }
              ?>
            </td>
            <td>
              <span class="badge bg-<?php
                echo $row['status']=='approved' ? 'success' : ($row['status']=='pending' ? 'warning text-dark' : 'secondary');
              ?> badge-status"><?php echo $row['status'] ?: 'Pending'; ?></span>
            </td>
            <td>
              <a href="project_details.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary">
                <i class="bi bi-eye"></i> View
              </a>
              <a href="contact_student.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-success">
                <i class="bi bi-person-plus"></i> Message
              </a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
      <div class="alert alert-info mt-3"><i class="bi bi-info-circle"></i> No projects found matching your filters.</div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>