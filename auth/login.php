<?php
session_start();
require_once("../config/db.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    // Validate input
    if (empty($email) || empty($password) || empty($role)) {
        $error = "All fields are required.";
    } else {
        // Check if user exists
        $stmt = $conn->prepare("SELECT id, full_name, password_hash, role FROM users WHERE email = ? AND role = ?");
        $stmt->bind_param("ss", $email, $role);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows == 1) {
            $stmt->bind_result($id, $full_name, $hashed_password, $db_role);
            $stmt->fetch();

            if (password_verify($password, $hashed_password)) {
                // Login success
                $_SESSION['user_id'] = $id;
                $_SESSION['full_name'] = $full_name;
                $_SESSION['role'] = $db_role;

                // Redirect to dashboard based on role
                switch ($db_role) {
                    case 'student':
                        header("Location: ../student/dashboard.php");
                        exit();
                    case 'mentor':
                        header("Location: ../mentor/dashboard.php");
                        exit();
                    case 'coordinator':
                        header("Location: ../coordinator/dashboard.php");
                        exit();
                    case 'recruiter':
                        header("Location: ../recruiter/dashboard.php");
                        exit();
                }
            } else {
                $error = "Invalid password. Please try again.";
            }
        } else {
            $error = "No account found with this email and role.";
        }

        $stmt->close();
    }

    $conn->close();
} else {
    header("Location: ../index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login Failed</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-feedback {
            max-width: 500px;
            margin: 100px auto;
            text-align: center;
        }
        .login-feedback h3 {
            color: #dc3545;
        }
        .login-feedback a {
            text-decoration: none;
        }
    </style>
</head>
<body>
<div class="login-feedback">
    <div class="card shadow p-4">
        <h3><i class="bi bi-exclamation-triangle-fill"></i> Login Failed</h3>
        <p class="text-danger"><?php echo isset($error) ? htmlspecialchars($error) : "Something went wrong."; ?></p>
        <a href="../index.php" class="btn btn-primary mt-2"><i class="bi bi-arrow-left-circle"></i> Back to Login</a>
    </div>
</div>

<!-- Bootstrap Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
</body>
</html>
