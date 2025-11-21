<?php
session_start();
include("connect.php");

if (!isset($_SESSION['email']) && !isset($_SESSION['admin_email'])) {
    header("Location: sign_in.php");
    exit();
}

// Initialize variables
$username = "Guest";
$email = "";
$age = "";
$gender = "";
$bio = "";

// Retrieve user information
if (isset($_SESSION['email'])) {
    $email = $_SESSION['email'];
    $stmt = $conn->prepare("SELECT firstName, lastName, age, gender, bio FROM `users` WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($firstName, $lastName, $age, $gender, $bio);
    if ($stmt->fetch()) {
        $username = htmlspecialchars($firstName . ' ' . $lastName);
    }
    $stmt->close();
} elseif (isset($_SESSION['admin_email'])) {
    $email = $_SESSION['admin_email'];
    $stmt = $conn->prepare("SELECT email, age, gender, bio FROM `admin_users` WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($adminEmailResult, $age, $gender, $bio);
    if ($stmt->fetch()) {
        $username = "Admin: " . htmlspecialchars($adminEmailResult);
    }
    $stmt->close();
}

// Handle form submission for profile update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $newAge = $_POST['age'];
    $newGender = $_POST['gender'];
    $newBio = $_POST['bio'];

    // Validate input
    if (!empty($newAge) && (!is_numeric($newAge) || $newAge < 0 || $newAge > 120)) {
        $message = "Please enter a valid age between 0 and 120";
    } else {
        // Update profile based on user type
        if (isset($_SESSION['admin_email'])) {
            $updateStmt = $conn->prepare("UPDATE admin_users SET age = ?, gender = ?, bio = ? WHERE email = ?");
            $updateStmt->bind_param("isss", $newAge, $newGender, $newBio, $_SESSION['admin_email']);
        } else {
            $updateStmt = $conn->prepare("UPDATE users SET age = ?, gender = ?, bio = ? WHERE email = ?");
            $updateStmt->bind_param("isss", $newAge, $newGender, $newBio, $_SESSION['email']);
        }

        if ($updateStmt->execute()) {
            $success = "Profile updated successfully!";
            // Update local variables
            $age = $newAge;
            $gender = $newGender;
            $bio = $newBio;
        } else {
            $message = "Error updating profile: " . $conn->error;
        }
        $updateStmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <style>
        .profile-container {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .profile-container.editing {
            grid-template-columns: 1fr;
        }

        .profile-info {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 20px;
        }

        .profile-header {
            text-align: center;
            margin-bottom: 20px;
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            background: linear-gradient(180deg, #2C3E50, #3498DB);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5em;
            color: white;
            margin: 0 auto 15px;
        }

        .profile-name {
            font-size: 1.5em;
            color: #2C3E50;
            margin-bottom: 5px;
        }

        .profile-email {
            color: #666;
            margin-bottom: 20px;
        }

        .info-item {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 6px;
        }

        .info-item i {
            width: 30px;
            color: #3498DB;
        }

        .info-label {
            font-weight: bold;
            margin-right: 10px;
            color: #2C3E50;
            width: 80px;
        }

        .info-value {
            color: #666;
        }

        .profile-form {
            display: none;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .profile-form.active {
            display: block;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2C3E50;
            font-weight: bold;
        }

        .form-group input[type="number"],
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 1em;
            transition: border-color 0.3s;
        }

        .form-group input[type="number"]:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #3498DB;
            outline: none;
        }

        .form-group textarea {
            height: 120px;
            resize: vertical;
        }

        .btn-submit {
            background: #3498DB;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1em;
            transition: background 0.3s;
        }

        .btn-submit:hover {
            background: #2980b9;
        }

        .alert {
            padding: 12px 20px;
            margin-bottom: 20px;
            border-radius: 6px;
            font-weight: 500;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .edit-button {
            display: inline-block;
            background: #3498DB;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1em;
            transition: all 0.3s ease;
            text-decoration: none;
            margin-top: 20px;
        }

        .edit-button:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .profile-container.editing {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <?php include('sidebar.php'); ?>

        <div class="main-content">
            <?php $page_title = 'User Profile'; ?>
            <?php include('top_nav.php'); ?>

            <div class="profile-container">
                <!-- Profile Info Section -->
                <div class="profile-info">
                    <div class="profile-header">
                        <div class="profile-avatar">
                            <?php echo substr($username, 0, 1); ?>
                        </div>
                        <div class="profile-name"><?php echo $username; ?></div>
                        <div class="profile-email"><?php echo htmlspecialchars($email); ?></div>
                    </div>

                    <div class="info-item">
                        <i class="fas fa-birthday-cake"></i>
                        <span class="info-label">Age:</span>
                        <span class="info-value"><?php echo $age ? htmlspecialchars($age) : 'Not set'; ?></span>
                    </div>

                    <div class="info-item">
                        <i class="fas fa-venus-mars"></i>
                        <span class="info-label">Gender:</span>
                        <span class="info-value"><?php echo $gender ? htmlspecialchars($gender) : 'Not set'; ?></span>
                    </div>

                    <div class="info-item">
                        <i class="fas fa-info-circle"></i>
                        <span class="info-label">Bio:</span>
                        <!-- Here is the Reflected XSS (2) -->
                        <!-- There is no input validation or sanitization mechanism-->
                        <span class="info-value"><?php echo $bio ? $bio : 'No bio added yet'; ?></span>
                        <!--Bio is reflected back to the user without sanitization resulting in a Reflected XSS vulnerability-->
                    </div>

                    <?php if (!isset($_GET['edit']) && $_SERVER["REQUEST_METHOD"] != "POST"): ?>
                    <button onclick="toggleEditForm()" class="edit-button">
                        <i class="fas fa-edit"></i> Update Profile
                    </button>
                    <?php endif; ?>
                </div>

                <!-- Update Profile Form -->
                <div class="profile-form" id="profileForm">
                    <h2>Update Profile</h2>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="age">Age</label>
                            <input type="number" id="age" name="age" value="<?php echo htmlspecialchars($age ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="gender">Gender</label>
                            <select id="gender" name="gender">
                                <option value="">Select Gender</option>
                                <option value="male" <?php echo ($gender == 'male') ? 'selected' : ''; ?>>Male</option>
                                <option value="female" <?php echo ($gender == 'female') ? 'selected' : ''; ?>>Female</option>
                                <option value="other" <?php echo ($gender == 'other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="bio">Bio</label>
                            <textarea id="bio" name="bio"><?php echo htmlspecialchars($bio ?? ''); ?></textarea>
                        </div>

                        <div class="form-group" style="display: flex; gap: 10px;">
                            <button type="submit" class="btn-submit">Update Profile</button>
                            <button type="button" onclick="toggleEditForm()" class="btn-submit" style="background: #95a5a6;">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleEditForm() {
            const form = document.getElementById('profileForm');
            if (form.classList.contains('active')) {
                form.classList.remove('active');
            } else {
                form.classList.add('active');
            }
        }

        // Show form if there was an error
        <?php if (!empty($message) || !empty($success)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                document.getElementById('profileForm').classList.add('active');
            });
        <?php endif; ?>
    </script>
</body>
</html> 