<?php
session_start();
require_once("../config/db.php");

// Handle certificate download if requested
if (isset($_GET['download']) && !empty($_GET['download'])) {
    $certificate_id = (int)$_GET['download'];
    
    // Fetch certificate details
    $query = "
        SELECT c.*, u.id AS user_id 
        FROM certificates c
        JOIN users u ON c.student_id = u.id
        WHERE c.id = ?
    ";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $certificate_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $certificate = $result->fetch_assoc();
        
        // Check if the logged-in user is the student or an admin
        if ($_SESSION['user_id'] == $certificate['student_id'] || $_SESSION['role'] == 'admin') {
            // Try different possible file paths
            $possible_paths = [
                // Path if full path is stored in DB
                $certificate['file_path'],
                // Path if only filename is stored in DB
                __DIR__ . '/../assets/uploads/certificates/' . $certificate['file_path'],
                // Path with just the filename extracted from a full path
                __DIR__ . '/../assets/uploads/certificates/' . basename($certificate['file_path']),
                // Alternative paths
                $_SERVER['DOCUMENT_ROOT'] . '/assets/uploads/certificates/' . $certificate['file_path'],
                $_SERVER['DOCUMENT_ROOT'] . '/assets/uploads/certificates/' . basename($certificate['file_path']),
            ];
            
            $file_path = '';
            foreach ($possible_paths as $path) {
                if (file_exists($path)) {
                    $file_path = $path;
                    break;
                }
            }
            
            if (!empty($file_path)) {
                // Set headers to force download
                header('Content-Description: File Transfer');
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="' . basename($file_path) . '"');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . filesize($file_path));
                
                // Clear output buffer
                ob_clean();
                flush();
                
                // Read the file and output it
                readfile($file_path);
                exit;
            } else {
                // Debug information - remove in production
                echo "<h3>Debug Information</h3>";
                echo "<p>Certificate ID: " . $certificate_id . "</p>";
                echo "<p>File path in DB: " . $certificate['file_path'] . "</p>";
                echo "<p>Possible paths checked:</p>";
                echo "<ul>";
                foreach ($possible_paths as $path) {
                    echo "<li>" . $path . " - " . (file_exists($path) ? "EXISTS" : "NOT FOUND") . "</li>";
                }
                echo "</ul>";
                echo "<p>Current directory: " . __DIR__ . "</p>";
                echo "<p>Document root: " . $_SERVER['DOCUMENT_ROOT'] . "</p>";
                die("File not found on server. Debug information shown above.");
            }
        } else {
            die("You do not have permission to download this certificate.");
        }
    } else {
        die("Certificate not found.");
    }
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../index.php");
    exit();
}

 $student_id = $_SESSION['user_id'];

// Mark certificates as viewed when student visits this page
 $stmt = $conn->prepare("UPDATE certificates SET viewed = 1 WHERE student_id = ? AND (viewed = 0 OR viewed IS NULL)");
 $stmt->bind_param("i", $student_id);
 $stmt->execute();
 $stmt->close();

// Query to get certificates
 $stmt = $conn->prepare("SELECT c.*, p.title, p.domain 
                        FROM certificates c
                        JOIN projects p ON c.project_id = p.id
                        WHERE c.student_id = ? 
                        ORDER BY c.issued_at DESC");
 $stmt->bind_param("i", $student_id);
 $stmt->execute();
 $certificates = $stmt->get_result();

// If no certificates found with JOIN, try without JOIN to see if certificates exist at all
if ($certificates->num_rows == 0) {
    $stmt2 = $conn->prepare("SELECT * FROM certificates WHERE student_id = ?");
    $stmt2->bind_param("i", $student_id);
    $stmt2->execute();
    $certificates_no_join = $stmt2->get_result();
    
    if ($certificates_no_join->num_rows > 0) {
        // If certificates exist but without project info, show them with a warning
        $certificates = $certificates_no_join;
        $show_warning = true;
    } else {
        $show_warning = false;
    }
} else {
    $show_warning = false;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Certificates</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<style>
    body {
        background-color: #f8f9fa;
        font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
    }
    .certificate-card {
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        transition: transform 0.2s, box-shadow 0.2s;
        margin-bottom: 20px;
        overflow: hidden;
    }
    .certificate-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 15px rgba(0,0,0,0.1);
    }
    .certificate-header {
        padding: 15px 20px;
        color: white;
        font-weight: 600;
    }
    .part {
        background-color: #1e88e5;
    }
    .innov {
        background-color: #B8860B;
    }
    .best {
        background-color: #1e90ff;
    }
    .comp {
        background-color: #28a745;
    }
    .certificate-icon {
        font-size: 2rem;
        margin-right: 10px;
    }
    .certificate-body {
        padding: 20px;
    }
    .certificate-footer {
        background-color: #f8f9fa;
        padding: 10px 20px;
        border-top: 1px solid #e9ecef;
    }
    .page-header {
        text-align: center;
        margin-bottom: 30px;
    }
    .page-header h2 {
        font-weight: 600;
        color: #0d6efd;
    }
    .warning-banner {
        background-color: #fff3cd;
        border: 1px solid #ffeeba;
        color: #856404;
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 20px;
    }
    .certificate-type-badge {
        position: absolute;
        top: 10px;
        right: 10px;
        font-size: 0.8rem;
        padding: 5px 10px;
        border-radius: 20px;
    }
    .new-certificate {
        position: relative;
    }
    .new-certificate::after {
        content: "NEW";
        position: absolute;
        top: -10px;
        right: -10px;
        background-color: #dc3545;
        color: white;
        font-size: 0.7rem;
        font-weight: bold;
        padding: 3px 8px;
        border-radius: 10px;
        transform: rotate(15deg);
    }
    .debug-info {
        background-color: #f8d7da;
        border: 1px solid #f5c6cb;
        color: #721c24;
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 20px;
    }
</style>
</head>
<body>
<?php include("../includes/navbar.php"); ?>

<div class="container mt-4">
    <div class="page-header">
        <h2><i class="bi bi-award-fill"></i> My Certificates</h2>
        <p class="text-muted">View and download all your earned certificates</p>
    </div>
    
    <?php if ($show_warning): ?>
        <div class="warning-banner">
            <i class="bi bi-exclamation-triangle-fill"></i> 
            Some of your certificates are missing project information. This might be because they were generated before the system was updated. 
            Please contact your coordinator to regenerate these certificates properly.
        </div>
    <?php endif; ?>
    
    <?php if ($certificates->num_rows > 0): ?>
        <div class="row">
        <?php while ($cert = $certificates->fetch_assoc()): ?>
            <?php 
            $type_class = '';
            $type_display = '';
            $icon = '';
            $badge_color = '';
            $is_new = ($cert['viewed'] == 0);
            
            switch($cert['type']) {
                case 'part':
                    $type_class = 'part';
                    $type_display = 'Participation Certificate';
                    $icon = 'bi-award';
                    $badge_color = 'bg-primary';
                    break;
                case 'innov':
                    $type_class = 'innov';
                    $type_display = 'Innovation Award';
                    $icon = 'bi-lightning-charge-fill';
                    $badge_color = 'bg-warning';
                    break;
                case 'best':
                    $type_class = 'best';
                    $type_display = 'Best Project Award';
                    $icon = 'bi-trophy-fill';
                    $badge_color = 'bg-info';
                    break;
                case 'comp':
                    $type_class = 'comp';
                    $type_display = 'Certificate of Completion';
                    $icon = 'bi-patch-check-fill';
                    $badge_color = 'bg-success';
                    break;
                default:
                    $type_class = 'part';
                    $type_display = 'Certificate';
                    $icon = 'bi-award';
                    $badge_color = 'bg-primary';
            }
            ?>
            
            <div class="col-md-6 mb-4">
                <div class="certificate-card <?php echo $is_new ? 'new-certificate' : ''; ?>">
                    <div class="certificate-header <?php echo $type_class; ?>">
                        <i class="bi <?php echo $icon; ?> certificate-icon"></i>
                        <?php echo htmlspecialchars($type_display); ?>
                    </div>
                    <div class="certificate-body">
                        <?php if (isset($cert['title']) && $cert['title']): ?>
                            <h5><?php echo htmlspecialchars($cert['title']); ?></h5>
                            <p class="text-muted mb-2">Domain: <?php echo htmlspecialchars($cert['domain']); ?></p>
                        <?php else: ?>
                            <h5>Project information not available</h5>
                            <p class="text-muted mb-2">This certificate may need to be regenerated</p>
                        <?php endif; ?>
                        <p><i class="bi bi-calendar3"></i> Issued on: <?php echo date("d M Y", strtotime($cert['issued_at'])); ?></p>
                    </div>
                    <div class="certificate-footer">
                        <a href="?download=<?php echo $cert['id']; ?>" 
                           class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-download"></i> Download Certificate
                        </a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info text-center">
            <i class="bi bi-info-circle"></i> No certificates generated yet. Complete your project evaluations to earn certificates.
        </div>
    <?php endif; ?>
</div>
</body>
</html>