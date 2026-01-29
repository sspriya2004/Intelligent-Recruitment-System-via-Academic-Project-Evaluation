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

// Include FPDF library
require_once __DIR__ . '/../fpdf/fpdf.php';

// Create new PDF document
 $pdf = new FPDF();
 $pdf->AddPage();

// Set default font - using Arial which is built into FPDF
 $pdf->SetFont('Arial', 'B', 16);

// Title
 $pdf->Cell(0, 10, 'Project Report', 0, 1, 'C');
 $pdf->Ln(5);

// Project Title
 $pdf->SetFont('Arial', 'B', 14);
 $pdf->Cell(0, 10, $project['title'], 0, 1, 'C');
 $pdf->Ln(10);

// Project Information
 $pdf->SetFont('Arial', 'B', 12);
 $pdf->Cell(40, 10, 'Domain:', 0, 0);
 $pdf->SetFont('Arial', '');
 $pdf->Cell(0, 10, $project['domain'], 0, 1);
 $pdf->Ln(5);

 $pdf->SetFont('Arial', 'B', 12);
 $pdf->Cell(40, 10, 'Student ID:', 0, 0);
 $pdf->SetFont('Arial', '');
 $pdf->Cell(0, 10, $student_id, 0, 1);
 $pdf->Ln(5);

 $pdf->SetFont('Arial', 'B', 12);
 $pdf->Cell(40, 10, 'Submission Date:', 0, 0);
 $pdf->SetFont('Arial', '');
 $pdf->Cell(0, 10, date('Y-m-d', strtotime($project['created_at'])), 0, 1);
 $pdf->Ln(5);

 $pdf->SetFont('Arial', 'B', 12);
 $pdf->Cell(40, 10, 'Deadline:', 0, 0);
 $pdf->SetFont('Arial', '');
 $pdf->Cell(0, 10, ($project['deadline'] ? date('Y-m-d', strtotime($project['deadline'])) : 'Not set'), 0, 1);
 $pdf->Ln(5);

 $pdf->SetFont('Arial', 'B', 12);
 $pdf->Cell(40, 10, 'Plagiarism Score:', 0, 0);
 $pdf->SetFont('Arial', '');
 $pdf->Cell(0, 10, round($project['plagiarism_score'], 2) . '%', 0, 1);
 $pdf->Ln(10);

// Abstract
 $pdf->SetFont('Arial', 'B', 12);
 $pdf->Cell(0, 10, 'Abstract', 0, 1);
 $pdf->SetFont('Arial', '');
 $pdf->MultiCell(0, 10, $project['abstract']);
 $pdf->Ln(5);

// Goals
 $pdf->SetFont('Arial', 'B', 12);
 $pdf->Cell(0, 10, 'Goals and Objectives', 0, 1);
 $pdf->SetFont('Arial', '');
 $pdf->MultiCell(0, 10, $project['goals']);
 $pdf->Ln(5);

// Technology Stack
 $pdf->SetFont('Arial', 'B', 12);
 $pdf->Cell(0, 10, 'Technology Stack', 0, 1);
 $pdf->SetFont('Arial', '');
 $pdf->MultiCell(0, 10, $project['technology_stack']);
 $pdf->Ln(5);

// Description
 $pdf->SetFont('Arial', 'B', 12);
 $pdf->Cell(0, 10, 'Description', 0, 1);
 $pdf->SetFont('Arial', '');
 $pdf->MultiCell(0, 10, $project['description']);
 $pdf->Ln(5);

// Evaluation Details
 $pdf->SetFont('Arial', 'B', 12);
 $pdf->Cell(0, 10, 'Evaluation Details', 0, 1);
 $pdf->SetFont('Arial', '');
 $pdf->MultiCell(0, 10, 'This project has been evaluated with a plagiarism score of ' . round($project['plagiarism_score'], 2) . '%.');
 $pdf->MultiCell(0, 10, 'Status: ' . ucfirst($project['status']));
 $pdf->Ln(5);

// Add screenshots if any
if (!empty($screenshots)) {
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 10, 'Screenshots', 0, 1);
    $pdf->Ln(5);
    
    foreach ($screenshots as $screenshot) {
        if (file_exists($screenshot)) {
            // Check if the image is supported by FPDF (JPEG or PNG)
            $image_info = getimagesize($screenshot);
            if ($image_info && in_array($image_info['mime'], ['image/jpeg', 'image/png'])) {
                $pdf->Image($screenshot, 10, $pdf->GetY(), 80, 60);
                $pdf->Ln(65);
            }
        }
    }
}

// Update the project to mark report as generated
 $update_stmt = $conn->prepare("UPDATE projects SET report_generated = 1 WHERE id = ?");
 $update_stmt->bind_param("i", $project_id);
 $update_stmt->execute();
 $update_stmt->close();

// Set success message
 $_SESSION['success'] = "Project report generated successfully!";

// Output PDF
 $pdf->Output('project_report_' . $project_id . '.pdf', 'D');
?>