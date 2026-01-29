<?php
// ==========================================================
// Certificate Generator Module - INDIVIDUAL CERTIFICATES
// ==========================================================
// ✅ Generates certificates for specific students and types
// ✅ Shows popup alert message when done
// ✅ Supports participation, innovation, and best certificates
// ==========================================================

// Include database connection and TCPDF library
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../vendor/autoload.php'; // TCPDF autoload

class CertificateGenerator {
    private $conn;
    private $outputDir;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
        $this->outputDir = __DIR__ . '/../assets/uploads/certificates/';
        if (!file_exists($this->outputDir)) {
            mkdir($this->outputDir, 0777, true);
        }
    }

    // ------------------------------------------------------
    // Generate Certificate for Specific Student and Type
    // ------------------------------------------------------
    public function generateCertificate($student_id, $certificate_type) {
        // Get student's latest evaluation
        $query = "
            SELECT 
                e.project_id, 
                p.title AS project_title, 
                u.full_name AS student_name, 
                e.score, 
                e.mentor_id, 
                m.full_name AS mentor_name
            FROM evaluations e
            JOIN projects p ON e.project_id = p.id
            JOIN users u ON p.student_id = u.id
            JOIN users m ON e.mentor_id = m.id
            WHERE p.student_id = ?
            ORDER BY e.id DESC
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $this->showPopup("No evaluation found for this student.");
            return;
        }

        $row = $result->fetch_assoc();
        $pdfPath = $this->generateCertificatePDF($row, $certificate_type);

        if ($pdfPath) {
            $this->saveCertificateRecord($student_id, $row['project_id'], $certificate_type, $pdfPath);
            $this->showPopup(ucfirst($certificate_type) . " certificate generated successfully for " . $row['student_name'] . "!");
        } else {
            $this->showPopup("Failed to generate certificate.");
        }
    }

    // ------------------------------------------------------
    // Generate PDF using TCPDF - ENHANCED PROFESSIONAL FORMAT
    // ------------------------------------------------------
    private function generateCertificatePDF($data, $type) {
        try {
            $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
            $pdf->SetCreator('Intelligent Recruitment System');
            $pdf->SetTitle('Certificate of ' . ucfirst($type));
            $pdf->SetMargins(20, 20, 20);
            $pdf->AddPage();
            
            // Set document properties
            $pdf->SetAutoPageBreak(false, 0);
            
            // Add background
            $bgPath = __DIR__ . '/../assets/certificate_bg.jpg';
            if (file_exists($bgPath)) {
                $pdf->Image($bgPath, 0, 0, 297, 210, '', '', '', false, 300);
            } else {
                // If no background, add a colored background
                $pdf->SetFillColor(250, 248, 240);
                $pdf->Rect(0, 0, 297, 210, 'F');
            }
            
            // Add decorative border
            $pdf->SetDrawColor(180, 140, 80);
            $pdf->SetLineWidth(2);
            $pdf->Rect(15, 15, 267, 180, 'D');
            
            // Add inner border
            $pdf->SetDrawColor(200, 170, 120);
            $pdf->SetLineWidth(0.5);
            $pdf->Rect(20, 20, 257, 170, 'D');
            
            // Add header with logo placeholder
            $logoPath = __DIR__ . '/../assets/logo.png';
            if (file_exists($logoPath)) {
                $pdf->Image($logoPath, 30, 30, 40, 40, '', '', '', false, 300);
            }
            
            // Certificate title
            $pdf->SetFont('times', 'B', 36);
            $pdf->SetTextColor(50, 50, 120);
            $pdf->SetXY(80, 30);
            
            // Correct certificate type names
            $typeTitle = '';
            if ($type === 'innov') {
                $typeTitle = 'Innovation';
            } elseif ($type === 'best') {
                $typeTitle = 'Best Project';
            } else {
                $typeTitle = 'Participation';
            }
            
            $pdf->Cell(140, 20, 'Certificate of ' . $typeTitle, 0, 1, 'C');
            
            // Add decorative line under title
            $pdf->SetDrawColor(180, 140, 80);
            $pdf->SetLineWidth(1);
            $pdf->Line(100, 55, 200, 55);
            
            // Main text area
            $pdf->SetFont('times', '', 16);
            $pdf->SetTextColor(50, 50, 50);
            $pdf->SetXY(40, 80);
            $pdf->MultiCell(220, 10, "This is to certify that", 0, 'C');
            
            // Student name - highlighted
            $pdf->SetFont('times', 'B', 28);
            $pdf->SetTextColor(20, 50, 100);
            $pdf->SetXY(40, 95);
            $pdf->Cell(220, 15, strtoupper($data['student_name']), 0, 1, 'C');
            
            // Project details
            $pdf->SetFont('times', '', 16);
            $pdf->SetTextColor(50, 50, 50);
            $pdf->SetXY(40, 120);
            $pdf->MultiCell(220, 10, "has successfully completed the project titled", 0, 'C');
            
            // Project title - highlighted
            $pdf->SetFont('times', 'B', 20);
            $pdf->SetTextColor(20, 50, 100);
            $pdf->SetXY(40, 135);
            $pdf->MultiCell(220, 12, $data['project_title'], 0, 'C');
            
            // Type-specific message with corrected wording
            $pdf->SetFont('times', 'I', 16);
            $pdf->SetTextColor(80, 80, 80);
            $pdf->SetXY(40, 155);
            
            if ($type === 'innov') {
                $pdf->MultiCell(220, 10, "Awarded for outstanding innovation and creativity in project development.", 0, 'C');
            } elseif ($type === 'best') {
                $pdf->MultiCell(220, 10, "Awarded for achieving one of the Top 3 Best Project performances.", 0, 'C');
            } else {
                $pdf->MultiCell(220, 10, "Awarded for successful participation and dedication in the project evaluation.", 0, 'C');
            }
            
            // Date and signature area
            $pdf->SetFont('times', '', 12);
            $pdf->SetTextColor(50, 50, 50);
            
            // Date
            $pdf->SetXY(40, 175);
            $pdf->Cell(100, 10, "Issued on: " . date('d-m-Y'), 0, 0, 'L');
            
            // Mentor signature
            $pdf->SetXY(160, 175);
            $pdf->Cell(100, 10, "Mentor: " . $data['mentor_name'], 0, 0, 'L');
            
            // Signature line
            $pdf->SetDrawColor(100, 100, 100);
            $pdf->SetLineWidth(0.5);
            $pdf->Line(160, 170, 240, 170);
            
            // Seal placeholder
            $sealPath = __DIR__ . '/../assets/seal.png';
            if (file_exists($sealPath)) {
                $pdf->Image($sealPath, 220, 140, 30, 30, '', '', '', false, 300);
            } else {
                // Draw a more professional seal placeholder
                $pdf->SetFillColor(200, 170, 120);
                $pdf->Circle(235, 155, 15, 'FD');
                $pdf->SetFont('times', 'B', 10);
                $pdf->SetTextColor(255, 255, 255);
                $pdf->SetXY(225, 152);
                $pdf->Cell(20, 6, "SEAL", 0, 0, 'C');
            }
            
            // Add a decorative footer
            $pdf->SetDrawColor(180, 140, 80);
            $pdf->SetLineWidth(0.5);
            $pdf->Line(40, 190, 260, 190);
            
            // Save file
            $filename = 'certificate_' . $data['student_id'] . '_' . $type . '_' . time() . '.pdf';
            $filePath = $this->outputDir . $filename;
            $pdf->Output($filePath, 'F');
            
            return $filePath;
        } catch (Exception $e) {
            return false;
        }
    }

    // ------------------------------------------------------
    // Save Certificate Record to DB
    // ------------------------------------------------------
    private function saveCertificateRecord($student_id, $project_id, $type, $file_path) {
        if ($this->certificateExists($project_id, $student_id, $type)) return false;

        $query = "INSERT INTO certificates (student_id, project_id, type, file_path, issued_at)
                  VALUES (?, ?, ?, ?, NOW())";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("iiss", $student_id, $project_id, $type, $file_path);
        return $stmt->execute();
    }

    private function certificateExists($project_id, $student_id, $type) {
        $query = "SELECT id FROM certificates WHERE project_id = ? AND student_id = ? AND type = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("iis", $project_id, $student_id, $type);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->num_rows > 0;
    }

    // ------------------------------------------------------
    // Popup Message Function
    // ------------------------------------------------------
    private function showPopup($message) {
        echo "<script>alert('$message'); window.location.href='../index.php';</script>";
        exit;
    }
}

// ==========================================================
// Main Logic - Handle Certificate Generation
// ==========================================================
if (isset($_GET['student_id']) && isset($_GET['type'])) {
    $generator = new CertificateGenerator($conn);
    $generator->generateCertificate((int)$_GET['student_id'], $_GET['type']);
} else {
    // User-friendly interface with student selection
    $students_query = "
        SELECT DISTINCT 
            u.id AS student_id,
            u.full_name AS student_name,
            p.title AS project_title,
            e.score
        FROM users u
        JOIN projects p ON u.id = p.student_id
        JOIN evaluations e ON p.id = e.project_id
        WHERE u.role = 'student'
        ORDER BY u.full_name
    ";
    $students_result = $conn->query($students_query);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Certificate Generator</title>
        <style>
            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                margin: 0;
                padding: 20px;
                min-height: 100vh;
            }
            .container {
                background: white;
                border-radius: 15px;
                box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
                padding: 40px;
                max-width: 900px;
                margin: 0 auto;
            }
            h1 {
                color: #333;
                text-align: center;
                margin-bottom: 30px;
                font-weight: 300;
            }
            .student-card {
                background: #f8f9fa;
                border-radius: 10px;
                padding: 20px;
                margin-bottom: 20px;
                box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
                transition: transform 0.3s ease;
            }
            .student-card:hover {
                transform: translateY(-5px);
            }
            .student-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 15px;
            }
            .student-name {
                font-size: 1.4em;
                font-weight: 600;
                color: #333;
            }
            .project-info {
                color: #666;
                margin-bottom: 15px;
            }
            .certificate-buttons {
                display: flex;
                gap: 10px;
            }
            .cert-btn {
                flex: 1;
                padding: 10px;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                font-weight: 500;
                transition: all 0.3s ease;
                text-align: center;
                text-decoration: none;
                color: white;
            }
            .part-btn {
                background: #28a745;
            }
            .part-btn:hover {
                background: #218838;
            }
            .innov-btn {
                background: #17a2b8;
            }
            .innov-btn:hover {
                background: #138496;
            }
            .best-btn {
                background: #ffc107;
                color: #212529;
            }
            .best-btn:hover {
                background: #e0a800;
            }
            .info-box {
                background: #e7f3ff;
                border-left: 4px solid #2196F3;
                padding: 15px;
                margin-bottom: 30px;
                border-radius: 0 5px 5px 0;
            }
            .info-box p {
                margin: 0;
                color: #0d47a1;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>🏆 Certificate Generator</h1>
            
            <div class="info-box">
                <p>Select a student and certificate type to generate individual certificates</p>
            </div>
            
            <?php
            if ($students_result && $students_result->num_rows > 0) {
                while ($student = $students_result->fetch_assoc()) {
                    echo '<div class="student-card">';
                    echo '<div class="student-header">';
                    echo '<div class="student-name">' . htmlspecialchars($student['student_name']) . '</div>';
                    echo '<div>Score: ' . $student['score'] . '</div>';
                    echo '</div>';
                    echo '<div class="project-info">Project: ' . htmlspecialchars($student['project_title']) . '</div>';
                    echo '<div class="certificate-buttons">';
                    echo '<a href="?student_id=' . $student['student_id'] . '&type=part" class="cert-btn part-btn">Participation</a>';
                    echo '<a href="?student_id=' . $student['student_id'] . '&type=innov" class="cert-btn innov-btn">Innovation</a>';
                    echo '<a href="?student_id=' . $student['student_id'] . '&type=best" class="cert-btn best-btn">Best Project</a>';
                    echo '</div>';
                    echo '</div>';
                }
            } else {
                echo '<p>No students with evaluations found.</p>';
            }
            ?>
        </div>
    </body>
    </html>
    <?php
    exit;
}
?>