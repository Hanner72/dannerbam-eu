<?php
$videos = youtube_videos(30);
view('videos', ['title' => 'Videos', 'videos' => $videos]);
