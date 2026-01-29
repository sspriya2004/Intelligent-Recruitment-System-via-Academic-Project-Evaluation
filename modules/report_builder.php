<?php
require_once __DIR__ . '/../fpdf/fpdf.php';

class ProjectReportBuilder extends FPDF {
    private $conn;
    private $project_id;
    private $student_id;
    private $project;
    private $student;
    private $evaluations;
    private $mentor_assignments;
    private $screenshots;
    
    public function __construct($conn, $project_id, $student_id) {
        parent::__construct();
        $this->conn = $conn;
        $this->project_id = $project_id;
        $this->student_id = $student_id;
        
        $this->loadProjectData();
        $this->loadStudentData();
        $this->loadEvaluations();
        $this->loadMentorAssignments();
        $this->loadScreenshots();
    }
    
    private function loadProjectData() {
        $stmt = $this->conn->prepare("SELECT * FROM projects WHERE id = ? AND student_id = ?");
        $stmt->bind_param("ii", $this->project_id, $this->student_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception("Project not found or access denied");
        }
        
        $this->project = $result->fetch_assoc();
    }
    
    private function loadStudentData() {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->bind_param("i", $this->student_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $this->student = $result->fetch_assoc();
        }
    }
    
    private function loadEvaluations() {
        $stmt = $this->conn->prepare("
            SELECT e.*, u.full_name as mentor_name 
            FROM evaluations e 
            JOIN users u ON e.mentor_id = u.id 
            WHERE e.project_id = ?
        ");
        $stmt->bind_param("i", $this->project_id);
        $stmt->execute();
        $this->evaluations = $stmt->get_result();
    }
    
    private function loadMentorAssignments() {
        $stmt = $this->conn->prepare("
            SELECT ma.*, u.full_name as mentor_name 
            FROM mentor_assignments ma 
            JOIN users u ON ma.mentor_id = u.id 
            WHERE ma.project_id = ?
        ");
        $stmt->bind_param("i", $this->project_id);
        $stmt->execute();
        $this->mentor_assignments = $stmt->get_result();
    }
    
    private function loadScreenshots() {
        $this->screenshots = [];
        if (!empty($this->project['screenshot_paths'])) {
            $this->screenshots = json_decode($this->project['screenshot_paths'], true);
        }
    }
    
    public function Header() {
        // Logo or title
        $this->SetFont('Arial', 'B', 15);
        $this->Cell(0, 10, 'Project Report', 0, 0, 'C');
        $this->Ln(20);
    }
    
    public function Footer() {
        // Position at 1.5 cm from bottom
        $this->SetY(-15);
        // Arial italic 8
        $this->SetFont('Arial', 'I', 8);
        // Page number
        $this->Cell(0, 10, 'Page '.$this->PageNo().'/{nb}', 0, 0, 'C');
    }
    
    public function generateReport() {
        $this->AddPage();
        $this->AliasNbPages();
        
        // Project Title
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(0, 10, $this->project['title'], 0, 1, 'C');
        $this->Ln(10);
        
        // Project Information
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(40, 10, 'Domain:', 0, 0);
        $this->SetFont('Arial', '');
        $this->Cell(0, 10, $this->project['domain'], 0, 1);
        $this->Ln(5);
        
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(40, 10, 'Student:', 0, 0);
        $this->SetFont('Arial', '');
        $this->Cell(0, 10, $this->student['full_name'], 0, 1);
        $this->Ln(5);
        
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(40, 10, 'Status:', 0, 0);
        $this->SetFont('Arial', '');
        $this->Cell(0, 10, ucfirst($this->project['status']), 0, 1);
        $this->Ln(5);
        
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(40, 10, 'Submission Date:', 0, 0);
        $this->SetFont('Arial', '');
        $this->Cell(0, 10, date('Y-m-d', strtotime($this->project['created_at'])), 0, 1);
        $this->Ln(5);
        
        if ($this->project['deadline']) {
            $this->SetFont('Arial', 'B', 12);
            $this->Cell(40, 10, 'Deadline:', 0, 0);
            $this->SetFont('Arial', '');
            $this->Cell(0, 10, date('Y-m-d', strtotime($this->project['deadline'])), 0, 1);
            $this->Ln(5);
        }
        
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(40, 10, 'Plagiarism Score:', 0, 0);
        $this->SetFont('Arial', '');
        $this->Cell(0, 10, round($this->project['plagiarism_score'], 2) . '%', 0, 1);
        $this->Ln(10);
        
        // Abstract
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 10, 'Abstract', 0, 1);
        $this->SetFont('Arial', '');
        $this->MultiCell(0, 10, $this->project['abstract']);
        $this->Ln(5);
        
        // Goals
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 10, 'Goals and Objectives', 0, 1);
        $this->SetFont('Arial', '');
        $this->MultiCell(0, 10, $this->project['goals']);
        $this->Ln(5);
        
        // Technology Stack
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 10, 'Technology Stack', 0, 1);
        $this->SetFont('Arial', '');
        $this->MultiCell(0, 10, $this->project['technology_stack']);
        $this->Ln(5);
        
        // Description
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 10, 'Description', 0, 1);
        $this->SetFont('Arial', '');
        $this->MultiCell(0, 10, $this->project['description']);
        $this->Ln(5);
        
        // Mentor Assignment
        if ($this->mentor_assignments->num_rows > 0) {
            $this->SetFont('Arial', 'B', 12);
            $this->Cell(0, 10, 'Mentor Assignment', 0, 1);
            $this->SetFont('Arial', '');
            while ($mentor = $this->mentor_assignments->fetch_assoc()) {
                $this->Cell(0, 10, 'Mentor: ' . $mentor['mentor_name'], 0, 1);
                $this->Cell(0, 10, 'Assigned on: ' . date('Y-m-d', strtotime($mentor['assigned_at'])), 0, 1);
                $this->Ln(5);
            }
        }
        
        // Evaluation Details
        if ($this->evaluations->num_rows > 0) {
            $this->SetFont('Arial', 'B', 12);
            $this->Cell(0, 10, 'Evaluation Details', 0, 1);
            $this->SetFont('Arial', '');
            while ($evaluation = $this->evaluations->fetch_assoc()) {
                $this->Cell(0, 10, 'Mentor: ' . $evaluation['mentor_name'], 0, 1);
                $this->Cell(0, 10, 'Score: ' . $evaluation['score'] . '/100', 0, 1);
                $this->Cell(0, 10, 'Feedback: ' . $evaluation['feedback'], 0, 1);
                $this->Cell(0, 10, 'Evaluated on: ' . date('Y-m-d', strtotime($evaluation['evaluated_at'])), 0, 1);
                $this->Ln(5);
            }
        }
        
        // Add screenshots if any
        if (!empty($this->screenshots)) {
            $this->SetFont('Arial', 'B', 12);
            $this->Cell(0, 10, 'Screenshots', 0, 1);
            $this->Ln(5);
            
            foreach ($this->screenshots as $screenshot) {
                if (file_exists($screenshot)) {
                    // Check if the image is supported by FPDF (JPEG or PNG)
                    $image_info = getimagesize($screenshot);
                    if ($image_info && in_array($image_info['mime'], ['image/jpeg', 'image/png'])) {
                        $this->Image($screenshot, 10, $this->GetY(), 80, 60);
                        $this->Ln(65);
                    }
                }
            }
        }
        
        // Output PDF
        $this->Output('project_report_' . $this->project_id . '.pdf', 'D');
    }
}
?>