<?php
/**
 * 微信发布插件公共逻辑：配置、状态、微信接口、文章写入。
 */
if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

if (!class_exists('Wxp', false)) {
    class Wxp
    {
        const VERSION = '1.1.0';

        public static function defaults()
        {
            return array(
                'appId' => '',
                'appSecret' => '',
                'token' => '',
                'encodingAesKey' => '',
                'categoryId' => 0,
                'authorId' => 1,
                'allowComments' => '1',
            );
        }

        public static function config()
        {
            $out = self::defaults();
            try {
                $options = \Widget\Options::alloc();
                $plugin = $options->plugin('WeChatPublish');
                foreach (array_keys($out) as $key) {
                    if (isset($plugin->{$key})) {
                        $out[$key] = (string) $plugin->{$key};
                    }
                }
            } catch (\Throwable $e) {
                // 插件尚未保存配置时使用默认值
            }
            $out['appId'] = trim($out['appId']);
            $out['appSecret'] = trim($out['appSecret']);
            $out['token'] = trim($out['token']);
            $out['encodingAesKey'] = trim($out['encodingAesKey']);
            $out['categoryId'] = max(0, (int) $out['categoryId']);
            $out['authorId'] = max(1, (int) $out['authorId']);
            $out['allowComments'] = $out['allowComments'] === '0' ? '0' : '1';
            return $out;
        }

        public static function siteUrl()
        {
            try {
                return rtrim((string) \Widget\Options::alloc()->siteUrl, '/');
            } catch (\Throwable $e) {
                return '';
            }
        }

        public static function callbackUrl()
        {
            return self::siteUrl() . '/usr/plugins/WeChatPublish/callback.php';
        }

        public static function generateToken()
        {
            return bin2hex(random_bytes(16));
        }

        public static function randomHex($bytes = 8)
        {
            try {
                return bin2hex(random_bytes($bytes));
            } catch (\Throwable $e) {
                return substr(md5(uniqid((string) mt_rand(), true)), 0, $bytes * 2);
            }
        }

        public static function ensureDir($dir, $mode = 0755)
        {
            if (is_dir($dir)) {
                return true;
            }
            return @mkdir($dir, $mode, true) || is_dir($dir);
        }

        /** 状态目录优先放到站点根目录之外，避免公网访问 */
        public static function dataDir()
        {
            $outside = dirname(__TYPECHO_ROOT_DIR__) . '/.wechat-publish';
            if (self::ensureDir($outside, 0700) && is_writable($outside)) {
                return $outside;
            }

            $fallback = __DIR__ . '/data';
            self::ensureDir($fallback, 0755);
            $htaccess = $fallback . '/.htaccess';
            if (!is_file($htaccess)) {
                @file_put_contents($htaccess, "Require all denied\nDeny from all\n");
            }
            return $fallback;
        }

        public static function stateDefaults()
        {
            return array(
                'bind_code' => (string) mt_rand(100000, 999999),
                'openids' => array(),
                'sessions' => array(),
                'processed' => array(),
                'imported' => array(),
                'token' => array(),
                'outbound_ip' => '',
                'outbound_ip_at' => 0,
            );
        }

        protected static function stateFile()
        {
            return self::dataDir() . '/state.json';
        }

        protected static function stateReadRaw()
        {
            $file = self::stateFile();
            $state = array();
            if (is_file($file)) {
                $raw = @file_get_contents($file);
                if (is_string($raw) && $raw !== '') {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded)) {
                        $state = $decoded;
                    }
                }
            }
            return array_merge(self::stateDefaults(), $state);
        }

        protected static function stateWriteRaw($state)
        {
            $file = self::stateFile();
            $json = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
            if (!is_string($json)) {
                return false;
            }
            $tmp = $file . '.tmp.' . getmypid() . '.' . self::randomHex(3);
            $ok = @file_put_contents($tmp, $json, LOCK_EX);
            if ($ok === false) {
                return false;
            }
            @chmod($tmp, 0600);
            return @rename($tmp, $file);
        }

        public static function stateRead()
        {
            $state = self::stateReadRaw();
            if (!is_file(self::stateFile())) {
                self::stateWriteRaw($state);
            }
            return $state;
        }

        public static function stateMutate($callback)
        {
            $dir = self::dataDir();
            $lockFile = $dir . '/state.lock';
            $lock = @fopen($lockFile, 'c');
            if ($lock) {
                @flock($lock, LOCK_EX);
            }
            $state = self::stateReadRaw();
            $result = call_user_func($callback, $state);
            if (is_array($result)) {
                $state = $result;
            }
            self::stateWriteRaw($state);
            if ($lock) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
            }
            return $state;
        }

        public static function log($message, $context = array())
        {
            $dir = self::dataDir();
            $line = '[' . date('Y-m-d H:i:s') . '] ' . $message;
            if (!empty($context)) {
                $line .= ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            @file_put_contents($dir . '/debug.log', $line . "\n", FILE_APPEND | LOCK_EX);
        }

        public static function http($url, $method = 'GET', $body = null, $headers = array(), $timeout = 15)
        {
            $result = array('ok' => false, 'code' => 0, 'body' => '', 'json' => null, 'error' => '');
            if (!function_exists('curl_init')) {
                $result['error'] = '服务器未启用 cURL 扩展';
                return $result;
            }

            $ch = curl_init($url);
            $opts = array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 5,
                CURLOPT_CONNECTTIMEOUT => min(8, $timeout),
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_ENCODING => '',
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT => 'Mozilla/5.0 WeChatPublish/' . self::VERSION,
                CURLOPT_HTTPHEADER => $headers,
            );
            if (strtoupper($method) === 'POST') {
                $opts[CURLOPT_POST] = true;
                $opts[CURLOPT_POSTFIELDS] = is_string($body) ? $body : '';
            }
            curl_setopt_array($ch, $opts);
            $resp = curl_exec($ch);
            $result['code'] = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $result['error'] = curl_error($ch);
            curl_close($ch);

            if (is_string($resp)) {
                $result['body'] = $resp;
                $result['ok'] = $result['code'] >= 200 && $result['code'] < 300;
                $json = json_decode($resp, true);
                if (is_array($json)) {
                    $result['json'] = $json;
                }
            }

            return $result;
        }

        public static function httpJson($url, $method = 'GET', $data = null, $headers = array(), $timeout = 15)
        {
            if ($data !== null) {
                $headers[] = 'Content-Type: application/json; charset=utf-8';
            }
            $body = $data === null ? null : json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return self::http($url, $method, $body, $headers, $timeout);
        }

        public static function explainError($errcode, $errmsg = '')
        {
            $errcode = (int) $errcode;
            $map = array(
                40001 => 'AppSecret 不正确，或 access_token 已失效。',
                40013 => 'AppID 不正确，请核对公众号后台的 AppID。',
                40125 => 'AppSecret 不正确，请在公众号后台重置后重新填写。',
                40164 => '当前服务器 IP 不在公众号 IP 白名单，请把本页显示的服务器 IP 加入白名单。',
                48001 => '该公众号没有此接口权限（常见于未认证订阅号），需使用公众号后台或认证账号。',
                41002 => '缺少 AppID。',
                41004 => '缺少 AppSecret。',
                42001 => 'access_token 已过期，请重试。',
            );
            $text = $map[$errcode] ?? (string) $errmsg;
            if ($errmsg !== '' && isset($map[$errcode])) {
                $text .= '（错误信息：' . $errmsg . '）';
            }
            return $text;
        }

        public static function clearToken()
        {
            self::stateMutate(function ($state) {
                $state['token'] = array();
                return $state;
            });
        }

        public static function getToken($force = false)
        {
            $cfg = self::config();
            if ($cfg['appId'] === '' || $cfg['appSecret'] === '') {
                return array('ok' => false, 'error' => '请先在插件设置中填写公众号 AppID 和 AppSecret。');
            }

            if (!$force) {
                $state = self::stateRead();
                $cache = isset($state['token']) && is_array($state['token']) ? $state['token'] : array();
                if (!empty($cache['value']) && !empty($cache['expires_at']) && (int) $cache['expires_at'] > time() + 60
                    && (empty($cache['appid']) || $cache['appid'] === $cfg['appId'])) {
                    return array('ok' => true, 'token' => (string) $cache['value'], 'expires_in' => (int) $cache['expires_at'] - time(), 'cached' => true);
                }
            }

            $lastError = array('ok' => false, 'error' => '获取 access_token 失败', 'errcode' => 0, 'errmsg' => '');

            // 1) 推荐：稳定版 access_token 接口
            $resp = self::httpJson(
                'https://api.weixin.qq.com/cgi-bin/stable_token',
                'POST',
                array(
                    'grant_type' => 'client_credential',
                    'appid' => $cfg['appId'],
                    'secret' => $cfg['appSecret'],
                    'force_refresh' => (bool) $force,
                ),
                array(),
                15
            );
            $json = $resp['json'];
            if (is_array($json) && !empty($json['access_token'])) {
                $expires = isset($json['expires_in']) ? (int) $json['expires_in'] : 7200;
                self::stateMutate(function ($state) use ($json, $expires, $cfg) {
                    $state['token'] = array(
                        'value' => (string) $json['access_token'],
                        'expires_at' => time() + max(60, $expires - 120),
                        'appid' => $cfg['appId'],
                    );
                    return $state;
                });
                return array('ok' => true, 'token' => (string) $json['access_token'], 'expires_in' => $expires, 'cached' => false);
            }
            if (is_array($json)) {
                $lastError = array(
                    'ok' => false,
                    'errcode' => isset($json['errcode']) ? (int) $json['errcode'] : 0,
                    'errmsg' => isset($json['errmsg']) ? (string) $json['errmsg'] : '',
                    'error' => self::explainError($json['errcode'] ?? 0, $json['errmsg'] ?? ''),
                );
            } elseif ($resp['error'] !== '') {
                $lastError = array('ok' => false, 'error' => '请求微信接口失败：' . $resp['error'], 'errcode' => 0, 'errmsg' => '');
            }

            // 2) 兼容：普通 access_token 接口
            $url = 'https://api.weixin.qq.com/cgi-bin/token?grant_type=client_credential&appid='
                . rawurlencode($cfg['appId']) . '&secret=' . rawurlencode($cfg['appSecret']);
            $resp2 = self::http($url, 'GET', null, array(), 15);
            $json2 = $resp2['json'];
            if (is_array($json2) && !empty($json2['access_token'])) {
                $expires = isset($json2['expires_in']) ? (int) $json2['expires_in'] : 7200;
                self::stateMutate(function ($state) use ($json2, $expires, $cfg) {
                    $state['token'] = array(
                        'value' => (string) $json2['access_token'],
                        'expires_at' => time() + max(60, $expires - 120),
                        'appid' => $cfg['appId'],
                    );
                    return $state;
                });
                return array('ok' => true, 'token' => (string) $json2['access_token'], 'expires_in' => $expires, 'cached' => false);
            }
            if (is_array($json2) && isset($json2['errcode'])) {
                $err = array(
                    'ok' => false,
                    'errcode' => (int) $json2['errcode'],
                    'errmsg' => (string) ($json2['errmsg'] ?? ''),
                    'error' => self::explainError((int) $json2['errcode'], (string) ($json2['errmsg'] ?? '')),
                );
                if (empty($lastError['errcode'])) {
                    $lastError = $err;
                }
            }

            return $lastError;
        }

        public static function apiCall($path, $method = 'GET', $data = null, $query = array())
        {
            $attempt = 0;
            $last = array('ok' => false, 'error' => '接口调用失败', 'errcode' => 0, 'errmsg' => '');

            while ($attempt < 2) {
                $attempt++;
                $tok = self::getToken($attempt > 1);
                if (empty($tok['ok'])) {
                    return $tok;
                }
                $q = $query;
                $q['access_token'] = $tok['token'];
                $url = 'https://api.weixin.qq.com' . $path . '?' . http_build_query($q);
                $resp = $data === null
                    ? self::http($url, $method, null, array(), 20)
                    : self::httpJson($url, $method, $data, array(), 20);
                $json = $resp['json'];
                if (!is_array($json)) {
                    return array('ok' => false, 'error' => '微信接口返回异常：' . ($resp['error'] ?: substr($resp['body'], 0, 200)), 'errcode' => 0, 'errmsg' => '');
                }
                if (isset($json['errcode']) && (int) $json['errcode'] !== 0) {
                    $err = (int) $json['errcode'];
                    $last = array(
                        'ok' => false,
                        'errcode' => $err,
                        'errmsg' => (string) ($json['errmsg'] ?? ''),
                        'error' => self::explainError($err, (string) ($json['errmsg'] ?? '')),
                    );
                    if (in_array($err, array(40014, 42001, 40001), true) && $attempt < 2) {
                        self::clearToken();
                        continue;
                    }
                    return $last;
                }
                return array('ok' => true, 'data' => $json);
            }
            return $last;
        }

        public static function listDrafts($offset = 0, $count = 20)
        {
            $resp = self::apiCall('/cgi-bin/draft/batchget', 'POST', array(
                'offset' => max(0, (int) $offset),
                'count' => min(20, max(1, (int) $count)),
                'no_content' => 1,
            ));
            if (empty($resp['ok'])) {
                return $resp;
            }
            $data = $resp['data'];
            $items = array();
            foreach (($data['item'] ?? array()) as $item) {
                $news = isset($item['content']['news_item']) && is_array($item['content']['news_item'])
                    ? $item['content']['news_item'] : array();
                $first = $news[0] ?? array();
                $items[] = array(
                    'media_id' => (string) ($item['media_id'] ?? ''),
                    'update_time' => (int) ($item['update_time'] ?? 0),
                    'title' => (string) ($first['title'] ?? '未命名草稿'),
                    'digest' => (string) ($first['digest'] ?? ''),
                    'count' => count($news),
                    'titles' => array_map(function ($n) { return (string) ($n['title'] ?? ''); }, $news),
                );
            }
            return array('ok' => true, 'items' => $items, 'total_count' => (int) ($data['total_count'] ?? 0));
        }

        public static function getDraft($mediaId)
        {
            return self::apiCall('/cgi-bin/draft/get', 'POST', array('media_id' => (string) $mediaId));
        }

        public static function mediaGet($mediaId)
        {
            $attempt = 0;
            while ($attempt < 2) {
                $attempt++;
                $tok = self::getToken($attempt > 1);
                if (empty($tok['ok'])) {
                    return $tok;
                }
                $url = 'https://api.weixin.qq.com/cgi-bin/media/get?' . http_build_query(array(
                    'access_token' => $tok['token'],
                    'media_id' => (string) $mediaId,
                ));
                $resp = self::http($url, 'GET', null, array(), 20);
                $json = $resp['json'];
                if (is_array($json) && isset($json['errcode']) && (int) $json['errcode'] !== 0) {
                    $err = (int) $json['errcode'];
                    if (in_array($err, array(40014, 42001, 40001), true) && $attempt < 2) {
                        self::clearToken();
                        continue;
                    }
                    return array('ok' => false, 'errcode' => $err, 'errmsg' => (string) ($json['errmsg'] ?? ''), 'error' => self::explainError($err, (string) ($json['errmsg'] ?? '')));
                }
                if (!$resp['ok'] || $resp['body'] === '') {
                    return array('ok' => false, 'error' => '下载微信素材失败：' . ($resp['error'] ?: ('HTTP ' . $resp['code'])));
                }
                return array('ok' => true, 'body' => $resp['body'], 'content_type' => self::headerContentType($resp));
            }
            return array('ok' => false, 'error' => '下载微信素材失败');
        }

        protected static function headerContentType($resp)
        {
            // cURL 没有返回响应头时，用文件头判断类型即可
            return '';
        }

        public static function downloadImageUrl($url, $referer = '')
        {
            $url = html_entity_decode((string) $url, ENT_QUOTES, 'UTF-8');
            $url = trim($url);
            if ($url === '' || !preg_match('#^https?://#i', $url)) {
                return array('ok' => false, 'error' => '图片地址无效');
            }
            $host = strtolower((string) parse_url($url, PHP_URL_HOST));
            if (!self::isAllowedImageHost($host)) {
                return array('ok' => false, 'error' => '不允许的图片域名：' . $host);
            }
            $headers = array(
                'Accept: image/avif,image/webp,image/apng,image/*,*/*;q=0.8',
                'Referer: ' . ($referer !== '' ? $referer : 'https://mp.weixin.qq.com/'),
            );
            $resp = self::http($url, 'GET', null, $headers, 25);
            if (!$resp['ok'] || $resp['body'] === '') {
                return array('ok' => false, 'error' => '图片下载失败：' . ($resp['error'] ?: ('HTTP ' . $resp['code'])));
            }
            return array('ok' => true, 'body' => $resp['body']);
        }

        public static function isAllowedImageHost($host)
        {
            $host = strtolower($host);
            return (bool) preg_match('#(^|\.)(qpic\.cn|qlogo\.cn|weixin\.qq\.com|gtimg\.cn)$#i', $host)
                || $host === strtolower((string) parse_url(self::siteUrl(), PHP_URL_HOST));
        }

        /* ---------------- 公众号文章链接解析与分享卡片 ---------------- */

        const WECHAT_ARTICLE_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 MicroMessenger/8.0.50(0x1800322d) NetType/WIFI Language/zh_CN';

        public static function isWechatArticleUrl($url)
        {
            $url = html_entity_decode(trim((string) $url), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($url === '' || !preg_match('#^https?://#i', $url)) {
                return false;
            }
            $parts = @parse_url($url);
            if (!is_array($parts) || empty($parts['host'])) {
                return false;
            }
            if (strtolower((string) $parts['host']) !== 'mp.weixin.qq.com') {
                return false;
            }
            $path = isset($parts['path']) ? (string) $parts['path'] : '';
            return (bool) preg_match('#^/s(?:/|$)#i', $path);
        }

        public static function findWechatArticleUrls($text)
        {
            $urls = array();
            if (preg_match_all('#https?://mp\.weixin\.qq\.com/s(?:/[A-Za-z0-9_\-]+|\?[^\s<>"\']*)#i', (string) $text, $m)) {
                foreach ($m[0] as $u) {
                    $u = html_entity_decode(trim((string) $u), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $u = rtrim($u, ".,;!?，。；！？）)】]");
                    if ($u !== '' && self::isWechatArticleUrl($u) && !in_array($u, $urls, true)) {
                        $urls[] = $u;
                    }
                }
            }
            return $urls;
        }

        protected static function decodeWechatValue($value)
        {
            $value = trim((string) $value);
            $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $value = preg_replace_callback('/\\\\x([0-9a-fA-F]{2})/', function ($m) {
                return chr(hexdec($m[1]));
            }, $value);
            $value = str_replace(array('\\/', '\\n', '\\r', '\\t'), array('/', ' ', '', ''), (string) $value);
            return trim((string) $value);
        }

        protected static function firstWechatMatch($html, $patterns)
        {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $html, $m)) {
                    $value = self::decodeWechatValue(isset($m[1]) ? $m[1] : '');
                    if ($value !== '') {
                        return $value;
                    }
                }
            }
            return '';
        }

        protected static function fetchWechatArticleHtml($url)
        {
            if (!function_exists('curl_init')) {
                return array('ok' => false, 'error' => '服务器未启用 cURL 扩展');
            }
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 4,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_ENCODING => '',
                CURLOPT_USERAGENT => self::WECHAT_ARTICLE_UA,
                CURLOPT_HTTPHEADER => array(
                    'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    'Accept-Language: zh-CN,zh;q=0.9',
                    'Referer: https://mp.weixin.qq.com/',
                ),
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ));
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            $sslErr = (int) curl_errno($ch);
            curl_close($ch);
            if ((!is_string($body) || $body === '') && in_array($sslErr, array(35, 51, 60, 77), true)) {
                $ch = curl_init($url);
                curl_setopt_array($ch, array(
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_MAXREDIRS => 4,
                    CURLOPT_CONNECTTIMEOUT => 10,
                    CURLOPT_TIMEOUT => 30,
                    CURLOPT_ENCODING => '',
                    CURLOPT_USERAGENT => self::WECHAT_ARTICLE_UA,
                    CURLOPT_HTTPHEADER => array(
                        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                        'Accept-Language: zh-CN,zh;q=0.9',
                        'Referer: https://mp.weixin.qq.com/',
                    ),
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => 0,
                ));
                $body = curl_exec($ch);
                $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $err = curl_error($ch);
                curl_close($ch);
            }
            if (!is_string($body) || $body === '' || $code < 200 || $code >= 300) {
                return array('ok' => false, 'error' => '抓取公众号文章失败：' . ($err !== '' ? $err : ('HTTP ' . $code)));
            }
            if (strlen($body) < 2000) {
                return array('ok' => false, 'error' => '公众号文章页面内容为空');
            }
            return array('ok' => true, 'body' => $body);
        }

        protected static function saveWechatCover($coverUrl)
        {
            $coverUrl = html_entity_decode(trim((string) $coverUrl), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($coverUrl === '') {
                return '';
            }
            if (strpos($coverUrl, '//') === 0) {
                $coverUrl = 'https:' . $coverUrl;
            }
            $dl = self::downloadImageUrl($coverUrl, 'https://mp.weixin.qq.com/');
            if (empty($dl['ok']) || empty($dl['body'])) {
                return '';
            }
            $saved = self::saveImage($dl['body'], '', 45);
            if (!empty($saved['ok']) && !empty($saved['url'])) {
                return (string) $saved['url'];
            }
            $ext = self::detectImageExt($dl['body']);
            if ($ext === '') {
                $ext = 'jpg';
            }
            $relDir = 'usr/uploads/wechat-card/' . date('Y') . '/' . date('m');
            $absDir = rtrim(__TYPECHO_ROOT_DIR__, '/') . '/' . $relDir;
            if (!self::ensureDir($absDir, 0755) || !is_writable($absDir)) {
                return '';
            }
            $name = 'wx-' . date('YmdHis') . '-' . self::randomHex(4) . '.' . $ext;
            $abs = $absDir . '/' . $name;
            if (@file_put_contents($abs, $dl['body']) === false) {
                return '';
            }
            @chmod($abs, 0644);
            return self::siteUrl() . '/' . $relDir . '/' . $name;
        }

        public static function getWechatArticle($url, $force = false)
        {
            $url = html_entity_decode(trim((string) $url), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $url = rtrim($url, ".,;!?，。；！？）)】]");
            if (!self::isWechatArticleUrl($url)) {
                return array('ok' => false, 'error' => '不是微信公众号文章链接');
            }
            $cacheDir = self::dataDir() . '/wxcards';
            self::ensureDir($cacheDir, 0700);
            $cacheFile = $cacheDir . '/' . md5($url) . '.json';
            if (!$force && is_file($cacheFile)) {
                $raw = @file_get_contents($cacheFile);
                $json = is_string($raw) ? json_decode($raw, true) : null;
                if (is_array($json) && !empty($json['ok']) && !empty($json['title']) && !empty($json['cover'])
                    && (time() - (int) ($json['fetched_at'] ?? 0)) < 7 * 86400) {
                    return $json;
                }
            }

            $resp = self::fetchWechatArticleHtml($url);
            if (empty($resp['ok'])) {
                self::log('wechat article fetch failed', array('url' => $url, 'error' => $resp['error'] ?? ''));
                return array('ok' => false, 'error' => $resp['error'] ?? '抓取公众号文章失败');
            }
            $html = (string) $resp['body'];
            $title = self::firstWechatMatch($html, array(
                '/<meta[^>]+(?:property|name)=["\']og:title["\'][^>]*content=["\']([^"\']*)["\']/i',
                '/<meta[^>]+content=["\']([^"\']*)["\'][^>]+(?:property|name)=["\']og:title["\']/i',
                '/<meta[^>]+(?:property|name)=["\']twitter:title["\'][^>]*content=["\']([^"\']*)["\']/i',
                '/var\s+msg_title\s*=\s*(?:htmlDecode\()?\s*"([^"]*)"/i',
            ));
            if ($title === '') {
                self::log('wechat article title missing', array('url' => $url));
                return array('ok' => false, 'error' => '未能解析到公众号文章标题（链接可能失效或被微信拦截）');
            }
            $account = self::firstWechatMatch($html, array(
                '/var\s+nickname\s*=\s*(?:htmlDecode\()?\s*"([^"]*)"/i',
                '/var\s+profile_nickname\s*=\s*(?:htmlDecode\()?\s*"([^"]*)"/i',
                '/var\s+nickname\s*=\s*htmlDecode\("([^"]*)"\)/i',
            ));
            if ($account === '') {
                $account = '公众号';
            }
            $coverSource = self::firstWechatMatch($html, array(
                '/var\s+msg_cdn_url\s*=\s*"([^"]*)"/i',
                '/var\s+cdn_url_235_1\s*=\s*"([^"]*)"/i',
                '/<meta[^>]+(?:property|name)=["\']og:image["\'][^>]*content=["\']([^"\']*)["\']/i',
                '/<meta[^>]+content=["\']([^"\']*)["\'][^>]+(?:property|name)=["\']og:image["\']/i',
                '/var\s+cdn_url_1_1\s*=\s*"([^"]*)"/i',
            ));
            $desc = self::firstWechatMatch($html, array(
                '/<meta[^>]+(?:property|name)=["\']og:description["\'][^>]*content=["\']([^"\']*)["\']/i',
                '/var\s+msg_desc\s*=\s*(?:htmlDecode\()?\s*"([^"]*)"/i',
            ));
            $cover = $coverSource !== '' ? self::saveWechatCover($coverSource) : '';
            if ($cover === '' && $coverSource !== '') {
                $cover = $coverSource;
            }
            $data = array(
                'ok' => true,
                'url' => $url,
                'title' => $title,
                'account' => $account,
                'cover' => $cover,
                'cover_source' => $coverSource,
                'desc' => $desc,
                'fetched_at' => time(),
            );
            @file_put_contents($cacheFile, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
            self::log('wechat article parsed', array('url' => $url, 'title' => $title, 'account' => $account, 'cover' => $cover));
            return $data;
        }

        public static function buildWechatCardHtml($data)
        {
            $url = htmlspecialchars((string) ($data['url'] ?? ''), ENT_QUOTES, 'UTF-8');
            $title = htmlspecialchars((string) ($data['title'] ?? ''), ENT_QUOTES, 'UTF-8');
            $account = htmlspecialchars((string) ($data['account'] ?? ''), ENT_QUOTES, 'UTF-8');
            $cover = htmlspecialchars((string) ($data['cover'] ?? ''), ENT_QUOTES, 'UTF-8');
            $thumb = $cover !== ''
                ? '<span class="wx-card-thumb"><img class="wx-card-cover" src="' . $cover . '" alt="" loading="lazy" decoding="async"></span>'
                : '';
            return '<!--SLEEK_WX_CARD_START--><div class="wx-share-card" data-wx-card data-wx-account="' . $account . '"><a class="wx-card-link" href="' . $url . '" target="_blank" rel="noopener noreferrer"><span class="wx-card-title">' . $title . '</span>' . $thumb . '<span class="wx-card-source">' . $account . '</span></a></div><!--SLEEK_WX_CARD_END-->';
        }

        public static function transformWechatUrls($content)
        {
            $raw = (string) $content;
            $result = array('content' => $raw, 'changed' => false, 'first' => null, 'only_url' => false, 'urls' => array());
            $urls = self::findWechatArticleUrls($raw);
            if (empty($urls)) {
                return $result;
            }
            $result['urls'] = $urls;
            $check = preg_replace('/^\s*<!--markdown-->\s*/i', '', $raw);
            $trimmed = trim((string) $check);
            $result['only_url'] = (bool) preg_match('#^https?://mp\.weixin\.qq\.com/s(?:/[A-Za-z0-9_\-]+|\?[^\s<>"\']*)$#i', $trimmed);

            $protected = array();
            $work = preg_replace_callback('/<!--\s*SLEEK_WX_CARD_START\s*-->.*?<!--\s*SLEEK_WX_CARD_END\s*-->/is', function ($m) use (&$protected) {
                $key = '@@SLEEK_WXCARD_' . count($protected) . '@@';
                $protected[$key] = $m[0];
                return $key;
            }, $raw);

            $map = array();
            foreach ($urls as $u) {
                $data = self::getWechatArticle($u);
                if (!empty($data['ok'])) {
                    $map[$u] = self::buildWechatCardHtml($data);
                    if ($result['first'] === null) {
                        $result['first'] = $data;
                    }
                }
            }
            if (!empty($map)) {
                $work = preg_replace_callback('#(?<![="\'\(\[])(https?://mp\.weixin\.qq\.com/s(?:/[A-Za-z0-9_\-]+|\?[^\s<>"\']*))#i', function ($m) use ($map, &$result) {
                    $url = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $trail = '';
                    while ($url !== '' && preg_match('/[.,;!?，。；！？）)】\]]+$/u', $url, $tm)) {
                        $trail = $tm[0] . $trail;
                        $url = substr($url, 0, -strlen($tm[0]));
                    }
                    if (isset($map[$url])) {
                        $result['changed'] = true;
                        return $map[$url] . $trail;
                    }
                    return $m[0];
                }, $work);
            }
            if (!empty($protected)) {
                $work = strtr($work, $protected);
            }
            $result['content'] = $work;
            return $result;
        }

        public static function detectImageExt($bytes)
        {
            if (strncmp($bytes, "\xFF\xD8\xFF", 3) === 0) {
                return 'jpg';
            }
            if (strncmp($bytes, "\x89PNG\r\n\x1A\n", 8) === 0) {
                return 'png';
            }
            if (strncmp($bytes, 'GIF87a', 6) === 0 || strncmp($bytes, 'GIF89a', 6) === 0) {
                return 'gif';
            }
            if (strlen($bytes) > 12 && substr($bytes, 0, 4) === 'RIFF' && substr($bytes, 8, 4) === 'WEBP') {
                return 'webp';
            }
            return '';
        }

        /**
         * 直接上传图片到 7bu 图床（复用 LskyProUpload 插件里已配置的 7bu API 与 Token），
         * 不再写入本站 /usr/uploads，避免占用服务器磁盘与带宽。
         */
        /**
         * 上传前压缩过大的图片，避免服务器到 7bu 线路较慢时上传耗时过长。
         * 只处理 jpg/png/webp；小图或尺寸不大时保持原图。
         */
        public static function optimizeImageBytes($bytes, $ext)
        {
            if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
                return array($bytes, $ext);
            }
            if (!in_array($ext, array('jpg', 'png', 'webp'), true)) {
                return array($bytes, $ext);
            }
            $info = @getimagesizefromstring($bytes);
            if (!is_array($info) || empty($info[0]) || empty($info[1])) {
                return array($bytes, $ext);
            }
            $w = (int) $info[0];
            $h = (int) $info[1];
            $maxSide = 1600;
            $overSize = strlen($bytes) > 300 * 1024;
            $overDim = max($w, $h) > 1920;
            if (!$overSize && !$overDim) {
                return array($bytes, $ext);
            }
            $src = @imagecreatefromstring($bytes);
            if (!$src) {
                return array($bytes, $ext);
            }
            $scale = min(1.0, $maxSide / max($w, $h));
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $dst = imagecreatetruecolor($nw, $nh);
            if (!$dst) {
                imagedestroy($src);
                return array($bytes, $ext);
            }
            $white = imagecolorallocate($dst, 255, 255, 255);
            imagefilledrectangle($dst, 0, 0, $nw, $nh, $white);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($src);

            $best = '';
            foreach (array(82, 74, 66) as $q) {
                ob_start();
                imagejpeg($dst, null, $q);
                $out = ob_get_clean();
                if (is_string($out) && $out !== '') {
                    $best = $out;
                    if (strlen($out) <= 300 * 1024) {
                        break;
                    }
                }
            }
            imagedestroy($dst);
            if ($best !== '' && strlen($best) < strlen($bytes)) {
                return array($best, 'jpg');
            }
            return array($bytes, $ext);
        }

        public static function uploadImageTo7bu($bytes, $ext, $timeout = 60)
        {
            if (!function_exists('curl_init')) {
                return array('ok' => false, 'error' => '服务器未启用 cURL 扩展，无法上传 7bu 图床');
            }

            $api = '';
            $token = '';
            $strategyId = '';
            try {
                $options = \Widget\Options::alloc();
                $o = $options->plugin('LskyProUpload');
                $api = isset($o->api) ? trim((string) $o->api) : '';
                $token = isset($o->token) ? trim((string) $o->token) : '';
                $strategyId = isset($o->strategy_id) ? trim((string) $o->strategy_id) : '';
            } catch (\Throwable $e) {
                // 插件未配置时在下面统一提示
            }

            $api = rtrim($api, '/');
            if ($api === '' || $token === '') {
                return array('ok' => false, 'error' => '7bu 图床未配置（请在 LskyProUpload 插件中填写 7bu 的 Api 和 Token）');
            }

            $tmp = tempnam(sys_get_temp_dir(), 'wxp7bu_');
            if ($tmp === false || @file_put_contents($tmp, $bytes) === false) {
                if ($tmp !== false && is_file($tmp)) {
                    @unlink($tmp);
                }
                return array('ok' => false, 'error' => '创建图片临时文件失败');
            }

            $mimeMap = array(
                'jpg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
            );
            $mime = isset($mimeMap[$ext]) ? $mimeMap[$ext] : 'application/octet-stream';
            $name = 'wx-' . date('Ymd-His') . '-' . self::randomHex(4) . '.' . $ext;
            $fields = array('file' => new \CURLFile($tmp, $mime, $name));
            if ($strategyId !== '') {
                $fields['strategy_id'] = $strategyId;
            }
            $auth = preg_match('/^Bearer\s+/i', $token) ? $token : 'Bearer ' . $token;

            $ch = curl_init($api . '/api/v1/upload');
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $fields,
                CURLOPT_HTTPHEADER => array(
                    'Accept: application/json',
                    'Authorization: ' . $auth,
                    'Expect:',
                ),
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => max(10, (int) $timeout),
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT => 'Mozilla/5.0 WeChatPublish/' . self::VERSION,
            ));
            $raw = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);
            @unlink($tmp);

            if (!is_string($raw) || $raw === '') {
                return array('ok' => false, 'error' => '7bu 图床上传失败：' . ($err !== '' ? $err : ('HTTP ' . $code)));
            }

            $json = json_decode($raw, true);
            $url = is_array($json) && isset($json['data']['links']['url']) ? trim((string) $json['data']['links']['url']) : '';
            if (!is_array($json) || empty($json['status']) || $url === '' || !preg_match('#^https?://#i', $url)) {
                $msg = '';
                if (is_array($json)) {
                    $msg = (string) ($json['message'] ?? ($json['msg'] ?? ''));
                }
                if ($msg === '') {
                    $msg = 'HTTP ' . $code;
                }
                return array('ok' => false, 'error' => '7bu 图床上传失败：' . $msg);
            }

            return array(
                'ok' => true,
                'url' => $url,
                'path' => $url,
                'host' => '7bu',
            );
        }

        public static function saveImage($bytes, $mime = '', $uploadTimeout = 60)
        {
            if (!is_string($bytes) || $bytes === '') {
                return array('ok' => false, 'error' => '图片内容为空');
            }
            if (strlen($bytes) > 20 * 1024 * 1024) {
                return array('ok' => false, 'error' => '图片超过 20MB');
            }
            $ext = self::detectImageExt($bytes);
            if ($ext === '') {
                return array('ok' => false, 'error' => '不是支持的图片格式');
            }

            $prepared = self::optimizeImageBytes($bytes, $ext);
            $bytes = $prepared[0];
            $ext = $prepared[1];

            /* 直接传到 7bu 图床，不再落盘到本站 uploads 目录 */
            return self::uploadImageTo7bu($bytes, $ext, $uploadTimeout);
        }

        public static function getChatImage($mediaId, $picUrl, $uploadTimeout = 60)
        {
            if ($mediaId !== '' && self::config()['appId'] !== '' && self::config()['appSecret'] !== '') {
                $media = self::mediaGet($mediaId);
                if (!empty($media['ok'])) {
                    $saved = self::saveImage($media['body'], '', $uploadTimeout);
                    if (!empty($saved['ok'])) {
                        return $saved;
                    }
                }
            }
            if ($picUrl !== '') {
                $dl = self::downloadImageUrl($picUrl);
                if (!empty($dl['ok'])) {
                    return self::saveImage($dl['body'], '', $uploadTimeout);
                }
                return $dl;
            }
            return array('ok' => false, 'error' => '无法获取图片（缺少 MediaId 或图片下载失败）');
        }

        /* ---------------- 微信图片后台任务：回调先秒回，避免超过5秒被微信判定超时 ---------------- */

        public static function jobsDir()
        {
            $dir = self::dataDir() . '/jobs';
            self::ensureDir($dir, 0700);
            return $dir;
        }

        public static function validJobId($id)
        {
            return is_string($id) && preg_match('/^[a-f0-9]{16}$/', $id) === 1;
        }

        public static function createImageJob($openid, $msgKey, $mediaId, $picUrl)
        {
            $id = self::randomHex(8);
            $job = array(
                'id' => $id,
                'openid' => (string) $openid,
                'msgKey' => (string) $msgKey,
                'mediaId' => (string) $mediaId,
                'picUrl' => (string) $picUrl,
                'created' => time(),
            );
            $file = self::jobsDir() . '/' . $id . '.json';
            $ok = @file_put_contents($file, json_encode($job, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
            if ($ok === false) {
                return array();
            }
            @chmod($file, 0600);
            return $job;
        }

        public static function readJob($jobId)
        {
            if (!self::validJobId($jobId)) {
                return array();
            }
            $file = self::jobsDir() . '/' . $jobId . '.json';
            if (!is_file($file)) {
                return array();
            }
            $raw = @file_get_contents($file);
            $job = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
            return is_array($job) ? $job : array();
        }

        public static function spawnImageWorker($jobId)
        {
            if (!self::validJobId($jobId)) {
                return false;
            }
            $worker = __DIR__ . '/worker.php';
            if (!is_file($worker)) {
                return false;
            }
            $candidates = array();
            if (defined('PHP_BINDIR') && PHP_BINDIR) {
                $candidates[] = rtrim(PHP_BINDIR, '/') . '/php';
            }
            $candidates[] = '/usr/local/bin/php';
            $candidates[] = '/opt/alt/php74/usr/bin/php';
            $candidates[] = '/usr/bin/php';
            // lsphp 在 LiteSpeed 下是网页 SAPI，不支持 -d/-r，放到最后且不加参数
            if (defined('PHP_BINARY') && PHP_BINARY) {
                $candidates[] = PHP_BINARY;
            }
            $php = '';
            foreach (array_unique($candidates) as $cand) {
                if ($cand !== '' && @is_executable($cand) && strpos(basename($cand), 'lsphp') === false) {
                    $php = $cand;
                    break;
                }
            }
            if ($php === '') {
                return false;
            }
            $cmd = 'nohup ' . escapeshellarg($php)
                . ' -d memory_limit=256M -d max_execution_time=0'
                . ' ' . escapeshellarg($worker)
                . ' ' . escapeshellarg($jobId)
                . ' > /dev/null 2>&1 &';
            if (function_exists('shell_exec')) {
                @shell_exec($cmd);
                return true;
            }
            if (function_exists('exec')) {
                @exec($cmd);
                return true;
            }
            return false;
        }

        public static function finishImageJob($jobId, $result)
        {
            $job = self::readJob($jobId);
            if (empty($job)) {
                return;
            }
            $openid = (string) ($job['openid'] ?? '');
            $msgKey = (string) ($job['msgKey'] ?? '');
            $ok = !empty($result['ok']) && !empty($result['url']);
            $url = $ok ? trim((string) $result['url']) : '';
            $error = $ok ? '' : (string) ($result['error'] ?? '未知错误');
            $found = false;
            $count = 0;
            self::stateMutate(function ($s) use ($jobId, $openid, $msgKey, $ok, $url, $error, &$found, &$count) {
                if (!empty($s['sessions'][$openid]['blocks']) && is_array($s['sessions'][$openid]['blocks'])) {
                    foreach ($s['sessions'][$openid]['blocks'] as $i => $b) {
                        if (is_array($b) && isset($b['pendingId']) && (string) $b['pendingId'] === $jobId) {
                            $found = true;
                            if ($ok) {
                                $s['sessions'][$openid]['blocks'][$i] = array(
                                    'type' => 'image',
                                    'url' => $url,
                                    'created' => isset($b['created']) ? (int) $b['created'] : time(),
                                );
                            } else {
                                $s['sessions'][$openid]['blocks'][$i] = array(
                                    'type' => 'image_error',
                                    'error' => $error,
                                    'created' => isset($b['created']) ? (int) $b['created'] : time(),
                                );
                            }
                        }
                    }
                    $s['sessions'][$openid]['updated'] = time();
                    foreach ($s['sessions'][$openid]['blocks'] as $b) {
                        $t = is_array($b) ? ($b['type'] ?? '') : '';
                        if ($t === 'text' || $t === 'image' || $t === 'voice') {
                            $count++;
                        }
                    }
                }
                if ($msgKey !== '') {
                    if ($ok && $found) {
                        $reply = '图片已上传到图床（正文共 ' . $count . ' 段）。发送「发布」即可发布。';
                    } elseif ($ok) {
                        $reply = '图片已上传到图床，但对应的文章已结束，未加入正文。';
                    } else {
                        $reply = '图片上传失败：' . $error;
                    }
                    $s['processed'][$msgKey] = array('time' => time(), 'reply' => $reply);
                }
                return $s;
            });
            @unlink(self::jobsDir() . '/' . $jobId . '.json');
        }

        public static function runImageJob($jobId)
        {
            if (!self::validJobId($jobId)) {
                return;
            }
            $job = self::readJob($jobId);
            if (empty($job)) {
                return;
            }
            @set_time_limit(0);
            @ignore_user_abort(true);
            $lockFile = self::jobsDir() . '/' . $jobId . '.lock';
            $lock = @fopen($lockFile, 'c');
            if ($lock && !@flock($lock, LOCK_EX | LOCK_NB)) {
                @fclose($lock);
                return;
            }
            try {
                $res = self::getChatImage((string) ($job['mediaId'] ?? ''), (string) ($job['picUrl'] ?? ''), 240);
                if (empty($res['ok'])) {
                    self::log('image job failed', array('job' => $jobId, 'error' => (string) ($res['error'] ?? '')));
                }
            } catch (\Throwable $e) {
                $res = array('ok' => false, 'error' => $e->getMessage());
                self::log('image job exception: ' . $e->getMessage(), array('job' => $jobId));
            }
            self::finishImageJob($jobId, $res);
            if ($lock) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
            }
            @unlink($lockFile);
        }

        public static function ffmpegBinary()
        {
            $candidates = array(
                self::dataDir() . '/bin/ffmpeg',
                dirname(__TYPECHO_ROOT_DIR__) . '/.wechat-publish/bin/ffmpeg',
            );
            foreach ($candidates as $file) {
                if (is_file($file) && is_executable($file)) {
                    return $file;
                }
            }
            return '';
        }

        public static function detectAudioExt($bytes, $formatHint = '')
        {
            $bytes = (string) $bytes;
            if (strncmp($bytes, '#!AMR', 5) === 0) {
                return 'amr';
            }
            if (strncmp($bytes, '#!SILK', 6) === 0 || strncmp($bytes, "\x02#!SILK", 7) === 0) {
                return 'silk';
            }
            if (strncmp($bytes, 'OggS', 4) === 0) {
                return 'ogg';
            }
            if (strncmp($bytes, 'RIFF', 4) === 0) {
                return 'wav';
            }
            if (strncmp($bytes, 'ID3', 3) === 0 || (strlen($bytes) > 2 && ord($bytes[0]) === 0xFF && (ord($bytes[1]) & 0xE0) === 0xE0)) {
                return 'mp3';
            }
            if (strlen($bytes) > 12 && substr($bytes, 4, 4) === 'ftyp') {
                return 'm4a';
            }
            $hint = strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $formatHint));
            if ($hint === 'speex') {
                return 'ogg';
            }
            if (in_array($hint, array('amr', 'mp3', 'm4a', 'aac', 'wav', 'ogg'), true)) {
                return $hint;
            }
            return 'amr';
        }

        public static function saveVoice($bytes, $format = '')
        {
            if (!is_string($bytes) || $bytes === '') {
                return array('ok' => false, 'error' => '语音内容为空');
            }
            if (strlen($bytes) > 30 * 1024 * 1024) {
                return array('ok' => false, 'error' => '语音文件超过 30MB');
            }
            $ext = self::detectAudioExt($bytes, $format);
            if ($ext === 'silk') {
                return array('ok' => false, 'error' => '当前微信返回的是 SILK 语音格式，服务器暂不支持转换');
            }

            $bin = self::ffmpegBinary();
            if ($bin === '') {
                return array('ok' => false, 'error' => '服务器未安装语音转码工具 ffmpeg');
            }

            $tmpDir = self::dataDir() . '/tmp';
            if (!self::ensureDir($tmpDir, 0700) || !is_writable($tmpDir)) {
                return array('ok' => false, 'error' => '语音临时目录不可写');
            }
            $tmp = $tmpDir . '/voice-' . self::randomHex(6) . '.' . $ext;
            if (@file_put_contents($tmp, $bytes, LOCK_EX) === false) {
                return array('ok' => false, 'error' => '保存语音临时文件失败');
            }

            $sub = date('Ym');
            $dir = __TYPECHO_ROOT_DIR__ . '/usr/uploads/wechat-publish/voice/' . $sub;
            if (!self::ensureDir($dir, 0755) || !is_writable($dir)) {
                @unlink($tmp);
                return array('ok' => false, 'error' => '语音上传目录不可写');
            }
            $name = date('dHis') . '-' . self::randomHex(5) . '.mp3';
            $dst = $dir . '/' . $name;
            $cmd = 'timeout 30 ' . escapeshellarg($bin)
                . ' -hide_banner -loglevel error -y -i ' . escapeshellarg($tmp)
                . ' -vn -ac 1 -ar 24000 -b:a 48k -map_metadata -1 '
                . escapeshellarg($dst) . ' 2>&1';
            $log = @shell_exec($cmd);
            @unlink($tmp);

            if (!is_file($dst) || filesize($dst) < 200) {
                @unlink($dst);
                $detail = is_string($log) ? trim($log) : '';
                return array('ok' => false, 'error' => '语音转码失败' . ($detail !== '' ? '：' . $detail : ''));
            }
            @chmod($dst, 0644);
            return array(
                'ok' => true,
                'url' => self::siteUrl() . '/usr/uploads/wechat-publish/voice/' . $sub . '/' . $name,
                'path' => '/usr/uploads/wechat-publish/voice/' . $sub . '/' . $name,
                'size' => filesize($dst),
            );
        }

        public static function getChatVoice($mediaId, $format = '', $recognition = '')
        {
            $mediaId = trim((string) $mediaId);
            if ($mediaId === '') {
                return array('ok' => false, 'error' => '缺少语音 MediaId');
            }
            $media = self::mediaGet($mediaId);
            if (empty($media['ok'])) {
                return $media;
            }
            $saved = self::saveVoice((string) $media['body'], $format);
            if (!empty($saved['ok'])) {
                $saved['recognition'] = trim((string) $recognition);
            }
            return $saved;
        }

        public static function sanitizeHtml($html)
        {
            $html = (string) $html;
            $html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html);
            $html = preg_replace('#<style\b[^>]*>.*?</style>#is', '', $html);
            $html = preg_replace('#\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $html);
            $html = preg_replace('#(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2#i', '$1="#"', $html);
            return trim((string) $html);
        }

        protected static function setImgAttr($tag, $name, $value)
        {
            $value = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
            if (preg_match('#\s' . preg_quote($name, '#') . '\s*=\s*(["\'])[^"\']*\1#i', $tag)) {
                return preg_replace('#\s' . preg_quote($name, '#') . '\s*=\s*(["\'])[^"\']*\1#i', ' ' . $name . '="' . $value . '"', $tag, 1);
            }
            return preg_replace('#^<img\b#i', '<img ' . $name . '="' . $value . '"', $tag, 1);
        }

        public static function rewriteDraftImages($html)
        {
            $html = (string) $html;
            $map = array();
            $stats = array('downloaded' => 0, 'failed' => 0);
            $html = preg_replace_callback('#<img\b[^>]*>#i', function ($m) use (&$map, &$stats) {
                $tag = $m[0];
                $url = '';
                if (preg_match('#\sdata-src\s*=\s*(["\'])(.*?)\1#i', $tag, $mm)) {
                    $url = $mm[2];
                }
                if ($url === '' && preg_match('#\ssrc\s*=\s*(["\'])(.*?)\1#i', $tag, $mm)) {
                    $url = $mm[2];
                }
                $url = html_entity_decode(trim($url), ENT_QUOTES, 'UTF-8');
                if ($url === '' || strpos($url, 'data:') === 0) {
                    return $tag;
                }
                if (!isset($map[$url])) {
                    $dl = self::downloadImageUrl($url, 'https://mp.weixin.qq.com/');
                    if (!empty($dl['ok'])) {
                        $saved = self::saveImage($dl['body']);
                        if (!empty($saved['ok'])) {
                            $map[$url] = $saved['url'];
                            $stats['downloaded']++;
                        } else {
                            $map[$url] = '';
                            $stats['failed']++;
                        }
                    } else {
                        $map[$url] = '';
                        $stats['failed']++;
                    }
                }
                if (!empty($map[$url])) {
                    $local = $map[$url];
                    $tag = self::setImgAttr($tag, 'src', $local);
                    if (preg_match('#\sdata-src\s*=\s*(["\']).*?\1#i', $tag)) {
                        $tag = self::setImgAttr($tag, 'data-src', $local);
                    }
                    if (!preg_match('#\sloading\s*=\s*#i', $tag)) {
                        $tag = preg_replace('#^<img\b#i', '<img loading="lazy"', $tag, 1);
                    }
                }
                return $tag;
            }, $html);
            return array('html' => $html, 'stats' => $stats);
        }

        public static function createPost($title, $content, $options = array())
        {
            try {
                $db = \Typecho\Db::get();
                $cfg = self::config();
                $title = trim(strip_tags((string) $title));
                $content = (string) $content;
                if (trim($content) === '') {
                    $content = $title;
                }
                $wxResult = self::transformWechatUrls($content);
                if (!empty($wxResult['changed'])) {
                    $content = $wxResult['content'];
                }
                if (!empty($wxResult['first']) && (!empty($wxResult['only_url']) || $title === '' || $title === '未命名文档' || preg_match('#^https?://#i', $title))) {
                    $title = (string) $wxResult['first']['title'];
                }
                if ($title === '') {
                    $title = '微信文章 ' . date('Y-m-d H:i');
                }
                if (function_exists('mb_substr')) {
                    $title = mb_substr($title, 0, 80, 'UTF-8');
                } else {
                    $title = substr($title, 0, 80);
                }
                $isMarkdown = !empty($options['markdown']);
                $text = $isMarkdown ? "<!--markdown-->\r\n" . $content : $content;
                $now = time();
                $authorId = isset($options['authorId']) ? (int) $options['authorId'] : $cfg['authorId'];
                if ($authorId < 1) {
                    $authorId = 1;
                }
                $allowComments = isset($options['allowComments']) ? (string) $options['allowComments'] : $cfg['allowComments'];
                $tmpSlug = 'wx-' . date('YmdHis') . '-' . self::randomHex(4);
                $row = array(
                    'title' => $title,
                    'slug' => $tmpSlug,
                    'created' => $now,
                    'modified' => $now,
                    'text' => $text,
                    'order' => 0,
                    'authorId' => $authorId,
                    'template' => null,
                    'type' => 'post',
                    'status' => 'publish',
                    'password' => null,
                    'commentsNum' => 0,
                    'allowComment' => $allowComments === '0' ? '0' : '1',
                    'allowPing' => '1',
                    'allowFeed' => '1',
                    'parent' => 0,
                );
                $cid = (int) $db->query($db->insert('table.contents')->rows($row));
                if ($cid < 1) {
                    return array('ok' => false, 'error' => '写入文章失败：未取得文章 ID');
                }
                $db->query($db->update('table.contents')->rows(array('slug' => (string) $cid))->where('cid = ?', $cid));
                try {
                    $db->query($db->insert('table.fields')->rows(array(
                        'cid' => $cid,
                        'name' => 'sleek_source',
                        'type' => 'str',
                        'str_value' => 'wechat',
                        'int_value' => 0,
                        'float_value' => 0,
                    )));
                } catch (\Throwable $e) {
                    self::log('source field write failed: ' . $e->getMessage(), array('cid' => $cid));
                }

                $mid = isset($options['categoryId']) ? (int) $options['categoryId'] : $cfg['categoryId'];
                if ($mid > 0) {
                    $meta = $db->fetchRow($db->select('mid', 'count')->from('table.metas')->where('mid = ?', $mid)->where('type = ?', 'category')->limit(1));
                    if ($meta) {
                        $exists = $db->fetchRow($db->select('cid')->from('table.relationships')->where('cid = ?', $cid)->where('mid = ?', $mid)->limit(1));
                        if (!$exists) {
                            $db->query($db->insert('table.relationships')->rows(array('cid' => $cid, 'mid' => $mid)));
                        }
                        $db->query($db->update('table.metas')->rows(array('count' => (int) $meta['count'] + 1))->where('mid = ?', $mid));
                    }
                }

                return array(
                    'ok' => true,
                    'cid' => $cid,
                    'title' => $title,
                    'url' => self::siteUrl() . '/archives/' . $cid . '.html',
                );
            } catch (\Throwable $e) {
                return array('ok' => false, 'error' => '写入文章失败：' . $e->getMessage());
            }
        }

        public static function importDraft($mediaId)
        {
            $mediaId = trim((string) $mediaId);
            if ($mediaId === '') {
                return array('ok' => false, 'error' => '缺少 media_id');
            }
            $resp = self::getDraft($mediaId);
            if (empty($resp['ok'])) {
                return $resp;
            }
            $news = $resp['data']['news_item'] ?? array();
            if (!is_array($news) || empty($news)) {
                return array('ok' => false, 'error' => '该草稿没有可同步的文章');
            }
            $posts = array();
            foreach ($news as $item) {
                $title = (string) ($item['title'] ?? '未命名草稿');
                $html = (string) ($item['content'] ?? '');
                if (trim($html) === '') {
                    continue;
                }
                $rewritten = self::rewriteDraftImages($html);
                $clean = self::sanitizeHtml($rewritten['html']);
                $created = self::createPost($title, $clean, array('markdown' => false));
                if (empty($created['ok'])) {
                    return $created;
                }
                $created['images'] = $rewritten['stats'];
                $posts[] = $created;
            }
            if (empty($posts)) {
                return array('ok' => false, 'error' => '草稿正文为空');
            }
            self::stateMutate(function ($state) use ($mediaId, $posts) {
                $state['imported'][$mediaId] = array(
                    'time' => time(),
                    'title' => $posts[0]['title'],
                    'cids' => array_map(function ($p) { return (int) $p['cid']; }, $posts),
                    'urls' => array_map(function ($p) { return $p['url']; }, $posts),
                );
                // 只保留最近 200 条导入记录
                if (count($state['imported']) > 200) {
                    uasort($state['imported'], function ($a, $b) {
                        return (int) ($b['time'] ?? 0) <=> (int) ($a['time'] ?? 0);
                    });
                    $state['imported'] = array_slice($state['imported'], 0, 200, true);
                }
                return $state;
            });
            return array('ok' => true, 'posts' => $posts);
        }

        public static function diagnose()
        {
            $cfg = self::config();
            $out = array(
                'ok' => true,
                'appId_set' => $cfg['appId'] !== '',
                'appSecret_set' => $cfg['appSecret'] !== '',
                'token_set' => $cfg['token'] !== '',
                'encoding_aes_set' => $cfg['encodingAesKey'] !== '',
                'callback_url' => self::callbackUrl(),
                'outbound_ip' => self::detectOutboundIp(true),
            );
            if (!$out['appId_set'] || !$out['appSecret_set']) {
                $out['token_ok'] = false;
                $out['token_error'] = '请先填写 AppID 和 AppSecret。';
                $out['draft_api_ok'] = false;
                $out['draft_api_error'] = '尚未配置凭证。';
                return $out;
            }
            $tok = self::getToken(true);
            if (empty($tok['ok'])) {
                $out['token_ok'] = false;
                $out['token_errcode'] = (int) ($tok['errcode'] ?? 0);
                $out['token_error'] = (string) ($tok['error'] ?? '获取 access_token 失败');
                $out['draft_api_ok'] = false;
                $out['draft_api_error'] = 'access_token 获取失败，无法检查草稿接口。';
                return $out;
            }
            $out['token_ok'] = true;
            $out['token_cached'] = !empty($tok['cached']);
            $draft = self::listDrafts(0, 1);
            if (!empty($draft['ok'])) {
                $out['draft_api_ok'] = true;
            } else {
                $out['draft_api_ok'] = false;
                $out['draft_errcode'] = (int) ($draft['errcode'] ?? 0);
                $out['draft_api_error'] = (string) ($draft['error'] ?? '草稿接口调用失败');
            }
            return $out;
        }

        public static function detectOutboundIp($force = false)
        {
            $state = self::stateRead();
            if (!$force && !empty($state['outbound_ip']) && time() - (int) ($state['outbound_ip_at'] ?? 0) < 86400) {
                return (string) $state['outbound_ip'];
            }
            $resp = self::http('https://api.ipify.org', 'GET', null, array(), 4);
            $ip = '';
            if (!empty($resp['ok'])) {
                $ip = trim($resp['body']);
                if (!filter_var($ip, FILTER_VALIDATE_IP)) {
                    $ip = '';
                }
            }
            if ($ip === '' && !empty($_SERVER['SERVER_ADDR']) && filter_var($_SERVER['SERVER_ADDR'], FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                $ip = (string) $_SERVER['SERVER_ADDR'];
            }
            self::stateMutate(function ($s) use ($ip) {
                $s['outbound_ip'] = $ip;
                $s['outbound_ip_at'] = time();
                return $s;
            });
            return $ip;
        }

        /* ---------------- 微信消息签名与加解密 ---------------- */

        public static function checkSignature($token, $timestamp, $nonce, $signature, $encrypt = '')
        {
            $arr = array((string) $token, (string) $timestamp, (string) $nonce);
            if ($encrypt !== '') {
                $arr[] = (string) $encrypt;
            }
            sort($arr, SORT_STRING);
            return hash_equals(sha1(implode('', $arr)), (string) $signature);
        }

        public static function decryptWechat($encrypt, $aesKey, $appId = '')
        {
            $key = base64_decode(strtr((string) $aesKey, '-_', '+/') . '=', true);
            if ($key === false || strlen($key) !== 32) {
                return array('ok' => false, 'error' => 'EncodingAESKey 无效');
            }
            $raw = base64_decode((string) $encrypt, true);
            if ($raw === false) {
                return array('ok' => false, 'error' => '密文格式无效');
            }
            $dec = @openssl_decrypt($raw, 'AES-256-CBC', $key, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, substr($key, 0, 16));
            if ($dec === false || strlen($dec) < 20) {
                return array('ok' => false, 'error' => '消息解密失败');
            }
            $pad = ord($dec[strlen($dec) - 1]);
            if ($pad >= 1 && $pad <= 32) {
                $dec = substr($dec, 0, -$pad);
            }
            $lenArr = unpack('N', substr($dec, 16, 4));
            $len = isset($lenArr[1]) ? (int) $lenArr[1] : 0;
            if ($len < 0 || strlen($dec) < 20 + $len) {
                return array('ok' => false, 'error' => '消息长度无效');
            }
            $msg = substr($dec, 20, $len);
            $fromApp = substr($dec, 20 + $len);
            if ($appId !== '' && $fromApp !== '' && $fromApp !== $appId) {
                return array('ok' => false, 'error' => 'AppID 不匹配');
            }
            return array('ok' => true, 'xml' => $msg);
        }

        public static function encryptWechat($xml, $aesKey, $appId, $token, $timestamp, $nonce)
        {
            $key = base64_decode(strtr((string) $aesKey, '-_', '+/') . '=', true);
            if ($key === false || strlen($key) !== 32) {
                return array('ok' => false, 'error' => 'EncodingAESKey 无效');
            }
            $payload = random_bytes(16) . pack('N', strlen($xml)) . $xml . (string) $appId;
            $pad = 32 - (strlen($payload) % 32);
            if ($pad <= 0) {
                $pad = 32;
            }
            $payload .= str_repeat(chr($pad), $pad);
            $enc = openssl_encrypt($payload, 'AES-256-CBC', $key, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, substr($key, 0, 16));
            if ($enc === false) {
                return array('ok' => false, 'error' => '消息加密失败');
            }
            $b64 = base64_encode($enc);
            $arr = array((string) $token, (string) $timestamp, (string) $nonce, $b64);
            sort($arr, SORT_STRING);
            $sig = sha1(implode('', $arr));
            $out = '<xml><Encrypt><![CDATA[' . self::cdata($b64) . ']]></Encrypt>'
                . '<MsgSignature><![CDATA[' . self::cdata($sig) . ']]></MsgSignature>'
                . '<TimeStamp>' . (int) $timestamp . '</TimeStamp>'
                . '<Nonce><![CDATA[' . self::cdata((string) $nonce) . ']]></Nonce></xml>';
            return array('ok' => true, 'xml' => $out);
        }

        public static function cdata($text)
        {
            return str_replace(']]>', ']]]]><![CDATA[>', (string) $text);
        }

        public static function textReplyXml($fromOpenid, $toOpenid, $content)
        {
            return '<xml>'
                . '<ToUserName><![CDATA[' . self::cdata($fromOpenid) . ']]></ToUserName>'
                . '<FromUserName><![CDATA[' . self::cdata($toOpenid) . ']]></FromUserName>'
                . '<CreateTime>' . time() . '</CreateTime>'
                . '<MsgType><![CDATA[text]]></MsgType>'
                . '<Content><![CDATA[' . self::cdata($content) . ']]></Content>'
                . '</xml>';
        }
    }
}