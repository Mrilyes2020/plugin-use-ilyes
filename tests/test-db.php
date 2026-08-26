<?php
$ports = [3306, 8889, 3307];
foreach ($ports as $port) {
    try {
        $mysqli = new mysqli('127.0.0.1', 'root', 'root', 'hallal', $port);
        if (!$mysqli->connect_error) {
            echo "SUCCESS on port {$port}" . PHP_EOL;
            $mysqli->close();
            break;
        } else {
            echo "Failed port {$port}: " . $mysqli->connect_error . PHP_EOL;
        }
    } catch (Exception $e) {
        echo "Exception port {$port}: " . $e->getMessage() . PHP_EOL;
    }
}
