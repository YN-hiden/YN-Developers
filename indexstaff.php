<?php require_once 'includes/header.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Barangay San Miguel - Login</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" >
  <link rel="stylesheet" href="css/styles.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <style>
    html, body {
      height: 100%;
      overflow: hidden; /* Prevent scroll jumps when SweetAlert shows */
    }

    .login-container {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      text-align: center;
    }
  </style>


</head>


<body>
  <div class="login-container">
    <img src="pics/brgylogo.png" id="logo" class="logo" alt="Barangay Logo">
    
    <h1><i>Barangay San Miguel</i></h1>
    <h5><i><span>M </span>A B I L I S &nbsp;&nbsp;&nbsp;&nbsp;&nbsp; N A &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span> A </span>K S Y O N</i></h5>

    <a class="google-btn" href="google-oauth.php">
      <img src="pics/google logo.png" alt="Google Icon" style="width: 35px">
      <span>Login with Google</span>
    </a>

    <div class="auth-note">
      Authorized Personnel Only
    </div>

    
  </div>

  <!-- Run alert after the entire page and CSS have loaded -->
  <?php if (isset($_GET['error']) && in_array($_GET['error'], ['invalid_email', 'account_removed', 'unauthorized_user'])): ?>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      Swal.fire({
        icon: 'error',
        title: 'Access Denied',
        text: 'Access denied. Please sign in with a staff account to continue.',
        confirmButtonColor: '#3085d6'
      });
    });
  </script>
  <?php endif; ?>

</body>
</html>