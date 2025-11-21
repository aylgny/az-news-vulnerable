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
require("rss.php");

if (!isset($_SESSION['email']) && !isset($_SESSION['admin_email'])) {
    $_SESSION['error'] = 'Please login to access this page';
    header("Location: sign_in.php");
    exit();
}

// Initialize variables
$username = "Guest";
$isAdmin = false;

// Retrieve user information
if(isset($_SESSION['email'])){
    $email = $_SESSION['email'];
    $stmt = $conn->prepare("SELECT firstName, lastName FROM `users` WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($firstName, $lastName);
    if ($stmt->fetch()) {
        $username = htmlspecialchars($firstName . ' ' . $lastName);
    }
    $stmt->close();
} elseif(isset($_SESSION['admin_email'])) {
    $adminEmail = $_SESSION['admin_email'];
    $stmt = $conn->prepare("SELECT email FROM `admin_users` WHERE email = ?");
    $stmt->bind_param("s", $adminEmail);
    $stmt->execute();
    $stmt->bind_result($adminEmailResult);
    if ($stmt->fetch()) {
        $username = "Admin: " . htmlspecialchars($adminEmailResult);
        $isAdmin = true;
    }
    $stmt->close();
}

// Instead, fetch initial news from database
$query = "SELECT * FROM news 
          WHERE is_active = 1 
          ORDER BY pub_date DESC, id DESC 
          LIMIT 20";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recent News</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <script>
        let currentPage = 1;
        let searchQuery = '';
        let currentCategory = 'all';
        
        async function fetchLatestNews() {
            try {
                const response = await fetch('fetch_news.php', {
                    method: 'GET',
                    headers: {
                        'Cache-Control': 'no-cache'
                    }
                });
                const data = await response.json();
                if (data.success) {
                    // Only refresh if we're on page 1
                    if (currentPage === 1) {
                        fetchNews();
                    }
                    console.log('News updated successfully at ' + data.timestamp);
                }
            } catch (error) {
                console.error('Error fetching latest news:', error);
            }
        }
        
        // Handle refresh button click
        function handleRefresh() {
            const refreshIcon = document.querySelector('.refresh-btn i');
            const loadMoreBtn = document.querySelector('.more-news-container');
            refreshIcon.classList.add('rotating');
            loadMoreBtn.style.display = 'none';
            currentPage = 1;
            fetchLatestNews().then(() => {
                refreshIcon.classList.remove('rotating');
            });
        }
        
        // Category button click handler
        document.addEventListener('DOMContentLoaded', function() {
            const categoryBtns = document.querySelectorAll('.category-btn');
            categoryBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    // Clear search when changing category
                    const searchInput = document.getElementById('searchInput');
                    searchInput.value = '';
                    searchQuery = '';
                    
                    // Update active state
                    categoryBtns.forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    
                    // Update current category and reset page
                    currentCategory = this.dataset.category;
                    currentPage = 1;
                    
                    // Fetch news for selected category
                    fetchNews();
                });
            });

            // Add event listener for Enter key in search input
            const searchInput = document.getElementById('searchInput');
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    searchNews();
                }
            });
            
            // Initial fetch - first get latest news, then display it
            const refreshIcon = document.querySelector('.refresh-btn i');
            refreshIcon.classList.add('rotating');
            fetchLatestNews().then(() => {
                refreshIcon.classList.remove('rotating');
            });
        });
        
        function searchNews() {
            const searchInput = document.querySelector('#searchInput');
            searchQuery = searchInput.value.trim();
            currentPage = 1;
            fetchNews();
        }
        
        function fetchNews() {
            const feedList = document.querySelector('.feed-lists');
            const loadMoreBtn = document.querySelector('.more-news-container');
            const refreshIcon = document.querySelector('.refresh-btn i');
            
            // Hide load more button while loading
            loadMoreBtn.style.display = 'none';
            
            // Don't clear the feed list immediately, just add loading indicator
            if (currentPage === 1) {
                feedList.innerHTML = '<li class="feed-item">Loading...</li>';
            }
            
            refreshIcon.classList.add('rotating');
            
            const params = new URLSearchParams({
                page: currentPage,
                search: searchQuery,
                category: currentCategory,
                nocache: new Date().getTime()
            });
            
            fetch(`load_more_news.php?${params}`, {
                cache: 'no-store'
            })
            .then(response => response.text())
            .then(html => {
                if (currentPage === 1) {
                    feedList.innerHTML = html;
                } else {
                    // For load more, append the new content
                    feedList.insertAdjacentHTML('beforeend', html);
                }
                
                const newsItems = html.trim();
                if (newsItems === '') {
                    if (currentPage === 1) {
                        feedList.innerHTML = '<li class="feed-item">No results found</li>';
                    }
                    loadMoreBtn.style.display = 'none';
                } else {
                    // Count the number of news items returned
                    const tempDiv = document.createElement('div');
                    tempDiv.innerHTML = newsItems;
                    const itemCount = tempDiv.getElementsByClassName('feed-item').length;
                    
                    // Only show Load More button if we got a full page of results
                    loadMoreBtn.style.display = itemCount >= 10 ? 'block' : 'none';
                }
                refreshIcon.classList.remove('rotating');
            })
            .catch(error => {
                console.error('Error fetching news:', error);
                if (currentPage === 1) {
                    feedList.innerHTML = '<li class="feed-item">Error loading news</li>';
                }
                loadMoreBtn.style.display = 'none';
                refreshIcon.classList.remove('rotating');
            });
        }
        
        function loadMoreNews() {
            currentPage++;
            const button = document.querySelector('.more-news-btn');
            button.disabled = true;
            button.textContent = 'Loading...';
            
            const params = new URLSearchParams({
                page: currentPage,
                search: searchQuery,
                category: currentCategory
            });
            
            fetch(`load_more_news.php?${params}`)
                .then(response => response.text())
                .then(html => {
                    const feedList = document.querySelector('.feed-lists');
                    feedList.insertAdjacentHTML('beforeend', html);
                    button.disabled = false;
                    button.textContent = 'Load More News';
                    
                    if (html.trim() === '') {
                        document.querySelector('.more-news-container').style.display = 'none';
                    }
                });
        }
    </script>
    <style>
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .refresh-btn i.rotating {
            animation: spin 1s linear infinite;
        }
        
        /* Feed list styles */
        .feed-lists {
            list-style-type: none;
            padding: 0;
            margin: 0;
        }

        .feed-item {
            background-color: #ffffff;
            margin-bottom: 15px;
            padding: 15px;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .more-news-container {
            text-align: center;
            margin: 20px 0;
        }

        .more-news-btn {
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
        }

        .more-news-btn:hover {
            background-color: #0056b3;
        }

        .more-news-btn:disabled {
            background-color: #cccccc;
            cursor: not-allowed;
        }

        /* ... rest of the feed-specific styles ... */
    </style>
</head>
<body>
    <div class="container">
        <?php include('sidebar.php'); ?>
        
        <div class="main-content">
            <?php $page_title = 'Recent News'; ?>
            <?php include('top_nav.php'); ?>
            <div class="search-container">
                <input type="text" id="searchInput" class="search-input" placeholder="Search news...">
                <button class="search-btn" onclick="searchNews()"><i class="fas fa-search"></i></button>
                <button class="refresh-btn" onclick="handleRefresh()">
                    <i class="fas fa-sync-alt"></i> Refresh
                </button>
            </div>
            <div class="categories-container">
                <button class="category-btn active" data-category="all">All</button>
                <button class="category-btn" data-category="Siyasət">Siyasət</button>
                <button class="category-btn" data-category="İqtisadiyyat">İqtisadiyyat</button>
                <button class="category-btn" data-category="Sosial">Sosial</button>
                <button class="category-btn" data-category="İdman">İdman</button>
                <button class="category-btn" data-category="Hadisə">Hadisə</button>
                <button class="category-btn" data-category="Mədəniyyət">Mədəniyyət</button>
                <button class="category-btn" data-category="Şou-biznes">Şou-biznes</button>
                <button class="category-btn" data-category="Dünya">Dünya</button>
                <button class="category-btn" data-category="COP29">COP29</button>
            </div>
            <div class="rss-feed">
                <ul class="feed-lists">
                    <?php while ($row = $result->fetch_assoc()): ?>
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
                    <?php endwhile; ?>
                </ul>
                <div class="more-news-container" style="display: none">
                    <button class="more-news-btn" onclick="loadMoreNews()">Load More News</button>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
