<?php
define('ABSPATH', 'G:/MAMP/htdocs/hallal/');
require_once 'G:/MAMP/htdocs/hallal/wp-load.php';

echo "=== WordPress & Plugins Status ===" . PHP_EOL;
echo "WordPress Version: " . $GLOBALS['wp_version'] . PHP_EOL;
echo "Tutor Version: " . (defined('TUTOR_VERSION') ? TUTOR_VERSION : 'Not loaded') . PHP_EOL;

if (class_exists('TUTOR\Tutor')) {
    echo PHP_EOL . "=== Tutor Addons Audit ===" . PHP_EOL;
    $addons = apply_filters('tutor_addons_lists_config', array());
    echo "Total addons in filter 'tutor_addons_lists_config': " . count($addons) . PHP_EOL;
    foreach ($addons as $k => $addon) {
        $name = is_array($addon) ? ($addon['name'] ?? $k) : $k;
        $is_pro = is_array($addon) ? (!empty($addon['is_pro']) ? 'PRO ONLY' : 'FREE') : 'UNKNOWN';
        $status = is_array($addon) ? (!empty($addon['is_enabled']) ? 'ENABLED' : 'DISABLED') : '';
        echo " - [{$is_pro}] {$k} : {$name} ({$status})" . PHP_EOL;
    }

    echo PHP_EOL . "=== Active Tutor Option Settings ===" . PHP_EOL;
    $tutor_option = get_option('tutor_option', array());
    echo "Tutor options keys count: " . count($tutor_option) . PHP_EOL;

    echo PHP_EOL . "=== Custom Post Types in WordPress ===" . PHP_EOL;
    $post_types = get_post_types(array(), 'objects');
    foreach ($post_types as $pt => $obj) {
        if (str_contains($pt, 'tutor') || in_array($pt, ['courses', 'lesson', 'topics', 'attachment'])) {
            echo " - CPT: {$pt} (Label: {$obj->labels->name})" . PHP_EOL;
        }
    }
}
