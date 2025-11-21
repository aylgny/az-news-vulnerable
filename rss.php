<?php

function get_rss_feed_as_html($feed_url, $max_item_cnt = 50, $show_date = true, $show_description = true, $max_words = 0, $cache_timeout = 1800, $cache_prefix = "", $force_refresh = false)
{
    $result = "";
    global $conn;

    // Initialize cache_prefix if not provided
    if (empty($cache_prefix)) {
        $cache_prefix = sys_get_temp_dir() . "/rss2html-";
    }

    // Get feeds and parse items
    $rss = new DOMDocument();
    $cache_file = $cache_prefix . md5($feed_url);
    // Load from file or load content
    if ($cache_timeout > 0 && !$force_refresh &&
        is_file($cache_file) &&
        (filemtime($cache_file) + $cache_timeout > time())) {
            $rss->load($cache_file);
    } else {
        $rss->load($feed_url);
        if ($cache_timeout > 0) {
            $cache_dir = dirname($cache_prefix);
            if (!is_dir($cache_dir)) {
                mkdir($cache_dir, 0755, true);
            }
            $rss->save($cache_file);
        }
    }
    $feed = array();

    // Prepare insert statement
    $stmt = $conn->prepare("INSERT IGNORE INTO news (title, description, image_url, link, pub_date, category) VALUES (?, ?, ?, ?, ?, ?)");

    foreach ($rss->getElementsByTagName('item') as $node) {
        $item = array (
            'title' => $node->getElementsByTagName('title')->item(0)->nodeValue,
            'desc' => '',
            'content' => '',
            'link' => $node->getElementsByTagName('link')->item(0)->nodeValue,
            'date' => $node->getElementsByTagName('pubDate')->item(0)->nodeValue,
            'category' => $node->getElementsByTagName('category')->item(0) ? 
                         $node->getElementsByTagName('category')->item(0)->nodeValue : 'Sosial'
        );
        // Extract content from content:encoded
        $content = $node->getElementsByTagNameNS('http://purl.org/rss/1.0/modules/content/', 'encoded');
        if ($content->length > 0) {
            $item['content'] = $content->item(0)->nodeValue;
            $item['desc'] = $content->item(0)->nodeValue;
        }

        // Extract image from media:content (Namespace-aware)
        $mediaContent = $node->getElementsByTagNameNS('http://search.yahoo.com/mrss/', 'content');
        if ($mediaContent->length > 0) {
            $item['image'] = $mediaContent->item(0)->getAttribute('url');
        } else {
            $item['image'] = '';
        }
        
        // Store in database
        $pubDate = date('Y-m-d H:i:s', strtotime($item['date']));
        $stmt->bind_param("ssssss", 
            $item['title'],
            $item['desc'],
            $item['image'],
            $item['link'],
            $pubDate,
            $item['category']
        );
        $stmt->execute();
        
        array_push($feed, $item);
    }

    // Display first 10 items
    $display_count = min(10, count($feed));

    $result .= '<ul class="feed-lists">';
    for ($x=0;$x<$display_count;$x++) {
        $title = str_replace(' & ', ' &amp; ', $feed[$x]['title']);
        $link = $feed[$x]['link'];
        $result .= '<li class="feed-item">';
        $result .= '<div class="feed-title"><a href="'.$link.'" title="'.$title.'">'.$title.'</a></div>';
        if ($show_date) {
            $date = date('l F d, Y', strtotime($feed[$x]['date']));
            $result .= '<small class="feed-date"><em>Posted on '.$date.'</em></small>';
        }
        if ($show_description) {
            $description = $feed[$x]['desc'];
            $content = $feed[$x]['content'];
            $has_image = !empty($feed[$x]['image']);
            
            // No HTML tags
            $description = strip_tags(preg_replace('/(<(script|style)\b[^>]*>).*?(<\/\2>)/s', "$1$3", $description), '');
            
            $result .= '<div class="feed-description">';
            if ($has_image) {
                $result .= '<img class="feed-item-image" src="' . htmlspecialchars($feed[$x]['image']) . '" alt="' . htmlspecialchars($title) . '" />';
            } else {
                $result .= '<img class="feed-item-image" src="images/placeholder.jpg" alt="No image available" />';
            }
            $result .= '<div class="feed-content">';
            $result .= '<p>' . $description . '</p>';
            $result .= '<a href="'.$link.'" title="'.$title.'">Continue Reading &raquo;</a>';
            $result .= '</div></div>';
        }
        $result .= '</li>';
    }
    $result .= '</ul>';

    // Add "More News" button if there are more items
    if (count($feed) > 10) {
        $result .= '<div class="more-news-container">';
        $result .= '<button onclick="loadMoreNews()" class="more-news-btn">Load More News</button>';
        $result .= '</div>';
    }

    return $result;
}

function output_rss_feed($feed_url, $max_item_cnt = 10, $show_date = true, $show_description = true, $max_words = 0)
{
    echo get_rss_feed_as_html($feed_url, $max_item_cnt, $show_date, $show_description, $max_words);
}

?>