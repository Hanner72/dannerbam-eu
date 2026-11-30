<?php
/**
 * Version wird aus docs/changelog.md gelesen (erste Zeile "## [X.Y.Z]").
 * So gibt es nur eine Stelle, an der die Version gepflegt wird.
 */
function parse_changelog_version(string $content): ?string
{
    return preg_match('/^##\s*\[(\d+\.\d+\.\d+)\]/m', $content, $m) ? $m[1] : null;
}

$__cl = @file_get_contents(ROOT . '/docs/changelog.md');
define('APP_VERSION', ($__cl !== false ? parse_changelog_version($__cl) : null) ?? '0.0.0');
unset($__cl);
