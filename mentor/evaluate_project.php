<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mentor') {
    header("Location: ../index.php");
    exit();
}

 $mentor_id = $_SESSION['user_id'];
 $project_id = $_GET['project_id'] ?? null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $score = intval($_POST['score']);
    $feedback = trim($_POST['feedback']);

    $stmt = $conn->prepare("INSERT INTO evaluations (project_id, mentor_id, score, feedback) VALUES (?, ?, ?, ?)
                            ON DUPLICATE KEY UPDATE score=?, feedback=?");
    $stmt->bind_param("iiisis", $project_id, $mentor_id, $score, $feedback, $score, $feedback);
    $stmt->execute();
    
    // Get the evaluation ID
    $evaluation_id = $stmt->insert_id;
    $stmt->close();

    $conn->query("UPDATE projects SET status='evaluated' WHERE id=$project_id");
    $success = "Evaluation submitted successfully!";
    
    // Generate certificates after evaluation
    // require_once("../modules/certificate_generator.php");
    // $certificateGenerator = new CertificateGenerator($conn);
    // $result = $certificateGenerator->generatePostEvaluationCertificates($evaluation_id);
    
    // if ($result['success']) {
    //     $success .= " Certificates generated successfully!";
    // } else {
    //     $error = "Evaluation saved but certificate generation failed: " . $result['message'];
    // }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Evaluate Project</title>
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
    .certificate-info {
      background-color: #e7f3ff;
      border-radius: 8px;
      padding: 15px;
      margin-top: 20px;
      border-left: 4px solid #0d6efd;
    }
  </style>
</head>
<body>
<?php include("../includes/navbar.php"); ?>

<div class="container mt-4">
  <div class="page-header">
    <h2><i class="bi bi-clipboard-check"></i> Evaluate Project #<?php echo $project_id; ?></h2>
    <p class="text-muted">Assign a score and provide constructive feedback for the student</p>
  </div>

  <?php if (isset($success)): ?>
    <div class="alert alert-success text-center">
      <i class="bi bi-check-circle-fill"></i> <?php echo $success; ?>
    </div>
  <?php endif; ?>
  
  <?php if (isset($error)): ?>
    <div class="alert alert-danger text-center">
      <i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?>
    </div>
  <?php endif; ?>

  <div class="card p-4">
    <form method="POST">
      <div class="mb-3">
        <label class="form-label"><i class="bi bi-star-fill"></i> Score (out of 100)</label>
        <input type="number" name="score" class="form-control" min="0" max="100" placeholder="Enter score (0-100)" required>
        <div class="form-text text-muted">Scores 90+ will generate an Innovation Award certificate. All evaluations generate a Participation Certificate.</div>
      </div>
      <div class="mb-3">
        <label class="form-label"><i class="bi bi-chat-left-text"></i> Feedback</label>
        <textarea name="feedback" class="form-control" rows="4" placeholder="Write constructive feedback for the student..." required></textarea>
      </div>
      
      <div class="certificate-info">
        <h5><i class="bi bi-info-circle"></i> Certificate Generation</h5>
        <p>After submitting your evaluation, the system will automatically generate:</p>
        <ul>
          <li><strong>Participation Certificate</strong> - For all evaluated projects</li>
          <li><strong>Innovation Award</strong> - For projects scoring 90 or higher</li>
          <li><strong>Best Project Award</strong> - For the highest scoring project in each domain</li>
        </ul>
      </div>
      
      <div class="d-flex justify-content-between mt-4">
        <button type="submit" class="btn btn-success">
          <i class="bi bi-send-check"></i> Submit Evaluation
        </button>
        <a href="dashboard.php" class="btn btn-primary">
          <i class="bi bi-arrow-left-circle"></i> Back to Dashboard
        </a>
      </div>
    </form>
  </div>
</div>
</body>
</html>