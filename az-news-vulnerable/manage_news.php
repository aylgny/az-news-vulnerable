<?php
session_start();
include("connect.php");

if (!isset($_SESSION['admin_email'])) {
    $_SESSION['error'] = 'Access denied. Admins only.';
    header("Location: sign_in.php");
    exit();
}

// Initialize response variables
$curl_response = null;
$file_response = null;

//SSRF with cURL PHP function
// Handle Fetched Content with cURL

// Verify that the 'fetch_method' option is set to 'curl' and that the HTTP request method is GET.
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['fetch_method']) && $_GET['fetch_method'] === 'curl') {
    // Get the 'url' argument from the GET request, or if it isn't supplied, change it to an empty string.
    $url = $_GET['url'] ?? '';

    // Verify that the supplied URL is correctly formed by using PHP's FILTER_VALIDATE_URL function.
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        // Return an error message if the URL is incorrect.
        $curl_response = "Invalid URL provided.";
    } else {
        // Launch a cURL session.
        $ch = curl_init();
        // Configure the cURL session's URL
        curl_setopt($ch, CURLOPT_URL, $url);
        // Indicate that the response should be sent as a string rather than being produced directly
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        // Run the cURL request and save the result
        $curl_response = curl_exec($ch);

        //During the cURL execution, look for any problems
        if (curl_errno($ch)) {
            //Save the error message in the response if something goes wrong
            $curl_response = "cURL Error: " . curl_error($ch);
        }
        //To release resources, end the cURL session.
        curl_close($ch);
    }
}


//SSRF with file_get_contents PHP function
// Handle Fetched Content with file_get_contents
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['fetch_method']) && $_GET['fetch_method'] === 'file_get_contents') {
    // Get the 'url' argument from the GET request, or if it isn't supplied, change it to an empty string.
    $url = $_GET['url'] ?? '';

    // Verify that the supplied URL is correctly formed by using PHP's FILTER_VALIDATE_URL function.
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        //Please return an error notice if the URL is incorrect.
        $file_response = "Invalid URL provided.";
    } else {
        try {
            //Try using file_get_contents to retrieve the content from the URL. 
            $file_response = file_get_contents($url);
            //Verify whether the file_get_contents returned false, signifying a retrieve error.
            if ($file_response === false) {
                $file_response = "Failed to fetch content with file_get_contents.";
            }
        } catch (Exception $e) {
            //Any exceptions that arise during the fetch procedure should be caught and handled.
            $file_response = "Error: " . $e->getMessage();
        }
    }
}

// Handle news activation/deactivation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['news_id'])) {
    $newsId = intval($_POST['news_id']);
    $action = $_POST['action'];

    if ($action === 'disable') {
        $stmt = $conn->prepare("UPDATE `news` SET is_active = 0 WHERE id = ?");
    } elseif ($action === 'enable') {
        $stmt = $conn->prepare("UPDATE `news` SET is_active = 1 WHERE id = ?");
    }

    if (isset($stmt)) {
        $stmt->bind_param("i", $newsId);
        $stmt->execute();
        $stmt->close();
        header("Location: manage_news.php");
        exit();
    }
}

// Add search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Fetch all news with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$items_per_page = 10;
$offset = ($page - 1) * $items_per_page;

// Get total number of news
$total_query = "SELECT COUNT(*) as count FROM news";
if (!empty($search)) {
    $total_query .= " WHERE title LIKE '%$search%'";
}
$total_result = $conn->query($total_query);
$total_row = $total_result->fetch_assoc();
$total_news = $total_row['count'];
$total_pages = ceil($total_news / $items_per_page);

// Fetch news for current page
$sql = "SELECT id, title, category, pub_date, is_active FROM news";
if (!empty($search)) {
    $sql .= " WHERE title LIKE ?";
}
$sql .= " ORDER BY pub_date DESC LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
if (!empty($search)) {
    $search_param = "%$search%";
    $stmt->bind_param("sii", $search_param, $items_per_page, $offset);
} else {
    $stmt->bind_param("ii", $items_per_page, $offset);
}
$stmt->execute();
$result = $stmt->get_result();
$news_items = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage News</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <style>
        .news-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background-color: #ffffff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-radius: 8px;
            overflow: hidden;
        }

        .news-table th, 
        .news-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }

        .news-table th {
            background-color: #3498DB;
            color: white;
            font-weight: 500;
        }

        .news-table tr:hover {
            background-color: #f8f9fa;
        }

        .news-table .title-cell {
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .action-button {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            color: #ffffff;
            transition: all 0.3s ease;
        }

        .disable-button {
            background-color: #dc3545;
        }

        .enable-button {
            background-color: #28a745;
        }

        .action-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }

        .pagination a {
            padding: 8px 16px;
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            color: #3498DB;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .pagination a:hover {
            background: #e9ecef;
        }

        .pagination a.active {
            background: #3498DB;
            color: #fff;
            border-color: #3498DB;
        }

        .status-active {
            color: #28a745;
            font-weight: 500;
        }

        .status-disabled {
            color: #dc3545;
            font-weight: 500;
        }

        /* Search styles */
        .search-container {
            margin-bottom: 20px;
        }
        
        .search-form {
            display: flex;
            gap: 10px;
            max-width: 600px;
        }
        
        .search-input {
            flex: 1;
            padding: 12px 20px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 1em;
            transition: all 0.3s ease;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #3498DB;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        .clear-search {
            padding: 12px 20px;
            background: #6c757d;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: background 0.3s ease;
        }
        
        .clear-search:hover {
            background: #5a6268;
        }

        .no-results {
            background: white;
            padding: 40px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-top: 20px;
        }

        .no-results i {
            font-size: 3em;
            color: #6c757d;
            margin-bottom: 15px;
            display: block;
        }

        .no-results p {
            color: #6c757d;
            font-size: 1.2em;
            margin: 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php include('sidebar.php'); ?>
        
        <div class="main-content">
            <?php $page_title = 'Manage News'; ?>
            <?php include('top_nav.php'); ?>
            
            <?php include('admin_nav.php'); ?>
            
            <!-- Search Form -->
            <!-- Form for Fetching Content with cURL -->
            <div class="fetch-content-container">
                <h3>Fetched Content (cURL)</h3>
                <form method="GET" action="manage_news.php" class="fetch-form">
                    <label for="curl-url" class="fetch-label">Enter URL:</label>
                    <input type="text" id="curl-url" name="url" placeholder="https://example.com" class="fetch-input" required>
                    <input type="hidden" name="fetch_method" value="curl">
                    <button type="submit" class="fetch-button">Fetch with cURL</button>
                </form>
                <div class="output-container">
                    <?php if ($curl_response !== null): ?>
                        <pre><?php echo htmlspecialchars($curl_response); ?></pre>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Form for Fetching Content with file_get_contents -->
            <div class="fetch-content-container">
                <h3>Fetched Content (file_get_contents)</h3>
                <form method="GET" action="manage_news.php" class="fetch-form">
                    <label for="file-url" class="fetch-label">Enter URL:</label>
                    <input type="text" id="file-url" name="url" placeholder="https://example.com" class="fetch-input" required>
                    <input type="hidden" name="fetch_method" value="file_get_contents">
                    <button type="submit" class="fetch-button">Fetch with file_get_contents</button>
                </form>
                <div class="output-container">
                    <?php if ($file_response !== null): ?>
                        <pre><?php echo htmlspecialchars($file_response); ?></pre>
                    <?php endif; ?>
                </div>
            </div>
            <div class="search-container">
                <form method="GET" class="search-form">
                    <input type="text" 
                           name="search" 
                           class="search-input" 
                           placeholder="Search news..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="search-btn">
                        <i class="fas fa-search"></i>
                    </button>
                    <?php if (!empty($search)): ?>
                        <a href="manage_news.php" class="clear-search">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    <?php endif; ?>
                </form>
            </div>
            
            <?php if (empty($news_items)): ?>
                <div class="no-results">
                    <i class="fas fa-search"></i>
                    <p>No news found</p>
                </div>
            <?php else: ?>
                <table class="news-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($news_items as $news): ?>
                            <tr>
                                <td class="title-cell"><?php echo htmlspecialchars($news['title']); ?></td>
                                <td><?php echo htmlspecialchars($news['category']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($news['pub_date'])); ?></td>
                                <td>
                                    <span class="<?php echo $news['is_active'] ? 'status-active' : 'status-disabled'; ?>">
                                        <?php echo $news['is_active'] ? 'Active' : 'Disabled'; ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="news_id" value="<?php echo $news['id']; ?>">
                                        <?php if ($news['is_active']): ?>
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

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                           class="<?php echo $page === $i ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html> 