<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// helper: check if a column exists in a table
function column_exists($conn, $table, $column) {
    $safe_table = $conn->real_escape_string($table);
    $safe_col   = $conn->real_escape_string($column);
    $res = $conn->query("SHOW COLUMNS FROM `{$safe_table}` LIKE '{$safe_col}'");
    return ($res && $res->num_rows > 0);
}

// Determine if users table has company column
$users_has_company = column_exists($conn, 'users', 'company');

// Determine which datetime column exists in recruiter_messages for "message sent"
$msg_date_col = null;
foreach (['created_at','created_on','message_date','sent_at','sent_on'] as $c) {
    if (column_exists($conn, 'recruiter_messages', $c)) {
        $msg_date_col = $c;
        break;
    }
}
// If none found, we'll still select NULL as message_date

// =============================
// Stats queries (adapted)
// =============================

// Total messages sent
$total_messages_sql = "SELECT COUNT(*) AS total_messages FROM recruiter_messages";
$total_messages_res = $conn->query($total_messages_sql);
$total_messages = $total_messages_res ? (int)$total_messages_res->fetch_assoc()['total_messages'] : 0;

// Total interested students (distinct students who responded 'accepted')
$interested_students_sql = "
    SELECT COUNT(DISTINCT student_id) AS interested_students
    FROM recruiter_messages
    WHERE student_response = 'accepted'
";
$interested_students_res = $conn->query($interested_students_sql);
$interested_students = $interested_students_res ? (int)$interested_students_res->fetch_assoc()['interested_students'] : 0;

// Company / recruiter stats: get recruiter name, and company if available
if ($users_has_company) {
    // users has company column
    $company_stats_sql = "
        SELECT
            ur.full_name AS recruiter_name,
            ur.company_name AS company_name,
            COUNT(DISTINCT rm.student_id) AS interested_count
        FROM recruiter_messages rm
        JOIN users ur ON rm.recruiter_id = ur.id
        WHERE rm.student_response = 'accepted'
        GROUP BY ur.full_name, ur.company
        ORDER BY interested_count DESC
    ";
} else {
    // no company column, return empty company string
    $company_stats_sql = "
        SELECT
            ur.full_name AS recruiter_name,
            company_name AS company_name,
            COUNT(DISTINCT rm.student_id) AS interested_count
        FROM recruiter_messages rm
        JOIN users ur ON rm.recruiter_id = ur.id
        WHERE rm.student_response = 'accepted'
        GROUP BY ur.full_name
        ORDER BY interested_count DESC
    ";
}
$company_stats_res = $conn->query($company_stats_sql);

// Interested student list (select message date column dynamically)
$select_msg_date = $msg_date_col ? "rm.`{$msg_date_col}` AS message_date" : "NULL AS message_date";

$interested_list_sql = "
    SELECT
        rm.*,
        us.full_name AS student_name,
        us.email AS student_email,
        us.phone AS student_phone,
        ur.full_name AS recruiter_name,
        ur.company_name AS company_name,
        {$select_msg_date}
    FROM recruiter_messages rm
    JOIN users us ON rm.student_id = us.id
    JOIN users ur ON rm.recruiter_id = ur.id
    WHERE rm.student_response = 'accepted'
    ORDER BY rm.id DESC
";
$interested_list_res = $conn->query($interested_list_sql);

// --- HTML output below (kept mostly the same, but uses the safe fields) ---
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>Placement Report</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { background:#f8f9fa; font-family:"Segoe UI", Tahoma, Geneva, Verdana, sans-serif; }
.stats-card{ border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.08); margin-bottom:20px; transition: transform .2s;}
.stats-card:hover{ transform: translateY(-5px); }
.stats-icon{ font-size:2.5rem; margin-bottom:10px; }
.report-section{ background:#fff; border-radius:12px; padding:25px; margin-bottom:30px; box-shadow:0 4px 12px rgba(0,0,0,0.08); }
.student-card{ border:1px solid #e0e0e0; border-radius:10px; padding:15px; margin-bottom:15px; transition:all .3s;}
.student-card:hover{ box-shadow:0 5px 15px rgba(0,0,0,0.1); transform: translateY(-3px); }
.student-name{ font-size:1.2rem; font-weight:600; color:#333; }
.company-name{ font-size:1.05rem; color:#0d6efd; }
.navbar{ background:#0d6efd; padding:10px 0; }
.navbar-brand{ color:#fff !important; font-weight:600; }
.status-badge{ font-size:.8rem; padding:4px 8px; border-radius:20px; }
.interested-badge{ background:#d4edda; color:#155724; }
.small-muted{ font-size:.9rem; color:#666; }
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark">
  <div class="container"><a class="navbar-brand" href="#">Placement Portal</a></div>
</nav>

<div class="container mt-4">
  <div class="page-header text-center mb-4">
    <h2><i class="bi bi-bar-chart-fill"></i> Placement Report</h2>
    <p class="text-muted">Overview of messages and interested students</p>
  </div>

  <div class="row mb-4">
    <div class="col-md-6">
      <div class="stats-card bg-primary text-white p-3 text-center">
        <i class="bi bi-envelope-fill stats-icon"></i>
        <h4><?php echo (int)$total_messages; ?></h4>
        <p>Total Messages Sent</p>
      </div>
    </div>
    <div class="col-md-6">
      <div class="stats-card bg-success text-white p-3 text-center">
        <i class="bi bi-person-heart stats-icon"></i>
        <h4><?php echo (int)$interested_students; ?></h4>
        <p>Total Interested Students</p>
      </div>
    </div>
  </div>

  <div class="card mb-4">
    <div class="card-header bg-white"><h5 class="mb-0">Recruiter / Company Stats</h5></div>
    <div class="card-body">
      <?php if ($company_stats_res && $company_stats_res->num_rows > 0): ?>
        <div class="table-responsive">
          <table class="table table-hover">
            <thead><tr><th>Recruiter</th><th>Company</th><th>Interested Students</th></tr></thead>
            <tbody>
              <?php while ($c = $company_stats_res->fetch_assoc()): ?>
                <tr>
                  <td><?php echo htmlspecialchars($c['recruiter_name']); ?></td>
                  <td><?php echo htmlspecialchars($c['company_name'] ?: '—'); ?></td>
                  <td><?php echo (int)$c['interested_count']; ?></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="alert alert-info text-center"><i class="bi bi-info-circle"></i> No recruiter stats available.</div>
      <?php endif; ?>
    </div>
  </div>

  <div class="report-section">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h3 class="mb-0"><i class="bi bi-award-fill"></i> Interested Students</h3>
      <button class="btn btn-success btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
    </div>

    <?php if ($interested_list_res && $interested_list_res->num_rows > 0): ?>
      <div class="row">
        <?php while ($s = $interested_list_res->fetch_assoc()): ?>
          <div class="col-md-6 col-lg-4 mb-4">
            <div class="student-card">
              <div class="d-flex justify-content-between align-items-start">
                <div class="student-name"><?php echo htmlspecialchars($s['student_name']); ?></div>
                <span class="status-badge interested-badge">Interested</span>
              </div>
              <div class="company-name"><?php echo htmlspecialchars($s['company_name'] ?: '—'); ?></div>
              <div class="mt-2"><i class="bi bi-envelope"></i> <?php echo htmlspecialchars($s['student_email'] ?? ''); ?></div>
              <div class="mt-2 small-muted">
                Message Sent: 
                <?php
                  if (!empty($s['message_date']) && $s['message_date'] != '0000-00-00 00:00:00') {
                      echo date('d M Y', strtotime($s['message_date']));
                  } else {
                      echo '—';
                  }
                ?>
              </div>
            </div>
          </div>
        <?php endwhile; ?>
      </div>
    <?php else: ?>
      <div class="alert alert-info text-center"><i class="bi bi-info-circle"></i> No interested students found.</div>
    <?php endif; ?>
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
