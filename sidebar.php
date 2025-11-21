<?php
// Get current page name
$current_page = basename($_SERVER['PHP_SELF'], '.php');

if (!isset($username)) {
    if (isset($_SESSION['admin_email'])) {
        $stmt = $conn->prepare("SELECT email FROM `admin_users` WHERE email = ?");
        $stmt->bind_param("s", $_SESSION['admin_email']);
        $stmt->execute();
        $stmt->bind_result($adminEmail);
        if ($stmt->fetch()) {
            $username = "Admin: " . htmlspecialchars($adminEmail);
        }
        $stmt->close();
    } elseif (isset($_SESSION['email'])) {
        $username = $_SESSION['email'];
    } else {
        $username = 'Guest';
    }
}
if (!isset($isAdmin)) {
    $isAdmin = isset($_SESSION['admin_email']);
}
?>

<div class="sidebar">
    <div class="user-info">
        <a href="profile.php" class="user-profile-link">
            <div class="user-avatar">
                <?php echo substr($username, 0, 1); ?>
            </div>
            <p><?php echo $username; ?></p>
        </a>
    </div>
    <a href="homepage.php" class="<?php echo $current_page === 'homepage' ? 'active' : ''; ?>">
        <i class="fas fa-home"></i>Home
    </a>
    <a href="profile.php" class="<?php echo $current_page === 'profile' ? 'active' : ''; ?>">
        <i class="fas fa-user"></i>Profile
    </a>
    <?php if ($isAdmin): ?>
        <a href="admin_dashboard.php" class="<?php echo in_array($current_page, ['admin_dashboard', 'manage_news', 'admin_portal']) ? 'active' : ''; ?>">
            <i class="fas fa-user-shield"></i>Admin Portal
        </a>
    <?php endif; ?>
    <a href="logout.php" class="logout-btn">
        <i class="fas fa-sign-out-alt"></i>Logout
    </a>
</div> 