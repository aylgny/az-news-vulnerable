<?php
include("connect.php");

// Clear any existing output buffer
if (ob_get_level()) {
    ob_end_clean();
}

// Disable caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

try {
    // Load RSS with namespaces
    $rss = simplexml_load_file('https://baku.ws/rss');
    
    // Register namespaces
    $rss->registerXPathNamespace('content', 'http://purl.org/rss/1.0/modules/content/');
    $rss->registerXPathNamespace('media', 'http://search.yahoo.com/mrss/');
    $rss->registerXPathNamespace('dc', 'http://purl.org/dc/elements/1.1/');
    
    if ($rss === false) {
        throw new Exception("Failed to load RSS feed");
    }

    foreach ($rss->channel->item as $item) {
        // Get content:encoded
        $content = $item->children('http://purl.org/rss/1.0/modules/content/');
        $description = (string)$content->encoded;

        // Get media:content
        $media = $item->children('http://search.yahoo.com/mrss/');
        $image_url = null;
        if (isset($media->content)) {
            $image_url = (string)$media->content->attributes()->url;
        }

        // Get category or set default
        $category = isset($item->category) ? (string)$item->category : 'Sosial';

        // Convert the RSS date format to MySQL datetime
        $pub_date_str = (string)$item->pubDate;
        $timestamp = strtotime($pub_date_str);
        if ($timestamp === false) {
            // If date parsing fails, use current time
            $pub_date = date('Y-m-d H:i:s');
        } else {
            // Format the date for MySQL
            $pub_date = date('Y-m-d H:i:s', $timestamp);
        }

        // Prepare the insert query
        $query = "INSERT INTO news (
            title, 
            description, 
            link, 
            pub_date, 
            image_url,
            category,
            is_active
        ) VALUES (?, ?, ?, ?, ?, ?, 1) 
        ON DUPLICATE KEY UPDATE 
            description = VALUES(description),
            image_url = VALUES(image_url),
            category = VALUES(category),
            pub_date = VALUES(pub_date)";

        $stmt = $conn->prepare($query);
        $pub_date = date('Y-m-d H:i:s', strtotime((string)$item->pubDate));
        
        $title = (string)$item->title;
        $link = (string)$item->link;
        
        $stmt->bind_param("ssssss", 
            $title,
            $description,
            $link,
            $pub_date,
            $image_url,
            $category
        );
        
        $stmt->execute();
    }

    // Return success response
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'timestamp' => date('Y-m-d H:i:s'),
        'message' => 'News fetched and stored successfully'
    ]);

} catch (Exception $e) {
    // Log error and return error response
    error_log("Error fetching news: " . $e->getMessage());
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'timestamp' => date('Y-m-d H:i:s'),
        'message' => 'Error fetching news: ' . $e->getMessage()
    ]);
}
?> 