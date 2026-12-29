<?php
/**
 * 本地音乐流式输出（支持 Range / 拖动进度）。
 * 用于绕开部分电脑端浏览器对 /music/*.mp3 静态音频的 HTTP/2 加载卡顿问题。
 * 只允许读取 /music 目录下的音频文件，不接受路径穿越。
 */
header('X-Content-Type-Options: nosniff');

$method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string)$_SERVER['REQUEST_METHOD']) : 'GET';
if ($method !== 'GET' && $method !== 'HEAD') {
    http_response_code(405);
    header('Allow: GET, HEAD');
    exit;
}

$dir = __DIR__ . '/music';
$want = isset($_GET['f']) ? (string)$_GET['f'] : '';
$allowed = array(
    'mp3' => 'audio/mpeg',
    'm4a' => 'audio/mp4',
    'aac' => 'audio/mp4',
    'ogg' => 'audio/ogg',
    'wav' => 'audio/wav',
    'flac' => 'audio/flac'
);
$file = null;
$ext = '';

if ($want !== '' && $want[0] !== '.' && strpos($want, '/') === false && strpos($want, '\\') === false) {
    $ext = strtolower(pathinfo($want, PATHINFO_EXTENSION));
    if (isset($allowed[$ext]) && is_dir($dir)) {
        foreach (scandir($dir) as $entry) {
            if ($entry === $want && is_file($dir . '/' . $entry)) {
                $file = $dir . '/' . $entry;
                break;
            }
        }
    }
}

if ($file === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    if ($method !== 'HEAD') {
        echo 'Not found';
    }
    exit;
}

while (ob_get_level()) {
    @ob_end_clean();
}
@ini_set('output_buffering', '0');
@ini_set('zlib.output_compression', '0');
@set_time_limit(0);

$size = filesize($file);
$mtime = filemtime($file);
$start = 0;
$end = $size - 1;
$partial = false;

if (isset($_SERVER['HTTP_RANGE']) && preg_match('/^bytes=(\d*)-(\d*)$/i', trim((string)$_SERVER['HTTP_RANGE']), $m)) {
    if ($m[1] === '' && $m[2] === '') {
        // 无效 Range，按整文件返回
    } else {
        if ($m[1] === '') {
            $suffix = (int)$m[2];
            $start = $suffix > 0 ? max(0, $size - $suffix) : 0;
        } else {
            $start = (int)$m[1];
            if ($m[2] !== '') {
                $end = min((int)$m[2], $size - 1);
            }
        }

        if ($start < 0 || $start > $end || $start >= $size) {
            http_response_code(416);
            header('Content-Range: bytes */' . $size);
            header('Accept-Ranges: bytes');
            exit;
        }

        $partial = true;
    }
}

$length = $end - $start + 1;

if ($method === 'HEAD') {
    http_response_code($partial ? 206 : 200);
    header('Content-Type: ' . $allowed[$ext]);
    header('Accept-Ranges: bytes');
    header('Content-Length: ' . $length);
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
    header('Cache-Control: public, max-age=3600');
    if ($partial) {
        header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
    }
    exit;
}

$fp = fopen($file, 'rb');
if (!$fp) {
    http_response_code(500);
    exit;
}
if ($start > 0) {
    fseek($fp, $start);
}

http_response_code($partial ? 206 : 200);
header('Content-Type: ' . $allowed[$ext]);
header('Accept-Ranges: bytes');
header('Content-Length: ' . $length);
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
header('Cache-Control: public, max-age=3600');
if ($partial) {
    header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
}

$remaining = $length;
while ($remaining > 0 && !feof($fp)) {
    $chunk = fread($fp, min(65536, $remaining));
    if ($chunk === false || $chunk === '') {
        break;
    }
    echo $chunk;
    flush();
    $remaining -= strlen($chunk);
}
fclose($fp);
