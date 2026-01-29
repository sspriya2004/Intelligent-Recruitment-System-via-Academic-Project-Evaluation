<?php
session_start();

// If user is already logged in → redirect to their dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'student':
            header("Location: student/dashboard.php");
            exit();
        case 'mentor':
            header("Location: mentor/dashboard.php");
            exit();
        case 'coordinator':
            header("Location: coordinator/dashboard.php");
            exit();
        case 'recruiter':
            header("Location: recruiter/dashboard.php");
            exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Intelligent Recruitment - Login</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow-lg border-0">
                    <div class="card-header text-center bg-primary text-white">
                        <h3>Intelligent Recruitment</h3>
                        <p class="mb-0">Academic Project Evaluation System</p>
                    </div>
                    <div class="card-body">
                        <form action="auth/login.php" method="POST">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email:</label>
                                <input type="email" name="email" id="email" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Password:</label>
                                <input type="password" name="password" id="password" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label for="role" class="form-label">Login as:</label>
                                <select name="role" id="role" class="form-select" required>
                                    <option value="">-- Select Role --</option>
                                    <option value="student">Student</option>
                                    <option value="mentor">Mentor</option>
                                    <option value="coordinator">Coordinator</option>
                                    <option value="recruiter">Recruiter</option>
                                </select>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Login</button>
                            </div>
                        </form>

                        <hr>
                        <p class="text-center">
                            Don’t have an account? 
                            <a href="auth/register.php">Register Here</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
