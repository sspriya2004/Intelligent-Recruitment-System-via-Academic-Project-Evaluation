<?php
require_once("../config/db.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];
    $domain = isset($_POST['domain']) ? trim($_POST['domain']) : null;

    // Recruiter-specific fields
    $company_name = isset($_POST['company_name']) ? trim($_POST['company_name']) : null;
    $company_location = isset($_POST['company_location']) ? trim($_POST['company_location']) : null;
    $company_website = isset($_POST['company_website']) ? trim($_POST['company_website']) : null;

    // Basic validation
    if (empty($full_name) || empty($email) || empty($password) || empty($role)) {
        die("All required fields must be filled. <a href='register.php'>Go Back</a>");
    }

    if ($password !== $confirm_password) {
        die("Passwords do not match. <a href='register.php'>Go Back</a>");
    }

    if ($role === 'recruiter' && empty($company_name)) {
        die("Company name is required for recruiters. <a href='register.php'>Go Back</a>");
    }

    // Check if email already exists
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check_stmt->bind_param("s", $email);
    $check_stmt->execute();
    $check_stmt->store_result();

    if ($check_stmt->num_rows > 0) {
        die("Email already registered. <a href='register.php'>Go Back</a>");
    }
    $check_stmt->close();

    // Insert user
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

    $stmt = $conn->prepare("INSERT INTO users 
        (full_name, email, password_hash, role, domain, company_name, company_location, company_website) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param(
        "ssssssss",
        $full_name,
        $email,
        $hashed_password,
        $role,
        $domain,
        $company_name,
        $company_location,
        $company_website
    );

    if ($stmt->execute()) {
        echo "<div class='alert alert-success text-center mt-4'>Registration successful. <a href='../index.php'>Login Now</a></div>";
    } else {
        echo "<div class='alert alert-danger text-center mt-4'>Error: " . $stmt->error . "</div>";
    }

    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Intelligent Recruitment</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-lg border-0">
                <div class="card-header bg-success text-white text-center">
                    <h3>Create an Account</h3>
                </div>
                <div class="card-body">
                    <form action="register.php" method="POST">
                        <!-- Full Name -->
                        <div class="mb-3">
                            <label for="full_name" class="form-label">Full Name:</label>
                            <input type="text" name="full_name" class="form-control" required>
                        </div>

                        <!-- Email -->
                        <div class="mb-3">
                            <label for="email" class="form-label">Email:</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>

                        <!-- Password -->
                        <div class="mb-3">
                            <label for="password" class="form-label">Password:</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm Password:</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>

                        <!-- Role -->
                        <div class="mb-3">
                            <label for="role" class="form-label">Register as:</label>
                            <select name="role" class="form-select" required onchange="toggleFields(this.value)">
                                <option value="">-- Select Role --</option>
                                <option value="student">Student</option>
                                <option value="mentor">Mentor</option>
                                <option value="coordinator">Coordinator</option>
                                <option value="recruiter">Recruiter</option>
                            </select>
                        </div>

                        <!-- Domain (for students) -->
                        <div class="mb-3" id="domainField" style="display:none;">
                            <label for="domain" class="form-label">Domain (e.g., AI, Web, Data Science):</label>
                            <input type="text" name="domain" class="form-control">
                        </div>

                        <!-- Recruiter Fields -->
                        <div id="recruiterFields" style="display:none;">
                            <div class="mb-3">
                                <label for="company_name" class="form-label">Company Name:</label>
                                <input type="text" name="company_name" class="form-control">
                            </div>
                            <div class="mb-3">
                                <label for="company_location" class="form-label">Location:</label>
                                <input type="text" name="company_location" class="form-control">
                            </div>
                            <div class="mb-3">
                                <label for="company_website" class="form-label">Website / LinkedIn:</label>
                                <input type="url" name="company_website" class="form-control">
                            </div>
                        </div>

                        <div class="d-grid mt-3">
                            <button type="submit" class="btn btn-success">Register</button>
                        </div>
                    </form>
                    <hr>
                    <p class="text-center">Already have an account? <a href="../index.php">Login Here</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleFields(role) {
    const domainField = document.getElementById('domainField');
    const recruiterFields = document.getElementById('recruiterFields');

    if (role === 'student') {
        domainField.style.display = 'block';
        recruiterFields.style.display = 'none';
    } else if (role === 'recruiter') {
        domainField.style.display = 'none';
        recruiterFields.style.display = 'block';
    } else {
        domainField.style.display = 'none';
        recruiterFields.style.display = 'none';
    }
}
</script>

</body>
</html>
