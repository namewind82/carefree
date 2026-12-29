<?php
/**
 * Bilibili 封面代理（hdslb 防盗链，需要 bilibili Referer）
 *
 * GET /usr/plugins/BilibiliPlayer/cover.php?u=<urlencoded cover url>
 * 仅允许 hdslb.com 域名；本地缓存 30 天，输出长缓存头。
 */

$u = isset($_GET['u']) ? trim((string) $_GET['u']) : '';
if ($u === '' || stripos($u, 'http') !== 0) {
    http_response_code(400);
    exit('bad url');
}

$host = strtolower((string) parse_url($u, PHP_URL_HOST));
if ($host === '' || !preg_match('/(^|\.)hdslb\.com$/', $host)) {
    http_response_code(403);
    exit('forbidden host');
}

$dir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'bp-covers';
if (!is_dir($dir)) {
    @mkdir($dir, 0777, true);
}

$file = $dir . DIRECTORY_SEPARATOR . md5($u) . '.img';
$ttl = 30 * 86400;

if (is_file($file) && filesize($file) > 512 && (time() - (int) filemtime($file)) < $ttl) {
    $raw = (string) file_get_contents($file);
    $type = 'image/jpeg';
} else {
    if (!function_exists('curl_init')) {
        http_response_code(500);
        exit('curl missing');
    }

    $ch = curl_init($u);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_ENCODING => 'gzip, deflate',
        CURLOPT_HTTPHEADER => array(
            'User-Agent: Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36',
            'Referer: https://www.bilibili.com/',
            'Accept: image/avif,image/webp,image/apng,image/*,*/*;q=0.8',
        ),
    ));
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $ctype = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);

    if (!is_string($raw) || $raw === '' || $code >= 400) {
        http_response_code(502);
        exit('fetch failed');
    }

    $type = $ctype !== '' ? $ctype : 'image/jpeg';
    if (strpos($type, 'image/') !== 0) {
        http_response_code(502);
        exit('not an image');
    }

    @file_put_contents($file, $raw);

    if ($type === 'image/webp') {
        @file_put_contents($file . '.type', 'image/webp');
    }
}

if (is_file($file . '.type') && !isset($_GET['w'])) {
    $type = trim((string) file_get_contents($file . '.type'));
}

/* 可选：w/h 给出时，把缩略图拼图裁成单格（取第一行里最亮的一格），缓存为 jpg */
if (isset($_GET['w'], $_GET['h']) && function_exists('imagecreatefromstring')) {
    $tw = max(16, min(1920, (int) $_GET['w']));
    $th = max(16, min(1920, (int) $_GET['h']));
    $cropFile = $file . '.crop-' . $tw . 'x' . $th . '.jpg';

    if (is_file($cropFile) && (time() - (int) filemtime($cropFile)) < $ttl) {
        $raw = (string) file_get_contents($cropFile);
        $type = 'image/jpeg';
    } else {
        $src = @imagecreatefromstring($raw);
        if ($src) {
            $cols = max(1, (int) floor(imagesx($src) / $tw));
            $rows = max(1, (int) floor(imagesy($src) / $th));
            $pick = isset($_GET['i']) ? max(0, min($cols * $rows - 1, (int) $_GET['i'])) : -1;
            if ($pick < 0) {
                /* 优先第一行里亮度合适的一格（首帧常是黑场） */
                $best = 0;
                $bestLum = -1;
                for ($i = 0; $i < min($cols, 10); $i++) {
                    $lum = 0;
                    for ($k = 0; $k < 6; $k++) {
                        $px = imagecolorsforindex($src, imagecolorat($src, $i * $tw + (int) ($tw * ($k + 0.5) / 6), (int) ($th / 2)));
                        $lum += ($px['red'] + $px['green'] + $px['blue']) / 3;
                    }
                    $lum /= 6;
                    if ($lum > $bestLum) {
                        $bestLum = $lum;
                        $best = $i;
                    }
                    if ($lum > 60) {
                        $best = $i;
                        break;
                    }
                }
                $pick = $best;
            }
            $out = imagecreatetruecolor($tw, $th);
            imagecopy($out, $src, 0, 0, ($pick % $cols) * $tw, (int) floor($pick / $cols) * $th, $tw, $th);
            imagejpeg($out, $cropFile, 86);
            imagedestroy($out);
            imagedestroy($src);
            $raw = (string) file_get_contents($cropFile);
            $type = 'image/jpeg';
        }
    }
}

header('Content-Type: ' . $type);
header('Cache-Control: public, max-age=2592000, immutable');
header('X-Content-Type-Options: nosniff');
echo $raw;
