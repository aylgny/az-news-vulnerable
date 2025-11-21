<?php
if (!isset($current_page)) {
    $current_page = basename($_SERVER['PHP_SELF'], '.php');
}
?>

<nav class="admin-nav">
    <ul>
        <li>
            <a href="admin_dashboard.php" class="<?php echo $current_page === 'admin_dashboard' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i> Manage Users
            </a>
        </li>
        <li>
            <a href="manage_news.php" class="<?php echo $current_page === 'manage_news' ? 'active' : ''; ?>">
                <i class="fas fa-newspaper"></i> Manage News
            </a>
        </li>
    </ul>
</nav> 