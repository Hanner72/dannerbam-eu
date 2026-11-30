<?php
$videos = youtube_videos(7);
$featured = q_all('SELECT * FROM products WHERE published = 1 ORDER BY featured DESC, updated_at DESC LIMIT 4');
$threads = q_all('SELECT t.*, c.title AS cat_title, u.username AS last_user
    FROM forum_threads t JOIN forum_categories c ON c.id = t.category_id
    LEFT JOIN users u ON u.id = t.last_user_id
    ORDER BY t.last_post_at DESC LIMIT 5');
$insta = array_values(array_filter(array_map('trim', explode("\n", (string)setting('instagram_posts')))));

view('home', [
    'title'    => null,
    'videos'   => $videos,
    'featured' => $featured,
    'threads'  => $threads,
    'insta'    => array_slice($insta, 0, 6),
]);
