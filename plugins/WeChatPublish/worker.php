<?php
/**
 * 微信发布后台图片任务：下载微信图片并上传到 7bu 图床，完成后回填文章会话。
 * 仅允许命令行运行，避免被公网直接访问。
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

$root = dirname(__DIR__, 3);
$configFile = $root . '/config.inc.php';
if (!is_file($configFile)) {
    exit(1);
}
require_once $configFile;
require_once __DIR__ . '/lib.php';

$jobId = isset($argv[1]) ? trim((string) $argv[1]) : '';
if ($jobId === '') {
    exit(1);
}

Wxp::runImageJob($jobId);
exit(0);