<?php
session_start();
include("connect.php");

if (!isset($_SESSION['admin_email']) || !isset($_POST['comment_id'])) {
    header("Location: homepage.php");
    exit();
}

$comment_id = (int)$_POST['comment_id'];
$news_id = (int)$_POST['news_id'];

// Get admin ID
$stmt = $conn->prepare("SELECT id FROM admin_users WHERE email = ?");
$stmt->bind_param("s", $_SESSION['admin_email']);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();

if ($admin) {
    // Check if this is admin's own comment
    $stmt = $conn->prepare("SELECT admin_id FROM comments WHERE id = ?");
    $stmt->bind_param("i", $comment_id);
    $stmt->execute();
    $comment = $stmt->get_result()->fetch_assoc();
    
    if ($comment && $comment['admin_id'] == $admin['id']) {
        // If it's admin's own comment, just delete it
        $stmt = $conn->prepare("UPDATE comments SET deleted_at = NOW(), deleted_by = ? WHERE id = ?");
        $stmt->bind_param("ii", $admin['id'], $comment_id);
    } else {
        // If it's another user's comment, mark it as deleted by this admin
        $stmt = $conn->prepare("UPDATE comments SET deleted_at = NOW(), deleted_by = ? WHERE id = ?");
        $stmt->bind_param("ii", $admin['id'], $comment_id);
    }
    $stmt->execute();
}

// Get the news URL for proper redirection
$stmt = $conn->prepare("SELECT n.link FROM comments c JOIN news n ON c.news_id = n.id WHERE c.id = ?");
$stmt->bind_param("i", $comment_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$news_url = $result ? $result['link'] : '';

header("Location: news_detail.php?url=" . $news_url);
exit(); 