<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'coordinator') {
    header("Location: ../index.php");
    exit();
}

// Fixed query to check if certificate exists
  $topStudents = $conn->query("
    SELECT 
        u.id AS student_id, 
        u.full_name, 
        AVG(e.score) AS avg_score,
        MAX(e.score) AS max_score,
        (
            SELECT p2.id 
            FROM projects p2 
            JOIN evaluations e2 ON e2.project_id = p2.id 
            WHERE p2.student_id = u.id 
            ORDER BY e2.score DESC 
            LIMIT 1
        ) AS project_id,
        (
            SELECT p2.title 
            FROM projects p2 
            JOIN evaluations e2 ON e2.project_id = p2.id 
            WHERE p2.student_id = u.id 
            ORDER BY e2.score DESC 
            LIMIT 1
        ) AS project_title,
        (
            SELECT p2.domain 
            FROM projects p2 
            JOIN evaluations e2 ON e2.project_id = p2.id 
            WHERE p2.student_id = u.id 
            ORDER BY e2.score DESC 
            LIMIT 1
        ) AS project_domain,
        (SELECT COUNT(*) > 0 FROM certificates c WHERE c.student_id = u.id AND c.project_id = project_id AND c.type = 'part') AS has_participation,
        (SELECT COUNT(*) > 0 FROM certificates c WHERE c.student_id = u.id AND c.project_id = project_id AND c.type = 'innov') AS has_innovation,
        (SELECT COUNT(*) > 0 FROM certificates c WHERE c.student_id = u.id AND c.project_id = project_id AND c.type = 'best') AS has_best
    FROM evaluations e
    JOIN projects p ON e.project_id = p.id
    JOIN users u ON p.student_id = u.id
    GROUP BY u.id
    ORDER BY avg_score DESC 
    LIMIT 3");

 $domainStats = $conn->query("SELECT domain, COUNT(*) as cnt FROM projects GROUP BY domain");

 $successRate = $conn->query("SELECT (COUNT(*) * 100 / (SELECT COUNT(*) FROM projects)) AS rate 
                             FROM projects WHERE status='approved'")->fetch_assoc()['rate'];

// New certificate analytics
 $certificate_stats = [];
 $types = ['part', 'innov', 'best'];

foreach ($types as $type) {
    $query = "SELECT COUNT(*) as count FROM certificates WHERE type = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $type);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $certificate_stats[$type] = $result['count'];
}

// Get recent certificates
 $recent_certs_query = "SELECT c.type, c.issued_at, u.full_name, p.title 
                      FROM certificates c
                      JOIN users u ON c.student_id = u.id
                      JOIN projects p ON c.project_id = p.id
                      ORDER BY c.issued_at DESC 
                      LIMIT 5";
 $recent_certs = $conn->query($recent_certs_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Analytics</title>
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
    .list-group-item {
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .certificate-card {
      transition: transform 0.2s;
    }
    .certificate-card:hover {
      transform: translateY(-5px);
    }
    .table-responsive {
      border-radius: 8px;
      overflow: hidden;
    }
    .btn-generate {
      min-width: 120px;
      margin-left: 5px;
    }
    .certificate-buttons {
      display: flex;
      flex-wrap: wrap;
      gap: 5px;
    }
    .student-avatar {
  width: 50px;
  height: 50px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  background-color: #f0f8ff;
  flex-shrink: 0;
}

.certificate-section {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  min-width: 200px;
}

.certificate-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
}

.list-group-item {
  border: none;
  border-bottom: 1px solid #e9ecef;
  padding: 15px 0;
}

.list-group-item:last-child {
  border-bottom: none;
}

.btn-sm.rounded-circle {
  width: 32px;
  height: 32px;
  padding: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
}

/* Ensure the flex container takes full width */
.d-flex.justify-content-between {
  width: 100%;
}
.score-badges {
  display: flex;
  flex-direction: column;
  gap: 4px;
}
  </style>
</head>
<body>
<?php include("../includes/navbar.php"); ?>

<div class="container mt-4">
  <!-- Header -->
  <div class="page-header">
    <h2><i class="bi bi-bar-chart-line"></i> Analytics & Reports</h2>
    <p class="text-muted">Insights into project performance and student success</p>
  </div>

  <!-- Certificate Statistics Section -->
  <div class="row mb-4">
    <div class="col-md-4">
      <div class="card text-center certificate-card">
        <div class="card-body">
          <h5 class="card-title text-primary"><i class="bi bi-award"></i> Participation Certificates</h5>
          <h2 class="text-primary"><?php echo $certificate_stats['part']; ?></h2>
          <p class="text-muted">Total generated</p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card text-center certificate-card">
        <div class="card-body">
          <h5 class="card-title text-warning"><i class="bi bi-lightning-charge-fill"></i> Innovation Awards</h5>
          <h2 class="text-warning"><?php echo $certificate_stats['innov']; ?></h2>
          <p class="text-muted">High-scoring projects</p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card text-center certificate-card">
        <div class="card-body">
          <h5 class="card-title text-info"><i class="bi bi-trophy-fill"></i> Best Project Awards</h5>
          <h2 class="text-info"><?php echo $certificate_stats['best']; ?></h2>
          <p class="text-muted">Top domain projects</p>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4">
    <!-- Project Success Rate -->
    <div class="col-md-6">
      <div class="card p-4 text-center">
        <h5><i class="bi bi-graph-up"></i> Project Success Rate</h5>
        <h2 class="text-success fw-bold mt-3"><?php echo round($successRate, 2); ?>%</h2>
        <div class="progress mt-3">
          <div class="progress-bar bg-success" role="progressbar" 
               style="width: <?php echo round($successRate, 2); ?>%;" 
               aria-valuenow="<?php echo round($successRate, 2); ?>" 
               aria-valuemin="0" aria-valuemax="100">
          </div>
        </div>
      </div>
    </div>

    <!-- Top Performing Students -->
    <!-- Top Performing Students -->
<!-- Top Performing Students -->
<div class="col-md-6">
  <div class="card p-4">
    <h5><i class="bi bi-star-fill text-warning"></i> Top Performing Students</h5>
    <ul class="list-group mt-3">
      <?php while ($s = $topStudents->fetch_assoc()): ?>
        <li class="list-group-item">
          <div class="d-flex justify-content-between align-items-center">
            <!-- Student Info (Left Side) -->
            <div class="d-flex align-items-center">
              <div class="student-avatar me-3">
                <i class="bi bi-person-circle fs-3 text-primary"></i>
              </div>
              <div>
                <h6 class="mb-1"><?php echo htmlspecialchars($s['full_name']); ?></h6>
                <small class="text-muted"><?php echo htmlspecialchars($s['project_title']); ?> (<?php echo htmlspecialchars($s['project_domain']); ?>)</small>
              </div>
            </div>
            
            <!-- Certificate Actions (Right Side) -->
            <div class="certificate-section ms-auto">
              <div class="d-flex align-items-center">
                <div class="score-badges me-3">
                  <span class="badge bg-primary">Avg: <?php echo round($s['avg_score'], 2); ?></span>
                  <span class="badge bg-success">High: <?php echo round($s['max_score'], 2); ?></span>
                </div>
                <div class="certificate-actions">
                  <!-- Certificate Type Indicators -->
                  <div class="d-flex gap-1">
                    <!-- Participation Certificate -->
                    <div class="position-relative">
                      <?php if ($s['has_participation']): ?>
                        <button class="btn btn-sm btn-primary rounded-circle" disabled title="Participation Certificate Generated">
                          <i class="bi bi-check-lg"></i>
                        </button>
                      <?php else: ?>
                        <a href="../modules/certificate_generator.php?student_id=<?php echo $s['student_id']; ?>&project_id=<?php echo $s['project_id']; ?>&type=part" 
                           class="btn btn-sm btn-outline-primary rounded-circle" title="Generate Participation Certificate">
                          <i class="bi bi-award"></i>
                        </a>
                      <?php endif; ?>
                    </div>
                    
                    <!-- Innovation Award -->
                    <div class="position-relative">
                      <?php if ($s['max_score'] >= 90): ?>
                        <?php if ($s['has_innovation']): ?>
                          <button class="btn btn-sm btn-warning rounded-circle" disabled title="Innovation Award Generated">
                            <i class="bi bi-check-lg"></i>
                          </button>
                        <?php else: ?>
                          <a href="../modules/certificate_generator.php?student_id=<?php echo $s['student_id']; ?>&project_id=<?php echo $s['project_id']; ?>&type=innov" 
                             class="btn btn-sm btn-outline-warning rounded-circle" title="Generate Innovation Award">
                            <i class="bi bi-lightning-charge-fill"></i>
                          </a>
                        <?php endif; ?>
                      <?php else: ?>
                        <button class="btn btn-sm btn-outline-warning rounded-circle" disabled title="Score below 90">
                          <i class="bi bi-lightning-charge-fill"></i>
                        </button>
                      <?php endif; ?>
                    </div>
                    
                    <!-- Best Project Award -->
                    <div class="position-relative">
                      <?php if ($s['has_best']): ?>
                        <button class="btn btn-sm btn-info rounded-circle" disabled title="Best Project Award Generated">
                          <i class="bi bi-check-lg"></i>
                        </button>
                      <?php else: ?>
                        <a href="../modules/certificate_generator.php?student_id=<?php echo $s['student_id']; ?>&project_id=<?php echo $s['project_id']; ?>&type=best" 
                           class="btn btn-sm btn-outline-info rounded-circle" title="Generate Best Project Award">
                          <i class="bi bi-trophy-fill"></i>
                        </a>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </div>
              
              
            </div>
          </div>
        </li>
      <?php endwhile; ?>
    </ul>
  </div>
</div>
  </div>

  <!-- Recent Certificates Section -->
  <div class="card mt-4">
    <div class="card-header">
      <h5><i class="bi bi-award"></i> Recently Generated Certificates</h5>
    </div>
    <div class="card-body">
      <?php if ($recent_certs->num_rows > 0): ?>
        <div class="table-responsive">
          <table class="table table-striped">
            <thead>
              <tr>
                <th>Type</th>
                <th>Student</th>
                <th>Project</th>
                <th>Issued Date</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($cert = $recent_certs->fetch_assoc()): ?>
                <tr>
                  <td>
                    <?php 
                    $type_class = '';
                    $type_icon = '';
                    $type_display = '';
                    
                    switch($cert['type']) {
                        case 'part': 
                            $type_class = 'text-primary'; 
                            $type_icon = 'bi-award';
                            $type_display = 'Participation Certificate';
                            break;
                        case 'innov': 
                            $type_class = 'text-warning'; 
                            $type_icon = 'bi-lightning-charge-fill';
                            $type_display = 'Innovation Award';
                            break;
                        case 'best': 
                            $type_class = 'text-info'; 
                            $type_icon = 'bi-trophy-fill';
                            $type_display = 'Best Project Award';
                            break;
                        case 'comp': 
                            $type_class = 'text-success'; 
                            $type_icon = 'bi-patch-check-fill';
                            $type_display = 'Certificate of Completion';
                            break;
                        default:
                            $type_class = 'text-primary'; 
                            $type_icon = 'bi-award';
                            $type_display = 'Certificate';
                    }
                    ?>
                    <span class="<?php echo $type_class; ?>">
                      <i class="bi <?php echo $type_icon; ?>"></i>
                      <?php echo $type_display; ?>
                    </span>
                  </td>
                  <td><?php echo htmlspecialchars($cert['full_name']); ?></td>
                  <td><?php echo htmlspecialchars($cert['title']); ?></td>
                  <td><?php echo date('d M Y', strtotime($cert['issued_at'])); ?></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p class="text-muted">No certificates generated yet.</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- Projects by Domain -->
  <div class="card p-4 mt-4">
    <h5><i class="bi bi-diagram-3"></i> Projects by Domain</h5>
    <ul class="list-group mt-3">
      <?php while ($d = $domainStats->fetch_assoc()): ?>
        <li class="list-group-item">
          <span><i class="bi bi-folder2"></i> <?php echo htmlspecialchars($d['domain']); ?></span>
          <span class="badge bg-info"><?php echo $d['cnt']; ?> Projects</span>
        </li>
      <?php endwhile; ?>
    </ul>
  </div>
</div>

<script>
// Add JavaScript to handle button clicks and prevent multiple clicks
document.addEventListener('DOMContentLoaded', function() {
    const generateButtons = document.querySelectorAll('.btn-generate:not([disabled])');
    
    generateButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            // Prevent default behavior
            e.preventDefault();
            
            // Get the button ID
            const buttonId = this.id;
            const href = this.getAttribute('href');
            
            // Disable the button immediately
            this.disabled = true;
            this.innerHTML = '<i class="bi bi-hourglass-split"></i>';
            
            // Navigate to the certificate generation page
            window.location.href = href;
        });
    });
});
</script>
</body>
</html>