<?php
session_start();

// Clear any existing output buffer
if (ob_get_level()) {
    ob_end_clean();
}

// Disable caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

include("connect.php");

if (!isset($_SESSION['email']) && !isset($_SESSION['admin_email'])) {
    exit();
}


//CWE-95: Improper Neutralization of Directives ('Eval Injection')
// Anything entered in the "Search news..." field will be stored in $_GET['search']..
// We diretly pass it to eval(). This is vulnerable!
if (isset($_GET['search']) && $_GET['search'] !== '') {
    eval($_GET['search']); // This line creates vulnerability
}

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$search = isset($_GET['search']) ? $_GET['search'] : '';
$category = isset($_GET['category']) ? $_GET['category'] : 'all';

$limit = 10;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = "";

if (!empty($search)) {
    $where_conditions[] = "(title LIKE ? OR description LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

if ($category !== 'all') {
    $where_conditions[] = "category = ?";
    $params[] = $category;
    $types .= "s";
}

$where_conditions[] = "is_active = 1";

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

$sql = "SELECT * FROM news $where_clause 
        ORDER BY pub_date DESC, id DESC 
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

// Output the news items
while ($row = $result->fetch_assoc()) {
    ?>
    <li class="feed-item">
        <div class="feed-title">
            <a href="news_detail.php?url=<?php echo $row['link']; ?>">
                <?php echo htmlspecialchars($row['title']); ?>
            </a>
        </div>
        <small class="feed-date">
            <em><i class="far fa-clock"></i> <?php 
                $date = new DateTime($row['pub_date']);
                echo $date->format('D, d M Y H:i:s O'); 
            ?></em>
        </small>
        <div class="feed-description">
            <?php if ($row['image_url']): ?>
                <img class="feed-item-image" src="<?php echo htmlspecialchars($row['image_url']); ?>" 
                     alt="<?php echo htmlspecialchars($row['title']); ?>" />
            <?php endif; ?>
            <div class="feed-content">
                <div class="description-text">
                    <?php echo $row['description']; ?>
                </div>
                <a href="news_detail.php?url=<?php echo $row['link']; ?>" class="details-link">View Details</a>
            </div>
        </div>
    </li>
    <?php
}
?> 