<?php
/**
 * Bilibili 播放器（lite facade）
 *
 * 服务端解析 B 站视频元信息（标题/封面/时长），页面先渲染轻量封面卡，
 * 用户点击后才加载官方播放器 iframe —— 避免每篇文章都预载 B 站播放器。
 *
 * @package BilibiliPlayer
 * @author  王叨叨
 * @version 2.0.0
 * @link    https://wangdaodao.com
 */

namespace TypechoPlugin\BilibiliPlayer;

use Typecho\Plugin\PluginInterface;
use Typecho\Widget\Helper\Form;
use Typecho\Widget\Helper\Form\Element\Radio;
use Typecho\Widget\Helper\Form\Element\Select;
use Typecho\Widget\Helper\Form\Element\Text;

class Plugin implements PluginInterface
{
    private static $assetsPrinted = false;

    public static function activate()
    {
        \Typecho\Plugin::factory('Widget\Base\Contents')->contentEx = __CLASS__ . '::replacePlayer';
        \Typecho\Plugin::factory('Widget\Base\Contents')->excerptEx = __CLASS__ . '::replacePlayer';
        \Typecho\Plugin::factory('Widget_Abstract_Contents')->contentEx = __CLASS__ . '::replacePlayer';
        \Typecho\Plugin::factory('Widget_Abstract_Contents')->excerptEx = __CLASS__ . '::replacePlayer';

        return _t('插件已激活：B 站视频以轻量封面卡显示，点击后才加载播放器');
    }

    public static function deactivate()
    {
        return _t('插件已禁用，Bilibili 播放器恢复原始 iframe');
    }

    public static function config(Form $form)
    {
        $maxWidth = new Text('maxWidth', null, '480', _t('播放器最大宽度'), _t('单位 px，建议 420–560。'));
        $form->addInput($maxWidth);

        $ratio = new Select('ratio', array('16:9' => _t('16:9（推荐）'), '4:3' => _t('4:3')), '16:9', _t('播放器比例'), _t('跟随视频比例选择。'));
        $form->addInput($ratio);

        $poster = new Radio('poster', array('0' => _t('关闭'), '1' => _t('开启')), '1', _t('封面卡'), _t('播放前显示封面与标题，点击才加载播放器（推荐开启，省流量）。'));
        $form->addInput($poster);

        $autoplay = new Radio('autoplay', array('0' => _t('关闭'), '1' => _t('开启')), '0', _t('自动播放'), _t('点击封面后是否自动播放。'));
        $form->addInput($autoplay);

        $danmaku = new Radio('danmaku', array('0' => _t('关闭'), '1' => _t('开启')), '1', _t('默认弹幕'), _t('播放器默认是否开启弹幕。'));
        $form->addInput($danmaku);

        $muted = new Radio('muted', array('0' => _t('关闭'), '1' => _t('开启')), '0', _t('默认静音'), _t('开启后播放器默认静音。'));
        $form->addInput($muted);

        $highQuality = new Radio('highQuality', array('0' => _t('关闭'), '1' => _t('开启')), '1', _t('优先高清'), _t('向播放器请求高清画质。'));
        $form->addInput($highQuality);

        $fjw = new Radio('fjw', array('0' => _t('关闭'), '1' => _t('开启')), '1', _t('记忆播放'), _t('记住上次播放位置。'));
        $form->addInput($fjw);

        $engine = new Radio('engine', array('iframe' => _t('官方 iframe（默认）'), 'dash' => _t('DASH 自解析（1080P）')), 'iframe', _t('播放方式'), _t('「DASH 自解析」由本站服务端向 B 站取 DASH 流，浏览器内用 dash.js 播放：可解锁 1080P（需配置下方 Cookie），无广告、无推荐；视频流量由访客直连 B 站 CDN，不经过本站。'));
        $form->addInput($engine);

        /* 兼容早期版本遗留在数据库里的旧设置项：Typecho 回填已保存选项时要求表单里有同名元素，
           缺任何一项设置页都会报 Server Error。这些项已不再生效，仅用于回填。 */
        foreach (array('width', 'height') as $legacyName) {
            $legacy = new Text($legacyName, null, '', _t('旧设置：%s', $legacyName), _t('早期版本遗留的设置项，已不再生效，留空即可。'));
            $form->addInput($legacy);
        }
        foreach (array('hasMuteButton', 'hideCoverInfo', 'hideDanmakuButton', 'noFullScreenButton') as $legacyName) {
            $legacy = new Radio($legacyName, array('0' => _t('关闭'), '1' => _t('开启')), '0', _t('旧设置：%s', $legacyName), _t('早期版本遗留的设置项，已不再生效。'));
            $form->addInput($legacy);
        }

        $cookie = new Text('dashCookie', null, '', _t('B 站解析 Cookie'), _t('DASH 自解析需要登录态：登录 B 站后复制 Cookie 中的 SESSDATA（已 URL 编码的原始值，形如 xxx%2Cxxx），可带上 bili_jct、DedeUserID、buvid3，格式如 SESSDATA=xxx; bili_jct=xxx。未配置时 B 站只返回低清晰度。'));
        $form->addInput($cookie);
    }

    public static function personalConfig(Form $form)
    {
    }

    public static function replacePlayer($content, $widget, $lastResult)
    {
        $content = empty($lastResult) ? $content : $lastResult;

        if (strpos($content, 'player.bilibili.com') === false && strpos($content, 'bilibili.com/video') === false
            && strpos($content, 'b23.tv') === false && strpos($content, 'bili2233.cn') === false) {
            return $content;
        }

        $config = \Helper::options()->plugin('BilibiliPlayer');

        if (!$config) {
            return $content;
        }

        $settings = array(
            'maxWidth' => (string) ($config->maxWidth ?? '480'),
            'ratio' => (string) ($config->ratio ?? '16:9'),
            'poster' => (string) ($config->poster ?: '1'),
            'autoplay' => (string) ($config->autoplay ?: '0'),
            'danmaku' => (string) ($config->danmaku ?: '1'),
            'muted' => (string) ($config->muted ?: '0'),
            'highQuality' => (string) ($config->highQuality ?? '1'),
            'fjw' => (string) ($config->fjw ?: '1'),
            'engine' => (string) ($config->engine ?? 'iframe'),
        );

        $content = self::convertRawLinks($content);
        $content = self::renderPlayerHTML($content, $settings, $widget);

        if ((strpos($content, 'data-bili-player') !== false || strpos($content, 'data-bili-engine="dash"') !== false)
            && !self::$assetsPrinted) {
            self::$assetsPrinted = true;
            $content .= self::assets();
        }

        return $content;
    }

    /** 封面兜底：主题在渲染列表前把文章封面（自定义字段 cover 或正文首图）写到这里，
        B 站封面取不到时用它代替默认图 */
    public static $coverFallback = '';

    /** 从内容中的 iframe 链接解析并生成封面卡 */
    public static function renderPlayerHTML($content, $settings = array(), $widget = null)
    {
        $settings = array_merge(array(
            'maxWidth' => '480',
            'ratio' => '16:9',
            'poster' => '1',
            'autoplay' => '0',
            'danmaku' => '1',
            'muted' => '0',
            'highQuality' => '1',
            'fjw' => '1',
            'engine' => 'iframe',
        ), $settings);

        $maxWidth = max(280, min(1200, (int) $settings['maxWidth']));
        $ratioClass = $settings['ratio'] === '4:3' ? ' is-ratio-4x3' : '';
        $isCard = !is_object($widget) || !method_exists($widget, 'is') || (!$widget->is('post') && !$widget->is('page'));
        $pattern = '/<iframe\b[^>]*\bsrc\s*=\s*(["\'])((?:https?:)?\/\/player\.bilibili\.com\/player\.html[^"\']*)\1[^>]*>\s*<\/iframe>/is';

        return preg_replace_callback($pattern, function ($matches) use ($settings, $maxWidth, $ratioClass, $isCard) {
            $raw = html_entity_decode(trim((string) $matches[2]), ENT_QUOTES, 'UTF-8');
            if (strpos($raw, '//') === 0) {
                $raw = 'https:' . $raw;
            }

            $query = (string) parse_url($raw, PHP_URL_QUERY);
            $params = array();
            parse_str($query, $params);

            foreach (array('autoplay', 'danmaku', 'muted', 'high_quality', 'fjw', 'poster',
                'hideCoverInfo', 'hasMuteButton', 'hideDanmakuButton', 'noFullScreenButton') as $k) {
                unset($params[$k]);
            }

            $bvid = isset($params['bvid']) ? (string) $params['bvid'] : '';
            $aid = isset($params['aid']) ? (string) $params['aid'] : '';
            $page = isset($params['p']) ? (int) $params['p'] : 1;
            if ($page < 1) {
                $page = 1;
            }
            $params['p'] = (string) $page;

            $srcParams = array_merge($params, array(
                'autoplay' => '1',
                'danmaku' => $settings['danmaku'] === '1' ? '1' : '0',
                'muted' => $settings['muted'] === '1' ? '1' : '0',
                'high_quality' => $settings['highQuality'] === '1' ? '1' : '0',
                'fjw' => $settings['fjw'] === '1' ? '1' : '0',
                'poster' => '0',
            ));

            $src = 'https://player.bilibili.com/player.html?' . http_build_query($srcParams, '', '&', PHP_QUERY_RFC3986);
            $isDash = $settings['engine'] === 'dash';
            $mpd = $isDash ? self::mpdUrl($bvid, $aid, $page) : '';
            $meta = ($settings['poster'] === '1' && ($bvid !== '' || $aid !== '')) ? self::fetchMeta($bvid, $aid, $page) : null;

            $fallback = trim((string) self::$coverFallback);
            if ($fallback === '' && is_object($widget) && function_exists('sleek_cover')) {
                try { $fallback = trim((string) sleek_cover($widget, $content)); } catch (\Throwable $e) { $fallback = ''; }
            }
            $coverUrl = $fallback;
            if ($meta && $meta['cover'] !== '') {
                $coverUrl = self::coverProxy($meta['cover']);
                if (!empty($meta['shot_w']) && !empty($meta['shot_h'])) {
                    $coverUrl .= '&w=' . (int) $meta['shot_w'] . '&h=' . (int) $meta['shot_h'];
                }
            }
            $title = $meta && $meta['title'] !== '' ? $meta['title'] : '播放 Bilibili 视频';
            $owner = $meta && $meta['owner'] !== '' ? $meta['owner'] : '点击后加载播放器';
            $cover = $coverUrl !== ''
                ? '<img class="bili-cover" src="' . self::e($coverUrl) . '" alt="' . self::e($title) . '" loading="lazy" decoding="async">'
                : '';
            $dur = $meta && $meta['duration'] !== '' ? '<span class="bili-dur">' . self::e($meta['duration']) . '</span>' : '';

            if ($isCard) {
                $cardCover = $coverUrl !== ''
                    ? ' data-bili-cover="' . self::e($coverUrl) . '"'
                    : '';
                $cardPlay = $coverUrl !== ''
                    ? '<span class="bili-card-play" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M8 5.5v13l11-6.5-11-6.5z"/></svg></span>'
                    : '<span class="bili-card-play" aria-hidden="true">▶</span>';

                $playSrc = $mpd !== '' ? $mpd : $src;
                $dashAttr = $mpd !== '' ? ' data-bili-engine="dash"' : '';

                return '<div class="bili-card' . ($coverUrl === '' ? ' is-plain' : '') . '"'
                    . ' data-bili-src="' . self::e($playSrc) . '"'
                    . $dashAttr
                    . $cardCover
                    . ' data-bili-title="' . self::e($title) . '">'
                    . ($coverUrl !== '' ? '<img class="bili-card-img" src="' . self::e($coverUrl) . '" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer">' : '')
                    . $cardPlay
                    . '<span class="bili-card-txt">播放 Bilibili 视频</span>'
                    . '</div>';
            }

            $frame = $mpd !== ''
                ? '<video class="bili-video" src="' . self::e($mpd) . '" controls playsinline preload="none" referrerpolicy="no-referrer" data-bili-dash></video>'
                : '<iframe src="' . self::e($src) . '" title="Bilibili 视频" loading="lazy" allowfullscreen="true"'
                . ' frameborder="0" scrolling="no" allow="autoplay; fullscreen; picture-in-picture"'
                . ' referrerpolicy="no-referrer-when-downgrade"></iframe>';

            return '<details class="bili-player' . $ratioClass . '" style="--bili-max:' . $maxWidth . 'px" data-bili-player>'
                . '<summary class="bili-facade' . ($cover === '' ? ' is-plain' : '') . '">'
                . $cover
                . '<span class="bili-shade' . ($cover === '' ? ' bili-shade-full' : '') . '" aria-hidden="true"></span>'
                . '<span class="bili-play" aria-hidden="true">'
                . '<svg viewBox="0 0 24 24" width="26" height="26" fill="currentColor"><path d="M8 5.5v13l11-6.5-11-6.5z"/></svg>'
                . '</span>'
                . $dur
                . '<span class="bili-meta">'
                . '<span class="bili-title">' . self::e($title) . '</span>'
                . '<span class="bili-owner">' . self::e($owner) . '</span>'
                . '</span>'
                . '</summary>'
                . '<span class="bili-player-frame">' . $frame . '</span>'
                . '</details>';
        }, $content);
    }

    /** 匹配正文中的 B 站视频链接（含 b23.tv / bili2233.cn 短链） */
    private static function linkPattern()
    {
        return '(?:https?:)?\/\/(?:(?:www|m)\.)?bilibili\.com\/video\/(?:BV[0-9A-Za-z]+|av\d+)(?:[\/?\x23][^\s<>"\']*)?|(?:https?:)?\/\/(?:b23\.tv|bili2233\.cn)\/[0-9A-Za-z]+';
    }

    /** 供发布入口取标题/UP 主：解析链接并复用元信息缓存 */
    public static function linkInfo($content)
    {
        $content = html_entity_decode((string) $content, ENT_QUOTES, 'UTF-8');
        if (!preg_match('#(?:' . self::linkPattern() . ')#i', $content, $m)) {
            return null;
        }

        $url = self::cleanLinkUrl($m[0]);
        $info = self::parseLink($url);
        if (!$info) {
            return null;
        }

        $meta = self::fetchMeta($info['bvid'], $info['aid'], $info['page']);
        $title = $meta && !empty($meta['title']) ? trim((string) $meta['title']) : '';
        if ($title === '' && preg_match('/【([^】]{1,80})】/u', $content, $tm)) {
            $title = trim($tm[1]);
        }
        if ($title === '') {
            $title = '哔哩哔哩视频';
        }

        return array(
            'title' => $title,
            'owner' => $meta && !empty($meta['owner']) ? (string) $meta['owner'] : '',
            'url' => $url,
        );
    }

    private static function cleanLinkUrl($url)
    {
        $url = html_entity_decode(trim((string) $url), ENT_QUOTES, 'UTF-8');
        $url = rtrim($url, " \t\n\r\0\x0B，。；！？、）】》.,;!?\"'");

        if (strpos($url, '//') === 0) {
            $url = 'https:' . $url;
        }

        return $url;
    }

    /** 把正文里的裸 B 站链接/分享文案换成 iframe，后续沿用现有封面卡与播放器渲染 */
    private static function convertRawLinks($content)
    {
        if (strpos($content, 'bilibili.com/video') === false && strpos($content, 'b23.tv') === false && strpos($content, 'bili2233.cn') === false) {
            return $content;
        }

        $urlPat = self::linkPattern();

        /* 段落级：整段分享文案替换成卡片，去掉「【标题】 https://b23.tv/...」这类尾巴 */
        $content = preg_replace_callback('#<p\b[^>]*>([\s\S]*?)</p>#i', function ($m) use ($urlPat) {
            $inner = $m[1];

            if (!preg_match('#(?:' . $urlPat . ')#i', $inner)) {
                return $m[0];
            }

            $urls = array();
            if (preg_match_all('#<a\b[^>]*\bhref\s*=\s*(["\'])(' . $urlPat . ')\1[^>]*>[\s\S]*?</a>#i', $inner, $am)) {
                $urls = array_merge($urls, $am[2]);
            }
            if (preg_match_all('#(?:' . $urlPat . ')#i', $inner, $um)) {
                $urls = array_merge($urls, $um[0]);
            }

            $embeds = array();
            $seen = array();
            foreach ($urls as $raw) {
                $url = self::cleanLinkUrl($raw);
                if ($url === '' || isset($seen[$url])) {
                    continue;
                }
                $seen[$url] = true;
                $embed = self::linkEmbed($url);
                if ($embed !== '') {
                    $embeds[] = $embed;
                }
            }

            if (empty($embeds)) {
                return $m[0];
            }

            $plain = trim(html_entity_decode(strip_tags($inner), ENT_QUOTES, 'UTF-8'));
            $rest = preg_replace('#(?:https?:)?//[^\s<>"\']*#i', '', $plain);
            $rest = trim(preg_replace('/\s+/u', ' ', $rest));
            $len = function_exists('mb_strlen') ? mb_strlen($rest, 'UTF-8') : strlen($rest);
            $isShareTail = preg_match('/[【】]|哔哩|bilibili/i', $rest);
            $prefix = ($len > 0 && $len < 12 && !$isShareTail) ? '<p>' . self::e($rest) . '</p>' : '';

            return $prefix . implode('', $embeds);
        }, $content);

        /* 段落外的链接（说说、<div>、单独一行等） */
        $content = preg_replace_callback('#<a\b[^>]*\bhref\s*=\s*(["\'])(' . $urlPat . ')\1[^>]*>[\s\S]*?</a>#i', function ($m) {
            $embed = self::linkEmbed($m[2]);
            return $embed !== '' ? $embed : $m[0];
        }, $content);

        $content = preg_replace_callback('#(?:' . $urlPat . ')#i', function ($m) {
            $embed = self::linkEmbed($m[0]);
            return $embed !== '' ? $embed : $m[0];
        }, $content);

        return $content;
    }

    private static function linkEmbed($raw)
    {
        $info = self::parseLink($raw);
        if (!$info) {
            return '';
        }

        $params = array('isOutside' => 'true');
        if ($info['bvid'] !== '') {
            $params['bvid'] = $info['bvid'];
        } else {
            $params['aid'] = $info['aid'];
        }
        $params['p'] = (string) $info['page'];

        $src = 'https://player.bilibili.com/player.html?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);

        return '<iframe src="' . self::e($src) . '" scrolling="no" border="0" frameborder="no" framespacing="0" allowfullscreen="true"></iframe>';
    }

    private static function parseLink($raw)
    {
        $url = self::cleanLinkUrl($raw);
        if (!preg_match('#^https?://#i', $url)) {
            return null;
        }

        $target = $url;
        if (!preg_match('#(?:www\.|m\.)?bilibili\.com/video/(BV[0-9A-Za-z]+|av(\d+))#i', $target, $m)) {
            if (preg_match('#(?:b23\.tv|bili2233\.cn)/#i', $target)) {
                $resolved = self::resolveShortLink($url);
                if ($resolved === '') {
                    return null;
                }
                $target = $resolved;
            } else {
                return null;
            }
        }

        $bvid = '';
        $aid = '';
        if (preg_match('#bilibili\.com/video/(BV[0-9A-Za-z]+)#i', $target, $m)) {
            $bvid = $m[1];
        } elseif (preg_match('#bilibili\.com/video/av(\d+)#i', $target, $m)) {
            $aid = $m[1];
        } else {
            return null;
        }

        $page = 1;
        foreach (array($target, $url) as $u) {
            $query = (string) parse_url($u, PHP_URL_QUERY);
            if ($query !== '') {
                parse_str($query, $params);
                if (!empty($params['p']) && ctype_digit((string) $params['p'])) {
                    $page = max(1, (int) $params['p']);
                    break;
                }
            }
        }

        return array('bvid' => $bvid, 'aid' => $aid, 'page' => $page);
    }

    private static function resolveShortLink($url)
    {
        $cacheFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'bp-short-' . md5($url) . '.json';
        if (is_file($cacheFile) && (time() - (int) filemtime($cacheFile)) < 604800) {
            $cached = json_decode((string) file_get_contents($cacheFile), true);
            if (is_array($cached) && !empty($cached['url']) && preg_match('#bilibili\.com/video/(?:BV[0-9A-Za-z]+|av\d+)#i', (string) $cached['url'])) {
                return (string) $cached['url'];
            }
        }

        if (!function_exists('curl_init')) {
            return '';
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_ENCODING => 'gzip, deflate',
            CURLOPT_USERAGENT => 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.0 Mobile/15E148 Safari/604.1',
            CURLOPT_HTTPHEADER => array('Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8', 'Accept-Language: zh-CN,zh;q=0.9'),
        ));
        $body = curl_exec($ch);
        $finalUrl = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);

        $hay = $finalUrl . "\n" . (is_string($body) ? substr($body, 0, 300000) : '');
        $resolved = '';
        if (preg_match('#bilibili\.com/video/(BV[0-9A-Za-z]+|av\d+)#i', $finalUrl, $m)) {
            $resolved = $finalUrl;
        } elseif (preg_match('#bilibili\.com/video/(BV[0-9A-Za-z]+|av\d+)#i', $hay, $m)) {
            $resolved = 'https://www.bilibili.com/video/' . $m[1];
            if (preg_match('#[?&]p=(\d+)#', $finalUrl . ' ' . $hay, $pm)) {
                $resolved .= '?p=' . $pm[1];
            }
        }

        if ($resolved !== '') {
            @file_put_contents($cacheFile, json_encode(array('url' => $resolved, 't' => time()), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        }

        return $resolved;
    }

    /** DASH 清单地址：由本插件 bili.php 解析 B 站 playurl */
    private static function mpdUrl($bvid, $aid, $page)
    {
        $target = $bvid !== '' ? 'https://www.bilibili.com/video/' . $bvid . '?p=' . (int) $page
            : ($aid !== '' ? 'https://www.bilibili.com/video/av' . $aid . '?p=' . (int) $page : '');
        if ($target === '') {
            return '';
        }
        return '/usr/plugins/BilibiliPlayer/bili.php?action=mpd&p=' . (int) $page . '&url=' . rawurlencode($target);
    }

    /** B 站视频元信息，磁盘缓存 1 小时 */
    private static function fetchMeta($bvid, $aid, $page)
    {
        $bvid = trim((string) $bvid);
        $aid = trim((string) $aid);

        if ($bvid !== '') {
            if (!preg_match('/^BV[0-9A-Za-z]{6,}$/', $bvid)) {
                return null;
            }
            $api = 'https://api.bilibili.com/x/web-interface/view?bvid=' . rawurlencode($bvid);
            $key = 'v' . $bvid;
        } elseif ($aid !== '' && ctype_digit($aid)) {
            $api = 'https://api.bilibili.com/x/web-interface/view?aid=' . $aid;
            $key = 'a' . $aid;
        } else {
            return null;
        }

        $cacheFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'bp-meta-' . md5($key) . '.json';

        if (is_file($cacheFile) && (time() - (int) filemtime($cacheFile)) < 3600) {
            $cached = json_decode((string) file_get_contents($cacheFile), true);
            if (is_array($cached)) {
                return $cached;
            }
        }

        if (!function_exists('curl_init')) {
            return null;
        }

        $cookie = self::biliCookie();
        $body = self::httpGet($api, $cookie);
        $json = is_string($body) ? json_decode($body, true) : null;

        // 412 = 被风控，换一个 buvid 再试一次
        if (!is_array($json) || (int) ($json['code'] ?? 0) === -412) {
            $cookie = self::biliCookie(true);
            $body = self::httpGet($api, $cookie);
            $json = is_string($body) ? json_decode($body, true) : null;
        }

        if (!is_array($json) || (int) ($json['code'] ?? -1) !== 0 || empty($json['data'])) {
            /* view 接口被风控（-412，机房 IP 常见）时退而求其次：用进度条缩略图拼图裁首帧当封面 */
            $shot = self::fetchShotMeta($bvid, $aid, $page);
            if (null !== $shot) {
                @file_put_contents($cacheFile, json_encode($shot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }
            return $shot;
        }

        $data = $json['data'];
        $title = trim((string) ($data['title'] ?? ''));
        $cover = (string) ($data['pic'] ?? '');
        if (strpos($cover, '//') === 0) {
            $cover = 'https:' . $cover;
        }
        $cover = preg_replace('#^http://#i', 'https://', $cover);
        if (stripos($cover, 'transparent') !== false) {
            $cover = '';
        }
        if (strpos($cover, '//') === 0) {
            $cover = 'https:' . $cover;
        }
        $seconds = (int) ($data['duration'] ?? 0);

        if ($page > 1 && !empty($data['pages'][$page - 1])) {
            $part = $data['pages'][$page - 1];
            $partTitle = trim((string) ($part['part'] ?? ''));
            if ($partTitle !== '') {
                $title = $title . ' · P' . $page . ' ' . $partTitle;
            }
            $seconds = (int) ($part['duration'] ?? $seconds);
        }

        $meta = array(
            'title' => $title,
            'cover' => $cover,
            'duration' => self::formatDuration($seconds),
            'owner' => trim((string) ($data['owner']['name'] ?? '')),
        );

        @file_put_contents($cacheFile, json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $meta;
    }

    /** 封面兜底：pagelist 取分 P 时长 + videoshot 取缩略图拼图（10x10 格），
        由 cover.php 裁出第一格当封面；标题/UP 主拿不到就留空 */
    private static function fetchShotMeta($bvid, $aid, $page)
    {
        $api = $bvid !== ''
            ? 'https://api.bilibili.com/x/player/pagelist?bvid=' . rawurlencode($bvid)
            : 'https://api.bilibili.com/x/player/pagelist?aid=' . rawurlencode($aid);
        $pages = json_decode(self::httpGet($api, self::biliCookie()), true);
        $pages = isset($pages['data']) && is_array($pages['data']) ? array_values($pages['data']) : array();
        if (empty($pages)) {
            return null;
        }
        $index = min(max((int) $page, 1), count($pages)) - 1;
        $cid = (string) ($pages[$index]['cid'] ?? '');
        if ($cid === '') {
            return null;
        }
        $partTitle = trim((string) ($pages[$index]['part'] ?? ''));

        $shot = json_decode(self::httpGet(
            'https://api.bilibili.com/x/player/videoshot?cid=' . rawurlencode($cid) . '&index=1'
            . ($bvid !== '' ? '&bvid=' . rawurlencode($bvid) : '&aid=' . rawurlencode($aid)),
            self::biliCookie()
        ), true);
        $image = $shot['data']['image'][0] ?? '';
        $w = (int) ($shot['data']['img_x_size'] ?? 0);
        $h = (int) ($shot['data']['img_y_size'] ?? 0);
        if (!is_string($image) || $image === '' || $w <= 0 || $h <= 0) {
            return null;
        }
        if (strpos($image, '//') === 0) {
            $image = 'https:' . $image;
        }

        return array(
            'title' => $partTitle,
            'cover' => $image,
            'shot_w' => $w,
            'shot_h' => $h,
            'duration' => self::formatDuration((int) ($pages[$index]['duration'] ?? 0)),
            'owner' => '',
        );
    }

    /** 封面走本地代理（hdslb 有防盗链，直接引用会 403） */
    private static function coverProxy($url)
    {
        $url = (string) $url;
        if ($url === '') {
            return '';
        }
        return '/usr/plugins/BilibiliPlayer/cover.php?u=' . rawurlencode($url);
    }

    /** 复用/刷新 buvid cookie（B 站风控要求），缓存 12 小时 */
    private static function biliCookie($refresh = false)
    {
        $file = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'bp-buvid.json';
        if (!$refresh && is_file($file) && (time() - (int) filemtime($file)) < 43200) {
            $raw = json_decode((string) file_get_contents($file), true);
            if (is_array($raw) && !empty($raw['cookie'])) {
                return (string) $raw['cookie'];
            }
        }

        $spi = self::httpGet('https://api.bilibili.com/x/frontend/finger/spi');
        $j = $spi !== '' ? json_decode($spi, true) : null;
        $cookie = '';

        if (is_array($j) && !empty($j['data']['b_3'])) {
            $cookie = 'buvid3=' . $j['data']['b_3'];
            if (!empty($j['data']['b_4'])) {
                $cookie .= '; buvid4=' . $j['data']['b_4'];
            }
            @file_put_contents($file, json_encode(array('cookie' => $cookie, 't' => time())));
        }

        return $cookie;
    }

    /** 带 B 站请求头的 GET */
    private static function httpGet($url, $cookie = '')
    {
        $headers = array(
            'User-Agent: Mozilla/5.0 (Macintosh; Intel Mac OS X 10_14_6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Accept: application/json, text/plain, */*',
            'Accept-Language: zh-CN,zh;q=0.9',
            'Referer: https://www.bilibili.com/',
            'Origin: https://www.bilibili.com',
        );
        if ($cookie !== '') {
            $headers[] = 'Cookie: ' . $cookie;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 6,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_ENCODING => 'gzip, deflate',
            CURLOPT_HTTPHEADER => $headers,
        ));
        $body = curl_exec($ch);
        curl_close($ch);

        return is_string($body) ? $body : '';
    }

    private static function formatDuration($seconds)
    {
        $seconds = (int) $seconds;
        if ($seconds <= 0) {
            return '';
        }
        $h = (int) floor($seconds / 3600);
        $m = (int) floor(($seconds % 3600) / 60);
        $s = $seconds % 60;

        return $h > 0
            ? sprintf('%d:%02d:%02d', $h, $m, $s)
            : sprintf('%d:%02d', $m, $s);
    }

    private static function e($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }

    /** 一次性的内联样式与脚本 */
    private static function assets()
    {
        return <<<'HTML'
<style>.bili-player{display:block}.bili-player>summary{list-style:none;cursor:pointer}.bili-player>summary::-webkit-details-marker{display:none}.bili-player[open]>summary{display:none}.bili-player-frame{display:block}
.bili-player{display:block;width:100%;max-width:var(--bili-max,480px);margin:14px 0}
.bili-player .bili-facade{position:relative;display:block;width:100%;aspect-ratio:16/9;padding:0;border:0;border-radius:14px;overflow:hidden;background:#111;cursor:pointer;color:#fff;font:inherit}
.bili-player.is-ratio-4x3 .bili-facade{aspect-ratio:4/3}
.bili-player .bili-cover{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;display:block}
.bili-player .bili-shade{position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,0) 40%,rgba(0,0,0,.62) 100%);opacity:.95;transition:opacity .2s}
.bili-player .bili-play{position:absolute;left:50%;top:50%;translate:-50% -50%;width:56px;height:56px;border-radius:50%;background:rgba(0,0,0,.55);backdrop-filter:blur(6px);display:flex;align-items:center;justify-content:center;color:#fff;transition:transform .18s ease,background .18s ease}
.bili-player .bili-facade:hover .bili-play{transform:scale(1.08);background:rgba(0,0,0,.72)}
.bili-player .bili-facade:hover .bili-cover{transform:scale(1.02);transition:transform .4s ease}
.bili-player .bili-dur{position:absolute;right:10px;top:10px;padding:2px 7px;border-radius:6px;background:rgba(0,0,0,.6);font-size:12px;font-variant-numeric:tabular-nums}
.bili-player .bili-meta{position:absolute;left:12px;right:12px;bottom:10px;display:flex;flex-direction:column;gap:2px;text-align:left}
.bili-player .bili-title{font-size:13.5px;font-weight:600;line-height:1.35;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.bili-player .bili-owner{font-size:11.5px;opacity:.78}
.bili-player .bili-facade.is-plain{background:linear-gradient(135deg,#1c1f24,#2a2f37)}
.bili-player .bili-shade-full{background:rgba(0,0,0,.25)}
.bili-player .bili-player-frame{display:block;width:100%}
.bili-player .bili-player-frame[hidden]{display:none}
.bili-player .bili-player-frame iframe{display:block;width:100%;aspect-ratio:16/9;border:0;border-radius:14px}
.bili-player.is-ratio-4x3 .bili-player-frame iframe{aspect-ratio:4/3}
.bili-player .bili-player-frame video.bili-dash-video,.bili-player .bili-player-frame video[data-bili-dash]{display:block;width:100%;aspect-ratio:16/9;border:0;border-radius:14px;background:#000}
.bili-player.is-ratio-4x3 .bili-player-frame video{aspect-ratio:4/3}
.bili-dash-error{margin-top:8px;padding:8px 12px;border-radius:8px;background:rgba(180,50,40,.12);color:#c2412a;font-size:12.5px;text-align:center}
@media (max-width:600px){.bili-player .bili-title{font-size:12.5px}.bili-player .bili-play{width:48px;height:48px}}
</style>
<script>
(function(){
  if (window.__biliFacadeReady) { return; }
  window.__biliFacadeReady = true;
  var BASE = '/usr/plugins/BilibiliPlayer/';

  /* ---- 通用：dash.js 按需加载 ---- */
  var dashQueue = null;
  function loadDash(cb) {
    if (window.dashjs) { cb(); return; }
    if (dashQueue) { dashQueue.push(cb); return; }
    dashQueue = [cb];
    var s = document.createElement('script');
    s.src = BASE + 'dash.all.min.js?v=1';
    s.onload = function () { var q = dashQueue || []; dashQueue = null; q.forEach(function (fn) { fn(); }); };
    s.onerror = function () { dashQueue = null; };
    document.head.appendChild(s);
  }

  /* ---- DASH 播放：video + dash.js；卡住/分片报错时换节点换轨道续播 ---- */
  function attachDash(video, src) {
    if (video.__bpDash) { try { video.__bpDash.reset(); } catch (e) {} video.__bpDash = null; }
    if (!window.MediaSource || !window.MediaSource.isTypeSupported) { fail('当前浏览器不支持 DASH 播放'); return; }
    var tries = 0, lastRecoverAt = 0, stallTimer = null, stableTimer = null, pendingSeek = 0;
    function fail(msg) {
      if (video.__bpDash) { try { video.__bpDash.reset(); } catch (e) {} video.__bpDash = null; }
      if (msg && video.parentNode) {
        var n = document.createElement('div'); n.className = 'bili-dash-error'; n.textContent = msg;
        video.parentNode.appendChild(n);
      }
    }
    function recover() {
      if (tries >= 5 || !window.dashjs) return false;
      var now = Date.now();
      if (now - lastRecoverAt < 5000) return true;
      lastRecoverAt = now; tries += 1;
      try { pendingSeek = Number(video.currentTime) || 0; } catch (e) {}
      if (video.__bpDash) { try { video.__bpDash.reset(); } catch (e) {} video.__bpDash = null; }
      attach(src + '&fresh=1&alt=' + tries + '&_r=' + now, true);
      return true;
    }
    function attach(url, isRecover) {
      var dp = window.dashjs.MediaPlayer().create();
      video.__bpDash = dp;
      dp.on('error', function (e) {
        try { console.error('[bili-dash]', e && e.error && e.error.code, e && e.error && e.error.message); } catch (er) {}
        if (!recover()) { fail('视频源在 CDN 边缘暂不可用，请稍后刷新重试'); }
      });
      dp.on('canPlay', function () {
        if (pendingSeek > 0) { try { video.currentTime = pendingSeek; } catch (e) {} pendingSeek = 0; }
        if (isRecover && video.paused) { var pp = video.play(); if (pp && pp.catch) pp.catch(function () {}); }
      });
      try { dp.initialize(video, url, false); } catch (e) { fail('视频格式不支持'); return; }
      try {
        dp.updateSettings({ streaming: {
          fragmentRequestTimeout: 20000,
          retryAttempts: { MediaSegment: 6, InitializationSegment: 5, IndexSegment: 5, MPD: 5 },
          retryIntervals: { MediaSegment: 2000, InitializationSegment: 2000, IndexSegment: 2000, MPD: 2000 },
          buffer: { stableBufferTime: 60, bufferTimeAtTopQuality: 90, bufferTimeAtTopQualityLongForm: 180, longFormContentDurationThreshold: 600 }
        } });
      } catch (e) {}
    }
    function clearTimers() { if (stallTimer) { clearTimeout(stallTimer); stallTimer = null; } if (stableTimer) { clearTimeout(stableTimer); stableTimer = null; } }
    if (video.__bpDashCleanup) { video.__bpDashCleanup(); }
    var onPlaying = function () { clearTimers(); if (stableTimer) return; stableTimer = setTimeout(function () { stableTimer = null; tries = 0; }, 20000); };
    var onWaiting = function () {
      if (stableTimer) { clearTimeout(stableTimer); stableTimer = null; }
      if (stallTimer) return;
      stallTimer = setTimeout(function () {
        stallTimer = null;
        if (video.paused) return;
        if (!recover()) { fail('视频源在 CDN 边缘暂不可用，请稍后刷新重试'); }
      }, 12000);
    };
    video.addEventListener('playing', onPlaying);
    video.addEventListener('waiting', onWaiting);
    video.__bpDashCleanup = function () { clearTimers(); video.removeEventListener('playing', onPlaying); video.removeEventListener('waiting', onWaiting); };
    loadDash(function () { attach(src, false); });
  }
  function makeDashVideo(src, poster) {
    var v = document.createElement('video');
    v.className = 'bili-dash-video';
    v.controls = true; v.playsInline = true; v.preload = 'none';
    if (poster) v.poster = poster;
    v.setAttribute('referrerpolicy', 'no-referrer');
    attachDash(v, src);
    return v;
  }

  /* ---- 列表卡片（主题 .bili-card）：DASH 模式拦截，挂载 video ---- */
  document.addEventListener('click', function (ev) {
    var card = ev.target.closest && ev.target.closest('.bili-card[data-bili-engine="dash"]');
    if (!card || card.classList.contains('is-playing')) { return; }
    ev.preventDefault(); ev.stopPropagation(); ev.stopImmediatePropagation();
    var src = card.getAttribute('data-bili-src') || '';
    if (!src) { return; }
    var poster = card.getAttribute('data-bili-cover') || '';
    card.innerHTML = '';
    card.classList.add('is-playing');
    card.appendChild(makeDashVideo(src, poster));
    var v = card.querySelector('video'); if (v) { var pp = v.play(); if (pp && pp.catch) pp.catch(function () {}); }
  }, true);

  /* ---- 文章内 details：展开时才挂载 dash.js ---- */
  function initDashVideos() {
    document.querySelectorAll('video[data-bili-dash]').forEach(function (v) {
      if (v.__bpDashInit) return; v.__bpDashInit = true;
      /* 延迟到展开时再挂载，避免列表页预载 */
      var details = v.closest('details');
      var start = function () { attachDash(v, v.getAttribute('src') || ''); var pp = v.play(); if (pp && pp.catch) pp.catch(function () {}); };
      if (details && !details.open) { details.addEventListener('toggle', function () { if (details.open && !v.__bpDash) start(); }); }
      else if (details && details.open) { start(); }
      else { start(); }
    });
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', initDashVideos); } else { initDashVideos(); }
  document.addEventListener('pjax:end', initDashVideos);
})();
</script>
HTML;
    }
}

if (!class_exists('BilibiliPlayer_Plugin', false)) {
    class_alias(Plugin::class, 'BilibiliPlayer_Plugin');
}
