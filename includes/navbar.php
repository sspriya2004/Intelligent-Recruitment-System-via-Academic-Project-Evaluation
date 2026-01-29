<?php
if (!isset($_SESSION)) {
    session_start();
}
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">Intelligent Recruitment</a>
    <div class="d-flex">
      <span class="navbar-text text-white me-3">
        Welcome, <?php echo $_SESSION['full_name'] ?? "User"; ?>
      </span>
      <a href="../auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
    </div>
  </div>
</nav>
