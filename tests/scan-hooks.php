<?php
$dir = 'G:/MAMP/htdocs/hallal/wp-content/plugins/tutor';

$keywords = [
    'certificate',
    'prerequisite',
    'content_drip',
    'content-drip',
    'gradebook',
    'course_complete',
    'course_builder',
    'tutor_dashboard',
    'is_enrolled',
];

$results = [];

$dir_iterator = new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS);
$iterator = new RecursiveIteratorIterator($dir_iterator);

foreach ($iterator as $file) {
    if ($file->isDir()) continue;
    $path = $file->getPathname();
    if (str_contains($path, 'vendor') || str_contains($path, 'node_modules')) continue;

    $ext = pathinfo($path, PATHINFO_EXTENSION);
    if ($ext !== 'php') continue;

    $content = file_get_contents($path);
    $rel_path = str_replace($dir, '', $path);

    foreach ($keywords as $kw) {
        if (stripos($content, $kw) !== false) {
            $lines = explode("\n", $content);
            foreach ($lines as $num => $line) {
                if (stripos($line, $kw) !== false) {
                    $results[$kw][] = [
                        'file' => $rel_path,
                        'line' => $num + 1,
                        'content' => trim($line)
                    ];
                }
            }
        }
    }
}

foreach ($results as $kw => $matches) {
    echo "=== KEYWORD: {$kw} (" . count($matches) . " matches) ===" . PHP_EOL;
    $count = 0;
    foreach ($matches as $m) {
        if ($count++ >= 15) {
            echo "  ... and " . (count($matches) - 15) . " more." . PHP_EOL;
            break;
        }
        echo "  [{$m['file']}:{$m['line']}] {$m['content']}" . PHP_EOL;
    }
    echo PHP_EOL;
}
