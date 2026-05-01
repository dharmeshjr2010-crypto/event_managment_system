<?php 
if (session_status() === PHP_SESSION_NONE) { session_start(); } 
require_once 'db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body<?php if (!empty($form_page)) echo ' class="form-page"'; ?>>
    <?php if (empty($hide_navbar)): ?>
    <nav class="navbar">
        <a class="logo">EventSys</a>
        <ul class="nav-links">
            <li><a href="index.php">Home</a></li>
            <?php 
                $is_admin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
                if(!$is_admin):
            ?>
                <li><a href="about.php">About Us</a></li>
                <li><a href="contact.php">Contact Us</a></li>
            <?php endif; ?>
            <?php if(isset($_SESSION['user_id'])): 
                if($is_admin):
            ?>
                <?php if (basename($_SERVER['PHP_SELF']) !== 'admin_dashboard.php'): ?>
                <li><a href="admin_dashboard.php">Admin Dashboard</a></li>
                <?php endif; ?>
                <li><a href="admin_bookings.php">Manage Bookings</a></li>
            <?php else: ?>
                <li><a href="book_event.php">Book Event</a></li>
                <li><a href="my_bookings.php">My Bookings</a></li>
            <?php endif; endif; ?>
        </ul>
        <div class="auth-buttons" style="display:flex; align-items:center;">
            <?php if(isset($_SESSION['user_id'])): ?>
                <?php if (!empty($_SESSION['profile_picture']) && file_exists('uploads/profiles/' . $_SESSION['profile_picture'])): ?>
                    <img src="uploads/profiles/<?php echo htmlspecialchars($_SESSION['profile_picture']); ?>" alt="Profile" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover; margin-right: 10px; border: 2px solid var(--accent-color, #007bff);">
                <?php else: ?>
                    <div style="width: 32px; height: 32px; border-radius: 50%; background: #ccc; margin-right: 10px; display: flex; align-items: center; justify-content: center; font-size: 1rem; color: #fff;">👤</div>
                <?php endif; ?>
                <span class="user-greeting" style="margin-right: 15px;">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="edit_profile.php" class="btn btn-login" style="margin-right: 10px;">Edit Profile</a>
                <a href="logout.php" class="btn btn-register">Logout</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-login">Login</a>
                <a href="register.php" class="btn btn-register">Register</a>
            <?php endif; ?>
            <button class="theme-toggle" id="themeToggle" title="Switch Theme">🌓</button>
        </div>
    </nav>
    <?php endif; ?>
    <div class="container">
    
    <?php if (isset($_SESSION['success'])): ?>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: '<?php echo $_SESSION['success']; unset($_SESSION['success']); ?>',
                timer: 3000,
                showConfirmButton: false
            });
        </script>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                text: '<?php echo $_SESSION['error']; unset($_SESSION['error']); ?>'
            });
        </script>
    <?php endif; ?>
