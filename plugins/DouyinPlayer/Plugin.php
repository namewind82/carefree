<?php
/**
 * 抖音卡片（Douyin Card）
 *
 * 在说说/文章正文里贴一条抖音链接（v.douyin.com 短链、douyin.com/video/… 或整段分享文案），
 * 服务端替换成封面卡：封面 + 播放按钮 + 「抖音 · 标题 · 作者 · 赞」信息条。
 * 点击才解析直链并加载播放器，解析结果磁盘缓存，视频直连抖音 CDN（不走本站带宽）。
 *
 * @package DouyinPlayer
 * @version 1.0.0
 */

namespace TypechoPlugin\DouyinPlayer;

use Typecho\Plugin\PluginInterface;
use Typecho\Widget\Helper\Form;
use Typecho\Widget\Helper\Form\Element\Radio;
use Typecho\Widget\Helper\Form\Element\Text;
use Typecho\Widget\Helper\Form\Element\Textarea;

class Plugin implements PluginInterface
{
    private static $assetsPrinted = false;

    public static function activate()
    {
        /* 只注册一组：Widget\Base\Contents 就是 Widget_Abstract_Contents 的别名，
           两个都注册会让回调执行两次，卡片被重复替换 */
        \Typecho\Plugin::factory('Widget\Abstract\Contents')->contentEx = __CLASS__ . '::replace';
        \Typecho\Plugin::factory('Widget\Abstract\Contents')->excerptEx = __CLASS__ . '::replace';

        /* 后台撰写栏的「抖」按钮：粘贴链接/分享文案，一键插进正文 */
        \Typecho\Plugin::factory('admin/write-post.php:bottom')->douyinEditor = __CLASS__ . '::editorScript';
        \Typecho\Plugin::factory('admin/write-page.php:bottom')->douyinEditor = __CLASS__ . '::editorScript';

        return _t('抖音卡片已启用：正文里的抖音链接会变成可播放的卡片');
    }

    public static function deactivate()
    {
        return _t('抖音卡片已停用，链接恢复为普通文本');
    }

    public static function config(Form $form)
    {
        $api = new Textarea(
            'parseApi',
            null,
            "https://api.xingzhige.com/API/douyin/?url=\nhttps://api.bugpk.com/api/short_videos?url=",
            _t('解析接口（每行一个）'),
            _t('按顺序尝试，第一个成功的就用，前面的挂了会自动换下一个。地址后直接跟 ?url=（或写 {url} 占位符）。')
        );
        $form->addInput($api);

        $maxWidth = new Text('maxWidth', null, '480', _t('卡片最大宽度'), _t('单位 px，建议 360–480。'));
        $form->addInput($maxWidth);

        $ttl = new Text('cacheTtl', null, '7200', _t('解析缓存时长'), _t('单位秒。抖音直链有时效，缓存太久会播不出来，建议 3600–10800。'));
        $form->addInput($ttl);

        $proxy = new Radio('proxy', array('0' => _t('关闭（默认）'), '1' => _t('开启')), '0', _t('强制站内代理'), _t('默认让浏览器直连抖音 CDN，不占服务器带宽；只有被防盗链拦住时才自动切站内代理。开启后所有视频都走本站转发，费流量。'));
        $form->addInput($proxy);
    }

    public static function personalConfig(Form $form)
    {
    }

    /**
     * 把当前设置同步到 settings.php，供 douyin.php 独立读取（它不经过 Typecho 运行时）。
     * 注意：这里不能叫 configHandle —— Typecho 一旦发现有该方法，就不会把配置写进
     * options 表的 plugin:DouyinPlayer，后台「设置」会抛 500。
     */
    private static function syncSettings($config)
    {
        $data = array(
            'api' => trim((string) ($config->parseApi ?? '')) ?: "https://api.xingzhige.com/API/douyin/?url=\nhttps://api.bugpk.com/api/short_videos?url=",
            'ttl' => max(300, (int) ($config->cacheTtl ?? 7200)),
            'proxy' => (string) ($config->proxy ?? '0') === '1' ? 1 : 0,
        );

        $file = __DIR__ . '/settings.php';
        $code = "<?php\nreturn " . var_export($data, true) . ";\n";

        if (!is_file($file) || @file_get_contents($file) !== $code) {
            @file_put_contents($file, $code, LOCK_EX);
        }
    }

    public static function replace($content, $widget, $lastResult)
    {
        $content = empty($lastResult) ? $content : $lastResult;

        if (strpos($content, 'douyin.com') === false && strpos($content, 'iesdouyin.com') === false) {
            return $content;
        }

        /* 已经替换过的内容直接返回：卡片自带的链接里也有 douyin.com，再跑一遍会套卡 */
        if (strpos($content, 'douyin-card') !== false) {
            return $content;
        }

        $config = null;

        try {
            $config = \Widget\Options::alloc()->plugin('DouyinPlayer');
        } catch (\Exception $e) {
            $config = null; /* 配置行缺失时不要把整页带崩 */
        }

        if ($config) {
            self::syncSettings($config);
        }

        $maxWidth = $config && isset($config->maxWidth) ? (int) $config->maxWidth : 480;
        $maxWidth = max(280, min(640, $maxWidth));

        /* 卡片先换成占位符，最后再还原：这样后面几轮正则不会跑到卡片内部去再替换一次（会套卡） */
        $cards = array();
        $mk = function ($url) use (&$cards, $maxWidth) {
            $cards[] = self::card($url, $maxWidth);

            return "\x02DY" . (count($cards) - 1) . "\x02";
        };

        $urlPat = '(?:https?:)?\/\/(?:v\.douyin\.com\/[A-Za-z0-9_-]+\/?[^\s<"\']*'
            . '|(?:www\.)?douyin\.com\/(?:video|note)\/\d+[^\s<"\']*'
            . '|(?:www\.)?iesdouyin\.com\/share\/(?:video|note)\/\d+[^\s<"\']*)';

        /* 1) 段落级：段落里只要有抖音链接，整段换成卡片。
              段落里除链接外还有几个字的（"看这个 … 好笑"）把那点文字留在卡片前面，
              长的那种（口令 + 标题 + 一堆 # 话题）就是抖音分享文案，整段丢掉 */
        $content = preg_replace_callback(
            '#<p\b[^>]*>((?:(?!</p>)[\s\S])*?)(' . $urlPat . ')((?:(?!</p>)[\s\S])*?)</p>#i',
            function ($m) use ($mk) {
                $url = self::cleanUrl($m[2]);

                if ($url === '') {
                    return $m[0];
                }

                $rest = str_replace($m[2], '', $m[1] . $m[3]);
                $rest = trim(html_entity_decode(strip_tags($rest), ENT_QUOTES, 'UTF-8'));
                $plain = preg_replace('/\s+/u', '', $rest);
                $len = function_exists('mb_strlen') ? mb_strlen($plain, 'UTF-8') : strlen($plain);
                $limit = function_exists('mb_strlen') ? 10 : 30;
                $card = $mk($url);

                return ($len > 0 && $len < $limit) ? '<p>' . self::e($rest) . '</p>' . $card : $card;
            },
            $content
        );

        /* 2) 不在段落里的链接（说说、<div> 里） */
        $content = preg_replace_callback(
            '#(?:<a\b[^>]*\bhref=(["\'])' . $urlPat . '\1[^>]*>[\s\S]*?</a>)'
            . '|((?<![\w\-\/="\'])' . $urlPat . ')#i',
            function ($m) use ($mk) {
                $raw = '';

                if (!empty($m[1])) {
                    $raw = preg_match('#href=(["\'])([^"\']+)\1#i', $m[0], $h) ? $h[2] : '';
                } else {
                    $raw = isset($m[2]) ? $m[2] : '';
                }

                $url = self::cleanUrl($raw);

                return $url === '' ? $m[0] : $mk($url);
            },
            $content
        );

        if (!empty($cards)) {
            /* 3) 卡片上/下紧挨着的抖音分享文案段（口令、#话题、复制此链接尾巴）清掉 */
            $isShareText = function ($html) {
                $txt = trim(strip_tags($html));

                if ($txt === '' || strpos($html, 'DY') !== false && strpos($html, "\x02") !== false) {
                    return false;
                }

                return substr_count($txt, '#') >= 2
                    || strpos($txt, '复制此链接') !== false
                    || strpos($txt, '打开Dou音') !== false
                    || strpos($txt, '打开抖音') !== false;
            };

            for ($i = 0; $i < 3; $i++) {
                $before = $content;

                $content = preg_replace_callback(
                    '#<p\b[^>]*>((?:(?!</p>)[\s\S])*?)</p>(\s*)(\x02DY\d+\x02)#u',
                    function ($m) use ($isShareText) {
                        return $isShareText($m[1]) ? $m[3] : $m[0];
                    },
                    $content
                );

                $content = preg_replace_callback(
                    '#(\x02DY\d+\x02)(\s*)<p\b[^>]*>((?:(?!</p>)[\s\S])*?)</p>#u',
                    function ($m) use ($isShareText) {
                        return $isShareText($m[3]) ? $m[1] : $m[0];
                    },
                    $content
                );

                if ($before === $content) {
                    break;
                }
            }

            /* 4) 还原卡片 */
            foreach ($cards as $idx => $html) {
                $content = str_replace("\x02DY{$idx}\x02", $html, $content);
            }

            if (!self::$assetsPrinted) {
                self::$assetsPrinted = true;
                $content .= self::assets();
            }
        }

        return $content;
    }

    /** 供发布入口取标题：读取缓存，未命中时调用插件解析端补全 */
    public static function linkInfo($content)
    {
        $content = html_entity_decode((string) $content, ENT_QUOTES, 'UTF-8');
        $urlPat = '(?:https?:)?\/\/v\.douyin\.com\/[A-Za-z0-9_-]+\/?[^\s<"\']*'
            . '|(?:https?:)?\/\/(?:www\.)?douyin\.com\/(?:video|note)\/\d+[^\s<"\']*'
            . '|(?:https?:)?\/\/(?:www\.)?iesdouyin\.com\/share\/(?:video|note)\/\d+[^\s<"\']*';

        if (!preg_match('#(?:' . $urlPat . ')#i', $content, $m)) {
            return null;
        }

        $url = self::cleanUrl($m[0]);
        if ($url === '') {
            return null;
        }

        $id = self::videoId($url);
        $meta = $id !== '' ? self::readCache($id) : null;

        if (!$meta || empty($meta['title'])) {
            $site = '';
            try {
                $site = rtrim((string) \Helper::options()->siteUrl, '/');
            } catch (\Throwable $e) {
                $site = '';
            }

            if ($site !== '' && function_exists('curl_init')) {
                $endpoint = $site . '/usr/plugins/DouyinPlayer/douyin.php?action=parse&url=' . rawurlencode($url);
                $ch = curl_init($endpoint);
                curl_setopt_array($ch, array(
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 4,
                    CURLOPT_TIMEOUT => 10,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => 0,
                    CURLOPT_ENCODING => 'gzip, deflate',
                    CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; XinzhaiPublisher/1.0)',
                ));
                $body = curl_exec($ch);
                curl_close($ch);
                if (is_string($body) && $body !== '') {
                    $decoded = json_decode($body, true);
                    if (is_array($decoded)) {
                        $meta = $decoded;
                    }
                }
            }
        }

        $title = $meta && !empty($meta['title']) ? self::cleanTitle((string) $meta['title']) : '';
        if ($title === '') {
            $title = '抖音视频';
        }

        return array(
            'title' => $title,
            'author' => $meta && !empty($meta['author']) ? (string) $meta['author'] : '',
            'url' => $url,
            'id' => $id,
        );
    }

    /** 规范化链接：去实体、补协议、排除非抖音；不合法返回空串 */
    private static function cleanUrl($url)
    {
        $url = html_entity_decode(trim((string) $url), ENT_QUOTES, 'UTF-8');

        if (strpos($url, '//') === 0) {
            $url = 'https:' . $url;
        }

        if (!preg_match('#^https?://#i', $url) || stripos($url, 'douyin') === false) {
            return '';
        }

        return $url;
    }

    /** 后台撰写栏按钮：点击粘贴抖音链接或整段分享文案，插入为一行链接 */
    public static function editorScript($post = null)
    {
        echo <<<'HTML'
<script>
(function () {
    function ready(fn) {
        if (document.readyState !== 'loading') { fn(); } else { document.addEventListener('DOMContentLoaded', fn); }
    }

    ready(function () {
        var tries = 0;
        var timer = setInterval(function () {
            var row = document.querySelector('#wmd-button-bar .wmd-button-row');
            if (!row) {
                if (++tries > 60) { clearInterval(timer); }
                return;
            }
            clearInterval(timer);
            addButton(row);
        }, 200);
    });

    function addButton(row) {
        if (document.getElementById('dy-editor-btn')) { return; }

        var li = document.createElement('li');
        li.id = 'dy-editor-btn';
        li.className = 'wmd-button';
        li.title = '插入抖音视频';
        li.style.cssText = 'width:auto;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;padding:0 3px';
        li.innerHTML = '<span style="display:inline-block;font-size:11px;font-weight:600;line-height:16px;padding:0 3px;border:1px solid #d0d0d0;border-radius:3px;color:#333">抖</span>';
        li.addEventListener('click', function (e) {
            e.preventDefault();
            openPanel();
        });
        row.appendChild(li);
    }

    function pickUrl(text) {
        var m = text.match(/https?:\/\/(?:v\.douyin\.com\/[A-Za-z0-9_-]+\/?|(?:www\.)?douyin\.com\/(?:video|note)\/\d+|(?:www\.)?iesdouyin\.com\/share\/(?:video|note)\/\d+)[^\s"'<>]*/i);
        return m ? m[0] : '';
    }

    function insert(text) {
        var ta = document.getElementById('text');
        if (!ta) { alert('找不到正文编辑框'); return; }

        var start = ta.selectionStart || ta.value.length;
        var end = ta.selectionEnd || start;
        var before = ta.value.slice(0, start);
        var after = ta.value.slice(end);
        var pad = (before === '' || /\n$/.test(before)) ? '' : '\n\n';
        var chunk = pad + text + '\n';

        ta.value = before + chunk + after;
        ta.focus();
        var caret = (before + chunk).length;
        ta.selectionStart = ta.selectionEnd = caret;

        ['input', 'keyup', 'change'].forEach(function (ev) {
            ta.dispatchEvent(new Event(ev, { bubbles: true }));
        });
    }

    function openPanel() {
        var old = document.getElementById('dy-editor-panel');
        if (old) { old.style.display = 'flex'; var t0 = old.querySelector('textarea'); if (t0) { t0.focus(); } return; }

        var wrap = document.createElement('div');
        wrap.id = 'dy-editor-panel';
        wrap.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.42);display:flex;align-items:center;justify-content:center;z-index:99999';
        wrap.innerHTML = '<div style="background:#fff;border-radius:12px;padding:18px;width:min(520px,90vw);box-shadow:0 14px 44px rgba(0,0,0,.26)">'
            + '<div style="font-size:15px;font-weight:600;color:#222;margin-bottom:4px">插入抖音视频</div>'
            + '<div style="font-size:12px;color:#888;margin-bottom:10px">粘贴链接或整段分享文案，只取里面的链接插进正文</div>'
            + '<textarea id="dy-editor-input" placeholder="https://v.douyin.com/xxxxxx/" style="width:100%;height:92px;box-sizing:border-box;border:1px solid #ddd;border-radius:8px;padding:10px;font-size:13px;line-height:1.6;resize:vertical;outline:none"></textarea>'
            + '<div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px">'
            + '<button type="button" id="dy-editor-cancel" style="padding:7px 16px;border:1px solid #ddd;background:#fff;border-radius:7px;font-size:13px;cursor:pointer;color:#555">取消</button>'
            + '<button type="button" id="dy-editor-ok" style="padding:7px 18px;border:0;background:#222;color:#fff;border-radius:7px;font-size:13px;cursor:pointer">插入</button>'
            + '</div></div>';
        document.body.appendChild(wrap);

        var input = wrap.querySelector('textarea');
        input.focus();

        function close() { wrap.style.display = 'none'; }

        wrap.querySelector('#dy-editor-cancel').addEventListener('click', close);
        wrap.addEventListener('click', function (e) { if (e.target === wrap) { close(); } });

        wrap.querySelector('#dy-editor-ok').addEventListener('click', function () {
            var url = pickUrl(input.value || '');
            if (!url) { alert('没识别到抖音链接，检查一下粘贴的内容'); return; }
            insert(url);
            input.value = '';
            close();
        });

        input.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                wrap.querySelector('#dy-editor-ok').click();
            }
        });
    }
})();
</script>
HTML;
    }

    /** 生成一张卡片；有缓存就直接带封面/标题，没有就先出占位卡，点开时再解析 */
    private static function card($url, $maxWidth)
    {
        $id = self::videoId($url);
        $meta = $id !== '' ? self::readCache($id) : null;

        $cover = $meta && !empty($meta['cover']) ? (string) $meta['cover'] : '';
        $title = $meta && !empty($meta['title']) ? self::cleanTitle((string) $meta['title']) : '';
        $author = $meta && !empty($meta['author']) ? (string) $meta['author'] : '';
        $avatar = $meta && !empty($meta['avatar']) ? (string) $meta['avatar'] : '';
        $like = $meta && isset($meta['like']) ? (int) $meta['like'] : 0;
        $width = $meta && !empty($meta['w']) ? (int) $meta['w'] : 0;
        $height = $meta && !empty($meta['h']) ? (int) $meta['h'] : 0;
        $duration = $meta && isset($meta['duration']) ? (float) $meta['duration'] : 0;
        $cachedSrc = $meta && !empty($meta['url']) ? (string) $meta['url'] : '';
        $durationText = '';
        $ratioStyle = '';
        $orientationClass = '';

        if ($duration > 0) {
            $durationSeconds = (int) round($duration);
            $durationText = floor($durationSeconds / 60) . ':' . str_pad((string) ($durationSeconds % 60), 2, '0', STR_PAD_LEFT);
        }

        if ($width > 0 && $height > 0) {
            $ratio = $width / $height;
            $ratioStyle = '--dy-ratio:' . number_format($ratio, 4, '.', '') . ';';
            if ($height > $width * 1.05) {
                $orientationClass = ' is-portrait';
            }
        }

        $play = '<span class="douyin-play" aria-hidden="true">'
            . '<svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M8 5.5v13l11-6.5-11-6.5z"/></svg>'
            . '</span>';

        $durationBadge = $durationText !== '' ? '<span class="douyin-duration" aria-hidden="true">' . self::e($durationText) . '</span>' : '';

        $frame = $cover !== ''
            ? '<img class="douyin-cover" src="' . self::e($cover) . '" alt="' . self::e($title !== '' ? $title : '抖音视频') . '" loading="lazy" decoding="async" referrerpolicy="no-referrer">' . $play . $durationBadge
            : '<span class="douyin-fallback" aria-hidden="true">抖音视频</span>' . $play . $durationBadge;

        $likeIcon = '<svg class="douyin-like-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>';
        $meta = '<span class="douyin-meta">'
            . ($avatar !== '' ? '<img class="douyin-avatar" src="' . self::e($avatar) . '" alt="" loading="lazy" referrerpolicy="no-referrer">' : '')
            . ($author !== '' ? '<span class="douyin-author">' . self::e($author) . '</span>' : '')
            . ($like > 0 ? '<span class="douyin-like">' . $likeIcon . '<span class="douyin-like-count">' . self::e(self::formatCount($like)) . '</span></span>' : '')
            . '</span>';

        $info = '<a class="douyin-info" href="' . self::e($url) . '" target="_blank" rel="noopener noreferrer" title="在抖音打开">'
            . '<span class="douyin-title">' . self::e($title) . '</span>'
            . $meta
            . '</a>';

        /* 根节点用 span：它出现在 <p> 里也不会把段落切断（div 会被浏览器提出来） */
        return '<span class="douyin-card' . $orientationClass . '" style="--douyin-max:' . (int) $maxWidth . 'px;' . $ratioStyle . '"'
            . ' data-douyin-url="' . self::e($url) . '"'
            . ' data-douyin-id="' . self::e($id) . '"'
            . ($cachedSrc !== '' ? ' data-douyin-src="' . self::e($cachedSrc) . '"' : '')
            . ($title !== '' ? ' data-douyin-meta="1"' : '') . '>'
            . '<span class="douyin-frame" role="button" tabindex="0" aria-label="播放抖音视频">' . $frame . '</span>'
            . $info
            . '</span>';
    }

    /** 清洗抖音标题：压掉换行、去掉 #话题 与「复制此链接…」尾巴 */
    private static function cleanTitle($t)
    {
        $t = (string) $t;
        $t = preg_replace('/\s+/u', ' ', $t);
        $t = preg_replace('/#[^\s#]+/u', '', $t);
        $t = preg_replace('/复制此链接.*$/u', '', $t);
        $t = preg_replace('/\s+/u', ' ', $t);
        return trim($t, " \t\n\r\0\x0B·|/-");
    }

    /** v.douyin.com 短链拿不到 ID 时用短码本身做缓存键 */
    private static function videoId($url)
    {
        if (preg_match('#/video/(\d+)#', $url, $m) || preg_match('#/note/(\d+)#', $url, $m)) {
            return $m[1];
        }

        if (preg_match('#v\.douyin\.com/([A-Za-z0-9_-]+)#', $url, $m)) {
            /* 必须和 douyin.php 的 dy_cache_key() 完全一致，否则短链永远读不到缓存 */
            return 'short-' . $m[1];
        }

        return '';
    }

    private static function readCache($id)
    {
        $file = __DIR__ . '/cache/' . md5($id) . '.json';

        if (!is_file($file)) {
            return null;
        }

        $raw = json_decode((string) @file_get_contents($file), true);

        return is_array($raw) ? $raw : null;
    }

    private static function formatCount($n)
    {
        $n = (int) $n;

        if ($n >= 100000000) {
            return rtrim(rtrim(number_format($n / 100000000, 1, '.', ''), '0'), '.') . '亿';
        }

        if ($n >= 10000) {
            return rtrim(rtrim(number_format($n / 10000, 1, '.', ''), '0'), '.') . '万';
        }

        return (string) $n;
    }

    private static function e($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }

    /** 一次性的样式与脚本（跟随站点字体/颜色，夜间模式自适应） */
    private static function assets()
    {
        return <<<'HTML'
<style>
.douyin-card{display:grid;grid-template-areas:"title" "media" "meta";width:100%;max-width:var(--douyin-max,480px);margin:14px 0}
.douyin-card .douyin-frame{grid-area:media;position:relative;display:block;width:100%;aspect-ratio:16/9;max-height:270px;border-radius:10px;overflow:hidden;background:#0b0d10;cursor:pointer;border:1px solid var(--line);box-shadow:0 8px 22px -16px rgba(15,23,42,.45)}
html.dark .douyin-card .douyin-frame{border-color:rgba(255,255,255,.08)}
.douyin-card .douyin-cover{display:block;width:100%;height:100%;object-fit:cover;margin:0!important;border-radius:0;box-shadow:none;cursor:default;pointer-events:none}
.douyin-card .douyin-fallback{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.55);font-size:13px;letter-spacing:.5px;background:linear-gradient(135deg,#1a1d22,#2b3038)}
.douyin-card .douyin-play{position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);width:54px;height:54px;border-radius:50%;background:rgba(0,0,0,.5);backdrop-filter:blur(6px);display:flex;align-items:center;justify-content:center;color:#fff;transition:transform .18s ease,background .18s ease;z-index:2}
.douyin-card .douyin-duration{position:absolute;left:8px;bottom:8px;z-index:2;padding:2px 7px;border-radius:999px;background:rgba(0,0,0,.58);color:#fff;font-size:11px;line-height:1.5;letter-spacing:.2px;font-variant-numeric:tabular-nums;pointer-events:none;backdrop-filter:blur(4px)}
.douyin-card.is-playing .douyin-duration{display:none}
.douyin-card .douyin-frame:hover .douyin-play{transform:translate(-50%,-50%) scale(1.08);background:rgba(0,0,0,.7)}
.douyin-card .douyin-frame:hover .douyin-cover{transform:scale(1.02);transition:transform .4s ease}
.douyin-card .douyin-video{display:block;width:100%;height:100%;max-height:72vh;background:#000;object-fit:contain}
.douyin-card .douyin-info{display:contents;color:inherit;text-decoration:none}
.douyin-card .douyin-title{grid-area:title;min-width:0;margin:0 0 8px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px;font-weight:400;line-height:1.5;color:var(--muted,#8a8a85)}
.douyin-card .douyin-title:empty{display:none;margin:0}
.douyin-card .douyin-meta{grid-area:meta;display:flex;align-items:center;gap:7px;min-width:0;margin-top:7px;font-size:12px;line-height:1.3;color:var(--text-2,#777)}
.douyin-card:hover .douyin-title{color:var(--text-2,#555)}
.douyin-card .douyin-avatar{width:18px;height:18px;border-radius:50%;flex:0 0 auto;object-fit:cover;margin:0!important;pointer-events:none;box-shadow:0 0 0 1px var(--line,rgba(0,0,0,.08))}
.douyin-card .douyin-author{flex:0 1 auto;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--muted,#999)}
.douyin-card .douyin-like{flex:0 0 auto;display:inline-flex;align-items:center;gap:4px;margin-left:auto;font-size:11.5px;color:var(--muted,#999);font-variant-numeric:tabular-nums}
.douyin-card .douyin-like-icon{width:13px;height:13px;flex:0 0 auto}
.douyin-card .douyin-err{position:absolute;inset:0;z-index:3;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.78);color:#fff;font-size:12.5px;text-align:center;padding:12px;cursor:pointer}
.douyin-card.is-error .douyin-play,.douyin-card.is-error .douyin-duration{display:none}
@media (max-width:600px){.douyin-card .douyin-name{font-size:12px}.douyin-card{max-width:100%}.douyin-card .douyin-frame{border-radius:8px;max-height:220px}}

/* 竖版视频：参考手机端 QQ 频道，按高度收窄成紧凑竖卡，避免纵向过长 */
.douyin-card.is-portrait{
    --dy-portrait-h:min(372px,52vh);
    grid-template-areas:"title" "media" "meta";
    width:min(100%,70vw,calc(var(--dy-ratio,.5625) * var(--dy-portrait-h)));
    max-width:none;
    margin:10px 0;
}
.douyin-card.is-portrait .douyin-frame{
    width:100%;
    height:var(--dy-portrait-h);
    aspect-ratio:var(--dy-ratio,.5625);
    max-height:none;
    border-radius:14px;
}
.douyin-card.is-portrait .douyin-cover,
.douyin-card.is-portrait .douyin-video{object-fit:cover}
.douyin-card.is-portrait .douyin-play{width:42px;height:42px}
.douyin-card.is-portrait .douyin-play svg{width:18px;height:18px}
.douyin-card.is-portrait .douyin-duration{left:7px;bottom:7px;font-size:10.5px}
.douyin-card.is-portrait .douyin-title{
    margin:0 0 8px;
    color:var(--muted,#8a8a85);
    font-size:12px;
    font-weight:400;
    line-height:1.55;
    letter-spacing:.01em;
    white-space:normal;
    display:-webkit-box;
    -webkit-line-clamp:2;
    -webkit-box-orient:vertical;
    overflow:hidden;
}
.douyin-card.is-portrait .douyin-meta{
    flex-wrap:nowrap;
    gap:6px;
    margin-top:8px;
    font-size:11.5px;
    line-height:1.3;
}
.douyin-card.is-portrait .douyin-avatar{width:17px;height:17px}
.douyin-card.is-portrait .douyin-author{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.douyin-card.is-portrait .douyin-like{margin-left:auto;font-size:11px}
@media (max-width:600px){
    .douyin-card.is-portrait{
        --dy-portrait-h:min(326px,46vh);
        width:min(54vw,calc(var(--dy-ratio,.5625) * var(--dy-portrait-h)));
    }
    .douyin-card.is-portrait .douyin-frame{border-radius:12px}
}
</style>
<script>
(function(){
  if (window.__douyinCardReady) { return; }
  window.__douyinCardReady = 1;
  var BASE = '/usr/plugins/DouyinPlayer/douyin.php';
  var pending = {};

  function fmt(n){
    n = Number(n) || 0;
    if (n >= 10000) { return (Math.round(n / 1000) / 10) + '万'; }
    return String(n);
  }

  function fmtDuration(n){
    var s = Math.max(0, Math.round(Number(n) || 0));
    var m = Math.floor(s / 60);
    var r = s % 60;
    return m + ':' + (r < 10 ? '0' + r : r);
  }

  function cleanT(s){
    s = String(s || '').replace(/\s+/g, ' ');
    s = s.replace(/#[^\s#]+/g, '').replace(/复制此链接[\s\S]*$/, '');
    return s.replace(/\s+/g, ' ').trim();
  }
  function applyRatio(card, width, height){
    if (!card || !width || !height || width <= 0 || height <= 0) { return; }
    var portrait = height > width * 1.05;
    card.classList.toggle('is-portrait', portrait);
    card.classList.toggle('is-landscape', !portrait);
    card.style.setProperty('--dy-ratio', (width / height).toFixed(4));
  }

  function bindCover(img){
    if (!img || img.__dyRatioBound) { return; }
    img.__dyRatioBound = 1;
    var update = function(){
      applyRatio(img.closest && img.closest('.douyin-card'), img.naturalWidth, img.naturalHeight);
    };
    if (img.complete && img.naturalWidth) { update(); }
    img.addEventListener('load', update);
  }

  function scanOrientation(root){
    var imgs = (root || document).querySelectorAll('.douyin-cover');
    Array.prototype.forEach.call(imgs, bindCover);
  }

  function fill(card, d){
    if (!d) { return; }
    var tt = cleanT(d.title) || '抖音视频';
    var frame = card.querySelector('.douyin-frame');
    var cover = frame && frame.querySelector('.douyin-cover');
    var mediaWidth = d.w || d.width || 0;
    var mediaHeight = d.h || d.height || 0;
    if (mediaWidth && mediaHeight) { applyRatio(card, mediaWidth, mediaHeight); }
    if (cover) { bindCover(cover); }
    if (!cover && d.cover && !card.classList.contains('is-playing')) {
      var img = document.createElement('img');
      img.className = 'douyin-cover'; img.loading = 'lazy'; img.decoding = 'async';
      img.referrerPolicy = 'no-referrer'; img.alt = tt; img.src = d.cover;
      bindCover(img);
      var fb = frame.querySelector('.douyin-fallback'); if (fb) { fb.parentNode.removeChild(fb); }
      frame.insertBefore(img, frame.firstChild);
    }
    if (d.duration && !card.classList.contains('is-playing')) {
      var duration = frame.querySelector('.douyin-duration');
      if (!duration) {
        duration = document.createElement('span');
        duration.className = 'douyin-duration';
        frame.appendChild(duration);
      }
      duration.textContent = fmtDuration(d.duration);
    }
    var info = card.querySelector('.douyin-info');
    if (!info) { return; }
    var meta = info.querySelector('.douyin-meta') || info;
    var t = info.querySelector('.douyin-title');
    if (t && d.title) { t.textContent = tt; }
    var a = info.querySelector('.douyin-author');
    if (d.author) {
      if (!a) { a = document.createElement('span'); a.className = 'douyin-author'; meta.appendChild(a); }
      a.textContent = d.author;
    }
    var l = info.querySelector('.douyin-like');
    if (d.like) {
      if (!l) {
        l = document.createElement('span');
        l.className = 'douyin-like';
        l.innerHTML = '<svg class="douyin-like-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg><span class="douyin-like-count"></span>';
        meta.appendChild(l);
      }
      var count = l.querySelector('.douyin-like-count');
      if (count) { count.textContent = fmt(d.like); }
      else { l.textContent = fmt(d.like); }
    }
    var av = info.querySelector('.douyin-avatar');
    if (!av && d.avatar) {
      av = document.createElement('img'); av.className = 'douyin-avatar'; av.alt = ''; av.referrerPolicy = 'no-referrer'; av.src = d.avatar;
      meta.insertBefore(av, meta.firstChild);
    }
  }

  function parse(url, skipCache, cb){
    var key = (skipCache ? 'r' : 'p') + url;
    if (pending[key]) { cb(pending[key]); return; }
    var xhr = new XMLHttpRequest();
    xhr.open('GET', BASE + '?action=parse&url=' + encodeURIComponent(url) + (skipCache ? '&skipCache=1' : ''));
    xhr.timeout = 25000;
    xhr.onload = function(){
      var data = null;
      try { data = JSON.parse(xhr.responseText); } catch (e) {}
      pending[key] = data;
      cb(data);
    };
    xhr.onerror = xhr.ontimeout = function(){ cb(null); };
    xhr.send();
  }

  function fail(card, msg){
    var frame = card.querySelector('.douyin-frame');
    if (!frame) { return; }
    /* 视频被右下角小窗接管时，卡片里没有 video，别往卡片上贴错误提示 */
    if (card.classList.contains('is-mini-src')) { return; }
    var old = frame.querySelector('.douyin-err');
    if (old) { old.parentNode.removeChild(old); }
    var n = document.createElement('div');
    n.className = 'douyin-err';
    card.classList.add('is-error');
    n.textContent = msg || '视频暂时播不出来，点这里重试';
    n.addEventListener('click', function(ev){ ev.stopPropagation(); n.parentNode.removeChild(n); card.classList.remove('is-playing'); card.removeAttribute('data-douyin-loading'); start(card, true); });
    frame.appendChild(n);
  }

  function build(card, d){
    var frame = card.querySelector('.douyin-frame');
    if (!frame) { return; }
    var old = frame.querySelector('video');
    if (old) { return; }
    var v = document.createElement('video');
    v.className = 'douyin-video';
    v.controls = true; v.playsInline = true; v.preload = 'metadata';
    v.referrerPolicy = 'no-referrer';
    v.setAttribute('referrerpolicy', 'no-referrer');
    v.setAttribute('webkit-playsinline', 'webkit-playsinline');
    if (d.cover) { v.poster = d.cover; }
    v.src = d.url;
    frame.innerHTML = '';
    frame.appendChild(v);
    card.classList.add('is-playing');

    var retried = false;
    var stallTimer = null;
    var proxied = false;

    function clearStall(){ if (stallTimer) { clearTimeout(stallTimer); stallTimer = null; } }

    function inMini(){
      return !!(v.closest && v.closest('.mini-player'));
    }

    function useProxy(){
      if (proxied || !d.url) { return false; }
      /* 已经在小窗里：重设 src 会让画面黑一下再跳，交给小窗自己的重试逻辑 */
      if (inMini()) { return true; }
      proxied = true;
      var t = 0; try { t = v.currentTime || 0; } catch (e) {}
      v.src = BASE + '?action=proxy&u=' + encodeURIComponent(d.url);
      if (t > 0.3) { v.addEventListener('loadedmetadata', function once(){ v.removeEventListener('loadedmetadata', once); try { v.currentTime = t; } catch (e) {} }, { once: true }); }
      var p = v.play(); if (p && p.catch) { p.catch(function(){}); }
      return true;
    }

    function refresh(){
      if (inMini()) { return; }
      if (retried) { useProxy() || fail(card); return; }
      retried = true;
      var t = 0; try { t = v.currentTime || 0; } catch (e) {}
      parse(card.getAttribute('data-douyin-url'), true, function(nd){
        if (!nd || !nd.url) { useProxy() || fail(card); return; }
        fill(card, nd);
        proxied = false;
        v.src = nd.url;
        if (t > 0.3) { v.addEventListener('loadedmetadata', function once2(){ v.removeEventListener('loadedmetadata', once2); try { v.currentTime = t; } catch (e) {} }, { once: true }); }
        var p = v.play(); if (p && p.catch) { p.catch(function(){}); }
      });
    }

    v.addEventListener('error', function(){ if (inMini()) { return; } if (!retried) { refresh(); return; } if (!useProxy()) { fail(card); } });
    v.addEventListener('stalled', function(){ clearStall(); stallTimer = setTimeout(function(){ stallTimer = null; if (!v.paused && v.readyState < 3) { refresh(); } }, 8000); });
    v.addEventListener('waiting', function(){ clearStall(); stallTimer = setTimeout(function(){ stallTimer = null; if (!v.paused && v.readyState < 3) { refresh(); } }, 10000); });
    v.addEventListener('playing', function(){ clearStall(); retried = false; });
    v.addEventListener('loadeddata', clearStall);
    v.addEventListener('loadedmetadata', function(){
      applyRatio(card, v.videoWidth, v.videoHeight);
    });

    var p = v.play();
    if (p && p.catch) { p.catch(function(){ /* 需要手势时用户会点原生播放键 */ }); }
  }

  function start(card, skipCache){
    if (card.getAttribute('data-douyin-loading') === '1') { return; }
    card.classList.remove('is-error');
    /* 视频正在右下角小窗里播：别在卡片里再建一个，否则两份同时响 */
    if (card.classList.contains('is-mini-src')) { return; }
    card.setAttribute('data-douyin-loading', '1');
    var frame = card.querySelector('.douyin-frame');

    /* 服务端已经缓存过视频地址：先直接播，省掉一次接口请求；地址失效会自动刷新 */
    var cachedSrc = card.getAttribute('data-douyin-src') || '';
    if (cachedSrc && !skipCache) {
        card.removeAttribute('data-douyin-loading');
        var coverImg = frame && frame.querySelector('.douyin-cover');
        build(card, { url: cachedSrc, cover: coverImg ? (coverImg.getAttribute('src') || '') : '' });
        return;
    }

    if (frame && !card.classList.contains('is-playing')) { frame.classList.add('is-loading'); }
    parse(card.getAttribute('data-douyin-url'), !!skipCache, function(d){
      card.removeAttribute('data-douyin-loading');
      if (frame) { frame.classList.remove('is-loading'); }
      if (!d || !d.url) {
        if (d && d.msg) { try { console.warn('[Douyin] ' + d.msg); } catch (e) {} }
        fail(card, '解析失败，点这里重试');
        return;
      }
      fill(card, d);
      build(card, d);
    });
  }

  /* 页面加载后补信息：服务端没缓存过的卡片，前端静默解析一次（不加载视频），
     把标题/作者/赞/封面补上，看起来和点开播放后一样 */
  var prefetched = false;

  function prefetch(){
    if (prefetched) { return; }
    prefetched = true;
    var cards = document.querySelectorAll('.douyin-card:not([data-douyin-meta])');
    var i = 0;

    function next(){
      if (i >= cards.length) { return; }
      var card = cards[i++];
      if (!card.isConnected || card.getAttribute('data-douyin-meta') === '1') { next(); return; }
      card.setAttribute('data-douyin-meta', '1');
      parse(card.getAttribute('data-douyin-url'), false, function(d){
        if (d && d.url) { fill(card, d); }
        setTimeout(next, 260);
      });
    }

    next();
  }

  function bootPrefetch(){
    prefetched = false;
    scanOrientation();
    setTimeout(prefetch, 260);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootPrefetch);
  } else {
    bootPrefetch();
  }

  document.addEventListener('sleek:pjax', bootPrefetch);

  document.addEventListener('click', function(ev){
    var card = ev.target.closest && ev.target.closest('.douyin-card');
    if (!card) { return; }
    if (ev.target.closest('.douyin-info')) { return; }
    if (ev.target.closest('video') || ev.target.closest('.douyin-err')) { return; }
    ev.preventDefault();
    start(card, false);
  }, true);

  document.addEventListener('keydown', function(ev){
    if (ev.key !== 'Enter' && ev.key !== ' ') { return; }
    var f = ev.target.closest && ev.target.closest('.douyin-frame');
    if (!f) { return; }
    ev.preventDefault();
    var card = f.closest('.douyin-card');
    if (card) { start(card, false); }
  });
})();
</script>
HTML;
    }
}

if (!class_exists('DouyinPlayer_Plugin', false)) {
    class_alias(Plugin::class, 'DouyinPlayer_Plugin');
}
