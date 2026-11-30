<?php
/**
 * Kleiner, sicherer Markdown-Renderer (alles wird zuerst escaped).
 * Unterstützt: # Überschriften, **fett**, *kursiv*, `code`, ```Codeblöcke```,
 * [Links](https://…), Listen (- / 1.), > Zitate, Absätze, Zeilenumbrüche, nackte URLs.
 */
function md(?string $src): string
{
    $src = str_replace(["\r\n", "\r"], "\n", (string)$src);

    // Codeblöcke herausziehen
    $blocks = [];
    $src = preg_replace_callback('/```[a-z0-9]*\n(.*?)```/s', function ($m) use (&$blocks) {
        $blocks[] = '<pre><code>' . e(rtrim($m[1])) . '</code></pre>';
        return "\x00" . (count($blocks) - 1) . "\x00";
    }, $src);

    $html = '';
    $para = [];
    $list = null;
    $quote = [];

    $flushPara = function () use (&$para, &$html) {
        if ($para) $html .= '<p>' . implode('<br>', array_map('md_inline', $para)) . '</p>';
        $para = [];
    };
    $flushList = function () use (&$list, &$html) {
        if ($list) $html .= '<' . $list[0] . '>' . implode('', array_map(fn($i) => '<li>' . md_inline($i) . '</li>', $list[1])) . '</' . $list[0] . '>';
        $list = null;
    };
    $flushQuote = function () use (&$quote, &$html) {
        if ($quote) $html .= '<blockquote>' . implode('<br>', array_map('md_inline', $quote)) . '</blockquote>';
        $quote = [];
    };
    $flushAll = function () use ($flushPara, $flushList, $flushQuote) {
        $flushPara(); $flushList(); $flushQuote();
    };

    foreach (explode("\n", $src) as $line) {
        if (preg_match('/^\x00(\d+)\x00$/', trim($line), $m)) {
            $flushAll();
            $html .= $blocks[(int)$m[1]];
        } elseif (trim($line) === '') {
            $flushAll();
        } elseif (preg_match('/^(#{1,4})\s+(.+)$/', $line, $m)) {
            $flushAll();
            $lvl = min(4, strlen($m[1]) + 1); // # → h2 (h1 ist der Seitentitel)
            $html .= "<h$lvl>" . md_inline($m[2]) . "</h$lvl>";
        } elseif (preg_match('/^\s*[-*]\s+(.+)$/', $line, $m)) {
            $flushPara(); $flushQuote();
            if ($list && $list[0] !== 'ul') $flushList();
            $list ??= ['ul', []];
            $list[1][] = $m[1];
        } elseif (preg_match('/^\s*\d+[.)]\s+(.+)$/', $line, $m)) {
            $flushPara(); $flushQuote();
            if ($list && $list[0] !== 'ol') $flushList();
            $list ??= ['ol', []];
            $list[1][] = $m[1];
        } elseif (preg_match('/^>\s?(.*)$/', $line, $m)) {
            $flushPara(); $flushList();
            $quote[] = $m[1];
        } elseif (preg_match('/^(-{3,}|\*{3,})$/', trim($line))) {
            $flushAll();
            $html .= '<hr>';
        } else {
            $flushList(); $flushQuote();
            $para[] = $line;
        }
    }
    $flushAll();
    // Codeblöcke, die mitten in Absätzen gelandet sind
    return preg_replace_callback('/\x00(\d+)\x00/', fn($m) => $blocks[(int)$m[1]], $html);
}

function md_inline(string $s): string
{
    $s = e($s);
    $codes = [];
    $s = preg_replace_callback('/`([^`]+)`/', function ($m) use (&$codes) {
        $codes[] = '<code>' . $m[1] . '</code>';
        return "\x01" . (count($codes) - 1) . "\x01";
    }, $s);
    // [Text](url) – nur http(s), mailto und relative Pfade
    $s = preg_replace_callback('/\[([^\]]+)\]\(((?:https?:\/\/|mailto:|\/)[^\s)]+)\)/', function ($m) {
        $ext = preg_match('#^https?://#', $m[2]);
        return '<a href="' . $m[2] . '"' . ($ext ? ' target="_blank" rel="noopener nofollow ugc"' : '') . '>' . $m[1] . '</a>';
    }, $s);
    // nackte URLs (nicht innerhalb von href="…")
    $s = preg_replace('#(?<!href=")(?<!">)\bhttps?://[^\s<]+[^\s<.,;:!?)\]]#', '<a href="$0" target="_blank" rel="noopener nofollow ugc">$0</a>', $s);
    $s = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $s);
    $s = preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/', '<em>$1</em>', $s);
    $s = preg_replace('/~~(.+?)~~/', '<del>$1</del>', $s);
    return preg_replace_callback('/\x01(\d+)\x01/', fn($m) => $codes[(int)$m[1]], $s);
}
