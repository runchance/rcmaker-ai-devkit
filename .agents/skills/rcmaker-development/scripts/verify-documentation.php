<?php

declare(strict_types=1);

/**
 * Check local Markdown links and optionally compare a documentation snapshot.
 *
 * php verify-documentation.php .agents/doc
 * php verify-documentation.php official/doc agent/.agents/doc
 */

$source = realpath($argv[1] ?? '');
$snapshot = isset($argv[2]) ? realpath($argv[2]) : null;

if ($source === false || !is_dir($source) || (isset($argv[2]) && $snapshot === false)) {
    fwrite(STDERR, "Usage: php verify-documentation.php <docs-root> [snapshot-root]\n");
    exit(2);
}

function relativePath(string $file, string $root): string
{
    return str_replace('\\', '/', substr($file, strlen(rtrim($root, '/\\')) + 1));
}

function docFiles(string $root): array
{
    $files = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $entry) {
        if (!$entry->isFile()) {
            continue;
        }
        $path = relativePath($entry->getPathname(), $root);
        if (preg_match('/\.(md|svg|css|html)$/i', $path)) {
            $files[$path] = $entry->getPathname();
        }
    }
    ksort($files);
    return $files;
}

function localTarget(string $link, string $file, string $root): ?string
{
    $link = trim(html_entity_decode($link, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($link === '' || preg_match('~^(?:https?://|mailto:|tel:|data:|javascript:|//)~i', $link)) {
        return null;
    }
    $docsifyRoute = str_starts_with($link, '#/');
    if ($docsifyRoute) {
        $link = substr($link, 2);
    } elseif ($link[0] === '#' || $link[0] === '/') {
        return null;
    }
    $link = rawurldecode(preg_split('/[?#]/', $link, 2)[0]);
    if ($link === '' || str_contains($link, "\0")) {
        return null;
    }
    if ($docsifyRoute && pathinfo($link, PATHINFO_EXTENSION) === '') {
        $link .= '.md';
    }
    $link = str_replace('\\', '/', $link);
    if (str_starts_with($link, 'md/') || in_array($link, ['README.md', '_sidebar.md'], true)) {
        return $root . DIRECTORY_SEPARATOR . $link;
    }
    return dirname($file) . DIRECTORY_SEPARATOR . $link;
}

$files = docFiles($source);
$errors = [];
$checked = 0;
$markdown = 0;

// Product documentation uses RCMaker terminology, not the implementation
// engine's name. Check prose, inline samples, and the shipped HTML/CSS alike.
foreach ($files as $relative => $file) {
    if (!preg_match('/\.(?:md|html|css)$/i', $relative)) {
        continue;
    }
    $text = file_get_contents($file);
    if (!is_string($text)) {
        $errors[] = "Unreadable: $relative";
        continue;
    }
    if (stripos($text, 'workerman') !== false) {
        $errors[] = "Internal engine name exposed: $relative";
    }
}

foreach ($files as $relative => $file) {
    if (!str_ends_with(strtolower($relative), '.md')) {
        continue;
    }
    ++$markdown;
    $text = file_get_contents($file);
    if ($text === false) {
        $errors[] = "Unreadable: $relative";
        continue;
    }
    preg_match_all('/^[ \t]*\x60{3}[^\r\n]*$/m', $text, $fences);
    if (count($fences[0]) % 2 !== 0) {
        $errors[] = "Unclosed Markdown code fence: $relative";
    }
    // Examples in fenced code blocks are not navigation links.
    $text = preg_replace('/^\x60{3}[^\r\n]*\r?\n.*?^\x60{3}[ \t]*$/ms', '', $text) ?? $text;
    if (preg_match('/^>\s*\[!(TIP|NOTE|IMPORTANT|WARNING|CAUTION)\]\s*$/mi', $text)) {
        $errors[] = "Unrendered GitHub admonition: $relative";
    }
    preg_match_all('/!?\[[^\]\r\n]*\]\(([^)\r\n]+)\)/', $text, $markdownLinks);
    preg_match_all('/\b(?:href|src)\s*=\s*["\x27]([^"\x27]+)["\x27]/i', $text, $htmlLinks);
    $links = array_merge($markdownLinks[1], $htmlLinks[1]);

    foreach ($links as $link) {
        $target = localTarget($link, $file, $source);
        if ($target === null) {
            continue;
        }
        ++$checked;
        if (!is_file($target)) {
            $errors[] = "$relative -> $link";
        }
    }
}

$compared = 0;
if ($snapshot !== null) {
    $otherFiles = docFiles($snapshot);
    foreach ($files as $relative => $file) {
        ++$compared;
        if (!isset($otherFiles[$relative])) {
            $errors[] = "Missing snapshot: $relative";
        } elseif (!hash_equals(hash_file('sha256', $file), hash_file('sha256', $otherFiles[$relative]))) {
            $errors[] = "Different snapshot: $relative";
        }
    }
    foreach (array_diff_key($otherFiles, $files) as $relative => $_) {
        $errors[] = "Only in snapshot: $relative";
    }
}

echo "Markdown: $markdown; local links: $checked; compared files: $compared; issues: " . count($errors) . PHP_EOL;
foreach ($errors as $error) {
    fwrite(STDERR, " - $error\n");
}
exit($errors === [] ? 0 : 1);
