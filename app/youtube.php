<?php
/**
 * YouTube-Videos über den öffentlichen RSS-Feed des Kanals (kein API-Key nötig).
 * Ergebnis wird 1 Stunde in storage/cache gecacht.
 */
function youtube_videos(int $limit = 12): array
{
    $channel = trim((string)setting('youtube_channel_id'));
    if (!preg_match('/^UC[\w-]{22}$/', $channel)) return [];

    $cacheFile = STORAGE . '/cache/yt_' . $channel . '.json';
    if (is_file($cacheFile) && filemtime($cacheFile) > time() - 3600) {
        $videos = json_decode((string)file_get_contents($cacheFile), true) ?: [];
        return array_slice($videos, 0, $limit);
    }

    $xml = http_get('https://www.youtube.com/feeds/videos.xml?channel_id=' . $channel, 8);
    $videos = [];
    if ($xml && ($feed = @simplexml_load_string($xml))) {
        $feed->registerXPathNamespace('a', 'http://www.w3.org/2005/Atom');
        foreach ($feed->entry as $entry) {
            $yt = $entry->children('http://www.youtube.com/xml/schemas/2015');
            $media = $entry->children('http://search.yahoo.com/mrss/');
            $id = (string)$yt->videoId;
            $views = 0;
            if (isset($media->group->community)) {
                $stats = $media->group->community->statistics;
                $views = (int)($stats['views'] ?? 0);
            }
            $videos[] = [
                'id'          => $id,
                'title'       => (string)$entry->title,
                'published'   => date('Y-m-d H:i:s', strtotime((string)$entry->published)),
                'description' => (string)($media->group->description ?? ''),
                'views'       => $views,
                'short'       => str_contains((string)$entry->link['href'], '/shorts/'),
            ];
        }
    }

    if (!is_dir(dirname($cacheFile))) mkdir(dirname($cacheFile), 0775, true);
    if ($videos) {
        file_put_contents($cacheFile, json_encode($videos));
    } elseif (is_file($cacheFile)) {
        // Feed gerade nicht erreichbar → alten Cache weiterverwenden
        touch($cacheFile);
        $videos = json_decode((string)file_get_contents($cacheFile), true) ?: [];
    }
    return array_slice($videos, 0, $limit);
}

function youtube_thumb(string $id, string $q = 'hqdefault'): string
{
    // Thumbnails lokal cachen → kein Request an Google beim Seitenaufruf (DSGVO)
    $id = preg_replace('/[^\w-]/', '', $id);
    $rel = 'cache/yt/' . $id . '_' . $q . '.jpg';
    $file = MEDIA . '/' . $rel;
    if (!is_file($file)) {
        $img = http_get("https://i.ytimg.com/vi/$id/$q.jpg", 6);
        if ($img) {
            if (!is_dir(dirname($file))) mkdir(dirname($file), 0775, true);
            file_put_contents($file, $img);
        } else {
            return base_url() . '/assets/img/video-placeholder.svg';
        }
    }
    return base_url() . '/media/' . $rel;
}

function http_get(string $url, int $timeout = 20, array $headers = []): ?string
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_USERAGENT      => 'dannerbam-site/' . APP_VERSION,
            CURLOPT_HTTPHEADER     => $headers,
        ]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ($body !== false && $code >= 200 && $code < 300) ? $body : null;
    }
    if (ini_get('allow_url_fopen')) {
        $ctx = stream_context_create(['http' => [
            'timeout' => $timeout, 'user_agent' => 'dannerbam-site/' . APP_VERSION,
            'header' => implode("\r\n", $headers), 'ignore_errors' => false,
        ]]);
        $b = @file_get_contents($url, false, $ctx);
        return $b === false ? null : $b;
    }
    return null;
}

/** Erkennt eine YouTube-ID aus URL oder ID */
function youtube_id(?string $s): ?string
{
    $s = trim((string)$s);
    if ($s === '') return null;
    if (preg_match('/^[\w-]{11}$/', $s)) return $s;
    if (preg_match('~(?:v=|youtu\.be/|shorts/|embed/|live/)([\w-]{11})~', $s, $m)) return $m[1];
    return null;
}
