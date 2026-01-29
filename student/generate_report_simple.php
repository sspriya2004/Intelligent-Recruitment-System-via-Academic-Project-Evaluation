<?php
session_start();
require_once("../config/db.php");

// Only allow students
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../index.php");
    exit();
}

// Check if project_id is provided
if (!isset($_GET['project_id'])) {
    header("Location: dashboard.php");
    exit();
}

 $project_id = $_GET['project_id'];
 $student_id = $_SESSION['user_id'];

// Fetch project details
 $stmt = $conn->prepare("SELECT * FROM projects WHERE id = ? AND student_id = ?");
 $stmt->bind_param("ii", $project_id, $student_id);
 $stmt->execute();
 $result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Project not found or doesn't belong to this student
    header("Location: dashboard.php");
    exit();
}

 $project = $result->fetch_assoc();

// Check if report has already been generated
if ($project['report_generated']) {
    // Redirect back with a message
    $_SESSION['info'] = "Report has already been generated for this project.";
    header("Location: project_status.php");
    exit();
}

// Decode screenshot paths if they exist
 $screenshots = [];
if (!empty($project['screenshot_paths'])) {
    $screenshots = json_decode($project['screenshot_paths'], true);
}

// Generate HTML content for the report
 $html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Project Report: ' . htmlspecialchars($project['title']) . '</title>
    <style>
        @import url("https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap");
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: "Roboto", Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f5f5f5;
        }
        
        .container {
            max-width: 1000px;
            margin: 30px auto;
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #0d6efd, #6610f2);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }
        
        .report-title {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 10px;
            letter-spacing: 1px;
        }
        
        .project-title {
            font-size: 24px;
            font-weight: 500;
            opacity: 0.9;
        }
        
        .content {
            padding: 40px;
        }
        
        .section {
            margin-bottom: 40px;
        }
        
        .section-title {
            font-size: 22px;
            font-weight: 600;
            color: #0d6efd;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #0d6efd;
            position: relative;
        }
        
        .section-title:after {
            content: "";
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 60px;
            height: 2px;
            background-color: #6610f2;
        }
        
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
            background-color: #fff;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-radius: 8px;
            overflow: hidden;
        }
        
        .info-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        
        .info-table td {
            padding: 15px 20px;
            border: none;
            border-bottom: 1px solid #eee;
        }
        
        .info-table td:first-child {
            font-weight: 600;
            width: 30%;
            background-color: #f8f9fa;
            color: #0d6efd;
        }
        
        .info-table tr:last-child td {
            border-bottom: none;
        }
        
        p {
            margin-bottom: 15px;
            font-size: 16px;
            line-height: 1.7;
        }
        
        .screenshot-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin: 25px 0;
        }
        
        .screenshot {
            width: 100%;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .screenshot:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }
        
        .footer {
            text-align: center;
            padding: 30px;
            border-top: 1px solid #eee;
            color: #666;
            font-size: 14px;
        }
        
        .action-buttons {
            padding: 30px 40px;
            background-color: #f8f9fa;
            display: flex;
            justify-content: center;
            gap: 15px;
            border-top: 1px solid #eee;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn-primary {
            background-color: #0d6efd;
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #0b5ed7;
        }
        
        .btn-success {
            background-color: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background-color: #218838;
        }
        
        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
        }
        
        .tech-list {
            list-style-type: none;
            padding-left: 0;
        }
        
        .tech-list li {
            padding: 8px 0;
            padding-left: 25px;
            position: relative;
        }
        
        .tech-list li:before {
            content: "•";
            color: #0d6efd;
            font-size: 20px;
            position: absolute;
            left: 0;
            top: 6px;
        }
        
        .badge {
            display: inline-block;
            padding: 5px 10px;
            font-size: 14px;
            font-weight: 600;
            border-radius: 20px;
            margin-right: 8px;
        }
        
        .badge-primary {
            background-color: #0d6efd;
            color: white;
        }
        
        .badge-success {
            background-color: #28a745;
            color: white;
        }
        
        .badge-warning {
            background-color: #ffc107;
            color: #212529;
        }
        
        .badge-danger {
            background-color: #dc3545;
            color: white;
        }
        
        .evaluation-box {
            background-color: #f8f9fa;
            border-left: 4px solid #0d6efd;
            padding: 20px;
            border-radius: 0 8px 8px 0;
            margin: 20px 0;
        }
        
        @media print {
            body {
                background-color: #fff;
            }
            
            .container {
                box-shadow: none;
                margin: 0;
                max-width: 100%;
            }
            
            .action-buttons {
                display: none;
            }
            
            .section {
                page-break-inside: avoid;
            }
        }
        
        @media (max-width: 768px) {
            .container {
                margin: 15px;
                padding: 0;
            }
            
            .header {
                padding: 25px 20px;
            }
            
            .report-title {
                font-size: 28px;
            }
            
            .content {
                padding: 25px;
            }
            
            .screenshot-container {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1 class="report-title">PROJECT REPORT</h1>
            <div class="project-title">' . htmlspecialchars($project['title']) . '</div>
        </div>
        
        <div class="content">
            <div class="section">
                <h2 class="section-title">PROJECT INFORMATION</h2>
                <table class="info-table">
                    <tr>
                        <td>Domain</td>
                        <td>' . htmlspecialchars($project['domain']) . '</td>
                    </tr>
                    <tr>
                        <td>Student ID</td>
                        <td>' . htmlspecialchars($student_id) . '</td>
                    </tr>
                    <tr>
                        <td>Submission Date</td>
                        <td>' . date('F j, Y', strtotime($project['created_at'])) . '</td>
                    </tr>
                    <tr>
                        <td>Deadline</td>
                        <td>' . ($project['deadline'] ? date('F j, Y', strtotime($project['deadline'])) : 'Not set') . '</td>
                    </tr>
                    <tr>
                        <td>Plagiarism Score</td>
                        <td>
                            ' . round($project['plagiarism_score'], 2) . '%
                            ' . ($project['plagiarism_score'] > 30 ? 
                                ($project['plagiarism_score'] > 60 ? 
                                    '<span class="badge badge-danger">High</span>' : 
                                    '<span class="badge badge-warning">Medium</span>') : 
                                '<span class="badge badge-success">Low</span>') . '
                        </td>
                    </tr>
                    <tr>
                        <td>Status</td>
                        <td>
                            <span class="badge ' . ($project['status'] == 'approved' ? 'badge-success' : ($project['status'] == 'evaluated' ? 'badge-primary' : 'badge-warning')) . '">
                                ' . ucfirst($project['status']) . '
                            </span>
                        </td>
                    </tr>
                </table>
            </div>
            
            <div class="section">
                <h2 class="section-title">ABSTRACT</h2>
                <p>' . nl2br(htmlspecialchars($project['abstract'])) . '</p>
            </div>
            
            <div class="section">
                <h2 class="section-title">GOALS AND OBJECTIVES</h2>
                <p>' . nl2br(htmlspecialchars($project['goals'])) . '</p>
            </div>
            
            <div class="section">
                <h2 class="section-title">TECHNOLOGY STACK</h2>
            ';
    
    // Add technology stack as a list if it contains commas
    $tech_stack = htmlspecialchars($project['technology_stack']);
    if (strpos($tech_stack, ',') !== false) {
        $tech_items = explode(',', $tech_stack);
        $html .= '<ul class="tech-list">';
        foreach ($tech_items as $item) {
            $html .= '<li>' . trim($item) . '</li>';
        }
        $html .= '</ul>';
    } else {
        $html .= '<p>' . $tech_stack . '</p>';
    }
    
    $html .= '
            </div>
            
            <div class="section">
                <h2 class="section-title">PROJECT DESCRIPTION</h2>
                <p>' . nl2br(htmlspecialchars($project['description'])) . '</p>
            </div>
            
            <div class="section">
                <h2 class="section-title">EVALUATION DETAILS</h2>
                <div class="evaluation-box">
                    <p>This project has been evaluated with a plagiarism score of <strong>' . round($project['plagiarism_score'], 2) . '%</strong>.</p>
                    <p>Current Status: <strong>' . ucfirst($project['status']) . '</strong></p>
                </div>
            </div>';
    
    // Add screenshots if any
    if (!empty($screenshots)) {
        $html .= '
            <div class="section">
                <h2 class="section-title">PROJECT SCREENSHOTS</h2>
                <div class="screenshot-container">';
        
        foreach ($screenshots as $index => $screenshot) {
            if (file_exists($screenshot)) {
                $html .= '<img src="' . htmlspecialchars($screenshot) . '" class="screenshot" alt="Project Screenshot ' . ($index + 1) . '">';
            }
        }
        
        $html .= '
                </div>
            </div>';
    }
    
    $html .= '
        </div>
        
        <div class="action-buttons">
            <button onclick="window.print()" class="btn btn-primary">
                <i class="bi bi-printer"></i> Print Report
            </button>
            <button id="downloadBtn" onclick="downloadPDF()" class="btn btn-success">
                <i class="bi bi-download"></i> Download as PDF
            </button>
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left-circle"></i> Back to Dashboard
            </a>
        </div>
        
        <div class="footer">
            <p>This report was generated by the Intelligent Recruitment System on ' . date('F j, Y') . '.</p>
            <p>Report ID: RPT-' . $project_id . '-' . time() . '</p>
        </div>
    </div>
    
    <!-- Loading overlay -->
    <div id="loadingOverlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.7); z-index: 9999; justify-content: center; align-items: center; flex-direction: column;">
        <div style="background-color: white; padding: 30px; border-radius: 10px; text-align: center; max-width: 400px;">
            <div style="width: 50px; height: 50px; border: 5px solid #f3f3f3; border-top: 5px solid #0d6efd; border-radius: 50%; animation: spin 1s linear infinite; margin: 0 auto 20px;"></div>
            <h4>Generating PDF</h4>
            <p>Please wait while we create your report...</p>
        </div>
    </div>
    
    <style>
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</body>
</html>';

// Update the project to mark report as generated
 $update_stmt = $conn->prepare("UPDATE projects SET report_generated = 1 WHERE id = ?");
 $update_stmt->bind_param("i", $project_id);
 $update_stmt->execute();
 $update_stmt->close();

// Set success message
 $_SESSION['success'] = "Project report generated successfully!";

// Output HTML
echo $html;
?>

<!-- Add DOMPDF library for better PDF generation -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
// Function to check if all images are loaded
function checkImagesLoaded(callback) {
    const images = document.querySelectorAll('img.screenshot');
    let loadedImages = 0;
    let totalImages = images.length;
    
    if (totalImages === 0) {
        callback();
        return;
    }
    
    images.forEach(img => {
        if (img.complete) {
            loadedImages++;
        } else {
            img.addEventListener('load', () => {
                loadedImages++;
                if (loadedImages === totalImages) {
                    callback();
                }
            });
            img.addEventListener('error', () => {
                loadedImages++;
                if (loadedImages === totalImages) {
                    callback();
                }
            });
        }
    });
    
    // If all images are already loaded
    if (loadedImages === totalImages) {
        callback();
    }
}

// Function to download PDF
function downloadPDF() {
    const element = document.querySelector('.container');
    const loadingOverlay = document.getElementById('loadingOverlay');
    const downloadBtn = document.getElementById('downloadBtn');
    
    // Show loading overlay
    loadingOverlay.style.display = 'flex';
    downloadBtn.disabled = true;
    
    // Configure PDF options
    const opt = {
        margin: 10,
        filename: 'project_report_<?php echo $project_id; ?>.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { 
            scale: 2,
            useCORS: true,
            logging: false,
            width: element.scrollWidth,
            height: element.scrollHeight,
            scrollX: 0,
            scrollY: 0,
            backgroundColor: '#ffffff'
        },
        jsPDF: { 
            unit: 'mm', 
            format: 'a4', 
            orientation: 'portrait'
        },
        pagebreak: { 
            mode: ['avoid-all', 'css', 'legacy']
        }
    };
    
    // Generate PDF
    html2pdf().set(opt).from(element).save().then(() => {
        // Hide loading overlay
        loadingOverlay.style.display = 'none';
        downloadBtn.disabled = false;
    }).catch((error) => {
        console.error('PDF generation failed:', error);
        alert('PDF generation failed. Please try again or use the print option.');
        loadingOverlay.style.display = 'none';
        downloadBtn.disabled = false;
    });
}

// Check if all images are loaded and then enable the download button
document.addEventListener('DOMContentLoaded', function() {
    checkImagesLoaded(() => {
        const downloadBtn = document.getElementById('downloadBtn');
        downloadBtn.disabled = false;
    });
});
</script>