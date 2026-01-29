<?php
session_start();
require_once("../config/db.php");

// Only allow students
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../index.php");
    exit();
}

// Function: extract text from file (basic for demo)
function extractTextFromFile($filePath) {
    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    $content = "";

    if (in_array($ext, ["txt", "php", "html", "css", "js"])) {
        $content = file_get_contents($filePath);
    } elseif (in_array($ext, ["doc", "docx", "pdf"])) {
        // For demo, we'll just read raw content.
        // In real case, you'd use libraries like `smalot/pdfparser` or `phpword`.
        $content = file_get_contents($filePath);
    } else {
        $content = file_get_contents($filePath);
    }

    return substr($content, 0, 5000); // limit size for performance
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $student_id = $_SESSION['user_id'];
    $title = trim($_POST['title']);
    $domain = trim($_POST['domain']);
    $description = trim($_POST['description']);
    $abstract = trim($_POST['abstract']);
    $goals = trim($_POST['goals']);
    $technology_stack = trim($_POST['technology_stack']);
    $deadline = !empty($_POST['deadline']) ? $_POST['deadline'] : null;

    // File upload handling
    $upload_dir = "../assets/uploads/";
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $file_name = basename($_FILES["project_file"]["name"]);
    $target_file = $upload_dir . time() . "_" . $file_name;

    $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    $allowed_types = ["zip", "pdf", "doc", "docx", "ppt", "pptx", "txt"];

    // Handle screenshot uploads
    $screenshot_paths = [];
    $screenshot_dir = "../assets/uploads/screenshots/";
    if (!is_dir($screenshot_dir)) {
        mkdir($screenshot_dir, 0777, true);
    }

    if (!empty($_FILES['screenshots']['name'][0])) {
        foreach ($_FILES['screenshots']['tmp_name'] as $key => $tmp_name) {
            $screenshot_name = $_FILES['screenshots']['name'][$key];
            $screenshot_error = $_FILES['screenshots']['error'][$key];
            
            if ($screenshot_error == UPLOAD_ERR_OK) {
                $screenshot_ext = strtolower(pathinfo($screenshot_name, PATHINFO_EXTENSION));
                if (in_array($screenshot_ext, ["jpg", "jpeg", "png", "gif"])) {
                    $screenshot_path = $screenshot_dir . time() . "_" . basename($screenshot_name);
                    move_uploaded_file($tmp_name, $screenshot_path);
                    $screenshot_paths[] = $screenshot_path;
                }
            }
        }
    }

    if (!in_array($file_type, $allowed_types)) {
        $error = "Only ZIP, PDF, DOC, DOCX, PPT, PPTX, TXT files are allowed.";
    } else {
        if (move_uploaded_file($_FILES["project_file"]["tmp_name"], $target_file)) {
            // Extract text from uploaded file
            $newText = extractTextFromFile($target_file);

            // Compare with other projects in DB
            $stmt = $conn->prepare("SELECT id, file_path FROM projects");
            $stmt->execute();
            $result = $stmt->get_result();

            $max_similarity = 0;

            while ($row = $result->fetch_assoc()) {
                $existingText = extractTextFromFile($row['file_path']);
                similar_text($newText, $existingText, $percent);
                if ($percent > $max_similarity) {
                    $max_similarity = $percent;
                }
            }

            $stmt->close();

            // Convert screenshot paths array to JSON for storage
            $screenshot_json = json_encode($screenshot_paths);

            // Set status as a variable
            $status = 'submitted';

            // Insert into DB
            $stmt = $conn->prepare("INSERT INTO projects (student_id, title, domain, description, abstract, goals, technology_stack, screenshot_paths, deadline, file_path, plagiarism_score, status, report_generated) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");
            $stmt->bind_param("isssssssssds", $student_id, $title, $domain, $description, $abstract, $goals, $technology_stack, $screenshot_json, $deadline, $target_file, $max_similarity, $status);

            if ($stmt->execute()) {
                $project_id = $stmt->insert_id;
                $success = "Project uploaded successfully! Plagiarism Score: " . round($max_similarity, 2) . "%";
                
                // Store project ID in session for report generation
                $_SESSION['last_uploaded_project_id'] = $project_id;
                
                // Redirect to dashboard with success message
                header("Location: dashboard.php?upload_success=1");
            } else {
                $error = "Database error: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = "File upload failed.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Upload Project - Student</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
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
      color: #0d6efd;
      font-weight: 600;
    }
    .card {
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }
    .form-label i {
      margin-right: 6px;
    }
    .btn-primary {
      border-radius: 8px;
      padding: 10px 20px;
      font-weight: 500;
    }
    .alert {
      border-radius: 8px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    .screenshot-preview {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      margin-top: 10px;
    }
    .screenshot-preview img {
      width: 100px;
      height: 100px;
      object-fit: cover;
      border-radius: 8px;
      border: 1px solid #dee2e6;
    }
    .section-title {
      font-weight: 600;
      color: #495057;
      border-bottom: 1px solid #dee2e6;
      padding-bottom: 5px;
      margin-bottom: 15px;
    }
    .form-text {
      font-size: 0.875rem;
      color: #6c757d;
    }
    .btn-outline-secondary {
      border-radius: 8px;
    }
    .report-card {
      border-left: 4px solid #0d6efd;
      margin-top: 20px;
    }
    .report-card .card-body {
      padding: 1.5rem;
    }
    .report-card h5 {
      color: #0d6efd;
      font-weight: 600;
      margin-bottom: 1rem;
    }
    .report-card p {
      margin-bottom: 0.5rem;
    }
    .report-card .btn {
      margin-top: 1rem;
    }
  </style>
</head>
<body>

<?php include("../includes/navbar.php"); ?>

<div class="container mt-5">
  <!-- Page Header -->
  <div class="page-header">
    <h2><i class="bi bi-cloud-upload-fill"></i> Upload Your Project</h2>
    <p class="text-muted">Submit your project details and file here</p>
  </div>

  <!-- Feedback Messages -->
  <?php if (isset($success)): ?>
    <div class="alert alert-success text-center">
      <i class="bi bi-check-circle-fill"></i> <?php echo $success; ?>
    </div>
    
    <!-- Project Report Builder Card -->
    <div class="card report-card">
      <div class="card-body">
        <h5><i class="bi bi-file-earmark-pdf"></i> Project Report Builder</h5>
        <p>Now that your project has been uploaded, you can generate a comprehensive project report in PDF format.</p>
        <p>The report will include:</p>
        <ul>
          <li>Project abstract and goals</li>
          <li>Technology stack details</li>
          <li>Project screenshots</li>
          <li>Plagiarism evaluation results</li>
          <li>Project status and submission details</li>
        </ul>
<a href="generate_report_simple.php?project_id=<?php echo $project_id; ?>" class="btn btn-primary">
    <i class="bi bi-file-earmark-pdf"></i> Generate Project Report
</a>
      </div>
    </div>
  <?php elseif (isset($error)): ?>
    <div class="alert alert-danger text-center">
      <i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?>
    </div>
  <?php endif; ?>

  <!-- Upload Form -->
  <div class="card p-4 mt-3">
    <form action="upload_project.php" method="POST" enctype="multipart/form-data">
      <!-- Basic Project Information -->
      <div class="section-title">Basic Project Information</div>
      
      <div class="mb-3">
          <label for="title" class="form-label"><i class="bi bi-journal-text"></i> Project Title</label>
          <input type="text" name="title" class="form-control" placeholder="Enter project title" required>
      </div>

      <div class="mb-3">
          <label for="domain" class="form-label"><i class="bi bi-tags"></i> Domain</label>
          <input type="text" name="domain" class="form-control" placeholder="e.g., AI, Web, Data Science" required>
      </div>

      <div class="mb-3">
          <label for="description" class="form-label"><i class="bi bi-card-text"></i> Description</label>
          <textarea name="description" class="form-control" rows="4" placeholder="Briefly describe your project" required></textarea>
      </div>

      <!-- Detailed Project Information -->
      <div class="section-title mt-4">Detailed Project Information</div>
      
      <div class="mb-3">
          <label for="abstract" class="form-label"><i class="bi bi-file-text"></i> Abstract</label>
          <textarea name="abstract" class="form-control" rows="4" placeholder="Provide a brief abstract of your project" required></textarea>
          <div class="form-text">A concise summary of your project, its purpose, and main findings.</div>
      </div>

      <div class="mb-3">
          <label for="goals" class="form-label"><i class="bi bi-bullseye"></i> Goals and Objectives</label>
          <textarea name="goals" class="form-control" rows="4" placeholder="List the main goals of your project" required></textarea>
          <div class="form-text">What are the main objectives you aim to achieve with this project?</div>
      </div>

      <div class="mb-3">
          <label for="technology_stack" class="form-label"><i class="bi bi-gear"></i> Technology Stack</label>
          <input type="text" name="technology_stack" class="form-control" placeholder="e.g., Python, TensorFlow, React" required>
          <div class="form-text">List the main technologies, frameworks, and tools used in your project.</div>
      </div>

      <div class="mb-3">
          <label for="deadline" class="form-label"><i class="bi bi-calendar3"></i> Project Deadline</label>
          <input type="date" name="deadline" class="form-control">
          <div class="form-text">When is this project due? (Optional)</div>
      </div>

      <!-- File Upload Section -->
      <div class="section-title mt-4">Project Files</div>
      
      <div class="mb-3">
          <label for="project_file" class="form-label"><i class="bi bi-file-earmark-zip"></i> Project File</label>
          <input type="file" name="project_file" class="form-control" required>
          <div class="form-text">Upload your project file (ZIP, PDF, DOC, DOCX, PPT, PPTX, TXT)</div>
      </div>

      <div class="mb-3">
          <label for="screenshots" class="form-label"><i class="bi bi-images"></i> Project Screenshots</label>
          <input type="file" name="screenshots[]" class="form-control" multiple accept="image/*">
          <div class="form-text">Upload screenshots of your project (JPG, PNG, GIF). You can select multiple files.</div>
          <div id="screenshot-preview" class="screenshot-preview"></div>
      </div>

      <!-- Submission Section -->
      <div class="d-grid gap-2 mt-4">
          <button type="submit" class="btn btn-primary">
              <i class="bi bi-upload"></i> Submit Project
          </button>
          <a href="dashboard.php" class="btn btn-outline-secondary">
              <i class="bi bi-arrow-left"></i> Back to Dashboard
          </a>
      </div>
    </form>
  </div>
</div>

<script>
// Preview screenshots before upload
document.querySelector('input[name="screenshots[]"]').addEventListener('change', function(e) {
    const previewContainer = document.getElementById('screenshot-preview');
    previewContainer.innerHTML = ''; // Clear previous previews
    
    if (this.files) {
        Array.from(this.files).forEach(file => {
            if (file.type.match('image.*')) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    previewContainer.appendChild(img);
                }
                
                reader.readAsDataURL(file);
            }
        });
    }
});

// Form validation
document.querySelector('form').addEventListener('submit', function(e) {
    const title = document.querySelector('input[name="title"]').value.trim();
    const domain = document.querySelector('input[name="domain"]').value.trim();
    const description = document.querySelector('textarea[name="description"]').value.trim();
    const abstract = document.querySelector('textarea[name="abstract"]').value.trim();
    const goals = document.querySelector('textarea[name="goals"]').value.trim();
    const technology = document.querySelector('input[name="technology_stack"]').value.trim();
    const fileInput = document.querySelector('input[name="project_file"]');
    
    if (!title || !domain || !description || !abstract || !goals || !technology || !fileInput.files.length) {
        e.preventDefault();
        
        // Create alert if it doesn't exist
        if (!document.querySelector('.alert-danger')) {
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-danger text-center';
            alertDiv.innerHTML = '<i class="bi bi-exclamation-triangle-fill"></i> Please fill in all required fields and upload a project file.';
            
            const container = document.querySelector('.container');
            const pageHeader = document.querySelector('.page-header');
            container.insertBefore(alertDiv, pageHeader.nextSibling);
            
            // Scroll to top
            window.scrollTo(0, 0);
        }
    }
});
</script>

<?php include("../includes/footer.php"); ?>

</body>
</html>