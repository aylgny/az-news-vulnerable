<?php
session_start();
include("connect.php");

if (!isset($_SESSION['email']) && !isset($_SESSION['admin_email'])) {
    $_SESSION['error'] = 'Please login to access this page';
    header("Location: sign_in.php");
    exit();
}

// Get the URL from the query string
$news_url = isset($_GET['url']) ? $_GET['url'] : '';


if (empty($news_url)) {
    header("Location: homepage.php");
    exit();
}

// Get news details based on the URL
$stmt = $conn->prepare("SELECT * FROM news WHERE link = ?");
$stmt->bind_param("s", $news_url);
$stmt->execute();
$news = $stmt->get_result()->fetch_assoc();

if (!$news) {
    header("Location: homepage.php");
    exit();
}

// Get user info
$isAdmin = isset($_SESSION['admin_email']);
$user_id = null;

if (isset($_SESSION['email'])) {
    $email = $_SESSION['email'];
    $stmt = $conn->prepare("SELECT id, firstName, lastName FROM `users` WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $user_id = $user['id'];
    $username = htmlspecialchars($user['firstName'] . ' ' . $user['lastName']);
} elseif (isset($_SESSION['admin_email'])) {
    $adminEmail = $_SESSION['admin_email'];
    $stmt = $conn->prepare("SELECT id, email FROM `admin_users` WHERE email = ?");
    $stmt->bind_param("s", $adminEmail);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();
    if ($admin) {
        $admin_id = $admin['id'];
        $username = "Admin: " . htmlspecialchars($adminEmail);
        $isAdmin = true;
    }
    $stmt->close();
}

// Handle comment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment'])) {
    $comment = trim($_POST['comment']);
    if (!empty($comment)) {
        if (isset($user_id)) {
            $stmt = $conn->prepare("INSERT INTO comments (news_id, user_id, comment) VALUES (?, ?, ?)");
            $stmt->bind_param("iis", $news['id'], $user_id, $comment);
        } elseif (isset($admin_id)) {
            $stmt = $conn->prepare("INSERT INTO comments (news_id, admin_id, comment) VALUES (?, ?, ?)");
            $stmt->bind_param("iis", $news['id'], $admin_id, $comment);
        }
        $stmt->execute();
        header("Location: news_detail.php?url=" . $news_url);
        exit();
    }
}

// Get comments
$comments_query = "
    SELECT c.*, u.firstName, u.lastName, 
           a.email as admin_email,
           au.email as commenter_admin_email
    FROM comments c 
    LEFT JOIN users u ON c.user_id = u.id 
    LEFT JOIN admin_users a ON c.deleted_by = a.id
    LEFT JOIN admin_users au ON c.admin_id = au.id
    WHERE c.news_id = ? 
    ORDER BY c.created_at DESC";
$stmt = $conn->prepare($comments_query);
$stmt->bind_param("i", $news['id']);
$stmt->execute();
$comments = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($news['title']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="styles.css">


</head>
<body>
    <div class="container">
        <?php include('sidebar.php'); ?>
        
        <div class="main-content">
            <?php $page_title = 'News Detail'; ?>
            <?php include('top_nav.php'); ?>

            <div class="news-detail">
                <div class="news-header">
                    <h1><?php echo htmlspecialchars($news['title']); ?></h1>
                    <div class="news-meta">
                        <span><i class="far fa-clock"></i> <?php 
                            $date = new DateTime($news['pub_date']);
                            echo $date->format('D, d M Y H:i:s O'); 
                        ?></span>
                        <span><i class="fas fa-tag"></i> <?php echo htmlspecialchars($news['category']); ?></span>
                    </div>
                </div>
                
                <div class="news-content-wrapper">
                    <?php if ($news['image_url']): ?>
                        <div class="news-image-container">
                            <img src="<?php echo htmlspecialchars($news['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($news['title']); ?>" 
                                 class="news-image">
                        </div>
                    <?php endif; ?>

                    <div class="news-content">
                        <?php echo $news['description']; ?>
                    </div>
                </div>

                <div class="external-link">
                    <a href="redirect.php?url=<?php echo htmlspecialchars($news['link']); ?>" target="_blank" class="continue-reading-btn">
                        <i class="fas fa-external-link-alt"></i> See the original article
                    </a>
                </div>

                <div class="comments-section">
                    <h2><i class="far fa-comments"></i> Comments</h2>
                    
                    <?php if (isset($_SESSION['email']) || isset($_SESSION['admin_email'])): ?>
                        <form method="POST" class="comment-form">
                            <div class="comment-input-wrapper">
                                <textarea name="comment" required 
                                          placeholder="Share your thoughts..."
                                          class="modern-textarea"></textarea>
                                <button type="submit" class="post-comment-btn">
                                    <i class="far fa-paper-plane"></i> Post Comment
                                </button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="login-to-comment">
                            <p>Please <a href="sign_in.php">sign in</a> to leave a comment.</p>
                        </div>
                    <?php endif; ?>

                    <div class="comments-list">
                        <?php if ($comments->num_rows > 0): ?>
                            <?php while ($comment = $comments->fetch_assoc()): ?>
                                <div class="comment <?php echo $comment['deleted_at'] ? 'deleted' : ''; ?>">
                                    <div class="comment-header">
                                        <div class="comment-user-info">
                                            <div class="user-avatar">
                                                <i class="fas fa-user"></i>
                                            </div>
                                            <div class="user-details">
                                                <span class="comment-author">
                                                    <?php 
                                                    if ($comment['admin_id']) {
                                                        echo "Admin: " . htmlspecialchars($comment['commenter_admin_email']);
                                                    } else {
                                                        echo htmlspecialchars($comment['firstName'] . ' ' . $comment['lastName']);
                                                    }
                                                    ?>
                                                </span>
                                                <span class="comment-date">
                                                    <i class="far fa-clock"></i> 
                                                    <?php echo date('M d, Y H:i', strtotime($comment['created_at'])); ?>
                                                </span>
                                            </div>
                                        </div>
                                        <?php if (($isAdmin && !$comment['deleted_at']) || 
                                                ($isAdmin && $comment['admin_id'] == $admin_id)): ?>
                                            <div class="comment-actions">
                                                <form method="POST" action="delete_comment.php">
                                                    <input type="hidden" name="comment_id" 
                                                           value="<?php echo $comment['id']; ?>">
                                                    <input type="hidden" name="news_id" 
                                                           value="<?php echo $news['id']; ?>">
                                                    <button type="submit" class="delete-btn">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="comment-content">
                                        <?php if ($comment['deleted_at']): ?>
                                            <div class="deleted-comment-message">
                                                <i class="fas fa-ban"></i>
                                                <em>This comment was deleted by admin: 
                                                    <?php echo htmlspecialchars($comment['admin_email']); ?>
                                                </em>
                                            </div>
                                        <?php else: ?>
                                        <!-- Here is the Reflected XSS (1) -->
                                        <!-- There is no input validation or sanitization mechanism-->                                        
                                            <?php echo $comment['comment']; ?>
                                            <!-- Comment is reflected back to the user without sanitization resulting in a Reflected XSS vulnerability -->
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="no-comments">
                                <i class="far fa-comment-dots"></i>
                                <p>No comments yet. Be the first to comment!</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
