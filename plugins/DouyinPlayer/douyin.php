<?php
/**
 * 抖音卡片后端：解析 / 代理
 *
 * action=parse   解析抖音链接，返回 {url,cover,title,author,avatar,like}
 * action=proxy   转发抖音 CDN 视频流（带 Referer、支持 Range），仅在直连被拒时使用
 *
 * 直接访问，不依赖 Typecho 运行时；配置由 Plugin.php 写入 settings.php。
 */

$settingsFile = __DIR__ . '/settings.php';
$settings = is_file($settingsFile) ? (array) include $settingsFile : array();

/* 解析接口：settings 里可以写多个（换行 / 逗号 / 竖线分隔），按顺序尝试，第一个成功的就用 */
$API_LIST = isset($settings['api']) ? (string) $settings['api'] : '';

if (trim($API_LIST) === '') {
    $API_LIST = "https://api.xingzhige.com/API/douyin/?url=\nhttps://api.bugpk.com/api/short_videos?url=";
}

$APIS = array_values(array_filter(array_map('trim', preg_split('/[\r\n,|]+/', $API_LIST))));
$TTL = isset($settings['ttl']) ? max(300, (int) $settings['ttl']) : 7200;

$action = isset($_GET['action']) ? (string) $_GET['action'] : '';

function dy_json($data, $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function dy_cache_dir()
{
    $dir = __DIR__ . '/cache';

    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    return $dir;
}

function dy_http($url, $headers = array(), $timeout = 15)
{
    if (!function_exists('curl_init')) {
        return array(0, '', '');
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_ENCODING => 'gzip, deflate',
        CURLOPT_HTTPHEADER => $headers,
    ));
    $body = curl_exec($ch);
    $final = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return array($code, is_string($body) ? $body : '', $final);
}

function dy_doh_ips($host)
{
    static $memo = array();

    $host = strtolower(trim((string) $host));
    if ($host === '') {
        return array();
    }
    if (isset($memo[$host])) {
        return $memo[$host];
    }

    $ips = array();
    /* 带国内 EDNS 客户端子网，避免服务器默认/DoH 按海外位置把域名解析到不可达节点 */
    /* 注意：ECS 里的斜杠保持字面量，编码成 %2F 时部分 DoH 会忽略 ECS 并返回海外 IP */
    $ecs = '116.228.0.0/16';
    $ecs2 = '61.170.77.0/24';
    $endpoints = array(
        'https://doh.pub/dns-query?name=' . rawurlencode($host) . '&type=A&edns_client_subnet=' . $ecs,
        'https://223.5.5.5/resolve?name=' . rawurlencode($host) . '&type=A&edns_client_subnet=' . $ecs,
        'https://doh.pub/dns-query?name=' . rawurlencode($host) . '&type=A&edns_client_subnet=' . $ecs2,
        'https://doh.pub/dns-query?name=' . rawurlencode($host) . '&type=A',
    );

    foreach ($endpoints as $ep) {
        if (!function_exists('curl_init')) {
            break;
        }

        $ch = curl_init($ep);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 6,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_HTTPHEADER => array(
                'Accept: application/dns-json',
                'User-Agent: Mozilla/5.0',
            ),
        ));
        $raw = curl_exec($ch);
        curl_close($ch);

        $j = json_decode((string) $raw, true);
        if (is_array($j) && !empty($j['Answer']) && is_array($j['Answer'])) {
            foreach ($j['Answer'] as $ans) {
                $type = isset($ans['type']) ? (int) $ans['type'] : 0;
                $data = isset($ans['data']) ? (string) $ans['data'] : '';
                if ($type === 1 && filter_var($data, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    $ips[] = $data;
                }
            }
        }

        if (!empty($ips)) {
            break;
        }
    }

    /* 最后的兜底：已知可用的大陆节点 IP（DoH 异常时尽量不让视频直接失效） */
    $fallbacks = array(
        'v.douyin.com' => array('61.170.77.130', '180.163.145.34'),
        'www.iesdouyin.com' => array('61.170.77.130', '180.163.145.36'),
        'aweme.snssdk.com' => array('61.170.77.132', '61.170.77.130'),
        'api-play-hl.amemv.com' => array('180.101.197.51', '180.97.172.226'),
    );

    if (isset($fallbacks[$host])) {
        $ips = array_merge($ips, $fallbacks[$host]);
    }

    $memo[$host] = array_values(array_unique($ips));

    return $memo[$host];
}

/**
 * 抓取抖音页面：用国内 DoH 解析出的 IP 逐个尝试，并手动跟随跳转。
 * 有些服务器默认 DNS 把 v.douyin.com / iesdouyin.com 解析到不可达的海外节点，
 * 这里直接按大陆节点 IP 连接；全部失败时再退回系统默认 DNS 兜底。
 */
function dy_fetch_resolved($url, $headers = array(), $timeout = 15, $maxRedirects = 5)
{
    $current = $url;
    $lastError = '';

    for ($hop = 0; $hop <= $maxRedirects; $hop++) {
        $parts = parse_url($current);

        if (!is_array($parts) || empty($parts['host'])) {
            return array(0, '', $current, '链接格式异常');
        }

        $scheme = isset($parts['scheme']) ? strtolower((string) $parts['scheme']) : 'https';
        $host = strtolower((string) $parts['host']);
        $port = isset($parts['port']) ? (int) $parts['port'] : ($scheme === 'https' ? 443 : 80);

        $candidates = array();

        if (preg_match('#(^|\.)(douyin\.com|iesdouyin\.com)$#', $host)) {
            $ips = dy_doh_ips($host);
            if (!empty($ips)) {
                $candidates = array_slice($ips, 0, 4);
            }
        }

        /* 默认 DNS 作为最后兜底 */
        $candidates[] = '';

        $body = '';
        $code = 0;
        $errno = 0;
        $redirect = '';

        foreach ($candidates as $ip) {
            $ch = curl_init($current);
            $opts = array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_MAXREDIRS => 0,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_ENCODING => 'gzip, deflate',
                CURLOPT_HTTPHEADER => $headers,
            );

            if ($ip !== '') {
                $opts[CURLOPT_RESOLVE] = array($host . ':' . $port . ':' . $ip);
            }

            curl_setopt_array($ch, $opts);
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $redirect = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
            $errno = curl_errno($ch);
            $err = curl_error($ch);
            curl_close($ch);

            if ($errno === 0 && $code > 0) {
                break;
            }

            $lastError = '连接 ' . $host . ' 失败' . ($err !== '' ? '：' . $err : '');
        }

        if ($errno !== 0 || $code <= 0) {
            return array($code, '', $current, $lastError !== '' ? $lastError : '请求失败');
        }

        if (in_array($code, array(301, 302, 303, 307, 308), true)) {
            if ($redirect === '') {
                return array($code, is_string($body) ? $body : '', $current, '跳转地址为空');
            }

            if (strpos($redirect, '//') === 0) {
                $redirect = $scheme . ':' . $redirect;
            } elseif (strpos($redirect, '/') === 0) {
                $defaultPort = $scheme === 'https' ? 443 : 80;
                $redirect = $scheme . '://' . $host . ($port !== $defaultPort ? ':' . $port : '') . $redirect;
            }

            $current = $redirect;
            continue;
        }

        return array($code, is_string($body) ? $body : '', $current, '');
    }

    return array(0, '', $current, '跳转次数过多');
}

/** 在页面里找到 marker 后面的第一个 JSON 对象（按花括号配对，兼容字符串里的括号） */
function dy_extract_json_after($html, $marker)
{
    $pos = strpos($html, $marker);
    if ($pos === false) {
        return '';
    }

    $start = strpos($html, '{', $pos + strlen($marker));
    if ($start === false) {
        return '';
    }

    $depth = 0;
    $inStr = false;
    $escaped = false;
    $len = strlen($html);

    for ($i = $start; $i < $len; $i++) {
        $c = $html[$i];

        if ($inStr) {
            if ($escaped) {
                $escaped = false;
            } elseif ($c === '\\') {
                $escaped = true;
            } elseif ($c === '"') {
                $inStr = false;
            }
            continue;
        }

        if ($c === '"') {
            $inStr = true;
        } elseif ($c === '{') {
            $depth++;
        } elseif ($c === '}') {
            $depth--;
            if ($depth === 0) {
                return substr($html, $start, $i - $start + 1);
            }
        }
    }

    return '';
}

/** 是否是长期有效的播放地址（aweme 按 video_id 跳转，不依赖短时签名） */
function dy_is_stable_url($url)
{
    $u = (string) $url;

    return (strpos($u, 'aweme.snssdk.com/aweme/v1/play') !== false || strpos($u, 'api-play-hl.amemv.com/aweme/v1/play') !== false)
        && strpos($u, 'video_id=') !== false;
}

/** 只接受抖音站内链接，避免被当成通用解析器 */
function dy_is_douyin($url)
{
    $host = strtolower((string) parse_url($url, PHP_URL_HOST));

    return (bool) preg_match('#(^|\.)(douyin\.com|iesdouyin\.com)$#', $host);
}

/** 只允许抖音系 CDN，防止被当开放代理 */
function dy_is_cdn($host)
{
    $host = strtolower($host);

    return (bool) preg_match('#douyinvod|douyinpic|douyinstatic|douyin|snssdk|bytecdn|byteimg|bytegoofy|pstatp|ixigua|zjcdn|aweme|amemv|byteoss|bytedance#', $host);
}

function dy_referer($host)
{
    return dy_is_cdn($host) ? 'https://www.douyin.com/' : '';
}

/** 从 video_backup 里挑兼容性最好的地址：h264 优先、720p 优先（移动端友好），跳过 hevc */
function dy_pick_url($inner)
{
    $fallback = isset($inner['url']) ? (string) $inner['url'] : '';
    $backups = isset($inner['video_backup']) && is_array($inner['video_backup']) ? $inner['video_backup'] : array();

    if (empty($backups)) {
        return $fallback;
    }

    $scoreMap = array('720p' => 50, '1080p' => 45, '576p' => 40, '480p' => 35, '360p' => 30);
    $best = '';
    $bestScore = -1;

    foreach ($backups as $v) {
        if (!is_array($v) || empty($v['url'])) {
            continue;
        }

        $codec = isset($v['codec']) ? strtolower((string) $v['codec']) : '';
        $label = isset($v['label']) ? strtolower((string) $v['label']) : '';
        $quality = isset($v['quality']) ? (string) $v['quality'] : '';

        if (strpos($codec, 'hevc') !== false || strpos($codec, 'h265') !== false || strpos($label, 'hevc') !== false) {
            continue; /* Safari 以外的浏览器解不了 */
        }

        $isH264 = strpos($codec, 'h264') !== false || strpos($label, 'h264') !== false;
        $score = isset($scoreMap[$quality]) ? $scoreMap[$quality] : 20;

        if ($isH264) {
            $score += 10;
        }

        if ($score > $bestScore) {
            $bestScore = $score;
            $best = (string) $v['url'];
        }
    }

    return $best !== '' ? $best : $fallback;
}

/** 把不同解析接口的返回统一成 {url,cover,title,author,avatar,like,duration,w,h} */
function dy_normalize($raw, $sourceUrl)
{
    if (!is_array($raw)) {
        return null;
    }

    /* 1) bugpk：{code:200, data:{data:{url, video_backup, title, author, extra.statistics.digg_count}}} */
    $inner = null;

    if (isset($raw['data']) && is_array($raw['data'])) {
        if (isset($raw['data']['data']) && is_array($raw['data']['data'])) {
            $inner = $raw['data']['data'];
        } elseif (isset($raw['data']['url']) || isset($raw['data']['video_backup'])) {
            $inner = $raw['data'];
        }
    }

    if (is_array($inner) && (isset($inner['url']) || !empty($inner['video_backup']))) {
        $url = dy_pick_url($inner);

        if ($url !== '') {
            $author = isset($inner['author']) ? $inner['author'] : array();
            $authorName = is_array($author) && isset($author['name']) ? (string) $author['name'] : (is_string($author) ? $author : '');
            $avatar = is_array($author) && isset($author['avatar']) ? (string) $author['avatar'] : '';

            $like = 0;
            if (isset($inner['extra']['statistics']['digg_count'])) {
                $like = (int) $inner['extra']['statistics']['digg_count'];
            } elseif (isset($inner['like'])) {
                $like = (int) $inner['like'];
            } elseif (isset($inner['statistics']['digg_count'])) {
                $like = (int) $inner['statistics']['digg_count'];
            }

            return array(
                'url' => $url,
                'cover' => isset($inner['cover']) ? (string) $inner['cover'] : '',
                'title' => isset($inner['title']) ? trim((string) $inner['title']) : '',
                'author' => $authorName,
                'avatar' => $avatar,
                'like' => $like,
                'duration' => isset($inner['duration']) ? (float) $inner['duration'] : 0,
                'w' => isset($inner['width']) ? (int) $inner['width'] : 0,
                'h' => isset($inner['height']) ? (int) $inner['height'] : 0,
                'sourceUrl' => $sourceUrl,
                'ts' => time(),
            );
        }
    }

    /* 2) xingzhige：{code:0, data:{item:{url, ury, cover, title, width, height, duration}, author:{name,avatar}, stat:{like}}}
       item.url 常是 bytevc1(H.265)，Chrome 播不了；ury 是 amemv 播放口，把 watermark 改成 0 就是 h264 无水印 */
    if (isset($raw['data']['item']) && is_array($raw['data']['item'])) {
        $it = $raw['data']['item'];
        $url = '';

        if (!empty($it['ury'])) {
            $url = str_replace('watermark=1', 'watermark=0', (string) $it['ury']);
        }

        if ($url === '' && !empty($it['url'])) {
            $url = (string) $it['url'];
        }

        if ($url !== '') {
            $a = isset($raw['data']['author']) && is_array($raw['data']['author']) ? $raw['data']['author'] : array();
            $st = isset($raw['data']['stat']) && is_array($raw['data']['stat']) ? $raw['data']['stat'] : array();

            return array(
                'url' => $url,
                'cover' => isset($it['cover']) ? (string) $it['cover'] : '',
                'title' => isset($it['title']) ? trim((string) $it['title']) : '',
                'author' => isset($a['name']) ? (string) $a['name'] : '',
                'avatar' => isset($a['avatar']) ? (string) $a['avatar'] : '',
                'like' => isset($st['like']) ? (int) $st['like'] : 0,
                'duration' => isset($it['duration']) ? (float) $it['duration'] : 0,
                'w' => isset($it['width']) ? (int) $it['width'] : 0,
                'h' => isset($it['height']) ? (int) $it['height'] : 0,
                'sourceUrl' => $sourceUrl,
                'ts' => time(),
            );
        }
    }

    /* 3) 通用：顶层或 body 里有 urls[] / url 的接口 */
    $cand = null;

    if (isset($raw['body']) && is_array($raw['body'])) {
        $cand = $raw['body'];
    } elseif (isset($raw['data']) && is_array($raw['data']) && isset($raw['data']['urls'])) {
        $cand = $raw['data'];
    }

    if (is_array($cand)) {
        $url = '';

        if (!empty($cand['urls']) && is_array($cand['urls'])) {
            $url = (string) reset($cand['urls']);
        } elseif (!empty($cand['url'])) {
            $url = (string) $cand['url'];
        }

        if ($url !== '') {
            $title = isset($cand['title']) ? trim((string) $cand['title']) : '';
            $author = '';

            /* 这类接口常把作者写在标题里：「标题\n\n作者: xxx」 */
            if (preg_match('/作者[:：]\s*([^\r\n]+)/u', $title, $m)) {
                $author = trim($m[1]);
                $title = trim(str_replace($m[0], '', $title));
            }

            return array(
                'url' => $url,
                'cover' => isset($cand['cover_url']) ? (string) $cand['cover_url'] : (isset($cand['cover']) ? (string) $cand['cover'] : ''),
                'title' => $title,
                'author' => $author,
                'avatar' => '',
                'like' => 0,
                'duration' => 0,
                'w' => 0,
                'h' => 0,
                'sourceUrl' => $sourceUrl,
                'ts' => time(),
            );
        }
    }

    return null;
}

/**
 * 直接抓抖音分享页（iesdouyin.com/share/...）的 _ROUTER_DATA 解析视频。
 * 不依赖任何第三方接口；第三方接口挂了也能继续播放。
 */
function dy_direct_parse($url, &$error = null)
{
    $error = '';

    if (!function_exists('curl_init')) {
        $error = '服务器不支持 cURL';
        return null;
    }

    /* 站内视频链接直接换成移动分享页，避免抓桌面页拿不到 _ROUTER_DATA */
    if (preg_match('#^https?://(?:www\.)?douyin\.com/(video|note)/(\d+)#i', $url, $m)) {
        $url = 'https://www.iesdouyin.com/share/' . strtolower($m[1]) . '/' . $m[2] . '/';
    }

    $ua = 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.0 Mobile/15E148 Safari/604.1';

    list($code, $body, $finalUrl, $fetchError) = dy_fetch_resolved($url, array(
        'User-Agent: ' . $ua,
        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
        'Accept-Language: zh-CN,zh;q=0.9',
    ), 15, 5);

    if ($code < 200 || $code >= 300 || !is_string($body) || $body === '') {
        $error = $fetchError !== '' ? $fetchError : ('分享页返回 HTTP ' . $code);
        return null;
    }

    if (stripos($finalUrl, 'iesdouyin.com') === false) {
        $error = '分享页跳转异常：' . $finalUrl;
        return null;
    }

    $jsonStr = '';

    if (preg_match('#window\._ROUTER_DATA\s*=\s*(\{.*?\})\s*;?\s*</script>#s', $body, $m)) {
        $jsonStr = $m[1];
    } else {
        $jsonStr = dy_extract_json_after($body, 'window._ROUTER_DATA');
    }

    if ($jsonStr === '') {
        $error = '分享页未找到 _ROUTER_DATA';
        return null;
    }

    $decoded = json_decode($jsonStr, true);

    if (!is_array($decoded) || empty($decoded['loaderData']) || !is_array($decoded['loaderData'])) {
        $error = '分享页数据解析失败';
        return null;
    }

    $item = null;

    foreach ($decoded['loaderData'] as $page) {
        if (!is_array($page)) {
            continue;
        }

        if (!empty($page['videoInfoRes']['item_list'][0]) && is_array($page['videoInfoRes']['item_list'][0])) {
            $item = $page['videoInfoRes']['item_list'][0];
            break;
        }

        if (!empty($page['noteInfoRes']['item_list'][0]) && is_array($page['noteInfoRes']['item_list'][0])) {
            $item = $page['noteInfoRes']['item_list'][0];
            break;
        }
    }

    if (!is_array($item) || empty($item['video']) || !is_array($item['video'])) {
        $error = '分享页没有视频信息';
        return null;
    }

    $video = $item['video'];
    $videoUrl = '';

    $playList = isset($video['play_addr']['url_list']) && is_array($video['play_addr']['url_list']) ? $video['play_addr']['url_list'] : array();

    foreach ($playList as $candidate) {
        if (is_string($candidate) && $candidate !== '') {
            $videoUrl = str_replace('/playwm/', '/play/', $candidate);
            break;
        }
    }

    /* 兜底：部分视频把地址放在 bit_rate[].play_addr 里 */
    if ($videoUrl === '' && !empty($video['bit_rate']) && is_array($video['bit_rate'])) {
        foreach ($video['bit_rate'] as $br) {
            $cand = isset($br['play_addr']['url_list'][0]) ? $br['play_addr']['url_list'][0] : '';
            if (is_string($cand) && $cand !== '') {
                $videoUrl = str_replace('/playwm/', '/play/', $cand);
                break;
            }
        }
    }

    if ($videoUrl === '') {
        $error = '分享页未解析到播放地址';
        return null;
    }

    $cover = '';

    foreach (array('cover', 'origin_cover', 'dynamic_cover') as $ck) {
        if (isset($video[$ck]['url_list'][0]) && is_string($video[$ck]['url_list'][0]) && $video[$ck]['url_list'][0] !== '') {
            $cover = $video[$ck]['url_list'][0];
            break;
        }
    }

    $author = isset($item['author']) && is_array($item['author']) ? $item['author'] : array();
    $avatar = '';

    foreach (array('avatar_thumb', 'avatar_medium') as $ak) {
        if (isset($author[$ak]['url_list'][0]) && is_string($author[$ak]['url_list'][0]) && $author[$ak]['url_list'][0] !== '') {
            $avatar = $author[$ak]['url_list'][0];
            break;
        }
    }

    $duration = isset($video['duration']) ? (float) $video['duration'] : 0;

    if ($duration > 1000) {
        $duration = round($duration / 1000, 3); /* 毫秒转秒 */
    }

    return array(
        'url' => $videoUrl,
        'cover' => $cover,
        'title' => isset($item['desc']) ? trim((string) $item['desc']) : '',
        'author' => isset($author['nickname']) ? (string) $author['nickname'] : '',
        'avatar' => $avatar,
        'like' => isset($item['statistics']['digg_count']) ? (int) $item['statistics']['digg_count'] : 0,
        'duration' => $duration,
        'w' => isset($video['width']) ? (int) $video['width'] : 0,
        'h' => isset($video['height']) ? (int) $video['height'] : 0,
        'sourceUrl' => $finalUrl !== '' ? $finalUrl : $url,
        'ts' => time(),
    );
}

function dy_cache_key($url)
{
    if (preg_match('#/(?:video|note)/(\d+)#', $url, $m)) {
        return $m[1];
    }

    if (preg_match('#v\.douyin\.com/([A-Za-z0-9_-]+)#', $url, $m)) {
        return 'short-' . $m[1];
    }

    return md5($url);
}

/* ---------------- parse ---------------- */

if ($action === 'parse') {
    $url = isset($_GET['url']) ? trim((string) $_GET['url']) : '';

    if ($url === '' || !preg_match('#^https?://#i', $url)) {
        dy_json(array('msg' => '链接不合法'), 400);
    }

    if (strpos($url, '//') === 0) {
        $url = 'https:' . $url;
    }

    $cacheKey = dy_cache_key($url);
    $cacheFile = dy_cache_dir() . '/' . md5($cacheKey) . '.json';
    $skipCache = isset($_GET['skipCache']) && $_GET['skipCache'] === '1';

    $stale = null;

    if (is_file($cacheFile)) {
        $cached = json_decode((string) @file_get_contents($cacheFile), true);

        if (is_array($cached) && !empty($cached['url'])) {
            if (!$skipCache && (time() - (int) filemtime($cacheFile)) < $TTL) {
                dy_json($cached);
            }
            $stale = $cached;
        }
    }

    if (!dy_is_douyin($url)) {
        dy_json(array('msg' => '只支持抖音链接'), 400);
    }

    $data = null;
    $errors = array();

    /* 1) 优先直连抖音分享页解析：不依赖第三方接口，第三方挂了也能播 */
    $directError = '';
    $data = dy_direct_parse($url, $directError);

    if (null === $data) {
        $errors[] = '直连：' . ($directError !== '' ? $directError : '未解析到视频');
    }

    /* 2) 直连失败时，如果旧缓存是长期有效的 video_id 地址，先拿旧的顶上，别让用户干等 */
    if (null === $data && $stale !== null && dy_is_stable_url($stale['url'])) {
        dy_json($stale);
    }

    /* 3) 否则再走短链跳转 + 设置里的第三方解析接口兜底 */
    if (null === $data) {
        if (strpos($url, 'v.douyin.com') !== false) {
            list($code, , $finalUrl) = dy_fetch_resolved($url, array('User-Agent: Mozilla/5.0'), 8, 4);

            if ($finalUrl !== '' && preg_match('#(?:video|note)/\d+#', $finalUrl)) {
                $url = $finalUrl;
            }
        }

        if (!dy_is_douyin($url)) {
            dy_json(array('msg' => '只支持抖音链接'), 400);
        }

        foreach ($APIS as $apiTpl) {
            /* 支持 {url} 占位符，也支持直接以 ?url= 结尾的写法 */
            if (strpos($apiTpl, '{url}') !== false) {
                $api = str_replace('{url}', rawurlencode($url), $apiTpl);
            } else {
                $api = $apiTpl . (strpos($apiTpl, '?') === false ? '?' : (substr($apiTpl, -1) === '?' ? '' : '&')) . 'url=' . rawurlencode($url);
            }

            list($code, $body) = dy_http($api, array(
                'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept: application/json, text/plain, */*',
                'Accept-Language: zh-CN,zh;q=0.9',
            ), 12);

            $host = (string) parse_url($apiTpl, PHP_URL_HOST);

            if ($code === 0 || $body === '') {
                $errors[] = $host . ' 无响应';
                continue;
            }

            $raw = json_decode($body, true);

            if (!is_array($raw)) {
                $errors[] = $host . ' 返回非 JSON';
                continue;
            }

            $data = dy_normalize($raw, $url);

            if (null !== $data) {
                break;
            }

            $errors[] = $host . (isset($raw['msg']) ? '：' . (string) $raw['msg'] : ' 未解析到地址');
        }
    }

    /* 4) 第三方也失败时，再退一步用过期缓存（短时签名的 CDN 地址可能仍可播放） */
    if (null === $data && $stale !== null) {
        dy_json($stale);
    }

    if (null === $data) {
        dy_json(array('msg' => '解析失败：' . implode('；', $errors)), 422);
    }

    @file_put_contents($cacheFile, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);

    dy_json($data);
}

/* ---------------- proxy ---------------- */

if ($action === 'proxy') {
    $target = isset($_GET['u']) ? rawurldecode((string) $_GET['u']) : '';

    if ($target === '' || !preg_match('#^https?://#i', $target)) {
        dy_json(array('msg' => '地址不合法'), 400);
    }

    $host = (string) parse_url($target, PHP_URL_HOST);

    if (!dy_is_cdn($host)) {
        dy_json(array('msg' => '不允许的域名'), 403);
    }

    if (!function_exists('curl_init')) {
        dy_json(array('msg' => '服务器不支持代理'), 500);
    }

    $range = isset($_SERVER['HTTP_RANGE']) ? (string) $_SERVER['HTTP_RANGE'] : '';

    /* 关键：不要带 douyin.com 的 Referer。
       实测抖音 CDN 看到 Referer 会把速度压到 ~0.7MB/s，并且拒绝第三方站点 Referer；
       不带 Referer 时可全速取流，浏览器里也能正常 Range 播放。 */
    $headers = array(
        'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        'Accept: */*',
        'Accept-Encoding: identity',
    );

    if ($range !== '') {
        $headers[] = 'Range: ' . $range;
    }

    $sentHeaders = false;

    /* 清掉输出缓冲，并告诉反代不要缓冲，避免边下边转发变成整段等待 */
    @ini_set('zlib.output_compression', 'Off');
    while (ob_get_level() > 0) { @ob_end_clean(); }
    header('X-Accel-Buffering: no');

    $proxyOpts = array(
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 600,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_BUFFERSIZE => 262144,
        CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$sentHeaders) {
            $trim = trim($line);

            if (preg_match('#^HTTP/#i', $trim)) {
                $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                if ($code > 0) {
                    http_response_code($code);
                }
                return strlen($line);
            }

            if ($trim === '') {
                return strlen($line);
            }

            $parts = explode(':', $trim, 2);

            if (count($parts) !== 2) {
                return strlen($line);
            }

            $name = strtolower(trim($parts[0]));
            $value = trim($parts[1]);

            if (in_array($name, array('content-type', 'content-length', 'content-range', 'accept-ranges', 'etag', 'last-modified'), true)) {
                header($parts[0] . ': ' . $value, false);
                $sentHeaders = true;
            }

            return strlen($line);
        },
        CURLOPT_WRITEFUNCTION => function ($ch, $chunk) {
            echo $chunk;
            return strlen($chunk);
        },
    );

    /* aweme.snssdk.com 等源站同样可能被服务器默认 DNS 指到不可达节点，
       按 DoH 拿到的大陆 IP 连接，跳转后的 CDN 仍走默认解析 */
    $hostLower = strtolower($host);
    if (preg_match('#(^|\.)(douyin\.com|iesdouyin\.com|snssdk\.com|amemv\.com)$#', $hostLower)) {
        $cdnIps = dy_doh_ips($hostLower);
        if (!empty($cdnIps)) {
            $scheme = strtolower((string) parse_url($target, PHP_URL_SCHEME));
            $port = $scheme === 'http' ? 80 : 443;
            $proxyOpts[CURLOPT_RESOLVE] = array($hostLower . ':' . $port . ':' . implode(',', array_slice($cdnIps, 0, 4)));
        }
    }

    $ch = curl_init($target);
    curl_setopt_array($ch, $proxyOpts);

    header('Cache-Control: public, max-age=86400');
    curl_exec($ch);
    $errno = curl_errno($ch);
    curl_close($ch);

    if ($errno && !$sentHeaders) {
        dy_json(array('msg' => '视频转发失败'), 502);
    }

    exit;
}

dy_json(array('msg' => '未知操作'), 400);
