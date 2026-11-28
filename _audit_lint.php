<?php
header('Content-Type: text/plain; charset=utf-8');
if (!function_exists('shell_exec')) { echo "no shell_exec\n"; return; }
$dir = __DIR__;
foreach (glob($dir . '/*.php') as $f) {
    $out = @shell_exec('php -l ' . escapeshellarg($f) . ' 2>&1');
    echo basename($f) . ': ' . trim($out) . "\n";
}