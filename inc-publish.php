<?php
/**
 * 博主前台发布页接口
 * 仅 administrator 登录可用；图片优先走 LskyProUpload，视频暂存本地 uploads。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

function sleek_publish_url(): string
{
    try {
        return rtrim(\Widget\Options::alloc()->siteUrl, '/') . '/publish.html';
    } catch (Throwable $e) {
        return '/publish.html';
    }
}

function sleek_publish_json(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function sleek_publish_guard(string $token): void
{
    if (!class_exists('\Widget\User') || !class_exists('\Widget\Security')) {
        sleek_publish_json(['ok' => false, 'message' => '站点组件未就绪。'], 500);
    }

    $user = \Widget\User::alloc();
    if (!$user->hasLogin() || ($user->group ?? '') !== 'administrator') {
        sleek_publish_json(['ok' => false, 'message' => '仅博主登录后可发布。'], 403);
    }

    $security = \Widget\Security::alloc();
    $expected = $security->getToken(sleek_publish_url());
    if ($token === '' || !hash_equals($expected, (string) $token)) {
        sleek_publish_json(['ok' => false, 'message' => '页面已过期，请刷新后重试。'], 419);
    }
}

function sleek_publish_ext(string $name): string
{
    return strtolower(pathinfo($name, PATHINFO_EXTENSION) ?: '');
}

function sleek_publish_local_file(array $file, string $kind, string $ext): string
{
    $sub = $kind === 'video' ? 'video' : 'image';
    $relDir = 'usr/uploads/' . $sub . '/' . date('Y') . '/' . date('m');
    $absDir = rtrim(__TYPECHO_ROOT_DIR__, '/') . '/' . $relDir;

    if (!is_dir($absDir) && !@mkdir($absDir, 0755, true) && !is_dir($absDir)) {
        throw new RuntimeException('上传目录创建失败：' . $relDir);
    }

    $name = date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $absPath = $absDir . '/' . $name;

    if (!move_uploaded_file($file['tmp_name'], $absPath)) {
        throw new RuntimeException('文件保存失败，请检查 uploads 目录权限。');
    }

    return rtrim(\Widget\Options::alloc()->siteUrl, '/') . '/' . $relDir . '/' . $name;
}

function sleek_publish_ffmpeg(): string
{
    $candidates = [
        rtrim(dirname(__TYPECHO_ROOT_DIR__), '/') . '/.wechat-publish/bin/ffmpeg',
        '/usr/local/bin/ffmpeg',
        '/usr/bin/ffmpeg',
    ];

    foreach ($candidates as $bin) {
        if (is_file($bin) && is_executable($bin)) {
            return $bin;
        }
    }

    return '';
}

/**
 * 语音统一转成 mp3（单声道 24kHz 48k），方便手机端与微信内直接播放。
 */
function sleek_publish_audio_file(array $file): string
{
    $maxAudio = 40 * 1024 * 1024;
    if (($file['size'] ?? 0) > $maxAudio) {
        throw new RuntimeException('语音上限 40MB，更长的语音建议分段发送。');
    }

    $bin = sleek_publish_ffmpeg();
    if ($bin === '') {
        throw new RuntimeException('服务器缺少语音转码程序，暂时无法上传语音。');
    }

    $relDir = 'usr/uploads/audio/' . date('Y') . '/' . date('m');
    $absDir = rtrim(__TYPECHO_ROOT_DIR__, '/') . '/' . $relDir;
    if (!is_dir($absDir) && !@mkdir($absDir, 0755, true) && !is_dir($absDir)) {
        throw new RuntimeException('上传目录创建失败：' . $relDir);
    }

    $name = date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.mp3';
    $absPath = $absDir . '/' . $name;

    $cmd = 'timeout 90 ' . escapeshellarg($bin)
        . ' -hide_banner -loglevel error -y -i ' . escapeshellarg((string) $file['tmp_name'])
        . ' -vn -ac 1 -ar 24000 -b:a 48k -map_metadata -1 '
        . escapeshellarg($absPath) . ' 2>&1';

    $log = @shell_exec($cmd);

    if (!is_file($absPath) || filesize($absPath) < 256) {
        @unlink($absPath);
        throw new RuntimeException('语音转码失败' . ($log ? '：' . trim((string) $log) : '，请换一个音频文件试试。'));
    }

    @chmod($absPath, 0644);
    @unlink((string) $file['tmp_name']);

    return rtrim(\Widget\Options::alloc()->siteUrl, '/') . '/' . $relDir . '/' . $name;
}

function sleek_publish_voice_block(string $url): string
{
    $safe = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');

    return '<div class="wx-voice-card">'
        . '<span class="wx-voice-label">'
        . '<svg class="wx-voice-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">'
        . '<path fill="currentColor" d="M12 14a3 3 0 0 0 3-3V6a3 3 0 0 0-6 0v5a3 3 0 0 0 3 3Zm5-3a5 5 0 0 1-10 0H5a7 7 0 0 0 6 6.92V21h2v-3.08A7 7 0 0 0 19 11h-2Z"/>'
        . '</svg><span>语音消息</span></span>'
        . '<audio controls preload="metadata" src="' . $safe . '"></audio>'
        . '</div>';
}

function sleek_publish_live_block(string $image, string $video): string
{
    $img = htmlspecialchars($image, ENT_QUOTES, 'UTF-8');
    $vid = htmlspecialchars($video, ENT_QUOTES, 'UTF-8');

    return '<div class="wx-live-card" data-wx-live tabindex="0" role="button" aria-label="实况图，悬停或长按播放，默认静音">'
        . '<img class="wx-live-poster" src="' . $img . '" alt="实况图封面" loading="lazy" decoding="async">'
        . '<video class="wx-live-video" src="' . $vid . '" poster="' . $img . '" loop muted playsinline webkit-playsinline preload="none" data-no-mini="1" data-no-mobile-feed="1"></video>'
        . '<span class="wx-live-badge"><i class="wx-live-ring"></i>实况</span>'
        . '<span class="wx-live-cue"><span class="wx-live-cue-hover">悬停播放</span><span class="wx-live-cue-press">长按播放</span></span>'
        . '<button type="button" class="wx-live-sound" aria-label="打开声音" aria-pressed="false" title="打开声音">'
        . '<svg class="wx-live-sound-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . '<path d="M4 9.5v5h3.2l4.3 3.6V5.9L7.2 9.5H4Z" fill="currentColor" stroke="none"/>'
        . '<path d="M15 9.2a4.2 4.2 0 0 1 0 5.6M17.7 6.6a8 8 0 0 1 0 10.8"/>'
        . '</svg>'
        . '<svg class="wx-live-sound-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . '<path d="M4 9.5v5h3.2l4.3 3.6V5.9L7.2 9.5H4Z" fill="currentColor" stroke="none"/>'
        . '<path d="M16.2 9.2l4.6 5.6M20.8 9.2l-4.6 5.6"/>'
        . '</svg>'
        . '</button>'
        . '<span class="wx-live-progress"><i></i></span>'
        . '</div>';
}

function sleek_publish_upload(array $file): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        throw new RuntimeException('上传文件格式不正确。');
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE   => '文件超过 PHP upload_max_filesize 限制。',
            UPLOAD_ERR_FORM_SIZE  => '文件超过表单大小限制。',
            UPLOAD_ERR_PARTIAL    => '文件只上传了一部分，请重试。',
            UPLOAD_ERR_NO_FILE    => '没有选择文件。',
            UPLOAD_ERR_NO_TMP_DIR => '服务器缺少临时目录。',
            UPLOAD_ERR_CANT_WRITE => '服务器写入失败。',
        ];
        throw new RuntimeException($messages[$file['error']] ?? ('上传失败，错误码 ' . $file['error']));
    }

    $ext = sleek_publish_ext((string) $file['name']);
    $imageExt = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];
    $videoExt = ['mp4', 'webm', 'm4v', 'mov'];
    $mime = strtolower((string) ($file['type'] ?? ''));

    // 语音优先判断：录音上传多为 webm/mp4 容器，靠 MIME 与扩展名区分。
    $audioMime = strpos($mime, 'audio/') === 0;
    $audioSolidExt = ['mp3', 'm4a', 'aac', 'wav', 'ogg', 'oga', 'opus', 'amr', 'caf', 'weba', '3gp'];
    if ($audioMime || in_array($ext, $audioSolidExt, true)) {
        return [
            'url' => sleek_publish_audio_file($file),
            'type' => 'audio',
            'storage' => 'local',
        ];
    }

    if (in_array($ext, $imageExt, true)) {
        if (class_exists('\TypechoPlugin\LskyProUpload\Plugin')) {
            try {
                $method = new ReflectionMethod(
                    '\TypechoPlugin\LskyProUpload\Plugin',
                    '_uploadImg'
                );
                $method->setAccessible(true);
                $result = $method->invoke(null, $file, $ext);
                if (is_array($result) && !empty($result['path'])) {
                    return [
                        'url' => (string) $result['path'],
                        'type' => 'image',
                        'storage' => 'lsky',
                    ];
                }
            } catch (Throwable $e) {
                // 图床失败时落到本地，避免发布流程被第三方图床完全阻塞。
                error_log('sleek publish lsky fail: ' . $e->getMessage());
            }
        }

        return [
            'url' => sleek_publish_local_file($file, 'image', $ext),
            'type' => 'image',
            'storage' => 'local',
        ];
    }

    if (in_array($ext, $videoExt, true)) {
        $maxVideo = 64 * 1024 * 1024;
        if (($file['size'] ?? 0) > $maxVideo) {
            throw new RuntimeException('当前视频上限为 64MB，更大的视频请使用外链。');
        }

        return [
            'url' => sleek_publish_local_file($file, 'video', $ext),
            'type' => 'video',
            'storage' => 'local',
        ];
    }

    throw new RuntimeException('仅支持 JPG/PNG/GIF/WebP 图片或 MP4/WebM/MOV 视频。');
}

function sleek_publish_clean_url(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }

    if (strpos($url, '/') === 0 && strpos($url, '//') !== 0) {
        return $url;
    }

    if (!preg_match('#^https?://#i', $url)) {
        throw new RuntimeException('媒体链接必须以 http:// 或 https:// 开头。');
    }

    return $url;
}

function sleek_publish_is_image_url(string $url): bool
{
    $url = trim($url);
    if ($url === '') {
        return false;
    }
    $extPattern = '~\.(?:jpe?g|png|gif|webp|bmp|avif)(?:[?#&/]|$)~i';
    if (preg_match($extPattern, $url)) {
        return true;
    }
    $decoded = rawurldecode($url);
    if ($decoded !== $url && preg_match($extPattern, $decoded)) {
        return true;
    }
    $parts = parse_url($url);
    if (!is_array($parts)) {
        return false;
    }
    $path = isset($parts['path']) ? (string) $parts['path'] : '';
    if (preg_match('~\.(?:jpe?g|png|gif|webp|bmp|avif)$~i', $path)) {
        return true;
    }
    if (!empty($parts['query'])) {
        parse_str((string) $parts['query'], $query);
        $fmt = strtolower((string) ($query['wx_fmt'] ?? $query['format'] ?? ''));
        if (in_array($fmt, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'avif'], true)) {
            return true;
        }
        foreach (['url', 'src', 'image', 'img', 'file', 'pic', 'imgurl', 'imageurl'] as $key) {
            if (isset($query[$key]) && is_string($query[$key])
                && preg_match('~\.(?:jpe?g|png|gif|webp|bmp|avif)(?:[?#&/]|$)~i', $query[$key])) {
                return true;
            }
        }
    }
    return false;
}

function sleek_publish_direct_video(string $url): bool
{
    return (bool) preg_match('#\.(mp4|webm|m4v|mov)(?:[?#].*)?$#i', $url);
}

function sleek_publish_make_title(string $text, bool $hasImage, bool $hasVideo, bool $hasLive = false, bool $hasAudio = false): string
{
    $first = '';
    foreach (preg_split('/\r?\n/', $text) ?: [] as $line) {
        $line = trim($line);
        if ($line !== '') {
            $first = $line;
            break;
        }
    }

    $first = preg_replace('/!\[[^\]]*\]\([^)]*\)/', '', $first);
    $first = trim(preg_replace('/[#*`>_~\[\]]/', '', (string) $first));

    if ($first !== '') {
        return function_exists('mb_substr') ? mb_substr($first, 0, 30, 'UTF-8') : substr($first, 0, 30);
    }

    if ($hasLive) {
        return '实况动态';
    }
    if ($hasVideo) {
        return '视频动态 ' . date('m-d H:i');
    }
    if ($hasAudio) {
        return '语音动态 ' . date('m-d H:i');
    }
    if ($hasImage) {
        return '图片动态 ' . date('m-d H:i');
    }

    return '说说 ' . date('m-d H:i');
}

function sleek_publish_source_from_ua(): string
{
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua === '') {
        return '';
    }
    if (stripos($ua, 'MicroMessenger') !== false) {
        return 'wechat';
    }
    if (preg_match('/Android|iPhone|iPad|iPod|Mobile|HarmonyOS|OpenHarmony|Windows Phone/i', $ua)) {
        return 'mobile';
    }
    return '';
}

function sleek_publish_daily_category_mid(\Typecho\Db $db): int
{
    static $mid = null;
    if ($mid !== null) {
        return $mid;
    }
    $mid = 0;
    try {
        $row = $db->fetchRow(
            $db->select('mid')
                ->from('table.metas')
                ->where('type = ?', 'category')
                ->where('slug = ?', 'dayday')
                ->limit(1)
        );
        if (!$row) {
            $row = $db->fetchRow(
                $db->select('mid')
                    ->from('table.metas')
                    ->where('type = ?', 'category')
                    ->where('name = ?', '日常')
                    ->limit(1)
            );
        }
        if ($row && !empty($row['mid'])) {
            $mid = (int) $row['mid'];
        }
    } catch (Throwable $e) {
        $mid = 0;
    }
    return $mid;
}

function sleek_publish_assign_daily_category(\Typecho\Db $db, int $cid): void
{
    if ($cid < 1) {
        return;
    }
    $mid = sleek_publish_daily_category_mid($db);
    if ($mid < 1) {
        return;
    }
    $exists = $db->fetchRow(
        $db->select('cid')
            ->from('table.relationships')
            ->where('cid = ?', $cid)
            ->where('mid = ?', $mid)
            ->limit(1)
    );
    if ($exists) {
        return;
    }
    $meta = $db->fetchRow(
        $db->select('mid', 'count')
            ->from('table.metas')
            ->where('mid = ?', $mid)
            ->where('type = ?', 'category')
            ->limit(1)
    );
    if (!$meta) {
        return;
    }
    $db->query($db->insert('table.relationships')->rows([
        'cid' => $cid,
        'mid' => $mid,
    ]));
    $db->query($db->update('table.metas')
        ->rows(['count' => (int) $meta['count'] + 1])
        ->where('mid = ?', $mid));
}

function sleek_publish_save(\Widget\User $user, \Typecho\Db $db): array
{
    $title = trim((string) ($_POST['title'] ?? ''));
    $text = trim((string) ($_POST['text'] ?? ''));
    $video = sleek_publish_clean_url((string) ($_POST['video'] ?? ''));

    $images = json_decode((string) ($_POST['images'] ?? '[]'), true);
    if (!is_array($images)) {
        $images = [];
    }

    $cleanImages = [];
    foreach ($images as $image) {
        if (is_string($image)) {
            $cleanImages[] = sleek_publish_clean_url($image);
        }
    }
    $cleanImages = array_values(array_filter($cleanImages));

    // 手动填写的图片链接若被旧逻辑误判进 video（如网易号图片代理 URL），保存时纠正为图片。
    if ($video !== '' && sleek_publish_is_image_url($video)) {
        if (!in_array($video, $cleanImages, true)) {
            $cleanImages[] = $video;
        }
        $video = '';
    }

    $cleanLives = [];
    $livePhotosRaw = json_decode((string) ($_POST['live_photos'] ?? '[]'), true);
    if (is_array($livePhotosRaw)) {
        foreach ($livePhotosRaw as $item) {
            if (!is_array($item)) {
                continue;
            }
            $liveImage = isset($item['image']) && is_string($item['image'])
                ? sleek_publish_clean_url($item['image'])
                : '';
            $liveVideo = isset($item['video']) && is_string($item['video'])
                ? sleek_publish_clean_url($item['video'])
                : '';
            if ($liveImage === '' && $liveVideo === '') {
                continue;
            }
            if ($liveImage === '' || $liveVideo === '') {
                throw new RuntimeException('每张实况图都需要同时包含封面照片和动态短片。');
            }
            $cleanLives[] = ['image' => $liveImage, 'video' => $liveVideo];
            if (count($cleanLives) >= 9) {
                break;
            }
        }
    }

    // 兼容旧版前端只传单个 live_photo 的情况
    if (!$cleanLives) {
        $liveRaw = json_decode((string) ($_POST['live_photo'] ?? '{}'), true);
        if (is_array($liveRaw)) {
            $liveImage = isset($liveRaw['image']) && is_string($liveRaw['image'])
                ? sleek_publish_clean_url($liveRaw['image'])
                : '';
            $liveVideo = isset($liveRaw['video']) && is_string($liveRaw['video'])
                ? sleek_publish_clean_url($liveRaw['video'])
                : '';
            if (($liveImage === '') !== ($liveVideo === '')) {
                throw new RuntimeException('实况图需要同时包含封面照片和动态短片。');
            }
            if ($liveImage !== '' && $liveVideo !== '') {
                $cleanLives[] = ['image' => $liveImage, 'video' => $liveVideo];
            }
        }
    }
    $hasLive = !empty($cleanLives);

    if ($text === '' && !$cleanImages && $video === '' && !$hasLive) {
        throw new RuntimeException('写点内容，或添加图片 / 视频 / 实况图后再发布。');
    }

    $titleSource = $text;
    $wxFirst = null;
    $wxOnlyUrl = false;
    if ($text !== '' && strpos($text, 'mp.weixin.qq.com/s') !== false) {
        if (!class_exists('\\Wxp')) {
            $wxLib = rtrim(__TYPECHO_ROOT_DIR__, '/') . '/usr/plugins/WeChatPublish/lib.php';
            if (is_file($wxLib)) {
                require_once $wxLib;
            }
        }
        if (class_exists('\\Wxp')) {
            $wxResult = \Wxp::transformWechatUrls($text);
            if (!empty($wxResult['changed'])) {
                $text = (string) $wxResult['content'];
                $wxFirst = isset($wxResult['first']) ? $wxResult['first'] : null;
                $wxOnlyUrl = !empty($wxResult['only_url']);
            }
        }
    }

    $now = time();
    $content = "<!--markdown-->\n";

    if ($text !== '') {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        // 保留说说中的单换行。
        $text = preg_replace('/(?<!\n)\n(?!\n)/', "  \n", $text);
        $content .= trim($text) . "\n";
    }

    foreach ($cleanImages as $url) {
        $content .= "\n\n![](" . $url . ")";
    }

    foreach ($cleanLives as $cleanLive) {
        $content .= "\n\n" . sleek_publish_live_block($cleanLive['image'], $cleanLive['video']);
    }

    if ($video !== '') {
        if (sleek_publish_direct_video($video)) {
            $content .= "\n\n<video src=\"" . htmlspecialchars($video, ENT_QUOTES, 'UTF-8')
                . "\" controls playsinline preload=\"metadata\"></video>";
        } else {
            // B站等页面链接交给对应解析插件处理。
            $content .= "\n\n" . $video;
        }
    }

    if ($title === '') {
        if ($wxFirst && $wxOnlyUrl && !empty($wxFirst['title'])) {
            $title = (string) $wxFirst['title'];
        } else {
            $title = sleek_publish_make_title($titleSource, (bool) $cleanImages, $video !== '', $hasLive);
        }
    }

    $slug = 'post-' . date('YmdHis') . '-' . substr(bin2hex(random_bytes(3)), 0, 6);

    $rows = [
        'title'        => function_exists('mb_substr') ? mb_substr($title, 0, 150, 'UTF-8') : substr($title, 0, 150),
        'slug'         => $slug,
        'created'      => $now,
        'modified'     => $now,
        'text'         => $content,
        'order'        => 0,
        'authorId'     => (int) $user->uid,
        'template'     => null,
        'type'         => 'post',
        'status'       => 'publish',
        'password'     => null,
        'commentsNum'  => 0,
        'allowComment' => '1',
        'allowPing'    => '1',
        'allowFeed'    => '1',
        'parent'       => 0,
        'views'        => 0,
        'agree'        => 0,
        'postType'     => 'post',
        'likes'        => 0,
    ];

    $cid = $db->query($db->insert('table.contents')->rows($rows));
    if (!$cid) {
        throw new RuntimeException('文章写入数据库失败。');
    }

    try {
        sleek_publish_assign_daily_category($db, (int) $cid);
    } catch (Throwable $e) {
        error_log('sleek publish category fail: ' . $e->getMessage());
    }

    $source = sleek_publish_source_from_ua();
    if ($source !== '') {
        try {
            $db->query($db->insert('table.fields')->rows([
                'cid' => (int) $cid,
                'name' => 'sleek_source',
                'type' => 'str',
                'str_value' => $source,
                'int_value' => 0,
                'float_value' => 0,
            ]));
        } catch (Throwable $e) {
            error_log('sleek publish source fail: ' . $e->getMessage());
        }
    }

    $permalink = rtrim(\Widget\Options::alloc()->siteUrl, '/') . '/archives/' . $slug . '.html';

    return ['cid' => (int) $cid, 'url' => $permalink, 'slug' => $slug];
}

function sleek_publish_chunk_root(): string
{
    return rtrim(__TYPECHO_ROOT_DIR__, '/') . '/usr/uploads/.chunks';
}

function sleek_publish_cleanup_chunks(): void
{
    $base = sleek_publish_chunk_root();
    if (!is_dir($base)) {
        return;
    }
    $handle = @opendir($base);
    if (!$handle) {
        return;
    }
    while (($entry = readdir($handle)) !== false) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $dir = $base . '/' . $entry;
        if (!is_dir($dir)) {
            if (substr($entry, -12) === '.result.json' && @filemtime($dir) < time() - 86400) {
                @unlink($dir);
            }
            continue;
        }
        if (@filemtime($dir) > time() - 86400) {
            continue;
        }
        foreach ((array) @glob($dir . '/*') as $part) {
            if (is_file($part)) {
                @unlink($part);
            }
        }
        @rmdir($dir);
    }
    closedir($handle);
}

function sleek_publish_stream_copy($in, $out, int $start, int $length): bool
{
    if ($length <= 0 || fseek($in, $start) !== 0) {
        return false;
    }
    $left = $length;
    while ($left > 0 && !feof($in)) {
        $chunk = fread($in, (int) min(262144, $left));
        if ($chunk === false || $chunk === '') {
            break;
        }
        $written = fwrite($out, $chunk);
        if ($written === false || $written !== strlen($chunk)) {
            return false;
        }
        $left -= strlen($chunk);
    }
    return $left === 0;
}

/**
 * 安卓动态照片（Motion Photo）拆分：
 * JPEG 末尾追加了 MP4（ftyp box）。从 JPEG 中定位 MP4 起点，再向前找主图 EOI，
 * 拆成完整 JPEG 与 MP4 临时文件；不是动态照片时返回 null。
 *
 * @return array{image:string,video:string}|null
 */
function sleek_publish_motion_extract(string $path): ?array
{
    $size = @filesize($path);
    if ($size === false || $size < 100) {
        return null;
    }
    $fh = @fopen($path, 'rb');
    if (!$fh) {
        return null;
    }

    $ok = false;
    $imageTmp = '';
    $videoTmp = '';
    try {
        $head = fread($fh, 2);
        if ($head !== "\xFF\xD8") {
            return null;
        }

        $known = [
            'isom' => 1, 'iso2' => 1, 'mp41' => 1, 'mp42' => 1, 'avc1' => 1,
            'M4V ' => 1, 'qt  ' => 1, 'heic' => 1, 'mif1' => 1, 'mp71' => 1,
            'msnv' => 1, '3gp4' => 1, '3gp5' => 1, 'dash' => 1,
        ];
        $chunkSize = 1024 * 1024;
        $overlap = 16;
        $base = 0;
        $ftypPos = -1;
        $fallback = -1;

        while ($base < $size && $ftypPos < 0) {
            if (fseek($fh, $base) !== 0) {
                break;
            }
            $data = fread($fh, (int) min($chunkSize + $overlap, $size - $base));
            if ($data === false || $data === '') {
                break;
            }
            $search = 0;
            while (($p = strpos($data, 'ftyp', $search)) !== false) {
                $abs = $base + $p;
                $boxStart = $abs - 4;
                if ($boxStart >= 2 && $boxStart + 8 <= $size) {
                    if (fseek($fh, $boxStart) === 0) {
                        $sz = fread($fh, 4);
                        $brand = '';
                        if (fseek($fh, $abs + 4) === 0) {
                            $brand = fread($fh, 4);
                        }
                        $boxSize = 0;
                        if (strlen($sz) === 4) {
                            $arr = unpack('Nsize', $sz);
                            $boxSize = isset($arr['size']) ? (int) $arr['size'] : 0;
                        }
                        if ($boxSize >= 8 && $boxStart + $boxSize <= $size + 1024 && strlen($brand) === 4) {
                            if (isset($known[$brand])) {
                                $ftypPos = $abs;
                                break;
                            }
                            if ($fallback < 0) {
                                $fallback = $abs;
                            }
                        }
                    }
                }
                $search = $p + 4;
            }
            $base += $chunkSize;
        }
        if ($ftypPos < 0) {
            $ftypPos = $fallback;
        }
        if ($ftypPos < 0) {
            return null;
        }

        $boxStart = $ftypPos - 4;
        if ($boxStart < 4) {
            return null;
        }

        // 从 MP4 起点向前找最后一个 JPEG EOI，取完整主图（避免 EXIF 缩略图的 EOI 截断）
        $endByte = $boxStart - 1;
        $eoiPos = -1;
        $block = 262144;
        while ($endByte >= 2) {
            $start = max(0, $endByte - $block + 1);
            if (fseek($fh, $start) !== 0) {
                break;
            }
            $data = fread($fh, $endByte - $start + 1);
            if ($data === false || $data === '') {
                break;
            }
            $p = strrpos($data, "\xFF\xD9");
            if ($p !== false) {
                $abs = $start + $p;
                if ($abs >= 2) {
                    $eoiPos = $abs;
                    break;
                }
            }
            if ($start <= 0) {
                break;
            }
            // 保留 1 字节重叠，防止 EOI 跨块边界
            $endByte = $start;
        }
        if ($eoiPos < 2) {
            return null;
        }

        $imageEnd = $eoiPos + 2;
        if ($boxStart < $imageEnd) {
            return null;
        }
        $videoLen = $size - $boxStart;
        if ($videoLen < 16) {
            return null;
        }

        $imageTmp = tempnam(sys_get_temp_dir(), 'sleek_live_img_');
        $videoTmp = tempnam(sys_get_temp_dir(), 'sleek_live_vid_');
        if (!$imageTmp || !$videoTmp) {
            return null;
        }
        $outImg = @fopen($imageTmp, 'wb');
        $outVid = @fopen($videoTmp, 'wb');
        if (!$outImg || !$outVid) {
            if ($outImg) {
                fclose($outImg);
            }
            if ($outVid) {
                fclose($outVid);
            }
            return null;
        }
        $okImg = sleek_publish_stream_copy($fh, $outImg, 0, $imageEnd);
        $okVid = sleek_publish_stream_copy($fh, $outVid, $boxStart, $videoLen);
        fclose($outImg);
        fclose($outVid);
        if (!$okImg || !$okVid) {
            return null;
        }

        $vfh = @fopen($videoTmp, 'rb');
        $vh = $vfh ? fread($vfh, 12) : '';
        if ($vfh) {
            fclose($vfh);
        }
        if (strlen($vh) < 12 || substr($vh, 4, 4) !== 'ftyp') {
            return null;
        }

        $ok = true;
        return ['image' => $imageTmp, 'video' => $videoTmp];
    } finally {
        fclose($fh);
        if (!$ok) {
            if ($imageTmp !== '') {
                @unlink($imageTmp);
            }
            if ($videoTmp !== '') {
                @unlink($videoTmp);
            }
        }
    }
}

function sleek_publish_store_image_path(string $path, string $name, string $ext): string
{
    $ext = strtolower($ext);
    $mimes = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    $mime = $mimes[$ext] ?? 'application/octet-stream';
    if ($ext === 'jpeg') {
        $ext = 'jpg';
    }

    if (class_exists('\TypechoPlugin\LskyProUpload\Plugin')) {
        try {
            $method = new ReflectionMethod('\TypechoPlugin\LskyProUpload\Plugin', '_uploadImg');
            $method->setAccessible(true);
            $result = $method->invoke(null, [
                'name' => $name,
                'tmp_name' => $path,
                'type' => $mime,
                'size' => (int) @filesize($path),
                'error' => 0,
            ], $ext);
            if (is_array($result) && !empty($result['path'])) {
                return (string) $result['path'];
            }
        } catch (Throwable $e) {
            error_log('sleek publish motion lsky fail: ' . $e->getMessage());
        }
    }

    $relDir = 'usr/uploads/image/' . date('Y') . '/' . date('m');
    $absDir = rtrim(__TYPECHO_ROOT_DIR__, '/') . '/' . $relDir;
    if (!is_dir($absDir) && !@mkdir($absDir, 0755, true) && !is_dir($absDir)) {
        throw new RuntimeException('上传目录创建失败：' . $relDir);
    }
    $fileName = date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $absPath = $absDir . '/' . $fileName;
    if (!@copy($path, $absPath)) {
        throw new RuntimeException('图片保存失败，请检查 uploads 目录权限。');
    }
    @chmod($absPath, 0644);
    return rtrim(\Widget\Options::alloc()->siteUrl, '/') . '/' . $relDir . '/' . $fileName;
}

function sleek_publish_store_video_path(string $path, string $ext): string
{
    $ext = strtolower($ext);
    if (!in_array($ext, ['mp4', 'webm', 'm4v', 'mov'], true)) {
        $ext = 'mp4';
    }
    $relDir = 'usr/uploads/video/' . date('Y') . '/' . date('m');
    $absDir = rtrim(__TYPECHO_ROOT_DIR__, '/') . '/' . $relDir;
    if (!is_dir($absDir) && !@mkdir($absDir, 0755, true) && !is_dir($absDir)) {
        throw new RuntimeException('上传目录创建失败：' . $relDir);
    }
    $fileName = date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $absPath = $absDir . '/' . $fileName;
    if (!@copy($path, $absPath)) {
        throw new RuntimeException('短片保存失败，请检查 uploads 目录权限。');
    }
    @chmod($absPath, 0644);
    return rtrim(\Widget\Options::alloc()->siteUrl, '/') . '/' . $relDir . '/' . $fileName;
}

/**
 * 处理上传的单个动态照片：能拆出内嵌短片则返回实况图，否则降级为普通图片。
 *
 * @return array{is_live:bool,image:string,video:string}
 */
function sleek_publish_motion_result(string $path, string $origName, string $ext): array
{
    $ext = strtolower($ext);
    $base = pathinfo($origName, PATHINFO_FILENAME);
    $base = trim(preg_replace('/[^\w\-\x{4e00}-\x{9fa5}]+/u', '-', $base));
    if ($base === '') {
        $base = 'live-' . date('YmdHis');
    }

    if (in_array($ext, ['jpg', 'jpeg'], true)) {
        $extracted = sleek_publish_motion_extract($path);
        if ($extracted !== null) {
            try {
                $image = sleek_publish_store_image_path($extracted['image'], $base . '.jpg', 'jpg');
                $video = sleek_publish_store_video_path($extracted['video'], 'mp4');
                return ['is_live' => true, 'image' => $image, 'video' => $video];
            } finally {
                @unlink($extracted['image']);
                @unlink($extracted['video']);
            }
        }
    }

    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        $ext = 'jpg';
    }
    $image = sleek_publish_store_image_path($path, $base . '.' . $ext, $ext);
    return ['is_live' => false, 'image' => $image, 'video' => ''];
}

/**
 * 短片分片上传：每片约 512KB，最后一片到达后顺序合并，降低慢网络下单请求中断的概率。
 */
function sleek_publish_rm_chunk_dir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    foreach ((array) @glob($dir . '/*') as $part) {
        if (is_file($part)) {
            @unlink($part);
        }
    }
    @rmdir($dir);
}

function sleek_publish_chunk_cache_result(string $id, array $result): void
{
    $file = sleek_publish_chunk_root() . '/' . $id . '.result.json';
    @file_put_contents($file, json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    @touch($file);
}

function sleek_publish_upload_chunk(): array
{
    @ignore_user_abort(true);
    @set_time_limit(120);
    $id = (string) ($_POST['upload_id'] ?? '');
    if (!preg_match('/^[a-f0-9]{16,48}$/', $id)) {
        throw new RuntimeException('上传会话无效，请重新选择文件。');
    }

    $purpose = (string) ($_POST['purpose'] ?? '');
    if ($purpose !== '' && $purpose !== 'motion') {
        throw new RuntimeException('上传参数不正确。');
    }
    $isMotion = ($purpose === 'motion');
    $label = $isMotion ? '动态照片' : '短片';

    $chunks = (int) ($_POST['chunks'] ?? 0);
    $index = (int) ($_POST['index'] ?? -1);
    if ($chunks < 1 || $chunks > 400 || $index < 0 || $index >= $chunks) {
        throw new RuntimeException($label . '分片参数不正确。');
    }

    // 最后一片的响应可能因网络波动丢失；若服务端已完成合并，重发同一片时直接返回已存结果。
    $resultFile = sleek_publish_chunk_root() . '/' . $id . '.result.json';
    if ($index === $chunks - 1 && is_file($resultFile)) {
        $cached = json_decode((string) @file_get_contents($resultFile), true);
        if (is_array($cached) && (isset($cached['url']) || isset($cached['image']))) {
            return $cached;
        }
    }

    $name = (string) ($_POST['name'] ?? '');
    $ext = sleek_publish_ext($name);
    $imageExt = ['jpg', 'jpeg', 'png', 'webp'];
    $videoExt = ['mp4', 'webm', 'm4v', 'mov'];
    $allowed = $isMotion ? $imageExt : $videoExt;
    if (!in_array($ext, $allowed, true)) {
        throw new RuntimeException($isMotion ? '动态照片支持 JPG / PNG / WebP。' : '短片仅支持 MP4 / WebM / MOV。');
    }

    if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
        throw new RuntimeException('没有收到' . $label . '分片，请重试。');
    }
    $err = (int) ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE   => $label . '分片超过服务器限制。',
            UPLOAD_ERR_FORM_SIZE  => $label . '分片超过表单限制。',
            UPLOAD_ERR_PARTIAL    => $label . '分片只收到一部分，请重试。',
            UPLOAD_ERR_NO_FILE    => '没有收到' . $label . '分片，请重试。',
            UPLOAD_ERR_NO_TMP_DIR => '服务器缺少临时目录。',
            UPLOAD_ERR_CANT_WRITE => '服务器写入失败。',
        ];
        throw new RuntimeException($messages[$err] ?? ($label . '分片上传失败，错误码 ' . $err));
    }
    if ((int) ($_FILES['file']['size'] ?? 0) > 4 * 1024 * 1024) {
        throw new RuntimeException($label . '分片过大，请重试。');
    }

    $dir = sleek_publish_chunk_root() . '/' . $id;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('上传缓存目录创建失败，请检查 uploads 目录权限。');
    }

    $partPath = $dir . '/' . sprintf('%04d', $index) . '.part';
    if (!@move_uploaded_file((string) $_FILES['file']['tmp_name'], $partPath)) {
        throw new RuntimeException($label . '分片保存失败，请重试。');
    }
    @touch($dir);

    if ($index < $chunks - 1) {
        return ['received' => $index];
    }

    $totalBytes = 0;
    for ($i = 0; $i < $chunks; $i++) {
        $current = $dir . '/' . sprintf('%04d', $i) . '.part';
        if (!is_file($current)) {
            throw new RuntimeException($label . '分片不完整，请重新上传。');
        }
        $totalBytes += (int) filesize($current);
    }
    if ($totalBytes > 64 * 1024 * 1024) {
        sleek_publish_rm_chunk_dir($dir);
        throw new RuntimeException($isMotion ? '动态照片超过 64MB，请换一张再试。' : '短片超过 64MB，请压缩后再上传。');
    }

    if ($isMotion) {
        $merged = $dir . '/motion.' . $ext;
        $out = @fopen($merged, 'wb');
        if (!$out) {
            sleek_publish_rm_chunk_dir($dir);
            throw new RuntimeException('动态照片合并失败，请重试。');
        }
        $ok = true;
        for ($i = 0; $i < $chunks; $i++) {
            $current = $dir . '/' . sprintf('%04d', $i) . '.part';
            $in = @fopen($current, 'rb');
            if (!$in) {
                $ok = false;
                break;
            }
            $copied = @stream_copy_to_stream($in, $out);
            fclose($in);
            if ($copied === false) {
                $ok = false;
                break;
            }
            @unlink($current);
        }
        fclose($out);
        if (!$ok || !is_file($merged) || filesize($merged) < 1) {
            sleek_publish_rm_chunk_dir($dir);
            throw new RuntimeException('动态照片合并失败，请重试。');
        }
        try {
            $result = sleek_publish_motion_result($merged, $name, $ext);
            $payload = [
                'is_live' => !empty($result['is_live']),
                'image' => (string) $result['image'],
                'video' => (string) $result['video'],
                'type' => 'motion',
            ];
            sleek_publish_chunk_cache_result($id, $payload);
            return $payload;
        } finally {
            sleek_publish_rm_chunk_dir($dir);
        }
    }

    $relDir = 'usr/uploads/video/' . date('Y') . '/' . date('m');
    $absDir = rtrim(__TYPECHO_ROOT_DIR__, '/') . '/' . $relDir;
    if (!is_dir($absDir) && !@mkdir($absDir, 0755, true) && !is_dir($absDir)) {
        throw new RuntimeException('上传目录创建失败：' . $relDir);
    }

    $fileName = date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $absPath = $absDir . '/' . $fileName;
    $out = @fopen($absPath, 'wb');
    if (!$out) {
        throw new RuntimeException('短片写入失败，请检查 uploads 目录权限。');
    }

    $ok = true;
    for ($i = 0; $i < $chunks; $i++) {
        $current = $dir . '/' . sprintf('%04d', $i) . '.part';
        $in = @fopen($current, 'rb');
        if (!$in) {
            $ok = false;
            break;
        }
        $copied = @stream_copy_to_stream($in, $out);
        fclose($in);
        if ($copied === false) {
            $ok = false;
            break;
        }
        @unlink($current);
    }
    fclose($out);

    if (!$ok || !is_file($absPath) || filesize($absPath) < 1) {
        @unlink($absPath);
        throw new RuntimeException('短片合并失败，请重试。');
    }
    $payload = [
        'url' => rtrim(\Widget\Options::alloc()->siteUrl, '/') . '/' . $relDir . '/' . $fileName,
        'type' => 'video',
        'storage' => 'local',
    ];
    sleek_publish_chunk_cache_result($id, $payload);
    @chmod($absPath, 0644);
    @rmdir($dir);

    return $payload;
}

function sleek_publish_endpoint(): void
{
    if (!isset($_GET['sleek_publish'])) {
        return;
    }

    $action = (string) $_GET['sleek_publish'];
    if (!in_array($action, ['upload', 'upload_chunk', 'save'], true)) {
        return;
    }

    try {
        sleek_publish_guard((string) ($_POST['_'] ?? ''));

        if ($action === 'upload') {
            if (!isset($_FILES['file'])) {
                $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
                $postMax = ini_get('post_max_size');
                throw new RuntimeException(
                    '没有收到文件' . ($length > 0 ? '（请求体 ' . round($length / 1048576, 1) . 'MB，可能超过 post_max_size=' . $postMax . '）' : '') . '。'
                );
            }

            sleek_publish_cleanup_chunks();
            $result = sleek_publish_upload($_FILES['file']);
            sleek_publish_json(['ok' => true] + $result);
        }

        if ($action === 'upload_chunk') {
            sleek_publish_cleanup_chunks();
            $result = sleek_publish_upload_chunk();
            sleek_publish_json(['ok' => true] + $result);
        }

        $db = \Typecho\Db::get();
        $user = \Widget\User::alloc();
        $result = sleek_publish_save($user, $db);
        sleek_publish_json(['ok' => true] + $result);
    } catch (Throwable $e) {
        $code = in_array($e->getCode(), [403, 419, 422], true) ? $e->getCode() : 400;
        sleek_publish_json(['ok' => false, 'message' => $e->getMessage()], $code);
    }
}

sleek_publish_endpoint();
