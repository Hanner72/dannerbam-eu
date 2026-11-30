<?php
$slug = $parts[1] ?? '';
$page = q_one('SELECT * FROM pages WHERE slug = ?', [$slug]);
if (!$page) not_found();
view('page', ['title' => $page['title'], 'page' => $page]);
