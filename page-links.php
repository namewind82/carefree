<?php
/**
 * 友链页面 · 友圈模式
 *
 * 左侧好友栏，右侧聚合展示服务端抓取并缓存的 RSS 更新。
 *
 * @package custom
 */

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

$GLOBALS['sleek_body_extra_class'] = 'is-links-circle';

/*
 * 友链申请数字验证码（PHP 原生会话 + GD 绘制 4 位数字）
 */
if (!function_exists('carefree_fc_captcha_session')) {
    function carefree_fc_captcha_session()
    {
        if (session_status() === PHP_SESSION_NONE) {
            if (!headers_sent()) {
                $secure = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
                    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
                if (PHP_VERSION_ID >= 70300) {
                    @session_set_cookie_params(array(
                        'lifetime' => 0,
                        'path' => '/',
                        'domain' => '',
                        'secure' => $secure,
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ));
                } else {
                    @session_set_cookie_params(0, '/; samesite=Lax', '', $secure, true);
                }
                @session_start();
            }
        }
    }

    function carefree_fc_captcha_issue()
    {
        carefree_fc_captcha_session();
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = array();
        }
        $code = (string) random_int(1000, 9999);
        $_SESSION['carefree_fc_captcha'] = array(
            'code' => $code,
            'exp' => time() + 300,
        );
        return $code;
    }

    function carefree_fc_captcha_check($input)
    {
        carefree_fc_captcha_session();
        $input = preg_replace('/\D+/', '', (string) $input);
        $stored = isset($_SESSION['carefree_fc_captcha']) && is_array($_SESSION['carefree_fc_captcha'])
            ? $_SESSION['carefree_fc_captcha']
            : null;
        // 一次性使用：无论对错，本次输入后旧验证码立即失效。
        unset($_SESSION['carefree_fc_captcha']);
        if (!is_array($stored) || empty($stored['code']) || (int) ($stored['exp'] ?? 0) < time()) {
            return false;
        }
        return strlen($input) === 4 && hash_equals((string) $stored['code'], $input);
    }

    function carefree_fc_captcha_render($code)
    {
        $w = 132;
        $h = 44;
        $im = imagecreatetruecolor($w, $h);
        if (!$im) {
            return;
        }
        imagealphablending($im, true);
        $bg = imagecolorallocate($im, 244, 246, 243);
        imagefilledrectangle($im, 0, 0, $w, $h, $bg);
        imagesetthickness($im, 1);
        for ($i = 0; $i < 5; $i++) {
            $line = imagecolorallocatealpha($im, 88, 112, 96, random_int(112, 122));
            imageline($im, random_int(0, $w), random_int(8, $h - 8), random_int(0, $w), random_int(8, $h - 8), $line);
        }
        for ($i = 0; $i < 110; $i++) {
            $dot = imagecolorallocatealpha($im, 70, 92, 78, random_int(98, 118));
            imagesetpixel($im, random_int(0, $w - 1), random_int(0, $h - 1), $dot);
        }

        $map = array(
            '0' => 'ABCDEF',
            '1' => 'BC',
            '2' => 'ABGED',
            '3' => 'ABGCD',
            '4' => 'FGBC',
            '5' => 'AFGCD',
            '6' => 'AFGECD',
            '7' => 'ABC',
            '8' => 'ABCDEFG',
            '9' => 'ABCDFG',
        );
        $geom = array(
            'A' => array(4, 0, 16, 0),
            'B' => array(20, 4, 20, 12),
            'C' => array(20, 18, 20, 26),
            'D' => array(4, 30, 16, 30),
            'E' => array(0, 18, 0, 26),
            'F' => array(0, 4, 0, 12),
            'G' => array(4, 15, 16, 15),
        );
        imagesetthickness($im, 4);
        for ($i = 0; $i < 4; $i++) {
            $d = isset($code[$i]) ? $code[$i] : '0';
            $segs = isset($map[$d]) ? $map[$d] : array();
            $ox = 10 + $i * 29 + random_int(-1, 1);
            $oy = 7 + random_int(-1, 1);
            $shade = random_int(28, 68);
            $col = imagecolorallocate($im, $shade, $shade + random_int(12, 24), $shade + 4);
            for ($j = 0; $j < strlen($segs); $j++) {
                $g = $geom[$segs[$j]];
                imageline($im, $ox + $g[0], $oy + $g[1], $ox + $g[2], $oy + $g[3], $col);
            }
        }
        for ($i = 0; $i < 2; $i++) {
            imagesetthickness($im, 1);
            $curve = imagecolorallocatealpha($im, 96, 112, 102, 118);
            imagearc($im, random_int(30, 102), random_int(8, 36), random_int(36, 74), random_int(18, 34), random_int(0, 180), random_int(180, 360), $curve);
        }
        if (!headers_sent()) {
            header('Content-Type: image/png');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('X-Content-Type-Options: nosniff');
        }
        imagepng($im, null, 6);
        imagedestroy($im);
    }
}

if (isset($_GET['fc_captcha'])) {
    if (ob_get_level() > 0) {
        @ob_clean();
    }
    $fcCaptchaCode = carefree_fc_captcha_issue();
    carefree_fc_captcha_render($fcCaptchaCode);
    exit;
}

/*
 * 友圈抓取与渲染辅助函数
 */
if (!function_exists('carefree_fc_e')) {
    function carefree_fc_e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    function carefree_fc_cache_dir()
    {
        $dir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'carefree-friend-circle';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    function carefree_fc_http_get($url, $timeout = 8)
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT => (int) $timeout,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; CarefreeFriendCircle/1.0; +https://www.xinzhai.work/)',
                CURLOPT_ENCODING => '',
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => array(
                    'Accept: application/rss+xml, application/atom+xml, application/xml, text/xml, text/html;q=0.8, */*;q=0.5',
                ),
            ));
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);
            if ($body !== false && $body !== '' && $code >= 200 && $code < 400) {
                return array('ok' => true, 'body' => $body);
            }
            return array('ok' => false, 'error' => $err !== '' ? $err : ('HTTP ' . $code));
        }

        $context = stream_context_create(array(
            'http' => array(
                'timeout' => (int) $timeout,
                'follow_location' => 1,
                'max_redirects' => 3,
                'ignore_errors' => false,
                'header' => "User-Agent: Mozilla/5.0 (compatible; CarefreeFriendCircle/1.0)\r\n"
                    . "Accept: application/rss+xml, application/atom+xml, application/xml, text/xml, */*\r\n"
                    . "Accept-Encoding: identity\r\n",
            ),
            'ssl' => array(
                'verify_peer' => true,
                'verify_peer_name' => true,
            ),
        ));
        $body = @file_get_contents($url, false, $context);
        if ($body !== false && $body !== '') {
            return array('ok' => true, 'body' => $body);
        }
        return array('ok' => false, 'error' => 'request failed');
    }

    function carefree_fc_fetch_parallel($urls, $timeout = 5, $connectTimeout = 2, $headers = array())
    {
        $urls = array_values(array_unique(array_filter(array_map('strval', $urls))));
        $results = array();
        if (empty($urls)) {
            return $results;
        }
        if (!function_exists('curl_multi_init')) {
            foreach ($urls as $url) {
                $results[$url] = carefree_fc_http_get($url, $timeout);
            }
            return $results;
        }

        $mh = curl_multi_init();
        $handles = array();
        $defaultHeaders = array(
            'Accept: application/rss+xml, application/atom+xml, application/xml, text/xml, text/html;q=0.8, */*;q=0.5',
        );
        $requestHeaders = !empty($headers) ? $headers : $defaultHeaders;
        $timeout = max(1, (int) $timeout);
        $connectTimeout = max(1, min((int) $connectTimeout, $timeout));

        foreach ($urls as $url) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_CONNECTTIMEOUT => $connectTimeout,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; CarefreeFriendCircle/1.0; +https://www.xinzhai.work/)',
                CURLOPT_ENCODING => '',
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => $requestHeaders,
            ));
            curl_multi_add_handle($mh, $ch);
            $handles[$url] = $ch;
        }

        $deadline = microtime(true) + $timeout + 0.6;
        do {
            $status = curl_multi_exec($mh, $running);
            if ($running) {
                curl_multi_select($mh, 0.2);
            }
        } while ($running && microtime(true) < $deadline && $status === CURLM_OK);

        foreach ($handles as $url => $ch) {
            $body = curl_multi_getcontent($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            if ($body !== false && $body !== '' && $code >= 200 && $code < 400) {
                $results[$url] = array('ok' => true, 'body' => $body);
            } else {
                $results[$url] = array('ok' => false, 'error' => $err !== '' ? $err : ('HTTP ' . $code));
            }
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);
        return $results;
    }

    function carefree_fc_probe_hosts_parallel($hosts, $timeout = 5, &$uncertain = null)
    {
        $result = array();
        if (!is_array($uncertain)) {
            $uncertain = array();
        }
        if (empty($hosts)) {
            return $result;
        }
        $timeout = max(2, (int) $timeout);
        if (!function_exists('curl_multi_init')) {
            foreach ($hosts as $host => $url) {
                $res = carefree_fc_http_get($url, $timeout);
                $result[$host] = !empty($res['ok']);
            }
            return $result;
        }

        $mh = curl_multi_init();
        $handles = array();
        $headers = array(
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Accept-Language: zh-CN,zh;q=0.9,en;q=0.6',
            'Cache-Control: no-cache',
        );
        foreach ($hosts as $host => $url) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_CONNECTTIMEOUT => min(4, $timeout),
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                // 使用常规浏览器 UA 与普通 GET，避免部分站点/CDN 拒绝探测请求或 Range 响应过慢。
                // 注意：探测走写回调丢弃响应体，不启用 CURLOPT_ENCODING，避免 PHP 7.4 curl_multi 下部分站点挂起超时。
                CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_WRITEFUNCTION => function ($ch, $data) {
                    return strlen($data);
                },
            ));
            curl_multi_add_handle($mh, $ch);
            $handles[$host] = $ch;
        }

        $deadline = microtime(true) + $timeout + 0.5;
        do {
            $status = curl_multi_exec($mh, $running);
            if ($running) {
                curl_multi_select($mh, 0.2);
            }
        } while ($running && microtime(true) < $deadline && $status === CURLM_OK);

        foreach ($handles as $host => $ch) {
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $errno = curl_errno($ch);
            // 只要拿到 HTTP 状态码（含 403/429 防爬、502/522 等 CDN 网关响应），就说明站点网络可达；只有无响应的超时/连接失败才判离线。
            $result[$host] = ($code > 0);
            // 超时属于不确定结果，稍后保留上一次的在线状态，避免慢站点被直接判为离线。
            if (!$result[$host] && ($errno === 28 || ($errno === 0 && $code === 0))) {
                $uncertain[$host] = true;
            }
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);
        return $result;
    }

    function carefree_fc_online_hosts($links)
    {
        $hosts = array();
        foreach ($links as $link) {
            $url = isset($link['url']) ? trim((string) $link['url']) : '';
            if ($url === '') {
                continue;
            }
            $host = carefree_fc_host($url);
            if ($host !== '' && !isset($hosts[$host])) {
                $hosts[$host] = $url;
            }
        }
        return $hosts;
    }

    function carefree_fc_host($url)
    {
        $host = parse_url((string) $url, PHP_URL_HOST);
        $host = strtolower((string) $host);
        return preg_replace('/^www\./i', '', $host);
    }

    function carefree_fc_host_label($url)
    {
        $host = parse_url((string) $url, PHP_URL_HOST);
        $host = strtolower((string) $host);
        return preg_replace('/^www\./i', '', $host);
    }

    function carefree_fc_site_online_map($links, $cacheDir, $refresh = false, &$stale = false, $skipHosts = array())
    {
        $stale = false;
        $hosts = carefree_fc_online_hosts($links);
        foreach ($skipHosts as $skipHost => $_) {
            unset($hosts[$skipHost]);
        }
        $cacheFile = $cacheDir . '/online-status.json';
        $cached = null;
        if (is_file($cacheFile)) {
            $data = json_decode((string) @file_get_contents($cacheFile), true);
            if (is_array($data) && isset($data['time'], $data['hosts']) && is_array($data['hosts'])) {
                $cached = $data;
            }
        }
        if (empty($hosts)) {
            // 全部站点都暂停订阅时不再发起任何在线探测，保留旧状态供点击判断。
            return (is_array($cached) && !empty($cached['hosts'])) ? $cached['hosts'] : array();
        }
        // 正常访问先用缓存立即渲染；过期时交由后台并行更新，不再阻塞用户打开页面。
        if (!$refresh && $cached) {
            $cachedHosts = $cached['hosts'];
            // 新并入的评论好友不在在线缓存中时，不阻塞首屏，交给后台探测后更新。
            if (!empty(array_diff_key($hosts, $cachedHosts))) {
                $stale = true;
                return $cachedHosts;
            }
            if ((time() - (int) $cached['time']) >= 1800) {
                $stale = true;
            }
            return $cachedHosts;
        }

        $uncertain = array();
        $result = carefree_fc_probe_hosts_parallel($hosts, $refresh ? 15 : 5, $uncertain);
        if (!empty($uncertain) && is_array($cached) && !empty($cached['hosts']) && is_array($cached['hosts'])) {
            foreach ($uncertain as $host => $_) {
                if (!empty($cached['hosts'][$host])) {
                    $result[$host] = true;
                }
            }
        }
        // 已暂停站点不再探测，沿用暂停前的在线状态，避免被误判为离线。
        if (!empty($skipHosts) && is_array($cached) && !empty($cached['hosts']) && is_array($cached['hosts'])) {
            foreach ($skipHosts as $skipHost => $_) {
                if (array_key_exists($skipHost, $cached['hosts'])) {
                    $result[$skipHost] = !empty($cached['hosts'][$skipHost]);
                }
            }
        }
        @file_put_contents($cacheFile, json_encode(array('time' => time(), 'hosts' => $result)));
        return $result;
    }

    function carefree_fc_feed_overrides()
    {
        return array(
            'qqzr.com' => 'https://qqzr.com/index.php/feed/',
            '1900.live' => 'https://1900.live/rss.xml',
            'blog.keepchen.com' => 'https://blog.keepchen.com/feed/',
            'pipishe.com' => 'https://www.pipishe.com/feed/',
        );
    }

    function carefree_fc_no_feed_hosts()
    {
        return array('zh.ger101.ru', 'shidianguji.com', 'deanchen.me');
    }

    function carefree_fc_comment_url($url)
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }
        if (strpos($url, '//') === 0) {
            $url = 'https:' . $url;
        }
        if (!preg_match('#^https?://#i', $url)) {
            return null;
        }
        $parts = @parse_url($url);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }
        $scheme = strtolower((string) $parts['scheme']);
        if (!in_array($scheme, array('http', 'https'), true)) {
            return null;
        }
        if (!empty($parts['port']) && !in_array((int) $parts['port'], array(80, 443), true)) {
            return null;
        }
        $rawHost = strtolower(rtrim((string) $parts['host'], '.'));
        if ($rawHost === '' || strpos($rawHost, '.') === false || filter_var($rawHost, FILTER_VALIDATE_IP)) {
            return null;
        }
        if (!preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)+$/i', $rawHost)) {
            return null;
        }
        $host = preg_replace('/^www\./i', '', $rawHost);
        foreach (array('localhost', '.local', '.localhost', '.test', '.invalid', '.example', '.internal', '.home.arpa') as $suffix) {
            if ($host === ltrim($suffix, '.') || substr($host, -strlen($suffix)) === $suffix) {
                return null;
            }
        }
        $blocked = array('typecho.org', 'example.com', 'example.org', 'example.net');
        if (in_array($host, $blocked, true)) {
            return null;
        }
        return array(
            'scheme' => $scheme,
            'host' => $host,
            'url' => $scheme . '://' . $rawHost . '/',
        );
    }

    function carefree_fc_hidden_strangers()
    {
        $file = carefree_fc_cache_dir() . '/strangers-hidden.json';
        if (!is_file($file)) {
            return array();
        }
        $data = json_decode((string) @file_get_contents($file), true);
        if (!is_array($data)) {
            return array();
        }
        $hidden = array();
        foreach ($data as $host) {
            $clean = carefree_fc_host('https://' . preg_replace('/[^a-z0-9.\-]/i', '', (string) $host));
            if ($clean !== '') {
                $hidden[$clean] = true;
            }
        }
        return $hidden;
    }

    function carefree_fc_hide_stranger($host)
    {
        $host = carefree_fc_host('https://' . preg_replace('/[^a-z0-9.\-]/i', '', (string) $host));
        if ($host === '') {
            return;
        }
        $hidden = carefree_fc_hidden_strangers();
        $hidden[$host] = true;
        $file = carefree_fc_cache_dir() . '/strangers-hidden.json';
        @file_put_contents($file, json_encode(array_keys($hidden), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }

    function carefree_fc_unhide_stranger($host)
    {
        $host = carefree_fc_host('https://' . preg_replace('/[^a-z0-9.\-]/i', '', (string) $host));
        if ($host === '') {
            return;
        }
        $hidden = carefree_fc_hidden_strangers();
        if (!isset($hidden[$host])) {
            return;
        }
        unset($hidden[$host]);
        $file = carefree_fc_cache_dir() . '/strangers-hidden.json';
        @file_put_contents($file, json_encode(array_keys($hidden), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }

    function carefree_fc_paused_hosts()
    {
        $file = carefree_fc_cache_dir() . '/paused-hosts.json';
        if (!is_file($file)) {
            return array();
        }
        $data = json_decode((string) @file_get_contents($file), true);
        if (!is_array($data)) {
            return array();
        }
        $paused = array();
        foreach ($data as $host) {
            $clean = carefree_fc_host('https://' . preg_replace('/[^a-z0-9.\-]/i', '', (string) $host));
            if ($clean !== '') {
                $paused[$clean] = true;
            }
        }
        return $paused;
    }

    function carefree_fc_set_host_paused($host, $paused)
    {
        $host = carefree_fc_host('https://' . preg_replace('/[^a-z0-9.\-]/i', '', (string) $host));
        if ($host === '') {
            return false;
        }
        $pausedHosts = carefree_fc_paused_hosts();
        if ($paused) {
            $pausedHosts[$host] = true;
        } elseif (isset($pausedHosts[$host])) {
            unset($pausedHosts[$host]);
        } else {
            return true;
        }
        $file = carefree_fc_cache_dir() . '/paused-hosts.json';
        return @file_put_contents($file, json_encode(array_keys($pausedHosts), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX) !== false;
    }

    function carefree_fc_limit_text($value, $max)
    {
        $value = trim((string) $value);
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, (int) $max, 'UTF-8');
        }
        return substr($value, 0, (int) $max);
    }

    /**
     * 写入友链表（Links 插件表）。返回 added / enabled / exists / error。
     */
    function carefree_fc_add_link_row($name, $url, $email = '', $image = '', $desc = '', $marker = '')
    {
        $name = trim((string) $name);
        $url = function_exists('carefree_fc_normalize_app_url')
            ? carefree_fc_normalize_app_url($url)
            : trim((string) $url);
        if ($name === '' || $url === '') {
            return 'error';
        }
        $host = carefree_fc_host($url);
        if ($host === '') {
            return 'error';
        }
        try {
            $db = \Typecho\Db::get();
            $prefix = $db->getPrefix();
            $rows = $db->fetchAll($db->select()->from('table.links'));
            foreach ($rows as $row) {
                if (carefree_fc_host(isset($row['url']) ? $row['url'] : '') !== $host) {
                    continue;
                }
                if ((int) (isset($row['state']) ? $row['state'] : 1) !== 1) {
                    $db->query($db->update('table.links')->rows(array('state' => 1))->where('lid = ?', (int) $row['lid']));
                    return 'enabled';
                }
                return 'exists';
            }
            $maxOrder = 0;
            foreach ($rows as $row) {
                $orderValue = isset($row['order']) ? (int) $row['order'] : 0;
                if ($orderValue > $maxOrder) {
                    $maxOrder = $orderValue;
                }
            }
            $db->query($db->insert('table.links')->rows(array(
                'name' => carefree_fc_limit_text($name, 50),
                'url' => carefree_fc_limit_text($url, 200),
                'sort' => '',
                'email' => carefree_fc_limit_text($email, 50),
                'image' => carefree_fc_limit_text($image, 200),
                'description' => carefree_fc_limit_text($desc, 200),
                'user' => carefree_fc_limit_text($marker, 200),
                'state' => 1,
                'order' => $maxOrder + 1,
            )));
            return 'added';
        } catch (\Throwable $e) {
            return 'error';
        }
    }

    function carefree_fc_remove_link_by_marker($marker)
    {
        $marker = trim((string) $marker);
        if ($marker === '') {
            return;
        }
        try {
            $db = \Typecho\Db::get();
            $db->query($db->delete('table.links')->where('user = ?', $marker));
        } catch (\Throwable $e) {
            // 忽略：友链表结构或权限异常时由上层提示。
        }
    }

    function carefree_fc_comment_friend_by_host($host)
    {
        $host = carefree_fc_host('https://' . preg_replace('/[^a-z0-9.\-]/i', '', (string) $host));
        if ($host === '') {
            return null;
        }
        try {
            $db = \Typecho\Db::get();
            $rows = $db->fetchAll(
                $db->select('coid', 'author', 'mail', 'url', 'created')
                    ->from('table.comments')
                    ->where('status = ?', 'approved')
                    ->where('type = ?', 'comment')
                    ->where('url <> ?', '')
                    ->order('created', \Typecho\Db::SORT_DESC)
                    ->order('coid', \Typecho\Db::SORT_DESC)
            );
        } catch (\Throwable $e) {
            $rows = array();
        }
        foreach ($rows as $row) {
            $normalized = carefree_fc_comment_url(isset($row['url']) ? $row['url'] : '');
            if (!$normalized || $normalized['host'] !== $host) {
                continue;
            }
            $name = trim(strip_tags((string) (isset($row['author']) ? $row['author'] : '')));
            if ($name === '') {
                $name = $host;
            }
            $mail = trim((string) (isset($row['mail']) ? $row['mail'] : ''));
            $avatar = '';
            if ($mail !== '' && function_exists('sleek_comment_avatar_url')) {
                $avatar = sleek_comment_avatar_url(0, 0, $mail, 64);
            }
            return array(
                'name' => $name,
                'url' => $normalized['url'],
                'mail' => $mail,
                'avatar' => $avatar,
                'desc' => '来自评论 · 最近冒泡',
                'host' => $host,
            );
        }
        return null;
    }

    function carefree_fc_merge_comment_friends($links)
    {
        $existingHosts = array();
        $ownHost = '';
        try {
            $ownHost = carefree_fc_host((string) \Helper::options()->siteUrl);
        } catch (\Throwable $e) {
            $ownHost = '';
        }
        foreach ($links as $link) {
            $host = carefree_fc_host(isset($link['url']) ? $link['url'] : '');
            if ($host !== '') {
                $existingHosts[$host] = true;
            }
        }

        $rows = array();
        try {
            $db = \Typecho\Db::get();
            // 以友链表全部记录为准（包括隐藏条目），避免把已禁用友链重新带回友圈。
            $allLinks = $db->fetchAll($db->select('url')->from('table.links'));
            foreach ($allLinks as $row) {
                $host = carefree_fc_host(isset($row['url']) ? $row['url'] : '');
                if ($host !== '') {
                    $existingHosts[$host] = true;
                }
            }
            $rows = $db->fetchAll(
                $db->select('coid', 'author', 'mail', 'url', 'text', 'created')
                    ->from('table.comments')
                    ->where('status = ?', 'approved')
                    ->where('type = ?', 'comment')
                    ->where('url <> ?', '')
                    ->order('created', \Typecho\Db::SORT_DESC)
                    ->order('coid', \Typecho\Db::SORT_DESC)
            );
        } catch (\Throwable $e) {
            $rows = array();
        }

        $hiddenStrangers = carefree_fc_hidden_strangers();
        $seen = array();
        foreach ($rows as $row) {
            $rowText = isset($row['text']) ? (string) $row['text'] : '';
            $mail = trim((string) (isset($row['mail']) ? $row['mail'] : ''));
            $rowAuthor = isset($row['author']) ? (string) $row['author'] : '';
            $rowUrl = isset($row['url']) ? (string) $row['url'] : '';
            // 已通过的友链申请统一进入友链表；这里只处理「通过评论外链出现」的陌生人。
            if (preg_match('/(?:^|\n)\s*(?:站点名称|站点名字|站点名|站点|网站名称|网站名字|网站名|博客名称|博客名字|博客名|名称)\s*[:：]/u', $rowText)) {
                continue;
            }
            $normalized = carefree_fc_comment_url($rowUrl);
            if (!$normalized || $normalized['host'] === $ownHost) {
                continue;
            }
            $host = $normalized['host'];
            if (isset($existingHosts[$host]) || isset($seen[$host]) || isset($hiddenStrangers[$host])) {
                continue;
            }
            $seen[$host] = true;
            $name = trim(strip_tags($rowAuthor));
            if ($name === '') {
                $name = $host;
            }
            $avatar = '';
            if ($mail !== '' && function_exists('sleek_comment_avatar_url')) {
                $avatar = sleek_comment_avatar_url(0, 0, $mail, 64);
            }
            $links[] = array(
                'name' => $name,
                'url' => $normalized['url'],
                'desc' => '来自评论 · 最近冒泡',
                'avatar' => $avatar,
                'sort' => '',
                'auto' => true,
                'stranger' => true,
                'stranger_host' => $host,
            );
        }
        return $links;
    }

    function carefree_fc_resolve_feed($siteUrl, $cacheDir, $fetch = true)
    {
        $host = carefree_fc_host($siteUrl);
        if ($host === '') {
            return '';
        }

        $overrides = carefree_fc_feed_overrides();
        if (isset($overrides[$host])) {
            return $overrides[$host];
        }
        if (in_array($host, carefree_fc_no_feed_hosts(), true)) {
            return '';
        }

        $cacheFile = $cacheDir . '/discover-' . md5($host) . '.json';
        if (is_file($cacheFile)) {
            $raw = @file_get_contents($cacheFile);
            $data = json_decode((string) $raw, true);
            if (is_array($data) && isset($data['time'])) {
                return isset($data['url']) ? (string) $data['url'] : '';
            }
        }

        if (!$fetch) {
            if (!isset($GLOBALS['carefree_fc_pending_discovery']) || !is_array($GLOBALS['carefree_fc_pending_discovery'])) {
                $GLOBALS['carefree_fc_pending_discovery'] = array();
            }
            $GLOBALS['carefree_fc_pending_discovery'][$host] = $siteUrl;
            return '';
        }

        $feedUrl = '';
        $home = carefree_fc_http_get($siteUrl, 6);
        if (!empty($home['ok'])) {
            $body = $home['body'];
            if (preg_match_all('/<link\b[^>]+>/i', $body, $matches)) {
                foreach ($matches[0] as $tag) {
                    if (stripos($tag, 'alternate') === false) {
                        continue;
                    }
                    if (!preg_match('/type=["\']application\/(?:rss|atom)\+xml["\']/i', $tag)) {
                        continue;
                    }
                    if (!preg_match('/href=["\']([^"\']+)["\']/i', $tag, $href)) {
                        continue;
                    }
                    $candidate = html_entity_decode($href[1], ENT_QUOTES, 'UTF-8');
                    if ($candidate === '') {
                        continue;
                    }
                    if (strpos($candidate, '//') === 0) {
                        $candidate = 'https:' . $candidate;
                    } elseif ($candidate[0] === '/') {
                        $parts = parse_url($siteUrl);
                        $scheme = isset($parts['scheme']) ? $parts['scheme'] : 'https';
                        $hostPart = isset($parts['host']) ? $parts['host'] : '';
                        $candidate = $scheme . '://' . $hostPart . $candidate;
                    } elseif (!preg_match('#^https?://#i', $candidate)) {
                        $candidate = rtrim($siteUrl, '/') . '/' . ltrim($candidate, '/');
                    }
                    $feedUrl = $candidate;
                    break;
                }
            }
        }

        if ($feedUrl === '') {
            $base = rtrim($siteUrl, '/');
            $candidates = array(
                $base . '/feed/',
                $base . '/rss.xml',
                $base . '/feed.xml',
                $base . '/index.php/feed/',
            );
            foreach ($candidates as $candidate) {
                $res = carefree_fc_http_get($candidate, 5);
                if (!empty($res['ok']) && preg_match('/<(?:rss|feed|RDF)\b/i', substr($res['body'], 0, 1500))) {
                    $feedUrl = $candidate;
                    break;
                }
            }
        }

        @file_put_contents($cacheFile, json_encode(array('time' => time(), 'url' => $feedUrl)));
        return $feedUrl;
    }

    function carefree_fc_item_link($node)
    {
        if (isset($node->link)) {
            $links = $node->link;
            $text = trim((string) $links);
            if ($text !== '') {
                return $text;
            }
            $attrs = $links->attributes();
            if ($attrs !== null && isset($attrs->href)) {
                $href = trim((string) $attrs->href);
                if ($href !== '') {
                    return $href;
                }
            }
            foreach ($links as $link) {
                $linkAttrs = $link->attributes();
                $href = ($linkAttrs !== null && isset($linkAttrs->href)) ? trim((string) $linkAttrs->href) : '';
                $rel = ($linkAttrs !== null && isset($linkAttrs->rel)) ? trim((string) $linkAttrs->rel) : '';
                $text = trim((string) $link);
                if ($href !== '' && $rel !== 'enclosure') {
                    return $href;
                }
                if ($text !== '') {
                    return $text;
                }
            }
        }
        if (isset($node->guid)) {
            $guid = trim((string) $node->guid);
            if (preg_match('#^https?://#i', $guid)) {
                return $guid;
            }
        }
        return '';
    }

    function carefree_fc_parse_feed($xml, $friendKey)
    {
        if (trim((string) $xml) === '') {
            return array();
        }

        $prev = libxml_use_internal_errors(true);
        $doc = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (!$doc) {
            return array();
        }

        $rootName = strtolower($doc->getName());
        if ($rootName === 'feed') {
            $namespaces = $doc->getNamespaces(true);
            $defaultNs = isset($namespaces['']) ? $namespaces[''] : '';
            $children = $defaultNs !== '' ? $doc->children($defaultNs) : $doc;
            $nodes = $children->entry;
        } elseif (isset($doc->channel->item)) {
            $nodes = $doc->channel->item;
        } elseif (isset($doc->item)) {
            $nodes = $doc->item;
        } else {
            return array();
        }

        $items = array();
        $contentNsUrl = 'http://purl.org/rss/1.0/modules/content/';
        $dcNsUrl = 'http://purl.org/dc/elements/1.1/';

        foreach ($nodes as $node) {
            $title = trim((string) $node->title);
            $title = html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $title = preg_replace('/\s+/u', ' ', $title);

            $link = carefree_fc_item_link($node);
            if ($link !== '') {
                $link = html_entity_decode($link, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }

            $rawDate = '';
            if (isset($node->pubDate)) {
                $rawDate = trim((string) $node->pubDate);
            }
            if ($rawDate === '' && isset($node->published)) {
                $rawDate = trim((string) $node->published);
            }
            if ($rawDate === '' && isset($node->updated)) {
                $rawDate = trim((string) $node->updated);
            }
            if ($rawDate === '') {
                $dc = $node->children($dcNsUrl);
                $rawDate = trim((string) $dc->date);
            }
            $ts = $rawDate !== '' ? strtotime($rawDate) : 0;
            if (!$ts) {
                $ts = time();
            }

            $rawContent = '';
            $contentNs = $node->children($contentNsUrl);
            $encoded = trim((string) $contentNs->encoded);
            if ($encoded !== '') {
                $rawContent = $encoded;
            }
            if ($rawContent === '' && isset($node->content)) {
                $rawContent = trim((string) $node->content);
            }
            if ($rawContent === '' && isset($node->description)) {
                $rawContent = trim((string) $node->description);
            }
            if ($rawContent === '' && isset($node->summary)) {
                $rawContent = trim((string) $node->summary);
            }

            $html = $rawContent;
            if (strpos($html, '&lt;') !== false) {
                $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (strpos($decoded, '<img') !== false) {
                    $html = $decoded;
                }
            }

            $images = array();
            if (preg_match_all('/<img\b[^>]+src=["\']([^"\']+)["\']/i', $html, $imgMatches)) {
                foreach ($imgMatches[1] as $img) {
                    $img = html_entity_decode(trim($img), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    if (strpos($img, '//') === 0) {
                        $img = 'https:' . $img;
                    }
                    if (strpos($img, 'https://') !== 0) {
                        continue;
                    }
                    if (preg_match('/(smilies|qqface|avatar|emoji|smiley|emoticon|icon)/i', $img)) {
                        continue;
                    }
                    if (preg_match('/\.gif(?:\?|$)/i', $img)) {
                        continue;
                    }
                    if (!in_array($img, $images, true)) {
                        $images[] = $img;
                    }
                    if (count($images) >= 3) {
                        break;
                    }
                }
            }

            $text = strip_tags($html);
            $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $text = preg_replace('/\s+/u', ' ', $text);
            $text = trim($text);
            if ($text !== '' && function_exists('mb_strlen') && mb_strlen($text, 'UTF-8') > 180) {
                $text = mb_substr($text, 0, 180, 'UTF-8') . '…';
            }

            if ($title === '') {
                $title = $text !== '' ? (function_exists('mb_substr') ? mb_substr($text, 0, 34, 'UTF-8') : substr($text, 0, 34)) : '好友动态';
            }

            if ($link === '') {
                continue;
            }

            $items[] = array(
                'friend' => $friendKey,
                'title' => $title,
                'link' => $link,
                'ts' => (int) $ts,
                'excerpt' => $text,
                'images' => $images,
            );
        }

        return $items;
    }

    function carefree_fc_get_friend_items($friend, $friendKey, $cacheDir, $feedUrl, $refresh)
    {
        if ($feedUrl === '') {
            return array();
        }

        $cacheFile = $cacheDir . '/feed-' . md5($feedUrl) . '.json';
        $cached = null;
        if (is_file($cacheFile)) {
            $raw = @file_get_contents($cacheFile);
            $data = json_decode((string) $raw, true);
            if (is_array($data)) {
                $cached = $data;
            }
        }

        if (!$refresh && $cached && isset($cached['time']) && (time() - (int) $cached['time']) < 1800 && !empty($cached['items'])) {
            $items = array_slice($cached['items'], 0, 5);
            foreach ($items as $i => $item) {
                $items[$i]['friend'] = $friendKey;
            }
            return $items;
        }

        $res = carefree_fc_http_get($feedUrl, 8);
        if (!empty($res['ok'])) {
            $items = carefree_fc_parse_feed($res['body'], $friendKey);
            if (!empty($items)) {
                usort($items, function ($a, $b) {
                    if ($a['ts'] === $b['ts']) { return 0; }
                    return $b['ts'] > $a['ts'] ? 1 : -1;
                });
                $items = array_slice($items, 0, 5);
                $clean = array();
                foreach ($items as $item) {
                    $cleanItem = $item;
                    unset($cleanItem['friend']);
                    $clean[] = $cleanItem;
                }
                @file_put_contents(
                    $cacheFile,
                    json_encode(array('time' => time(), 'feed' => $feedUrl, 'items' => $clean), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                );
                return $items;
            }
        }

        if ($cached && !empty($cached['items'])) {
            $items = array_slice($cached['items'], 0, 5);
            foreach ($items as $i => $item) {
                $items[$i]['friend'] = $friendKey;
            }
            return $items;
        }

        return array();
    }

    function carefree_fc_time_ago($ts)
    {
        $ts = (int) $ts;
        $diff = time() - $ts;
        if ($diff < 60) {
            return '刚刚';
        }
        if ($diff < 3600) {
            return floor($diff / 60) . '分钟前';
        }
        if ($diff < 86400) {
            return floor($diff / 3600) . '小时前';
        }
        if ($diff < 172800) {
            return '昨天';
        }
        if ($diff < 2592000) {
            return floor($diff / 86400) . '天前';
        }
        if (date('Y', $ts) !== date('Y')) {
            return date('Y年n月j日', $ts);
        }
        return date('n月j日', $ts);
    }

    function carefree_fc_tone($name)
    {
        $tones = array('#dce8dc', '#e8e0f0', '#f2dfd3', '#ecdde0', '#f0e5cc', '#dce8e5', '#eee2c9', '#dfe6f2');
        return $tones[abs((int) crc32((string) $name)) % count($tones)];
    }

    function carefree_fc_save_feed_body($feedUrl, $friendKey, $cacheDir, $body)
    {
        $items = carefree_fc_parse_feed($body, $friendKey);
        if (empty($items)) {
            return array();
        }
        usort($items, function ($a, $b) {
            if ($a['ts'] === $b['ts']) { return 0; }
            return $b['ts'] > $a['ts'] ? 1 : -1;
        });
        $items = array_slice($items, 0, 5);
        $clean = array();
        foreach ($items as $item) {
            $cleanItem = $item;
            unset($cleanItem['friend']);
            $clean[] = $cleanItem;
        }
        $cacheFile = $cacheDir . '/feed-' . md5($feedUrl) . '.json';
        @file_put_contents(
            $cacheFile,
            json_encode(array('time' => time(), 'feed' => $feedUrl, 'items' => $clean), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
        return $items;
    }

    function carefree_fc_discover_feeds_background($hosts, $cacheDir)
    {
        if (empty($hosts)) {
            return;
        }
        $overrides = carefree_fc_feed_overrides();
        $noFeed = carefree_fc_no_feed_hosts();
        $jobs = array();
        foreach ($hosts as $host => $siteUrl) {
            if (isset($overrides[$host]) || in_array($host, $noFeed, true)) {
                continue;
            }
            $cacheFile = $cacheDir . '/discover-' . md5($host) . '.json';
            if (is_file($cacheFile)) {
                continue;
            }
            $jobs[$host] = $siteUrl;
        }
        if (empty($jobs)) {
            return;
        }

        $homeResponses = carefree_fc_fetch_parallel(array_values($jobs), 6, 3);
        $candidates = array();
        foreach ($jobs as $host => $siteUrl) {
            $body = !empty($homeResponses[$siteUrl]['body']) ? $homeResponses[$siteUrl]['body'] : '';
            $feedUrl = '';
            if ($body !== '' && preg_match_all('/<link\b[^>]+>/i', $body, $matches)) {
                foreach ($matches[0] as $tag) {
                    if (stripos($tag, 'alternate') === false) {
                        continue;
                    }
                    if (!preg_match('/type=["\']application\/(?:rss|atom)\+xml["\']/i', $tag)) {
                        continue;
                    }
                    if (!preg_match('/href=["\']([^"\']+)["\']/i', $tag, $href)) {
                        continue;
                    }
                    $candidate = html_entity_decode($href[1], ENT_QUOTES, 'UTF-8');
                    if ($candidate === '') {
                        continue;
                    }
                    if (strpos($candidate, '//') === 0) {
                        $candidate = 'https:' . $candidate;
                    } elseif ($candidate[0] === '/') {
                        $parts = parse_url($siteUrl);
                        $scheme = isset($parts['scheme']) ? $parts['scheme'] : 'https';
                        $hostPart = isset($parts['host']) ? $parts['host'] : '';
                        $candidate = $scheme . '://' . $hostPart . $candidate;
                    } elseif (!preg_match('#^https?://#i', $candidate)) {
                        $candidate = rtrim($siteUrl, '/') . '/' . ltrim($candidate, '/');
                    }
                    $feedUrl = $candidate;
                    break;
                }
            }
            if ($feedUrl !== '') {
                $cacheFile = $cacheDir . '/discover-' . md5($host) . '.json';
                @file_put_contents($cacheFile, json_encode(array('time' => time(), 'url' => $feedUrl)));
                continue;
            }
            $base = rtrim($siteUrl, '/');
            foreach (array($base . '/feed', $base . '/feed/', $base . '/rss.xml', $base . '/feed.xml', $base . '/index.php/feed/') as $candidate) {
                $candidates[$candidate] = $host;
            }
        }

        if (!empty($candidates)) {
            $responses = carefree_fc_fetch_parallel(array_keys($candidates), 6, 2);
            $found = array();
            foreach ($candidates as $candidate => $host) {
                if (isset($found[$host])) {
                    continue;
                }
                if (!empty($responses[$candidate]['ok']) && preg_match('/<(?:rss|feed|RDF)\b/i', substr($responses[$candidate]['body'], 0, 1500))) {
                    $found[$host] = $candidate;
                }
            }
            foreach ($jobs as $host => $siteUrl) {
                $cacheFile = $cacheDir . '/discover-' . md5($host) . '.json';
                if (is_file($cacheFile)) {
                    continue;
                }
                @file_put_contents($cacheFile, json_encode(array('time' => time(), 'url' => isset($found[$host]) ? $found[$host] : '')));
            }
        }
    }

    function carefree_fc_run_background_refresh($cacheDir, $feedJobs, $onlineHosts, $discoverHosts = array())
    {
        $lock = @fopen($cacheDir . '/refresh.lock', 'c');
        if (!$lock) {
            return;
        }
        if (!@flock($lock, LOCK_EX | LOCK_NB)) {
            @fclose($lock);
            return;
        }
        $stampFile = $cacheDir . '/refresh.stamp';
        if (empty($discoverHosts) && is_file($stampFile) && (time() - (int) @filemtime($stampFile)) < 300) {
            @flock($lock, LOCK_UN);
            @fclose($lock);
            return;
        }
        @touch($stampFile);

        try {
            if (!empty($onlineHosts)) {
                $onlineCacheFile = $cacheDir . '/online-status.json';
                $previousOnline = array();
                if (is_file($onlineCacheFile)) {
                    $previousData = json_decode((string) @file_get_contents($onlineCacheFile), true);
                    if (is_array($previousData) && !empty($previousData['hosts']) && is_array($previousData['hosts'])) {
                        $previousOnline = $previousData['hosts'];
                    }
                }
                $uncertain = array();
                $status = carefree_fc_probe_hosts_parallel($onlineHosts, 15, $uncertain);
                if (!empty($uncertain)) {
                    foreach ($uncertain as $host => $_) {
                        if (!empty($previousOnline[$host])) {
                            $status[$host] = true;
                        }
                    }
                }
                if (!empty($status)) {
                    @file_put_contents($onlineCacheFile, json_encode(array('time' => time(), 'hosts' => $status)));
                }
            }
            if (!empty($discoverHosts)) {
                carefree_fc_discover_feeds_background($discoverHosts, $cacheDir);
            }
            if (!empty($feedJobs)) {
                $urls = array_keys($feedJobs);
                $responses = carefree_fc_fetch_parallel($urls, 6, 3);
                foreach ($responses as $feedUrl => $res) {
                    if (empty($res['ok']) || empty($feedJobs[$feedUrl])) {
                        continue;
                    }
                    $job = $feedJobs[$feedUrl];
                    carefree_fc_save_feed_body($feedUrl, $job['friendKey'], $cacheDir, $res['body']);
                }
            }
        } catch (\Throwable $e) {
            // 后台更新失败不影响已输出的页面，下次过期会再次尝试。
        }
        @flock($lock, LOCK_UN);
        @fclose($lock);
    }

    function carefree_fc_queue_background_refresh($cacheDir, $feedJobs, $onlineHosts, $discoverHosts = array())
    {
        if (empty($feedJobs) && empty($onlineHosts) && empty($discoverHosts)) {
            return;
        }
        if (!function_exists('litespeed_finish_request') && !function_exists('fastcgi_finish_request')) {
            return;
        }
        register_shutdown_function(function () use ($cacheDir, $feedJobs, $onlineHosts, $discoverHosts) {
            ignore_user_abort(true);
            if (function_exists('session_id') && session_id() !== '') {
                @session_write_close();
            }
            if (function_exists('litespeed_finish_request')) {
                @litespeed_finish_request();
            } elseif (function_exists('fastcgi_finish_request')) {
                @fastcgi_finish_request();
            }
            carefree_fc_run_background_refresh($cacheDir, $feedJobs, $onlineHosts, $discoverHosts);
        });
    }
}

if (!function_exists('carefree_fc_clean_app_value')) {
    function carefree_fc_clean_app_value($value)
    {
        $value = trim((string) $value);
        $value = str_replace('**', '', $value);
        $value = preg_replace('/^[\s"\'“”‘’]+|[\s"\'“”‘’]+$/u', '', $value);
        $value = preg_replace('/\s+/u', ' ', (string) $value);
        return trim((string) $value);
    }

    function carefree_fc_app_field_map()
    {
        return array(
            'icon' => array('图标链接', '头像链接', '站点图标', '网站图标', '站点头像', '图标', '头像', 'favicon', 'logo', 'icon', 'avatar'),
            'name' => array('站点名称', '站点名字', '站点名', '站点', '网站名称', '网站名字', '网站名', '博客名称', '博客名字', '博客名', '名称', '站名', 'name'),
            'mail' => array('电子邮箱', '邮箱地址', '邮箱', 'email', 'e-mail', 'mail'),
            'link' => array('站点链接', '站点地址', '网站链接', '网站地址', '博客链接', '博客地址', '主页地址', '链接', '网址', '地址', 'url', 'link', 'site'),
            'desc' => array('一句话描述', '一句话简介', '站点描述', '站点介绍', '站点简介', '网站描述', '网站介绍', '网站简介', '博客描述', '博客介绍', '博客简介', '描述', '介绍', '简介', '签名', 'desc', 'description', 'bio'),
        );
    }

    function carefree_fc_normalize_app_url($url)
    {
        $url = trim((string) $url);
        if ($url === '') {
            return '';
        }
        if (strpos($url, '//') === 0) {
            $url = 'https:' . $url;
        }
        if (!preg_match('#^https?://#i', $url) && preg_match('#^[a-z0-9][a-z0-9.-]*\.[a-z]{2,}(?:[/:?#].*)?$#i', $url)) {
            $url = 'https://' . $url;
        }
        return preg_match('#^https?://#i', $url) ? $url : '';
    }

    function carefree_fc_parse_application($text, $author = '', $mail = '', $url = '')
    {
        $out = array('name' => '', 'link' => '', 'mail' => '', 'icon' => '', 'desc' => '');
        $text = str_replace("\r\n", "\n", (string) $text);
        $text = str_replace("\r", "\n", $text);
        $labelMap = array();
        $labels = array();
        foreach (carefree_fc_app_field_map() as $field => $list) {
            foreach ($list as $label) {
                $key = function_exists('mb_strtolower') ? mb_strtolower($label, 'UTF-8') : strtolower($label);
                $labelMap[$key] = $field;
                $labels[] = $label;
            }
        }
        usort($labels, function ($a, $b) {
            return strlen($b) - strlen($a);
        });

        $rest = array();
        foreach (explode("\n", $text) as $line) {
            $clean = trim($line);
            if ($clean === '') {
                continue;
            }
            $clean = preg_replace('/^[-*•·>]\s*/u', '', $clean);
            $clean = str_replace('**', '', $clean);
            $matchedField = '';
            $value = '';
            foreach ($labels as $label) {
                if (preg_match('/^' . preg_quote($label, '/') . '\s*[:：]\s*(.*)$/iu', $clean, $m)) {
                    $matchedField = $labelMap[function_exists('mb_strtolower') ? mb_strtolower($label, 'UTF-8') : strtolower($label)];
                    $value = $m[1];
                    break;
                }
                if (preg_match('/^' . preg_quote($label, '/') . '\s+(.+)$/iu', $clean, $m)) {
                    $matchedField = $labelMap[function_exists('mb_strtolower') ? mb_strtolower($label, 'UTF-8') : strtolower($label)];
                    $value = $m[1];
                    break;
                }
            }
            if ($matchedField !== '') {
                $value = carefree_fc_clean_app_value($value);
                if ($value !== '' && $out[$matchedField] === '') {
                    $out[$matchedField] = $value;
                }
                continue;
            }
            if (!preg_match('/已添加|互加|友链|友情链接|从博主|前来|来访|拜访/u', $clean)) {
                $rest[] = $clean;
            }
        }

        $hasAnyAppField = trim(implode('', $out)) !== '';
        if (!$hasAnyAppField && !preg_match('#https?://|[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}|[a-z0-9-]+\.[a-z]{2,}#i', $text)) {
            return $out;
        }
        if ($out['mail'] === '' && preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text, $mm)) {
            $out['mail'] = $mm[0];
        }
        if (($out['link'] === '' || $out['icon'] === '') && preg_match_all('#https?://[^\s<>"\'\x{3000}-\x{303f}）)】\]]+#iu', $text, $matches)) {
            foreach ($matches[0] as $candidate) {
                $candidate = rtrim($candidate, '.,;!?，。；！？');
                $normalized = carefree_fc_normalize_app_url($candidate);
                if ($normalized === '') {
                    continue;
                }
                $path = (string) parse_url($normalized, PHP_URL_PATH);
                $isIcon = (bool) preg_match('/(favicon|logo|avatar|icon|\.ico|\.svg|\.png|\.jpe?g|\.webp)$/i', $path);
                if ($isIcon && $out['icon'] === '') {
                    $out['icon'] = $normalized;
                } elseif (!$isIcon && $out['link'] === '') {
                    $out['link'] = $normalized;
                }
            }
        }

        $out['link'] = carefree_fc_normalize_app_url($out['link']);
        $out['icon'] = carefree_fc_normalize_app_url($out['icon']);
        if ($out['link'] === '') {
            $out['link'] = carefree_fc_normalize_app_url($url);
        }
        if ($out['mail'] === '') {
            $out['mail'] = trim((string) $mail);
        }
        if ($out['name'] === '') {
            $out['name'] = trim(strip_tags((string) $author));
        }
        if ($out['desc'] === '' && !empty($rest)) {
            $descBits = array();
            foreach ($rest as $line) {
                if (preg_match('#https?://|@#', $line)) {
                    continue;
                }
                $descBits[] = $line;
            }
            $out['desc'] = implode(' ', $descBits);
        }
        $out['name'] = carefree_fc_clean_app_value($out['name']);
        $out['mail'] = trim((string) $out['mail']);
        $out['icon'] = trim((string) $out['icon']);
        $out['desc'] = carefree_fc_clean_app_value($out['desc']);
        if (function_exists('mb_strlen') && mb_strlen($out['desc'], 'UTF-8') > 180) {
            $out['desc'] = mb_substr($out['desc'], 0, 180, 'UTF-8') . '…';
        }
        return $out;
    }

    function carefree_fc_app_avatar_url($app)
    {
        $icon = isset($app['icon']) ? trim((string) $app['icon']) : '';
        if ($icon !== '' && preg_match('#^https?://#i', $icon)) {
            return $icon;
        }
        $mail = isset($app['mail']) ? trim((string) $app['mail']) : '';
        if ($mail !== '' && function_exists('sleek_comment_avatar_url')) {
            $avatar = sleek_comment_avatar_url(0, 0, $mail, 64);
            if ($avatar !== '') {
                return $avatar;
            }
        }
        if ($icon !== '' && strpos($icon, '/') === 0) {
            return sleek_abs_url($icon);
        }
        return '';
    }
}

$fcIsAdmin = isset($this->user) && $this->user->hasLogin() && $this->user->pass('administrator', true);
$fcPermalink = (string) $this->permalink;
$fcApplyToken = '';
try {
    if (class_exists('\Widget\Security')) {
        $fcApplyToken = (string) \Widget\Security::alloc()->getToken($fcPermalink);
    }
} catch (\Throwable $e) {
    $fcApplyToken = '';
}

$fcRequestMethod = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
if ($fcRequestMethod === 'POST' && (isset($_POST['fc_apply_submit']) || isset($_POST['fc_apply_action']) || isset($_POST['fc_stranger_action']) || isset($_POST['fc_subscribe_action']))) {
    $fcGo = function ($query, $hash = '') use ($fcPermalink) {
        $url = $fcPermalink;
        if ($query !== '') {
            $url .= (strpos($url, '?') === false ? '?' : '&') . $query;
        }
        header('Location: ' . $url . $hash, true, 303);
        exit;
    };
    $fcPostStr = function ($key) {
        return isset($_POST[$key]) && is_scalar($_POST[$key]) ? (string) $_POST[$key] : '';
    };
    $fcPostedToken = $fcPostStr('_');
    $fcTokenOk = $fcApplyToken !== '' && $fcPostedToken !== '' && hash_equals($fcApplyToken, $fcPostedToken);

    if (isset($_POST['fc_apply_submit'])) {
        if (!$fcTokenOk) {
            $fcGo('fc_apply_error=1', '#comments');
        }
        if (!carefree_fc_captcha_check($fcPostStr('fc_captcha'))) {
            carefree_fc_captcha_session();
            $_SESSION['carefree_fc_apply_flash'] = array(
                'author' => $fcPostStr('author'),
                'mail' => $fcPostStr('mail'),
                'url' => $fcPostStr('url'),
                'fc_icon' => $fcPostStr('fc_icon'),
                'fc_desc' => $fcPostStr('fc_desc'),
                'paste' => $fcPostStr('text'),
                'exp' => time() + 300,
            );
            $fcGo('fc_apply_captcha=1', '#comments');
        }
        $fcSubmitName = carefree_fc_clean_app_value($fcPostStr('author'));
        $fcSubmitMail = trim($fcPostStr('mail'));
        $fcSubmitLink = carefree_fc_normalize_app_url($fcPostStr('url'));
        $fcSubmitIcon = carefree_fc_normalize_app_url($fcPostStr('fc_icon'));
        $fcSubmitDesc = carefree_fc_clean_app_value($fcPostStr('fc_desc'));
        if ($fcSubmitName === '' || $fcSubmitMail === '' || $fcSubmitLink === '') {
            $fcParsed = carefree_fc_parse_application($fcPostStr('text'), $fcSubmitName, $fcSubmitMail, $fcSubmitLink);
            if ($fcSubmitName === '') {
                $fcSubmitName = $fcParsed['name'];
            }
            if ($fcSubmitMail === '') {
                $fcSubmitMail = $fcParsed['mail'];
            }
            if ($fcSubmitLink === '') {
                $fcSubmitLink = $fcParsed['link'];
            }
            if ($fcSubmitIcon === '') {
                $fcSubmitIcon = $fcParsed['icon'];
            }
            if ($fcSubmitDesc === '') {
                $fcSubmitDesc = $fcParsed['desc'];
            }
        }
        $fcNameLen = function_exists('mb_strlen') ? mb_strlen($fcSubmitName, 'UTF-8') : strlen($fcSubmitName);
        if ($fcNameLen < 1 || $fcNameLen > 80 || $fcSubmitLink === '' || !filter_var($fcSubmitMail, FILTER_VALIDATE_EMAIL)) {
            $fcGo('fc_apply_error=1', '#comments');
        }
        if (function_exists('mb_strlen') && mb_strlen($fcSubmitDesc, 'UTF-8') > 180) {
            $fcSubmitDesc = mb_substr($fcSubmitDesc, 0, 180, 'UTF-8');
        }
        try {
            $fcApplyDb = \Typecho\Db::get();
            $fcNewHost = strtolower((string) parse_url($fcSubmitLink, PHP_URL_HOST));
            $fcNewHost = preg_replace('/^www\./i', '', $fcNewHost);
            $fcExistingRows = $fcApplyDb->fetchAll(
                $fcApplyDb->select('coid', 'author', 'mail', 'url', 'text', 'status')
                    ->from('table.comments')
                    ->where('cid = ?', (int) $this->cid)
                    ->where('type = ?', 'comment')
            );
            foreach ($fcExistingRows as $fcExistingRow) {
                $fcExistingStatus = isset($fcExistingRow['status']) ? (string) $fcExistingRow['status'] : '';
                if ($fcExistingStatus !== 'waiting' && $fcExistingStatus !== 'approved') {
                    continue;
                }
                $fcExistingApp = carefree_fc_parse_application(
                    isset($fcExistingRow['text']) ? $fcExistingRow['text'] : '',
                    isset($fcExistingRow['author']) ? $fcExistingRow['author'] : '',
                    isset($fcExistingRow['mail']) ? $fcExistingRow['mail'] : '',
                    isset($fcExistingRow['url']) ? $fcExistingRow['url'] : ''
                );
                if ($fcExistingApp['link'] !== '' && $fcNewHost !== '') {
                    $fcExistingHost = strtolower((string) parse_url($fcExistingApp['link'], PHP_URL_HOST));
                    $fcExistingHost = preg_replace('/^www\./i', '', $fcExistingHost);
                    if ($fcExistingHost !== '' && $fcExistingHost === $fcNewHost) {
                        $fcGo('fc_apply_duplicate=1', '#comments');
                    }
                }
            }
            $fcOwnerId = 1;
            $fcPostRow = $fcApplyDb->fetchRow($fcApplyDb->select('authorId')->from('table.contents')->where('cid = ?', (int) $this->cid)->limit(1));
            if (!empty($fcPostRow['authorId'])) {
                $fcOwnerId = (int) $fcPostRow['authorId'];
            }
            $fcCommentText = '名称：' . $fcSubmitName . "\n链接：" . $fcSubmitLink . "\n邮箱：" . $fcSubmitMail . "\n图标：" . $fcSubmitIcon . "\n描述：" . $fcSubmitDesc;
            $fcApplyDb->query($fcApplyDb->insert('table.comments')->rows(array(
                'cid' => (int) $this->cid,
                'created' => time(),
                'author' => $fcSubmitName,
                'authorId' => 0,
                'ownerId' => $fcOwnerId,
                'mail' => $fcSubmitMail,
                'url' => $fcSubmitLink,
                'ip' => isset($_SERVER['REMOTE_ADDR']) ? substr((string) $_SERVER['REMOTE_ADDR'], 0, 45) : '',
                'agent' => isset($_SERVER['HTTP_USER_AGENT']) ? substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 255) : '',
                'text' => $fcCommentText,
                'type' => 'comment',
                'status' => 'waiting',
                'parent' => 0,
                'likes' => 0,
            )));
        } catch (\Throwable $e) {
            $fcGo('fc_apply_error=1', '#comments');
        }
        $fcGo('fc_apply_submitted=1', '#comments');
    }

    if (isset($_POST['fc_apply_action'])) {
        if (!$fcIsAdmin) {
            http_response_code(403);
            exit('Forbidden');
        }
        if (!$fcTokenOk) {
            $fcGo('fc_apply_error=1', '#comments');
        }
        $fcAction = $fcPostStr('fc_apply_action');
        $fcTargetStatus = $fcAction === 'approve' ? 'approved' : ($fcAction === 'reject' ? 'spam' : '');
        $fcActionCoid = isset($_POST['coid']) ? (int) $_POST['coid'] : 0;
        if ($fcActionCoid <= 0 || $fcTargetStatus === '') {
            $fcGo('fc_apply_error=1', '#comments');
        }
        try {
            $fcApplyDb = \Typecho\Db::get();
            $fcActionRow = $fcApplyDb->fetchRow(
                $fcApplyDb->select('coid', 'cid', 'status', 'author', 'mail', 'url', 'text')
                    ->from('table.comments')
                    ->where('coid = ?', $fcActionCoid)
                    ->where('type = ?', 'comment')
                    ->limit(1)
            );
            if (!$fcActionRow || (int) $fcActionRow['cid'] !== (int) $this->cid) {
                $fcGo('fc_apply_error=1', '#comments');
            }
            $fcOldStatus = (string) $fcActionRow['status'];
            if ($fcOldStatus !== 'approved' && $fcTargetStatus === 'approved') {
                $fcActionApp = carefree_fc_parse_application(
                    isset($fcActionRow['text']) ? $fcActionRow['text'] : '',
                    isset($fcActionRow['author']) ? $fcActionRow['author'] : '',
                    isset($fcActionRow['mail']) ? $fcActionRow['mail'] : '',
                    isset($fcActionRow['url']) ? $fcActionRow['url'] : ''
                );
                $fcActionName = $fcActionApp['name'] !== '' ? $fcActionApp['name'] : trim(strip_tags((string) $fcActionRow['author']));
                $fcActionLink = $fcActionApp['link'] !== '' ? $fcActionApp['link'] : (string) $fcActionRow['url'];
                $fcActionImage = carefree_fc_app_avatar_url($fcActionApp);
                if (carefree_fc_add_link_row($fcActionName, $fcActionLink, isset($fcActionRow['mail']) ? $fcActionRow['mail'] : '', $fcActionImage, isset($fcActionApp['desc']) ? $fcActionApp['desc'] : '', 'carefree-apply:' . $fcActionCoid) === 'error') {
                    $fcGo('fc_apply_error=1', '#comments');
                }
            }
            if ($fcOldStatus !== $fcTargetStatus) {
                $fcApplyDb->query($fcApplyDb->update('table.comments')->rows(array('status' => $fcTargetStatus))->where('coid = ?', $fcActionCoid));
                if ($fcOldStatus === 'approved' && $fcTargetStatus !== 'approved') {
                    $fcApplyDb->query($fcApplyDb->update('table.contents')->expression('commentsNum', 'commentsNum - 1')->where('cid = ? AND commentsNum > 0', (int) $this->cid));
                    carefree_fc_remove_link_by_marker('carefree-apply:' . $fcActionCoid);
                } elseif ($fcOldStatus !== 'approved' && $fcTargetStatus === 'approved') {
                    $fcApplyDb->query($fcApplyDb->update('table.contents')->expression('commentsNum', 'commentsNum + 1')->where('cid = ?', (int) $this->cid));
                }
            }
        } catch (\Throwable $e) {
            $fcGo('fc_apply_error=1', '#comments');
        }
        $fcGo('fc_apply_updated=' . ($fcTargetStatus === 'approved' ? 'approved' : 'rejected'), '#comments');
    }

    if (isset($_POST['fc_subscribe_action'])) {
        if (!$fcIsAdmin) {
            http_response_code(403);
            exit('Forbidden');
        }
        if (!$fcTokenOk) {
            $fcGo('fc_subscribe_updated=error');
        }
        $fcSubAction = $fcPostStr('fc_subscribe_action');
        $fcSubHostRaw = strtolower(trim($fcPostStr('fc_subscribe_host')));
        $fcSubHost = carefree_fc_host('https://' . preg_replace('/[^a-z0-9.\-]/i', '', $fcSubHostRaw));
        if ($fcSubHost === '' || !in_array($fcSubAction, array('pause', 'resume'), true)) {
            $fcGo('fc_subscribe_updated=error');
        }
        carefree_fc_set_host_paused($fcSubHost, $fcSubAction === 'pause');
        $fcGo('fc_subscribe_updated=' . ($fcSubAction === 'pause' ? 'paused' : 'resumed'));
    }

    if (isset($_POST['fc_stranger_action'])) {
        if (!$fcIsAdmin) {
            http_response_code(403);
            exit('Forbidden');
        }
        if (!$fcTokenOk) {
            $fcGo('fc_stranger_error=1', '#fc-friend-list');
        }
        $fcStrangerAction = $fcPostStr('fc_stranger_action');
        $fcStrangerHost = strtolower(trim($fcPostStr('fc_stranger_host')));
        $fcStrangerHost = preg_replace('/^www\./i', '', $fcStrangerHost);
        if ($fcStrangerHost === '' || !preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)+$/i', $fcStrangerHost) || !in_array($fcStrangerAction, array('add', 'delete'), true)) {
            $fcGo('fc_stranger_error=1', '#fc-friend-list');
        }
        if ($fcStrangerAction === 'add') {
            $fcStrangerRow = carefree_fc_comment_friend_by_host($fcStrangerHost);
            if (!$fcStrangerRow) {
                $fcGo('fc_stranger_error=1', '#fc-friend-list');
            }
            $fcLinkResult = carefree_fc_add_link_row($fcStrangerRow['name'], $fcStrangerRow['url'], $fcStrangerRow['mail'], $fcStrangerRow['avatar'], $fcStrangerRow['desc'], 'carefree-stranger:' . $fcStrangerHost);
            if ($fcLinkResult === 'error') {
                $fcGo('fc_stranger_error=1', '#fc-friend-list');
            }
            carefree_fc_unhide_stranger($fcStrangerHost);
            $fcGo('fc_stranger_updated=added', '#fc-friend-list');
        }
        carefree_fc_hide_stranger($fcStrangerHost);
        $fcGo('fc_stranger_updated=deleted', '#fc-friend-list');
    }
}

$sleekFromPlugin = function_exists('sleek_links_items');
$sleekLinks = $sleekFromPlugin ? sleek_links_items() : array();

if (empty($sleekLinks)) {
    try {
        $sleekDb = \Typecho\Db::get();
        $sleekPrefix = $sleekDb->getPrefix();
        $sleekRows = $sleekDb->fetchAll(
            $sleekDb->select()
                ->from('table.links')
                ->where('state = ?', 1)
                ->order($sleekPrefix . 'links.order', \Typecho\Db::SORT_ASC)
        );
        foreach ($sleekRows as $sleekRow) {
            $sleekLinks[] = array(
                'name' => trim((string) $sleekRow['name']),
                'url' => trim((string) $sleekRow['url']),
                'desc' => trim((string) $sleekRow['description']),
                'avatar' => trim((string) $sleekRow['image']),
                'sort' => trim((string) $sleekRow['sort']),
            );
        }
    } catch (\Throwable $e) {
        $sleekLinks = array();
    }
}

$fcCacheDir = carefree_fc_cache_dir();
$sleekLinks = carefree_fc_merge_comment_friends($sleekLinks);
$fcPausedHosts = carefree_fc_paused_hosts();
$fcRefresh = isset($_GET['fc_refresh']);
$fcOnlineStale = false;
$fcOnlineHosts = array_diff_key(carefree_fc_online_hosts($sleekLinks), $fcPausedHosts);
$fcOnlineMap = carefree_fc_site_online_map($sleekLinks, $fcCacheDir, $fcRefresh, $fcOnlineStale, $fcPausedHosts);

$fcDefs = array();
foreach ($sleekLinks as $sleekLink) {
    $fcAuto = !empty($sleekLink['auto']);
    $fcName = trim(strip_tags((string) $sleekLink['name']));
    $fcUrl = trim((string) $sleekLink['url']);
    if ($fcName === '' || $fcUrl === '') {
        continue;
    }
    $fcDesc = trim(strip_tags((string) $sleekLink['desc']));
    $fcAvatar = trim((string) $sleekLink['avatar']);
    $fcKey = 'f' . substr(md5($fcUrl), 0, 8);
    $fcHostKey = carefree_fc_host($fcUrl);
    $fcPaused = isset($fcPausedHosts[$fcHostKey]);
    $fcFeedUrl = $fcPaused ? '' : carefree_fc_resolve_feed($fcUrl, $fcCacheDir, !$fcAuto);
    $fcCached = null;
    if ($fcFeedUrl !== '') {
        $fcFeedCacheFile = $fcCacheDir . '/feed-' . md5($fcFeedUrl) . '.json';
        if (is_file($fcFeedCacheFile)) {
            $fcCachedRaw = @file_get_contents($fcFeedCacheFile);
            $fcCachedData = json_decode((string) $fcCachedRaw, true);
            if (is_array($fcCachedData)) {
                $fcCached = $fcCachedData;
            }
        }
    }
    $fcItems = array();
    if (!$fcPaused && is_array($fcCached) && isset($fcCached['items']) && is_array($fcCached['items'])) {
        $fcItems = array_slice($fcCached['items'], 0, 5);
        foreach ($fcItems as $fcItemIndex => $fcItem) {
            $fcItems[$fcItemIndex]['friend'] = $fcKey;
        }
    }
    $fcStale = !$fcPaused && $fcFeedUrl !== '' && (
        $fcRefresh ||
        !is_array($fcCached) ||
        !isset($fcCached['time']) ||
        (time() - (int) $fcCached['time']) >= 1800
    );
    $fcDefs[] = array(
        'key' => $fcKey,
        'name' => $fcName,
        'url' => $fcUrl,
        'desc' => $fcDesc,
        'avatar' => $fcAvatar,
        'feed_url' => $fcFeedUrl,
        'items' => $fcItems,
        'stale' => $fcStale,
        'auto' => $fcAuto,
        'paused' => $fcPaused,
        'host' => $fcHostKey,
        'stranger' => !empty($sleekLink['stranger']),
        'stranger_host' => isset($sleekLink['stranger_host']) ? (string) $sleekLink['stranger_host'] : '',
    );
}

$fcDiscoverHosts = isset($GLOBALS['carefree_fc_pending_discovery']) && is_array($GLOBALS['carefree_fc_pending_discovery'])
    ? $GLOBALS['carefree_fc_pending_discovery']
    : array();
foreach ($fcPausedHosts as $fcPausedHost => $_) {
    unset($fcDiscoverHosts[$fcPausedHost]);
}

$fcSyncUrls = array();
$fcBgJobs = array();
foreach ($fcDefs as $fcDef) {
    if ($fcDef['feed_url'] === '') {
        continue;
    }
    if ($fcRefresh || empty($fcDef['items'])) {
        $fcSyncUrls[$fcDef['feed_url']] = true;
    } elseif ($fcDef['stale']) {
        $fcBgJobs[$fcDef['feed_url']] = array('friendKey' => $fcDef['key']);
    }
}

// 首次访问或手动刷新：并发抓取，最多等几秒；已有缓存过期时先秒开页面，后台再更新。
if (!empty($fcSyncUrls)) {
    $fcResponses = carefree_fc_fetch_parallel(array_keys($fcSyncUrls), $fcRefresh ? 6 : 4, 2);
    foreach ($fcDefs as $fcDefIndex => $fcDef) {
        $fcFeedUrl = $fcDef['feed_url'];
        if ($fcFeedUrl === '') {
            continue;
        }
        $fcFeedCacheFile = $fcCacheDir . '/feed-' . md5($fcFeedUrl) . '.json';
        if (empty($fcResponses[$fcFeedUrl]['ok'])) {
            if (!is_file($fcFeedCacheFile)) {
                @file_put_contents($fcFeedCacheFile, json_encode(array('time' => time(), 'feed' => $fcFeedUrl, 'items' => array())));
            }
            continue;
        }
        $fcNewItems = carefree_fc_save_feed_body($fcFeedUrl, $fcDef['key'], $fcCacheDir, $fcResponses[$fcFeedUrl]['body']);
        if (!empty($fcNewItems)) {
            foreach ($fcNewItems as $fcNewIndex => $fcNewItem) {
                $fcNewItems[$fcNewIndex]['friend'] = $fcDef['key'];
            }
            $fcDefs[$fcDefIndex]['items'] = $fcNewItems;
        } elseif (!is_file($fcFeedCacheFile)) {
            @file_put_contents($fcFeedCacheFile, json_encode(array('time' => time(), 'feed' => $fcFeedUrl, 'items' => array())));
        }
    }
}

if (!$fcRefresh && (!empty($fcBgJobs) || $fcOnlineStale || !empty($fcDiscoverHosts))) {
    carefree_fc_queue_background_refresh($fcCacheDir, $fcBgJobs, $fcOnlineStale ? $fcOnlineHosts : array(), $fcDiscoverHosts);
}

$fcFriends = array();
$fcPosts = array();
$fcOrder = 0;

foreach ($fcDefs as $fcDef) {
    $fcName = $fcDef['name'];
    $fcUrl = $fcDef['url'];
    $fcDesc = $fcDef['desc'];
    $fcAvatar = $fcDef['avatar'];
    $fcKey = $fcDef['key'];
    $fcFeedUrl = $fcDef['feed_url'];
    $fcItems = $fcDef['items'];

    $fcLatest = 0;
    foreach ($fcItems as $fcItem) {
        $ts = isset($fcItem['ts']) ? (int) $fcItem['ts'] : 0;
        if ($ts > $fcLatest) {
            $fcLatest = $ts;
        }
        $fcPosts[] = array(
            'friend' => $fcKey,
            'title' => isset($fcItem['title']) ? (string) $fcItem['title'] : '',
            'link' => isset($fcItem['link']) ? (string) $fcItem['link'] : $fcUrl,
            'ts' => $ts,
            'excerpt' => isset($fcItem['excerpt']) ? (string) $fcItem['excerpt'] : '',
            'images' => isset($fcItem['images']) && is_array($fcItem['images']) ? $fcItem['images'] : array(),
            'friend_name' => $fcName,
            'friend_url' => $fcUrl,
            'friend_avatar' => $fcAvatar,
            'friend_tone' => carefree_fc_tone($fcName),
            'friend_host' => carefree_fc_host_label($fcUrl),
        );
    }

    $fcFriends[] = array(
        'key' => $fcKey,
        'name' => $fcName,
        'url' => $fcUrl,
        'desc' => $fcDesc,
        'avatar' => $fcAvatar,
        'tone' => carefree_fc_tone($fcName),
        'order' => $fcOrder++,
        'has_feed' => $fcFeedUrl !== '',
        'latest_ts' => $fcLatest,
        'online' => !empty($fcOnlineMap[carefree_fc_host($fcUrl)]),
        'paused' => !empty($fcDef['paused']),
        'host' => carefree_fc_host($fcUrl),
        'stranger' => !empty($fcDef['stranger']),
        'stranger_host' => isset($fcDef['stranger_host']) ? (string) $fcDef['stranger_host'] : '',
    );
}

usort($fcFriends, function ($a, $b) {
    if ($a['latest_ts'] === $b['latest_ts']) {
        return $a['order'] - $b['order'];
    }
    return $b['latest_ts'] > $a['latest_ts'] ? 1 : -1;
});

usort($fcPosts, function ($a, $b) {
    if ($a['ts'] === $b['ts']) {
        return 0;
    }
    return $b['ts'] > $a['ts'] ? 1 : -1;
});

$fcLiveCount = 0;
$fcNoFeedCount = 0;
$fcOnlineCount = 0;
foreach ($fcFriends as $fcFriend) {
    if ($fcFriend['has_feed']) {
        $fcLiveCount++;
    } else {
        $fcNoFeedCount++;
    }
    if (!empty($fcFriend['online'])) {
        $fcOnlineCount++;
    }
}
$fcPostCount = count($fcPosts);
$fcStrangers = array();
$fcRealFriends = array();
foreach ($fcFriends as $fcFriendItem) {
    if (!empty($fcFriendItem['stranger'])) {
        $fcStrangers[] = $fcFriendItem;
    } else {
        $fcRealFriends[] = $fcFriendItem;
    }
}
$fcFriends = $fcRealFriends;
$fcFriendCount = count($fcFriends);
$fcStrangerCount = count($fcStrangers);
$fcFriendTotal = $fcFriendCount + $fcStrangerCount;

$fcApplications = array();
$fcRecentApps = array();
try {
    $fcApplyDb = \Typecho\Db::get();
    $fcApplyRows = $fcApplyDb->fetchAll(
        $fcApplyDb->select('coid', 'author', 'mail', 'url', 'text', 'created', 'status')
            ->from('table.comments')
            ->where('cid = ?', (int) $this->cid)
            ->where('type = ?', 'comment')
            ->order('created', \Typecho\Db::SORT_DESC)
            ->order('coid', \Typecho\Db::SORT_DESC)
    );
    foreach ($fcApplyRows as $fcApplyRow) {
        $fcRowStatus = isset($fcApplyRow['status']) ? (string) $fcApplyRow['status'] : '';
        if ($fcRowStatus !== 'waiting' && $fcRowStatus !== 'approved' && $fcRowStatus !== 'spam') {
            continue;
        }
        $fcApp = carefree_fc_parse_application(
            isset($fcApplyRow['text']) ? $fcApplyRow['text'] : '',
            isset($fcApplyRow['author']) ? $fcApplyRow['author'] : '',
            isset($fcApplyRow['mail']) ? $fcApplyRow['mail'] : '',
            isset($fcApplyRow['url']) ? $fcApplyRow['url'] : ''
        );
        if ($fcApp['link'] === '' && $fcApp['desc'] === '') {
            continue;
        }
        $fcApp['coid'] = isset($fcApplyRow['coid']) ? (int) $fcApplyRow['coid'] : 0;
        $fcApp['created'] = isset($fcApplyRow['created']) ? (int) $fcApplyRow['created'] : 0;
        $fcApp['status'] = $fcRowStatus;
        $fcApp['name'] = $fcApp['name'] !== '' ? $fcApp['name'] : '匿名站点';
        $fcApp['avatar_url'] = carefree_fc_app_avatar_url($fcApp);
        $fcApp['tone'] = carefree_fc_tone($fcApp['name']);
        $fcApp['initial'] = function_exists('mb_substr') ? mb_substr($fcApp['name'], 0, 1, 'UTF-8') : substr($fcApp['name'], 0, 1);
        if ($fcIsAdmin) {
            $fcApplications[] = $fcApp;
        }
        // 页头「最近申请」面向所有访客：只展示待审核申请，审核通过后转入左侧好友栏并不再在页头显示。
        if ($fcRowStatus === 'waiting' && $fcApp['link'] !== '') {
            $fcRecentApps[] = $fcApp;
        }
    }
    if ($fcIsAdmin) {
        usort($fcApplications, function ($a, $b) {
            $rank = array('waiting' => 0, 'approved' => 1, 'spam' => 2);
            $ra = isset($rank[$a['status']]) ? $rank[$a['status']] : 3;
            $rb = isset($rank[$b['status']]) ? $rank[$b['status']] : 3;
            if ($ra !== $rb) {
                return $ra - $rb;
            }
            if ($a['created'] === $b['created']) {
                return $b['coid'] - $a['coid'];
            }
            return $b['created'] - $a['created'];
        });
    }
    usort($fcRecentApps, function ($a, $b) {
        if ($a['created'] === $b['created']) {
            return $b['coid'] - $a['coid'];
        }
        return $b['created'] - $a['created'];
    });
    if ($fcIsAdmin) {
        // 管理员：最近申请头像展示最近 6 条申请（待审核优先），点击头像直接审核。
        $fcRecentApps = array_slice($fcApplications, 0, 6);
    } else {
        $fcRecentApps = array_slice($fcRecentApps, 0, 6);
    }
} catch (\Throwable $e) {
    $fcApplications = array();
    $fcRecentApps = array();
}
$fcApplyCount = count($fcApplications);
$fcPendingCount = 0;
foreach ($fcApplications as $fcCountItem) {
    if ($fcCountItem['status'] === 'waiting') {
        $fcPendingCount++;
    }
}
$fcReviewAppsData = array();
if ($fcIsAdmin) {
    foreach ($fcApplications as $fcReviewApp) {
        $fcReviewStatus = isset($fcReviewApp['status']) ? (string) $fcReviewApp['status'] : 'waiting';
        $fcReviewLabel = $fcReviewStatus === 'approved' ? '已通过' : ($fcReviewStatus === 'spam' ? '未通过' : '待审核');
        $fcReviewAppsData[] = array(
            'coid' => (int) $fcReviewApp['coid'],
            'name' => (string) $fcReviewApp['name'],
            'link' => (string) $fcReviewApp['link'],
            'mail' => (string) $fcReviewApp['mail'],
            'icon' => (string) $fcReviewApp['icon'],
            'desc' => (string) $fcReviewApp['desc'],
            'status' => $fcReviewStatus,
            'statusLabel' => $fcReviewLabel,
            'createdLabel' => $fcReviewApp['created'] > 0 ? date('Y-m-d H:i', (int) $fcReviewApp['created']) : '',
            'createdIso' => $fcReviewApp['created'] > 0 ? date('c', (int) $fcReviewApp['created']) : '',
            'avatar' => $fcReviewApp['avatar_url'] !== '' ? sleek_abs_url($fcReviewApp['avatar_url']) : '',
            'initial' => (string) $fcReviewApp['initial'],
            'tone' => (string) $fcReviewApp['tone'],
        );
    }
}

$fcApplyPrefill = array(
    'author' => '',
    'mail' => '',
    'url' => '',
    'fc_icon' => '',
    'fc_desc' => '',
    'paste' => '',
);
$fcApplyAutoOpen = false;
if (isset($_GET['fc_apply_captcha'])) {
    carefree_fc_captcha_session();
    if (!empty($_SESSION['carefree_fc_apply_flash']) && is_array($_SESSION['carefree_fc_apply_flash'])) {
        $fcFlash = $_SESSION['carefree_fc_apply_flash'];
        unset($_SESSION['carefree_fc_apply_flash']);
        if ((int) ($fcFlash['exp'] ?? 0) >= time()) {
            foreach (array('author', 'mail', 'url', 'fc_icon', 'fc_desc', 'paste') as $fcFlashKey) {
                $fcApplyPrefill[$fcFlashKey] = isset($fcFlash[$fcFlashKey]) && is_scalar($fcFlash[$fcFlashKey])
                    ? (string) $fcFlash[$fcFlashKey]
                    : '';
            }
            $fcApplyAutoOpen = true;
        }
    }
}

$fcApplyNotice = '';
$fcApplyNoticeType = 'success';
if (isset($_GET['fc_apply_submitted'])) {
    $fcApplyNotice = '申请已提交，管理员审核通过后会加入友圈。';
} elseif (isset($_GET['fc_apply_duplicate'])) {
    $fcApplyNotice = '这个站点已经提交过申请，请等待管理员审核。';
    $fcApplyNoticeType = 'info';
} elseif (isset($_GET['fc_apply_updated']) && $fcIsAdmin) {
    if ($_GET['fc_apply_updated'] === 'approved') {
        $fcApplyNotice = '已通过该申请，站点已加入友圈。';
    } else {
        $fcApplyNotice = '已设为不通过，不会显示在友圈。';
        $fcApplyNoticeType = 'info';
    }
} elseif (isset($_GET['fc_apply_captcha'])) {
    $fcApplyNotice = '数字验证码不正确或已过期，请重新输入。';
    $fcApplyNoticeType = 'error';
} elseif (isset($_GET['fc_apply_error'])) {
    $fcApplyNotice = '操作未完成，请检查信息后重试。';
    $fcApplyNoticeType = 'error';
}

$fcStrangerNotice = '';
$fcStrangerNoticeType = 'success';
if (isset($_GET['fc_stranger_updated'])) {
    if ($_GET['fc_stranger_updated'] === 'added') {
        $fcStrangerNotice = '已加入友链，并移入左侧好友栏。';
    } elseif ($_GET['fc_stranger_updated'] === 'deleted') {
        $fcStrangerNotice = '已从友圈移除该陌生人。';
        $fcStrangerNoticeType = 'info';
    }
} elseif (isset($_GET['fc_stranger_error'])) {
    $fcStrangerNotice = '操作未完成，请稍后重试。';
    $fcStrangerNoticeType = 'error';
}

$fcSubscribeNotice = '';
$fcSubscribeNoticeType = 'success';
if (isset($_GET['fc_subscribe_updated'])) {
    $fcSubscribeValue = is_scalar($_GET['fc_subscribe_updated']) ? (string) $_GET['fc_subscribe_updated'] : '';
    if ($fcSubscribeValue === 'paused') {
        $fcSubscribeNotice = '已暂停订阅，不再抓取该站点内容。';
    } elseif ($fcSubscribeValue === 'resumed') {
        $fcSubscribeNotice = '已恢复订阅，下次同步会继续抓取。';
    } else {
        $fcSubscribeNotice = '操作未完成，请稍后重试。';
        $fcSubscribeNoticeType = 'error';
    }
}

$fcRefreshSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11a8 8 0 1 0-2.3 5.7"/><path d="M20 5v6h-6"/></svg>';
$fcLinkSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M10 13a5 5 0 0 0 7.5.5l2-2a5 5 0 0 0-7-7l-1.2 1.2"/><path d="M14 11a5 5 0 0 0-7.5-.5l-2 2a5 5 0 0 0 7 7l1.2-1.2"/></svg>';
$fcPlusSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>';
$fcArrowSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
$this->need('header.php');
?>
<main class="fc-page">
  <header class="fc-head<?php echo !empty($fcRecentApps) ? ' has-recent' : ''; ?>">
    <div>
      <div class="fc-eyebrow">FRIENDS CIRCLE · 友链聚合</div>
      <div class="fc-title-line">
        <h1 class="fc-title">友圈</h1>
        <span class="fc-tagline">看看老朋友们最近在写什么 · <?php echo $fcFriendTotal; ?> 位好友 · <?php echo $fcOnlineCount; ?> 人在线 / <?php echo $fcLiveCount; ?> 个订阅源</span>
      </div>
    </div>
<?php if (!empty($fcRecentApps)): ?>
    <div class="fc-recent-apps" aria-label="最近申请">
      <div class="fc-recent-title">最近申请</div>
      <div class="fc-recent-list">
<?php foreach ($fcRecentApps as $fcRecentApp): ?>
<?php
      $fcRecentStatus = isset($fcRecentApp['status']) ? (string) $fcRecentApp['status'] : 'waiting';
      $fcRecentPending = $fcRecentStatus === 'waiting';
      $fcRecentRejected = $fcRecentStatus === 'spam';
      $fcRecentLabel = $fcRecentPending ? '待审核' : ($fcRecentRejected ? '未通过' : '已通过');
      $fcRecentTitle = $fcIsAdmin
          ? ('审核申请：' . $fcRecentApp['name'] . ' · ' . $fcRecentLabel)
          : ($fcRecentApp['name'] . ($fcRecentPending ? ' · 待审核' : '') . ' · ' . $fcRecentApp['link']);
      $fcRecentAria = $fcRecentApp['name'] . ($fcRecentPending ? '（待审核）' : '');
?>
<?php if ($fcIsAdmin): ?>
        <button type="button" class="fc-recent-app<?php echo $fcRecentPending ? ' is-pending' : ''; ?>" data-fc-review-open="<?php echo (int) $fcRecentApp['coid']; ?>" title="<?php echo carefree_fc_e($fcRecentTitle); ?>" aria-label="<?php echo carefree_fc_e($fcRecentAria); ?>">
<?php else: ?>
        <a class="fc-recent-app<?php echo $fcRecentPending ? ' is-pending' : ''; ?>" href="<?php echo carefree_fc_e($fcRecentApp['link']); ?>" target="_blank" rel="noopener nofollow" title="<?php echo carefree_fc_e($fcRecentTitle); ?>" aria-label="<?php echo carefree_fc_e($fcRecentAria); ?>">
<?php endif; ?>
          <span class="fc-recent-avatar" style="--tone:<?php echo carefree_fc_e($fcRecentApp['tone']); ?>"><?php if ($fcRecentApp['avatar_url'] !== ''): ?><img src="<?php echo carefree_fc_e(sleek_abs_url($fcRecentApp['avatar_url'])); ?>" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.style.display='none'"><?php endif; ?><?php echo carefree_fc_e($fcRecentApp['initial']); ?></span>
<?php if ($fcRecentPending): ?>
          <span class="fc-recent-pending" aria-hidden="true"></span>
<?php elseif ($fcRecentRejected): ?>
          <span class="fc-recent-reject" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M6 6l12 12M18 6 6 18"/></svg></span>
<?php else: ?>
          <span class="fc-recent-check" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg></span>
<?php endif; ?>
<?php if ($fcIsAdmin): ?>
        </button>
<?php else: ?>
        </a>
<?php endif; ?>
<?php endforeach; ?>
      </div>
    </div>
<?php endif; ?>
    <div class="fc-head-actions">
      <a class="fc-btn" id="fc-refresh" href="?fc_refresh=1#fc-feed" title="刷新好友动态"><?php echo $fcRefreshSvg; ?><span>刷新动态</span></a>
      <button type="button" class="fc-btn primary" data-links-apply><?php echo $fcPlusSvg; ?><span>申请友链</span></button>
    </div>
  </header>

  <div class="fc-layout">
    <aside class="fc-side" aria-label="友链列表">
      <div class="fc-side-head">
        <div class="fc-side-row"><div class="fc-side-title">我的好友<span><?php echo $fcFriendCount; ?></span></div><span class="fc-side-sort"><i></i><?php echo $fcOnlineCount; ?> 在线</span></div>
        <label class="fc-search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg><input type="search" id="fc-search" placeholder="搜索好友…" aria-label="搜索好友"></label>
      </div>
      <div class="fc-filters" role="group" aria-label="筛选好友">
        <button type="button" class="fc-filter is-active" data-filter="all">全部</button>
        <button type="button" class="fc-filter" data-filter="live">有更新<em><?php echo $fcLiveCount; ?></em></button>
        <button type="button" class="fc-filter" data-filter="nofeed">暂无订阅<em><?php echo $fcNoFeedCount; ?></em></button>
      </div>
<?php if ($fcSubscribeNotice !== ''): ?>
      <div class="fc-stranger-toast is-<?php echo carefree_fc_e($fcSubscribeNoticeType); ?>" role="status"><span class="fc-stranger-toast-dot" aria-hidden="true"></span><span><?php echo carefree_fc_e($fcSubscribeNotice); ?></span></div>
<?php endif; ?>
<?php if ($fcStrangerNotice !== ''): ?>
      <div class="fc-stranger-toast is-<?php echo carefree_fc_e($fcStrangerNoticeType); ?>" role="status"><span class="fc-stranger-toast-dot" aria-hidden="true"></span><span><?php echo carefree_fc_e($fcStrangerNotice); ?></span></div>
<?php endif; ?>
      <div class="fc-friend-list" id="fc-friend-list">
<?php foreach ($fcFriends as $fcFriend): ?>
<?php
    $fcPaused = !empty($fcFriend['paused']);
    $fcLive = !$fcPaused && $fcFriend['has_feed'];
    $fcTimeText = $fcPaused ? '停止抓取' : ($fcFriend['latest_ts'] > 0 ? carefree_fc_time_ago($fcFriend['latest_ts']) : ($fcFriend['has_feed'] ? '暂无更新' : '暂无订阅'));
    $fcIsOnline = !empty($fcFriend['online']);
    $fcHost = carefree_fc_host_label($fcFriend['url']);
    $fcPresenceClass = $fcPaused ? 'is-paused' : ($fcIsOnline ? 'is-online' : 'is-offline');
    $fcPresenceText = $fcPaused ? '已暂停' : ($fcIsOnline ? '在线' : '离线');
    $fcPresenceTitle = $fcPaused ? '订阅已暂停 · 不再抓取该站点内容' : ($fcIsOnline ? '在线 · 链接可访问' : '离线 · 链接不可访问');
    $fcPauseAction = $fcPaused ? 'resume' : 'pause';
?>
        <div class="fc-friend-row<?php echo $fcPaused ? ' is-paused' : ''; ?>">
          <button type="button" class="fc-friend" data-friend="<?php echo carefree_fc_e($fcFriend['key']); ?>" data-online="<?php echo $fcIsOnline ? '1' : '0'; ?>" data-live="<?php echo $fcLive ? '1' : '0'; ?>" data-paused="<?php echo $fcPaused ? '1' : '0'; ?>" data-url="<?php echo carefree_fc_e($fcFriend['url']); ?>">
            <span class="fc-avatar" style="--tone:<?php echo carefree_fc_e($fcFriend['tone']); ?>"><?php if ($fcFriend['avatar'] !== ''): ?><img src="<?php echo carefree_fc_e(sleek_abs_url($fcFriend['avatar'])); ?>" alt="" loading="lazy" referrerpolicy="no-referrer"><?php endif; ?><?php echo carefree_fc_e(function_exists('mb_substr') ? mb_substr($fcFriend['name'], 0, 1, 'UTF-8') : substr($fcFriend['name'], 0, 1)); ?></span>
            <span class="fc-friend-info"><span class="fc-friend-name"><?php echo carefree_fc_e($fcFriend['name']); ?></span><span class="fc-friend-desc"><?php echo carefree_fc_e($fcFriend['desc'] !== '' ? $fcFriend['desc'] : $fcHost); ?></span></span>
            <span class="fc-friend-side"><span class="fc-presence <?php echo $fcPresenceClass; ?>" title="<?php echo carefree_fc_e($fcPresenceTitle); ?>"><i></i><?php echo $fcPresenceText; ?></span><span class="fc-friend-time"><?php echo carefree_fc_e($fcTimeText); ?></span></span>
          </button>
<?php if ($fcIsAdmin): ?>
          <form method="post" action="<?php echo carefree_fc_e($fcPermalink); ?>" class="fc-pause-form">
            <input type="hidden" name="_" value="<?php echo carefree_fc_e($fcApplyToken); ?>">
            <input type="hidden" name="fc_subscribe_host" value="<?php echo carefree_fc_e($fcFriend['host']); ?>">
            <button type="submit" name="fc_subscribe_action" value="<?php echo $fcPauseAction; ?>" class="fc-pause-toggle<?php echo $fcPaused ? ' is-paused' : ''; ?>" aria-label="<?php echo carefree_fc_e(($fcPaused ? '恢复订阅' : '暂停订阅') . ' ' . $fcFriend['name']); ?>" title="<?php echo carefree_fc_e($fcPaused ? '恢复订阅' : '暂停订阅'); ?>">
<?php if ($fcPaused): ?>
              <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8.5 5.6v12.8a1 1 0 0 0 1.52.85l10.1-6.4a1 1 0 0 0 0-1.7L10.02 4.75A1 1 0 0 0 8.5 5.6Z"/></svg>
<?php else: ?>
              <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="7" y="5" width="3.6" height="14" rx="1.2"/><rect x="13.4" y="5" width="3.6" height="14" rx="1.2"/></svg>
<?php endif; ?>
            </button>
          </form>
<?php endif; ?>
        </div>
<?php endforeach; ?>
      </div>
<?php if (!empty($fcStrangers)): ?>
      <div class="fc-stranger-group" id="fc-stranger-group">
        <div class="fc-stranger-head">
          <span class="fc-stranger-title"><i aria-hidden="true"></i>陌生人<em><?php echo $fcStrangerCount; ?></em></span>
          <span class="fc-stranger-hint">评论外链 · 未申请友链</span>
        </div>
        <div class="fc-friend-list fc-stranger-list" id="fc-stranger-list">
<?php foreach ($fcStrangers as $fcStranger): ?>
<?php
    $fcSTimeText = $fcStranger['latest_ts'] > 0 ? carefree_fc_time_ago($fcStranger['latest_ts']) : ($fcStranger['has_feed'] ? '暂无更新' : '暂无订阅');
    $fcSIsOnline = !empty($fcStranger['online']);
    $fcSHost = carefree_fc_host_label($fcStranger['url']);
    $fcSInitial = function_exists('mb_substr') ? mb_substr($fcStranger['name'], 0, 1, 'UTF-8') : substr($fcStranger['name'], 0, 1);
?>
          <div class="fc-friend-row" data-stranger-row>
            <button type="button" class="fc-friend fc-stranger" data-friend="<?php echo carefree_fc_e($fcStranger['key']); ?>" data-online="<?php echo $fcSIsOnline ? '1' : '0'; ?>" data-live="<?php echo $fcStranger['has_feed'] ? '1' : '0'; ?>" data-url="<?php echo carefree_fc_e($fcStranger['url']); ?>" data-stranger-host="<?php echo carefree_fc_e($fcStranger['stranger_host'] !== '' ? $fcStranger['stranger_host'] : $fcSHost); ?>">
              <span class="fc-avatar" style="--tone:<?php echo carefree_fc_e($fcStranger['tone']); ?>"><?php if ($fcStranger['avatar'] !== ''): ?><img src="<?php echo carefree_fc_e(sleek_abs_url($fcStranger['avatar'])); ?>" alt="" loading="lazy" referrerpolicy="no-referrer"><?php endif; ?><?php echo carefree_fc_e($fcSInitial); ?></span>
              <span class="fc-friend-info"><span class="fc-friend-name"><?php echo carefree_fc_e($fcStranger['name']); ?></span><span class="fc-friend-desc"><?php echo carefree_fc_e($fcStranger['desc'] !== '' ? $fcStranger['desc'] : $fcSHost); ?></span></span>
              <span class="fc-friend-side"><span class="fc-presence <?php echo $fcSIsOnline ? 'is-online' : 'is-offline'; ?>" title="<?php echo $fcSIsOnline ? '在线 · 链接可访问' : '离线 · 链接不可访问'; ?>"><i></i><?php echo $fcSIsOnline ? '在线' : '离线'; ?></span><span class="fc-friend-time"><?php echo carefree_fc_e($fcSTimeText); ?></span></span>
            </button>
<?php if ($fcIsAdmin): ?>
            <button type="button" class="fc-stranger-more" data-stranger-more aria-label="管理陌生人 <?php echo carefree_fc_e($fcStranger['name']); ?>" title="管理" aria-haspopup="dialog"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="19" cy="12" r="1.7"/></svg></button>
<?php endif; ?>
          </div>
<?php endforeach; ?>
        </div>
      </div>
<?php endif; ?>
      <button type="button" class="fc-side-invite" data-links-apply>
        <span class="fc-side-invite-icon"><?php echo $fcLinkSvg; ?></span>
        <strong>交换友链</strong>
        <span class="fc-side-invite-sub">下一张便利贴留给你</span>
        <span class="fc-side-invite-cta">申请加入友圈</span>
      </button>
      <div class="fc-sync"><i></i><span>RSS 自动抓取中 · 每 30 分钟同步一次</span></div>
    </aside>
    <div class="fc-main">

    <section class="fc-feed-card" aria-label="好友动态">
      <div class="fc-feed-head">
        <div>
          <h2 class="fc-feed-title">好友动态 <small id="fc-feed-label">全部好友</small></h2>
          <p class="fc-feed-sub" id="fc-feed-sub">按时间排序 · 共 <?php echo $fcPostCount; ?> 条动态 · 每 30 分钟自动同步</p>
        </div>
        <div class="fc-feed-tools">
          <span class="fc-live-pill"><i></i>RSS 实时抓取</span>
        </div>
      </div>
      <div class="fc-feed" id="fc-feed">
<?php foreach ($fcPosts as $fcPost): ?>
        <article class="fc-post" data-friend="<?php echo carefree_fc_e($fcPost['friend']); ?>">
          <a class="fc-post-avatar" href="<?php echo carefree_fc_e($fcPost['friend_url']); ?>" target="_blank" rel="noopener nofollow" style="--tone:<?php echo carefree_fc_e($fcPost['friend_tone']); ?>" aria-label="<?php echo carefree_fc_e($fcPost['friend_name']); ?>"><?php if ($fcPost['friend_avatar'] !== ''): ?><img src="<?php echo carefree_fc_e(sleek_abs_url($fcPost['friend_avatar'])); ?>" alt="" loading="lazy" referrerpolicy="no-referrer"><?php endif; ?><?php echo carefree_fc_e(function_exists('mb_substr') ? mb_substr($fcPost['friend_name'], 0, 1, 'UTF-8') : substr($fcPost['friend_name'], 0, 1)); ?></a>
          <div class="fc-post-main">
            <div class="fc-post-head"><a class="fc-post-name" href="<?php echo carefree_fc_e($fcPost['friend_url']); ?>" target="_blank" rel="noopener nofollow"><?php echo carefree_fc_e($fcPost['friend_name']); ?></a><span class="fc-post-domain"><?php echo carefree_fc_e($fcPost['friend_host']); ?></span></div>
            <a class="fc-post-body" href="<?php echo carefree_fc_e($fcPost['link']); ?>" target="_blank" rel="noopener nofollow">
              <h3 class="fc-post-title"><?php echo carefree_fc_e($fcPost['title']); ?></h3>
<?php if ($fcPost['excerpt'] !== ''): ?>
              <p class="fc-post-excerpt"><?php echo carefree_fc_e($fcPost['excerpt']); ?></p>
<?php endif; ?>
<?php if (!empty($fcPost['images'])): ?>
<?php if (count($fcPost['images']) === 1): ?>
              <div class="fc-post-media fc-media-single"><img class="fc-lazy-img" data-src="<?php echo carefree_fc_e($fcPost['images'][0]); ?>" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.parentNode.style.display='none'"></div>
<?php else: ?>
              <div class="fc-post-media fc-media-grid<?php echo count($fcPost['images']) === 2 ? ' is-two' : ''; ?>">
<?php foreach ($fcPost['images'] as $fcImg): ?>
                <img class="fc-lazy-img" data-src="<?php echo carefree_fc_e($fcImg); ?>" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.style.display='none'">
<?php endforeach; ?>
              </div>
<?php endif; ?>
<?php endif; ?>
            </a>
            <div class="fc-post-foot">
              <time datetime="<?php echo carefree_fc_e(date('c', $fcPost['ts'])); ?>"><?php echo carefree_fc_e(carefree_fc_time_ago($fcPost['ts'])); ?></time><span class="fc-meta-dot"></span><span>来自 <?php echo carefree_fc_e($fcPost['friend_name']); ?></span>
              <a class="fc-post-link" href="<?php echo carefree_fc_e($fcPost['link']); ?>" target="_blank" rel="noopener nofollow">查看原文 <?php echo $fcArrowSvg; ?></a>
            </div>
          </div>
        </article>
<?php endforeach; ?>
      </div>
      <div class="fc-empty" id="fc-empty">这位好友暂时没有可用的 RSS 订阅<br>可以点击左侧好友去 Ta 的博客看看</div>
      <div class="fc-feed-end" id="fc-feed-end"<?php echo $fcPostCount === 0 ? ' style="display:none"' : ''; ?>>— 已经到底啦，共 <?php echo $fcPostCount; ?> 条好友动态 —</div>
    </section>

  <div class="fc-rules" id="fc-rules" aria-label="友圈规则">
    <div class="fc-rules-head"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 7.5h.01"/></svg>友圈规则</div>
    <ul>
      <li>友圈仅聚合好友站点公开的 RSS 内容，保留作者、出处与原文链接，不抓取非公开内容。</li>
      <li>如不想自己的站点或文章被抓取展示，可通过友链申请或邮件<a href="#comments">联系站长取消</a>；确认后会从友圈移除并停止抓取。</li>
    </ul>
  </div>

<?php if ($this->content): ?>
<?php
ob_start();
$this->content();
$fcExchangeHtml = ob_get_clean();
$fcExchangeText = preg_replace('/<br\s*\/?>/i', "\n", $fcExchangeHtml);
$fcExchangeText = preg_replace('#</(?:p|div|li|h[1-6])>#i', "\n", $fcExchangeText);
$fcExchangeText = html_entity_decode(strip_tags($fcExchangeText), ENT_QUOTES | ENT_HTML5, 'UTF-8');
$fcExchangeText = str_replace("\xc2\xa0", ' ', $fcExchangeText);
$fcExchangeText = preg_replace('/[ \t]+/u', ' ', $fcExchangeText);
$fcExchangeText = preg_replace('/\n[ \t]+/u', "\n", $fcExchangeText);
$fcExchangeText = preg_replace('/\n{3,}/u', "\n\n", $fcExchangeText);
$fcExchangeText = trim($fcExchangeText);
?>
  <section class="links-exchange fc-legacy-exchange" id="exchange-info">
    <div class="links-exchange-head">
      <span class="links-exchange-icon"><?php echo $fcLinkSvg; ?></span>
      <h2>友链说明</h2>
      <button type="button" class="fc-copy-btn" id="fc-copy-exchange" data-copy-source="fc-exchange-copy-source" aria-label="复制友链信息">
        <svg class="fc-copy-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="10" height="10" rx="2"/><path d="M5 15V7a2 2 0 0 1 2-2h8"/></svg>
        <svg class="fc-copy-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
        <span class="fc-copy-label">一键复制</span>
      </button>
    </div>
    <div class="links-exchange-content"><?php echo $fcExchangeHtml; ?></div>
    <textarea id="fc-exchange-copy-source" class="fc-copy-source" readonly tabindex="-1" aria-hidden="true"><?php echo carefree_fc_e($fcExchangeText); ?></textarea>
  </section>
<?php endif; ?>

<?php if ($this->allow('comment')): ?>
  <div class="fc-apply-anchor" id="comments">
<?php if ($fcApplyNotice !== ''): ?>
    <div class="fc-apply-toast is-<?php echo carefree_fc_e($fcApplyNoticeType); ?>" role="status">
      <span class="fc-apply-toast-dot" aria-hidden="true"></span>
      <span><?php echo carefree_fc_e($fcApplyNotice); ?></span>
    </div>
<?php endif; ?>
  </div>

  <div class="fc-apply-modal" id="fc-apply-modal" hidden>
    <div class="fc-apply-backdrop" data-fc-apply-close></div>
    <div class="fc-apply-dialog" role="dialog" aria-modal="true" aria-labelledby="fc-apply-title">
      <button type="button" class="fc-apply-close" data-fc-apply-close aria-label="关闭申请窗口"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
      <div class="fc-apply-head">
        <div class="fc-apply-kicker">FRIEND LINK</div>
        <h3 id="fc-apply-title">申请友链</h3>
        <p>把站点信息整段粘贴到下面，会自动识别站点名称、链接、邮箱、图标和描述。</p>
      </div>
      <?php
      $fcCaptchaBase = $fcPermalink . (strpos($fcPermalink, '?') === false ? '?' : '&') . 'fc_captcha=1';
      ?>
      <form method="post" action="<?php echo carefree_fc_e($fcPermalink); ?>" id="fc-apply-form" class="fc-apply-form">
        <input type="hidden" name="_" value="<?php echo carefree_fc_e($fcApplyToken); ?>">
        <input type="hidden" name="fc_apply_submit" value="1">
        <label class="fc-apply-paste">
          <span class="fc-apply-label">整段粘贴 <small>支持「名称 / 链接 / 邮箱 / 图标 / 描述」或「站点名称 / 站点链接 / 图标链接 / 站点介绍」等格式</small></span>
          <textarea id="fc-apply-paste" name="text" rows="4" placeholder="名称：心斋&#10;链接：https://www.xinzhai.work/&#10;邮箱：you@example.com&#10;图标：https://www.xinzhai.work/favicon.ico&#10;描述：一句话介绍你的站点"><?php echo carefree_fc_e($fcApplyPrefill['paste']); ?></textarea>
        </label>
        <div class="fc-apply-grid">
          <label class="fc-apply-field">
            <span class="fc-apply-label">站点名称 <em>*</em></span>
            <input type="text" name="author" id="fc-apply-name" maxlength="80" required placeholder="怎么称呼你的站点" value="<?php echo carefree_fc_e($fcApplyPrefill['author']); ?>">
          </label>
          <label class="fc-apply-field">
            <span class="fc-apply-label">邮箱 <em>*</em></span>
            <input type="email" name="mail" id="fc-apply-mail" maxlength="120" required placeholder="name@example.com" value="<?php echo carefree_fc_e($fcApplyPrefill['mail']); ?>">
          </label>
          <label class="fc-apply-field fc-apply-full">
            <span class="fc-apply-label">站点链接 <em>*</em></span>
            <input type="url" name="url" id="fc-apply-url" maxlength="300" required placeholder="https://" value="<?php echo carefree_fc_e($fcApplyPrefill['url']); ?>">
          </label>
          <label class="fc-apply-field fc-apply-full">
            <span class="fc-apply-label">图标链接</span>
            <span class="fc-apply-icon-wrap">
              <input type="url" name="fc_icon" id="fc-apply-icon" maxlength="300" placeholder="https://.../favicon.ico" value="<?php echo carefree_fc_e($fcApplyPrefill['fc_icon']); ?>">
              <span class="fc-apply-icon-preview" aria-hidden="true"><img id="fc-apply-icon-img" alt="" referrerpolicy="no-referrer" onerror="this.parentNode.classList.remove('is-show')"><span id="fc-apply-icon-initial"></span></span>
            </span>
          </label>
          <label class="fc-apply-field fc-apply-full">
            <span class="fc-apply-label">描述</span>
            <textarea name="fc_desc" id="fc-apply-desc" rows="2" maxlength="180" placeholder="一句话介绍你的站点"><?php echo carefree_fc_e($fcApplyPrefill['fc_desc']); ?></textarea>
          </label>
          <div class="fc-apply-field fc-apply-full fc-apply-captcha-field">
            <label class="fc-apply-label" for="fc-apply-captcha">数字验证码 <em>*</em> <small>请输入右侧 4 位数字，点击图片可刷新</small></label>
            <div class="fc-apply-captcha-row">
              <input type="text" name="fc_captcha" id="fc-apply-captcha" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="off" required placeholder="请输入 4 位数字">
              <button type="button" class="fc-apply-captcha-img" id="fc-apply-captcha-refresh" aria-label="刷新验证码" title="点击刷新验证码">
                <img id="fc-apply-captcha-img" data-src="<?php echo carefree_fc_e($fcCaptchaBase); ?>" alt="数字验证码" width="132" height="44">
              </button>
            </div>
          </div>
        </div>
        <div class="fc-apply-foot">
          <span class="fc-apply-hint">提交后需管理员审核，通过后加入友圈</span>
          <div class="fc-apply-actions">
            <button type="button" class="fc-btn" data-fc-apply-close>取消</button>
            <button type="submit" class="fc-btn primary">提交申请<?php echo $fcArrowSvg; ?></button>
          </div>
        </div>
      </form>
    </div>
  </div>
  <script>
  (function () {
    var modal = document.getElementById('fc-apply-modal');
    var form = document.getElementById('fc-apply-form');
    var paste = document.getElementById('fc-apply-paste');
    var nameInput = document.getElementById('fc-apply-name');
    var urlInput = document.getElementById('fc-apply-url');
    var mailInput = document.getElementById('fc-apply-mail');
    var iconInput = document.getElementById('fc-apply-icon');
    var descInput = document.getElementById('fc-apply-desc');
    var iconPreview = document.querySelector('.fc-apply-icon-preview');
    var iconImg = document.getElementById('fc-apply-icon-img');
    var iconInitial = document.getElementById('fc-apply-icon-initial');
    var captchaInput = document.getElementById('fc-apply-captcha');
    var captchaImg = document.getElementById('fc-apply-captcha-img');
    var captchaRefresh = document.getElementById('fc-apply-captcha-refresh');
    var autoOpenModal = <?php echo $fcApplyAutoOpen ? 'true' : 'false'; ?>;
    if (!modal || !form || !paste) { return; }

    function refreshCaptcha() {
      if (!captchaImg) { return; }
      var base = captchaImg.getAttribute('data-src');
      if (!base) { return; }
      captchaImg.src = base + (base.indexOf('?') >= 0 ? '&' : '?') + 't=' + Date.now();
      if (captchaInput) { captchaInput.value = ''; }
    }
    if (captchaRefresh) {
      captchaRefresh.addEventListener('click', refreshCaptcha);
    }
    if (captchaInput) {
      captchaInput.addEventListener('input', function () {
        var clean = this.value.replace(/\D+/g, '').slice(0, 4);
        if (clean !== this.value) { this.value = clean; }
      });
    }

    var fieldLabels = {
      icon: ['图标链接', '头像链接', '站点图标', '网站图标', '站点头像', '图标', '头像', 'favicon', 'logo', 'icon', 'avatar'],
      name: ['站点名称', '站点名字', '站点名', '站点', '网站名称', '网站名字', '网站名', '博客名称', '博客名字', '博客名', '名称', '站名', 'name'],
      mail: ['电子邮箱', '邮箱地址', '邮箱', 'email', 'e-mail', 'mail'],
      link: ['站点链接', '站点地址', '网站链接', '网站地址', '博客链接', '博客地址', '主页地址', '链接', '网址', '地址', 'url', 'link', 'site'],
      desc: ['一句话描述', '一句话简介', '站点描述', '站点介绍', '站点简介', '网站描述', '网站介绍', '网站简介', '博客描述', '博客介绍', '博客简介', '描述', '介绍', '简介', '签名', 'desc', 'description', 'bio']
    };
    var labelMap = {}, labels = [];
    Object.keys(fieldLabels).forEach(function (field) {
      fieldLabels[field].forEach(function (label) {
        var key = label.toLowerCase();
        labelMap[key] = field;
        labels.push(label);
      });
    });
    labels.sort(function (a, b) { return b.length - a.length; });
    function cleanValue(v) {
      return String(v || '').replace(/\*\*/g, '').replace(/^["“”'‘’]+|["“”'‘’]+$/g, '').replace(/\s+/g, ' ').trim();
    }
    function normalizeUrl(v) {
      v = String(v || '').trim();
      if (!v) { return ''; }
      if (/^\/\//.test(v)) { v = 'https:' + v; }
      if (!/^https?:\/\//i.test(v) && /^[a-z0-9][a-z0-9.-]*\.[a-z]{2,}(?:[/:?#].*)?$/i.test(v)) { v = 'https://' + v; }
      return /^https?:\/\//i.test(v) ? v : '';
    }
    function parseApplication(text) {
      var out = {name: '', link: '', mail: '', icon: '', desc: ''};
      var rest = [];
      String(text || '').replace(/\r\n?/g, '\n').split('\n').forEach(function (line) {
        var clean = String(line || '').trim();
        if (!clean) { return; }
        clean = clean.replace(/^[-*•·>]\s*/, '').replace(/\*\*/g, '');
        var field = '', value = '';
        for (var i = 0; i < labels.length; i++) {
          var label = labels[i];
          var escaped = label.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
          var m = clean.match(new RegExp('^' + escaped + '\\s*[:：]\\s*(.*)$', 'i'));
          if (!m) { m = clean.match(new RegExp('^' + escaped + '\\s+(.+)$', 'i')); }
          if (m) {
            field = labelMap[label.toLowerCase()];
            value = m[1];
            break;
          }
        }
        if (field) {
          value = cleanValue(value);
          if (value && !out[field]) { out[field] = value; }
        } else if (!/已添加|互加|友链|友情链接|从博主|前来|来访|拜访/.test(clean)) {
          rest.push(clean);
        }
      });
      if (!out.mail) {
        var mm = String(text || '').match(/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i);
        if (mm) { out.mail = mm[0]; }
      }
      if (!out.link || !out.icon) {
        var urls = String(text || '').match(/https?:\/\/[^\s<>"'）)】\]]+/gi) || [];
        urls.forEach(function (candidate) {
          candidate = candidate.replace(/[.,;!?，。；！？]+$/, '');
          var normalized = normalizeUrl(candidate);
          if (!normalized) { return; }
          var isIcon = /(favicon|logo|avatar|icon|\.ico|\.svg|\.png|\.jpe?g|\.webp)$/i.test(normalized.split(/[?#]/)[0]);
          if (isIcon && !out.icon) { out.icon = normalized; }
          else if (!isIcon && !out.link) { out.link = normalized; }
        });
      }
      out.link = normalizeUrl(out.link);
      out.icon = normalizeUrl(out.icon);
      if (!out.desc && rest.length) {
        out.desc = rest.filter(function (line) { return !/https?:\/\/|@/.test(line); }).join(' ');
      }
      out.name = cleanValue(out.name);
      out.mail = String(out.mail || '').trim();
      out.icon = String(out.icon || '').trim();
      out.desc = cleanValue(out.desc).slice(0, 180);
      return out;
    }
    function updateIconPreview() {
      if (!iconPreview) { return; }
      var src = normalizeUrl(iconInput.value);
      iconPreview.classList.remove('is-show');
      if (iconImg) { iconImg.removeAttribute('src'); }
      if (src && nameInput.value.trim()) {
        if (iconInitial) { iconInitial.textContent = nameInput.value.trim().slice(0, 1); }
        if (iconImg) { iconImg.onload = function () { iconPreview.classList.add('is-show'); }; iconImg.src = src; }
      }
    }
    function fillFromPaste() {
      var data = parseApplication(paste.value);
      if (data.name) { nameInput.value = data.name; }
      if (data.link) { urlInput.value = data.link; }
      if (data.mail) { mailInput.value = data.mail; }
      if (data.icon) { iconInput.value = data.icon; }
      if (data.desc) { descInput.value = data.desc; }
      updateIconPreview();
    }
    paste.addEventListener('input', fillFromPaste);
    paste.addEventListener('paste', function () { window.setTimeout(fillFromPaste, 0); });
    iconInput.addEventListener('input', updateIconPreview);
    nameInput.addEventListener('input', updateIconPreview);
    urlInput.addEventListener('blur', function () { var v = normalizeUrl(urlInput.value); if (v) { urlInput.value = v; } });
    iconInput.addEventListener('blur', function () { var v = normalizeUrl(iconInput.value); if (v) { iconInput.value = v; } updateIconPreview(); });

    function openModal() {
      refreshCaptcha();
      modal.hidden = false;
      document.documentElement.classList.add('fc-modal-open');
      window.setTimeout(function () { try { paste.focus({ preventScroll: true }); } catch (e) { paste.focus(); } }, 30);
    }
    function closeModal() {
      modal.hidden = true;
      document.documentElement.classList.remove('fc-modal-open');
    }
    Array.prototype.forEach.call(document.querySelectorAll('[data-links-apply]'), function (btn) {
      btn.addEventListener('click', function (event) {
        event.preventDefault();
        openModal();
      });
    });
    Array.prototype.forEach.call(modal.querySelectorAll('[data-fc-apply-close]'), function (btn) {
      btn.addEventListener('click', closeModal);
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && !modal.hidden) { closeModal(); }
    });
    if (autoOpenModal) {
      window.setTimeout(openModal, 60);
    }
  })();
  </script>
<?php endif; ?>
<?php if ($fcIsAdmin && !empty($fcReviewAppsData)): ?>
  <div class="fc-apply-modal" id="fc-review-modal" hidden>
    <div class="fc-apply-backdrop" data-fc-review-close></div>
    <div class="fc-apply-dialog fc-review-dialog" role="dialog" aria-modal="true" aria-labelledby="fc-review-modal-title">
      <button type="button" class="fc-apply-close" data-fc-review-close aria-label="关闭审核窗口"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
      <div class="fc-apply-head">
        <div class="fc-apply-kicker">FRIEND LINK · 审核</div>
        <h3 id="fc-review-modal-title">友链申请审核</h3>
        <p>查看申请信息并决定是否通过；通过后自动加入左侧好友栏。</p>
      </div>
      <article class="fc-apply-item fc-review-item">
        <div class="fc-apply-item-head">
          <span class="fc-apply-item-avatar fc-avatar" id="fc-review-avatar"></span>
          <div class="fc-apply-item-title">
            <strong class="fc-review-name" id="fc-review-name"></strong>
            <span class="fc-apply-badge" id="fc-review-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" id="fc-review-badge-svg"></svg><span id="fc-review-badge-text"></span></span>
          </div>
          <time class="fc-apply-item-time" id="fc-review-time"></time>
        </div>
        <dl class="fc-apply-fields">
          <div><dt>名称</dt><dd id="fc-review-field-name"></dd></div>
          <div><dt>链接</dt><dd><a id="fc-review-link" target="_blank" rel="noopener nofollow"></a><span id="fc-review-link-empty">—</span></dd></div>
          <div><dt>邮箱</dt><dd id="fc-review-mail"></dd></div>
          <div><dt>图标</dt><dd><a id="fc-review-icon" target="_blank" rel="noopener nofollow"></a><span id="fc-review-icon-empty">—</span></dd></div>
          <div class="fc-apply-field-desc"><dt>描述</dt><dd id="fc-review-desc"></dd></div>
        </dl>
        <form method="post" action="<?php echo carefree_fc_e($fcPermalink); ?>" id="fc-review-form" class="fc-review-form">
          <input type="hidden" name="_" value="<?php echo carefree_fc_e($fcApplyToken); ?>">
          <input type="hidden" name="coid" id="fc-review-coid" value="">
          <div class="fc-apply-review">
            <span class="fc-apply-review-hint">审核结果仅管理员可见</span>
            <div class="fc-apply-review-actions">
              <button type="submit" name="fc_apply_action" value="approve" class="fc-btn fc-apply-approve" id="fc-review-approve">通过</button>
              <button type="submit" name="fc_apply_action" value="reject" class="fc-btn fc-apply-reject" id="fc-review-reject">不通过</button>
            </div>
          </div>
        </form>
      </article>
    </div>
  </div>
  <script>
  (function () {
    var modal = document.getElementById('fc-review-modal');
    if (!modal) { return; }
    var apps = <?php echo json_encode($fcReviewAppsData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var appMap = {};
    (apps || []).forEach(function (item) { appMap[String(item.coid)] = item; });

    var avatar = document.getElementById('fc-review-avatar');
    var nameEl = document.getElementById('fc-review-name');
    var badge = document.getElementById('fc-review-badge');
    var badgeSvg = document.getElementById('fc-review-badge-svg');
    var badgeText = document.getElementById('fc-review-badge-text');
    var timeEl = document.getElementById('fc-review-time');
    var fieldName = document.getElementById('fc-review-field-name');
    var linkEl = document.getElementById('fc-review-link');
    var linkEmpty = document.getElementById('fc-review-link-empty');
    var mailEl = document.getElementById('fc-review-mail');
    var iconEl = document.getElementById('fc-review-icon');
    var iconEmpty = document.getElementById('fc-review-icon-empty');
    var descEl = document.getElementById('fc-review-desc');
    var coidEl = document.getElementById('fc-review-coid');
    var approveBtn = document.getElementById('fc-review-approve');
    var rejectBtn = document.getElementById('fc-review-reject');

    function setLink(el, emptyEl, url) {
      if (url) {
        el.href = url;
        el.textContent = url;
        el.hidden = false;
        if (emptyEl) emptyEl.hidden = true;
      } else {
        el.hidden = true;
        el.removeAttribute('href');
        if (emptyEl) emptyEl.hidden = false;
      }
    }

    function renderApp(app) {
      avatar.textContent = '';
      avatar.style.setProperty('--tone', app.tone || '');
      if (app.avatar) {
        var img = document.createElement('img');
        img.src = app.avatar;
        img.alt = '';
        img.referrerPolicy = 'no-referrer';
        img.onerror = function () { this.remove(); avatar.textContent = app.initial || ''; };
        avatar.appendChild(img);
      } else {
        avatar.textContent = app.initial || '';
      }
      nameEl.textContent = app.name || '匿名站点';
      if (app.status === 'approved') {
        badge.className = 'fc-apply-badge is-approved';
        badgeSvg.innerHTML = '<path d="m5 12.5 4.5 4.5L19 7.5"/>';
        badgeText.textContent = '已通过';
      } else if (app.status === 'spam') {
        badge.className = 'fc-apply-badge is-rejected';
        badgeSvg.innerHTML = '<path d="M6 6l12 12M18 6 6 18"/>';
        badgeText.textContent = '未通过';
      } else {
        badge.className = 'fc-apply-badge is-pending';
        badgeSvg.innerHTML = '<circle cx="12" cy="12" r="8"/><path d="M12 8v4l2.4 1.5"/>';
        badgeText.textContent = '待审核';
      }
      timeEl.textContent = app.createdLabel || '';
      timeEl.setAttribute('datetime', app.createdIso || '');
      timeEl.hidden = !app.createdLabel;
      fieldName.textContent = app.name || '—';
      setLink(linkEl, linkEmpty, app.link || '');
      mailEl.textContent = app.mail || '—';
      setLink(iconEl, iconEmpty, app.icon || '');
      descEl.textContent = app.desc || '—';
      coidEl.value = String(app.coid || '');

      var approved = app.status === 'approved';
      var rejected = app.status === 'spam';
      approveBtn.disabled = approved;
      approveBtn.classList.toggle('is-active', approved);
      approveBtn.setAttribute('aria-pressed', approved ? 'true' : 'false');
      rejectBtn.disabled = rejected;
      rejectBtn.classList.toggle('is-active', rejected);
      rejectBtn.setAttribute('aria-pressed', rejected ? 'true' : 'false');
    }

    function openReview(id) {
      var app = appMap[String(id)];
      if (!app) { return; }
      renderApp(app);
      modal.hidden = false;
      document.documentElement.classList.add('fc-modal-open');
      window.setTimeout(function () {
        try { modal.querySelector('.fc-apply-close').focus({ preventScroll: true }); } catch (e) {}
      }, 30);
    }

    function closeReview() {
      modal.hidden = true;
      if (!document.getElementById('fc-apply-modal') || document.getElementById('fc-apply-modal').hidden) {
        document.documentElement.classList.remove('fc-modal-open');
      }
    }

    document.addEventListener('click', function (event) {
      var trigger = event.target && event.target.closest ? event.target.closest('[data-fc-review-open]') : null;
      if (!trigger) { return; }
      event.preventDefault();
      openReview(trigger.getAttribute('data-fc-review-open'));
    });
    Array.prototype.forEach.call(modal.querySelectorAll('[data-fc-review-close]'), function (btn) {
      btn.addEventListener('click', closeReview);
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && !modal.hidden) { closeReview(); }
    });
  })();
  </script>
<?php endif; ?>
<?php if ($fcIsAdmin && !empty($fcStrangers)): ?>
  <div class="fc-stranger-modal" id="fc-stranger-modal" hidden>
    <div class="fc-stranger-backdrop" data-fc-stranger-close></div>
    <div class="fc-stranger-dialog" role="dialog" aria-modal="true" aria-labelledby="fc-stranger-title">
      <button type="button" class="fc-stranger-close" data-fc-stranger-close aria-label="关闭"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
      <div class="fc-stranger-modal-head">
        <div class="fc-stranger-modal-avatar" id="fc-stranger-avatar" aria-hidden="true"></div>
        <div class="fc-stranger-modal-meta">
          <div class="fc-stranger-kicker">STRANGER · 评论外链</div>
          <h3 id="fc-stranger-title">陌生人</h3>
          <p id="fc-stranger-url"></p>
        </div>
      </div>
      <p class="fc-stranger-modal-note">该访客尚未通过友链申请，因评论中留下网址出现在好友栏。加入友链后会写入友链表并转为正式好友；直接删除仅从友圈隐藏，不影响其评论。</p>
      <form method="post" action="<?php echo carefree_fc_e($fcPermalink); ?>#fc-friend-list" class="fc-stranger-form" id="fc-stranger-form">
        <input type="hidden" name="_" value="<?php echo carefree_fc_e($fcApplyToken); ?>">
        <input type="hidden" name="fc_stranger_host" id="fc-stranger-host" value="">
        <div class="fc-stranger-modal-actions">
          <button type="button" class="fc-stranger-btn ghost" data-fc-stranger-close>取消</button>
          <button type="submit" class="fc-stranger-btn danger" name="fc_stranger_action" value="delete">直接删除</button>
          <button type="submit" class="fc-stranger-btn primary" name="fc_stranger_action" value="add"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.5.5l2-2a5 5 0 0 0-7-7l-1.2 1.2"/><path d="M14 11a5 5 0 0 0-7.5-.5l-2 2a5 5 0 0 0 7 7l1.2-1.2"/><path d="M12 8v8M8 12h8"/></svg>将其加入友链</button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>
  <div class="fc-offline-modal" id="fc-offline-modal" hidden>
    <div class="fc-offline-backdrop" data-fc-offline-close></div>
    <div class="fc-offline-dialog" role="dialog" aria-modal="true" aria-labelledby="fc-offline-title">
      <button type="button" class="fc-offline-close" data-fc-offline-close aria-label="关闭提示"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
      <div class="fc-offline-head">
        <div class="fc-offline-avatar" id="fc-offline-avatar" aria-hidden="true"></div>
        <div class="fc-offline-meta">
          <div class="fc-offline-kicker">OFFLINE · 暂时离线</div>
          <h3 id="fc-offline-title">网站可能无法访问</h3>
          <p id="fc-offline-name"></p>
        </div>
      </div>
      <p class="fc-offline-note">该站点当前检测为离线，可能暂时无法打开。建议稍后再试，或仍尝试访问。</p>
      <div class="fc-offline-actions">
        <button type="button" class="fc-offline-btn ghost" data-fc-offline-close>关闭</button>
        <a class="fc-offline-btn primary" id="fc-offline-visit" href="#" target="_blank" rel="noopener noreferrer">仍要访问<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
      </div>
    </div>
  </div>
    </div>
  </div>
</main>
<script>
(function(){
  var activeKey='all', activeFilter='all', q='';
  var friends=[].slice.call(document.querySelectorAll('.fc-friend'));
  var posts=[].slice.call(document.querySelectorAll('.fc-post'));
  var liveKeys=[], noFeedKeys=[], nameMap={};
  friends.forEach(function(b){
    var k=b.getAttribute('data-friend');
    if(b.getAttribute('data-live')==='1'){ liveKeys.push(k); } else { noFeedKeys.push(k); }
    nameMap[k]=b.querySelector('.fc-friend-name').textContent.trim();
  });
  function apply(){
    var visible=0;
    posts.forEach(function(p){
      var fKey=p.getAttribute('data-friend');
      var ok=true;
      if(activeKey!=='all') ok = ok && fKey===activeKey;
      if(activeFilter==='live' && activeKey==='all') ok = ok && liveKeys.indexOf(fKey)>-1;
      if(activeFilter==='nofeed' && activeKey==='all') ok = ok && noFeedKeys.indexOf(fKey)>-1;
      p.classList.toggle('is-hidden', !ok);
      if(ok) visible++;
    });
    var empty=document.getElementById('fc-empty');
    var end=document.getElementById('fc-feed-end');
    if(empty) empty.classList.toggle('is-show', visible===0);
    if(end) { end.style.display = visible===0 ? 'none' : ''; end.textContent = '— 已经到底啦，共 '+visible+' 条好友动态 —'; }
    var label=document.getElementById('fc-feed-label');
    var sub=document.getElementById('fc-feed-sub');
    if(label) label.textContent = activeKey==='all' ? '全部好友' : nameMap[activeKey];
    if(sub) sub.textContent = '按时间排序 · ' + (visible ? '共 '+visible+' 条动态' : '暂无动态') + ' · 每 30 分钟自动同步';
  }
  var offlineModal=document.getElementById('fc-offline-modal');
  var offlineLastFocus=null;
  function openFriendSite(siteUrl){
    var link=document.createElement('a');
    link.href=siteUrl;
    link.target='_blank';
    link.rel='noopener noreferrer';
    link.style.display='none';
    document.body.appendChild(link);
    link.click();
    link.remove();
  }
  function openOfflineModal(btn){
    if(!offlineModal) return;
    var main=btn.closest('.fc-friend')||btn;
    var nameNode=main.querySelector('.fc-friend-name');
    var name=nameNode ? nameNode.textContent.trim() : '该站点';
    var siteUrl=main.getAttribute('data-url')||'';
    var displayUrl=siteUrl.replace(/^https?:\/\//i,'').replace(/\/$/,'');
    var titleEl=document.getElementById('fc-offline-name');
    var visitEl=document.getElementById('fc-offline-visit');
    var avatarEl=document.getElementById('fc-offline-avatar');
    if(titleEl) titleEl.textContent=name+(displayUrl ? ' · '+displayUrl : '');
    if(visitEl) visitEl.href=siteUrl || '#';
    if(avatarEl){
      avatarEl.innerHTML='';
      var avatar=main.querySelector('.fc-avatar');
      if(avatar){
        var clone=avatar.cloneNode(true);
        var avatarImg=clone.querySelector('img');
        if(avatarImg){
          avatarImg.setAttribute('loading','eager');
          avatarImg.style.opacity='0';
          avatarImg.style.transition='opacity .18s ease';
          var revealAvatar=function(){ if(avatarImg.naturalWidth>0){ avatarImg.style.opacity='1'; } else { avatarImg.style.display='none'; } };
          avatarImg.addEventListener('load',revealAvatar);
          avatarImg.addEventListener('error',function(){ avatarImg.style.display='none'; });
          if(avatarImg.complete) revealAvatar();
        }
        avatarEl.appendChild(clone);
      }
    }
    offlineLastFocus=btn;
    offlineModal.hidden=false;
    document.documentElement.classList.add('fc-modal-open');
    var primary=offlineModal.querySelector('.fc-offline-btn.primary');
    if(primary) primary.focus({preventScroll:true});
  }
  function closeOfflineModal(){
    if(!offlineModal || offlineModal.hidden) return;
    offlineModal.hidden=true;
    document.documentElement.classList.remove('fc-modal-open');
    if(offlineLastFocus && typeof offlineLastFocus.focus==='function'){
      try{ offlineLastFocus.focus({preventScroll:true}); }catch(e){}
    }
  }
  if(offlineModal){
    Array.prototype.forEach.call(offlineModal.querySelectorAll('[data-fc-offline-close]'),function(b){ b.addEventListener('click',closeOfflineModal); });
    document.addEventListener('keydown',function(event){ if(event.key==='Escape' && !offlineModal.hidden) closeOfflineModal(); });
  }
  friends.forEach(function(btn){
    btn.addEventListener('click', function(){
      var siteUrl=btn.getAttribute('data-url')||'';
      var online=btn.getAttribute('data-online')!=='0';
      var hasFeed=btn.getAttribute('data-live')==='1';
      if(/^https?:\/\//i.test(siteUrl)){
        if(!online){
          openOfflineModal(btn);
          return;
        }
        if(!hasFeed){
          openFriendSite(siteUrl);
          return;
        }
      }
      var key=btn.getAttribute('data-friend');
      activeKey = activeKey===key ? 'all' : key;
      activeFilter='all';
      document.querySelectorAll('.fc-filter').forEach(function(b){ b.classList.toggle('is-active', b.getAttribute('data-filter')==='all'); });
      friends.forEach(function(b){ b.classList.toggle('is-active', b.getAttribute('data-friend')===activeKey); });
      apply();
    });
  });
  [].slice.call(document.querySelectorAll('.fc-filter')).forEach(function(btn){
    btn.addEventListener('click', function(){
      activeFilter=btn.getAttribute('data-filter');
      document.querySelectorAll('.fc-filter').forEach(function(b){ b.classList.toggle('is-active', b===btn); });
      if(activeFilter==='live' || activeFilter==='nofeed'){
        activeKey='all';
        friends.forEach(function(b){ b.classList.remove('is-active'); });
      }
      apply();
    });
  });
  var search=document.getElementById('fc-search');
  if(search){
    search.addEventListener('input', function(){
      q=(search.value||'').trim().toLowerCase();
      var visibleStrangers=0;
      friends.forEach(function(b){
        var name=b.querySelector('.fc-friend-name').textContent.toLowerCase();
        var show=(!q || name.indexOf(q)>-1);
        var row=b.closest('.fc-friend-row');
        if(row){
          row.style.display = show ? '' : 'none';
          if(show && row.hasAttribute('data-stranger-row')) visibleStrangers++;
        } else {
          b.style.display = show ? '' : 'none';
        }
      });
      var sgroup=document.getElementById('fc-stranger-group');
      if(sgroup){ sgroup.style.display = (!q || visibleStrangers>0) ? '' : 'none'; }
      layoutSide();
    });
  }
  function spin(btn){
    if(!btn) return;
    btn.classList.add('is-spinning');
    setTimeout(function(){ btn.classList.remove('is-spinning'); }, 900);
  }
  var refreshBtn=document.getElementById('fc-refresh'); if(refreshBtn) refreshBtn.addEventListener('click', function(){spin(refreshBtn);});
  if(window.location.search.indexOf('fc_refresh=')>-1 && history.replaceState){
    history.replaceState(null,'',window.location.pathname + (window.location.hash || ''));
  }
  apply();
  var head=document.querySelector('.fc-head'), page=document.querySelector('.fc-page');
  var sideEl=document.querySelector('.fc-side'), listEl=document.getElementById('fc-friend-list');
  function layoutSide(){
    if(!sideEl||!listEl) return;
    if(window.matchMedia('(min-width:641px)').matches){
      var n=sideEl.querySelectorAll('.fc-friend').length;
      var rowsH=n>0 ? n*48+Math.max(0,n-1)*2+4 : 0;
      var sgroup=document.getElementById('fc-stranger-group');
      var groupH=0;
      if(sgroup && sgroup.style.display!=='none'){
        var sgroupStyle=getComputedStyle(sgroup);
        groupH=sgroup.offsetHeight+(parseFloat(sgroupStyle.marginTop)||0)+(parseFloat(sgroupStyle.paddingTop)||0);
      }
      var headEl=sideEl.querySelector('.fc-side-head'), filterEl=sideEl.querySelector('.fc-filters'), syncEl=sideEl.querySelector('.fc-sync');
      var chrome=(headEl?headEl.offsetHeight:0)+(filterEl?filterEl.offsetHeight:0)+(syncEl?syncEl.offsetHeight:0);
      var inviteEl=sideEl.querySelector('.fc-side-invite');
      var inviteH=inviteEl ? (inviteEl.offsetHeight+16) : 104;
      sideEl.classList.toggle('is-full', rowsH+groupH+chrome+inviteH > sideEl.clientHeight-8);
    } else { sideEl.classList.remove('is-full'); }
  }
  var layoutEl=document.querySelector('.fc-layout');
  function syncLayout(){
    if(head&&page) page.style.setProperty('--fc-head-h', head.getBoundingClientRect().height+'px');
    if(layoutEl&&page){
      var rect=layoutEl.getBoundingClientRect();
      var docH=Math.max(document.documentElement.scrollHeight||0,document.body.scrollHeight||0);
      var tail=Math.max(0,Math.ceil(docH-(rect.bottom+(window.pageYOffset||0))));
      page.style.setProperty('--fc-side-reserve', Math.max(24,tail+3)+'px');
    }
    layoutSide();
  }
  syncLayout();
  window.addEventListener('resize',syncLayout);
  if(window.ResizeObserver && head){ new ResizeObserver(syncLayout).observe(head); }
  window.addEventListener('load',syncLayout);
  setTimeout(syncLayout,300);
})();
</script>
<script>
(function () {
  var lazyImages = Array.prototype.slice.call(document.querySelectorAll('.fc-post img.fc-lazy-img[data-src]'));
  if (!lazyImages.length) { return; }
  function loadImage(img) {
    if (!img || img.getAttribute('data-lazy-started') === '1') { return; }
    img.setAttribute('data-lazy-started', '1');
    var src = img.getAttribute('data-src');
    if (src) { img.src = src; }
    img.removeAttribute('data-src');
  }
  function start() {
    if ('IntersectionObserver' in window) {
      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            observer.unobserve(entry.target);
            loadImage(entry.target);
          }
        });
      }, { rootMargin: '120px 0px' });
      lazyImages.forEach(function (img) { observer.observe(img); });
    } else {
      lazyImages.forEach(loadImage);
    }
  }
  // 等页面 load 完成后再加载外站配图，避免慢图拖住整页转圈。
  if (document.readyState === 'complete') {
    setTimeout(start, 40);
  } else {
    window.addEventListener('load', function () { setTimeout(start, 40); }, { once: true });
  }
})();
</script>
<script>
(function () {
  var btn = document.getElementById('fc-copy-exchange');
  var source = document.getElementById('fc-exchange-copy-source');
  if (!btn || !source) { return; }
  var label = btn.querySelector('.fc-copy-label');
  var resetTimer = 0;
  function setState(text, copied) {
    if (label) { label.textContent = text; }
    btn.classList.toggle('is-copied', !!copied);
    btn.classList.toggle('is-failed', !copied && text !== '一键复制');
  }
  function fallbackCopy(text) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.cssText = 'position:fixed;left:-9999px;top:0;opacity:0;';
    document.body.appendChild(ta);
    ta.select();
    ta.setSelectionRange(0, ta.value.length);
    var ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
    document.body.removeChild(ta);
    return ok;
  }
  function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text).then(function () { return true; }).catch(function () { return fallbackCopy(text); });
    }
    return Promise.resolve(fallbackCopy(text));
  }
  btn.addEventListener('click', function () {
    var text = (source.value || '').trim();
    if (!text) { return; }
    window.clearTimeout(resetTimer);
    copyText(text).then(function (ok) {
      setState(ok ? '已复制' : '复制失败', ok);
      resetTimer = window.setTimeout(function () { setState('一键复制', false); }, 1800);
    });
  });
})();
</script>
<script>
(function () {
  var modal = document.getElementById('fc-stranger-modal');
  if (!modal) { return; }
  var hostInput = document.getElementById('fc-stranger-host');
  var titleEl = document.getElementById('fc-stranger-title');
  var urlEl = document.getElementById('fc-stranger-url');
  var avatarEl = document.getElementById('fc-stranger-avatar');
  var lastFocus = null;
  function openModal(btn) {
    var row = btn.closest('.fc-friend-row');
    var main = row ? row.querySelector('.fc-friend') : null;
    if (!main) { return; }
    var nameNode = main.querySelector('.fc-friend-name');
    var name = nameNode ? nameNode.textContent.trim() : '陌生人';
    var url = main.getAttribute('data-url') || '';
    var host = main.getAttribute('data-stranger-host') || '';
    if (titleEl) { titleEl.textContent = name; }
    if (urlEl) { urlEl.textContent = url.replace(/^https?:\/\//i, '').replace(/\/$/, ''); }
    if (hostInput) { hostInput.value = host; }
    if (avatarEl) {
      var avatar = main.querySelector('.fc-avatar');
      avatarEl.innerHTML = avatar ? avatar.outerHTML : '';
    }
    lastFocus = btn;
    modal.hidden = false;
    document.documentElement.classList.add('fc-modal-open');
    var primary = modal.querySelector('.fc-stranger-btn.primary');
    if (primary) { primary.focus({ preventScroll: true }); }
  }
  function closeModal() {
    modal.hidden = true;
    document.documentElement.classList.remove('fc-modal-open');
    if (lastFocus && typeof lastFocus.focus === 'function') {
      try { lastFocus.focus({ preventScroll: true }); } catch (e) {}
    }
  }
  Array.prototype.forEach.call(document.querySelectorAll('[data-stranger-more]'), function (btn) {
    btn.addEventListener('click', function (event) {
      event.preventDefault();
      event.stopPropagation();
      openModal(btn);
    });
  });
  Array.prototype.forEach.call(modal.querySelectorAll('[data-fc-stranger-close]'), function (btn) {
    btn.addEventListener('click', closeModal);
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && !modal.hidden) { closeModal(); }
  });
})();
</script>
<?php $this->need('footer.php'); ?>