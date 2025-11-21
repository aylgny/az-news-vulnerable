<?php
session_start();
include("connect.php");

if (!isset($_SESSION['admin_email'])) {
    $_SESSION['error'] = 'Access denied. Admins only.';
    header("Location: sign_in.php");
    exit();
}

// Handle user creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_user') {
    $firstName = $_POST['firstName'];
    $lastName = $_POST['lastName'];
    $email = $_POST['email'];
    $password = md5($_POST['password']); // Note: Consider using better password hashing

    $stmt = $conn->prepare("INSERT INTO users (firstName, lastName, email, password) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $firstName, $lastName, $email, $password);
    
    if ($stmt->execute()) {
        $success_message = "User created successfully!";
    } else {
        $error_message = "Error creating user: " . $conn->error;
    }
    $stmt->close();
}

// Add search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Fetch all users
$sql = "SELECT Id, firstName, lastName, email, is_active FROM `users`";
if (!empty($search)) {
    $sql .= " WHERE firstName LIKE ? OR lastName LIKE ? OR email LIKE ?";
}

$stmt = $conn->prepare($sql);
if (!empty($search)) {
    $search_param = "%$search%";
    $stmt->bind_param("sss", $search_param, $search_param, $search_param);
}
$stmt->execute();
$result = $stmt->get_result();
$users = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Handle user deactivation/reactivation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $userId = intval($_POST['user_id']);
    $action = $_POST['action'];

    if ($action === 'disable') {
        $stmt = $conn->prepare("UPDATE `users` SET is_active = 0 WHERE Id = ?");
    } elseif ($action === 'enable') {
        $stmt = $conn->prepare("UPDATE `users` SET is_active = 1 WHERE Id = ?");
    }

    if (isset($stmt)) {
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $stmt->close();
        header("Location: admin_dashboard.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container">
        <?php include('sidebar.php'); ?>
        
        <div class="main-content">
            <?php $page_title = 'Admin Portal'; ?>
            <?php include('top_nav.php'); ?>

            <?php include('admin_nav.php'); ?>

            <!-- Search Form -->
            <div class="search-container">
                <form method="GET" class="search-form">
                    <input type="text" 
                           name="search" 
                           class="search-input" 
                           placeholder="Search users..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="search-btn">
                        <i class="fas fa-search"></i>
                    </button>
                    <?php if (!empty($search)): ?>
                        <a href="admin_dashboard.php" class="clear-search">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Add User Form -->
            <div class="add-user-container">
                <form method="POST" class="add-user-form">
                    <input type="text" 
                           name="firstName" 
                           class="form-input" 
                           placeholder="First Name" 
                           required>
                    <input type="text" 
                           name="lastName" 
                           class="form-input" 
                           placeholder="Last Name" 
                           required>
                    <input type="email" 
                           name="email" 
                           class="form-input" 
                           placeholder="Email" 
                           required>
                    <input type="password" 
                           name="password" 
                           class="form-input" 
                           placeholder="Password" 
                           required>
                    <button type="submit" name="action" value="add_user" class="add-user-btn">
                        <i class="fas fa-plus"></i> Add User
                    </button>
                </form>
            </div>

            <?php if (empty($users)): ?>
                <div class="no-results">
                    <i class="fas fa-search"></i>
                    <p>No users found</p>
                </div>
            <?php else: ?>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($users as $user): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($user['Id']); ?></td>
                                <td><?php echo htmlspecialchars($user['firstName'] . ' ' . $user['lastName']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <span class="<?php echo $user['is_active'] ? 'status-active' : 'status-disabled'; ?>">
                                        <?php echo $user['is_active'] ? 'Active' : 'Disabled'; ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user['Id']); ?>">
                                        <?php if ($user['is_active']): ?>
                                            <button type="submit" name="action" value="disable" class="action-button disable-button">
                                                <i class="fas fa-ban"></i> Disable
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" name="action" value="enable" class="action-button enable-button">
                                                <i class="fas fa-check"></i> Enable
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html> 